<?php
/**
 * Single-image actions (roadmap #27 watermark, #28 WebP): add/update/remove the watermark and
 * create/delete the WebP copies of ONE image.
 *
 * Shown as buttons in the Media Library list (action bar, `media_row_actions`) and in the "Image tools" box of the
 * image edit screen (admin/attachment-edit.php), which also has the "Don't add a watermark" switch
 * (actions wm_exclude / wm_include, no list button). Same rules as the bulk tools:
 * - Watermark: only images the watermark rules allow (no skip reason, see wpmt_watermark_skip_reason()); a watermark
 *   can always be removed. Uses wpmt_watermark_apply() / wpmt_watermark_restore() (backups, never twice).
 * - WebP: only the types chosen on the WebP tab; works even when "Convert on upload" is off.
 *   Uses wpmt_webp_convert_attachment( $id, null, true ) / wpmt_webp_delete_attachment().
 *
 * Works without JavaScript (admin-post.php, then back with a notice). With JavaScript (admin/js/media-library.js)
 * it runs over AJAX and the answer carries the new buttons, status columns and edit-screen boxes.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'media_row_actions', 'wpmt_media_single_row_actions', 11, 2 );
add_action( 'admin_post_wpmt_media_action', 'wpmt_handle_media_action' );
add_action( 'wp_ajax_wpmt_media_action', 'wpmt_ajax_media_action' );
add_action( 'admin_notices', 'wpmt_media_action_notice' );
add_filter( 'removable_query_args', 'wpmt_media_action_removable_args' );

/**
 * The actions. Labels for 'wm_apply' / 'webp_convert' change when the image already has a watermark / copies.
 *
 * @return array slug => array( 'label', 'label_again', 'busy', 'slot' (row action key), 'confirm' )
 */
function wpmt_media_single_actions() {
	return array(
		'wm_apply'     => array(
			'label'       => __( 'Add watermark', 'wp-media-toolkit' ),
			'label_again' => __( 'Update watermark', 'wp-media-toolkit' ),
			'busy'        => __( 'Adding the watermark...', 'wp-media-toolkit' ),
			'slot'        => 'wpmt_wm',
			'confirm'     => '',
		),
		'wm_remove'    => array(
			'label'       => __( 'Remove watermark', 'wp-media-toolkit' ),
			'label_again' => '',
			'busy'        => __( 'Removing the watermark...', 'wp-media-toolkit' ),
			'slot'        => 'wpmt_wm',
			'confirm'     => __( 'Remove the watermark from this image? The original files are put back.', 'wp-media-toolkit' ),
		),
		'webp_convert' => array(
			'label'       => __( 'Convert to WebP', 'wp-media-toolkit' ),
			'label_again' => __( 'Convert to WebP again', 'wp-media-toolkit' ),
			'busy'        => __( 'Creating WebP copies...', 'wp-media-toolkit' ),
			'slot'        => 'wpmt_webp',
			'confirm'     => '',
		),
		'webp_delete'  => array(
			'label'       => __( 'Delete WebP copies', 'wp-media-toolkit' ),
			'label_again' => '',
			'busy'        => __( 'Deleting WebP copies...', 'wp-media-toolkit' ),
			'slot'        => 'wpmt_webp',
			'confirm'     => __( 'Delete the WebP copies of this image? Visitors get the JPEG/PNG files again.', 'wp-media-toolkit' ),
		),
		// The "Don't add a watermark" switch in the Image tools box (no slot = not a button).
		'wm_exclude'   => array(
			'label'       => __( 'Don\'t add a watermark', 'wp-media-toolkit' ),
			'label_again' => '',
			'busy'        => __( 'Saving...', 'wp-media-toolkit' ),
			'slot'        => '',
			'confirm'     => __( 'This image has a watermark. Remove it and never add one to this image?', 'wp-media-toolkit' ),
		),
		'wm_include'   => array(
			'label'       => __( 'Allow a watermark', 'wp-media-toolkit' ),
			'label_again' => '',
			'busy'        => __( 'Saving...', 'wp-media-toolkit' ),
			'slot'        => '',
			'confirm'     => '',
		),
	);
}

/**
 * Which actions the current user can run on this image right now.
 *
 * @param int $attachment_id Attachment ID.
 * @return string[] Action slugs, in the order of wpmt_media_single_actions().
 */
