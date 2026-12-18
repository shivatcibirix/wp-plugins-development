<?php
/**
 * Screen: Form Editor (?page=wpfw-forms&action=edit&form_id=X).
 *
 * The canvas and the field settings popup are rendered by assets/js/form-editor.js.
 * The "Submit Button" popup (form settings) is plain HTML below; inputs with [data-form-setting] are sent on save.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$form = $args['form'];

// Top bar with the form's tabs (Form Editor / Form Settings / Form Entries), or the normal menu if not found.
wpfw_admin_view(
	'header',
	$form ? array(
		'form_id'  => $form->id,
		'form_tab' => 'editor',
	) : array()
);

if ( ! $form ) : ?>
	<div class="wrap wpfw-wrap">
		<a class="wpfw-back" href="<?php echo esc_url( wpfw_admin_url( 'wpfw-forms' ) ); ?>">
			<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
			<?php esc_html_e( 'All Forms', 'wp-form-wizard' ); ?>
		</a>
		<hr class="wp-header-end">
		<div class="notice notice-error"><p><?php esc_html_e( 'Form not found. It may have been deleted.', 'wp-form-wizard' ); ?></p></div>
	</div>
	<?php
	return;
endif;

$settings  = wpfw_get_form_settings( $form );
$shortcode = wpfw_get_shortcode( $form->id );
?>
<div class="wrap wpfw-wrap wpfw-editor-wrap">
	<hr class="wp-header-end">

	<!-- Top bar -->
	<div class="wpfw-editor-topbar">
		<a class="wpfw-icon-link" href="<?php echo esc_url( wpfw_admin_url( 'wpfw-forms' ) ); ?>" title="<?php esc_attr_e( 'All Forms', 'wp-form-wizard' ); ?>" aria-label="<?php esc_attr_e( 'Back to All Forms', 'wp-form-wizard' ); ?>">
			<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
		</a>

		<div class="wpfw-editor-title" data-form-field="title">
			<label class="screen-reader-text" for="wpfw-form-title"><?php esc_html_e( 'Form Title', 'wp-form-wizard' ); ?></label>
			<input type="text" id="wpfw-form-title" class="wpfw-title-input" value="<?php echo esc_attr( $form->title ); ?>" autocomplete="off">
			<div class="wpfw-field-error" role="alert"></div>
		</div>

		<div class="wpfw-editor-actions">
			<button type="button" class="wpfw-shortcode" data-copy="<?php echo esc_attr( $shortcode ); ?>" title="<?php esc_attr_e( 'Click to copy', 'wp-form-wizard' ); ?>">
				<code><?php echo esc_html( $shortcode ); ?></code>
				<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
			</button>
			<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_form_preview_url( $form->id ) ); ?>" target="_blank" rel="noopener">
				<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
				<?php esc_html_e( 'Preview', 'wp-form-wizard' ); ?>
			</a>
			<button type="button" class="button button-primary wpfw-btn" id="wpfw-save-form" title="<?php esc_attr_e( 'Save (Ctrl+S)', 'wp-form-wizard' ); ?>">
				<span class="dashicons dashicons-saved" aria-hidden="true"></span>
				<span class="wpfw-save-label"><?php esc_html_e( 'Save Form', 'wp-form-wizard' ); ?></span>
			</button>
		</div>
	</div>

	<div class="wpfw-editor-layout">
		<div class="wpfw-canvas-wrap">
			<?php $has_header = '' !== $settings['form_heading'] || '' !== $settings['form_content']; ?>
			<!-- Form Header preview: live copy of the sidebar's "Form Header" fields (hidden while both are empty).
				A click opens that sidebar section. -->
			<div class="wpfw-canvas-header" id="wpfw-canvas-header" role="button" tabindex="0" title="<?php esc_attr_e( 'Edit in "Form Header" on the right', 'wp-form-wizard' ); ?>" <?php echo $has_header ? '' : 'hidden'; ?>>
				<h2 class="wpfw-canvas-heading" id="wpfw-preview-heading"><?php echo esc_html( $settings['form_heading'] ); ?></h2>
				<div class="wpfw-canvas-content" id="wpfw-preview-content"><?php echo esc_html( $settings['form_content'] ); ?></div>
			</div>

			<div class="wpfw-canvas" id="wpfw-canvas" aria-label="<?php esc_attr_e( 'Form fields', 'wp-form-wizard' ); ?>"></div>

			<!-- Submit button: always last, not draggable. A click (or the gear) opens the "Submit Button" popup below. -->
			<div class="wpfw-canvas-item wpfw-canvas-submit" id="wpfw-canvas-submit" tabindex="0" role="button" aria-haspopup="dialog" aria-label="<?php esc_attr_e( 'Submit button settings', 'wp-form-wizard' ); ?>">
				<div class="wpfw-item-head">
					<div class="wpfw-canvas-label is-muted"><?php esc_html_e( 'Submit Button', 'wp-form-wizard' ); ?></div>
					<div class="wpfw-canvas-actions">
						<button type="button" class="wpfw-icon-btn" data-action="form-settings" title="<?php esc_attr_e( 'Settings', 'wp-form-wizard' ); ?>" aria-label="<?php esc_attr_e( 'Settings', 'wp-form-wizard' ); ?>">
							<span class="dashicons dashicons-admin-generic" aria-hidden="true"></span>
						</button>
					</div>
				</div>
				<span class="wpfw-preview-submit" id="wpfw-preview-submit"><?php echo esc_html( $settings['submit_text'] ); ?></span>
			</div>
		</div>

		<aside class="wpfw-sidebar" id="wpfw-sidebar">
			<!-- Field palette. -->
			<div class="wpfw-sidebar-panel wpfw-sidebar-panel-fields" data-sidebar-panel="fields">
				<p class="wpfw-help"><?php esc_html_e( 'Click an item to add it, or drag it onto the form. Drag fields into a container to place them in columns.', 'wp-form-wizard' ); ?></p>

				<div class="wpfw-palette-groups">
					<!--
						Form Header: heading + text shown above the form on the website (both optional).
						Same accordion as the field groups below. The inputs have data-form-setting, so
						"Save Form" sends them with the other form settings.
					-->
					<div class="wpfw-palette-group wpfw-header-group" data-group="form_header">
						<button type="button" class="wpfw-palette-group-toggle" aria-expanded="true" aria-controls="wpfw-palette-form_header">
							<span><?php esc_html_e( 'Form Header', 'wp-form-wizard' ); ?></span>
							<span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span>
						</button>

						<div class="wpfw-palette wpfw-header-settings" id="wpfw-palette-form_header">
							<div class="wpfw-admin-field" data-form-field="form_heading">
								<label class="wpfw-admin-label" for="wpfw-setting-form-heading"><?php esc_html_e( 'Form Heading', 'wp-form-wizard' ); ?></label>
								<input type="text" id="wpfw-setting-form-heading" class="wpfw-control" data-form-setting="form_heading" value="<?php echo esc_attr( $settings['form_heading'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Contact Us', 'wp-form-wizard' ); ?>">
								<div class="wpfw-field-error" role="alert"></div>
							</div>

							<div class="wpfw-admin-field" data-form-field="form_content">
								<label class="wpfw-admin-label" for="wpfw-setting-form-content"><?php esc_html_e( 'Form Content', 'wp-form-wizard' ); ?></label>
								<textarea id="wpfw-setting-form-content" class="wpfw-control" rows="4" data-form-setting="form_content" placeholder="<?php esc_attr_e( 'e.g. Fill in the form and we will reply within one working day.', 'wp-form-wizard' ); ?>"><?php echo esc_textarea( $settings['form_content'] ); ?></textarea>
								<p class="wpfw-help"><?php esc_html_e( 'Both are optional and shown above the form. Leave empty to hide.', 'wp-form-wizard' ); ?></p>
								<div class="wpfw-field-error" role="alert"></div>
							</div>
						</div>
					</div>

					<?php
					foreach ( wpfw_palette_groups() as $group_key => $group_label ) :
						$group_items = wpfw_palette_items( $group_key );
						?>
						<div class="wpfw-palette-group" data-group="<?php echo esc_attr( $group_key ); ?>">
							<button type="button" class="wpfw-palette-group-toggle" aria-expanded="true" aria-controls="wpfw-palette-<?php echo esc_attr( $group_key ); ?>">
								<span><?php echo esc_html( $group_label ); ?></span>
								<span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span>
							</button>

							<div class="wpfw-palette" id="wpfw-palette-<?php echo esc_attr( $group_key ); ?>">
								<?php if ( empty( $group_items ) ) : ?>
									<p class="wpfw-palette-empty"><?php esc_html_e( 'No fields in this group yet.', 'wp-form-wizard' ); ?></p>
								<?php else : ?>
									<?php foreach ( $group_items as $item_key => $item ) : ?>
										<?php if ( ! empty( $item['coming_soon'] ) ) : ?>
											<!-- Not built yet: greyed out, can't be clicked or dragged. -->
											<button type="button" class="wpfw-palette-item is-coming-soon" disabled title="<?php esc_attr_e( 'Coming soon', 'wp-form-wizard' ); ?>">
												<?php echo $item['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by wpfw_palette_items(). ?>
												<span><?php echo esc_html( $item['label'] ); ?></span>
												<span class="wpfw-soon-badge"><?php esc_html_e( 'Soon', 'wp-form-wizard' ); ?></span>
											</button>
										<?php else : ?>
											<button type="button" class="wpfw-palette-item" data-type="<?php echo esc_attr( $item_key ); ?>">
												<?php echo $item['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by wpfw_palette_items(). ?>
												<span><?php echo esc_html( $item['label'] ); ?></span>
											</button>
										<?php endif; ?>
									<?php endforeach; ?>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</aside>
	</div>
</div>

<!-- Field / container settings popup: opened with the gear icon on the canvas; closed with Done, ×, Esc or a click outside. -->
<div class="wpfw-modal wpfw-settings-modal" id="wpfw-settings-modal" hidden>
	<div class="wpfw-modal-backdrop" data-wpfw-settings-close></div>

	<div class="wpfw-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="wpfw-settings-title">
		<div class="wpfw-modal-header">
			<!-- Filled by form-editor.js: field icon + field label (live) + field type badge. -->
			<div class="wpfw-settings-heading">
				<span class="wpfw-settings-icon" id="wpfw-settings-icon" aria-hidden="true"></span>
				<h2 id="wpfw-settings-title"><?php esc_html_e( 'Field Settings', 'wp-form-wizard' ); ?></h2>
				<span class="wpfw-settings-badge" id="wpfw-settings-badge"></span>
			</div>
			<button type="button" class="wpfw-modal-close" data-wpfw-settings-close aria-label="<?php esc_attr_e( 'Close settings', 'wp-form-wizard' ); ?>">
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</button>
		</div>

		<div class="wpfw-modal-body">
			<div id="wpfw-field-settings"></div>
		</div>

		<div class="wpfw-modal-footer">
			<span class="wpfw-help"><?php esc_html_e( 'Changes show on the form right away. Click "Save Form" to keep them.', 'wp-form-wizard' ); ?></span>
			<button type="button" class="button button-primary wpfw-btn" data-wpfw-settings-close><?php esc_html_e( 'Done', 'wp-form-wizard' ); ?></button>
		</div>
	</div>
</div>

<!--
	"Submit Button" popup = form settings (button text + what happens after submission).
	Opened from the Submit Button item on the canvas; closed with Done, ×, Esc or a click outside.
	Every input with [data-form-setting] is sent with "Save Form" (form-editor.js: collectSettings()).
-->
<div class="wpfw-modal wpfw-settings-modal" id="wpfw-form-settings-modal" hidden>
	<div class="wpfw-modal-backdrop" data-wpfw-form-settings-close></div>

	<div class="wpfw-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="wpfw-form-settings-title">
		<div class="wpfw-modal-header">
			<div class="wpfw-settings-heading">
				<span class="wpfw-settings-icon" aria-hidden="true"><span class="dashicons dashicons-button"></span></span>
				<h2 id="wpfw-form-settings-title"><?php esc_html_e( 'Submit Button', 'wp-form-wizard' ); ?></h2>
				<span class="wpfw-settings-badge"><?php esc_html_e( 'Form Settings', 'wp-form-wizard' ); ?></span>
			</div>
			<button type="button" class="wpfw-modal-close" data-wpfw-form-settings-close aria-label="<?php esc_attr_e( 'Close settings', 'wp-form-wizard' ); ?>">
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</button>
		</div>

		<div class="wpfw-modal-body wpfw-form-settings">
			<div class="wpfw-admin-field" data-form-field="submit_text">
				<label class="wpfw-admin-label" for="wpfw-setting-submit-text"><?php esc_html_e( 'Button Label', 'wp-form-wizard' ); ?></label>
				<input type="text" id="wpfw-setting-submit-text" class="wpfw-control" data-form-setting="submit_text" value="<?php echo esc_attr( $settings['submit_text'] ); ?>">
				<div class="wpfw-field-error" role="alert"></div>
			</div>

			<!--
				Only the button's own settings here (owner, 2026-12-14). The confirmation settings (message / redirect)
				are on the form's Form Settings screen (admin/form-settings.php).
			-->
			<div class="wpfw-admin-field" data-form-field="submit_class">
				<label class="wpfw-admin-label" for="wpfw-setting-submit-class"><?php esc_html_e( 'CSS Class', 'wp-form-wizard' ); ?></label>
				<input type="text" id="wpfw-setting-submit-class" class="wpfw-control" data-form-setting="submit_class" value="<?php echo esc_attr( $settings['submit_class'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. btn btn-primary', 'wp-form-wizard' ); ?>">
				<p class="wpfw-help"><?php esc_html_e( 'Extra CSS classes for the button on the website, separated by spaces. Optional.', 'wp-form-wizard' ); ?></p>
				<div class="wpfw-field-error" role="alert"></div>
			</div>

			<?php
			/**
			 * Add more form settings to the "Submit Button" popup.
			 * Give inputs a data-form-setting="key" attribute to send them on save,
			 * and sanitize them with the 'wpfw_sanitize_form_settings' filter.
			 *
			 * @param object $form     Form row.
			 * @param array  $settings Current form settings.
			 */
			do_action( 'wpfw_form_settings_popup', $form, $settings );
			?>
		</div>

		<div class="wpfw-modal-footer">
			<span class="wpfw-help"><?php esc_html_e( 'Changes show on the form right away. Click "Save Form" to keep them.', 'wp-form-wizard' ); ?></span>
			<button type="button" class="button button-primary wpfw-btn" data-wpfw-form-settings-close><?php esc_html_e( 'Done', 'wp-form-wizard' ); ?></button>
		</div>
	</div>
</div>
