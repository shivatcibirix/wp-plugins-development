<?php
/**
 * Watermark: add it to one image, or remove it (restore the originals), and the 'watermark' batch job (#19).
 * Settings and post meta format: header of includes/watermark.php. Drawing: includes/watermark-gd.php.
 *
 * Never watermarked twice: every watermark (also after changing the settings) is drawn on a clean version of the file.
 * Clean versions and the one backup per image (lean backup, 0.28.0): includes/watermark-clean.php.
 *
 * Backups: uploads/wp-media-toolkit/backups-{random}/{year}/{month}/{file}. The random folder name
 * (option 'wpmt_backup_dir') keeps the clean originals from being found by guessing the address; index.php files and
 * a deny-all .htaccess keep them from being listed or opened (includes/watermark-protect.php).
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
 * Files (in the image's folder) that get the watermark: the main file and the ticked sizes of a chosen type, and (setting
 * 'original') the full-size original, always last: the other files are made from its clean copy.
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
	if ( $settings['original'] && ! empty( $metadata['original_image'] ) ) {
		$name = wp_basename( $metadata['original_image'] );
		$type = wp_check_filetype( $name );
		$type = $type['type'] ? (string) $type['type'] : $mime;
		if ( in_array( $type, $settings['types'], true ) && wp_basename( $file ) !== $name ) {
			unset( $files[ $name ] );
			$files[ $name ] = $type;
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
 * Every file is drawn on a clean version (includes/watermark-clean.php), so calling it again only updates the watermark.
 * Files no longer chosen (e.g. a size unticked since) get their clean version back.
 *
 * @param int        $attachment_id Attachment ID.
 * @param array|null $metadata      Attachment metadata (null = read it).
 * @param bool       $refresh_webp  Make the image's WebP copies again (false on upload: WebP runs after).
 * @param bool       $only_new      Only files without a watermark yet (sizes WordPress or the browser added later).
 * @return array array( 'status' => 'done' | 'skipped' | 'error', 'message' => '' ), like batch jobs.
 */
