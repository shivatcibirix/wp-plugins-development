<?php
/**
 * Find unused images (roadmap #36): Tools > Unused images (admin/views/parts/tools-unused.php).
 *
 * The scan (batch job 'unused') checks every image with wpmt_usage_find() (admin/usage.php) and saves the result:
 * - post meta '_wpmt_usage' (WPMT_USAGE_META): 'used', 'unused', or 'skip' (icon-library icons: used by shortcode/block);
 * - post meta '_wpmt_unused_bytes' (WPMT_UNUSED_BYTES_META): disk space of all its files (+ WebP copies), unused images only.
 * Results are a snapshot: an image put into a post after the scan still shows until the next scan, so every image is
 * checked again, live, right before it is deleted (now used = not deleted, marked 'used'). New uploads are not listed
 * until scanned.
 *
 * "Keep" (post meta '_wpmt_keep', WPMT_KEEP_META): the admin knows the image is used elsewhere (newsletter, other site);
 * hidden from the list, shown under "Kept images", can be undone.
 *
 * Deleting = WordPress' wp_delete_attachment( $id, true ): the image and all its files. Selected images only (max one page).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'WPMT_USAGE_META', '_wpmt_usage' );
define( 'WPMT_UNUSED_BYTES_META', '_wpmt_unused_bytes' );
define( 'WPMT_KEEP_META', '_wpmt_keep' );
define( 'WPMT_UNUSED_PER_PAGE', 30 );

add_filter( 'wpmt_batch_jobs', 'wpmt_unused_register_job' );
add_action( 'admin_post_wpmt_unused_action', 'wpmt_handle_unused_action' );
add_filter( 'wpmt_admin_messages', 'wpmt_unused_messages' );

/**
 * Image types the scan covers: every image type WordPress knows, SVG included.
 *
 * @return string[]
 */
function wpmt_unused_mime_types() {
	$types   = array_values( preg_grep( '#^image/#', wp_get_mime_types() ) );
	$types[] = 'image/svg+xml';
	return array_values( array_unique( $types ) );
}

/**
 * Register the scan with the batch engine (admin/batch.php).
 *
 * @param array $jobs Jobs.
 * @return array
 */
function wpmt_unused_register_job( $jobs ) {
	$jobs['unused'] = array(
		'callback'   => 'wpmt_unused_batch',
		'options'    => 'wpmt_unused_sanitize_batch_options',
		'mime_types' => wpmt_unused_mime_types(),
	);
	return $jobs;
}

/**
 * Scan options: 'missing' (images not checked yet) or 'all'.
 *
 * @param array $options Raw options.
 * @return array
 */
function wpmt_unused_sanitize_batch_options( $options ) {
	$mode = isset( $options['mode'] ) ? sanitize_key( $options['mode'] ) : '';
	return array( 'mode' => 'all' === $mode ? 'all' : 'missing' );
}

/**
 * Disk space of an image: every file (wpmt_usage_files()) and its WebP copy, if present.
 *
 * @param int $attachment_id Attachment ID.
 * @return int Bytes.
 */
function wpmt_unused_bytes( $attachment_id ) {
	$uploads = wp_upload_dir( null, false );
	$bytes   = 0;
	foreach ( wpmt_usage_files( $attachment_id ) as $file ) {
		foreach ( array( '', '.webp' ) as $extra ) {
			$path = path_join( $uploads['basedir'], $file . $extra );
			if ( is_file( $path ) ) {
				$bytes += (int) filesize( $path );
			}
		}
	}
	return $bytes;
}

/**
 * Check one image and save the result.
 *
 * @param int $attachment_id Attachment ID.
 * @return string 'used', 'unused' or 'skip'.
 */
function wpmt_unused_check( $attachment_id ) {
	if ( wpmt_icons_is_icon( $attachment_id ) ) {
		$state = 'skip';
	} else {
		$state = wpmt_usage_find( $attachment_id ) ? 'used' : 'unused';
	}
	update_post_meta( $attachment_id, WPMT_USAGE_META, $state );
	if ( 'unused' === $state ) {
		update_post_meta( $attachment_id, WPMT_UNUSED_BYTES_META, wpmt_unused_bytes( $attachment_id ) );
	} else {
		delete_post_meta( $attachment_id, WPMT_UNUSED_BYTES_META );
	}
	return $state;
}

/**
 * Batch callback: check one image.
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $options       See wpmt_unused_sanitize_batch_options().
 * @return array Batch result.
 */
