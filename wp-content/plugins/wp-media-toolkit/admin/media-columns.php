<?php
/**
 * Media Library list view: "File size" and "Dimensions" columns (roadmap #8).
 *
 * Read-only. Values come from what WordPress already stores in _wp_attachment_metadata
 * ('filesize', 'width', 'height'). Files uploaded before WordPress 6.0 have no 'filesize',
 * so the file on disk is measured instead (nothing is saved).
 * For "-scaled" images (see Upload Rules > Large images) the original's size is shown too.
 *
 * The columns can be hidden in Screen Options. The grid view has no columns, so it is unchanged.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'manage_media_columns', 'wpmt_media_columns' );
add_action( 'manage_media_custom_column', 'wpmt_media_column_content', 10, 2 );
add_action( 'admin_enqueue_scripts', 'wpmt_media_columns_assets' );

/**
 * Add the two columns after "Author" (or after "File" if Author was removed).
 *
 * @param array $columns Column key => label.
 * @return array
 */
function wpmt_media_columns( $columns ) {
	$new = array(
		'wpmt_filesize'   => __( 'File size', 'wp-media-toolkit' ),
		'wpmt_dimensions' => __( 'Dimensions', 'wp-media-toolkit' ),
	);

	$after  = isset( $columns['author'] ) ? 'author' : 'title';
	$result = array();
	foreach ( $columns as $key => $label ) {
		$result[ $key ] = $label;
		if ( $key === $after ) {
			$result += $new;
		}
	}

	// Neither column found: add ours at the end.
	return $result + $new;
}

/**
 * Print a column's value for one file.
 *
 * @param string $column  Column key.
 * @param int    $post_id Attachment ID.
 */
function wpmt_media_column_content( $column, $post_id ) {
	if ( 'wpmt_filesize' !== $column && 'wpmt_dimensions' !== $column ) {
		return;
	}

	$meta     = wp_get_attachment_metadata( $post_id );
	$meta     = is_array( $meta ) ? $meta : array();
	$original = ! empty( $meta['original_image'] ) ? wp_get_original_image_path( $post_id ) : '';
	$original = ( $original && file_exists( $original ) ) ? $original : '';

	if ( 'wpmt_filesize' === $column ) {
		$bytes = wpmt_media_filesize( $post_id, $meta );
		wpmt_media_column_print(
			$bytes ? size_format( $bytes, 1 ) : '',
			$original ? size_format( filesize( $original ), 1 ) : ''
		);
		return;
	}

	$value = '';
	if ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
		$value = wpmt_media_dimensions( $meta['width'], $meta['height'] );
	}
	$original_value = '';
	if ( $original ) {
		$info           = wp_getimagesize( $original );
		$original_value = $info ? wpmt_media_dimensions( $info[0], $info[1] ) : '';
	}
	wpmt_media_column_print( $value, $original_value );
}

/**
 * Size in bytes of the file the site uses: from the metadata, or measured on disk.
 *
 * @param int   $post_id Attachment ID.
 * @param array $meta    Attachment metadata.
 * @return int 0 when unknown (e.g. the file is not on this server).
 */
function wpmt_media_filesize( $post_id, $meta ) {
	if ( ! empty( $meta['filesize'] ) ) {
		return (int) $meta['filesize'];
	}
	$file = get_attached_file( $post_id );
	return ( $file && file_exists( $file ) ) ? (int) filesize( $file ) : 0;
}

/**
 * "1920 × 1080".
 *
 * @param int $width  Width in px.
 * @param int $height Height in px.
 * @return string
 */
function wpmt_media_dimensions( $width, $height ) {
	return sprintf( '%1$d × %2$d', (int) $width, (int) $height );
}

/**
 * Print a value, with the original's value on a second line for scaled images.
 *
 * @param string $value    Value for the file the site uses, '' when unknown.
 * @param string $original Value for the original file, '' when there is none.
 */
function wpmt_media_column_print( $value, $original ) {
	if ( '' === $value ) {
		echo '<span aria-hidden="true">&#8212;</span><span class="screen-reader-text">' . esc_html__( 'Unknown', 'wp-media-toolkit' ) . '</span>';
		return;
	}

	echo esc_html( $value );

	if ( '' !== $original ) {
		printf(
			'<span class="wpmt-original">%s</span>',
			/* translators: %s: file size or dimensions of the original image. */
			esc_html( sprintf( __( 'Original: %s', 'wp-media-toolkit' ), $original ) )
		);
	}
}

/**
 * Column widths, on the Media Library screen only.
 *
 * @param string $hook Current admin page hook.
 */
function wpmt_media_columns_assets( $hook ) {
	if ( 'upload.php' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'wpmt-media-library', WPMT_URL . 'admin/css/media-library.css', array(), WPMT_VERSION );
}
