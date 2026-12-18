<?php
/**
 * Screen: Form Settings of one form (?page=wpfw-forms&action=settings&form_id=X&section=confirmation).
 *
 * The "Form Settings" tab in the top bar of a form's screens. Same layout as Global Settings
 * (admin/views/settings.php) and built from the same parts: settings-nav.php (sidebar menu),
 * settings-section-head.php (title + description) and settings-fields.php (the settings).
 * Logic, sections and saving: admin/form-settings.php.
 *
 * Data from wpfw_render_form_settings_page():
 *   $args['form']         The form (object) or null when it doesn't exist.
 *   $args['menu']         Sidebar groups with their section keys.
 *   $args['sections']     All sections (wpfw_form_settings_sections()).
 *   $args['section_key']  The section shown now.
 *   $args['values']       The form's settings (or the values typed in a failed save).
 *   $args['errors']       Errors from a failed save, keyed by setting key.
 *   $args['notice']       array( 'type' => success|error, 'message' => ... ) or null.
 *
 * One plain POST form per section; inputs are named wpfw_settings[key]. No client-side validation.
 * A section with 'coming_soon' shows a placeholder and no Save button; one with a 'render' callback prints its own content.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$form = $args['form'];

wpfw_admin_view(
	'header',
	$form ? array(
		'form_id'  => $form->id,
		'form_tab' => 'settings',
	) : array()
);
?>
<div class="wrap wpfw-wrap">
	<?php if ( ! $form ) : ?>
		<a class="wpfw-back" href="<?php echo esc_url( wpfw_admin_url( 'wpfw-forms' ) ); ?>">
			<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
			<?php esc_html_e( 'All Forms', 'wp-form-wizard' ); ?>
		</a>
		<hr class="wp-header-end">
		<div class="notice notice-error"><p><?php esc_html_e( 'Form not found. It may have been deleted.', 'wp-form-wizard' ); ?></p></div>
	<?php else : ?>
		<?php
		$sections    = $args['sections'];
		$section_key = $args['section_key'];
		$section     = isset( $sections[ $section_key ] ) ? $sections[ $section_key ] : null;
		$form_id     = (int) $form->id;
		?>
		<div class="wpfw-page-head">
			<div>
				<h1 class="wpfw-page-title"><?php esc_html_e( 'Form Settings', 'wp-form-wizard' ); ?></h1>
				<p class="wpfw-page-subtitle"><?php echo esc_html( '' !== $form->title ? $form->title : __( '(no title)', 'wp-form-wizard' ) ); ?></p>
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
					'menu'        => $args['menu'],
					'sections'    => $sections,
					'section_key' => $section_key,
					'section_url' => function ( $key ) use ( $form_id ) {
						return wpfw_form_settings_section_url( $form_id, $key );
					},
					'label'       => __( 'Form settings menu', 'wp-form-wizard' ),
				)
			);
			?>

			<?php if ( $section && ! empty( $section['render'] ) && is_callable( $section['render'] ) ) : ?>

				<?php
				// The section prints its own content, e.g. the Email Notifications list (admin/form-notifications.php).
				call_user_func( $section['render'], $form, $section );
				?>

			<?php elseif ( $section && ! empty( $section['coming_soon'] ) ) : ?>

				<!-- Placeholder section: shown in the menu, no settings yet. -->
				<div class="wpfw-settings wpfw-card">
					<?php wpfw_admin_view( 'settings-section-head', array( 'section' => $section ) ); ?>
					<div class="wpfw-settings-body">
						<div class="wpfw-coming-soon">
							<span class="dashicons dashicons-clock" aria-hidden="true"></span>
							<h3><?php esc_html_e( 'Coming soon', 'wp-form-wizard' ); ?></h3>
							<p><?php esc_html_e( 'These settings are not available yet. They will be added in a later version.', 'wp-form-wizard' ); ?></p>
						</div>
					</div>
				</div>

			<?php elseif ( $section ) : ?>

				<form class="wpfw-settings wpfw-card" method="post" action="<?php echo esc_url( wpfw_form_settings_section_url( $form_id, $section_key ) ); ?>" novalidate>
					<?php wp_nonce_field( 'wpfw_save_form_settings_' . $form_id ); ?>
					<input type="hidden" name="wpfw_save_form_settings" value="1">
					<input type="hidden" name="wpfw_section" value="<?php echo esc_attr( $section_key ); ?>">

					<?php wpfw_admin_view( 'settings-section-head', array( 'section' => $section ) ); ?>

					<div class="wpfw-settings-body wpfw-settings-grid" id="wpfw-settings-<?php echo esc_attr( $section_key ); ?>">
						<?php
						wpfw_admin_view(
							'settings-fields',
							array(
								'fields' => $section['fields'],
								'values' => $args['values'],
								'errors' => $args['errors'],
							)
						);

						/**
						 * Print extra content in a section of a form's Form Settings screen (inside the form).
						 *
						 * @param object $form        The form.
						 * @param string $section_key The section on screen.
						 */
						do_action( 'wpfw_form_settings_screen', $form, $section_key );
						?>
					</div>

					<div class="wpfw-settings-actions">
						<button type="submit" class="button button-primary wpfw-btn">
							<span class="dashicons dashicons-saved" aria-hidden="true"></span>
							<?php esc_html_e( 'Save Settings', 'wp-form-wizard' ); ?>
						</button>
					</div>
				</form>

			<?php endif; ?>

		</div>
	<?php endif; ?>
</div>
