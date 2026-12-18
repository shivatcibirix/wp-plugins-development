<?php
/**
 * Form Settings > Email Notifications: the list of a form's notifications (like Fluent Forms).
 *
 * Printed inside the Form Settings layout by wpfw_render_notifications_section() (admin/form-notifications.php).
 * Row actions are GET links with a nonce (full page reload); "Delete" asks first.
 *
 * Data:
 *   $args['form']           Form row.
 *   $args['section']        Section definition (title, description).
 *   $args['notifications']  notification id => settings (wpfw_get_form_notifications()).
 *   $args['email_fields']   Email fields of the form: name => label (to show "Send To" of auto-replies).
 *   $args['notice']         array( type, message ) or null.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$form          = $args['form'];
$section       = $args['section'];
$notifications = $args['notifications'];
$email_fields  = $args['email_fields'];
?>
<div class="wpfw-settings wpfw-card">
	<div class="wpfw-settings-head wpfw-settings-head-row">
		<div>
			<h2 class="wpfw-settings-title"><?php echo esc_html( $section['title'] ); ?></h2>
			<p class="wpfw-settings-description"><?php echo esc_html( $section['description'] ); ?></p>
		</div>
		<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_notification_url( $form->id, 'new' ) ); ?>">
			<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
			<?php esc_html_e( 'Add Notification', 'wp-form-wizard' ); ?>
		</a>
	</div>

	<div class="wpfw-settings-body">
		<?php if ( ! empty( $args['notice'] ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $args['notice']['type'] ); ?> inline"><p><?php echo esc_html( $args['notice']['message'] ); ?></p></div>
		<?php endif; ?>

		<?php if ( ! $notifications ) : ?>

			<div class="wpfw-coming-soon">
				<span class="dashicons dashicons-email-alt" aria-hidden="true"></span>
				<h3><?php esc_html_e( 'No email notifications yet', 'wp-form-wizard' ); ?></h3>
				<p><?php esc_html_e( 'Add a notification to get an email for every new entry, or to send the visitor an automatic reply.', 'wp-form-wizard' ); ?></p>
			</div>

		<?php else : ?>

			<table class="wpfw-table wpfw-notifications-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Name', 'wp-form-wizard' ); ?></th>
						<th><?php esc_html_e( 'Send To', 'wp-form-wizard' ); ?></th>
						<th><?php esc_html_e( 'Subject', 'wp-form-wizard' ); ?></th>
						<th class="wpfw-col-notification-status"><?php esc_html_e( 'Status', 'wp-form-wizard' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $notifications as $notification_id => $notification ) :
						$edit_url = wpfw_notification_url( $form->id, $notification_id );
						$is_on    = ! empty( $notification['enabled'] );

						if ( 'field' === $notification['send_to_type'] ) {
							$field_label = isset( $email_fields[ $notification['send_to_field'] ] ) ? $email_fields[ $notification['send_to_field'] ] : $notification['send_to_field'];
							/* translators: %s: field label */
							$send_to = sprintf( __( 'Visitor (field "%s")', 'wp-form-wizard' ), $field_label );
						} else {
							$send_to = $notification['send_to_emails'];
						}
						?>
						<tr>
							<td>
								<a class="wpfw-form-title" href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( '' !== $notification['name'] ? $notification['name'] : __( '(no name)', 'wp-form-wizard' ) ); ?></a>
								<div class="wpfw-row-actions">
									<a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'wp-form-wizard' ); ?></a>
									<span class="wpfw-sep" aria-hidden="true">|</span>
									<a href="<?php echo esc_url( wpfw_notification_action_url( $form->id, $notification_id, 'duplicate' ) ); ?>"><?php esc_html_e( 'Duplicate', 'wp-form-wizard' ); ?></a>
									<span class="wpfw-sep" aria-hidden="true">|</span>
									<a href="<?php echo esc_url( wpfw_notification_action_url( $form->id, $notification_id, 'toggle' ) ); ?>"><?php echo esc_html( $is_on ? __( 'Switch off', 'wp-form-wizard' ) : __( 'Switch on', 'wp-form-wizard' ) ); ?></a>
									<span class="wpfw-sep" aria-hidden="true">|</span>
									<a class="wpfw-link-danger" href="<?php echo esc_url( wpfw_notification_action_url( $form->id, $notification_id, 'delete' ) ); ?>" data-wpfw-confirm="<?php esc_attr_e( 'Delete this notification? This cannot be undone.', 'wp-form-wizard' ); ?>"><?php esc_html_e( 'Delete', 'wp-form-wizard' ); ?></a>
								</div>
							</td>
							<td class="wpfw-notification-cell"><?php echo esc_html( $send_to ); ?></td>
							<td class="wpfw-notification-cell"><?php echo esc_html( $notification['subject'] ); ?></td>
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
