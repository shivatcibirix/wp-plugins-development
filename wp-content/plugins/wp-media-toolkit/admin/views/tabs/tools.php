<?php
/**
 * Tab: Tools. Sections: Export / import (admin/views/parts/tools-settings.php) and
 * Duplicate images (admin/views/parts/tools-duplicates.php, roadmap #37), Unused images (tools-unused.php, roadmap #36),
 * Leftover files (tools-leftovers.php, roadmap #43).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_tool_sections = array(
	'settings'   => __( 'Export / import settings', 'wp-media-toolkit' ),
	'duplicates' => __( 'Duplicate images', 'wp-media-toolkit' ),
	'unused'     => __( 'Unused images', 'wp-media-toolkit' ),
	'leftovers'  => __( 'Leftover files', 'wp-media-toolkit' ),
);
$wpmt_tool_current  = wpmt_current_section( $wpmt_tool_sections );

wpmt_render_sections( 'tools', $wpmt_tool_sections, $wpmt_tool_current );
require WPMT_PATH . 'admin/views/parts/tools-' . $wpmt_tool_current . '.php';
