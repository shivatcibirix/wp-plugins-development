<?php
/**
 * WebP (roadmap #13): settings, server support, and the hooks that create and delete WebP copies.
 * The conversion itself is in includes/webp-convert.php.
 *
 * Loaded on every request (uploads can happen outside the admin, e.g. the REST API).
 *
 * Settings, in wpmt_settings['webp']:
 *   'enabled'    => bool   Create WebP copies when images are uploaded (and regenerated). Default off.
 *   'serve'      => bool   Show the WebP copies to visitors (includes/webp-serve.php). Default off.
 *   'types'      => array  Source mime types to convert: 'image/jpeg', 'image/png'.
 *   'skip_sizes' => array  Size slugs NOT to convert ('full' = the main image). Stored as "skipped" so sizes
 *                          added later are converted by default. Unticking a size keeps copies already made.
 * Quality: the WebP quality of Upload Rules (wp_editor_set_quality filter), see wpmt_webp_quality().
 *
 * Files: a copy next to each file the site uses (main file and every size), named "{file}.webp",
 * e.g. photo-300x200.jpg.webp. Originals are never changed. A copy is kept only if it is smaller.
 *
 * Tracking per image (post meta, decided with the owner):
 *   '_wpmt_webp'     => array( 'files' => array(
 *                          'photo-300x200.jpg' => array(
 *                              'webp'         => 'photo-300x200.jpg.webp' ('' when the copy was larger and removed),
 *                              'source_bytes' => int,
 *                              'webp_bytes'   => int,
 *                              'time'         => int (when converted; the source is converted again if it changes later),
 *                          ), ... ) )
 *   '_wpmt_has_webp' => bytes saved (int). Only present when the image has at least one WebP copy:
 *                       use EXISTS for filters/counts and SUM() for "space saved".
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'WPMT_WEBP_META', '_wpmt_webp' );
define( 'WPMT_WEBP_FLAG', '_wpmt_has_webp' );

add_filter( 'wp_generate_attachment_metadata', 'wpmt_webp_on_generate', 20, 2 );
add_action( 'delete_attachment', 'wpmt_webp_delete_files' );

/**
 * Image types that can be converted. GIF is left out: animated GIFs would lose their animation.
 *
 * @return array mime type => label
 */
function wpmt_webp_source_types() {
	return array(
		'image/jpeg' => __( 'JPEG', 'wp-media-toolkit' ),
		'image/png'  => __( 'PNG', 'wp-media-toolkit' ),
	);
}

/**
 * Saved WebP settings, with defaults.
 *
 * @return array
 */
function wpmt_webp_settings() {
	$settings = wpmt_get_setting( 'webp', array() );
	$settings = wp_parse_args(
		is_array( $settings ) ? $settings : array(),
		array(
			'enabled'    => false,
			'serve'      => false,
			'types'      => array_keys( wpmt_webp_source_types() ),
			'skip_sizes' => array(),
		)
	);

	$settings['enabled']    = (bool) $settings['enabled'];
	$settings['serve']      = (bool) $settings['serve'];
	$settings['types']      = is_array( $settings['types'] ) ? $settings['types'] : array();
	$settings['skip_sizes'] = is_array( $settings['skip_sizes'] ) ? $settings['skip_sizes'] : array();
	return $settings;
}

/**
 * Sizes that can be chosen for WebP: the main image ('full') and every registered size.
 *
 * @return array slug => array( 'label', 'width', 'height', 'enabled' (false = turned off in Image Sizes) )
 */
function wpmt_webp_size_choices() {
	$choices = array(
		'full' => array(
			'label'   => __( 'Full size (the main image)', 'wp-media-toolkit' ),
			'width'   => 0,
			'height'  => 0,
			'enabled' => true,
		),
	);
	foreach ( wpmt_image_sizes_list() as $slug => $size ) {
		$choices[ $slug ] = array(
			'label'   => $size['label'],
			'width'   => $size['width'],
			'height'  => $size['height'],
			'enabled' => $size['enabled'],
		);
	}
	return $choices;
}

/**
 * Can this server write WebP files (GD or Imagick with WebP support)?
 *
 * @return bool
 */
function wpmt_webp_server_supported() {
	return wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
}

/**
 * Quality for WebP copies: the same as WordPress uses for WebP images, so the
 * "WebP quality" of Upload Rules applies (WordPress default 86).
 *
 * @return int 1-100
 */
function wpmt_webp_quality() {
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter.
	$quality = (int) apply_filters( 'wp_editor_set_quality', 86, 'image/webp' );
	return ( $quality < 1 || $quality > 100 ) ? 86 : $quality;
}

/**
 * Create WebP copies after WordPress has created the image sizes: on upload ('create')
 * and when sizes are created again ('update', e.g. Regenerate images).
 *
 * @param array $metadata      Attachment metadata.
 * @param int   $attachment_id Attachment ID.
 * @return array Unchanged metadata.
 */
function wpmt_webp_on_generate( $metadata, $attachment_id ) {
	$settings = wpmt_webp_settings();

	if ( $settings['enabled'] && is_array( $metadata ) && wpmt_webp_server_supported() ) {
		// The upload must never fail because of WebP: errors are only kept in the result.
		$started = microtime( true );
		wpmt_webp_convert_attachment( (int) $attachment_id, $metadata );
		wpmt_webp_timer( microtime( true ) - $started );
	}
	return $metadata;
}

/**
 * Seconds spent creating WebP copies during this request (e.g. shown after "Regenerate").
 *
 * @param float $add Seconds to add.
 * @return float Total so far.
 */
function wpmt_webp_timer( $add = 0.0 ) {
	static $total = 0.0;
	$total += (float) $add;
	return $total;
}

/**
 * Delete an image's WebP copies when the image is deleted from the Media Library.
 * Runs before WordPress deletes the image's own files, while the post meta still exists.
 *
 * @param int $post_id Attachment ID.
 */
function wpmt_webp_delete_files( $post_id ) {
	$record = get_post_meta( $post_id, WPMT_WEBP_META, true );
	$file   = get_attached_file( $post_id );
	if ( ! is_array( $record ) || empty( $record['files'] ) || ! $file ) {
		return;
	}

	$dir = dirname( $file );
	foreach ( $record['files'] as $entry ) {
		if ( ! empty( $entry['webp'] ) ) {
			wp_delete_file_from_directory( path_join( $dir, $entry['webp'] ), $dir );
		}
	}
}

/**
 * Number of images with at least one WebP copy, and the bytes saved in total.
 *
 * @return array array( 'images' => int, 'saved' => int )
 */
function wpmt_webp_stats() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Simple live count.
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS images, COALESCE(SUM(meta_value), 0) AS saved FROM {$wpdb->postmeta} WHERE meta_key = %s", WPMT_WEBP_FLAG ) );
	return array(
		'images' => $row ? (int) $row->images : 0,
		'saved'  => $row ? (int) $row->saved : 0,
	);
}
