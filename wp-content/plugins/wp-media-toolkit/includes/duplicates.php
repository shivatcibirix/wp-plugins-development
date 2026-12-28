<?php
/**
 * Find duplicate images (roadmap #37): the same file uploaded more than once.
 *
 * Each image gets a fingerprint of its uploaded file (MD5 of the original: 'original_image' for big images, else the main
 * file; for a watermarked file, its clean backup), saved in post meta '_wpmt_hash' (32 hex characters). Images with the
 * same fingerprint are duplicates. Images that take no part (library icons) get 'none', so the scan counts them as done.
 * Made on upload / replace (wp_generate_attachment_metadata, priority 30: after the
 * photo-data removal, watermark and WebP steps) and by the batch job 'duplicates' (Tools > Duplicate images, modes
 * 'missing' / 'all'). Icons of the icon library and SVG files are left out.
 *
 * Limits: byte-for-byte copies only. The same photo saved again (other size, quality, edited, or with/without its photo
 * data) is a different file.
 *
 * Loaded on every request (uploads can happen outside the admin, e.g. the REST API).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'WPMT_HASH_META', '_wpmt_hash' );

add_filter( 'wp_generate_attachment_metadata', 'wpmt_dup_on_generate', 30, 2 );
add_filter( 'wpmt_batch_jobs', 'wpmt_dup_register_job' );

/**
 * The file whose fingerprint is taken: the uploaded original, or its clean backup if it has a watermark.
 *
 * @param int        $attachment_id Attachment ID.
 * @param array|null $metadata      Metadata (null = read it).
 * @return string Absolute path, or ''.
 */
function wpmt_dup_source_file( $attachment_id, $metadata = null ) {
	$file = (string) get_attached_file( $attachment_id );
	if ( '' === $file ) {
		return '';
	}
	$metadata = null === $metadata ? wp_get_attachment_metadata( $attachment_id ) : $metadata;
	if ( is_array( $metadata ) && ! empty( $metadata['original_image'] ) ) {
		$file = path_join( dirname( $file ), wp_basename( $metadata['original_image'] ) );
	}
	// A watermarked file: its clean copy (the main file's, or the original's when the original has a watermark, #40).
	// A big photo whose original has no watermark has no backup, so the original itself is used.
	$backup = wpmt_watermark_source_backup( wpmt_watermark_get_record( $attachment_id ), wp_basename( $file ) );
	if ( '' !== $backup ) {
		return $backup;
	}
	return file_exists( $file ) ? $file : '';
}

/**
 * Does this attachment take part? (Raster images, not SVG or library icons.)
 *
 * @param int $attachment_id Attachment ID.
 * @return bool
 */
function wpmt_dup_applies( $attachment_id ) {
	return wp_attachment_is_image( $attachment_id ) && 'image/svg+xml' !== get_post_mime_type( $attachment_id ) && ! wpmt_icons_is_icon( $attachment_id );
}

/**
 * Take and save the fingerprint of one image.
 *
 * @param int        $attachment_id Attachment ID.
 * @param array|null $metadata      Metadata (null = read it).
 * @return string The fingerprint, or '' (file missing / not an image).
 */
function wpmt_dup_update_hash( $attachment_id, $metadata = null ) {
	if ( ! wpmt_dup_applies( $attachment_id ) ) {
		update_post_meta( $attachment_id, WPMT_HASH_META, 'none' );
		return 'none';
	}
	$source = wpmt_dup_source_file( $attachment_id, $metadata );
	$hash   = '' !== $source ? (string) md5_file( $source ) : '';
	if ( '' === $hash ) {
		delete_post_meta( $attachment_id, WPMT_HASH_META );
		return '';
	}
	update_post_meta( $attachment_id, WPMT_HASH_META, $hash );
	return $hash;
}

/**
 * New upload, Replace file, Regenerate: fingerprint again.
 *
 * @param array $metadata      Metadata.
 * @param int   $attachment_id Attachment ID.
 * @return array Unchanged metadata.
 */
function wpmt_dup_on_generate( $metadata, $attachment_id ) {
	if ( is_array( $metadata ) ) {
		wpmt_dup_update_hash( (int) $attachment_id, $metadata );
	}
	return $metadata;
}

