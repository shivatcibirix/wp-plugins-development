<?php
/**
 * Field types, containers, editor setting controls, and sanitizing of the form structure.
 *
 * FORM STRUCTURE (the "fields" column of wpfw_forms, JSON):
 *
 *   [
 *     { "type": "text", "name": "full_name", "label": "Full Name", "rules": { "required": true } },
 *     { "type": "container", "css_class": "", "columns": [
 *         { "width": 50, "fields": [ { "type": "email", "name": "email", ... } ] },
 *         { "width": 50, "fields": [ { "type": "tel",   "name": "phone", ... } ] }
 *     ] }
 *   ]
 *
 * Containers can only be at the top level (no container inside a container).
 * Use wpfw_get_input_fields() to get a flat list of input fields (containers removed).
 *
 * A field type defines:
 *   label       Name shown in the editor palette.
 *   icon        Dashicons class.
 *   group       Palette group: general | advanced (see wpfw_palette_groups()).
 *   input_type  HTML input type used on the frontend (textarea is rendered separately).
 *   input       false = content only (Custom HTML, Section Break, Shortcode, Action Hook): no name, never submitted.
 *   multiple    true = submits a list of values (Checkboxes, File Upload).
 *   agreement   true = one "I agree" checkbox with a text (Terms & Conditions, GDPR Agreement).
 *   top_level   true = only directly on the form, never inside a container column (Form Step).
 *   rules       Validation rules always applied for this type (e.g. email => true).
 *   settings    Setting controls in the field settings popup, per tab (see wpfw_field_setting_tabs()):
 *               array( 'general' => array( 'label', ... ), 'validation' => array( 'required', ... ), 'advanced' => array() )
 *               Keys are from wpfw_field_setting_controls(). A plain list is treated as the "general" tab.
 *               "conditional_logic" is added to the Advanced tab of every type (includes/conditions.php);
 *               set 'conditional_logic' => false on a type to leave it out.
 *               The field name is not a setting: it is created automatically and always kept.
 *   defaults    Optional default values for a newly added field.
 *
 * Add a custom field type from a theme or plugin ("container" is a reserved type name):
 *
 *   add_filter( 'wpfw_field_types', function ( $types ) {
 *       $types['zip'] = array(
 *           'label'      => __( 'Zip Code', 'your-text-domain' ),
 *           'icon'       => 'dashicons-location',
 *           'group'      => 'advanced',
 *           'input_type' => 'text',
 *           'rules'      => array(),
 *           'settings'   => array(
 *               'general'    => array( 'label', 'placeholder', 'help_text', 'css_class' ),
 *               'validation' => array( 'required', 'validation_message', 'regex' ),
 *           ),
 *       );
 *       return $types;
 *   } );
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Palette groups in the editor sidebar (key => label), in display order.
 *
 * @return array
 */
function wpfw_palette_groups() {
	return apply_filters(
		'wpfw_palette_groups',
		array(
			'container' => __( 'Field Container', 'wp-form-wizard' ),
			'general'   => __( 'General Fields', 'wp-form-wizard' ),
			'advanced'  => __( 'Advanced Fields', 'wp-form-wizard' ),
		)
	);
}

/**
 * Container types shown in the "Field Container" palette group.
 *
 * @return array key => array( label, columns )
 */
function wpfw_container_types() {
	return apply_filters(
		'wpfw_container_types',
		array(
			'container_1_col' => array(
				'label'   => __( 'One Column Container', 'wp-form-wizard' ),
				'columns' => 1,
			),
			'container_2_col' => array(
				'label'   => __( 'Two Column Container', 'wp-form-wizard' ),
				'columns' => 2,
			),
			'container_3_col' => array(
				'label'   => __( 'Three Column Container', 'wp-form-wizard' ),
				'columns' => 3,
			),
			'container_4_col' => array(
				'label'   => __( 'Four Column Container', 'wp-form-wizard' ),
				'columns' => 4,
			),
		)
	);
}

/**
 * Setting controls shown for a selected container (keys of wpfw_field_setting_controls()).
 *
 * @return array
 */
function wpfw_container_settings() {
	return apply_filters( 'wpfw_container_settings', array( 'css_class' ) );
}

/**
 * All available field types.
 *
 * @return array
 */
