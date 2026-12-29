<?php
/**
 * Image groups in the admin (roadmap #31). The taxonomy itself: includes/groups.php.
 *
 * - Media > Library (list view): WordPress adds the "Image Groups" column (show_admin_column); here a filter dropdown and
 *   bulk actions "Add to …" / "Remove from …" (one per group, in two groups of the Bulk actions menu; no JavaScript).
 * - Image details (grid pop-up; the edit screen has a sidebar box instead, admin/groups-box.php): a checkbox per group. Each checkbox has its own name, because the grid
 *   pop-up keeps only one value per field name; a hidden field tells that the list was sent (so "none ticked" is saved).
 * - Media > Image Groups (WordPress' screen): a short explanation and a "Shortcode" column.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/** Most groups listed in the Bulk actions menu. */
define( 'WPMT_GROUP_BULK_MAX', 100 );

add_action( 'restrict_manage_posts', 'wpmt_groups_filter_dropdown', 12, 2 );
add_filter( 'bulk_actions-upload', 'wpmt_groups_bulk_actions', 30 );
add_filter( 'handle_bulk_actions-upload', 'wpmt_groups_handle_bulk', 10, 3 );
add_action( 'admin_notices', 'wpmt_groups_bulk_notice' );
add_filter( 'removable_query_args', 'wpmt_groups_removable_args' );
add_filter( 'attachment_fields_to_edit', 'wpmt_groups_field', 20, 2 );
add_filter( 'attachment_fields_to_save', 'wpmt_groups_field_save', 10, 2 );
add_action( WPMT_GROUP_TAX . '_pre_add_form', 'wpmt_groups_screen_intro' );
add_filter( 'manage_edit-' . WPMT_GROUP_TAX . '_columns', 'wpmt_groups_screen_columns' );
add_filter( 'manage_' . WPMT_GROUP_TAX . '_custom_column', 'wpmt_groups_screen_column', 10, 3 );

/**
 * "All groups" dropdown above the Media Library list (WordPress filters by ?wpmt_group=slug itself).
 *
 * @param string $post_type Post type of the list.
 * @param string $which     'top' or 'bottom'.
 */
