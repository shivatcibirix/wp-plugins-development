<?php
/**
 * Admin screen: Form Editor (?page=wpfw-forms&action=edit&form_id=X).
 *
 * View: admin/views/form-edit.php
 * JS:   assets/js/form-editor.js  (data passed as window.wpfwEditorData)
 * CSS:  assets/css/form-editor.css
 *
 * AJAX: wpfw_save_form  (title + fields JSON + settings JSON, all validated here on the server)
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is the current screen the form editor?
 *
 * @return bool
 */
function wpfw_is_form_editor_screen() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	// phpcs:enable

	return 'wpfw-forms' === $page && 'edit' === $action;
}

/**
 * Enqueue editor assets and pass the form data to JS.
 */
function wpfw_form_editor_assets() {
	if ( ! wpfw_is_form_editor_screen() ) {
		return;
	}

	$form = wpfw_get_form( isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $form ) {
		return;
	}

	// WordPress' own visual editor (TinyMCE + link dialog, bundled with WordPress), for "wysiwyg" settings
	// such as the Terms & Conditions text. Started in the popup with wp.editor.initialize() (form-editor.js).
	wp_enqueue_editor();

	wp_enqueue_style( 'wpfw-form-editor', WPFW_URL . 'assets/css/form-editor.css', array( 'wpfw-admin' ), wpfw_asset_version( 'assets/css/form-editor.css' ) );
	wp_enqueue_script( 'wpfw-form-editor', WPFW_URL . 'assets/js/form-editor.js', array( 'jquery', 'jquery-ui-sortable', 'jquery-ui-draggable', 'wpfw-admin' ), wpfw_asset_version( 'assets/js/form-editor.js' ), true );

	wp_add_inline_script(
		'wpfw-form-editor',
		'window.wpfwEditorData = ' . wp_json_encode( wpfw_form_editor_data( $form ), JSON_HEX_TAG | JSON_HEX_AMP ) . ';',
		'before'
	);
}
add_action( 'admin_enqueue_scripts', 'wpfw_form_editor_assets', 20 );

/**
 * Data for assets/js/form-editor.js.
 *
 * @param object $form Form row.
 * @return array
 */
