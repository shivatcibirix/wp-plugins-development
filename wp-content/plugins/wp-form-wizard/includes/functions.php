<?php
/**
 * General helper functions.
 *
 * Form "fields" column stores a JSON array. Each field looks like:
 *
 *   {
 *     "type": "text",                 // text | email | number | url | tel | textarea | select | radio | checkbox ...
 *     "name": "first_name",           // unique per form, used as input name: wpfw[first_name]
 *     "label": "First Name",
 *     "placeholder": "",
 *     "options": [ {"label": "Yes", "value": "yes"} ],   // select/radio/checkbox only
 *     "rules": { "required": true, "max_length": 50 },  // see includes/validation.php
 *     "messages": { "required": "Please enter your first name." } // optional custom error messages
 *   }
 *
 * Form "settings" column stores a JSON object, e.g.:
 *
 *   { "submit_text": "Submit", "submit_class": "", "confirmation_type": "message",
 *     "confirmation_message": "<strong>Thank you!</strong>", "after_submit": "reset_form", "redirect_page": 0,
 *     "redirect_url": "", "redirect_query": 0, "redirect_query_string": "", "redirect_message": "" }
 * All keys and defaults: wpfw_default_form_settings().
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Get a full table name. Example: wpfw_table( 'forms' ) => wp_wpfw_forms
 *
 * @param string $name forms | form_meta | entries | entry_details.
 * @return string
 */
function wpfw_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'wpfw_' . $name;
}

/**
 * Version string for a CSS/JS file: plugin version + file modification time.
 * Browsers load the new file as soon as it changes (no hard refresh needed).
 *
 * @param string $relative_path Path inside the plugin, e.g. 'assets/css/admin.css'.
 * @return string
 */
function wpfw_asset_version( $relative_path ) {
	$file = WPFW_PATH . $relative_path;
	return file_exists( $file ) ? WPFW_VERSION . '.' . filemtime( $file ) : WPFW_VERSION;
}

/**
 * Capability required to manage forms and entries.
 *
 * @return string
 */
function wpfw_capability() {
	return apply_filters( 'wpfw_capability', 'manage_options' );
}

/**
 * Get a single form row.
 *
 * @param int $form_id Form ID.
 * @return object|null
 */
function wpfw_get_form( $form_id ) {
	global $wpdb;

	$form_id = absint( $form_id );
	if ( ! $form_id ) {
		return null;
	}

	$table = wpfw_table( 'forms' );
	$form  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $form_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	return apply_filters( 'wpfw_get_form', $form, $form_id );
}

/**
 * Decode the form's fields JSON.
 *
 * @param object $form Form row.
 * @return array
 */
function wpfw_get_form_fields( $form ) {
	$fields = ( $form && ! empty( $form->fields ) ) ? json_decode( $form->fields, true ) : array();
	$fields = is_array( $fields ) ? $fields : array();

	return apply_filters( 'wpfw_form_fields', $fields, $form );
}

/**
 * Decode the form's settings JSON, merged with defaults.
 *
 * @param object $form Form row.
 * @return array
 */
function wpfw_get_form_settings( $form ) {
	$settings = ( $form && ! empty( $form->settings ) ) ? json_decode( $form->settings, true ) : array();
	$settings = wp_parse_args( is_array( $settings ) ? $settings : array(), wpfw_default_form_settings() );

	return apply_filters( 'wpfw_form_settings', $settings, $form );
}

/**
 * Default settings for a new form.
 *
 * @return array
 */
