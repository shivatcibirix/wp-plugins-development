<?php
/**
 * Watermark: add it to one image, or remove it (restore the originals), and the 'watermark' batch job (#19).
 * Settings and post meta format: header of includes/watermark.php. Drawing: includes/watermark-gd.php.
 *
 * Never watermarked twice: before a file is changed the first time, it is copied to a backup folder;
 * every later watermark (e.g. after changing the settings) is drawn on that clean backup again.
 * Removing the watermark copies the backups back and deletes them.
 *
 * Backups: uploads/wp-media-toolkit/backups-{random}/{year}/{month}/{file}. The random folder name
 * (option 'wpmt_backup_dir') keeps the clean originals from being found by guessing the address.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'wpmt_batch_jobs', 'wpmt_watermark_register_job' );

/**
 * Backup folder name inside wpmt_watermark_dir(), created once with a random part.
 *
 * @return string e.g. 'backups-k3j9x0a2b7qz'
 */
function wpmt_watermark_backup_folder() {
	$folder = get_option( 'wpmt_backup_dir' );
	if ( ! is_string( $folder ) || ! preg_match( '/^backups-[a-z0-9]{12}$/', $folder ) ) {
		$folder = 'backups-' . strtolower( wp_generate_password( 12, false ) );
		update_option( 'wpmt_backup_dir', $folder, false );
	}
	return $folder;
}

/**
 * Backup path (relative to the uploads folder) for a file in the uploads folder, or '' if it is elsewhere.
 *
 * @param string $file Absolute path.
 * @return string
 */
function wpmt_watermark_backup_rel( $file ) {
	$uploads = wp_upload_dir( null, false );
	$base    = trailingslashit( wp_normalize_path( $uploads['basedir'] ) );
	$file    = wp_normalize_path( $file );
	if ( 0 !== strpos( $file, $base ) ) {
		return '';
	}
	return 'wp-media-toolkit/' . wpmt_watermark_backup_folder() . '/' . substr( $file, strlen( $base ) );
}

/**
 * Absolute path of a backup, or '' if the stored path is not inside the plugin's uploads folder.
 *
 * @param string $rel Path relative to the uploads folder.
 * @return string
 */
function wpmt_watermark_backup_abs( $rel ) {
	$rel = wp_normalize_path( (string) $rel );
	if ( 0 !== strpos( $rel, 'wp-media-toolkit/backups-' ) || false !== strpos( $rel, '..' ) ) {
		return '';
	}
	$uploads = wp_upload_dir( null, false );
	return trailingslashit( wp_normalize_path( $uploads['basedir'] ) ) . $rel;
}

/**
 * Has this image a watermark from the plugin?
 *
 * @param int $attachment_id Attachment ID.
 * @return bool
 */
function wpmt_watermark_is_applied( $attachment_id ) {
	return '' !== (string) get_post_meta( $attachment_id, WPMT_WATERMARK_FLAG, true );
}

/**
 * Files (in the image's folder) that get the watermark: the main file and the ticked sizes of a chosen type.
 *
 * @param string $file     Path of the main file.
 * @param array  $metadata Attachment metadata.
 * @param string $mime     Mime type of the main file.
 * @return array file name => mime type
 */
function wpmt_watermark_target_files( $file, $metadata, $mime ) {
	$settings = wpmt_watermark_settings();
	$skip     = $settings['skip_sizes'];
	$dir      = dirname( $file );
	$files    = array();

	if ( ! in_array( 'full', $skip, true ) && in_array( $mime, $settings['types'], true ) ) {
		$files[ wp_basename( $file ) ] = $mime;
	}
	if ( ! empty( $metadata['sizes'] ) && is_array( $metadata['sizes'] ) ) {
		foreach ( $metadata['sizes'] as $slug => $size ) {
			$size_mime = ! empty( $size['mime-type'] ) ? $size['mime-type'] : $mime;
			if ( empty( $size['file'] ) || in_array( (string) $slug, $skip, true ) || ! in_array( $size_mime, $settings['types'], true ) ) {
				continue;
			}
			$files[ wp_basename( $size['file'] ) ] = $size_mime;
		}
	}

	return array_filter(
		$files,
		function ( $name ) use ( $dir ) {
			return file_exists( path_join( $dir, $name ) );
		},
		ARRAY_FILTER_USE_KEY
	);
}

