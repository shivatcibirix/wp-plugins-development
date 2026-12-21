<?php
/**
 * Global Settings > SMTP: the "Send Test Email" box, below the Save Settings button (admin/test-email.php).
 *
 * Printed inside the settings <form>, but its inputs belong to the separate empty form "wpfw-test-email-form"
 * (HTML "form" attribute), so "Send Test Email" never saves the settings and "Save Settings" never sends a test.
 * The address box is type="text": no browser checks, the server checks it.
 *
 * Data:
 *   $args['to']      Address in the box: the one typed last time, or the current user's email.
 *   $args['result']  Result of the test just sent (wpfw_get_test_email_result()), or null.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$result    = $args['result'];
$bad_field = $result && ! empty( $result['field'] );
$notice    = $result && ! $bad_field ? wpfw_test_email_notice( $result ) : null; // A bad address shows under the box instead.
?>
<div class="wpfw-test-email" id="wpfw-test-email">
	<h3 class="wpfw-test-email-title"><?php esc_html_e( 'Send a Test Email', 'wp-form-wizard' ); ?></h3>
	<p class="wpfw-setting-help"><?php esc_html_e( 'Check that this plugin\'s emails are delivered. The test uses the saved settings, so save your changes first.', 'wp-form-wizard' ); ?></p>

	<?php if ( $notice ) : ?>
		<div class="notice notice-<?php echo esc_attr( $notice['type'] ); ?> inline" role="status"><p><?php echo esc_html( $notice['message'] ); ?></p></div>
	<?php endif; ?>

	<div class="wpfw-setting-row<?php echo $bad_field ? ' has-error' : ''; ?>">
		<div class="wpfw-setting-label-row"><label class="wpfw-admin-label" for="wpfw-test-email-to"><?php esc_html_e( 'Send To', 'wp-form-wizard' ); ?></label></div>
		<div class="wpfw-test-email-row">
			<input type="text" id="wpfw-test-email-to" name="wpfw_test_email_to" form="wpfw-test-email-form" class="wpfw-control" value="<?php echo esc_attr( $args['to'] ); ?>" inputmode="email" autocomplete="email"<?php echo $bad_field ? ' aria-invalid="true" aria-describedby="wpfw-test-email-error"' : ''; ?>>
			<button type="submit" form="wpfw-test-email-form" class="button button-primary wpfw-btn">
				<span class="dashicons dashicons-email-alt" aria-hidden="true"></span>
				<?php esc_html_e( 'Send Test Email', 'wp-form-wizard' ); ?>
			</button>
		</div>
		<?php if ( $bad_field ) : ?>
			<div class="wpfw-field-error" id="wpfw-test-email-error" role="alert"><?php echo esc_html( $result['error'] ); ?></div>
		<?php endif; ?>
	</div>
</div>
