<?php
/**
 * Find leftover files (roadmap #43): is a leftover file still linked somewhere, and deleting the ticked ones.
 * Scan and results: admin/leftovers.php. Screen: admin/views/parts/tools-leftovers.php.
 *
 * Safety (owner: "never delete by name pattern alone"; same rule as #11 for turned-off sizes):
 * - only files the last scan listed can be deleted (the posted name must be in the saved results);
 * - the path must be a plain file name in a year/month folder (or the main folder), inside uploads (realpath);
 * - right before deleting, the file is checked again: owned by a Media Library item now = not deleted (and dropped from
 *   the list); its address found in post content (not revisions), custom fields, terms, settings or user meta = not
 *   deleted ("still linked"). Linked files can't be ticked on the screen either.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'WPMT_LEFTOVER_PER_PAGE', 25 );

add_action( 'admin_post_wpmt_leftovers_action', 'wpmt_handle_leftovers_action' );
add_filter( 'wpmt_admin_messages', 'wpmt_leftover_messages' );

/**
 * Where a leftover file's address is still found, in short sentences. Empty = nowhere.
 *
 * @param string $rel File relative to uploads.
 * @return string[]
 */
function wpmt_leftover_references( $rel ) {
	global $wpdb;
	$uses = array();
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Live checks; the LIKE parts are prepared by wpmt_usage_like_files().
	$posts = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type NOT IN ( 'revision', 'attachment' ) AND post_status NOT IN ( 'trash', 'auto-draft' ) AND "
		. wpmt_usage_like_files( 'post_content', array( $rel ) )
	);
	if ( $posts ) {
		/* translators: %s: number of posts or pages. */
		$uses[] = sprintf( _n( 'the content of %s post or page', 'the content of %s posts or pages', $posts, 'wp-media-toolkit' ), number_format_i18n( $posts ) );
	}
	$fields = (int) $wpdb->get_var(
		"SELECT COUNT( DISTINCT m.post_id ) FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
		WHERE p.post_type != 'revision' AND p.post_status NOT IN ( 'trash', 'auto-draft' )
		AND m.meta_key NOT IN ( '_wp_attached_file', '_wp_attachment_metadata', '_wp_attachment_backup_sizes', '_wpmt_replaced_files', '_wpmt_watermark', '_wpmt_webp' ) AND "
		. wpmt_usage_like_files( 'm.meta_value', array( $rel ) )
	);
	if ( $fields ) {
		/* translators: %s: number of posts. */
		$uses[] = sprintf( _n( 'the fields or page builder data of %s post', 'the fields or page builder data of %s posts', $fields, 'wp-media-toolkit' ), number_format_i18n( $fields ) );
	}
	$terms = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->termmeta} WHERE " . wpmt_usage_like_files( 'meta_value', array( $rel ) ) );
	if ( $terms ) {
		$uses[] = __( 'a category or tag', 'wp-media-toolkit' );
	}
	$options = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name NOT LIKE %s AND option_name NOT LIKE %s AND option_name NOT LIKE %s AND ",
			$wpdb->esc_like( '_transient_' ) . '%',
			$wpdb->esc_like( '_site_transient_' ) . '%',
			$wpdb->esc_like( 'wpmt_' ) . '%'
		) . wpmt_usage_like_files( 'option_value', array( $rel ) )
	);
	if ( $options ) {
		$uses[] = __( 'site settings (widgets, theme or plugin settings)', 'wp-media-toolkit' );
	}
	$users = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE " . wpmt_usage_like_files( 'meta_value', array( $rel ) ) );
	// phpcs:enable
	if ( $users ) {
		$uses[] = __( 'a user profile', 'wp-media-toolkit' );
	}
	return $uses;
}

/**
 * Absolute path of a listed file, after checking it is a plain file inside a scanned folder of uploads.
 *
 * @param string $rel File relative to uploads.
 * @return string Real path, or '' when it is not safe to touch.
 */
function wpmt_leftover_safe_path( $rel ) {
	if ( ! preg_match( '#^(\d{4}/\d{2}/)?[^/\\\\]+$#', $rel ) || false !== strpos( $rel, '..' ) || ! wpmt_leftover_is_candidate_name( wp_basename( $rel ) ) ) {
		return '';
	}
	$uploads = wp_upload_dir( null, false );
	$base    = realpath( $uploads['basedir'] );
	$real    = realpath( $uploads['basedir'] . '/' . $rel );
	if ( ! $base || ! $real || ! is_file( $real ) ) {
		return '';
	}
	$base = trailingslashit( wp_normalize_path( $base ) );
	$real = wp_normalize_path( $real );
	return 0 === strpos( $real, $base ) && substr( $real, strlen( $base ) ) === $rel ? $real : '';
}

/**
 * Drop files from the saved results.
 *
 * @param string[] $rels Files relative to uploads.
 */
