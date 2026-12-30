<?php
/*
 * Tweak Name: ID column
 * Group: Admin lists
 * Description: Shows the ID number in the lists of posts, pages, media, categories, tags and users. Useful for shortcodes and settings that ask for an ID.
 *
 * Details: docs/features/id-column.md
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_init', 'wptw_id_column_init' );
add_action( 'admin_enqueue_scripts', 'wptw_id_column_css' );

/**
 * Add the column to every list.
 */
function wptw_id_column_init() {
	foreach ( get_post_types( array( 'show_ui' => true ) ) as $type ) {
		if ( 'attachment' !== $type ) {
			add_filter( "manage_{$type}_posts_columns", 'wptw_id_column_add' );
			add_action( "manage_{$type}_posts_custom_column", 'wptw_id_column_print', 10, 2 );
		}
	}
	add_filter( 'manage_media_columns', 'wptw_id_column_add' );
	add_action( 'manage_media_custom_column', 'wptw_id_column_print', 10, 2 );

	foreach ( get_taxonomies( array( 'show_ui' => true ) ) as $taxonomy ) {
		add_filter( "manage_edit-{$taxonomy}_columns", 'wptw_id_column_add' );
		add_filter( "manage_{$taxonomy}_custom_column", 'wptw_id_column_return', 10, 3 );
	}
	add_filter( 'manage_users_columns', 'wptw_id_column_add' );
	add_filter( 'manage_users_custom_column', 'wptw_id_column_return', 10, 3 );
}

/**
 * Add the column at the end.
 *
 * @param array $columns Columns.
 * @return array
 */
function wptw_id_column_add( $columns ) {
	$columns['wptw_id'] = __( 'ID', 'wp-tweaks-wizard' );
	return $columns;
}

/**
 * Posts and media: these lists print the value.
 *
 * @param string $column Column name.
 * @param int    $id     ID.
 */
function wptw_id_column_print( $column, $id ) {
	if ( 'wptw_id' === $column ) {
		echo absint( $id );
	}
}

/**
 * Categories, tags and users: these lists want the value returned.
 *
 * @param string $value  Current value.
 * @param string $column Column name.
 * @param int    $id     ID.
 * @return string
 */
function wptw_id_column_return( $value, $column, $id ) {
	return 'wptw_id' === $column ? (string) absint( $id ) : $value;
}

/**
 * Column width, on the lists only.
 *
 * @param string $hook Admin page.
 */
function wptw_id_column_css( $hook ) {
	if ( in_array( $hook, array( 'edit.php', 'upload.php', 'edit-tags.php', 'users.php' ), true ) ) {
		wp_register_style( 'wptw-id-column', false, array(), WPTW_VERSION );
		wp_enqueue_style( 'wptw-id-column' );
		wp_add_inline_style( 'wptw-id-column', '.fixed .column-wptw_id { width: 60px; }' );
	}
}
