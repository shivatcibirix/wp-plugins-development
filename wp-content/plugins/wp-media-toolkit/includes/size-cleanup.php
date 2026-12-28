<?php
/**
 * Delete files of turned-off sizes (roadmap #11), for one image. Option of Regenerate images (#10).
 *
 * For each size of the image that is turned off on the Image Sizes tab (wpmt_settings['image_sizes']['disabled']):
 * - the file is deleted (with its WebP copy) and the size is removed from the image's metadata;
 * - EXCEPT when the file is still in use (safety check, agreed with the owner): its file name appears in
 *   post content (any post type and status, also trash; not revisions or auto-drafts), in a custom field
 *   (e.g. page builders such as Elementor) or in a site option. Those files are kept and reported.
 * - A file shared with a size that stays on is never deleted; only the turned-off entry is removed.
 * - The main file, the "-scaled" file and the original upload are never touched.
 *
 * The search uses the bare file name, so addresses written in any form (absolute, relative, JSON-escaped)
 * are found. Two files with the same name in different months: the file is kept (when in doubt, keep).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Delete the files of turned-off sizes of one image.
 *
 * @param int $attachment_id Attachment ID.
 * @return array array(
 *     'deleted' => int      Files deleted (WebP copies not counted),
 *     'bytes'   => int      Disk space freed (including WebP copies),
 *     'kept'    => string[] File names kept because they are still in use,
 *     'failed'  => string[] File names that could not be deleted,
 * )
 */
function wpmt_cleanup_turned_off_sizes( $attachment_id ) {
	$out = array(
		'deleted' => 0,
		'bytes'   => 0,
		'kept'    => array(),
		'failed'  => array(),
	);

	$disabled = wpmt_image_sizes_settings()['disabled'];
	$meta     = wp_get_attachment_metadata( $attachment_id );
	$file     = get_attached_file( $attachment_id );
	if ( ! $disabled || ! is_array( $meta ) || empty( $meta['sizes'] ) || ! is_array( $meta['sizes'] ) || ! $file ) {
		return $out;
	}

	$dir = dirname( $file );

	// Files that must stay: the main file, the original upload, and every size that is still on.
	$protected = array( wp_basename( $file ) );
	if ( ! empty( $meta['original_image'] ) ) {
		$protected[] = wp_basename( $meta['original_image'] );
	}
	$candidates = array();
	foreach ( $meta['sizes'] as $slug => $size ) {
		if ( empty( $size['file'] ) ) {
			continue;
		}
		if ( in_array( (string) $slug, $disabled, true ) ) {
			$candidates[ $slug ] = wp_basename( $size['file'] );
		} else {
			$protected[] = wp_basename( $size['file'] );
		}
	}
	if ( ! $candidates ) {
		return $out;
	}

	$in_use  = wpmt_cleanup_files_in_use( array_diff( array_unique( $candidates ), $protected ) );
	$changed = false;

	foreach ( $candidates as $slug => $name ) {
		// Shared with a size that stays on: keep the file, forget only the turned-off entry.
		if ( in_array( $name, $protected, true ) ) {
			unset( $meta['sizes'][ $slug ] );
			$changed = true;
			continue;
		}
		if ( in_array( $name, $in_use, true ) ) {
			$out['kept'][] = $name;
			continue;
		}

		$path = path_join( $dir, $name );
		if ( file_exists( $path ) ) {
			$bytes = (int) filesize( $path );
			wp_delete_file_from_directory( $path, $dir );
			clearstatcache();
			// WordPress reports success even if the delete failed, so check the file is gone.
			if ( file_exists( $path ) ) {
				$out['failed'][] = $name;
				continue;
			}
			$out['deleted']++;
			$out['bytes'] += $bytes;
		}
		if ( file_exists( $path . '.webp' ) ) {
			$bytes = (int) filesize( $path . '.webp' );
			wp_delete_file_from_directory( $path . '.webp', $dir );
			clearstatcache();
			if ( ! file_exists( $path . '.webp' ) ) {
				$out['bytes'] += $bytes;
			}
		}

		unset( $meta['sizes'][ $slug ] );
		$changed = true;
	}

	if ( $changed ) {
		wp_update_attachment_metadata( $attachment_id, $meta );
		wpmt_cleanup_webp_record( $attachment_id, $dir );
	}

	$out['kept']   = array_values( array_unique( $out['kept'] ) );
	$out['failed'] = array_values( array_unique( $out['failed'] ) );
	return $out;
}

/**
 * Which of these file names are still used somewhere on the site?
 * One small query per name and place, stopping at the first match (LIMIT 1).
 *
 * @param string[] $names File names, e.g. "photo-1536x1024.jpg".
 * @return string[] The names that are in use.
 */
function wpmt_cleanup_files_in_use( $names ) {
	global $wpdb;

	$used = array();
	foreach ( array_filter( array_unique( (array) $names ) ) as $name ) {
		$like = '%' . $wpdb->esc_like( $name ) . '%';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live check before deleting a file.
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT 1 FROM {$wpdb->posts} WHERE post_content LIKE %s AND post_type NOT IN ('revision') AND post_status NOT IN ('auto-draft') LIMIT 1",
				$like
			)
		)
		|| $wpdb->get_var(
			$wpdb->prepare(
				// The image's own records list its files: they don't count as "in use".
				"SELECT 1 FROM {$wpdb->postmeta} WHERE meta_value LIKE %s AND meta_key NOT IN ('_wp_attachment_metadata', '_wp_attachment_backup_sizes', '_wpmt_webp', '_wpmt_watermark', '_wpmt_replaced_files') LIMIT 1",
				$like
			)
		)
		|| $wpdb->get_var(
			$wpdb->prepare(
				"SELECT 1 FROM {$wpdb->options} WHERE option_value LIKE %s LIMIT 1",
				$like
			)
		);
		// phpcs:enable

		if ( $found ) {
			$used[] = $name;
		}
	}
	return $used;
}

/**
 * Drop deleted files from the image's WebP record (see includes/webp.php), if WebP is in use.
 *
 * @param int    $attachment_id Attachment ID.
 * @param string $dir           Folder of the image.
 */
function wpmt_cleanup_webp_record( $attachment_id, $dir ) {
	if ( ! function_exists( 'wpmt_webp_forget_missing' ) ) {
		return;
	}
	$record = get_post_meta( $attachment_id, WPMT_WEBP_META, true );
	if ( is_array( $record ) && ! empty( $record['files'] ) && is_array( $record['files'] ) ) {
		wpmt_webp_save_record( $attachment_id, wpmt_webp_forget_missing( $record, $dir ) );
	}
}