function wpmt_groups_filter_dropdown( $post_type, $which = 'top' ) {
	if ( 'attachment' !== $post_type || 'top' !== $which || ! current_user_can( wpmt_capability() ) || ! wpmt_groups_all() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
	$current = isset( $_GET[ WPMT_GROUP_TAX ] ) ? sanitize_title( wp_unslash( $_GET[ WPMT_GROUP_TAX ] ) ) : '';
	echo '<label for="wpmt-group-filter" class="screen-reader-text">' . esc_html__( 'Filter by image group', 'wp-media-toolkit' ) . '</label>';
	wp_dropdown_categories(
		array(
			'taxonomy'        => WPMT_GROUP_TAX,
			'name'            => WPMT_GROUP_TAX,
			'id'              => 'wpmt-group-filter',
			'value_field'     => 'slug',
			'selected'        => $current,
			'show_option_all' => __( 'All image groups', 'wp-media-toolkit' ),
			'hide_empty'      => false,
			'hierarchical'    => false,
			'show_count'      => true,
			'orderby'         => 'name',
		)
	);
}

/**
 * Bulk actions: "Add to group" and "Remove from group" menu groups, one entry per group.
 *
 * @param array $actions Bulk actions.
 * @return array
 */
function wpmt_groups_bulk_actions( $actions ) {
	if ( ! current_user_can( wpmt_capability() ) ) {
		return $actions;
	}
	$add    = array();
	$remove = array();
	foreach ( array_slice( wpmt_groups_all(), 0, WPMT_GROUP_BULK_MAX ) as $term ) {
		/* translators: %s: group name. */
		$add[ 'wpmt_group_add-' . $term->term_id ] = sprintf( __( 'Add to “%s”', 'wp-media-toolkit' ), $term->name );
		/* translators: %s: group name. */
		$remove[ 'wpmt_group_remove-' . $term->term_id ] = sprintf( __( 'Remove from “%s”', 'wp-media-toolkit' ), $term->name );
	}
	if ( $add ) {
		$actions[ __( 'Add to image group', 'wp-media-toolkit' ) ]      = $add;
		$actions[ __( 'Remove from image group', 'wp-media-toolkit' ) ] = $remove;
	}
	return $actions;
}

/**
 * Run "Add to / Remove from group" on the selected images. WordPress checked its bulk nonce before this filter.
 *
 * @param string $redirect Where to go back.
 * @param string $action   Chosen action.
 * @param int[]  $ids      Selected attachment IDs.
 * @return string
 */
function wpmt_groups_handle_bulk( $redirect, $action, $ids ) {
	if ( ! preg_match( '/^wpmt_group_(add|remove)-(\d+)$/', (string) $action, $match ) || ! current_user_can( wpmt_capability() ) ) {
		return $redirect;
	}
	$term = get_term( (int) $match[2], WPMT_GROUP_TAX );
	if ( ! $term instanceof WP_Term ) {
		return $redirect;
	}
	$done    = 0;
	$skipped = 0;
	foreach ( array_map( 'absint', (array) $ids ) as $id ) {
		if ( ! wpmt_group_can_hold( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			$skipped++;
			continue;
		}
		$result = 'add' === $match[1]
			? wp_add_object_terms( $id, (int) $term->term_id, WPMT_GROUP_TAX )
			: wp_remove_object_terms( $id, (int) $term->term_id, WPMT_GROUP_TAX );
		if ( is_wp_error( $result ) ) {
			$skipped++;
		} else {
			$done++;
		}
	}
	return add_query_arg(
		array(
			'wpmt_group_do'      => $match[1],
			'wpmt_group_term'    => (int) $term->term_id,
			'wpmt_group_done'    => $done,
			'wpmt_group_skipped' => $skipped,
		),
		$redirect
	);
}

/**
 * Message after a bulk add/remove.
 */
function wpmt_groups_bulk_notice() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only message after a redirect.
	if ( 'upload' !== get_current_screen()->id || ! isset( $_GET['wpmt_group_do'], $_GET['wpmt_group_term'] ) ) {
		return;
	}
	$add     = 'add' === sanitize_key( wp_unslash( $_GET['wpmt_group_do'] ) );
	$term    = get_term( absint( $_GET['wpmt_group_term'] ), WPMT_GROUP_TAX );
	$done    = isset( $_GET['wpmt_group_done'] ) ? absint( $_GET['wpmt_group_done'] ) : 0;
	$skipped = isset( $_GET['wpmt_group_skipped'] ) ? absint( $_GET['wpmt_group_skipped'] ) : 0;
	// phpcs:enable
	if ( ! $term instanceof WP_Term ) {
		return;
	}
	$text = $add
		/* translators: 1: number of images, 2: group name. */
		? sprintf( _n( '%1$s image added to “%2$s”.', '%1$s images added to “%2$s”.', $done, 'wp-media-toolkit' ), number_format_i18n( $done ), $term->name )
		/* translators: 1: number of images, 2: group name. */
		: sprintf( _n( '%1$s image removed from “%2$s”.', '%1$s images removed from “%2$s”.', $done, 'wp-media-toolkit' ), number_format_i18n( $done ), $term->name );
	if ( $skipped ) {
		/* translators: %s: number of items. */
		$text .= ' ' . sprintf( _n( '%s item skipped (not an image, or a library icon).', '%s items skipped (not images, or library icons).', $skipped, 'wp-media-toolkit' ), number_format_i18n( $skipped ) );
	}
	printf( '<div class="notice notice-success is-dismissible wpmt-msg"><p>%s</p></div>', esc_html( $text ) );
}

/**
 * Keep the message's arguments out of the address after it is shown.
 *
 * @param string[] $args Removable query arguments.
 * @return string[]
 */
function wpmt_groups_removable_args( $args ) {
	return array_merge( $args, array( 'wpmt_group_do', 'wpmt_group_term', 'wpmt_group_done', 'wpmt_group_skipped' ) );
}

/**
 * "Image groups" field in the image details: one checkbox per group.
 *
 * @param array   $fields Attachment fields.
 * @param WP_Post $post   Attachment.
 * @return array
 */
function wpmt_groups_field( $fields, $post ) {
	global $pagenow;
	// The image edit screen has the "Image Groups" box in the sidebar instead (admin/groups-box.php, owner 2026-12-28).
	if ( 'post.php' === $pagenow || ! current_user_can( wpmt_capability() ) || ! wpmt_group_can_hold( $post->ID ) ) {
		return $fields;
	}
	$groups = wpmt_groups_all();
	$manage = admin_url( 'edit-tags.php?taxonomy=' . WPMT_GROUP_TAX . '&post_type=attachment' );
	if ( ! $groups ) {
		$fields['wpmt_groups'] = array(
			'label' => __( 'Image groups', 'wp-media-toolkit' ),
			'input' => 'html',
			'html'  => sprintf(
				/* translators: %s: link to Media > Image Groups. */
				esc_html__( 'No groups yet. Create them in %s.', 'wp-media-toolkit' ),
				'<a href="' . esc_url( $manage ) . '">' . esc_html__( 'Media > Image Groups', 'wp-media-toolkit' ) . '</a>'
			),
		);
		return $fields;
	}

	$in   = wp_get_object_terms( $post->ID, WPMT_GROUP_TAX, array( 'fields' => 'ids' ) );
	$in   = is_array( $in ) ? array_map( 'intval', $in ) : array();
	$name = 'attachments[' . $post->ID . ']';
	$html = '<input type="hidden" name="' . esc_attr( $name . '[wpmt_groups_field]' ) . '" value="1"><span class="wpmt-group-choices">';
	foreach ( $groups as $term ) {
		$html .= sprintf(
			'<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>',
			esc_attr( $name . '[wpmt_groups][' . $term->term_id . ']' ),
			checked( in_array( (int) $term->term_id, $in, true ), true, false ),
			esc_html( $term->name )
		);
	}
	$html .= '</span>';

	$fields['wpmt_groups'] = array(
		'label' => __( 'Image groups', 'wp-media-toolkit' ),
		'input' => 'html',
		'html'  => $html,
		// WordPress prints 'helps' as HTML: the text is escaped here.
		'helps' => sprintf(
			/* translators: %s: link to Media > Image Groups. */
			esc_html__( 'Create or rename groups in %s.', 'wp-media-toolkit' ),
			'<a href="' . esc_url( $manage ) . '">' . esc_html__( 'Image Groups', 'wp-media-toolkit' ) . '</a>'
		),
	);
	return $fields;
}

/**
 * Save the ticked groups (only existing groups; WordPress checked edit_post for this image).
 *
 * @param array $post       Attachment data being saved.
 * @param array $attachment Posted fields of this attachment.
 * @return array
 */
function wpmt_groups_field_save( $post, $attachment ) {
	if ( empty( $attachment['wpmt_groups_field'] ) || empty( $post['ID'] ) || ! current_user_can( wpmt_capability() ) ) {
		return $post;
	}
	$id = (int) $post['ID'];
	if ( ! wpmt_group_can_hold( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return $post;
	}
	$ticked = isset( $attachment['wpmt_groups'] ) && is_array( $attachment['wpmt_groups'] ) ? array_map( 'intval', array_keys( $attachment['wpmt_groups'] ) ) : array();
	$valid  = wp_list_pluck( wpmt_groups_all(), 'term_id' );
	wp_set_object_terms( $id, array_values( array_intersect( $ticked, array_map( 'intval', $valid ) ) ), WPMT_GROUP_TAX );
	return $post;
}

/**
 * Short explanation above "Add new group" on Media > Image Groups.
 */
function wpmt_groups_screen_intro() {
	echo '<p>' . esc_html__( 'Groups collect images without moving their files, and one image can be in several groups. Put images in a group from the Media Library: select them in the list view and choose "Add to …" in Bulk actions, or tick the group in an image\'s details. Show a group on a page with its shortcode (in the block editor, use a Shortcode block).', 'wp-media-toolkit' ) . '</p>';
	echo '<p class="description">' . esc_html__( 'Options: columns="3" (1-8), size="medium" (any image size or full), crop="no" (keep each image\'s shape), order="oldest" or "title", captions="yes", limit="12".', 'wp-media-toolkit' ) . '</p>';
}

/**
 * Columns of Media > Image Groups: Shortcode instead of Description, images count kept.
 *
 * @param array $columns Columns.
 * @return array
 */
function wpmt_groups_screen_columns( $columns ) {
	unset( $columns['description'] );
	$posts = isset( $columns['posts'] ) ? $columns['posts'] : '';
	unset( $columns['posts'] );
	$columns['wpmt_shortcode'] = __( 'Shortcode', 'wp-media-toolkit' );
	if ( '' !== $posts ) {
		$columns['posts'] = __( 'Images', 'wp-media-toolkit' );
	}
	return $columns;
}

/**
 * Shortcode column content.
 *
 * @param string $content Column HTML.
 * @param string $column  Column key.
 * @param int    $term_id Group ID.
 * @return string
 */
function wpmt_groups_screen_column( $content, $column, $term_id ) {
	if ( 'wpmt_shortcode' !== $column ) {
		return $content;
	}
	$term = get_term( (int) $term_id, WPMT_GROUP_TAX );
	if ( ! $term instanceof WP_Term ) {
		return $content;
	}
	return '<code>' . esc_html( wpmt_group_shortcode( $term ) ) . '</code>';
}
