<?php
/**
 * Image edit screen (Media > Library > Edit, post.php?post=ID&action=edit for an image):
 * - "Image tools" box in the sidebar: status (sizes, WebP, watermark), the "Don't add a watermark" switch,
 *   buttons for Regenerate sizes, watermark (#27) and WebP (#28) on this image (admin/media-single-actions.php),
 *   and "Files & sizes", which opens the files table in a popup (admin/media-files-popup.php).
 * - The "Don't add a watermark" field WordPress shows at the bottom of this screen is left out here
 *   (admin/media-watermark.php); the grid view's image pop-up keeps it.
 * - Styles (admin/css/attachment-edit.css): wider sidebar and a cleaner layout.
 *
 * The box is shown to users with wpmt_capability(), for JPEG/PNG/GIF/WebP/AVIF images (not SVG or icons),
 * and refreshed by admin/js/media-library.js after an action (wpmt_media_refresh_parts()).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes_attachment', 'wpmt_attachment_meta_boxes' );
add_action( 'admin_enqueue_scripts', 'wpmt_attachment_edit_assets' );

/**
 * Is this an image the box is for?
 *
 * @param int $attachment_id Attachment ID.
 * @return bool
 */
function wpmt_attachment_edit_supported( $attachment_id ) {
	return current_user_can( wpmt_capability() )
		&& wp_attachment_is_image( $attachment_id )
		&& 'image/svg+xml' !== get_post_mime_type( $attachment_id )
		&& ! wpmt_icons_is_icon( $attachment_id );
}

/**
 * Register the "Image tools" box.
 *
 * @param WP_Post $post Attachment.
 */
function wpmt_attachment_meta_boxes( $post ) {
	if ( wpmt_attachment_edit_supported( $post->ID ) ) {
		add_meta_box( 'wpmt-image-tools', __( 'Image tools', 'wp-media-toolkit' ), 'wpmt_attachment_tools_box', 'attachment', 'side', 'default' );
	}
}

/**
 * Styles (wider sidebar, layout, popup) and the actions script, on the image edit screen only.
 *
 * @param string $hook Current admin page hook.
 */
function wpmt_attachment_edit_assets( $hook ) {
	$screen = get_current_screen();
	if ( 'post.php' !== $hook || ! $screen || 'attachment' !== $screen->post_type ) {
		return;
	}
	wp_enqueue_style( 'wpmt-media-library', WPMT_URL . 'admin/css/media-library.css', array(), WPMT_VERSION );
	wp_enqueue_style( 'wpmt-attachment-edit', WPMT_URL . 'admin/css/attachment-edit.css', array( 'wpmt-media-library' ), WPMT_VERSION );
	if ( current_user_can( wpmt_capability() ) ) {
		wpmt_media_library_script();
	}
}

/**
 * Print the "Image tools" box.
 *
 * @param WP_Post $post Attachment.
 */
