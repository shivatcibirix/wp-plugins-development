<?php
/**
 * Entries (form submissions).
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Save a submission into wpfw_entries + wpfw_entry_details.
 *
 * @param object $form     Form row.
 * @param array  $data     Validated and sanitized data keyed by field name.
 * @param array  $tracking Optional lead tracking data: utm_source, utm_medium, utm_campaign, utm_term, utm_content,
 *                         click_id, click_type, captcha_score, attribution (array), tracking (array).
 *                         Cleaned by wpfw_sanitize_entry_tracking(); unknown keys are ignored.
 * @return int Entry ID, or 0 on failure.
 */
function wpfw_insert_entry( $form, $data, $tracking = array() ) {
	global $wpdb;

	$entries_table = wpfw_table( 'entries' );
	$details_table = wpfw_table( 'entry_details' );
	$now           = current_time( 'mysql' );

	// Privacy settings (Settings screen): IP address and browser details can be switched off.
	$user_agent = ( wpfw_get_setting( 'save_user_agent' ) && isset( $_SERVER['HTTP_USER_AGENT'] ) ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	$ip_address = wpfw_get_setting( 'save_ip_address' ) ? wpfw_get_client_ip() : '';

	$entry = array(
		'form_id'       => (int) $form->id,
		'response'      => wp_json_encode( $data ),
		'status'        => 'unread',
		'user_id'       => get_current_user_id(),
		'ip_address'    => $ip_address,
		'user_agent'    => substr( $user_agent, 0, 255 ),
		'source_url'    => esc_url_raw( (string) wp_get_referer() ),
		'created_at'    => $now,
		'updated_at'    => $now,
	);

	// UTM, click ID, captcha score, attribution and tracking columns.
	$entry = array_merge( $entry, wpfw_sanitize_entry_tracking( $tracking ) );

	$entry = apply_filters( 'wpfw_entry_data_before_insert', $entry, $form, $data );

	do_action( 'wpfw_before_entry_insert', $entry, $form, $data );

	if ( ! $wpdb->insert( $entries_table, $entry ) ) {
		return 0;
	}

	$entry_id = (int) $wpdb->insert_id;

	// One row per field (and per sub field for grouped fields like name/address).
	foreach ( $data as $field_name => $value ) {
		$rows = array();

		if ( is_array( $value ) && ! wp_is_numeric_array( $value ) ) {
			// Grouped field, e.g. array( 'first' => 'John', 'last' => 'Doe' ).
			foreach ( $value as $sub_name => $sub_value ) {
				$rows[] = array( $sub_name, is_array( $sub_value ) ? implode( ', ', $sub_value ) : $sub_value );
			}
		} else {
			// Single value, or a list (checkbox / multi-select).
			$rows[] = array( '', is_array( $value ) ? implode( ', ', $value ) : $value );
		}

		foreach ( $rows as $row ) {
			$wpdb->insert(
				$details_table,
				array(
					'form_id'        => (int) $form->id,
					'entry_id'       => $entry_id,
					'field_name'     => $field_name,
					'sub_field_name' => $row[0],
					'field_value'    => (string) $row[1],
				)
			);
		}
	}

	do_action( 'wpfw_entry_inserted', $entry_id, $form, $data );

	return $entry_id;
}

/**
 * Status filters of the entries list (key => label). '' = all entries (not trashed).
 * "trash" lists the trashed entries; every other filter leaves them out.
 *
 * @return array
 */
function wpfw_entry_status_filters() {
	return array(
		''          => __( 'All', 'wp-form-wizard' ),
		'unread'    => __( 'Unread', 'wp-form-wizard' ),
		'read'      => __( 'Read', 'wp-form-wizard' ),
		'favourite' => __( 'Favourites', 'wp-form-wizard' ),
		'trash'     => __( 'Trash', 'wp-form-wizard' ),
	);
}

/**
 * WHERE clause for entry list queries. Trashed entries are left out, except in the "trash" filter.
 * The entries table must have the alias "e" in the query: "FROM {entries table} e".
 *
 * @param int    $form_id Form ID.
 * @param string $status  '' | unread | read | favourite | trash.
 * @param string $search  Search text ('' = no search). See wpfw_entries_search_clause().
 * @return array( string $where, array $params )
 */
function wpfw_entries_where( $form_id, $status = '', $search = '' ) {
	$where  = 'trash' === $status
		? "WHERE e.form_id = %d AND e.status = 'trashed'"
		: "WHERE e.form_id = %d AND e.status != 'trashed'";
	$params = array( absint( $form_id ) );

	switch ( $status ) {
		case 'unread':
			$where .= " AND e.status = 'unread'";
			break;
		case 'read':
			$where .= " AND e.status = 'read'";
			break;
		case 'favourite':
			$where .= ' AND e.is_favourite = 1';
			break;
	}

	if ( '' !== $search ) {
		list( $search_sql, $search_params ) = wpfw_entries_search_clause( $form_id, $search );

		$where .= ' AND ' . $search_sql;
		$params = array_merge( $params, $search_params );
	}

	return array( $where, $params );
}

/**
 * Search condition for the entries list. An entry matches when:
 *   - any submitted value contains the text (wpfw_entry_details.field_value), or
 *   - the text is an option label of a dropdown / radio / checkbox field and the entry has that option, or
 *   - the text is an entry ID, e.g. "12" or "#12".
 *
 * @param int    $form_id Form ID.
 * @param string $search  Search text.
 * @return array( string $sql, array $params )
 */
function wpfw_entries_search_clause( $form_id, $search ) {
	global $wpdb;

	$details = wpfw_table( 'entry_details' );
	$or      = array( 'field_value LIKE %s' );
	$params  = array( '%' . $wpdb->esc_like( $search ) . '%' );

	// Option labels -> stored option values (the list shows labels, the database stores values).
	$form   = wpfw_get_form( $form_id );
	$fields = $form ? wpfw_get_input_fields( wpfw_get_form_fields( $form ) ) : array();
	$find   = function_exists( 'mb_stripos' ) ? 'mb_stripos' : 'stripos'; // Case-insensitive "contains".

	foreach ( $fields as $field ) {
		if ( empty( $field['options'] ) || ! is_array( $field['options'] ) ) {
			continue;
		}
		foreach ( $field['options'] as $option ) {
			if ( isset( $option['label'], $option['value'] ) && '' !== (string) $option['value'] && false !== $find( (string) $option['label'], $search ) ) {
				$or[]     = '(field_name = %s AND field_value LIKE %s)';
				$params[] = $field['name'];
				$params[] = '%' . $wpdb->esc_like( $option['value'] ) . '%';
			}
		}
	}

	// Rows whose field_name contains ":" hold plugin data (e.g. "crm:hubspot"), not form values: never search them.
	$sql = "e.id IN (SELECT entry_id FROM {$details} WHERE form_id = %d AND field_name NOT LIKE '%%:%%' AND (" . implode( ' OR ', $or ) . '))';
	array_unshift( $params, absint( $form_id ) );

	// Entry ID.
	$number = ltrim( trim( $search ), '#' );
	if ( '' !== $number && ctype_digit( $number ) ) {
		$sql     .= ' OR e.id = %d';
		$params[] = (int) $number;
	}

	$clause = array( '(' . $sql . ')', $params );

	/**
	 * Filter the search condition of the entries list.
	 *
	 * @param array  $clause  array( string $sql, array $params ), placeholders for $wpdb->prepare(). Entries table alias: "e".
	 * @param int    $form_id Form ID.
	 * @param string $search  Search text.
	 */
	return apply_filters( 'wpfw_entries_search_clause', $clause, $form_id, $search );
}

/**
 * Entries of a form. Trashed entries are left out.
 *
 * Sorting:
 *   orderby 'date' (default) = submission date.
 *   orderby '{field name}'    = that field's value (A-Z / Z-A), from wpfw_entry_details.
 *   order   'asc' | 'desc'    (default: desc for date, asc for a field).
 *
 * @param array $args form_id, status ('' | unread | read | favourite), search, orderby, order, per_page, page.
 * @return array Entry rows.
 */
function wpfw_get_entries( $args ) {
	global $wpdb;

	$args = wp_parse_args(
		$args,
		array(
			'form_id'  => 0,
			'status'   => '',
			'search'   => '',
			'orderby'  => 'date',
			'order'    => '',
			'per_page' => 20,
			'page'     => 1,
		)
	);

	$table    = wpfw_table( 'entries' );
	$per_page = max( 1, (int) $args['per_page'] );
	$offset   = ( max( 1, (int) $args['page'] ) - 1 ) * $per_page;
	$orderby  = preg_match( '/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', (string) $args['orderby'] ) ? (string) $args['orderby'] : 'date'; // Same rule as field names.
	$order    = in_array( strtolower( (string) $args['order'] ), array( 'asc', 'desc' ), true )
		? strtoupper( $args['order'] )
		: ( 'date' === $orderby ? 'DESC' : 'ASC' );

	$join = '';
	if ( 'date' === $orderby ) {
		$order_sql = "e.created_at {$order}, e.id {$order}";
	} else {
		// One details row per simple field (sub_field_name = ''). Entries without a value sort as empty.
		$join      = $wpdb->prepare( ' LEFT JOIN ' . wpfw_table( 'entry_details' ) . " d ON d.entry_id = e.id AND d.field_name = %s AND d.sub_field_name = ''", $orderby ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$order_sql = "d.field_value {$order}, e.id DESC";
	}

	list( $where, $params ) = wpfw_entries_where( $args['form_id'], $args['status'], $args['search'] );
	$params[]               = $per_page;
	$params[]               = $offset;

	return $wpdb->get_results( $wpdb->prepare( "SELECT e.* FROM {$table} e{$join} {$where} ORDER BY {$order_sql} LIMIT %d OFFSET %d", $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/**
 * Entry counts of a form per status filter,
 * e.g. array( '' => 45, 'unread' => 14, 'read' => 31, 'favourite' => 5, 'trash' => 2 ).
 * Only "trash" counts trashed entries.
 *
 * @param int $form_id Form ID.
 * @return array
 */
function wpfw_count_entries_by_status( $form_id ) {
	global $wpdb;

	$table = wpfw_table( 'entries' );
	$row   = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT SUM(status != 'trashed') AS total, SUM(status = 'unread') AS unread, SUM(status = 'read') AS readed,
				SUM(is_favourite = 1 AND status != 'trashed') AS favourite, SUM(status = 'trashed') AS trash
			FROM {$table} WHERE form_id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			absint( $form_id )
		)
	);

	return array(
		''          => (int) $row->total,
		'unread'    => (int) $row->unread,
		'read'      => (int) $row->readed,
		'favourite' => (int) $row->favourite,
		'trash'     => (int) $row->trash,
	);
}

/**
 * Mark / unmark an entry as favourite.
 *
 * @param int  $entry_id  Entry ID.
 * @param bool $favourite True = favourite.
 * @return bool
 */
function wpfw_set_entry_favourite( $entry_id, $favourite ) {
	global $wpdb;

	$updated = $wpdb->update(
		wpfw_table( 'entries' ),
		array(
			'is_favourite' => $favourite ? 1 : 0,
			'updated_at'   => current_time( 'mysql' ),
		),
		array( 'id' => absint( $entry_id ) )
	);

	if ( $updated ) {
		do_action( 'wpfw_entry_favourite_changed', absint( $entry_id ), (bool) $favourite );
	}

	return (bool) $updated;
}

/**
 * One entry row.
 *
 * @param int $entry_id Entry ID.
 * @return object|null
 */
function wpfw_get_entry( $entry_id ) {
	global $wpdb;

	$entry_id = absint( $entry_id );
	if ( ! $entry_id ) {
		return null;
	}

	$table = wpfw_table( 'entries' );
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $entry_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/**
 * Change an entry's status.
 *
 * @param int    $entry_id Entry ID.
 * @param string $status   read | unread | trashed.
 * @return bool
 */
function wpfw_update_entry_status( $entry_id, $status ) {
	global $wpdb;

	if ( ! in_array( $status, array( 'read', 'unread', 'trashed' ), true ) ) {
		return false;
	}

	$updated = $wpdb->update(
		wpfw_table( 'entries' ),
		array(
			'status'     => $status,
			'updated_at' => current_time( 'mysql' ),
		),
		array( 'id' => absint( $entry_id ) )
	);

	if ( $updated ) {
		do_action( 'wpfw_entry_status_changed', absint( $entry_id ), $status );
	}

	return (bool) $updated;
}

/**
 * ID of the next newer / older entry of the same form, or 0.
 * A trashed entry moves between trashed entries; any other entry skips the trashed ones.
 *
 * @param object $entry     Entry row.
 * @param string $direction newer | older.
 * @return int
 */
function wpfw_get_adjacent_entry_id( $entry, $direction ) {
	global $wpdb;

	$table = wpfw_table( 'entries' );
	$group = 'trashed' === $entry->status ? "status = 'trashed'" : "status != 'trashed'";
	$sql   = 'newer' === $direction
		? "SELECT id FROM {$table} WHERE form_id = %d AND id > %d AND {$group} ORDER BY id ASC LIMIT 1"
		: "SELECT id FROM {$table} WHERE form_id = %d AND id < %d AND {$group} ORDER BY id DESC LIMIT 1";

	return (int) $wpdb->get_var( $wpdb->prepare( $sql, $entry->form_id, $entry->id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}

/**
 * Move an entry to the trash. It stays in the database until it is deleted permanently.
 *
 * @param int $entry_id Entry ID.
 * @return bool
 */
function wpfw_trash_entry( $entry_id ) {
	return wpfw_update_entry_status( $entry_id, 'trashed' );
}

/**
 * Restore a trashed entry. It comes back as "read" (the previous status is not stored).
 *
 * @param int $entry_id Entry ID.
 * @return bool
 */
function wpfw_restore_entry( $entry_id ) {
	return wpfw_update_entry_status( $entry_id, (string) apply_filters( 'wpfw_restored_entry_status', 'read', $entry_id ) );
}

/**
 * Delete an entry permanently: its row, its field values and CRM results (entry_details) and its uploaded files.
 *
 * @param int $entry_id Entry ID.
 * @return bool
 */
function wpfw_delete_entry( $entry_id ) {
	global $wpdb;

	$entry = wpfw_get_entry( $entry_id );
	if ( ! $entry ) {
		return false;
	}

	do_action( 'wpfw_before_entry_delete', $entry );

	wpfw_delete_entry_files( $entry );

	$wpdb->delete( wpfw_table( 'entry_details' ), array( 'entry_id' => $entry->id ), array( '%d' ) );
	$deleted = $wpdb->delete( wpfw_table( 'entries' ), array( 'id' => $entry->id ), array( '%d' ) );

	do_action( 'wpfw_entry_deleted', (int) $entry->id, $entry );

	return (bool) $deleted;
}

/**
 * Delete all trashed entries of a form.
 *
 * @param int $form_id Form ID.
 * @return int Number of deleted entries.
 */
function wpfw_empty_entries_trash( $form_id ) {
	global $wpdb;

	$table = wpfw_table( 'entries' );
	$ids   = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$table} WHERE form_id = %d AND status = 'trashed'", absint( $form_id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	$deleted = 0;
	foreach ( $ids as $id ) {
		$deleted += wpfw_delete_entry( $id ) ? 1 : 0;
	}

	return $deleted;
}

/**
 * Delete the files uploaded with an entry (File Upload fields only).
 *
 * Only files inside uploads/wp-form-wizard/ are touched, and only values of the form's
 * File Upload fields are used (they are always set by the upload handler, never typed in).
 *
 * @param object      $entry Entry row.
 * @param object|null $form  Form row (loaded when not given).
 * @return int Number of deleted files.
 */
function wpfw_delete_entry_files( $entry, $form = null ) {
	$form = $form ? $form : wpfw_get_form( $entry->form_id );
	if ( ! $form ) {
		return 0;
	}

	$uploads  = wp_upload_dir( null, false );
	$base_dir = trailingslashit( $uploads['basedir'] ) . 'wp-form-wizard/';
	$base_url = preg_replace( '#^https?:#i', '', trailingslashit( $uploads['baseurl'] ) . 'wp-form-wizard/' );
	$root     = realpath( $base_dir );
	$values   = wpfw_get_entry_values( $entry );
	$deleted  = 0;

	if ( ! $root ) {
		return 0; // Nothing was ever uploaded.
	}

	foreach ( wpfw_get_input_fields( wpfw_get_form_fields( $form ) ) as $field ) {
		if ( 'file' !== $field['type'] || empty( $values[ $field['name'] ] ) ) {
			continue;
		}

		foreach ( (array) $values[ $field['name'] ] as $url ) {
			$url = preg_replace( '#^https?:#i', '', (string) $url ); // http / https don't matter.
			if ( 0 !== strpos( $url, $base_url ) ) {
				continue;
			}

			$path = realpath( $base_dir . rawurldecode( substr( $url, strlen( $base_url ) ) ) );
			if ( $path && 0 === strpos( $path, $root . DIRECTORY_SEPARATOR ) && is_file( $path ) ) {
				wp_delete_file( $path );
				++$deleted;
			}
		}
	}

	return $deleted;
}

/**
 * Number of entries of a form.
 *
 * @param int    $form_id Form ID.
 * @param string $status  '' | unread | read | favourite | trash.
 * @param string $search  Search text ('' = no search).
 * @return int
 */
function wpfw_count_entries( $form_id, $status = '', $search = '' ) {
	global $wpdb;

	$table                  = wpfw_table( 'entries' );
	list( $where, $params ) = wpfw_entries_where( $form_id, $status, $search );

	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} e {$where}", $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/**
 * Submitted values of an entry (decoded "response" JSON), keyed by field name.
 *
 * @param object $entry Entry row.
 * @return array
 */
function wpfw_get_entry_values( $entry ) {
	$values = ( $entry && ! empty( $entry->response ) ) ? json_decode( $entry->response, true ) : array();
	return is_array( $values ) ? $values : array();
}

/**
 * A submitted value as plain text, e.g. for tables and CSV:
 * option values become their labels, lists are joined with ", ", file URLs become file names,
 * "accepted" becomes "Accepted" and a rating "4" becomes "4 / 5".
 *
 * @param mixed $value Submitted value.
 * @param array $field Field definition.
 * @return string
 */
function wpfw_format_entry_value( $value, $field ) {
	if ( null === $value || '' === $value || array() === $value ) {
		return '';
	}

	$values = (array) $value;
	$type   = isset( $field['type'] ) ? $field['type'] : 'text';

	if ( 'file' === $type ) {
		$values = array_map( 'wpfw_uploaded_file_name', $values );
	} else {
		// Option labels, "Accepted" for Terms / GDPR, "4 / 5" for Ratings (see wpfw_field_choice_labels()).
		$labels = wpfw_field_choice_labels( $field ); // value => label.
		if ( $labels ) {
			$values = array_map(
				function ( $single ) use ( $labels ) {
					return isset( $labels[ (string) $single ] ) ? $labels[ (string) $single ] : $single;
				},
				$values
			);
		}
	}

	return implode( ', ', array_map( 'strval', $values ) );
}

/**
 * Readable name of an uploaded file URL (without the random prefix added on upload).
 *
 * @param string $url File URL.
 * @return string
 */
function wpfw_uploaded_file_name( $url ) {
	return preg_replace( '/^[a-z0-9]{16}-/', '', wp_basename( (string) $url ) );
}

/**
 * Clean the lead tracking data before it is saved in the entry's columns.
 * Only known keys are kept: utm_source, utm_medium, utm_campaign, utm_term, utm_content, click_id (text, max 255),
 * click_type (e.g. "gclid", "fbclid", "msclkid"; max 50), captcha_score (0–1, 2 decimals),
 * attribution and tracking (arrays, stored as JSON).
 *
 * Keys that are not given are left out, so the column keeps its default ('' / NULL).
 *
 * @param array $tracking Raw tracking data.
 * @return array Column => value, ready for $wpdb->insert().
 */
function wpfw_sanitize_entry_tracking( $tracking ) {
	$clean = array();

	if ( ! is_array( $tracking ) ) {
		$tracking = array();
	}

	foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'click_id' ) as $key ) {
		if ( isset( $tracking[ $key ] ) && is_scalar( $tracking[ $key ] ) ) {
			$clean[ $key ] = mb_substr( sanitize_text_field( (string) $tracking[ $key ] ), 0, 255 );
		}
	}

	if ( isset( $tracking['click_type'] ) && is_scalar( $tracking['click_type'] ) ) {
		$clean['click_type'] = substr( sanitize_key( (string) $tracking['click_type'] ), 0, 50 );
	}

	// NULL (left out) = no captcha was used; 0.00 = the captcha gave the lowest score.
	if ( isset( $tracking['captcha_score'] ) && is_numeric( $tracking['captcha_score'] ) ) {
		$clean['captcha_score'] = round( min( 1, max( 0, (float) $tracking['captcha_score'] ) ), 2 );
	}

	foreach ( array( 'attribution', 'tracking' ) as $key ) {
		if ( isset( $tracking[ $key ] ) && is_array( $tracking[ $key ] ) ) {
			$clean[ $key ] = wp_json_encode( wpfw_sanitize_tracking_array( $tracking[ $key ] ) );
		}
	}

	/**
	 * Filter the cleaned tracking columns of a new entry.
	 *
	 * @param array $clean    Column => value.
	 * @param array $tracking Raw tracking data.
	 */
	return apply_filters( 'wpfw_sanitize_entry_tracking', $clean, $tracking );
}

/**
 * Clean a nested array of tracking data (attribution, tracking, CRM responses) for storing as JSON.
 * Text loses HTML tags and is cut at 2000 characters. URLs keep their %-encoding (sanitize_text_field() would remove it).
 * Values are escaped again when they are shown.
 *
 * @param array $data  Data.
 * @param int   $depth Current depth (stops at 5 levels).
 * @return array
 */
function wpfw_sanitize_tracking_array( $data, $depth = 0 ) {
	$clean = array();

	if ( ! is_array( $data ) || $depth > 5 ) {
		return $clean;
	}

	foreach ( $data as $key => $value ) {
		$key = is_int( $key ) ? $key : mb_substr( sanitize_text_field( (string) $key ), 0, 100 );

		if ( is_array( $value ) ) {
			$clean[ $key ] = wpfw_sanitize_tracking_array( $value, $depth + 1 );
		} elseif ( is_bool( $value ) || is_int( $value ) || is_float( $value ) || null === $value ) {
			$clean[ $key ] = $value;
		} elseif ( is_scalar( $value ) ) {
			$clean[ $key ] = mb_substr( trim( wp_strip_all_tags( wp_check_invalid_utf8( (string) $value ) ) ), 0, 2000 );
		}
	}

	return $clean;
}

/**
 * Decoded "attribution" or "tracking" JSON of an entry.
 *
 * @param object $entry  Entry row.
 * @param string $column attribution | tracking.
 * @return array
 */
function wpfw_get_entry_json_column( $entry, $column ) {
	if ( ! $entry || ! in_array( $column, array( 'attribution', 'tracking' ), true ) || empty( $entry->$column ) ) {
		return array();
	}

	$value = json_decode( $entry->$column, true );
	return is_array( $value ) ? $value : array();
}
