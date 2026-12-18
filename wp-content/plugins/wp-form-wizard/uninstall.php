<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Data is removed ONLY if "delete_data_on_uninstall" is enabled in wpfw_settings,
 * so forms and entries are not lost by accident.
 *
 * For now there is no switch for it: the owner decided on 2026-12-03 to keep all data when the plugin
 * is deleted, and wpfw_remove_retired_settings() removes any old value. To offer the choice again,
 * add the setting back to wpfw_settings_sections() and take it out of wpfw_retired_settings().
 *
 * @package WP_Form_Wizard
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wpfw_settings = get_option( 'wpfw_settings', array() );

if ( empty( $wpfw_settings['delete_data_on_uninstall'] ) ) {
	return;
}

global $wpdb;

foreach ( array( 'forms', 'form_meta', 'entries', 'entry_details' ) as $wpfw_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wpfw_{$wpfw_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

delete_option( 'wpfw_settings' );
delete_option( 'wpfw_db_version' );
