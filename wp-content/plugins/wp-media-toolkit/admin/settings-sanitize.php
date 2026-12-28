<?php
/**
 * Clean a whole settings section coming from outside (an imported file, roadmap #9).
 *
 * Each function takes any value and returns a complete, safe section in the format the feature
 * expects (see the header of includes/image-sizes.php, includes/upload-rules.php, includes/webp.php).
 * Unknown keys are dropped; wrong values fall back to the defaults.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * A size slug: letters, digits, "-" and "_" (e.g. "medium_large", "1536x1536", "hero-banner"), or ''.
 *
 * @param mixed $slug Value.
 * @return string
 */
function wpmt_sanitize_size_slug( $slug ) {
	$slug = is_scalar( $slug ) ? (string) $slug : '';
	return preg_match( '/^[A-Za-z0-9_-]{1,64}$/', $slug ) ? $slug : '';
}

/**
 * Image Sizes section: wpmt_settings['image_sizes'].
 *
 * Custom sizes that would replace a WordPress or theme/plugin size on this site are skipped.
 *
 * @param mixed $value Imported value.
 * @return array
 */
function wpmt_sanitize_image_sizes_settings( $value ) {
	$value = is_array( $value ) ? $value : array();
	$clean = array(
		'disabled'  => array(),
		'overrides' => array(),
		'custom'    => array(),
	);

	if ( ! empty( $value['disabled'] ) && is_array( $value['disabled'] ) ) {
		$clean['disabled'] = array_values( array_unique( array_filter( array_map( 'wpmt_sanitize_size_slug', $value['disabled'] ) ) ) );
	}

	foreach ( array( 'overrides', 'custom' ) as $group ) {
		if ( empty( $value[ $group ] ) || ! is_array( $value[ $group ] ) ) {
			continue;
		}
		foreach ( $value[ $group ] as $slug => $size ) {
			$slug = wpmt_sanitize_size_slug( $slug );
			if ( '' === $slug || ! is_array( $size ) ) {
				continue;
			}

			$entry = array(
				'width'  => isset( $size['width'] ) ? absint( $size['width'] ) : 0,
				'height' => isset( $size['height'] ) ? absint( $size['height'] ) : 0,
				'crop'   => isset( $size['crop'] ) ? wpmt_sanitize_crop_key( $size['crop'] ) : '',
			);

			if ( 'custom' === $group ) {
				$taken = in_array( $slug, wpmt_image_sizes_reserved(), true )
					|| in_array( $slug, wpmt_image_sizes_core(), true )
					|| null !== wpmt_image_sizes_original( $slug );
				if ( $taken || ( 0 === $entry['width'] && 0 === $entry['height'] ) ) {
					continue;
				}
				$label = isset( $size['label'] ) ? sanitize_text_field( $size['label'] ) : '';
				$entry = array( 'label' => '' !== $label ? $label : $slug ) + $entry;
			}

			$clean[ $group ][ $slug ] = $entry;
		}
	}
	return $clean;
}

/**
 * WordPress' own size options (Thumbnail, Medium, Medium Large, Large), exported with the Image Sizes section.
 *
 * @return string[] Option names.
 */
function wpmt_wordpress_size_options() {
	return array(
		'thumbnail_size_w',
		'thumbnail_size_h',
		'thumbnail_crop',
		'medium_size_w',
		'medium_size_h',
		'medium_large_size_w',
		'medium_large_size_h',
		'large_size_w',
		'large_size_h',
	);
}

/**
 * Save imported WordPress size options. Only known options, as whole numbers (crop: 0 or 1).
 *
 * @param mixed $values Option name => value.
 */
function wpmt_import_wordpress_size_options( $values ) {
	if ( ! is_array( $values ) ) {
		return;
	}
	foreach ( wpmt_wordpress_size_options() as $option ) {
		if ( ! isset( $values[ $option ] ) || ! is_scalar( $values[ $option ] ) ) {
			continue;
		}
		$number = absint( $values[ $option ] );
		update_option( $option, 'thumbnail_crop' === $option ? ( $number ? 1 : 0 ) : $number );
	}
}

