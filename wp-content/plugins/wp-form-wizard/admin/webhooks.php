<?php
/**
 * Form Wizard > Integrations > Webhook > Settings: the list of webhooks and the editor of one webhook.
 *
 * Webhooks are GLOBAL (owner, 2026-12-22): each one gets every entry of every form, with all its fields.
 * No per-form webhooks, no field mapping. Storage: includes/webhooks.php (option "wpfw_webhooks").
 * The list can be managed while the Webhook integration is switched off; then nothing is sent (a note says so).
 *
 *   admin.php?page=wpfw-integrations&integration=webhook                        List.
 *   ...&integration=webhook&webhook=new                                         Editor for a new webhook.
 *   ...&integration=webhook&webhook=ID                                          Editor of a webhook.
 *   ...&integration=webhook&wpfw_webhook_action=...&webhook=ID                  Actions (GET + nonce, then redirect):
 *                                                                               duplicate, toggle, delete.
 *   POST to the editor URL with wpfw_save_webhook=1                             Save (then back to the list).
 *
 * The editor uses the shared setting definitions, view (admin/views/settings-fields.php) and sanitizer
 * (wpfw_sanitize_setting_fields()). The secret (token / API key / password) is a "password" setting: never printed,
 * empty keeps the saved one, stored encrypted by wpfw_save_webhook().
 *
 * Fields follow Fluent Forms' WebHook feed: Request URL, Method, Format, Authentication, Headers.
 * Authentication "OAuth 2.0" (client credentials) has a "Test Connection" box in the editor: it asks the token URL
 * for an access token with the SAVED settings (POST + nonce, full page load, result shown once; admin/views/
 * webhook-oauth-test.php). Not built yet: the sending itself (Integrations step 4).
 *
 * Views: admin/views/webhooks.php (list), admin/views/webhook-edit.php (editor).
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Regex for an HTTP header name (RFC 9110 "token"), e.g. X-API-Key.
 *
 * @return string
 */
function wpfw_header_name_pattern() {
	return '/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+$/';
}

/**
 * Settings of one webhook (the editor's fields). Same definitions as Global Settings (admin/settings.php).
 *
 * @return array key => definition
 */
