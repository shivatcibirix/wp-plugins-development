<?php
/**
 * Show WebP to visitors (roadmap #15): change image addresses in front-end pages to their WebP copy.
 *
 * How: an output buffer on front-end HTML pages. Every address of a JPEG/PNG file in the uploads folder
 * (absolute, protocol-relative or root-relative) that has an up-to-date "{file}.webp" copy next to it
 * gets ".webp" added. That covers <img src>, srcset, lazy-load attributes (data-src...), inline CSS
 * backgrounds and page-builder markup. Works on any server: no .htaccess rules.
 *
 * Not changed: <meta> and <link> tags (social share images stay JPEG/PNG), the admin, AJAX, REST API,
 * feeds, robots.txt, sitemaps, and non-HTML responses. Posts in the database are never changed, so
 * turning the setting off goes back to the original files at once.
 *
 * Setting: wpmt_settings['webp']['serve'] (see includes/webp.php). Off by default.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'template_redirect', 'wpmt_webp_serve_start', PHP_INT_MAX );

/**
 * Start the output buffer on front-end HTML pages when "Show WebP copies to visitors" is on.
 * Runs last on template_redirect, after redirects and sitemaps have been handled.
 */
function wpmt_webp_serve_start() {
	if ( ! wpmt_webp_settings()['serve'] ) {
		return;
	}
	if ( is_admin() || wp_doing_ajax() || is_feed() || is_robots() || is_trackback() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( function_exists( 'is_favicon' ) && is_favicon() ) {
		return;
	}

	/**
	 * Filters whether image addresses on this page are changed to WebP.
	 *
	 * @param bool $serve Default true.
	 */
	if ( ! apply_filters( 'wpmt_webp_serve', true ) ) {
		return;
	}

	ob_start( 'wpmt_webp_serve_buffer' );
}

/**
 * Output buffer callback: rewrite the page if it is HTML.
 *
 * @param string $html Page output.
 * @return string
 */
function wpmt_webp_serve_buffer( $html ) {
	if ( ! is_string( $html ) || '' === $html || ! wpmt_webp_is_html_response() ) {
		return $html;
	}

	$uploads = wp_get_upload_dir();
	if ( ! empty( $uploads['error'] ) ) {
		return $html;
	}
	return wpmt_webp_rewrite_html( $html, $uploads['baseurl'], $uploads['basedir'] );
}

/**
 * Is the response HTML? (No Content-Type header yet means WordPress' default, text/html.)
 *
 * @return bool
 */
function wpmt_webp_is_html_response() {
	foreach ( headers_list() as $header ) {
		if ( 0 === stripos( $header, 'content-type:' ) ) {
			return false !== stripos( $header, 'text/html' );
		}
	}
	return true;
}

/**
 * Add ".webp" to every JPEG/PNG address in the uploads folder that has an up-to-date WebP copy.
 *
 * @param string $html     HTML.
 * @param string $base_url Uploads URL, e.g. https://example.com/wp-content/uploads.
 * @param string $base_dir Uploads folder path.
 * @return string
 */
function wpmt_webp_rewrite_html( $html, $base_url, $base_dir ) {
	$base_url = untrailingslashit( $base_url );
	$base_dir = untrailingslashit( $base_dir );

	// "//example.com/wp-content/uploads" matches http://, https:// and protocol-relative addresses.
	$host_path = preg_replace( '#^https?:#i', '', $base_url );
	$path_only = (string) wp_parse_url( $base_url, PHP_URL_PATH );

	$prefixes = array( '(?:https?:)?' . preg_quote( $host_path, '#' ) );
	if ( '' !== $path_only && '/' !== $path_only ) {
		// Root-relative ("/wp-content/uploads/..."), only right after a quote, bracket, space, comma or "=".
		$prefixes[] = '(?<=[\s"\'(,=])' . preg_quote( untrailingslashit( $path_only ), '#' );
	}

	// <meta>/<link> tags are matched first and returned unchanged; then the image addresses.
	$pattern = '#<(?:meta|link)\b[^>]*>|(?:' . implode( '|', $prefixes ) . ')(/[^\s"\'()<>,?\#]+\.(?:jpe?g|png))(?![\w.])#i';

	$result = preg_replace_callback(
		$pattern,
		function ( $match ) use ( $base_dir ) {
			if ( empty( $match[1] ) ) {
				return $match[0];
			}

			$relative = rawurldecode( $match[1] );
			if ( false !== strpos( $relative, '..' ) ) {
				return $match[0];
			}

			$file = $base_dir . $relative;
			if ( ! wpmt_webp_has_fresh_copy( $file ) ) {
				return $match[0];
			}

			/**
			 * Filters the WebP address that replaces an image address in the page.
			 * Return the original address to keep it.
			 *
			 * @param string $webp_url The new address ("{address}.webp").
			 * @param string $url      The original address.
			 * @param string $file     Path of the original file.
			 */
			return (string) apply_filters( 'wpmt_webp_serve_url', $match[0] . '.webp', $match[0], $file );
		},
		$html
	);

	// On a regex error (e.g. a huge page), send the page unchanged.
	return null === $result ? $html : $result;
}

/**
 * Does this file have a WebP copy that is not older than the file itself? Cached per request.
 *
 * @param string $file Path of a JPEG/PNG file.
 * @return bool
 */
function wpmt_webp_has_fresh_copy( $file ) {
	static $cache = array();

	if ( ! isset( $cache[ $file ] ) ) {
		$webp           = $file . '.webp';
		$cache[ $file ] = is_file( $webp ) && ( ! is_file( $file ) || filemtime( $webp ) >= filemtime( $file ) );
	}
	return $cache[ $file ];
}
