<?php
/**
 * Media Library: watermark status column and filter (#20), and keeping single images clean (owner's request).
 *
 * - List view column "Watermark": Yes / No (with the reason when an image is skipped) / Excluded.
 * - Filter dropdown: With watermark / Without watermark / Excluded by you.
 * - Bulk actions (list view): "Exclude from watermark" (removes it if the image has one) and "Allow watermark".
 * - Image details (grid view pop-up): checkbox "Don't add a watermark". On the image edit screen it is a switch
 *   in the "Image tools" box instead (admin/attachment-edit.php).
 *
 * Shown only once the watermark is in use (turned on, chosen, or some image has one or is excluded),
 * and only to users with wpmt_capability(). Post meta format: header of includes/watermark.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'manage_media_columns', 'wpmt_media_watermark_column', 21 );
add_action( 'manage_media_custom_column', 'wpmt_media_watermark_column_content', 10, 2 );
add_action( 'restrict_manage_posts', 'wpmt_media_watermark_filter_dropdown', 11, 2 );
add_action( 'pre_get_posts', 'wpmt_media_watermark_filter_query' );
add_filter( 'bulk_actions-upload', 'wpmt_media_watermark_bulk_actions' );
add_filter( 'handle_bulk_actions-upload', 'wpmt_media_watermark_handle_bulk', 10, 3 );
add_action( 'admin_notices', 'wpmt_media_watermark_bulk_notice' );
add_filter( 'removable_query_args', 'wpmt_media_watermark_removable_args' );
add_filter( 'attachment_fields_to_edit', 'wpmt_media_watermark_field', 10, 2 );
add_filter( 'attachment_fields_to_save', 'wpmt_media_watermark_field_save', 10, 2 );

/**
 * Show the watermark tools to this user?
 *
 * @return bool
 */
function wpmt_media_watermark_in_use() {
	static $in_use = null;

	if ( null === $in_use ) {
		$stats  = wpmt_watermark_stats();
		$in_use = current_user_can( wpmt_capability() )
			&& ( wpmt_watermark_settings()['enabled'] || wpmt_watermark_ready() || $stats['images'] || $stats['excluded'] );
	}
	return $in_use;
}

/**
 * Add the "Watermark" column after "WebP", "Dimensions" or at the end.
 *
 * @param array $columns Column key => label.
 * @return array
 */
function wpmt_media_watermark_column( $columns ) {
	if ( ! wpmt_media_watermark_in_use() ) {
		return $columns;
	}
	$new   = array( 'wpmt_watermark' => __( 'Watermark', 'wp-media-toolkit' ) );
	$after = isset( $columns['wpmt_webp'] ) ? 'wpmt_webp' : 'wpmt_dimensions';
	if ( ! isset( $columns[ $after ] ) ) {
		return $columns + $new;
	}
	$result = array();
	foreach ( $columns as $key => $label ) {
		$result[ $key ] = $label;
		if ( $after === $key ) {
			$result += $new;
		}
	}
	return $result;
}

/**
 * One line of status: "Yes" (number of files), "Excluded", "No" (+ why it is skipped), or a dash.
 *
 * @param int $post_id Attachment ID.
 * @return string HTML.
 */
function wpmt_media_watermark_status_html( $post_id ) {
	if ( ! array_key_exists( get_post_mime_type( $post_id ), wpmt_watermark_types() ) ) {
		return '<span aria-hidden="true">&#8212;</span><span class="screen-reader-text">' . esc_html__( 'Can\'t get a watermark (not a JPEG, PNG or WebP)', 'wp-media-toolkit' ) . '</span>';
	}

	if ( wpmt_watermark_is_applied( $post_id ) ) {
		$files = count( wpmt_watermark_get_record( $post_id )['files'] );
		return '<span class="wpmt-status wpmt-status-yes">' . esc_html__( 'Yes', 'wp-media-toolkit' ) . '</span>'
			/* translators: %s: number of files. */
			. '<span class="wpmt-original">' . esc_html( sprintf( _n( '%s file', '%s files', $files, 'wp-media-toolkit' ), number_format_i18n( $files ) ) ) . '</span>';
	}

	$reason = wpmt_watermark_skip_reason( $post_id );
	$labels = wpmt_watermark_skip_labels();
	if ( 'excluded' === $reason ) {
		return '<span class="wpmt-status wpmt-status-excluded">' . esc_html__( 'Excluded', 'wp-media-toolkit' ) . '</span>';
	}
	$html = '<span class="wpmt-status wpmt-status-no">' . esc_html__( 'No', 'wp-media-toolkit' ) . '</span>';
	if ( '' !== $reason ) {
		$label = $labels[ $reason ];
		if ( 'name' === $reason ) {
			/* translators: %s: the word found in the file name, e.g. "logo". */
			$label = sprintf( __( 'Skipped: file name contains "%s"', 'wp-media-toolkit' ), wpmt_watermark_keyword_match( $post_id, wp_get_attachment_metadata( $post_id ) ) );
		} else {
			/* translators: %s: reason, e.g. "Banner-shaped". */
			$label = sprintf( __( 'Skipped: %s', 'wp-media-toolkit' ), $label );
		}
		$html .= '<span class="wpmt-original">' . esc_html( $label ) . '</span>';
	}
	return $html;
}

