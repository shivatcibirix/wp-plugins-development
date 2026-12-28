<?php
/**
 * [wpmt_gallery] shortcode (roadmap #31): shows the images of one group as a plain grid. No links, no lightbox, no script
 * (owner: very simple). Styles: public/css/gallery.css, loaded only on pages that show a gallery.
 *
 * Attributes:
 *   group    Group slug, ID or name (required).
 *   columns  1-8 (default 3; at most 2 on phones).
 *   size     Image size to show (default medium; any registered size or full).
 *   crop     yes = square tiles (default), no = images keep their shape.
 *   order    newest (default), oldest, title.
 *   captions yes = show each image's caption under it (default no).
 *   limit    Most images to show (default all, at most 500).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'wpmt_gallery_register' );

/**
 * Register the shortcode and its style.
 */
function wpmt_gallery_register() {
	add_shortcode( 'wpmt_gallery', 'wpmt_gallery_shortcode' );
	wp_register_style( 'wpmt-gallery', WPMT_URL . 'public/css/gallery.css', array(), WPMT_VERSION );
}

/**
 * Render [wpmt_gallery].
 *
 * @param array|string $atts Shortcode attributes.
 * @return string HTML.
 */
function wpmt_gallery_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'group'    => '',
			'columns'  => 3,
			'size'     => 'medium',
			'crop'     => 'yes',
			'order'    => 'newest',
			'captions' => 'no',
			'limit'    => 0,
		),
		$atts,
		'wpmt_gallery'
	);

	$term = wpmt_group_find( $atts['group'] );
	if ( ! $term ) {
		// Tell editors why nothing shows; visitors see nothing.
		return current_user_can( 'edit_posts' ) ? '<p class="wpmt-gallery-missing">' . esc_html__( 'Gallery: this image group does not exist.', 'wp-media-toolkit' ) . '</p>' : '';
	}

	$ids = wpmt_gallery_image_ids( $term, $atts['order'], (int) $atts['limit'] );
	if ( ! $ids ) {
		return '';
	}

	$columns  = max( 1, min( 8, (int) $atts['columns'] ) );
	$sizes    = array_merge( get_intermediate_image_sizes(), array( 'full' ) );
	$size     = in_array( $atts['size'], $sizes, true ) ? $atts['size'] : 'medium';
	$crop     = 'no' !== strtolower( (string) $atts['crop'] );
	$captions = 'yes' === strtolower( (string) $atts['captions'] );

	wp_enqueue_style( 'wpmt-gallery' );

	$classes = array( 'wpmt-gallery', 'wpmt-gallery-' . $term->slug );
	if ( $crop ) {
		$classes[] = 'is-cropped';
	}
	if ( $columns > 2 ) {
		$classes[] = 'has-many-columns';
	}
	$html = sprintf( '<div class="%1$s" style="--wpmt-gallery-columns:%2$d">', esc_attr( implode( ' ', $classes ) ), $columns );
	foreach ( $ids as $id ) {
		$caption = $captions ? wp_get_attachment_caption( $id ) : '';
		$html   .= '<figure class="wpmt-gallery-item">' . wp_get_attachment_image( $id, $size, false, array( 'loading' => 'lazy' ) );
		if ( '' !== (string) $caption ) {
			$html .= '<figcaption>' . esc_html( $caption ) . '</figcaption>';
		}
		$html .= '</figure>';
	}
	return $html . '</div>';
}

/**
 * IDs of the images in a group (not trashed), in the chosen order.
 *
 * @param WP_Term $term  Group.
 * @param string  $order newest, oldest or title.
 * @param int     $limit Most images (0 = all, at most 500).
 * @return int[]
 */
function wpmt_gallery_image_ids( $term, $order, $limit ) {
	$orders = array(
		'newest' => array( 'date', 'DESC' ),
		'oldest' => array( 'date', 'ASC' ),
		'title'  => array( 'title', 'ASC' ),
	);
	$order  = isset( $orders[ $order ] ) ? $orders[ $order ] : $orders['newest'];
	$limit  = $limit > 0 ? min( 500, $limit ) : 500;

	return array_map(
		'intval',
		get_posts(
			array(
				'post_type'        => 'attachment',
				'post_status'      => 'inherit',
				'post_mime_type'   => 'image',
				'posts_per_page'   => $limit,
				'orderby'          => $order[0],
				'order'            => $order[1],
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- One term, indexed.
				'tax_query'        => array(
					array(
						'taxonomy' => WPMT_GROUP_TAX,
						'field'    => 'term_id',
						'terms'    => (int) $term->term_id,
					),
				),
			)
		)
	);
}
