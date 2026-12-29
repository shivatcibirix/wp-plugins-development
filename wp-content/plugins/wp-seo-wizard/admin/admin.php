<?php
/**
 * Admin menu, screens registry and admin assets.
 *
 * The plugin adds a top-level "WP SEO Wizard" menu. Each screen is a submenu item
 * with its own template in admin/views/tabs/{slug}.php. Help (readme.txt) is always last.
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'wpsw_admin_menu' );
add_action( 'admin_enqueue_scripts', 'wpsw_admin_assets' );
add_action( 'in_admin_header', 'wpsw_hide_other_notices', 1000 );

/**
 * Screens of the plugin. Key = slug (page is "wpsw-{slug}", template admin/views/tabs/{slug}.php).
 *
 * @return array slug => array( 'label', 'icon' ).
 */
function wpsw_get_screens() {
	$screens = array(
		'dashboard' => array(
			'label' => __( 'Dashboard', 'wp-seo-wizard' ),
			'icon'  => 'dashicons-dashboard',
		),
		'checklist' => array(
			'label' => __( 'SEO Checklist', 'wp-seo-wizard' ),
			'icon'  => 'dashicons-yes-alt',
		),
		'settings'  => array(
			'label' => __( 'Settings', 'wp-seo-wizard' ),
			'icon'  => 'dashicons-admin-settings',
		),
	);

	/**
	 * Filters the WP SEO Wizard screens.
	 *
	 * @param array $screens slug => array( 'label', 'icon' ).
	 */
	$screens = apply_filters( 'wpsw_screens', $screens );

	// Help (readme.txt) is always the last menu item, after any added by the filter.
	$screens['help'] = array(
		'label' => __( 'Help', 'wp-seo-wizard' ),
		'icon'  => 'dashicons-editor-help',
	);

	return $screens;
}

/**
 * Admin page slug of a screen.
 *
 * @param string $slug Screen slug.
 * @return string
 */
function wpsw_page_slug( $slug ) {
	return 'wpsw-' . $slug;
}

/**
 * Address of a screen, with optional extra query arguments (e.g. 'section').
 *
 * @param string $slug Screen slug.
 * @param array  $args Extra query arguments.
 * @return string
 */
function wpsw_screen_url( $slug, $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => wpsw_page_slug( $slug ) ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Messages shown after an action, selected with ?wpsw_msg=key on redirect.
 *
 * @return array key => array( type (success|error|info), text ).
 */
function wpsw_messages() {
	$messages = array(
		'site_checked'  => array( 'success', __( 'The website checks have run. Results are below.', 'wp-seo-wizard' ) ),
		'todo_saved'    => array( 'success', __( 'Your to-do list is saved.', 'wp-seo-wizard' ) ),
		'score_updated' => array( 'success', __( 'The website checks have run. Your score is updated.', 'wp-seo-wizard' ) ),
	);

	/**
	 * Filters the messages shown after an action.
	 *
	 * @param array $messages key => array( type, text ).
	 */
	return apply_filters( 'wpsw_messages', $messages );
}

/**
 * Print the message named in ?wpsw_msg= (our own notice; other notices are hidden on our screens).
 */
function wpsw_render_message() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects which fixed message to show.
	$key      = isset( $_GET['wpsw_msg'] ) ? sanitize_key( wp_unslash( $_GET['wpsw_msg'] ) ) : '';
	$messages = wpsw_messages();
	if ( ! isset( $messages[ $key ] ) ) {
		return;
	}
	printf(
		'<div class="notice notice-%1$s is-dismissible wpsw-notice"><p>%2$s</p></div>',
		esc_attr( $messages[ $key ][0] ),
		esc_html( $messages[ $key ][1] )
	);
}

/**
 * Register the top-level menu and one submenu item per screen.
 */
function wpsw_admin_menu() {
	$screens = wpsw_get_screens();
	$first   = wpsw_page_slug( (string) key( $screens ) );

	add_menu_page(
		__( 'WP SEO Wizard', 'wp-seo-wizard' ),
		__( 'WP SEO Wizard', 'wp-seo-wizard' ),
		wpsw_capability(),
		$first,
		'wpsw_render_page',
		'dashicons-search',
		80
	);

	foreach ( $screens as $slug => $screen ) {
		add_submenu_page(
			$first,
			$screen['label'] . ' ‹ ' . __( 'WP SEO Wizard', 'wp-seo-wizard' ),
			$screen['label'],
			wpsw_capability(),
			wpsw_page_slug( $slug ),
			'wpsw_render_page'
		);
	}
}

/**
 * Slug of the WP SEO Wizard screen being viewed, or '' when it is not ours.
 *
 * @return string
 */
function wpsw_current_screen() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	foreach ( array_keys( wpsw_get_screens() ) as $slug ) {
		if ( wpsw_page_slug( $slug ) === $page ) {
			return $slug;
		}
	}
	return '';
}

/**
 * Hide admin notices from other plugins (and core) on our screens, so they stay clean.
 * Our own messages are printed inside the page template, not through admin_notices.
 */
function wpsw_hide_other_notices() {
	if ( '' === wpsw_current_screen() ) {
		return;
	}
	remove_all_actions( 'admin_notices' );
	remove_all_actions( 'all_admin_notices' );
	remove_all_actions( 'network_admin_notices' );
	remove_all_actions( 'user_admin_notices' );
}

/**
 * Load admin CSS/JS on our screens only.
 */
function wpsw_admin_assets() {
	if ( '' === wpsw_current_screen() ) {
		return;
	}
	wp_enqueue_style( 'wpsw-admin', WPSW_URL . 'admin/css/admin.css', array(), WPSW_VERSION );
	wp_enqueue_script( 'wpsw-admin', WPSW_URL . 'admin/js/admin.js', array(), WPSW_VERSION, true );
	wp_localize_script(
		'wpsw-admin',
		'wpswAdmin',
		array(
			'checking' => __( 'Checking...', 'wp-seo-wizard' ),
		)
	);
}

/**
 * Render the current screen inside the shared layout.
 */
function wpsw_render_page() {
	if ( ! current_user_can( wpsw_capability() ) ) {
		wp_die( esc_html__( 'You do not have permission to view this page.', 'wp-seo-wizard' ) );
	}

	$screens       = wpsw_get_screens();
	$active_screen = wpsw_current_screen();
	if ( '' === $active_screen ) {
		$active_screen = (string) key( $screens );
	}

	include WPSW_PATH . 'admin/views/page.php';
}
