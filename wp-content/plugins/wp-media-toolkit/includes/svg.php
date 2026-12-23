<?php
/**
 * SVG uploads (roadmap #22): let administrators upload SVG files to the Media Library, cleaned first.
 *
 * Settings, in wpmt_settings['svg']:
 *   'enabled' => bool  Allow SVG uploads in the Media Library (administrators only). Default off.
 * The icon library (includes/icons.php) accepts SVG icons from administrators even when this is off.
 *
 * Who: users with wpmt_svg_capability() (filter 'wpmt_svg_capability', default 'manage_options' = administrators).
 * Where: like every upload, WordPress' own folders (year/month when "Organize my uploads..." is on).
 * Security: every SVG goes through wpmt_svg_clean() (includes/svg-report.php: the security check of
 * includes/svg-sanitize.php + unique ID names of includes/svg-ids.php) before it is saved; a refused file is not
 * uploaded and the reason is shown. Checked again when WordPress checks the file type. What was cleaned is kept
 * in the attachment's post meta (WPMT_SVG_REPORT_META).
 * Preview: width/height are read from the SVG and stored in the attachment metadata, and image_downsize
 * returns the SVG itself for every size, so the Media Library grid, list and editor can show it.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'upload_mimes', 'wpmt_svg_mimes', 30 );
add_filter( 'wp_handle_upload_prefilter', 'wpmt_svg_upload_prefilter', 5 );
add_filter( 'wp_handle_sideload_prefilter', 'wpmt_svg_upload_prefilter', 5 );
add_filter( 'wp_check_filetype_and_ext', 'wpmt_svg_check_filetype', 10, 4 );
add_filter( 'wp_generate_attachment_metadata', 'wpmt_svg_metadata', 5, 2 );
add_filter( 'image_downsize', 'wpmt_svg_image_downsize', 10, 3 );

/**
 * Saved SVG settings, with defaults.
 *
 * @return array
 */
function wpmt_svg_settings() {
	$settings = wpmt_get_setting( 'svg', array() );
	return array(
		'enabled' => is_array( $settings ) && ! empty( $settings['enabled'] ),
	);
}

/**
 * Capability needed to upload SVG files.
 *
 * @return string
 */
function wpmt_svg_capability() {
	/**
	 * Filters who may upload SVG files (Media Library and icon library).
	 *
	 * @param string $capability Default 'manage_options' (administrators).
	 */
	return apply_filters( 'wpmt_svg_capability', 'manage_options' );
}

/**
 * May the current user upload an SVG right now? (Allowed in the Media Library, or adding to the icon library.)
 *
 * @return bool
 */
function wpmt_svg_upload_allowed() {
	return current_user_can( wpmt_svg_capability() ) && ( wpmt_svg_settings()['enabled'] || '' !== wpmt_icons_uploading() );
}

/**
 * Add SVG to the allowed file types, for administrators.
 *
 * @param array $mimes Extension regex => mime type.
 * @return array
 */
function wpmt_svg_mimes( $mimes ) {
	if ( wpmt_svg_upload_allowed() ) {
		$mimes['svg'] = 'image/svg+xml';
	}
	return $mimes;
}

/**
 * Is this uploaded file an SVG (by its name)?
 *
 * @param string $name File name.
 * @return bool
 */
function wpmt_svg_is_svg_name( $name ) {
	return in_array( strtolower( pathinfo( (string) $name, PATHINFO_EXTENSION ) ), array( 'svg', 'svgz' ), true );
}

/**
 * Clean an uploaded SVG in place before WordPress saves it, or refuse it with the reason.
 *
 * @param array $file Uploaded file: name, type, tmp_name, size, error.
 * @return array
 */
