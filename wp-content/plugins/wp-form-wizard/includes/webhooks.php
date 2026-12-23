<?php
/**
 * Webhooks (Integrations, owner 2026-12-22): storage. Nothing is sent yet: sending (a background queue with
 * retries) is the next step.
 *
 * Webhooks are GLOBAL (owner's decision, 2026-12-22): every webhook receives every entry of every form, with all its
 * fields. There are no per-form webhooks and no field mapping. Managed on Form Wizard > Integrations > Webhook >
 * Settings (admin/webhooks.php). Webhooks are only sent while the Webhook integration is switched on.
 *
 * Storage: the option "wpfw_webhooks" (not autoloaded):
 *   array(
 *     'next_id'  => 3,                       ids are never reused, so results stored per webhook stay unambiguous
 *     'webhooks' => array(
 *       1 => array( 'name' => 'Zapier', 'enabled' => 1,
 *                   'request_url' => 'https://hooks.zapier.com/...', 'request_method' => 'POST', 'request_format' => 'json',
 *                   'auth_type' => 'none' | 'bearer' | 'header' | 'basic' | 'oauth2', 'auth_header' => 'X-API-Key',
 *                   'auth_username' => '', 'auth_secret' => 'wpfw-enc:v1:...',   encrypted, never shown again
 *                   'oauth_token_url' => 'https://login.example.com/oauth/token', 'oauth_client_id' => '...',
 *                   'oauth_client_secret' => 'wpfw-enc:v1:...', 'oauth_scope' => '', 'oauth_client_auth' => 'body' | 'basic',
 *                   'headers_type' => 'none' | 'custom', 'headers' => array( array( 'key' => 'X-Source', 'value' => 'website' ) ) ),
 *     ),
 *   )
 * Read / write only with the functions below. Never put a decrypted secret or an access token in a log or on a screen.
 *
 * OAuth 2.0 (auth_type "oauth2", owner 2026-12-22): the "client credentials" grant, server to server, nobody signs in.
 * wpfw_webhook_oauth_token() asks the token URL for an access token with the client ID + secret and keeps it
 * (encrypted, in a transient) until shortly before it expires; the webhook then sends "Authorization: Bearer <token>".
 * The "sign in with your account" kind of OAuth (authorization code + redirect) is planned for CRMs, not here.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings of a new webhook.
 *
 * @return array
 */
function wpfw_default_webhook() {
	return apply_filters(
		'wpfw_default_webhook',
		array(
			'name'                => '',
			'enabled'             => 1,
			'request_url'         => '',
			'request_method'      => 'POST',
			'request_format'      => 'json',  // json | form (application/x-www-form-urlencoded). GET sends the data in the URL.
			'auth_type'           => 'none',  // none | bearer | header | basic | oauth2.
			'auth_header'         => '',      // Header name for auth_type "header", e.g. X-API-Key.
			'auth_username'       => '',      // For auth_type "basic".
			'auth_secret'         => '',      // Token, API key or password (bearer / header / basic): stored encrypted.
			'oauth_token_url'     => '',      // OAuth 2.0: where the access token is requested.
			'oauth_client_id'     => '',
			'oauth_client_secret' => '',      // Stored encrypted.
			'oauth_scope'         => '',      // Optional, space separated.
			'oauth_client_auth'   => 'body',  // body (client_id + client_secret in the request) | basic (Basic auth header).
			'headers_type'        => 'none',  // none | custom.
			'headers'             => array(), // list of array( key, value ).
		)
	);
}

/**
 * Request methods a webhook can use.
 *
 * @return array method => label.
 */
function wpfw_webhook_methods() {
	return array(
		'POST'   => 'POST',
		'GET'    => 'GET',
		'PUT'    => 'PUT',
		'PATCH'  => 'PATCH',
		'DELETE' => 'DELETE',
	);
}

/**
 * Settings of a webhook that hold secrets: stored encrypted, never printed, never kept in a failed-save transient.
 *
 * @return string[]
 */
function wpfw_webhook_secret_keys() {
	return array( 'auth_secret', 'oauth_client_secret' );
}

/**
 * The stored option, always with both keys.
 *
 * @return array array( 'next_id' => int, 'webhooks' => array( id => settings ) ).
 */
function wpfw_webhooks_option() {
	$option = get_option( 'wpfw_webhooks', array() );
	$option = is_array( $option ) ? $option : array();

	return array(
		'next_id'  => isset( $option['next_id'] ) ? max( 1, (int) $option['next_id'] ) : 1,
		'webhooks' => isset( $option['webhooks'] ) && is_array( $option['webhooks'] ) ? $option['webhooks'] : array(),
	);
}

/**
 * All webhooks, oldest first.
 *
 * @return array webhook id => settings (with defaults filled in).
 */
function wpfw_get_webhooks() {
	$webhooks = array();
	foreach ( wpfw_webhooks_option()['webhooks'] as $id => $data ) {
		$webhooks[ (int) $id ] = array_merge( wpfw_default_webhook(), is_array( $data ) ? $data : array() );
	}
	ksort( $webhooks );

	return $webhooks;
}