/**
 * Add the watermark (with the current settings) to one image. Doesn't check the skip rules: callers do.
 * Each file is drawn from its clean backup, so calling it again only updates the watermark.
 * Files no longer chosen (e.g. a size unticked since) get their original back.
 *
 * @param int        $attachment_id Attachment ID.
 * @param array|null $metadata      Attachment metadata (null = read it).
 * @param bool       $refresh_webp  Make the image's WebP copies again (false on upload: WebP runs after).
 * @return array array( 'status' => 'done' | 'skipped' | 'error', 'message' => '' ), like batch jobs.
 */
function wpmt_watermark_apply( $attachment_id, $metadata = null, $refresh_webp = true ) {
	$mark = wpmt_watermark_mark_file();
	if ( ! wpmt_watermark_gd_supported() || '' === $mark ) {
		return wpmt_watermark_result( 'error', __( 'No watermark chosen, or this server has no GD image library.', 'wp-media-toolkit' ) );
	}
	$file = get_attached_file( $attachment_id );
	if ( ! $file || ! file_exists( $file ) ) {
		return wpmt_watermark_result( 'error', __( 'The image file is missing on the server.', 'wp-media-toolkit' ) );
	}

	wp_raise_memory_limit( 'image' );
	$metadata = null === $metadata ? wp_get_attachment_metadata( $attachment_id ) : $metadata;
	$dir      = dirname( $file );
	$record   = wpmt_watermark_get_record( $attachment_id );
	$targets  = wpmt_watermark_target_files( $file, $metadata, get_post_mime_type( $attachment_id ) );
	$changed  = array();
	$errors   = array();

	foreach ( $targets as $name => $mime ) {
		$path    = path_join( $dir, $name );
		$rel     = isset( $record['files'][ $name ]['backup'] ) ? $record['files'][ $name ]['backup'] : wpmt_watermark_backup_rel( $path );
		$backup  = wpmt_watermark_backup_abs( $rel );
		$created = false;

		if ( '' === $backup ) {
			/* translators: %s: file name. */
			$errors[] = sprintf( __( '%s is not in the uploads folder.', 'wp-media-toolkit' ), $name );
			continue;
		}
		if ( ! file_exists( $backup ) ) {
			if ( ! wp_mkdir_p( dirname( $backup ) ) || ! copy( $path, $backup ) ) {
				/* translators: %s: file name. */
				$errors[] = sprintf( __( 'Could not back up %s (check file permissions).', 'wp-media-toolkit' ), $name );
				continue;
			}
			$created = true;
		}

		$stamped = wpmt_watermark_gd_stamp( $backup, $path, $mime, $mark );
		if ( true === $stamped ) {
			$record['files'][ $name ] = array(
				'backup' => $rel,
				'bytes'  => (int) filesize( $backup ),
			);
			$changed[]                = $name;
			continue;
		}

		// Not stamped: the file is unchanged, or (too small now) gets its original back.
		if ( $created ) {
			wp_delete_file( $backup );
		} elseif ( isset( $record['files'][ $name ] ) && wpmt_watermark_restore_file( $dir, $name, $record['files'][ $name ] ) ) {
			$changed[] = $name;
		}
		unset( $record['files'][ $name ] );
		if ( is_wp_error( $stamped ) ) {
			/* translators: 1: file name, 2: error message. */
			$errors[] = sprintf( __( '%1$s: %2$s', 'wp-media-toolkit' ), $name, $stamped->get_error_message() );
		}
	}

	// Files that had a watermark but are no longer chosen get their original back.
	foreach ( array_diff_key( $record['files'], $targets ) as $name => $entry ) {
		if ( wpmt_watermark_restore_file( $dir, $name, $entry ) ) {
			$changed[] = $name;
		}
		unset( $record['files'][ $name ] );
	}

	$record['time'] = time();
	wpmt_watermark_save_record( $attachment_id, $record );
	if ( $refresh_webp ) {
		wpmt_watermark_refresh_webp( $attachment_id, $changed );
	}

	if ( $errors ) {
		return wpmt_watermark_result( 'error', implode( ' ', $errors ) );
	}
	return wpmt_watermark_result( $changed ? 'done' : 'skipped' );
}