function wpmt_watermark_apply( $attachment_id, $metadata = null, $refresh_webp = true, $only_new = false ) {
	$mark = wpmt_watermark_mark_file();
	if ( ! wpmt_watermark_gd_supported() || '' === $mark ) {
		return wpmt_watermark_result( 'error', __( 'No watermark chosen, or this server has no GD image library.', 'wp-media-toolkit' ) );
	}
	$file = get_attached_file( $attachment_id );
	if ( ! $file || ! file_exists( $file ) ) {
		return wpmt_watermark_result( 'error', __( 'The image file is missing on the server.', 'wp-media-toolkit' ) );
	}

	wp_raise_memory_limit( 'image' );
	$standalone = null === $metadata;
	$metadata   = $standalone ? wp_get_attachment_metadata( $attachment_id ) : $metadata;
	$record   = wpmt_watermark_get_record( $attachment_id );
	$targets  = wpmt_watermark_target_files( $file, $metadata, get_post_mime_type( $attachment_id ) );
	$ctx      = wpmt_watermark_clean_context( $file, $metadata, $record );
	$changed  = array();
	$errors   = array();

	// The original is about to get its first watermark: keep ONE clean copy of it (everything else is made from it).
	if ( '' !== $ctx['original_name'] && isset( $targets[ $ctx['original_name'] ] ) && ! $ctx['original_marked'] && $ctx['original'] === $ctx['original_file'] ) {
		$rel  = wpmt_watermark_backup_rel( $ctx['original_file'] );
		$abs  = wpmt_watermark_backup_abs( $rel );
		$made = '' !== $abs && wp_mkdir_p( dirname( $abs ) );
		if ( $made ) {
			wpmt_watermark_protect_path( dirname( $abs ) ); // Before the clean copy is written into the folder.
		}
		if ( ! $made || ! copy( $ctx['original_file'], $abs ) ) {
			return wpmt_watermark_result( 'error', __( 'Could not keep a clean copy of the original image (check file permissions and disk space). Nothing was changed.', 'wp-media-toolkit' ) );
		}
		$record['source'] = array(
			'backup' => $rel,
			'bytes'  => (int) filesize( $abs ),
			'of'     => $ctx['original_name'],
		);
		$ctx              = wpmt_watermark_clean_context( $file, $metadata, $record );
	}

	// The main file is about to get its first watermark and there is no clean original: keep ONE clean copy of it.
	if ( isset( $targets[ $ctx['main'] ] ) && ! isset( $record['files'][ $ctx['main'] ] ) && '' === $ctx['original'] && '' === $ctx['backup'] ) {
		$rel = wpmt_watermark_backup_rel( $file );
		$abs = wpmt_watermark_backup_abs( $rel );
		$made = '' !== $abs && wp_mkdir_p( dirname( $abs ) );
		if ( $made ) {
			wpmt_watermark_protect_path( dirname( $abs ) ); // Before the clean copy is written into the folder.
		}
		if ( ! $made || ! copy( $file, $abs ) ) {
			return wpmt_watermark_result( 'error', __( 'Could not keep a clean copy of the image (check file permissions). Nothing was changed.', 'wp-media-toolkit' ) );
		}
		$record['source'] = array(
			'backup' => $rel,
			'bytes'  => (int) filesize( $abs ),
			'of'     => $ctx['main'],
		);
		$ctx              = wpmt_watermark_clean_context( $file, $metadata, $record );
	}

	foreach ( $targets as $name => $mime ) {
		$marked = isset( $record['files'][ $name ] );
		if ( $only_new && $marked ) {
			continue;
		}
		$path  = path_join( $ctx['dir'], $name );
		$clean = wpmt_watermark_clean_copy( $ctx, $name, $mime );
		if ( is_wp_error( $clean ) ) {
			/* translators: 1: file name, 2: error message. */
			$errors[] = sprintf( __( '%1$s: %2$s', 'wp-media-toolkit' ), $name, $clean->get_error_message() );
			continue;
		}

		$stamped = wpmt_watermark_gd_stamp( $clean['path'], $path, $mime, $mark );
		if ( true === $stamped ) {
			$record['files'][ $name ] = array( 'time' => time() );
			$changed[]                = $name;
		} else {
			// Not drawn (too small now, or an error): the file must be clean.
			if ( $marked && wpmt_watermark_put_back( $clean['path'], $path ) ) {
				$changed[] = $name;
			}
			unset( $record['files'][ $name ] );
			if ( is_wp_error( $stamped ) ) {
				/* translators: 1: file name, 2: error message. */
				$errors[] = sprintf( __( '%1$s: %2$s', 'wp-media-toolkit' ), $name, $stamped->get_error_message() );
			}
		}
		if ( $clean['temp'] ) {
			wp_delete_file( $clean['path'] );
		}
	}

	// Files that had a watermark but are no longer chosen get their clean version back.
	if ( ! $only_new ) {
		foreach ( array_diff_key( $record['files'], $targets ) as $name => $entry ) {
			$clean = wpmt_watermark_clean_copy( $ctx, $name, wpmt_watermark_file_mime( $name, $attachment_id ) );
			if ( is_wp_error( $clean ) ) {
				continue;
			}
			if ( wpmt_watermark_put_back( $clean['path'], path_join( $ctx['dir'], $name ) ) ) {
				$changed[] = $name;
			}
			if ( $clean['temp'] ) {
				wp_delete_file( $clean['path'] );
			}
			unset( $record['files'][ $name ] );
		}
	}

	$record['time'] = time();
	wpmt_watermark_save_record( $attachment_id, wpmt_watermark_lean_record( $record, $ctx ) );
	// The Media Library's File size column reads the sizes saved at upload. On upload (metadata given) the hook
	// returns them corrected instead (wpmt_watermark_on_generate()).
	if ( $changed && $standalone ) {
		wpmt_watermark_sync_filesizes( $attachment_id );
	}
	if ( $refresh_webp ) {
		wpmt_watermark_refresh_webp( $attachment_id, $changed );
	}

	if ( $errors ) {
		return wpmt_watermark_result( 'error', implode( ' ', $errors ) );
	}
	return wpmt_watermark_result( $changed ? 'done' : 'skipped' );
}