/**
 * One webhook, or null.
 *
 * @param int $webhook_id Webhook id.
 * @return array|null
 */
function wpfw_get_webhook( $webhook_id ) {
	$webhooks = wpfw_get_webhooks();
	return isset( $webhooks[ (int) $webhook_id ] ) ? $webhooks[ (int) $webhook_id ] : null;
}

/**
 * Create or update a webhook. The secret is encrypted here (an already encrypted one is kept as it is).
 *
 * @param array $data       Sanitized settings.
 * @param int   $webhook_id 0 = create.
 * @return int The webhook id (0 when $webhook_id doesn't exist).
 */
function wpfw_save_webhook( $data, $webhook_id = 0 ) {
	$option     = wpfw_webhooks_option();
	$webhook_id = absint( $webhook_id );

	if ( $webhook_id && ! isset( $option['webhooks'][ $webhook_id ] ) ) {
		return 0;
	}

	$data = array_intersect_key( array_merge( wpfw_default_webhook(), (array) $data ), wpfw_default_webhook() );

	// Keep only the secret the chosen authentication uses (encrypted); drop the other one.
	$data['auth_secret']         = in_array( $data['auth_type'], array( 'bearer', 'header', 'basic' ), true ) ? wpfw_encrypt( (string) $data['auth_secret'] ) : '';
	$data['oauth_client_secret'] = 'oauth2' === $data['auth_type'] ? wpfw_encrypt( (string) $data['oauth_client_secret'] ) : '';

	if ( ! $webhook_id ) {
		$webhook_id = max( $option['next_id'], $option['webhooks'] ? max( array_keys( $option['webhooks'] ) ) + 1 : 1 );

		$option['next_id'] = $webhook_id + 1;
	}

	$option['webhooks'][ $webhook_id ] = $data;
	update_option( 'wpfw_webhooks', $option, false );

	return $webhook_id;
}

/**
 * Delete a webhook.
 *
 * @param int $webhook_id Webhook id.
 * @return bool
 */
function wpfw_delete_webhook( $webhook_id ) {
	$option     = wpfw_webhooks_option();
	$webhook_id = absint( $webhook_id );

	if ( ! isset( $option['webhooks'][ $webhook_id ] ) ) {
		return false;
	}

	unset( $option['webhooks'][ $webhook_id ] );
	update_option( 'wpfw_webhooks', $option, false );

	return true;
}

/**
 * Is at least one webhook switched on? The Webhook integration's card shows "Needs setup" until one is.
 *
 * @return bool
 */
function wpfw_has_enabled_webhooks() {
	foreach ( wpfw_get_webhooks() as $webhook ) {
		if ( ! empty( $webhook['enabled'] ) && '' !== (string) $webhook['request_url'] ) {
			return true;
		}
	}

	return false;
}

/**
 * Transient name of a webhook's cached OAuth access token. It includes a hash of the OAuth settings, so a changed
 * token URL, client, scope or secret never uses a token fetched with the old ones.
 *
 * @param int   $webhook_id Webhook id.
 * @param array $webhook    Webhook settings.
 * @return string
 */
function wpfw_webhook_token_cache_key( $webhook_id, $webhook ) {
	$hash = md5( wp_json_encode( array( $webhook['oauth_token_url'], $webhook['oauth_client_id'], $webhook['oauth_client_secret'], $webhook['oauth_scope'], $webhook['oauth_client_auth'] ) ) );

	return 'wpfw_webhook_token_' . absint( $webhook_id ) . '_' . substr( $hash, 0, 12 );
}

/**
 * An OAuth access token for a webhook: the cached one, or a new one from the token URL.
 *
 * @param int   $webhook_id Webhook id.
 * @param array $webhook    Webhook settings (auth_type "oauth2").
 * @param bool  $force      True: always ask the token URL (Test Connection; after the receiving app refused a token).
 * @return array|WP_Error array( access_token, expires_in (seconds, 0 = not given), scope, cached (bool) ).
 */
function wpfw_webhook_oauth_token( $webhook_id, $webhook, $force = false ) {
	if ( 'oauth2' !== $webhook['auth_type'] ) {
		return new WP_Error( 'wpfw_oauth_not_used', __( 'This webhook does not use OAuth 2.0.', 'wp-form-wizard' ) );
	}

	$key = wpfw_webhook_token_cache_key( $webhook_id, $webhook );

	if ( ! $force ) {
		$cached = get_transient( $key );
		$token  = is_string( $cached ) ? wpfw_decrypt( $cached ) : false;
		if ( is_string( $token ) && '' !== $token ) {
			return array(
				'access_token' => $token,
				'expires_in'   => 0,
				'scope'        => '',
				'cached'       => true,
			);
		}
	}

	$result = wpfw_request_oauth_token( $webhook );
	if ( is_wp_error( $result ) ) {
		delete_transient( $key );
		return $result;
	}

	// Keep it until a minute before it expires. Without "expires_in", ask again after 15 minutes.
	$ttl = $result['expires_in'] > 0 ? max( 30, $result['expires_in'] - 60 ) : 15 * MINUTE_IN_SECONDS;
	set_transient( $key, wpfw_encrypt( $result['access_token'] ), $ttl );

	$result['cached'] = false;
	return $result;
}