/**
 * Remove the watermark from one image: copy the backups back over the files and delete them.
 *
 * @param int  $attachment_id Attachment ID.
 * @param bool $refresh_webp  Make the image's WebP copies again.
 * @return array Batch job result.
 */
function wpmt_watermark_restore( $attachment_id, $refresh_webp = true ) {
	$record = wpmt_watermark_get_record( $attachment_id );
	$file   = get_attached_file( $attachment_id );
	if ( ! $record['files'] || ! $file ) {
		wpmt_watermark_save_record( $attachment_id, array( 'files' => array() ) );
		return wpmt_watermark_result( 'skipped' );
	}

	$dir     = dirname( $file );
	$changed = array();
	$failed  = array();
	foreach ( $record['files'] as $name => $entry ) {
		$backup = wpmt_watermark_backup_abs( isset( $entry['backup'] ) ? $entry['backup'] : '' );
		if ( wpmt_watermark_restore_file( $dir, $name, $entry ) ) {
			$changed[] = $name;
		} elseif ( $backup && file_exists( $backup ) ) {
			$failed[] = $name;
			continue;
		}
		unset( $record['files'][ $name ] );
	}

	wpmt_watermark_save_record( $attachment_id, $record );
	if ( $refresh_webp ) {
		wpmt_watermark_refresh_webp( $attachment_id, $changed );
	}

	if ( $failed ) {
		/* translators: %s: list of file names. */
		return wpmt_watermark_result( 'error', sprintf( __( 'Could not restore (check file permissions): %s', 'wp-media-toolkit' ), implode( ', ', $failed ) ) );
	}
	return wpmt_watermark_result( 'done' );
}

/**
 * Copy one backup back over its file (only if the file still exists: sizes deleted since stay deleted),
 * then delete the backup.
 *
 * @param string $dir   Folder of the image.
 * @param string $name  File name.
 * @param array  $entry Record entry ( 'backup' => relative path ).
 * @return bool True when the file was restored.
 */
function wpmt_watermark_restore_file( $dir, $name, $entry ) {
	$backup = wpmt_watermark_backup_abs( isset( $entry['backup'] ) ? $entry['backup'] : '' );
	$path   = path_join( $dir, $name );
	if ( '' === $backup || ! file_exists( $backup ) ) {
		return false;
	}
	if ( ! file_exists( $path ) ) {
		wp_delete_file( $backup );
		return false;
	}
	if ( ! copy( $backup, $path ) ) {
		return false;
	}
	// A new modification time, so older WebP copies (made of the watermarked file) count as outdated.
	touch( $path );
	wp_delete_file( $backup );
	return true;
}

/**
 * The image's watermark record, always with a 'files' array.
 *
 * @param int $attachment_id Attachment ID.
 * @return array
 */
function wpmt_watermark_get_record( $attachment_id ) {
	$record = get_post_meta( $attachment_id, WPMT_WATERMARK_META, true );
	return is_array( $record ) && isset( $record['files'] ) && is_array( $record['files'] ) ? $record : array( 'files' => array() );
}

/**
 * Save the record and the flag (bytes of the backups); both are removed when no file has a watermark.
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $record        Record.
 */
