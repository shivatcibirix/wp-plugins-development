<?php
/**
 * Plugin Name:       WP SEO Wizard
 * Plugin URI:
 * Description:       Lorem ipsum dolor sit amet, consectetur adipiscing elit. Placeholder description, to be replaced.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-seo-wizard
 * Domain Path:       /languages
 *
 * File map (procedural, no classes):
 *   includes/functions.php   General helpers (capability, settings getter).
 *   admin/admin.php          Admin menu (top-level "WP SEO Wizard"), screens registry, assets,
 *                            hides other plugins' notices on our screens.
 *   admin/readme.php         Help screen: renders readme.txt as HTML.
 *   admin/views/page.php     Shared layout of every WP SEO Wizard screen.
 *   admin/views/tabs/*.php   One template per screen (Dashboard, Settings, Help).
 *   admin/css/, admin/js/    Admin-only styles and scripts.
 *   public/css/, public/js/  Front-end styles and scripts (empty for now).
 *   docs/roadmap.md          Feature list and order.
 *   reference/               Owner's reference images and feature notes (not shipped in releases).
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

define( 'WPSW_VERSION', '0.1.0' );
define( 'WPSW_FILE', __FILE__ );
define( 'WPSW_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPSW_URL', plugin_dir_url( __FILE__ ) );

require_once WPSW_PATH . 'includes/functions.php';

if ( is_admin() ) {
	require_once WPSW_PATH . 'admin/admin.php';
	require_once WPSW_PATH . 'admin/readme.php';
}

add_action( 'init', 'wpsw_load_textdomain' );

/**
 * Load translations from /languages.
 */
function wpsw_load_textdomain() {
	load_plugin_textdomain( 'wp-seo-wizard', false, dirname( plugin_basename( WPSW_FILE ) ) . '/languages' );
}
