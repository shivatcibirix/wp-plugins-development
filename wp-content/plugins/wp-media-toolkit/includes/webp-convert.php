<?php
/**
 * WebP conversion: create the WebP copies of one image (main file and every size) and record them.
 * Called on upload by includes/webp.php, and in bulk by the 'webp' batch job (WebP > Convert existing images, #14).
 * File names and post meta format: header of includes/webp.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'wpmt_batch_jobs', 'wpmt_webp_register_job' );

/**
 * Register "webp" with the batch engine (admin/batch.php). Only the types chosen on the WebP tab are listed.
 *
 * @param array $jobs Job slug => definition.
 * @return array
 */
function wpmt_webp_register_job( $jobs ) {
	$jobs['webp'] = array(
		'callback'   => 'wpmt_webp_batch_convert',
		'options'    => 'wpmt_webp_sanitize_batch_options',
		'mime_types' => wpmt_webp_settings()['types'],
	);
	return $jobs;
}

/**
 * Options posted from the Convert existing images form.
 *
 * @param array $options Raw options.
 * @return array array( 'mode' => 'missing' | 'all' )
 */
function wpmt_webp_sanitize_batch_options( $options ) {
	$mode = isset( $options['mode'] ) ? sanitize_key( $options['mode'] ) : '';
	return array(
		'mode' => 'all' === $mode ? 'all' : 'missing',
	);
}

/**
 * Batch callback: convert one image. 'all' converts every file again (e.g. after changing the quality).
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $options       See wpmt_webp_sanitize_batch_options().
 * @return array See wpmt_webp_convert_attachment().
 */
function wpmt_webp_batch_convert( $attachment_id, $options ) {
	$options = wpmt_webp_sanitize_batch_options( $options );
	return wpmt_webp_convert_attachment( $attachment_id, null, 'all' === $options['mode'] );
}

/**
 * Create the missing or outdated WebP copies of one image.
 *
 * A file is converted when it has no copy yet, or when it changed after its copy was made
 * (e.g. the size was created again), or always with $force. Copies of files that no longer exist are deleted.
 *
 * @param int        $attachment_id Attachment ID.
 * @param array|null $metadata      Attachment metadata (null = read it).
 * @param bool       $force         Convert every file again, even if its copy is up to date.
 * @return array array( 'status' => 'done' | 'skipped' | 'error', 'message' => '' ), like batch jobs.
 */
function wpmt_webp_convert_attachment( $attachment_id, $metadata = null, $force = false ) {
	$settings = wpmt_webp_settings();

	if ( ! in_array( get_post_mime_type( $attachment_id ), $settings['types'], true ) ) {
		return wpmt_webp_result( 'skipped' );
	}
	if ( ! wpmt_webp_server_supported() ) {
		return wpmt_webp_result( 'error', __( 'This server can\'t create WebP images.', 'wp-media-toolkit' ) );
	}

	$file = get_attached_file( $attachment_id );
	if ( ! $file || ! file_exists( $file ) ) {
		return wpmt_webp_result( 'error', __( 'The image file is missing on the server.', 'wp-media-toolkit' ) );
	}

	$metadata = null === $metadata ? wp_get_attachment_metadata( $attachment_id ) : $metadata;
	$dir      = dirname( $file );
	$record   = get_post_meta( $attachment_id, WPMT_WEBP_META, true );
	$record   = is_array( $record ) && isset( $record['files'] ) && is_array( $record['files'] ) ? $record : array( 'files' => array() );
	$quality  = wpmt_webp_quality();
	$created  = 0;
	$errors   = array();

	foreach ( wpmt_webp_source_files( $file, $metadata ) as $name ) {
		$source = path_join( $dir, $name );
		$entry  = isset( $record['files'][ $name ] ) ? $record['files'][ $name ] : null;

		// Up to date: converted after the source file last changed.
		if ( ! $force && $entry && ! empty( $entry['time'] ) && filemtime( $source ) <= (int) $entry['time'] ) {
			continue;
		}

		$result = wpmt_webp_convert_file( $source, $quality );
		if ( is_wp_error( $result ) ) {
			/* translators: 1: file name, 2: error message. */
			$errors[] = sprintf( __( '%1$s: %2$s', 'wp-media-toolkit' ), $name, $result->get_error_message() );
			continue;
		}

		$record['files'][ $name ] = $result;
		$created++;
	}

	$record = wpmt_webp_forget_missing( $record, $dir );
	wpmt_webp_save_record( $attachment_id, $record );

	if ( $errors ) {
		return wpmt_webp_result( 'error', implode( ' ', $errors ) );
	}
	return wpmt_webp_result( $created ? 'done' : 'skipped' );
}

/**
 * File names (in the image's folder) to convert: the main file and every size of a convertible type,
 * except the sizes unticked on the WebP tab ('skip_sizes'; 'full' = the main file).
 *
 * @param string $file     Path of the main file.
 * @param array  $metadata Attachment metadata.
 * @return string[]
 */
function wpmt_webp_source_files( $file, $metadata ) {
	$settings = wpmt_webp_settings();
	$types    = $settings['types'];
	$skip     = $settings['skip_sizes'];
	$dir      = dirname( $file );
	$names    = in_array( 'full', $skip, true ) ? array() : array( wp_basename( $file ) );

	if ( is_array( $metadata ) && ! empty( $metadata['sizes'] ) && is_array( $metadata['sizes'] ) ) {
		foreach ( $metadata['sizes'] as $slug => $size ) {
			if ( empty( $size['file'] ) || in_array( (string) $slug, $skip, true ) ) {
				continue;
			}
			if ( ! empty( $size['mime-type'] ) && ! in_array( $size['mime-type'], $types, true ) ) {
				continue;
			}
			$names[] = wp_basename( $size['file'] );
		}
	}

	// Sizes with the same dimensions share one file: converted if any of them is ticked.
	$names = array_unique( $names );

	return array_values(
		array_filter(
			$names,
			function ( $name ) use ( $dir ) {
				return file_exists( path_join( $dir, $name ) );
			}
		)
	);
}

