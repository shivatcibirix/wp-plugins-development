<?php
/**
 * Media Library list view: "Regenerate sizes" row action on a single image (roadmap #12), with a tooltip
 * (title) that says what it does for this image (wpmt_media_regenerate_help()).
 *
 * Re-creates all sizes of that image with wpmt_regenerate_image() (includes/regenerate.php), so the same rules apply
 * as in bulk: turned-off sizes are skipped, no files are deleted, and WebP copies are made if WebP is on.
 *
 * The link works without JavaScript (admin-post.php, then back to the list with a notice).
 * With JavaScript (admin/js/media-library.js) it runs over AJAX and shows the result under the file name.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'media_row_actions', 'wpmt_media_regenerate_row_action', 10, 2 );
add_action( 'admin_post_wpmt_regenerate_single', 'wpmt_handle_regenerate_single' );
add_action( 'wp_ajax_wpmt_regenerate_single', 'wpmt_ajax_regenerate_single' );
add_action( 'admin_notices', 'wpmt_media_regenerate_notice' );
add_action( 'admin_enqueue_scripts', 'wpmt_media_regenerate_assets' );
add_filter( 'removable_query_args', 'wpmt_media_regenerate_removable_args' );

/**
 * Can the current user regenerate this attachment, and can the server resize it?
 *
 * @param int $attachment_id Attachment ID.
 * @return bool
 */
function wpmt_media_can_regenerate( $attachment_id ) {
	$mime = get_post_mime_type( $attachment_id );

	return current_user_can( wpmt_capability() )
		&& current_user_can( 'edit_post', $attachment_id )
		&& wp_attachment_is_image( $attachment_id )
		&& 'image/svg+xml' !== $mime
		&& wp_image_editor_supports( array( 'mime_type' => $mime ) );
}

/**
 * What "Regenerate sizes" does for this image, in one or two sentences (tooltip and screen-reader label).
 *
 * @param int $attachment_id Attachment ID.
 * @return string
 */
function wpmt_media_regenerate_help( $attachment_id ) {
	static $webp = null;
	if ( null === $webp ) {
		$webp = wpmt_webp_settings()['enabled'] && wpmt_webp_server_supported();
	}

	$help = __( 'Creates the smaller copies of this image again (Thumbnail, Medium, Large and the other sizes) from the uploaded file, with the current Image Sizes settings. Sizes that are turned off are skipped, and no files are deleted.', 'wp-media-toolkit' );
	if ( $webp ) {
		$help .= ' ' . __( 'Its WebP copies are made again.', 'wp-media-toolkit' );
	}
	if ( wpmt_watermark_is_applied( $attachment_id ) ) {
		$help .= ' ' . __( 'The watermark is kept.', 'wp-media-toolkit' );
	}
	$help .= ' ' . __( 'Use it after changing image sizes, or when a size is missing or looks wrong.', 'wp-media-toolkit' );
	return $help;
}

/**
 * Add "Regenerate sizes" to the row actions of images.
 *
 * @param array   $actions Action key => link HTML.
 * @param WP_Post $post    Attachment.
 * @return array
 */
function wpmt_media_regenerate_row_action( $actions, $post ) {
	if ( wpmt_media_can_regenerate( $post->ID ) ) {
		$actions['wpmt_regenerate'] = wpmt_media_regenerate_link( $post );
	}
	return $actions;
}

/**
 * The "Regenerate" link (also used as a button in the image edit screen's "Image tools" box).
 *
 * @param WP_Post $post  Attachment.
 * @param string  $class Extra classes, e.g. 'button'.
 * @return string HTML.
 */
function wpmt_media_regenerate_link( $post, $class = '' ) {
	$url = wp_nonce_url(
		add_query_arg(
			array(
				'action' => 'wpmt_regenerate_single',
				'id'     => $post->ID,
			),
			admin_url( 'admin-post.php' )
		),
		'wpmt_regenerate_' . $post->ID
	);

	return sprintf(
		'<a href="%1$s" class="%7$s" data-id="%2$d" data-nonce="%3$s" title="%4$s" aria-label="%5$s">%6$s</a>',
		esc_url( $url ),
		(int) $post->ID,
		esc_attr( wp_create_nonce( 'wpmt_regenerate_' . $post->ID ) ),
		esc_attr( wpmt_media_regenerate_help( $post->ID ) ),
		/* translators: 1: image title, 2: what the action does. */
		esc_attr( sprintf( __( 'Regenerate the sizes of “%1$s”. %2$s', 'wp-media-toolkit' ), get_the_title( $post ), wpmt_media_regenerate_help( $post->ID ) ) ),
		esc_html__( 'Regenerate sizes', 'wp-media-toolkit' ),
		esc_attr( trim( 'wpmt-regenerate-link ' . $class ) )
	);
}

/**
 * Regenerate one image after the permission checks. Stops the request if they fail.
 *
 * @param int $attachment_id Attachment ID.
 * @return array See wpmt_regenerate_image().
 */
