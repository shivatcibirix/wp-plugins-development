<?php
/**
 * Form Settings > Email Notifications: the list of a form's notifications and the editor of one notification.
 *
 *   ...&action=settings&form_id=X&section=email_notifications                     List (like Fluent Forms).
 *   ...&section=email_notifications&notification=new                              Editor for a new notification.
 *   ...&section=email_notifications&notification=ID                               Editor of a notification.
 *   ...&section=email_notifications&wpfw_notification_action=...&notification=ID  Actions (GET + nonce, then
 *                                                                                 redirect): duplicate, toggle, delete.
 *   POST to the editor URL with wpfw_save_notification=1                          Save (then back to the list).
 *
 * The editor uses the same setting definitions, views (admin/views/settings-fields.php) and sanitizer
 * (wpfw_sanitize_setting_fields()) as the other settings screens. Storage and sending: includes/notifications.php.
 *
 * Views: admin/views/form-notifications.php (list), admin/views/form-notification-edit.php (editor).
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings of one notification (the editor's fields). Same definitions as Global Settings (admin/settings.php).
 *
 * @param object $form Form row.
 * @return array key => definition
 */
function wpfw_notification_fields( $form ) {
	$email_fields = wpfw_form_email_fields( $form );

	return apply_filters(
		'wpfw_notification_fields',
		array(
			'name'           => array(
				'type'       => 'text',
				'width'      => 'half',
				'label'      => __( 'Notification Name', 'wp-form-wizard' ),
				'tooltip'    => __( 'Only for you, to find the notification in the list. For example "Admin email" or "Auto-reply to the visitor".', 'wp-form-wizard' ),
				'required'   => true,
				'max_length' => 100,
			),
			'send_to_type'   => array(
				'type'    => 'radio',
				'width'   => 'half',
				'label'   => __( 'Send To', 'wp-form-wizard' ),
				'tooltip' => __( 'Send to fixed addresses (for example your team), or to the address the visitor typed in an Email field of this form (an auto-reply).', 'wp-form-wizard' ),
				'options' => array(
					'email' => __( 'Enter email addresses', 'wp-form-wizard' ),
					'field' => __( 'Email field of the form', 'wp-form-wizard' ),
				),
			),
			'send_to_emails' => array(
				'type'       => 'text',
				'label'      => __( 'Email Addresses', 'wp-form-wizard' ),
				'help'       => __( 'Separate several addresses with commas.', 'wp-form-wizard' ),
				'max_length' => 1000,
				'show_if'    => array( 'send_to_type' => 'email' ),
			),
			'send_to_field'  => array(
				'type'    => 'select',
				'label'   => __( 'Email Field', 'wp-form-wizard' ),
				'help'    => $email_fields
					? __( 'The email is sent to the address the visitor typed in this field.', 'wp-form-wizard' )
					: __( 'This form has no Email field yet. Add one in the Form Editor first.', 'wp-form-wizard' ),
				'options' => array( '' => __( '— Select an Email field —', 'wp-form-wizard' ) ) + $email_fields,
				'show_if' => array( 'send_to_type' => 'field' ),
			),
			'subject'        => array(
				'type'       => 'text',
				'label'      => __( 'Subject', 'wp-form-wizard' ),
				'required'   => true,
				'max_length' => 255,
				'tag_target' => true, // The tag buttons below the message can insert into this box too.
			),
			'message'        => array(
				'type'       => 'editor', // Visual editor (wp_editor()); saved with wp_kses_post().
				'label'      => __( 'Message', 'wp-form-wizard' ),
				'tooltip'    => __( 'Format the text and add links with the editor. Use the tags below to add the answers of the submission.', 'wp-form-wizard' ),
				'rows'       => 10,
				'required'   => true,
				'max_length' => 20000,
				'tag_target' => true,
				'tags'       => wpfw_email_placeholders( $form ),
			),
			'reply_to'       => array(
				'type'       => 'text',
				'width'      => 'third',
				'label'      => __( 'Reply To', 'wp-form-wizard' ),
				'tooltip'    => __( 'Where replies go. An address, or a field tag such as {field:email} to reply straight to the visitor.', 'wp-form-wizard' ),
				'max_length' => 255,
			),
			'cc'             => array(
				'type'       => 'text',
				'width'      => 'third',
				'label'      => __( 'CC', 'wp-form-wizard' ),
				'tooltip'    => __( 'Copy to these addresses (separate with commas). Every recipient sees them.', 'wp-form-wizard' ),
				'max_length' => 1000,
			),
			'bcc'            => array(
				'type'       => 'text',
				'width'      => 'third',
				'label'      => __( 'BCC', 'wp-form-wizard' ),
				'tooltip'    => __( 'Hidden copy to these addresses (separate with commas). Other recipients don\'t see them.', 'wp-form-wizard' ),
				'max_length' => 1000,
			),
			'enabled'        => array(
				'type'  => 'toggle',
				'label' => __( 'Send this notification', 'wp-form-wizard' ),
				'help'  => __( 'Switch off to keep the notification without sending it.', 'wp-form-wizard' ),
			),
		),
		$form
	);
}