function wpmt_media_single_available( $attachment_id ) {
	$mime = get_post_mime_type( $attachment_id );
	if ( ! current_user_can( wpmt_capability() ) || ! current_user_can( 'edit_post', $attachment_id )
		|| ! wp_attachment_is_image( $attachment_id ) || 'image/svg+xml' === $mime || wpmt_icons_is_icon( $attachment_id ) ) {
		return array();
	}

	$available = array();

	// Watermark: allowed by the rules (no skip reason), a watermark chosen and GD available.
	if ( array_key_exists( $mime, wpmt_watermark_types() ) ) {
		$applied = wpmt_watermark_is_applied( $attachment_id );
		if ( '' === wpmt_watermark_skip_reason( $attachment_id ) && wpmt_watermark_ready() && wpmt_watermark_gd_supported() ) {
			$available[] = 'wm_apply';
		}
		if ( $applied ) {
			$available[] = 'wm_remove';
		}
		// The switch, once the watermark is in use (same as the Media Library's watermark column).
		if ( wpmt_media_watermark_in_use() ) {
			$available[] = get_post_meta( $attachment_id, WPMT_WATERMARK_EXCLUDE, true ) ? 'wm_include' : 'wm_exclude';
		}
	}

	// WebP: a type chosen on the WebP tab, and a server that can write WebP. Copies can always be deleted.
	if ( in_array( $mime, wpmt_webp_settings()['types'], true ) && wpmt_webp_server_supported() ) {
		$available[] = 'webp_convert';
	}
	if ( '' !== (string) get_post_meta( $attachment_id, WPMT_WEBP_FLAG, true ) ) {
		$available[] = 'webp_delete';
	}

	return $available;
}

/**
 * Label of an action for this image ("Add watermark" or "Update watermark", ...).
 *
 * @param string $action        Action slug.
 * @param int    $attachment_id Attachment ID.
 * @return string
 */
function wpmt_media_single_label( $action, $attachment_id ) {
	$def   = wpmt_media_single_actions()[ $action ];
	$again = ( 'wm_apply' === $action && wpmt_watermark_is_applied( $attachment_id ) )
		|| ( 'webp_convert' === $action && '' !== (string) get_post_meta( $attachment_id, WPMT_WEBP_FLAG, true ) );
	return $again && $def['label_again'] ? $def['label_again'] : $def['label'];
}

/**
 * The link/button for one action. Works as a plain link without JavaScript.
 *
 * @param string $action        Action slug.
 * @param int    $attachment_id Attachment ID.
 * @param string $class         Extra classes (e.g. 'button' on the edit screen).
 * @return string HTML.
 */
function wpmt_media_single_link( $action, $attachment_id, $class = '' ) {
	$def = wpmt_media_single_actions()[ $action ];
	$url = wp_nonce_url(
		add_query_arg(
			array(
				'action' => 'wpmt_media_action',
				'do'     => $action,
				'id'     => $attachment_id,
			),
			admin_url( 'admin-post.php' )
		),
		'wpmt_media_action_' . $attachment_id
	);

	return sprintf(
		'<a href="%1$s" class="%2$s" data-do="%3$s" data-id="%4$d" data-nonce="%5$s" data-busy="%6$s" data-slot="%7$s"%8$s>%9$s</a>',
		esc_url( $url ),
		esc_attr( trim( 'wpmt-media-action wpmt-action-' . $action . ' ' . $class ) ),
		esc_attr( $action ),
		(int) $attachment_id,
		esc_attr( wp_create_nonce( 'wpmt_media_action_' . $attachment_id ) ),
		esc_attr( $def['busy'] ),
		esc_attr( $def['slot'] ),
		$def['confirm'] ? ' data-wpmt-confirm="' . esc_attr( $def['confirm'] ) . '"' : '',
		esc_html( wpmt_media_single_label( $action, $attachment_id ) )
	);
}

/**
 * Row action links for the list: one watermark link and one WebP link per image, so the bar stays short.
 * Watermarked images show "Remove watermark"; images with copies show "Delete WebP copies".
 * (The edit screen shows every available action.)
 *
 * @param int $attachment_id Attachment ID.
 * @return array slot => link HTML ('' = no link in that slot).
 */
