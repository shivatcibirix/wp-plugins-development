<?php
/**
 * Email notifications of a form: storage, placeholder tags and sending.
 *
 * Each form can have any number of notifications (like Fluent Forms), managed on the form's
 * Form Settings > Email Notifications screen (admin/form-notifications.php).
 *
 * Storage: table wpfw_form_meta, one row per notification:
 *   form_id = the form, meta_key = "email_notification", meta_value = JSON:
 *   { "name": "Admin Notification", "enabled": 1, "send_to_type": "email" | "field",
 *     "send_to_emails": "a@example.com, b@example.com", "send_to_field": "email",
 *     "subject": "New entry: {form_title}", "message": "{all_fields}",
 *     "reply_to": "{field:email}", "cc": "", "bcc": "" }
 *   The row id is the notification's id. Duplicating / deleting a form copies / removes its rows.
 *
 * Sending: wpfw_send_form_notifications() runs on wpfw_after_submission (after the entry is saved). Every enabled
 * notification becomes one HTML email via wp_mail(). When Global Settings > SMTP is on, the email goes through
 * that SMTP server (only this plugin's emails: the SMTP setup is added just for our wp_mail() call).
 * A failed email never stops the submission; it fires the wpfw_notification_failed action.
 *
 * Placeholder tags in subject and message (and {field:...} in Reply-To): see wpfw_email_placeholders().
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

define( 'WPFW_NOTIFICATION_META_KEY', 'email_notification' );

/**
 * Settings of a new notification.
 *
 * @return array
 */
function wpfw_default_notification() {
	return apply_filters(
		'wpfw_default_notification',
		array(
			'name'           => '',
			'enabled'        => 1,
			'send_to_type'   => 'email', // email (typed addresses) | field (an Email field of the form).
			'send_to_emails' => (string) get_option( 'admin_email' ),
			'send_to_field'  => '',
			/* translators: Keep {form_title} as it is: it is replaced by the form's title. */
			'subject'        => __( 'New entry: {form_title}', 'wp-form-wizard' ),
			'message'        => '{all_fields}',
			'reply_to'       => '',
			'cc'             => '',
			'bcc'            => '',
		)
	);
}

/**
 * All notifications of a form, oldest first.
 *
 * @param int $form_id Form ID.
 * @return array notification id => settings (with defaults filled in).
 */
function wpfw_get_form_notifications( $form_id ) {
	global $wpdb;

	$table = wpfw_table( 'form_meta' );
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, meta_value FROM {$table} WHERE form_id = %d AND meta_key = %s ORDER BY id ASC", absint( $form_id ), WPFW_NOTIFICATION_META_KEY ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	$notifications = array();
	foreach ( (array) $rows as $row ) {
		$data = json_decode( (string) $row->meta_value, true );

		$notifications[ (int) $row->id ] = array_merge( wpfw_default_notification(), is_array( $data ) ? $data : array() );
	}

	return $notifications;
}

/**
 * One notification of a form.
 *
 * @param int $form_id         Form ID.
 * @param int $notification_id Notification id.
 * @return array|null
 */
function wpfw_get_form_notification( $form_id, $notification_id ) {
	$notifications = wpfw_get_form_notifications( $form_id );
	return isset( $notifications[ (int) $notification_id ] ) ? $notifications[ (int) $notification_id ] : null;
}

/**
 * Create or update a notification.
 *
 * @param int   $form_id         Form ID.
 * @param array $data            Sanitized settings.
 * @param int   $notification_id 0 = create.
 * @return int The notification id (0 on failure).
 */