/**
 * Upload Rules section: wpmt_settings['upload_rules'].
 *
 * @param mixed $value Imported value.
 * @return array
 */
function wpmt_sanitize_upload_rules( $value ) {
	$value = is_array( $value ) ? $value : array();
	$get   = function ( $key ) use ( $value ) {
		return isset( $value[ $key ] ) && is_scalar( $value[ $key ] ) ? $value[ $key ] : 0;
	};

	$rules = array(
		'jpeg_quality'    => min( 100, absint( $get( 'jpeg_quality' ) ) ),
		'webp_quality'    => min( 100, absint( $get( 'webp_quality' ) ) ),
		'big_image'       => in_array( $get( 'big_image' ), array( 'default', 'custom', 'off' ), true ) ? $get( 'big_image' ) : 'default',
		'big_image_limit' => absint( $get( 'big_image_limit' ) ),
		'blocked_types'   => array(),
		'max_file_size'   => max( 0, round( (float) $get( 'max_file_size' ), 2 ) ),
		'min_width'       => absint( $get( 'min_width' ) ),
		'min_height'      => absint( $get( 'min_height' ) ),
		'max_width'       => absint( $get( 'max_width' ) ),
		'max_height'      => absint( $get( 'max_height' ) ),
		'clean_names'     => ! empty( $value['clean_names'] ),
		'auto_title'      => ! empty( $value['auto_title'] ),
		'auto_alt'        => ! empty( $value['auto_alt'] ),
		'strip_meta'      => ! empty( $value['strip_meta'] ),
		// Missing in files exported before 0.23.0 = the default (on).
		'strip_keep_copyright' => ! isset( $value['strip_keep_copyright'] ) || ! empty( $value['strip_keep_copyright'] ),
	);

	if ( ! empty( $value['blocked_types'] ) && is_array( $value['blocked_types'] ) ) {
		$rules['blocked_types'] = array_values( array_intersect( array_keys( wpmt_upload_rules_types() ), $value['blocked_types'] ) );
	}
	if ( 0 === $rules['big_image_limit'] ) {
		$rules['big_image_limit'] = 2560;
	}
	// A minimum larger than the maximum would refuse every image: drop the minimum.
	if ( $rules['max_width'] && $rules['min_width'] > $rules['max_width'] ) {
		$rules['min_width'] = 0;
	}
	if ( $rules['max_height'] && $rules['min_height'] > $rules['max_height'] ) {
		$rules['min_height'] = 0;
	}
	return $rules;
}

/**
 * WebP section: wpmt_settings['webp'].
 *
 * @param mixed $value Imported value.
 * @return array
 */
function wpmt_sanitize_webp_settings( $value ) {
	$value    = is_array( $value ) ? $value : array();
	$settings = array(
		'enabled'    => ! empty( $value['enabled'] ),
		'serve'      => ! empty( $value['serve'] ),
		'types'      => array(),
		'skip_sizes' => array(),
	);

	if ( ! empty( $value['types'] ) && is_array( $value['types'] ) ) {
		$settings['types'] = array_values( array_intersect( array_keys( wpmt_webp_source_types() ), $value['types'] ) );
	}
	if ( ! empty( $value['skip_sizes'] ) && is_array( $value['skip_sizes'] ) ) {
		$settings['skip_sizes'] = array_values( array_unique( array_filter( array_map( 'wpmt_sanitize_size_slug', $value['skip_sizes'] ) ) ) );
	}
	// Converting with no type chosen makes no sense: keep it off.
	if ( ! $settings['types'] ) {
		$settings['enabled'] = false;
	}
	return $settings;
}

