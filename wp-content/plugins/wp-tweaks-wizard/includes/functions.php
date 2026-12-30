<?php
/**
 * General helpers used by both the admin and the front end.
 *
 * @package WP_Tweaks_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Capability needed to view and change this plugin's settings.
 *
 * @return string
 */
function wptw_capability() {
	/**
	 * Filters the capability needed to manage WP Tweaks Wizard.
	 *
	 * @param string $capability Capability name.
	 */
	return apply_filters( 'wptw_capability', 'manage_options' );
}
