<?php
/**
 * Image Sizes tab: form handlers (save the table, add a custom size, delete a custom size).
 *
 * All handlers go through admin-post.php and redirect back to the tab with a message.
 * Data format: see includes/image-sizes.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_wpmt_save_image_sizes', 'wpmt_handle_save_image_sizes' );
add_action( 'admin_post_wpmt_add_image_size', 'wpmt_handle_add_image_size' );
add_action( 'admin_post_wpmt_delete_image_size', 'wpmt_handle_delete_image_size' );

/**
 * Save the sizes table: on/off, width, height and crop for every size, and the name of custom sizes.
 */
function wpmt_handle_save_image_sizes() {
	wpmt_verify_request( 'wpmt_save_image_sizes' );

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized below.
	$posted   = isset( $_POST['sizes'] ) && is_array( $_POST['sizes'] ) ? wp_unslash( $_POST['sizes'] ) : array();
	$settings = wpmt_image_sizes_settings();

	$settings['disabled'] = array();

	// Loop over the registered sizes (not the posted keys), so only real sizes are saved.
	foreach ( wpmt_image_sizes_list() as $slug => $size ) {
		$input = isset( $posted[ $slug ] ) && is_array( $posted[ $slug ] ) ? $posted[ $slug ] : array();

		// An unticked checkbox is not sent at all, so "missing" means "off".
		if ( empty( $input['enabled'] ) ) {
			$settings['disabled'][] = $slug;
		}

		$width  = isset( $input['width'] ) ? absint( $input['width'] ) : $size['width'];
		$height = isset( $input['height'] ) ? absint( $input['height'] ) : $size['height'];
		$crop   = isset( $input['crop'] ) ? wpmt_sanitize_crop_key( $input['crop'] ) : $size['crop'];

		if ( 'none' === $size['crop_control'] ) {
			$crop = $size['crop'];
		} elseif ( 'simple' === $size['crop_control'] && '' !== $crop ) {
			$crop = 'center-center';
		}

		if ( in_array( $slug, wpmt_image_sizes_option_based(), true ) ) {
			// WordPress' own sizes: same options as Settings > Media.
			update_option( $slug . '_size_w', $width );
			update_option( $slug . '_size_h', $height );
			if ( 'thumbnail' === $slug ) {
				update_option( 'thumbnail_crop', '' === $crop ? 0 : 1 );
			}
		} elseif ( 'custom' === $size['source'] ) {
			// Rename: only the label changes, never the slug (existing files are stored under it).
			// An emptied name keeps the old one.
			$label = isset( $input['label'] ) ? sanitize_text_field( $input['label'] ) : '';
			if ( '' !== $label ) {
				$settings['custom'][ $slug ]['label'] = $label;
			}
			$settings['custom'][ $slug ]['width']  = $width;
			$settings['custom'][ $slug ]['height'] = $height;
			$settings['custom'][ $slug ]['crop']   = $crop;
		} else {
			// Theme/plugin size: store only if it differs from the original.
			$new      = array(
				'width'  => $width,
				'height' => $height,
				'crop'   => $crop,
			);
			$original = wpmt_image_sizes_original( $slug );
			if ( $original === $new ) {
				unset( $settings['overrides'][ $slug ] );
			} else {
				$settings['overrides'][ $slug ] = $new;
			}
		}
	}

	wpmt_update_setting( 'image_sizes', $settings );

	/**
	 * Fires after the Image Sizes table is saved.
	 *
	 * @param array $settings Saved wpmt_settings['image_sizes'].
	 */
	do_action( 'wpmt_image_sizes_saved', $settings );

	wpmt_redirect( 'image-sizes', 'sizes_saved' );
}

/**
 * Add a custom size. The slug is made from the name, e.g. "Hero Banner" => "hero-banner".
 */
function wpmt_handle_add_image_size() {
	wpmt_verify_request( 'wpmt_add_image_size' );

	$label  = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';
	$width  = isset( $_POST['width'] ) ? absint( $_POST['width'] ) : 0;
	$height = isset( $_POST['height'] ) ? absint( $_POST['height'] ) : 0;
	$crop   = isset( $_POST['crop'] ) ? wpmt_sanitize_crop_key( wp_unslash( $_POST['crop'] ) ) : '';
	$slug   = sanitize_key( sanitize_title( $label ) );

	if ( '' === $slug ) {
		wpmt_redirect( 'image-sizes', 'size_error_name', 'add' );
	}
	if ( in_array( $slug, wpmt_image_sizes_reserved(), true ) || array_key_exists( $slug, wp_get_registered_image_subsizes() ) ) {
		wpmt_redirect( 'image-sizes', 'size_error_exists', 'add' );
	}
	if ( 0 === $width && 0 === $height ) {
		wpmt_redirect( 'image-sizes', 'size_error_dims', 'add' );
	}

	$settings                    = wpmt_image_sizes_settings();
	$settings['custom'][ $slug ] = array(
		'label'  => $label,
		'width'  => $width,
		'height' => $height,
		'crop'   => $crop,
	);
	wpmt_update_setting( 'image_sizes', $settings );

	wpmt_redirect( 'image-sizes', 'size_added' );
}

/**
 * Delete a custom size (GET link with a nonce). Files already created stay on disk.
 */
function wpmt_handle_delete_image_size() {
	$slug = isset( $_GET['size'] ) ? sanitize_key( wp_unslash( $_GET['size'] ) ) : '';
	wpmt_verify_request( 'wpmt_delete_image_size_' . $slug );

	$settings = wpmt_image_sizes_settings();
	unset( $settings['custom'][ $slug ] );
	$settings['disabled'] = array_values( array_diff( $settings['disabled'], array( $slug ) ) );
	wpmt_update_setting( 'image_sizes', $settings );

	wpmt_redirect( 'image-sizes', 'size_deleted' );
}

/**
 * URL of the Delete link for a custom size.
 *
 * @param string $slug Size slug.
 * @return string
 */
function wpmt_delete_image_size_url( $slug ) {
	$url = add_query_arg(
		array(
			'action' => 'wpmt_delete_image_size',
			'size'   => $slug,
		),
		admin_url( 'admin-post.php' )
	);
	return wp_nonce_url( $url, 'wpmt_delete_image_size_' . $slug );
}
