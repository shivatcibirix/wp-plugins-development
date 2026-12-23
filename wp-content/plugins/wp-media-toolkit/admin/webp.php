<?php
/**
 * WebP Conversion tab: save handler for the settings.
 *
 * Goes through admin-post.php and redirects back to the tab with a message.
 * Settings format: see includes/webp.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_wpmt_save_webp', 'wpmt_handle_save_webp' );

/**
 * Save the WebP settings form.
 */
function wpmt_handle_save_webp() {
	wpmt_verify_request( 'wpmt_save_webp' );

	$settings = wpmt_webp_settings();

	$settings['enabled'] = ! empty( $_POST['enabled'] );
	$settings['serve']   = ! empty( $_POST['serve'] );

	$types             = isset( $_POST['types'] ) && is_array( $_POST['types'] )
		? array_map( 'sanitize_text_field', wp_unslash( $_POST['types'] ) )
		: array();
	$settings['types'] = array_values( array_intersect( array_keys( wpmt_webp_source_types() ), $types ) );

	// Sizes: ticked boxes are sent; everything else known is skipped.
	$sizes                  = isset( $_POST['sizes'] ) && is_array( $_POST['sizes'] )
		? array_map( 'sanitize_text_field', wp_unslash( $_POST['sizes'] ) )
		: array();
	$settings['skip_sizes'] = array_values( array_diff( array_keys( wpmt_webp_size_choices() ), $sizes ) );

	if ( $settings['enabled'] && ! $settings['types'] ) {
		wpmt_redirect( 'webp', 'webp_error_types' );
	}
	if ( $settings['enabled'] && count( $settings['skip_sizes'] ) === count( wpmt_webp_size_choices() ) ) {
		wpmt_redirect( 'webp', 'webp_error_sizes' );
	}

	wpmt_update_setting( 'webp', $settings );

	/**
	 * Fires after the WebP settings are saved.
	 *
	 * @param array $settings Saved wpmt_settings['webp'].
	 */
	do_action( 'wpmt_webp_settings_saved', $settings );

	wpmt_redirect( 'webp', 'webp_saved', 'settings' );
}