/**
 * Watermark section: wpmt_settings['watermark']. Used by the Watermark tab's save handler and by import.
 * An imported image ID or text image that doesn't exist on this site leaves the watermark "not chosen"
 * until the Watermark tab is saved (wpmt_watermark_ready()).
 *
 * @param mixed $value Posted or imported value.
 * @return array
 */
function wpmt_sanitize_watermark_settings( $value ) {
	$value    = is_array( $value ) ? $value : array();
	$defaults = wpmt_watermark_defaults();
	$get      = function ( $key ) use ( $value, $defaults ) {
		return isset( $value[ $key ] ) && is_scalar( $value[ $key ] ) ? $value[ $key ] : $defaults[ $key ];
	};
	$range    = function ( $key, $min, $max ) use ( $get ) {
		return max( $min, min( $max, absint( $get( $key ) ) ) );
	};

	$image_id  = absint( $get( 'image_id' ) );
	$text_file = (string) $get( 'text_file' );
	$img_file  = (string) $get( 'image_file' );
	$settings  = array(
		'enabled'      => ! empty( $value['enabled'] ),
		'type'         => 'image' === $get( 'type' ) ? 'image' : 'text',
		'image_file'   => preg_match( '/^image-[a-f0-9]{12}\.png$/', $img_file ) ? $img_file : '',
		'image_id'     => $image_id && wp_attachment_is_image( $image_id ) ? $image_id : 0,
		'text'         => mb_substr( sanitize_text_field( (string) $get( 'text' ) ), 0, 100 ),
		'font'         => array_key_exists( (string) $get( 'font' ), wpmt_watermark_fonts() ) ? (string) $get( 'font' ) : 'sans',
		'bold'         => ! empty( $value['bold'] ),
		'color'        => sanitize_hex_color( (string) $get( 'color' ) ) ? sanitize_hex_color( (string) $get( 'color' ) ) : '#ffffff',
		'shadow'       => ! empty( $value['shadow'] ),
		'text_file'    => preg_match( '/^text-[a-f0-9]{12}\.png$/', $text_file ) ? $text_file : '',
		'position'     => array_key_exists( (string) $get( 'position' ), wpmt_watermark_positions() ) ? (string) $get( 'position' ) : 'bottom-right',
		'width'        => $range( 'width', 5, 100 ),
		'margin'       => $range( 'margin', 0, 25 ),
		'opacity'      => $range( 'opacity', 5, 100 ),
		'types'        => array(),
		'skip_sizes'   => array(),
		'original'     => ! empty( $value['original'] ),
		'min_width'    => $range( 'min_width', 0, 10000 ),
		'min_height'   => $range( 'min_height', 0, 10000 ),
		'skip_banners' => ! empty( $value['skip_banners'] ),
		// Missing (older export files) = the default (on); the form always sends 0 or 1.
		'warn_skipped' => ! empty( $get( 'warn_skipped' ) ),
		'keywords'     => implode( ', ', wpmt_watermark_keywords( mb_substr( sanitize_text_field( (string) $get( 'keywords' ) ), 0, 500 ) ) ),
	);

	if ( ! empty( $value['types'] ) && is_array( $value['types'] ) ) {
		$settings['types'] = array_values( array_intersect( array_keys( wpmt_watermark_types() ), $value['types'] ) );
	}
	if ( ! empty( $value['skip_sizes'] ) && is_array( $value['skip_sizes'] ) ) {
		$settings['skip_sizes'] = array_values( array_unique( array_filter( array_map( 'wpmt_sanitize_size_slug', $value['skip_sizes'] ) ) ) );
	}
	return $settings;
}

/**
 * SVG section: wpmt_settings['svg'] (includes/svg.php).
 *
 * @param mixed $value Posted or imported value.
 * @return array
 */
function wpmt_sanitize_svg_settings( $value ) {
	return array(
		'enabled' => is_array( $value ) && ! empty( $value['enabled'] ),
	);
}
