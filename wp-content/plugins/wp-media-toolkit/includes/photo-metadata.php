<?php
/**
 * Remove photo metadata on upload (roadmap #34): location (GPS), camera, serial numbers, dates, software,
 * comments, XMP/IPTC... from uploaded JPEG, PNG and WebP files. Settings (General Settings tab), in
 * wpmt_settings['upload_rules']: 'strip_meta' (off by default), 'strip_keep_copyright' (on by default).
 *
 * No quality loss: the files are never decoded or re-saved. Only the metadata blocks are cut out of the file;
 * the picture data stays byte for byte the same.
 *   JPEG: drops APP1 (Exif, XMP), APP3-APP13 (IPTC, maker data, MPF previews...), APP15 and comments.
 *         Keeps JFIF (APP0), the color profile (APP2 ICC_PROFILE) and Adobe (APP14, needed for colors).
 *         A new, tiny Exif block keeps the orientation (phone photos stay upright) and, if chosen, Artist + Copyright.
 *   PNG:  drops tEXt/zTXt/iTXt (except Author/Artist/Copyright if kept), eXIf and tIME chunks; keeps the color chunks.
 *   WebP: drops the EXIF and XMP chunks (Artist/Copyright/orientation kept in a tiny EXIF chunk if needed).
 * Anything unexpected in a file = the file is left as it is.
 *
 * When: on wp_generate_attachment_metadata at priority 6 (after WordPress has read the camera details it shows
 * in the image details, before the watermark backup at 10 and WebP at 20), for new uploads ('create', or an
 * 'update' within 10 minutes of the upload: WordPress finishing big images later). Runs on the uploaded original,
 * the main file and every size (sizes made by GD have no metadata anyway). Files are replaced with a temporary file
 * + rename. Running twice changes nothing. Existing images are not touched (possible later: a bulk tool).
 *
 * Loaded on every request (uploads can happen outside the admin, e.g. the REST API).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'wp_generate_attachment_metadata', 'wpmt_photo_meta_on_generate', 6, 3 );

/**
 * Clean the files of a new upload, and keep the file sizes in the metadata right.
 *
 * @param array  $metadata      Attachment metadata.
 * @param int    $attachment_id Attachment ID.
 * @param string $context       'create' or 'update'.
 * @return array
 */