function wpmt_media_regenerate_run( $attachment_id ) {
	if ( ! $attachment_id || ! wpmt_media_can_regenerate( $attachment_id ) ) {
		return array(
			'status'  => 'error',
			'message' => __( 'This image can\'t be regenerated.', 'wp-media-toolkit' ),
		);
	}
	return wpmt_regenerate_image( $attachment_id, array( 'mode' => 'all' ) );
}

/**
 * Without JavaScript: regenerate, then go back to the list with ?wpmt_regenerated=done|error.
 */
function wpmt_handle_regenerate_single() {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	check_admin_referer( 'wpmt_regenerate_' . $id );

	$result = wpmt_media_regenerate_run( $id );
	$back   = wp_get_referer() ? wp_get_referer() : admin_url( 'upload.php' );

	wp_safe_redirect( add_query_arg( 'wpmt_regenerated', 'error' === $result['status'] ? 'error' : 'done', $back ) );
	exit;
}

/**
 * With JavaScript: regenerate and answer with a message.
 */
function wpmt_ajax_regenerate_single() {
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	check_ajax_referer( 'wpmt_regenerate_' . $id, 'nonce' );

	$started = microtime( true );
	$result  = wpmt_media_regenerate_run( $id );
	$seconds = microtime( true ) - $started;

	if ( 'error' === $result['status'] ) {
		wp_send_json_error( array( 'message' => $result['message'] ? $result['message'] : __( 'The image could not be regenerated.', 'wp-media-toolkit' ) ) );
	}

	// Say how long it took, and how much of that was WebP, so slow servers are easy to spot.
	$webp    = function_exists( 'wpmt_webp_timer' ) ? wpmt_webp_timer() : 0;
	$message = sprintf(
		/* translators: %s: seconds, e.g. 2.4 */
		__( 'Sizes regenerated in %s s.', 'wp-media-toolkit' ),
		number_format_i18n( $seconds, 1 )
	);
	if ( $webp > 0 ) {
		$message .= ' ' . sprintf(
			/* translators: %s: seconds, e.g. 1.2 */
			__( '(WebP copies: %s s)', 'wp-media-toolkit' ),
			number_format_i18n( $webp, 1 )
		);
	}
	// New files: the edit screen's boxes and the list's WebP/watermark columns are refreshed too.
	$parts = function_exists( 'wpmt_media_refresh_parts' ) ? wpmt_media_refresh_parts( $id ) : array();
	wp_send_json_success( array_merge( array( 'message' => $message ), $parts ) );
}

/**
 * Notice on the Media Library after the no-JavaScript link.
 */
function wpmt_media_regenerate_notice() {
	$screen = get_current_screen();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a message to display.
	$status = isset( $_GET['wpmt_regenerated'] ) ? sanitize_key( wp_unslash( $_GET['wpmt_regenerated'] ) ) : '';
	if ( ! $screen || 'upload' !== $screen->id || '' === $status ) {
		return;
	}

	if ( 'done' === $status ) {
		echo '<div class="notice notice-success is-dismissible wpmt-msg"><p>' . esc_html__( 'Image sizes regenerated.', 'wp-media-toolkit' ) . '</p></div>';
	} else {
		echo '<div class="notice notice-error is-dismissible wpmt-msg"><p>' . esc_html__( 'The image could not be regenerated.', 'wp-media-toolkit' ) . '</p></div>';
	}
}

/**
 * Remove ?wpmt_regenerated from the address bar after the notice is shown.
 *
 * @param string[] $args Query args WordPress removes.
 * @return string[]
 */
function wpmt_media_regenerate_removable_args( $args ) {
	$args[] = 'wpmt_regenerated';
	return $args;
}

/**
 * Script for the AJAX links, on the Media Library screen.
 *
 * @param string $hook Current admin page hook.
 */
function wpmt_media_regenerate_assets( $hook ) {
	if ( 'upload.php' !== $hook || ! current_user_can( wpmt_capability() ) ) {
		return;
	}
	wpmt_media_library_script();
}

/**
 * Load admin/js/media-library.js with its texts: Regenerate, the single-image actions (watermark, WebP)
 * and the Files & sizes popup.
 * Used by the Media Library and the image edit screen (admin/attachment-edit.php).
 */
function wpmt_media_library_script() {
	wp_enqueue_script( 'wpmt-media-library', WPMT_URL . 'admin/js/media-library.js', array(), WPMT_VERSION, true );
	wp_localize_script(
		'wpmt-media-library',
		'wpmtMediaLibrary',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'i18n'    => array(
				'working'    => __( 'Regenerating...', 'wp-media-toolkit' ),
				'busy'       => __( 'Regenerating sizes and WebP copies...', 'wp-media-toolkit' ),
				'failed'     => __( 'The image could not be regenerated.', 'wp-media-toolkit' ),
				'error'      => __( 'Something went wrong. Please try again.', 'wp-media-toolkit' ),
				'filesTitle' => __( 'Files and sizes', 'wp-media-toolkit' ),
				'close'      => __( 'Close', 'wp-media-toolkit' ),
				'loading'    => __( 'Loading...', 'wp-media-toolkit' ),
				'loadError'  => __( 'The files could not be loaded. Please try again.', 'wp-media-toolkit' ),
			),
		)
	);
}
