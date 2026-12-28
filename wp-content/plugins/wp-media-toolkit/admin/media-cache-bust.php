<?php
/**
 * Fresh image previews in the admin.
 *
 * Replace file, watermarks and Regenerate change a file but keep its address, so the browser kept showing the copy it
 * had saved earlier (e.g. the old thumbnail in Media > Library). On the screens below, preview addresses get
 * "?v={time the file last changed}": a changed file gets a new address, an unchanged one stays cached.
 *
 * Screens: Media > Library (upload.php), an image's edit screen (post.php) and the plugin's own page. Never the
 * front end, the media pop-up or the editors: addresses copied or inserted into posts stay clean. The "File URL"
 * field (wp_get_attachment_url()) is not changed either.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'current_screen', 'wpmt_cache_bust_screen' );

/**
 * Turn the fresh previews on for the screens listed above.
 *
 * @param WP_Screen $screen Current screen.
 */
function wpmt_cache_bust_screen( $screen ) {
	$on = 'upload' === $screen->id
		|| ( 'post' === $screen->base && 'attachment' === $screen->post_type )
		|| false !== strpos( (string) $screen->id, 'wpmt-media-toolkit' );
	if ( ! $on ) {
		return;
	}
	add_filter( 'wp_get_attachment_image_src', 'wpmt_cache_bust_image_src', 99 );
	add_filter( 'wp_calculate_image_srcset', 'wpmt_cache_bust_srcset', 99 );
}

/**
 * Preview address of wp_get_attachment_image_src() / wp_get_attachment_image().
 *
 * @param array|false $image array( url, width, height, is_intermediate ) or false.
 * @return array|false
 */
function wpmt_cache_bust_image_src( $image ) {
	if ( is_array( $image ) && ! empty( $image[0] ) ) {
		$image[0] = wpmt_cache_bust_url( $image[0] );
	}
	return $image;
}

/**
 * The srcset addresses of the same previews (the browser may pick one of them instead of src).
 *
 * @param array $sources Width => array( url, descriptor, value ).
 * @return array
 */
function wpmt_cache_bust_srcset( $sources ) {
	if ( ! is_array( $sources ) ) {
		return $sources;
	}
	foreach ( $sources as $key => $source ) {
		if ( is_array( $source ) && ! empty( $source['url'] ) ) {
			$sources[ $key ]['url'] = wpmt_cache_bust_url( $source['url'] );
		}
	}
	return $sources;
}

/**
 * Add "?v={file time}" to an address in the uploads folder. Other addresses, addresses that already have a query and
 * missing files are returned unchanged.
 *
 * @param string $url Address.
 * @return string
 */
function wpmt_cache_bust_url( $url ) {
	static $uploads = null;
	if ( null === $uploads ) {
		$uploads = wp_upload_dir( null, false );
	}
	$base = empty( $uploads['baseurl'] ) ? '' : trailingslashit( set_url_scheme( $uploads['baseurl'] ) );
	$test = set_url_scheme( $url );
	if ( '' === $base || 0 !== strpos( $test, $base ) || false !== strpos( $url, '?' ) ) {
		return $url;
	}
	$rel = rawurldecode( substr( $test, strlen( $base ) ) );
	if ( false !== strpos( $rel, '..' ) ) {
		return $url;
	}
	$path = trailingslashit( $uploads['basedir'] ) . $rel;
	$time = is_file( $path ) ? filemtime( $path ) : false;
	return $time ? $url . '?v=' . $time : $url;
}
