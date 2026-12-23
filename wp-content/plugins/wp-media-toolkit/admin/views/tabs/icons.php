<?php
/**
 * Tab: SVG & Icons (roadmap #22). Sections (sub-tabs), one template each in admin/views/parts/:
 *   library  => icons-library.php   Upload icons, browse, search, copy, move, delete.
 *   sets     => icons-sets.php      Create, rename and delete icon sets.
 *   transfer => icons-transfer.php  Export / import icon sets as a ZIP file.
 *   cleanup  => svg-cleanup.php     Check and clean one SVG; clean the SVG files already uploaded.
 *   svg      => svg-settings.php    Allow SVG uploads in the Media Library; what the security check does.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_sections  = array(
	'library'  => __( 'Icon library', 'wp-media-toolkit' ),
	'sets'     => __( 'Icon sets', 'wp-media-toolkit' ),
	'transfer' => __( 'Export / Import', 'wp-media-toolkit' ),
	'cleanup'  => __( 'SVG cleanup', 'wp-media-toolkit' ),
	'svg'      => __( 'SVG uploads', 'wp-media-toolkit' ),
);
$wpmt_templates = array(
	'library'  => 'icons-library.php',
	'sets'     => 'icons-sets.php',
	'transfer' => 'icons-transfer.php',
	'cleanup'  => 'svg-cleanup.php',
	'svg'      => 'svg-settings.php',
);
$wpmt_section   = wpmt_current_section( $wpmt_sections );

wpmt_render_sections( 'icons', $wpmt_sections, $wpmt_section );

require WPMT_PATH . 'admin/views/parts/' . $wpmt_templates[ $wpmt_section ];
