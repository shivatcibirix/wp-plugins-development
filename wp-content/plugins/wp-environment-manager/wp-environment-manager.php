<?php
/**
 * Plugin Name:       WP Environment Manager
 * Description:       Keeps configuration in a per-server .env file outside the web root, connects it to wp-config.php automatically, and lets administrators edit it safely.
 * Version:           2.2.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Network:           true
 * License:           GPL-2.0-or-later
 * Text Domain:       wp-environment-manager
 * Domain Path:       /languages
 *
 * @package WP_Environment_Manager
 */

/*
 * File map (details in AGENTS.md):
 *
 * wp-environment-manager.php       This file: constants, loads the classes, activation notice
 * includes/class-wpem-dotenv.php   WPEM_Dotenv: .env reader/writer, boot() for wp-config.php, wpem_env().
 *                                  Also copied into the settings folder: no WordPress functions in it.
 * includes/class-wpem-paths.php    WPEM_Paths: settings folder, project name, paths, open_basedir checks
 * includes/class-wpem-files.php    WPEM_Files: folders, atomic writes, backups (admin only)
 * includes/class-wpem-wpconfig.php WPEM_WPConfig: the wp-config.php block and define() moves (admin only)
 * includes/class-wpem-admin.php    WPEM_Admin: Settings → Environment, tabs and form handlers (admin only)
 * includes/class-wpem-readme.php   WPEM_Readme: readme.txt → HTML for the Help tab (admin only)
 * languages/                       Translations; wp-environment-manager.pot is the template
 * readme.txt                       For users
 * AGENTS.md, docs/                 For developers and AI agents: rules, roadmap, one file per feature
 */

defined( 'ABSPATH' ) || exit;

define( 'WPEM_PLUGIN_FILE', __FILE__ );
define( 'WPEM_PLUGIN_DIR', __DIR__ );

// Usually already loaded from the private folder by wp-config.php; the class guards itself.
require_once __DIR__ . '/includes/class-wpem-dotenv.php';
require_once __DIR__ . '/includes/class-wpem-paths.php';

if ( is_admin() ) {
	// All texts are on admin screens, so translations load only there. Files in WP_LANG_DIR/plugins/
	// (for example from Loco Translate) take precedence over the ones in this plugin's languages/ folder.
	add_action(
		'init',
		function () {
			load_plugin_textdomain( 'wp-environment-manager', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
		}
	);
	require_once __DIR__ . '/includes/class-wpem-files.php';
	require_once __DIR__ . '/includes/class-wpem-wpconfig.php';
	require_once __DIR__ . '/includes/class-wpem-readme.php';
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