function wpmt_unused_batch( $attachment_id, $options ) {
	if ( 'missing' === $options['mode'] && '' !== (string) get_post_meta( $attachment_id, WPMT_USAGE_META, true ) ) {
		return array(
			'status'  => 'skipped',
			'message' => '',
		);
	}
	return array(
		'status'  => 'skip' === wpmt_unused_check( $attachment_id ) ? 'skipped' : 'done',
		'message' => '',
	);
}

/**
 * Counts for the screen.
 *
 * @return array array( 'total', 'checked', 'unused', 'bytes', 'kept' ) (unused/bytes without kept images).
 */
function wpmt_unused_stats() {
	global $wpdb;
	$where = wpmt_batch_images_where( wpmt_unused_mime_types() );
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Live counts; $where comes from the batch engine (prepared there).
	$total   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE {$where}" );
	$checked = (int) $wpdb->get_var(
		$wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} INNER JOIN {$wpdb->postmeta} u ON u.post_id = ID AND u.meta_key = %s WHERE {$where}", WPMT_USAGE_META )
	);
	$row     = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT COUNT(*) AS images, COALESCE( SUM( CAST( b.meta_value AS UNSIGNED ) ), 0 ) AS bytes FROM {$wpdb->posts}
			INNER JOIN {$wpdb->postmeta} u ON u.post_id = ID AND u.meta_key = %s AND u.meta_value = 'unused'
			LEFT JOIN {$wpdb->postmeta} b ON b.post_id = ID AND b.meta_key = %s
			LEFT JOIN {$wpdb->postmeta} k ON k.post_id = ID AND k.meta_key = %s
			WHERE {$where} AND k.meta_id IS NULL",
			WPMT_USAGE_META,
			WPMT_UNUSED_BYTES_META,
			WPMT_KEEP_META
		)
	);
	$kept    = (int) $wpdb->get_var(
		$wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} INNER JOIN {$wpdb->postmeta} k ON k.post_id = ID AND k.meta_key = %s WHERE {$where}", WPMT_KEEP_META )
	);
	// phpcs:enable
	return array(
		'total'   => $total,
		'checked' => $checked,
		'unused'  => $row ? (int) $row->images : 0,
		'bytes'   => $row ? (int) $row->bytes : 0,
		'kept'    => $kept,
	);
}

/**
 * One page of unused images (or of kept images).
 *
 * @param string $view    'unused' or 'kept'.
 * @param string $orderby 'size', 'oldest' or 'newest'.
 * @param int    $page    Page number (1 = first).
 * @return int[] Attachment IDs.
 */
function wpmt_unused_list( $view, $orderby, $page ) {
	global $wpdb;
	$where  = wpmt_batch_images_where( wpmt_unused_mime_types() );
	$orders = array(
		'size'   => 'CAST( b.meta_value AS UNSIGNED ) DESC, ID ASC',
		'oldest' => 'ID ASC',
		'newest' => 'ID DESC',
	);
	$order  = isset( $orders[ $orderby ] ) ? $orders[ $orderby ] : $orders['size'];
	$offset = ( max( 1, (int) $page ) - 1 ) * WPMT_UNUSED_PER_PAGE;

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Live list; $where from the batch engine, $order from the fixed list above.
	if ( 'kept' === $view ) {
		$sql = $wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts}
			INNER JOIN {$wpdb->postmeta} k ON k.post_id = ID AND k.meta_key = %s
			LEFT JOIN {$wpdb->postmeta} b ON b.post_id = ID AND b.meta_key = %s
			WHERE {$where} ORDER BY {$order} LIMIT %d OFFSET %d",
			WPMT_KEEP_META,
			WPMT_UNUSED_BYTES_META,
			WPMT_UNUSED_PER_PAGE,
			$offset
		);
	} else {
		$sql = $wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts}
			INNER JOIN {$wpdb->postmeta} u ON u.post_id = ID AND u.meta_key = %s AND u.meta_value = 'unused'
			LEFT JOIN {$wpdb->postmeta} b ON b.post_id = ID AND b.meta_key = %s
			LEFT JOIN {$wpdb->postmeta} k ON k.post_id = ID AND k.meta_key = %s
			WHERE {$where} AND k.meta_id IS NULL ORDER BY {$order} LIMIT %d OFFSET %d",
			WPMT_USAGE_META,
			WPMT_UNUSED_BYTES_META,
			WPMT_KEEP_META,
			WPMT_UNUSED_PER_PAGE,
			$offset
		);
	}
	$ids = $wpdb->get_col( $sql );
	// phpcs:enable
	return array_map( 'intval', $ids );
}