function wpmt_leftover_forget( $rels ) {
	if ( ! $rels ) {
		return;
	}
	$data = wpmt_leftover_results();
	foreach ( $rels as $rel ) {
		$folder = false === strpos( $rel, '/' ) ? '' : dirname( $rel );
		unset( $data['folders'][ $folder ]['files'][ wp_basename( $rel ) ] );
	}
	update_option( WPMT_LEFTOVER_OPTION, $data, false );
}

/**
 * Delete the ticked files, then back to the list with the counts.
 */
function wpmt_handle_leftovers_action() {
	wpmt_verify_request( 'wpmt_leftovers_action' );

	$back   = wpmt_tab_url( 'tools', 'leftovers' );
	$listed = wpmt_leftover_list();
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each name must match a file of the saved results, then wpmt_leftover_safe_path().
	$posted = isset( $_POST['files'] ) ? array_slice( array_unique( array_map( 'strval', (array) wp_unslash( $_POST['files'] ) ) ), 0, 100 ) : array();
	if ( ! $posted ) {
		wp_safe_redirect( add_query_arg( 'wpmt_msg', 'leftovers_none', $back ) );
		exit;
	}

	$counts = array(
		'done'  => 0,
		'owned' => 0,
		'inuse' => 0,
		'fail'  => 0,
		'bytes' => 0,
	);
	$forget = array();
	foreach ( $posted as $rel ) {
		$path = isset( $listed[ $rel ] ) ? wpmt_leftover_safe_path( $rel ) : '';
		if ( '' === $path ) {
			++$counts['fail'];
			if ( isset( $listed[ $rel ] ) && ! file_exists( wp_upload_dir( null, false )['basedir'] . '/' . $rel ) ) {
				$forget[] = $rel; // Already gone.
			}
			continue;
		}
		$owned = wpmt_leftover_owned( false === strpos( $rel, '/' ) ? '' : dirname( $rel ) );
		if ( isset( $owned['names'][ wp_basename( $rel ) ] ) ) {
			++$counts['owned'];
			$forget[] = $rel;
			continue;
		}
		if ( wpmt_leftover_references( $rel ) ) {
			++$counts['inuse'];
			continue;
		}
		$bytes = (int) filesize( $path );
		wp_delete_file( $path );
		if ( file_exists( $path ) ) {
			++$counts['fail'];
			continue;
		}
		++$counts['done'];
		$counts['bytes'] += $bytes;
		$forget[]         = $rel;
	}
	wpmt_leftover_forget( $forget );

	$counts['wpmt_msg'] = 'leftovers_deleted';
	wp_safe_redirect( add_query_arg( $counts, $back ) );
	exit;
}

/**
 * Messages of the Leftover files section (counts from the address, numbers only).
 *
 * @param array $messages Messages.
 * @return array
 */
function wpmt_leftover_messages( $messages ) {
	$get = array();
	foreach ( array( 'done', 'owned', 'inuse', 'fail', 'bytes' ) as $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Numbers for a message only.
		$get[ $key ] = isset( $_GET[ $key ] ) ? absint( $_GET[ $key ] ) : 0;
	}

	$text = sprintf(
		/* translators: 1: number of files, 2: disk space, e.g. "3 MB". */
		_n( '%1$s file deleted, %2$s freed.', '%1$s files deleted, %2$s freed.', $get['done'], 'wp-media-toolkit' ),
		number_format_i18n( $get['done'] ),
		$get['bytes'] ? size_format( $get['bytes'], 1 ) : '0 B'
	);
	if ( $get['owned'] ) {
		/* translators: %s: number of files. */
		$text .= ' ' . sprintf( _n( '%s file now belongs to a Media Library item and was kept.', '%s files now belong to a Media Library item and were kept.', $get['owned'], 'wp-media-toolkit' ), number_format_i18n( $get['owned'] ) );
	}
	if ( $get['inuse'] ) {
		/* translators: %s: number of files. */
		$text .= ' ' . sprintf( _n( '%s file is still linked on your site and was kept.', '%s files are still linked on your site and were kept.', $get['inuse'], 'wp-media-toolkit' ), number_format_i18n( $get['inuse'] ) );
	}
	if ( $get['fail'] ) {
		/* translators: %s: number of files. */
		$text .= ' ' . sprintf( _n( '%s file could not be deleted (missing, not listed by the last scan, or no permission on the server).', '%s files could not be deleted (missing, not listed by the last scan, or no permission on the server).', $get['fail'], 'wp-media-toolkit' ), number_format_i18n( $get['fail'] ) );
	}

	$messages['leftovers_deleted'] = array( ( $get['owned'] || $get['inuse'] || $get['fail'] ) ? 'warning' : 'success', $text );
	$messages['leftovers_none']    = array( 'warning', __( 'Select at least one file first.', 'wp-media-toolkit' ) );
	return $messages;
}
