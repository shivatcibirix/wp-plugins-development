<?php
/**
 * Plugin Name:       WP Environment Manager
 * Description:       Keeps configuration in a per-server .env file outside the web root, connects it to wp-config.php automatically, and lets administrators edit it safely.
 * Version:           2.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Network:           true
 * License:           GPL-2.0-or-later
 *
 * @package WP_Environment_Manager
 */

defined( 'ABSPATH' ) || exit;

define( 'WPEM_PLUGIN_FILE', __FILE__ );
define( 'WPEM_PLUGIN_DIR', __DIR__ );

// Usually already loaded from the private folder by wp-config.php; the class guards itself.
require_once __DIR__ . '/includes/class-wpem-dotenv.php';
require_once __DIR__ . '/includes/class-wpem-paths.php';

if ( is_admin() ) {
	require_once __DIR__ . '/includes/class-wpem-files.php';
	require_once __DIR__ . '/includes/class-wpem-wpconfig.php';
	require_once __DIR__ . '/includes/class-wpem-admin.php';
	WPEM_Admin::init();
}

register_activation_hook(
	__FILE__,
	function () {
		set_site_transient( 'wpem_activated', 1, 300 );
	}
);

// Deactivating or deleting the plugin deliberately changes nothing on disk: wp-config.php
// keeps loading the .env through the copy of the loader in the private folder.
