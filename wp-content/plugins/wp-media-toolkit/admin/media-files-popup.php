<?php
/**
 * "Files & sizes" popup: every file of one image (original, full size, each size) with its dimensions, file size,
 * WebP copy and watermark, plus sizes that were not created or are turned off, and older size files kept on disk
 * (other dimensions, from Regenerate or Replace file; deleted with the image, includes/replaced-files.php).
 *
 * Opened by a "Files & sizes" button in the Media Library's action bar (`media_row_actions`) and in the image edit
 * screen's "Image tools" box. The table is loaded over AJAX when the popup opens (`wpmt_media_files`), so the list
 * stays fast. Without JavaScript the button opens the image's edit screen.
 * Script: admin/js/media-library.js (a native <dialog>). Styles: admin/css/media-library.css.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'media_row_actions', 'wpmt_media_files_row_action', 12, 2 );
add_action( 'wp_ajax_wpmt_media_files', 'wpmt_ajax_media_files' );

/**
 * Can the current user see the popup for this image? (Raster images, not SVG or icons.)
 *
 * @param int $attachment_id Attachment ID.
 * @return bool
 */
function wpmt_media_files_supported( $attachment_id ) {
	return current_user_can( wpmt_capability() )
		&& current_user_can( 'edit_post', $attachment_id )
		&& wp_attachment_is_image( $attachment_id )
		&& 'image/svg+xml' !== get_post_mime_type( $attachment_id )
		&& ! wpmt_icons_is_icon( $attachment_id );
}

/**
 * The "Files & sizes" button.
 *
 * @param int    $attachment_id Attachment ID.
 * @param string $class         Extra classes (e.g. 'button').
 * @return string HTML.
 */
function wpmt_media_files_link( $attachment_id, $class = '' ) {
	return sprintf(
		'<a href="%1$s" class="%2$s" data-id="%3$d" data-nonce="%4$s" data-title="%5$s" data-slot="wpmt_files">%6$s</a>',
		esc_url( (string) get_edit_post_link( $attachment_id ) ),
		esc_attr( trim( 'wpmt-files-open ' . $class ) ),
		(int) $attachment_id,
		esc_attr( wp_create_nonce( 'wpmt_media_action_' . $attachment_id ) ),
		/* translators: %s: image title. */
		esc_attr( sprintf( __( 'Files and sizes: %s', 'wp-media-toolkit' ), get_the_title( $attachment_id ) ) ),
		esc_html__( 'Files & sizes', 'wp-media-toolkit' )
	);
}

/**
 * Add the button to the Media Library list (after the watermark and WebP buttons).
 *
 * @param array   $actions Action key => link HTML.
 * @param WP_Post $post    Attachment.
 * @return array
 */
function wpmt_media_files_row_action( $actions, $post ) {
	if ( wpmt_media_files_supported( $post->ID ) ) {
		$actions['wpmt_files'] = wpmt_media_files_link( $post->ID );
	}
	return $actions;
}

/**
 * Answer the popup with its HTML.
 */
function wpmt_ajax_media_files() {
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	check_ajax_referer( 'wpmt_media_action_' . $id, 'nonce' );
	if ( ! $id || ! wpmt_media_files_supported( $id ) ) {
		wp_send_json_error( array( 'message' => __( 'The files of this image can\'t be shown.', 'wp-media-toolkit' ) ) );
	}
	wp_send_json_success( array( 'html' => wpmt_attachment_files_summary_html( $id ) . wpmt_attachment_files_html( $id ) ) );
}

/**
 * The files of an image: original (if WordPress scaled it), main file, every created size, then sizes that are
 * missing or turned off.
 *
 * @param int $attachment_id Attachment ID.
 * @return array[] Each: 'label', 'slug', 'name' (file name or ''), 'width', 'height', 'state' ('file'|'missing'|'off').
 */
