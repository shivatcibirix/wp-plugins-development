<?php
/**
 * Integrations: services that entries can be sent to (CRMs, webhooks, ...).
 *
 * Built in steps (owner, 2026-12-22). Step 1 = this registry + the Form Wizard > Integrations screen
 * (admin/integrations.php), where each integration is switched on or off. Steps 2-3 = the Webhook's settings screen:
 * a list of GLOBAL webhooks that get every entry of every form (includes/webhooks.php, admin/webhooks.php; owner
 * 2026-12-22: no per-form webhooks). Nothing is sent yet.
 * Planned next: a queue with retries that sends them, then HubSpot (API key / token) and CRMs that connect with OAuth 2.0.
 *
 * An integration is a definition (array) in wpfw_integrations(), keyed by its slug:
 *
 *   'webhook' => array(
 *       'title'       => 'Webhook',                      // Name on the card.
 *       'description' => '...',                          // One or two sentences on the card.
 *       'icon'        => 'dashicons-admin-links',        // Dashicon class.
 *       'category'    => 'automation',                   // A key of wpfw_integration_categories().
 *       'auth'        => 'none',                         // none | api_key | oauth2 (how it connects, see below).
 *       'is_ready'    => null,                           // Optional callable( $settings ): is it connected / set up?
 *       'settings'    => null,                           // Optional callable: prints its settings screen, opened with
 *                                                        // the card's "Settings" link (?page=wpfw-integrations&integration={slug}).
 *   )
 *
 * "auth" says how the site connects to the service:
 *   none     No account to connect. The Webhook sets URL and key per webhook on its settings screen.
 *   api_key  An API key or token entered once (e.g. HubSpot private app token). Not built yet.
 *   oauth2   Client ID + Secret, then "Connect" signs in at the service (e.g. Zoho, Salesforce). Not built yet.
 *
 * Saved state: the option "wpfw_integrations", one array per slug:
 *   array( 'webhook' => array( 'enabled' => 1 ) )
 * Read it only with the functions below. Connection settings of api_key / oauth2 integrations will be stored in
 * the same array (secrets encrypted, includes/encryption.php) when those types are built.
 *
 * Add an integration from other code:
 *   add_filter( 'wpfw_integrations', function ( $integrations ) {
 *       $integrations['my_crm'] = array( 'title' => 'My CRM', 'description' => '...', 'category' => 'crm' );
 *       return $integrations;
 *   } );
 *
 * Entry data may be sent ONLY to services the admin set up here (AGENTS.md, rule 6 exception).
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * All integrations, keyed by slug. Every definition has all keys (missing ones get defaults).
 *
 * @return array
 */
function wpfw_integrations() {
	$integrations = array(
		'webhook' => array(
			'title'       => __( 'Webhook', 'wp-form-wizard' ),
			'description' => __( 'Send every new entry of every form to any URL, such as Zapier, Make, n8n or your own script.', 'wp-form-wizard' ),
			'icon'        => 'dashicons-admin-links',
			'category'    => 'automation',
			'auth'        => 'none',
			'is_ready'    => 'wpfw_has_enabled_webhooks',   // "Needs setup" until a webhook is added and switched on.
			'settings'    => 'wpfw_render_webhooks_screen', // admin/webhooks.php.
		),
	);

	/**
	 * Filter the available integrations (slug => definition). See the top of includes/integrations.php.
	 *
	 * @param array $integrations Integrations.
	 */
	$integrations = apply_filters( 'wpfw_integrations', $integrations );

	$defaults = array(
		'title'       => '',
		'description' => '',
		'icon'        => 'dashicons-admin-plugins',
		'category'    => 'other',
		'auth'        => 'none',
		'is_ready'    => null,
		'settings'    => null,
	);

	$clean = array();
	foreach ( (array) $integrations as $slug => $definition ) {
		$slug = wpfw_sanitize_crm_slug( $slug );
		if ( '' === $slug || ! is_array( $definition ) ) {
			continue;
		}

		$definition = array_merge( $defaults, $definition );
		if ( '' === $definition['title'] ) {
			$definition['title'] = wpfw_crm_label( $slug );
		}
		if ( ! in_array( $definition['auth'], array( 'none', 'api_key', 'oauth2' ), true ) ) {
			$definition['auth'] = 'none';
		}

		$clean[ $slug ] = $definition;
	}

	return $clean;
}

/**
 * One integration's definition, or null when it doesn't exist.
 *
 * @param string $slug Integration slug.
 * @return array|null
 */
function wpfw_get_integration( $slug ) {
	$integrations = wpfw_integrations();
	$slug         = wpfw_sanitize_crm_slug( $slug );

	return isset( $integrations[ $slug ] ) ? $integrations[ $slug ] : null;
}

