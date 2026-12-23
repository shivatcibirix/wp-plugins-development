<?php
/**
 * Integrations > Webhook > Settings: the list of webhooks (global: each gets every entry of every form).
 *
 * Printed inside admin/views/integration-settings.php by wpfw_render_webhooks_screen() (admin/webhooks.php).
 * Row actions are GET links with a nonce (full page reload); "Delete" asks first.
 *
 * Data:
 *   $args['integration']  The Webhook integration's definition.
 *   $args['enabled']      Is the Webhook integration switched on?
 *   $args['webhooks']     webhook id => settings (wpfw_get_webhooks()).
 *   $args['notice']       array( type, message ) or null.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$webhooks = $args['webhooks'];
?>
<div class="wpfw-settings wpfw-card">
	<div class="wpfw-settings-head wpfw-settings-head-row">
		<div>
			<h2 class="wpfw-settings-title"><?php esc_html_e( 'Webhooks', 'wp-form-wizard' ); ?></h2>
			<p class="wpfw-settings-description"><?php esc_html_e( 'Each webhook receives every new entry of every form, with all its fields and the form\'s ID and title.', 'wp-form-wizard' ); ?></p>
		</div>
		<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_webhook_url( 'new' ) ); ?>">
			<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
			<?php esc_html_e( 'Add Webhook', 'wp-form-wizard' ); ?>
		</a>
	</div>

	<div class="wpfw-settings-body">
		<?php if ( ! empty( $args['notice'] ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $args['notice']['type'] ); ?> inline"><p><?php echo esc_html( $args['notice']['message'] ); ?></p></div>
		<?php endif; ?>

		<?php if ( ! $args['enabled'] ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'The Webhook integration is switched off, so no webhook is sent. Switch it on on the Integrations screen.', 'wp-form-wizard' ); ?></p></div>
		<?php endif; ?>

		<?php // Remove this note when sending is built (Integrations step 4, docs/progress.md). ?>
		<div class="notice notice-info inline"><p><?php esc_html_e( 'Webhooks are saved but not sent yet: sending comes in the next update.', 'wp-form-wizard' ); ?></p></div>

		<?php if ( ! $webhooks ) : ?>

			<div class="wpfw-coming-soon">
				<span class="dashicons dashicons-admin-links" aria-hidden="true"></span>
				<h3><?php esc_html_e( 'No webhooks yet', 'wp-form-wizard' ); ?></h3>
				<p><?php esc_html_e( 'Add a webhook to send every new entry to another app.', 'wp-form-wizard' ); ?></p>
			</div>

		<?php else : ?>

			<table class="wpfw-table wpfw-notifications-table wpfw-webhooks-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Name', 'wp-form-wizard' ); ?></th>
						<th><?php esc_html_e( 'Request URL', 'wp-form-wizard' ); ?></th>
						<th class="wpfw-col-notification-status"><?php esc_html_e( 'Status', 'wp-form-wizard' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $webhooks as $webhook_id => $webhook ) :
						$edit_url = wpfw_webhook_url( $webhook_id );
						$is_on    = ! empty( $webhook['enabled'] );
						?>
						<tr>
							<td>
								<a class="wpfw-form-title" href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( '' !== $webhook['name'] ? $webhook['name'] : __( '(no name)', 'wp-form-wizard' ) ); ?></a>
								<div class="wpfw-row-actions">
									<a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'wp-form-wizard' ); ?></a>
									<span class="wpfw-sep" aria-hidden="true">|</span>
									<a href="<?php echo esc_url( wpfw_webhook_action_url( $webhook_id, 'duplicate' ) ); ?>"><?php esc_html_e( 'Duplicate', 'wp-form-wizard' ); ?></a>
									<span class="wpfw-sep" aria-hidden="true">|</span>
									<a href="<?php echo esc_url( wpfw_webhook_action_url( $webhook_id, 'toggle' ) ); ?>"><?php echo esc_html( $is_on ? __( 'Switch off', 'wp-form-wizard' ) : __( 'Switch on', 'wp-form-wizard' ) ); ?></a>
									<span class="wpfw-sep" aria-hidden="true">|</span>
									<a class="wpfw-link-danger" href="<?php echo esc_url( wpfw_webhook_action_url( $webhook_id, 'delete' ) ); ?>" data-wpfw-confirm="<?php esc_attr_e( 'Delete this webhook? This cannot be undone.', 'wp-form-wizard' ); ?>"><?php esc_html_e( 'Delete', 'wp-form-wizard' ); ?></a>
								</div>
							</td>
							<td class="wpfw-notification-cell">
								<code class="wpfw-webhook-method"><?php echo esc_html( $webhook['request_method'] ); ?></code>
								<?php echo esc_html( $webhook['request_url'] ); ?>
							</td>
							<td class="wpfw-col-notification-status">
								<span class="wpfw-pill <?php echo $is_on ? 'is-on' : 'is-off'; ?>"><?php echo esc_html( $is_on ? __( 'On', 'wp-form-wizard' ) : __( 'Off', 'wp-form-wizard' ) ); ?></span>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

		<?php endif; ?>
	</div>
</div>
