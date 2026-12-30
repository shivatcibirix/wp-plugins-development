<?php
/**
 * Settings > WP Tweaks Wizard: menu item, tabs registry and admin assets.
 *
 * The plugin has one screen. Each tab has its own template in admin/views/tabs/{slug}.php
 * and is opened with ?tab={slug}. Help (readme.txt) is always the last tab.
 *
 * @package WP_Tweaks_Wizard
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'wptw_admin_menu' );
add_action( 'admin_enqueue_scripts', 'wptw_admin_assets' );
add_action( 'in_admin_header', 'wptw_hide_other_notices', 1000 );

/**
 * Tabs of the screen. To add one: add a line here and a template admin/views/tabs/{slug}.php.
 *
 * @return array slug => label.
 */
function wptw_get_tabs() {
	return array(
		'tweaks' => __( 'Tweaks', 'wp-tweaks-wizard' ),
		// Help (readme.txt) stays last.
		'help'   => __( 'Help', 'wp-tweaks-wizard' ),
	);
}

/**
 * Address of a tab.
 *
 * @param string $slug Tab slug.
 * @return string
 */
function wptw_tab_url( $slug ) {
	return add_query_arg(
		array(
			'page' => 'wp-tweaks-wizard',
			'tab'  => $slug,
		),
		admin_url( 'options-general.php' )
	);
}

/**
 * Slug of the open tab; the first tab when none (or an unknown one) is asked for.
 *
 * @return string
 */
function wptw_current_tab() {
	$tabs = wptw_get_tabs();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
	$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	return isset( $tabs[ $tab ] ) ? $tab : (string) key( $tabs );
}

/**
 * Add "WP Tweaks Wizard" to the Settings menu.
 */
function wptw_admin_menu() {
	add_options_page(
		__( 'WP Tweaks Wizard', 'wp-tweaks-wizard' ),
		__( 'WP Tweaks Wizard', 'wp-tweaks-wizard' ),
		wptw_capability(),
		'wp-tweaks-wizard',
		'wptw_render_page'
	);
}

/**
 * Whether the plugin's own screen is being viewed.
 *
 * @return bool
 */
function wptw_is_our_screen() {
	$screen = get_current_screen();
	return $screen && 'settings_page_wp-tweaks-wizard' === $screen->id;
}

/**
 * Hide admin notices from other plugins (and core) on our screen, so it stays clean.
 */
function wptw_hide_other_notices() {
	if ( ! wptw_is_our_screen() ) {
		return;
	}
	remove_all_actions( 'admin_notices' );
	remove_all_actions( 'all_admin_notices' );
	remove_all_actions( 'network_admin_notices' );
	remove_all_actions( 'user_admin_notices' );
}

/**
 * Load admin CSS on our screen only, and the search script on the Tweaks tab.
 */
function wptw_admin_assets() {
	if ( ! wptw_is_our_screen() ) {
		return;
	}
	wp_enqueue_style( 'wptw-admin', WPTW_URL . 'admin/css/admin.css', array(), WPTW_VERSION );
	if ( 'tweaks' === wptw_current_tab() ) {
		wp_enqueue_script( 'wptw-admin', WPTW_URL . 'admin/js/admin.js', array(), WPTW_VERSION, true );
	}
}

/**
 * Render the screen.
 */
function wptw_render_page() {
	if ( ! current_user_can( wptw_capability() ) ) {
		wp_die( esc_html__( 'You do not have permission to view this page.', 'wp-tweaks-wizard' ) );
	}

	$tabs       = wptw_get_tabs();
	$active_tab = wptw_current_tab();

	include WPTW_PATH . 'admin/views/page.php';
}
