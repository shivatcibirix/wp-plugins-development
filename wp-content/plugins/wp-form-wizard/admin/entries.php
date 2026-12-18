<?php
/**
 * Admin screen: Entries.
 *
 *   ?page=wpfw-entries&form_id=X&status=unread&s=john&orderby=email&order=asc&paged=N
 *       List of a form's entries, normal page loads.
 *       status: '' (all) | unread | read | favourite | trash. s: search text.
 *       orderby: date (default, newest first) | a sortable field name. order: asc | desc.
 *   ?page=wpfw-entries&action=view&entry_id=X                   One entry (opening it marks it as read).
 *   ?page=wpfw-entries&wpfw_action=...&entry_id=X               Single-entry actions (GET link + nonce, then redirect):
 *                                                               mark_unread, toggle_favourite, trash, restore, delete.
 *   POST to the list URL with wpfw_bulk=1                       Bulk actions on the checked entries, then redirect
 *                                                               (see wpfw_entries_bulk_actions()).
 *
 * Trash: "Move to Trash" only hides an entry; "Delete Permanently" (only for trashed entries) removes it
 * with its uploaded files.
 *
 * The filter bar (status dropdown + search + Filter button) is a plain GET form.
 * Column headers Name / Email / Submitted are sort links (see wpfw_entries_sortable_columns()).
 * "List args" (status, s, orderby, order, paged) travel with links to an entry and to actions, so "Back" and
 * redirects return to the same filtered and sorted list page.
 *
 * Later steps: bulk actions, CSV export.
 *
 * Views: admin/views/entries.php (list), admin/views/entry.php (single entry)
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Page callback: routes to the list or the single entry view.
 */
function wpfw_render_entries_page() {
	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( 'view' === $action ) {
		wpfw_render_entry_view();
		return;
	}

	wpfw_render_entries_list();
}

/**
 * Filters, sorting and page number of the list, read from the URL.
 *
 * "orderby" is only checked for its format here; wpfw_render_entries_list() checks that the
 * form really has that sortable column.
 *
 * @return array( 'status' => string, 'search' => string, 'orderby' => string, 'order' => string, 'paged' => int )
 */
function wpfw_entries_list_args() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters.
	$status  = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
	$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$orderby = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : '';
	$order   = isset( $_GET['order'] ) ? strtolower( sanitize_key( wp_unslash( $_GET['order'] ) ) ) : '';
	$paged   = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
	// phpcs:enable

	return array(
		'status'  => array_key_exists( $status, wpfw_entry_status_filters() ) ? $status : '',
		'search'  => trim( mb_substr( $search, 0, 100 ) ),
		'orderby' => preg_match( '/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $orderby ) ? $orderby : '', // Field name format.
		'order'   => in_array( $order, array( 'asc', 'desc' ), true ) ? $order : '',
		'paged'   => max( 1, $paged ),
	);
}

/**
 * List args as URL query args (defaults left out so URLs stay short).
 *
 * @param array $list_args status, search, orderby, order, paged.
 * @return array
 */
function wpfw_entries_list_query_args( $list_args ) {
	return array_filter(
		array(
			'status'  => isset( $list_args['status'] ) ? $list_args['status'] : '',
			's'       => isset( $list_args['search'] ) ? rawurlencode( $list_args['search'] ) : '',
			'orderby' => isset( $list_args['orderby'] ) ? $list_args['orderby'] : '',
			'order'   => isset( $list_args['order'] ) ? $list_args['order'] : '',
			'paged'   => ( isset( $list_args['paged'] ) && $list_args['paged'] > 1 ) ? absint( $list_args['paged'] ) : 0,
		)
	);
}

/**
 * Columns of the entries table: the first fields of the form (3 by default).
 * The search still looks in all fields; the full entry shows everything.
 *
 * Change the number:   add_filter( 'wpfw_entries_max_columns', function () { return 5; } );
 * Pick other columns:  filter 'wpfw_entries_columns' (receives the field list and the form).
 *
 * @param object $form Form row.
 * @return array Field definitions.
 */
function wpfw_entries_list_columns( $form ) {
	$fields = $form ? wpfw_get_input_fields( wpfw_get_form_fields( $form ) ) : array();
	$max    = max( 1, (int) apply_filters( 'wpfw_entries_max_columns', 3, $form ) );

	return apply_filters( 'wpfw_entries_columns', array_slice( $fields, 0, $max ), $form );
}

