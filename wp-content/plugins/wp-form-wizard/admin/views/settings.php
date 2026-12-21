<?php
/**
 * Screen: Global Settings (Form Wizard > Global Settings).
 *
 * Layout like Fluent Forms > Global Settings: a sidebar menu with groups on the left,
 * the settings of ONE section on the right.
 *
 * Data from wpfw_render_settings_page() in admin/settings.php:
 *   $args['menu']         Sidebar groups with their section keys (wpfw_settings_menu()).
 *   $args['sections']     All sections and settings (wpfw_settings_sections()).
 *   $args['section_key']  The section shown now.
 *   $args['values']       Current values (or the values typed in a failed save).
 *   $args['errors']       Errors from a failed save, keyed by setting key.
 *   $args['notice']       array( 'type' => success|error, 'message' => ... ) or null.
 *   $args['test_email']   SMTP section only: data of the "Send Test Email" box (admin/test-email.php), else null.
 *
 * Menu links load the page again (?section=...). assets/js/admin.js opens and closes the menu groups
 * and shows/hides settings with "show_if"; without JavaScript everything stays visible.
 *
 * One plain POST form; inputs are named wpfw_settings[key]. No client-side validation.
 * The settings sit in a 12-column grid: each setting's "width" (full / half / third) decides how many share a row.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$menu        = $args['menu'];
$sections    = $args['sections'];
$section_key = $args['section_key'];
$section     = isset( $sections[ $section_key ] ) ? $sections[ $section_key ] : null;
$values      = $args['values'];
$errors      = $args['errors'];

wpfw_admin_view( 'header' );
?>
<div class="wrap wpfw-wrap">
	<div class="wpfw-page-head">
		<div>
			<h1 class="wpfw-page-title"><?php esc_html_e( 'Global Settings', 'wp-form-wizard' ); ?></h1>
			<p class="wpfw-page-subtitle"><?php esc_html_e( 'Settings for all forms. Settings of one form are in the form editor.', 'wp-form-wizard' ); ?></p>
		</div>
	</div>
	<hr class="wp-header-end">

	<?php if ( ! empty( $args['notice'] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $args['notice']['type'] ); ?> is-dismissible"><p><?php echo esc_html( $args['notice']['message'] ); ?></p></div>
	<?php endif; ?>

	<div class="wpfw-settings-layout">

		<?php
		wpfw_admin_view(
			'settings-nav',
			array(
				'menu'        => $menu,
				'sections'    => $sections,
				'section_key' => $section_key,
				'section_url' => 'wpfw_settings_url',
			)
		);
		?>

		<?php if ( $section ) : ?>
			<form class="wpfw-settings wpfw-card" method="post" action="<?php echo esc_url( wpfw_settings_url( $section_key ) ); ?>" novalidate>
				<?php wp_nonce_field( 'wpfw_save_settings' ); ?>
				<input type="hidden" name="wpfw_save_settings" value="1">
				<input type="hidden" name="wpfw_section" value="<?php echo esc_attr( $section_key ); ?>">

				<?php wpfw_admin_view( 'settings-section-head', array( 'section' => $section ) ); ?>

				<div class="wpfw-settings-body wpfw-settings-grid" id="wpfw-settings-<?php echo esc_attr( $section_key ); ?>">
					<?php
					wpfw_admin_view(
						'settings-fields',
						array(
							'fields' => $section['fields'],
							'values' => $values,
							'errors' => $errors,
						)
					);
					?>

					<?php
					// Sections with passwords / secret keys: explain how they are stored (admin/views/settings-secrets.php).
					if ( in_array( 'password', wp_list_pluck( $section['fields'], 'type' ), true ) ) {
						wpfw_admin_view( 'settings-secrets', array( 'section' => $section ) );
					}
					?>

					<?php do_action( 'wpfw_settings_screen_after', $values, $errors, $section_key ); ?>
				</div>

				<div class="wpfw-settings-actions">
					<button type="submit" class="button button-primary wpfw-btn">
						<span class="dashicons dashicons-saved" aria-hidden="true"></span>
						<?php esc_html_e( 'Save Settings', 'wp-form-wizard' ); ?>
					</button>
				</div>

				<?php
				// SMTP: "Send Test Email" box. Its inputs belong to the separate form below (form="wpfw-test-email-form").
				if ( ! empty( $args['test_email'] ) ) {
					wpfw_admin_view( 'settings-test-email', $args['test_email'] );
				}
				?>
			</form>

			<?php if ( ! empty( $args['test_email'] ) ) : ?>
				<form id="wpfw-test-email-form" method="post" action="<?php echo esc_url( wpfw_settings_url( 'smtp' ) ); ?>" novalidate>
					<?php wp_nonce_field( 'wpfw_send_test_email' ); ?>
					<input type="hidden" name="wpfw_send_test_email" value="1">
				</form>
			<?php endif; ?>
		<?php endif; ?>

	</div>
</div>
