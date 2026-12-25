<?php
/**
 * Watermark warnings (owner's request, 2026-12-25): say why the watermark was not added.
 *
 * - wpmt_watermark_not_ready_message(): why no watermark can be added at all (no GD, nothing chosen,
 *   text watermark not created yet), or ''. Used by the Watermark tab, the Media Library notice and the Image tools box.
 * - wpmt_watermark_note_skip(): remembers new uploads that were skipped, per user, so the Media Library can show
 *   them once (admin/watermark-warnings.php). Only for users who can change the settings, and only when the
 *   setting 'warn_skipped' is on (default on).
 *
 * Stored in a transient per user: 'wpmt_wm_skipped_{user ID}' => array( attachment ID => reason code ), the
 * 20 newest, kept 1 day. Reason codes: wpmt_watermark_skip_labels() + 'not_ready'.
 * Reasons that are on purpose (site images, icons, excluded) and types that can never get a watermark (GIF, SVG...)
 * are not reported. Files uploaded at the same time may overwrite each other's entry (no lock): the list can be short.
 *
 * Loaded on every request (uploads can happen outside the admin, e.g. the REST API).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Why no watermark can be added at all, or '' when one is ready.
 *
 * @return string
 */
function wpmt_watermark_not_ready_message() {
	if ( ! wpmt_watermark_gd_supported() ) {
		return __( 'This server has no GD image library, which the watermark needs. Ask your hosting provider to turn on the PHP "gd" extension.', 'wp-media-toolkit' );
	}
	if ( '' !== wpmt_watermark_mark_file() ) {
		return '';
	}

	$settings = wpmt_watermark_settings();
	if ( 'image' === $settings['type'] ) {
		return $settings['image_file'] || $settings['image_id']
			? __( 'The watermark image file is missing. Upload the watermark image again and save.', 'wp-media-toolkit' )
			: __( 'No watermark image is uploaded. Upload one (for example your logo) and save.', 'wp-media-toolkit' );
	}
	return '' === trim( $settings['text'] )
		? __( 'The watermark text is empty. Type your text and save.', 'wp-media-toolkit' )
		: __( 'The text watermark is not created yet. Click Save Changes once on the Watermark tab.', 'wp-media-toolkit' );
}

/**
 * Remember that a new upload did not get the watermark, to tell the user on the next Media Library page.
 *
 * @param int    $attachment_id Attachment ID.
 * @param string $reason        Skip reason code, or 'not_ready'.
 */
function wpmt_watermark_note_skip( $attachment_id, $reason ) {
	$user = get_current_user_id();
	if ( ! $user || ! wpmt_watermark_settings()['warn_skipped'] || ! current_user_can( wpmt_capability() ) ) {
		return;
	}
	if ( ! in_array( $reason, array( 'not_ready', 'type', 'small', 'banner', 'name' ), true ) ) {
		return;
	}
	// GIF, SVG, AVIF...: these never get a watermark, so there is nothing to fix.
	if ( ! array_key_exists( get_post_mime_type( $attachment_id ), wpmt_watermark_types() ) ) {
		return;
	}

	$key  = 'wpmt_wm_skipped_' . $user;
	$list = get_transient( $key );
	$list = is_array( $list ) ? $list : array();
	unset( $list[ $attachment_id ] );
	$list[ (int) $attachment_id ] = $reason;
	set_transient( $key, array_slice( $list, -20, null, true ), DAY_IN_SECONDS );
}

/**
 * Take (and forget) the current user's list of skipped uploads.
 *
 * @return array attachment ID => reason code.
 */
function wpmt_watermark_take_skipped() {
	$key  = 'wpmt_wm_skipped_' . get_current_user_id();
	$list = get_transient( $key );
	if ( false !== $list ) {
		delete_transient( $key );
	}
	return is_array( $list ) ? $list : array();
}
