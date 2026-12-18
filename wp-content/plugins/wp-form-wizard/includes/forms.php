<?php
/**
 * Forms: database functions (list, count, create, update, duplicate, delete).
 *
 * Used by the admin screens and available to developers, e.g.:
 *   $form_id = wpfw_create_form( array( 'title' => 'Contact' ) );
 *   wpfw_update_form( $form_id, array( 'status' => 'draft' ) );
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Available form statuses (key => label).
 *
 * @return array
 */
function wpfw_form_statuses() {
	return array(
		'published' => __( 'Published', 'wp-form-wizard' ),
		'draft'     => __( 'Draft', 'wp-form-wizard' ),
	);
}

/**
 * Shortcode for a form.
 *
 * @param int $form_id Form ID.
 * @return string
 */
function wpfw_get_shortcode( $form_id ) {
	return '[wp_form_wizard id="' . absint( $form_id ) . '"]';
}

/**
 * Build the WHERE clause for form list queries.
 *
 * @param array $args status, search.
 * @return array( string $where, array $params )
 */
function wpfw_forms_where( $args ) {
	global $wpdb;

	$where  = array( '1=1' );
	$params = array();

	if ( ! empty( $args['status'] ) ) {
		$where[]  = 'f.status = %s';
		$params[] = $args['status'];
	}

	if ( isset( $args['search'] ) && '' !== $args['search'] ) {
		$where[]  = '(f.title LIKE %s OR f.id = %d)';
		$params[] = '%' . $wpdb->esc_like( $args['search'] ) . '%';
		$params[] = absint( $args['search'] );
	}

	return array( 'WHERE ' . implode( ' AND ', $where ), $params );
}

/**
 * Get forms for the list, with entry counts.
 *
 * @param array $args status, search, orderby (id|title|created_at), order, per_page, page.
 * @return array Rows with extra props: entries_count, unread_count.
 */