function wpfw_field_types() {
	$types = array(
		'text'     => array(
			'label'      => __( 'Text', 'wp-form-wizard' ),
			'icon'       => 'dashicons-editor-textcolor',
			'group'      => 'general',
			'input_type' => 'text',
			'rules'      => array(),
			'settings'   => array(
				'general'    => array( 'label', 'placeholder', 'default_value', 'help_text', 'css_class' ),
				'validation' => array( 'required', 'validation_message', 'min_length', 'max_length', 'regex' ),
			),
		),
		'email'    => array(
			'label'      => __( 'Email', 'wp-form-wizard' ),
			'icon'       => 'dashicons-email',
			'group'      => 'general',
			'input_type' => 'email',
			'rules'      => array( 'email' => true ),
			'settings'   => array(
				'general'    => array( 'label', 'placeholder', 'default_value', 'help_text', 'css_class' ),
				'validation' => array( 'required', 'validation_message' ),
			),
		),
		'textarea' => array(
			'label'      => __( 'Textarea', 'wp-form-wizard' ),
			'icon'       => 'dashicons-editor-paragraph',
			'group'      => 'general',
			'input_type' => '',
			'rules'      => array(),
			'settings'   => array(
				'general'    => array( 'label', 'placeholder', 'default_value', 'rows', 'help_text', 'css_class' ),
				'validation' => array( 'required', 'validation_message', 'min_length', 'max_length' ),
			),
		),
		'number'   => array(
			'label'      => __( 'Number', 'wp-form-wizard' ),
			'icon'       => 'dashicons-calculator',
			'group'      => 'general',
			'input_type' => 'number',
			'rules'      => array( 'numeric' => true ),
			'settings'   => array(
				'general'    => array( 'label', 'placeholder', 'default_value', 'help_text', 'css_class' ),
				'validation' => array( 'required', 'validation_message', 'min', 'max' ),
			),
		),
		'url'      => array(
			'label'      => __( 'Website URL', 'wp-form-wizard' ),
			'icon'       => 'dashicons-admin-links',
			'group'      => 'general',
			'input_type' => 'url',
			'rules'      => array( 'url' => true ),
			'settings'   => array(
				'general'    => array( 'label', 'placeholder', 'default_value', 'help_text', 'css_class' ),
				'validation' => array( 'required', 'validation_message' ),
			),
		),
		'tel'      => array(
			'label'      => __( 'Phone', 'wp-form-wizard' ),
			'icon'       => 'dashicons-phone',
			'group'      => 'general',
			'input_type' => 'tel',
			'rules'      => array( 'phone' => true ), // Built-in format check; the field's own Regex replaces it.
			'settings'   => array(
				'general'    => array( 'label', 'placeholder', 'default_value', 'help_text', 'css_class' ),
				'validation' => array( 'required', 'validation_message', 'min_length', 'max_length', 'regex' ),
			),
		),
		// Password: checked like a text field, but NEVER saved or emailed: the entry only keeps a mask
		// (see wpfw_mask_password_values() in includes/validation.php).
		'password'    => array(
			'label'      => __( 'Password', 'wp-form-wizard' ),
			'icon'       => 'dashicons-lock',
			'group'      => 'general',
			'input_type' => 'password',
			'rules'      => array(),
			'settings'   => array(
				'general'    => array( 'label', 'placeholder', 'help_text', 'css_class' ),
				'validation' => array( 'required', 'validation_message', 'min_length', 'max_length', 'regex' ),
			),
		),

		'select'      => array(
			'label'    => __( 'Dropdown', 'wp-form-wizard' ),
			'icon'     => 'dashicons-arrow-down-alt2',
			'group'    => 'general',
			'rules'    => array( 'in' => true ), // Value must be one of the options.
			'settings' => array(
				'general'    => array( 'label', 'placeholder', 'options', 'help_text', 'css_class' ),
				'validation' => array( 'required', 'validation_message' ),
			),
			'defaults' => array( 'options' => wpfw_default_field_options() ),
		),
		'radio'       => array(
			'label'    => __( 'Radio Button', 'wp-form-wizard' ),
			'icon'     => 'dashicons-marker',
			'group'    => 'general',
			'rules'    => array( 'in' => true ),
			'settings' => array(
				'general'    => array( 'label', 'options', 'inline', 'help_text', 'css_class' ),
				'validation' => array( 'required', 'validation_message' ),
			),
			'defaults' => array( 'options' => wpfw_default_field_options() ),
		),
		'checkbox'    => array(
			'label'    => __( 'Checkboxes', 'wp-form-wizard' ),
			'icon'     => 'dashicons-yes-alt',
			'group'    => 'general',
			'multiple' => true, // Submits an array of values.
			'rules'    => array( 'in' => true ),
			'settings' => array(
				'general'    => array( 'label', 'options', 'inline', 'help_text', 'css_class' ),
				'validation' => array( 'required', 'validation_message' ),
			),
			'defaults' => array( 'options' => wpfw_default_field_options() ),
		),
		'file'        => array(
			'label'    => __( 'File Upload', 'wp-form-wizard' ),
			'icon'     => 'dashicons-upload',
			'group'    => 'general',
			'multiple' => true, // Saved as a list of file URLs.
			'rules'    => array(), // Checked by wpfw_validate_file_field() (includes/uploads.php).
			'settings' => array(
				'general'    => array( 'label', 'help_text', 'css_class' ),
				'validation' => array( 'required', 'validation_message', 'allowed_extensions', 'max_file_size', 'max_files' ),
			),
			'defaults' => array(
				'allowed_extensions' => 'jpg, jpeg, png, pdf',
				'max_file_size'      => 2,
				'max_files'          => 1,
			),
		),
		'custom_html' => array(
			'label'    => __( 'Custom HTML', 'wp-form-wizard' ),
			'icon'     => 'dashicons-editor-code',
			'group'    => 'general',
			'input'    => false, // Content only: no name, never submitted or validated.
			'rules'    => array(),
			'settings' => array(
				'general' => array( 'html_content', 'css_class' ),
			),
			'defaults' => array( 'html_content' => '<p>' . __( 'Your custom HTML here.', 'wp-form-wizard' ) . '</p>' ),
		),
		/* ---------- Advanced Fields ---------- */

		// Hidden: an <input type="hidden"> with a fixed value. Visitors can change it in the browser,
		// so never trust it for anything important. The label is only shown in the admin (entries, emails).
		'hidden'          => array(
			'label'    => __( 'Hidden Field', 'wp-form-wizard' ),
			'icon'     => 'dashicons-hidden',
			'group'    => 'advanced',
			'rules'    => array(),
			'settings' => array(
				'general' => array( 'label', 'default_value' ),
			),
		),
		// Section Break: a title + description to split a long form. Content only.
		'section_break'   => array(
			'label'    => __( 'Section Break', 'wp-form-wizard' ),
			'icon'     => 'dashicons-minus',
			'group'    => 'advanced',
			'input'    => false,
			'rules'    => array(),
			'settings' => array(
				'general' => array( 'section_title', 'section_description', 'css_class' ),
			),
			'defaults' => array( 'section_title' => __( 'Section Title', 'wp-form-wizard' ) ),
		),
		// Form Step: splits the form into steps (multi-step form, like Fluent Forms' "Form Step"). Everything after
		// it, up to the next Form Step, is one step. Content only, and only directly on the form (not in a column).
		// It holds the title of the step it starts and the Next / Previous texts; the FIRST Form Step also holds the
		// form-wide settings (progress indicator, title of step 1): controls with 'first_only'.
		// Shown as steps on the website from build step 2 (docs/progress.md); until then it prints nothing.
		'form_step'       => array(
			'label'             => __( 'Form Step', 'wp-form-wizard' ),
			'icon'              => 'dashicons-editor-ol',
			'group'             => 'advanced',
			'input'             => false,
			'top_level'         => true,
			'conditional_logic' => false, // A step whose fields are all hidden is skipped instead.
			'rules'             => array(),
			'settings'          => array(
				'general' => array( 'step_title', 'step_next_text', 'step_prev_text', 'step_progress', 'step_first_title' ),
			),
			'defaults'          => array(
				'step_next_text' => __( 'Next', 'wp-form-wizard' ),
				'step_prev_text' => __( 'Previous', 'wp-form-wizard' ),
				'step_progress'  => 'bar',
			),
		),
		// Shortcode: output of any shortcode, run when the form is shown. Content only.
		'shortcode'       => array(
			'label'    => __( 'Shortcode', 'wp-form-wizard' ),
			'icon'     => 'dashicons-shortcode',
			'group'    => 'advanced',
			'input'    => false,
			'rules'    => array(),
			'settings' => array(
				'general' => array( 'shortcode', 'css_class' ),
			),
		),
		// Terms & Conditions: one checkbox with a text (links allowed). Value "accepted" when ticked.
		'terms'           => array(
			'label'     => __( 'Terms & Conditions', 'wp-form-wizard' ),
			'icon'      => 'dashicons-media-text',
			'group'     => 'advanced',
			'agreement' => true, // Rendered as a single checkbox; see wpfw_field_choice_labels().
			'rules'     => array( 'in' => true ),
			'settings'  => array(
				'general'    => array( 'label', 'agreement_text', 'help_text', 'css_class' ),
				'validation' => array( 'required', 'validation_message' ),
			),
			'defaults'  => array(
				'label'          => __( 'Terms and Conditions', 'wp-form-wizard' ),
				'agreement_text' => __( 'I have read and agree to the Terms and Conditions and Privacy Policy.', 'wp-form-wizard' ),
				'rules'          => array( 'required' => true ),
			),
		),
		// GDPR Agreement: like Terms & Conditions, but always required (no "Required" switch).
		'gdpr'            => array(
			'label'     => __( 'GDPR Agreement', 'wp-form-wizard' ),
			'icon'      => 'dashicons-shield',
			'group'     => 'advanced',
			'agreement' => true,
			'rules'     => array(
				'required' => true,
				'in'       => true,
			),
			'settings'  => array(
				'general'    => array( 'label', 'agreement_text', 'help_text', 'css_class' ),
				'validation' => array( 'validation_message' ),
			),
			'defaults'  => array(
				'label'          => __( 'GDPR Agreement', 'wp-form-wizard' ),
				'agreement_text' => __( 'I consent to having this website store my submitted information so they can respond to my inquiry.', 'wp-form-wizard' ),
			),
		),
		// Action Hook: runs do_action( {hook name}, $form_id, $field ) where the field sits, so a
		// developer can print anything there. Content only.
		'action_hook'     => array(
			'label'    => __( 'Action Hook', 'wp-form-wizard' ),
			'icon'     => 'dashicons-admin-plugins',
			'group'    => 'advanced',
			'input'    => false,
			'rules'    => array(),
			'settings' => array(
				'general' => array( 'hook_name' ),
			),
			'defaults' => array( 'hook_name' => 'wpfw_custom_hook' ),
		),
		// Ratings: 1 to "max_rating" stars (radio buttons styled with CSS, no JavaScript).
		'rating'          => array(
			'label'    => __( 'Ratings', 'wp-form-wizard' ),
			'icon'     => 'dashicons-star-filled',
			'group'    => 'advanced',
			'rules'    => array( 'in' => true ),
			'settings' => array(
				'general'    => array( 'label', 'max_rating', 'help_text', 'css_class' ),
				'validation' => array( 'required', 'validation_message' ),
			),
			'defaults' => array( 'max_rating' => 5 ),
		),
		// Range Slider: <input type="range">. The ONLY input with min / max / step attributes (owner allowed this
		// exception to "no validation attributes" on 2026-12-15: a slider needs them to draw its scale).
		// The server still checks the value: rule "range" (wpfw_validate_rule()). A slider always sends a
		// value, so it has no "Required" switch.
		'range_slider'    => array(
			'label'    => __( 'Range Slider', 'wp-form-wizard' ),
			'icon'     => 'dashicons-leftright',
			'group'    => 'advanced',
			'rules'    => array( 'range' => true ),
			'settings' => array(
				'general'    => array( 'label', 'min', 'max', 'step', 'default_value', 'help_text', 'css_class' ),
				'validation' => array( 'validation_message' ),
			),
			'defaults' => array(
				'rules'         => array(
					'min' => 0,
					'max' => 100,
				),
				'step'          => 1,
				'default_value' => '50',
			),
		),
		// Net Promoter Score: "How likely are you to recommend us?" 0 to 10.
		'nps'             => array(
			'label'    => __( 'Net Promoter Score', 'wp-form-wizard' ),
			'icon'     => 'dashicons-chart-bar',
			'group'    => 'advanced',
			'rules'    => array( 'in' => true ),
			'settings' => array(
				'general'    => array( 'label', 'nps_low_label', 'nps_high_label', 'help_text', 'css_class' ),
				'validation' => array( 'required', 'validation_message' ),
			),
			'defaults' => array(
				'label'          => __( 'How likely are you to recommend us to a friend?', 'wp-form-wizard' ),
				'nps_low_label'  => __( 'Not at all likely', 'wp-form-wizard' ),
				'nps_high_label' => __( 'Extremely likely', 'wp-form-wizard' ),
			),
		),
		// Color Picker: a text box for a hex colour (#1e90ff) with the browser's colour picker next to it.
		'color'           => array(
			'label'      => __( 'Color Picker', 'wp-form-wizard' ),
			'icon'       => 'dashicons-art',
			'group'      => 'advanced',
			'input_type' => 'text',
			'rules'      => array( 'color' => true ),
			'settings'   => array(
				'general'    => array( 'label', 'placeholder', 'default_value', 'help_text', 'css_class' ),
				'validation' => array( 'required', 'validation_message' ),
			),
			'defaults'   => array( 'placeholder' => '#RRGGBB' ),
		),
	);

	$types = apply_filters( 'wpfw_field_types', $types );
	unset( $types['container'] ); // Reserved.

	return $types;
}

