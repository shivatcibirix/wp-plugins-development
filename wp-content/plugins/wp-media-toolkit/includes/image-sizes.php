<?php
/**
 * Image Sizes: reading the registered sizes and applying the admin's choices.
 *
 * Loaded on every request (uploads can happen outside the admin, e.g. the REST API).
 *
 * Where changes are stored:
 * - WordPress' four main sizes (thumbnail, medium, medium_large, large) are saved in
 *   WordPress' own options, the same ones Settings > Media uses.
 * - Everything else is in wpmt_settings['image_sizes']:
 *     'disabled'  => list of size slugs that are not created on upload.
 *     'overrides' => slug => array( width, height, crop ) for theme/plugin sizes and
 *                    the extra core sizes (1536x1536, 2048x2048). Only changed sizes are stored.
 *     'custom'    => slug => array( label, width, height, crop ) for sizes added here.
 * - crop is stored as a key: '' (no crop) or 'x-y', e.g. 'center-center', 'left-top'.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'wpmt_image_sizes_snapshot', 998 );
add_action( 'init', 'wpmt_image_sizes_register', 999 );
add_filter( 'intermediate_image_sizes_advanced', 'wpmt_image_sizes_skip_disabled' );
add_filter( 'image_size_names_choose', 'wpmt_image_sizes_names_choose', 999 );

/**
 * Sizes stored in WordPress' own options ({slug}_size_w / {slug}_size_h).
 *
 * @return string[]
 */
function wpmt_image_sizes_option_based() {
	return array( 'thumbnail', 'medium', 'medium_large', 'large' );
}

/**
 * All sizes that come with WordPress itself.
 *
 * @return string[]
 */
function wpmt_image_sizes_core() {
	return array_merge( wpmt_image_sizes_option_based(), array( '1536x1536', '2048x2048' ) );
}

/**
 * Slugs that can't be used for a custom size.
 *
 * @return string[]
 */
function wpmt_image_sizes_reserved() {
	return array( 'full', 'original', 'scaled', 'thumb', 'post-thumbnail' );
}

/**
 * Saved Image Sizes settings, with defaults.
 *
 * @return array
 */
function wpmt_image_sizes_settings() {
	$settings = wpmt_get_setting( 'image_sizes', array() );
	return wp_parse_args(
		is_array( $settings ) ? $settings : array(),
		array(
			'disabled'  => array(),
			'overrides' => array(),
			'custom'    => array(),
		)
	);
}

/**
 * Crop choices shown in the admin. Key format: 'x-y' (see file header).
 *
 * @return array key => label
 */
function wpmt_image_sizes_crop_options() {
	return array(
		''              => __( 'No crop (keep proportions)', 'wp-media-toolkit' ),
		'center-center' => __( 'Crop: center', 'wp-media-toolkit' ),
		'center-top'    => __( 'Crop: top', 'wp-media-toolkit' ),
		'center-bottom' => __( 'Crop: bottom', 'wp-media-toolkit' ),
		'left-center'   => __( 'Crop: left', 'wp-media-toolkit' ),
		'right-center'  => __( 'Crop: right', 'wp-media-toolkit' ),
		'left-top'      => __( 'Crop: top left', 'wp-media-toolkit' ),
		'right-top'     => __( 'Crop: top right', 'wp-media-toolkit' ),
		'left-bottom'   => __( 'Crop: bottom left', 'wp-media-toolkit' ),
		'right-bottom'  => __( 'Crop: bottom right', 'wp-media-toolkit' ),
	);
}

/**
 * WordPress crop value (bool or array( x, y )) to our crop key.
 *
 * @param bool|array $crop Crop value.
 * @return string
 */
function wpmt_crop_to_key( $crop ) {
	if ( is_array( $crop ) && 2 === count( $crop ) ) {
		$key = implode( '-', array_values( $crop ) );
		return array_key_exists( $key, wpmt_image_sizes_crop_options() ) ? $key : 'center-center';
	}
	return $crop ? 'center-center' : '';
}

/**
 * Our crop key to the value add_image_size() expects.
 *
 * @param string $key Crop key.
 * @return bool|array
 */
function wpmt_crop_from_key( $key ) {
	if ( '' === $key ) {
		return false;
	}
	if ( 'center-center' === $key ) {
		return true;
	}
	return explode( '-', $key );
}

/**
 * Keep only a known crop key.
 *
 * @param mixed $key Posted value.
 * @return string
 */
function wpmt_sanitize_crop_key( $key ) {
	$key = is_string( $key ) ? $key : '';
	return array_key_exists( $key, wpmt_image_sizes_crop_options() ) ? $key : '';
}

/**
 * Remember theme/plugin sizes before our changes are applied, so the screen can show
 * their original values and saving can tell what changed.
 */
function wpmt_image_sizes_snapshot() {
	$GLOBALS['wpmt_original_image_sizes'] = wp_get_additional_image_sizes();
}

