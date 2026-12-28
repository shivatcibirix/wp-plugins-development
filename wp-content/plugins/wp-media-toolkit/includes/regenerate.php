<?php
/**
 * Regenerate images (roadmap #10): create the image sizes again for one image already in the Media Library.
 *
 * Run in batches by the batch engine (admin/batch.php) from the box on the Image Sizes tab.
 * The single-image "Regenerate" link (#12) can call wpmt_regenerate_image() too.
 *
 * Modes:
 * - 'missing': create only the sizes the image doesn't have yet (WordPress' own wp_update_image_subsizes()).
 *   For after adding a size or turning one back on.
 * - 'all': create every size again from the original file. For after changing a size's width, height or crop.
 *
 * Both modes skip sizes that are turned off (WordPress applies the same filter as on upload),
 * and never delete files: old files stay on disk, so images already placed in posts keep working.
 * In 'all' mode, a size made with new dimensions gets a new file name: the old file is remembered on the image
 * and deleted together with it (roadmap #42, includes/replaced-files.php).
 * Exception: the option "Also delete files of turned-off sizes" ('delete_off', #11, includes/size-cleanup.php).
 * In 'all' mode, a size that can't be created again (e.g. the image is now too small for it) keeps its old file.
 *
 * Watermarked images (#18): the watermark is removed first, so the sizes are made from the clean files
 * (never a watermark on a watermark), then added again with the current settings.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'wpmt_batch_jobs', 'wpmt_regenerate_register_job' );

/**
 * Register "regenerate" with the batch engine.
 *
 * @param array $jobs Job slug => array( 'callback', 'options' ).
 * @return array
 */
function wpmt_regenerate_register_job( $jobs ) {
	$jobs['regenerate'] = array(
		'callback' => 'wpmt_regenerate_image',
		'options'  => 'wpmt_regenerate_sanitize_options',
	);
	return $jobs;
}

/**
 * Options posted from the Regenerate box.
 *
 * @param array $options Raw posted options.
 * @return array array( 'mode' => 'missing' | 'all', 'delete_off' => bool (also delete files of turned-off sizes, #11) )
 */
function wpmt_regenerate_sanitize_options( $options ) {
	$mode = isset( $options['mode'] ) ? sanitize_key( $options['mode'] ) : '';
	return array(
		'mode'       => 'all' === $mode ? 'all' : 'missing',
		'delete_off' => ! empty( $options['delete_off'] ),
	);
}

/**
 * Regenerate one image, then (option 'delete_off') delete the files of its turned-off sizes
 * (includes/size-cleanup.php).
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $options       See wpmt_regenerate_sanitize_options().
 * @return array array( 'status' => 'done' | 'skipped' | 'error', 'message' => '',
 *                      'notes' => string[] (e.g. files kept because they are in use), 'bytes_freed' => int )
 */
function wpmt_regenerate_image( $attachment_id, $options = array() ) {
	// Icons (includes/icons.php) have no extra sizes on purpose.
	if ( wpmt_icons_is_icon( $attachment_id ) ) {
		return wpmt_regenerate_result( 'skipped' );
	}
	$options     = wpmt_regenerate_sanitize_options( $options );
	$watermarked = wpmt_watermark_is_applied( $attachment_id ) && wpmt_regenerate_will_change( $attachment_id, $options );

	if ( $watermarked ) {
		wpmt_watermark_restore( $attachment_id, false );
	}
	wpmt_regenerate_running( true );
	$result = wpmt_regenerate_image_sizes( $attachment_id, $options );
	wpmt_regenerate_running( false );

	if ( $options['delete_off'] && 'error' !== $result['status'] ) {
		$result = wpmt_regenerate_delete_off( $attachment_id, $result );
	}
	if ( $watermarked ) {
		$result = wpmt_regenerate_watermark_again( $attachment_id, $result );
	}
	return $result;
}

/**
 * Is a regenerate running in this request? (The watermark-on-upload hook leaves it alone.)
 *
 * @param bool|null $set True/false to set, null to read.
 * @return bool
 */
function wpmt_regenerate_running( $set = null ) {
	static $running = false;
	if ( null !== $set ) {
		$running = (bool) $set;
	}
	return $running;
}

/**
 * Will regenerating change any file of this image? ('missing' mode with nothing missing does nothing.)
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $options       See wpmt_regenerate_sanitize_options().
 * @return bool
 */
