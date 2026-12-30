<?php
/*
 * Tweak Name: Clean dashboard
 * Group: Dashboard and login
 * Description: Removes the Welcome panel, "WordPress Events and News" and "Quick Draft" from the Dashboard.
 *
 * Details: docs/features/clean-dashboard.md
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_dashboard_setup', 'wptw_clean_dashboard', 999 );

/**
 * Remove the boxes. The news box also loads news from WordPress.org, so the Dashboard gets a little faster.
 */
function wptw_clean_dashboard() {
	remove_action( 'welcome_panel', 'wp_welcome_panel' );
	remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
	remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
}
