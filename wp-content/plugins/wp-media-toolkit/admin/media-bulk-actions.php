<?php
/**
 * Bulk actions for selected images (roadmap #30), Media > Library, list view.
 *
 * A "Media Toolkit" group in WordPress' Bulk actions menu: Regenerate sizes, Add or update watermark,
 * Remove watermark, Convert to WebP, Delete WebP copies (+ the watermark Exclude/Allow actions of
 * admin/media-watermark.php, moved into the group).
 *
 * - With JavaScript (admin/js/media-bulk-actions.js): one AJAX request per image (action wpmt_media_bulk,
 *   one nonce for the screen), so big selections never time out; progress, Stop, and each row's columns and
 *   buttons are refreshed like the single-image buttons.
 * - Without JavaScript: WordPress' handle_bulk_actions-upload runs them in the same request, for at most
 *   WPMT_BULK_TIME_LIMIT seconds; images not reached are reported (select them again).
 * Each image goes through the same checks as its single button (admin/media-single-actions.php,
 * admin/media-regenerate.php). Images an action doesn't apply to are "skipped" with the reason.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'bulk_actions-upload', 'wpmt_media_bulk_actions', 20 );
add_filter( 'handle_bulk_actions-upload', 'wpmt_media_bulk_handle', 10, 3 );
add_action( 'wp_ajax_wpmt_media_bulk', 'wpmt_ajax_media_bulk' );
add_action( 'admin_notices', 'wpmt_media_bulk_notice' );
add_filter( 'removable_query_args', 'wpmt_media_bulk_removable_args' );
add_action( 'admin_enqueue_scripts', 'wpmt_media_bulk_assets' );

/** Seconds the no-JavaScript fallback may work before it stops. */
define( 'WPMT_BULK_TIME_LIMIT', 20 );

/**
 * Our bulk actions: menu value => array( 'do' (job), 'label', 'confirm' ).
 * Only those that can do something on this site are listed.
 *
 * @return array
 */
function wpmt_media_bulk_list() {
	$list = array(
		'wpmt_bulk_regenerate' => array(
			'do'      => 'regenerate',
			'label'   => __( 'Regenerate sizes', 'wp-media-toolkit' ),
			'confirm' => '',
		),
	);
	if ( wpmt_watermark_ready() ) {
		$list['wpmt_bulk_wm_apply'] = array(
			'do'      => 'wm_apply',
			'label'   => __( 'Add or update watermark', 'wp-media-toolkit' ),
			'confirm' => '',
		);
	}
	if ( wpmt_media_watermark_in_use() ) {
		$list['wpmt_bulk_wm_remove'] = array(
			'do'      => 'wm_remove',
			'label'   => __( 'Remove watermark', 'wp-media-toolkit' ),
			/* translators: %s: number of images. */
			'confirm' => __( 'Remove the watermark from the selected images (%s)? Their original files are put back.', 'wp-media-toolkit' ),
		);
	}
	if ( wpmt_webp_server_supported() ) {
		$list['wpmt_bulk_webp_convert'] = array(
			'do'      => 'webp_convert',
			'label'   => __( 'Convert to WebP', 'wp-media-toolkit' ),
			'confirm' => '',
		);
	}
	$list['wpmt_bulk_webp_delete'] = array(
		'do'      => 'webp_delete',
		'label'   => __( 'Delete WebP copies', 'wp-media-toolkit' ),
		/* translators: %s: number of images. */
		'confirm' => __( 'Delete the WebP copies of the selected images (%s)? Visitors get the JPEG/PNG files again.', 'wp-media-toolkit' ),
	);
	return $list;
}

/**
 * Add the "Media Toolkit" group to the Bulk actions menu (a nested array = an <optgroup>).
 *
 * @param array $actions Bulk actions.
 * @return array
 */
function wpmt_media_bulk_actions( $actions ) {
	if ( ! current_user_can( wpmt_capability() ) ) {
		return $actions;
	}
	$group = wp_list_pluck( wpmt_media_bulk_list(), 'label' );
	foreach ( array( 'wpmt_wm_exclude', 'wpmt_wm_include' ) as $key ) {
		if ( isset( $actions[ $key ] ) ) {
			$group[ $key ] = $actions[ $key ];
			unset( $actions[ $key ] );
		}
	}
	$actions[ __( 'Media Toolkit', 'wp-media-toolkit' ) ] = $group;
	return $actions;
}

/**
 * Run one job on one image, with the same checks as its single button.
 *
 * @param string $job           'regenerate', 'wm_apply', 'wm_remove', 'webp_convert' or 'webp_delete'.
 * @param int    $attachment_id Attachment ID.
 * @return array array( 'status' => 'done' | 'skipped' | 'error', 'message' => text for the user )
 */
