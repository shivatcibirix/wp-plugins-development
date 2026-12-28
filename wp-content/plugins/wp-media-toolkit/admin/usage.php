<?php
/**
 * Where is an image used? Shared by Tools > Duplicate images (admin/duplicates.php) and Tools > Unused images (admin/unused.php).
 *
 * wpmt_usage_find( $id ) returns short sentences, one per kind of use; empty = not found anywhere. Searched:
 * - featured image (_thumbnail_id) of any post type (WooCommerce product and variation images included);
 * - post content of every post type except revisions/attachments (posts, pages, reusable blocks, templates, navigation...),
 *   drafts included: "wp-image-{ID}", block attributes "id"/"mediaId", gallery shortcodes and blocks (ids / include), and the
 *   address of any of the image's files (every size, the unscaled original, older edited and replaced versions);
 * - custom fields: the file address (also JSON-escaped, e.g. page builders), a public field whose value is the ID (e.g. ACF),
 *   WooCommerce product galleries;
 * - categories/tags (term meta: thumbnail/image/logo/icon/banner/background keys, or the address);
 * - site settings (options, not transients): the address, image widgets, block widgets;
 * - profile pictures (user meta with "avatar" in the key);
 * - site logo, icon, header and background;
 * - a [gallery] without ids in the post the image was uploaded to (it shows all images uploaded to that post).
 *
 * Not found (said in the readme): images used only by code (theme files, CSS), by plugins that store them in their own
 * tables, or outside this site (newsletters, other sites). Matching errs on the safe side: an unrelated match makes an
 * image "used", never the other way round.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Every file of an image, relative to the uploads folder: main file, unscaled original, sizes, older edited versions
 * (WordPress' image editor) and files kept by Replace file.
 *
 * @param int $attachment_id Attachment ID.
 * @return string[]
 */
function wpmt_usage_files( $attachment_id ) {
	$main = (string) get_post_meta( $attachment_id, '_wp_attached_file', true );
	if ( '' === $main ) {
		return array();
	}
	$dir   = dirname( $main );
	$dir   = '.' === $dir ? '' : trailingslashit( $dir );
	$names = array( wp_basename( $main ) );

	$meta = wp_get_attachment_metadata( $attachment_id );
	if ( is_array( $meta ) ) {
		if ( ! empty( $meta['original_image'] ) ) {
			$names[] = wp_basename( $meta['original_image'] );
		}
		foreach ( ( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) ? $meta['sizes'] : array() as $size ) {
			if ( ! empty( $size['file'] ) ) {
				$names[] = wp_basename( $size['file'] );
			}
		}
	}
	$backups = get_post_meta( $attachment_id, '_wp_attachment_backup_sizes', true );
	foreach ( is_array( $backups ) ? $backups : array() as $backup ) {
		if ( is_array( $backup ) && ! empty( $backup['file'] ) ) {
			$names[] = wp_basename( $backup['file'] );
		}
	}

	$files = array();
	foreach ( array_unique( $names ) as $name ) {
		$files[] = $dir . $name;
	}
	$replaced = get_post_meta( $attachment_id, '_wpmt_replaced_files', true );
	foreach ( is_array( $replaced ) ? $replaced : array() as $file ) {
		if ( is_string( $file ) && '' !== $file ) {
			$files[] = ltrim( $file, '/' );
		}
	}
	return array_values( array_unique( $files ) );
}

/**
 * SQL "( column LIKE '%/2026/12/photo.jpg%' OR ... )" for every file, plain and JSON-escaped ("\/2026\/12\/...").
 * A leading "/" keeps "photo.jpg" from matching "myphoto.jpg".
 *
 * @param string   $column Column name (fixed text from this file, never user input).
 * @param string[] $files  Files relative to uploads (wpmt_usage_files()).
 * @return string Prepared SQL, or '' when there are no files.
 */
function wpmt_usage_like_files( $column, $files ) {
	global $wpdb;
	$parts = array();
	foreach ( $files as $file ) {
		foreach ( array_unique( array( '/' . $file, str_replace( '/', '\/', '/' . $file ) ) ) as $needle ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $column is a fixed column name.
			$parts[] = $wpdb->prepare( "{$column} LIKE %s", '%' . $wpdb->esc_like( $needle ) . '%' );
		}
	}
	return $parts ? '( ' . implode( ' OR ', $parts ) . ' )' : '';
}

/**
 * IDs of posts whose content shows the image.
 *
 * @param int      $attachment_id Attachment ID.
 * @param string[] $files         Files relative to uploads.
 * @return int[]
 */
