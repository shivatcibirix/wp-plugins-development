<?php
/**
 * Tab: Image Sizes. Three sections (sub-tabs), one template each in admin/views/parts/:
 *   sizes      => image-sizes-table.php  The table of every size (on/off, width, height, crop, rename custom sizes).
 *   regenerate => regenerate.php         Regenerate images in bulk.
 *   add        => image-sizes-add.php    Add a custom size.
 * Handlers: admin/image-sizes.php. Data: includes/image-sizes.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_sections = array(
	'sizes'      => __( 'All sizes', 'wp-media-toolkit' ),
	'regenerate' => __( 'Regenerate images', 'wp-media-toolkit' ),
	'add'        => __( 'Add a custom size', 'wp-media-toolkit' ),
);
$wpmt_templates = array(
	'sizes'      => 'image-sizes-table.php',
	'regenerate' => 'regenerate.php',
	'add'        => 'image-sizes-add.php',
);
$wpmt_section = wpmt_current_section( $wpmt_sections );

wpmt_render_sections( 'image-sizes', $wpmt_sections, $wpmt_section );

require WPMT_PATH . 'admin/views/parts/' . $wpmt_templates[ $wpmt_section ];
