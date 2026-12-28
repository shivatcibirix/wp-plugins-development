<?php
/**
 * Watermark: clean versions of an image's files, with as few backup copies as possible (owner, 2026-12-25: "lean backup").
 *
 * The clean source of an image:
 * - big images: WordPress keeps the unscaled upload as 'original_image'. Normally it is not watermarked, so it is the
 *   clean source: no backup at all. With the setting 'original' (roadmap #40) it gets the watermark too: then ONE backup
 *   of the original is made right before ('source' with 'of' => the original's name), and it is the clean source.
 *   WordPress makes sizes from the original: while the original has a watermark, a size without one (made later by
 *   WordPress) is not trusted as clean and is made again from the backup.
 * - other images: ONE backup of the main file, made right before the main file gets the watermark the first time:
 *   uploads/wp-media-toolkit/backups-{random}/{year}/{month}/{file}, stored in the record as 'source'.
 * Sizes are never copied. A clean size is made again from the clean source with WordPress' image editor (same width,
 * height and crop, rotated like WordPress does), only when it is needed: when a watermarked file must be drawn again
 * (settings changed) or put back (watermark removed). A file that has no watermark yet is its own clean version.
 *
 * Records made before 0.28.0 have a backup per file ('files' => name => 'backup'). They keep working: such a backup is
 * used when present, and the next watermark run keeps only the main file's (as 'source') and deletes the others.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Everything needed to make clean files of one image.
 *
 * @param string $file     Main file (absolute path).
 * @param array  $metadata Attachment metadata.
 * @param array  $record   Watermark record (wpmt_watermark_get_record()).
 * @return array array( 'dir', 'main', 'metadata', 'record', 'backup' (clean copy of the main file or ''),
 *                      'original' (CLEAN unscaled original: the file, or its backup when the file has a watermark; or ''),
 *                      'original_file' (the unscaled original's path or ''), 'original_name' (its name or ''),
 *                      'original_marked' (the original file has a watermark), 'size_source' (file sizes are made from, or '') )
 */
function wpmt_watermark_clean_context( $file, $metadata, $record ) {
	$dir           = dirname( $file );
	$main          = wp_basename( $file );
	$original_file = '';
	if ( is_array( $metadata ) && ! empty( $metadata['original_image'] ) ) {
		$path = path_join( $dir, wp_basename( $metadata['original_image'] ) );
		if ( $path !== $file && file_exists( $path ) ) {
			$original_file = $path;
		}
	}
	$original_name = '' !== $original_file ? wp_basename( $original_file ) : '';
	$marked        = '' !== $original_name && isset( $record['files'][ $original_name ] );
	$ctx_probe     = array(
		'main'          => $main,
		'original_name' => $original_name,
	);
	$backup        = wpmt_watermark_source_backup( $record, $main );
	$original      = $original_file;
	if ( '' !== $original_name ) {
		// The backup is the original's clean copy, never the main file's (other dimensions).
		$original = '' !== $backup && wpmt_watermark_source_is_original( $record, $ctx_probe ) ? $backup : ( $marked ? '' : $original_file );
		$backup   = '';
	}

	// WordPress makes sizes from the original upload; otherwise from the clean main file.
	$size_source = '' !== $original ? $original : $backup;
	if ( '' === $size_source && ! isset( $record['files'][ $main ] ) ) {
		$size_source = $file;
	}
	return array(
		'dir'             => $dir,
		'main'            => $main,
		'metadata'        => is_array( $metadata ) ? $metadata : array(),
		'record'          => $record,
		'backup'          => $backup,
		'original'        => $original,
		'original_file'   => $original_file,
		'original_name'   => $original_name,
		'original_marked' => $marked,
		'size_source'     => $size_source,
	);
}

/**
 * Is the record's backup ('source') the clean copy of the unscaled original (not of the main file)?
 *
 * @param array $record Watermark record.
 * @param array $ctx    At least 'main' and 'original_name'.
 * @return bool
 */
function wpmt_watermark_source_is_original( $record, $ctx ) {
	if ( '' === $ctx['original_name'] || empty( $record['source']['backup'] ) ) {
		return false;
	}
	if ( isset( $record['source']['of'] ) ) {
		return $record['source']['of'] === $ctx['original_name'];
	}
	// Before 0.31.0 'of' was not stored: the backup was always of the main file, but big photos had none then.
	return wp_basename( $record['source']['backup'] ) === $ctx['original_name'] && $ctx['original_name'] !== $ctx['main'];
}

