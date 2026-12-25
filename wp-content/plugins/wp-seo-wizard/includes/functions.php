<?php
/**
 * General helpers used by the admin and the front end.
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Capability needed to use WP SEO Wizard.
 *
 * @return string
 */
function wpsw_capability() {
	/**
	 * Filters the capability needed to open and save WP SEO Wizard screens.
	 *
	 * @param string $capability Default 'manage_options'.
	 */
	return (string) apply_filters( 'wpsw_capability', 'manage_options' );
}

/**
 * All plugin settings (one option, array). Empty until features add settings.
 *
 * @return array
 */
function wpsw_get_settings() {
	$settings = get_option( 'wpsw_settings', array() );
	return is_array( $settings ) ? $settings : array();
}