function wpmt_media_single_row_links( $attachment_id ) {
	$available = wpmt_media_single_available( $attachment_id );
	$links     = array(
		'wpmt_wm'   => '',
		'wpmt_webp' => '',
	);

	if ( in_array( 'wm_remove', $available, true ) ) {
		$links['wpmt_wm'] = wpmt_media_single_link( 'wm_remove', $attachment_id );
	} elseif ( in_array( 'wm_apply', $available, true ) ) {
		$links['wpmt_wm'] = wpmt_media_single_link( 'wm_apply', $attachment_id );
	}

	if ( in_array( 'webp_delete', $available, true ) ) {
		$links['wpmt_webp'] = wpmt_media_single_link( 'webp_delete', $attachment_id );
	} elseif ( in_array( 'webp_convert', $available, true ) ) {
		$links['wpmt_webp'] = wpmt_media_single_link( 'webp_convert', $attachment_id );
	}

	return $links;
}

/**
 * Add the links to the Media Library list (after "Regenerate").
 *
 * @param array   $actions Action key => link HTML.
 * @param WP_Post $post    Attachment.
 * @return array
 */
function wpmt_media_single_row_actions( $actions, $post ) {
	foreach ( wpmt_media_single_row_links( $post->ID ) as $slot => $link ) {
		if ( '' !== $link ) {
			$actions[ $slot ] = $link;
		}
	}
	return $actions;
}

/**
 * Run one action after the permission checks.
 *
 * @param string $action        Action slug.
 * @param int    $attachment_id Attachment ID.
 * @return array array( 'status' => 'done' | 'skipped' | 'error', 'message' => text for the user )
 */
function wpmt_media_single_run( $action, $attachment_id ) {
	if ( ! $attachment_id || ! in_array( $action, wpmt_media_single_available( $attachment_id ), true ) ) {
		return array(
			'status'  => 'error',
			'message' => __( 'This action is not available for this image.', 'wp-media-toolkit' ),
		);
	}

	switch ( $action ) {
		case 'wm_apply':
			$update = wpmt_watermark_is_applied( $attachment_id );
			$result = wpmt_watermark_apply( $attachment_id );
			$files  = count( wpmt_watermark_get_record( $attachment_id )['files'] );
			if ( ! $files ) {
				$done = __( 'No file got a watermark: they are all too small for it with the current settings.', 'wp-media-toolkit' );
			} elseif ( $update ) {
				/* translators: %s: number of files. */
				$done = sprintf( _n( 'Watermark updated on %s file.', 'Watermark updated on %s files.', $files, 'wp-media-toolkit' ), number_format_i18n( $files ) );
			} else {
				/* translators: %s: number of files. */
				$done = sprintf( _n( 'Watermark added to %s file.', 'Watermark added to %s files.', $files, 'wp-media-toolkit' ), number_format_i18n( $files ) );
			}
			break;

		case 'wm_remove':
			$result = wpmt_watermark_restore( $attachment_id );
			$done   = __( 'Watermark removed. The original files are back.', 'wp-media-toolkit' );
			break;

		case 'webp_convert':
			$result = wpmt_webp_convert_attachment( $attachment_id, null, true );
			$sum    = wpmt_webp_summary( $attachment_id );
			$done   = $sum['copies']
				? sprintf(
					/* translators: 1: number of WebP copies, 2: percentage smaller, 3: bytes saved, e.g. "120 KB". */
					_n( '%1$s WebP copy created, %2$s%% smaller (%3$s saved).', '%1$s WebP copies created, %2$s%% smaller (%3$s saved).', $sum['copies'], 'wp-media-toolkit' ),
					number_format_i18n( $sum['copies'] ),
					number_format_i18n( $sum['percent'] ),
					size_format( $sum['saved'], 1 )
				)
				: __( 'The WebP copies were larger than the originals, so none were kept.', 'wp-media-toolkit' );
			break;

		case 'wm_exclude':
		case 'wm_include':
			$had = wpmt_watermark_is_applied( $attachment_id );
			wpmt_media_watermark_set_excluded( $attachment_id, 'wm_exclude' === $action );
			$result = array(
				'status'  => 'done',
				'message' => '',
			);
			if ( 'wm_include' === $action ) {
				$done = __( 'This image may get a watermark again. Use "Add watermark" to add it now.', 'wp-media-toolkit' );
			} elseif ( $had ) {
				$done = __( 'Saved. The watermark was removed, and this image won\'t get one again.', 'wp-media-toolkit' );
			} else {
				$done = __( 'Saved. This image won\'t get a watermark.', 'wp-media-toolkit' );
			}
			break;

		default: // webp_delete.
			$result = wpmt_webp_delete_attachment( $attachment_id );
			$done   = __( 'WebP copies deleted. Visitors get the original files.', 'wp-media-toolkit' );
	}

	if ( 'error' === $result['status'] ) {
		return array(
			'status'  => 'error',
			'message' => $result['message'] ? $result['message'] : __( 'Something went wrong. Please try again.', 'wp-media-toolkit' ),
		);
	}
	return array(
		'status'  => $result['status'],
		'message' => $done,
	);
}