/**
 * Checks across the notification's settings.
 *
 * @param array $clean  Sanitized values.
 * @param array $errors Errors so far.
 * @return array
 */
function wpfw_validate_notification( $clean, $errors ) {
	$invalid_list = function ( $list ) {
		$bad = array();
		foreach ( explode( ',', (string) $list ) as $email ) {
			$email = trim( $email );
			if ( '' !== $email && ! is_email( $email ) ) {
				$bad[] = $email;
			}
		}
		return $bad;
	};

	if ( 'field' === $clean['send_to_type'] ) {
		if ( '' === $clean['send_to_field'] && ! isset( $errors['send_to_field'] ) ) {
			$errors['send_to_field'] = __( 'Please choose the Email field to send to.', 'wp-form-wizard' );
		}
	} elseif ( '' === trim( $clean['send_to_emails'] ) ) {
		$errors['send_to_emails'] = __( 'Enter at least one email address.', 'wp-form-wizard' );
	}

	foreach ( array( 'send_to_emails', 'cc', 'bcc' ) as $key ) {
		if ( isset( $errors[ $key ] ) ) {
			continue;
		}
		$bad = $invalid_list( $clean[ $key ] );
		if ( $bad ) {
			/* translators: %s: the invalid email addresses */
			$errors[ $key ] = sprintf( __( 'Not a valid email address: %s', 'wp-form-wizard' ), implode( ', ', $bad ) );
		}
	}

	// Reply To: empty, one address, or one field tag like {field:email}.
	$reply_to = trim( $clean['reply_to'] );
	if ( '' !== $reply_to && ! isset( $errors['reply_to'] ) && ! is_email( $reply_to ) && ! preg_match( '/^\{field:[a-z0-9_\-]+\}$/i', $reply_to ) ) {
		$errors['reply_to'] = __( 'Enter one email address or a field tag such as {field:email}.', 'wp-form-wizard' );
	}

	return $errors;
}

/**
 * URL of the notifications list or of one notification's editor.
 *
 * @param int        $form_id         Form ID.
 * @param int|string $notification_id 0 = the list, 'new' = editor for a new notification, ID = editor.
 * @param array      $args            Extra query args.
 * @return string
 */
function wpfw_notification_url( $form_id, $notification_id = 0, $args = array() ) {
	if ( $notification_id ) {
		$args = array_merge( array( 'notification' => 'new' === $notification_id ? 'new' : absint( $notification_id ) ), $args );
	}
	return wpfw_form_settings_section_url( $form_id, 'email_notifications', $args );
}

/**
 * URL of a notification action (with nonce).
 *
 * @param int    $form_id         Form ID.
 * @param int    $notification_id Notification id.
 * @param string $action          duplicate | toggle | delete.
 * @return string
 */
function wpfw_notification_action_url( $form_id, $notification_id, $action ) {
	return wp_nonce_url(
		wpfw_notification_url(
			$form_id,
			0,
			array(
				'wpfw_notification_action' => $action,
				'notification'             => absint( $notification_id ),
			)
		),
		'wpfw_notification_' . $action . '_' . absint( $notification_id )
	);
}

/**
 * Transient key for a failed save of a notification by the current user.
 *
 * @param int $form_id Form ID.
 * @return string
 */
function wpfw_notification_errors_key( $form_id ) {
	return 'wpfw_notification_errors_' . get_current_user_id() . '_' . absint( $form_id );
}

