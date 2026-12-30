<?php
/*
 * Tweak Name: Featured image column
 * Group: Admin lists
 * Description: Shows a small featured image in the lists of posts and pages, so you can see which ones have no image.
 *
 * Details: docs/features/featured-image-column.md
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_init', 'wptw_featured_image_column_init' );
add_action( 'admin_enqueue_scripts', 'wptw_featured_image_column_css' );

/**
 * Add the column to every post type with featured images.
 */
function wptw_featured_image_column_init() {
	foreach ( get_post_types( array( 'show_ui' => true ) ) as $type ) {
		// Media and WooCommerce products already show an image.
		if ( post_type_supports( $type, 'thumbnail' ) && ! in_array( $type, array( 'attachment', 'product' ), true ) ) {
			add_filter( "manage_{$type}_posts_columns", 'wptw_featured_image_column_add' );
			add_action( "manage_{$type}_posts_custom_column", 'wptw_featured_image_column_show', 10, 2 );
		}
	}
}

/**
 * Put the column after the checkbox.
 *
 * @param array $columns Columns.
 * @return array
 */
function wptw_featured_image_column_add( $columns ) {
	$image = array( 'wptw_image' => __( 'Image', 'wp-tweaks-wizard' ) );
	$first = isset( $columns['cb'] ) ? array( 'cb' => $columns['cb'] ) : array();
	return $first + $image + $columns;
}

/**
 * Show the image, or a dash.
 *
 * @param string $column  Column name.
 * @param int    $post_id Post ID.
 */
function wptw_featured_image_column_show( $column, $post_id ) {
	if ( 'wptw_image' !== $column ) {
		return;
	}
	update_post_thumbnail_cache(); // Reads all images of the list at once; does nothing the second time.
	$image = get_the_post_thumbnail( $post_id, array( 50, 50 ) );
	echo $image ? wp_kses_post( $image ) : '<span aria-hidden="true">&#8212;</span><span class="screen-reader-text">' . esc_html__( 'No featured image', 'wp-tweaks-wizard' ) . '</span>';
}

/**
 * Column width, on the lists only.
 *
 * @param string $hook Admin page.
 */
function wptw_featured_image_column_css( $hook ) {
	if ( 'edit.php' === $hook ) {
		wp_register_style( 'wptw-featured-image-column', false, array(), WPTW_VERSION );
		wp_enqueue_style( 'wptw-featured-image-column' );
		wp_add_inline_style( 'wptw-featured-image-column', '.column-wptw_image { width: 60px; } .column-wptw_image img { width: 50px; height: 50px; object-fit: cover; border-radius: 3px; }' );
	}
}
