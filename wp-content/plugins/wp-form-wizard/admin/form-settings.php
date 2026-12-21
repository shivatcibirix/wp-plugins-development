<?php
/**
 * Admin screen: Form Settings of one form (?page=wpfw-forms&action=settings&form_id=X&section=confirmation).
 *
 * The "Form Settings" tab in the top bar of a form's screens. Same design and code as Global Settings
 * (admin/settings.php): a sidebar menu with groups on the left, ONE section on the right, a normal POST form
 * with its own "Save Settings" button, and a full page reload. The views are shared too:
 * admin/views/settings-nav.php, settings-section-head.php and settings-fields.php.
 *
 * The values are saved in the form's own "settings" JSON (column settings of the forms table), not in the
 * global option. Read them with wpfw_get_form_settings( $form ).
 *
 * Sections:
 *   - Settings > Confirmation Settings: what visitors see after submitting, like Fluent Forms: Same Page
 *     (message in a visual editor + Hide / Reset Form), To a Page, To a Custom URL (+ field data in the query
 *     string, a redirection message). Used on submit by includes/confirmation.php.
 *     These settings were in the editor's Submit Button popup until 2026-12-14.
 *   - Email Notifications: a list of notifications with its own screens (admin/form-notifications.php).
 *     A section with a 'render' callback prints its own content: function ( $form, $section ).
 *   - Custom CSS/JS: code printed with the form on the website (includes/frontend.php), like Fluent Forms.
 *     Only users with "unfiltered_html" can change it (setting type "code", admin/settings.php).
 *   - Integrations: "Coming soon" placeholder in the menu (no settings yet).
 *     A section with 'coming_soon' => true shows a placeholder instead of a form.
 *
 * Add a section from other code:
 *   add_filter( 'wpfw_form_settings_sections', function ( $sections, $form ) {
 *       $sections['my_section'] = array( 'group' => 'settings', 'title' => ..., 'fields' => array( ... ) );
 *       return $sections;
 *   }, 10, 2 );
 * Setting definitions are the same as in Global Settings (see the top of admin/settings.php).
 * Give new keys a default in wpfw_default_form_settings() (includes/functions.php).
 *
 * View: admin/views/form-settings.php
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Groups of the Form Settings sidebar menu, in display order.
 *
 * @return array group key => array( title, icon ) icon = a dashicons class.
 */
function wpfw_form_settings_groups() {
	return apply_filters(
		'wpfw_form_settings_groups',
		array(
			'settings'      => array(
				'title' => __( 'Settings', 'wp-form-wizard' ),
				'icon'  => 'dashicons-admin-generic',
			),
			'notifications' => array(
				'title' => __( 'Email Notifications', 'wp-form-wizard' ),
				'icon'  => 'dashicons-email-alt',
			),
			'integrations'  => array(
				'title' => __( 'Integrations', 'wp-form-wizard' ),
				'icon'  => 'dashicons-admin-plugins',
			),
			'custom_code'   => array(
				'title' => __( 'Custom CSS/JS', 'wp-form-wizard' ),
				'icon'  => 'dashicons-editor-code',
			),
		)
	);
}

/**
 * Sections and settings of a form's Form Settings screen.
 *
 * @param object $form Form row.
 * @return array section key => array( group, title, description, validate, coming_soon, render, fields => array( key => definition ) )
 */
