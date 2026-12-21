<?php
/**
 * Admin screen: All Forms (list) and its actions.
 *
 * Views: admin/views/forms.php, admin/views/form-edit.php
 * JS:    assets/js/admin.js
 *
 * "Add New Form": a link (?page=wpfw-forms&action=new + nonce). It creates a blank form and opens it
 * in the editor (wpfw_handle_new_form()).
 *
 * AJAX actions (all require the "wpfw_admin" nonce + wpfw_capability()):
 *   wpfw_duplicate_form, wpfw_delete_form, wpfw_toggle_form_status
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Page callback for ?page=wpfw-forms. Routes to the list, the editor or a form's Form Settings (admin/form-settings.php).
 */
function wpfw_render_forms_page() {
	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	// A form's own screens: the editor and "Form Settings" (tabs in the top bar, see wpfw_form_tabs()).
	if ( 'settings' === $action ) {
		wpfw_render_form_settings_page( isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the form to show.
		return;
	}

	if ( 'edit' === $action ) {
		$form_id = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wpfw_admin_view( 'form-edit', array( 'form' => wpfw_get_form( $form_id ) ) );
		return;
	}

	$request     = wpfw_forms_list_request();
	$total       = wpfw_count_forms( $request );
	$total_pages = (int) ceil( $total / $request['per_page'] );

	// Page number beyond the last page (e.g. after deleting) -> show last page.
	if ( $total_pages > 0 && $request['page'] > $total_pages ) {
		$request['page'] = $total_pages;
	}

	wpfw_admin_view(
		'forms',
		array(
			'request'     => $request,
			'forms'       => wpfw_get_forms( $request ),
			'total'       => $total,
			'total_pages' => $total_pages,
			'counts'      => wpfw_count_forms_by_status(),
			'notice'      => wpfw_forms_notice_message(),
		)
	);
}

/**
 * Read list filters from the URL (status, s, orderby, order, paged).
 *
 * @return array
 */
function wpfw_forms_list_request() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list filters.
	$status  = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
	$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'id';
	$order   = isset( $_GET['order'] ) ? sanitize_key( wp_unslash( $_GET['order'] ) ) : 'desc';
	$page    = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
	// phpcs:enable

	return array(
		'status'   => array_key_exists( $status, wpfw_form_statuses() ) ? $status : '',
		'search'   => $search,
		'orderby'  => in_array( $orderby, array( 'id', 'title', 'created_at' ), true ) ? $orderby : 'id',
		'order'    => 'asc' === $order ? 'ASC' : 'DESC',
		'page'     => max( 1, $page ),
		'per_page' => (int) apply_filters( 'wpfw_forms_per_page', 20 ),
	);
}

/**
 * Success notice after a page reload (?wpfw_notice=deleted).
 *
 * @return string
 */
