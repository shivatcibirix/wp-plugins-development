<?php
/**
 * SEO Checklist screen: sections (sub-tabs), form handlers and the "SEO Check" link in post lists.
 *
 * Sections, selected with ?section=slug:
 *   site    Whole Website: saved automatic checks + to-do list.  Template: admin/views/parts/checklist-site.php
 *   page    Individual Page: checks for one published post/page.  Template: admin/views/parts/checklist-page.php
 *   meta    Meta Data Checker: every SEO tag of any address.     Template: admin/views/parts/checklist-meta.php
 *   headers HTTP Header Checker: redirects and response headers. Template: admin/views/parts/checklist-headers.php
 *
 * The checkers (page, meta, headers) are GET forms with the nonce 'wpsw_check' (wpsw_check_request_ok()),
 * so a result can be bookmarked or opened from a link. Saving (site checks, to-do list) uses admin-post.php.
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_wpsw_run_site_checks', 'wpsw_handle_run_site_checks' );
add_action( 'admin_post_wpsw_save_todo', 'wpsw_handle_save_todo' );
add_filter( 'post_row_actions', 'wpsw_row_action_link', 10, 2 );
add_filter( 'page_row_actions', 'wpsw_row_action_link', 10, 2 );

/**
 * Sections of the SEO Checklist screen.
 *
 * @return array slug => array( 'label', 'icon', 'description' ).
 */