function wpfw_save_form_notification( $form_id, $data, $notification_id = 0 ) {
	global $wpdb;

	$table = wpfw_table( 'form_meta' );
	$data  = array_intersect_key( array_merge( wpfw_default_notification(), (array) $data ), wpfw_default_notification() );
	$json  = wp_json_encode( $data );

	if ( $notification_id ) {
		$updated = $wpdb->update(
			$table,
			array( 'meta_value' => $json ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_value -- Own table, by primary key.
			array(
				'id'       => absint( $notification_id ),
				'form_id'  => absint( $form_id ),
				'meta_key' => WPFW_NOTIFICATION_META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key -- Own table.
			)
		);
		return false === $updated ? 0 : absint( $notification_id );
	}

	$inserted = $wpdb->insert(
		$table,
		array(
			'form_id'    => absint( $form_id ),
			'meta_key'   => WPFW_NOTIFICATION_META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key -- Own table.
			'meta_value' => $json, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_value -- Own table.
		)
	);

	return $inserted ? (int) $wpdb->insert_id : 0;
}

/**
 * Delete a notification.
 *
 * @param int $form_id         Form ID.
 * @param int $notification_id Notification id.
 * @return bool
 */
function wpfw_delete_form_notification( $form_id, $notification_id ) {
	global $wpdb;

	return (bool) $wpdb->delete(
		wpfw_table( 'form_meta' ),
		array(
			'id'       => absint( $notification_id ),
			'form_id'  => absint( $form_id ),
			'meta_key' => WPFW_NOTIFICATION_META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key -- Own table.
		)
	);
}

/**
 * Give a new form its "Admin Notification" (like Fluent Forms), so a new form emails the site admin
 * without any setup. Called by "Add New Form" (wpfw_handle_new_form() in admin/forms.php) only: duplicated
 * forms copy the original's notifications instead, and forms made by code get none unless they call this.
 *
 * Unlike Fluent Forms (which adds it switched off), it starts switched on: the owner wants new forms to email
 * without setup. Switch it off or delete it on Form Settings > Email Notifications.
 *
 * @param int $form_id Form ID.
 * @return int The notification id, or 0 when none was added.
 */
function wpfw_add_default_notification( $form_id ) {
	/**
	 * Add the default Admin Notification to a new form? Return false to start new forms without one.
	 *
	 * @param bool $add     Default true.
	 * @param int  $form_id Form ID.
	 */
	if ( ! apply_filters( 'wpfw_add_default_notification', true, $form_id ) ) {
		return 0;
	}

	$notification = array_merge(
		wpfw_default_notification(),
		array(
			'name'    => __( 'Admin Notification', 'wp-form-wizard' ),
			/* translators: Keep the tags in {} as they are: they are replaced by the answers, the page address, the date and a link to the entry. */
			'message' => __( "{all_fields}\n\nSent from {page_url} on {submission_date}.\nView the entry: {entry_url}", 'wp-form-wizard' ),
		)
	);

	/**
	 * The default notification of a new form (same keys as wpfw_default_notification()).
	 *
	 * @param array $notification Settings.
	 * @param int   $form_id      Form ID.
	 */
	$notification = apply_filters( 'wpfw_new_form_notification', $notification, $form_id );

	// No valid address to send to (e.g. an unusual admin email): add nothing rather than a notification that fails.
	if ( ! is_array( $notification ) || ( 'email' === $notification['send_to_type'] && ! wpfw_parse_email_list( $notification['send_to_emails'] ) ) ) {
		return 0;
	}

	return wpfw_save_form_notification( $form_id, $notification );
}

/**
 * The form's input fields that collect an email address (for "Send To: Email field" and {field:...} in Reply-To).
 *
 * @param object $form Form row.
 * @return array field name => label
 */
function wpfw_form_email_fields( $form ) {
	$fields = array();
	foreach ( wpfw_get_input_fields( wpfw_get_form_fields( $form ) ) as $field ) {
		if ( isset( $field['type'], $field['name'] ) && 'email' === $field['type'] ) {
			$fields[ $field['name'] ] = '' !== (string) ( isset( $field['label'] ) ? $field['label'] : '' ) ? $field['label'] : $field['name'];
		}
	}
	return $fields;
}

/**
 * Placeholder tags available in a form's notifications, shown as clickable buttons under the message.
 *
 * @param object $form Form row.
 * @return array tag => description
 */
function wpfw_email_placeholders( $form ) {
	$tags = array(
		'{all_fields}'      => __( 'All answers as a table', 'wp-form-wizard' ),
		'{form_title}'      => __( 'Form title', 'wp-form-wizard' ),
		'{entry_id}'        => __( 'Entry number', 'wp-form-wizard' ),
		'{entry_url}'       => __( 'Link to the entry in the admin', 'wp-form-wizard' ),
		'{submission_date}' => __( 'Date and time of the submission', 'wp-form-wizard' ),
		'{page_url}'        => __( 'Page the form was sent from', 'wp-form-wizard' ),
		'{site_name}'       => __( 'Site title', 'wp-form-wizard' ),
		'{site_url}'        => __( 'Site address', 'wp-form-wizard' ),
		'{admin_email}'     => __( 'Site admin email', 'wp-form-wizard' ),
	);

	foreach ( wpfw_get_input_fields( wpfw_get_form_fields( $form ) ) as $field ) {
		if ( empty( $field['name'] ) ) {
			continue;
		}
		$label = ! empty( $field['label'] ) ? $field['label'] : $field['name'];
		/* translators: %s: field label */
		$tags[ '{field:' . $field['name'] . '}' ] = sprintf( __( 'Answer to "%s"', 'wp-form-wizard' ), $label );
	}

	return apply_filters( 'wpfw_email_placeholders', $tags, $form );
}

/**
 * One submitted value for an HTML email: option labels, line breaks kept, uploaded files as links.
 *
 * @param mixed $value Submitted value.
 * @param array $field Field definition.
 * @return string HTML (escaped).
 */
function wpfw_email_value_html( $value, $field ) {
	if ( isset( $field['type'] ) && 'file' === $field['type'] ) {
		$links = array();
		foreach ( (array) $value as $url ) {
			if ( '' !== (string) $url ) {
				$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html( wpfw_uploaded_file_name( $url ) ) . '</a>';
			}
		}
		return implode( '<br>', $links );
	}

	return nl2br( esc_html( wpfw_format_entry_value( $value, $field ) ) );
}

/**
 * {all_fields}: every answered field as a two-column table (label | answer). Empty answers are left out.
 *
 * @param array $fields Input fields of the form.
 * @param array $values Submitted values, keyed by field name.
 * @return string HTML.
 */
function wpfw_email_all_fields_html( $fields, $values ) {
	$rows = '';
	foreach ( $fields as $field ) {
		$name  = isset( $field['name'] ) ? $field['name'] : '';
		$value = isset( $values[ $name ] ) ? $values[ $name ] : '';
		$html  = '' === $name ? '' : wpfw_email_value_html( $value, $field );
		if ( '' === $html ) {
			continue;
		}
		$label = ! empty( $field['label'] ) ? $field['label'] : $name;

		$rows .= '<tr>'
			. '<th style="padding:8px 12px;border:1px solid #e5e7eb;background:#f7f8fa;text-align:left;vertical-align:top;width:35%;">' . esc_html( $label ) . '</th>'
			. '<td style="padding:8px 12px;border:1px solid #e5e7eb;vertical-align:top;">' . $html . '</td>'
			. '</tr>';
	}

	return '' === $rows ? '' : '<table cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;font-size:14px;">' . $rows . '</table>';
}

/**
 * Values of the placeholder tags for one submission.
 *
 * @param object $form     Form row.
 * @param int    $entry_id Entry ID.
 * @param array  $values   Submitted values, keyed by field name.
 * @param bool   $html     True: values for the HTML message (escaped). False: plain text for the subject.
 * @return array tag => value
 */
function wpfw_email_tag_values( $form, $entry_id, $values, $html ) {
	$entry  = wpfw_get_entry( $entry_id );
	$fields = wpfw_get_input_fields( wpfw_get_form_fields( $form ) );
	$date   = $entry ? mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $entry->created_at ) : '';
	$page   = $entry ? (string) $entry->source_url : '';
	$link   = admin_url( 'admin.php?page=wpfw-entries&action=view&entry_id=' . absint( $entry_id ) );

	$plain = array(
		'{form_title}'      => (string) $form->title,
		'{entry_id}'        => (string) absint( $entry_id ),
		'{entry_url}'       => $link,
		'{submission_date}' => $date,
		'{page_url}'        => $page,
		'{site_name}'       => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'{site_url}'        => home_url( '/' ),
		'{admin_email}'     => (string) get_option( 'admin_email' ),
	);

	$tags = array();
	foreach ( $plain as $tag => $value ) {
		$tags[ $tag ] = $html ? esc_html( $value ) : $value;
	}
	if ( $html ) {
		// Addresses as links.
		foreach ( array( '{entry_url}', '{page_url}', '{site_url}' ) as $tag ) {
			$tags[ $tag ] = '' === $plain[ $tag ] ? '' : '<a href="' . esc_url( $plain[ $tag ] ) . '">' . esc_html( $plain[ $tag ] ) . '</a>';
		}
	}

	$tags['{all_fields}'] = $html ? wpfw_email_all_fields_html( $fields, $values ) : '';

	foreach ( $fields as $field ) {
		if ( empty( $field['name'] ) ) {
			continue;
		}
		$value = isset( $values[ $field['name'] ] ) ? $values[ $field['name'] ] : '';

		$tags[ '{field:' . $field['name'] . '}' ] = $html ? wpfw_email_value_html( $value, $field ) : wpfw_format_entry_value( $value, $field );
	}

	return apply_filters( 'wpfw_email_tag_values', $tags, $form, $entry_id, $values, $html );
}

