<?php
/**
 * Tab: Watermark. Two sections (sub-tabs), one template each in admin/views/parts/:
 *   settings => watermark-settings.php  Watermark, position, opacity, sizes, skip rules (#17, #18).
 *   bulk     => watermark-bulk.php      Add, update or remove the watermark on existing images (#19).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_sections  = array(
	'settings' => __( 'Settings', 'wp-media-toolkit' ),
	'bulk'     => __( 'Bulk watermark', 'wp-media-toolkit' ),
);
$wpmt_templates = array(
	'settings' => 'watermark-settings.php',
	'bulk'     => 'watermark-bulk.php',
);
$wpmt_section   = wpmt_current_section( $wpmt_sections );

wpmt_render_sections( 'watermark', $wpmt_sections, $wpmt_section );

require WPMT_PATH . 'admin/views/parts/' . $wpmt_templates[ $wpmt_section ];
