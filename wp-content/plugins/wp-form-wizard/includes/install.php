<?php
/**
 * Activation, deactivation and database tables.
 *
 * Tables:
 *   {prefix}wpfw_forms          One row per form. Fields + settings stored as JSON.
 *   {prefix}wpfw_form_meta      Extra per-form data (notifications, integrations...) without schema changes.
 *   {prefix}wpfw_entries        One row per submission. Full response stored as JSON snapshot.
 *   {prefix}wpfw_entry_details  One row per field value of a submission (for search, filter, sort, export).
 *                               Also the CRM results of an entry: field_name "crm:{slug}" (see includes/entry-crm.php).
 *
 * To change a table: edit the SQL below and bump WPFW_DB_VERSION in the main file.
 * dbDelta() will add new columns/indexes on next page load (it never drops columns).
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Runs on plugin activation.
 */
function wpfw_activate() {
	wpfw_create_tables();

	// Global plugin settings (only added if not already present). Missing keys use
	// wpfw_default_global_settings(), so an empty array is enough.
	add_option( 'wpfw_settings', array() );
}

/**
 * Runs on plugin deactivation. Data is kept; see uninstall.php for removal.
 */
function wpfw_deactivate() {
	// Nothing yet. Clear scheduled events here if any are added later.
}

/**
 * Re-run table creation when WPFW_DB_VERSION changes (plugin updated without reactivation).
 */
function wpfw_maybe_upgrade() {
	if ( get_option( 'wpfw_db_version' ) !== WPFW_DB_VERSION ) {
		wpfw_create_tables();
	}
}
add_action( 'plugins_loaded', 'wpfw_maybe_upgrade' );

/**
 * Settings that are no longer on the Settings screen (owner's decision, 2026-12-03).
 * Their fixed values are the defaults in wpfw_default_global_settings().
 *
 * @return array Setting keys.
 */
function wpfw_retired_settings() {
	return array(
		'entries_per_page',             // Entries list: always 20 (filter: wpfw_entries_per_page).
		'save_ip_address',              // Always saved.
		'save_user_agent',              // Always saved.
		'default_submit_text',          // Each form has its own text (Submit Button settings in the editor).
		'default_confirmation_message', // Same.
		'delete_data_on_uninstall',     // Data is never deleted on uninstall for now.
	);
}

/**
 * Remove values of retired settings that were saved earlier, so the fixed defaults apply.
 * For example a saved "save_ip_address = 0" would otherwise keep IP addresses from being saved.
 * Runs on every load but only writes to the database when an old key is still there.
 */
function wpfw_remove_retired_settings() {
	$saved = get_option( 'wpfw_settings', array() );
	if ( ! is_array( $saved ) ) {
		return;
	}

	$old = array_intersect_key( $saved, array_flip( wpfw_retired_settings() ) );
	if ( $old ) {
		update_option( 'wpfw_settings', array_diff_key( $saved, $old ) );
	}
}
add_action( 'plugins_loaded', 'wpfw_remove_retired_settings' );

/**
 * Create / update custom tables.
 *
 * dbDelta rules: one column per line, two spaces after "PRIMARY KEY", use "KEY" not "INDEX".
 */
