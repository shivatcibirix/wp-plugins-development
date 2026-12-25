<?php
/**
 * Admin menu, tabs registry and admin assets.
 *
 * The plugin adds one item under Media ("Media Toolkit"). Each feature is a
 * vertical tab on that screen, selected with ?tab=slug (full page load).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin page slug.
 */
define( 'WPMT_PAGE', 'wpmt-media-toolkit' );

add_action( 'admin_menu', 'wpmt_admin_menu' );
add_action( 'admin_enqueue_scripts', 'wpmt_admin_assets' );
add_action( 'in_admin_header', 'wpmt_hide_other_notices', 1000 );

/**
 * Is the current admin screen ours?
 *
 * @return bool
 */
function wpmt_is_plugin_screen() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $screen && 'media_page_' . WPMT_PAGE === $screen->id;
}

/**
 * Hide admin notices from other plugins (and core) on our screen, so it stays clean.
 * Our own messages are printed inside the page template, not through admin_notices.
 */
function wpmt_hide_other_notices() {
	if ( ! wpmt_is_plugin_screen() ) {
		return;
	}
	remove_all_actions( 'admin_notices' );
	remove_all_actions( 'all_admin_notices' );
	remove_all_actions( 'network_admin_notices' );
	remove_all_actions( 'user_admin_notices' );
}

/**
 * Register Media > Media Toolkit.
 */
function wpmt_admin_menu() {
	add_media_page(
		__( 'Media Toolkit', 'wp-media-toolkit' ),
		__( 'Media Toolkit', 'wp-media-toolkit' ),
		wpmt_capability(),
		WPMT_PAGE,
		'wpmt_render_page'
	);
}

/**
 * Tabs shown on the screen. Key = slug, used in ?tab= and as the template name.
 *
 * @return array
 */
function wpmt_get_tabs() {
	$tabs = array(
		'overview'     => array(
			'label' => __( 'Overview', 'wp-media-toolkit' ),
			'icon'  => 'dashicons-dashboard',
		),
		// "General Settings" (owner, 2026-12-25; was "Upload Rules"). Slug kept so old links still work.
		'upload-rules' => array(
			'label' => __( 'General Settings', 'wp-media-toolkit' ),
			'icon'  => 'dashicons-admin-settings',
		),
		'image-sizes'  => array(
			'label' => __( 'Image Sizes', 'wp-media-toolkit' ),
			'icon'  => 'dashicons-images-alt2',
		),
		'watermark'    => array(
			'label' => __( 'Watermark', 'wp-media-toolkit' ),
			'icon'  => 'dashicons-shield',
		),
		'webp'         => array(
			'label' => __( 'WebP Conversion', 'wp-media-toolkit' ),
			'icon'  => 'dashicons-update',
		),
		'icons'        => array(
			'label' => __( 'SVG & Icons', 'wp-media-toolkit' ),
			'icon'  => 'dashicons-art',
		),
		'tools'        => array(
			'label' => __( 'Tools', 'wp-media-toolkit' ),
			'icon'  => 'dashicons-admin-tools',
		),
	);

	/**
	 * Filters the tabs on the Media Toolkit screen.
	 *
	 * @param array $tabs slug => array( 'label', 'icon' ).
	 */
	$tabs = apply_filters( 'wpmt_tabs', $tabs );

	// Help (readme.txt) is always the last tab, after any added by the filter.
	$tabs['help'] = array(
		'label' => __( 'Help', 'wp-media-toolkit' ),
		'icon'  => 'dashicons-editor-help',
	);

	return $tabs;
}

/**
 * Currently selected tab slug (falls back to the first tab).
 *
 * @return string
 */
function wpmt_current_tab() {
	$tabs = wpmt_get_tabs();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
	$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	return isset( $tabs[ $tab ] ) ? $tab : (string) key( $tabs );
}

/**
 * URL of a tab, or of a section (sub-tab) inside it.
 *
 * @param string $tab     Tab slug.
 * @param string $section Optional section slug (see wpmt_render_sections()).
 * @return string
 */
function wpmt_tab_url( $tab, $section = '' ) {
	$args = array(
		'page' => WPMT_PAGE,
		'tab'  => $tab,
	);
	if ( '' !== $section ) {
		$args['section'] = $section;
	}
	return add_query_arg( $args, admin_url( 'upload.php' ) );
}

/**
 * Currently selected section of a tab, selected with ?section=slug (falls back to the first one).
 *
 * @param array $sections Section slug => label.
 * @return string
 */
function wpmt_current_section( $sections ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
	$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
	return isset( $sections[ $section ] ) ? $section : (string) key( $sections );
}

/**
 * Print the sections (horizontal sub-tabs) of a tab. Each one is a link (full page load),
 * so messages can link to a section and reloading keeps it open.
 *
 * Usage in a tab template:
 *   $sections = array( 'one' => __( 'One' ), 'two' => __( 'Two' ) );
 *   $current  = wpmt_current_section( $sections );
 *   wpmt_render_sections( 'my-tab', $sections, $current );
 *   then include the template of $current.
 *
 * @param string $tab      Tab slug.
 * @param array  $sections Section slug => label.
 * @param string $current  Current section slug.
 */
