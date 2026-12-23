<?php
/**
 * Admin screen: Global Settings (Form Wizard > Global Settings).
 *
 * Settings are stored in one option, "wpfw_settings". Read them anywhere with wpfw_get_setting( 'key' )
 * (includes/functions.php, defaults in wpfw_default_global_settings()).
 *
 * Settings that used to be here (entries per page, privacy, new form texts, delete data on uninstall)
 * were removed by the owner on 2026-12-03; their values are now fixed, see wpfw_retired_settings().
 *
 * Layout (like Fluent Forms > Global Settings):
 *   - A sidebar menu on the left with groups (wpfw_settings_groups()), e.g. "General Settings" and
 *     "Security Settings". Each group lists its sections.
 *   - The right side shows ONE section: admin.php?page=wpfw-settings&section=smtp. Clicking a menu item
 *     loads the page again (no AJAX), like the other admin screens.
 *
 * How it works:
 *   - wpfw_settings_sections() describes every section and setting. The menu, the screen
 *     (admin/views/settings.php), the validation and the saving are all built from it.
 *   - "Save Settings" is a normal form POST (no AJAX) that saves only the section on screen.
 *     It is handled on admin_init by wpfw_handle_settings_save(). All checks happen here, on the server.
 *   - Valid: saved, redirect with "Settings saved.". Invalid: nothing is saved, the screen shows the
 *     errors with the values that were typed (kept for one minute in a transient; secrets are never kept).
 *
 * Add a setting from other code:
 *   add_filter( 'wpfw_settings_sections', function ( $sections ) {
 *       $sections['entries']['fields']['my_key'] = array( 'type' => 'toggle', 'label' => __( 'My option', 'my-td' ) );
 *       return $sections;
 *   } );
 *   add_filter( 'wpfw_default_global_settings', function ( $defaults ) { $defaults['my_key'] = 0; return $defaults; } );
 *
 * Add a whole section: add 'my_section' => array( 'group' => 'general', 'title' => ..., 'fields' => ... ).
 * A section without a known 'group' goes into the first group.
 *
 * Setting types:
 *   number   (min, max)                 Whole number. Shown as a text box; checked on the server.
 *   text     (required, max_length)
 *   textarea (required, max_length)
 *   email    (required)                 Must be a valid email address when filled in.
 *   url      (required)                 Empty or a full http(s):// address.
 *   select   (options => value => label)
 *   radio    (options => value => label) Same as select, shown as radio buttons in one row.
 *   password (max_length)               Secrets. Stored encrypted (includes/encryption.php), never printed back.
 *                                       Empty = keep the saved value; a "Remove the saved value" checkbox clears it.
 *   toggle                              0 / 1.
 *   editor   (required, max_length, rows) WordPress' visual editor (wp_editor()). Saved with wp_kses_post().
 *   page                                A published page (dropdown). Saved as the page ID; 0 = none, also when
 *                                       the page no longer exists (check it in the section's 'validate').
 *   code     (language => css | js, max_length, rows, placeholder) Custom CSS / JavaScript, stored as typed.
 *                                       Shown in WordPress' code editor where it is loaded (wp_enqueue_code_editor()).
 *                                       Only users with the "unfiltered_html" capability may change it (others see it
 *                                       read-only and the saved value is kept). <style> / <script> tags are refused.
 *   key_value (key_label, value_label, key_placeholder, value_placeholder, required, max_rows, key_max_length,
 *             max_length, key_pattern + key_pattern_message, unique_keys) Rows of key + value, e.g. HTTP headers.
 *                                       Saved as a list of array( 'key', 'value' ); empty rows are dropped
 *                                       (wpfw_sanitize_key_value_rows()). "Add row" / remove buttons need JavaScript;
 *                                       without it, two empty rows are always there to fill in.
 *                                       'tag_target' => true lets tag buttons insert into the value boxes.
 *
 * Extra keys for any setting:
 *   width    full (default) | half | third: share of the row. Settings next to each other in the list sit side
 *            by side until a row is full (a 12-column grid, see "Settings screen" in admin.css). Smaller
 *            screens: thirds become halves, and everything is full width on phones.
 *   help     Text under the control.
 *   rows     Height of a textarea (default 3) or editor (default 8).
 *   style    (radio) 'boxed': each option in a bordered box, like Fluent Forms' radio buttons.
 *   tags     array( '{tag}' => description ): tag buttons under the control that insert a tag at the cursor
 *            (also into a visual editor). Give other boxes 'tag_target' => true to let the buttons insert there.
 *            tags_help: the text above the buttons (default: about emails).
 *   unreadable (password) true: show "the saved value can no longer be read". Default: checks the global
 *            settings (wpfw_secret_unreadable()); secrets stored elsewhere (a webhook's) pass their own answer.
 *   tooltip  Text in an "i" icon next to the label (like Fluent Forms).
 *   show_if  array( 'other_key' => 'value' ): shown only while that setting has that value. A list of values
 *            means "one of these"; several keys mean "all of them", e.g.
 *            array( 'confirmation_type' => array( 'page', 'redirect' ), 'redirect_query' => '1' ).
 *            Toggles count as '1' (on) / '0' (off). JavaScript only (admin.js); the server still saves it.
 *
 * Extra keys for a section: menu_title (shorter name in the sidebar), description, link (url, text) after the description,
 * note (bold line; a %s in it is replaced by note_link) with note_link (url, text).
 *
 * Checks that involve more than one setting: give the section a 'validate' callback,
 * function ( $clean, $errors ) { ...; return $errors; }.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Groups of the sidebar menu, in display order.
 *
 * @return array group key => array( title, icon ) icon = a dashicons class.
 */