/**
 * Without JavaScript: run, then go back with ?wpmt_media_done=action&wpmt_media_status=done|error.
 */
function wpmt_handle_media_action() {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	check_admin_referer( 'wpmt_media_action_' . $id );
	$action = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';

	$result = wpmt_media_single_run( $action, $id );
	$back   = wp_get_referer() ? wp_get_referer() : admin_url( 'upload.php' );

	wp_safe_redirect(
		add_query_arg(
			array(
				'wpmt_media_done'   => $action,
				'wpmt_media_status' => 'error' === $result['status'] ? 'error' : 'done',
			),
			$back
		)
	);
	exit;
}

/**
 * With JavaScript: run and answer with the message and the parts of the page to refresh.
 */
function wpmt_ajax_media_action() {
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	check_ajax_referer( 'wpmt_media_action_' . $id, 'nonce' );
	$action = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';

	$result = wpmt_media_single_run( $action, $id );
	$data   = array_merge( array( 'message' => $result['message'] ), wpmt_media_refresh_parts( $id ) );

	if ( 'error' === $result['status'] ) {
		wp_send_json_error( $data );
	}
	wp_send_json_success( $data );
}

/**
 * Fresh HTML of everything an action can change, for the script to swap in:
 * the list's links and status columns, and the edit screen's Image tools box.
 * (The Files & sizes popup loads its table fresh each time it opens.)
 *
 * @param int $attachment_id Attachment ID.
 * @return array
 */
function wpmt_media_refresh_parts( $attachment_id ) {
	$parts = array(
		'links'   => wpmt_media_single_row_links( $attachment_id ),
		'columns' => array(
			'wpmt_watermark' => wpmt_media_watermark_status_html( $attachment_id ),
		),
	);

	ob_start();
	wpmt_media_webp_column_content( 'wpmt_webp', $attachment_id );
	$parts['columns']['wpmt_webp'] = ob_get_clean();

	if ( function_exists( 'wpmt_attachment_tools_html' ) ) {
		$parts['boxes'] = array(
			'tools' => wpmt_attachment_tools_html( $attachment_id ),
		);
	}
	return $parts;
}

/**
 * Notice after the no-JavaScript link (Media Library and the image edit screen).
 */
function wpmt_media_action_notice() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only picks a message to display.
	if ( ! isset( $_GET['wpmt_media_done'], $_GET['wpmt_media_status'] ) ) {
		return;
	}
	$action = sanitize_key( wp_unslash( $_GET['wpmt_media_done'] ) );
	$error  = 'error' === sanitize_key( wp_unslash( $_GET['wpmt_media_status'] ) );
	// phpcs:enable
	$actions = wpmt_media_single_actions();
	if ( ! isset( $actions[ $action ] ) ) {
		return;
	}
	$text = $error
		? __( 'The action could not be completed. Please try again.', 'wp-media-toolkit' )
		/* translators: %s: action name, e.g. "Add watermark". */
		: sprintf( __( 'Done: %s.', 'wp-media-toolkit' ), $actions[ $action ]['label'] );
	printf( '<div class="notice notice-%1$s is-dismissible wpmt-msg"><p>%2$s</p></div>', $error ? 'error' : 'success', esc_html( $text ) );
}

/**
 * Remove the notice arguments from the address bar afterwards.
 *
 * @param string[] $args Query args.
 * @return string[]
 */
function wpmt_media_action_removable_args( $args ) {
	$args[] = 'wpmt_media_done';
	$args[] = 'wpmt_media_status';
	return $args;
}