function wpfw_webhook_fields() {
	/* translators: %s: the header name that was typed */
	$header_message = __( '"%s" is not a valid header name. Use letters, numbers and dashes, for example X-API-Key.', 'wp-form-wizard' );

	return apply_filters(
		'wpfw_webhook_fields',
		array(
			'name'           => array(
				'type'       => 'text',
				'label'      => __( 'Name', 'wp-form-wizard' ),
				'tooltip'    => __( 'Only for you, to find the webhook in the list. For example "Zapier" or "CRM".', 'wp-form-wizard' ),
				'required'   => true,
				'max_length' => 100,
			),
			'request_url'    => array(
				'type'     => 'url',
				'label'    => __( 'Request URL', 'wp-form-wizard' ),
				'tooltip'  => __( 'The address the entries are sent to. The app that receives them (Zapier, Make, n8n, a CRM...) gives you this URL.', 'wp-form-wizard' ),
				'help'     => __( 'Use an https:// address, so the data is encrypted on the way.', 'wp-form-wizard' ),
				'required' => true,
			),
			'request_method' => array(
				'type'    => 'select',
				'width'   => 'half',
				'label'   => __( 'Request Method', 'wp-form-wizard' ),
				'tooltip' => __( 'Most apps expect POST. Check the receiving app\'s instructions.', 'wp-form-wizard' ),
				'options' => wpfw_webhook_methods(),
			),
			'request_format' => array(
				'type'    => 'select',
				'width'   => 'half',
				'label'   => __( 'Request Format', 'wp-form-wizard' ),
				'tooltip' => __( 'How the data is written in the request. JSON suits most apps; Form data is what a normal web form sends.', 'wp-form-wizard' ),
				'options' => array(
					'json' => __( 'JSON', 'wp-form-wizard' ),
					'form' => __( 'Form data', 'wp-form-wizard' ),
				),
				'show_if' => array( 'request_method' => array( 'POST', 'PUT', 'PATCH', 'DELETE' ) ),
			),
			'auth_type'      => array(
				'type'    => 'select',
				'width'   => 'half',
				'label'   => __( 'Authentication', 'wp-form-wizard' ),
				'tooltip' => __( 'How the receiving app knows the request comes from your site. Use what its instructions ask for.', 'wp-form-wizard' ),
				'options' => array(
					'none'   => __( 'None', 'wp-form-wizard' ),
					'bearer' => __( 'Bearer token', 'wp-form-wizard' ),
					'header' => __( 'API key in a header', 'wp-form-wizard' ),
					'basic'  => __( 'Basic auth (username and password)', 'wp-form-wizard' ),
					'oauth2' => __( 'OAuth 2.0 (client ID and client secret)', 'wp-form-wizard' ),
				),
			),
			'auth_header'    => array(
				'type'        => 'text',
				'width'       => 'half',
				'label'       => __( 'Header Name', 'wp-form-wizard' ),
				'tooltip'     => __( 'The header that carries the API key, as the receiving app names it.', 'wp-form-wizard' ),
				'placeholder' => 'X-API-Key',
				'max_length'  => 100,
				'show_if'     => array( 'auth_type' => 'header' ),
			),
			'auth_username'  => array(
				'type'       => 'text',
				'width'      => 'half',
				'label'      => __( 'Username', 'wp-form-wizard' ),
				'max_length' => 255,
				'show_if'    => array( 'auth_type' => 'basic' ),
			),
			'auth_secret'    => array(
				'type'       => 'password',
				'width'      => 'half',
				'label'      => __( 'Token / API Key / Password', 'wp-form-wizard' ),
				'tooltip'    => __( 'Stored encrypted and never shown again. Leave the box empty to keep the saved one.', 'wp-form-wizard' ),
				'max_length' => 2000,
				'show_if'    => array( 'auth_type' => array( 'bearer', 'header', 'basic' ) ),
			),
			'oauth_token_url'     => array(
				'type'    => 'url',
				'label'   => __( 'Token URL', 'wp-form-wizard' ),
				'tooltip' => __( 'The OAuth token endpoint of the receiving service (often ending in /oauth/token or /token). Your site asks it for a short-lived access token and sends that token with each entry.', 'wp-form-wizard' ),
				'help'    => __( 'Use an https:// address: the client secret is sent to it.', 'wp-form-wizard' ),
				'show_if' => array( 'auth_type' => 'oauth2' ),
			),
			'oauth_client_id'     => array(
				'type'       => 'text',
				'width'      => 'half',
				'label'      => __( 'Client ID', 'wp-form-wizard' ),
				'max_length' => 255,
				'show_if'    => array( 'auth_type' => 'oauth2' ),
			),
			'oauth_client_secret' => array(
				'type'       => 'password',
				'width'      => 'half',
				'label'      => __( 'Client Secret', 'wp-form-wizard' ),
				'tooltip'    => __( 'Stored encrypted and never shown again. Leave the box empty to keep the saved one.', 'wp-form-wizard' ),
				'max_length' => 2000,
				'show_if'    => array( 'auth_type' => 'oauth2' ),
			),
			'oauth_scope'         => array(
				'type'       => 'text',
				'width'      => 'half',
				'label'      => __( 'Scope', 'wp-form-wizard' ),
				'tooltip'    => __( 'Optional. The permissions to ask for, separated by spaces, if the service needs them.', 'wp-form-wizard' ),
				'max_length' => 500,
				'show_if'    => array( 'auth_type' => 'oauth2' ),
			),
			'oauth_client_auth'   => array(
				'type'    => 'select',
				'width'   => 'half',
				'label'   => __( 'Send Client Details', 'wp-form-wizard' ),
				'tooltip' => __( 'How the client ID and secret are sent to the token URL. Services differ: if the test fails with "invalid_client", try the other one.', 'wp-form-wizard' ),
				'options' => array(
					'body'  => __( 'In the request body', 'wp-form-wizard' ),
					'basic' => __( 'As a Basic auth header', 'wp-form-wizard' ),
				),
				'show_if' => array( 'auth_type' => 'oauth2' ),
			),
			'headers_type'   => array(
				'type'    => 'radio',
				'label'   => __( 'Request Headers', 'wp-form-wizard' ),
				'tooltip' => __( 'Extra headers some apps ask for. Not needed for most.', 'wp-form-wizard' ),
				'options' => array(
					'none'   => __( 'No headers', 'wp-form-wizard' ),
					'custom' => __( 'With headers', 'wp-form-wizard' ),
				),
			),
			'headers'        => array(
				'type'                => 'key_value',
				'label'               => __( 'Headers', 'wp-form-wizard' ),
				'key_label'           => __( 'Header name', 'wp-form-wizard' ),
				'value_label'         => __( 'Value', 'wp-form-wizard' ),
				'key_placeholder'     => 'X-Source',
				'key_pattern'         => wpfw_header_name_pattern(),
				'key_pattern_message' => $header_message,
				'max_rows'            => 20,
				'show_if'             => array( 'headers_type' => 'custom' ),
			),
			'enabled'        => array(
				'type'  => 'toggle',
				'label' => __( 'Send this webhook', 'wp-form-wizard' ),
				'help'  => __( 'Switch off to keep the webhook without sending it.', 'wp-form-wizard' ),
			),
		)
	);
}

