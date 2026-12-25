<?php
/**
 * Replace an image file (roadmap #35): buttons, screen and form handler. The work: admin/media-replace-run.php.
 *
 * - "Replace file" button: Media Library list (action bar, slot 'wpmt_replace'), the Image tools box on the edit
 *   screen, and the attachment details pop-up (grid view).
 * - The button opens a page of the Media Toolkit screen: Media > Media Toolkit with ?wpmt_replace={ID}
 *   (admin/views/replace.php): current image, what is kept, a file field. Plain form, works without JavaScript.
 * - The form posts to admin-post.php (action wpmt_replace_file, nonce wpmt_replace_{ID}); the result is kept for the
 *   user for a minute (transient) and shown on the same page.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'media_row_actions', 'wpmt_media_replace_row_action', 13, 2 );
add_filter( 'attachment_fields_to_edit', 'wpmt_media_replace_field', 12, 2 );
add_action( 'admin_post_wpmt_replace_file', 'wpmt_handle_replace_file' );

/**
 * Address of the Replace page for an image.
 *
 * @param int $attachment_id Attachment ID.
 * @return string
 */
function wpmt_replace_url( $attachment_id ) {
	return add_query_arg(
		array(
			'page'         => WPMT_PAGE,
			'wpmt_replace' => (int) $attachment_id,
		),
		admin_url( 'upload.php' )
	);
}

/**
 * The image asked for in ?wpmt_replace=, or 0.
 *
 * @return int
 */
function wpmt_replace_requested_id() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: picks the page to show.
	return isset( $_GET['wpmt_replace'] ) ? absint( $_GET['wpmt_replace'] ) : 0;
}

/**
 * "Replace file" link/button.
 *
 * @param int    $attachment_id Attachment ID.
 * @param string $class         CSS classes (e.g. 'button').
 * @return string HTML, or '' when the image can't be replaced.
 */
function wpmt_media_replace_link( $attachment_id, $class = '' ) {
	if ( ! wpmt_replace_supported( $attachment_id ) ) {
		return '';
	}
	return sprintf(
		'<a href="%1$s" class="%2$s" data-slot="wpmt_replace" title="%3$s">%4$s</a>',
		esc_url( wpmt_replace_url( $attachment_id ) ),
		esc_attr( trim( 'wpmt-replace-link ' . $class ) ),
		esc_attr__( 'Upload a new version of this image. Its address and every place it is used stay the same.', 'wp-media-toolkit' ),
		esc_html__( 'Replace file', 'wp-media-toolkit' )
	);
}

/**
 * Media Library list: "Replace file" in the action bar.
 *
 * @param array   $actions Row actions.
 * @param WP_Post $post    Attachment.
 * @return array
 */
function wpmt_media_replace_row_action( $actions, $post ) {
	$link = wpmt_media_replace_link( $post->ID );
	if ( '' !== $link ) {
		$actions['wpmt_replace'] = $link;
	}
	return $actions;
}

/**
 * Attachment details pop-up (grid view): a "Replace file" link. Not on the edit screen (the Image tools box has it).
 *
 * @param array   $fields Fields.
 * @param WP_Post $post   Attachment.
 * @return array
 */
function wpmt_media_replace_field( $fields, $post ) {
	global $pagenow;
	if ( 'post.php' === $pagenow ) {
		return $fields;
	}
	$link = wpmt_media_replace_link( $post->ID, 'button' );
	if ( '' !== $link ) {
		$fields['wpmt_replace'] = array(
			'label' => __( 'Replace', 'wp-media-toolkit' ),
			'input' => 'html',
			'html'  => $link,
			'helps' => __( 'Same address, same places on your site; new picture.', 'wp-media-toolkit' ),
		);
	}
	return $fields;
}

/**
 * Handle the form: replace, then back to the page with the result.
 */
function wpmt_handle_replace_file() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in wpmt_verify_request().
	$id = isset( $_POST['attachment_id'] ) ? absint( $_POST['attachment_id'] ) : 0;
	wpmt_verify_request( 'wpmt_replace_' . $id );

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- File upload array, checked in wpmt_replace_attachment().
	$upload = isset( $_FILES['wpmt_file'] ) && is_array( $_FILES['wpmt_file'] ) ? $_FILES['wpmt_file'] : array();
	// phpcs:enable

	$result = wpmt_replace_attachment( $id, $upload );
	set_transient( 'wpmt_replace_result_' . get_current_user_id(), $result + array( 'id' => $id ), MINUTE_IN_SECONDS );

	wp_safe_redirect( add_query_arg( 'wpmt_replaced', 'done' === $result['status'] ? '1' : '0', wpmt_replace_url( $id ) ) );
	exit;
}

/**
 * The result of the last replace of this image by this user (shown once), or null.
 *
 * @param int $attachment_id Attachment ID.
 * @return array|null
 */
function wpmt_replace_take_result( $attachment_id ) {
	$key    = 'wpmt_replace_result_' . get_current_user_id();
	$result = get_transient( $key );
	if ( ! is_array( $result ) || (int) $result['id'] !== (int) $attachment_id ) {
		return null;
	}
	delete_transient( $key );
	return $result;
}