function wpmt_attachment_files( $attachment_id ) {
	$meta  = wp_get_attachment_metadata( $attachment_id );
	$meta  = is_array( $meta ) ? $meta : array();
	$file  = (string) get_attached_file( $attachment_id );
	$list  = wpmt_image_sizes_list();
	$files = array();

	if ( ! empty( $meta['original_image'] ) ) {
		$info    = wp_getimagesize( path_join( dirname( $file ), $meta['original_image'] ) );
		$files[] = array(
			'label'  => __( 'Original (as uploaded)', 'wp-media-toolkit' ),
			'slug'   => '',
			'name'   => wp_basename( $meta['original_image'] ),
			'width'  => $info ? (int) $info[0] : 0,
			'height' => $info ? (int) $info[1] : 0,
			'state'  => 'file',
		);
	}
	$files[] = array(
		'label'  => ! empty( $meta['original_image'] ) ? __( 'Full size (scaled)', 'wp-media-toolkit' ) : __( 'Full size', 'wp-media-toolkit' ),
		'slug'   => 'full',
		'name'   => wp_basename( $file ),
		'width'  => isset( $meta['width'] ) ? (int) $meta['width'] : 0,
		'height' => isset( $meta['height'] ) ? (int) $meta['height'] : 0,
		'state'  => 'file',
	);

	$created = ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ? $meta['sizes'] : array();
	foreach ( $created as $slug => $size ) {
		$files[] = array(
			'label'  => isset( $list[ $slug ] ) ? $list[ $slug ]['label'] : (string) $slug,
			'slug'   => (string) $slug,
			'name'   => isset( $size['file'] ) ? wp_basename( $size['file'] ) : '',
			'width'  => isset( $size['width'] ) ? (int) $size['width'] : 0,
			'height' => isset( $size['height'] ) ? (int) $size['height'] : 0,
			'state'  => 'file',
		);
	}
	foreach ( $list as $slug => $size ) {
		if ( ! isset( $created[ $slug ] ) ) {
			$files[] = array(
				'label'  => $size['label'],
				'slug'   => (string) $slug,
				'name'   => '',
				'width'  => (int) $size['width'],
				'height' => (int) $size['height'],
				'state'  => $size['enabled'] ? 'missing' : 'off',
			);
		}
	}
	return $files;
}

/**
 * Top of the popup: thumbnail, title, file name, and the space the image's files use.
 *
 * @param int $attachment_id Attachment ID.
 * @return string HTML (escaped).
 */
function wpmt_attachment_files_summary_html( $attachment_id ) {
	$dir   = dirname( (string) get_attached_file( $attachment_id ) );
	$bytes = 0;
	$count = 0;
	$seen  = array();
	foreach ( wpmt_attachment_files( $attachment_id ) as $row ) {
		// Sizes with the same dimensions share one file: count it once.
		if ( 'file' !== $row['state'] || isset( $seen[ $row['name'] ] ) ) {
			continue;
		}
		$seen[ $row['name'] ] = true;
		$path                 = path_join( $dir, $row['name'] );
		if ( file_exists( $path ) ) {
			$bytes += (int) filesize( $path );
			$count++;
		}
	}
	$webp = wpmt_webp_summary( $attachment_id );

	$facts = array(
		sprintf(
			/* translators: 1: total file size, e.g. "1.2 MB", 2: number of files. */
			_n( '%1$s in %2$s file', '%1$s in %2$s files', $count, 'wp-media-toolkit' ),
			size_format( $bytes, 1 ),
			number_format_i18n( $count )
		),
	);
	if ( $webp['copies'] ) {
		$facts[] = sprintf(
			/* translators: 1: total size of the WebP copies, 2: number of copies, 3: bytes saved. */
			_n( 'WebP: %1$s in %2$s copy (%3$s saved)', 'WebP: %1$s in %2$s copies (%3$s saved)', $webp['copies'], 'wp-media-toolkit' ),
			size_format( $webp['after'], 1 ),
			number_format_i18n( $webp['copies'] ),
			size_format( $webp['saved'], 1 )
		);
	}

	$thumb = wp_get_attachment_image_url( $attachment_id, 'thumbnail' );
	$thumb = $thumb ? wpmt_cache_bust_url( $thumb ) : $thumb; // Loaded by AJAX: no screen, so not filtered (admin/media-cache-bust.php).
	return sprintf(
		'<div class="wpmt-files-summary">%1$s<div><strong>%2$s</strong><span>%3$s</span><span>%4$s</span></div></div>',
		$thumb ? '<img src="' . esc_url( $thumb ) . '" alt="" width="56" height="56">' : '',
		esc_html( get_the_title( $attachment_id ) ),
		esc_html( wp_basename( (string) get_attached_file( $attachment_id ) ) ),
		esc_html( implode( ' · ', $facts ) )
	);
}