/**
 * The clean copy of the main file kept in the backup folder ('source', or a pre-0.28.0 per-file backup), if it exists.
 *
 * @param array  $record Watermark record.
 * @param string $main   Main file name.
 * @return string Absolute path, or ''.
 */
function wpmt_watermark_source_backup( $record, $main ) {
	foreach ( array( isset( $record['source']['backup'] ) ? $record['source']['backup'] : '', isset( $record['files'][ $main ]['backup'] ) ? $record['files'][ $main ]['backup'] : '' ) as $rel ) {
		$abs = '' !== $rel ? wpmt_watermark_backup_abs( $rel ) : '';
		if ( '' !== $abs && file_exists( $abs ) ) {
			return $abs;
		}
	}
	return '';
}

/**
 * Every backup file a record points to (absolute paths, existing or not).
 *
 * @param mixed $record Watermark record.
 * @return string[]
 */
function wpmt_watermark_record_backups( $record ) {
	$rels = array();
	if ( is_array( $record ) && ! empty( $record['source']['backup'] ) ) {
		$rels[] = $record['source']['backup'];
	}
	if ( is_array( $record ) && ! empty( $record['files'] ) && is_array( $record['files'] ) ) {
		foreach ( $record['files'] as $entry ) {
			if ( ! empty( $entry['backup'] ) ) {
				$rels[] = $entry['backup'];
			}
		}
	}
	return array_values( array_filter( array_unique( array_map( 'wpmt_watermark_backup_abs', $rels ) ) ) );
}

/**
 * A clean version of one file of the image, to draw on or to put back.
 *
 * @param array  $ctx  wpmt_watermark_clean_context().
 * @param string $name File name.
 * @param string $mime Mime type of the file.
 * @return array|WP_Error array( 'path' => string, 'temp' => bool (delete it after use) ).
 */
function wpmt_watermark_clean_copy( $ctx, $name, $mime ) {
	$path  = path_join( $ctx['dir'], $name );
	$entry = isset( $ctx['record']['files'][ $name ] ) ? $ctx['record']['files'][ $name ] : null;

	// No watermark yet: the file is clean itself. Except a size while the original has a watermark: WordPress may have
	// made it from the watermarked original, so it is made again from the original's clean copy.
	$distrust = ! empty( $ctx['original_marked'] ) && $name !== $ctx['main'] && $name !== $ctx['original_name'];
	if ( null === $entry && ! $distrust ) {
		return array(
			'path' => $path,
			'temp' => false,
		);
	}
	// The original itself: its backup.
	if ( '' !== $ctx['original_name'] && $name === $ctx['original_name'] ) {
		if ( '' !== $ctx['original'] && $ctx['original'] !== $path ) {
			return array(
				'path' => $ctx['original'],
				'temp' => false,
			);
		}
		return new WP_Error( 'wpmt_no_clean', __( 'The clean copy of the original image is missing. Use "Replace file" to upload the image again.', 'wp-media-toolkit' ) );
	}
	// A pre-0.28.0 backup of this very file.
	$old = ! empty( $entry['backup'] ) ? wpmt_watermark_backup_abs( $entry['backup'] ) : '';
	if ( '' !== $old && file_exists( $old ) ) {
		return array(
			'path' => $old,
			'temp' => false,
		);
	}

	if ( $name === $ctx['main'] ) {
		if ( '' !== $ctx['backup'] ) {
			return array(
				'path' => $ctx['backup'],
				'temp' => false,
			);
		}
		if ( '' !== $ctx['original'] ) {
			$width  = ! empty( $ctx['metadata']['width'] ) ? (int) $ctx['metadata']['width'] : 0;
			$height = ! empty( $ctx['metadata']['height'] ) ? (int) $ctx['metadata']['height'] : 0;
			return wpmt_watermark_remake( $ctx['original'], $width, $height, false, $mime, $ctx['dir'] );
		}
		return new WP_Error( 'wpmt_no_clean', __( 'The clean copy of this image is missing. Use "Replace file" to upload the image again.', 'wp-media-toolkit' ) );
	}

	if ( '' === $ctx['size_source'] ) {
		return new WP_Error( 'wpmt_no_clean', __( 'The clean copy of this image is missing. Use "Replace file" to upload the image again.', 'wp-media-toolkit' ) );
	}
	$width  = 0;
	$height = 0;
	$crop   = null;
	$sizes  = isset( $ctx['metadata']['sizes'] ) && is_array( $ctx['metadata']['sizes'] ) ? $ctx['metadata']['sizes'] : array();
	foreach ( $sizes as $slug => $size ) {
		if ( ! empty( $size['file'] ) && wp_basename( $size['file'] ) === $name ) {
			$width      = isset( $size['width'] ) ? (int) $size['width'] : 0;
			$height     = isset( $size['height'] ) ? (int) $size['height'] : 0;
			$registered = wp_get_registered_image_subsizes();
			$crop       = isset( $registered[ $slug ] ) ? $registered[ $slug ]['crop'] : null;
			break;
		}
	}
	if ( ( ! $width || ! $height ) && file_exists( $path ) ) {
		$info   = wp_getimagesize( $path );
		$width  = $info ? (int) $info[0] : 0;
		$height = $info ? (int) $info[1] : 0;
	}
	if ( ! $width || ! $height ) {
		/* translators: %s: file name. */
		return new WP_Error( 'wpmt_no_size', sprintf( __( 'The size of %s is unknown.', 'wp-media-toolkit' ), $name ) );
	}
	return wpmt_watermark_remake( $ctx['size_source'], $width, $height, $crop, $mime, $ctx['dir'] );
}

