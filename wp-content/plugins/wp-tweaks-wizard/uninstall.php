<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes its settings.
 *
 * @package WP_Tweaks_Wizard
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wptw_tweaks' ); // On/off switches.
