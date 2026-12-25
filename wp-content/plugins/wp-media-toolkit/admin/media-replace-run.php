<?php
/**
 * Replace an image file (roadmap #35): the work itself. Screen, buttons and form handler: admin/media-replace.php.
 *
 * Owner's decisions (2026-12-25): same file type only; old size files are kept on disk.
 *
 * Steps (wpmt_replace_attachment()):
 * 1. Checks: the new file is a real image of the same type, and passes the General Settings checks (through
 *    WordPress' 'wp_handle_upload_prefilter', like any upload).
 * 2. The image's watermark record and WebP copies are removed (they belong to the old picture). After success, the
 *    watermark backups and WordPress' image editor history (_wp_attachment_backup_sizes) are deleted too
 *    (its "Restore original" would bring the old picture back).
 * 3. The new file takes the place of the uploaded original (same name and address): 'original_image' for big images
 *    ("-scaled"), else the main file. The old one is kept aside until the end.
 * 4. wp_generate_attachment_metadata(), as on upload: sizes, "-scaled" copy, and this plugin's upload steps (turned-off
 *    sizes, photo data, watermark on upload, WebP on upload).
 * 5. Watermark / WebP again if the image had them before (even when "on upload" is off).
 * 6. The main address must keep working: if the old main file was e.g. "photo-scaled.jpg" and the new image needs no
 *    "-scaled" copy, the new main file is also copied there.
 * Old files with other names (sizes whose dimensions changed) stay on disk, so posts using them don't break; they show
 * the old picture. They are listed in post meta '_wpmt_replaced_files' (relative to uploads) for roadmap #42
 * (delete them with the image). If step 4 fails, the old file and metadata are put back.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/** Post meta: files of earlier versions kept on disk (paths relative to the uploads folder). */
define( 'WPMT_REPLACED_FILES_META', '_wpmt_replaced_files' );

/**
 * Can this image be replaced here? (Raster images, not SVG or library icons.)
 *
 * @param int $attachment_id Attachment ID.
 * @return bool
 */
function wpmt_replace_supported( $attachment_id ) {
	$mime = (string) get_post_mime_type( $attachment_id );
	return wp_attachment_is_image( $attachment_id ) && 'image/svg+xml' !== $mime && ! wpmt_icons_is_icon( $attachment_id )
		&& current_user_can( wpmt_capability() ) && current_user_can( 'edit_post', $attachment_id );
}

/**
 * The file that is replaced: the uploaded original (for big images), else the main file.
 *
 * @param int $attachment_id Attachment ID.
 * @return string Absolute path, or ''.
 */
function wpmt_replace_target_file( $attachment_id ) {
	$file = (string) get_attached_file( $attachment_id );
	if ( '' === $file ) {
		return '';
	}
	$meta = wp_get_attachment_metadata( $attachment_id );
	if ( is_array( $meta ) && ! empty( $meta['original_image'] ) ) {
		return path_join( dirname( $file ), wp_basename( $meta['original_image'] ) );
	}
	return $file;
}

/**
 * Every file of the image on disk, relative to uploads: main, original, sizes.
 *
 * @param int        $attachment_id Attachment ID.
 * @param array|null $meta          Metadata (null = read it).
 * @return string[]
 */
function wpmt_replace_known_files( $attachment_id, $meta = null ) {
	$file = (string) get_attached_file( $attachment_id );
	$meta = null === $meta ? wp_get_attachment_metadata( $attachment_id ) : $meta;
	if ( '' === $file ) {
		return array();
	}
	$dir   = dirname( $file );
	$names = array( wp_basename( $file ) );
	if ( is_array( $meta ) && ! empty( $meta['original_image'] ) ) {
		$names[] = wp_basename( $meta['original_image'] );
	}
	if ( is_array( $meta ) && ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
		foreach ( $meta['sizes'] as $size ) {
			if ( ! empty( $size['file'] ) ) {
				$names[] = wp_basename( $size['file'] );
			}
		}
	}
	$uploads = wp_upload_dir( null, false );
	$base    = trailingslashit( wp_normalize_path( $uploads['basedir'] ) );
	$result  = array();
	foreach ( array_unique( $names ) as $name ) {
		$path = wp_normalize_path( path_join( $dir, $name ) );
		if ( 0 === strpos( $path, $base ) ) {
			$result[] = substr( $path, strlen( $base ) );
		}
	}
	return $result;
}

