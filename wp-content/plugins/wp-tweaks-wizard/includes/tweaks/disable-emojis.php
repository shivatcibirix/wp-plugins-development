<?php
/*
 * Tweak Name: Remove emoji script
 * Group: Website
 * Description: Removes the extra emoji script and styles from every page, which makes pages a little lighter. Emojis still work in all modern browsers.
 *
 * Details: docs/features/disable-emojis.md
 */

defined( 'ABSPATH' ) || exit;

// Website and embeds.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'embed_head', 'print_emoji_detection_script' );
remove_action( 'enqueue_embed_scripts', 'wp_enqueue_emoji_styles' );

// Feeds and emails: leave emojis as text instead of changing them to images.
remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

add_filter( 'emoji_svg_url', '__return_false' ); // No connection to s.w.org.
add_filter( 'tiny_mce_plugins', 'wptw_disable_emojis_editor' );
add_action( 'admin_init', 'wptw_disable_emojis_admin' );

/**
 * Admin screens: WordPress adds these after "init", so they are removed later.
 */
function wptw_disable_emojis_admin() {
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
}

/**
 * Classic editor: remove its emoji plugin.
 *
 * @param array $plugins TinyMCE plugins.
 * @return array
 */
function wptw_disable_emojis_editor( $plugins ) {
	return array_diff( (array) $plugins, array( 'wpemoji' ) );
}