function wpfw_get_forms( $args = array() ) {
	global $wpdb;

	$args = wp_parse_args(
		$args,
		array(
			'status'   => '',
			'search'   => '',
			'orderby'  => 'id',
			'order'    => 'DESC',
			'per_page' => 20,
			'page'     => 1,
		)
	);

	$forms_table   = wpfw_table( 'forms' );
	$entries_table = wpfw_table( 'entries' );

	list( $where, $params ) = wpfw_forms_where( $args );

	$orderby  = in_array( $args['orderby'], array( 'id', 'title', 'created_at' ), true ) ? $args['orderby'] : 'id';
	$order    = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';
	$per_page = max( 1, (int) $args['per_page'] );
	$offset   = ( max( 1, (int) $args['page'] ) - 1 ) * $per_page;

	$sql = "SELECT f.*,
			(SELECT COUNT(*) FROM {$entries_table} e WHERE e.form_id = f.id AND e.status != 'trashed') AS entries_count,
			(SELECT COUNT(*) FROM {$entries_table} e WHERE e.form_id = f.id AND e.status = 'unread') AS unread_count
		FROM {$forms_table} f
		{$where}
		ORDER BY f.{$orderby} {$order}
		LIMIT %d OFFSET %d";

	$params[] = $per_page;
	$params[] = $offset;

	return $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

/**
 * Count forms matching the list filters.
 *
 * @param array $args status, search.
 * @return int
 */
function wpfw_count_forms( $args = array() ) {
	global $wpdb;

	$table                  = wpfw_table( 'forms' );
	list( $where, $params ) = wpfw_forms_where( $args );
	$sql                    = "SELECT COUNT(*) FROM {$table} f {$where}";

	if ( $params ) {
		$sql = $wpdb->prepare( $sql, $params ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	return (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

/**
 * Number of forms per status, plus 'all'.
 *
 * @return array
 */
function wpfw_count_forms_by_status() {
	global $wpdb;

	$table  = wpfw_table( 'forms' );
	$counts = array( 'all' => 0 ) + array_fill_keys( array_keys( wpfw_form_statuses() ), 0 );
	$rows   = $wpdb->get_results( "SELECT status, COUNT(*) AS total FROM {$table} GROUP BY status" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	foreach ( $rows as $row ) {
		$counts[ $row->status ] = (int) $row->total;
		$counts['all']         += (int) $row->total;
	}

	return $counts;
}

/**
 * Create a form.
 *
 * @param array $data title, status, fields (array or JSON), settings (array or JSON).
 * @return int New form ID, or 0 on failure.
 */
function wpfw_create_form( $data ) {
	global $wpdb;

	$data = wp_parse_args(
		$data,
		array(
			'title'    => '',
			'status'   => 'published',
			'fields'   => array(),
			'settings' => wpfw_default_form_settings(),
		)
	);

	$now = current_time( 'mysql' );
	$row = array(
		'title'      => $data['title'],
		'status'     => array_key_exists( $data['status'], wpfw_form_statuses() ) ? $data['status'] : 'draft',
		'fields'     => is_array( $data['fields'] ) ? wp_json_encode( $data['fields'] ) : (string) $data['fields'],
		'settings'   => is_array( $data['settings'] ) ? wp_json_encode( $data['settings'] ) : (string) $data['settings'],
		'created_by' => get_current_user_id(),
		'created_at' => $now,
		'updated_at' => $now,
	);

	$row = apply_filters( 'wpfw_form_data_before_insert', $row, $data );

	if ( ! $wpdb->insert( wpfw_table( 'forms' ), $row ) ) {
		return 0;
	}

	$form_id = (int) $wpdb->insert_id;

	do_action( 'wpfw_form_created', $form_id, $row );

	return $form_id;
}

/**
 * Update a form. Only title, status, fields and settings can be changed.
 *
 * @param int   $form_id Form ID.
 * @param array $data    Columns to update. fields/settings may be arrays.
 * @return bool
 */
function wpfw_update_form( $form_id, $data ) {
	global $wpdb;

	$data = array_intersect_key( $data, array_flip( array( 'title', 'status', 'fields', 'settings' ) ) );

	foreach ( array( 'fields', 'settings' ) as $json_column ) {
		if ( isset( $data[ $json_column ] ) && is_array( $data[ $json_column ] ) ) {
			$data[ $json_column ] = wp_json_encode( $data[ $json_column ] );
		}
	}

	if ( isset( $data['status'] ) && ! array_key_exists( $data['status'], wpfw_form_statuses() ) ) {
		unset( $data['status'] );
	}

	if ( empty( $data ) ) {
		return false;
	}

	$data['updated_at'] = current_time( 'mysql' );

	$updated = $wpdb->update( wpfw_table( 'forms' ), $data, array( 'id' => absint( $form_id ) ) );

	if ( false === $updated ) {
		return false;
	}

	do_action( 'wpfw_form_updated', absint( $form_id ), $data );

	return true;
}

/**
 * Duplicate a form with its form meta. Entries are not copied.
 *
 * @param int $form_id Form ID to copy.
 * @return int New form ID, or 0 on failure.
 */
function wpfw_duplicate_form( $form_id ) {
	global $wpdb;

	$form = wpfw_get_form( $form_id );
	if ( ! $form ) {
		return 0;
	}

	$new_id = wpfw_create_form(
		array(
			/* translators: %s: original form title */
			'title'    => sprintf( __( '%s (Copy)', 'wp-form-wizard' ), $form->title ),
			'status'   => $form->status,
			'fields'   => (string) $form->fields,
			'settings' => (string) $form->settings,
		)
	);

	if ( ! $new_id ) {
		return 0;
	}

	$meta_table = wpfw_table( 'form_meta' );
	$wpdb->query( $wpdb->prepare( "INSERT INTO {$meta_table} (form_id, meta_key, meta_value) SELECT %d, meta_key, meta_value FROM {$meta_table} WHERE form_id = %d", $new_id, $form->id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	do_action( 'wpfw_form_duplicated', $new_id, (int) $form->id );

	return $new_id;
}

/**
 * Delete a form together with its meta and ALL its entries.
 *
 * @param int $form_id Form ID.
 * @return bool
 */
function wpfw_delete_form( $form_id ) {
	global $wpdb;

	$form_id = absint( $form_id );
	if ( ! $form_id ) {
		return false;
	}

	do_action( 'wpfw_before_form_delete', $form_id );

	// Uploaded files of the form's entries.
	$form = wpfw_get_form( $form_id );
	if ( $form ) {
		$entries_table = wpfw_table( 'entries' );
		$entries       = $wpdb->get_results( $wpdb->prepare( "SELECT id, form_id, response FROM {$entries_table} WHERE form_id = %d", $form_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $entries as $entry ) {
			wpfw_delete_entry_files( $entry, $form );
		}
	}

	$wpdb->delete( wpfw_table( 'entry_details' ), array( 'form_id' => $form_id ), array( '%d' ) );
	$wpdb->delete( wpfw_table( 'entries' ), array( 'form_id' => $form_id ), array( '%d' ) );
	$wpdb->delete( wpfw_table( 'form_meta' ), array( 'form_id' => $form_id ), array( '%d' ) );
	$deleted = $wpdb->delete( wpfw_table( 'forms' ), array( 'id' => $form_id ), array( '%d' ) );

	do_action( 'wpfw_form_deleted', $form_id );

	return (bool) $deleted;
}
