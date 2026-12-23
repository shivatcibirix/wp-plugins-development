<?php
/**
 * Icon library (roadmap #22): icons (SVG, PNG, JPEG, WebP) grouped in icon sets.
 *
 * Decided with the owner (2026-12-23):
 * - Each icon is a normal Media Library item (attachment), so it can be used anywhere WordPress uses media.
 * - Its set is a term of the private taxonomy 'wpmt_icon_set' (matches the "no custom table" decision).
 * - Files are stored per set, not in year/month folders: uploads/wpmt-icons/{set-slug}/{file}.
 *   Renaming a set changes only its name; the folder keeps its first name, so icon addresses never change.
 * - A file name already used in the set gets a number (arrow.svg -> arrow-1.svg), on upload and on import.
 * - SVG icons are cleaned like every SVG (includes/svg-sanitize.php); only administrators can add icons.
 * - Icons get no extra sizes (thumbnails), no watermark and no Upload Rules size limits.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'WPMT_ICON_TAX', 'wpmt_icon_set' );

add_action( 'init', 'wpmt_icons_register_taxonomy' );
add_filter( 'upload_dir', 'wpmt_icons_upload_dir' );
add_filter( 'intermediate_image_sizes_advanced', 'wpmt_icons_no_sizes', 99 );
add_filter( 'big_image_size_threshold', 'wpmt_icons_no_scaling', 99 );
add_filter( 'wpmt_upload_check_error', 'wpmt_icons_skip_upload_rules' );

/**
 * Register the icon set taxonomy (private: no screens, no addresses on the site).
 */
function wpmt_icons_register_taxonomy() {
	register_taxonomy(
		WPMT_ICON_TAX,
		'attachment',
		array(
			'labels'                => array(
				'name'          => __( 'Icon sets', 'wp-media-toolkit' ),
				'singular_name' => __( 'Icon set', 'wp-media-toolkit' ),
			),
			'public'                => false,
			'show_ui'               => false,
			'show_in_rest'          => false,
			'hierarchical'          => false,
			'rewrite'               => false,
			'query_var'             => false,
			'update_count_callback' => '_update_generic_term_count',
		)
	);
}

/**
 * File types accepted as icons.
 *
 * @return array extension => mime type
 */
function wpmt_icons_types() {
	return array(
		'svg'  => 'image/svg+xml',
		'png'  => 'image/png',
		'jpg'  => 'image/jpeg',
		'jpeg' => 'image/jpeg',
		'webp' => 'image/webp',
	);
}

/**
 * Slug of the set an icon is being added to in this request, or '' (not adding icons).
 *
 * @param string|null $set Set slug to start, '' to stop, null to read.
 * @return string
 */
function wpmt_icons_uploading( $set = null ) {
	static $current = '';
	if ( null !== $set ) {
		$current = sanitize_title( $set );
	}
	return $current;
}

/**
 * While adding icons, WordPress saves the files in uploads/wpmt-icons/{set}/ instead of year/month.
 *
 * @param array $dirs Upload folder data.
 * @return array
 */
function wpmt_icons_upload_dir( $dirs ) {
	$set = wpmt_icons_uploading();
	if ( '' === $set ) {
		return $dirs;
	}
	$sub            = '/wpmt-icons/' . $set;
	$dirs['subdir'] = $sub;
	$dirs['path']   = $dirs['basedir'] . $sub;
	$dirs['url']    = $dirs['baseurl'] . $sub;
	return $dirs;
}

/**
 * No thumbnails or other sizes for icons.
 *
 * @param array $sizes Sizes to create.
 * @return array
 */
function wpmt_icons_no_sizes( $sizes ) {
	return '' === wpmt_icons_uploading() ? $sizes : array();
}

/**
 * Never make a "-scaled" copy of an icon.
 *
 * @param int|false $threshold Limit in px.
 * @return int|false
 */
function wpmt_icons_no_scaling( $threshold ) {
	return '' === wpmt_icons_uploading() ? $threshold : false;
}

/**
 * Upload Rules (types, file size, dimensions) are for photos, not icons.
 *
 * @param string $error Error from the Upload Rules check.
 * @return string
 */
function wpmt_icons_skip_upload_rules( $error ) {
	return '' === wpmt_icons_uploading() ? $error : '';
}

/**
 * Is this attachment in the icon library?
 *
 * @param int $attachment_id Attachment ID.
 * @return bool
 */
function wpmt_icons_is_icon( $attachment_id ) {
	return '' !== wpmt_icons_uploading() || has_term( '', WPMT_ICON_TAX, $attachment_id );
}

/**
 * All icon sets, by name.
 *
 * @return WP_Term[]
 */
function wpmt_icons_sets() {
	$terms = get_terms(
		array(
			'taxonomy'   => WPMT_ICON_TAX,
			'hide_empty' => false,
			'orderby'    => 'name',
		)
	);
	return is_array( $terms ) ? $terms : array();
}

