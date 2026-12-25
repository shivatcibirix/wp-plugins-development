<?php
/**
 * REST routes for the Icon block's picker (includes/icon-block.php):
 *   GET /wp-json/wpmt/v1/icon-sets                       sets: id, name, count
 *   GET /wp-json/wpmt/v1/icons?search=&set=&page=        icons: id, title, url, set (60 per page)
 * Only for users who can edit posts. Read-only. Previews are shown as <img> in the editor,
 * so no SVG code is ever placed in the editor page from here.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', 'wpmt_icon_block_rest_routes' );

/**
 * Register the routes.
 */
function wpmt_icon_block_rest_routes() {
	register_rest_route(
		'wpmt/v1',
		'/icon-sets',
		array(
			'methods'             => 'GET',
			'callback'            => 'wpmt_icon_block_rest_sets',
			'permission_callback' => 'wpmt_icon_block_rest_can',
		)
	);
	register_rest_route(
		'wpmt/v1',
		'/icons',
		array(
			'methods'             => 'GET',
			'callback'            => 'wpmt_icon_block_rest_icons',
			'permission_callback' => 'wpmt_icon_block_rest_can',
			'args'                => array(
				'search' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'set'    => array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
				'page'   => array(
					'type'              => 'integer',
					'default'           => 1,
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
}

/**
 * Who may use the picker.
 *
 * @return bool
 */
function wpmt_icon_block_rest_can() {
	return current_user_can( 'edit_posts' );
}

/**
 * All icon sets.
 *
 * @return WP_REST_Response
 */
function wpmt_icon_block_rest_sets() {
	$sets = array();
	foreach ( wpmt_icons_sets() as $term ) {
		$sets[] = array(
			'id'    => (int) $term->term_id,
			'name'  => $term->name,
			'count' => (int) $term->count,
		);
	}
	return rest_ensure_response( $sets );
}

/**
 * One page of icons, optionally searched by name and limited to a set.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function wpmt_icon_block_rest_icons( $request ) {
	$set   = (int) $request['set'];
	$query = new WP_Query(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 60,
			'paged'          => max( 1, (int) $request['page'] ),
			's'              => (string) $request['search'],
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => false,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Icons are a taxonomy; one page at a time.
			'tax_query'      => array(
				$set
					? array(
						'taxonomy' => WPMT_ICON_TAX,
						'terms'    => $set,
					)
					: array(
						'taxonomy' => WPMT_ICON_TAX,
						'operator' => 'EXISTS',
					),
			),
		)
	);

	$icons = array();
	foreach ( $query->posts as $post ) {
		$terms   = get_the_terms( $post, WPMT_ICON_TAX );
		$icons[] = array(
			'id'    => (int) $post->ID,
			'title' => get_the_title( $post ),
			'url'   => (string) wp_get_attachment_url( $post->ID ),
			'set'   => ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '',
		);
	}

	return rest_ensure_response(
		array(
			'icons' => $icons,
			'total' => (int) $query->found_posts,
			'pages' => (int) $query->max_num_pages,
		)
	);
}
