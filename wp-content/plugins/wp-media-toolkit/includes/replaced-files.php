<?php
/**
 * Old size files of an image: remember them, and delete them with the image (roadmap #42).
 *
 * When a size gets new dimensions (Regenerate after changing a size, or Replace file with a picture of another
 * shape), WordPress makes a NEW file (photo-300x169.jpg instead of photo-300x200.jpg) and forgets the old one.
 * The old file stays on disk on purpose (posts may still show it), but WordPress never deletes it, not even with
 * the image. This file keeps a list of those files on the image, and deletes them when the image is deleted.
 *
 * - The list: post meta WPMT_REPLACED_FILES_META, paths relative to the uploads folder ("2026/12/photo-300x200.jpg").
 *   Filled by Regenerate ('all' mode, includes/regenerate.php) and Replace file (admin/media-replace-run.php).
 *   A file that becomes part of the image again (same dimensions as before) is dropped from the list.
 * - On delete_attachment (before WordPress deletes the image's own files), each listed file and its WebP copy is
 *   deleted, EXCEPT when (safety check agreed with the owner, as for #11):
 *   - its name is still used in post content, a custom field or a site option (wpmt_cleanup_files_in_use()),
 *   - another image owns a file of that name in the same folder,
 *   - the path is not a plain file inside the uploads folder.
 *   Kept files show up later in Tools > Leftover files.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/** Post meta: files of earlier versions kept on disk (paths relative to the uploads folder). */
define( 'WPMT_REPLACED_FILES_META', '_wpmt_replaced_files' );

add_action( 'delete_attachment', 'wpmt_replaced_delete_with_image' );

/**
 * The image's list of old files (relative to uploads), only well-formed entries.
 *
 * @param int $attachment_id Attachment ID.
 * @return string[]
 */
function wpmt_replaced_files( $attachment_id ) {
	$list  = get_post_meta( $attachment_id, WPMT_REPLACED_FILES_META, true );
	$files = array();
	foreach ( is_array( $list ) ? $list : array() as $file ) {
		$file = is_string( $file ) ? ltrim( wp_normalize_path( $file ), '/' ) : '';
		if ( '' !== $file && false === strpos( $file, '..' ) && false === strpos( $file, ':' ) ) {
			$files[] = $file;
		}
	}
	return array_values( array_unique( $files ) );
}

/**
 * Files that are part of the image now (relative to uploads): main file, unscaled original, sizes, and the older
 * versions WordPress' image editor keeps (WordPress deletes all of these itself).
 *
 * @param int $attachment_id Attachment ID.
 * @return string[]
 */
function wpmt_replaced_current_files( $attachment_id ) {
	$main = (string) get_post_meta( $attachment_id, '_wp_attached_file', true );
	if ( '' === $main ) {
		return array();
	}
	$dir   = dirname( $main );
	$dir   = '.' === $dir ? '' : trailingslashit( $dir );
	$names = array( wp_basename( $main ) );

	$meta = wp_get_attachment_metadata( $attachment_id );
	if ( is_array( $meta ) ) {
		if ( ! empty( $meta['original_image'] ) ) {
			$names[] = wp_basename( $meta['original_image'] );
		}
		foreach ( ( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) ? $meta['sizes'] : array() as $size ) {
			if ( ! empty( $size['file'] ) ) {
				$names[] = wp_basename( $size['file'] );
			}
		}
	}
	$backups = get_post_meta( $attachment_id, '_wp_attachment_backup_sizes', true );
	foreach ( is_array( $backups ) ? $backups : array() as $backup ) {
		if ( is_array( $backup ) && ! empty( $backup['file'] ) ) {
			$names[] = wp_basename( $backup['file'] );
		}
	}

	$files = array();
	foreach ( array_unique( $names ) as $name ) {
		$files[] = $dir . $name;
	}
	return $files;
}

/**
 * Add files to the image's list. Files that are part of the image again, or gone from disk, are dropped.
 *
 * @param int      $attachment_id Attachment ID.
 * @param string[] $files         Paths relative to uploads.
 * @return string[] The list as saved.
 */
function wpmt_replaced_remember( $attachment_id, $files ) {
	$list = array_diff(
		array_unique( array_merge( wpmt_replaced_files( $attachment_id ), (array) $files ) ),
		wpmt_replaced_current_files( $attachment_id )
	);
	$list = array_values( array_filter( $list, 'wpmt_replaced_exists' ) );

	if ( $list ) {
		update_post_meta( $attachment_id, WPMT_REPLACED_FILES_META, $list );
	} else {
		delete_post_meta( $attachment_id, WPMT_REPLACED_FILES_META );
	}
	return $list;
}

