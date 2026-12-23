<?php
/**
 * Upload Rules: checks made on each uploaded image before WordPress saves it.
 *
 * - Blocked image types (#5), with a clearer message than WordPress' own.
 * - Maximum file size (#6).
 * - Minimum and maximum width/height (#7).
 *
 * Runs for uploads (Media Library, editor, REST API) and sideloads (images added from a URL).
 * Only images are checked; other files (PDF, video...) are left alone.
 * Settings: see includes/upload-rules.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'wp_handle_upload_prefilter', 'wpmt_upload_check' );
add_filter( 'wp_handle_sideload_prefilter', 'wpmt_upload_check' );

/**
 * Refuse the file by setting $file['error'] to a message. WordPress shows it to the user.
 *
 * @param array $file Uploaded file: name, type, tmp_name, size, error.
 * @return array
 */
function wpmt_upload_check( $file ) {
	if ( ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_file( $file['tmp_name'] ) ) {
		return $file;
	}

	$error = wpmt_upload_check_error( $file );

	/**
	 * Filters the error for an uploaded image ('' = accepted).
	 * Return '' to let a file through, or a message to refuse it.
	 *
	 * @param string $error Error message, or ''.
	 * @param array  $file  Uploaded file.
	 */
	$error = (string) apply_filters( 'wpmt_upload_check_error', $error, $file );

	if ( '' !== $error ) {
		$file['error'] = $error;
	}
	return $file;
}

/**
 * Why an uploaded file breaks the Upload Rules, or '' if it doesn't (or isn't an image).
 *
 * @param array $file Uploaded file.
 * @return string
 */
function wpmt_upload_check_error( $file ) {
	$rules = wpmt_upload_rules_settings();
	$name  = isset( $file['name'] ) ? (string) $file['name'] : '';

	// Type from the file's content, and from its extension (checked against all known types, not only allowed ones).
	$real_mime = wp_get_image_mime( $file['tmp_name'] );
	$ext_info  = wp_check_filetype( $name, wp_get_mime_types() );
	$ext_mime  = $ext_info['type'];

	$is_image = $real_mime || ( $ext_mime && 0 === strpos( $ext_mime, 'image/' ) );
	if ( ! $is_image ) {
		return '';
	}

	// #5: blocked types. Checking both catches e.g. a GIF renamed to .jpg.
	$types = wpmt_upload_rules_types();
	foreach ( array_filter( array( $real_mime, $ext_mime ) ) as $mime ) {
		if ( in_array( $mime, $rules['blocked_types'], true ) ) {
			$label = isset( $types[ $mime ] ) ? $types[ $mime ]['label'] : $mime;
			/* translators: %s: image type, e.g. GIF. */
			return sprintf( __( '%s images can\'t be uploaded on this site.', 'wp-media-toolkit' ), $label );
		}
	}

	// #6: file size.
	if ( $rules['max_file_size'] > 0 ) {
		$bytes = isset( $file['size'] ) ? (int) $file['size'] : (int) filesize( $file['tmp_name'] );
		$max   = (int) round( (float) $rules['max_file_size'] * MB_IN_BYTES );
		if ( $bytes > $max ) {
			return sprintf(
				/* translators: 1: file size of the image, 2: largest size allowed. Both like "2.5 MB". */
				__( 'This image is %1$s. The largest image you can upload is %2$s.', 'wp-media-toolkit' ),
				size_format( $bytes, 1 ),
				size_format( $max, 1 )
			);
		}
	}

	// #7: dimensions.
	return wpmt_upload_check_dimensions( $file['tmp_name'], $rules );
}

/**
 * Check the image's width and height against the minimum and maximum.
 * If the dimensions can't be read (e.g. a type PHP doesn't know), the image is let through.
 *
 * @param string $path  Path to the uploaded file.
 * @param array  $rules Upload Rules settings.
 * @return string Error message, or ''.
 */
function wpmt_upload_check_dimensions( $path, $rules ) {
	$limits = array_map( 'absint', array( $rules['min_width'], $rules['min_height'], $rules['max_width'], $rules['max_height'] ) );
	if ( 0 === max( $limits ) ) {
		return '';
	}

	$info = wp_getimagesize( $path );
	if ( ! $info || empty( $info[0] ) || empty( $info[1] ) ) {
		return '';
	}

	list( $min_w, $min_h, $max_w, $max_h ) = $limits;
	$width  = (int) $info[0];
	$height = (int) $info[1];
	$needs  = array();

	if ( $min_w && $width < $min_w ) {
		/* translators: %s: number of pixels. */
		$needs[] = sprintf( __( 'at least %s px wide', 'wp-media-toolkit' ), number_format_i18n( $min_w ) );
	}
	if ( $min_h && $height < $min_h ) {
		/* translators: %s: number of pixels. */
		$needs[] = sprintf( __( 'at least %s px high', 'wp-media-toolkit' ), number_format_i18n( $min_h ) );
	}
	if ( $max_w && $width > $max_w ) {
		/* translators: %s: number of pixels. */
		$needs[] = sprintf( __( 'at most %s px wide', 'wp-media-toolkit' ), number_format_i18n( $max_w ) );
	}
	if ( $max_h && $height > $max_h ) {
		/* translators: %s: number of pixels. */
		$needs[] = sprintf( __( 'at most %s px high', 'wp-media-toolkit' ), number_format_i18n( $max_h ) );
	}

	if ( ! $needs ) {
		return '';
	}
	return sprintf(
		/* translators: 1: image width, 2: image height, 3: list of rules, e.g. "at least 800 px wide and at most 4,000 px high". */
		__( 'This image is %1$s × %2$s px. Images must be %3$s.', 'wp-media-toolkit' ),
		number_format_i18n( $width ),
		number_format_i18n( $height ),
		wp_sprintf_l( '%l', $needs )
	);
}