/**
 * Field types shown greyed out in the editor palette with a "Coming soon" badge (like Fluent Forms
 * shows its Pro fields). They can't be added yet. Remove an entry here once the type is built.
 *
 * Not listed on purpose: reCAPTCHA / Turnstile. They protect every form at once and are switched on
 * in Global Settings > Security Settings, so they don't need a field.
 *
 * @return array key => array( label, icon, group )
 */
function wpfw_coming_soon_field_types() {
	$types = array(
		'checkable_grid' => array( __( 'Checkable Grid', 'wp-form-wizard' ), 'dashicons-grid-view' ),
		'chained_select' => array( __( 'Chained Select', 'wp-form-wizard' ), 'dashicons-networking' ),
		'repeat_field'   => array( __( 'Repeat Field', 'wp-form-wizard' ), 'dashicons-controls-repeat' ),
		'post_select'    => array( __( 'Post/CPT Selection', 'wp-form-wizard' ), 'dashicons-admin-post' ),
		'quiz_score'     => array( __( 'Quiz Score', 'wp-form-wizard' ), 'dashicons-awards' ),
		'dynamic_field'  => array( __( 'Dynamic Field', 'wp-form-wizard' ), 'dashicons-update' ),
		'rich_text'      => array( __( 'Rich Text Input', 'wp-form-wizard' ), 'dashicons-editor-kitchensink' ),
	);

	$list = array();
	foreach ( $types as $key => $type ) {
		$list[ $key ] = array(
			'label' => $type[0],
			'icon'  => $type[1],
			'group' => 'advanced',
		);
	}

	return apply_filters( 'wpfw_coming_soon_field_types', $list );
}

/**
 * Tabs of the field settings popup, in order.
 *   always_show  Show the tab even when a field type has no settings in it.
 *
 * @return array key => array( label, always_show )
 */
function wpfw_field_setting_tabs() {
	return apply_filters(
		'wpfw_field_setting_tabs',
		array(
			'general'    => array( 'label' => __( 'General', 'wp-form-wizard' ) ),
			'validation' => array( 'label' => __( 'Validation', 'wp-form-wizard' ) ),
			'advanced'   => array(
				'label'       => __( 'Advanced', 'wp-form-wizard' ),
				'always_show' => true,
			),
		)
	);
}

/**
 * Settings of a field type grouped per tab: array( tab => array( setting keys ) ).
 *
 * @param array $type_def Field type definition (from wpfw_field_types()).
 * @return array
 */
function wpfw_field_type_setting_groups( $type_def ) {
	$settings = isset( $type_def['settings'] ) ? (array) $type_def['settings'] : array();

	// Plain list (older style / custom types): everything goes in "general".
	if ( $settings && array_keys( $settings ) === range( 0, count( $settings ) - 1 ) ) {
		$settings = array( 'general' => $settings );
	}

	$groups = array();
	foreach ( $settings as $tab => $keys ) {
		$groups[ $tab ] = array_values( array_filter( (array) $keys ) );
	}

	// Every field type gets Conditional Logic in its Advanced tab, unless it opts out.
	if ( ! isset( $type_def['conditional_logic'] ) || false !== $type_def['conditional_logic'] ) {
		$advanced = isset( $groups['advanced'] ) ? $groups['advanced'] : array();
		if ( ! in_array( 'conditional_logic', $advanced, true ) ) {
			$advanced[] = 'conditional_logic';
		}
		$groups['advanced'] = $advanced;
	}

	return $groups;
}

/**
 * All setting keys of a field type (all tabs together).
 *
 * @param array $type_def Field type definition.
 * @return array
 */
function wpfw_field_type_setting_keys( $type_def ) {
	$keys = array();
	foreach ( wpfw_field_type_setting_groups( $type_def ) as $group ) {
		$keys = array_merge( $keys, $group );
	}
	return array_values( array_unique( $keys ) );
}

/**
 * Starting options for a new Dropdown / Radio / Checkboxes field.
 *
 * @return array
 */
function wpfw_default_field_options() {
	$options = array();
	for ( $i = 1; $i <= 3; $i++ ) {
		$options[] = array(
			/* translators: %d: option number */
			'label' => sprintf( __( 'Option %d', 'wp-form-wizard' ), $i ),
			'value' => 'option_' . $i,
		);
	}
	return $options;
}

/**
 * Is this field type an input (has a name, is submitted)? Custom HTML is not.
 *
 * @param string $type Field type.
 * @return bool
 */
