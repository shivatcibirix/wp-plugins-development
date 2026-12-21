<?php
/**
 * Global Settings > SMTP: "Send Test Email" box.
 *
 * Sends one email with wpfw_mail(), so it goes the same way as the form notifications: through SMTP when
 * it is switched on, through WordPress's own mail otherwise, with the same From address (wpfw_email_sender()).
 * It uses the SAVED settings: changes typed in the SMTP form must be saved first.
 *
 * Full page load like the other settings actions:
 *   POST admin.php?page=wpfw-settings&section=smtp with wpfw_send_test_email=1 (+ nonce), handled on admin_init,
 *   then redirect back with ?wpfw_notice=test_email. The result (sent / the mail server's error) is kept for the
 *   current user for one minute in a transient and shown once by wpfw_render_settings_page().
 *
 * The box is printed by admin/views/settings-test-email.php below the SMTP form's Save button. Its inputs belong
 * to a separate, empty <form> printed after the settings form (HTML "form" attribute), because forms can't be nested.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Transient key for the result of the current user's last test email.
 *
 * @return string
 */
function wpfw_test_email_result_key() {
	return 'wpfw_test_email_' . get_current_user_id();
}

/**
 * Handle "Send Test Email" (POST, before any output), then redirect back to the SMTP section.
 */
function wpfw_handle_test_email() {
	// phpcs:disable WordPress.Security.NonceVerification -- Nonce is checked below.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

	if ( 'wpfw-settings' !== $page || empty( $_POST['wpfw_send_test_email'] ) ) {
		return;
	}

	if ( ! current_user_can( wpfw_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wp-form-wizard' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'wpfw_send_test_email' );

	$typed = isset( $_POST['wpfw_test_email_to'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['wpfw_test_email_to'] ) ) ) : '';
	// phpcs:enable

	$to     = sanitize_email( $typed );
	$result = array(
		'to'    => $typed,
		'sent'  => false,
		'error' => '',
	);

	if ( '' === $typed ) {
		$result['error'] = __( 'Enter the email address to send the test email to.', 'wp-form-wizard' );
		$result['field'] = true;
	} elseif ( ! is_email( $to ) || $to !== $typed ) {
		$result['error'] = __( 'Please enter a valid email address.', 'wp-form-wizard' );
		$result['field'] = true;
	} else {
		$result = array_merge( $result, wpfw_send_test_email( $to ) );
	}

	set_transient( wpfw_test_email_result_key(), $result, MINUTE_IN_SECONDS );

	wp_safe_redirect( wpfw_settings_url( 'smtp', array( 'wpfw_notice' => 'test_email' ) ) . '#wpfw-test-email' );
	exit;
}
add_action( 'admin_init', 'wpfw_handle_test_email' );

/**
 * Send the test email.
 *
 * @param string $to A valid email address.
 * @return array sent (bool), error (the mail server's / PHPMailer's message when it failed), via (smtp | wp_mail).
 */
function wpfw_send_test_email( $to ) {
	$use_smtp = (bool) wpfw_get_setting( 'smtp_enabled' ) && '' !== (string) wpfw_get_setting( 'smtp_host' );
	$sender   = wpfw_email_sender();
	$headers  = array( 'Content-Type: text/html; charset=UTF-8' );
	if ( '' !== $sender['header'] ) {
		$headers[] = $sender['header'];
	}

	$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$how  = $use_smtp
		/* translators: %s: SMTP host, e.g. smtp.gmail.com */
		? sprintf( __( 'It was sent through your SMTP server (%s).', 'wp-form-wizard' ), (string) wpfw_get_setting( 'smtp_host' ) )
		: __( 'SMTP is switched off, so it was sent with WordPress\'s own mail function (the web server\'s PHP mail, or another plugin that handles WordPress emails).', 'wp-form-wizard' );

	/* translators: %s: site title */
	$subject = sprintf( __( 'Test email from WP Form Wizard on %s', 'wp-form-wizard' ), $site );
	$message = '<!DOCTYPE html><html><body style="margin:0;padding:20px;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:14px;line-height:1.6;color:#1e1f21;">'
		. '<p>' . esc_html__( 'Good news: this test email arrived, so WP Form Wizard can send emails from your site.', 'wp-form-wizard' ) . '</p>'
		. '<p>' . esc_html( $how ) . '</p>'
		. '<p>' . esc_html__( 'Form notifications are sent the same way.', 'wp-form-wizard' ) . '</p>'
		. '<p style="color:#6b7280;">' . esc_html( home_url( '/' ) ) . '</p>'
		. '</body></html>';

	$message = apply_filters( 'wpfw_test_email_message', $message, $to );

	// Catch the reason when it fails (wp_mail() only returns false; the message comes with the wp_mail_failed action).
	$error   = '';
	$catcher = function ( $wp_error ) use ( &$error ) {
		if ( is_wp_error( $wp_error ) ) {
			$error = $wp_error->get_error_message();
		}
	};
	add_action( 'wp_mail_failed', $catcher );
	$sent = wpfw_mail( $to, $subject, $message, $headers, $sender['name'] );
	remove_action( 'wp_mail_failed', $catcher );

	do_action( 'wpfw_test_email_sent', $sent, $to, $error );

	return array(
		'sent'  => $sent,
		'error' => $sent ? '' : ( '' !== $error ? $error : __( 'The email could not be sent, and no reason was given.', 'wp-form-wizard' ) ),
		'via'   => $use_smtp ? 'smtp' : 'wp_mail',
	);
}

/**
 * The result of the last test email (once), for the screen.
 *
 * @return array|null to, sent, error, field (true when the address was the problem), via.
 */
function wpfw_get_test_email_result() {
	$result = get_transient( wpfw_test_email_result_key() );
	if ( ! is_array( $result ) ) {
		return null;
	}
	delete_transient( wpfw_test_email_result_key() );
	return $result;
}

/**
 * Notice for a test email result.
 *
 * @param array $result From wpfw_get_test_email_result().
 * @return array type, message.
 */
function wpfw_test_email_notice( $result ) {
	if ( ! empty( $result['sent'] ) ) {
		return array(
			'type'    => 'success',
			'message' => sprintf(
				/* translators: %s: email address */
				__( 'Test email sent to %s. If it does not arrive within a few minutes, check the spam folder.', 'wp-form-wizard' ),
				$result['to']
			),
		);
	}

	if ( ! empty( $result['field'] ) ) {
		return array(
			'type'    => 'error',
			'message' => __( 'The test email was not sent. Please check the address.', 'wp-form-wizard' ),
		);
	}

	return array(
		'type'    => 'error',
		'message' => sprintf(
			/* translators: %s: the error message of the mail server, e.g. "SMTP Error: Could not authenticate." */
			__( 'The test email could not be sent. Error: %s', 'wp-form-wizard' ),
			$result['error']
		),
	);
}