/**
 * Ask a webhook's token URL for an access token (OAuth 2.0 client credentials grant, RFC 6749 section 4.4).
 * Error messages never contain the client secret.
 *
 * @param array $webhook Webhook settings (auth_type "oauth2").
 * @return array|WP_Error array( access_token, expires_in, scope ).
 */
function wpfw_request_oauth_token( $webhook ) {
	$secret = wpfw_decrypt( (string) $webhook['oauth_client_secret'] );
	if ( false === $secret || '' === $secret ) {
		return new WP_Error( 'wpfw_oauth_secret', __( 'The client secret is missing or can no longer be read. Enter it again and save the webhook.', 'wp-form-wizard' ) );
	}

	$client_id = (string) $webhook['oauth_client_id'];
	$body      = array( 'grant_type' => 'client_credentials' );
	$headers   = array( 'Accept' => 'application/json' );

	if ( '' !== (string) $webhook['oauth_scope'] ) {
		$body['scope'] = (string) $webhook['oauth_scope'];
	}

	if ( 'basic' === $webhook['oauth_client_auth'] ) {
		// RFC 6749 2.3.1: both are form-encoded before they are joined.
		$headers['Authorization'] = 'Basic ' . base64_encode( urlencode( $client_id ) . ':' . urlencode( $secret ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic auth.
	} else {
		$body['client_id']     = $client_id;
		$body['client_secret'] = $secret;
	}

	/**
	 * Filter the token request (arguments for wp_safe_remote_post()), e.g. to add an "audience" to the body.
	 *
	 * @param array $args    Request arguments: timeout, redirection, headers, body.
	 * @param array $webhook Webhook settings (the client secret is encrypted here).
	 */
	$args = apply_filters(
		'wpfw_oauth_token_request',
		array(
			'timeout'     => 15,
			'redirection' => 0,
			'headers'     => $headers,
			'body'        => $body,
		),
		$webhook
	);

	// wp_safe_remote_post(): refuses addresses on the local network (decision on allowing them is still open).
	$response = wp_safe_remote_post( (string) $webhook['oauth_token_url'], $args );

	// Whatever the service says, the secret never reaches a message.
	$hide = function ( $text ) use ( $secret ) {
		return str_replace( $secret, '***', (string) $text );
	};

	if ( is_wp_error( $response ) ) {
		/* translators: %s: error message, e.g. "cURL error 6: Could not resolve host" */
		return new WP_Error( 'wpfw_oauth_http', $hide( sprintf( __( 'The token URL could not be reached: %s', 'wp-form-wizard' ), $response->get_error_message() ) ) );
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$raw  = (string) wp_remote_retrieve_body( $response );
	$data = json_decode( $raw, true );

	if ( $code < 200 || $code > 299 ) {
		if ( is_array( $data ) && isset( $data['error'] ) && is_scalar( $data['error'] ) ) {
			$detail = (string) $data['error'];
			if ( isset( $data['error_description'] ) && is_scalar( $data['error_description'] ) ) {
				$detail .= ': ' . $data['error_description'];
			}
		} else {
			$detail = '' !== trim( $raw ) ? mb_substr( trim( wp_strip_all_tags( $raw ) ), 0, 300 ) : __( 'no details', 'wp-form-wizard' );
		}
		/* translators: 1: HTTP status code, e.g. 401, 2: the service's error, e.g. "invalid_client: Client authentication failed" */
		return new WP_Error( 'wpfw_oauth_rejected', $hide( sprintf( __( 'The token URL answered with HTTP %1$d (%2$s).', 'wp-form-wizard' ), $code, sanitize_text_field( $detail ) ) ) );
	}

	if ( ! is_array( $data ) || empty( $data['access_token'] ) || ! is_string( $data['access_token'] ) ) {
		return new WP_Error( 'wpfw_oauth_no_token', __( 'The token URL answered, but without an access token. Check that it is the OAuth token endpoint.', 'wp-form-wizard' ) );
	}

	if ( isset( $data['token_type'] ) && 'bearer' !== strtolower( (string) $data['token_type'] ) ) {
		/* translators: %s: token type returned by the service, e.g. "mac" */
		return new WP_Error( 'wpfw_oauth_token_type', sprintf( __( 'The service returned a "%s" token. Only Bearer tokens are supported.', 'wp-form-wizard' ), sanitize_text_field( (string) $data['token_type'] ) ) );
	}

	return array(
		'access_token' => $data['access_token'],
		'expires_in'   => isset( $data['expires_in'] ) && is_numeric( $data['expires_in'] ) ? max( 0, (int) $data['expires_in'] ) : 0,
		'scope'        => isset( $data['scope'] ) && is_string( $data['scope'] ) ? sanitize_text_field( $data['scope'] ) : '',
	);
}