function wpfw_is_input_type( $type ) {
	$types = wpfw_field_types();
	return ! ( isset( $types[ $type ]['input'] ) && false === $types[ $type ]['input'] );
}

/**
 * Does this field type submit an array of values (checkboxes, files)?
 *
 * @param string $type Field type.
 * @return bool
 */
function wpfw_is_multiple_type( $type ) {
	$types = wpfw_field_types();
	return ! empty( $types[ $type ]['multiple'] );
}

/**
 * Is this an "I agree" field (Terms & Conditions, GDPR Agreement): one checkbox with a text?
 *
 * @param string $type Field type.
 * @return bool
 */
function wpfw_is_agreement_type( $type ) {
	$types = wpfw_field_types();
	return ! empty( $types[ $type ]['agreement'] );
}

/**
 * Is a field required? Its own "Required" switch, or always for its type (GDPR Agreement).
 *
 * @param array $field Field definition.
 * @return bool
 */
function wpfw_is_field_required( $field ) {
	$type_rules = wpfw_get_field_type_rules( isset( $field['type'] ) ? $field['type'] : '' );
	return ! empty( $field['rules']['required'] ) || ! empty( $type_rules['required'] );
}

/**
 * Number of stars of a Ratings field (2 to 10, default 5).
 *
 * @param array $field Field definition.
 * @return int
 */
function wpfw_rating_max( $field ) {
	$max = isset( $field['max_rating'] ) ? (int) $field['max_rating'] : 5;
	return min( 10, max( 2, $max ) );
}

/**
 * Scale of a Range Slider: Minimum / Maximum Value (default 0 / 100), Step (default 1) and the start value
 * (Default Value if it is on the scale, else the middle, rounded to a step).
 *
 * @param array $field Field definition.
 * @return array( 'min' => float, 'max' => float, 'step' => float, 'value' => float )
 */
function wpfw_range_settings( $field ) {
	$min  = isset( $field['rules']['min'] ) && is_numeric( $field['rules']['min'] ) ? (float) $field['rules']['min'] : 0.0;
	$max  = isset( $field['rules']['max'] ) && is_numeric( $field['rules']['max'] ) ? (float) $field['rules']['max'] : 100.0;
	$step = isset( $field['step'] ) && is_numeric( $field['step'] ) && $field['step'] > 0 ? (float) $field['step'] : 1.0;

	if ( $max <= $min ) {
		$max = $min + 100; // Broken scale (not possible after saving in the editor): keep the slider usable.
	}

	$value = isset( $field['default_value'] ) && is_numeric( $field['default_value'] ) ? (float) $field['default_value'] : null;
	if ( null === $value || $value < $min || $value > $max ) {
		$value = $min + round( ( $max - $min ) / 2 / $step ) * $step;
	}

	return compact( 'min', 'max', 'step', 'value' );
}

/**
 * Is a number on a Range Slider's scale: between min and max, and a whole number of steps from min?
 *
 * @param mixed $value Submitted value.
 * @param array $field Field definition.
 * @return bool
 */
function wpfw_is_valid_range_value( $value, $field ) {
	if ( ! is_numeric( $value ) ) {
		return false;
	}

	$range = wpfw_range_settings( $field );
	$value = (float) $value;
	$steps = ( $value - $range['min'] ) / $range['step'];

	return $value >= $range['min'] && $value <= $range['max'] && abs( $steps - round( $steps ) ) < 1e-6;
}

/**
 * A number without a useless ".0" (50.0 => "50", 0.5 => "0.5"), for HTML attributes and messages.
 *
 * @param float $number Number.
 * @return string
 */
function wpfw_number_string( $number ) {
	return rtrim( rtrim( number_format( (float) $number, 6, '.', '' ), '0' ), '.' );
}

/**
 * The values a choice field accepts, with the text shown for each in entries, emails and CSV.
 * Used by the "in" validation rule (wpfw_validate_rule()) and wpfw_format_entry_value().
 *
 *   Dropdown / Radio / Checkboxes  the field's options
 *   Terms / GDPR                   "accepted" => "Accepted"
 *   Ratings                        1..N => "4 / 5"
 *   Net Promoter Score             0..10
 *
 * @param array $field Field definition.
 * @return array value => label (values as strings)
 */
function wpfw_field_choice_labels( $field ) {
	$type   = isset( $field['type'] ) ? $field['type'] : '';
	$labels = array();

	if ( wpfw_is_agreement_type( $type ) ) {
		$labels['accepted'] = __( 'Accepted', 'wp-form-wizard' );
	} elseif ( 'rating' === $type ) {
		$max = wpfw_rating_max( $field );
		for ( $i = 1; $i <= $max; $i++ ) {
			/* translators: 1: chosen rating, 2: number of stars. Example: "4 / 5" */
			$labels[ (string) $i ] = sprintf( __( '%1$d / %2$d', 'wp-form-wizard' ), $i, $max );
		}
	} elseif ( 'nps' === $type ) {
		for ( $i = 0; $i <= 10; $i++ ) {
			$labels[ (string) $i ] = (string) $i;
		}
	} elseif ( ! empty( $field['options'] ) && is_array( $field['options'] ) ) {
		foreach ( $field['options'] as $option ) {
			if ( isset( $option['value'] ) ) {
				$labels[ (string) $option['value'] ] = isset( $option['label'] ) ? (string) $option['label'] : (string) $option['value'];
			}
		}
	}

	return apply_filters( 'wpfw_field_choice_labels', $labels, $field );
}

/**
 * Setting controls for the editor sidebar.
 *
 *   type     text | textarea | number | toggle | key (field name) | options | extensions | html | regex | hook |
 *            wysiwyg (WordPress' visual editor in the popup: bold, italic, links; saved with wp_kses_post()) |
 *            conditions (Conditional Logic rules, includes/conditions.php) |
 *            select (dropdown of 'options' => value => label; any other value is not stored, so the first option /
 *            the reader's default applies)
 *   path     Where the value lives in the field array, dot notation ("rules.required").
 *   first_only  Shown and kept only on the first top-level element of its type (Form Step's progress setting):
 *            wpfw_keep_first_only_settings(). Top-level paths only (no dots).
 *   label    Control label.
 *   help     Optional help text under the control.
 *   show_if  Optional path; control is shown only when that value is truthy.
 *   min      (number) Minimum allowed value.
 *   max      (number) Maximum allowed value.
 *   integer  (number) Whole numbers only.
 *
 * @return array
 */
