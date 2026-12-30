<?php
/*
 * Tweak Name: Your logo on the login page
 * Group: Dashboard and login
 * Description: Replaces the WordPress logo on the login page with your site logo (or site icon) and links it to your website.
 *
 * Details: docs/features/login-logo.md
 */

defined( 'ABSPATH' ) || exit;

add_action( 'login_enqueue_scripts', 'wptw_login_logo_css' );
add_filter( 'login_headerurl', 'wptw_login_logo_url' );
add_filter( 'login_headertext', 'wptw_login_logo_text' );

/**
 * Show the site logo; the site icon if there is no logo. Without both, the WordPress logo stays.
 */
function wptw_login_logo_css() {
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	$image   = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
	if ( ! $image ) {
		$image = get_site_icon_url( 192 );
	}
	if ( ! $image ) {
		return;
	}
	wp_register_style( 'wptw-login-logo', false, array( 'login' ), WPTW_VERSION );
	wp_enqueue_style( 'wptw-login-logo' );
	wp_add_inline_style(
		'wptw-login-logo',
		'.login h1 a { width: 100%; height: 100px; background-image: url("' . esc_url_raw( $image ) . '"); background-size: contain; background-position: center; }'
	);
}

/**
 * Link of the logo.
 *
 * @return string
 */
function wptw_login_logo_url() {
	return home_url( '/' );
}

/**
 * Text of the logo, for screen readers.
 *
 * @return string
 */
function wptw_login_logo_text() {
	return get_bloginfo( 'name', 'display' );
}