/**
 * Convert one file to "{file}.webp". The copy is removed again if it isn't smaller.
 *
 * @param string $source  Path of the JPEG/PNG file.
 * @param int    $quality 1-100.
 * @return array|WP_Error Entry for the '_wpmt_webp' record (see includes/webp.php).
 */
function wpmt_webp_convert_file( $source, $quality ) {
	$target = $source . '.webp';
	// Ask for an editor that can also write WebP: GD comes first (includes/image-library.php), but if this
	// server's GD has no WebP support, WordPress then picks Imagick instead of failing.
	$editor = wp_get_image_editor( $source, array( 'output_mime_type' => 'image/webp' ) );
	if ( is_wp_error( $editor ) ) {
		return $editor;
	}

	$editor->set_quality( $quality );
	$saved = $editor->save( $target, 'image/webp' );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	clearstatcache();
	$source_bytes = (int) filesize( $source );
	$webp_bytes   = file_exists( $target ) ? (int) filesize( $target ) : 0;
	$keep         = $webp_bytes > 0 && $webp_bytes < $source_bytes;

	if ( ! $keep && file_exists( $target ) ) {
		wp_delete_file( $target );
	}

	return array(
		'webp'         => $keep ? wp_basename( $target ) : '',
		'source_bytes' => $source_bytes,
		'webp_bytes'   => $webp_bytes,
		'time'         => time(),
	);
}

/**
 * Drop entries whose source file no longer exists, and delete their WebP copies.
 *
 * @param array  $record '_wpmt_webp' record.
 * @param string $dir    Folder of the image.
 * @return array
 */
function wpmt_webp_forget_missing( $record, $dir ) {
	foreach ( $record['files'] as $name => $entry ) {
		if ( file_exists( path_join( $dir, $name ) ) ) {
			continue;
		}
		if ( ! empty( $entry['webp'] ) ) {
			wp_delete_file_from_directory( path_join( $dir, $entry['webp'] ), $dir );
		}
		unset( $record['files'][ $name ] );
	}
	return $record;
}

/**
 * Save the record and the flag meta (bytes saved; removed when the image has no WebP copy).
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $record        '_wpmt_webp' record.
 */
function wpmt_webp_save_record( $attachment_id, $record ) {
	$saved  = 0;
	$copies = 0;
	foreach ( $record['files'] as $entry ) {
		if ( ! empty( $entry['webp'] ) ) {
			$copies++;
			$saved += max( 0, (int) $entry['source_bytes'] - (int) $entry['webp_bytes'] );
		}
	}

	if ( $record['files'] ) {
		update_post_meta( $attachment_id, WPMT_WEBP_META, $record );
	} else {
		delete_post_meta( $attachment_id, WPMT_WEBP_META );
	}

	if ( $copies ) {
		update_post_meta( $attachment_id, WPMT_WEBP_FLAG, $saved );
	} else {
		delete_post_meta( $attachment_id, WPMT_WEBP_FLAG );
	}
}

/**
 * Delete all WebP copies of one image and its WebP record (e.g. "Delete WebP copies" on a single image).
 * If "Convert on upload" is on, a later Regenerate makes them again.
 *
 * @param int $attachment_id Attachment ID.
 * @return array Batch job result ('skipped' when the image had no copies).
 */
function wpmt_webp_delete_attachment( $attachment_id ) {
	$had = '' !== (string) get_post_meta( $attachment_id, WPMT_WEBP_FLAG, true );
	wpmt_webp_delete_files( $attachment_id );
	delete_post_meta( $attachment_id, WPMT_WEBP_META );
	delete_post_meta( $attachment_id, WPMT_WEBP_FLAG );
	return wpmt_webp_result( $had ? 'done' : 'skipped' );
}

/**
 * WebP summary of one image, from its record.
 *
 * @param int $attachment_id Attachment ID.
 * @return array array( 'copies' => int, 'files' => int (files converted or tried), 'before' => bytes, 'after' => bytes,
 *               'saved' => bytes, 'percent' => int, 'entries' => the record's 'files' array )
 */
function wpmt_webp_summary( $attachment_id ) {
	$record = get_post_meta( $attachment_id, WPMT_WEBP_META, true );
	$files  = is_array( $record ) && ! empty( $record['files'] ) && is_array( $record['files'] ) ? $record['files'] : array();
	$sum    = array(
		'copies'  => 0,
		'files'   => count( $files ),
		'before'  => 0,
		'after'   => 0,
		'saved'   => 0,
		'percent' => 0,
		'entries' => $files,
	);
	foreach ( $files as $entry ) {
		if ( ! empty( $entry['webp'] ) ) {
			$sum['copies']++;
			$sum['before'] += (int) $entry['source_bytes'];
			$sum['after']  += (int) $entry['webp_bytes'];
		}
	}
	$sum['saved']   = max( 0, $sum['before'] - $sum['after'] );
	$sum['percent'] = $sum['before'] ? (int) round( $sum['saved'] / $sum['before'] * 100 ) : 0;
	return $sum;
}

/**
 * Result in the batch job format.
 *
 * @param string $status  'done' | 'skipped' | 'error'.
 * @param string $message Shown for errors.
 * @return array
 */
function wpmt_webp_result( $status, $message = '' ) {
	return array(
		'status'  => $status,
		'message' => $message,
	);
}
