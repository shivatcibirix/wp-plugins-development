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
add_action( 'admin_enqueue_scripts', 'wpmt_quiet_screen_assets' );
add_filter( 'admin_body_class', 'wpmt_quiet_screen_body_class' );
// Last, so notices other plugins add during in_admin_header are removed too.
add_action( 'in_admin_header', 'wpmt_hide_other_notices', PHP_INT_MAX );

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
 * Is this one of the screens where other plugins' messages are hidden? Media > Media Toolkit, WordPress' own
 * screens for our taxonomies: Media > Folders and Media > Image Groups (list and edit a term), and (owner 2026-12-29)
 * the Media Library (upload.php, list and grid), Media > Add New (media-new.php) and the edit screen of a media file.
 *
 * @return bool
 */
function wpmt_is_quiet_screen() {
	if ( wpmt_is_plugin_screen() ) {
		return true;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen ) {
		return false;
	}
	if ( in_array( $screen->base, array( 'upload', 'media' ), true ) ) {
		return true;
	}
	if ( 'post' === $screen->base && 'attachment' === $screen->post_type ) {
		return true;
	}
	return in_array( $screen->base, array( 'edit-tags', 'term' ), true )
		&& in_array( $screen->taxonomy, array( WPMT_GROUP_TAX, WPMT_FOLDER_TAX ), true );
}

/**
 * Body class "wpmt-quiet" on those screens (used by admin/css/quiet-screens.css).
 *
 * @param string $classes Space-separated classes.
 * @return string
 */
function wpmt_quiet_screen_body_class( $classes ) {
	return wpmt_is_quiet_screen() ? $classes . ' wpmt-quiet ' : $classes;
}

/**
 * The CSS safety net for messages printed outside WordPress' notice hooks.
 */
function wpmt_quiet_screen_assets() {
	if ( wpmt_is_quiet_screen() ) {
		wp_enqueue_style( 'wpmt-quiet-screens', WPMT_URL . 'admin/css/quiet-screens.css', array(), WPMT_VERSION );
	}
}

/**
 * Hide admin notices from other plugins (and core) on our screens, so they stay clean.
 * The plugin's own admin_notices callbacks (functions named wpmt_*: bulk action, Regenerate and watermark messages on
 * the Media Library) are kept. All of the plugin's non-inline messages on these screens need the class "wpmt-msg".
 */
function wpmt_hide_other_notices() {
	if ( ! wpmt_is_quiet_screen() ) {
		return;
	}
	$own = wpmt_own_notice_callbacks( 'admin_notices' );
	remove_all_actions( 'admin_notices' );
	foreach ( $own as $callback ) {
		add_action( 'admin_notices', $callback[0], $callback[1], $callback[2] );
	}
	remove_all_actions( 'all_admin_notices' );
	remove_all_actions( 'network_admin_notices' );
	remove_all_actions( 'user_admin_notices' );
	add_action( 'admin_notices', 'wpmt_quiet_screen_notices' );
}

/**
 * The plugin's own callbacks on a notice hook: functions whose name starts with "wpmt_".
 *
 * @param string $hook Hook name, e.g. 'admin_notices'.
 * @return array[] array( function name, priority, accepted args ).
 */
function wpmt_own_notice_callbacks( $hook ) {
	global $wp_filter;
	$own = array();
	if ( empty( $wp_filter[ $hook ] ) || ! isset( $wp_filter[ $hook ]->callbacks ) ) {
		return $own;
	}
	foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
		foreach ( $callbacks as $callback ) {
			if ( is_string( $callback['function'] ) && 0 === strpos( $callback['function'], 'wpmt_' ) ) {
				$own[] = array( $callback['function'], $priority, $callback['accepted_args'] );
			}
		}
	}
	return $own;
}

/**
 * The plugin's own notes for the top of a screen (full width under the heading: WordPress moves non-inline notices
 * there). Print one with the 'wpmt_screen_notices' action; give it the class "wpmt-msg" (admin/css/quiet-screens.css).
 */
function wpmt_quiet_screen_notices() {
	do_action( 'wpmt_screen_notices', get_current_screen() );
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
		// Roadmap #38. Owner (2026-12-28): in the menu now, marked "Coming soon"; the conversion comes later.
		'avif'         => array(
			'label' => __( 'AVIF Conversion', 'wp-media-toolkit' ),
			'icon'  => 'dashicons-format-image',
			'badge' => __( 'Coming soon', 'wp-media-toolkit' ),
		),
		// Owner (2026-12-29): a guide to CDNs, marked "Coming soon"; nothing is sent to a CDN yet.
		'cdn'          => array(
			'label' => __( 'CDN', 'wp-media-toolkit' ),
			'icon'  => 'dashicons-cloud',
			'badge' => __( 'Coming soon', 'wp-media-toolkit' ),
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
	 * @param array $tabs slug => array( 'label', 'icon' [, 'badge' => short text shown next to the label] ).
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
		// The link opens Bulk watermark with "Update all to the current settings" already chosen (owner, 2026-12-28).
		'watermark_saved'       => array( 'success', __( 'Changes saved. They apply to new uploads. To apply them to images you already uploaded, use:', 'wp-media-toolkit' ), __( 'Update existing images', 'wp-media-toolkit' ), add_query_arg( 'wpmt_mode', 'update', wpmt_tab_url( 'watermark', 'bulk' ) ) ),
		'watermark_error_text'  => array( 'error', __( 'Please enter the watermark text. Nothing was saved.', 'wp-media-toolkit' ) ),
		'watermark_error_draw'  => array( 'error', __( 'The text watermark could not be created. Please make sure JavaScript is on and try again. Nothing was saved.', 'wp-media-toolkit' ) ),
		'watermark_error_image' => array( 'error', __( 'Please upload a watermark image. Nothing was saved.', 'wp-media-toolkit' ) ),
		'backup_protected'      => array( 'success', __( 'The folders of the clean copies are protected.', 'wp-media-toolkit' ) ),
		'backup_protect_failed' => array( 'error', __( 'Some protection files could not be written (check the permissions of uploads/wp-media-toolkit/).', 'wp-media-toolkit' ) ),
		'backup_checked'        => array( 'info', __( 'Test from the web finished. The result is shown under "Protection of the clean copies".', 'wp-media-toolkit' ), __( 'See the result', 'wp-media-toolkit' ), wpmt_tab_url( 'watermark', 'bulk' ) . '#wpmt-protect' ),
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
		'<div class="notice notice-%1$s is-dismissible wpmt-msg"><p>%2$s',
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
