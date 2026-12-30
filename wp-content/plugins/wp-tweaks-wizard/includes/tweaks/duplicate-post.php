<?php
/*
 * Tweak Name: Duplicate posts and pages
 * Group: Admin lists
 * Description: Adds a "Duplicate" link under each post and page in the lists. The copy is a draft with the same content, categories, tags, featured image and custom fields.
 *
 * Details: docs/features/duplicate-post.md
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'post_row_actions', 'wptw_duplicate_post_link', 10, 2 );
add_filter( 'page_row_actions', 'wptw_duplicate_post_link', 10, 2 );
add_action( 'admin_action_wptw_duplicate_post', 'wptw_duplicate_post_handle' );

/**
 * Whether the current user may duplicate this post.
 *
 * @param WP_Post $post Post.
 * @return bool
 */
function wptw_duplicate_post_allowed( $post ) {
	$type = get_post_type_object( $post->post_type );
	return $type && $type->show_ui
		&& ! in_array( $post->post_type, array( 'attachment', 'product' ), true ) // WooCommerce has its own Duplicate link.
		&& 'trash' !== $post->post_status
		&& current_user_can( 'edit_post', $post->ID )
		&& current_user_can( $type->cap->create_posts );
}

/**
 * Add the "Duplicate" link to a row.
 *
 * @param array   $actions Row links.
 * @param WP_Post $post    Post.
 * @return array
 */
function wptw_duplicate_post_link( $actions, $post ) {
	if ( wptw_duplicate_post_allowed( $post ) ) {
		$url = wp_nonce_url( admin_url( 'admin.php?action=wptw_duplicate_post&post=' . $post->ID ), 'wptw_duplicate_post_' . $post->ID );

		$actions['wptw_duplicate'] = sprintf(
			'<a href="%1$s" aria-label="%2$s">%3$s</a>',
			esc_url( $url ),
			/* translators: %s: post title. */
			esc_attr( sprintf( __( 'Duplicate &#8220;%s&#8221;', 'wp-tweaks-wizard' ), get_the_title( $post ) ) ),
			esc_html__( 'Duplicate', 'wp-tweaks-wizard' )
		);
	}
	return $actions;
}

/**
 * Handle a click on "Duplicate": make the copy and open it in the editor.
 */
function wptw_duplicate_post_handle() {
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	check_admin_referer( 'wptw_duplicate_post_' . $post_id );

	$post = get_post( $post_id );
	if ( ! $post || ! wptw_duplicate_post_allowed( $post ) ) {
		wp_die( esc_html__( 'You are not allowed to duplicate this item.', 'wp-tweaks-wizard' ), '', array( 'response' => 403 ) );
	}

	$new_id = wptw_duplicate_post( $post );
	if ( is_wp_error( $new_id ) ) {
		wp_die( esc_html( $new_id->get_error_message() ) );
	}

	wp_safe_redirect( get_edit_post_link( $new_id, 'raw' ) );
	exit;
}

/**
 * Copy a post to a new draft.
 *
 * @param WP_Post $post Post to copy.
 * @return int|WP_Error ID of the copy.
 */
function wptw_duplicate_post( $post ) {
	$copy = array(
		/* translators: %s: post title. */
		'post_title'  => sprintf( __( '%s (copy)', 'wp-tweaks-wizard' ), $post->post_title ),
		'post_status' => 'draft',
		'post_author' => get_current_user_id(),
	);
	foreach ( array( 'post_type', 'post_content', 'post_excerpt', 'post_parent', 'post_password', 'menu_order', 'comment_status', 'ping_status' ) as $field ) {
		$copy[ $field ] = $post->$field;
	}

	$new_id = wp_insert_post( wp_slash( $copy ), true );
	if ( is_wp_error( $new_id ) ) {
		return $new_id;
	}

	foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
		$terms = wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $terms ) ) {
			wp_set_object_terms( $new_id, $terms, $taxonomy );
		}
	}

	// Belongs to the original only: who is editing it, and its old addresses.
	$skip = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date' );
	foreach ( get_post_meta( $post->ID ) as $key => $values ) {
		if ( in_array( $key, $skip, true ) ) {
			continue;
		}
		delete_post_meta( $new_id, $key ); // Another plugin may have added a default value just now.
		foreach ( $values as $value ) {
			add_post_meta( $new_id, wp_slash( $key ), wp_slash( maybe_unserialize( $value ) ) );
		}
	}

	return $new_id;
}