function wpmt_usage_content_posts( $attachment_id, $files ) {
	global $wpdb;
	$id      = (int) $attachment_id;
	$filter  = "post_type NOT IN ( 'revision', 'attachment' ) AND post_status NOT IN ( 'trash', 'auto-draft' )";
	$needles = array( 'wp-image-' . $id . '"', 'wp-image-' . $id . ' ', '"id":' . $id . ',', '"id":' . $id . '}', '"mediaId":' . $id . ',', '"mediaId":' . $id . '}' );
	$parts   = array();
	foreach ( $needles as $needle ) {
		$parts[] = $wpdb->prepare( 'post_content LIKE %s', '%' . $wpdb->esc_like( $needle ) . '%' );
	}
	$by_file = wpmt_usage_like_files( 'post_content', $files );
	if ( '' !== $by_file ) {
		$parts[] = $by_file;
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Live check; every part is prepared above.
	$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE {$filter} AND ( " . implode( ' OR ', $parts ) . ' ) LIMIT 1000' );

	// Galleries list IDs: [gallery ids="1,2,3"] / include="..." and the older gallery block {"ids":[1,2,3]}.
	$candidates = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT ID, post_content FROM {$wpdb->posts} WHERE {$filter}
			AND ( post_content LIKE %s OR post_content LIKE %s ) AND post_content LIKE %s LIMIT 500",
			'%[gallery%',
			'%"ids":[%',
			'%' . $wpdb->esc_like( (string) $id ) . '%'
		)
	);
	// phpcs:enable
	foreach ( $candidates as $post ) {
		if ( preg_match_all( '/\[gallery\b[^\]]*?\b(?:ids|include)\s*=\s*["\']?([\d,\s]+)|"ids"\s*:\s*\[([\d,\s]+)\]/i', $post->post_content, $found, PREG_SET_ORDER ) ) {
			foreach ( $found as $match ) {
				$list = isset( $match[2] ) && '' !== $match[2] ? $match[2] : $match[1];
				if ( in_array( $id, array_map( 'intval', explode( ',', $list ) ), true ) ) {
					$ids[] = $post->ID;
					break;
				}
			}
		}
	}
	return array_values( array_unique( array_map( 'intval', $ids ) ) );
}

/**
 * Does the post the image was uploaded to show a [gallery] without a list of IDs (= all its uploaded images)?
 *
 * @param int $attachment_id Attachment ID.
 * @return int Parent post ID, or 0.
 */
function wpmt_usage_parent_gallery( $attachment_id ) {
	$parent = (int) wp_get_post_parent_id( $attachment_id );
	if ( ! $parent || in_array( get_post_status( $parent ), array( 'trash', 'auto-draft', false ), true ) ) {
		return 0;
	}
	$content = (string) get_post_field( 'post_content', $parent, 'raw' );
	if ( preg_match_all( '/\[gallery\b([^\]]*)\]/i', $content, $found ) ) {
		foreach ( $found[1] as $attributes ) {
			if ( ! preg_match( '/\b(?:ids|include|id)\s*=/i', $attributes ) ) {
				return $parent;
			}
		}
	}
	return 0;
}

/**
 * Where an image is used, in short sentences. Empty = not found anywhere (see the file header for what is searched).
 *
 * @param int $attachment_id Attachment ID.
 * @return string[]
 */