function wpfw_form_settings_sections( $form ) {
	return apply_filters(
		'wpfw_form_settings_sections',
		array(
			// Same fields and wording as Fluent Forms > Form Settings > Confirmation Settings (owner, 2026-12-18).
			'confirmation'        => array(
				'group'       => 'settings',
				'title'       => __( 'Confirmation Settings', 'wp-form-wizard' ),
				'description' => __( 'What visitors see after they submit this form: a message on the same page, or another page.', 'wp-form-wizard' ),
				'validate'    => 'wpfw_validate_confirmation_settings',
				'fields'      => array(
					'confirmation_type'     => array(
						'type'    => 'radio',
						'style'   => 'boxed',
						'label'   => __( 'Confirmation Type', 'wp-form-wizard' ),
						'tooltip' => __( 'Choose the type of redirection after form submission.', 'wp-form-wizard' ),
						'options' => array(
							'message'  => __( 'Same Page', 'wp-form-wizard' ),
							'page'     => __( 'To a Page', 'wp-form-wizard' ),
							'redirect' => __( 'To a Custom URL', 'wp-form-wizard' ),
						),
					),

					// Same Page.
					'confirmation_message'  => array(
						'type'       => 'editor',
						'label'      => __( 'Message to show', 'wp-form-wizard' ),
						'tooltip'    => __( 'Enter the text you would like the user to see on the confirmation page of this form.', 'wp-form-wizard' ),
						'rows'       => 8,
						'max_length' => 20000,
						'show_if'    => array( 'confirmation_type' => 'message' ),
						'tags'       => wpfw_confirmation_placeholders( $form ),
					),
					'after_submit'          => array(
						'type'    => 'radio',
						'style'   => 'boxed',
						'label'   => __( 'After Form Submission', 'wp-form-wizard' ),
						'tooltip' => __( 'Select the behavior after form submission, whether you want to hide or reset the form.', 'wp-form-wizard' ),
						'options' => array(
							'hide_form'  => __( 'Hide Form', 'wp-form-wizard' ),
							'reset_form' => __( 'Reset Form', 'wp-form-wizard' ),
						),
						'show_if' => array( 'confirmation_type' => 'message' ),
					),

					// To a Page.
					'redirect_page'         => array(
						'type'    => 'page',
						'label'   => __( 'Select Page', 'wp-form-wizard' ),
						'tooltip' => __( 'Select the page you would like the user to be redirected to after they have submitted the form.', 'wp-form-wizard' ),
						'show_if' => array( 'confirmation_type' => 'page' ),
					),

					// To a Custom URL.
					'redirect_url'          => array(
						'type'    => 'url',
						'label'   => __( 'Custom URL', 'wp-form-wizard' ),
						'tooltip' => __( 'Enter the URL of the webpage you would like the user to be redirected to after they have submitted the form.', 'wp-form-wizard' ),
						'help'    => __( 'A full address, for example https://example.com/thank-you/', 'wp-form-wizard' ),
						'show_if' => array( 'confirmation_type' => 'redirect' ),
					),

					// Both redirects.
					'redirect_query'        => array(
						'type'    => 'toggle',
						'label'   => __( 'Pass Field Data Via Query String', 'wp-form-wizard' ),
						'show_if' => array( 'confirmation_type' => array( 'page', 'redirect' ) ),
					),
					'redirect_query_string' => array(
						'type'       => 'text',
						'label'      => __( 'Redirect Query String', 'wp-form-wizard' ),
						'tooltip'    => __( 'Added to the redirect address. Use tags for the answers; they are URL-encoded for you.', 'wp-form-wizard' ),
						'help'       => __( 'For example: name={field:full_name}&email={field:email}', 'wp-form-wizard' ),
						'max_length' => 1000,
						'show_if'    => array(
							'confirmation_type' => array( 'page', 'redirect' ),
							'redirect_query'    => '1',
						),
						'tags'       => wpfw_confirmation_placeholders( $form, false ),
					),
					'redirect_message'      => array(
						'type'       => 'editor',
						'label'      => __( 'Redirection Message', 'wp-form-wizard' ),
						'tooltip'    => __( 'Enter the text you would like the user to see on the confirmation page when redirecting.', 'wp-form-wizard' ),
						'help'       => __( 'Optional. Shown for a moment while the next page loads.', 'wp-form-wizard' ),
						'rows'       => 5,
						'max_length' => 20000,
						'show_if'    => array( 'confirmation_type' => array( 'page', 'redirect' ) ),
					),
				),
			),
			// A list of notifications with its own screens and saving (admin/form-notifications.php).
			'email_notifications' => array(
				'group'       => 'notifications',
				'title'       => __( 'Email Notifications', 'wp-form-wizard' ),
				'description' => __( 'Emails sent when this form is submitted: to you, your team, or the visitor. Add as many as you need.', 'wp-form-wizard' ),
				'render'      => 'wpfw_render_notifications_section',
				'fields'      => array(),
			),
			// Code printed with this form on the website (owner, 2026-12-21, like Fluent Forms > Custom CSS/JS).
			'custom_css_js'       => wpfw_custom_code_section( $form ),
			// Placeholder (owner, 2026-12-14: "create the screen with dummy data"). No settings yet.
			'integrations'        => array(
				'group'       => 'integrations',
				'title'       => __( 'Integrations', 'wp-form-wizard' ),
				'description' => __( 'Send the entries of this form to other services, such as a CRM or a mailing list.', 'wp-form-wizard' ),
				'coming_soon' => true,
				'fields'      => array(),
			),
		),
		$form
	);
}

