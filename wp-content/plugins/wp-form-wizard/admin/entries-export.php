<?php
/**
 * Entries: CSV export.
 *
 *   ?page=wpfw-entries&form_id=X&wpfw_export=csv&_wpnonce=...  (+ the list's status, s, orderby, order)
 *
 * The "Export CSV" button on the Entries screen links here. The file holds exactly the entries the
 * current filters show (all pages, same sort), with ALL form fields as columns.
 *
 * Developer hooks:
 *   wpfw_export_columns  ( $columns, $form )          Columns: key => header. Field keys are "field:{name}".
 *   wpfw_export_row      ( $row, $entry, $form )      One CSV row (array keyed like the columns).
 *   wpfw_export_filename ( $filename, $form )        Download file name.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL of the CSV export for the current list (same filters + sort, no page number).
 *
 * @param int   $form_id   Form ID.
 * @param array $list_args Current list args.
 * @return string
 */
function wpfw_entries_export_url( $form_id, $list_args ) {
	$list_args['paged'] = 1;

	return wp_nonce_url(
		add_query_arg( 'wpfw_export', 'csv', wpfw_entries_list_url( $form_id, $list_args ) ),
		'wpfw_export_entries_' . absint( $form_id )
	);
}

/**
 * Columns of the CSV file: key => header.
 *
 * @param object $form Form row.
 * @return array
 */
function wpfw_export_columns( $form ) {
	$columns = array( 'id' => __( 'Entry ID', 'wp-form-wizard' ) );

	foreach ( wpfw_get_input_fields( wpfw_get_form_fields( $form ) ) as $field ) {
		$columns[ 'field:' . $field['name'] ] = ! empty( $field['label'] ) ? $field['label'] : $field['name'];
	}

	$columns += array(
		'status'       => __( 'Status', 'wp-form-wizard' ),
		'is_favourite' => __( 'Favourite', 'wp-form-wizard' ),
		'created_at'   => __( 'Submitted', 'wp-form-wizard' ),
		'user'         => __( 'User', 'wp-form-wizard' ),
		'ip_address'   => __( 'IP Address', 'wp-form-wizard' ),
		'source_url'   => __( 'Submitted From', 'wp-form-wizard' ),
	);

	return apply_filters( 'wpfw_export_columns', $columns, $form );
}

/**
 * One CSV row for an entry, keyed like wpfw_export_columns().
 *
 * Values are plain text: option values become their labels, lists are joined with ", ",
 * uploaded files are full URLs (so they can be opened from the spreadsheet).
 *
 * @param object $entry   Entry row.
 * @param object $form    Form row.
 * @param array  $columns Columns from wpfw_export_columns().
 * @param array  $fields  Input fields of the form, keyed by name.
 * @return array
 */
function wpfw_export_row( $entry, $form, $columns, $fields ) {
	static $users = array(); // display_name per user ID, so each user is loaded once.

	$values   = wpfw_get_entry_values( $entry );
	$statuses = array(
		'unread'  => __( 'Unread', 'wp-form-wizard' ),
		'read'    => __( 'Read', 'wp-form-wizard' ),
		'trashed' => __( 'In Trash', 'wp-form-wizard' ),
	);
	$row      = array();

	foreach ( array_keys( $columns ) as $key ) {
		if ( 0 === strpos( $key, 'field:' ) ) {
			$name  = substr( $key, 6 );
			$field = isset( $fields[ $name ] ) ? $fields[ $name ] : array( 'type' => 'text' );
			$value = isset( $values[ $name ] ) ? $values[ $name ] : '';

			$row[ $key ] = 'file' === $field['type']
				? implode( ', ', array_map( 'strval', (array) $value ) )
				: wpfw_format_entry_value( $value, $field );
			continue;
		}

		switch ( $key ) {
			case 'status':
				$row[ $key ] = isset( $statuses[ $entry->status ] ) ? $statuses[ $entry->status ] : $entry->status;
				break;
			case 'is_favourite':
				$row[ $key ] = (int) $entry->is_favourite ? __( 'Yes', 'wp-form-wizard' ) : __( 'No', 'wp-form-wizard' );
				break;
			case 'user':
				$user_id = (int) $entry->user_id;
				if ( ! $user_id ) {
					$row[ $key ] = __( 'Guest', 'wp-form-wizard' );
					break;
				}
				if ( ! isset( $users[ $user_id ] ) ) {
					$user              = get_userdata( $user_id );
					$users[ $user_id ] = $user ? $user->display_name : '#' . $user_id;
				}
				$row[ $key ] = $users[ $user_id ];
				break;
			default:
				$row[ $key ] = isset( $entry->$key ) ? (string) $entry->$key : '';
				break;
		}
	}

	return apply_filters( 'wpfw_export_row', $row, $entry, $form );
}

