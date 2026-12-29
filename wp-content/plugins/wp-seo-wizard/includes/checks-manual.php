<?php
/**
 * SEO Checklist, Whole Website: the to-do list of tasks the plugin cannot detect (the user ticks them).
 *
 * Ticked task ids are saved in the option 'wpsw_manual_checks' ( array( id, ... ) ).
 * Item format: array( 'id', 'category', 'label', 'help' ). Categories: id => array( label, icon, description ).
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Categories of the to-do list.
 *
 * @return array
 */
function wpsw_manual_check_categories() {
	$categories = array(
		'tools'   => array(
			'label'       => __( 'Search Engine Tools', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-google',
			'description' => __( 'Free tools that show how search engines see your site.', 'wp-seo-wizard' ),
		),
		'local'   => array(
			'label'       => __( 'Brand & Local', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-location',
			'description' => __( 'Help people find your business.', 'wp-seo-wizard' ),
		),
		'content' => array(
			'label'       => __( 'Content Plan', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-lightbulb',
			'description' => __( 'Decide what each page should rank for.', 'wp-seo-wizard' ),
		),
	);

	/**
	 * Filters the categories of the to-do list.
	 *
	 * @param array $categories id => array( label, icon, description ).
	 */
	return apply_filters( 'wpsw_manual_check_categories', $categories );
}

/**
 * Tasks of the to-do list.
 *
 * @return array
 */
function wpsw_manual_checks() {
	$items = array(
		array(
			'id'       => 'gsc_verify',
			'category' => 'tools',
			'label'    => __( 'Add and verify the site in Google Search Console', 'wp-seo-wizard' ),
			'help'     => __( 'search.google.com/search-console: shows which searches bring visitors and which pages have problems.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'gsc_sitemap',
			'category' => 'tools',
			'label'    => __( 'Submit the XML sitemap in Search Console', 'wp-seo-wizard' ),
			'help'     => __( 'Search Console > Sitemaps: add the sitemap address shown in the automatic checks.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'bing_verify',
			'category' => 'tools',
			'label'    => __( 'Add the site to Bing Webmaster Tools', 'wp-seo-wizard' ),
			'help'     => __( 'bing.com/webmasters: you can import the site from Google Search Console. Bing also feeds other search engines and AI assistants.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'analytics',
			'category' => 'tools',
			'label'    => __( 'Set up Google Analytics (GA4)', 'wp-seo-wizard' ),
			'help'     => __( 'Measures visitors and what they do. Link it with Search Console.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'business_profile',
			'category' => 'local',
			'label'    => __( 'Claim your Google Business Profile (local businesses)', 'wp-seo-wizard' ),
			'help'     => __( 'business.google.com: puts your business on Google Maps and local results.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'nap',
			'category' => 'local',
			'label'    => __( 'Same name, address and phone everywhere', 'wp-seo-wizard' ),
			'help'     => __( 'Use exactly the same business details on the site, Google Business Profile and directories.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'social_profiles',
			'category' => 'local',
			'label'    => __( 'Link your social profiles from the site', 'wp-seo-wizard' ),
			'help'     => __( 'Links to your official profiles help Google connect them to your brand.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'keywords',
			'category' => 'content',
			'label'    => __( 'Choose a main keyword for each important page', 'wp-seo-wizard' ),
			'help'     => __( 'One main topic per page, so pages do not compete with each other.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'contact_about',
			'category' => 'content',
			'label'    => __( 'Publish About and Contact pages', 'wp-seo-wizard' ),
			'help'     => __( 'They show who is behind the site, which builds trust (E-E-A-T).', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'custom_404',
			'category' => 'content',
			'label'    => __( 'Make a helpful 404 (page not found) page', 'wp-seo-wizard' ),
			'help'     => __( 'Give lost visitors a search box and links to your main pages.', 'wp-seo-wizard' ),
		),
	);

	/**
	 * Filters the tasks of the to-do list.
	 *
	 * @param array $items See file header.
	 */
	return apply_filters( 'wpsw_manual_checks', $items );
}

/**
 * Ids of the ticked tasks.
 *
 * @return array
 */
function wpsw_get_manual_done() {
	$done = get_option( 'wpsw_manual_checks', array() );
	return is_array( $done ) ? $done : array();
}

/**
 * Save the ticked tasks (only ids that exist in the list are kept).
 *
 * @param array $ids Ticked ids.
 */
function wpsw_save_manual_done( $ids ) {
	$valid = wp_list_pluck( wpsw_manual_checks(), 'id' );
	$ids   = array_values( array_intersect( $valid, array_map( 'sanitize_key', (array) $ids ) ) );
	update_option( 'wpsw_manual_checks', $ids, false );
}