function wpfw_settings_groups() {
	return apply_filters(
		'wpfw_settings_groups',
		array(
			'general'  => array(
				'title' => __( 'General Settings', 'wp-form-wizard' ),
				'icon'  => 'dashicons-admin-generic',
			),
			'security' => array(
				'title' => __( 'Security Settings', 'wp-form-wizard' ),
				'icon'  => 'dashicons-shield',
			),
		)
	);
}

/**
 * Sections and settings of the Settings screen. Inside a group, sections are shown in this order.
 *
 * @return array section key => array( group, title, description, validate, fields => array( key => definition ) )
 */
function wpfw_settings_sections() {
	return apply_filters(
		'wpfw_settings_sections',
		array(
			/* ---------- General Settings ---------- */
			'smtp'          => array(
				'group'       => 'general',
				'title'       => __( 'SMTP Settings', 'wp-form-wizard' ),
				'description' => __( 'Send the emails of WP Form Wizard (for example notifications) through an SMTP server, such as your email provider, instead of the web server\'s PHP mail. This makes delivery more reliable. Other WordPress emails are not changed.', 'wp-form-wizard' ),
				'validate'    => 'wpfw_validate_smtp_settings',
				'fields'      => array(
					'smtp_enabled'    => array(
						'type'  => 'toggle',
						'label' => __( 'Send this plugin\'s emails through SMTP', 'wp-form-wizard' ),
					),
					'smtp_from_email' => array(
						'type'  => 'email',
						'width' => 'half',
						'label' => __( 'From email', 'wp-form-wizard' ),
						'help'  => __( 'The address emails are sent from. Use an address of your SMTP account, or emails may be marked as spam. Leave empty to use the WordPress default.', 'wp-form-wizard' ),
					),
					'smtp_from_name'  => array(
						'type'       => 'text',
						'width'      => 'half',
						'label'      => __( 'From name', 'wp-form-wizard' ),
						'help'       => __( 'Leave empty to use the site title.', 'wp-form-wizard' ),
						'max_length' => 100,
					),
					'smtp_host'       => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'SMTP host', 'wp-form-wizard' ),
						'help'       => __( 'For example smtp.gmail.com or smtp.office365.com.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'smtp_encryption' => array(
						'type'    => 'select',
						'width'   => 'third',
						'label'   => __( 'Encryption', 'wp-form-wizard' ),
						'help'    => __( 'TLS is recommended. Usual ports: 587 for TLS, 465 for SSL, 25 for none.', 'wp-form-wizard' ),
						'options' => array(
							'tls'  => __( 'TLS', 'wp-form-wizard' ),
							'ssl'  => __( 'SSL', 'wp-form-wizard' ),
							'none' => __( 'None', 'wp-form-wizard' ),
						),
					),
					'smtp_port'       => array(
						'type'  => 'number',
						'width' => 'third',
						'label' => __( 'SMTP port', 'wp-form-wizard' ),
						'min'   => 1,
						'max'   => 65535,
					),
					'smtp_auth'       => array(
						'type'  => 'toggle',
						'label' => __( 'Use authentication', 'wp-form-wizard' ),
						'help'  => __( 'Most SMTP servers need a username and password.', 'wp-form-wizard' ),
					),
					'smtp_username'   => array(
						'type'       => 'text',
						'width'      => 'half',
						'label'      => __( 'Username', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'smtp_password'   => array(
						'type'       => 'password',
						'width'      => 'half',
						'label'      => __( 'Password', 'wp-form-wizard' ),
						'help'       => __( 'Saved encrypted in the WordPress database and never shown again. Leave empty to keep the saved password.', 'wp-form-wizard' ),
						'max_length' => 500,
					),
				),
			),

			// Default error messages of all forms. When a new rule or field type is added,
			// add its "message_{rule}" here and a default in wpfw_default_global_settings().
			'validation_messages' => array(
				'group'       => 'general',
				'title'       => __( 'Validation Messages', 'wp-form-wizard' ),
				'description' => __( 'Default error messages for all forms, shown under a field when the visitor\'s answer is not valid. A field\'s own "Validation Message" in the form editor replaces these. Leave a box empty to use the standard message.', 'wp-form-wizard' ),
				'note'        => __( 'Placeholders: {label} = the field label, {limit} = the limit set on the field, {file} = the file name, {types} = the allowed file types.', 'wp-form-wizard' ),
				'fields'      => array(
					'message_required'   => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'Required Field', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when a required field is left empty. {label} is replaced by the field label.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'message_email'      => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'Email', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when an Email field does not contain a valid email address.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'message_url'        => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'URL', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when a URL field does not contain a valid web address.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'message_numeric'    => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'Numeric', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when a Number field does not contain a number.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'message_phone'      => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'Phone', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when a Phone field does not contain a valid phone number.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'message_min'        => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'Minimum Value', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when a number is below the field\'s minimum. {limit} is replaced by the minimum.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'message_max'        => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'Maximum Value', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when a number is above the field\'s maximum. {limit} is replaced by the maximum.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'message_min_length' => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'Minimum Length', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when the answer is shorter than the field\'s Min Length. {limit} is replaced by the number of characters.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'message_max_length' => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'Maximum Length', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when the answer is longer than the field\'s Max Length. {limit} is replaced by the number of characters.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'message_regex'      => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'Regex Pattern', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when the answer does not match the field\'s Regex Pattern.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'message_in'         => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'Invalid Option', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when a Dropdown, Radio, Checkbox, Ratings or Net Promoter Score answer is not one of the field\'s choices.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'message_color'      => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'Color Picker', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when a Color Picker answer is not a colour code such as #1e90ff.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'message_range'      => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'Range Slider', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when a Range Slider value is not on the slider. {min} and {max} are replaced by its lowest and highest value.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'message_file_count' => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'File Upload: Too Many Files', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when more files are chosen than the field allows. {limit} is replaced by the maximum number of files.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'message_file_size'  => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'File Upload: File Too Large', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when a file is larger than the field allows. {file} is replaced by the file name, {limit} by the size limit (e.g. 5 MB).', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'message_file_type'  => array(
						'type'       => 'text',
						'width'      => 'third',
						'label'      => __( 'File Upload: File Type Not Allowed', 'wp-form-wizard' ),
						'tooltip'    => __( 'Shown when a file type is not allowed. {file} is replaced by the file name, {types} by the allowed types.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
				),
			),

			/* ---------- Security Settings ---------- */
			'honeypot'      => array(
				'group'       => 'security',
				'title'       => __( 'Honeypot Field', 'wp-form-wizard' ),
				'description' => __( 'A hidden field added to every form. Visitors don\'t see it, but spam bots fill it in, and such submissions are rejected. It needs no setup and doesn\'t bother visitors.', 'wp-form-wizard' ),
				'fields'      => array(
					'honeypot_enabled' => array(
						'type'  => 'toggle',
						'label' => __( 'Enable the honeypot field', 'wp-form-wizard' ),
					),
				),
			),
			'recaptcha'     => array(
				'group'       => 'security',
				'title'       => __( 'Google reCAPTCHA Settings', 'wp-form-wizard' ),
				'menu_title'  => __( 'reCAPTCHA Settings', 'wp-form-wizard' ),
				'description' => __( 'reCAPTCHA is a free Google service that protects your website from spam and abuse. When it is switched on below, it protects every form.', 'wp-form-wizard' ),
				'link'        => array(
					'url'  => 'https://developers.google.com/recaptcha',
					'text' => __( 'Read more about reCAPTCHA.', 'wp-form-wizard' ),
				),
				/* translators: %s: link "Google reCAPTCHA admin console" */
				'note'        => __( 'Please generate the Site Key and Secret Key in the %s.', 'wp-form-wizard' ),
				'note_link'   => array(
					'url'  => 'https://www.google.com/recaptcha/admin',
					'text' => __( 'Google reCAPTCHA admin console', 'wp-form-wizard' ),
				),
				'validate'    => 'wpfw_validate_recaptcha_settings',
				'fields'      => array(
					'recaptcha_version'    => array(
						'type'    => 'radio',
						'label'   => __( 'reCAPTCHA Version', 'wp-form-wizard' ),
						'tooltip' => __( 'Version 2 shows the "I\'m not a robot" checkbox. Version 3 is invisible and gives each submission a score. Keys only work with the version they were created for.', 'wp-form-wizard' ),
						'options' => array(
							'v2' => __( 'Version 2 (Visible reCAPTCHA)', 'wp-form-wizard' ),
							'v3' => __( 'Version 3 (Invisible reCAPTCHA)', 'wp-form-wizard' ),
						),
					),
					'recaptcha_site_key'   => array(
						'type'       => 'text',
						'width'      => 'half',
						'label'      => __( 'Site Key', 'wp-form-wizard' ),
						'tooltip'    => __( 'The public key from the Google reCAPTCHA admin console. It is used in the form on your website.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'recaptcha_secret_key' => array(
						'type'       => 'password',
						'width'      => 'half',
						'label'      => __( 'Secret Key', 'wp-form-wizard' ),
						'tooltip'    => __( 'The private key from the Google reCAPTCHA admin console. It is used on the server to check the visitor. Never shown again after saving; leave empty to keep the saved key.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'recaptcha_score'      => array(
						'type'    => 'select',
						'width'   => 'third',
						'label'   => __( 'Minimum Score', 'wp-form-wizard' ),
						'tooltip' => __( 'Version 3 rates each submission from 0.0 (bot) to 1.0 (human). Submissions below this score are rejected. 0.5 is a good start.', 'wp-form-wizard' ),
						'show_if' => array( 'recaptcha_version' => 'v3' ),
						'options' => array(
							'0.1' => '0.1',
							'0.2' => '0.2',
							'0.3' => '0.3',
							'0.4' => '0.4',
							'0.5' => '0.5',
							'0.6' => '0.6',
							'0.7' => '0.7',
							'0.8' => '0.8',
							'0.9' => '0.9',
						),
					),
					'recaptcha_enabled'    => array(
						'type'  => 'toggle',
						'label' => __( 'Use reCAPTCHA on all forms', 'wp-form-wizard' ),
						'help'  => __( 'Only one captcha can be on at a time: reCAPTCHA or Turnstile.', 'wp-form-wizard' ),
					),
				),
			),
			'turnstile'     => array(
				'group'       => 'security',
				'title'       => __( 'Cloudflare Turnstile Settings', 'wp-form-wizard' ),
				'menu_title'  => __( 'Turnstile Settings', 'wp-form-wizard' ),
				'description' => __( 'Turnstile is a free Cloudflare service that protects your website from spam and abuse. It is a privacy-friendly alternative to reCAPTCHA, and most visitors never have to solve a puzzle. When it is switched on below, it protects every form.', 'wp-form-wizard' ),
				'link'        => array(
					'url'  => 'https://developers.cloudflare.com/turnstile/',
					'text' => __( 'Read more about Turnstile.', 'wp-form-wizard' ),
				),
				/* translators: %s: link "Cloudflare dashboard" */
				'note'        => __( 'Please generate the Site Key and Secret Key in the %s, under "Turnstile".', 'wp-form-wizard' ),
				'note_link'   => array(
					'url'  => 'https://dash.cloudflare.com/',
					'text' => __( 'Cloudflare dashboard', 'wp-form-wizard' ),
				),
				'validate'    => 'wpfw_validate_turnstile_settings',
				'fields'      => array(
					'turnstile_site_key'   => array(
						'type'       => 'text',
						'width'      => 'half',
						'label'      => __( 'Site Key', 'wp-form-wizard' ),
						'tooltip'    => __( 'The public key from the Cloudflare dashboard (Turnstile > your site). It is used in the form on your website.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'turnstile_secret_key' => array(
						'type'       => 'password',
						'width'      => 'half',
						'label'      => __( 'Secret Key', 'wp-form-wizard' ),
						'tooltip'    => __( 'The private key from the Cloudflare dashboard. It is used on the server to check the visitor. Never shown again after saving; leave empty to keep the saved key.', 'wp-form-wizard' ),
						'max_length' => 255,
					),
					'turnstile_appearance' => array(
						'type'    => 'radio',
						'width'   => 'half',
						'label'   => __( 'Appearance Mode', 'wp-form-wizard' ),
						'tooltip' => __( 'When the Turnstile box is shown on the form. Managed: always shown. Non-interactive: shown only while the check runs. Invisible: shown only when the visitor has to click it. Choose the same mode as the widget in your Cloudflare dashboard.', 'wp-form-wizard' ),
						// Values are Turnstile's "appearance" option (same as Fluent Forms).
						'options' => array(
							'always'           => __( 'Managed', 'wp-form-wizard' ),
							'execute'          => __( 'Non-interactive', 'wp-form-wizard' ),
							'interaction-only' => __( 'Invisible', 'wp-form-wizard' ),
						),
					),
					'turnstile_theme'      => array(
						'type'    => 'radio',
						'width'   => 'half',
						'label'   => __( 'Theme', 'wp-form-wizard' ),
						'tooltip' => __( 'The look of the Turnstile box on your forms. Auto follows the visitor\'s light or dark mode.', 'wp-form-wizard' ),
						'options' => array(
							'auto'  => __( 'Auto', 'wp-form-wizard' ),
							'light' => __( 'Light', 'wp-form-wizard' ),
							'dark'  => __( 'Dark', 'wp-form-wizard' ),
						),
					),
					'turnstile_enabled'    => array(
						'type'  => 'toggle',
						'label' => __( 'Use Turnstile on all forms', 'wp-form-wizard' ),
						'help'  => __( 'Only one captcha can be on at a time: reCAPTCHA or Turnstile.', 'wp-form-wizard' ),
					),
				),
			),
		)
	);
}

/**
 * The sidebar menu: groups with the keys of their sections. Empty groups are left out.
 * Also used by a form's Form Settings screen, with its own groups (admin/form-settings.php).
 *
 * @param array      $sections Section definitions, e.g. wpfw_settings_sections().
 * @param array|null $groups   Menu groups (key => title, icon). Default: wpfw_settings_groups().
 * @return array group key => array( title, icon, sections => array( section key, ... ) )
 */
function wpfw_settings_menu( $sections, $groups = null ) {
	$menu = array();
	foreach ( ( null === $groups ? wpfw_settings_groups() : $groups ) as $group_key => $group ) {
		$group['sections']  = array();
		$menu[ $group_key ] = $group;
	}

	if ( ! $menu ) {
		return array();
	}

	reset( $menu );
	$fallback = key( $menu );

	foreach ( $sections as $section_key => $section ) {
		$group_key = ( isset( $section['group'] ) && isset( $menu[ $section['group'] ] ) ) ? $section['group'] : $fallback;

		$menu[ $group_key ]['sections'][] = $section_key;
	}

	foreach ( $menu as $group_key => $group ) {
		if ( ! $group['sections'] ) {
			unset( $menu[ $group_key ] );
		}
	}

	return $menu;
}

/**
 * The section to show: ?section=... when it exists, otherwise the first section of the menu.
 *
 * @param array $menu wpfw_settings_menu().
 * @return string Section key ('' when there are no sections at all).
 */
function wpfw_settings_current_section( $menu ) {
	$requested = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which section to show.
	$first     = '';

	foreach ( $menu as $group ) {
		foreach ( $group['sections'] as $section_key ) {
			if ( '' === $first ) {
				$first = $section_key;
			}
			if ( $section_key === $requested ) {
				return $section_key;
			}
		}
	}

	return $first;
}

/**
 * URL of one settings section.
 *
 * @param string $section_key Section key.
 * @param array  $args        Extra query args.
 * @return string
 */
function wpfw_settings_url( $section_key, $args = array() ) {
	return wpfw_admin_url( 'wpfw-settings', array_merge( array( 'section' => $section_key ), $args ) );
}

/**
 * A link that opens in a new tab, for section descriptions and notes.
 *
 * @param array $link array( 'url' => ..., 'text' => ... ).
 * @return string Escaped HTML.
 */
function wpfw_settings_new_tab_link( $link ) {
	return sprintf(
		'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s<span class="screen-reader-text"> %3$s</span></a>',
		esc_url( $link['url'] ),
		esc_html( $link['text'] ),
		esc_html__( '(opens in a new tab)', 'wp-form-wizard' )
	);
}

/**
 * Published pages for a "page" setting (e.g. Confirmation > To a Page): page ID => title, A-Z.
 *
 * @return array
 */
function wpfw_setting_page_options() {
	static $options = null; // Loaded once per request.

	if ( null === $options ) {
		$options = array();
		foreach ( get_pages( array( 'post_status' => 'publish', 'sort_column' => 'post_title' ) ) as $page ) {
			/* translators: %d: page ID */
			$options[ (int) $page->ID ] = '' !== $page->post_title ? $page->post_title : sprintf( __( '(no title) #%d', 'wp-form-wizard' ), $page->ID );
		}
	}

	return apply_filters( 'wpfw_setting_page_options', $options );
}

/**
 * Validate and sanitize the submitted values of a list of settings, by their type.
 * Shared by Global Settings and a form's Form Settings (admin/form-settings.php).
 *
 * @param array $fields Setting definitions: key => definition (type, label, required, max_length, min, max, options).
 * @param array $raw    Submitted values (unslashed), keyed by setting key.
 * @param array $clear  Password settings whose "Remove the saved value" box was ticked: key => 1.
 * @param array $stored Values saved before (password settings keep them when their box is left empty).
 * @return array( array $clean, array $errors ) $errors keyed by setting key.
 */
function wpfw_sanitize_setting_fields( $fields, $raw, $clear = array(), $stored = array() ) {
	$clean  = array();
	$errors = array();

	foreach ( $fields as $key => $def ) {
		// Rows of key + value (e.g. a webhook's headers): an array, not a string.
		if ( 'key_value' === $def['type'] ) {
			list( $clean[ $key ], $error ) = wpfw_sanitize_key_value_rows( isset( $raw[ $key ] ) ? $raw[ $key ] : array(), $def );
			if ( '' !== $error ) {
				$errors[ $key ] = $error;
			}
			continue;
		}

		$value = isset( $raw[ $key ] ) ? $raw[ $key ] : '';
		$value = is_array( $value ) ? '' : (string) $value;
		$label = $def['label'];

		switch ( $def['type'] ) {
			case 'toggle':
				$clean[ $key ] = '1' === $value ? 1 : 0; // Unchecked boxes are not sent at all.
				break;

			case 'number':
				$value = trim( $value );
				$min   = isset( $def['min'] ) ? (int) $def['min'] : PHP_INT_MIN;
				$max   = isset( $def['max'] ) ? (int) $def['max'] : PHP_INT_MAX;
				if ( ! preg_match( '/^-?\d+$/', $value ) || (int) $value < $min || (int) $value > $max ) {
					/* translators: 1: setting name, 2: minimum, 3: maximum */
					$errors[ $key ] = sprintf( __( '%1$s must be a whole number between %2$s and %3$s.', 'wp-form-wizard' ), $label, number_format_i18n( $min ), number_format_i18n( $max ) );
				}
				// Invalid: keep the typed text, so the screen shows it next to the error.
				$clean[ $key ] = isset( $errors[ $key ] ) ? sanitize_text_field( $value ) : (int) $value;
				break;

			case 'email':
				$value = trim( sanitize_text_field( $value ) );
				if ( ! empty( $def['required'] ) && '' === $value ) {
					/* translators: %s: setting name */
					$errors[ $key ] = sprintf( __( '%s is required.', 'wp-form-wizard' ), $label );
				} elseif ( '' !== $value && ! is_email( $value ) ) {
					/* translators: %s: setting name */
					$errors[ $key ] = sprintf( __( '%s must be a valid email address.', 'wp-form-wizard' ), $label );
				}
				$clean[ $key ] = isset( $errors[ $key ] ) ? $value : sanitize_email( $value );
				break;

			case 'select':
			case 'radio':
				$value   = trim( sanitize_text_field( $value ) );
				$options = isset( $def['options'] ) ? (array) $def['options'] : array();
				if ( ! array_key_exists( $value, $options ) ) {
					/* translators: %s: setting name */
					$errors[ $key ] = sprintf( __( 'Please choose a valid option for %s.', 'wp-form-wizard' ), $label );
				}
				$clean[ $key ] = $value;
				break;

			case 'password':
				// Not sanitize_text_field(): it would change passwords with characters like "<" or "%20".
				// Only control characters (line breaks etc.) are removed.
				$value = trim( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $value ) );
				if ( '' === $value ) {
					// Empty = keep the saved value as stored (encrypted), unless "Remove the saved value" was ticked.
					$value = ( empty( $clear[ $key ] ) && isset( $stored[ $key ] ) ) ? (string) $stored[ $key ] : '';
					// A saved value that can't be decrypted any more (key changed) is useless: treat it as empty,
					// so checks like "password required" ask for it again.
					if ( false === wpfw_decrypt( $value ) ) {
						$value = '';
					}
				} elseif ( ! empty( $def['max_length'] ) && mb_strlen( $value ) > (int) $def['max_length'] ) {
					/* translators: 1: setting name, 2: maximum characters */
					$errors[ $key ] = sprintf( __( '%1$s must not exceed %2$d characters.', 'wp-form-wizard' ), $label, (int) $def['max_length'] );
				}
				$clean[ $key ] = $value;
				break;

			case 'url':
				// Empty, or a full http(s) address.
				$value = trim( sanitize_text_field( $value ) );
				if ( ! empty( $def['required'] ) && '' === $value ) {
					/* translators: %s: setting name */
					$errors[ $key ] = sprintf( __( '%s is required.', 'wp-form-wizard' ), $label );
				} elseif ( '' !== $value && ( ! filter_var( $value, FILTER_VALIDATE_URL ) || ! preg_match( '#^https?://#i', $value ) ) ) {
					$errors[ $key ] = __( 'Please enter a valid URL starting with http:// or https://', 'wp-form-wizard' );
				}
				$clean[ $key ] = isset( $errors[ $key ] ) || '' === $value ? $value : esc_url_raw( $value );
				break;

			case 'editor':
				$value = trim( wp_kses_post( $value ) );
				if ( ! empty( $def['required'] ) && '' === trim( wp_strip_all_tags( $value ) ) ) {
					/* translators: %s: setting name */
					$errors[ $key ] = sprintf( __( '%s is required.', 'wp-form-wizard' ), $label );
				} elseif ( ! empty( $def['max_length'] ) && mb_strlen( $value ) > (int) $def['max_length'] ) {
					/* translators: 1: setting name, 2: maximum characters */
					$errors[ $key ] = sprintf( __( '%1$s must not exceed %2$d characters.', 'wp-form-wizard' ), $label, (int) $def['max_length'] );
				}
				$clean[ $key ] = $value;
				break;

			case 'code':
				// Custom CSS / JavaScript is printed on the website as code, so only users who may post unfiltered
				// HTML (administrators on a normal site) can change it, like WordPress' Custom HTML block and Fluent
				// Forms. Anyone else keeps the saved value, whatever was sent.
				if ( ! current_user_can( 'unfiltered_html' ) ) {
					$clean[ $key ] = isset( $stored[ $key ] ) ? (string) $stored[ $key ] : '';
					break;
				}
				$value = rtrim( str_replace( "\r\n", "\n", $value ) );
				if ( ! empty( $def['max_length'] ) && mb_strlen( $value ) > (int) $def['max_length'] ) {
					/* translators: 1: setting name, 2: maximum characters */
					$errors[ $key ] = sprintf( __( '%1$s must not exceed %2$d characters.', 'wp-form-wizard' ), $label, (int) $def['max_length'] );
				} elseif ( ! wpfw_is_safe_custom_code( $value, isset( $def['language'] ) ? $def['language'] : 'css' ) ) {
					$errors[ $key ] = 'js' === ( isset( $def['language'] ) ? $def['language'] : 'css' )
						? __( 'Leave out the <script> tags (and HTML comments): enter only the JavaScript code.', 'wp-form-wizard' )
						: __( 'Leave out the <style> tags and any other HTML: enter only the CSS code.', 'wp-form-wizard' );
				}
				$clean[ $key ] = $value;
				break;

			case 'page':
				// Not an error when the page is gone: the setting may be hidden (another option chosen).
				$page_id       = absint( $value );
				$clean[ $key ] = ( $page_id && isset( wpfw_setting_page_options()[ $page_id ] ) ) ? $page_id : 0;
				break;

			case 'textarea':
			case 'text':
				$value = 'textarea' === $def['type'] ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
				$value = trim( $value );
				if ( ! empty( $def['required'] ) && '' === $value ) {
					/* translators: %s: setting name */
					$errors[ $key ] = sprintf( __( '%s is required.', 'wp-form-wizard' ), $label );
				} elseif ( ! empty( $def['max_length'] ) && mb_strlen( $value ) > (int) $def['max_length'] ) {
					/* translators: 1: setting name, 2: maximum characters */
					$errors[ $key ] = sprintf( __( '%1$s must not exceed %2$d characters.', 'wp-form-wizard' ), $label, (int) $def['max_length'] );
				}
				$clean[ $key ] = $value;
				break;

			default:
				// Custom setting types: sanitize further with the caller's filter (e.g. wpfw_sanitize_global_settings).
				$clean[ $key ] = sanitize_text_field( $value );
				break;
		}
	}

	return array( $clean, $errors );
}

/**
 * Clean the rows of a "key_value" setting: array( array( 'key' => ..., 'value' => ... ), ... ).
 *
 * Rows with neither key nor value are dropped (the screen always prints a few empty rows). Line breaks and other
 * control characters are removed (the values may become HTTP headers). Definition options:
 *   required           At least one row.
 *   max_rows           Default 50.
 *   key_max_length     Default 100.  max_length  Most characters of a value, default 1000.
 *   key_pattern        Regex a key must match, with key_pattern_message as the error.
 *   unique_keys        Default true: a key may be used once (compared without upper / lower case).
 *
 * @param mixed $rows Submitted rows (unslashed).
 * @param array $def  Setting definition.
 * @return array( array $rows, string $error ) $error is '' when the rows are fine.
 */
function wpfw_sanitize_key_value_rows( $rows, $def ) {
	$label     = $def['label'];
	$max_rows  = isset( $def['max_rows'] ) ? (int) $def['max_rows'] : 50;
	$key_max   = isset( $def['key_max_length'] ) ? (int) $def['key_max_length'] : 100;
	$value_max = isset( $def['max_length'] ) ? (int) $def['max_length'] : 1000;
	$unique    = ! isset( $def['unique_keys'] ) || $def['unique_keys'];
	$clean     = array();
	$errors    = array();
	$seen      = array();

	$strip = function ( $text ) {
		return trim( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', wp_check_invalid_utf8( is_scalar( $text ) ? (string) $text : '' ) ) );
	};

	foreach ( is_array( $rows ) ? $rows : array() as $row ) {
		$row_key   = is_array( $row ) && isset( $row['key'] ) ? $strip( $row['key'] ) : '';
		$row_value = is_array( $row ) && isset( $row['value'] ) ? $strip( $row['value'] ) : '';

		if ( '' === $row_key && '' === $row_value ) {
			continue;
		}

		$clean[] = array(
			'key'   => $row_key,
			'value' => $row_value,
		);

		if ( '' === $row_key ) {
			/* translators: %s: setting name */
			$errors[] = sprintf( __( '%s: every row with a value needs a key.', 'wp-form-wizard' ), $label );
		} elseif ( mb_strlen( $row_key ) > $key_max ) {
			/* translators: 1: setting name, 2: maximum characters */
			$errors[] = sprintf( __( '%1$s: a key must not exceed %2$d characters.', 'wp-form-wizard' ), $label, $key_max );
		} elseif ( ! empty( $def['key_pattern'] ) && ! preg_match( $def['key_pattern'], $row_key ) ) {
			$errors[] = isset( $def['key_pattern_message'] ) ? sprintf( $def['key_pattern_message'], $row_key ) : $label;
		} elseif ( $unique && isset( $seen[ strtolower( $row_key ) ] ) ) {
			/* translators: 1: setting name, 2: the key */
			$errors[] = sprintf( __( '%1$s: the key "%2$s" is used more than once.', 'wp-form-wizard' ), $label, $row_key );
		}
		$seen[ strtolower( $row_key ) ] = true;

		if ( mb_strlen( $row_value ) > $value_max ) {
			/* translators: 1: setting name, 2: maximum characters */
			$errors[] = sprintf( __( '%1$s: a value must not exceed %2$d characters.', 'wp-form-wizard' ), $label, $value_max );
		}
	}

	if ( count( $clean ) > $max_rows ) {
		/* translators: 1: setting name, 2: maximum number of rows */
		$errors[] = sprintf( __( '%1$s: use at most %2$d rows.', 'wp-form-wizard' ), $label, $max_rows );
	} elseif ( ! empty( $def['required'] ) && ! $clean ) {
		/* translators: %s: setting name */
		$errors[] = sprintf( __( '%s: add at least one row.', 'wp-form-wizard' ), $label );
	}

	// One message is enough: the first problem found.
	return array( $clean, $errors ? reset( $errors ) : '' );
}

/**
 * Validate and sanitize submitted settings.
 *
 * @param array  $raw         Submitted values (unslashed), keyed by setting key.
 * @param string $section_key Only check the settings of this section ('' = all sections).
 * @param array  $clear       Password settings whose "Remove the saved value" box was ticked: key => 1.
 * @return array( array $clean, array $errors ) $errors keyed by setting key.
 */
function wpfw_sanitize_global_settings( $raw, $section_key = '', $clear = array() ) {
	$clean  = array();
	$errors = array();
	$stored = get_option( 'wpfw_settings', array() );
	$stored = is_array( $stored ) ? $stored : array();

	foreach ( wpfw_settings_sections() as $current_key => $section ) {
		if ( '' !== $section_key && $current_key !== $section_key ) {
			continue;
		}

		list( $section_clean, $section_errors ) = wpfw_sanitize_setting_fields( $section['fields'], $raw, $clear, $stored );

		$clean  = array_merge( $clean, $section_clean );
		$errors = array_merge( $errors, $section_errors );

		// Checks across settings of this section.
		if ( ! empty( $section['validate'] ) && is_callable( $section['validate'] ) ) {
			$errors = (array) call_user_func( $section['validate'], $clean, $errors );
		}
	}

	$errors = apply_filters( 'wpfw_settings_errors', $errors, $clean, $raw, $section_key );
	$clean  = apply_filters( 'wpfw_sanitize_global_settings', $clean, $raw, $section_key );

	return array( $clean, $errors );
}

/**
 * SMTP: when it is on, the host is required; with authentication also username and password.
 *
 * @param array $clean  Sanitized values of the section.
 * @param array $errors Errors so far.
 * @return array
 */
function wpfw_validate_smtp_settings( $clean, $errors ) {
	if ( empty( $clean['smtp_enabled'] ) ) {
		return $errors;
	}

	$required = array(
		'smtp_host' => __( 'Enter the SMTP host, or turn SMTP off.', 'wp-form-wizard' ),
	);
	if ( ! empty( $clean['smtp_auth'] ) ) {
		$required['smtp_username'] = __( 'Enter the username, or turn off "Use authentication".', 'wp-form-wizard' );
		$required['smtp_password'] = __( 'Enter the password, or turn off "Use authentication".', 'wp-form-wizard' );
	}

	foreach ( $required as $key => $message ) {
		if ( isset( $clean[ $key ] ) && '' === (string) $clean[ $key ] && ! isset( $errors[ $key ] ) ) {
			$errors[ $key ] = $message;
		}
	}

	return $errors;
}

/**
 * reCAPTCHA / Turnstile checks:
 *   - when it is on, the site key and secret key are required;
 *   - when it is off, the keys are both filled in or both empty;
 *   - only one captcha can be on at a time (the other one's saved setting is checked).
 *
 * @param array  $clean       Sanitized values of the section.
 * @param array  $errors      Errors so far.
 * @param string $prefix      Setting prefix of this captcha: "recaptcha" or "turnstile".
 * @param string $other       Setting prefix of the other captcha.
 * @param string $other_title Name of the other captcha, for the error message.
 * @return array
 */
function wpfw_validate_captcha_settings( $clean, $errors, $prefix, $other, $other_title ) {
	$enabled_key = $prefix . '_enabled';
	$site_key    = $prefix . '_site_key';
	$secret_key  = $prefix . '_secret_key';

	if ( ! isset( $clean[ $enabled_key ], $clean[ $site_key ], $clean[ $secret_key ] ) ) {
		return $errors;
	}

	$enabled    = ! empty( $clean[ $enabled_key ] );
	$has_site   = '' !== (string) $clean[ $site_key ];
	$has_secret = '' !== (string) $clean[ $secret_key ];

	if ( $enabled && wpfw_get_setting( $other . '_enabled' ) ) {
		/* translators: %s: name of the other captcha (reCAPTCHA or Turnstile) */
		$errors[ $enabled_key ] = sprintf( __( '%s is already on. Only one captcha can be used at a time: turn it off first.', 'wp-form-wizard' ), $other_title );
	}

	if ( ! $has_site && ( $enabled || $has_secret ) && ! isset( $errors[ $site_key ] ) ) {
		$errors[ $site_key ] = $enabled
			? __( 'Enter the site key, or turn this captcha off.', 'wp-form-wizard' )
			: __( 'Enter the site key too, or leave both keys empty.', 'wp-form-wizard' );
	}

	if ( ! $has_secret && ( $enabled || $has_site ) && ! isset( $errors[ $secret_key ] ) ) {
		$errors[ $secret_key ] = $enabled
			? __( 'Enter the secret key, or turn this captcha off.', 'wp-form-wizard' )
			: __( 'Enter the secret key too, or leave both keys empty.', 'wp-form-wizard' );
	}

	return $errors;
}

/**
 * reCAPTCHA settings checks.
 *
 * @param array $clean  Sanitized values of the section.
 * @param array $errors Errors so far.
 * @return array
 */
function wpfw_validate_recaptcha_settings( $clean, $errors ) {
	return wpfw_validate_captcha_settings( $clean, $errors, 'recaptcha', 'turnstile', __( 'Turnstile', 'wp-form-wizard' ) );
}

/**
 * Turnstile settings checks.
 *
 * @param array $clean  Sanitized values of the section.
 * @param array $errors Errors so far.
 * @return array
 */
function wpfw_validate_turnstile_settings( $clean, $errors ) {
	return wpfw_validate_captcha_settings( $clean, $errors, 'turnstile', 'recaptcha', __( 'reCAPTCHA', 'wp-form-wizard' ) );
}

/**
 * Transient key for the last invalid submission of the current user.
 *
 * @return string
 */
function wpfw_settings_errors_key() {
	return 'wpfw_settings_errors_' . get_current_user_id();
}

/**
 * Save one section of the Settings form (POST, before any output), then redirect back (Post/Redirect/Get).
 */
function wpfw_handle_settings_save() {
	// phpcs:disable WordPress.Security.NonceVerification -- Nonce is checked below.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

	if ( 'wpfw-settings' !== $page || empty( $_POST['wpfw_save_settings'] ) ) {
		return;
	}

	if ( ! current_user_can( wpfw_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wp-form-wizard' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'wpfw_save_settings' );

	$sections    = wpfw_settings_sections();
	$section_key = isset( $_POST['wpfw_section'] ) ? sanitize_key( wp_unslash( $_POST['wpfw_section'] ) ) : '';

	if ( ! isset( $sections[ $section_key ] ) ) {
		wp_die( esc_html__( 'This settings section does not exist.', 'wp-form-wizard' ), '', array( 'response' => 400 ) );
	}

	$raw   = isset( $_POST['wpfw_settings'] ) && is_array( $_POST['wpfw_settings'] ) ? wp_unslash( $_POST['wpfw_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized in wpfw_sanitize_global_settings().
	$clear = isset( $_POST['wpfw_settings_clear'] ) && is_array( $_POST['wpfw_settings_clear'] ) ? array_map( 'absint', wp_unslash( $_POST['wpfw_settings_clear'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by absint.
	// phpcs:enable

	list( $clean, $errors ) = wpfw_sanitize_global_settings( $raw, $section_key, $clear );

	if ( $errors ) {
		// Show the errors and the typed values on the next page load; save nothing.
		// Secrets are not kept in the transient: the screen never prints them anyway.
		foreach ( $sections[ $section_key ]['fields'] as $key => $def ) {
			if ( 'password' === $def['type'] ) {
				unset( $clean[ $key ] );
			}
		}

		set_transient(
			wpfw_settings_errors_key(),
			array(
				'section' => $section_key,
				'errors'  => $errors,
				'values'  => $clean,
			),
			MINUTE_IN_SECONDS
		);
		wp_safe_redirect( wpfw_settings_url( $section_key, array( 'wpfw_notice' => 'settings_error' ) ) );
		exit;
	}

	// Secrets ("password" type) are stored encrypted (includes/encryption.php). Kept values already are.
	foreach ( $sections[ $section_key ]['fields'] as $key => $def ) {
		if ( 'password' === $def['type'] && isset( $clean[ $key ] ) ) {
			$clean[ $key ] = wpfw_encrypt( $clean[ $key ] );
		}
	}

	// Keep the other sections and keys other code may have stored, update this section.
	$saved = get_option( 'wpfw_settings', array() );
	update_option( 'wpfw_settings', array_merge( is_array( $saved ) ? $saved : array(), $clean ) );

	do_action( 'wpfw_settings_saved', $clean, $section_key );

	wp_safe_redirect( wpfw_settings_url( $section_key, array( 'wpfw_notice' => 'settings_saved' ) ) );
	exit;
}
add_action( 'admin_init', 'wpfw_handle_settings_save' );

/**
 * Page callback: the Settings screen.
 */
function wpfw_render_settings_page() {
	$sections = wpfw_settings_sections();
	$menu     = wpfw_settings_menu( $sections );
	$current  = wpfw_settings_current_section( $menu );
	$values   = wpfw_get_settings();
	$errors   = array();
	$notice   = null;

	// After a failed save: show what was typed + the errors (only for this user, only once).
	$failed = get_transient( wpfw_settings_errors_key() );
	if ( $failed ) {
		delete_transient( wpfw_settings_errors_key() );
		if ( isset( $failed['section'] ) && $failed['section'] === $current ) {
			$values = array_merge( $values, (array) $failed['values'] );
			$errors = (array) $failed['errors'];
		}
	}

	$key = isset( $_GET['wpfw_notice'] ) ? sanitize_key( wp_unslash( $_GET['wpfw_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'settings_saved' === $key ) {
		$notice = array(
			'type'    => 'success',
			'message' => __( 'Settings saved.', 'wp-form-wizard' ),
		);
	} elseif ( 'settings_error' === $key && $errors ) {
		$notice = array(
			'type'    => 'error',
			'message' => __( 'Settings were not saved. Please correct the highlighted fields.', 'wp-form-wizard' ),
		);
	}

	// SMTP section: "Send Test Email" box and the result of the last test (admin/test-email.php). The result is
	// shown inside the box (the redirect jumps there), not at the top of the page.
	$test_email = null;
	if ( 'smtp' === $current ) {
		$result     = 'test_email' === $key ? wpfw_get_test_email_result() : null;
		$user       = wp_get_current_user();
		$test_email = array(
			'to'     => $result ? $result['to'] : (string) $user->user_email,
			'result' => $result,
		);
	}

	wpfw_admin_view(
		'settings',
		array(
			'menu'        => $menu,
			'sections'    => $sections,
			'section_key' => $current,
			'values'      => $values,
			'errors'      => $errors,
			'notice'      => $notice,
			'test_email'  => $test_email,
		)
	);
}