/**
 * Does this file (relative to uploads) exist inside the uploads folder?
 *
 * @param string $file Path relative to uploads.
 * @return bool
 */
function wpmt_replaced_exists( $file ) {
	$path = wpmt_replaced_path( $file );
	return '' !== $path && is_file( $path );
}

/**
 * Absolute path of a file relative to uploads, or '' when the path is not safe (outside uploads, "..").
 *
 * @param string $file Path relative to uploads.
 * @return string
 */
function wpmt_replaced_path( $file ) {
	$file = ltrim( wp_normalize_path( (string) $file ), '/' );
	if ( '' === $file || false !== strpos( $file, '..' ) || false !== strpos( $file, ':' ) || false !== strpos( $file, "\0" ) ) {
		return '';
	}
	$uploads = wp_upload_dir( null, false );
	return trailingslashit( wp_normalize_path( $uploads['basedir'] ) ) . $file;
}

/**
 * After Regenerate made the sizes again: remember old size files that are no longer part of the image.
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $old_sizes     The 'sizes' of the metadata before regenerating.
 * @return int Number of files added to the list.
 */
function wpmt_replaced_after_regenerate( $attachment_id, $old_sizes ) {
	$main = (string) get_post_meta( $attachment_id, '_wp_attached_file', true );
	$dir  = dirname( $main );
	$dir  = '.' === $dir ? '' : trailingslashit( $dir );

	$old = array();
	foreach ( is_array( $old_sizes ) ? $old_sizes : array() as $size ) {
		if ( ! empty( $size['file'] ) ) {
			$old[] = $dir . wp_basename( $size['file'] );
		}
	}
	$gone = array_values( array_diff( array_unique( $old ), wpmt_replaced_current_files( $attachment_id ) ) );
	if ( ! $gone ) {
		return 0;
	}
	$before = wpmt_replaced_files( $attachment_id );
	return count( array_diff( wpmt_replaced_remember( $attachment_id, $gone ), $before ) );
}

/**
 * Is a file of this name, in this folder, part of ANOTHER image (or on another image's list)?
 *
 * @param int    $attachment_id The image being deleted.
 * @param string $file          Path relative to uploads.
 * @return bool
 */
function wpmt_replaced_owned_by_other( $attachment_id, $file ) {
	global $wpdb;
	$name = wp_basename( $file );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live check before deleting a file.
	$ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT DISTINCT post_id FROM {$wpdb->postmeta}
			WHERE meta_key IN ( '_wp_attached_file', '_wp_attachment_metadata', %s ) AND meta_value LIKE %s AND post_id != %d LIMIT 50",
			WPMT_REPLACED_FILES_META,
			'%' . $wpdb->esc_like( $name ) . '%',
			$attachment_id
		)
	);
	foreach ( $ids as $id ) {
		if ( in_array( $file, wpmt_replaced_current_files( (int) $id ), true ) || in_array( $file, wpmt_replaced_files( (int) $id ), true ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Delete the image's old files (and their WebP copies) when the image is deleted.
 *
 * @param int $attachment_id Attachment ID.
 */
function wpmt_replaced_delete_with_image( $attachment_id ) {
	$files = array_values( array_diff( wpmt_replaced_files( $attachment_id ), wpmt_replaced_current_files( $attachment_id ) ) );
	if ( ! $files ) {
		return;
	}
	$uploads = wp_upload_dir( null, false );
	$basedir = wp_normalize_path( $uploads['basedir'] );
	$in_use  = wpmt_cleanup_files_in_use( array_map( 'wp_basename', $files ) );
	$deleted = array();
	$kept    = array();

	foreach ( $files as $file ) {
		$path = wpmt_replaced_path( $file );
		if ( '' === $path || ! is_file( $path ) ) {
			continue;
		}
		if ( in_array( wp_basename( $file ), $in_use, true ) || wpmt_replaced_owned_by_other( $attachment_id, $file ) ) {
			$kept[] = $file;
			continue;
		}
		foreach ( array( $path, $path . '.webp' ) as $target ) {
			if ( is_file( $target ) ) {
				wp_delete_file_from_directory( $target, $basedir );
			}
		}
		clearstatcache();
		if ( ! is_file( $path ) ) {
			$deleted[] = $file;
		}
	}

	/**
	 * Fires after an image's old size files were deleted with it.
	 *
	 * @param int      $attachment_id Attachment ID.
	 * @param string[] $deleted       Files deleted (relative to uploads).
	 * @param string[] $kept          Files kept because they are still used, or belong to another image.
	 */
	do_action( 'wpmt_replaced_files_deleted', $attachment_id, $deleted, $kept );
}