function wpmt_media_bulk_run( $job, $attachment_id ) {
	$skip = function ( $message ) {
		return array(
			'status'  => 'skipped',
			'message' => $message,
		);
	};

	if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) || ! current_user_can( 'edit_post', $attachment_id ) ) {
		return array(
			'status'  => 'error',
			'message' => __( 'You can\'t change this item.', 'wp-media-toolkit' ),
		);
	}
	if ( ! wp_attachment_is_image( $attachment_id ) || wpmt_icons_is_icon( $attachment_id ) || 'image/svg+xml' === get_post_mime_type( $attachment_id ) ) {
		return $skip( __( 'Skipped: not a photo (file, SVG or library icon).', 'wp-media-toolkit' ) );
	}

	if ( 'regenerate' === $job ) {
		if ( ! wpmt_media_can_regenerate( $attachment_id ) ) {
			return $skip( __( 'Skipped: this server can\'t resize this type of image.', 'wp-media-toolkit' ) );
		}
		$result = wpmt_regenerate_image( $attachment_id, array( 'mode' => 'all' ) );
		if ( 'error' === $result['status'] ) {
			return $result;
		}
		return array(
			'status'  => 'done',
			'message' => __( 'Sizes regenerated.', 'wp-media-toolkit' ),
		);
	}

	if ( ! in_array( $job, array( 'wm_apply', 'wm_remove', 'webp_convert', 'webp_delete' ), true ) ) {
		return array(
			'status'  => 'error',
			'message' => __( 'Unknown action.', 'wp-media-toolkit' ),
		);
	}

	// Not available for this image: say why instead of failing.
	if ( ! in_array( $job, wpmt_media_single_available( $attachment_id ), true ) ) {
		switch ( $job ) {
			case 'wm_apply':
				$reason = wpmt_watermark_skip_reason( $attachment_id );
				$labels = wpmt_watermark_skip_labels();
				if ( ! array_key_exists( (string) get_post_mime_type( $attachment_id ), wpmt_watermark_types() ) ) {
					return $skip( __( 'Skipped: this image type can\'t get a watermark.', 'wp-media-toolkit' ) );
				}
				if ( '' !== $reason && isset( $labels[ $reason ] ) ) {
					/* translators: %s: reason, e.g. "Banner-shaped". */
					return $skip( sprintf( __( 'Skipped: %s.', 'wp-media-toolkit' ), $labels[ $reason ] ) );
				}
				return $skip( wpmt_watermark_not_ready_message() );
			case 'wm_remove':
				return $skip( __( 'Skipped: no watermark.', 'wp-media-toolkit' ) );
			case 'webp_convert':
				return $skip( __( 'Skipped: this image type is not chosen on the WebP tab.', 'wp-media-toolkit' ) );
			default:
				return $skip( __( 'Skipped: no WebP copies.', 'wp-media-toolkit' ) );
		}
	}
	return wpmt_media_single_run( $job, $attachment_id );
}

/**
 * With JavaScript: one image per request.
 */
function wpmt_ajax_media_bulk() {
	check_ajax_referer( 'wpmt_media_bulk', 'nonce' );
	if ( ! current_user_can( wpmt_capability() ) ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'wp-media-toolkit' ) ), 403 );
	}
	$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$job = isset( $_POST['job'] ) ? sanitize_key( wp_unslash( $_POST['job'] ) ) : '';

	$result = wpmt_media_bulk_run( $job, $id );
	$parts  = $id && 'attachment' === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ? wpmt_media_refresh_parts( $id ) : array();
	wp_send_json_success( array_merge( $result, $parts ) );
}

/**
 * Without JavaScript: run in this request (time-limited), then show the counts.
 *
 * @param string $redirect Where WordPress goes back to.
 * @param string $action   Chosen bulk action.
 * @param int[]  $ids      Selected attachment IDs.
 * @return string
 */
function wpmt_media_bulk_handle( $redirect, $action, $ids ) {
	$list = wpmt_media_bulk_list();
	if ( ! isset( $list[ $action ] ) || ! current_user_can( wpmt_capability() ) ) {
		return $redirect;
	}
	wp_raise_memory_limit( 'image' );

	$counts  = array(
		'done'    => 0,
		'skipped' => 0,
		'error'   => 0,
		'left'    => 0,
	);
	$started = microtime( true );
	foreach ( array_map( 'absint', (array) $ids ) as $id ) {
		if ( microtime( true ) - $started > WPMT_BULK_TIME_LIMIT ) {
			++$counts['left'];
			continue;
		}
		$result = wpmt_media_bulk_run( $list[ $action ]['do'], $id );
		++$counts[ $result['status'] ];
	}

	return add_query_arg(
		array(
			'wpmt_bulk'        => $action,
			'wpmt_bulk_counts' => implode( '-', $counts ),
		),
		$redirect
	);
}

/**
 * Summary text: "Convert to WebP: 8 done, 1 skipped, 1 failed."
 *
 * @param string $label  Action label.
 * @param array  $counts done, skipped, error, left.
 * @return string
 */