function wpfw_forms_notice_message() {
	$key = isset( $_GET['wpfw_notice'] ) ? sanitize_key( wp_unslash( $_GET['wpfw_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$messages = array(
		'deleted'    => __( 'Form deleted successfully.', 'wp-form-wizard' ),
		'duplicated' => __( 'Form duplicated successfully.', 'wp-form-wizard' ),
	);

	return isset( $messages[ $key ] ) ? $messages[ $key ] : '';
}

/**
 * Print a sortable column header link.
 *
 * @param string $column  id | title | created_at.
 * @param string $label   Column label.
 * @param array  $request Current list request.
 */
function wpfw_forms_sort_link( $column, $label, $request ) {
	$is_current = $request['orderby'] === $column;

	if ( $is_current ) {
		$next_order = 'ASC' === $request['order'] ? 'desc' : 'asc';
		$icon       = 'ASC' === $request['order'] ? 'dashicons-arrow-up-alt2' : 'dashicons-arrow-down-alt2';
	} else {
		$next_order = 'title' === $column ? 'asc' : 'desc';
		$icon       = 'dashicons-sort'; // Faint "sortable" hint.
	}

	$url = wpfw_admin_url(
		'wpfw-forms',
		array_filter(
			array(
				'status'  => $request['status'],
				's'       => '' !== $request['search'] ? rawurlencode( $request['search'] ) : '',
				'orderby' => $column,
				'order'   => $next_order,
			)
		)
	);

	printf(
		'<a href="%1$s" class="wpfw-sort%2$s">%3$s%4$s</a>',
		esc_url( $url ),
		$is_current ? ' is-sorted' : '',
		esc_html( $label ),
		$icon ? '<span class="dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span>' : ''
	);
}

/* -------------------------------------------------------------------------
 * "Add New Form"
 * ---------------------------------------------------------------------- */

/**
 * URL of the "Add New Form" button (with nonce).
 *
 * @return string
 */
function wpfw_new_form_url() {
	return wp_nonce_url( wpfw_admin_url( 'wpfw-forms', array( 'action' => 'new' ) ), 'wpfw_new_form' );
}

/**
 * "Add New Form": create a blank form and open it in the editor (runs on admin_init, before output).
 * The form starts as "Untitled Form"; the title can be changed in the editor.
 */
function wpfw_handle_new_form() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce is checked below.
	$page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	// phpcs:enable

	if ( 'wpfw-forms' !== $page || 'new' !== $action ) {
		return;
	}

	if ( ! current_user_can( wpfw_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wp-form-wizard' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'wpfw_new_form' );

	$form_id = wpfw_create_form(
		apply_filters(
			'wpfw_new_form_data',
			array(
				'title'  => __( 'Untitled Form', 'wp-form-wizard' ),
				'fields' => array(),
			)
		)
	);

	if ( ! $form_id ) {
		wp_die( esc_html__( 'Could not create the form. Please try again.', 'wp-form-wizard' ), '', array( 'response' => 500 ) );
	}

	// A new form emails the site admin about every entry without any setup (includes/notifications.php).
	wpfw_add_default_notification( $form_id );

	wp_safe_redirect( wpfw_form_edit_url( $form_id ) );
	exit;
}
add_action( 'admin_init', 'wpfw_handle_new_form' );

/* -------------------------------------------------------------------------
 * AJAX actions
 * ---------------------------------------------------------------------- */

add_action( 'wp_ajax_wpfw_duplicate_form', 'wpfw_ajax_duplicate_form' );
add_action( 'wp_ajax_wpfw_delete_form', 'wpfw_ajax_delete_form' );
add_action( 'wp_ajax_wpfw_toggle_form_status', 'wpfw_ajax_toggle_form_status' );

/**
 * Duplicate a form.
 */
function wpfw_ajax_duplicate_form() {
	wpfw_admin_verify_ajax();

	$form_id = wpfw_ajax_get_form_id();
	$new_id  = wpfw_duplicate_form( $form_id );

	if ( ! $new_id ) {
		wp_send_json_error( array( 'message' => __( 'Could not duplicate the form.', 'wp-form-wizard' ) ), 500 );
	}

	wp_send_json_success(
		array(
			'form_id' => $new_id,
			'notice'  => 'duplicated',
		)
	);
}

/**
 * Delete a form and all its entries.
 */
function wpfw_ajax_delete_form() {
	wpfw_admin_verify_ajax();

	if ( ! wpfw_delete_form( wpfw_ajax_get_form_id() ) ) {
		wp_send_json_error( array( 'message' => __( 'Could not delete the form.', 'wp-form-wizard' ) ), 500 );
	}

	wp_send_json_success( array( 'notice' => 'deleted' ) );
}

/**
 * Switch a form between published and draft.
 */
function wpfw_ajax_toggle_form_status() {
	wpfw_admin_verify_ajax();

	$form_id  = wpfw_ajax_get_form_id();
	$status   = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$statuses = wpfw_form_statuses();

	if ( ! isset( $statuses[ $status ] ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid status.', 'wp-form-wizard' ) ), 422 );
	}

	if ( ! wpfw_update_form( $form_id, array( 'status' => $status ) ) ) {
		wp_send_json_error( array( 'message' => __( 'Could not update the form status.', 'wp-form-wizard' ) ), 500 );
	}

	wp_send_json_success(
		array(
			'status'  => $status,
			'label'   => $statuses[ $status ],
			'message' => 'published' === $status
				? __( 'Form published.', 'wp-form-wizard' )
				: __( 'Form moved to draft.', 'wp-form-wizard' ),
		)
	);
}

/**
 * Read form_id from POST and make sure the form exists. Sends a JSON error otherwise.
 *
 * @return int
 */
function wpfw_ajax_get_form_id() {
	$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( ! wpfw_get_form( $form_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Form not found.', 'wp-form-wizard' ) ), 404 );
	}

	return $form_id;
}
