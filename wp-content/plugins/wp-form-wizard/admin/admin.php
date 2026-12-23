<?php
/**
 * Admin: menu, assets, shared helpers and page callbacks.
 *
 * Each admin screen is a plain PHP file in admin/views/.
 * To add a new screen: add it to wpfw_admin_pages(), add a submenu below, create admin/views/{name}.php.
 * Screen-specific logic + AJAX lives in its own file (e.g. admin/forms.php).
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

require_once WPFW_PATH . 'admin/forms.php';
require_once WPFW_PATH . 'admin/form-editor.php';
require_once WPFW_PATH . 'admin/entries.php';
require_once WPFW_PATH . 'admin/entries-export.php';
require_once WPFW_PATH . 'admin/settings.php';
require_once WPFW_PATH . 'admin/test-email.php'; // Global Settings > SMTP: "Send Test Email".
require_once WPFW_PATH . 'admin/form-settings.php'; // Uses the settings screen helpers above.
require_once WPFW_PATH . 'admin/form-notifications.php';
require_once WPFW_PATH . 'admin/integrations.php'; // Form Wizard > Integrations (cards with on/off switches).
require_once WPFW_PATH . 'admin/webhooks.php'; // Integrations > Webhook > Settings: the list of global webhooks.

/**
 * Admin pages shown in the plugin's top navigation (slug => label).
 *
 * @return array
 */
function wpfw_admin_pages() {
	return apply_filters(
		'wpfw_admin_pages',
		array(
			'wpfw-forms'        => __( 'All Forms', 'wp-form-wizard' ),
			'wpfw-entries'      => __( 'Entries', 'wp-form-wizard' ),
			'wpfw-settings'     => __( 'Global Settings', 'wp-form-wizard' ),
			'wpfw-integrations' => __( 'Integrations', 'wp-form-wizard' ),
		)
	);
}

/**
 * Register admin menu.
 */
function wpfw_admin_menu() {
	$cap = wpfw_capability();

	add_menu_page(
		__( 'WP Form Wizard', 'wp-form-wizard' ),
		__( 'Form Wizard', 'wp-form-wizard' ),
		$cap,
		'wpfw-forms',
		'wpfw_render_forms_page',
		'dashicons-feedback',
		26
	);

	add_submenu_page( 'wpfw-forms', __( 'All Forms', 'wp-form-wizard' ), __( 'All Forms', 'wp-form-wizard' ), $cap, 'wpfw-forms', 'wpfw_render_forms_page' );
	add_submenu_page( 'wpfw-forms', __( 'Entries', 'wp-form-wizard' ), __( 'Entries', 'wp-form-wizard' ), $cap, 'wpfw-entries', 'wpfw_render_entries_page' );
	add_submenu_page( 'wpfw-forms', __( 'Global Settings', 'wp-form-wizard' ), __( 'Global Settings', 'wp-form-wizard' ), $cap, 'wpfw-settings', 'wpfw_render_settings_page' );
	add_submenu_page( 'wpfw-forms', __( 'Integrations', 'wp-form-wizard' ), __( 'Integrations', 'wp-form-wizard' ), $cap, 'wpfw-integrations', 'wpfw_render_integrations_page' );
}
add_action( 'admin_menu', 'wpfw_admin_menu' );

/**
 * Is the current admin screen one of ours?
 *
 * @return bool
 */
function wpfw_is_plugin_screen() {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return array_key_exists( $page, wpfw_admin_pages() );
}

/**
 * Load admin CSS/JS only on plugin screens.
 */