function wpfw_default_form_settings() {
	return array(
		'form_heading'         => '', // Shown above the form on the website (editor sidebar > Form Header).
		'form_content'         => '', // Text under the heading (plain text, line breaks kept).
		'submit_text'          => (string) wpfw_get_setting( 'default_submit_text' ), // Fixed default; each form changes it in its Submit Button settings.
		'submit_class'         => '', // Extra CSS classes for the submit button (Submit Button popup).
		// Form Settings > Confirmation Settings (admin/form-settings.php, used by includes/confirmation.php).
		'confirmation_type'     => 'message', // message (Same Page) | page (To a Page) | redirect (To a Custom URL).
		'confirmation_message'  => (string) wpfw_get_setting( 'default_confirmation_message' ), // HTML (visual editor).
		'after_submit'          => 'reset_form', // hide_form | reset_form. Reset = how forms worked before 2026-12-18.
		'redirect_page'         => 0, // Page ID for "To a Page".
		'redirect_url'          => '',
		'redirect_query'        => 0, // 1 = add redirect_query_string to the redirect address.
		'redirect_query_string' => '', // e.g. name={field:full_name}&email={field:email}
		'redirect_message'      => '', // HTML shown while redirecting.
		// Form Settings > Custom CSS/JS (printed with the form on the website; includes/frontend.php).
		'custom_css'            => '', // {form_id} is replaced with the form ID.
		'custom_js'             => '', // Runs when the form is ready: variables form, formId.
	);
}

/**
 * Default values of the global settings (Form Wizard > Global Settings, option "wpfw_settings").
 * A setting that was never saved uses its default here.
 *
 * @return array
 */
function wpfw_default_global_settings() {
	return apply_filters(
		'wpfw_default_global_settings',
		array(
			// Not on the Settings screen (removed by the owner on 2026-12-03); these values are fixed.
			// Developers can still change them with this filter. See wpfw_retired_settings().
			'entries_per_page'             => 20,
			'save_ip_address'              => 1,
			'save_user_agent'              => 1,
			'default_submit_text'          => __( 'Submit', 'wp-form-wizard' ),
			'default_confirmation_message' => __( 'Thank you! Your form has been submitted successfully.', 'wp-form-wizard' ),
			'delete_data_on_uninstall'     => 0,

			// SMTP (General Settings > SMTP Settings).
			'smtp_enabled'                 => 0,
			'smtp_from_email'              => '',
			'smtp_from_name'               => '',
			'smtp_host'                    => '',
			'smtp_encryption'              => 'tls',
			'smtp_port'                    => 587,
			'smtp_auth'                    => 1,
			'smtp_username'                => '',
			'smtp_password'                => '',

			// Validation messages (General Settings > Validation Messages), key = "message_{rule}".
			// Read them with wpfw_validation_message( $rule, $replace ) in includes/validation.php.
			// Placeholders such as {label} are replaced there; translators must keep them as they are.
			/* translators: Keep {label} as it is: it is replaced by the field label. */
			'message_required'             => __( '{label} is required.', 'wp-form-wizard' ),
			'message_email'                => __( 'Please enter a valid email address.', 'wp-form-wizard' ),
			'message_url'                  => __( 'Please enter a valid URL.', 'wp-form-wizard' ),
			/* translators: Keep {label} as it is: it is replaced by the field label. */
			'message_numeric'              => __( '{label} must be a number.', 'wp-form-wizard' ),
			'message_phone'                => __( 'Please enter a valid phone number.', 'wp-form-wizard' ),
			/* translators: Keep {label} and {limit} as they are: they are replaced by the field label and the minimum value. */
			'message_min'                  => __( '{label} must be at least {limit}.', 'wp-form-wizard' ),
			/* translators: Keep {label} and {limit} as they are: they are replaced by the field label and the maximum value. */
			'message_max'                  => __( '{label} must not be greater than {limit}.', 'wp-form-wizard' ),
			/* translators: Keep {label} and {limit} as they are: they are replaced by the field label and the minimum number of characters. */
			'message_min_length'           => __( '{label} must be at least {limit} characters.', 'wp-form-wizard' ),
			/* translators: Keep {label} and {limit} as they are: they are replaced by the field label and the maximum number of characters. */
			'message_max_length'           => __( '{label} must not exceed {limit} characters.', 'wp-form-wizard' ),
			/* translators: Keep {label} as it is: it is replaced by the field label. */
			'message_regex'                => __( '{label} is not in the correct format.', 'wp-form-wizard' ),
			/* translators: Keep {label} as it is: it is replaced by the field label. */
			'message_in'                   => __( 'Please select a valid option for {label}.', 'wp-form-wizard' ),
			/* translators: Keep {label} as it is: it is replaced by the field label. */
			'message_color'                => __( '{label} must be a colour code such as #1e90ff.', 'wp-form-wizard' ),
			/* translators: Keep {label}, {min} and {max} as they are: they are replaced by the field label and the slider's lowest and highest value. */
			'message_range'                => __( '{label} must be between {min} and {max}.', 'wp-form-wizard' ),
			/* translators: Keep {limit} as it is: it is replaced by the maximum number of files. */
			'message_file_count'           => __( 'Too many files. You can upload at most {limit}.', 'wp-form-wizard' ),
			/* translators: Keep {file} and {limit} as they are: they are replaced by the file name and the size limit (e.g. 5 MB). */
			'message_file_size'            => __( '{file} is too large. The maximum size is {limit}.', 'wp-form-wizard' ),
			/* translators: Keep {file} and {types} as they are: they are replaced by the file name and the allowed file types. */
			'message_file_type'            => __( '{file} is not an allowed file type. Allowed: {types}.', 'wp-form-wizard' ),

			// Security Settings.
			'honeypot_enabled'             => 1,
			'recaptcha_enabled'            => 0,
			'recaptcha_version'            => 'v2',
			'recaptcha_site_key'           => '',
			'recaptcha_secret_key'         => '',
			'recaptcha_score'              => '0.5',
			'turnstile_enabled'            => 0,
			'turnstile_site_key'           => '',
			'turnstile_secret_key'         => '',
			'turnstile_appearance'         => 'always', // always (Managed) | execute (Non-interactive) | interaction-only (Invisible).
			'turnstile_theme'              => 'auto',
		)
	);
}

