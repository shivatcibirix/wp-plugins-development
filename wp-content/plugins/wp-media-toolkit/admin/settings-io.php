<?php
/**
 * Export/import settings (roadmap #9), on the Tools tab.
 *
 * Export: downloads a JSON file with every settings section, plus WordPress' own size options
 * (Thumbnail, Medium, Medium Large, Large), which the Image Sizes tab edits.
 * Import: uploads such a file; the admin ticks which sections to import. Each section is cleaned
 * by its sanitizer (admin/settings-sanitize.php) before it is saved.
 *
 * File format:
 *   {
 *     "plugin": "wp-media-toolkit", "format": 1, "version": "0.9.0",
 *     "exported": "2026-12-23T10:00:00+00:00", "site": "https://example.com",
 *     "settings": { "image_sizes": {...}, "upload_rules": {...}, "webp": {...}, "watermark": {...} },
 *     "wordpress": { "thumbnail_size_w": 150, ... }
 *   }
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_wpmt_export_settings', 'wpmt_handle_export_settings' );
add_action( 'admin_post_wpmt_import_settings', 'wpmt_handle_import_settings' );

/**
 * Largest settings file accepted on import.
 */
define( 'WPMT_IMPORT_MAX_BYTES', 512 * KB_IN_BYTES );

/**
 * Settings sections that can be exported and imported.
 *
 * @return array key (in wpmt_settings) => array( 'label', 'get' (callable: current value), 'sanitize' (callable) )
 */
function wpmt_settings_io_sections() {
	$sections = array(
		'image_sizes'  => array(
			'label'    => __( 'Image Sizes (including WordPress\' Thumbnail, Medium and Large sizes)', 'wp-media-toolkit' ),
			'get'      => 'wpmt_image_sizes_settings',
			'sanitize' => 'wpmt_sanitize_image_sizes_settings',
		),
		'upload_rules' => array(
			'label'    => __( 'General Settings', 'wp-media-toolkit' ),
			'get'      => 'wpmt_upload_rules_settings',
			'sanitize' => 'wpmt_sanitize_upload_rules',
		),
		'webp'         => array(
			'label'    => __( 'WebP Conversion', 'wp-media-toolkit' ),
			'get'      => 'wpmt_webp_settings',
			'sanitize' => 'wpmt_sanitize_webp_settings',
		),
		'svg'          => array(
			'label'    => __( 'SVG uploads (the icons themselves are exported on the SVG & Icons tab)', 'wp-media-toolkit' ),
			'get'      => 'wpmt_svg_settings',
			'sanitize' => 'wpmt_sanitize_svg_settings',
		),
		'watermark'    => array(
			'label'    => __( 'Watermark (the watermark image itself is not included: choose it again on this site)', 'wp-media-toolkit' ),
			'get'      => 'wpmt_watermark_export_settings',
			'sanitize' => 'wpmt_sanitize_watermark_settings',
		),
	);

	/**
	 * Filters the settings sections of export/import.
	 *
	 * @param array $sections key => array( 'label', 'get', 'sanitize' ).
	 */
	return apply_filters( 'wpmt_settings_io_sections', $sections );
}

/**
 * Everything that goes into the exported file.
 *
 * @return array
 */
function wpmt_settings_export_data() {
	$data = array(
		'plugin'    => 'wp-media-toolkit',
		'format'    => 1,
		'version'   => WPMT_VERSION,
		'exported'  => gmdate( 'c' ),
		'site'      => home_url(),
		'settings'  => array(),
		'wordpress' => array(),
	);

	foreach ( wpmt_settings_io_sections() as $key => $section ) {
		$data['settings'][ $key ] = call_user_func( $section['get'] );
	}
	foreach ( wpmt_wordpress_size_options() as $option ) {
		$data['wordpress'][ $option ] = (int) get_option( $option );
	}
	return $data;
}

/**
 * Export: send the settings as a .json download.
 */
function wpmt_handle_export_settings() {
	wpmt_verify_request( 'wpmt_export_settings' );

	$host     = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$filename = sanitize_file_name( 'media-toolkit-settings-' . $host . '-' . gmdate( 'Y-m-d' ) . '.json' );

	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON file download, not HTML.
	echo wp_json_encode( wpmt_settings_export_data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	exit;
}

/**
 * Import: read the uploaded file and save the ticked sections.
 */
function wpmt_handle_import_settings() {
	wpmt_verify_request( 'wpmt_import_settings' );

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Checked below; only the temp path and size are used.
	$file = isset( $_FILES['import_file'] ) && is_array( $_FILES['import_file'] ) ? $_FILES['import_file'] : array();

	if ( empty( $file['tmp_name'] ) || ! isset( $file['error'] ) || UPLOAD_ERR_OK !== (int) $file['error']
		|| ! is_uploaded_file( $file['tmp_name'] ) || (int) $file['size'] > WPMT_IMPORT_MAX_BYTES ) {
		wpmt_redirect( 'tools', 'import_error_file' );
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading the uploaded temp file.
	$data = json_decode( (string) file_get_contents( $file['tmp_name'] ), true );

	if ( ! is_array( $data ) || ! isset( $data['plugin'] ) || 'wp-media-toolkit' !== $data['plugin']
		|| empty( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
		wpmt_redirect( 'tools', 'import_error_invalid' );
	}

	$chosen = isset( $_POST['sections'] ) && is_array( $_POST['sections'] )
		? array_map( 'sanitize_key', wp_unslash( $_POST['sections'] ) )
		: array();

	$imported = array();
	foreach ( wpmt_settings_io_sections() as $key => $section ) {
		if ( ! in_array( $key, $chosen, true ) || ! array_key_exists( $key, $data['settings'] ) ) {
			continue;
		}
		wpmt_update_setting( $key, call_user_func( $section['sanitize'], $data['settings'][ $key ] ) );
		$imported[] = $key;
	}

	if ( ! $imported ) {
		wpmt_redirect( 'tools', 'import_error_none' );
	}
	if ( in_array( 'image_sizes', $imported, true ) && isset( $data['wordpress'] ) ) {
		wpmt_import_wordpress_size_options( $data['wordpress'] );
	}

	/**
	 * Fires after settings were imported.
	 *
	 * @param string[] $imported Section keys that were imported.
	 * @param array    $data     The whole imported file.
	 */
	do_action( 'wpmt_settings_imported', $imported, $data );

	wpmt_redirect( 'tools', 'import_done' );
}

/**
 * Watermark settings for export, without what only exists on this site (the watermark image's ID and
 * the drawn text image). After an import, the watermark is chosen or saved again on the Watermark tab.
 *
 * @return array
 */
function wpmt_watermark_export_settings() {
	$settings = wpmt_watermark_settings();
	unset( $settings['image_id'], $settings['image_file'], $settings['text_file'] );
	return $settings;
}