function wpmt_render_sections( $tab, $sections, $current ) {
	echo '<nav class="wpmt-subtabs" aria-label="' . esc_attr__( 'Sections', 'wp-media-toolkit' ) . '">';
	foreach ( $sections as $slug => $label ) {
		printf(
			'<a href="%1$s" class="wpmt-subtab%2$s"%3$s>%4$s</a>',
			esc_url( wpmt_tab_url( $tab, $slug ) ),
			$slug === $current ? ' is-active' : '',
			$slug === $current ? ' aria-current="page"' : '',
			esc_html( $label )
		);
	}
	echo '</nav>';
}

/**
 * Stop unless the user may manage the plugin and the nonce is valid.
 * Call at the start of every form/link handler.
 *
 * @param string $nonce_action Nonce action name.
 */
function wpmt_verify_request( $nonce_action ) {
	if ( ! current_user_can( wpmt_capability() ) ) {
		wp_die( esc_html__( 'You do not have permission to do this.', 'wp-media-toolkit' ), 403 );
	}
	check_admin_referer( $nonce_action );
}

/**
 * Go back to a tab (and section) and show a message (see wpmt_admin_messages()).
 *
 * @param string $tab     Tab slug.
 * @param string $message Message code.
 * @param string $section Optional section slug.
 */
function wpmt_redirect( $tab, $message = '', $section = '' ) {
	$url = wpmt_tab_url( $tab, $section );
	if ( $message ) {
		$url = add_query_arg( 'wpmt_msg', $message, $url );
	}
	wp_safe_redirect( $url );
	exit;
}

/**
 * Messages shown after an action. Code => array( type, text [, link text, link URL] ).
 * Type is a WordPress notice type: success, error, warning, info.
 * The optional link is printed after the text (e.g. to the Regenerate images section).
 *
 * @return array
 */
function wpmt_admin_messages() {
	$regenerate     = __( 'Regenerate images', 'wp-media-toolkit' );
	$regenerate_url = wpmt_tab_url( 'image-sizes', 'regenerate' );

	$messages = array(
		'saved'                 => array( 'success', __( 'Changes saved.', 'wp-media-toolkit' ) ),
		'sizes_saved'           => array( 'success', __( 'Changes saved. They apply to new uploads. To update images you already uploaded, use:', 'wp-media-toolkit' ), $regenerate, $regenerate_url ),
		'size_added'            => array( 'success', __( 'Image size added. To create it for images you already uploaded, use:', 'wp-media-toolkit' ), $regenerate, $regenerate_url ),
		'webp_saved'            => array( 'success', __( 'Changes saved. To create WebP copies for images you already uploaded, use:', 'wp-media-toolkit' ), __( 'Convert existing images', 'wp-media-toolkit' ), wpmt_tab_url( 'webp', 'convert' ) ),
		'watermark_saved'       => array( 'success', __( 'Changes saved. They apply to new uploads. To add or update the watermark on images you already uploaded, use:', 'wp-media-toolkit' ), __( 'Bulk watermark', 'wp-media-toolkit' ), wpmt_tab_url( 'watermark', 'bulk' ) ),
		'watermark_error_text'  => array( 'error', __( 'Please enter the watermark text. Nothing was saved.', 'wp-media-toolkit' ) ),
		'watermark_error_draw'  => array( 'error', __( 'The text watermark could not be created. Please make sure JavaScript is on and try again. Nothing was saved.', 'wp-media-toolkit' ) ),
		'watermark_error_image' => array( 'error', __( 'Please upload a watermark image. Nothing was saved.', 'wp-media-toolkit' ) ),
		'watermark_error_file'  => array( 'error', __( 'The watermark image could not be saved. Use a PNG, JPEG or WebP image, make sure JavaScript is on, and try again. Nothing was saved.', 'wp-media-toolkit' ) ),
		'icons_set_added'       => array( 'success', __( 'Icon set created.', 'wp-media-toolkit' ) ),
		'icons_set_renamed'     => array( 'success', __( 'Icon set renamed. Its folder and the icon addresses stay the same.', 'wp-media-toolkit' ) ),
		'icons_set_deleted'     => array( 'success', __( 'Icon set and its icons deleted.', 'wp-media-toolkit' ) ),
		'icons_moved'           => array( 'success', __( 'Icons moved. Their files stay where they are, so their addresses don\'t change.', 'wp-media-toolkit' ) ),
		'icons_deleted'         => array( 'success', __( 'Icons deleted.', 'wp-media-toolkit' ) ),
		'icons_error_set_name'  => array( 'error', __( 'Please enter a name that no other icon set uses.', 'wp-media-toolkit' ) ),
		'icons_error_zip'       => array( 'error', __( 'This server can\'t read or write ZIP files (the PHP "zip" extension is missing). Ask your hosting provider to turn it on.', 'wp-media-toolkit' ) ),
		'icons_error_import_file' => array( 'error', __( 'Please choose a .zip file to import (smaller than the server\'s upload limit).', 'wp-media-toolkit' ) ),
		'watermark_error_types' => array( 'error', __( 'Please choose at least one image type to watermark. Nothing was saved.', 'wp-media-toolkit' ) ),
		'size_deleted'          => array( 'success', __( 'Image size deleted.', 'wp-media-toolkit' ) ),
		'size_error_name'       => array( 'error', __( 'Please enter a name for the image size.', 'wp-media-toolkit' ) ),
		'size_error_exists'     => array( 'error', __( 'An image size with this name already exists. Please choose another name.', 'wp-media-toolkit' ) ),
		'size_error_dims'       => array( 'error', __( 'Please enter a width, a height, or both.', 'wp-media-toolkit' ) ),
		'rules_error_big_image' => array( 'error', __( 'Please enter the large-image limit in pixels, or choose another option. Nothing was saved.', 'wp-media-toolkit' ) ),
		'webp_error_types'      => array( 'error', __( 'Please choose at least one image type to convert, or turn off WebP conversion. Nothing was saved.', 'wp-media-toolkit' ) ),
		'webp_error_sizes'      => array( 'error', __( 'Please choose at least one size to convert, or turn off WebP conversion. Nothing was saved.', 'wp-media-toolkit' ) ),
		'import_done'           => array( 'success', __( 'Settings imported. If image sizes changed, update images you already uploaded with:', 'wp-media-toolkit' ), $regenerate, $regenerate_url ),
		'import_error_file'     => array( 'error', __( 'Please choose a settings file (.json, at most 512 KB) to import.', 'wp-media-toolkit' ) ),
		'import_error_invalid'  => array( 'error', __( 'This file is not a Media Toolkit settings file. Nothing was imported.', 'wp-media-toolkit' ) ),
		'import_error_none'     => array( 'error', __( 'Nothing was imported: tick at least one part that is in the file.', 'wp-media-toolkit' ) ),
		'rules_error_dims'      => array( 'error', __( 'The minimum width or height can\'t be larger than the maximum. Nothing was saved.', 'wp-media-toolkit' ) ),
	);

	/**
	 * Filters the messages shown on the Media Toolkit screen.
	 *
	 * @param array $messages code => array( type, text [, link text, link URL] ).
	 */
	return apply_filters( 'wpmt_admin_messages', $messages );
}