function wpfw_form_editor_data( $form ) {
	$types = array();

	foreach ( wpfw_field_types() as $key => $type ) {
		$types[ $key ] = array(
			'label'      => $type['label'],
			'icon'       => isset( $type['icon'] ) ? $type['icon'] : 'dashicons-forms',
			'input_type' => isset( $type['input_type'] ) ? $type['input_type'] : 'text',
			'input'      => wpfw_is_input_type( $key ),
			'multiple'   => wpfw_is_multiple_type( $key ),
			'required'   => ! empty( $type['rules']['required'] ), // Always required (GDPR Agreement).
			'agreement'  => wpfw_is_agreement_type( $key ), // One "I agree" checkbox (value "accepted").
			'topLevel'   => wpfw_is_top_level_type( $key ), // Only directly on the form, not in a column (Form Step).
			'settings'   => (object) wpfw_field_type_setting_groups( $type ), // tab => setting keys.
			'defaults'   => ! empty( $type['defaults'] ) ? $type['defaults'] : new stdClass(),
		);
	}

	$container_types = array();
	foreach ( wpfw_container_types() as $key => $container ) {
		$container_types[ $key ] = array(
			'label'   => $container['label'],
			'columns' => (int) $container['columns'],
		);
	}

	$setting_tabs = array();
	foreach ( wpfw_field_setting_tabs() as $key => $tab ) {
		$setting_tabs[] = array(
			'key'        => $key,
			'label'      => $tab['label'],
			'alwaysShow' => ! empty( $tab['always_show'] ),
		);
	}

	return apply_filters(
		'wpfw_form_editor_data',
		array(
			'settingTabs'       => $setting_tabs,
			'formId'            => (int) $form->id,
			'fields'            => wpfw_get_form_fields( $form ),
			'fieldTypes'        => $types,
			'containerTypes'    => $container_types,
			'containerSettings' => array_values( wpfw_container_settings() ),
			'controls'          => wpfw_field_setting_controls(),
			'conditions'        => array(
				'operators'       => wpfw_condition_operators(),
				'noValue'         => array( 'empty', 'not_empty' ), // Operators without a value box.
				'excludedSources' => wpfw_condition_excluded_source_types(),
			),
			'i18n'              => array(
				'container'              => __( 'Container', 'wp-form-wizard' ),
				'settings'               => __( 'Settings', 'wp-form-wizard' ),
				'fieldSettings'          => __( 'Field Settings', 'wp-form-wizard' ),
				'noSettingsInTab'        => __( 'No settings here yet.', 'wp-form-wizard' ),
				'containerSettings'      => __( 'Container Settings', 'wp-form-wizard' ),
				'optionLabel'            => __( 'Label', 'wp-form-wizard' ),
				'optionValue'            => __( 'Value', 'wp-form-wizard' ),
				/* translators: %d: option number */
				'optionN'                => __( 'Option %d', 'wp-form-wizard' ),
				'addOption'              => __( 'Add Option', 'wp-form-wizard' ),
				'removeOption'           => __( 'Remove option', 'wp-form-wizard' ),
				'dragOption'             => __( 'Drag to reorder', 'wp-form-wizard' ),
				'selectPlaceholder'      => __( '— Select —', 'wp-form-wizard' ),
				'chooseFiles'            => __( 'Choose file', 'wp-form-wizard' ),
				'emptyHtml'              => __( 'Empty HTML block', 'wp-form-wizard' ),
				'hiddenField'            => __( 'Hidden field: not shown on the form.', 'wp-form-wizard' ),
				'noShortcode'            => __( 'No shortcode entered yet.', 'wp-form-wizard' ),
				'noHookName'             => __( 'No hook name entered yet.', 'wp-form-wizard' ),
				'pickColour'             => __( 'Pick a colour', 'wp-form-wizard' ),
				'dropHere'               => __( 'Drop fields here', 'wp-form-wizard' ),
				/* translators: %d: step number */
				'stepN'                  => __( 'Step %d', 'wp-form-wizard' ),
				'stepNext'               => __( 'Next', 'wp-form-wizard' ),
				'stepPrev'               => __( 'Previous', 'wp-form-wizard' ),
				'stepStartsHere'         => __( 'A new step starts here', 'wp-form-wizard' ),
				'stepWebsiteSoon'        => __( 'Steps are saved, but the website still shows this form as one page until multi-step forms are finished.', 'wp-form-wizard' ),
				'confirmDeleteContainer' => __( 'Remove this container and all fields inside it?', 'wp-form-wizard' ),
				'save'               => __( 'Save Form', 'wp-form-wizard' ),
				'saving'             => __( 'Saving...', 'wp-form-wizard' ),
				'submit'             => __( 'Submit', 'wp-form-wizard' ),
				'emptyCanvas'        => __( 'Your form is empty. Click or drag a field from the right panel to add it.', 'wp-form-wizard' ),
				'selectField'        => __( 'Select a field on the form to edit its settings.', 'wp-form-wizard' ),
				'duplicate'          => __( 'Duplicate', 'wp-form-wizard' ),
				'delete'             => __( 'Delete', 'wp-form-wizard' ),
				'confirmDeleteField' => __( 'Remove this field from the form?', 'wp-form-wizard' ),
				'unknownType'        => __( 'This field type is no longer available. Please delete this field.', 'wp-form-wizard' ),
				'error'              => __( 'Something went wrong. Please try again.', 'wp-form-wizard' ),
				// Conditional Logic (Advanced tab).
				/* translators: %s: a dropdown with "any" / "all" */
				'condIntro'          => __( 'Show this field if %s of these conditions match:', 'wp-form-wizard' ),
				'condAny'            => __( 'any', 'wp-form-wizard' ),
				'condAll'            => __( 'all', 'wp-form-wizard' ),
				'condMatch'          => __( 'Match any or all conditions', 'wp-form-wizard' ),
				'condField'          => __( 'Field', 'wp-form-wizard' ),
				'condOperator'       => __( 'Comparison', 'wp-form-wizard' ),
				'condValue'          => __( 'Value', 'wp-form-wizard' ),
				'condSelectField'    => __( '— Select a field —', 'wp-form-wizard' ),
				'condMissingField'   => __( '(field removed)', 'wp-form-wizard' ),
				'condNoFields'       => __( 'Add another field to the form first: conditions compare its answer.', 'wp-form-wizard' ),
				'condAdd'            => __( 'Add Condition', 'wp-form-wizard' ),
				'condRemove'         => __( 'Remove condition', 'wp-form-wizard' ),
				'condBadge'          => __( 'Has conditional logic', 'wp-form-wizard' ),
				'accepted'           => __( 'Accepted', 'wp-form-wizard' ),
				/* translators: 1: chosen rating, 2: number of stars. Example: "4 / 5" */
				'ratingOf'           => __( '%1$d / %2$d', 'wp-form-wizard' ),
			),
		),
		$form
	);
}

