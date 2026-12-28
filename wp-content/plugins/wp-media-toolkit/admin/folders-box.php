<?php
/**
 * Choosing a file's folder (roadmap #25), one control per screen (like image groups, owner 2026-12-28):
 * - image edit screen (post.php): "Folders" box in the sidebar (taxonomy 'meta_box_cb'): a dropdown + "Add new folder"
 *   link; saved with Update, on 'edit_attachment'.
 * - Media Library pop-up (grid view, attachment details): a "Folder" dropdown, saved when changed. The field is named
 *   'wpmt_folder_id', never the taxonomy name: WordPress would treat a field with that name as term names and create them.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'edit_attachment', 'wpmt_folders_box_save' );
add_filter( 'attachment_fields_to_edit', 'wpmt_folders_field', 15, 2 );
add_filter( 'attachment_fields_to_save', 'wpmt_folders_field_save', 10, 2 );

/**
 * The folder dropdown (options only escaped here).
 *
 * @param string $name     Field name.
 * @param string $id       Element ID.
 * @param int    $selected Current folder ID (0 = none).
 * @return string HTML.
 */
function wpmt_folders_select( $name, $id, $selected ) {
	$html = '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" class="widefat">';
	$html .= '<option value="0">' . esc_html__( '— No folder —', 'wp-media-toolkit' ) . '</option>';
	foreach ( wpmt_folders_tree() as $item ) {
		$html .= sprintf(
			'<option value="%1$d"%2$s>%3$s</option>',
			(int) $item['term']->term_id,
			selected( (int) $selected, (int) $item['term']->term_id, false ),
			esc_html( wpmt_folder_label( $item ) )
		);
	}
	return $html . '</select>';
}

/**
 * Link to Media > Folders.
 *
 * @param string $text Link text.
 * @return string HTML.
 */
function wpmt_folders_manage_link( $text ) {
	return '<a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=' . WPMT_FOLDER_TAX . '&post_type=attachment' ) ) . '">' . esc_html( $text ) . '</a>';
}

/**
 * "Folders" box on the edit screen.
 *
 * @param WP_Post $post Attachment.
 */
function wpmt_folders_meta_box( $post ) {
	if ( ! current_user_can( wpmt_capability() ) ) {
		return;
	}
	if ( ! wpmt_folder_can_hold( $post->ID ) ) {
		echo '<p>' . esc_html__( 'Library icons are kept in icon sets, not folders.', 'wp-media-toolkit' ) . '</p>';
		return;
	}
	if ( ! wpmt_folders_tree() ) {
		echo '<p>' . esc_html__( 'No folders yet.', 'wp-media-toolkit' ) . '</p><p>' . wpmt_folders_manage_link( __( '+ Add new folder', 'wp-media-toolkit' ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the helper.
		return;
	}
	wp_nonce_field( 'wpmt_folders_box_' . $post->ID, 'wpmt_folders_box_nonce' );
	echo '<p><label for="wpmt-folder-box" class="screen-reader-text">' . esc_html__( 'Folder', 'wp-media-toolkit' ) . '</label>';
	echo wpmt_folders_select( 'wpmt_folder_id', 'wpmt-folder-box', wpmt_folder_of( $post->ID ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the helper.
	echo '<p class="description">' . esc_html__( 'Saved when you click Update.', 'wp-media-toolkit' ) . '</p>';
	echo '<p>' . wpmt_folders_manage_link( __( '+ Add new folder', 'wp-media-toolkit' ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the helper.
}

/**
 * Save the edit screen box.
 *
 * @param int $attachment_id Attachment ID.
 */
function wpmt_folders_box_save( $attachment_id ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked right here.
	if ( ! isset( $_POST['wpmt_folders_box_nonce'], $_POST['wpmt_folder_id'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wpmt_folders_box_nonce'] ) ), 'wpmt_folders_box_' . $attachment_id )
		|| ! current_user_can( wpmt_capability() ) || ! current_user_can( 'edit_post', $attachment_id ) || ! wpmt_folder_can_hold( $attachment_id ) ) {
		return;
	}
	$folder = absint( $_POST['wpmt_folder_id'] );
	// phpcs:enable
	if ( wpmt_folder_of( $attachment_id ) !== $folder ) {
		wpmt_folder_set( $attachment_id, $folder );
	}
}

/**
 * "Folder" dropdown in the Media Library pop-up (not on the edit screen, which has the sidebar box).
 *
 * @param array   $fields Attachment fields.
 * @param WP_Post $post   Attachment.
 * @return array
 */
function wpmt_folders_field( $fields, $post ) {
	global $pagenow;
	if ( 'post.php' === $pagenow || ! current_user_can( wpmt_capability() ) || ! wpmt_folder_can_hold( $post->ID ) ) {
		return $fields;
	}
	if ( ! wpmt_folders_tree() ) {
		$fields['wpmt_folder_id'] = array(
			'label' => __( 'Folder', 'wp-media-toolkit' ),
			'input' => 'html',
			/* translators: %s: link to Media > Folders. */
			'html'  => sprintf( esc_html__( 'No folders yet. %s', 'wp-media-toolkit' ), wpmt_folders_manage_link( __( 'Add new folder', 'wp-media-toolkit' ) ) ),
		);
		return $fields;
	}
	$fields['wpmt_folder_id'] = array(
		'label' => __( 'Folder', 'wp-media-toolkit' ),
		'input' => 'html',
		'html'  => wpmt_folders_select( 'attachments[' . $post->ID . '][wpmt_folder_id]', 'wpmt-folder-' . $post->ID, wpmt_folder_of( $post->ID ) ),
		// WordPress prints 'helps' as HTML: escaped in the helper.
		'helps' => wpmt_folders_manage_link( __( '+ Add new folder', 'wp-media-toolkit' ) ),
	);
	return $fields;
}

/**
 * Save the pop-up dropdown (WordPress checked edit_post for this file).
 *
 * @param array $post       Attachment data being saved.
 * @param array $attachment Posted fields of this attachment.
 * @return array
 */
function wpmt_folders_field_save( $post, $attachment ) {
	if ( ! isset( $attachment['wpmt_folder_id'] ) || empty( $post['ID'] ) || ! current_user_can( wpmt_capability() ) ) {
		return $post;
	}
	$id     = (int) $post['ID'];
	$folder = absint( $attachment['wpmt_folder_id'] );
	if ( wpmt_folder_can_hold( $id ) && current_user_can( 'edit_post', $id ) && wpmt_folder_of( $id ) !== $folder ) {
		wpmt_folder_set( $id, $folder );
	}
	return $post;
}
