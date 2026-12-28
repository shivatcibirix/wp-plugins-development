<?php
/**
 * Find duplicate images (roadmap #37), admin side: where each copy is used (admin/usage.php), and deleting a copy.
 * Fingerprints and groups: includes/duplicates.php. Screen: Tools > Duplicate images (admin/views/parts/tools-duplicates.php).
 *
 * Deleting is one copy at a time, after the admin has looked at the group (never automatic); a copy that is used
 * somewhere asks a stronger question first. Delete = WordPress' wp_delete_attachment() (all files of that copy).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_wpmt_dup_delete', 'wpmt_handle_dup_delete' );
add_filter( 'wpmt_admin_messages', 'wpmt_dup_messages' );

/**
 * Where a copy is used (admin/usage.php), plus the post it was uploaded to (shown for information: being attached to a post
 * doesn't mean the post shows it).
 *
 * @param int $attachment_id Attachment ID.
 * @return string[] Empty = not found anywhere.
 */
function wpmt_dup_usage( $attachment_id ) {
	$uses = wpmt_usage_find( $attachment_id );
	if ( ! $uses ) {
		return array();
	}
	$parent = (int) wp_get_post_parent_id( $attachment_id );
	if ( $parent && 'trash' !== get_post_status( $parent ) ) {
		/* translators: %s: post title. */
		$uses[] = sprintf( __( 'Uploaded to "%s"', 'wp-media-toolkit' ), get_the_title( $parent ) );
	}
	return $uses;
}

/**
 * Address of the Delete link for one copy.
 *
 * @param int $attachment_id Attachment ID.
 * @return string
 */
function wpmt_dup_delete_url( $attachment_id ) {
	return wp_nonce_url(
		add_query_arg(
			array(
				'action' => 'wpmt_dup_delete',
				'id'     => (int) $attachment_id,
			),
			admin_url( 'admin-post.php' )
		),
		'wpmt_dup_delete_' . (int) $attachment_id
	);
}

/**
 * Delete one copy, then back to the list.
 */
function wpmt_handle_dup_delete() {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	wpmt_verify_request( 'wpmt_dup_delete_' . $id );

	if ( ! $id || 'attachment' !== get_post_type( $id ) || ! current_user_can( 'delete_post', $id ) ) {
		wpmt_redirect( 'tools', 'dup_error_delete', 'duplicates' );
	}
	wpmt_redirect( 'tools', wp_delete_attachment( $id, true ) ? 'dup_deleted' : 'dup_error_delete', 'duplicates' );
}

/**
 * Messages of the Duplicate images section.
 *
 * @param array $messages Messages.
 * @return array
 */
function wpmt_dup_messages( $messages ) {
	$messages['dup_deleted']      = array( 'success', __( 'Copy deleted, with all its files.', 'wp-media-toolkit' ) );
	$messages['dup_error_delete'] = array( 'error', __( 'This copy could not be deleted.', 'wp-media-toolkit' ) );
	return $messages;
}
