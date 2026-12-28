<?php
/**
 * Watermark drawing with GD (owner's choice of image library, see includes/image-library.php).
 * WordPress' image editor API can't paste one image on another, so GD is used directly here.
 *
 * The watermark (a PNG with transparency, or any image) is scaled to a % of each file's width,
 * made see-through (opacity), placed (position + margin) and pasted. The result is written to a
 * temporary file first and then moved over the target, so a failure never leaves a broken image.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is GD available with what the watermark needs?
 *
 * @return bool
 */
function wpmt_watermark_gd_supported() {
	return function_exists( 'imagecreatetruecolor' ) && function_exists( 'imagecopyresampled' ) && function_exists( 'imagecreatefromstring' );
}

/**
 * Can GD read and write this image type on this server?
 *
 * @param string $mime Mime type.
 * @return bool
 */
function wpmt_watermark_gd_type_supported( $mime ) {
	if ( ! wpmt_watermark_gd_supported() ) {
		return false;
	}
	$flags = array(
		'image/jpeg' => array( IMG_JPG, 'imagejpeg' ),
		'image/png'  => array( IMG_PNG, 'imagepng' ),
		'image/webp' => array( defined( 'IMG_WEBP' ) ? IMG_WEBP : 0, 'imagewebp' ),
	);
	return isset( $flags[ $mime ] ) && $flags[ $mime ][0] && ( imagetypes() & $flags[ $mime ][0] ) && function_exists( $flags[ $mime ][1] );
}

/**
 * Would loading this image run PHP out of memory? (Running out stops the whole request, e.g. an upload, so check first.)
 * GD needs about 5 bytes per pixel, plus the file itself and room for the copy that is saved.
 *
 * @param string $path Image file.
 * @return string Why it can't be done, or '' when it fits.
 */
function wpmt_watermark_gd_memory_problem( $path ) {
	$limit = wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) );
	$info  = $limit > 0 ? wp_getimagesize( $path ) : false;
	if ( ! $info ) {
		return ''; // No limit, or not readable here (the loader reports that).
	}
	$need = (int) ( $info[0] * $info[1] * 5 * 1.5 ) + (int) filesize( $path ) * 2;
	if ( memory_get_usage( true ) + $need <= $limit ) {
		return '';
	}
	return sprintf(
		/* translators: 1: width × height in px, 2: memory needed, e.g. "180 MB", 3: PHP memory limit, e.g. "256 MB". */
		__( 'This %1$s px image needs about %2$s of memory; the server allows %3$s. Ask your hosting provider to raise the PHP memory limit.', 'wp-media-toolkit' ),
		$info[0] . ' × ' . $info[1],
		size_format( $need ),
		size_format( $limit )
	);
}

/**
 * Draw the watermark on a clean copy and save the result as the target file.
 *
 * @param string $source Clean image to draw on (the backup).
 * @param string $target File to write (the image file the site uses).
 * @param string $mime   Mime type of both.
 * @param string $mark   Path of the watermark picture.
 * @return true|false|WP_Error True when written; false when skipped (the file is too small for a watermark).
 */
function wpmt_watermark_gd_stamp( $source, $target, $mime, $mark ) {
	if ( ! wpmt_watermark_gd_type_supported( $mime ) ) {
		return new WP_Error( 'wpmt_type', __( 'This server\'s GD library can\'t edit this image type.', 'wp-media-toolkit' ) );
	}

	$memory = wpmt_watermark_gd_memory_problem( $source );
	if ( '' !== $memory ) {
		return new WP_Error( 'wpmt_memory', $memory );
	}
	$image = wpmt_watermark_gd_load( $source );
	$logo  = wpmt_watermark_gd_mark( $mark );
	if ( ! $image || ! $logo ) {
		return new WP_Error( 'wpmt_load', __( 'The image or the watermark could not be read.', 'wp-media-toolkit' ) );
	}

	$settings = wpmt_watermark_settings();
	$width    = imagesx( $image );
	$height   = imagesy( $image );
	$place    = wpmt_watermark_gd_place( $width, $height, imagesx( $logo ), imagesy( $logo ), $settings );
	if ( ! $place ) {
		return false;
	}

	$scaled = wpmt_watermark_gd_scale( $logo, $place['w'], $place['h'], $settings['opacity'] );
	if ( ! imageistruecolor( $image ) ) {
		imagepalettetotruecolor( $image );
	}
	imagealphablending( $image, true );
	imagecopy( $image, $scaled, $place['x'], $place['y'], 0, 0, $place['w'], $place['h'] );

	$saved = wpmt_watermark_gd_save( $image, $target, $mime );
	unset( $image, $scaled );

	return $saved ? true : new WP_Error( 'wpmt_save', __( 'The image could not be saved (check file permissions).', 'wp-media-toolkit' ) );
}

/**
 * Size and position of the watermark on an image, or null when the image is too small for one.
 *
 * @param int   $width       Image width.
 * @param int   $height      Image height.
 * @param int   $mark_width  Watermark width.
 * @param int   $mark_height Watermark height.
 * @param array $settings    Watermark settings ('width', 'margin', 'position').
 * @return array|null array( 'x', 'y', 'w', 'h' )
 */
