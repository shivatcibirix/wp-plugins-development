<?php
/**
 * Fetch a URL for the checkers: follows redirects one hop at a time, so every hop
 * (address, status code, headers, time) can be shown.
 *
 * Only used when an administrator clicks a "Check" button; never on normal page loads.
 * Addresses on this site use wp_remote_get(); any other address uses wp_safe_remote_get(),
 * which refuses private and local network addresses.
 *
 * Result of wpsw_fetch_url():
 *   array(
 *     'hops'  => array( array( 'url', 'code', 'message', 'headers' => name => array( values ), 'time' ), ... ),
 *     'final' => last hop + 'body' (HTML/text, max WPSW_FETCH_MAX_BYTES),
 *     'error' => '' or an error message,
 *   )
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Largest response body read, in bytes.
 */
define( 'WPSW_FETCH_MAX_BYTES', 3 * MB_IN_BYTES );

/**
 * User agents the checkers can send. Key => array( label, user agent string ).
 *
 * @return array
 */
function wpsw_user_agents() {
	return array(
		'browser'   => array(
			'label' => __( 'Browser (Chrome on Windows)', 'wp-seo-wizard' ),
			'ua'    => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
		),
		'googlebot' => array(
			'label' => __( 'Googlebot (smartphone)', 'wp-seo-wizard' ),
			'ua'    => 'Mozilla/5.0 (Linux; Android 6.0.1; Nexus 5X Build/MMB29P) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
		),
		'bingbot'   => array(
			'label' => __( 'Bingbot', 'wp-seo-wizard' ),
			'ua'    => 'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)',
		),
	);
}

/**
 * Clean an address typed by the user. Adds https:// when no scheme is given.
 *
 * @param string $url Raw address.
 * @return string Clean http(s) address, or '' when it is not valid.
 */
function wpsw_clean_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	if ( ! preg_match( '#^https?://#i', $url ) ) {
		$url = 'https://' . ltrim( $url, '/' );
	}
	$url = esc_url_raw( $url, array( 'http', 'https' ) );
	return ( $url && wp_parse_url( $url, PHP_URL_HOST ) ) ? $url : '';
}

/**
 * Is this address on this WordPress site (same host as the home or site address)?
 *
 * @param string $url Address.
 * @return bool
 */
function wpsw_is_own_url( $url ) {
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	if ( '' === $host ) {
		return false;
	}
	$own = array(
		strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ),
		strtolower( (string) wp_parse_url( site_url(), PHP_URL_HOST ) ),
	);
	return in_array( $host, $own, true );
}

/**
 * Request one address without following redirects.
 *
 * @param string $url    Address.
 * @param string $ua_key Key from wpsw_user_agents().
 * @return array|WP_Error Hop array (see file header) with 'body', or an error.
 */
function wpsw_request_once( $url, $ua_key = 'browser' ) {
	$agents = wpsw_user_agents();
	$agent  = isset( $agents[ $ua_key ] ) ? $agents[ $ua_key ]['ua'] : $agents['browser']['ua'];
	$own    = wpsw_is_own_url( $url );

	$args = array(
		'timeout'             => 10,
		'redirection'         => 0,
		'user-agent'          => $agent,
		'limit_response_size' => WPSW_FETCH_MAX_BYTES,
		'headers'             => array( 'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8' ),
	);
	if ( $own ) {
		// Same rule WordPress uses for requests to itself (local sites often have self-signed certificates).
		$args['sslverify'] = apply_filters( 'https_local_ssl_verify', false );
	}

	$start    = microtime( true );
	$response = $own ? wp_remote_get( $url, $args ) : wp_safe_remote_get( $url, $args );
	$time     = microtime( true ) - $start;

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	return array(
		'url'     => $url,
		'code'    => (int) wp_remote_retrieve_response_code( $response ),
		'message' => (string) wp_remote_retrieve_response_message( $response ),
		'headers' => wpsw_normalize_headers( wp_remote_retrieve_headers( $response ) ),
		'time'    => $time,
		'body'    => (string) wp_remote_retrieve_body( $response ),
	);
}

/**
 * Fetch an address and follow up to $max_hops redirects (see file header for the result).
 *
 * @param string $url      Address (already cleaned with wpsw_clean_url()).
 * @param string $ua_key   Key from wpsw_user_agents().
 * @param int    $max_hops Most redirects to follow.
 * @return array
 */
function wpsw_fetch_url( $url, $ua_key = 'browser', $max_hops = 10 ) {
	$result = array(
		'hops'  => array(),
		'final' => null,
		'error' => '',
	);
	$seen   = array();

	for ( $i = 0; $i <= $max_hops; $i++ ) {
		$hop = wpsw_request_once( $url, $ua_key );
		if ( is_wp_error( $hop ) ) {
			$result['error'] = $hop->get_error_message();
			return $result;
		}

		$location = wpsw_header( $hop['headers'], 'location' );
		$is_redir = $hop['code'] >= 300 && $hop['code'] < 400 && '' !== $location;

		// Keep the body of the last hop only.
		if ( $is_redir ) {
			unset( $hop['body'] );
		}
		$result['hops'][] = $hop;

		if ( ! $is_redir ) {
			$result['final'] = $hop;
			return $result;
		}

		$seen[] = $url;
		$url    = WP_Http::make_absolute_url( $location, $url );
		if ( in_array( $url, $seen, true ) ) {
			$result['error'] = __( 'Redirect loop: the address redirects back to an address already visited.', 'wp-seo-wizard' );
			return $result;
		}
	}

	$result['error'] = sprintf(
		/* translators: %d: number of redirects. */
		__( 'Stopped after %d redirects.', 'wp-seo-wizard' ),
		$max_hops
	);
	return $result;
}

/**
 * Turn WordPress' header object into a plain array: lowercase name => array of values.
 *
 * @param mixed $headers Headers from wp_remote_retrieve_headers().
 * @return array
 */
function wpsw_normalize_headers( $headers ) {
	if ( is_object( $headers ) && method_exists( $headers, 'getAll' ) ) {
		$headers = $headers->getAll();
	}
	$clean = array();
	foreach ( (array) $headers as $name => $values ) {
		$clean[ strtolower( (string) $name ) ] = array_map( 'strval', (array) $values );
	}
	ksort( $clean );
	return $clean;
}

/**
 * One header value (values of repeated headers joined with ", "), or '' when missing.
 *
 * @param array  $headers Headers from wpsw_normalize_headers().
 * @param string $name    Header name, any case.
 * @return string
 */
function wpsw_header( $headers, $name ) {
	$name = strtolower( $name );
	return isset( $headers[ $name ] ) ? implode( ', ', $headers[ $name ] ) : '';
}