/**
 * Names of the columns the table can be sorted by: text and email fields (e.g. Name, Email).
 * The Submitted column ("date") is always sortable.
 *
 * @param array  $columns Field definitions shown in the table.
 * @param object $form    Form row.
 * @return string[] Field names.
 */
function wpfw_entries_sortable_columns( $columns, $form ) {
	$types    = apply_filters( 'wpfw_entries_sortable_field_types', array( 'text', 'email' ) );
	$sortable = array();

	foreach ( $columns as $column ) {
		if ( isset( $column['type'], $column['name'] ) && in_array( $column['type'], $types, true ) ) {
			$sortable[] = $column['name'];
		}
	}

	return apply_filters( 'wpfw_entries_sortable_columns', $sortable, $columns, $form );
}

/**
 * Sort link of a column header: first click sorts A-Z (newest first for Submitted), next click reverses.
 *
 * @param int    $form_id   Form ID.
 * @param array  $list_args Current list args.
 * @param string $orderby   date | field name.
 * @return string
 */
function wpfw_entries_sort_url( $form_id, $list_args, $orderby ) {
	list( $current_by, $current_order ) = wpfw_entries_current_sort( $list_args );

	if ( $current_by === $orderby ) {
		$order = 'asc' === $current_order ? 'desc' : 'asc';
	} else {
		$order = 'date' === $orderby ? 'desc' : 'asc';
	}

	$list_args['orderby'] = $orderby;
	$list_args['order']   = $order;
	$list_args['paged']   = 1; // New order -> back to page 1.

	// The default sort (newest first) needs no URL args.
	if ( 'date' === $orderby && 'desc' === $order ) {
		$list_args['orderby'] = '';
		$list_args['order']   = '';
	}

	return wpfw_entries_list_url( $form_id, $list_args );
}

/**
 * <th> of a sortable column: a link that sorts by it, with an arrow showing the current order.
 *
 * @param string $label     Column title.
 * @param string $orderby   date | field name.
 * @param int    $form_id   Form ID.
 * @param array  $list_args Current list args.
 * @param string $class     Extra CSS class of the <th>.
 * @return string HTML (escaped).
 */
function wpfw_entries_sortable_th( $label, $orderby, $form_id, $list_args, $class = '' ) {
	list( $current_by, $current_order ) = wpfw_entries_current_sort( $list_args );

	$is_sorted = $current_by === $orderby;
	$icon      = 'dashicons-sort';
	$aria      = '';
	$title     = __( 'Sort', 'wp-form-wizard' );

	if ( $is_sorted ) {
		$icon  = 'asc' === $current_order ? 'dashicons-arrow-up-alt2' : 'dashicons-arrow-down-alt2';
		$aria  = ' aria-sort="' . ( 'asc' === $current_order ? 'ascending' : 'descending' ) . '"';
		$title = 'asc' === $current_order ? __( 'Sorted ascending. Click to sort descending.', 'wp-form-wizard' ) : __( 'Sorted descending. Click to sort ascending.', 'wp-form-wizard' );
	}

	return sprintf(
		'<th class="wpfw-sortable%1$s%2$s"%3$s><a class="wpfw-sort%1$s" href="%4$s" title="%5$s">%6$s<span class="dashicons %7$s" aria-hidden="true"></span></a></th>',
		$is_sorted ? ' is-sorted' : '',
		$class ? ' ' . esc_attr( $class ) : '',
		$aria,
		esc_url( wpfw_entries_sort_url( $form_id, $list_args, $orderby ) ),
		esc_attr( $title ),
		esc_html( $label ),
		esc_attr( $icon )
	);
}

/**
 * Sorting in use, with defaults filled in.
 *
 * @param array $list_args List args.
 * @return array( string $orderby, string $order ) e.g. array( 'date', 'desc' ).
 */
function wpfw_entries_current_sort( $list_args ) {
	$orderby = ! empty( $list_args['orderby'] ) ? $list_args['orderby'] : 'date';
	$order   = ! empty( $list_args['order'] ) ? $list_args['order'] : ( 'date' === $orderby ? 'desc' : 'asc' );

	return array( $orderby, $order );
}

/**
 * URL of the entries list.
 *
 * @param int    $form_id   Form ID.
 * @param array  $list_args status, search, orderby, order, paged.
 * @param string $notice    Optional notice key.
 * @param int    $count     Optional number for the notice ("3 entries moved to the Trash.").
 * @return string
 */
