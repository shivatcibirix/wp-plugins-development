<?php
/**
 * Plugin Name:       WP Tweaks Wizard
 * Plugin URI:
 * Description:       A collection of small tweaks for WordPress and its admin screens, the kind usually added to a theme's functions.php.
 * Version:           0.5.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-tweaks-wizard
 * Domain Path:       /languages
 *
 * File map (procedural, no classes):
 *   includes/functions.php    General helpers used by admin and front end (capability).
 *   includes/tweaks.php       Finds the tweaks; loads the ones that are switched on.
 *   includes/tweaks/*.php     The tweaks: one file each, with its name, group and description in
 *                             the top comment and its CSS and JavaScript inside.
 *   admin/admin.php           Settings > WP Tweaks Wizard: menu item, tabs registry, assets,
 *                             hides other plugins' notices on our screen.
 *   admin/settings.php        Saves the on/off switches.
 *   admin/readme.php          Help tab: renders readme.txt as HTML.
 *   admin/views/page.php      Layout of the screen: title, tabs, then the active tab.
 *   admin/views/tabs/*.php    One template per tab (Tweaks, Help).
 *   admin/css/, admin/js/     Styles and scripts of our own screen (search and filters).
 *   public/css/, public/js/   Front-end styles and scripts (empty for now).
 *   languages/                Translations (empty for now).
 *   docs/roadmap.md           List of tweaks with their status.
 *   docs/features/*.md        One file per tweak that describes it in detail.
 *
 * @package WP_Tweaks_Wizard
 */

defined( 'ABSPATH' ) || exit;

define( 'WPTW_VERSION', '0.5.0' );
define( 'WPTW_FILE', __FILE__ );
define( 'WPTW_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPTW_URL', plugin_dir_url( __FILE__ ) );

require_once WPTW_PATH . 'includes/functions.php';
require_once WPTW_PATH . 'includes/tweaks.php';

if ( is_admin() ) {
	require_once WPTW_PATH . 'admin/admin.php';
	require_once WPTW_PATH . 'admin/settings.php';
	require_once WPTW_PATH . 'admin/readme.php';
}

add_action( 'init', 'wptw_load_textdomain' );

/**
 * Load translations from /languages.
 */
function wptw_load_textdomain() {
	load_plugin_textdomain( 'wp-tweaks-wizard', false, dirname( plugin_basename( WPTW_FILE ) ) . '/languages' );
}
