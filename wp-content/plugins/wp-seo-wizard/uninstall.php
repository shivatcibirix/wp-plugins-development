<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes its settings.
 *
 * @package WP_SEO_Wizard
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wpsw_settings' );