/**
 * Form Settings > Custom CSS/JS: CSS and JavaScript for this form only, printed with the form on the website.
 *
 * @param object $form Form row.
 * @return array Section definition.
 */
function wpfw_custom_code_section( $form ) {
	$form_id  = absint( $form->id );
	$selector = '#wpfw-form-' . $form_id;

	$section = array(
		'group'       => 'custom_code',
		'title'       => __( 'Custom CSS/JS', 'wp-form-wizard' ),
		'description' => __( 'Add your own CSS and JavaScript to this form. They are added to every page that shows the form, and only there.', 'wp-form-wizard' ),
		'fields'      => array(
			'custom_css' => array(
				'type'        => 'code',
				'language'    => 'css',
				'label'       => __( 'Custom CSS', 'wp-form-wizard' ),
				'help'        => sprintf(
					/* translators: 1: CSS selector of this form, e.g. #wpfw-form-11, 2: the {form_id} tag */
					__( 'Start your selectors with %1$s to change only this form. %2$s is replaced with the form ID, so the CSS still works on a copy of the form.', 'wp-form-wizard' ),
					$selector,
					'{form_id}'
				),
				'rows'        => 12,
				'max_length'  => 50000,
				'placeholder' => "#wpfw-form-{form_id} .wpfw-submit {\n\tbackground: #1a7efb;\n}",
			),
			'custom_js'  => array(
				'type'        => 'code',
				'language'    => 'js',
				'label'       => __( 'Custom JavaScript', 'wp-form-wizard' ),
				'help'        => __( 'Runs once the form is ready on the page. You can use "form" (the form element) and "formId". To run code after a submission, listen to the "wpfw:success" event of the form ("wpfw:error" when it failed); event.detail holds the server\'s answer, such as entry_id. Plain JavaScript: jQuery is only there if your theme loads it. Code with errors can break the form, so test it on the preview first.', 'wp-form-wizard' ),
				'rows'        => 14,
				'max_length'  => 50000,
				'placeholder' => "// form = the <form> element, formId = " . $form_id . "\nform.addEventListener('wpfw:success', function (event) {\n\t// After a successful submission. event.detail.entry_id = the new entry.\n});",
			),
		),
	);

	if ( ! current_user_can( 'unfiltered_html' ) ) {
		$section['note'] = __( 'Only users who may add unfiltered HTML (administrators) can change this code. You can read it, but your changes are not saved.', 'wp-form-wizard' );
	}

	return $section;
}

/**
 * Form Settings > Custom CSS/JS: load WordPress' own code editor (CodeMirror with CSS / JavaScript highlighting
 * and hints, bundled with WordPress) and pass its settings to admin.js as window.wpfwCodeEditors = { css, js }.
 * Nothing is loaded when the user switched syntax highlighting off in their profile: the plain boxes stay.
 */
function wpfw_custom_code_editor_assets() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only decides which scripts to load.
	$page    = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$action  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
	// phpcs:enable

	if ( 'wpfw-forms' !== $page || 'settings' !== $action || 'custom_css_js' !== $section ) {
		return;
	}

	$editors = array();
	foreach ( array( 'css' => 'text/css', 'js' => 'text/javascript' ) as $language => $type ) {
		$settings = wp_enqueue_code_editor(
			array(
				'type'       => $type,
				'codemirror' => array(
					'indentUnit'     => 4,
					'tabSize'        => 4,
					'indentWithTabs' => true,
					'lineWrapping'   => false,
				),
			)
		);
		if ( false === $settings ) {
			return; // Syntax highlighting is off for this user.
		}
		$editors[ $language ] = $settings;
	}

	wp_add_inline_script( 'wpfw-admin', 'window.wpfwCodeEditors = ' . wp_json_encode( $editors ) . ';', 'before' );
}
add_action( 'admin_enqueue_scripts', 'wpfw_custom_code_editor_assets', 20 ); // After wpfw-admin is enqueued.