/**
 * Print the message named in ?wpmt_msg=, if any.
 * Other plugins' notices are hidden on this screen, so ours are printed here directly.
 */
function wpmt_render_message() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a message to display.
	$code     = isset( $_GET['wpmt_msg'] ) ? sanitize_key( wp_unslash( $_GET['wpmt_msg'] ) ) : '';
	$messages = wpmt_admin_messages();
	if ( ! isset( $messages[ $code ] ) ) {
		return;
	}
	$message = $messages[ $code ];

	printf(
		'<div class="notice notice-%1$s is-dismissible"><p>%2$s',
		esc_attr( $message[0] ),
		esc_html( $message[1] )
	);
	if ( ! empty( $message[2] ) && ! empty( $message[3] ) ) {
		printf( ' <a href="%1$s">%2$s</a>', esc_url( $message[3] ), esc_html( $message[2] ) );
	}
	echo '</p></div>';
}

/**
 * Load CSS/JS only on our screen.
 *
 * @param string $hook Current admin page hook.
 */
function wpmt_admin_assets( $hook ) {
	if ( 'media_page_' . WPMT_PAGE !== $hook ) {
		return;
	}
	wp_enqueue_style( 'wpmt-admin', WPMT_URL . 'admin/css/admin.css', array(), WPMT_VERSION );
	wp_enqueue_script( 'wpmt-admin', WPMT_URL . 'admin/js/admin.js', array(), WPMT_VERSION, true );
}

/**
 * Render the screen.
 */
function wpmt_render_page() {
	if ( ! current_user_can( wpmt_capability() ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-media-toolkit' ) );
	}

	// Replace file page (?wpmt_replace={ID}, admin/media-replace.php): its own page, without the tabs.
	$replace_id = function_exists( 'wpmt_replace_requested_id' ) ? wpmt_replace_requested_id() : 0;
	if ( $replace_id ) {
		if ( ! wpmt_replace_supported( $replace_id ) ) {
			wp_die( esc_html__( 'This file can\'t be replaced here (only images you may edit; not SVG files or library icons).', 'wp-media-toolkit' ) );
		}
		include WPMT_PATH . 'admin/views/replace.php';
		return;
	}

	$tabs       = wpmt_get_tabs();
	$active_tab = wpmt_current_tab();

	include WPMT_PATH . 'admin/views/page.php';
}