function wpmt_svg_upload_prefilter( $file ) {
	if ( ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! wpmt_svg_is_svg_name( isset( $file['name'] ) ? $file['name'] : '' ) ) {
		return $file;
	}
	if ( ! wpmt_svg_upload_allowed() ) {
		$file['error'] = __( 'SVG files can only be uploaded by administrators, when SVG uploads are turned on (Media > Media Toolkit > SVG & Icons).', 'wp-media-toolkit' );
		return $file;
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local temporary file.
	$result = wpmt_svg_clean( is_file( $file['tmp_name'] ) ? file_get_contents( $file['tmp_name'] ) : '' );
	if ( '' !== $result['error'] ) {
		/* translators: %s: reason, e.g. "it contains a <script> element". */
		$file['error'] = sprintf( __( 'This SVG file was refused for security reasons: %s.', 'wp-media-toolkit' ), $result['error'] );
		return $file;
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local temporary file.
	if ( false === file_put_contents( $file['tmp_name'], $result['svg'] ) ) {
		$file['error'] = __( 'The SVG file could not be cleaned (check file permissions).', 'wp-media-toolkit' );
		return $file;
	}
	wpmt_svg_pending_report( $result['svg'], $result['report'] );
	$file['size'] = strlen( $result['svg'] );
	$file['type'] = 'image/svg+xml';
	return $file;
}

/**
 * WordPress checks the file type from the content; SVG is text, which it doesn't trust. Accept an .svg file
 * only when SVG is allowed for this user and the file passes the security check.
 *
 * @param array  $data     array( 'ext', 'type', 'proper_filename' ).
 * @param string $file     Path of the file.
 * @param string $filename File name.
 * @param array  $mimes    Allowed types (null = the user's).
 * @return array
 */
function wpmt_svg_check_filetype( $data, $file, $filename, $mimes = null ) {
	if ( 'svg' !== strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) ) ) {
		return $data;
	}
	$mimes = is_array( $mimes ) ? $mimes : get_allowed_mime_types();
	if ( ! in_array( 'image/svg+xml', $mimes, true ) || ! is_file( $file ) ) {
		return array_merge( $data, array( 'ext' => false, 'type' => false ) );
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
	if ( '' !== wpmt_svg_sanitize( file_get_contents( $file ) )['error'] ) {
		return array_merge( $data, array( 'ext' => false, 'type' => false ) );
	}
	return array(
		'ext'             => 'svg',
		'type'            => 'image/svg+xml',
		'proper_filename' => isset( $data['proper_filename'] ) ? $data['proper_filename'] : false,
	);
}

/**
 * Store an SVG's width and height (WordPress can't read them), so it can be shown everywhere.
 *
 * @param array $metadata      Attachment metadata.
 * @param int   $attachment_id Attachment ID.
 * @return array
 */
function wpmt_svg_metadata( $metadata, $attachment_id ) {
	if ( 'image/svg+xml' !== get_post_mime_type( $attachment_id ) ) {
		return $metadata;
	}
	$file = get_attached_file( $attachment_id );
	if ( ! $file || ! is_file( $file ) ) {
		return $metadata;
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
	$svg                    = (string) file_get_contents( $file );
	list( $width, $height ) = wpmt_svg_dimensions( $svg );
	wpmt_svg_save_pending_report( $attachment_id, $svg );

	$metadata             = is_array( $metadata ) ? $metadata : array();
	$metadata['width']    = $width ? $width : 100;
	$metadata['height']   = $height ? $height : 100;
	$metadata['file']     = _wp_relative_upload_path( $file );
	$metadata['filesize'] = (int) filesize( $file );
	$metadata['sizes']    = array();
	return $metadata;
}

/**
 * Any size of an SVG is the SVG itself, scaled to fit the size's box (up or down: it is a vector).
 *
 * @param array|false  $downsize      Result from an earlier filter.
 * @param int          $attachment_id Attachment ID.
 * @param string|int[] $size          Size name or array( width, height ).
 * @return array|false array( url, width, height, is_intermediate )
 */
function wpmt_svg_image_downsize( $downsize, $attachment_id, $size ) {
	if ( $downsize || 'image/svg+xml' !== get_post_mime_type( $attachment_id ) ) {
		return $downsize;
	}
	$meta   = wp_get_attachment_metadata( $attachment_id );
	$width  = ! empty( $meta['width'] ) ? (int) $meta['width'] : 100;
	$height = ! empty( $meta['height'] ) ? (int) $meta['height'] : 100;

	$box = null;
	if ( is_array( $size ) && isset( $size[0], $size[1] ) ) {
		$box = array( (int) $size[0], (int) $size[1] );
	} elseif ( is_string( $size ) && 'full' !== $size ) {
		$sizes = wp_get_registered_image_subsizes();
		if ( isset( $sizes[ $size ] ) ) {
			$box = array( (int) $sizes[ $size ]['width'], (int) $sizes[ $size ]['height'] );
		}
	}
	// A vector scales without loss: fit the box, smaller or larger (0 = no limit on that side).
	if ( $box && ( $box[0] || $box[1] ) ) {
		$ratio  = min( $box[0] ? $box[0] / $width : PHP_INT_MAX, $box[1] ? $box[1] / $height : PHP_INT_MAX );
		$width  = max( 1, (int) round( $width * $ratio ) );
		$height = max( 1, (int) round( $height * $ratio ) );
	}
	return array( wp_get_attachment_url( $attachment_id ), $width, $height, false );
}