/**
 * Replace the tags in a text. Unknown tags are left as they are.
 *
 * @param string $text Text with tags.
 * @param array  $tags tag => value (from wpfw_email_tag_values()).
 * @return string
 */
function wpfw_replace_email_tags( $text, $tags ) {
	return strtr( (string) $text, $tags );
}

/**
 * Email addresses from a comma separated list. Invalid addresses are dropped.
 *
 * @param string $list e.g. "a@example.com, b@example.com".
 * @return string[]
 */
function wpfw_parse_email_list( $list ) {
	$emails = array();
	foreach ( explode( ',', (string) $list ) as $email ) {
		$email = sanitize_email( trim( $email ) );
		if ( '' !== $email && is_email( $email ) ) {
			$emails[] = $email;
		}
	}
	return array_values( array_unique( $emails ) );
}

/**
 * Send the enabled notifications of a form for a new entry (on wpfw_after_submission).
 *
 * @param int    $entry_id Entry ID.
 * @param object $form     Form row.
 * @param array  $values   Sanitized submitted values, keyed by field name.
 */
function wpfw_send_form_notifications( $entry_id, $form, $values ) {
	foreach ( wpfw_get_form_notifications( $form->id ) as $notification_id => $notification ) {
		if ( empty( $notification['enabled'] ) ) {
			continue;
		}
		wpfw_send_notification( $notification_id, $notification, $entry_id, $form, $values );
	}
}
add_action( 'wpfw_after_submission', 'wpfw_send_form_notifications', 10, 3 );

