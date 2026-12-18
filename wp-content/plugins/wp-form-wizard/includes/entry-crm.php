<?php
/**
 * CRM results of an entry (a lead can be sent to several CRMs).
 *
 * Stored in wpfw_entry_details (owner's decision, 2026-12-14), one row per CRM and item:
 *
 *   field_name     sub_field_name   field_value
 *   crm:hubspot    status           sent                    pending | sent | failed | skipped
 *   crm:hubspot    remote_id        12345                   the lead's ID in the CRM ('' when unknown)
 *   crm:hubspot    attempts         1                       how often sending was tried ("sent" / "failed")
 *   crm:hubspot    last_attempt     2026-12-14 10:00:00
 *   crm:hubspot    log              [{"time":...,"status":...,"message":...,"response":...}]   JSON, newest last, max 20
 *
 * The ":" in field_name keeps these rows apart from form values: form field names can't contain ":"
 * (rule in wpfw_sanitize_input_field(), includes/fields.php). The Entries search skips rows with ":" in field_name.
 * Deleting an entry or a form deletes these rows with the other entry_details rows.
 *
 * Save results only with wpfw_save_entry_crm(). Never put API keys or passwords in a log message or response.
 *
 * Find leads whose sending failed in any CRM:
 *   SELECT DISTINCT entry_id FROM wp_wpfw_entry_details
 *   WHERE form_id = 9 AND field_name LIKE 'crm:%' AND sub_field_name = 'status' AND field_value = 'failed';
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Statuses of a lead in one CRM.
 *
 * @return string[]
 */
function wpfw_crm_statuses() {
	return array( 'pending', 'sent', 'failed', 'skipped' );
}

/**
 * Clean a CRM slug: lowercase letters, numbers, _ and -; max 50 characters. Example: "HubSpot" => "hubspot".
 *
 * @param string $crm CRM name or slug.
 * @return string
 */
function wpfw_sanitize_crm_slug( $crm ) {
	return substr( sanitize_key( (string) $crm ), 0, 50 );
}

/**
 * The CRM result of an entry for one CRM, or null when this CRM has no result for it.
 *
 * @param int    $entry_id Entry ID.
 * @param string $crm      CRM slug.
 * @return array|null array( crm, status, remote_id, attempts, last_attempt, log ).
 */
function wpfw_get_entry_crm( $entry_id, $crm ) {
	$crm  = wpfw_sanitize_crm_slug( $crm );
	$crms = wpfw_get_entry_crms( $entry_id );

	return isset( $crms[ $crm ] ) ? $crms[ $crm ] : null;
}

/**
 * All CRM results of an entry, keyed by CRM slug:
 * array( 'hubspot' => array( 'crm' => 'hubspot', 'status' => 'sent', 'remote_id' => '12345', 'attempts' => 1, ... ) ).
 *
 * @param int $entry_id Entry ID.
 * @return array
 */
function wpfw_get_entry_crms( $entry_id ) {
	global $wpdb;

	$table = wpfw_table( 'entry_details' );
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT field_name, sub_field_name, field_value FROM {$table} WHERE entry_id = %d AND field_name LIKE %s ORDER BY id ASC", absint( $entry_id ), $wpdb->esc_like( 'crm:' ) . '%' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	$crms = array();
	foreach ( $rows as $row ) {
		$crm = substr( $row->field_name, 4 );
		if ( ! isset( $crms[ $crm ] ) ) {
			$crms[ $crm ] = wpfw_empty_crm_record( $crm );
		}

		switch ( $row->sub_field_name ) {
			case 'attempts':
				$crms[ $crm ]['attempts'] = (int) $row->field_value;
				break;
			case 'log':
				$log                 = json_decode( (string) $row->field_value, true );
				$crms[ $crm ]['log'] = is_array( $log ) ? $log : array();
				break;
			case 'status':
			case 'remote_id':
			case 'last_attempt':
				$crms[ $crm ][ $row->sub_field_name ] = (string) $row->field_value;
				break;
		}
	}

	return $crms;
}

/**
 * Save the result of sending an entry to one CRM.
 *
 * Example:
 *   wpfw_save_entry_crm( $entry_id, 'hubspot', 'pending' );                       // queued
 *   wpfw_save_entry_crm( $entry_id, 'hubspot', 'sent', array( 'remote_id' => '12345', 'message' => 'Contact created' ) );
 *   wpfw_save_entry_crm( $entry_id, 'zoho', 'failed', array( 'message' => 'HTTP 401', 'response' => $body ) );
 *
 * @param int    $entry_id Entry ID.
 * @param string $crm      CRM slug, e.g. "hubspot".
 * @param string $status   pending | sent | failed | skipped.
 * @param array  $args     Optional: remote_id (string), message (string), response (array or string).
 * @return bool
 */