/**
 * Checks across the webhook's settings. Settings that are hidden (another option chosen) don't block saving.
 *
 * @param array $clean  Sanitized values.
 * @param array $errors Errors so far.
 * @return array
 */
function wpfw_validate_webhook( $clean, $errors ) {
	$auth = $clean['auth_type'];

	// Hidden settings: drop their errors.
	if ( 'header' !== $auth ) {
		unset( $errors['auth_header'] );
	}
	if ( 'basic' !== $auth ) {
		unset( $errors['auth_username'] );
	}
	if ( ! in_array( $auth, array( 'bearer', 'header', 'basic' ), true ) ) {
		unset( $errors['auth_secret'] );
	}
	if ( 'oauth2' !== $auth ) {
		foreach ( array( 'oauth_token_url', 'oauth_client_id', 'oauth_client_secret', 'oauth_scope', 'oauth_client_auth' ) as $key ) {
			unset( $errors[ $key ] );
		}
	}
	if ( 'custom' !== $clean['headers_type'] ) {
		unset( $errors['headers'] );
	}

	if ( 'header' === $auth && ! isset( $errors['auth_header'] ) ) {
		if ( '' === $clean['auth_header'] ) {
			$errors['auth_header'] = __( 'Header Name is required.', 'wp-form-wizard' );
		} elseif ( ! preg_match( wpfw_header_name_pattern(), $clean['auth_header'] ) ) {
			$errors['auth_header'] = __( 'Use letters, numbers and dashes only, for example X-API-Key.', 'wp-form-wizard' );
		}
	}

	if ( 'basic' === $auth && ! isset( $errors['auth_username'] ) ) {
		if ( '' === $clean['auth_username'] ) {
			$errors['auth_username'] = __( 'Username is required.', 'wp-form-wizard' );
		} elseif ( false !== strpos( $clean['auth_username'], ':' ) ) {
			$errors['auth_username'] = __( 'A Basic auth username cannot contain a colon (:).', 'wp-form-wizard' );
		}
	}

	if ( in_array( $auth, array( 'bearer', 'header', 'basic' ), true ) && '' === (string) $clean['auth_secret'] && ! isset( $errors['auth_secret'] ) ) {
		$errors['auth_secret'] = __( 'Enter the token, API key or password, or set Authentication to None.', 'wp-form-wizard' );
	}

	if ( 'oauth2' === $auth ) {
		if ( '' === $clean['oauth_token_url'] && ! isset( $errors['oauth_token_url'] ) ) {
			$errors['oauth_token_url'] = __( 'Token URL is required.', 'wp-form-wizard' );
		}
		if ( '' === $clean['oauth_client_id'] && ! isset( $errors['oauth_client_id'] ) ) {
			$errors['oauth_client_id'] = __( 'Client ID is required.', 'wp-form-wizard' );
		}
		if ( '' === (string) $clean['oauth_client_secret'] && ! isset( $errors['oauth_client_secret'] ) ) {
			$errors['oauth_client_secret'] = __( 'Client Secret is required.', 'wp-form-wizard' );
		}
	}

	if ( 'custom' === $clean['headers_type'] && ! isset( $errors['headers'] ) ) {
		if ( ! $clean['headers'] ) {
			$errors['headers'] = __( 'Add at least one header, or choose "No headers".', 'wp-form-wizard' );
		} else {
			// Headers the Authentication setting already sends.
			$taken = array();
			if ( in_array( $auth, array( 'bearer', 'basic', 'oauth2' ), true ) ) {
				$taken[] = 'authorization';
			} elseif ( 'header' === $auth && '' !== $clean['auth_header'] ) {
				$taken[] = strtolower( $clean['auth_header'] );
			}
			foreach ( $clean['headers'] as $row ) {
				if ( in_array( strtolower( $row['key'] ), $taken, true ) ) {
					/* translators: %s: header name */
					$errors['headers'] = sprintf( __( 'The header "%s" is already sent by the Authentication setting. Remove it here.', 'wp-form-wizard' ), $row['key'] );
					break;
				}
			}
		}
	}

	return $errors;
}