function wpfw_field_setting_controls() {
	$controls = array(
		'label'            => array(
			'type'  => 'text',
			'path'  => 'label',
			'label' => __( 'Label', 'wp-form-wizard' ),
		),
		// Advanced tab of every field type (see wpfw_field_type_setting_groups()).
		'conditional_logic' => array(
			'type'  => 'conditions',
			'path'  => 'conditional_logic',
			'label' => __( 'Enable Conditional Logic', 'wp-form-wizard' ),
			'help'  => __( 'A hidden field is not checked, and its answer is not saved or emailed.', 'wp-form-wizard' ),
		),
		// Not shown by default (names are created automatically). Add 'name' to a tab of a field type to make it editable.
		'name'             => array(
			'type'  => 'key',
			'path'  => 'name',
			'label' => __( 'Field Name', 'wp-form-wizard' ),
			'help'  => __( 'Unique key used to save the value. Letters, numbers and underscores only. If you change it later, older entries will not show a value for this field.', 'wp-form-wizard' ),
		),
		'validation_message' => array(
			'type'  => 'text',
			'path'  => 'messages.default',
			'label' => __( 'Validation Message', 'wp-form-wizard' ),
			'help'  => __( 'Shown when this field is not valid. Leave empty to use the default messages from Global Settings > Validation Messages.', 'wp-form-wizard' ),
		),
		'regex'              => array(
			'type'  => 'regex',
			'path'  => 'rules.regex',
			'label' => __( 'Regex Pattern', 'wp-form-wizard' ),
			'help'  => __( 'The value must match this regular expression (without / delimiters). Example: ^[A-Z]{5}[0-9]{4}[A-Z]$. On Phone fields it replaces the built-in phone number check.', 'wp-form-wizard' ),
		),
		'placeholder'      => array(
			'type'  => 'text',
			'path'  => 'placeholder',
			'label' => __( 'Placeholder', 'wp-form-wizard' ),
		),
		'required'         => array(
			'type'  => 'toggle',
			'path'  => 'rules.required',
			'label' => __( 'Required', 'wp-form-wizard' ),
		),
		'required_message' => array(
			'type'    => 'text',
			'path'    => 'messages.required',
			'label'   => __( 'Required Error Message', 'wp-form-wizard' ),
			'help'    => __( 'Leave empty to use the default message.', 'wp-form-wizard' ),
			'show_if' => 'rules.required',
		),
		'min_length'       => array(
			'type'    => 'number',
			'path'    => 'rules.min_length',
			'label'   => __( 'Minimum Length', 'wp-form-wizard' ),
			'min'     => 0,
			'integer' => true,
		),
		'max_length'       => array(
			'type'    => 'number',
			'path'    => 'rules.max_length',
			'label'   => __( 'Maximum Length', 'wp-form-wizard' ),
			'min'     => 1,
			'integer' => true,
		),
		'min'              => array(
			'type'  => 'number',
			'path'  => 'rules.min',
			'label' => __( 'Minimum Value', 'wp-form-wizard' ),
		),
		'max'              => array(
			'type'  => 'number',
			'path'  => 'rules.max',
			'label' => __( 'Maximum Value', 'wp-form-wizard' ),
		),
		'rows'             => array(
			'type'    => 'number',
			'path'    => 'rows',
			'label'   => __( 'Rows', 'wp-form-wizard' ),
			'min'     => 1,
			'integer' => true,
		),
		'default_value'    => array(
			'type'  => 'text',
			'path'  => 'default_value',
			'label' => __( 'Default Value', 'wp-form-wizard' ),
		),
		'help_text'        => array(
			'type'  => 'textarea',
			'path'  => 'help_text',
			'label' => __( 'Help Text', 'wp-form-wizard' ),
			'help'  => __( 'Shown below the field.', 'wp-form-wizard' ),
		),
		'css_class'          => array(
			'type'  => 'text',
			'path'  => 'css_class',
			'label' => __( 'Container CSS Class', 'wp-form-wizard' ),
		),
		'options'            => array(
			'type'  => 'options',
			'path'  => 'options',
			'label' => __( 'Options', 'wp-form-wizard' ),
			'help'  => __( 'Leave Value empty to use the Label as the value. Drag to reorder.', 'wp-form-wizard' ),
		),
		'inline'             => array(
			'type'  => 'toggle',
			'path'  => 'inline',
			'label' => __( 'Show options in one line', 'wp-form-wizard' ),
		),
		'allowed_extensions' => array(
			'type'  => 'extensions',
			'path'  => 'allowed_extensions',
			'label' => __( 'Allowed File Types', 'wp-form-wizard' ),
			'help'  => __( 'File extensions separated by commas, e.g. jpg, png, pdf.', 'wp-form-wizard' ),
		),
		'max_file_size'      => array(
			'type'  => 'number',
			'path'  => 'max_file_size',
			'label' => __( 'Max File Size (MB)', 'wp-form-wizard' ),
			/* translators: %s: size limit, e.g. "8 MB" */
			'help'  => sprintf( __( 'Your server allows up to %s per file.', 'wp-form-wizard' ), size_format( wp_max_upload_size() ) ),
			'min'   => 0.01,
		),
		'max_files'          => array(
			'type'    => 'number',
			'path'    => 'max_files',
			'label'   => __( 'Max Number of Files', 'wp-form-wizard' ),
			'min'     => 1,
			'integer' => true,
		),
		'html_content'       => array(
			'type'  => 'html',
			'path'  => 'html_content',
			'label' => __( 'HTML Content', 'wp-form-wizard' ),
			'help'  => current_user_can( 'unfiltered_html' )
				? __( 'Shown as-is on the form.', 'wp-form-wizard' )
				: __( 'Unsafe tags (like script) are removed when saving.', 'wp-form-wizard' ),
		),
		'section_title'       => array(
			'type'  => 'text',
			'path'  => 'section_title',
			'label' => __( 'Title', 'wp-form-wizard' ),
		),
		'section_description' => array(
			'type'  => 'textarea',
			'path'  => 'section_description',
			'label' => __( 'Description', 'wp-form-wizard' ),
		),
		'shortcode'           => array(
			'type'  => 'text',
			'path'  => 'shortcode',
			'label' => __( 'Shortcode', 'wp-form-wizard' ),
			'help'  => __( 'Any shortcode, e.g. [gallery ids="1,2,3"]. Its output is shown here on the form.', 'wp-form-wizard' ),
		),
		'agreement_text'      => array(
			'type'  => 'wysiwyg',
			'path'  => 'agreement_text',
			'label' => __( 'Agreement Text', 'wp-form-wizard' ),
			'help'  => __( 'Shown next to the checkbox. To add a link, select some text and click the link button.', 'wp-form-wizard' ),
		),
		'hook_name'           => array(
			'type'  => 'hook',
			'path'  => 'hook_name',
			'label' => __( 'Hook Name', 'wp-form-wizard' ),
			'help'  => __( 'Runs do_action( hook name, $form_id, $field ) here, so a developer can print anything in this place. Letters, numbers, underscores and dashes only.', 'wp-form-wizard' ),
		),
		'max_rating'          => array(
			'type'    => 'number',
			'path'    => 'max_rating',
			'label'   => __( 'Number of Stars', 'wp-form-wizard' ),
			'min'     => 2,
			'max'     => 10,
			'integer' => true,
		),
		'step'                => array(
			'type'  => 'number',
			'path'  => 'step',
			'label' => __( 'Step', 'wp-form-wizard' ),
			'help'  => __( 'How much the value changes per move, e.g. 1, 5 or 0.5.', 'wp-form-wizard' ),
			'min'   => 0.0001,
		),
		// Form Step.
		'step_title'          => array(
			'type'  => 'text',
			'path'  => 'step_title',
			'label' => __( 'Step Title', 'wp-form-wizard' ),
			'help'  => __( 'Title of the step that starts here, e.g. "Your details". Shown with the step titles; empty = "Step 2", "Step 3"...', 'wp-form-wizard' ),
		),
		'step_next_text'      => array(
			'type'  => 'text',
			'path'  => 'step_next_text',
			'label' => __( 'Next Button Text', 'wp-form-wizard' ),
			'help'  => __( 'The button at the end of the step above, which opens this step.', 'wp-form-wizard' ),
		),
		'step_prev_text'      => array(
			'type'  => 'text',
			'path'  => 'step_prev_text',
			'label' => __( 'Previous Button Text', 'wp-form-wizard' ),
			'help'  => __( 'The button on this step that goes back to the step above.', 'wp-form-wizard' ),
		),
		// 'first_only': kept and shown only on the first element of its type (here: the first Form Step).
		'step_progress'       => array(
			'type'       => 'select',
			'path'       => 'step_progress',
			'label'      => __( 'Progress Indicator (whole form)', 'wp-form-wizard' ),
			'help'       => __( 'Shown above the form. Set on the first Form Step only.', 'wp-form-wizard' ),
			'options'    => array(
				'bar'    => __( 'Progress bar ("Step 2 of 4")', 'wp-form-wizard' ),
				'titles' => __( 'Step titles', 'wp-form-wizard' ),
				'none'   => __( 'None', 'wp-form-wizard' ),
			),
			'first_only' => true,
		),
		'step_first_title'    => array(
			'type'       => 'text',
			'path'       => 'step_first_title',
			'label'      => __( 'Title of Step 1', 'wp-form-wizard' ),
			'help'       => __( 'The fields above the first Form Step. Empty = "Step 1".', 'wp-form-wizard' ),
			'first_only' => true,
		),
		'nps_low_label'       => array(
			'type'  => 'text',
			'path'  => 'nps_low_label',
			'label' => __( 'Label for 0', 'wp-form-wizard' ),
		),
		'nps_high_label'      => array(
			'type'  => 'text',
			'path'  => 'nps_high_label',
			'label' => __( 'Label for 10', 'wp-form-wizard' ),
		),
	);

	return apply_filters( 'wpfw_field_setting_controls', $controls );
}

