<?php
/**
 * Screen: Form Wizard > Integrations (owner, 2026-12-22: its own menu item, below Global Settings).
 *
 * A grid of cards, one per integration (includes/integrations.php), each with a status and an on/off switch,
 * like Fluent Forms > Integrations. Switching is a small POST form per card (full page load, no JavaScript),
 * handled on admin_init, then a redirect back with ?wpfw_notice=integration_on|integration_off.
 *
 * An integration with a 'settings' callback gets a "Settings" link on its card, which opens
 * ?page=wpfw-integrations&integration={slug}: the frame admin/views/integration-settings.php around what the
 * callback prints. The Webhook's: its list of global webhooks (admin/webhooks.php).
 *
 * Views: admin/views/integrations.php (cards), admin/views/integration-settings.php (one integration's settings)
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL of the Integrations screen.
 *
 * @param array $args Extra query args.
 * @return string
 */
function wpfw_integrations_url( $args = array() ) {
	return wpfw_admin_url( 'wpfw-integrations', $args );
}

/**
 * Switch an integration on or off (POST from a card's switch), then redirect back (Post/Redirect/Get).
 */
function wpfw_handle_integration_toggle() {
	// phpcs:disable WordPress.Security.NonceVerification -- Nonce is checked below.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

	if ( 'wpfw-integrations' !== $page || empty( $_POST['wpfw_toggle_integration'] ) ) {
		return;
	}

	if ( ! current_user_can( wpfw_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wp-form-wizard' ), '', array( 'response' => 403 ) );
	}

	$slug = isset( $_POST['integration'] ) ? wpfw_sanitize_crm_slug( wp_unslash( $_POST['integration'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by wpfw_sanitize_crm_slug().
	$on   = ! empty( $_POST['enabled'] );
	// phpcs:enable

	check_admin_referer( 'wpfw_toggle_integration_' . $slug );

	if ( ! wpfw_set_integration_enabled( $slug, $on ) ) {
		wp_die( esc_html__( 'This integration does not exist.', 'wp-form-wizard' ), '', array( 'response' => 400 ) );
	}

	wp_safe_redirect(
		wpfw_integrations_url(
			array(
				'wpfw_notice'      => $on ? 'integration_on' : 'integration_off',
				'wpfw_integration' => $slug,
			)
		)
	);
	exit;
}
add_action( 'admin_init', 'wpfw_handle_integration_toggle' );

/**
 * Notice after a page reload (?wpfw_notice=integration_on&wpfw_integration=webhook), or null.
 *
 * @return array|null array( 'type' => 'success', 'message' => ... ).
 */
function wpfw_integrations_notice() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only picks a message to show.
	$key  = isset( $_GET['wpfw_notice'] ) ? sanitize_key( wp_unslash( $_GET['wpfw_notice'] ) ) : '';
	$slug = isset( $_GET['wpfw_integration'] ) ? wpfw_sanitize_crm_slug( wp_unslash( $_GET['wpfw_integration'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by wpfw_sanitize_crm_slug().
	// phpcs:enable

	$integration = wpfw_get_integration( $slug );
	if ( ! $integration ) {
		return null;
	}

	if ( 'integration_on' === $key ) {
		/* translators: %s: integration name, e.g. Webhook */
		$message = sprintf( __( '%s is switched on.', 'wp-form-wizard' ), $integration['title'] );
	} elseif ( 'integration_off' === $key ) {
		/* translators: %s: integration name, e.g. Webhook */
		$message = sprintf( __( '%s is switched off.', 'wp-form-wizard' ), $integration['title'] );
	} else {
		return null;
	}

	return array(
		'type'    => 'success',
		'message' => $message,
	);
}

/**
 * Page callback: the Integrations screen.
 */
function wpfw_render_integrations_page() {
	// One integration's settings screen (?integration={slug}), when it has one.
	$slug        = isset( $_GET['integration'] ) ? wpfw_sanitize_crm_slug( wp_unslash( $_GET['integration'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only picks the screen; sanitized by wpfw_sanitize_crm_slug().
	$integration = '' !== $slug ? wpfw_get_integration( $slug ) : null;

	if ( $integration && is_callable( $integration['settings'] ) ) {
		wpfw_admin_view(
			'integration-settings',
			array(
				'slug'        => $slug,
				'integration' => $integration,
			)
		);
		return;
	}

	$cards = array();
	foreach ( wpfw_integrations() as $slug => $integration ) {
		$cards[ $slug ] = array_merge(
			$integration,
			array(
				'slug'         => $slug,
				'enabled'      => wpfw_is_integration_enabled( $slug ),
				'status'       => wpfw_integration_status( $slug ),
				'settings_url' => is_callable( $integration['settings'] ) ? wpfw_integrations_url( array( 'integration' => $slug ) ) : '',
			)
		);
	}

	wpfw_admin_view(
		'integrations',
		array(
			'cards'      => $cards,
			'categories' => wpfw_integration_categories(),
			'statuses'   => wpfw_integration_status_labels(),
			'notice'     => wpfw_integrations_notice(),
		)
	);
}