/**
 * Original (theme/plugin/core) values of a size, or null if we don't know them.
 *
 * @param string $slug Size slug.
 * @return array|null array( 'width', 'height', 'crop' => key )
 */
function wpmt_image_sizes_original( $slug ) {
	$originals = isset( $GLOBALS['wpmt_original_image_sizes'] ) ? $GLOBALS['wpmt_original_image_sizes'] : array();
	if ( ! isset( $originals[ $slug ] ) ) {
		return null;
	}
	return array(
		'width'  => (int) $originals[ $slug ]['width'],
		'height' => (int) $originals[ $slug ]['height'],
		'crop'   => wpmt_crop_to_key( $originals[ $slug ]['crop'] ),
	);
}

/**
 * Apply changed theme/plugin sizes and register custom sizes.
 * Runs late on init, after themes and plugins have registered theirs.
 */
function wpmt_image_sizes_register() {
	$settings = wpmt_image_sizes_settings();

	foreach ( $settings['overrides'] as $slug => $size ) {
		// Skip sizes that are gone, e.g. after switching themes.
		if ( null !== wpmt_image_sizes_original( $slug ) ) {
			add_image_size( $slug, (int) $size['width'], (int) $size['height'], wpmt_crop_from_key( $size['crop'] ) );
		}
	}

	foreach ( $settings['custom'] as $slug => $size ) {
		add_image_size( $slug, (int) $size['width'], (int) $size['height'], wpmt_crop_from_key( $size['crop'] ) );
	}
}

/**
 * Don't create disabled sizes when an image is uploaded.
 *
 * @param array $sizes Sizes WordPress is about to create.
 * @return array
 */
function wpmt_image_sizes_skip_disabled( $sizes ) {
	$settings = wpmt_image_sizes_settings();
	foreach ( $settings['disabled'] as $slug ) {
		unset( $sizes[ $slug ] );
	}
	return $sizes;
}

/**
 * Size dropdown in the editor: hide disabled sizes, show custom ones.
 *
 * @param array $names slug => label.
 * @return array
 */
function wpmt_image_sizes_names_choose( $names ) {
	$settings = wpmt_image_sizes_settings();
	foreach ( $settings['custom'] as $slug => $size ) {
		$names[ $slug ] = $size['label'];
	}
	foreach ( $settings['disabled'] as $slug ) {
		unset( $names[ $slug ] );
	}
	return $names;
}

/**
 * Every registered size with everything the admin screen needs.
 *
 * @return array slug => array(
 *     'label', 'width', 'height', 'crop' (key), 'enabled' (bool),
 *     'source'       => 'core' | 'theme' | 'custom',
 *     'crop_control' => 'full' | 'simple' (no crop / center only) | 'none' (WordPress has no crop setting),
 *     'original'     => array|null original values when they differ from the current ones,
 * )
 */
function wpmt_image_sizes_list() {
	$settings = wpmt_image_sizes_settings();
	$labels   = array(
		'thumbnail'    => __( 'Thumbnail', 'wp-media-toolkit' ),
		'medium'       => __( 'Medium', 'wp-media-toolkit' ),
		'medium_large' => __( 'Medium Large', 'wp-media-toolkit' ),
		'large'        => __( 'Large', 'wp-media-toolkit' ),
		'1536x1536'    => __( 'Extra Large (1536)', 'wp-media-toolkit' ),
		'2048x2048'    => __( 'Extra Large (2048)', 'wp-media-toolkit' ),
	);

	$list = array();
	foreach ( wp_get_registered_image_subsizes() as $slug => $size ) {
		if ( isset( $settings['custom'][ $slug ] ) ) {
			$source = 'custom';
			$label  = $settings['custom'][ $slug ]['label'];
		} elseif ( in_array( $slug, wpmt_image_sizes_core(), true ) ) {
			$source = 'core';
			$label  = $labels[ $slug ];
		} else {
			$source = 'theme';
			$label  = ucwords( str_replace( array( '-', '_' ), ' ', $slug ) );
		}

		if ( 'thumbnail' === $slug ) {
			$crop_control = 'simple';
		} elseif ( in_array( $slug, wpmt_image_sizes_option_based(), true ) ) {
			$crop_control = 'none';
		} else {
			$crop_control = 'full';
		}

		$current = array(
			'width'  => (int) $size['width'],
			'height' => (int) $size['height'],
			'crop'   => wpmt_crop_to_key( $size['crop'] ),
		);

		$original = 'custom' === $source ? null : wpmt_image_sizes_original( $slug );

		$list[ $slug ] = array_merge(
			$current,
			array(
				'label'        => $label,
				'source'       => $source,
				'enabled'      => ! in_array( $slug, $settings['disabled'], true ),
				'crop_control' => $crop_control,
				'original'     => ( $original && $original !== $current ) ? $original : null,
			)
		);
	}

	/**
	 * Filters the sizes listed on the Image Sizes tab.
	 *
	 * @param array $list See wpmt_image_sizes_list().
	 */
	return apply_filters( 'wpmt_image_sizes_list', $list );
}
