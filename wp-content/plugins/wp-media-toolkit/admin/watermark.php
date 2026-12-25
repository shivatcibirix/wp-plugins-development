<?php
/**
 * Watermark tab: save handler for the settings (#17) and the tab's scripts.
 *
 * Text watermarks: the browser draws the text as a transparent PNG (admin/js/watermark.js) and posts it
 * as a data URL in 'text_png'. Image watermarks: the browser sends the chosen file as a PNG in 'image_png'
 * (not a Media Library item). Both are checked, re-encoded with GD and saved in uploads/wp-media-toolkit/watermark/
 * (admin/watermark-image.php).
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
	$img_png  = isset( $_POST['image_png'] ) ? sanitize_text_field( wp_unslash( $_POST['image_png'] ) ) : '';
	// phpcs:enable

	$posted['skip_sizes'] = array_values( array_diff( array_keys( wpmt_webp_size_choices() ), $sizes ) );
	$posted['text_file']  = $old['text_file'];
	$posted['image_file'] = $old['image_file'];
	$posted['image_id']   = 0; // The watermark image is no longer a Media Library item (before 0.19.0 it was).
	$settings             = wpmt_sanitize_watermark_settings( $posted );

	if ( 'text' === $settings['type'] ) {
		if ( '' === trim( $settings['text'] ) ) {
			wpmt_redirect( 'watermark', 'watermark_error_text' );
		}
		if ( '' !== $text_png ) {
			$file = wpmt_watermark_save_data_url( $text_png, 'text', 6000, 2000 );
			if ( '' === $file ) {
				wpmt_redirect( 'watermark', 'watermark_error_draw' );
			}
			$settings['text_file'] = $file;
		} elseif ( wpmt_watermark_text_changed( $old, $settings ) || ! $old['text_file'] ) {
			// The browser must draw the new text (JavaScript turned off?).
			wpmt_redirect( 'watermark', 'watermark_error_draw' );
		}
	} elseif ( '' !== $img_png ) {
		$file = wpmt_watermark_save_data_url( $img_png, 'image', WPMT_WATERMARK_IMAGE_MAX, WPMT_WATERMARK_IMAGE_MAX );
		if ( '' === $file ) {
			wpmt_redirect( 'watermark', 'watermark_error_file' );
		}
		$settings['image_file'] = $file;
	} elseif ( ! $settings['image_file'] ) {
		wpmt_redirect( 'watermark', 'watermark_error_image' );
	}
	if ( ! $settings['types'] ) {
		wpmt_redirect( 'watermark', 'watermark_error_types' );
	}

	// Old watermark pictures are not needed any more.
	foreach ( array( 'text_file', 'image_file' ) as $key ) {
		if ( $old[ $key ] && $old[ $key ] !== $settings[ $key ] ) {
			wp_delete_file( wpmt_watermark_dir( 'watermark' ) . '/' . wp_basename( $old[ $key ] ) );
		}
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
 * Scripts for the Watermark settings: reading the watermark image, live preview, drawing the text.
 *
 * @param string $hook Current admin page hook.
 */
function wpmt_watermark_assets( $hook ) {
	if ( 'media_page_' . WPMT_PAGE !== $hook || 'watermark' !== wpmt_current_tab() ) {
		return;
	}
	wp_enqueue_script( 'wpmt-watermark', WPMT_URL . 'admin/js/watermark.js', array( 'jquery' ), WPMT_VERSION, true );
	wp_localize_script(
		'wpmt-watermark',
		'wpmtWatermark',
		array(
			'fonts' => wp_list_pluck( wpmt_watermark_fonts(), 'stack' ),
			'i18n'  => array(
				'badType'  => __( 'Please choose a PNG, JPEG or WebP image.', 'wp-media-toolkit' ),
				'tooBig'   => __( 'This file is too big (more than 20 MB).', 'wp-media-toolkit' ),
				'readFail' => __( 'This image could not be read. Please try another file.', 'wp-media-toolkit' ),
			),
		)
	);
}
