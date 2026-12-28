<?php
/**
 * Find leftover files (roadmap #43): image files in the uploads folder that no Media Library item owns, e.g. old size
 * files left by Regenerate or by changed image sizes, WebP copies whose image is gone, files of images deleted by
 * hand or by other plugins. Screen: Tools > Leftover files (admin/views/parts/tools-leftovers.php); deleting:
 * admin/leftovers-delete.php.
 *
 * What is scanned: only WordPress' own year/month folders (uploads/2026/12/), files directly inside them, plus the main
 * uploads folder when Media Library items live there (year/month folders turned off). Other folders (this plugin's
 * wp-media-toolkit/ and wpmt-icons/, other plugins' folders) and sub-folders are never looked at. Only image files
 * (WPMT_LEFTOVER_EXTENSIONS); hidden files and files changed in the last hour (an upload in progress) are skipped.
 *
 * Owned (never listed): every file of every Media Library item in that folder, trash included (wpmt_usage_files(): main
 * file, unscaled original, sizes, older edited versions, files kept by Replace file), and WebP/AVIF copies of those
 * ("photo.jpg.webp" from this plugin, "photo.webp" from other plugins).
 *
 * Batch job 'leftovers': one item = one folder (numbered from 1, wpmt_leftover_folders()). Results in the option
 * 'wpmt_leftovers' (not autoloaded): array( 'folders' => array( folder => array( 'time' => int,
 * 'files' => array( name => array( bytes, modified, likely owner ID ) ) ) ), 'capped' => bool ). Max WPMT_LEFTOVER_MAX files.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'WPMT_LEFTOVER_OPTION', 'wpmt_leftovers' );
define( 'WPMT_LEFTOVER_EXTENSIONS', 'jpg,jpeg,jpe,png,gif,webp,avif,bmp,tif,tiff,svg,heic,heif,ico' );
define( 'WPMT_LEFTOVER_MAX', 10000 );

add_filter( 'wpmt_batch_jobs', 'wpmt_leftover_register_job' );

/**
 * Folders to scan, relative to uploads: '' (main folder, only when Media Library items live there), then 'YYYY/MM' sorted.
 * A new month is added at the end, so numbers stay the same during a scan.
 *
 * @return string[]
 */
function wpmt_leftover_folders() {
	static $folders = null;
	if ( null !== $folders ) {
		return $folders;
	}
	global $wpdb;
	$uploads = wp_upload_dir( null, false );
	$base    = $uploads['basedir'];
	$folders = array();

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One live check.
	$in_root = $wpdb->get_var( "SELECT meta_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value NOT LIKE '%/%' LIMIT 1" );
	if ( $in_root ) {
		$folders[] = '';
	}
	$years = is_dir( $base ) ? (array) scandir( $base ) : array();
	foreach ( $years as $year ) {
		if ( ! preg_match( '/^\d{4}$/', (string) $year ) || ! is_dir( $base . '/' . $year ) ) {
			continue;
		}
		foreach ( (array) scandir( $base . '/' . $year ) as $month ) {
			if ( preg_match( '/^\d{2}$/', (string) $month ) && is_dir( $base . '/' . $year . '/' . $month ) ) {
				$folders[] = $year . '/' . $month;
			}
		}
	}
	return $folders;
}

/**
 * Register the scan with the batch engine (admin/batch.php): its own items = folders.
 *
 * @param array $jobs Jobs.
 * @return array
 */
function wpmt_leftover_register_job( $jobs ) {
	$jobs['leftovers'] = array(
		'callback' => 'wpmt_leftover_batch',
		'options'  => 'wpmt_leftover_sanitize_options',
		'items'    => 'wpmt_leftover_batch_items',
		'label'    => 'wpmt_leftover_folder_label',
	);
	return $jobs;
}

/**
 * No options.
 *
 * @return array
 */
function wpmt_leftover_sanitize_options() {
	return array();
}

