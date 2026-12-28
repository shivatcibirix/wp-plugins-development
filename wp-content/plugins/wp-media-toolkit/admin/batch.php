<?php
/**
 * Batch engine: runs a job on every image in the Media Library, a few images per AJAX request,
 * with a progress bar and a Stop button (admin/js/batch.js). Used by Regenerate images (#10);
 * WebP conversion and watermarking will use it too.
 *
 * How it works:
 * - A job is registered with the wpmt_batch_jobs filter:
 *     'slug' => array(
 *         'callback' => fn( int $attachment_id, array $options ): array( 'status' => 'done'|'skipped'|'error', 'message' => '',
 *                       optional: 'notes' => string[] (shown in a list, not errors), 'bytes_freed' => int (summed and shown) ),
 *         'options'  => fn( array $raw_options ): array  (sanitizes the options posted from the box),
 *         'mime_types' => array( 'image/jpeg', ... )  (optional: only these image types; default all images),
 *         'items'      => fn( int $after, int $limit ): int[]  (optional: the job's own items instead of images, numbered from 1,
 *                         ascending, e.g. upload folders in admin/leftovers.php; the callback then gets an item number),
 *         'label'      => fn( int $item ): string  (optional, with 'items': name of an item in the error list),
 *     )
 * - The box is a <form class="wpmt-batch" data-job="slug" data-total="N"> (see admin/views/parts/regenerate.php).
 *   Its fields named options[...] are sent with every request.
 * - Each request handles the next images by ID (ID > "after"), so a run never needs stored state.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_wpmt_batch_run', 'wpmt_ajax_batch_run' );
add_action( 'admin_enqueue_scripts', 'wpmt_batch_assets' );

/**
 * Registered jobs.
 *
 * @return array
 */
function wpmt_batch_jobs() {
	/**
	 * Filters the batch jobs.
	 *
	 * @param array $jobs Job slug => array( 'callback', 'options' ).
	 */
	return apply_filters( 'wpmt_batch_jobs', array() );
}

/**
 * SQL condition shared by the count and the batch query: images, not in the trash, optionally only some image
 * types. SVG files are left out (they can't be resized), unless a job asks for image/svg+xml by name.
 *
 * @param string[] $mime_types Only these types (empty = all images).
 * @return string SQL, prepared; contains no "%" (mime types are letters, "/", "+", "-", "."),
 *                so it can go inside another $wpdb->prepare().
 */
function wpmt_batch_images_where( $mime_types = array() ) {
	global $wpdb;

	$mime_types = array_values( array_filter( (array) $mime_types, 'wpmt_batch_is_mime_type' ) );

	$where = "post_type = 'attachment' AND post_status != 'trash' AND LEFT(post_mime_type, 6) = 'image/'";
	if ( ! in_array( 'image/svg+xml', $mime_types, true ) ) {
		$where .= " AND post_mime_type != 'image/svg+xml'";
	}
	if ( $mime_types ) {
		$placeholders = implode( ', ', array_fill( 0, count( $mime_types ), '%s' ) );
		// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- One %s per value.
		$where .= $wpdb->prepare( " AND post_mime_type IN ($placeholders)", $mime_types );
	}
	return $where;
}

/**
 * Is this a plain mime type such as image/jpeg? (Keeps "%" and quotes out of the SQL.)
 *
 * @param mixed $mime Value.
 * @return bool
 */
function wpmt_batch_is_mime_type( $mime ) {
	return is_string( $mime ) && (bool) preg_match( '#^[a-z0-9.+-]+/[a-z0-9.+-]+$#', $mime );
}

/**
 * Number of images a batch job will go through.
 *
 * @param string[] $mime_types Only these types (empty = all images).
 * @return int
 */
function wpmt_batch_count_images( $mime_types = array() ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Condition prepared in wpmt_batch_images_where(); count must be live.
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE " . wpmt_batch_images_where( $mime_types ) );
}

/**
 * Next image IDs after a given ID.
 *
 * @param int      $after      Last ID already handled (0 to start).
 * @param int      $limit      How many.
 * @param string[] $mime_types Only these types (empty = all images).
 * @return int[]
 */
function wpmt_batch_image_ids( $after, $limit, $mime_types = array() ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Condition prepared in wpmt_batch_images_where(); the values are prepared here.
	$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE " . wpmt_batch_images_where( $mime_types ) . ' AND ID > %d ORDER BY ID ASC LIMIT %d', $after, $limit ) );
	return array_map( 'intval', $ids );
}

/**
 * AJAX: run one batch of a job and report what happened.
 *
 * Posted: nonce, job, after (last ID handled), options[...].
 * Answer: last (ID to continue after), done (bool), processed, counts per status, errors (list).
 */
