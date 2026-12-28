<?php
/**
 * Image groups (roadmap #31). Owner (2026-12-28): "very simple", no modal box, slider or lightbox.
 *
 * - A group is a term of the taxonomy 'wpmt_group' on attachments (no custom table, like icon sets). One image can be in
 *   several groups. Files never move, so image addresses never change.
 * - Groups are created, renamed and deleted on WordPress' own screen: Media > Image Groups
 *   (edit-tags.php?taxonomy=wpmt_group&post_type=attachment), added by WordPress because show_ui is on.
 * - Images are put in groups from the Media Library (column, filter, bulk actions, a field in the details): admin/groups.php.
 * - A group is shown on the site with [wpmt_gallery group="slug"]: includes/gallery.php.
 * - No addresses on the site (not publicly queryable, no rewrite); the ?wpmt_group= filter works in the admin only.
 * - Everything needs wpmt_capability() (default manage_options).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'WPMT_GROUP_TAX', 'wpmt_group' );

add_action( 'init', 'wpmt_groups_register_taxonomy' );

/**
 * Register the image group taxonomy.
 */
function wpmt_groups_register_taxonomy() {
	$cap = wpmt_capability();
	register_taxonomy(
		WPMT_GROUP_TAX,
		'attachment',
		array(
			'labels'                => array(
				'name'                       => __( 'Image Groups', 'wp-media-toolkit' ),
				'singular_name'              => __( 'Image Group', 'wp-media-toolkit' ),
				'menu_name'                  => __( 'Image Groups', 'wp-media-toolkit' ),
				'all_items'                  => __( 'All groups', 'wp-media-toolkit' ),
				'edit_item'                  => __( 'Edit group', 'wp-media-toolkit' ),
				'view_item'                  => __( 'View group', 'wp-media-toolkit' ),
				'update_item'                => __( 'Update group', 'wp-media-toolkit' ),
				'add_new_item'               => __( 'Add new group', 'wp-media-toolkit' ),
				'new_item_name'              => __( 'New group name', 'wp-media-toolkit' ),
				'search_items'               => __( 'Search groups', 'wp-media-toolkit' ),
				'not_found'                  => __( 'No groups found.', 'wp-media-toolkit' ),
				'no_terms'                   => __( 'No groups', 'wp-media-toolkit' ),
				'back_to_items'              => __( '&larr; Go to Image Groups', 'wp-media-toolkit' ),
				'items_list'                 => __( 'Groups list', 'wp-media-toolkit' ),
				'items_list_navigation'      => __( 'Groups list navigation', 'wp-media-toolkit' ),
				'popular_items'              => null,
				'separate_items_with_commas' => null,
				'add_or_remove_items'        => null,
				'choose_from_most_used'      => null,
			),
			// Not public: WordPress' own comma-separated field in the image details is left out (admin/groups.php adds checkboxes).
			'public'                => false,
			'publicly_queryable'    => false,
			'show_ui'               => true,
			'show_in_menu'          => true,
			'show_admin_column'     => true,
			'show_in_nav_menus'     => false,
			'show_tagcloud'         => false,
			'show_in_quick_edit'    => false,
			// Image edit screen: our box (dropdown + link) instead of WordPress' tag text box. admin/groups-box.php.
			'meta_box_cb'           => 'wpmt_groups_meta_box',
			'show_in_rest'          => false,
			'hierarchical'          => false,
			'rewrite'               => false,
			'query_var'             => WPMT_GROUP_TAX,
			// Images are 'inherit': the default counter would leave out images not attached to a post.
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
 * All groups, by name.
 *
 * @return WP_Term[]
 */
function wpmt_groups_all() {
	$terms = get_terms(
		array(
			'taxonomy'   => WPMT_GROUP_TAX,
			'hide_empty' => false,
			'orderby'    => 'name',
		)
	);
	return is_array( $terms ) ? $terms : array();
}

/**
 * Find a group by slug, ID or exact name.
 *
 * @param string|int $value Slug, ID or name.
 * @return WP_Term|null
 */
function wpmt_group_find( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return null;
	}
	foreach ( array( 'slug', 'id', 'name' ) as $field ) {
		if ( 'id' === $field && ! ctype_digit( $value ) ) {
			continue;
		}
		$term = get_term_by( $field, 'id' === $field ? (int) $value : $value, WPMT_GROUP_TAX );
		if ( $term instanceof WP_Term ) {
			return $term;
		}
	}
	return null;
}

/**
 * Can this attachment be put in a group? Images only, not library icons.
 *
 * @param int $attachment_id Attachment ID.
 * @return bool
 */
function wpmt_group_can_hold( $attachment_id ) {
	return wp_attachment_is_image( $attachment_id ) && ! wpmt_icons_is_icon( $attachment_id );
}

/**
 * The shortcode that shows a group.
 *
 * @param WP_Term $term Group.
 * @return string
 */
function wpmt_group_shortcode( $term ) {
	return '[wpmt_gallery group="' . $term->slug . '"]';
}