/**
 * Protect against spreadsheet formula injection: a cell starting with = + - @ (or tab / CR)
 * could run a formula when the file is opened in Excel. Such cells get a leading apostrophe.
 * Plain numbers and phone numbers (+91 98765 43210, -12.5) can't hold a formula and stay as they are.
 *
 * @param string $value Cell value.
 * @return string
 */
function wpfw_csv_safe_value( $value ) {
	$value = (string) $value;

	if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) && ! preg_match( '/^[+-]?[0-9 ().-]+$/', $value ) ) {
		$value = "'" . $value;
	}

	return $value;
}

/**
 * Send the CSV file and stop (runs on admin_init, before any page output).
 */
function wpfw_handle_entries_export() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce is checked below.
	$page    = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$export  = isset( $_GET['wpfw_export'] ) ? sanitize_key( wp_unslash( $_GET['wpfw_export'] ) ) : '';
	$form_id = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0;
	// phpcs:enable

	if ( 'wpfw-entries' !== $page || 'csv' !== $export ) {
		return;
	}

	if ( ! current_user_can( wpfw_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wp-form-wizard' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'wpfw_export_entries_' . $form_id );

	$form = wpfw_get_form( $form_id );
	if ( ! $form ) {
		wp_die( esc_html__( 'Form not found.', 'wp-form-wizard' ), '', array( 'response' => 404 ) );
	}

	// Same filters and sort as the list (an unknown sort column falls back to newest first).
	$list_args = wpfw_entries_list_args();
	$sortable  = wpfw_entries_sortable_columns( wpfw_entries_list_columns( $form ), $form );
	if ( 'date' !== $list_args['orderby'] && ! in_array( $list_args['orderby'], $sortable, true ) ) {
		$list_args['orderby'] = '';
		$list_args['order']   = '';
	}

	$columns = wpfw_export_columns( $form );
	$fields  = array();
	foreach ( wpfw_get_input_fields( wpfw_get_form_fields( $form ) ) as $field ) {
		$fields[ $field['name'] ] = $field;
	}

	$filename = sanitize_file_name(
		apply_filters(
			'wpfw_export_filename',
			sanitize_title( '' !== $form->title ? $form->title : 'form-' . $form->id ) . '-entries-' . current_time( 'Y-m-d' ) . '.csv',
			$form
		)
	);

	// Nothing else may be printed before or after the file.
	while ( ob_get_level() ) {
		ob_end_clean();
	}

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
	header( 'X-Content-Type-Options: nosniff' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM: Excel then shows accents and non-Latin text correctly.
	fputcsv( $out, array_map( 'wpfw_csv_safe_value', array_values( $columns ) ), ',', '"', '' );

	// In batches, so big forms don't need much memory.
	$batch = 500;
	$page  = 1;
	do {
		$entries = wpfw_get_entries(
			array(
				'form_id'  => $form->id,
				'status'   => $list_args['status'],
				'search'   => $list_args['search'],
				'orderby'  => $list_args['orderby'],
				'order'    => $list_args['order'],
				'per_page' => $batch,
				'page'     => $page,
			)
		);

		foreach ( $entries as $entry ) {
			$row = wpfw_export_row( $entry, $form, $columns, $fields );
			$row = array_map(
				function ( $key ) use ( $row ) {
					return wpfw_csv_safe_value( isset( $row[ $key ] ) ? $row[ $key ] : '' );
				},
				array_keys( $columns )
			);
			fputcsv( $out, $row, ',', '"', '' );
		}

		++$page;
	} while ( count( $entries ) === $batch );

	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	exit;
}
add_action( 'admin_init', 'wpfw_handle_entries_export' );