function wpfw_save_entry_crm( $entry_id, $crm, $status, $args = array() ) {
	$crm   = wpfw_sanitize_crm_slug( $crm );
	$entry = wpfw_get_entry( $entry_id );
	if ( ! $entry || '' === $crm || ! in_array( $status, wpfw_crm_statuses(), true ) ) {
		return false;
	}

	$now    = current_time( 'mysql' );
	$record = wpfw_get_entry_crm( $entry->id, $crm );
	$record = $record ? $record : wpfw_empty_crm_record( $crm );

	$record['status'] = $status;

	if ( isset( $args['remote_id'] ) && is_scalar( $args['remote_id'] ) && '' !== (string) $args['remote_id'] ) {
		$record['remote_id'] = mb_substr( sanitize_text_field( (string) $args['remote_id'] ), 0, 191 );
	}

	// "sent" and "failed" mean sending was tried; "pending" and "skipped" don't count as an attempt.
	if ( in_array( $status, array( 'sent', 'failed' ), true ) ) {
		$record['attempts']     = (int) $record['attempts'] + 1;
		$record['last_attempt'] = $now;
	}

	$log = array(
		'time'    => $now,
		'status'  => $status,
		'message' => isset( $args['message'] ) && is_scalar( $args['message'] ) ? mb_substr( sanitize_text_field( (string) $args['message'] ), 0, 1000 ) : '',
	);
	if ( isset( $args['response'] ) ) {
		$log['response'] = is_array( $args['response'] )
			? wpfw_sanitize_tracking_array( $args['response'] )
			: mb_substr( wp_strip_all_tags( wp_check_invalid_utf8( (string) $args['response'] ) ), 0, 5000 );
	}

	/**
	 * Filter the number of log lines kept per CRM and entry (oldest are removed first).
	 *
	 * @param int    $limit Default 20.
	 * @param string $crm   CRM slug.
	 */
	$limit         = max( 1, (int) apply_filters( 'wpfw_crm_log_limit', 20, $crm ) );
	$record['log'] = array_slice( array_merge( (array) $record['log'], array( $log ) ), -$limit );

	$values = array(
		'status'       => $record['status'],
		'remote_id'    => $record['remote_id'],
		'attempts'     => (string) $record['attempts'],
		'last_attempt' => $record['last_attempt'],
		'log'          => wp_json_encode( $record['log'] ),
	);

	foreach ( $values as $sub_field_name => $value ) {
		if ( ! wpfw_set_entry_detail( $entry, 'crm:' . $crm, $sub_field_name, $value ) ) {
			return false;
		}
	}

	do_action( 'wpfw_entry_crm_saved', (int) $entry->id, $crm, $record );

	return true;
}

/**
 * A CRM record with nothing in it yet.
 *
 * @param string $crm CRM slug.
 * @return array
 */
function wpfw_empty_crm_record( $crm ) {
	return array(
		'crm'          => $crm,
		'status'       => '',
		'remote_id'    => '',
		'attempts'     => 0,
		'last_attempt' => '',
		'log'          => array(),
	);
}

/**
 * Add or change one wpfw_entry_details row of an entry (used for plugin data such as CRM results).
 *
 * @param object $entry          Entry row.
 * @param string $field_name     Field name, e.g. "crm:hubspot".
 * @param string $sub_field_name Sub field name, e.g. "status".
 * @param string $value          Value.
 * @return bool
 */
function wpfw_set_entry_detail( $entry, $field_name, $sub_field_name, $value ) {
	global $wpdb;

	$table = wpfw_table( 'entry_details' );
	$id    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE entry_id = %d AND field_name = %s AND sub_field_name = %s ORDER BY id DESC LIMIT 1", $entry->id, $field_name, $sub_field_name ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	if ( $id ) {
		return false !== $wpdb->update( $table, array( 'field_value' => (string) $value ), array( 'id' => $id ) );
	}

	return (bool) $wpdb->insert(
		$table,
		array(
			'form_id'        => (int) $entry->form_id,
			'entry_id'       => (int) $entry->id,
			'field_name'     => $field_name,
			'sub_field_name' => $sub_field_name,
			'field_value'    => (string) $value,
		)
	);
}

/**
 * Display name of a CRM, e.g. "hubspot" => "HubSpot". Unknown slugs: "my_crm" => "My Crm".
 *
 * @param string $crm CRM slug.
 * @return string
 */
function wpfw_crm_label( $crm ) {
	/**
	 * Filter the display names of CRMs (slug => name).
	 *
	 * @param array $labels Labels.
	 */
	$labels = apply_filters(
		'wpfw_crm_labels',
		array(
			'hubspot'    => 'HubSpot',
			'zoho'       => 'Zoho CRM',
			'salesforce' => 'Salesforce',
			'pipedrive'  => 'Pipedrive',
		)
	);

	return isset( $labels[ $crm ] ) ? $labels[ $crm ] : ucwords( str_replace( array( '_', '-' ), ' ', (string) $crm ) );
}

/**
 * Translated labels of the CRM statuses.
 *
 * @return array status => label.
 */
function wpfw_crm_status_labels() {
	return array(
		'pending' => __( 'Pending', 'wp-form-wizard' ),
		'sent'    => __( 'Sent', 'wp-form-wizard' ),
		'failed'  => __( 'Failed', 'wp-form-wizard' ),
		'skipped' => __( 'Skipped', 'wp-form-wizard' ),
	);
}

/**
 * Status badge HTML for a CRM status.
 *
 * @param string $status pending | sent | failed | skipped.
 * @return string Safe HTML.
 */
function wpfw_crm_status_badge( $status ) {
	$labels = wpfw_crm_status_labels();
	$status = isset( $labels[ $status ] ) ? $status : 'pending';

	return sprintf( '<span class="wpfw-status wpfw-crm-status-%1$s">%2$s</span>', esc_attr( $status ), esc_html( $labels[ $status ] ) );
}