/**
 * Items of one palette group in the editor sidebar.
 *
 * @param string $group Group key (see wpfw_palette_groups()).
 * @return array key => array( label, icon, coming_soon ) — icon is safe HTML. Items with coming_soon
 *               are shown greyed out and can't be added (see wpfw_coming_soon_field_types()).
 */
function wpfw_palette_items( $group ) {
	$items = array();

	if ( 'container' === $group ) {
		foreach ( wpfw_container_types() as $key => $container ) {
			$items[ $key ] = array(
				'label' => $container['label'],
				'icon'  => wpfw_column_icon_svg( $container['columns'] ),
			);
		}
	}

	foreach ( wpfw_field_types() as $key => $type ) {
		if ( ( isset( $type['group'] ) ? $type['group'] : 'general' ) === $group ) {
			$items[ $key ] = array(
				'label' => $type['label'],
				'icon'  => '<span class="dashicons ' . esc_attr( isset( $type['icon'] ) ? $type['icon'] : 'dashicons-forms' ) . '" aria-hidden="true"></span>',
			);
		}
	}

	$built = wpfw_field_types();
	foreach ( wpfw_coming_soon_field_types() as $key => $type ) {
		if ( $group === $type['group'] && ! isset( $built[ $key ] ) ) {
			$items[ $key ] = array(
				'label'       => $type['label'],
				'icon'        => '<span class="dashicons ' . esc_attr( $type['icon'] ) . '" aria-hidden="true"></span>',
				'coming_soon' => true,
			);
		}
	}

	return apply_filters( 'wpfw_palette_items', $items, $group );
}

/**
 * Small "columns" icon (a box split into N columns). Same drawing as columnIcon() in form-editor.js.
 *
 * @param int $count Number of columns.
 * @return string SVG markup.
 */
function wpfw_column_icon_svg( $count ) {
	$count = max( 1, (int) $count );
	$svg   = '<svg class="wpfw-col-icon" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false">';
	$svg  .= '<rect x="1.75" y="3.75" width="16.5" height="12.5" rx="1.5" fill="none" stroke="currentColor" stroke-width="1.5"/>';

	for ( $i = 1; $i < $count; $i++ ) {
		$x    = number_format( 1.75 + 16.5 * $i / $count, 2, '.', '' );
		$svg .= '<line x1="' . $x . '" y1="3.75" x2="' . $x . '" y2="16.25" stroke="currentColor" stroke-width="1.5"/>';
	}

	return $svg . '</svg>';
}

/**
 * Validate + sanitize the form settings sent by the editor: Form Header and Submit Button (label, CSS class).
 * All other settings keep their stored value: the confirmation settings live on the form's Form Settings
 * screen (admin/form-settings.php), and unknown keys may come from future features.
 *
 * @param array  $raw  Decoded settings JSON from the editor.
 * @param object $form Form row.
 * @return array( array $settings, array $errors )
 */