function wpmt_watermark_save_record( $attachment_id, $record ) {
	if ( empty( $record['files'] ) ) {
		delete_post_meta( $attachment_id, WPMT_WATERMARK_META );
		delete_post_meta( $attachment_id, WPMT_WATERMARK_FLAG );
		return;
	}
	update_post_meta( $attachment_id, WPMT_WATERMARK_META, $record );
	update_post_meta( $attachment_id, WPMT_WATERMARK_FLAG, array_sum( wp_list_pluck( $record['files'], 'bytes' ) ) );
}

/**
 * After files changed: make the image's WebP copies again (if WebP conversion is on), or delete the copies
 * of the changed files, so visitors never get an old picture.
 *
 * @param int      $attachment_id Attachment ID.
 * @param string[] $names         Changed file names.
 */
function wpmt_watermark_refresh_webp( $attachment_id, $names ) {
	$record = get_post_meta( $attachment_id, WPMT_WEBP_META, true );
	$webp   = wpmt_webp_settings();
	if ( ! $names ) {
		return;
	}
	if ( $webp['enabled'] && wpmt_webp_server_supported() ) {
		wpmt_webp_convert_attachment( $attachment_id, null, true );
		return;
	}
	if ( empty( $record['files'] ) || ! is_array( $record['files'] ) ) {
		return;
	}
	$dir = dirname( (string) get_attached_file( $attachment_id ) );
	foreach ( $names as $name ) {
		if ( ! empty( $record['files'][ $name ]['webp'] ) ) {
			wp_delete_file_from_directory( path_join( $dir, $record['files'][ $name ]['webp'] ), $dir );
		}
		unset( $record['files'][ $name ] );
	}
	wpmt_webp_save_record( $attachment_id, $record );
}

/**
 * Register "watermark" with the batch engine (admin/batch.php). All images are listed, because
 * "remove" must also reach images of types no longer chosen.
 *
 * @param array $jobs Job slug => definition.
 * @return array
 */
function wpmt_watermark_register_job( $jobs ) {
	$jobs['watermark'] = array(
		'callback' => 'wpmt_watermark_batch',
		'options'  => 'wpmt_watermark_sanitize_batch_options',
	);
	return $jobs;
}

/**
 * Options posted from the bulk form.
 *
 * @param array $options Raw options.
 * @return array array( 'mode' => 'add' | 'update' | 'remove' )
 */
function wpmt_watermark_sanitize_batch_options( $options ) {
	$mode = isset( $options['mode'] ) ? sanitize_key( $options['mode'] ) : '';
	return array(
		'mode' => in_array( $mode, array( 'update', 'remove' ), true ) ? $mode : 'add',
	);
}

/**
 * Batch callback for one image.
 *   add:    watermark images that should have one and don't yet.
 *   update: make every image match the current settings: (re)draw the watermark on images that should
 *           have one, remove it from images that are now skipped (e.g. excluded, or a type unticked).
 *   remove: remove every watermark.
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $options       See wpmt_watermark_sanitize_batch_options().
 * @return array Batch job result.
 */
function wpmt_watermark_batch( $attachment_id, $options ) {
	$options = wpmt_watermark_sanitize_batch_options( $options );
	$applied = wpmt_watermark_is_applied( $attachment_id );

	if ( 'remove' === $options['mode'] ) {
		return $applied ? wpmt_watermark_restore( $attachment_id ) : wpmt_watermark_result( 'skipped' );
	}
	if ( '' !== wpmt_watermark_skip_reason( $attachment_id ) ) {
		return ( 'update' === $options['mode'] && $applied ) ? wpmt_watermark_restore( $attachment_id ) : wpmt_watermark_result( 'skipped' );
	}
	if ( 'add' === $options['mode'] && $applied ) {
		return wpmt_watermark_result( 'skipped' );
	}
	return wpmt_watermark_apply( $attachment_id );
}

/**
 * Result in the batch job format.
 *
 * @param string $status  'done' | 'skipped' | 'error'.
 * @param string $message Shown for errors.
 * @return array
 */
function wpmt_watermark_result( $status, $message = '' ) {
	return array(
		'status'  => $status,
		'message' => $message,
	);
}
