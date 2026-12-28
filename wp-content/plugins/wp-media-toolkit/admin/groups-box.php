<?php
/**
 * "Image Groups" box on the image edit screen (post.php, right sidebar). Owner (2026-12-28): a dropdown instead of
 * WordPress' tag text box, plus a link to add a new group; the checkbox field under the image is not shown on this screen
 * (the grid pop-up keeps it: admin/groups.php).
 *
 * The box replaces WordPress' own (taxonomy 'meta_box_cb', includes/groups.php): the image's groups are listed ticked
 * (untick to take it out), the dropdown adds one more. Saved with the image (Update), on 'edit_attachment'.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'edit_attachment', 'wpmt_groups_box_save' );

/**
 * Box content.
 *
 * @param WP_Post $post Attachment.
 */
function wpmt_groups_meta_box( $post ) {
	$manage = admin_url( 'edit-tags.php?taxonomy=' . WPMT_GROUP_TAX . '&post_type=attachment' );
	$link   = '<p><a href="' . esc_url( $manage ) . '">' . esc_html__( '+ Add new image group', 'wp-media-toolkit' ) . '</a></p>';

	if ( ! current_user_can( wpmt_capability() ) ) {
		return;
	}
	if ( ! wpmt_group_can_hold( $post->ID ) ) {
		echo '<p>' . esc_html__( 'Only images can be put in groups.', 'wp-media-toolkit' ) . '</p>';
		return;
	}
	$groups = wpmt_groups_all();
	if ( ! $groups ) {
		echo '<p>' . esc_html__( 'No groups yet.', 'wp-media-toolkit' ) . '</p>' . $link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		return;
	}

	$in = wp_get_object_terms( $post->ID, WPMT_GROUP_TAX, array( 'fields' => 'ids' ) );
	$in = is_array( $in ) ? array_map( 'intval', $in ) : array();

	wp_nonce_field( 'wpmt_groups_box_' . $post->ID, 'wpmt_groups_box_nonce' );
	echo '<input type="hidden" name="wpmt_groups_box" value="1">';

	if ( $in ) {
		echo '<ul class="wpmt-groups-box-list">';
		foreach ( $groups as $term ) {
			if ( in_array( (int) $term->term_id, $in, true ) ) {
				printf(
					'<li><label><input type="checkbox" name="wpmt_groups_keep[]" value="%1$d" checked> %2$s</label></li>',
					(int) $term->term_id,
					esc_html( $term->name )
				);
			}
		}
		echo '</ul><p class="description">' . esc_html__( 'Untick to take the image out of a group.', 'wp-media-toolkit' ) . '</p>';
	} else {
		echo '<p>' . esc_html__( 'This image is not in a group.', 'wp-media-toolkit' ) . '</p>';
	}

	$free = array_filter(
		$groups,
		function ( $term ) use ( $in ) {
			return ! in_array( (int) $term->term_id, $in, true );
		}
	);
	if ( $free ) {
		echo '<p><label for="wpmt-group-add">' . esc_html__( 'Add to a group', 'wp-media-toolkit' ) . '</label><br>';
		echo '<select name="wpmt_group_add" id="wpmt-group-add" class="widefat"><option value="">' . esc_html__( '— Choose a group —', 'wp-media-toolkit' ) . '</option>';
		foreach ( $free as $term ) {
			printf( '<option value="%1$d">%2$s</option>', (int) $term->term_id, esc_html( $term->name ) );
		}
		echo '</select></p><p class="description">' . esc_html__( 'Saved when you click Update.', 'wp-media-toolkit' ) . '</p>';
	}
	echo $link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
}

/**
 * Save the box: the groups left ticked plus the one chosen in the dropdown (existing groups only).
 *
 * @param int $attachment_id Attachment ID.
 */
function wpmt_groups_box_save( $attachment_id ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked right here.
	if ( empty( $_POST['wpmt_groups_box'] ) || ! isset( $_POST['wpmt_groups_box_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wpmt_groups_box_nonce'] ) ), 'wpmt_groups_box_' . $attachment_id )
		|| ! current_user_can( wpmt_capability() ) || ! current_user_can( 'edit_post', $attachment_id ) || ! wpmt_group_can_hold( $attachment_id ) ) {
		return;
	}
	$ids = isset( $_POST['wpmt_groups_keep'] ) && is_array( $_POST['wpmt_groups_keep'] ) ? array_map( 'absint', wp_unslash( $_POST['wpmt_groups_keep'] ) ) : array();
	if ( ! empty( $_POST['wpmt_group_add'] ) ) {
		$ids[] = absint( $_POST['wpmt_group_add'] );
	}
	// phpcs:enable
	$valid = array_map( 'intval', wp_list_pluck( wpmt_groups_all(), 'term_id' ) );
	wp_set_object_terms( $attachment_id, array_values( array_unique( array_intersect( $ids, $valid ) ) ), WPMT_GROUP_TAX );
}