/**
 * Confirmation checks: each type needs its own setting. Settings of the other types are not checked.
 *
 * @param array $clean  Sanitized values of the section.
 * @param array $errors Errors so far.
 * @return array
 */
function wpfw_validate_confirmation_settings( $clean, $errors ) {
	$type = isset( $clean['confirmation_type'] ) ? $clean['confirmation_type'] : 'message';

	if ( 'message' === $type && '' === trim( wp_strip_all_tags( (string) $clean['confirmation_message'] ) ) && ! isset( $errors['confirmation_message'] ) ) {
		$errors['confirmation_message'] = __( 'Message to show is required.', 'wp-form-wizard' );
	}

	if ( 'page' === $type && empty( $clean['redirect_page'] ) ) {
		$errors['redirect_page'] = __( 'Please select a page.', 'wp-form-wizard' );
	}

	if ( 'redirect' === $type && '' === (string) $clean['redirect_url'] && ! isset( $errors['redirect_url'] ) ) {
		$errors['redirect_url'] = __( 'Custom URL is required.', 'wp-form-wizard' );
	}

	// A hidden Custom URL that is not valid must not block saving another type.
	if ( 'redirect' !== $type && isset( $errors['redirect_url'] ) ) {
		unset( $errors['redirect_url'] );
	}

	if ( in_array( $type, array( 'page', 'redirect' ), true ) && ! empty( $clean['redirect_query'] ) && '' === trim( (string) $clean['redirect_query_string'] ) && ! isset( $errors['redirect_query_string'] ) ) {
		$errors['redirect_query_string'] = __( 'Enter the query string, or switch off "Pass Field Data Via Query String".', 'wp-form-wizard' );
	}

	return $errors;
}

/**
 * URL of one section of a form's Form Settings screen.
 *
 * @param int    $form_id     Form ID.
 * @param string $section_key Section key.
 * @param array  $args        Extra query args (e.g. wpfw_notice).
 * @return string
 */
function wpfw_form_settings_section_url( $form_id, $section_key, $args = array() ) {
	return add_query_arg( array_merge( array( 'section' => $section_key ), $args ), wpfw_form_settings_url( $form_id ) );
}

/**
 * Transient key for the last invalid save of a form's settings by the current user.
 *
 * @param int $form_id Form ID.
 * @return string
 */
function wpfw_form_settings_errors_key( $form_id ) {
	return 'wpfw_form_settings_errors_' . get_current_user_id() . '_' . absint( $form_id );
}

/**
 * Save one section of a form's Form Settings (POST, before any output), then redirect back.
 * Invalid: nothing is saved; the errors and typed values are shown on the next load (kept for one minute).
 */
