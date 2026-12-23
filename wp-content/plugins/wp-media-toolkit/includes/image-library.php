<?php
/**
 * Image library: use GD for all image work (owner's decision, 2026-12-23).
 *
 * WordPress resizes and converts images with an "image editor": GD or Imagick. It takes the first one
 * in its list that works on the server and can handle the file type. This file puts GD first, for the
 * whole site: uploads (sizes), Regenerate images, the single-image Regenerate and WebP conversion.
 * Why: GD is faster and uses less memory for resizing and WebP; Imagick was suspected of making
 * "Regenerate" slow on the owner's server.
 *
 * Imagick stays in the list as a fallback, used only for files GD can't handle (e.g. HEIC, or WebP
 * when the server's GD was built without WebP support).
 *
 * Turn it off (back to WordPress' order, Imagick first): add_filter( 'wpmt_prefer_gd', '__return_false' );
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'wp_image_editors', 'wpmt_prefer_gd_editor', 99 );

/**
 * Put GD first in WordPress' list of image editors.
 *
 * @param string[] $editors Image editor class names, in order of preference.
 * @return string[]
 */
function wpmt_prefer_gd_editor( $editors ) {
	/**
	 * Filters whether WordPress should use GD before Imagick.
	 *
	 * @param bool $prefer_gd Default true.
	 */
	if ( ! apply_filters( 'wpmt_prefer_gd', true ) ) {
		return $editors;
	}

	$editors = array_values( array_diff( (array) $editors, array( 'WP_Image_Editor_GD' ) ) );
	array_unshift( $editors, 'WP_Image_Editor_GD' );

	return $editors;
}