/**
 * URL of the webhooks list or of one webhook's editor.
 *
 * @param int|string $webhook_id 0 = the list, 'new' = editor for a new webhook, ID = editor.
 * @param array      $args       Extra query args.
 * @return string
 */
function wpfw_webhook_url( $webhook_id = 0, $args = array() ) {
	$base = array( 'integration' => 'webhook' );
	if ( $webhook_id ) {
		$base['webhook'] = 'new' === $webhook_id ? 'new' : absint( $webhook_id );
	}
	return wpfw_integrations_url( array_merge( $base, $args ) );
}

/**
 * URL of a webhook action (with nonce).
 *
 * @param int    $webhook_id Webhook id.
 * @param string $action     duplicate | toggle | delete.
 * @return string
 */
function wpfw_webhook_action_url( $webhook_id, $action ) {
	return wp_nonce_url(
		wpfw_webhook_url(
			0,
			array(
				'wpfw_webhook_action' => $action,
				'webhook'             => absint( $webhook_id ),
			)
		),
		'wpfw_webhook_' . $action . '_' . absint( $webhook_id )
	);
}

/**
 * Transient key for a failed save of a webhook by the current user.
 *
 * @return string
 */
function wpfw_webhook_errors_key() {
	return 'wpfw_webhook_errors_' . get_current_user_id();
}

/**
 * Is this request on the Webhook settings screen?
 *
 * @return bool
 */
function wpfw_is_webhooks_request() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only reads where we are; actions check nonces.
	$page        = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$integration = isset( $_GET['integration'] ) ? sanitize_key( wp_unslash( $_GET['integration'] ) ) : '';
	// phpcs:enable

	return 'wpfw-integrations' === $page && 'webhook' === $integration;
}

/**
 * Save a webhook from the editor (POST, before output), then go back to the list (or the editor on errors).
 */
