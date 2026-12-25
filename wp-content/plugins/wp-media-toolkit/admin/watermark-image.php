<?php
/**
 * Watermark picture files (owner's request, 2026-12-25): the watermark image is NOT a Media Library item.
 * Like the text watermark, it is saved in uploads/wp-media-toolkit/watermark/ (wpmt_watermark_dir( 'watermark' )):
 *   text-{12 hex}.png   the text drawn by the browser;
 *   image-{12 hex}.png  the uploaded image (logo).
 *
 * The browser reads the chosen file and sends it as a PNG data URL (admin/js/watermark.js), already made smaller
 * than 2000 px. The server checks it and re-encodes it with GD: only the pixels are kept, nothing else in the file.
 *
 * Old setups (before 0.19.0) used a Media Library image: wpmt_watermark_migrate_image() copies it here once.
 * The Media Library item itself is never deleted (the owner may use it elsewhere); the Watermark tab says it is no longer used.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_init', 'wpmt_watermark_migrate_image' );

/** Longest side of an uploaded watermark image, in px. */
define( 'WPMT_WATERMARK_IMAGE_MAX', 2000 );

/**
 * Public address of a file in the watermark folder.
 *
 * @param string $name File name.
 * @return string
 */
function wpmt_watermark_file_url( $name ) {
	$uploads = wp_upload_dir( null, false );
	return trailingslashit( $uploads['baseurl'] ) . 'wp-media-toolkit/watermark/' . rawurlencode( wp_basename( $name ) );
}

/**
 * Check a PNG data URL sent by the browser and save it (re-encoded) in the watermark folder.
 *
 * @param string $data_url 'data:image/png;base64,...'.
 * @param string $prefix   'text' or 'image'.
 * @param int    $max_w    Largest width accepted.
 * @param int    $max_h    Largest height accepted.
 * @return string File name, or '' on failure.
 */
function wpmt_watermark_save_data_url( $data_url, $prefix, $max_w, $max_h ) {
	if ( strlen( $data_url ) > 6 * MB_IN_BYTES || ! preg_match( '#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $data_url, $match ) ) {
		return '';
	}
	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decoding the posted image.
	$binary = base64_decode( $match[1], true );
	$info   = $binary ? @getimagesizefromstring( $binary ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid data returns false.
	if ( ! $info || IMAGETYPE_PNG !== $info[2] || $info[0] > $max_w || $info[1] > $max_h ) {
		return '';
	}
	return wpmt_watermark_store_png( $binary, $prefix );
}

/**
 * Re-encode image data (PNG, JPEG, WebP...) as a PNG with transparency, made smaller than
 * WPMT_WATERMARK_IMAGE_MAX when needed, and save it in the watermark folder.
 *
 * @param string $binary Image data.
 * @param string $prefix 'text' or 'image'.
 * @return string File name, or '' on failure.
 */
function wpmt_watermark_store_png( $binary, $prefix ) {
	if ( ! wpmt_watermark_gd_supported() || ! in_array( $prefix, array( 'text', 'image' ), true ) ) {
		return '';
	}
	$image = @imagecreatefromstring( $binary ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid data returns false.
	$dir   = wpmt_watermark_dir( 'watermark' );
	if ( ! $image || ! wp_mkdir_p( $dir ) ) {
		return '';
	}

	$width  = imagesx( $image );
	$height = imagesy( $image );
	$max    = 'image' === $prefix ? WPMT_WATERMARK_IMAGE_MAX : 6000;
	if ( max( $width, $height ) > $max ) {
		$scale  = $max / max( $width, $height );
		$small  = imagecreatetruecolor( max( 1, (int) round( $width * $scale ) ), max( 1, (int) round( $height * $scale ) ) );
		imagealphablending( $small, false );
		imagesavealpha( $small, true );
		imagefill( $small, 0, 0, imagecolorallocatealpha( $small, 0, 0, 0, 127 ) );
		imagecopyresampled( $small, $image, 0, 0, 0, 0, imagesx( $small ), imagesy( $small ), $width, $height );
		imagedestroy( $image );
		$image = $small;
	}

	$name = $prefix . '-' . substr( md5( $binary ), 0, 12 ) . '.png';
	imagesavealpha( $image, true );
	$ok = imagepng( $image, $dir . '/' . $name );
	imagedestroy( $image );
	return $ok ? $name : '';
}

/**
 * Once, for setups from before 0.19.0: copy the Media Library watermark image into the watermark folder.
 * 'image_id' stays until the next save, so the Watermark tab can point at the old item.
 */
function wpmt_watermark_migrate_image() {
	$settings = wpmt_watermark_settings();
	if ( $settings['image_file'] || ! $settings['image_id'] || get_transient( 'wpmt_wm_migrate_failed' ) ) {
		return;
	}
	$source = wpmt_watermark_legacy_image_file();
	$binary = $source ? file_get_contents( $source ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file in uploads.
	$name   = $binary ? wpmt_watermark_store_png( $binary, 'image' ) : '';
	if ( '' === $name ) {
		set_transient( 'wpmt_wm_migrate_failed', 1, DAY_IN_SECONDS );
		return;
	}
	$settings['image_file'] = $name;
	wpmt_update_setting( 'watermark', $settings );
}