/**
 * Keep at most one backup: the original's when the original itself has a watermark; none when the clean original
 * exists; else the main file's. Backups of sizes (made before 0.28.0) are deleted: sizes are made again from the clean
 * source when needed.
 *
 * @param array $record Record after a watermark run.
 * @param array $ctx    wpmt_watermark_clean_context() of that run.
 * @return array Record.
 */
function wpmt_watermark_lean_record( $record, $ctx ) {
	$keep = '';
	$of   = '';
	if ( '' !== $ctx['original_name'] && ! empty( $record['files'] ) ) {
		// Big photo: a backup only while the original itself has the watermark (it is the original's clean copy).
		if ( isset( $record['files'][ $ctx['original_name'] ] ) && ! empty( $record['source']['backup'] ) && wpmt_watermark_source_is_original( $record, $ctx ) ) {
			$keep = $record['source']['backup'];
			$of   = $ctx['original_name'];
		}
	} elseif ( '' === $ctx['original'] && ! empty( $record['files'] ) ) {
		$of = $ctx['main'];
		// Also the record from before this run ($ctx['record']): a pre-0.28.0 record keeps the main file's backup in its
		// files entry, and the run replaces that entry ('time' only). Without this, that backup was deleted (fixed 0.34.2).
		foreach ( array( $record, $ctx['record'] ) as $from ) {
			if ( ! empty( $from['source']['backup'] ) ) {
				$keep = $from['source']['backup'];
				break;
			}
			if ( ! empty( $from['files'][ $ctx['main'] ]['backup'] ) ) {
				$keep = $from['files'][ $ctx['main'] ]['backup'];
				break;
			}
		}
	}
	$keep_abs = '' !== $keep ? wpmt_watermark_backup_abs( $keep ) : '';

	// Backups of the record before this run too: files put back during the run are no longer in $record.
	foreach ( array_unique( array_merge( wpmt_watermark_record_backups( $ctx['record'] ), wpmt_watermark_record_backups( $record ) ) ) as $backup ) {
		if ( $backup !== $keep_abs && file_exists( $backup ) ) {
			wp_delete_file( $backup );
		}
	}
	foreach ( $record['files'] as $name => $entry ) {
		$record['files'][ $name ] = array( 'time' => isset( $entry['time'] ) ? (int) $entry['time'] : time() );
	}
	unset( $record['source'] );
	if ( '' !== $keep_abs && file_exists( $keep_abs ) ) {
		$record['source'] = array(
			'backup' => $keep,
			'bytes'  => (int) filesize( $keep_abs ),
			'of'     => $of,
		);
	}
	return $record;
}

/**
 * Remove the watermark from one image: put clean versions back, then delete the backup.
 *
 * @param int  $attachment_id Attachment ID.
 * @param bool $refresh_webp  Make the image's WebP copies again.
 * @return array Batch job result.
 */
function wpmt_watermark_restore( $attachment_id, $refresh_webp = true ) {
	$record = wpmt_watermark_get_record( $attachment_id );
	$file   = get_attached_file( $attachment_id );
	if ( ! $record['files'] || ! $file ) {
		wpmt_watermark_save_record( $attachment_id, array( 'files' => array() ) + $record );
		return wpmt_watermark_result( 'skipped' );
	}

	wp_raise_memory_limit( 'image' );
	$ctx     = wpmt_watermark_clean_context( $file, wp_get_attachment_metadata( $attachment_id ), $record );
	$changed = array();
	$failed  = array();
	foreach ( $record['files'] as $name => $entry ) {
		$path = path_join( $ctx['dir'], $name );
		if ( ! file_exists( $path ) ) {
			unset( $record['files'][ $name ] ); // Deleted since: stays deleted.
			continue;
		}
		$clean = wpmt_watermark_clean_copy( $ctx, $name, wpmt_watermark_file_mime( $name, $attachment_id ) );
		if ( ! is_wp_error( $clean ) && wpmt_watermark_put_back( $clean['path'], $path ) ) {
			$changed[] = $name;
			unset( $record['files'][ $name ] );
		} else {
			$failed[] = $name;
		}
		if ( ! is_wp_error( $clean ) && $clean['temp'] ) {
			wp_delete_file( $clean['path'] );
		}
	}

	// Everything put back: no backup is needed any more (also pre-0.28.0 backups of the files put back).
	if ( ! $record['files'] ) {
		foreach ( wpmt_watermark_record_backups( $ctx['record'] ) as $backup ) {
			if ( file_exists( $backup ) ) {
				wp_delete_file( $backup );
			}
		}
	}
	wpmt_watermark_save_record( $attachment_id, $record );
	if ( $changed ) {
		wpmt_watermark_sync_filesizes( $attachment_id );
	}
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
 * Mime type of one of an image's files, from its name (the image's own type if unknown).
 *
 * @param string $name          File name.
 * @param int    $attachment_id Attachment ID.
 * @return string
 */
