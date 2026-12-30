<?php
/*
 * Tweak Name: Turn off comments
 * Group: Website
 * Description: Closes comments on the whole website, hides existing ones and removes the Comments menu. Nothing is deleted. WooCommerce product reviews keep working.
 *
 * Details: docs/features/disable-comments.md
 */

defined( 'ABSPATH' ) || exit;

// Website.
add_filter( 'comments_open', 'wptw_disable_comments_closed', 100, 2 );
add_filter( 'pings_open', 'wptw_disable_comments_closed', 100, 2 );
add_filter( 'comments_array', 'wptw_disable_comments_list', 100, 2 );
add_filter( 'get_comments_number', 'wptw_disable_comments_number', 100, 2 );
add_filter( 'feed_links_show_comments_feed', '__return_false' );

// Admin.
add_action( 'init', 'wptw_disable_comments_support', 1000 );
add_action( 'admin_menu', 'wptw_disable_comments_menu', 999 );
add_action( 'admin_bar_menu', 'wptw_disable_comments_admin_bar', 999 );
add_action( 'load-edit-comments.php', 'wptw_disable_comments_redirect' );

/**
 * Whether comments are off for a post: everywhere except WooCommerce products, whose reviews are comments.
 *
 * @param int|WP_Post $post Post.
 * @return bool
 */
function wptw_disable_comments_applies( $post ) {
	return 'product' !== get_post_type( $post );
}

/**
 * Close comments and pingbacks.
 *
 * @param bool        $open Whether they are open.
 * @param int|WP_Post $post Post.
 * @return bool
 */
function wptw_disable_comments_closed( $open, $post ) {
	return wptw_disable_comments_applies( $post ) ? false : $open;
}

/**
 * Hide existing comments.
 *
 * @param array $comments Comments.
 * @param int   $post_id  Post ID.
 * @return array
 */
function wptw_disable_comments_list( $comments, $post_id ) {
	return wptw_disable_comments_applies( $post_id ) ? array() : $comments;
}

/**
 * Show 0 comments. Block themes then hide the whole comments area.
 *
 * @param string|int $number  Number of comments.
 * @param int        $post_id Post ID.
 * @return string|int
 */
function wptw_disable_comments_number( $number, $post_id ) {
	return wptw_disable_comments_applies( $post_id ) ? 0 : $number;
}

/**
 * Remove the comments column and boxes from the admin.
 */
function wptw_disable_comments_support() {
	foreach ( get_post_types() as $type ) {
		if ( 'product' !== $type ) {
			remove_post_type_support( $type, 'comments' );
			remove_post_type_support( $type, 'trackbacks' );
		}
	}
}

/**
 * Remove the Comments menu.
 */
function wptw_disable_comments_menu() {
	remove_menu_page( 'edit-comments.php' );
}

/**
 * Remove the comments icon from the admin bar.
 *
 * @param WP_Admin_Bar $admin_bar Admin bar.
 */
function wptw_disable_comments_admin_bar( $admin_bar ) {
	$admin_bar->remove_node( 'comments' );
}

/**
 * Send people who open the Comments screen by its address to the Dashboard.
 */
function wptw_disable_comments_redirect() {
	wp_safe_redirect( admin_url() );
	exit;
}