function wpfw_create_tables() {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$charset_collate = $wpdb->get_charset_collate();

	$forms         = wpfw_table( 'forms' );
	$form_meta     = wpfw_table( 'form_meta' );
	$entries       = wpfw_table( 'entries' );
	$entry_details = wpfw_table( 'entry_details' );

	wpfw_remove_retired_db_items();

	$sql = array();

	$sql[] = "CREATE TABLE {$forms} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		title varchar(255) NOT NULL DEFAULT '',
		status varchar(20) NOT NULL DEFAULT 'draft',
		fields longtext NULL,
		settings longtext NULL,
		created_by bigint(20) unsigned NOT NULL DEFAULT 0,
		created_at datetime NULL DEFAULT NULL,
		updated_at datetime NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY status (status)
	) {$charset_collate};";

	$sql[] = "CREATE TABLE {$form_meta} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		form_id bigint(20) unsigned NOT NULL,
		meta_key varchar(191) NOT NULL DEFAULT '',
		meta_value longtext NULL,
		PRIMARY KEY  (id),
		KEY form_meta_key (form_id,meta_key)
	) {$charset_collate};";

	$sql[] = "CREATE TABLE {$entries} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		form_id bigint(20) unsigned NOT NULL,
		response longtext NULL,
		status varchar(20) NOT NULL DEFAULT 'unread',
		is_favourite tinyint(1) NOT NULL DEFAULT 0,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		ip_address varchar(45) NOT NULL DEFAULT '',
		user_agent varchar(255) NOT NULL DEFAULT '',
		source_url text NULL,
		utm_source varchar(255) NOT NULL DEFAULT '',
		utm_medium varchar(255) NOT NULL DEFAULT '',
		utm_campaign varchar(255) NOT NULL DEFAULT '',
		utm_term varchar(255) NOT NULL DEFAULT '',
		utm_content varchar(255) NOT NULL DEFAULT '',
		click_id varchar(255) NOT NULL DEFAULT '',
		click_type varchar(50) NOT NULL DEFAULT '',
		captcha_score decimal(3,2) NULL DEFAULT NULL,
		attribution longtext NULL,
		tracking longtext NULL,
		created_at datetime NULL DEFAULT NULL,
		updated_at datetime NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY form_status (form_id,status),
		KEY created_at (created_at),
		KEY form_utm_source (form_id,utm_source(191)),
		KEY form_utm_campaign (form_id,utm_campaign(191))
	) {$charset_collate};";

	$sql[] = "CREATE TABLE {$entry_details} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		form_id bigint(20) unsigned NOT NULL,
		entry_id bigint(20) unsigned NOT NULL,
		field_name varchar(191) NOT NULL DEFAULT '',
		sub_field_name varchar(191) NOT NULL DEFAULT '',
		field_value longtext NULL,
		PRIMARY KEY  (id),
		KEY entry_id (entry_id),
		KEY form_field (form_id,field_name)
	) {$charset_collate};";

	foreach ( $sql as $query ) {
		dbDelta( $query );
	}

	update_option( 'wpfw_db_version', WPFW_DB_VERSION );
}

/**
 * Remove database items that an earlier DB version created and that are no longer used.
 * dbDelta() only adds, so these are removed here. Runs before dbDelta() on activation and on every DB upgrade;
 * each step checks first, so running it again does nothing.
 *
 * DB 1.1.0 (2026-12-14) added, and 1.2.0 removes (owner's decision: CRM data goes in wpfw_entry_details):
 *   - the column wpfw_entries.crm_status and its index form_crm_status
 *   - the table wpfw_entry_meta (dropped only when it is empty, so no data can be lost)
 *
 * DB 1.3.0 (2026-12-14) removes the column wpfw_entries.serial_number and its index form_serial (owner's decision:
 * the entry ID is the only entry number, everywhere). The serial number was only a per-form count, so no data is lost.
 */
function wpfw_remove_retired_db_items() {
	global $wpdb;

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
	$entries = wpfw_table( 'entries' );
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $entries ) ) ) === $entries ) {
		if ( $wpdb->get_var( "SHOW INDEX FROM {$entries} WHERE Key_name = 'form_crm_status'" ) ) {
			$wpdb->query( "ALTER TABLE {$entries} DROP INDEX form_crm_status" );
		}
		if ( $wpdb->get_var( "SHOW COLUMNS FROM {$entries} LIKE 'crm_status'" ) ) {
			$wpdb->query( "ALTER TABLE {$entries} DROP COLUMN crm_status" );
		}
		if ( $wpdb->get_var( "SHOW INDEX FROM {$entries} WHERE Key_name = 'form_serial'" ) ) {
			$wpdb->query( "ALTER TABLE {$entries} DROP INDEX form_serial" );
		}
		if ( $wpdb->get_var( "SHOW COLUMNS FROM {$entries} LIKE 'serial_number'" ) ) {
			$wpdb->query( "ALTER TABLE {$entries} DROP COLUMN serial_number" );
		}
	}

	$entry_meta = wpfw_table( 'entry_meta' );
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $entry_meta ) ) ) === $entry_meta
		&& 0 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$entry_meta}" ) ) {
		$wpdb->query( "DROP TABLE {$entry_meta}" );
	}
	// phpcs:enable
}