function wpfw_entries_list_url( $form_id, $list_args = array(), $notice = '', $count = 0 ) {
	return wpfw_admin_url(
		'wpfw-entries',
		array_merge(
			array( 'form_id' => absint( $form_id ) ),
			wpfw_entries_list_query_args( $list_args ),
			$notice ? array( 'wpfw_notice' => $notice ) : array(),
			$count ? array( 'wpfw_count' => absint( $count ) ) : array()
		)
	);
}

/**
 * Entries list.
 */
function wpfw_render_entries_list() {
	// All forms for the form picker, with entries_count / unread_count.
	$forms = wpfw_get_forms(
		array(
			'per_page' => 500,
			'orderby'  => 'id',
			'order'    => 'DESC',
		)
	);

	$list_args = wpfw_entries_list_args();
	$form      = null;
	$entries   = array();
	$columns   = array();
	$sortable  = array();
	$counts    = array();
	$total     = 0;
	$pages     = 0;
	$per_page  = max( 1, (int) apply_filters( 'wpfw_entries_per_page', (int) wpfw_get_setting( 'entries_per_page' ) ) ); // Fixed at 20 (not on the Settings screen).

	if ( $forms ) {
		$form_id = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! in_array( $form_id, array_map( 'intval', wp_list_pluck( $forms, 'id' ) ), true ) ) {
			$form_id = wpfw_default_entries_form_id( $forms );
		}

		$form     = wpfw_get_form( $form_id );
		$columns  = wpfw_entries_list_columns( $form );
		$sortable = wpfw_entries_sortable_columns( $columns, $form );

		// Unknown sort column (e.g. an old link after the field was removed) -> default sort.
		if ( '' !== $list_args['orderby'] && 'date' !== $list_args['orderby'] && ! in_array( $list_args['orderby'], $sortable, true ) ) {
			$list_args['orderby'] = '';
			$list_args['order']   = '';
		}

		$counts = wpfw_count_entries_by_status( $form_id ); // Shown in the status dropdown (without search).
		$total   = '' === $list_args['search']
			? $counts[ $list_args['status'] ]
			: wpfw_count_entries( $form_id, $list_args['status'], $list_args['search'] );
		$pages   = (int) ceil( $total / $per_page );

		// Page number beyond the last page -> show the last page.
		if ( $pages > 0 && $list_args['paged'] > $pages ) {
			$list_args['paged'] = $pages;
		}

		$entries = wpfw_get_entries(
			array(
				'form_id'  => $form_id,
				'status'   => $list_args['status'],
				'search'   => $list_args['search'],
				'orderby'  => $list_args['orderby'],
				'order'    => $list_args['order'],
				'per_page' => $per_page,
				'page'     => $list_args['paged'],
			)
		);
	}

	wpfw_admin_view(
		'entries',
		array(
			'forms'     => $forms,
			'form'      => $form,
			'columns'   => $columns,
			'sortable'  => $sortable,
			'entries'   => $entries,
			'counts'    => $counts,
			'list_args' => $list_args,
			'total'     => $total,
			'pages'     => $pages,
			'page'      => $list_args['paged'],
			'per_page'  => $per_page,
			'notice'    => wpfw_entries_notice(),
		)
	);
}

/**
 * Single entry view. An unread entry is marked as read when opened.
 * A trashed entry can be viewed too (with Restore / Delete Permanently instead of the usual actions).
 */