function wpfw_sanitize_form_settings_input( $raw, $form ) {
	$errors = array();

	$new = array(
		'form_heading' => isset( $raw['form_heading'] ) && is_scalar( $raw['form_heading'] ) ? trim( sanitize_text_field( (string) $raw['form_heading'] ) ) : '',
		'form_content' => isset( $raw['form_content'] ) && is_scalar( $raw['form_content'] ) ? trim( sanitize_textarea_field( (string) $raw['form_content'] ) ) : '',
		'submit_text'  => isset( $raw['submit_text'] ) && is_scalar( $raw['submit_text'] ) ? sanitize_text_field( (string) $raw['submit_text'] ) : '',
		// Stored as typed (spaces normalized); turned into valid class names on output (public/templates/form.php).
		'submit_class' => isset( $raw['submit_class'] ) && is_scalar( $raw['submit_class'] ) ? trim( (string) preg_replace( '/\s+/', ' ', sanitize_text_field( (string) $raw['submit_class'] ) ) ) : '',
	);

	// Form Header (both optional).
	if ( mb_strlen( $new['form_heading'] ) > 200 ) {
		$errors['form_heading'] = __( 'Form heading must not exceed 200 characters.', 'wp-form-wizard' );
	}
	if ( mb_strlen( $new['form_content'] ) > 5000 ) {
		$errors['form_content'] = __( 'Form content must not exceed 5000 characters.', 'wp-form-wizard' );
	}

	if ( '' === $new['submit_text'] ) {
		$errors['submit_text'] = __( 'Submit button text is required.', 'wp-form-wizard' );
	} elseif ( mb_strlen( $new['submit_text'] ) > 100 ) {
		$errors['submit_text'] = __( 'Submit button text must not exceed 100 characters.', 'wp-form-wizard' );
	}

	if ( mb_strlen( $new['submit_class'] ) > 255 ) {
		$errors['submit_class'] = __( 'CSS class must not exceed 255 characters.', 'wp-form-wizard' );
	}

	$settings = array_merge( wpfw_get_form_settings( $form ), $new );

	return array(
		apply_filters( 'wpfw_sanitize_form_settings', $settings, $raw, $form ),
		apply_filters( 'wpfw_form_settings_errors', $errors, $settings, $raw, $form ),
	);
}

add_action( 'wp_ajax_wpfw_save_form', 'wpfw_ajax_save_form' );

/**
 * Save the form from the editor.
 *
 * Error response: { message, errors: { title|submit_text|...: msg }, field_errors: { index: { setting: msg } } }
 */
function wpfw_ajax_save_form() {
	wpfw_admin_verify_ajax();

	$form_id = wpfw_ajax_get_form_id();
	$form    = wpfw_get_form( $form_id );

	// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; JSON is sanitized field by field below.
	$title        = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
	$raw_fields   = isset( $_POST['fields'] ) ? json_decode( wp_unslash( $_POST['fields'] ), true ) : array();
	$raw_settings = isset( $_POST['settings'] ) ? json_decode( wp_unslash( $_POST['settings'] ), true ) : array();
	// phpcs:enable

	if ( ! is_array( $raw_fields ) || ! is_array( $raw_settings ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid form data. Please refresh the page and try again.', 'wp-form-wizard' ) ), 400 );
	}

	$errors = array();

	if ( '' === $title ) {
		$errors['title'] = __( 'Form title is required.', 'wp-form-wizard' );
	} elseif ( mb_strlen( $title ) > 255 ) {
		$errors['title'] = __( 'Form title must not exceed 255 characters.', 'wp-form-wizard' );
	}

	list( $fields, $field_errors )       = wpfw_sanitize_form_fields( $raw_fields );
	list( $settings, $settings_errors ) = wpfw_sanitize_form_settings_input( $raw_settings, $form );

	$errors = array_merge( $errors, $settings_errors );

	if ( $errors || $field_errors ) {
		wp_send_json_error(
			array(
				'message'      => __( 'Please correct the highlighted errors.', 'wp-form-wizard' ),
				'errors'       => (object) $errors,
				'field_errors' => (object) $field_errors,
			),
			422
		);
	}

	$saved = wpfw_update_form(
		$form_id,
		array(
			'title'    => $title,
			'fields'   => $fields,
			'settings' => $settings,
		)
	);

	if ( ! $saved ) {
		wp_send_json_error( array( 'message' => __( 'Could not save the form. Please try again.', 'wp-form-wizard' ) ), 500 );
	}

	wp_send_json_success(
		array(
			'message'  => __( 'Form saved successfully.', 'wp-form-wizard' ),
			'title'    => $title,
			'fields'   => $fields,
			'settings' => $settings,
		)
	);
}
