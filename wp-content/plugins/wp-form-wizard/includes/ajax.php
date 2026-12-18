<?php
/**
 * AJAX handlers.
 *
 * Frontend submit flow:
 *   public.js (fetch) -> admin-ajax.php?action=wpfw_submit -> wpfw_ajax_submit()
 *   -> nonce check -> load form -> honeypot check (includes/security.php)
 *   -> drop fields hidden by conditional logic (includes/conditions.php) -> validate (incl. uploaded files)
 *   -> sanitize -> store files -> save entry -> JSON response.
 *
 * JSON responses:
 *   success: { success: true,  data: { message (safe HTML), entry_id, redirect_url, after_submit (hide_form|reset_form) } }
 *   error:   { success: false, data: { message, errors: { field_name: "error text" } } }
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_wpfw_submit', 'wpfw_ajax_submit' );
add_action( 'wp_ajax_nopriv_wpfw_submit', 'wpfw_ajax_submit' );

/**
 * Handle a frontend form submission.
 */
function wpfw_ajax_submit() {
	if ( ! check_ajax_referer( 'wpfw_submit', '_wpfw_nonce', false ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Your session has expired. Please refresh the page and try again.', 'wp-form-wizard' ) ),
			403
		);
	}

	$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
	$form    = wpfw_get_form( $form_id );

	// Draft forms can only be submitted by admins (for testing from the preview page).
	if ( ! $form || ( 'published' !== $form->status && ! current_user_can( wpfw_capability() ) ) ) {
		wp_send_json_error(
			array( 'message' => __( 'This form is not available.', 'wp-form-wizard' ) ),
			404
		);
	}

	// Spam bot filled in the hidden honeypot field: stop before validation, so nothing is checked, uploaded or saved.
	if ( ! wpfw_honeypot_check( $form ) ) {
		do_action( 'wpfw_spam_blocked', $form, 'honeypot' );
		wp_send_json_error(
			array( 'message' => __( 'Sorry, your submission could not be sent. Please try again.', 'wp-form-wizard' ) ),
			403
		);
	}

	// All field inputs are named wpfw[field_name]. Sanitized below, after validation.
	$data   = isset( $_POST['wpfw'] ) && is_array( $_POST['wpfw'] ) ? wp_unslash( $_POST['wpfw'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$files = wpfw_get_submitted_files(); // File Upload fields: wpfw_files[field_name][].

	// Conditional logic: fields hidden for these answers are left out, so they are not validated, saved,
	// emailed or uploaded (includes/conditions.php). Worked out here from the data, not trusted from the browser.
	$fields = wpfw_visible_form_fields( wpfw_get_form_fields( $form ), $data );

	$errors = wpfw_validate_submission( $fields, $data, $files );
	$errors = apply_filters( 'wpfw_validation_errors', $errors, $form, $data, $files );

	if ( ! empty( $errors ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'Please correct the errors below.', 'wp-form-wizard' ),
				'errors'  => $errors,
			),
			422
		);
	}

	$clean = wpfw_sanitize_submission( $fields, $data );

	// Passwords are never saved, emailed or sent to hooks: only a mask (includes/validation.php).
	$clean = wpfw_mask_password_values( $fields, $clean );

	// Everything is valid: now store the uploaded files and save their URLs in the entry.
	$uploads = wpfw_handle_uploads( $fields, $files );
	if ( is_wp_error( $uploads ) ) {
		wp_send_json_error( array( 'message' => $uploads->get_error_message() ), 500 );
	}
	$clean = array_merge( $clean, $uploads );

	$entry_id = wpfw_insert_entry( $form, $clean );

	if ( ! $entry_id ) {
		wp_send_json_error(
			array( 'message' => __( 'Something went wrong. Please try again.', 'wp-form-wizard' ) ),
			500
		);
	}

	do_action( 'wpfw_after_submission', $entry_id, $form, $clean );

	// Message (safe HTML), redirect URL and Hide / Reset Form: includes/confirmation.php.
	$response             = wpfw_confirmation_response( $form, $entry_id, $clean );
	$response['entry_id'] = $entry_id;

	wp_send_json_success( apply_filters( 'wpfw_submit_response', $response, $entry_id, $form ) );
}