function wpfw_render_entry_view() {
	$entry     = wpfw_get_entry( isset( $_GET['entry_id'] ) ? absint( $_GET['entry_id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$list_args = wpfw_entries_list_args(); // List page + tab to go back to.

	if ( $entry && 'unread' === $entry->status ) {
		wpfw_update_entry_status( $entry->id, 'read' );
		$entry->status = 'read';
	}

	$form = $entry ? wpfw_get_form( $entry->form_id ) : null;

	wpfw_admin_view(
		'entry',
		array(
			'entry'     => $entry,
			'form'      => $form,
			'fields'    => $form ? wpfw_get_input_fields( wpfw_get_form_fields( $form ) ) : array(),
			'values'    => wpfw_get_entry_values( $entry ),
			'crms'      => $entry ? wpfw_get_entry_crms( $entry->id ) : array(),
			'list_args' => $list_args,
			'back_url'  => $entry ? wpfw_entries_list_url( $entry->form_id, $list_args ) : wpfw_admin_url( 'wpfw-entries' ),
			'newer_id'  => $entry ? wpfw_get_adjacent_entry_id( $entry, 'newer' ) : 0,
			'older_id'  => $entry ? wpfw_get_adjacent_entry_id( $entry, 'older' ) : 0,
			'notice'    => wpfw_entries_notice(),
		)
	);
}

/**
 * URL of the single entry view.
 *
 * @param int   $entry_id  Entry ID.
 * @param array $list_args status, paged of the list to return to.
 * @return string
 */
function wpfw_entry_view_url( $entry_id, $list_args = array() ) {
	return wpfw_admin_url(
		'wpfw-entries',
		array_merge(
			array(
				'action'   => 'view',
				'entry_id' => absint( $entry_id ),
			),
			wpfw_entries_list_query_args( $list_args )
		)
	);
}

/**
 * URL of an entry action (with nonce), e.g. wpfw_entry_action_url( 12, 'toggle_favourite', $list_args, 'view' ).
 *
 * @param int    $entry_id  Entry ID.
 * @param string $action    mark_unread | toggle_favourite (or a custom action).
 * @param array  $list_args status, paged to come back to.
 * @param string $return    Where to go afterwards: list | view.
 * @return string
 */
function wpfw_entry_action_url( $entry_id, $action, $list_args = array(), $return = 'list' ) {
	return wp_nonce_url(
		wpfw_admin_url(
			'wpfw-entries',
			array_merge(
				array(
					'wpfw_action' => $action,
					'entry_id'    => absint( $entry_id ),
					'return'      => 'view' === $return ? 'view' : 'list',
				),
				wpfw_entries_list_query_args( $list_args )
			)
		),
		'wpfw_entry_' . $action . '_' . absint( $entry_id )
	);
}

/**
 * Handle entry actions before any output, then redirect (to the list or back to the entry) with a notice.
 */
function wpfw_handle_entry_action() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce is checked below.
	$page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$action = isset( $_GET['wpfw_action'] ) ? sanitize_key( wp_unslash( $_GET['wpfw_action'] ) ) : '';
	$id     = isset( $_GET['entry_id'] ) ? absint( $_GET['entry_id'] ) : 0;
	$return = isset( $_GET['return'] ) && 'view' === $_GET['return'] ? 'view' : 'list';
	// phpcs:enable

	if ( 'wpfw-entries' !== $page || '' === $action ) {
		return;
	}

	if ( ! current_user_can( wpfw_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wp-form-wizard' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'wpfw_entry_' . $action . '_' . $id );

	$entry = wpfw_get_entry( $id );
	if ( ! $entry ) {
		wp_die( esc_html__( 'Entry not found.', 'wp-form-wizard' ), '', array( 'response' => 404 ) );
	}

	$notice = '';
	switch ( $action ) {
		case 'mark_unread':
			wpfw_update_entry_status( $entry->id, 'unread' );
			$notice = 'marked_unread';
			$return = 'list'; // Opening the entry again would mark it as read.
			break;

		case 'toggle_favourite':
			$favourite = ! (int) $entry->is_favourite;
			wpfw_set_entry_favourite( $entry->id, $favourite );
			$notice = $favourite ? 'favourited' : 'unfavourited';
			break;

		case 'trash':
			wpfw_trash_entry( $entry->id );
			$notice = 'trashed';
			$return = 'list';
			break;

		case 'restore':
			if ( 'trashed' === $entry->status ) {
				wpfw_restore_entry( $entry->id );
				$notice = 'restored';
			}
			break;

		case 'delete':
			// Only trashed entries can be deleted permanently (same as WordPress posts).
			if ( 'trashed' === $entry->status ) {
				wpfw_delete_entry( $entry->id );
				$notice = 'deleted';
			}
			$return = 'list';
			break;

		default:
			do_action( "wpfw_entry_action_{$action}", $entry ); // Custom actions from other code.
			break;
	}

	$list_args = wpfw_entries_list_args();
	$url       = 'view' === $return
		? add_query_arg( 'wpfw_notice', $notice, wpfw_entry_view_url( $entry->id, $list_args ) )
		: wpfw_entries_list_url( $entry->form_id, $list_args, $notice );

	wp_safe_redirect( $notice ? $url : remove_query_arg( 'wpfw_notice', $url ) );
	exit;
}
add_action( 'admin_init', 'wpfw_handle_entry_action' );

/**
 * Bulk actions of the list (key => label). The Trash view has its own actions.
 *
 * Add a custom action:
 *   add_filter( 'wpfw_entries_bulk_actions', function ( $actions, $in_trash ) {
 *       if ( ! $in_trash ) {
 *           $actions['send_to_crm'] = __( 'Send to CRM', 'your-text-domain' );
 *       }
 *       return $actions;
 *   }, 10, 2 );
 *   add_action( 'wpfw_entries_bulk_action_send_to_crm', function ( $entry_ids, $form_id ) { ... }, 10, 2 );
 *
 * @param bool $in_trash Listing the Trash?
 * @return array
 */
function wpfw_entries_bulk_actions( $in_trash ) {
	$actions = $in_trash
		? array(
			'restore' => __( 'Restore', 'wp-form-wizard' ),
			'delete'  => __( 'Delete Permanently', 'wp-form-wizard' ),
		)
		: array(
			'read'        => __( 'Mark as Read', 'wp-form-wizard' ),
			'unread'      => __( 'Mark as Unread', 'wp-form-wizard' ),
			'favourite'   => __( 'Add to Favourites', 'wp-form-wizard' ),
			'unfavourite' => __( 'Remove from Favourites', 'wp-form-wizard' ),
			'trash'       => __( 'Move to Trash', 'wp-form-wizard' ),
		);

	return apply_filters( 'wpfw_entries_bulk_actions', $actions, $in_trash );
}

/**
 * Handle the bulk actions form (POST, before any output), then redirect back to the same
 * list page with a notice. Also handles the "Empty Trash" button of the same form.
 */
function wpfw_handle_entries_bulk_action() {
	// phpcs:disable WordPress.Security.NonceVerification -- Nonce is checked below.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

	if ( 'wpfw-entries' !== $page || empty( $_POST['wpfw_bulk'] ) ) {
		return;
	}

	if ( ! current_user_can( wpfw_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wp-form-wizard' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'wpfw_bulk_entries' );

	$form_id   = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0;
	$list_args = wpfw_entries_list_args(); // The form posts to the list URL, so filters/sort/page are in $_GET.
	$in_trash  = 'trash' === $list_args['status'];
	$action    = isset( $_POST['wpfw_bulk_action'] ) ? sanitize_key( wp_unslash( $_POST['wpfw_bulk_action'] ) ) : '';
	$ids       = isset( $_POST['entry_ids'] ) ? array_filter( array_map( 'absint', (array) wp_unslash( $_POST['entry_ids'] ) ) ) : array();
	$empty     = $in_trash && ! empty( $_POST['wpfw_empty_trash'] );
	// phpcs:enable

	if ( $empty ) {
		$count = wpfw_empty_entries_trash( $form_id );
		wp_safe_redirect( wpfw_entries_list_url( $form_id, array_merge( $list_args, array( 'paged' => 1 ) ), 'emptied', $count ) );
		exit;
	}

	if ( ! array_key_exists( $action, wpfw_entries_bulk_actions( $in_trash ) ) ) {
		wp_safe_redirect( wpfw_entries_list_url( $form_id, $list_args, 'bulk_no_action' ) );
		exit;
	}

	// Keep only entries of this form that belong to the current view (trashed or not).
	if ( $ids ) {
		global $wpdb;
		$table = wpfw_table( 'entries' );
		$group = $in_trash ? "status = 'trashed'" : "status != 'trashed'";
		$ids   = array_map(
			'intval',
			$wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$table} WHERE form_id = %d AND {$group} AND id IN (" . implode( ',', $ids ) . ')', $form_id ) ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- IDs are absint() above.
		);
	}

	if ( ! $ids ) {
		wp_safe_redirect( wpfw_entries_list_url( $form_id, $list_args, 'bulk_no_entries' ) );
		exit;
	}

	foreach ( $ids as $id ) {
		switch ( $action ) {
			case 'read':
			case 'unread':
				wpfw_update_entry_status( $id, $action );
				break;
			case 'favourite':
			case 'unfavourite':
				wpfw_set_entry_favourite( $id, 'favourite' === $action );
				break;
			case 'trash':
				wpfw_trash_entry( $id );
				break;
			case 'restore':
				wpfw_restore_entry( $id );
				break;
			case 'delete':
				wpfw_delete_entry( $id );
				break;
		}
	}

	$notice = 'bulk_' . $action;
	if ( ! in_array( $action, array( 'read', 'unread', 'favourite', 'unfavourite', 'trash', 'restore', 'delete' ), true ) ) {
		do_action( "wpfw_entries_bulk_action_{$action}", $ids, $form_id ); // Custom bulk actions.
		$notice = 'bulk_done';
	}

	wp_safe_redirect( wpfw_entries_list_url( $form_id, $list_args, $notice, count( $ids ) ) );
	exit;
}
add_action( 'admin_init', 'wpfw_handle_entries_bulk_action' );

/**
 * Notice after an action or bulk action (?wpfw_notice=...&wpfw_count=N).
 *
 * @return array|null array( 'type' => success|error, 'message' => string ), or null.
 */
function wpfw_entries_notice() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only.
	$key   = isset( $_GET['wpfw_notice'] ) ? sanitize_key( wp_unslash( $_GET['wpfw_notice'] ) ) : '';
	$count = isset( $_GET['wpfw_count'] ) ? absint( $_GET['wpfw_count'] ) : 0;
	// phpcs:enable

	if ( '' === $key ) {
		return null;
	}

	$n = number_format_i18n( $count );

	$messages = array(
		'marked_unread'    => __( 'Entry marked as unread.', 'wp-form-wizard' ),
		'favourited'       => __( 'Entry added to favourites.', 'wp-form-wizard' ),
		'unfavourited'     => __( 'Entry removed from favourites.', 'wp-form-wizard' ),
		'trashed'          => __( 'Entry moved to the Trash.', 'wp-form-wizard' ),
		'restored'         => __( 'Entry restored.', 'wp-form-wizard' ),
		'deleted'          => __( 'Entry permanently deleted.', 'wp-form-wizard' ),
		/* translators: %s: number of entries */
		'bulk_read'        => sprintf( _n( '%s entry marked as read.', '%s entries marked as read.', $count, 'wp-form-wizard' ), $n ),
		/* translators: %s: number of entries */
		'bulk_unread'      => sprintf( _n( '%s entry marked as unread.', '%s entries marked as unread.', $count, 'wp-form-wizard' ), $n ),
		/* translators: %s: number of entries */
		'bulk_favourite'   => sprintf( _n( '%s entry added to favourites.', '%s entries added to favourites.', $count, 'wp-form-wizard' ), $n ),
		/* translators: %s: number of entries */
		'bulk_unfavourite' => sprintf( _n( '%s entry removed from favourites.', '%s entries removed from favourites.', $count, 'wp-form-wizard' ), $n ),
		/* translators: %s: number of entries */
		'bulk_trash'       => sprintf( _n( '%s entry moved to the Trash.', '%s entries moved to the Trash.', $count, 'wp-form-wizard' ), $n ),
		/* translators: %s: number of entries */
		'bulk_restore'     => sprintf( _n( '%s entry restored.', '%s entries restored.', $count, 'wp-form-wizard' ), $n ),
		/* translators: %s: number of entries */
		'bulk_delete'      => sprintf( _n( '%s entry permanently deleted.', '%s entries permanently deleted.', $count, 'wp-form-wizard' ), $n ),
		/* translators: %s: number of entries */
		'bulk_done'        => sprintf( _n( '%s entry updated.', '%s entries updated.', $count, 'wp-form-wizard' ), $n ),
		/* translators: %s: number of entries */
		'emptied'          => sprintf( _n( 'Trash emptied: %s entry permanently deleted.', 'Trash emptied: %s entries permanently deleted.', $count, 'wp-form-wizard' ), $n ),
	);

	$errors = array(
		'bulk_no_action'  => __( 'Please choose a bulk action.', 'wp-form-wizard' ),
		'bulk_no_entries' => __( 'Please select at least one entry.', 'wp-form-wizard' ),
	);

	if ( isset( $errors[ $key ] ) ) {
		return array(
			'type'    => 'error',
			'message' => $errors[ $key ],
		);
	}

	return isset( $messages[ $key ] ) ? array(
		'type'    => 'success',
		'message' => $messages[ $key ],
	) : null;
}

/**
 * Safe HTML for a value on the single entry view (full value, nothing shortened).
 *
 * @param mixed $value Submitted value.
 * @param array $field Field definition.
 * @return string
 */
function wpfw_entry_value_html( $value, $field ) {
	$type = isset( $field['type'] ) ? $field['type'] : 'text';
	$text = wpfw_format_entry_value( $value, $field );

	if ( '' === $text ) {
		return '<span class="wpfw-muted">&mdash;</span>';
	}

	switch ( $type ) {
		case 'file':
			$items = array();
			foreach ( (array) $value as $url ) {
				$items[] = sprintf(
					'<li><a href="%1$s" target="_blank" rel="noopener"><span class="dashicons dashicons-media-default" aria-hidden="true"></span> %2$s</a></li>',
					esc_url( $url ),
					esc_html( wpfw_uploaded_file_name( $url ) )
				);
			}
			return '<ul class="wpfw-file-list">' . implode( '', $items ) . '</ul>';

		case 'email':
			return is_email( $text ) ? sprintf( '<a href="%1$s">%2$s</a>', esc_url( 'mailto:' . $text ), esc_html( $text ) ) : esc_html( $text );

		case 'url':
			return sprintf( '<a href="%1$s" target="_blank" rel="noopener nofollow">%2$s</a>', esc_url( $text ), esc_html( $text ) );

		case 'textarea':
			return nl2br( esc_html( $text ) );

		case 'color':
			// Saved values are always valid hex colours (checked on submit); re-checked here before use in a style.
			if ( wpfw_is_hex_color( $text ) ) {
				return sprintf( '<span class="wpfw-color-chip" style="background:%1$s" aria-hidden="true"></span> %2$s', esc_attr( $text ), esc_html( $text ) );
			}
			return esc_html( $text );

		default:
			return esc_html( $text );
	}
}

/**
 * Short, readable browser + system from a user agent, e.g. "Chrome on Windows".
 *
 * @param string $user_agent User agent.
 * @return string
 */
function wpfw_user_agent_summary( $user_agent ) {
	if ( '' === (string) $user_agent ) {
		return '';
	}

	$browsers = array(
		'Edg/'     => 'Edge',
		'OPR/'     => 'Opera',
		'Firefox/' => 'Firefox',
		'Chrome/'  => 'Chrome',
		'Safari/'  => 'Safari',
	);
	$systems  = array(
		'Windows'   => 'Windows',
		'iPhone'    => 'iPhone',
		'iPad'      => 'iPad',
		'Android'   => 'Android',
		'Mac OS X'  => 'macOS',
		'Linux'     => 'Linux',
	);

	$browser = __( 'Unknown browser', 'wp-form-wizard' );
	foreach ( $browsers as $needle => $name ) {
		if ( false !== strpos( $user_agent, $needle ) ) {
			$browser = $name;
			break;
		}
	}

	$system = '';
	foreach ( $systems as $needle => $name ) {
		if ( false !== strpos( $user_agent, $needle ) ) {
			$system = $name;
			break;
		}
	}

	/* translators: 1: browser, 2: operating system */
	return $system ? sprintf( __( '%1$s on %2$s', 'wp-form-wizard' ), $browser, $system ) : $browser;
}

/**
 * Form shown when none is chosen: the one with the newest entry, else the newest form.
 *
 * @param array $forms Forms (newest first).
 * @return int
 */
function wpfw_default_entries_form_id( $forms ) {
	global $wpdb;

	$table   = wpfw_table( 'entries' );
	$form_id = (int) $wpdb->get_var( "SELECT form_id FROM {$table} WHERE status != 'trashed' ORDER BY id DESC LIMIT 1" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	$ids = array_map( 'intval', wp_list_pluck( $forms, 'id' ) );
	return in_array( $form_id, $ids, true ) ? $form_id : $ids[0];
}

/**
 * Safe HTML for one table cell. File uploads become links; long text is shortened (full text on hover).
 *
 * @param mixed $value Submitted value.
 * @param array $field Field definition.
 * @return string
 */
function wpfw_entry_cell_html( $value, $field ) {
	if ( isset( $field['type'] ) && 'file' === $field['type'] && ! empty( $value ) ) {
		$links = array();
		foreach ( (array) $value as $url ) {
			$links[] = sprintf( '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( $url ), esc_html( wpfw_uploaded_file_name( $url ) ) );
		}
		return implode( ', ', $links );
	}

	$text  = wpfw_format_entry_value( $value, $field );
	$short = mb_strlen( $text ) > 60 ? mb_substr( $text, 0, 60 ) . '…' : $text;

	return sprintf( '<span title="%1$s">%2$s</span>', esc_attr( mb_substr( $text, 0, 500 ) ), esc_html( $short ) );
}