function wpfw_admin_assets() {
	if ( ! wpfw_is_plugin_screen() ) {
		return;
	}

	wp_enqueue_style( 'wpfw-admin', WPFW_URL . 'assets/css/admin.css', array(), wpfw_asset_version( 'assets/css/admin.css' ) );
	wp_enqueue_script( 'wpfw-admin', WPFW_URL . 'assets/js/admin.js', array( 'jquery' ), wpfw_asset_version( 'assets/js/admin.js' ), true );

	wp_localize_script(
		'wpfw-admin',
		'wpfwAdmin',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'wpfw_admin' ),
			'i18n'    => array(
				'confirmDeleteForm' => __( 'Delete this form and ALL its entries? This cannot be undone.', 'wp-form-wizard' ),
				'copied'            => __( 'Shortcode copied to clipboard.', 'wp-form-wizard' ),
				'copyFailed'        => __( 'Could not copy. Please copy the shortcode manually.', 'wp-form-wizard' ),
				'saved'             => __( 'Saved successfully.', 'wp-form-wizard' ),
				'error'             => __( 'Something went wrong. Please try again.', 'wp-form-wizard' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'wpfw_admin_assets' );

/**
 * Hide other plugins' (and WordPress') admin notices on our screens, like Fluent Forms does, so they don't push
 * the screen down. Our own notices are printed inside the views, not through these hooks, so they still show.
 * Runs late on in_admin_header, just before WordPress prints the notices. Return false from the
 * wpfw_hide_admin_notices filter to keep them.
 */
function wpfw_hide_admin_notices() {
	if ( ! wpfw_is_plugin_screen() || ! apply_filters( 'wpfw_hide_admin_notices', true ) ) {
		return;
	}

	remove_all_actions( 'admin_notices' );
	remove_all_actions( 'all_admin_notices' );
	remove_all_actions( 'network_admin_notices' );
	remove_all_actions( 'user_admin_notices' );
}
add_action( 'in_admin_header', 'wpfw_hide_admin_notices', 1000 );

/**
 * Let WordPress strip one-time query args (like ?wpfw_notice=deleted) from the address bar.
 *
 * @param array $args Removable query args.
 * @return array
 */
function wpfw_removable_query_args( $args ) {
	$args[] = 'wpfw_notice';
	$args[] = 'wpfw_count'; // Number shown in bulk notices.
	$args[] = 'wpfw_integration'; // Integration named in the Integrations screen's notice.
	return $args;
}
add_filter( 'removable_query_args', 'wpfw_removable_query_args' );

/**
 * Include an admin view file.
 *
 * @param string $view File name without .php (inside admin/views/).
 * @param array  $args Data available in the view as $args.
 */
function wpfw_admin_view( $view, $args = array() ) {
	$file = WPFW_PATH . 'admin/views/' . $view . '.php';
	if ( file_exists( $file ) ) {
		include $file;
	}
}

/**
 * Verify nonce + capability for admin AJAX requests. Stops with a JSON error on failure.
 * JS sends the nonce as "nonce" (see assets/js/admin.js).
 */
function wpfw_admin_verify_ajax() {
	if ( ! check_ajax_referer( 'wpfw_admin', 'nonce', false ) || ! current_user_can( wpfw_capability() ) ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to do this. Please refresh the page and try again.', 'wp-form-wizard' ) ), 403 );
	}
}

/* -------------------------------------------------------------------------
 * URL helpers
 * ---------------------------------------------------------------------- */

/**
 * Admin page URL. Example: wpfw_admin_url( 'wpfw-forms', array( 'status' => 'draft' ) ).
 *
 * @param string $page Page slug.
 * @param array  $args Extra query args.
 * @return string
 */
function wpfw_admin_url( $page, $args = array() ) {
	return add_query_arg( $args, admin_url( 'admin.php?page=' . $page ) );
}

/**
 * @param int $form_id Form ID.
 * @return string
 */
function wpfw_form_edit_url( $form_id ) {
	return wpfw_admin_url(
		'wpfw-forms',
		array(
			'action'  => 'edit',
			'form_id' => absint( $form_id ),
		)
	);
}

/**
 * URL of a form's "Form Settings" screen (?page=wpfw-forms&action=settings&form_id=X).
 *
 * @param int $form_id Form ID.
 * @return string
 */
function wpfw_form_settings_url( $form_id ) {
	return wpfw_admin_url(
		'wpfw-forms',
		array(
			'action'  => 'settings',
			'form_id' => absint( $form_id ),
		)
	);
}

/**
 * Tabs in the top bar on a form's screens (like Fluent Forms): Form Editor, Form Settings, Form Entries.
 * They replace All Forms / Entries / Settings there. See admin/views/header.php.
 *
 * @param int $form_id Form ID.
 * @return array tab key => array( label, url )
 */
function wpfw_form_tabs( $form_id ) {
	return apply_filters(
		'wpfw_form_tabs',
		array(
			'editor'   => array(
				'label' => __( 'Form Editor', 'wp-form-wizard' ),
				'url'   => wpfw_form_edit_url( $form_id ),
			),
			'settings' => array(
				'label' => __( 'Form Settings', 'wp-form-wizard' ),
				'url'   => wpfw_form_settings_url( $form_id ),
			),
			'entries'  => array(
				'label' => __( 'Form Entries', 'wp-form-wizard' ),
				'url'   => wpfw_entries_list_url( $form_id ), // The Entries list, opened on this form.
			),
		),
		$form_id
	);
}

/**
 * @param int $form_id Form ID.
 * @return string
 */
function wpfw_form_entries_url( $form_id ) {
	return wpfw_admin_url( 'wpfw-entries', array( 'form_id' => absint( $form_id ) ) );
}

/**
 * Frontend preview URL (admins only, see wpfw_maybe_render_preview()).
 *
 * @param int $form_id Form ID.
 * @return string
 */
function wpfw_form_preview_url( $form_id ) {
	return add_query_arg( 'wpfw_preview', absint( $form_id ), home_url( '/' ) );
}

/* Page callbacks: wpfw_render_forms_page() in admin/forms.php, wpfw_render_entries_page() in
   admin/entries.php, wpfw_render_settings_page() in admin/settings.php. */
