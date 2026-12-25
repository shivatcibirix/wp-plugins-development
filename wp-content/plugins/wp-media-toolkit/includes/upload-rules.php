<?php
/**
 * Upload Rules: settings, image quality, large-image limit and allowed image types.
 * The checks made on each uploaded file (type, file size, dimensions) are in includes/upload-checks.php.
 *
 * Loaded on every request (uploads can happen outside the admin, e.g. the REST API).
 *
 * Stored in wpmt_settings['upload_rules'] (defaults: wpmt_upload_rules_defaults()):
 *   'jpeg_quality'    => 1-100, 0 = WordPress default (82).
 *   'webp_quality'    => 1-100, 0 = WordPress default (86).
 *   'big_image'       => 'default' (WordPress' 2560 px) | 'custom' | 'off'.
 *   'big_image_limit' => px, used when 'big_image' is 'custom'.
 *   'blocked_types'   => mime types that can't be uploaded, e.g. array( 'image/gif' ).
 *                        Stored as "blocked" so a type added to the list later is allowed by default.
 *   'max_file_size'   => MB (float), 0 = no limit (the server's own limit still applies).
 *   'min_width', 'min_height', 'max_width', 'max_height' => px, 0 = no limit.
 *   'clean_names'     => bool, web-friendly file names on upload (includes/upload-names.php).
 *   'auto_title'      => bool, readable title from the file name.
 *   'auto_alt'        => bool, alt text from the title (images, not camera names like IMG_1234).
 *   'strip_meta'      => bool, remove photo metadata (GPS, camera...) from uploaded JPEG/PNG/WebP (includes/photo-metadata.php).
 *   'strip_keep_copyright' => bool, keep Artist/Author and Copyright when removing it (default on).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'wp_editor_set_quality', 'wpmt_upload_rules_quality', 10, 2 );
add_filter( 'big_image_size_threshold', 'wpmt_upload_rules_big_image' );
add_filter( 'upload_mimes', 'wpmt_upload_rules_mimes', 20 );

/**
 * Default Upload Rules: nothing changed from WordPress' own behaviour.
 *
 * @return array
 */
function wpmt_upload_rules_defaults() {
	return array(
		'jpeg_quality'    => 0,
		'webp_quality'    => 0,
		'big_image'       => 'default',
		'big_image_limit' => 2560,
		'blocked_types'   => array(),
		'max_file_size'   => 0,
		'min_width'       => 0,
		'min_height'      => 0,
		'max_width'       => 0,
		'max_height'      => 0,
		'clean_names'     => false,
		'auto_title'      => false,
		'auto_alt'        => false,
		'strip_meta'      => false,
		'strip_keep_copyright' => true,
	);
}

/**
 * Saved Upload Rules, with defaults.
 *
 * @return array
 */
function wpmt_upload_rules_settings() {
	$rules = wpmt_get_setting( 'upload_rules', array() );
	$rules = wp_parse_args( is_array( $rules ) ? $rules : array(), wpmt_upload_rules_defaults() );

	$rules['blocked_types'] = is_array( $rules['blocked_types'] ) ? $rules['blocked_types'] : array();
	foreach ( array( 'clean_names', 'auto_title', 'auto_alt', 'strip_meta', 'strip_keep_copyright' ) as $key ) {
		$rules[ $key ] = (bool) $rules[ $key ];
	}
	return $rules;
}

/**
 * Image types shown on the Upload Rules tab. SVG is left out on purpose: it can contain code (see includes/svg.php).
 *
 * @return array mime type => array( 'label', 'ext' (for display) )
 */
function wpmt_upload_rules_types() {
	return array(
		'image/jpeg' => array(
			'label' => __( 'JPEG', 'wp-media-toolkit' ),
			'ext'   => '.jpg, .jpeg',
		),
		'image/png'  => array(
			'label' => __( 'PNG', 'wp-media-toolkit' ),
			'ext'   => '.png',
		),
		'image/gif'  => array(
			'label' => __( 'GIF', 'wp-media-toolkit' ),
			'ext'   => '.gif',
		),
		'image/webp' => array(
			'label' => __( 'WebP', 'wp-media-toolkit' ),
			'ext'   => '.webp',
		),
		'image/avif' => array(
			'label' => __( 'AVIF', 'wp-media-toolkit' ),
			'ext'   => '.avif',
		),
	);
}

/**
 * Quality used when WordPress saves image sizes (#3).
 *
 * @param int    $quality   Quality WordPress would use.
 * @param string $mime_type Type of the image being saved.
 * @return int
 */
function wpmt_upload_rules_quality( $quality, $mime_type ) {
	$rules = wpmt_upload_rules_settings();

	if ( 'image/jpeg' === $mime_type && $rules['jpeg_quality'] > 0 ) {
		return (int) $rules['jpeg_quality'];
	}
	if ( 'image/webp' === $mime_type && $rules['webp_quality'] > 0 ) {
		return (int) $rules['webp_quality'];
	}
	return $quality;
}

/**
 * Large-image limit (#4). Returning false turns off WordPress' "-scaled" copies.
 *
 * @param int|false $threshold Limit in px WordPress would use (default 2560).
 * @return int|false
 */
function wpmt_upload_rules_big_image( $threshold ) {
	$rules = wpmt_upload_rules_settings();

	if ( 'off' === $rules['big_image'] ) {
		return false;
	}
	if ( 'custom' === $rules['big_image'] && $rules['big_image_limit'] > 0 ) {
		return (int) $rules['big_image_limit'];
	}
	return $threshold;
}

/**
 * Remove blocked image types from the file types WordPress accepts (#5).
 * includes/upload-checks.php also blocks them with a clearer message.
 *
 * @param array $mimes Extension pattern => mime type.
 * @return array
 */
function wpmt_upload_rules_mimes( $mimes ) {
	$blocked = wpmt_upload_rules_settings()['blocked_types'];
	if ( ! $blocked ) {
		return $mimes;
	}
	foreach ( $mimes as $ext => $mime ) {
		if ( in_array( $mime, $blocked, true ) ) {
			unset( $mimes[ $ext ] );
		}
	}
	return $mimes;
}
