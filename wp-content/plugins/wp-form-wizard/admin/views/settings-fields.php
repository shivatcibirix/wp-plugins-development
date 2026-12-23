<?php
/**
 * Part of a settings screen: the settings (controls) of one section, in the 12-column grid.
 *
 * Used by Global Settings and a form's Form Settings. Setting definitions: see the comment at the top of
 * admin/settings.php (types, width, help, tooltip, show_if, rows, style, tags). Inputs are named wpfw_settings[key];
 * admin.js reads that name for show_if. No client-side validation: the server checks everything.
 *
 * Data:
 *   $args['fields']  Setting definitions: key => definition.
 *   $args['values']  Current values (or the values typed in a failed save), keyed by setting key.
 *   $args['errors']  Errors from a failed save, keyed by setting key.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$values = $args['values'];
$errors = $args['errors'];

foreach ( $args['fields'] as $key => $def ) :
	// The visual editor (wp_editor()) needs an id with lowercase letters and underscores only.
	$id        = 'editor' === $def['type'] ? 'wpfw_setting_' . strtolower( preg_replace( '/[^A-Za-z0-9_]/', '_', $key ) ) : 'wpfw-setting-' . $key;
	$name      = 'wpfw_settings[' . $key . ']';
	$value     = isset( $values[ $key ] ) ? $values[ $key ] : '';
	$has_error = isset( $errors[ $key ] );
	$help_id   = $id . '-help';
	$tip_id    = $id . '-tip';

	// Help text and tooltip describe the control for screen readers.
	$describers = array();
	if ( ! empty( $def['help'] ) ) {
		$describers[] = $help_id;
	}
	if ( ! empty( $def['tooltip'] ) ) {
		$describers[] = $tip_id;
	}
	$described = $describers ? ' aria-describedby="' . esc_attr( implode( ' ', $describers ) ) . '"' : '';

	// tag_target: the "tags" buttons (e.g. under an email message) can insert into this box (admin.js).
	if ( ! empty( $def['tag_target'] ) ) {
		$described .= ' data-wpfw-tag-target="1"';
	}

	// Share of the row: full (default) | half | third (12-column grid in admin.css).
	$width = isset( $def['width'] ) && in_array( $def['width'], array( 'half', 'third' ), true ) ? $def['width'] : 'full';

	// show_if: JSON read by admin.js, e.g. {"confirmation_type":["page","redirect"],"redirect_query":["1"]}.
	// Every setting listed must have one of its values (toggles: "1" = on, "0" = off).
	$show_if = '';
	if ( ! empty( $def['show_if'] ) && is_array( $def['show_if'] ) ) {
		$conditions = array();
		foreach ( $def['show_if'] as $other_key => $allowed ) {
			$conditions[ (string) $other_key ] = array_map( 'strval', (array) $allowed );
		}
		$show_if = ' data-wpfw-show-if="' . esc_attr( wp_json_encode( $conditions ) ) . '"';
	}
	?>
	<div class="wpfw-setting-row wpfw-setting-<?php echo esc_attr( $def['type'] ); ?> wpfw-setting-w-<?php echo esc_attr( $width ); ?><?php echo $has_error ? ' has-error' : ''; ?><?php echo ! empty( $def['danger'] ) ? ' is-danger' : ''; ?>"<?php echo $show_if; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>>
		<?php if ( 'toggle' === $def['type'] ) : ?>

			<label class="wpfw-switch" for="<?php echo esc_attr( $id ); ?>">
				<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( (int) $value, 1 ); ?><?php echo $described; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>>
				<span class="wpfw-switch-slider" aria-hidden="true"></span>
				<span class="wpfw-setting-label"><?php echo esc_html( $def['label'] ); ?></span>
			</label>

		<?php else : ?>

			<div class="wpfw-setting-label-row">
				<?php if ( in_array( $def['type'], array( 'radio', 'key_value' ), true ) ) : ?>
					<span class="wpfw-admin-label" id="<?php echo esc_attr( $id ); ?>-label"><?php echo esc_html( $def['label'] ); ?></span>
				<?php else : ?>
					<label class="wpfw-admin-label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $def['label'] ); ?></label>
				<?php endif; ?>

				<?php if ( ! empty( $def['tooltip'] ) ) : ?>
					<span class="wpfw-tip" tabindex="0" aria-describedby="<?php echo esc_attr( $tip_id ); ?>">
						<span class="dashicons dashicons-info" aria-hidden="true"></span>
						<span class="screen-reader-text"><?php esc_html_e( 'More information', 'wp-form-wizard' ); ?></span>
						<span class="wpfw-tip-text" id="<?php echo esc_attr( $tip_id ); ?>" role="tooltip"><?php echo esc_html( $def['tooltip'] ); ?></span>
					</span>
				<?php endif; ?>
			</div>

			<?php if ( 'code' === $def['type'] ) : ?>
				<?php
				// Custom CSS / JavaScript. Read-only for users who may not post unfiltered HTML (see the sanitizer).
				$readonly = ! current_user_can( 'unfiltered_html' );
				?>
				<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" class="wpfw-control wpfw-code-input" data-wpfw-code="<?php echo esc_attr( isset( $def['language'] ) ? $def['language'] : 'css' ); ?>" rows="<?php echo absint( ! empty( $def['rows'] ) ? $def['rows'] : 12 ); ?>" spellcheck="false" autocomplete="off" autocapitalize="off" placeholder="<?php echo esc_attr( isset( $def['placeholder'] ) ? $def['placeholder'] : '' ); ?>"<?php echo $readonly ? ' readonly' : ''; ?><?php echo $described; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>><?php echo esc_textarea( $value ); ?></textarea>

			<?php elseif ( 'key_value' === $def['type'] ) : ?>
				<?php
				// Rows of key + value (e.g. HTTP headers). Saved rows, then two empty rows to fill in (enough without
				// JavaScript); admin.js adds and removes rows. Inputs: wpfw_settings[key][n][key|value].
				$kv_rows   = is_array( $value ) ? array_values( $value ) : array();
				$kv_rows[] = array();
				$kv_rows[] = array();
				$kv_key    = ! empty( $def['key_label'] ) ? $def['key_label'] : __( 'Key', 'wp-form-wizard' );
				$kv_value  = ! empty( $def['value_label'] ) ? $def['value_label'] : __( 'Value', 'wp-form-wizard' );
				?>
				<div class="wpfw-kv" id="<?php echo esc_attr( $id ); ?>" role="group" aria-labelledby="<?php echo esc_attr( $id ); ?>-label"<?php echo $described; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>>
					<div class="wpfw-kv-head" aria-hidden="true">
						<span><?php echo esc_html( $kv_key ); ?></span>
						<span><?php echo esc_html( $kv_value ); ?></span>
					</div>
					<div class="wpfw-kv-rows">
						<?php foreach ( $kv_rows as $kv_index => $kv_row ) : ?>
							<div class="wpfw-kv-row">
								<input type="text" class="wpfw-control" name="<?php echo esc_attr( $name . '[' . $kv_index . '][key]' ); ?>"
									value="<?php echo esc_attr( isset( $kv_row['key'] ) ? $kv_row['key'] : '' ); ?>"
									placeholder="<?php echo esc_attr( isset( $def['key_placeholder'] ) ? $def['key_placeholder'] : '' ); ?>"
									aria-label="<?php echo esc_attr( $kv_key ); ?>" autocomplete="off" spellcheck="false">
								<input type="text" class="wpfw-control" name="<?php echo esc_attr( $name . '[' . $kv_index . '][value]' ); ?>"
									value="<?php echo esc_attr( isset( $kv_row['value'] ) ? $kv_row['value'] : '' ); ?>"
									placeholder="<?php echo esc_attr( isset( $def['value_placeholder'] ) ? $def['value_placeholder'] : '' ); ?>"
									aria-label="<?php echo esc_attr( $kv_value ); ?>" autocomplete="off"<?php echo ! empty( $def['tag_target'] ) ? ' data-wpfw-tag-target="1"' : ''; ?>>
								<button type="button" class="wpfw-icon-btn wpfw-kv-remove" title="<?php esc_attr_e( 'Remove row', 'wp-form-wizard' ); ?>">
									<span class="dashicons dashicons-trash" aria-hidden="true"></span>
									<span class="screen-reader-text"><?php esc_html_e( 'Remove row', 'wp-form-wizard' ); ?></span>
								</button>
							</div>
						<?php endforeach; ?>
					</div>
					<button type="button" class="button-link wpfw-kv-add">
						<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
						<?php esc_html_e( 'Add row', 'wp-form-wizard' ); ?>
					</button>
				</div>

			<?php elseif ( 'textarea' === $def['type'] ) : ?>
				<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" class="wpfw-control" rows="<?php echo absint( ! empty( $def['rows'] ) ? $def['rows'] : 3 ); ?>"<?php echo $described; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>><?php echo esc_textarea( $value ); ?></textarea>

			<?php elseif ( 'radio' === $def['type'] ) : ?>
				<div class="wpfw-radio-group<?php echo ( isset( $def['style'] ) && 'boxed' === $def['style'] ) ? ' is-boxed' : ''; ?>" role="radiogroup" aria-labelledby="<?php echo esc_attr( $id ); ?>-label"<?php echo $described; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>>
					<?php foreach ( (array) $def['options'] as $option_value => $option_label ) : ?>
						<label class="wpfw-radio-option">
							<input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $option_value ); ?>" <?php checked( (string) $value, (string) $option_value ); ?>>
							<span><?php echo esc_html( $option_label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>

			<?php elseif ( 'editor' === $def['type'] ) : ?>
				<?php
				// WordPress' own visual editor (bundled TinyMCE, Visual / Text tabs). Saved with wp_kses_post().
				wp_editor(
					(string) $value,
					$id,
					array(
						'textarea_name' => $name,
						'textarea_rows' => ! empty( $def['rows'] ) ? absint( $def['rows'] ) : 8,
						'media_buttons' => false,
						'editor_class'  => 'wpfw-control',
						'quicktags'     => array( 'buttons' => 'strong,em,link,ul,ol,li,close' ),
						'tinymce'       => array(
							'toolbar1' => 'formatselect,bold,italic,underline,bullist,numlist,alignleft,aligncenter,alignright,link,unlink,undo,redo',
							'toolbar2' => '',
						),
					)
				);
				?>

			<?php elseif ( 'page' === $def['type'] ) : ?>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" class="wpfw-control"<?php echo $described; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>>
					<option value=""><?php esc_html_e( '— Select a page —', 'wp-form-wizard' ); ?></option>
					<?php foreach ( wpfw_setting_page_options() as $page_id => $page_title ) : ?>
						<option value="<?php echo absint( $page_id ); ?>" <?php selected( (int) $value, (int) $page_id ); ?>><?php echo esc_html( $page_title ); ?></option>
					<?php endforeach; ?>
				</select>

			<?php elseif ( 'select' === $def['type'] ) : ?>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" class="wpfw-control"<?php echo $described; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>>
					<?php foreach ( (array) $def['options'] as $option_value => $option_label ) : ?>
						<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( (string) $value, (string) $option_value ); ?>><?php echo esc_html( $option_label ); ?></option>
					<?php endforeach; ?>
				</select>

			<?php elseif ( 'password' === $def['type'] ) : ?>
				<?php
				// Secrets are never printed (and stored encrypted). Empty = keep the saved value.
				$has_saved  = '' !== (string) $value;
				$unreadable = isset( $def['unreadable'] ) ? (bool) $def['unreadable'] : wpfw_secret_unreadable( $key );
				?>
				<input type="password" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="" class="wpfw-control" autocomplete="new-password"
					placeholder="<?php echo $has_saved ? esc_attr__( 'Saved. Leave empty to keep it.', 'wp-form-wizard' ) : ''; ?>"<?php echo $described; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>>
				<?php if ( $has_saved ) : ?>
					<label class="wpfw-setting-clear">
						<input type="checkbox" name="wpfw_settings_clear[<?php echo esc_attr( $key ); ?>]" value="1">
						<?php esc_html_e( 'Remove the saved value', 'wp-form-wizard' ); ?>
					</label>
				<?php endif; ?>
				<?php if ( $unreadable ) : ?>
					<p class="wpfw-setting-warning">
						<span class="dashicons dashicons-warning" aria-hidden="true"></span>
						<?php esc_html_e( 'The saved value can no longer be read, because the security keys in wp-config.php have changed. Please enter it again.', 'wp-form-wizard' ); ?>
					</p>
				<?php endif; ?>

			<?php else : ?>
				<?php // type="text" for numbers, emails and URLs too: the browser must not check them (server-side validation only). ?>
				<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>"
					class="wpfw-control<?php echo 'number' === $def['type'] ? ' wpfw-control-small' : ''; ?>"
					<?php
					if ( 'number' === $def['type'] ) {
						echo 'inputmode="numeric"';
					} elseif ( 'email' === $def['type'] ) {
						echo 'inputmode="email" autocomplete="off"';
					} elseif ( 'url' === $def['type'] ) {
						echo 'inputmode="url" placeholder="https://"';
					}
					if ( 'url' !== $def['type'] && ! empty( $def['placeholder'] ) ) {
						echo ' placeholder="' . esc_attr( $def['placeholder'] ) . '"';
					}
					?>
					<?php echo $described; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>>
			<?php endif; ?>

		<?php endif; ?>

		<?php if ( ! empty( $def['help'] ) ) : ?>
			<p class="wpfw-setting-help" id="<?php echo esc_attr( $help_id ); ?>"><?php echo esc_html( $def['help'] ); ?></p>
		<?php endif; ?>

		<?php if ( 'code' === $def['type'] && ! empty( $def['placeholder'] ) ) : ?>
			<!-- The code editor doesn't show the box's placeholder, so the example is also here. -->
			<details class="wpfw-code-example">
				<summary><?php esc_html_e( 'Example', 'wp-form-wizard' ); ?></summary>
				<pre><code><?php echo esc_html( $def['placeholder'] ); ?></code></pre>
			</details>
		<?php endif; ?>

		<?php if ( ! empty( $def['tags'] ) && is_array( $def['tags'] ) ) : ?>
			<!-- Placeholder tags: a click inserts the tag where the cursor was last (this box or another "tag_target" box). -->
			<div class="wpfw-tags" data-wpfw-tags-for="<?php echo esc_attr( $id ); ?>">
				<p class="wpfw-tags-help"><?php echo esc_html( ! empty( $def['tags_help'] ) ? $def['tags_help'] : __( 'Click a tag to insert it where the cursor is (in this box or in another box that accepts tags). Tags are replaced by the submission\'s data when the email is sent.', 'wp-form-wizard' ) ); ?></p>
				<div class="wpfw-tags-list">
					<?php foreach ( $def['tags'] as $tag => $tag_label ) : ?>
						<button type="button" class="wpfw-tag" data-wpfw-tag="<?php echo esc_attr( $tag ); ?>" title="<?php echo esc_attr( $tag_label ); ?>">
							<code><?php echo esc_html( $tag ); ?></code>
							<span class="screen-reader-text"><?php echo esc_html( $tag_label ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>

		<div class="wpfw-field-error" role="alert"><?php echo $has_error ? esc_html( $errors[ $key ] ) : ''; ?></div>
	</div>
<?php endforeach; ?>