function wpfw_handle_form_settings_save() {
	// phpcs:disable WordPress.Security.NonceVerification -- Nonce is checked below.
	$page    = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$action  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	$form_id = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0;

	if ( 'wpfw-forms' !== $page || 'settings' !== $action || empty( $_POST['wpfw_save_form_settings'] ) ) {
		return;
	}

	if ( ! current_user_can( wpfw_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wp-form-wizard' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'wpfw_save_form_settings_' . $form_id );

	$form = wpfw_get_form( $form_id );
	if ( ! $form ) {
		wp_die( esc_html__( 'Form not found. It may have been deleted.', 'wp-form-wizard' ), '', array( 'response' => 404 ) );
	}

	$sections    = wpfw_form_settings_sections( $form );
	$section_key = isset( $_POST['wpfw_section'] ) ? sanitize_key( wp_unslash( $_POST['wpfw_section'] ) ) : '';

	// Placeholders and sections with their own screens (render callback) are not saved here.
	if ( ! isset( $sections[ $section_key ] ) || ! empty( $sections[ $section_key ]['coming_soon'] ) || ! empty( $sections[ $section_key ]['render'] ) ) {
		wp_die( esc_html__( 'This settings section does not exist.', 'wp-form-wizard' ), '', array( 'response' => 400 ) );
	}

	$raw = isset( $_POST['wpfw_settings'] ) && is_array( $_POST['wpfw_settings'] ) ? wp_unslash( $_POST['wpfw_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized in wpfw_sanitize_setting_fields().
	// phpcs:enable

	$section = $sections[ $section_key ];
	$current = wpfw_get_form_settings( $form );

	list( $clean, $errors ) = wpfw_sanitize_setting_fields( $section['fields'], $raw, array(), $current );

	if ( ! empty( $section['validate'] ) && is_callable( $section['validate'] ) ) {
		$errors = (array) call_user_func( $section['validate'], $clean, $errors );
	}

	/**
	 * Errors of a Form Settings save (one section at a time). Any error stops the save.
	 *
	 * @param array  $errors      Errors keyed by setting key.
	 * @param array  $clean       Sanitized values of the section.
	 * @param object $form        Form row.
	 * @param string $section_key Section key.
	 */
	$errors = apply_filters( 'wpfw_form_settings_screen_errors', $errors, $clean, $form, $section_key );

	if ( $errors ) {
		set_transient(
			wpfw_form_settings_errors_key( $form->id ),
			array(
				'section' => $section_key,
				'errors'  => $errors,
				'values'  => $clean,
			),
			MINUTE_IN_SECONDS
		);
		wp_safe_redirect( wpfw_form_settings_section_url( $form->id, $section_key, array( 'wpfw_notice' => 'settings_error' ) ) );
		exit;
	}

	// Keep the form's other settings (button text, header, ...); update this section's keys.
	$settings = apply_filters( 'wpfw_sanitize_form_settings', array_merge( $current, $clean ), $raw, $form );

	if ( ! wpfw_update_form( $form->id, array( 'settings' => $settings ) ) ) {
		wp_die( esc_html__( 'Could not save the settings. Please try again.', 'wp-form-wizard' ), '', array( 'response' => 500 ) );
	}

	do_action( 'wpfw_form_settings_saved', $form->id, $settings, $section_key );

	wp_safe_redirect( wpfw_form_settings_section_url( $form->id, $section_key, array( 'wpfw_notice' => 'settings_saved' ) ) );
	exit;
}
add_action( 'admin_init', 'wpfw_handle_form_settings_save' );

/**
 * Page callback part: a form's Form Settings screen (called from wpfw_render_forms_page()).
 *
 * @param int $form_id Form ID.
 */
function wpfw_render_form_settings_page( $form_id ) {
	$form = wpfw_get_form( $form_id );

	if ( ! $form ) {
		wpfw_admin_view( 'form-settings', array( 'form' => null ) );
		return;
	}

	$sections = wpfw_form_settings_sections( $form );
	$menu     = wpfw_settings_menu( $sections, wpfw_form_settings_groups() );
	$current  = wpfw_settings_current_section( $menu );
	$values   = wpfw_get_form_settings( $form );
	$errors   = array();
	$notice   = null;

	// After a failed save: show what was typed + the errors (only for this user and form, only once).
	$failed = get_transient( wpfw_form_settings_errors_key( $form->id ) );
	if ( $failed ) {
		delete_transient( wpfw_form_settings_errors_key( $form->id ) );
		if ( isset( $failed['section'] ) && $failed['section'] === $current ) {
			$values = array_merge( $values, (array) $failed['values'] );
			$errors = (array) $failed['errors'];
		}
	}

	$key = isset( $_GET['wpfw_notice'] ) ? sanitize_key( wp_unslash( $_GET['wpfw_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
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

	wpfw_admin_view(
		'form-settings',
		array(
			'form'        => $form,
			'menu'        => $menu,
			'sections'    => $sections,
			'section_key' => $current,
			'values'      => $values,
			'errors'      => $errors,
			'notice'      => $notice,
		)
	);
}