function wpsw_checklist_sections() {
	$sections = array(
		'site'    => array(
			'label'       => __( 'Whole Website', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-admin-site-alt3',
			'description' => __( 'Checks that apply to the entire site, plus your SEO to-do list.', 'wp-seo-wizard' ),
		),
		'page'    => array(
			'label'       => __( 'Individual Page', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-media-text',
			'description' => __( 'Pick a page or post and see what to improve on it.', 'wp-seo-wizard' ),
		),
		'meta'    => array(
			'label'       => __( 'Meta Data Checker', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-tag',
			'description' => __( 'See every SEO tag of any address: title, description, social tags, schema, headings.', 'wp-seo-wizard' ),
		),
		'headers' => array(
			'label'       => __( 'HTTP Header Checker', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-editor-code',
			'description' => __( 'See the redirects and response headers of any address, as a browser or a search engine bot.', 'wp-seo-wizard' ),
		),
	);

	/**
	 * Filters the sections of the SEO Checklist screen.
	 *
	 * @param array $sections slug => array( label, icon, description ).
	 */
	return apply_filters( 'wpsw_checklist_sections', $sections );
}

/**
 * Selected section (falls back to the first one).
 *
 * @return string
 */
function wpsw_checklist_current_section() {
	$sections = wpsw_checklist_sections();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
	$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
	return isset( $sections[ $section ] ) ? $section : (string) key( $sections );
}

/**
 * Was a checker form (or "SEO Check" link) submitted with a valid nonce by an allowed user?
 *
 * @return bool
 */
function wpsw_check_request_ok() {
	if ( ! isset( $_GET['_wpsw_nonce'] ) || ! current_user_can( wpsw_capability() ) ) {
		return false;
	}
	return (bool) wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpsw_nonce'] ) ), 'wpsw_check' );
}

/**
 * A text value from the query string of a checker form (call after wpsw_check_request_ok()).
 *
 * @param string $key Query argument.
 * @return string Unslashed raw text; clean it for its use.
 */
function wpsw_check_request_value( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked by wpsw_check_request_ok(); every caller sanitizes.
	return isset( $_GET[ $key ] ) ? trim( (string) wp_unslash( $_GET[ $key ] ) ) : '';
}

/**
 * Stop unless the current user may use the plugin and the form nonce is valid.
 *
 * @param string $action Nonce action.
 */
function wpsw_verify_post_request( $action ) {
	if ( ! current_user_can( wpsw_capability() ) ) {
		wp_die( esc_html__( 'You do not have permission to do this.', 'wp-seo-wizard' ), 403 );
	}
	check_admin_referer( $action );
}

/**
 * "Run checks" button of the Whole Website section.
 */
function wpsw_handle_run_site_checks() {
	wpsw_verify_post_request( 'wpsw_run_site_checks' );
	wpsw_run_site_checks();

	// The Dashboard score card sends wpsw_return=dashboard to come back to the Dashboard.
	if ( isset( $_POST['wpsw_return'] ) && 'dashboard' === sanitize_key( wp_unslash( $_POST['wpsw_return'] ) ) ) {
		wp_safe_redirect( wpsw_screen_url( 'dashboard', array( 'wpsw_msg' => 'score_updated' ) ) );
		exit;
	}

	wp_safe_redirect(
		wpsw_screen_url(
			'checklist',
			array(
				'section'  => 'site',
				'wpsw_msg' => 'site_checked',
			)
		)
	);
	exit;
}

/**
 * "Save" button of the to-do list.
 */
function wpsw_handle_save_todo() {
	wpsw_verify_post_request( 'wpsw_save_todo' );
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each id is sanitized and checked against the list in wpsw_save_manual_done().
	$done = isset( $_POST['wpsw_done'] ) ? (array) wp_unslash( $_POST['wpsw_done'] ) : array();
	wpsw_save_manual_done( $done );
	wp_safe_redirect(
		wpsw_screen_url(
			'checklist',
			array(
				'section'  => 'site',
				'wpsw_msg' => 'todo_saved',
			)
		) . '#wpsw-todo'
	);
	exit;
}

/**
 * Post types whose posts can be checked: public ones except media files.
 *
 * @return array name => WP_Post_Type.
 */
function wpsw_checkable_post_types() {
	$types = get_post_types( array( 'public' => true ), 'objects' );
	unset( $types['attachment'] );
	return $types;
}

/**
 * "SEO Check" link under each published post/page in the admin lists.
 *
 * @param array   $actions Row links.
 * @param WP_Post $post    Post.
 * @return array
 */
function wpsw_row_action_link( $actions, $post ) {
	if ( 'publish' !== $post->post_status || ! current_user_can( wpsw_capability() ) ) {
		return $actions;
	}
	if ( ! array_key_exists( $post->post_type, wpsw_checkable_post_types() ) ) {
		return $actions;
	}
	$url = wp_nonce_url(
		wpsw_screen_url(
			'checklist',
			array(
				'section' => 'page',
				'post_id' => $post->ID,
			)
		),
		'wpsw_check',
		'_wpsw_nonce'
	);
	$actions['wpsw_check'] = sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html__( 'SEO Check', 'wp-seo-wizard' ) );
	return $actions;
}

/**
 * Published posts to choose from in the Individual Page section, grouped by post type.
 * At most 100 per type (newest first; pages by title). The selected post is always included.
 *
 * @param int $selected Selected post id.
 * @return array Post type label => array( id => title ).
 */
function wpsw_checkable_posts( $selected = 0 ) {
	$groups = array();
	foreach ( wpsw_checkable_post_types() as $type ) {
		$posts = get_posts(
			array(
				'post_type'              => $type->name,
				'post_status'            => 'publish',
				'numberposts'            => 100,
				'orderby'                => $type->hierarchical ? 'title' : 'date',
				'order'                  => $type->hierarchical ? 'ASC' : 'DESC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'suppress_filters'       => false,
			)
		);
		$list  = array();
		foreach ( $posts as $post ) {
			$list[ $post->ID ] = '' !== $post->post_title ? $post->post_title : sprintf(
				/* translators: %d: post id. */
				__( '(no title) #%d', 'wp-seo-wizard' ),
				$post->ID
			);
		}
		if ( $list ) {
			$groups[ $type->labels->name ] = $list;
		}
	}

	$post = $selected ? get_post( $selected ) : null;
	if ( $post && 'publish' === $post->post_status && array_key_exists( $post->post_type, wpsw_checkable_post_types() ) ) {
		$label = get_post_type_object( $post->post_type )->labels->name;
		if ( ! isset( $groups[ $label ][ $post->ID ] ) ) {
			$groups[ $label ][ $post->ID ] = $post->post_title;
		}
	}

	return $groups;
}

/**
 * Status icon (dashicon) and label for a result status.
 *
 * @param string $status pass|warning|fail|info.
 * @return array( 'icon', 'label' ).
 */
function wpsw_status_display( $status ) {
	$map = array(
		'pass'    => array( 'dashicons-yes-alt', __( 'Passed', 'wp-seo-wizard' ) ),
		'warning' => array( 'dashicons-warning', __( 'Needs attention', 'wp-seo-wizard' ) ),
		'fail'    => array( 'dashicons-dismiss', __( 'Failed', 'wp-seo-wizard' ) ),
		'info'    => array( 'dashicons-info', __( 'Information', 'wp-seo-wizard' ) ),
	);
	$item = isset( $map[ $status ] ) ? $map[ $status ] : $map['info'];
	return array(
		'icon'  => $item[0],
		'label' => $item[1],
	);
}