function wpmt_regenerate_will_change( $attachment_id, $options ) {
	if ( 'all' === $options['mode'] ) {
		return true;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$meta = wp_get_attachment_metadata( $attachment_id );
	return ! is_array( $meta ) || empty( $meta ) || (bool) wp_get_missing_image_subsizes( $attachment_id );
}

/**
 * After regenerating a watermarked image: add the watermark again, unless the image is now skipped.
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $result        Regenerate result.
 * @return array
 */
function wpmt_regenerate_watermark_again( $attachment_id, $result ) {
	if ( '' !== wpmt_watermark_skip_reason( $attachment_id ) || ! wpmt_watermark_ready() ) {
		$result['notes'][] = __( 'The watermark was removed: this image is now skipped by the watermark settings, or no watermark is chosen.', 'wp-media-toolkit' );
		return $result;
	}
	$watermark = wpmt_watermark_apply( $attachment_id );
	if ( 'error' === $watermark['status'] ) {
		/* translators: %s: error message. */
		$result['notes'][] = sprintf( __( 'Watermark not added again: %s', 'wp-media-toolkit' ), $watermark['message'] );
	}
	return $result;
}

/**
 * Option 'delete_off': delete the files of the image's turned-off sizes and report it.
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $result        Regenerate result.
 * @return array
 */
function wpmt_regenerate_delete_off( $attachment_id, $result ) {
	$cleanup               = wpmt_cleanup_turned_off_sizes( $attachment_id );
	$result['bytes_freed'] = $cleanup['bytes'];
	$result['notes']       = array();

	if ( $cleanup['deleted'] ) {
		$result['status'] = 'done';
	}
	if ( $cleanup['kept'] ) {
		$result['notes'][] = sprintf(
			/* translators: %s: list of file names. */
			__( 'Kept because still used in a post, custom field or setting: %s', 'wp-media-toolkit' ),
			implode( ', ', $cleanup['kept'] )
		);
	}
	if ( $cleanup['failed'] ) {
		$result['notes'][] = sprintf(
			/* translators: %s: list of file names. */
			__( 'Could not be deleted (check file permissions): %s', 'wp-media-toolkit' ),
			implode( ', ', $cleanup['failed'] )
		);
	}
	return $result;
}

/**
 * Create the sizes of one image again (modes: see the header of this file).
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $options       See wpmt_regenerate_sanitize_options().
 * @return array array( 'status' => 'done' | 'skipped' | 'error', 'message' => '' )
 */
function wpmt_regenerate_image_sizes( $attachment_id, $options ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_raise_memory_limit( 'image' );

	$file = get_attached_file( $attachment_id );

	if ( ! $file || ! file_exists( $file ) ) {
		return wpmt_regenerate_result( 'error', __( 'The image file is missing on the server.', 'wp-media-toolkit' ) );
	}
	if ( ! wp_image_editor_supports( array( 'mime_type' => get_post_mime_type( $attachment_id ) ) ) ) {
		return wpmt_regenerate_result( 'error', __( 'This server can\'t resize this type of image.', 'wp-media-toolkit' ) );
	}

	if ( 'all' === $options['mode'] ) {
		return wpmt_regenerate_all_sizes( $attachment_id );
	}

	$meta = wp_get_attachment_metadata( $attachment_id );
	if ( is_array( $meta ) && ! empty( $meta ) && ! wp_get_missing_image_subsizes( $attachment_id ) ) {
		return wpmt_regenerate_result( 'skipped' );
	}

	$result = wp_update_image_subsizes( $attachment_id );
	if ( is_wp_error( $result ) ) {
		return wpmt_regenerate_result( 'error', $result->get_error_message() );
	}
	return wpmt_regenerate_result( 'done' );
}

/**
 * 'all' mode: remove the sizes we are about to create from the metadata, so WordPress sees them
 * as missing and creates them again from the original, then put back the old entries of sizes
 * that were not created (their files are still on disk).
 *
 * @param int $attachment_id Attachment ID.
 * @return array See wpmt_regenerate_image().
 */
function wpmt_regenerate_all_sizes( $attachment_id ) {
	$meta = wp_get_attachment_metadata( $attachment_id );

	// No metadata at all: WordPress creates everything from scratch.
	if ( ! is_array( $meta ) || empty( $meta ) ) {
		$result = wp_update_image_subsizes( $attachment_id );
		return is_wp_error( $result )
			? wpmt_regenerate_result( 'error', $result->get_error_message() )
			: wpmt_regenerate_result( 'done' );
	}

	$old_sizes = isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ? $meta['sizes'] : array();

	// The sizes WordPress would create on upload (turned-off sizes are already removed by this filter).
	$to_create = apply_filters( 'intermediate_image_sizes_advanced', wp_get_registered_image_subsizes(), $meta, $attachment_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter.

	$meta['sizes'] = array_diff_key( $old_sizes, $to_create );
	wp_update_attachment_metadata( $attachment_id, $meta );

	$result = wp_update_image_subsizes( $attachment_id );

	if ( is_wp_error( $result ) ) {
		// Put the metadata back as it was.
		$meta['sizes'] = $old_sizes;
		wp_update_attachment_metadata( $attachment_id, $meta );
		return wpmt_regenerate_result( 'error', $result->get_error_message() );
	}

	// Keep the old entry of any size that was not created again; new entries win.
	$new_meta          = wp_get_attachment_metadata( $attachment_id );
	$new_meta          = is_array( $new_meta ) ? $new_meta : $result;
	$new_sizes         = isset( $new_meta['sizes'] ) && is_array( $new_meta['sizes'] ) ? $new_meta['sizes'] : array();
	$new_meta['sizes'] = $new_sizes + $old_sizes;
	wp_update_attachment_metadata( $attachment_id, $new_meta );

	// Old size files that got a new name (new dimensions): remembered, deleted with the image.
	wpmt_replaced_after_regenerate( $attachment_id, $old_sizes );

	return wpmt_regenerate_result( 'done' );
}

/**
 * Result in the format the batch engine expects.
 *
 * @param string $status  'done' | 'skipped' | 'error'.
 * @param string $message Shown for errors.
 * @return array
 */
function wpmt_regenerate_result( $status, $message = '' ) {
	return array(
		'status'  => $status,
		'message' => $message,
	);
}
