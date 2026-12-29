<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes its settings.
 *
 * @package WP_SEO_Wizard
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wpsw_settings' );
delete_option( 'wpsw_site_checks' );   // SEO Checklist > Whole Website: last results.
delete_option( 'wpsw_manual_checks' ); // SEO Checklist > Whole Website: ticked to-do items.