/**
 * Build and send one notification.
 *
 * @param int    $notification_id Notification id.
 * @param array  $notification    Notification settings.
 * @param int    $entry_id        Entry ID.
 * @param object $form            Form row.
 * @param array  $values          Submitted values.
 * @return bool True when wp_mail() accepted the email.
 */
function wpfw_send_notification( $notification_id, $notification, $entry_id, $form, $values ) {
	// Recipients: typed addresses, or the address the visitor typed in an Email field.
	if ( 'field' === $notification['send_to_type'] ) {
		$field_value = isset( $values[ $notification['send_to_field'] ] ) ? (string) $values[ $notification['send_to_field'] ] : '';
		$to          = wpfw_parse_email_list( $field_value );
	} else {
		$to = wpfw_parse_email_list( $notification['send_to_emails'] );
	}

	if ( ! $to ) {
		do_action( 'wpfw_notification_failed', $notification_id, $notification, $entry_id, $form, 'no_recipient' );
		return false;
	}

	$text_tags = wpfw_email_tag_values( $form, $entry_id, $values, false );
	$html_tags = wpfw_email_tag_values( $form, $entry_id, $values, true );

	// Subject: plain text on one line.
	$subject = trim( preg_replace( '/[\r\n]+/', ' ', wpfw_replace_email_tags( $notification['subject'], $text_tags ) ) );

	// Message: HTML from the visual editor, limited to safe tags first (messages saved before the editor are plain
	// text and stay as they were), then the tags get their (already escaped) HTML values. wpautop() turns the
	// editor's line breaks into paragraphs, as WordPress does for post content.
	$body = wpautop( wpfw_replace_email_tags( wp_kses_post( $notification['message'] ), $html_tags ) );
	$body = '<!DOCTYPE html><html><body style="margin:0;padding:20px;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:14px;line-height:1.6;color:#1e1f21;">' . $body . '</body></html>';

	$headers = array( 'Content-Type: text/html; charset=UTF-8' );

	$sender    = wpfw_email_sender();
	$from_name = $sender['name'];
	if ( '' !== $sender['header'] ) {
		$headers[] = $sender['header'];
	}

	$reply_to = wpfw_parse_email_list( wpfw_replace_email_tags( $notification['reply_to'], $text_tags ) );
	if ( $reply_to ) {
		$headers[] = 'Reply-To: ' . implode( ', ', $reply_to );
	}
	foreach ( array( 'cc' => 'Cc', 'bcc' => 'Bcc' ) as $key => $header ) {
		foreach ( wpfw_parse_email_list( $notification[ $key ] ) as $address ) {
			$headers[] = $header . ': ' . $address;
		}
	}

	/**
	 * The email before it is sent. Return an empty 'to' to skip it.
	 *
	 * @param array  $email           to (array), subject, message (HTML), headers (array).
	 * @param array  $notification    Notification settings.
	 * @param int    $entry_id        Entry ID.
	 * @param object $form            Form row.
	 */
	$email = apply_filters(
		'wpfw_notification_email',
		array(
			'to'      => $to,
			'subject' => $subject,
			'message' => $body,
			'headers' => $headers,
		),
		$notification,
		$entry_id,
		$form
	);

	if ( empty( $email['to'] ) ) {
		return false;
	}

	$sent = wpfw_mail( $email['to'], $email['subject'], $email['message'], $email['headers'], $from_name );

	if ( $sent ) {
		do_action( 'wpfw_notification_sent', $notification_id, $notification, $entry_id, $form, $email );
	} else {
		do_action( 'wpfw_notification_failed', $notification_id, $notification, $entry_id, $form, 'wp_mail' );
	}

	return $sent;
}

