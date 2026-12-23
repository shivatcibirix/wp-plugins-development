<?php
/**
 * Watermark tab: save handler for the settings (#17) and the tab's scripts.
 *
 * Text watermarks: the browser draws the text as a transparent PNG (admin/js/watermark.js) and posts it
 * as a data URL in 'text_png'. It is checked, re-encoded with GD and saved in uploads/wp-media-toolkit/watermark/.
 * Settings format: see includes/watermark.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_wpmt_save_watermark', 'wpmt_handle_save_watermark' );
add_action( 'admin_enqueue_scripts', 'wpmt_watermark_assets' );

/**
 * Save the Watermark settings form.
 */
function wpmt_handle_save_watermark() {
	wpmt_verify_request( 'wpmt_save_watermark' );

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in wpmt_verify_request().
	$old      = wpmt_watermark_settings();
	$posted   = isset( $_POST['wm'] ) && is_array( $_POST['wm'] ) ? wp_unslash( $_POST['wm'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned field by field below.
	$sizes    = isset( $_POST['sizes'] ) && is_array( $_POST['sizes'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['sizes'] ) ) : array();
	$text_png = isset( $_POST['text_png'] ) ? sanitize_text_field( wp_unslash( $_POST['text_png'] ) ) : '';
	// phpcs:enable

	$posted['skip_sizes'] = array_values( array_diff( array_keys( wpmt_webp_size_choices() ), $sizes ) );
	$posted['text_file']  = $old['text_file'];
	$settings             = wpmt_sanitize_watermark_settings( $posted );

	if ( 'text' === $settings['type'] ) {
		if ( '' === trim( $settings['text'] ) ) {
			wpmt_redirect( 'watermark', 'watermark_error_text' );
		}
		if ( '' !== $text_png ) {
			$file = wpmt_watermark_save_text_png( $text_png );
			if ( '' === $file ) {
				wpmt_redirect( 'watermark', 'watermark_error_draw' );
			}
			$settings['text_file'] = $file;
		} elseif ( wpmt_watermark_text_changed( $old, $settings ) || ! $old['text_file'] ) {
			// The browser must draw the new text (JavaScript turned off?).
			wpmt_redirect( 'watermark', 'watermark_error_draw' );
		}
	} elseif ( ! $settings['image_id'] ) {
		wpmt_redirect( 'watermark', 'watermark_error_image' );
	}
	if ( ! $settings['types'] ) {
		wpmt_redirect( 'watermark', 'watermark_error_types' );
	}

	// Old text images are not needed any more.
	if ( $old['text_file'] && $old['text_file'] !== $settings['text_file'] ) {
		wp_delete_file( wpmt_watermark_dir( 'watermark' ) . '/' . wp_basename( $old['text_file'] ) );
	}

	wpmt_update_setting( 'watermark', $settings );
	// A new watermark image never keeps a watermark itself.
	wpmt_watermark_release_site_images();

	/**
	 * Fires after the Watermark settings are saved.
	 *
	 * @param array $settings Saved wpmt_settings['watermark'].
	 */
	do_action( 'wpmt_watermark_settings_saved', $settings );

	wpmt_redirect( 'watermark', 'watermark_saved', 'settings' );
}

/**
 * Did anything that changes the drawn text change?
 *
 * @param array $old Old settings.
 * @param array $new New settings.
 * @return bool
 */
function wpmt_watermark_text_changed( $old, $new ) {
	foreach ( array( 'text', 'font', 'bold', 'color', 'shadow' ) as $key ) {
		if ( $old[ $key ] !== $new[ $key ] ) {
			return true;
		}
	}
	return false;
}

/**
 * Check the PNG drawn by the browser, re-encode it with GD (drops anything that isn't the picture) and save it.
 *
 * @param string $data_url 'data:image/png;base64,...'.
 * @return string File name in wpmt_watermark_dir( 'watermark' ), or '' on failure.
 */
function wpmt_watermark_save_text_png( $data_url ) {
	if ( ! wpmt_watermark_gd_supported() || strlen( $data_url ) > 4 * MB_IN_BYTES
		|| ! preg_match( '#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $data_url, $match ) ) {
		return '';
	}
	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decoding the posted image.
	$binary = base64_decode( $match[1], true );
	$info   = $binary ? @getimagesizefromstring( $binary ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid data returns false.
	if ( ! $info || IMAGETYPE_PNG !== $info[2] || $info[0] > 6000 || $info[1] > 2000 ) {
		return '';
	}
	$image = @imagecreatefromstring( $binary ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid data returns false.
	$dir   = wpmt_watermark_dir( 'watermark' );
	if ( ! $image || ! wp_mkdir_p( $dir ) ) {
		return '';
	}

	$name = 'text-' . substr( md5( $binary ), 0, 12 ) . '.png';
	imagesavealpha( $image, true );
	$ok = imagepng( $image, $dir . '/' . $name );
	return $ok ? $name : '';
}

/**
 * Scripts for the Watermark settings: media picker, live preview, drawing the text.
 *
 * @param string $hook Current admin page hook.
 */
function wpmt_watermark_assets( $hook ) {
	if ( 'media_page_' . WPMT_PAGE !== $hook || 'watermark' !== wpmt_current_tab() ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'wpmt-watermark', WPMT_URL . 'admin/js/watermark.js', array( 'jquery' ), WPMT_VERSION, true );
	wp_localize_script(
		'wpmt-watermark',
		'wpmtWatermark',
		array(
			'fonts' => wp_list_pluck( wpmt_watermark_fonts(), 'stack' ),
			'i18n'  => array(
				'choose' => __( 'Choose a watermark image', 'wp-media-toolkit' ),
				'use'    => __( 'Use this image', 'wp-media-toolkit' ),
			),
		)
	);
}