/**
 * All global settings: saved values over the defaults.
 *
 * @return array
 */
function wpfw_get_settings() {
	$saved = get_option( 'wpfw_settings', array() );
	$saved = is_array( $saved ) ? $saved : array();

	// Secrets are stored encrypted (includes/encryption.php): return the real values.
	// A value that can't be decrypted (the key in wp-config.php changed) reads as empty.
	foreach ( $saved as $key => $value ) {
		if ( wpfw_is_encrypted( $value ) ) {
			$plain         = wpfw_decrypt( $value );
			$saved[ $key ] = false === $plain ? '' : $plain;
		}
	}

	return array_merge( wpfw_default_global_settings(), $saved );
}

/**
 * Get one global setting, e.g. wpfw_get_setting( 'entries_per_page' ).
 *
 * @param string $key     Setting key.
 * @param mixed  $default Fallback when the key is unknown (known keys fall back to their default).
 * @return mixed
 */
function wpfw_get_setting( $key, $default = null ) {
	$settings = wpfw_get_settings();
	return array_key_exists( $key, $settings ) ? $settings[ $key ] : $default;
}

/**
 * Visitor IP address. Uses REMOTE_ADDR only (proxy headers can be spoofed).
 * Sites behind a proxy/CDN can change this with the "wpfw_client_ip" filter.
 *
 * @return string
 */
function wpfw_get_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ip = filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';

	return apply_filters( 'wpfw_client_ip', $ip );
}

/**
 * Load a frontend template. A theme can override any template by copying it to
 * /your-theme/wp-form-wizard/{template}.
 *
 * Inside the template, data is available as $args.
 *
 * @param string $template File name, e.g. 'form.php'.
 * @param array  $args     Data passed to the template.
 */
function wpfw_get_template( $template, $args = array() ) {
	$file = locate_template( 'wp-form-wizard/' . $template );
	if ( ! $file ) {
		$file = WPFW_PATH . 'public/templates/' . $template;
	}

	$file = apply_filters( 'wpfw_template_path', $file, $template, $args );

	if ( file_exists( $file ) ) {
		include $file;
	}
}
