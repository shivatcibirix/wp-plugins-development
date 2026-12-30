<?php
/**
 * Saves the on/off switches of the Tweaks tab (WordPress Settings API).
 *
 * The form posts to options.php, which checks the nonce and the capability.
 *
 * @package WP_Tweaks_Wizard
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_init', 'wptw_register_settings' );
add_filter( 'option_page_capability_wptw_tweaks', 'wptw_capability' );

/**
 * Register the option that holds the switches.
 */
function wptw_register_settings() {
	register_setting(
		'wptw_tweaks',
		'wptw_tweaks',
		array(
			'type'              => 'array',
			'default'           => array(),
			'sanitize_callback' => 'wptw_sanitize_tweaks',
		)
	);
}

/**
 * Keep only the slugs of tweaks that exist.
 *
 * @param mixed $value Submitted slugs; null when every switch is off.
 * @return array
 */
function wptw_sanitize_tweaks( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}
	$value = array_filter( $value, 'is_string' );
	return array_values( array_intersect( array_keys( wptw_get_tweaks() ), $value ) );
}
