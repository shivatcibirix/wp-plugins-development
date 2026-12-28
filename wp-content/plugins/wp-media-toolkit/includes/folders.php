<?php
/**
 * Media Library folders (roadmap #25). Owner (2026-12-28): very simple, like image groups (#31).
 *
 * - A folder is a term of the hierarchical taxonomy 'wpmt_folder' on attachments (no custom table). Folders can be nested.
 * - A file is in ONE folder at most (or none). Files never move on disk, so their addresses never change.
 * - Any file type can be put in a folder, except library icons (they have icon sets).
 * - Folders are created, renamed, nested and deleted on WordPress' own screen: Media > Folders
 *   (edit-tags.php?taxonomy=wpmt_folder&post_type=attachment). Deleting a folder never deletes files; its sub-folders
 *   move up one level (WordPress' own behaviour) and its files have no folder.
 * - Media Library: admin/folders.php (column, filter, bulk "Move to"), edit screen box + pop-up field: admin/folders-box.php.
 * - No addresses on the site; the ?wpmt_folder= filter works in the admin only. Everything needs wpmt_capability().
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'WPMT_FOLDER_TAX', 'wpmt_folder' );

add_action( 'init', 'wpmt_folders_register_taxonomy' );

/**
 * Register the folder taxonomy.
 */
function wpmt_folders_register_taxonomy() {
	$cap = wpmt_capability();
	register_taxonomy(
		WPMT_FOLDER_TAX,
		'attachment',
		array(
			'labels'                => array(
				'name'              => __( 'Folders', 'wp-media-toolkit' ),
				'singular_name'     => __( 'Folder', 'wp-media-toolkit' ),
				'menu_name'         => __( 'Folders', 'wp-media-toolkit' ),
				'all_items'         => __( 'All folders', 'wp-media-toolkit' ),
				'edit_item'         => __( 'Edit folder', 'wp-media-toolkit' ),
				'view_item'         => __( 'View folder', 'wp-media-toolkit' ),
				'update_item'       => __( 'Update folder', 'wp-media-toolkit' ),
				'add_new_item'      => __( 'Add new folder', 'wp-media-toolkit' ),
				'new_item_name'     => __( 'New folder name', 'wp-media-toolkit' ),
				'parent_item'       => __( 'Parent folder', 'wp-media-toolkit' ),
				'parent_item_colon' => __( 'Parent folder:', 'wp-media-toolkit' ),
				'search_items'      => __( 'Search folders', 'wp-media-toolkit' ),
				'not_found'         => __( 'No folders found.', 'wp-media-toolkit' ),
				'no_terms'          => __( 'No folders', 'wp-media-toolkit' ),
				'back_to_items'     => __( '&larr; Go to Folders', 'wp-media-toolkit' ),
				'items_list'        => __( 'Folders list', 'wp-media-toolkit' ),
			),
			'public'                => false,
			'publicly_queryable'    => false,
			'show_ui'               => true,
			'show_in_menu'          => true,
			'show_admin_column'     => true,
			'show_in_nav_menus'     => false,
			'show_tagcloud'         => false,
			'show_in_quick_edit'    => false,
			'show_in_rest'          => false,
			'hierarchical'          => true,
			'rewrite'               => false,
			'query_var'             => WPMT_FOLDER_TAX,
			// Image edit screen: a dropdown (one folder) instead of WordPress' checkbox list. admin/folders-box.php.
			'meta_box_cb'           => 'wpmt_folders_meta_box',
			'update_count_callback' => '_update_generic_term_count',
			'capabilities'          => array(
				'manage_terms' => $cap,
				'edit_terms'   => $cap,
				'delete_terms' => $cap,
				'assign_terms' => $cap,
			),
		)
	);
}

/**
 * All folders in tree order (each parent followed by its sub-folders, by name), with their depth.
 *
 * @return array[] array( array( 'term' => WP_Term, 'depth' => int ), ... )
 */
function wpmt_folders_tree() {
	$terms = get_terms(
		array(
			'taxonomy'   => WPMT_FOLDER_TAX,
			'hide_empty' => false,
			'orderby'    => 'name',
		)
	);
	if ( ! is_array( $terms ) ) {
		return array();
	}
	$children = array();
	$ids      = wp_list_pluck( $terms, 'term_id' );
	foreach ( $terms as $term ) {
		// A parent that no longer exists counts as the top level.
		$parent                = in_array( (int) $term->parent, array_map( 'intval', $ids ), true ) ? (int) $term->parent : 0;
		$children[ $parent ][] = $term;
	}
	$tree = array();
	$walk = function ( $parent, $depth ) use ( &$walk, &$tree, $children ) {
		if ( empty( $children[ $parent ] ) || $depth > 50 ) {
			return;
		}
		foreach ( $children[ $parent ] as $term ) {
			$tree[] = array(
				'term'  => $term,
				'depth' => $depth,
			);
			$walk( (int) $term->term_id, $depth + 1 );
		}
	};
	$walk( 0, 0 );
	return $tree;
}

/**
 * A folder's name with its depth shown as dashes, for dropdowns ("— Sub-folder").
 *
 * @param array $item From wpmt_folders_tree().
 * @return string
 */
function wpmt_folder_label( $item ) {
	return str_repeat( '— ', (int) $item['depth'] ) . $item['term']->name;
}

/**
 * The folder of a file (term ID), or 0.
 *
 * @param int $attachment_id Attachment ID.
 * @return int
 */
function wpmt_folder_of( $attachment_id ) {
	$ids = wp_get_object_terms( $attachment_id, WPMT_FOLDER_TAX, array( 'fields' => 'ids' ) );
	return is_array( $ids ) && $ids ? (int) $ids[0] : 0;
}

/**
 * Can this attachment be put in a folder? Any file, not library icons.
 *
 * @param int $attachment_id Attachment ID.
 * @return bool
 */
function wpmt_folder_can_hold( $attachment_id ) {
	return 'attachment' === get_post_type( $attachment_id ) && ! wpmt_icons_is_icon( $attachment_id );
}

/**
 * Put a file in a folder (0 = no folder). Only existing folders.
 *
 * @param int $attachment_id Attachment ID.
 * @param int $folder_id     Folder term ID, or 0.
 * @return bool False when the folder doesn't exist or saving failed.
 */
function wpmt_folder_set( $attachment_id, $folder_id ) {
	$folder_id = (int) $folder_id;
	if ( $folder_id && ! get_term( $folder_id, WPMT_FOLDER_TAX ) instanceof WP_Term ) {
		return false;
	}
	$result = wp_set_object_terms( $attachment_id, $folder_id ? array( $folder_id ) : array(), WPMT_FOLDER_TAX );
	return ! is_wp_error( $result );
}
