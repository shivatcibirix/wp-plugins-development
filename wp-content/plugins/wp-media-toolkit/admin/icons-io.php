<?php
/**
 * SVG & Icons tab: export icon sets as a ZIP file, and import such a file (owner's request).
 *
 * ZIP layout:
 *   manifest.json   { "plugin": "wp-media-toolkit", "format": 1, "type": "icons", "version", "exported", "site",
 *                     "sets": [ { "name": "Arrows", "slug": "arrows",
 *                                 "icons": [ { "file": "arrows/arrow-right.svg", "title": "Arrow right" } ] } ] }
 *   arrows/arrow-right.svg ...
 * A ZIP without manifest.json is accepted too: each folder becomes a set (files at the top go to "Imported icons").
 *
 * Import safety: ZIP entry names are never used as paths on disk (each file is read into a new temporary file);
 * at most 3,000 icons, 2 MB per file, 200 MB in total; every file goes through wpmt_icons_add_file(), so SVGs
 * are cleaned or refused exactly like uploads. Sets are matched by name and created when missing;
 * a file name already used in the set gets a number (owner: "just rename").
 * Needs PHP's ZipArchive (zip extension).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_wpmt_icons_export', 'wpmt_handle_icons_export' );
add_action( 'admin_post_wpmt_icons_import', 'wpmt_handle_icons_import' );

/**
 * Can this server read and write ZIP files?
 *
 * @return bool
 */
function wpmt_icons_zip_supported() {
	return class_exists( 'ZipArchive' );
}

/**
 * Download the chosen sets (all when none is ticked) as a ZIP file.
 */
