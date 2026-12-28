<?php
/**
 * General helpers.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'wpmt_load_textdomain', 0 );

/**
 * Load translations from the plugin's languages/ folder (the plugin is not on WordPress.org, so WordPress would not find
 * them by itself). On 'init' (first), not earlier: WordPress 6.7+ warns about translations loaded before 'init'.
 */
function wpmt_load_textdomain() {
	load_plugin_textdomain( 'wp-media-toolkit', false, dirname( plugin_basename( WPMT_FILE ) ) . '/languages' );
}

/**
 * Capability needed to use the plugin's screens.
 *
 * @return string
 */
function wpmt_capability() {
	/**
	 * Filters the capability required to manage Media Toolkit.
	 *
	 * @param string $capability Default 'manage_options'.
	 */
	return apply_filters( 'wpmt_capability', 'manage_options' );
}

/**
 * Get all plugin settings (single option, one array key per tab).
 *
 * @return array
 */
function wpmt_get_settings() {
	$settings = get_option( 'wpmt_settings', array() );
	return is_array( $settings ) ? $settings : array();
}

/**
 * Get one section of the settings (e.g. 'image_sizes').
 *
 * @param string $key     Section key.
 * @param mixed  $default Value when the section is not saved yet.
 * @return mixed
 */
function wpmt_get_setting( $key, $default = null ) {
	$settings = wpmt_get_settings();
	return array_key_exists( $key, $settings ) ? $settings[ $key ] : $default;
}

/**
 * Save one section of the settings.
 *
 * @param string $key   Section key.
 * @param mixed  $value Already sanitized value.
 * @return bool
 */
function wpmt_update_setting( $key, $value ) {
	$settings         = wpmt_get_settings();
	$settings[ $key ] = $value;
	return update_option( 'wpmt_settings', $settings );
}