/**
 * Sender of this plugin's emails: Global Settings > SMTP "From email / From name" when filled in,
 * WordPress's default address otherwise. Shared by notifications and the test email, so both look the same.
 *
 * @return array name (From name, never empty when the site has a title), header ("From: ..." or '' for the default).
 */
function wpfw_email_sender() {
	$from_email = sanitize_email( (string) wpfw_get_setting( 'smtp_from_email' ) );
	$from_name  = wpfw_email_header_text( (string) wpfw_get_setting( 'smtp_from_name' ) );
	if ( '' === $from_name ) {
		$from_name = wpfw_email_header_text( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
	}

	return array(
		'name'   => $from_name,
		'header' => '' !== $from_email && is_email( $from_email ) ? 'From: ' . $from_name . ' <' . $from_email . '>' : '',
	);
}

/**
 * Text that is safe inside an email header: no line breaks (header injection), no < > or quotes.
 *
 * @param string $text Text.
 * @return string
 */
function wpfw_email_header_text( $text ) {
	return trim( str_replace( array( "\r", "\n", '<', '>', '"' ), '', sanitize_text_field( $text ) ) );
}

/**
 * wp_mail() for this plugin's emails: through the plugin's SMTP settings when they are switched on.
 * The SMTP setup and the sender name are added only for this one call, so other WordPress emails are not changed.
 *
 * @param string|array $to        Recipients.
 * @param string       $subject   Subject.
 * @param string       $message   HTML message.
 * @param array        $headers   Headers.
 * @param string       $from_name Sender name (used when no From header is given).
 * @return bool
 */
function wpfw_mail( $to, $subject, $message, $headers = array(), $from_name = '' ) {
	$use_smtp  = (bool) wpfw_get_setting( 'smtp_enabled' ) && '' !== (string) wpfw_get_setting( 'smtp_host' );
	$name_hook = function ( $name ) use ( $from_name ) {
		return '' !== $from_name ? $from_name : $name;
	};

	if ( $use_smtp ) {
		add_action( 'phpmailer_init', 'wpfw_configure_smtp', 99 );
	}
	add_filter( 'wp_mail_from_name', $name_hook, 99 );

	$sent = wp_mail( $to, $subject, $message, $headers );

	remove_filter( 'wp_mail_from_name', $name_hook, 99 );
	if ( $use_smtp ) {
		remove_action( 'phpmailer_init', 'wpfw_configure_smtp', 99 );
	}

	return (bool) $sent;
}

/**
 * Point PHPMailer at the SMTP server from Global Settings > SMTP (only during wpfw_mail()).
 *
 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer The mailer WordPress uses.
 */
function wpfw_configure_smtp( $phpmailer ) {
	$encryption = (string) wpfw_get_setting( 'smtp_encryption' );

	$phpmailer->isSMTP();
	$phpmailer->Host       = (string) wpfw_get_setting( 'smtp_host' ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer property.
	$phpmailer->Port       = (int) wpfw_get_setting( 'smtp_port' ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	$phpmailer->SMTPSecure = in_array( $encryption, array( 'tls', 'ssl' ), true ) ? $encryption : ''; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	if ( 'none' === $encryption ) {
		$phpmailer->SMTPAutoTLS = false; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}

	$phpmailer->SMTPAuth = (bool) wpfw_get_setting( 'smtp_auth' ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	if ( $phpmailer->SMTPAuth ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$phpmailer->Username = (string) wpfw_get_setting( 'smtp_username' ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$phpmailer->Password = (string) wpfw_get_setting( 'smtp_password' ); // Decrypted by wpfw_get_setting(). phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}
}