/**
 * Validation rules always applied for a field type.
 *
 * @param string $type Field type.
 * @return array
 */
function wpfw_get_field_type_rules( $type ) {
	$types = wpfw_field_types();
	return ( isset( $types[ $type ]['rules'] ) && is_array( $types[ $type ]['rules'] ) ) ? $types[ $type ]['rules'] : array();
}

/**
 * Is this element a container?
 *
 * @param mixed $element Element array.
 * @return bool
 */
function wpfw_is_container( $element ) {
	return is_array( $element ) && isset( $element['type'] ) && 'container' === $element['type'];
}

/**
 * Flat list of input fields from the form structure, in order.
 * Containers are opened up (their fields are kept); content-only elements like Custom HTML are left out.
 *
 * @param array $elements Form structure.
 * @return array
 */
function wpfw_get_input_fields( $elements ) {
	$fields = array();

	foreach ( (array) $elements as $element ) {
		if ( ! is_array( $element ) ) {
			continue;
		}

		if ( wpfw_is_container( $element ) ) {
			foreach ( (array) ( isset( $element['columns'] ) ? $element['columns'] : array() ) as $column ) {
				$column_fields = ( is_array( $column ) && isset( $column['fields'] ) ) ? $column['fields'] : array();
				$fields        = array_merge( $fields, wpfw_get_input_fields( $column_fields ) );
			}
		} elseif ( wpfw_is_input_type( isset( $element['type'] ) ? $element['type'] : '' ) ) {
			$fields[] = $element;
		}
	}

	return $fields;
}

/**
 * Validate + sanitize the form structure sent by the form editor.
 *
 * Errors are keyed by element path: "2" = 3rd top-level element, "2.1.0" = container 2 > column 1 > field 0.
 *
 * @param array $raw_elements Decoded JSON from the editor.
 * @return array( array $elements, array $errors ) Errors: path => array( setting key => message ).
 */
function wpfw_sanitize_form_fields( $raw_elements ) {
	$elements = array();
	$errors   = array();
	$names    = array(); // Field names used so far (lowercase), to keep them unique.

	foreach ( array_values( (array) $raw_elements ) as $index => $raw ) {
		$path    = (string) $index;
		$element = wpfw_is_container( $raw )
			? wpfw_sanitize_container( $raw, $path, $names, $errors )
			: wpfw_sanitize_input_field( $raw, $path, $names, $errors );

		if ( null !== $element ) {
			$elements[] = $element;
		}
	}

	// Conditions must use fields that are on the form (known only now that every field is read).
	wpfw_check_conditional_logic_sources( $raw_elements, $elements, $errors );

	$elements = wpfw_keep_first_only_settings( $elements );
	wpfw_check_form_steps( $raw_elements, $errors );

	return array( $elements, $errors );
}

/**
 * Is this field type allowed only directly on the form (not inside a container)? E.g. Form Step.
 *
 * @param string $type Field type.
 * @return bool
 */
function wpfw_is_top_level_type( $type ) {
	$types = wpfw_field_types();
	return ! empty( $types[ $type ]['top_level'] );
}

/**
 * Settings marked 'first_only' (e.g. the progress indicator of a multi-step form) are kept only on the first
 * top-level element of their type, so the form has one value. They are removed from the others.
 *
 * @param array $elements Sanitized form structure.
 * @return array
 */
function wpfw_keep_first_only_settings( $elements ) {
	$controls = wpfw_field_setting_controls();
	$seen     = array();

	foreach ( $elements as $i => $element ) {
		$type = isset( $element['type'] ) ? $element['type'] : '';
		if ( wpfw_is_container( $element ) || '' === $type ) {
			continue;
		}

		if ( ! isset( $seen[ $type ] ) ) {
			$seen[ $type ] = true;
			continue;
		}

		foreach ( $controls as $control ) {
			if ( ! empty( $control['first_only'] ) && false === strpos( $control['path'], '.' ) ) {
				unset( $elements[ $i ][ $control['path'] ] );
			}
		}
	}

	return $elements;
}

/**
 * Form Steps must split the form into steps that each have something in them: not the first or last element,
 * and not two in a row. Errors are added to the Form Step that causes the empty step.
 *
 * @param array $raw_elements Raw structure (the error paths use the indexes the editor sent).
 * @param array $errors       Errors (by reference).
 */
function wpfw_check_form_steps( $raw_elements, &$errors ) {
	$raw_elements = array_values( (array) $raw_elements );
	$is_step      = function ( $element ) {
		return is_array( $element ) && isset( $element['type'] ) && 'form_step' === $element['type'];
	};

	$steps = array_filter( $raw_elements, $is_step );
	if ( ! $steps ) {
		return;
	}

	$last = count( $raw_elements ) - 1;
	foreach ( array_keys( $steps ) as $index ) {
		$message = '';
		if ( 0 === $index ) {
			$message = __( 'There are no fields before this Form Step, so step 1 would be empty. Move it below some fields, or delete it.', 'wp-form-wizard' );
		} elseif ( $last === $index ) {
			$message = __( 'There are no fields after this Form Step, so the last step would be empty. Add fields below it, or delete it.', 'wp-form-wizard' );
		} elseif ( $is_step( $raw_elements[ $index - 1 ] ) ) {
			$message = __( 'Two Form Steps in a row make an empty step. Add fields between them, or delete one.', 'wp-form-wizard' );
		}

		if ( '' !== $message && ! isset( $errors[ (string) $index ]['_element'] ) ) {
			$errors[ (string) $index ]['_element'] = $message;
		}
	}
}

/**
 * Sanitize a container and the fields in its columns.
 *
 * @param array  $raw    Raw container.
 * @param string $path   Element path.
 * @param array  $names  Used field names (by reference).
 * @param array  $errors Errors (by reference).
 * @return array|null
 */