/**
 * Next folder numbers after $after.
 *
 * @param int $after Last folder number handled.
 * @param int $limit Max folders.
 * @return int[]
 */
function wpmt_leftover_batch_items( $after, $limit ) {
	$count = count( wpmt_leftover_folders() );
	return $after < $count ? range( $after + 1, min( $count, $after + $limit ) ) : array();
}

/**
 * Name of a folder number, e.g. "2026/12" or "uploads".
 *
 * @param int $item Folder number.
 * @return string
 */
function wpmt_leftover_folder_label( $item ) {
	$folders = wpmt_leftover_folders();
	$folder  = isset( $folders[ $item - 1 ] ) ? $folders[ $item - 1 ] : '';
	return '' === $folder ? __( 'Main uploads folder', 'wp-media-toolkit' ) : $folder;
}

/**
 * Is this a file name the tool looks at? (Image extension, not hidden.)
 *
 * @param string $name File name.
 * @return bool
 */
function wpmt_leftover_is_candidate_name( $name ) {
	$ext = strtolower( (string) pathinfo( $name, PATHINFO_EXTENSION ) );
	return '' !== $name && '.' !== $name[0] && in_array( $ext, explode( ',', WPMT_LEFTOVER_EXTENSIONS ), true );
}

/**
 * Files of one folder that Media Library items own, and the items by base name (to guess whose leftover a file is).
 * Items are matched generously (any path containing the folder), so an odd path never makes a file look unowned.
 *
 * @param string $folder Folder relative to uploads ('' = main folder).
 * @return array array( 'names' => array( name => true ), 'bases' => array( base name => attachment ID ) )
 */
function wpmt_leftover_owned( $folder ) {
	static $cache = array();
	if ( isset( $cache[ $folder ] ) ) {
		return $cache[ $folder ];
	}
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live list.
	if ( '' === $folder ) {
		$ids = $wpdb->get_col( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value NOT LIKE '%/%'" );
	} else {
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s",
				'%' . $wpdb->esc_like( $folder . '/' ) . '%'
			)
		);
	}
	// phpcs:enable
	$ids = array_map( 'intval', $ids );
	if ( $ids ) {
		update_meta_cache( 'post', $ids );
	}

	$names = array();
	$bases = array();
	foreach ( $ids as $id ) {
		foreach ( wpmt_usage_files( $id ) as $file ) {
			$name = wp_basename( $file );
			$stem = (string) pathinfo( $name, PATHINFO_FILENAME );
			foreach ( array( $name, $name . '.webp', $name . '.avif', $stem . '.webp', $stem . '.avif' ) as $owned ) {
				$names[ $owned ] = true;
			}
		}
		$main = wp_basename( (string) get_post_meta( $id, '_wp_attached_file', true ) );
		if ( '' !== $main ) {
			$bases[ wpmt_leftover_base( $main ) ] = $id;
		}
	}
	$cache[ $folder ] = array(
		'names' => $names,
		'bases' => $bases,
	);
	return $cache[ $folder ];
}

/**
 * Base name of an image file without size, -scaled/-rotated, edit stamp, extensions:
 * "photo-300x200.jpg.webp" and "photo-scaled.jpg" both give "photo".
 *
 * @param string $name File name.
 * @return string
 */
function wpmt_leftover_base( $name ) {
	$base = preg_replace( '/(\.[a-z0-9]{2,5})+$/i', '', $name );
	$base = preg_replace( '/-\d+x\d+$/', '', (string) $base );
	$base = preg_replace( '/-(scaled|rotated)$/', '', (string) $base );
	return (string) preg_replace( '/-e\d{13}$/', '', (string) $base );
}

/**
 * Batch callback: scan one folder and save its leftover files.
 *
 * @param int   $item    Folder number.
 * @param array $options Not used.
 * @return array Batch result.
 */