function wpmt_usage_find( $attachment_id ) {
	global $wpdb;
	$id    = (int) $attachment_id;
	$files = wpmt_usage_files( $id );
	$uses  = array();

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Live checks; values are prepared, column names are fixed.
	$featured = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
			WHERE m.meta_key = '_thumbnail_id' AND m.meta_value = %s AND p.post_type != 'revision' AND p.post_status NOT IN ( 'trash', 'auto-draft' )",
			(string) $id
		)
	);
	if ( $featured ) {
		/* translators: %s: number of posts. */
		$uses[] = sprintf( _n( 'Featured image of %s post or product', 'Featured image of %s posts or products', $featured, 'wp-media-toolkit' ), number_format_i18n( $featured ) );
	}

	$content = count( wpmt_usage_content_posts( $id, $files ) );
	if ( $content ) {
		/* translators: %s: number of posts or pages. */
		$uses[] = sprintf( _n( 'Found in the content of %s post or page', 'Found in the content of %s posts or pages', $content, 'wp-media-toolkit' ), number_format_i18n( $content ) );
	}

	$gallery_parent = wpmt_usage_parent_gallery( $id );
	if ( $gallery_parent ) {
		/* translators: %s: post title. */
		$uses[] = sprintf( __( 'Shown by the gallery of "%s"', 'wp-media-toolkit' ), get_the_title( $gallery_parent ) );
	}

	// Custom fields of other posts.
	$by_file = wpmt_usage_like_files( 'm.meta_value', $files );
	$fields  = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT( DISTINCT m.post_id ) FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
			WHERE m.post_id != %d AND p.post_type != 'revision' AND p.post_status NOT IN ( 'trash', 'auto-draft' )
			AND m.meta_key NOT IN ( '_wp_attached_file', '_wp_attachment_metadata', '_wp_attachment_backup_sizes', '_thumbnail_id', '_wpmt_replaced_files', '_wpmt_watermark', '_wpmt_webp', '_wpmt_hash', '_edit_lock', '_edit_last' )
			AND ( ( m.meta_key NOT LIKE %s AND m.meta_value = %s ) OR ( m.meta_key = '_product_image_gallery' AND FIND_IN_SET( %s, m.meta_value ) )" . ( '' !== $by_file ? ' OR ' . $by_file : '' ) . ' )',
			$id,
			$wpdb->esc_like( '_' ) . '%',
			(string) $id,
			(string) $id
		)
	);
	if ( $fields ) {
		/* translators: %s: number of posts. */
		$uses[] = sprintf( _n( 'Used in the fields or page builder data of %s post', 'Used in the fields or page builder data of %s posts', $fields, 'wp-media-toolkit' ), number_format_i18n( $fields ) );
	}

	// Categories, tags and other terms.
	$key_parts = array();
	foreach ( array( 'thumbnail', 'image', 'img', 'logo', 'icon', 'banner', 'background' ) as $word ) {
		$key_parts[] = $wpdb->prepare( 'meta_key LIKE %s', '%' . $wpdb->esc_like( $word ) . '%' );
	}
	$by_file = wpmt_usage_like_files( 'meta_value', $files );
	$terms   = (int) $wpdb->get_var(
		$wpdb->prepare( "SELECT COUNT( DISTINCT term_id ) FROM {$wpdb->termmeta} WHERE ( meta_value = %s AND ( " . implode( ' OR ', $key_parts ) . ' ) )', (string) $id )
		. ( '' !== $by_file ? ' OR ' . $by_file : '' )
	);
	if ( $terms ) {
		/* translators: %s: number of categories or tags. */
		$uses[] = sprintf( _n( 'Image of %s category or tag', 'Image of %s categories or tags', $terms, 'wp-media-toolkit' ), number_format_i18n( $terms ) );
	}

	// Site settings: widgets, theme settings, plugin settings (not cached data).
	$by_file = wpmt_usage_like_files( 'option_value', $files );
	$options = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options}
			WHERE option_name NOT LIKE %s AND option_name NOT LIKE %s AND option_name NOT LIKE %s AND option_name != 'cron'
			AND ( option_value LIKE %s OR option_value LIKE %s OR option_value LIKE %s" . ( '' !== $by_file ? ' OR ' . $by_file : '' ) . ' ) LIMIT 20',
			$wpdb->esc_like( '_transient_' ) . '%',
			$wpdb->esc_like( '_site_transient_' ) . '%',
			$wpdb->esc_like( 'wpmt_' ) . '%',
			'%' . $wpdb->esc_like( 'wp-image-' . $id . '"' ) . '%',
			'%' . $wpdb->esc_like( 'wp-image-' . $id . ' ' ) . '%',
			'%' . $wpdb->esc_like( '"attachment_id";i:' . $id . ';' ) . '%'
		)
	);
	if ( $options ) {
		$labels = array();
		foreach ( $options as $option ) {
			if ( 0 === strpos( $option, 'widget_' ) ) {
				$labels[] = __( 'a widget', 'wp-media-toolkit' );
			} elseif ( 0 === strpos( $option, 'theme_mods_' ) ) {
				$labels[] = __( 'theme settings', 'wp-media-toolkit' );
			} else {
				$labels[] = $option;
			}
		}
		/* translators: %s: list of settings, e.g. "a widget, theme settings". */
		$uses[] = sprintf( __( 'Used in site settings: %s', 'wp-media-toolkit' ), implode( ', ', array_unique( $labels ) ) );
	}

	// Profile pictures (avatar plugins).
	$by_file = wpmt_usage_like_files( 'meta_value', $files );
	$users   = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT( DISTINCT user_id ) FROM {$wpdb->usermeta} WHERE meta_key LIKE %s
			AND ( meta_value = %s OR meta_value LIKE %s" . ( '' !== $by_file ? ' OR ' . $by_file : '' ) . ' )',
			'%' . $wpdb->esc_like( 'avatar' ) . '%',
			(string) $id,
			'%' . $wpdb->esc_like( ';i:' . $id . ';' ) . '%'
		)
	);
	// phpcs:enable
	if ( $users ) {
		/* translators: %s: number of users. */
		$uses[] = sprintf( _n( 'Profile picture of %s user', 'Profile picture of %s users', $users, 'wp-media-toolkit' ), number_format_i18n( $users ) );
	}

	if ( in_array( $id, wpmt_watermark_site_image_ids(), true ) ) {
		$uses[] = __( 'Used as site logo, icon, header or background', 'wp-media-toolkit' );
	}
	return $uses;
}
