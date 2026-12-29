<?php
/**
 * Plugin Name:       WP SEO Wizard
 * Plugin URI:
 * Description:       Lorem ipsum dolor sit amet, consectetur adipiscing elit. Placeholder description, to be replaced.
 * Version:           0.3.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-seo-wizard
 * Domain Path:       /languages
 *
 * File map (procedural, no classes):
 *   includes/functions.php       General helpers (capability, settings getter).
 *   includes/http.php            Fetch an address for the checkers, one redirect hop at a time.
 *   includes/html-parser.php     Read title, meta tags, links, headings, images, schema out of HTML.
 *   includes/checklist.php       SEO Checklist engine: run checks, group by category, score.
 *   includes/checks-site.php     SEO Checklist > Whole Website: categories + checks (saved results).
 *   includes/checks-manual.php   SEO Checklist > Whole Website: to-do list the user ticks.
 *   includes/checks-page.php     SEO Checklist > Individual Page: categories + checks.
 *   includes/checks-headers.php  SEO Checklist > HTTP Header Checker: categories + checks.
 *   admin/admin.php              Admin menu (top-level "WP SEO Wizard"), screens registry, assets,
 *                                messages, hides other plugins' notices on our screens.
 *   admin/checklist.php          SEO Checklist: sections, save handlers, "SEO Check" link in post lists.
 *   admin/readme.php             Help screen: renders readme.txt as HTML.
 *   admin/views/page.php         Shared layout of every WP SEO Wizard screen.
 *   admin/views/tabs/*.php       One template per screen (Dashboard, SEO Checklist, Settings, Help).
 *   admin/views/parts/*.php      Sections of a screen, e.g. checklist-site.php; checklist-results.php
 *                                = score + category cards shared by the checklist sections;
 *                                score-summary.php = score circle + counts (checklist and Dashboard);
 *                                dashboard-score.php = Dashboard "Website SEO score" card.
 *   admin/css/, admin/js/        Admin-only styles and scripts.
 *   public/css/, public/js/      Front-end styles and scripts (empty for now).
 *   docs/roadmap.md              Feature list and order.
 *   reference/                   Owner's reference images and feature notes (not shipped in releases).
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

define( 'WPSW_VERSION', '0.3.0' );
define( 'WPSW_FILE', __FILE__ );
define( 'WPSW_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPSW_URL', plugin_dir_url( __FILE__ ) );

require_once WPSW_PATH . 'includes/functions.php';

if ( is_admin() ) {
	// SEO Checklist (admin only: the checks run when an administrator asks for them).
	require_once WPSW_PATH . 'includes/http.php';
	require_once WPSW_PATH . 'includes/html-parser.php';
	require_once WPSW_PATH . 'includes/checklist.php';
	require_once WPSW_PATH . 'includes/checks-site.php';
	require_once WPSW_PATH . 'includes/checks-manual.php';
	require_once WPSW_PATH . 'includes/checks-page.php';
	require_once WPSW_PATH . 'includes/checks-headers.php';

	require_once WPSW_PATH . 'admin/admin.php';
	require_once WPSW_PATH . 'admin/checklist.php';
	require_once WPSW_PATH . 'admin/readme.php';
}

add_action( 'init', 'wpsw_load_textdomain' );

/**
 * Load translations from /languages.
 */
function wpsw_load_textdomain() {
	load_plugin_textdomain( 'wp-seo-wizard', false, dirname( plugin_basename( WPSW_FILE ) ) . '/languages' );
}