function wpmt_leftover_batch( $item, $options ) {
	unset( $options );
	$folders = wpmt_leftover_folders();
	if ( ! isset( $folders[ $item - 1 ] ) ) {
		return array(
			'status'  => 'skipped',
			'message' => '',
		);
	}
	$folder  = $folders[ $item - 1 ];
	$uploads = wp_upload_dir( null, false );
	$dir     = '' === $folder ? $uploads['basedir'] : $uploads['basedir'] . '/' . $folder;
	$entries = is_dir( $dir ) ? scandir( $dir ) : false;
	if ( false === $entries ) {
		return array(
			'status'  => 'error',
			'message' => __( 'This folder could not be read.', 'wp-media-toolkit' ),
		);
	}

	$owned  = wpmt_leftover_owned( $folder );
	$recent = time() - HOUR_IN_SECONDS;
	$found  = array();
	foreach ( $entries as $name ) {
		$path = $dir . '/' . $name;
		if ( ! wpmt_leftover_is_candidate_name( $name ) || isset( $owned['names'][ $name ] ) || ! is_file( $path ) || filemtime( $path ) > $recent ) {
			continue;
		}
		$base           = wpmt_leftover_base( $name );
		$found[ $name ] = array( (int) filesize( $path ), (int) filemtime( $path ), isset( $owned['bases'][ $base ] ) ? $owned['bases'][ $base ] : 0 );
	}

	$data = wpmt_leftover_results();
	unset( $data['folders'][ $folder ] );
	$room = WPMT_LEFTOVER_MAX - wpmt_leftover_count( $data );
	if ( count( $found ) > $room ) {
		$found          = array_slice( $found, 0, max( 0, $room ), true );
		$data['capped'] = true;
	}
	$data['folders'][ $folder ] = array(
		'time'  => time(),
		'files' => $found,
	);
	update_option( WPMT_LEFTOVER_OPTION, $data, false );

	return array(
		'status'  => 'done',
		'message' => '',
	);
}

/**
 * Saved scan results, without folders that no longer exist.
 *
 * @return array See the file header.
 */
function wpmt_leftover_results() {
	$data = get_option( WPMT_LEFTOVER_OPTION );
	$data = is_array( $data ) ? $data : array();
	$data = wp_parse_args(
		$data,
		array(
			'folders' => array(),
			'capped'  => false,
		)
	);
	$data['folders'] = array_intersect_key( (array) $data['folders'], array_flip( wpmt_leftover_folders() ) );
	return $data;
}

/**
 * Number of leftover files in the results.
 *
 * @param array $data Results.
 * @return int
 */
function wpmt_leftover_count( $data ) {
	$count = 0;
	foreach ( $data['folders'] as $entry ) {
		$count += count( (array) $entry['files'] );
	}
	return $count;
}

/**
 * Flat list of leftover files: array( rel path => array( 'bytes', 'modified', 'owner' ) ), sorted.
 *
 * @param string $orderby 'size' (default), 'oldest' or 'folder'.
 * @return array
 */
function wpmt_leftover_list( $orderby = 'size' ) {
	$list = array();
	foreach ( wpmt_leftover_results()['folders'] as $folder => $entry ) {
		foreach ( (array) $entry['files'] as $name => $info ) {
			$list[ ( '' === $folder ? '' : $folder . '/' ) . $name ] = array(
				'bytes'    => (int) $info[0],
				'modified' => (int) $info[1],
				'owner'    => (int) $info[2],
			);
		}
	}
	if ( 'folder' === $orderby ) {
		ksort( $list, SORT_NATURAL );
	} else {
		$key = 'oldest' === $orderby ? 'modified' : 'bytes';
		uasort(
			$list,
			function ( $a, $b ) use ( $key ) {
				return 'modified' === $key ? $a[ $key ] - $b[ $key ] : $b[ $key ] - $a[ $key ];
			}
		);
	}
	return $list;
}