/**
 * Print the column.
 *
 * @param string $column  Column key.
 * @param int    $post_id Attachment ID.
 */
function wpmt_media_watermark_column_content( $column, $post_id ) {
	if ( 'wpmt_watermark' === $column ) {
		echo wp_kses_post( wpmt_media_watermark_status_html( $post_id ) );
	}
}

/**
 * Current value of the filter: 'yes', 'no', 'excluded' or ''.
 *
 * @return string
 */
function wpmt_media_watermark_filter_value() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
	$value = isset( $_GET['wpmt_watermark'] ) ? sanitize_key( wp_unslash( $_GET['wpmt_watermark'] ) ) : '';
	return in_array( $value, array( 'yes', 'no', 'excluded' ), true ) ? $value : '';
}

/**
 * The "Watermark" dropdown next to the Media Library's other filters (list view).
 *
 * @param string $post_type Post type of the list.
 * @param string $which     'top' or 'bottom' table navigation.
 */
function wpmt_media_watermark_filter_dropdown( $post_type, $which = 'top' ) {
	if ( 'attachment' !== $post_type || 'top' !== $which || ! wpmt_media_watermark_in_use() ) {
		return;
	}
	$current = wpmt_media_watermark_filter_value();
	$options = array(
		''         => __( 'All watermark statuses', 'wp-media-toolkit' ),
		'yes'      => __( 'With watermark', 'wp-media-toolkit' ),
		'no'       => __( 'Without watermark', 'wp-media-toolkit' ),
		'excluded' => __( 'Excluded from watermark', 'wp-media-toolkit' ),
	);
	?>
	<label for="wpmt-watermark-filter" class="screen-reader-text"><?php esc_html_e( 'Filter by watermark status', 'wp-media-toolkit' ); ?></label>
	<select name="wpmt_watermark" id="wpmt-watermark-filter">
		<?php foreach ( $options as $value => $label ) : ?>
			<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $label ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}

/**
 * Apply the filter to the Media Library list query. "Without" lists only the chosen image types.
 *
 * @param WP_Query $query Query.
 */
function wpmt_media_watermark_filter_query( $query ) {
	global $pagenow;

	if ( ! is_admin() || 'upload.php' !== $pagenow || ! $query->is_main_query() ) {
		return;
	}
	$value = wpmt_media_watermark_filter_value();
	if ( '' === $value ) {
		return;
	}

	$meta_query   = $query->get( 'meta_query' );
	$meta_query   = is_array( $meta_query ) ? $meta_query : array();
	$meta_query[] = array(
		'key'     => 'excluded' === $value ? WPMT_WATERMARK_EXCLUDE : WPMT_WATERMARK_FLAG,
		'compare' => 'no' === $value ? 'NOT EXISTS' : 'EXISTS',
	);
	$query->set( 'meta_query', $meta_query );

	if ( 'no' === $value && ! $query->get( 'post_mime_type' ) ) {
		$types = wpmt_watermark_settings()['types'];
		$query->set( 'post_mime_type', $types ? $types : array_keys( wpmt_watermark_types() ) );
	}
}

/**
 * Bulk actions in the list view.
 *
 * @param array $actions Action => label.
 * @return array
 */
function wpmt_media_watermark_bulk_actions( $actions ) {
	if ( wpmt_media_watermark_in_use() ) {
		$actions['wpmt_wm_exclude'] = __( 'Exclude from watermark', 'wp-media-toolkit' );
		$actions['wpmt_wm_include'] = __( 'Allow watermark', 'wp-media-toolkit' );
	}
	return $actions;
}

/**
 * Run a bulk action. WordPress has already checked the list's nonce ('bulk-media').
 *
 * @param string $redirect URL to go back to.
 * @param string $action   Bulk action.
 * @param int[]  $ids      Selected attachment IDs.
 * @return string
 */
