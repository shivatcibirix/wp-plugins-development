<?php
/**
 * Webhook editor: the "Test Connection" box for OAuth 2.0, below the Save button (handled by
 * wpfw_handle_oauth_test() in admin/webhooks.php). Looks like Global Settings > SMTP > "Send a Test Email".
 *
 * Shown while Authentication is "OAuth 2.0" (data-wpfw-show-if, admin.js). Printed inside the editor's <form>, but
 * its button belongs to the separate form "wpfw-oauth-test-form" printed after it (forms can't be nested), so testing
 * never saves and saving never tests. The test uses the SAVED settings.
 *
 * Data:
 *   $args['webhook_id']   0 for a new webhook (nothing to test yet).
 *   $args['saved_oauth']  Does the saved webhook use OAuth 2.0?
 *   $args['result']       Result of the test just run (wpfw_get_oauth_test_result()), or null:
 *                         ok, message (failure), expires_in + scope (success). Never the token.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$result = $args['result'];
?>
<div class="wpfw-test-email wpfw-oauth-test" id="wpfw-oauth-test" data-wpfw-show-if="<?php echo esc_attr( wp_json_encode( array( 'auth_type' => array( 'oauth2' ) ) ) ); ?>">
	<h3 class="wpfw-test-email-title"><?php esc_html_e( 'Test Connection', 'wp-form-wizard' ); ?></h3>

	<?php if ( ! $args['webhook_id'] ) : ?>

		<p class="wpfw-setting-help"><?php esc_html_e( 'Save the webhook first, then test the connection here.', 'wp-form-wizard' ); ?></p>

	<?php else : ?>

		<p class="wpfw-setting-help">
			<?php esc_html_e( 'Asks the Token URL for an access token with the saved Client ID and Client Secret, so save your changes first. No entry is sent.', 'wp-form-wizard' ); ?>
		</p>

		<?php if ( $result ) : ?>
			<?php
			if ( ! empty( $result['ok'] ) ) {
				$wpfw_type    = 'success';
				$wpfw_message = __( 'Connected: the Token URL returned an access token.', 'wp-form-wizard' );
				if ( ! empty( $result['expires_in'] ) ) {
					/* translators: %s: how long the token is valid, e.g. "1 hour" */
					$wpfw_message .= ' ' . sprintf( __( 'It is valid for %s and is renewed automatically.', 'wp-form-wizard' ), human_time_diff( 0, (int) $result['expires_in'] ) );
				}
				if ( ! empty( $result['scope'] ) ) {
					/* translators: %s: the scopes the service granted */
					$wpfw_message .= ' ' . sprintf( __( 'Scope: %s', 'wp-form-wizard' ), $result['scope'] );
				}
			} else {
				$wpfw_type = 'error';
				/* translators: %s: the reason, e.g. "The token URL answered with HTTP 401 (invalid_client: Bad credentials)." */
				$wpfw_message = sprintf( __( 'Connection failed. %s', 'wp-form-wizard' ), isset( $result['message'] ) ? $result['message'] : '' );
			}
			?>
			<div class="notice notice-<?php echo esc_attr( $wpfw_type ); ?> inline" role="status"><p><?php echo esc_html( $wpfw_message ); ?></p></div>
		<?php endif; ?>

		<?php if ( ! $args['saved_oauth'] ) : ?>
			<p class="wpfw-setting-help"><strong><?php esc_html_e( 'The saved webhook does not use OAuth 2.0 yet: save it first.', 'wp-form-wizard' ); ?></strong></p>
		<?php endif; ?>

		<div class="wpfw-test-email-row">
			<button type="submit" form="wpfw-oauth-test-form" class="button button-primary wpfw-btn">
				<span class="dashicons dashicons-update" aria-hidden="true"></span>
				<?php esc_html_e( 'Test Connection', 'wp-form-wizard' ); ?>
			</button>
		</div>

	<?php endif; ?>
</div>