/**
 * Categories shown on the cards (key => label).
 *
 * @return array
 */
function wpfw_integration_categories() {
	return apply_filters(
		'wpfw_integration_categories',
		array(
			'crm'        => __( 'CRM', 'wp-form-wizard' ),
			'marketing'  => __( 'Email Marketing', 'wp-form-wizard' ),
			'automation' => __( 'Automation', 'wp-form-wizard' ),
			'other'      => __( 'Other', 'wp-form-wizard' ),
		)
	);
}

/**
 * How an integration connects, as shown on its card.
 *
 * @param string $auth none | api_key | oauth2.
 * @return string
 */
function wpfw_integration_auth_label( $auth ) {
	$labels = array(
		'none'    => __( 'No sign-in needed', 'wp-form-wizard' ),
		'api_key' => __( 'API key', 'wp-form-wizard' ),
		'oauth2'  => __( 'OAuth sign-in', 'wp-form-wizard' ),
	);

	return isset( $labels[ $auth ] ) ? $labels[ $auth ] : $labels['none'];
}

/**
 * The saved state of every integration (option "wpfw_integrations"): slug => array( 'enabled' => 0|1, ... ).
 *
 * @return array
 */
function wpfw_get_integrations_state() {
	$state = get_option( 'wpfw_integrations', array() );
	return is_array( $state ) ? $state : array();
}

/**
 * Is an integration switched on? Unknown integrations (e.g. from a plugin that was removed) are off.
 *
 * @param string $slug Integration slug.
 * @return bool
 */
function wpfw_is_integration_enabled( $slug ) {
	$slug = wpfw_sanitize_crm_slug( $slug );
	if ( ! wpfw_get_integration( $slug ) ) {
		return false;
	}

	$state = wpfw_get_integrations_state();
	return ! empty( $state[ $slug ]['enabled'] );
}

/**
 * Switch an integration on or off.
 *
 * @param string $slug    Integration slug.
 * @param bool   $enabled On or off.
 * @return bool False when the integration doesn't exist.
 */
function wpfw_set_integration_enabled( $slug, $enabled ) {
	$slug = wpfw_sanitize_crm_slug( $slug );
	if ( ! wpfw_get_integration( $slug ) ) {
		return false;
	}

	$state = wpfw_get_integrations_state();
	if ( ! isset( $state[ $slug ] ) || ! is_array( $state[ $slug ] ) ) {
		$state[ $slug ] = array();
	}
	$state[ $slug ]['enabled'] = $enabled ? 1 : 0;

	update_option( 'wpfw_integrations', $state );

	/**
	 * After an integration was switched on or off on the Integrations screen.
	 *
	 * @param string $slug    Integration slug.
	 * @param bool   $enabled On or off.
	 */
	do_action( 'wpfw_integration_toggled', $slug, (bool) $enabled );

	return true;
}

/**
 * Is an integration set up (connected) so it can send? Integrations with auth "none" always are;
 * others answer with their "is_ready" callback (false without one).
 *
 * @param string $slug Integration slug.
 * @return bool
 */
function wpfw_is_integration_ready( $slug ) {
	$integration = wpfw_get_integration( $slug );
	if ( ! $integration ) {
		return false;
	}

	if ( is_callable( $integration['is_ready'] ) ) {
		$state    = wpfw_get_integrations_state();
		$settings = isset( $state[ $slug ] ) && is_array( $state[ $slug ] ) ? $state[ $slug ] : array();
		return (bool) call_user_func( $integration['is_ready'], $settings );
	}

	return 'none' === $integration['auth'];
}

/**
 * Status of an integration for its card: off | needs_setup | active.
 *
 * @param string $slug Integration slug.
 * @return string
 */
function wpfw_integration_status( $slug ) {
	if ( ! wpfw_is_integration_enabled( $slug ) ) {
		return 'off';
	}

	return wpfw_is_integration_ready( $slug ) ? 'active' : 'needs_setup';
}

/**
 * Translated labels of the integration statuses.
 *
 * @return array status => label.
 */
function wpfw_integration_status_labels() {
	return array(
		'off'         => __( 'Off', 'wp-form-wizard' ),
		'needs_setup' => __( 'Needs setup', 'wp-form-wizard' ),
		'active'      => __( 'Active', 'wp-form-wizard' ),
	);
}

/**
 * Slugs of the integrations that are switched on and set up: the ones entries can be sent to.
 *
 * @return string[]
 */
function wpfw_active_integrations() {
	$active = array();
	foreach ( array_keys( wpfw_integrations() ) as $slug ) {
		if ( 'active' === wpfw_integration_status( $slug ) ) {
			$active[] = $slug;
		}
	}

	return $active;
}