function wpmt_media_bulk_summary( $label, $counts ) {
	$parts = array(
		/* translators: %s: number of images. */
		sprintf( _n( '%s image done', '%s images done', $counts['done'], 'wp-media-toolkit' ), number_format_i18n( $counts['done'] ) ),
	);
	if ( $counts['skipped'] ) {
		/* translators: %s: number of images. */
		$parts[] = sprintf( _n( '%s skipped', '%s skipped', $counts['skipped'], 'wp-media-toolkit' ), number_format_i18n( $counts['skipped'] ) );
	}
	if ( $counts['error'] ) {
		/* translators: %s: number of images. */
		$parts[] = sprintf( _n( '%s failed', '%s failed', $counts['error'], 'wp-media-toolkit' ), number_format_i18n( $counts['error'] ) );
	}
	/* translators: 1: action, e.g. "Convert to WebP", 2: counts, e.g. "8 images done, 1 skipped". */
	$text = sprintf( __( '%1$s: %2$s.', 'wp-media-toolkit' ), $label, implode( ', ', $parts ) );
	if ( ! empty( $counts['left'] ) ) {
		/* translators: %s: number of images. */
		$text .= ' ' . sprintf( _n( '%s image was not reached in time: select it and run the action again.', '%s images were not reached in time: select them and run the action again.', $counts['left'], 'wp-media-toolkit' ), number_format_i18n( $counts['left'] ) );
	}
	return $text;
}

/**
 * Notice after the no-JavaScript fallback.
 */
function wpmt_media_bulk_notice() {
	global $pagenow;
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only picks a message to display.
	if ( 'upload.php' !== $pagenow || ! isset( $_GET['wpmt_bulk'], $_GET['wpmt_bulk_counts'] ) ) {
		return;
	}
	$action = sanitize_key( wp_unslash( $_GET['wpmt_bulk'] ) );
	$values = array_map( 'absint', explode( '-', sanitize_text_field( wp_unslash( $_GET['wpmt_bulk_counts'] ) ) ) );
	// phpcs:enable
	$list = wpmt_media_bulk_list();
	if ( ! isset( $list[ $action ] ) || 4 !== count( $values ) ) {
		return;
	}
	$counts = array_combine( array( 'done', 'skipped', 'error', 'left' ), $values );
	$type   = $counts['error'] || $counts['left'] ? 'warning' : 'success';
	printf(
		'<div class="notice notice-%1$s is-dismissible wpmt-msg"><p>%2$s</p></div>',
		esc_attr( $type ),
		esc_html( wpmt_media_bulk_summary( $list[ $action ]['label'], $counts ) )
	);
}

/**
 * Remove our query args from the address after the notice.
 *
 * @param string[] $args Removable query args.
 * @return string[]
 */
function wpmt_media_bulk_removable_args( $args ) {
	$args[] = 'wpmt_bulk';
	$args[] = 'wpmt_bulk_counts';
	return $args;
}

/**
 * Script for the bulk actions (needs the single-image script for refreshing rows).
 *
 * @param string $hook Current admin page hook.
 */
function wpmt_media_bulk_assets( $hook ) {
	if ( 'upload.php' !== $hook || ! current_user_can( wpmt_capability() ) ) {
		return;
	}
	if ( ! wp_script_is( 'wpmt-media-library', 'enqueued' ) ) {
		wpmt_media_library_script();
	}

	$actions = array();
	foreach ( wpmt_media_bulk_list() as $key => $def ) {
		$actions[ $key ] = array(
			'job'     => $def['do'],
			'label'   => $def['label'],
			'confirm' => $def['confirm'],
		);
	}
	wp_enqueue_script( 'wpmt-media-bulk', WPMT_URL . 'admin/js/media-bulk-actions.js', array( 'wpmt-media-library' ), WPMT_VERSION, true );
	wp_localize_script(
		'wpmt-media-bulk',
		'wpmtMediaBulk',
		array(
			'nonce'   => wp_create_nonce( 'wpmt_media_bulk' ),
			'actions' => $actions,
			'i18n'    => array(
				'none'     => __( 'Please select one or more images first.', 'wp-media-toolkit' ),
				/* translators: 1: action, 2: number done so far, 3: total. */
				'progress' => __( '%1$s: %2$s of %3$s images...', 'wp-media-toolkit' ),
				'stop'     => __( 'Stop', 'wp-media-toolkit' ),
				'stopped'  => __( 'Stopped.', 'wp-media-toolkit' ),
				'working'  => __( 'Working...', 'wp-media-toolkit' ),
				'error'    => __( 'Something went wrong. Please try again.', 'wp-media-toolkit' ),
				/* translators: %s: number of images. */
				'done'     => __( '%s done', 'wp-media-toolkit' ),
				/* translators: %s: number of images. */
				'skipped'  => __( '%s skipped', 'wp-media-toolkit' ),
				/* translators: %s: number of images. */
				'failed'   => __( '%s failed', 'wp-media-toolkit' ),
				/* translators: %s: number of images. */
				'left'     => __( '%s not done (stopped)', 'wp-media-toolkit' ),
			),
		)
	);
}