function wpfw_handle_webhook_save() {
	if ( empty( $_POST['wpfw_save_webhook'] ) || ! wpfw_is_webhooks_request() ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked below.
		return;
	}

	if ( ! current_user_can( wpfw_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wp-form-wizard' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'wpfw_save_webhook' );

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce checked above.
	$webhook_id = isset( $_POST['webhook_id'] ) ? absint( $_POST['webhook_id'] ) : 0;
	$raw        = isset( $_POST['wpfw_settings'] ) && is_array( $_POST['wpfw_settings'] ) ? wp_unslash( $_POST['wpfw_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized in wpfw_sanitize_setting_fields().
	$clear      = isset( $_POST['wpfw_settings_clear'] ) && is_array( $_POST['wpfw_settings_clear'] ) ? array_map( 'absint', wp_unslash( $_POST['wpfw_settings_clear'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by absint.
	// phpcs:enable

	$stored = array();
	if ( $webhook_id ) {
		$stored = wpfw_get_webhook( $webhook_id );
		if ( ! $stored ) {
			wp_die( esc_html__( 'This webhook does not exist any more.', 'wp-form-wizard' ), '', array( 'response' => 404 ) );
		}
	}

	// $stored: an empty secret box keeps the saved (encrypted) secret, unless "Remove the saved value" was ticked.
	list( $clean, $errors ) = wpfw_sanitize_setting_fields( wpfw_webhook_fields(), $raw, $clear, $stored );
	$errors                 = wpfw_validate_webhook( $clean, $errors );
	$errors                 = apply_filters( 'wpfw_webhook_errors', $errors, $clean, $webhook_id );

	if ( $errors ) {
		// Secrets are never kept in the transient; the saved ones stay.
		$clean = array_diff_key( $clean, array_flip( wpfw_webhook_secret_keys() ) );
		set_transient(
			wpfw_webhook_errors_key(),
			array(
				'webhook' => $webhook_id,
				'errors'  => $errors,
				'values'  => $clean,
			),
			MINUTE_IN_SECONDS
		);
		wp_safe_redirect( wpfw_webhook_url( $webhook_id ? $webhook_id : 'new', array( 'wpfw_notice' => 'settings_error' ) ) );
		exit;
	}

	$saved_id = wpfw_save_webhook( apply_filters( 'wpfw_sanitize_webhook', $clean, $raw ), $webhook_id );
	if ( ! $saved_id ) {
		wp_die( esc_html__( 'Could not save the webhook. Please try again.', 'wp-form-wizard' ), '', array( 'response' => 500 ) );
	}

	do_action( 'wpfw_webhook_saved', $saved_id, array_diff_key( $clean, array_flip( wpfw_webhook_secret_keys() ) ) );

	wp_safe_redirect( wpfw_webhook_url( 0, array( 'wpfw_notice' => 'webhook_saved' ) ) );
	exit;
}
add_action( 'admin_init', 'wpfw_handle_webhook_save' );

/**
 * List actions (GET link + nonce): duplicate, toggle (on/off), delete. Then back to the list with a notice.
 */
function wpfw_handle_webhook_action() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce checked below.
	$action     = isset( $_GET['wpfw_webhook_action'] ) ? sanitize_key( wp_unslash( $_GET['wpfw_webhook_action'] ) ) : '';
	$webhook_id = isset( $_GET['webhook'] ) ? absint( $_GET['webhook'] ) : 0;
	// phpcs:enable

	if ( '' === $action || ! wpfw_is_webhooks_request() ) {
		return;
	}

	if ( ! current_user_can( wpfw_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wp-form-wizard' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'wpfw_webhook_' . $action . '_' . $webhook_id );

	$webhook = wpfw_get_webhook( $webhook_id );
	if ( ! $webhook ) {
		wp_die( esc_html__( 'This webhook does not exist any more.', 'wp-form-wizard' ), '', array( 'response' => 404 ) );
	}

	$notice = '';
	switch ( $action ) {
		case 'duplicate':
			/* translators: %s: webhook name */
			$webhook['name'] = mb_substr( sprintf( __( '%s (Copy)', 'wp-form-wizard' ), $webhook['name'] ), 0, 100 );
			if ( wpfw_save_webhook( $webhook ) ) {
				$notice = 'webhook_duplicated';
			}
			break;

		case 'toggle':
			$webhook['enabled'] = empty( $webhook['enabled'] ) ? 1 : 0;
			if ( wpfw_save_webhook( $webhook, $webhook_id ) ) {
				$notice = $webhook['enabled'] ? 'webhook_enabled' : 'webhook_disabled';
			}
			break;

		case 'delete':
			if ( wpfw_delete_webhook( $webhook_id ) ) {
				$notice = 'webhook_deleted';
			}
			break;

		default:
			do_action( "wpfw_webhook_action_{$action}", $webhook_id, $webhook );
			break;
	}

	wp_safe_redirect( wpfw_webhook_url( 0, $notice ? array( 'wpfw_notice' => $notice ) : array() ) );
	exit;
}
add_action( 'admin_init', 'wpfw_handle_webhook_action' );

/**
 * Transient key for the result of the current user's last "Test Connection".
 *
 * @return string
 */
function wpfw_oauth_test_result_key() {
	return 'wpfw_oauth_test_' . get_current_user_id();
}

/**
 * "Test Connection" (POST from the editor of an OAuth webhook, before output): ask the token URL for a new access
 * token with the saved settings, keep the result for one minute, then redirect back to the editor.
 * The token itself is never shown; on success it is cached for sending, like any other token.
 */
function wpfw_handle_oauth_test() {
	if ( empty( $_POST['wpfw_test_oauth'] ) || ! wpfw_is_webhooks_request() ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked below.
		return;
	}

	if ( ! current_user_can( wpfw_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wp-form-wizard' ), '', array( 'response' => 403 ) );
	}

	$webhook_id = isset( $_POST['webhook_id'] ) ? absint( $_POST['webhook_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked next.
	check_admin_referer( 'wpfw_test_oauth_' . $webhook_id );

	$webhook = wpfw_get_webhook( $webhook_id );
	if ( ! $webhook ) {
		wp_die( esc_html__( 'This webhook does not exist any more.', 'wp-form-wizard' ), '', array( 'response' => 404 ) );
	}

	if ( 'oauth2' !== $webhook['auth_type'] ) {
		$result = array(
			'ok'      => false,
			'message' => __( 'The saved webhook does not use OAuth 2.0 yet. Save it with Authentication set to OAuth 2.0, then test again.', 'wp-form-wizard' ),
		);
	} else {
		$token  = wpfw_webhook_oauth_token( $webhook_id, $webhook, true );
		$result = is_wp_error( $token )
			? array(
				'ok'      => false,
				'message' => $token->get_error_message(),
			)
			: array(
				'ok'         => true,
				'expires_in' => (int) $token['expires_in'],
				'scope'      => (string) $token['scope'],
			);
	}

	/**
	 * After "Test Connection" of an OAuth webhook.
	 *
	 * @param int   $webhook_id Webhook id.
	 * @param array $result     ok (bool), message (on failure), expires_in + scope (on success). Never the token.
	 */
	do_action( 'wpfw_oauth_tested', $webhook_id, $result );

	set_transient( wpfw_oauth_test_result_key(), $result, MINUTE_IN_SECONDS );

	wp_safe_redirect( wpfw_webhook_url( $webhook_id, array( 'wpfw_notice' => 'oauth_test' ) ) . '#wpfw-oauth-test' );
	exit;
}
add_action( 'admin_init', 'wpfw_handle_oauth_test' );

/**
 * The result of the last "Test Connection" (once), for the editor.
 *
 * @return array|null
 */
function wpfw_get_oauth_test_result() {
	$result = get_transient( wpfw_oauth_test_result_key() );
	if ( ! is_array( $result ) ) {
		return null;
	}
	delete_transient( wpfw_oauth_test_result_key() );
	return $result;
}

/**
 * The Webhook's settings screen (list or editor), printed by wpfw_render_integrations_page() for
 * ?page=wpfw-integrations&integration=webhook (the integration's 'settings' callback).
 *
 * @param array $integration The Webhook integration's definition.
 */
function wpfw_render_webhooks_screen( $integration ) {
	$requested = isset( $_GET['webhook'] ) ? sanitize_key( wp_unslash( $_GET['webhook'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the screen.
	$notice    = wpfw_webhooks_notice();

	if ( '' !== $requested ) {
		$webhook_id = 'new' === $requested ? 0 : absint( $requested );
		$webhook    = $webhook_id ? wpfw_get_webhook( $webhook_id ) : wpfw_default_webhook();

		if ( $webhook ) {
			$errors = array();
			$failed = get_transient( wpfw_webhook_errors_key() );
			if ( $failed ) {
				delete_transient( wpfw_webhook_errors_key() );
				if ( (int) $failed['webhook'] === $webhook_id ) {
					$webhook = array_merge( $webhook, (array) $failed['values'] );
					$errors  = (array) $failed['errors'];
				}
			}

			// Secret boxes show "Saved" when there is one, and a warning when it can't be decrypted any more.
			$fields = wpfw_webhook_fields();
			foreach ( wpfw_webhook_secret_keys() as $key ) {
				$fields[ $key ]['unreadable'] = '' !== (string) $webhook[ $key ] && false === wpfw_decrypt( $webhook[ $key ] );
			}

			// "Test Connection" (OAuth): tests the SAVED webhook; the result is shown once.
			$saved      = $webhook_id ? wpfw_get_webhook( $webhook_id ) : null;
			$oauth_test = array(
				'webhook_id'  => $webhook_id,
				'saved_oauth' => $saved && 'oauth2' === $saved['auth_type'],
				'result'      => 'oauth_test' === ( isset( $_GET['wpfw_notice'] ) ? sanitize_key( wp_unslash( $_GET['wpfw_notice'] ) ) : '' ) ? wpfw_get_oauth_test_result() : null, // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
			);

			wpfw_admin_view(
				'webhook-edit',
				array(
					'webhook_id' => $webhook_id,
					'fields'     => $fields,
					'values'     => $webhook,
					'errors'     => $errors,
					'notice'     => $errors ? $notice : null,
					'oauth_test' => $oauth_test,
				)
			);
			return;
		}

		$notice = array(
			'type'    => 'error',
			'message' => __( 'This webhook does not exist any more.', 'wp-form-wizard' ),
		);
	}

	wpfw_admin_view(
		'webhooks',
		array(
			'integration' => $integration,
			'enabled'     => wpfw_is_integration_enabled( 'webhook' ),
			'webhooks'    => wpfw_get_webhooks(),
			'notice'      => $notice,
		)
	);
}

/**
 * Notice after a webhook action (?wpfw_notice=...).
 *
 * @return array|null array( type, message )
 */
function wpfw_webhooks_notice() {
	$key = isset( $_GET['wpfw_notice'] ) ? sanitize_key( wp_unslash( $_GET['wpfw_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.

	$messages = array(
		'webhook_saved'      => __( 'Webhook saved.', 'wp-form-wizard' ),
		'webhook_duplicated' => __( 'Webhook duplicated.', 'wp-form-wizard' ),
		'webhook_enabled'    => __( 'Webhook switched on.', 'wp-form-wizard' ),
		'webhook_disabled'   => __( 'Webhook switched off.', 'wp-form-wizard' ),
		'webhook_deleted'    => __( 'Webhook deleted.', 'wp-form-wizard' ),
		'settings_error'     => __( 'The webhook was not saved. Please correct the highlighted fields.', 'wp-form-wizard' ),
	);

	if ( ! isset( $messages[ $key ] ) ) {
		return null;
	}

	return array(
		'type'    => 'settings_error' === $key ? 'error' : 'success',
		'message' => $messages[ $key ],
	);
}