/**
 * Delete, keep or un-keep the selected images, then back to the list with the counts.
 */
function wpmt_handle_unused_action() {
	wpmt_verify_request( 'wpmt_unused_action' );

	$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	$ids  = isset( $_POST['ids'] ) ? array_slice( array_unique( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) ) ), 0, 100 ) : array();
	$back = wpmt_tab_url( 'tools', 'unused' );
	if ( isset( $_POST['view'] ) && 'kept' === sanitize_key( wp_unslash( $_POST['view'] ) ) ) {
		$back = add_query_arg( 'unused_view', 'kept', $back );
	}
	if ( ! $ids || ! in_array( $do, array( 'delete', 'keep', 'unkeep' ), true ) ) {
		wp_safe_redirect( add_query_arg( 'wpmt_msg', 'unused_none', $back ) );
		exit;
	}

	$counts = array(
		'done'  => 0,
		'inuse' => 0,
		'fail'  => 0,
	);
	foreach ( $ids as $id ) {
		if ( 'attachment' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			++$counts['fail'];
			continue;
		}
		if ( 'keep' === $do ) {
			update_post_meta( $id, WPMT_KEEP_META, 1 );
			++$counts['done'];
		} elseif ( 'unkeep' === $do ) {
			delete_post_meta( $id, WPMT_KEEP_META );
			++$counts['done'];
		} elseif ( get_post_meta( $id, WPMT_KEEP_META, true ) || ! current_user_can( 'delete_post', $id ) ) {
			++$counts['fail'];
		} elseif ( 'unused' !== wpmt_unused_check( $id ) ) {
			// Put into a post (or made a site image) since the scan: never deleted.
			++$counts['inuse'];
		} elseif ( wp_delete_attachment( $id, true ) ) {
			++$counts['done'];
		} else {
			++$counts['fail'];
		}
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'wpmt_msg' => 'unused_' . $do,
				'done'     => $counts['done'],
				'inuse'    => $counts['inuse'],
				'fail'     => $counts['fail'],
			),
			$back
		)
	);
	exit;
}

/**
 * Messages of the Unused images section (counts from the address, numbers only).
 *
 * @param array $messages Messages.
 * @return array
 */
function wpmt_unused_messages( $messages ) {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Numbers for a message only.
	$done  = isset( $_GET['done'] ) ? absint( $_GET['done'] ) : 0;
	$inuse = isset( $_GET['inuse'] ) ? absint( $_GET['inuse'] ) : 0;
	$fail  = isset( $_GET['fail'] ) ? absint( $_GET['fail'] ) : 0;
	// phpcs:enable

	$extra = '';
	if ( $inuse ) {
		/* translators: %s: number of images. */
		$extra .= ' ' . sprintf( _n( '%s image was not deleted because it is now used on your site.', '%s images were not deleted because they are now used on your site.', $inuse, 'wp-media-toolkit' ), number_format_i18n( $inuse ) );
	}
	if ( $fail ) {
		/* translators: %s: number of images. */
		$extra .= ' ' . sprintf( _n( '%s image could not be changed.', '%s images could not be changed.', $fail, 'wp-media-toolkit' ), number_format_i18n( $fail ) );
	}
	$type = ( $inuse || $fail ) ? 'warning' : 'success';

	/* translators: %s: number of images. */
	$messages['unused_delete'] = array( $type, sprintf( _n( '%s image deleted, with all its files.', '%s images deleted, with all their files.', $done, 'wp-media-toolkit' ), number_format_i18n( $done ) ) . $extra );
	/* translators: %s: number of images. */
	$messages['unused_keep'] = array( $type, sprintf( _n( '%s image marked "Keep": it is no longer listed as unused.', '%s images marked "Keep": they are no longer listed as unused.', $done, 'wp-media-toolkit' ), number_format_i18n( $done ) ) . $extra );
	/* translators: %s: number of images. */
	$messages['unused_unkeep'] = array( $type, sprintf( _n( '"Keep" removed from %s image.', '"Keep" removed from %s images.', $done, 'wp-media-toolkit' ), number_format_i18n( $done ) ) . $extra );
	$messages['unused_none']   = array( 'warning', __( 'Select at least one image first.', 'wp-media-toolkit' ) );
	return $messages;
}