function wpmt_watermark_file_mime( $name, $attachment_id ) {
	$type = wp_check_filetype( $name );
	return $type['type'] ? (string) $type['type'] : (string) get_post_mime_type( $attachment_id );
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
 * Save the record and the flag (bytes of the backup, 0 when the clean original is used); both are removed, with the
 * backup, when no file has a watermark.
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $record        Record.
 */
function wpmt_watermark_save_record( $attachment_id, $record ) {
	if ( empty( $record['files'] ) ) {
		// No watermark left: the clean copy is not needed any more.
		foreach ( wpmt_watermark_record_backups( $record ) as $backup ) {
			if ( file_exists( $backup ) ) {
				wp_delete_file( $backup );
			}
		}
		delete_post_meta( $attachment_id, WPMT_WATERMARK_META );
		delete_post_meta( $attachment_id, WPMT_WATERMARK_FLAG );
		return;
	}
	$bytes = isset( $record['source']['bytes'] ) ? (int) $record['source']['bytes'] : 0;
	foreach ( $record['files'] as $entry ) {
		$bytes += isset( $entry['bytes'] ) ? (int) $entry['bytes'] : 0; // Pre-0.28.0 per-file backups.
	}
	update_post_meta( $attachment_id, WPMT_WATERMARK_META, $record );
	update_post_meta( $attachment_id, WPMT_WATERMARK_FLAG, $bytes );
}

/**
 * Make the file sizes WordPress saved in the metadata ('filesize' of the main file and of each size) match the files
 * on disk again. Adding or removing a watermark saves the files again, so their size changes. Only entries that
 * already have a 'filesize' are updated (images uploaded before WordPress 6.0 have none: the column measures them).
 *
 * @param array  $metadata Attachment metadata.
 * @param string $dir      Folder of the image's files.
 * @return array Metadata.
 */
function wpmt_watermark_filesizes( $metadata, $dir ) {
	if ( ! is_array( $metadata ) || '' === $dir ) {
		return $metadata;
	}
	clearstatcache();
	if ( isset( $metadata['filesize'], $metadata['file'] ) ) {
		$path = path_join( $dir, wp_basename( (string) $metadata['file'] ) );
		if ( file_exists( $path ) ) {
			$metadata['filesize'] = (int) filesize( $path );
		}
	}
	if ( ! empty( $metadata['sizes'] ) && is_array( $metadata['sizes'] ) ) {
		foreach ( $metadata['sizes'] as $slug => $size ) {
			if ( ! is_array( $size ) || ! isset( $size['filesize'], $size['file'] ) ) {
				continue;
			}
			$path = path_join( $dir, wp_basename( (string) $size['file'] ) );
			if ( file_exists( $path ) ) {
				$metadata['sizes'][ $slug ]['filesize'] = (int) filesize( $path );
			}
		}
	}
	return $metadata;
}

/**
 * Save corrected file sizes in an image's metadata (see wpmt_watermark_filesizes()), only when one changed.
 *
 * @param int $attachment_id Attachment ID.
 */
function wpmt_watermark_sync_filesizes( $attachment_id ) {
	$file = get_attached_file( $attachment_id );
	$meta = wp_get_attachment_metadata( $attachment_id, true );
	if ( ! $file || ! is_array( $meta ) ) {
		return;
	}
	$new = wpmt_watermark_filesizes( $meta, dirname( $file ) );
	if ( $new !== $meta ) {
		wp_update_attachment_metadata( $attachment_id, $new );
	}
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