/**
 * Register the "duplicates" scan with the batch engine (admin/batch.php).
 *
 * @param array $jobs Jobs.
 * @return array
 */
function wpmt_dup_register_job( $jobs ) {
	$jobs['duplicates'] = array(
		'callback' => 'wpmt_dup_batch',
		'options'  => 'wpmt_dup_sanitize_batch_options',
	);
	return $jobs;
}

/**
 * Scan options: 'missing' (images without a fingerprint) or 'all'.
 *
 * @param array $options Raw options.
 * @return array
 */
function wpmt_dup_sanitize_batch_options( $options ) {
	$mode = isset( $options['mode'] ) ? sanitize_key( $options['mode'] ) : '';
	return array( 'mode' => 'all' === $mode ? 'all' : 'missing' );
}

/**
 * Batch callback: fingerprint one image.
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $options       See wpmt_dup_sanitize_batch_options().
 * @return array Batch result.
 */
function wpmt_dup_batch( $attachment_id, $options ) {
	if ( ! wpmt_dup_applies( $attachment_id ) ) {
		update_post_meta( $attachment_id, WPMT_HASH_META, 'none' );
		return array(
			'status'  => 'skipped',
			'message' => '',
		);
	}
	if ( 'missing' === $options['mode'] && '' !== (string) get_post_meta( $attachment_id, WPMT_HASH_META, true ) ) {
		return array(
			'status'  => 'skipped',
			'message' => '',
		);
	}
	if ( '' === wpmt_dup_update_hash( $attachment_id ) ) {
		return array(
			'status'  => 'error',
			'message' => __( 'The image file is missing on the server.', 'wp-media-toolkit' ),
		);
	}
	return array(
		'status'  => 'done',
		'message' => '',
	);
}

/**
 * Counts: images scanned, groups of duplicates, extra copies (copies beyond the first of each group).
 *
 * @return array array( 'scanned' => int, 'groups' => int, 'extra' => int )
 */
function wpmt_dup_stats() {
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Simple live counts.
	$scanned = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
			WHERE m.meta_key = %s AND p.post_type = 'attachment' AND p.post_status != 'trash'",
			WPMT_HASH_META
		)
	);
	$row     = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT COUNT(*) AS groups_found, COALESCE( SUM( copies - 1 ), 0 ) AS extra FROM (
				SELECT COUNT(*) AS copies FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
				WHERE m.meta_key = %s AND m.meta_value != 'none' AND p.post_type = 'attachment' AND p.post_status != 'trash'
				GROUP BY m.meta_value HAVING COUNT(*) > 1
			) AS dup",
			WPMT_HASH_META
		)
	);
	// phpcs:enable
	return array(
		'scanned' => $scanned,
		'groups'  => $row ? (int) $row->groups_found : 0,
		'extra'   => $row ? (int) $row->extra : 0,
	);
}

/**
 * One page of duplicate groups, most copies first.
 *
 * @param int $limit  Groups per page.
 * @param int $offset Groups to skip.
 * @return array[] Each: list of attachment IDs (oldest first).
 */
function wpmt_dup_groups( $limit = 20, $offset = 0 ) {
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live list.
	$hashes = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT m.meta_value FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
			WHERE m.meta_key = %s AND m.meta_value != 'none' AND p.post_type = 'attachment' AND p.post_status != 'trash'
			GROUP BY m.meta_value HAVING COUNT(*) > 1
			ORDER BY COUNT(*) DESC, MIN( p.ID ) ASC LIMIT %d OFFSET %d",
			WPMT_HASH_META,
			$limit,
			$offset
		)
	);
	$groups = array();
	foreach ( $hashes as $hash ) {
		$ids      = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT m.post_id FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
				WHERE m.meta_key = %s AND m.meta_value = %s AND p.post_type = 'attachment' AND p.post_status != 'trash'
				ORDER BY p.ID ASC",
				WPMT_HASH_META,
				$hash
			)
		);
		$groups[] = array_map( 'intval', $ids );
	}
	// phpcs:enable
	return $groups;
}
