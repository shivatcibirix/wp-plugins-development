<?php
/**
 * Media Library list view: always-visible action bar (roadmap #29).
 *
 * WordPress shows a file's links (Edit, Delete Permanently, View, Copy URL, Regenerate, ...) only on mouse hover.
 * This shows them all the time, as buttons in a full-width coloured bar under each file:
 * - CSS (admin/css/media-library.css) makes the links always visible in the file name cell, so nothing is hidden
 *   even before the script runs or without JavaScript.
 * - JS (admin/js/media-actions-bar.js) moves them into their own full-width row under the file.
 *
 * To add a button to the bar, add a link with WordPress' `media_row_actions` filter, like admin/media-regenerate.php does.
 * The grid view is not changed.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'admin_body_class', 'wpmt_media_actions_bar_body_class' );
add_action( 'admin_enqueue_scripts', 'wpmt_media_actions_bar_assets' );

/**
 * Is the action bar on for the Media Library screen?
 *
 * @return bool
 */
function wpmt_media_actions_bar_enabled() {
	/**
	 * Filters whether the Media Library list shows the always-visible action bar.
	 *
	 * @param bool $enabled Default true. Return false for WordPress' hover links.
	 */
	return (bool) apply_filters( 'wpmt_media_actions_bar', true );
}

/**
 * Body class that switches the bar's styles on (Media Library screen only).
 *
 * @param string $classes Space-separated body classes.
 * @return string
 */
function wpmt_media_actions_bar_body_class( $classes ) {
	global $pagenow;
	if ( 'upload.php' === $pagenow && wpmt_media_actions_bar_enabled() ) {
		$classes .= ' wpmt-actions-bar';
	}
	return $classes;
}

/**
 * Script that moves the links into the full-width bar (styles are in media-library.css, already loaded there).
 *
 * @param string $hook Current admin page hook.
 */
function wpmt_media_actions_bar_assets( $hook ) {
	if ( 'upload.php' !== $hook || ! wpmt_media_actions_bar_enabled() ) {
		return;
	}
	wp_enqueue_script( 'wpmt-media-actions-bar', WPMT_URL . 'admin/js/media-actions-bar.js', array(), WPMT_VERSION, true );
}
