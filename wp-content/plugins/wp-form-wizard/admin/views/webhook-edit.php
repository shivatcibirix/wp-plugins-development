<?php
/**
 * Integrations > Webhook > Settings: the editor of one webhook (new or existing).
 *
 * Printed inside admin/views/integration-settings.php by wpfw_render_webhooks_screen() (admin/webhooks.php).
 * A plain POST form (no AJAX), saved by wpfw_handle_webhook_save(); the settings come from wpfw_webhook_fields()
 * and are drawn by the shared admin/views/settings-fields.php.
 *
 * Data:
 *   $args['webhook_id']  0 for a new webhook.
 *   $args['fields']      Setting definitions.
 *   $args['values']      Current values (or the values typed in a failed save). The secret is never printed.
 *   $args['errors']      Errors from a failed save.
 *   $args['notice']      array( type, message ) or null.
 *   $args['oauth_test']  Data of the OAuth "Test Connection" box (admin/views/webhook-oauth-test.php).
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$webhook_id = (int) $args['webhook_id'];
$list_url   = wpfw_webhook_url();
?>
<form class="wpfw-settings wpfw-card" method="post" action="<?php echo esc_url( wpfw_webhook_url( $webhook_id ? $webhook_id : 'new' ) ); ?>" novalidate autocomplete="off">
	<?php wp_nonce_field( 'wpfw_save_webhook' ); ?>
	<input type="hidden" name="wpfw_save_webhook" value="1">
	<input type="hidden" name="webhook_id" value="<?php echo absint( $webhook_id ); ?>">

	<div class="wpfw-settings-head">
		<a class="wpfw-back" href="<?php echo esc_url( $list_url ); ?>">
			<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
			<?php esc_html_e( 'All webhooks', 'wp-form-wizard' ); ?>
		</a>
		<h2 class="wpfw-settings-title"><?php echo esc_html( $webhook_id ? __( 'Edit Webhook', 'wp-form-wizard' ) : __( 'Add Webhook', 'wp-form-wizard' ) ); ?></h2>
		<p class="wpfw-settings-description"><?php esc_html_e( 'This webhook receives every new entry of every form, with all its fields.', 'wp-form-wizard' ); ?></p>
	</div>

	<div class="wpfw-settings-body wpfw-settings-grid">
		<?php if ( ! empty( $args['notice'] ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $args['notice']['type'] ); ?> inline"><p><?php echo esc_html( $args['notice']['message'] ); ?></p></div>
		<?php endif; ?>

		<?php
		wpfw_admin_view(
			'settings-fields',
			array(
				'fields' => $args['fields'],
				'values' => $args['values'],
				'errors' => $args['errors'],
			)
		);
		?>
	</div>

	<div class="wpfw-settings-actions">
		<button type="submit" class="button button-primary wpfw-btn">
			<span class="dashicons dashicons-saved" aria-hidden="true"></span>
			<?php esc_html_e( 'Save Webhook', 'wp-form-wizard' ); ?>
		</button>
		<a class="wpfw-cancel-link" href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'Cancel', 'wp-form-wizard' ); ?></a>
	</div>

	<?php
	// OAuth 2.0: "Test Connection" box. Its button belongs to the separate form below (form="wpfw-oauth-test-form").
	wpfw_admin_view( 'webhook-oauth-test', $args['oauth_test'] );
	?>
</form>

<?php if ( $webhook_id ) : ?>
	<form id="wpfw-oauth-test-form" method="post" action="<?php echo esc_url( wpfw_webhook_url( $webhook_id ) ); ?>" novalidate>
		<?php wp_nonce_field( 'wpfw_test_oauth_' . $webhook_id ); ?>
		<input type="hidden" name="wpfw_test_oauth" value="1">
		<input type="hidden" name="webhook_id" value="<?php echo absint( $webhook_id ); ?>">
	</form>
<?php endif; ?>