function wpmt_attachment_tools_box( $post ) {
	echo '<div class="wpmt-tools-wrap">';
	echo '<div data-wpmt-box="tools">' . wpmt_attachment_tools_html( $post->ID ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built.
	echo '<p class="wpmt-row-status" role="status" hidden></p>';
	echo '</div>';
}

/**
 * Inside of the "Image tools" box: status lines, the watermark switch, buttons.
 *
 * @param int $attachment_id Attachment ID.
 * @return string HTML (escaped).
 */
function wpmt_attachment_tools_html( $attachment_id ) {
	$post = get_post( $attachment_id );
	if ( ! $post || ! wpmt_attachment_edit_supported( $attachment_id ) ) {
		return '';
	}

	$meta    = wp_get_attachment_metadata( $attachment_id );
	$sizes   = ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ? count( $meta['sizes'] ) : 0;
	$enabled = count( wp_list_filter( wpmt_image_sizes_list(), array( 'enabled' => true ) ) );

	ob_start();
	wpmt_media_webp_column_content( 'wpmt_webp', $attachment_id );
	$webp = ob_get_clean();

	$rows = array(
		array(
			__( 'Sizes', 'wp-media-toolkit' ),
			esc_html(
				sprintf(
					/* translators: 1: number of sizes created, 2: number of sizes turned on. */
					__( '%1$s of %2$s created', 'wp-media-toolkit' ),
					number_format_i18n( $sizes ),
					number_format_i18n( $enabled )
				)
			),
		),
		array( __( 'WebP', 'wp-media-toolkit' ), wp_kses_post( $webp ) ),
		array( __( 'Watermark', 'wp-media-toolkit' ), wp_kses_post( wpmt_media_watermark_status_html( $attachment_id ) ) ),
	);

	$html = '<dl class="wpmt-tools-status">';
	foreach ( $rows as $row ) {
		$html .= '<dt>' . esc_html( $row[0] ) . '</dt><dd>' . $row[1] . '</dd>';
	}
	$html .= '</dl>';

	$available = wpmt_media_single_available( $attachment_id );
	$html     .= wpmt_attachment_watermark_switch( $attachment_id, $available );

	$buttons = array();
	if ( wpmt_media_can_regenerate( $attachment_id ) ) {
		$buttons[] = wpmt_media_regenerate_link( $post, 'button' );
	}
	$actions = wpmt_media_single_actions();
	foreach ( $available as $action ) {
		if ( '' === $actions[ $action ]['slot'] ) {
			continue; // The switch, not a button.
		}
		$danger    = in_array( $action, array( 'wm_remove', 'webp_delete' ), true ) ? ' wpmt-button-danger' : '';
		$buttons[] = wpmt_media_single_link( $action, $attachment_id, 'button' . $danger );
	}
	$replace = function_exists( 'wpmt_media_replace_link' ) ? wpmt_media_replace_link( $attachment_id, 'button' ) : '';
	if ( '' !== $replace ) {
		$buttons[] = $replace;
	}
	$buttons[] = wpmt_media_files_link( $attachment_id, 'button wpmt-button-wide' );
	$html     .= '<div class="wpmt-tools-actions">' . implode( '', $buttons ) . '</div>';

	// Why the watermark buttons are missing, with a link to fix it.
	if ( array_key_exists( get_post_mime_type( $attachment_id ), wpmt_watermark_types() ) && ! wpmt_watermark_ready() ) {
		$html .= sprintf(
			'<p class="wpmt-tools-note">%1$s <a href="%2$s">%3$s</a></p>',
			esc_html( wpmt_watermark_not_ready_message() ),
			esc_url( wpmt_tab_url( 'watermark' ) ),
			esc_html__( 'Set it up', 'wp-media-toolkit' )
		);
	}

	$html .= sprintf(
		'<p class="wpmt-tools-more"><a href="%1$s">%2$s</a></p>',
		esc_url( wpmt_tab_url( 'overview' ) ),
		esc_html__( 'Media Toolkit settings', 'wp-media-toolkit' )
	);
	return $html;
}

/**
 * The "Don't add a watermark" switch. It saves at once (no need to press Update). Turning it on asks first
 * when the image has a watermark, because the watermark is then removed.
 *
 * @param int      $attachment_id Attachment ID.
 * @param string[] $available     Available actions (wm_exclude = switch off, wm_include = switch on).
 * @return string HTML ('' when the watermark is not in use or the type can't get one).
 */
function wpmt_attachment_watermark_switch( $attachment_id, $available ) {
	$on  = in_array( 'wm_include', $available, true );
	$off = in_array( 'wm_exclude', $available, true );
	if ( ! $on && ! $off ) {
		return '';
	}
	$actions = wpmt_media_single_actions();

	return sprintf(
		'<label class="wpmt-tools-switch"><span class="wpmt-switch"><input type="checkbox" class="wpmt-media-toggle" data-id="%1$d" data-nonce="%2$s" data-busy="%3$s"%4$s%5$s><span class="wpmt-switch-slider" aria-hidden="true"></span></span><span class="wpmt-tools-switch-label">%6$s<span class="wpmt-original">%7$s</span></span></label>',
		(int) $attachment_id,
		esc_attr( wp_create_nonce( 'wpmt_media_action_' . $attachment_id ) ),
		esc_attr( $actions['wm_exclude']['busy'] ),
		checked( $on, true, false ),
		wpmt_watermark_is_applied( $attachment_id ) ? ' data-wpmt-confirm="' . esc_attr( $actions['wm_exclude']['confirm'] ) . '"' : '',
		esc_html( $actions['wm_exclude']['label'] ),
		esc_html__( 'Keeps this image clean, also in bulk watermarking.', 'wp-media-toolkit' )
	);
}