/**
 * Is this request on a form's Email Notifications screen? Returns the form, or null.
 *
 * @return object|null
 */
function wpfw_notifications_request_form() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only reads where we are; actions check nonces.
	$page    = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$action  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
	$form_id = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0;
	// phpcs:enable

	if ( 'wpfw-forms' !== $page || 'settings' !== $action || 'email_notifications' !== $section ) {
		return null;
	}

	return wpfw_get_form( $form_id );
}

/**
 * Save a notification from the editor (POST, before output), then go back to the list (or the editor on errors).
 */
function wpfw_handle_notification_save() {
	if ( empty( $_POST['wpfw_save_notification'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked below.
		return;
	}

	$form = wpfw_notifications_request_form();
	if ( ! $form ) {
		return;
	}

	if ( ! current_user_can( wpfw_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wp-form-wizard' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'wpfw_save_notification_' . $form->id );

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce checked above.
	$notification_id = isset( $_POST['notification_id'] ) ? absint( $_POST['notification_id'] ) : 0;
	$raw             = isset( $_POST['wpfw_settings'] ) && is_array( $_POST['wpfw_settings'] ) ? wp_unslash( $_POST['wpfw_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized in wpfw_sanitize_setting_fields().
	// phpcs:enable

	if ( $notification_id && ! wpfw_get_form_notification( $form->id, $notification_id ) ) {
		wp_die( esc_html__( 'This notification does not exist any more.', 'wp-form-wizard' ), '', array( 'response' => 404 ) );
	}

	list( $clean, $errors ) = wpfw_sanitize_setting_fields( wpfw_notification_fields( $form ), $raw );
	$errors                 = wpfw_validate_notification( $clean, $errors );
	$errors                 = apply_filters( 'wpfw_notification_errors', $errors, $clean, $form, $notification_id );

	if ( $errors ) {
		set_transient(
			wpfw_notification_errors_key( $form->id ),
			array(
				'notification' => $notification_id,
				'errors'       => $errors,
				'values'       => $clean,
			),
			MINUTE_IN_SECONDS
		);
		wp_safe_redirect( wpfw_notification_url( $form->id, $notification_id ? $notification_id : 'new', array( 'wpfw_notice' => 'settings_error' ) ) );
		exit;
	}

	$saved_id = wpfw_save_form_notification( $form->id, apply_filters( 'wpfw_sanitize_notification', $clean, $raw, $form ), $notification_id );
	if ( ! $saved_id ) {
		wp_die( esc_html__( 'Could not save the notification. Please try again.', 'wp-form-wizard' ), '', array( 'response' => 500 ) );
	}

	do_action( 'wpfw_notification_saved', $saved_id, $clean, $form );

	wp_safe_redirect( wpfw_notification_url( $form->id, 0, array( 'wpfw_notice' => 'notification_saved' ) ) );
	exit;
}
add_action( 'admin_init', 'wpfw_handle_notification_save' );

/**
 * List actions (GET link + nonce): duplicate, toggle (on/off), delete. Then back to the list with a notice.
 */
function wpfw_handle_notification_action() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce checked below.
	$action          = isset( $_GET['wpfw_notification_action'] ) ? sanitize_key( wp_unslash( $_GET['wpfw_notification_action'] ) ) : '';
	$notification_id = isset( $_GET['notification'] ) ? absint( $_GET['notification'] ) : 0;
	// phpcs:enable

	if ( '' === $action ) {
		return;
	}

	$form = wpfw_notifications_request_form();
	if ( ! $form ) {
		return;
	}

	if ( ! current_user_can( wpfw_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wp-form-wizard' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'wpfw_notification_' . $action . '_' . $notification_id );

	$notification = wpfw_get_form_notification( $form->id, $notification_id );
	if ( ! $notification ) {
		wp_die( esc_html__( 'This notification does not exist any more.', 'wp-form-wizard' ), '', array( 'response' => 404 ) );
	}

	$notice = '';
	switch ( $action ) {
		case 'duplicate':
			/* translators: %s: notification name */
			$notification['name'] = sprintf( __( '%s (Copy)', 'wp-form-wizard' ), $notification['name'] );
			$notification['name'] = mb_substr( $notification['name'], 0, 100 );
			if ( wpfw_save_form_notification( $form->id, $notification ) ) {
				$notice = 'notification_duplicated';
			}
			break;

		case 'toggle':
			$notification['enabled'] = empty( $notification['enabled'] ) ? 1 : 0;
			if ( wpfw_save_form_notification( $form->id, $notification, $notification_id ) ) {
				$notice = $notification['enabled'] ? 'notification_enabled' : 'notification_disabled';
			}
			break;

		case 'delete':
			if ( wpfw_delete_form_notification( $form->id, $notification_id ) ) {
				$notice = 'notification_deleted';
			}
			break;

		default:
			do_action( "wpfw_notification_action_{$action}", $notification_id, $notification, $form );
			break;
	}

	wp_safe_redirect( wpfw_notification_url( $form->id, 0, $notice ? array( 'wpfw_notice' => $notice ) : array() ) );
	exit;
}
add_action( 'admin_init', 'wpfw_handle_notification_action' );

/**
 * Print the Email Notifications section (list or editor). Called by admin/views/form-settings.php
 * through the section's 'render' callback.
 *
 * @param object $form    Form row.
 * @param array  $section Section definition.
 */
function wpfw_render_notifications_section( $form, $section ) {
	$requested = isset( $_GET['notification'] ) ? sanitize_key( wp_unslash( $_GET['notification'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the screen.
	$notice    = wpfw_notifications_notice();

	// Editor: a new notification or an existing one.
	if ( '' !== $requested ) {
		$notification_id = 'new' === $requested ? 0 : absint( $requested );
		$notification    = $notification_id ? wpfw_get_form_notification( $form->id, $notification_id ) : wpfw_default_notification();

		if ( ! $notification ) {
			wpfw_admin_view( 'form-notifications', wpfw_notifications_list_args( $form, $section, array( 'type' => 'error', 'message' => __( 'This notification does not exist any more.', 'wp-form-wizard' ) ) ) );
			return;
		}

		$errors = array();
		$failed = get_transient( wpfw_notification_errors_key( $form->id ) );
		if ( $failed ) {
			delete_transient( wpfw_notification_errors_key( $form->id ) );
			if ( (int) $failed['notification'] === $notification_id ) {
				$notification = array_merge( $notification, (array) $failed['values'] );
				$errors       = (array) $failed['errors'];
			}
		}

		wpfw_admin_view(
			'form-notification-edit',
			array(
				'form'            => $form,
				'notification_id' => $notification_id,
				'fields'          => wpfw_notification_fields( $form ),
				'values'          => $notification,
				'errors'          => $errors,
				'notice'          => $errors ? $notice : null,
			)
		);
		return;
	}

	wpfw_admin_view( 'form-notifications', wpfw_notifications_list_args( $form, $section, $notice ) );
}

/**
 * Data for the notifications list view.
 *
 * @param object     $form    Form row.
 * @param array      $section Section definition.
 * @param array|null $notice  Notice to show.
 * @return array
 */
function wpfw_notifications_list_args( $form, $section, $notice ) {
	return array(
		'form'          => $form,
		'section'       => $section,
		'notifications' => wpfw_get_form_notifications( $form->id ),
		'email_fields'  => wpfw_form_email_fields( $form ),
		'notice'        => $notice,
	);
}

/**
 * Notice after a notification action (?wpfw_notice=...).
 *
 * @return array|null array( type, message )
 */
function wpfw_notifications_notice() {
	$key = isset( $_GET['wpfw_notice'] ) ? sanitize_key( wp_unslash( $_GET['wpfw_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.

	$messages = array(
		'notification_saved'      => __( 'Notification saved.', 'wp-form-wizard' ),
		'notification_duplicated' => __( 'Notification duplicated.', 'wp-form-wizard' ),
		'notification_enabled'    => __( 'Notification switched on.', 'wp-form-wizard' ),
		'notification_disabled'   => __( 'Notification switched off.', 'wp-form-wizard' ),
		'notification_deleted'    => __( 'Notification deleted.', 'wp-form-wizard' ),
		'settings_error'          => __( 'The notification was not saved. Please correct the highlighted fields.', 'wp-form-wizard' ),
	);

	if ( ! isset( $messages[ $key ] ) ) {
		return null;
	}

	return array(
		'type'    => 'settings_error' === $key ? 'error' : 'success',
		'message' => $messages[ $key ],
	);
}