function wpfw_sanitize_container( $raw, $path, &$names, &$errors ) {
	$columns = ( isset( $raw['columns'] ) && is_array( $raw['columns'] ) ) ? array_values( $raw['columns'] ) : array();
	$allowed = array_map( 'intval', wp_list_pluck( wpfw_container_types(), 'columns' ) );

	if ( ! in_array( count( $columns ), $allowed, true ) ) {
		$errors[ $path ] = array( '_element' => __( 'This container has an invalid number of columns. Please remove it.', 'wp-form-wizard' ) );
		return null;
	}

	$container = array( 'type' => 'container' );
	$controls  = wpfw_field_setting_controls();
	$own       = array();

	foreach ( wpfw_container_settings() as $key ) {
		if ( ! isset( $controls[ $key ] ) ) {
			continue;
		}
		$value = wpfw_sanitize_field_setting( wpfw_array_get( $raw, $controls[ $key ]['path'] ), $controls[ $key ] );
		if ( is_wp_error( $value ) ) {
			$own[ $key ] = $value->get_error_message();
		} elseif ( null !== $value ) {
			wpfw_array_set( $container, $controls[ $key ]['path'], $value );
		}
	}

	if ( $own ) {
		$errors[ $path ] = $own;
	}

	$width                = round( 100 / count( $columns ), 2 );
	$container['columns'] = array();

	foreach ( $columns as $c => $column ) {
		$raw_fields = ( is_array( $column ) && isset( $column['fields'] ) && is_array( $column['fields'] ) ) ? array_values( $column['fields'] ) : array();
		$fields     = array();

		foreach ( $raw_fields as $j => $raw_field ) {
			$child_path = $path . '.' . $c . '.' . $j;

			if ( wpfw_is_container( $raw_field ) ) {
				$errors[ $child_path ] = array( '_element' => __( 'A container cannot be placed inside another container.', 'wp-form-wizard' ) );
				continue;
			}

			// Top-level only types (Form Step) can't sit in a column.
			$child_type = ( is_array( $raw_field ) && isset( $raw_field['type'] ) && is_string( $raw_field['type'] ) ) ? sanitize_key( $raw_field['type'] ) : '';
			if ( wpfw_is_top_level_type( $child_type ) ) {
				$types                 = wpfw_field_types();
				$errors[ $child_path ] = array(
					/* translators: %s: field type, e.g. "Form Step" */
					'_element' => sprintf( __( '%s cannot be placed inside a container. Drag it out, directly onto the form.', 'wp-form-wizard' ), $types[ $child_type ]['label'] ),
				);
				continue;
			}

			$field = wpfw_sanitize_input_field( $raw_field, $child_path, $names, $errors );
			if ( null !== $field ) {
				$fields[] = $field;
			}
		}

		$container['columns'][] = array(
			'width'  => $width,
			'fields' => $fields,
		);
	}

	return apply_filters( 'wpfw_sanitize_container', $container, $raw );
}

/**
 * Sanitize one input field. Only settings listed for the field's type are kept; empty values are not stored.
 *
 * @param array  $raw    Raw field.
 * @param string $path   Element path.
 * @param array  $names  Used field names (by reference).
 * @param array  $errors Errors (by reference).
 * @return array|null
 */