/**
 * Make a clean file of the given size from a clean source, like WordPress makes sizes (image editor, EXIF rotation,
 * WordPress' quality setting), as a temporary file next to the image.
 *
 * @param string     $source Clean source file.
 * @param int        $width  Width wanted.
 * @param int        $height Height wanted.
 * @param bool|array $crop   Crop like the registered size; null = crop only when the shape differs from the source.
 * @param string     $mime   Mime type to save.
 * @param string     $dir    Folder for the temporary file.
 * @return array|WP_Error array( 'path' => temporary file, 'temp' => true ).
 */
function wpmt_watermark_remake( $source, $width, $height, $crop, $mime, $dir ) {
	$editor = wp_get_image_editor( $source );
	if ( is_wp_error( $editor ) ) {
		return $editor;
	}
	$editor->maybe_exif_rotate();
	$size = $editor->get_size();
	if ( $width && $height && ( (int) $size['width'] !== $width || (int) $size['height'] !== $height ) ) {
		if ( null === $crop ) {
			$crop = ! empty( $size['height'] ) && abs( $size['width'] / $size['height'] - $width / $height ) > 0.01;
		}
		$resized = $editor->resize( $width, $height, $crop );
		if ( is_wp_error( $resized ) ) {
			return $resized;
		}
	}

	$ext  = function_exists( 'wp_get_default_extension_for_mime_type' ) ? wp_get_default_extension_for_mime_type( $mime ) : '';
	$temp = path_join( $dir, 'wpmt-clean-' . strtolower( wp_generate_password( 10, false ) ) . '.' . ( $ext ? $ext : 'jpg' ) );
	// Same type as the file it replaces, whatever the site's output format setting says.
	add_filter( 'image_editor_output_format', '__return_empty_array', 999 );
	$saved = $editor->save( $temp, $mime );
	remove_filter( 'image_editor_output_format', '__return_empty_array', 999 );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	if ( empty( $saved['path'] ) || ! file_exists( $saved['path'] ) ) {
		return new WP_Error( 'wpmt_remake', __( 'A clean copy could not be made.', 'wp-media-toolkit' ) );
	}
	return array(
		'path' => $saved['path'],
		'temp' => true,
	);
}

/**
 * Put a clean version over a file (only if the file still exists: sizes deleted since stay deleted).
 * A new modification time, so older WebP copies (made of the watermarked file) count as outdated.
 *
 * @param string $clean Clean file.
 * @param string $path  File to replace.
 * @return bool
 */
function wpmt_watermark_put_back( $clean, $path ) {
	if ( ! file_exists( $path ) || ! copy( $clean, $path ) ) {
		return false;
	}
	touch( $path );
	return true;
}