function wpmt_ajax_batch_run() {
	check_ajax_referer( 'wpmt_batch', 'nonce' );
	if ( ! current_user_can( wpmt_capability() ) ) {
		wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'wp-media-toolkit' ) ), 403 );
	}

	$jobs = wpmt_batch_jobs();
	$job  = isset( $_POST['job'] ) ? sanitize_key( wp_unslash( $_POST['job'] ) ) : '';
	if ( ! isset( $jobs[ $job ] ) ) {
		wp_send_json_error( array( 'message' => __( 'Unknown task.', 'wp-media-toolkit' ) ), 400 );
	}

	$after = isset( $_POST['after'] ) ? absint( $_POST['after'] ) : 0;
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by the job's options callback.
	$raw     = isset( $_POST['options'] ) && is_array( $_POST['options'] ) ? wp_unslash( $_POST['options'] ) : array();
	$options = call_user_func( $jobs[ $job ]['options'], $raw );

	/**
	 * Filters how many images one request handles at most.
	 *
	 * @param int    $size Default 10.
	 * @param string $job  Job slug.
	 */
	$limit = max( 1, (int) apply_filters( 'wpmt_batch_size', 10, $job ) );

	/**
	 * Filters how many seconds one request may spend before it stops and lets the browser send the next one.
	 *
	 * @param int    $seconds Default 15.
	 * @param string $job     Job slug.
	 */
	$budget = (int) apply_filters( 'wpmt_batch_time_limit', 15, $job );

	$types   = isset( $jobs[ $job ]['mime_types'] ) ? (array) $jobs[ $job ]['mime_types'] : array();
	$own     = isset( $jobs[ $job ]['items'] ) && is_callable( $jobs[ $job ]['items'] );
	$ids     = $own ? array_map( 'intval', (array) call_user_func( $jobs[ $job ]['items'], $after, $limit ) ) : wpmt_batch_image_ids( $after, $limit, $types );
	$started = microtime( true );
	$last    = $after;
	$counts  = array(
		'done'    => 0,
		'skipped' => 0,
		'error'   => 0,
	);
	$errors  = array();
	$notes   = array();
	$freed   = 0;

	foreach ( $ids as $id ) {
		$result = (array) call_user_func( $jobs[ $job ]['callback'], $id, $options );
		$status = isset( $result['status'], $counts[ $result['status'] ] ) ? $result['status'] : 'error';
		$counts[ $status ]++;
		$last = $id;

		if ( 'error' === $status ) {
			$errors[] = array(
				'title'   => wp_strip_all_tags( $own ? wpmt_batch_item_label( $jobs[ $job ], $id ) : get_the_title( $id ) ),
				'url'     => $own ? '' : (string) get_edit_post_link( $id, 'raw' ),
				'message' => isset( $result['message'] ) && '' !== $result['message'] ? wp_strip_all_tags( $result['message'] ) : __( 'Unknown error.', 'wp-media-toolkit' ),
			);
		}
		if ( ! empty( $result['notes'] ) && is_array( $result['notes'] ) ) {
			foreach ( $result['notes'] as $note ) {
				$notes[] = array(
					'title'   => wp_strip_all_tags( $own ? wpmt_batch_item_label( $jobs[ $job ], $id ) : get_the_title( $id ) ),
					'url'     => $own ? '' : (string) get_edit_post_link( $id, 'raw' ),
					'message' => wp_strip_all_tags( (string) $note ),
				);
			}
		}
		if ( ! empty( $result['bytes_freed'] ) ) {
			$freed += (int) $result['bytes_freed'];
		}

		if ( microtime( true ) - $started > $budget ) {
			break;
		}
	}

	// Done when this request handled every ID it got and there were fewer than the limit (no more images).
	$handled_all = ! $ids || end( $ids ) === $last;

	wp_send_json_success(
		array(
			'last'      => $last,
			'done'      => $handled_all && count( $ids ) < $limit,
			'processed' => array_sum( $counts ),
			'counts'    => $counts,
			'errors'    => $errors,
			'notes'     => $notes,
			'freed'     => $freed,
		)
	);
}

/**
 * Name of one of a job's own items (jobs with 'items'), for the error and note lists.
 *
 * @param array $job  Job definition.
 * @param int   $item Item number.
 * @return string
 */
function wpmt_batch_item_label( $job, $item ) {
	return isset( $job['label'] ) && is_callable( $job['label'] ) ? (string) call_user_func( $job['label'], $item ) : '#' . $item;
}

/**
 * Load the batch runner on our screen, with its texts (all texts come from PHP for translation).
 *
 * @param string $hook Current admin page hook.
 */
function wpmt_batch_assets( $hook ) {
	if ( 'media_page_' . WPMT_PAGE !== $hook ) {
		return;
	}
	wp_enqueue_script( 'wpmt-batch', WPMT_URL . 'admin/js/batch.js', array(), WPMT_VERSION, true );
	wp_localize_script(
		'wpmt-batch',
		'wpmtBatch',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'wpmt_batch' ),
			'i18n'    => array(
				/* translators: 1: images handled so far, 2: total images. */
				'progress'  => __( '%1$s of %2$s images', 'wp-media-toolkit' ),
				/* translators: 1: images updated, 2: images that needed nothing, 3: images with a problem. */
				'summary'   => __( 'Updated: %1$s. Already complete: %2$s. Problems: %3$s.', 'wp-media-toolkit' ),
				'starting'  => __( 'Starting...', 'wp-media-toolkit' ),
				'stopping'  => __( 'Stopping after the current batch...', 'wp-media-toolkit' ),
				'stopped'   => __( 'Stopped. Click Continue to go on from here.', 'wp-media-toolkit' ),
				'finished'  => __( 'Finished.', 'wp-media-toolkit' ),
				'failed'    => __( 'The server did not answer correctly, so the task stopped. Click Continue to try again. If it keeps failing, an image may be too large for the server\'s memory.', 'wp-media-toolkit' ),
				'leave'     => __( 'Images are still being processed. Leave anyway?', 'wp-media-toolkit' ),
				/* translators: %s: number of problems not listed. */
				'moreFails' => __( '...and %s more.', 'wp-media-toolkit' ),
				/* translators: %s: disk space, e.g. "12.5 MB". */
				'freed'     => __( 'Disk space freed: %s.', 'wp-media-toolkit' ),
			),
		)
	);
}