function wpmt_media_watermark_handle_bulk( $redirect, $action, $ids ) {
	if ( ! in_array( $action, array( 'wpmt_wm_exclude', 'wpmt_wm_include' ), true ) || ! current_user_can( wpmt_capability() ) ) {
		return $redirect;
	}
	$done = 0;
	foreach ( array_map( 'absint', (array) $ids ) as $id ) {
		if ( ! wp_attachment_is_image( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		wpmt_media_watermark_set_excluded( $id, 'wpmt_wm_exclude' === $action );
		$done++;
	}
	return add_query_arg(
		array(
			'wpmt_wm_done'   => $done,
			'wpmt_wm_action' => 'wpmt_wm_exclude' === $action ? 'exclude' : 'include',
		),
		$redirect
	);
}

/**
 * Exclude an image (removes its watermark) or allow it again (it gets one on the next Bulk watermark > Add).
 *
 * @param int  $attachment_id Attachment ID.
 * @param bool $exclude       True to exclude.
 */
function wpmt_media_watermark_set_excluded( $attachment_id, $exclude ) {
	if ( ! $exclude ) {
		delete_post_meta( $attachment_id, WPMT_WATERMARK_EXCLUDE );
		return;
	}
	update_post_meta( $attachment_id, WPMT_WATERMARK_EXCLUDE, 1 );
	if ( wpmt_watermark_is_applied( $attachment_id ) ) {
		wpmt_watermark_restore( $attachment_id );
	}
}

/**
 * Message after a bulk action (the Media Library is not the plugin's screen, so a normal notice).
 */
function wpmt_media_watermark_bulk_notice() {
	global $pagenow;
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only picks a message to display.
	if ( 'upload.php' !== $pagenow || ! isset( $_GET['wpmt_wm_done'], $_GET['wpmt_wm_action'] ) ) {
		return;
	}
	$count   = absint( $_GET['wpmt_wm_done'] );
	$exclude = 'exclude' === sanitize_key( wp_unslash( $_GET['wpmt_wm_action'] ) );
	// phpcs:enable
	$text = $exclude
		/* translators: %s: number of images. */
		? _n( '%s image excluded from the watermark. Its watermark was removed if it had one.', '%s images excluded from the watermark. Their watermark was removed if they had one.', $count, 'wp-media-toolkit' )
		/* translators: %s: number of images. */
		: _n( '%s image may get a watermark again. Use Media Toolkit > Watermark > Bulk watermark to add it.', '%s images may get a watermark again. Use Media Toolkit > Watermark > Bulk watermark to add it.', $count, 'wp-media-toolkit' );
	printf( '<div class="notice notice-success is-dismissible wpmt-msg"><p>%s</p></div>', esc_html( sprintf( $text, number_format_i18n( $count ) ) ) );
}

/**
 * Remove the bulk action's message arguments from the address bar afterwards.
 *
 * @param string[] $args Query args.
 * @return string[]
 */
function wpmt_media_watermark_removable_args( $args ) {
	$args[] = 'wpmt_wm_done';
	$args[] = 'wpmt_wm_action';
	return $args;
}

/**
 * "Don't add a watermark" checkbox in the image details (grid view pop-up, edit screen).
 *
 * @param array   $fields Form fields.
 * @param WP_Post $post   Attachment.
 * @return array
 */
function wpmt_media_watermark_field( $fields, $post ) {
	global $pagenow;
	if ( ! wp_attachment_is_image( $post ) || ! array_key_exists( $post->post_mime_type, wpmt_watermark_types() ) || ! wpmt_media_watermark_in_use() ) {
		return $fields;
	}
	// The image edit screen has this as a switch in the "Image tools" box (admin/attachment-edit.php).
	if ( 'post.php' === $pagenow ) {
		return $fields;
	}
	$name = 'attachments[' . $post->ID . ']';
	$html = sprintf(
		'<input type="hidden" name="%1$s[wpmt_wm_field]" value="1"><label><input type="checkbox" name="%1$s[wpmt_no_watermark]" value="1" %2$s> %3$s</label>',
		esc_attr( $name ),
		checked( (bool) get_post_meta( $post->ID, WPMT_WATERMARK_EXCLUDE, true ), true, false ),
		esc_html__( 'Don\'t add a watermark', 'wp-media-toolkit' )
	);

	$fields['wpmt_watermark'] = array(
		'label' => __( 'Watermark', 'wp-media-toolkit' ),
		'input' => 'html',
		'html'  => $html,
		'helps' => wpmt_media_watermark_status_text( $post->ID ) . ' ' . __( 'Ticking it removes the watermark if the image has one.', 'wp-media-toolkit' ),
	);
	return $fields;
}

/**
 * The image's watermark status as one sentence (image details).
 *
 * @param int $attachment_id Attachment ID.
 * @return string
 */
function wpmt_media_watermark_status_text( $attachment_id ) {
	if ( wpmt_watermark_is_applied( $attachment_id ) ) {
		return __( 'This image has a watermark.', 'wp-media-toolkit' );
	}
	$reason = wpmt_watermark_skip_reason( $attachment_id );
	if ( '' === $reason ) {
		return __( 'No watermark yet.', 'wp-media-toolkit' );
	}
	if ( 'excluded' === $reason ) {
		return '';
	}
	$labels = wpmt_watermark_skip_labels();
	/* translators: %s: reason, e.g. "Banner-shaped". */
	return sprintf( __( 'Skipped: %s.', 'wp-media-toolkit' ), $labels[ $reason ] );
}

/**
 * Save the checkbox.
 *
 * @param array $post       Attachment data being saved.
 * @param array $attachment Posted fields of this attachment.
 * @return array Unchanged post data.
 */
function wpmt_media_watermark_field_save( $post, $attachment ) {
	if ( empty( $attachment['wpmt_wm_field'] ) || empty( $post['ID'] ) || ! current_user_can( wpmt_capability() ) ) {
		return $post;
	}
	$id      = (int) $post['ID'];
	$exclude = ! empty( $attachment['wpmt_no_watermark'] );
	if ( $exclude !== (bool) get_post_meta( $id, WPMT_WATERMARK_EXCLUDE, true ) ) {
		wpmt_media_watermark_set_excluded( $id, $exclude );
	}
	return $post;
}
