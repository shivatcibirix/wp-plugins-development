<?php
/**
 * Tweaks engine: finds the tweaks and loads the ones that are switched on.
 *
 * Each tweak is one file, includes/tweaks/{slug}.php, that starts with this comment (one line each):
 *
 *     Tweak Name: Name shown on the Tweaks tab
 *     Group: One of the groups in wptw_get_groups()
 *     Description: What it does, in plain words
 *
 * Option "wptw_tweaks": array of the slugs (file names without .php) that are on. Saved in admin/settings.php.
 *
 * @package WP_Tweaks_Wizard
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'wptw_load_tweaks', 5 );

/**
 * Groups of the Tweaks tab, in the order they are shown.
 *
 * @return array Text of the "Group:" line in a tweak's comment => heading.
 */
function wptw_get_groups() {
	return array(
		'Admin lists'         => __( 'Admin lists', 'wp-tweaks-wizard' ),
		'Editor'              => __( 'Editor', 'wp-tweaks-wizard' ),
		'Dashboard and login' => __( 'Dashboard and login', 'wp-tweaks-wizard' ),
		'Website'             => __( 'Website', 'wp-tweaks-wizard' ),
		// Tweaks without a group, or with one that is not in this list.
		'Other'               => __( 'Other', 'wp-tweaks-wizard' ),
	);
}

/**
 * All tweaks, sorted by name. Reads the comment of every tweak file, so use it only in the admin
 * when the list is needed, never on normal page views.
 *
 * @return array slug => array( 'label', 'group', 'description' ).
 */
function wptw_get_tweaks() {
	$tweaks = array();
	$groups = wptw_get_groups();
	$files  = glob( WPTW_PATH . 'includes/tweaks/*.php' );

	foreach ( $files ? $files : array() as $file ) {
		$slug = basename( $file, '.php' );
		$data = get_file_data(
			$file,
			array(
				'label'       => 'Tweak Name',
				'group'       => 'Group',
				'description' => 'Description',
			)
		);
		if ( ! isset( $groups[ $data['group'] ] ) ) {
			$data['group'] = 'Other';
		}
		// Without a name it is not a tweak (index.php).
		if ( '' !== $data['label'] && '' !== wptw_tweak_file( $slug ) ) {
			$tweaks[ $slug ] = $data;
		}
	}

	return wp_list_sort( $tweaks, 'label', 'ASC', true );
}

/**
 * Path of a tweak's file, or '' when the slug is not valid or the file does not exist.
 *
 * @param string $slug Tweak slug: lowercase letters, numbers and hyphens.
 * @return string
 */
function wptw_tweak_file( $slug ) {
	$file = WPTW_PATH . 'includes/tweaks/' . $slug . '.php';
	return preg_match( '/^[a-z0-9-]+\z/', $slug ) && is_file( $file ) ? $file : '';
}

/**
 * Slugs of the tweaks that are switched on.
 *
 * @return array
 */
function wptw_active_tweaks() {
	return array_filter( (array) get_option( 'wptw_tweaks', array() ), 'is_string' );
}

/**
 * Load the files of the tweaks that are switched on. Runs on "init", priority 5.
 */
function wptw_load_tweaks() {
	foreach ( wptw_active_tweaks() as $slug ) {
		$file = wptw_tweak_file( $slug );
		if ( '' !== $file ) {
			require_once $file;
		}
	}
}