/**
 * Replace the image's file with an uploaded one.
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $upload        One entry of $_FILES: name, type, tmp_name, size, error.
 * @return array array( 'status' => 'done' | 'error', 'message' => text, 'kept' => int files of the old version kept )
 */
function wpmt_replace_attachment( $attachment_id, $upload ) {
	$fail = function ( $message ) {
		return array(
			'status'  => 'error',
			'message' => $message,
			'kept'    => 0,
		);
	};

	if ( ! wpmt_replace_supported( $attachment_id ) ) {
		return $fail( __( 'This file can\'t be replaced here.', 'wp-media-toolkit' ) );
	}
	if ( empty( $upload['tmp_name'] ) || ! empty( $upload['error'] ) || ! is_uploaded_file( $upload['tmp_name'] ) ) {
		return $fail( __( 'No file was uploaded, or it is larger than this server accepts.', 'wp-media-toolkit' ) );
	}

	// 1. Same type, a real image, and the General Settings checks (any plugin's upload checks too).
	$old_mime = (string) get_post_mime_type( $attachment_id );
	$check    = wp_check_filetype_and_ext( $upload['tmp_name'], sanitize_file_name( (string) $upload['name'] ) );
	$real     = $check['type'] ? $check['type'] : ( function_exists( 'wp_get_image_mime' ) ? wp_get_image_mime( $upload['tmp_name'] ) : '' );
	if ( $real !== $old_mime || ! @getimagesize( $upload['tmp_name'] ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Not an image = false.
		$types = wp_get_mime_types();
		$label = strtoupper( (string) array_search( $old_mime, $types, true ) );
		/* translators: %s: file type, e.g. "JPG|JPEG|JPE". */
		return $fail( sprintf( __( 'Please choose an image of the same type as the current one (%s).', 'wp-media-toolkit' ), str_replace( '|', ', ', $label ) ) );
	}
	$upload['type'] = $old_mime;
	$upload         = apply_filters( 'wp_handle_upload_prefilter', $upload ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter.
	if ( ! empty( $upload['error'] ) ) {
		return $fail( is_string( $upload['error'] ) ? $upload['error'] : __( 'The file was refused.', 'wp-media-toolkit' ) );
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_raise_memory_limit( 'image' );

	$old_file  = (string) get_attached_file( $attachment_id );
	$old_meta  = wp_get_attachment_metadata( $attachment_id );
	$old_files = wpmt_replace_known_files( $attachment_id, $old_meta );
	$target    = wpmt_replace_target_file( $attachment_id );
	$had_wm    = wpmt_watermark_is_applied( $attachment_id );
	$had_webp  = '' !== (string) get_post_meta( $attachment_id, WPMT_WEBP_FLAG, true );
	if ( '' === $target || ! wp_is_writable( dirname( $target ) ) ) {
		return $fail( __( 'The image folder can\'t be written to (check the file permissions).', 'wp-media-toolkit' ) );
	}

	// 3. The new file in place of the original; the old one kept aside until the end.
	$aside = $target . '.wpmt-old';
	if ( file_exists( $target ) && ! @rename( $target, $aside ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename -- Failure is handled.
		return $fail( __( 'The current file could not be moved (check the file permissions).', 'wp-media-toolkit' ) );
	}
	if ( ! @move_uploaded_file( $upload['tmp_name'], $target ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Failure is handled.
		@rename( $aside, $target ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename -- Putting it back.
		return $fail( __( 'The new file could not be saved (check the file permissions).', 'wp-media-toolkit' ) );
	}
	$stat = stat( dirname( $target ) );
	chmod( $target, $stat ? ( $stat['mode'] & 0000666 ) : 0644 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Same permissions as WordPress gives uploads.

	// 2. The watermark record belongs to the old picture: without it, a watermark added during step 4 starts from the
	// new file (not from the old backups). Its backup files are deleted only once the new file is in (kept for a roll-back).
	$wm_record = get_post_meta( $attachment_id, WPMT_WATERMARK_META, true );
	$wm_flag   = get_post_meta( $attachment_id, WPMT_WATERMARK_FLAG, true );
	delete_post_meta( $attachment_id, WPMT_WATERMARK_META );
	delete_post_meta( $attachment_id, WPMT_WATERMARK_FLAG );
	wpmt_webp_delete_attachment( $attachment_id );

	// 4. Like a new upload.
	update_attached_file( $attachment_id, $target );
	$meta = wp_generate_attachment_metadata( $attachment_id, $target );
	if ( ! is_array( $meta ) || empty( $meta['width'] ) ) {
		// Put everything back as it was.
		wp_delete_file( $target );
		@rename( $aside, $target ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename -- Putting it back.
		update_attached_file( $attachment_id, $old_file );
		wp_update_attachment_metadata( $attachment_id, $old_meta );
		if ( $wm_record ) {
			update_post_meta( $attachment_id, WPMT_WATERMARK_META, $wm_record );
			update_post_meta( $attachment_id, WPMT_WATERMARK_FLAG, $wm_flag );
		}
		if ( $had_webp && wpmt_webp_server_supported() ) {
			wpmt_webp_convert_attachment( $attachment_id, null, true );
		}
		return $fail( __( 'WordPress could not process the new image. The old file was put back; use "Regenerate sizes" if some sizes look wrong.', 'wp-media-toolkit' ) );
	}
	wp_update_attachment_metadata( $attachment_id, $meta );
	wp_delete_file( $aside );

	// The old picture's watermark backups and WordPress' image editor history ("Restore original" would bring it back).
	if ( is_array( $wm_record ) && ! empty( $wm_record['files'] ) && is_array( $wm_record['files'] ) ) {
		foreach ( $wm_record['files'] as $entry ) {
			$backup = empty( $entry['backup'] ) ? '' : wpmt_watermark_backup_abs( $entry['backup'] );
			if ( $backup && file_exists( $backup ) ) {
				wp_delete_file( $backup );
			}
		}
	}
	delete_post_meta( $attachment_id, '_wp_attachment_backup_sizes' );

	// 5. Watermark and WebP as before, even when they are not added on upload.
	if ( $had_wm && ! wpmt_watermark_is_applied( $attachment_id ) && wpmt_watermark_ready() && '' === wpmt_watermark_skip_reason( $attachment_id ) ) {
		wpmt_watermark_apply( $attachment_id );
	}
	if ( $had_webp && '' === (string) get_post_meta( $attachment_id, WPMT_WEBP_FLAG, true ) && wpmt_webp_server_supported() ) {
		wpmt_webp_convert_attachment( $attachment_id, null, true );
	}

	// 6. The old main address keeps showing the new picture (e.g. old "photo-scaled.jpg", new image needs no "-scaled").
	$new_file  = (string) get_attached_file( $attachment_id );
	$new_files = wpmt_replace_known_files( $attachment_id );
	$uploads   = wp_upload_dir( null, false );
	$old_rel   = ltrim( str_replace( wp_normalize_path( $uploads['basedir'] ), '', wp_normalize_path( $old_file ) ), '/' );
	if ( '' !== $old_file && $old_file !== $new_file && ! in_array( $old_rel, $new_files, true ) ) {
		copy( $new_file, $old_file );
	}

	// Old files that are no longer part of the image: kept, and remembered.
	$kept = array_values( array_diff( $old_files, $new_files ) );
	if ( $kept ) {
		$list = get_post_meta( $attachment_id, WPMT_REPLACED_FILES_META, true );
		$list = array_values( array_unique( array_merge( is_array( $list ) ? $list : array(), $kept ) ) );
		update_post_meta( $attachment_id, WPMT_REPLACED_FILES_META, $list );
	}

	// "Last changed" date of the image (shown in the Media Library).
	wp_update_post(
		array(
			'ID'                => $attachment_id,
			'post_modified'     => current_time( 'mysql' ),
			'post_modified_gmt' => current_time( 'mysql', true ),
		)
	);

	/**
	 * Fires after an image's file was replaced.
	 *
	 * @param int      $attachment_id Attachment ID.
	 * @param string[] $kept          Files of the old version kept on disk (relative to uploads).
	 */
	do_action( 'wpmt_file_replaced', $attachment_id, $kept );

	return array(
		'status'  => 'done',
		'message' => __( 'File replaced.', 'wp-media-toolkit' ),
		'kept'    => count( $kept ),
	);
}