function wpfw_sanitize_input_field( $raw, $path, &$names, &$errors ) {
	$types    = wpfw_field_types();
	$controls = wpfw_field_setting_controls();
	$type     = ( is_array( $raw ) && isset( $raw['type'] ) && is_string( $raw['type'] ) ) ? sanitize_key( $raw['type'] ) : '';

	if ( ! isset( $types[ $type ] ) ) {
		$errors[ $path ] = array( '_element' => __( 'This field type is no longer available. Please delete this field.', 'wp-form-wizard' ) );
		return null;
	}

	$field        = array( 'type' => $type );
	$field_errors = array();
	$keys         = wpfw_field_type_setting_keys( $types[ $type ] );

	// Field name (input fields only): kept even though it isn't shown in the editor.
	if ( wpfw_is_input_type( $type ) ) {
		$field['name'] = ( isset( $raw['name'] ) && is_scalar( $raw['name'] ) ) ? trim( (string) $raw['name'] ) : '';
	}

	foreach ( $keys as $key ) {
		if ( 'name' === $key || ! isset( $controls[ $key ] ) ) {
			continue; // The name is handled above.
		}

		$value = wpfw_sanitize_field_setting( wpfw_array_get( $raw, $controls[ $key ]['path'] ), $controls[ $key ] );

		if ( is_wp_error( $value ) ) {
			$field_errors[ $key ] = $value->get_error_message();
		} elseif ( null !== $value ) {
			wpfw_array_set( $field, $controls[ $key ]['path'], $value );
		}
	}

	// Older fields stored their message as messages.required: carry it over to the Validation Message.
	if ( in_array( 'validation_message', $keys, true ) && empty( $field['messages']['default'] ) ) {
		$old = wpfw_array_get( $raw, 'messages.required' );
		if ( is_scalar( $old ) && '' !== trim( (string) $old ) ) {
			$field['messages']['default'] = sanitize_text_field( (string) $old );
		}
	}

	// Field name: required, safe format, unique in this form (input fields only).
	if ( wpfw_is_input_type( $type ) ) {
		$name = $field['name'];

		if ( '' === $name ) {
			$field_errors['name'] = __( 'Field name is required.', 'wp-form-wizard' );
		} elseif ( ! preg_match( '/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $name ) ) {
			$field_errors['name'] = __( 'Use only letters, numbers and underscores, starting with a letter (max 64 characters).', 'wp-form-wizard' );
		} elseif ( isset( $names[ strtolower( $name ) ] ) ) {
			$field_errors['name'] = __( 'This field name is already used by another field.', 'wp-form-wizard' );
		} else {
			$names[ strtolower( $name ) ] = true;
		}
	}

	// Ranges.
	$rules = isset( $field['rules'] ) ? $field['rules'] : array();
	if ( isset( $rules['min_length'], $rules['max_length'] ) && $rules['min_length'] > $rules['max_length'] ) {
		$field_errors['min_length'] = __( 'Minimum length cannot be greater than maximum length.', 'wp-form-wizard' );
	}
	if ( isset( $rules['min'], $rules['max'] ) && $rules['min'] > $rules['max'] ) {
		$field_errors['min'] = __( 'Minimum value cannot be greater than maximum value.', 'wp-form-wizard' );
	}

	// Range Slider: a real scale, and a Default Value on it.
	if ( 'range_slider' === $type ) {
		if ( isset( $rules['min'], $rules['max'] ) && $rules['min'] >= $rules['max'] && ! isset( $field_errors['min'] ) ) {
			$field_errors['max'] = __( 'Maximum value must be greater than minimum value.', 'wp-form-wizard' );
		} elseif ( isset( $field['default_value'] ) && ! isset( $field_errors['step'] ) && ! wpfw_is_valid_range_value( $field['default_value'], $field ) ) {
			$field_errors['default_value'] = __( 'The default value must be a number between the minimum and maximum value, on a step.', 'wp-form-wizard' );
		}
	}

	// File size can't be more than the server accepts.
	if ( isset( $field['max_file_size'] ) && $field['max_file_size'] * MB_IN_BYTES > wp_max_upload_size() ) {
		/* translators: %s: size limit, e.g. "8 MB" */
		$field_errors['max_file_size'] = sprintf( __( 'Your server allows up to %s per file.', 'wp-form-wizard' ), size_format( wp_max_upload_size() ) );
	}

	$field        = apply_filters( 'wpfw_sanitize_field', $field, $raw, $type );
	$field_errors = apply_filters( 'wpfw_field_errors', $field_errors, $field, $raw, $type );

	if ( $field_errors ) {
		$errors[ $path ] = $field_errors;
	}

	return $field;
}

/**
 * Sanitize one setting value according to its control.
 *
 * @param mixed $value   Raw value.
 * @param array $control Control definition.
 * @return mixed|null|WP_Error Sanitized value, null for "empty / don't store", or WP_Error.
 */
function wpfw_sanitize_field_setting( $value, $control ) {
	switch ( $control['type'] ) {
		case 'toggle':
			return ( true === $value || 1 === $value || '1' === $value || 'true' === $value ) ? true : null;

		case 'number':
			if ( null === $value || '' === $value ) {
				return null;
			}
			if ( ! is_numeric( $value ) ) {
				return new WP_Error( 'wpfw_invalid', __( 'Please enter a number.', 'wp-form-wizard' ) );
			}
			$number = $value + 0;
			if ( ! empty( $control['integer'] ) ) {
				if ( (float) $number !== (float) (int) $number ) {
					return new WP_Error( 'wpfw_invalid', __( 'Please enter a whole number.', 'wp-form-wizard' ) );
				}
				$number = (int) $number;
			}
			if ( isset( $control['min'] ) && $number < $control['min'] ) {
				/* translators: %s: minimum allowed value */
				return new WP_Error( 'wpfw_invalid', sprintf( __( 'Must be %s or more.', 'wp-form-wizard' ), $control['min'] ) );
			}
			if ( isset( $control['max'] ) && $number > $control['max'] ) {
				/* translators: %s: maximum allowed value */
				return new WP_Error( 'wpfw_invalid', sprintf( __( 'Must be %s or less.', 'wp-form-wizard' ), $control['max'] ) );
			}
			return $number;

		case 'textarea':
			$value = is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';
			return '' === $value ? null : $value;

		case 'options':
			return wpfw_sanitize_field_options( $value );

		case 'regex':
			$value = is_scalar( $value ) ? trim( str_replace( array( "\r", "\n" ), '', (string) $value ) ) : '';
			if ( '' === $value ) {
				return null;
			}
			if ( strlen( $value ) > 500 ) {
				return new WP_Error( 'wpfw_invalid', __( 'The pattern is too long (max 500 characters).', 'wp-form-wizard' ) );
			}
			if ( false === @preg_match( wpfw_regex_pattern( $value ), '' ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid patterns are expected here.
				return new WP_Error( 'wpfw_invalid', __( 'This is not a valid regular expression.', 'wp-form-wizard' ) );
			}
			return $value;

		case 'extensions':
			$list = preg_split( '/[\s,]+/', strtolower( is_scalar( $value ) ? (string) $value : '' ) );
			$list = array_values( array_unique( array_filter( preg_replace( '/[^a-z0-9]/', '', $list ) ) ) );
			if ( ! $list ) {
				return null; // Default list is used.
			}
			$not_allowed = array_diff( $list, wpfw_wp_allowed_extensions() );
			if ( $not_allowed ) {
				/* translators: %s: list of file extensions */
				return new WP_Error( 'wpfw_invalid', sprintf( __( 'WordPress does not allow these file types: %s', 'wp-form-wizard' ), implode( ', ', $not_allowed ) ) );
			}
			return implode( ', ', $list );

		case 'hook':
			$value = is_scalar( $value ) ? trim( (string) $value ) : '';
			if ( '' === $value ) {
				return null;
			}
			if ( ! preg_match( '/^[A-Za-z0-9_\-]{1,100}$/', $value ) ) {
				return new WP_Error( 'wpfw_invalid', __( 'Use only letters, numbers, underscores and dashes (max 100 characters).', 'wp-form-wizard' ) );
			}
			return $value;

		case 'wysiwyg':
			// Short formatted text (e.g. Terms & Conditions). Always limited to safe post HTML, for every user.
			$value = is_scalar( $value ) ? trim( wp_kses_post( (string) $value ) ) : '';
			return '' === $value ? null : $value;

		case 'html':
			$value = is_scalar( $value ) ? (string) $value : '';
			// Same rule as WordPress posts: only users with "unfiltered_html" may save any HTML.
			$value = current_user_can( 'unfiltered_html' ) ? $value : wp_kses_post( $value );
			return '' === trim( $value ) ? null : $value;

		case 'key':
			$value = is_scalar( $value ) ? trim( (string) $value ) : '';
			return '' === $value ? null : $value; // Format is validated by the caller.

		case 'conditions':
			return wpfw_sanitize_conditional_logic( $value );

		case 'select':
			// One of the control's options; anything else = not stored (the default is used).
			$value = is_scalar( $value ) ? (string) $value : '';
			return isset( $control['options'] ) && array_key_exists( $value, (array) $control['options'] ) ? $value : null;

		default:
			$value = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
			return '' === $value ? null : $value;
	}
}

/**
 * Full PCRE pattern for a "Regex Pattern" setting (entered without delimiters).
 * Bracket delimiters "( )" mean "/" and "#" in the pattern need no escaping.
 *
 * @param string $pattern Pattern without delimiters, e.g. ^[0-9]{6}$.
 * @return string
 */
function wpfw_regex_pattern( $pattern ) {
	return '(' . $pattern . ')u';
}

/**
 * Sanitize the options list of a Dropdown / Radio / Checkboxes field.
 * Empty rows are dropped; an empty value takes the label (and vice versa). Values must be unique.
 *
 * @param mixed $raw Raw options: array of array( label, value ).
 * @return array|WP_Error
 */
function wpfw_sanitize_field_options( $raw ) {
	$options = array();
	$seen    = array();

	foreach ( (array) $raw as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}

		$label = isset( $row['label'] ) && is_scalar( $row['label'] ) ? sanitize_text_field( (string) $row['label'] ) : '';
		$value = isset( $row['value'] ) && is_scalar( $row['value'] ) ? sanitize_text_field( (string) $row['value'] ) : '';

		if ( '' === $label && '' === $value ) {
			continue;
		}

		$value = '' === $value ? $label : $value;
		$label = '' === $label ? $value : $label;

		if ( isset( $seen[ $value ] ) ) {
			/* translators: %s: option value */
			return new WP_Error( 'wpfw_invalid', sprintf( __( 'The option value "%s" is used more than once.', 'wp-form-wizard' ), $value ) );
		}

		$seen[ $value ] = true;
		$options[]      = array(
			'label' => $label,
			'value' => $value,
		);
	}

	if ( ! $options ) {
		return new WP_Error( 'wpfw_invalid', __( 'Add at least one option.', 'wp-form-wizard' ) );
	}

	return $options;
}

/**
 * Read a nested array value with dot notation: wpfw_array_get( $field, 'rules.required' ).
 *
 * @param array  $array Array.
 * @param string $path  Dot path.
 * @return mixed|null
 */
function wpfw_array_get( $array, $path ) {
	foreach ( explode( '.', $path ) as $key ) {
		if ( ! is_array( $array ) || ! array_key_exists( $key, $array ) ) {
			return null;
		}
		$array = $array[ $key ];
	}
	return $array;
}

/**
 * Set a nested array value with dot notation.
 *
 * @param array  $array Array (by reference).
 * @param string $path  Dot path.
 * @param mixed  $value Value.
 */
function wpfw_array_set( &$array, $path, $value ) {
	$keys   = explode( '.', $path );
	$last   = array_pop( $keys );
	$target = &$array;

	foreach ( $keys as $key ) {
		if ( ! isset( $target[ $key ] ) || ! is_array( $target[ $key ] ) ) {
			$target[ $key ] = array();
		}
		$target = &$target[ $key ];
	}

	$target[ $last ] = $value;
}