function wpmt_handle_icons_export() {
	wpmt_verify_request( 'wpmt_icons_export' );
	if ( ! wpmt_icons_zip_supported() ) {
		wpmt_redirect( 'icons', 'icons_error_zip', 'transfer' );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
	$chosen   = isset( $_POST['sets'] ) && is_array( $_POST['sets'] ) ? array_map( 'absint', wp_unslash( $_POST['sets'] ) ) : array();
	$manifest = array(
		'plugin'   => 'wp-media-toolkit',
		'format'   => 1,
		'type'     => 'icons',
		'version'  => WPMT_VERSION,
		'exported' => gmdate( 'c' ),
		'site'     => home_url(),
		'sets'     => array(),
	);
	$temp     = wp_tempnam( 'wpmt-icons.zip' );
	$zip      = new ZipArchive();
	if ( true !== $zip->open( $temp, ZipArchive::OVERWRITE ) ) {
		wpmt_redirect( 'icons', 'icons_error_zip', 'transfer' );
	}

	foreach ( wpmt_icons_sets() as $set ) {
		if ( $chosen && ! in_array( (int) $set->term_id, $chosen, true ) ) {
			continue;
		}
		$entry = array(
			'name'  => $set->name,
			'slug'  => $set->slug,
			'icons' => array(),
		);
		foreach ( wpmt_icons_ids_in_set( $set->term_id ) as $id ) {
			$file = get_attached_file( $id );
			if ( ! $file || ! is_file( $file ) ) {
				continue;
			}
			$path = $set->slug . '/' . wp_basename( $file );
			$zip->addFile( $file, $path );
			$entry['icons'][] = array(
				'file'  => $path,
				'title' => get_the_title( $id ),
			);
		}
		$manifest['sets'][] = $entry;
	}
	$zip->addFromString( 'manifest.json', wp_json_encode( $manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
	$zip->close();

	$name = 'media-toolkit-icons-' . sanitize_title( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '-' . gmdate( 'Y-m-d' ) . '.zip';
	nocache_headers();
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	header( 'Content-Length: ' . filesize( $temp ) );
	readfile( $temp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Streaming the download.
	wp_delete_file( $temp );
	exit;
}

/**
 * Import icons from an uploaded ZIP file.
 */
function wpmt_handle_icons_import() {
	wpmt_verify_request( 'wpmt_icons_import' );
	if ( ! wpmt_icons_zip_supported() ) {
		wpmt_redirect( 'icons', 'icons_error_zip', 'transfer' );
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified above; checked below.
	$upload = isset( $_FILES['icons_zip'] ) ? $_FILES['icons_zip'] : array();
	$zip    = new ZipArchive();
	if ( empty( $upload['tmp_name'] ) || UPLOAD_ERR_OK !== (int) $upload['error'] || ! is_uploaded_file( $upload['tmp_name'] )
		|| 'zip' !== strtolower( pathinfo( (string) $upload['name'], PATHINFO_EXTENSION ) )
		|| true !== $zip->open( $upload['tmp_name'] ) ) {
		wpmt_redirect( 'icons', 'icons_error_import_file', 'transfer' );
	}

	$list = wpmt_icons_zip_list( $zip );
	if ( is_wp_error( $list ) ) {
		$zip->close();
		wpmt_icons_save_report( 0, array( '' => $list->get_error_message() ) );
		wpmt_redirect( 'icons', '', 'transfer' );
	}

	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- May be disabled by the host.
	}
	$added   = 0;
	$refused = array();
	$cleaned = array();
	$sets    = array();
	foreach ( $list as $icon ) {
		$label = $icon['set'] . '/' . wp_basename( $icon['entry'] );
		if ( ! isset( $sets[ $icon['set'] ] ) ) {
			$sets[ $icon['set'] ] = wpmt_icons_set_by_name( $icon['set'] );
		}
		if ( is_wp_error( $sets[ $icon['set'] ] ) ) {
			$refused[ $label ] = $sets[ $icon['set'] ]->get_error_message();
			continue;
		}
		if ( wpmt_svg_is_svg_name( $icon['entry'] ) && ! current_user_can( wpmt_svg_capability() ) ) {
			$refused[ $label ] = __( 'Only administrators can add SVG files.', 'wp-media-toolkit' );
			continue;
		}

		// Read at most one byte more than allowed: a ZIP can lie about its sizes.
		$content = (string) $zip->getFromName( $icon['entry'], WPMT_SVG_MAX_BYTES + 1 );
		if ( '' === $content || strlen( $content ) > WPMT_SVG_MAX_BYTES ) {
			$refused[ $label ] = __( 'Empty, or larger than 2 MB.', 'wp-media-toolkit' );
			continue;
		}
		$temp = wp_tempnam( wp_basename( $icon['entry'] ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Temporary file.
		if ( ! $temp || false === file_put_contents( $temp, $content ) ) {
			$refused[ $label ] = __( 'Could not be read from the ZIP file.', 'wp-media-toolkit' );
			continue;
		}
		$result = wpmt_icons_add_file( $temp, wp_basename( $icon['entry'] ), $sets[ $icon['set'] ], $icon['title'] );
		if ( is_wp_error( $result ) ) {
			$refused[ $label ] = $result->get_error_message();
		} else {
			$added++;
			$cleaned[ $label ] = wpmt_svg_attachment_report_lines( $result );
		}
	}
	$zip->close();

	wpmt_icons_save_report( $added, $refused, array_filter( $cleaned ) );
	wpmt_redirect( 'icons', '', 'transfer' );
}

/**
 * The icons to import: from manifest.json, or from the folders in the ZIP.
 *
 * @param ZipArchive $zip Open ZIP.
 * @return array|WP_Error list of array( 'entry' => name in the ZIP, 'set' => set name, 'title' => icon name )
 */
function wpmt_icons_zip_list( $zip ) {
	$types = wpmt_icons_types();
	$total = 0;
	$list  = array();
	$names = array();

	// Every acceptable file in the ZIP, with its size checked from the ZIP's own index.
	for ( $i = 0; $i < $zip->numFiles; $i++ ) {
		$stat = $zip->statIndex( $i );
		$name = $stat ? (string) $stat['name'] : '';
		if ( '' === $name || '/' === substr( $name, -1 ) || 0 === strpos( wp_basename( $name ), '.' ) || false !== strpos( $name, '__MACOSX' ) ) {
			continue;
		}
		if ( ! isset( $types[ strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ] ) ) {
			continue;
		}
		if ( $stat['size'] > WPMT_SVG_MAX_BYTES ) {
			continue;
		}
		$total += (int) $stat['size'];
		if ( count( $names ) >= 3000 || $total > 200 * MB_IN_BYTES ) {
			return new WP_Error( 'wpmt_zip_big', __( 'The ZIP file has too many or too large files (at most 3,000 icons and 200 MB).', 'wp-media-toolkit' ) );
		}
		$names[ $name ] = true;
	}

	$manifest = $zip->locateName( 'manifest.json' ) !== false ? json_decode( (string) $zip->getFromName( 'manifest.json', 1024 * 1024 ), true ) : null;
	if ( is_array( $manifest ) && isset( $manifest['sets'] ) && is_array( $manifest['sets'] ) ) {
		foreach ( $manifest['sets'] as $set ) {
			$set_name = isset( $set['name'] ) && is_string( $set['name'] ) ? sanitize_text_field( $set['name'] ) : '';
			foreach ( isset( $set['icons'] ) && is_array( $set['icons'] ) ? $set['icons'] : array() as $icon ) {
				$entry = isset( $icon['file'] ) && is_string( $icon['file'] ) ? $icon['file'] : '';
				if ( '' === $set_name || ! isset( $names[ $entry ] ) ) {
					continue;
				}
				$list[] = array(
					'entry' => $entry,
					'set'   => $set_name,
					'title' => isset( $icon['title'] ) && is_string( $icon['title'] ) ? sanitize_text_field( $icon['title'] ) : '',
				);
			}
		}
		return $list;
	}

	foreach ( array_keys( $names ) as $entry ) {
		$folder = trim( dirname( $entry ), './' );
		$list[] = array(
			'entry' => $entry,
			'set'   => '' !== $folder ? sanitize_text_field( wp_basename( $folder ) ) : __( 'Imported icons', 'wp-media-toolkit' ),
			'title' => '',
		);
	}
	return $list;
}
