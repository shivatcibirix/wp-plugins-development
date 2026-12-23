<?php
/**
 * Tab: WebP Conversion. Two sections (sub-tabs), one template each in admin/views/parts/:
 *   settings => webp-settings.php  Convert on upload, image types, sizes, quality (#13).
 *   convert  => webp-convert.php   Convert existing images in bulk (#14).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_sections  = array(
	'settings' => __( 'Settings', 'wp-media-toolkit' ),
	'convert'  => __( 'Convert existing images', 'wp-media-toolkit' ),
);
$wpmt_templates = array(
	'settings' => 'webp-settings.php',
	'convert'  => 'webp-convert.php',
);
$wpmt_section   = wpmt_current_section( $wpmt_sections );

wpmt_render_sections( 'webp', $wpmt_sections, $wpmt_section );

require WPMT_PATH . 'admin/views/parts/' . $wpmt_templates[ $wpmt_section ];