/**
 * The set with this name, created if it doesn't exist.
 *
 * @param string $name Set name.
 * @return int|WP_Error Term ID.
 */
function wpmt_icons_set_by_name( $name ) {
	$name = trim( sanitize_text_field( (string) $name ) );
	if ( '' === $name ) {
		return new WP_Error( 'wpmt_set_name', __( 'Please enter a name for the icon set.', 'wp-media-toolkit' ) );
	}
	$term = get_term_by( 'name', $name, WPMT_ICON_TAX );
	if ( $term ) {
		return (int) $term->term_id;
	}
	$created = wp_insert_term( mb_substr( $name, 0, 100 ), WPMT_ICON_TAX );
	return is_wp_error( $created ) ? $created : (int) $created['term_id'];
}

/**
 * Add one file to a set: cleaned/checked, saved in the set's folder, added to the Media Library.
 * The temporary file is moved (or deleted on failure).
 *
 * @param string $tmp_path Temporary file.
 * @param string $name     Original file name.
 * @param int    $set_id   Icon set term ID.
 * @param string $title    Icon name (default: from the file name).
 * @return int|WP_Error Attachment ID.
 */
function wpmt_icons_add_file( $tmp_path, $name, $set_id, $title = '' ) {
	$set  = get_term( (int) $set_id, WPMT_ICON_TAX );
	$name = sanitize_file_name( wp_basename( (string) $name ) );
	$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );

	if ( ! $set || is_wp_error( $set ) ) {
		wp_delete_file( $tmp_path );
		return new WP_Error( 'wpmt_set', __( 'The icon set does not exist.', 'wp-media-toolkit' ) );
	}
	if ( ! isset( wpmt_icons_types()[ $ext ] ) ) {
		wp_delete_file( $tmp_path );
		return new WP_Error( 'wpmt_type', __( 'Only SVG, PNG, JPEG and WebP files can be icons.', 'wp-media-toolkit' ) );
	}
	if ( ! is_file( $tmp_path ) || filesize( $tmp_path ) > WPMT_SVG_MAX_BYTES ) {
		wp_delete_file( $tmp_path );
		return new WP_Error( 'wpmt_size', __( 'Icons can be at most 2 MB.', 'wp-media-toolkit' ) );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$title = '' !== trim( (string) $title ) ? sanitize_text_field( $title ) : ucfirst( str_replace( array( '-', '_' ), ' ', pathinfo( $name, PATHINFO_FILENAME ) ) );

	wpmt_icons_uploading( $set->slug );
	$id = media_handle_sideload(
		array(
			'name'     => $name,
			'tmp_name' => $tmp_path,
		),
		0,
		null,
		array( 'post_title' => $title )
	);
	wpmt_icons_uploading( '' );

	if ( is_file( $tmp_path ) ) {
		wp_delete_file( $tmp_path );
	}
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	wp_set_object_terms( $id, (int) $set->term_id, WPMT_ICON_TAX );
	return $id;
}

/**
 * Delete a set and all its icons (files included), and its folder when it is empty.
 *
 * @param int $set_id Term ID.
 * @return int Number of icons deleted.
 */
function wpmt_icons_delete_set( $set_id ) {
	$set = get_term( (int) $set_id, WPMT_ICON_TAX );
	if ( ! $set || is_wp_error( $set ) ) {
		return 0;
	}
	$ids = wpmt_icons_ids_in_set( $set->term_id );
	foreach ( $ids as $id ) {
		wp_delete_attachment( $id, true );
	}
	wp_delete_term( $set->term_id, WPMT_ICON_TAX );

	$dir = wpmt_icons_dir( $set->slug );
	if ( is_dir( $dir ) && ! glob( $dir . '/*' ) ) {
		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Empty folder; fine if it stays.
	}
	return count( $ids );
}

/**
 * IDs of the icons in a set (all of them).
 *
 * @param int $set_id Term ID.
 * @return int[]
 */
function wpmt_icons_ids_in_set( $set_id ) {
	return array_map(
		'intval',
		get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Needed to list a set.
					array(
						'taxonomy' => WPMT_ICON_TAX,
						'terms'    => (int) $set_id,
					),
				),
			)
		)
	);
}

/**
 * Folder of a set.
 *
 * @param string $slug Set slug.
 * @return string
 */
function wpmt_icons_dir( $slug ) {
	$uploads = wp_upload_dir( null, false );
	return trailingslashit( $uploads['basedir'] ) . 'wpmt-icons/' . sanitize_title( $slug );
}

/**
 * Number of icons and sets.
 *
 * @return array array( 'icons' => int, 'sets' => int )
 */
function wpmt_icons_stats() {
	$sets = wpmt_icons_sets();
	return array(
		'icons' => array_sum( wp_list_pluck( $sets, 'count' ) ),
		'sets'  => count( $sets ),
	);
}