function wpmt_watermark_gd_place( $width, $height, $mark_width, $mark_height, $settings ) {
	if ( $mark_width < 1 || $mark_height < 1 ) {
		return null;
	}
	$w = (int) round( $width * max( 5, min( 100, $settings['width'] ) ) / 100 );
	$h = (int) round( $mark_height * $w / $mark_width );

	// Never taller than 90% of the image (a tall watermark on a wide banner, for example).
	if ( $h > $height * 0.9 ) {
		$h = (int) floor( $height * 0.9 );
		$w = (int) round( $mark_width * $h / $mark_height );
	}
	if ( $w < 16 || $h < 6 ) {
		return null;
	}

	$margin = (int) round( $width * max( 0, min( 25, $settings['margin'] ) ) / 100 );
	$parts  = explode( '-', $settings['position'] . ( false === strpos( $settings['position'], '-' ) ? '-center' : '' ) );
	$row    = $parts[0];
	$column = $parts[1];

	$x = (int) round( ( $width - $w ) / 2 );
	if ( 'left' === $column ) {
		$x = $margin;
	} elseif ( 'right' === $column ) {
		$x = $width - $w - $margin;
	}
	$y = (int) round( ( $height - $h ) / 2 );
	if ( 'top' === $row ) {
		$y = $margin;
	} elseif ( 'bottom' === $row ) {
		$y = $height - $h - $margin;
	}

	return array(
		'x' => max( 0, $x ),
		'y' => max( 0, $y ),
		'w' => $w,
		'h' => $h,
	);
}

/**
 * Scale the watermark and apply the opacity, keeping its transparency.
 *
 * @param resource|GdImage $logo    Watermark.
 * @param int              $w       New width.
 * @param int              $h       New height.
 * @param int              $opacity 5-100.
 * @return resource|GdImage
 */
function wpmt_watermark_gd_scale( $logo, $w, $h, $opacity ) {
	$scaled = imagecreatetruecolor( $w, $h );
	imagealphablending( $scaled, false );
	imagesavealpha( $scaled, true );
	imagefill( $scaled, 0, 0, imagecolorallocatealpha( $scaled, 0, 0, 0, 127 ) );
	imagecopyresampled( $scaled, $logo, 0, 0, 0, 0, $w, $h, imagesx( $logo ), imagesy( $logo ) );

	$opacity = max( 5, min( 100, (int) $opacity ) ) / 100;
	if ( $opacity < 1 ) {
		// GD alpha: 0 = solid, 127 = invisible. Each pixel keeps its own transparency, times the opacity.
		for ( $x = 0; $x < $w; $x++ ) {
			for ( $y = 0; $y < $h; $y++ ) {
				$color = imagecolorat( $scaled, $x, $y );
				$alpha = ( $color >> 24 ) & 0x7F;
				if ( 127 === $alpha ) {
					continue;
				}
				$alpha = 127 - (int) round( ( 127 - $alpha ) * $opacity );
				imagesetpixel( $scaled, $x, $y, ( $alpha << 24 ) | ( $color & 0xFFFFFF ) );
			}
		}
	}
	return $scaled;
}

/**
 * Open an image file with GD.
 *
 * @param string $path File path.
 * @return resource|GdImage|false
 */
function wpmt_watermark_gd_load( $path ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
	$data = file_exists( $path ) ? file_get_contents( $path ) : false;
	return $data ? @imagecreatefromstring( $data ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Broken files return false.
}

/**
 * The watermark picture, opened once per request.
 *
 * @param string $path File path.
 * @return resource|GdImage|false
 */
function wpmt_watermark_gd_mark( $path ) {
	static $cache = array();
	if ( ! isset( $cache[ $path ] ) ) {
		$cache[ $path ] = wpmt_watermark_gd_load( $path );
		if ( $cache[ $path ] && ! imageistruecolor( $cache[ $path ] ) ) {
			imagepalettetotruecolor( $cache[ $path ] );
		}
		if ( $cache[ $path ] ) {
			imagesavealpha( $cache[ $path ], true );
		}
	}
	return $cache[ $path ];
}

/**
 * Save with the same quality WordPress uses (Upload Rules), via a temporary file.
 *
 * @param resource|GdImage $image  Image.
 * @param string           $target File path.
 * @param string           $mime   Mime type.
 * @return bool
 */
function wpmt_watermark_gd_save( $image, $target, $mime ) {
	$temp = $target . '.wpmt-tmp';
	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filters.
	if ( 'image/png' === $mime ) {
		imagesavealpha( $image, true );
		$ok = imagepng( $image, $temp );
	} elseif ( 'image/webp' === $mime ) {
		imagesavealpha( $image, true );
		$ok = imagewebp( $image, $temp, wpmt_watermark_quality( (int) apply_filters( 'wp_editor_set_quality', 86, 'image/webp' ), 86 ) );
	} else {
		$quality = (int) apply_filters( 'wp_editor_set_quality', 82, 'image/jpeg' );
		$ok      = imagejpeg( $image, $temp, wpmt_watermark_quality( (int) apply_filters( 'jpeg_quality', $quality, 'image_resize' ), 82 ) );
	}
	// phpcs:enable

	if ( ! $ok || ! file_exists( $temp ) || ! @rename( $temp, $target ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename -- Checked below.
		if ( file_exists( $temp ) ) {
			wp_delete_file( $temp );
		}
		return false;
	}
	return true;
}

/**
 * A quality value between 1 and 100, or the default.
 *
 * @param int $quality Quality.
 * @param int $default Fallback.
 * @return int
 */
function wpmt_watermark_quality( $quality, $default ) {
	return ( $quality < 1 || $quality > 100 ) ? $default : $quality;
}
