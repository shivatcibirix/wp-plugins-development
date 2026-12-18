<?php
/**
 * Form Settings > Email Notifications: the editor of one notification (new or existing).
 *
 * Printed inside the Form Settings layout by wpfw_render_notifications_section() (admin/form-notifications.php).
 * A plain POST form (no AJAX), saved by wpfw_handle_notification_save(); the settings come from
 * wpfw_notification_fields() and are drawn by the shared admin/views/settings-fields.php.
 * The tag buttons under the message insert a tag into the subject or message (assets/js/admin.js).
 *
 * Data:
 *   $args['form']             Form row.
 *   $args['notification_id']  0 for a new notification.
 *   $args['fields']           Setting definitions.
 *   $args['values']           Current values (or the values typed in a failed save).
 *   $args['errors']           Errors from a failed save.
 *   $args['notice']           array( type, message ) or null.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$form            = $args['form'];
$notification_id = (int) $args['notification_id'];
$list_url        = wpfw_notification_url( $form->id );
?>
<form class="wpfw-settings wpfw-card" method="post" action="<?php echo esc_url( wpfw_notification_url( $form->id, $notification_id ? $notification_id : 'new' ) ); ?>" novalidate>
	<?php wp_nonce_field( 'wpfw_save_notification_' . $form->id ); ?>
	<input type="hidden" name="wpfw_save_notification" value="1">
	<input type="hidden" name="notification_id" value="<?php echo absint( $notification_id ); ?>">

	<div class="wpfw-settings-head">
		<a class="wpfw-back" href="<?php echo esc_url( $list_url ); ?>">
			<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
			<?php esc_html_e( 'All notifications', 'wp-form-wizard' ); ?>
		</a>
		<h2 class="wpfw-settings-title"><?php echo esc_html( $notification_id ? __( 'Edit Notification', 'wp-form-wizard' ) : __( 'Add Notification', 'wp-form-wizard' ) ); ?></h2>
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
			<?php esc_html_e( 'Save Notification', 'wp-form-wizard' ); ?>
		</button>
		<a class="wpfw-cancel-link" href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'Cancel', 'wp-form-wizard' ); ?></a>
	</div>
</form>