/**
 * The table of files.
 *
 * @param int $attachment_id Attachment ID.
 * @return string HTML (escaped).
 */
function wpmt_attachment_files_html( $attachment_id ) {
	$file = (string) get_attached_file( $attachment_id );
	$dir  = dirname( $file );
	$base = trailingslashit( dirname( (string) wp_get_attachment_url( $attachment_id ) ) );
	$webp = wpmt_webp_summary( $attachment_id )['entries'];
	$wm   = wpmt_watermark_get_record( $attachment_id )['files'];
	$dash = '<span aria-hidden="true">&#8212;</span>';

	$html  = '<table class="widefat wpmt-files-table"><thead><tr>';
	$html .= '<th scope="col">' . esc_html__( 'Size', 'wp-media-toolkit' ) . '</th>';
	$html .= '<th scope="col">' . esc_html__( 'Dimensions', 'wp-media-toolkit' ) . '</th>';
	$html .= '<th scope="col">' . esc_html__( 'File size', 'wp-media-toolkit' ) . '</th>';
	$html .= '<th scope="col">' . esc_html__( 'WebP', 'wp-media-toolkit' ) . '</th>';
	$html .= '<th scope="col">' . esc_html__( 'Watermark', 'wp-media-toolkit' ) . '</th>';
	$html .= '<th scope="col"><span class="screen-reader-text">' . esc_html__( 'View', 'wp-media-toolkit' ) . '</span></th>';
	$html .= '</tr></thead><tbody>';

	foreach ( wpmt_attachment_files( $attachment_id ) as $row ) {
		$label = '<strong>' . esc_html( $row['label'] ) . '</strong>';
		if ( '' !== $row['slug'] && 'full' !== $row['slug'] ) {
			$label .= ' <code>' . esc_html( $row['slug'] ) . '</code>';
		}

		if ( 'file' !== $row['state'] ) {
			$text = 'off' === $row['state']
				? __( 'Turned off in Image Sizes, so it is not created.', 'wp-media-toolkit' )
				: __( 'Not created: usually because the image is smaller than this size. Regenerate creates missing sizes.', 'wp-media-toolkit' );
			$html .= sprintf(
				'<tr class="wpmt-file-%1$s"><td>%2$s</td><td>%3$s</td><td colspan="4" class="wpmt-muted">%4$s</td></tr>',
				esc_attr( $row['state'] ),
				$label,
				esc_html( wpmt_attachment_size_text( $row['width'], $row['height'] ) ),
				esc_html( $text )
			);
			continue;
		}

		$path  = path_join( $dir, $row['name'] );
		$bytes = file_exists( $path ) ? (int) filesize( $path ) : 0;

		$webp_cell = $dash;
		if ( isset( $webp[ $row['name'] ] ) ) {
			$entry     = $webp[ $row['name'] ];
			$webp_cell = ! empty( $entry['webp'] )
				? esc_html(
					sprintf(
						/* translators: 1: WebP file size, 2: percentage smaller. */
						__( '%1$s (%2$s%% smaller)', 'wp-media-toolkit' ),
						size_format( (int) $entry['webp_bytes'], 1 ),
						number_format_i18n( $entry['source_bytes'] ? round( ( $entry['source_bytes'] - $entry['webp_bytes'] ) / $entry['source_bytes'] * 100 ) : 0 )
					)
				)
				: '<span class="wpmt-muted">' . esc_html__( 'Larger, not kept', 'wp-media-toolkit' ) . '</span>';
		}
		$wm_cell = isset( $wm[ $row['name'] ] )
			? '<span class="wpmt-status wpmt-status-yes">' . esc_html__( 'Yes', 'wp-media-toolkit' ) . '</span>'
			: $dash;

		$html .= sprintf(
			'<tr><td>%1$s<span class="wpmt-file-name">%2$s</span></td><td>%3$s</td><td>%4$s</td><td>%5$s</td><td>%6$s</td><td class="wpmt-file-view">%7$s</td></tr>',
			$label,
			esc_html( $row['name'] ),
			esc_html( wpmt_attachment_size_text( $row['width'], $row['height'] ) ),
			$bytes ? esc_html( size_format( $bytes, 1 ) ) : $dash,
			$webp_cell,
			$wm_cell,
			$bytes ? sprintf(
				'<a href="%1$s" target="_blank" rel="noopener">%2$s<span class="screen-reader-text"> %3$s</span></a>',
				esc_url( $base . rawurlencode( $row['name'] ) ),
				esc_html__( 'View', 'wp-media-toolkit' ),
				/* translators: Accessibility text for a link that opens in a new tab. */
				esc_html__( '(opens in a new tab)', 'wp-media-toolkit' )
			) : ''
		);
	}

	return $html . '</tbody></table>' . wpmt_attachment_old_files_html( $attachment_id );
}