function wpmt_photo_meta_on_generate( $metadata, $attachment_id, $context = 'create' ) {
	$rules = wpmt_upload_rules_settings();
	if ( ! $rules['strip_meta'] || ! is_array( $metadata ) || '' !== wpmt_icons_uploading()
		|| ! in_array( get_post_mime_type( $attachment_id ), array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
		return $metadata;
	}
	if ( 'create' !== $context ) {
		$uploaded = get_post_time( 'U', true, $attachment_id );
		if ( ! $uploaded || time() - $uploaded > 10 * MINUTE_IN_SECONDS ) {
			return $metadata;
		}
	}

	$file = (string) get_attached_file( $attachment_id );
	if ( '' === $file || ! file_exists( $file ) ) {
		return $metadata;
	}
	$dir  = dirname( $file );
	$keep = (bool) $rules['strip_keep_copyright'];
	wp_raise_memory_limit( 'image' );

	if ( ! empty( $metadata['original_image'] ) ) {
		wpmt_photo_meta_strip_file( path_join( $dir, wp_basename( $metadata['original_image'] ) ), $keep );
	}
	if ( wpmt_photo_meta_strip_file( $file, $keep ) && isset( $metadata['filesize'] ) ) {
		clearstatcache( true, $file );
		$metadata['filesize'] = (int) filesize( $file );
	}
	if ( ! empty( $metadata['sizes'] ) && is_array( $metadata['sizes'] ) ) {
		foreach ( $metadata['sizes'] as $slug => $size ) {
			$path = empty( $size['file'] ) ? '' : path_join( $dir, wp_basename( $size['file'] ) );
			if ( $path && wpmt_photo_meta_strip_file( $path, $keep ) && isset( $size['filesize'] ) ) {
				clearstatcache( true, $path );
				$metadata['sizes'][ $slug ]['filesize'] = (int) filesize( $path );
			}
		}
	}
	return $metadata;
}

/**
 * Remove the metadata from one file, in place.
 *
 * @param string $path File path.
 * @param bool   $keep Keep Artist/Author and Copyright.
 * @return bool True when the file was changed.
 */
function wpmt_photo_meta_strip_file( $path, $keep ) {
	if ( ! is_file( $path ) || ! is_readable( $path ) || ! wp_is_writable( dirname( $path ) ) ) {
		return false;
	}
	$data = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file in uploads.
	if ( false === $data || '' === $data ) {
		return false;
	}

	$clean = wpmt_photo_meta_strip( $data, $keep );
	if ( null === $clean || $clean === $data ) {
		return false;
	}

	$temp = $path . '.wpmt-tmp';
	if ( false === file_put_contents( $temp, $clean ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Same folder, then renamed.
		wp_delete_file( $temp );
		return false;
	}
	if ( ! @rename( $temp, $path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename -- Failure is handled.
		wp_delete_file( $temp );
		return false;
	}
	return true;
}

/**
 * Remove the metadata from file data (JPEG, PNG or WebP, detected from the content).
 *
 * @param string $data File data.
 * @param bool   $keep Keep Artist/Author and Copyright.
 * @return string|null Clean data, or null when the file is not understood (leave it as it is).
 */
function wpmt_photo_meta_strip( $data, $keep ) {
	if ( "\xFF\xD8" === substr( $data, 0, 2 ) ) {
		return wpmt_photo_meta_strip_jpeg( $data, $keep );
	}
	if ( "\x89PNG\r\n\x1A\n" === substr( $data, 0, 8 ) ) {
		return wpmt_photo_meta_strip_png( $data, $keep );
	}
	if ( 'RIFF' === substr( $data, 0, 4 ) && 'WEBP' === substr( $data, 8, 4 ) ) {
		return wpmt_photo_meta_strip_webp( $data, $keep );
	}
	return null;
}

/**
 * JPEG: copy every segment except the metadata ones, up to the image data (SOS), then the rest unchanged.
 *
 * @param string $data JPEG data.
 * @param bool   $keep Keep Artist and Copyright.
 * @return string|null
 */
function wpmt_photo_meta_strip_jpeg( $data, $keep ) {
	$length = strlen( $data );
	$pos    = 2;
	$out    = array();
	$tags   = array();
	$app0   = -1; // Where the new Exif block goes: after JFIF, else first.
	$done   = false;

	while ( $pos + 4 <= $length ) {
		if ( "\xFF" !== $data[ $pos ] ) {
			return null;
		}
		$marker = ord( $data[ $pos + 1 ] );
		if ( 0xFF === $marker ) { // Fill byte.
			++$pos;
			continue;
		}
		if ( 0xDA === $marker || 0xD9 === $marker ) { // Image data (or end): the rest is copied unchanged.
			$out[] = substr( $data, $pos );
			$done  = true;
			break;
		}
		if ( 0x01 === $marker || ( $marker >= 0xD0 && $marker <= 0xD7 ) ) {
			$out[] = substr( $data, $pos, 2 );
			$pos  += 2;
			continue;
		}

		$size = unpack( 'n', substr( $data, $pos + 2, 2 ) )[1];
		if ( $size < 2 || $pos + 2 + $size > $length ) {
			return null;
		}
		$segment = substr( $data, $pos, 2 + $size );
		$body    = substr( $segment, 4 );
		$pos    += 2 + $size;

		$drop = 0xFE === $marker // Comment.
			|| ( $marker >= 0xE1 && $marker <= 0xEF && 0xE2 !== $marker && 0xEE !== $marker ) // APP1, APP3-13, APP15.
			|| ( 0xE2 === $marker && 0 !== strpos( $body, "ICC_PROFILE\0" ) ); // APP2 that is not the color profile (MPF previews...).

		if ( 0xE1 === $marker && 0 === strpos( $body, "Exif\0\0" ) ) {
			$tags = wpmt_photo_meta_read_tiff( substr( $body, 6 ) ) + $tags;
		}
		if ( ! $drop ) {
			$out[] = $segment;
			if ( 0xE0 === $marker && $app0 < 0 ) {
				$app0 = count( $out ) - 1;
			}
		}
	}
	if ( ! $done ) {
		return null; // No image data found: not a file we understand.
	}

	$exif = wpmt_photo_meta_build_tiff( $tags, $keep );
	if ( '' !== $exif ) {
		$payload = "Exif\0\0" . $exif;
		array_splice( $out, $app0 + 1, 0, array( "\xFF\xE1" . pack( 'n', strlen( $payload ) + 2 ) . $payload ) );
	}
	return "\xFF\xD8" . implode( '', $out );
}

/**
 * PNG: copy every chunk except text, Exif and time chunks.
 *
 * @param string $data PNG data.
 * @param bool   $keep Keep the Author/Artist/Copyright text chunks.
 * @return string|null
 */
function wpmt_photo_meta_strip_png( $data, $keep ) {
	$length = strlen( $data );
	$pos    = 8;
	$out    = substr( $data, 0, 8 );

	while ( $pos + 12 <= $length ) {
		$size = unpack( 'N', substr( $data, $pos, 4 ) )[1];
		$type = substr( $data, $pos + 4, 4 );
		if ( $pos + 12 + $size > $length ) {
			return null;
		}
		$chunk = substr( $data, $pos, 12 + $size );
		$pos  += 12 + $size;

		$drop = in_array( $type, array( 'eXIf', 'tIME' ), true );
		if ( in_array( $type, array( 'tEXt', 'zTXt', 'iTXt' ), true ) ) {
			$keyword = strtolower( (string) strstr( substr( $chunk, 8, min( 80, $size ) ), "\0", true ) );
			$drop    = ! ( $keep && in_array( $keyword, array( 'author', 'artist', 'copyright' ), true ) );
		}
		if ( ! $drop ) {
			$out .= $chunk;
		}
		if ( 'IEND' === $type ) {
			return $out;
		}
	}
	return null;
}

/**
 * WebP: copy every chunk except EXIF and XMP; fix the flags and the RIFF size.
 *
 * @param string $data WebP data.
 * @param bool   $keep Keep Artist and Copyright.
 * @return string|null
 */
function wpmt_photo_meta_strip_webp( $data, $keep ) {
	$length = strlen( $data );
	$pos    = 12;
	$chunks = array();
	$tags   = array();

	while ( $pos + 8 <= $length ) {
		$type = substr( $data, $pos, 4 );
		$size = unpack( 'V', substr( $data, $pos + 4, 4 ) )[1];
		$full = 8 + $size + ( $size % 2 );
		if ( $pos + 8 + $size > $length ) {
			return null;
		}
		$body = substr( $data, $pos + 8, $size );
		$pos += $full;

		if ( 'EXIF' === $type ) {
			$tiff = 0 === strpos( $body, "Exif\0\0" ) ? substr( $body, 6 ) : $body;
			$tags = wpmt_photo_meta_read_tiff( $tiff ) + $tags;
			continue;
		}
		if ( 'XMP ' === $type ) {
			continue;
		}
		$chunks[] = array( $type, $body );
	}

	$exif = wpmt_photo_meta_build_tiff( $tags, $keep );
	$has  = false;
	foreach ( $chunks as $i => $chunk ) {
		if ( 'VP8X' === $chunk[0] && strlen( $chunk[1] ) >= 1 ) {
			$has   = true;
			$flags = ( ord( $chunk[1][0] ) & ~0x0C ) | ( '' !== $exif ? 0x08 : 0 ); // 0x08 = EXIF, 0x04 = XMP.
			$chunks[ $i ][1][0] = chr( $flags );
		}
	}
	// A simple WebP (no VP8X header) can't carry EXIF: keep it simple and leave the EXIF out.
	if ( '' !== $exif && $has ) {
		$chunks[] = array( 'EXIF', $exif );
	}

	$body = 'WEBP';
	foreach ( $chunks as $chunk ) {
		$body .= $chunk[0] . pack( 'V', strlen( $chunk[1] ) ) . $chunk[1] . ( strlen( $chunk[1] ) % 2 ? "\0" : '' );
	}
	return 'RIFF' . pack( 'V', strlen( $body ) ) . $body;
}

/**
 * Read Orientation, Artist and Copyright from the first block (IFD0) of Exif (TIFF) data.
 *
 * @param string $tiff TIFF data.
 * @return array Any of 'orientation' (int), 'artist', 'copyright' (strings).
 */
function wpmt_photo_meta_read_tiff( $tiff ) {
	$length = strlen( $tiff );
	if ( $length < 8 ) {
		return array();
	}
	$big = 'MM' === substr( $tiff, 0, 2 );
	if ( ! $big && 'II' !== substr( $tiff, 0, 2 ) ) {
		return array();
	}
	$short = function ( $at ) use ( $tiff, $big ) {
		return unpack( $big ? 'n' : 'v', substr( $tiff, $at, 2 ) )[1];
	};
	$long  = function ( $at ) use ( $tiff, $big ) {
		return unpack( $big ? 'N' : 'V', substr( $tiff, $at, 4 ) )[1];
	};

	$ifd = $long( 4 );
	if ( $ifd + 2 > $length ) {
		return array();
	}
	$count = min( 200, $short( $ifd ) );
	$found = array();
	for ( $i = 0; $i < $count; $i++ ) {
		$entry = $ifd + 2 + $i * 12;
		if ( $entry + 12 > $length ) {
			break;
		}
		$tag = $short( $entry );
		if ( 0x0112 === $tag ) {
			$value = $short( $entry + 8 );
			if ( $value >= 1 && $value <= 8 ) {
				$found['orientation'] = $value;
			}
		} elseif ( 0x013B === $tag || 0x8298 === $tag ) {
			$size  = min( 1000, $long( $entry + 4 ) );
			$start = $size <= 4 ? $entry + 8 : $long( $entry + 8 );
			if ( $start + $size <= $length ) {
				$text = trim( (string) preg_replace( '/[\x00-\x1F\x7F]+/', ' ', substr( $tiff, $start, $size ) ) );
				if ( '' !== $text ) {
					$found[ 0x013B === $tag ? 'artist' : 'copyright' ] = $text;
				}
			}
		}
	}
	return $found;
}

/**
 * A tiny Exif (TIFF) block with only Orientation (when not "normal") and, if kept, Artist and Copyright.
 *
 * @param array $tags See wpmt_photo_meta_read_tiff().
 * @param bool  $keep Keep Artist and Copyright.
 * @return string TIFF data, or '' when there is nothing to keep.
 */
function wpmt_photo_meta_build_tiff( $tags, $keep ) {
	$entries = array();
	if ( ! empty( $tags['orientation'] ) && 1 !== $tags['orientation'] ) {
		$entries[0x0112] = array( 3, 1, pack( 'n', $tags['orientation'] ) . "\0\0" );
	}
	foreach ( array( 0x013B => 'artist', 0x8298 => 'copyright' ) as $tag => $key ) {
		if ( $keep && ! empty( $tags[ $key ] ) ) {
			$entries[ $tag ] = array( 2, 0, substr( $tags[ $key ], 0, 500 ) . "\0" );
		}
	}
	if ( ! $entries ) {
		return '';
	}
	ksort( $entries );

	// Big-endian TIFF: header (8) + entry count (2) + 12 per entry + next-IFD offset (4), then the long texts.
	$extra_at = 8 + 2 + 12 * count( $entries ) + 4;
	$ifd      = pack( 'n', count( $entries ) );
	$extra    = '';
	foreach ( $entries as $tag => $entry ) {
		list( $type, $count, $value ) = $entry;
		if ( 2 === $type ) {
			$count = strlen( $value );
			if ( $count > 4 ) {
				$offset = $extra_at + strlen( $extra );
				$extra .= $value . ( strlen( $value ) % 2 ? "\0" : '' );
				$value  = pack( 'N', $offset );
			} else {
				$value = str_pad( $value, 4, "\0" );
			}
		}
		$ifd .= pack( 'nnN', $tag, $type, $count ) . $value;
	}
	return "MM\0\x2A" . pack( 'N', 8 ) . $ifd . pack( 'N', 0 ) . $extra;
}