/**
 * Older size files of the image still on disk (roadmap #42), or '' when there are none.
 *
 * @param int $attachment_id Attachment ID.
 * @return string HTML (escaped).
 */
function wpmt_attachment_old_files_html( $attachment_id ) {
	$files = array_filter( wpmt_replaced_files( $attachment_id ), 'wpmt_replaced_exists' );
	if ( ! $files ) {
		return '';
	}
	$uploads = wp_upload_dir( null, false );
	$items   = '';
	foreach ( $files as $file ) {
		$items .= sprintf(
			'<li><span class="wpmt-file-name">%1$s</span> %2$s <a href="%3$s" target="_blank" rel="noopener">%4$s<span class="screen-reader-text"> %5$s</span></a></li>',
			esc_html( wp_basename( $file ) ),
			esc_html( size_format( (int) filesize( wpmt_replaced_path( $file ) ), 1 ) ),
			esc_url( trailingslashit( $uploads['baseurl'] ) . implode( '/', array_map( 'rawurlencode', explode( '/', $file ) ) ) ),
			esc_html__( 'View', 'wp-media-toolkit' ),
			/* translators: Accessibility text for a link that opens in a new tab. */
			esc_html__( '(opens in a new tab)', 'wp-media-toolkit' )
		);
	}
	return sprintf(
		'<div class="wpmt-files-old"><h3>%1$s</h3><p class="description">%2$s</p><ul>%3$s</ul></div>',
		esc_html__( 'Older size files', 'wp-media-toolkit' ),
		esc_html__( 'Made before a size changed dimensions (Regenerate or Replace file). They are kept, so pages that still show them don\'t break, and deleted together with this image, unless a post, custom field or setting still uses them.', 'wp-media-toolkit' ),
		$items
	);
}

/**
 * "1920 × 1080", "300 × any" (0 = no limit), or a dash.
 *
 * @param int $width  Width.
 * @param int $height Height.
 * @return string
 */
function wpmt_attachment_size_text( $width, $height ) {
	if ( ! $width && ! $height ) {
		return '—';
	}
	$any = __( 'any', 'wp-media-toolkit' );
	return sprintf( '%1$s × %2$s', $width ? number_format_i18n( $width ) : $any, $height ? number_format_i18n( $height ) : $any );
}
