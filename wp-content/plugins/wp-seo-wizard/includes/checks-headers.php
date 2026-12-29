<?php
/**
 * HTTP Header Checker: categories and checks on the response headers of any address.
 *
 * Context passed to each check: wpsw_fetch_url() result (hops, final, error).
 * The final hop is always loaded when these checks run (the screen shows the error otherwise).
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Categories of the header checks.
 *
 * @return array
 */
function wpsw_header_check_categories() {
	$categories = array(
		'status'   => array(
			'label'       => __( 'Status & Redirects', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-randomize',
			'description' => __( 'What the server answers and where it sends visitors.', 'wp-seo-wizard' ),
		),
		'indexing' => array(
			'label'       => __( 'Indexing Headers', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-visibility',
			'description' => __( 'Headers that tell search engines what to do.', 'wp-seo-wizard' ),
		),
		'speed'    => array(
			'label'       => __( 'Caching & Speed', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-performance',
			'description' => __( 'Headers that make pages load faster.', 'wp-seo-wizard' ),
		),
		'security' => array(
			'label'       => __( 'Security Headers', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-shield',
			'description' => __( 'Headers that protect visitors. Good security is a trust signal.', 'wp-seo-wizard' ),
		),
	);

	/**
	 * Filters the categories of the HTTP Header Checker.
	 *
	 * @param array $categories id => array( label, icon, description ).
	 */
	return apply_filters( 'wpsw_header_check_categories', $categories );
}

/**
 * Header checks (see includes/checklist.php for the format).
 *
 * @return array
 */
function wpsw_header_checks() {
	$checks = array(
		array(
			'id'       => 'final_status',
			'category' => 'status',
			'label'    => __( 'Final status code', 'wp-seo-wizard' ),
			'callback' => 'wpsw_header_check_status',
			'help'     => __( 'Pages that should rank must answer with 200 (OK). 404 and 410 mean "gone"; 5xx are server errors.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'redirects',
			'category' => 'status',
			'label'    => __( 'Redirect chain', 'wp-seo-wizard' ),
			'callback' => 'wpsw_header_check_redirects',
			'help'     => __( 'Each redirect slows the page and loses a little ranking power. Link straight to the final address and use one permanent (301) redirect at most.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'x_robots_tag',
			'category' => 'indexing',
			'label'    => __( 'X-Robots-Tag', 'wp-seo-wizard' ),
			'callback' => 'wpsw_header_check_x_robots',
			'help'     => __( 'The X-Robots-Tag header works like the robots meta tag. "noindex" keeps the address out of search results.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'content_type',
			'category' => 'indexing',
			'label'    => __( 'Content-Type', 'wp-seo-wizard' ),
			'callback' => 'wpsw_header_check_content_type',
			'help'     => __( 'Pages should be sent as text/html with charset=UTF-8, so every character shows correctly.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'link_canonical',
			'category' => 'indexing',
			'label'    => __( 'Canonical in Link header', 'wp-seo-wizard' ),
			'callback' => 'wpsw_header_check_link_canonical',
			'help'     => '',
		),
		array(
			'id'       => 'compression',
			'category' => 'speed',
			'label'    => __( 'Compression', 'wp-seo-wizard' ),
			'callback' => 'wpsw_header_check_compression',
			'help'     => __( 'Turn on gzip or Brotli compression on the server (ask your host or use a caching plugin).', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'cache_control',
			'category' => 'speed',
			'label'    => __( 'Cache-Control', 'wp-seo-wizard' ),
			'callback' => 'wpsw_header_check_cache_control',
			'help'     => __( 'Cache-Control tells browsers and CDNs how long they may keep a copy. A page caching plugin usually sets it.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'response_time',
			'category' => 'speed',
			'label'    => __( 'Response time', 'wp-seo-wizard' ),
			'callback' => 'wpsw_header_check_time',
			'help'     => __( 'A slow server hurts rankings and visitors. Use page caching and good hosting.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'hsts',
			'category' => 'security',
			'label'    => __( 'Strict-Transport-Security (HSTS)', 'wp-seo-wizard' ),
			'callback' => 'wpsw_header_check_hsts',
			'help'     => __( 'HSTS makes browsers always use https://. Add it only when the whole site works on https://.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'nosniff',
			'category' => 'security',
			'label'    => __( 'X-Content-Type-Options', 'wp-seo-wizard' ),
			'callback' => 'wpsw_header_check_nosniff',
			'help'     => __( 'Set "X-Content-Type-Options: nosniff" so browsers do not guess file types.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'framing',
			'category' => 'security',
			'label'    => __( 'Protection against framing', 'wp-seo-wizard' ),
			'callback' => 'wpsw_header_check_framing',
			'help'     => __( 'Set "X-Frame-Options: SAMEORIGIN" or a Content-Security-Policy with frame-ancestors, so other sites cannot show your pages inside theirs.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'referrer_policy',
			'category' => 'security',
			'label'    => __( 'Referrer-Policy', 'wp-seo-wizard' ),
			'callback' => 'wpsw_header_check_referrer',
			'help'     => __( '"strict-origin-when-cross-origin" is a good choice: other sites still see visits came from your domain.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'server_info',
			'category' => 'security',
			'label'    => __( 'Software versions hidden', 'wp-seo-wizard' ),
			'callback' => 'wpsw_header_check_server_info',
			'help'     => __( 'Server and X-Powered-By headers with version numbers help attackers. Ask your host to hide the versions.', 'wp-seo-wizard' ),
		),
	);

	/**
	 * Filters the checks of the HTTP Header Checker.
	 *
	 * @param array $checks See includes/checklist.php.
	 */
	return apply_filters( 'wpsw_header_checks', $checks );
}

/*
 * ------------------------------------------------------------------
 * Check callbacks. $fetch = wpsw_fetch_url() result.
 * ------------------------------------------------------------------
 */

/**
 * Final status code.
 *
 * @param array $fetch Fetch result.
 * @return array
 */
function wpsw_header_check_status( $fetch ) {
	$code = $fetch['final']['code'];
	/* translators: 1: HTTP status code, 2: status text. */
	$text = sprintf( __( '%1$d %2$s', 'wp-seo-wizard' ), $code, $fetch['final']['message'] );
	if ( 200 === $code ) {
		return wpsw_result( 'pass', $text );
	}
	return wpsw_result( $code >= 500 || $code < 200 ? 'fail' : 'warning', $text );
}

/**
 * Number and type of redirects.
 *
 * @param array $fetch Fetch result.
 * @return array
 */
function wpsw_header_check_redirects( $fetch ) {
	$hops = count( $fetch['hops'] ) - 1;
	if ( 0 === $hops ) {
		return wpsw_result( 'pass', __( 'No redirects.', 'wp-seo-wizard' ) );
	}
	$temporary = 0;
	foreach ( array_slice( $fetch['hops'], 0, -1 ) as $hop ) {
		if ( in_array( $hop['code'], array( 302, 303, 307 ), true ) ) {
			++$temporary;
		}
	}
	/* translators: %d: number of redirects. */
	$text = sprintf( _n( '%d redirect.', '%d redirects.', $hops, 'wp-seo-wizard' ), $hops );
	if ( $temporary ) {
		/* translators: %d: number of temporary redirects. */
		$text .= ' ' . sprintf( _n( '%d of them is temporary (302/303/307); use 301 for moved pages.', '%d of them are temporary (302/303/307); use 301 for moved pages.', $temporary, 'wp-seo-wizard' ), $temporary );
	}
	if ( $hops > 2 ) {
		return wpsw_result( 'fail', $text );
	}
	return wpsw_result( ( 1 === $hops && ! $temporary ) ? 'pass' : 'warning', $text );
}

/**
 * X-Robots-Tag.
 *
 * @param array $fetch Fetch result.
 * @return array
 */
function wpsw_header_check_x_robots( $fetch ) {
	$value = wpsw_header( $fetch['final']['headers'], 'x-robots-tag' );
	if ( '' === $value ) {
		return wpsw_result( 'pass', __( 'Not set (the page may be indexed).', 'wp-seo-wizard' ) );
	}
	return wpsw_result( wpsw_is_noindex( $value ) ? 'fail' : 'info', $value );
}

/**
 * Content-Type with charset.
 *
 * @param array $fetch Fetch result.
 * @return array
 */
function wpsw_header_check_content_type( $fetch ) {
	$value = wpsw_header( $fetch['final']['headers'], 'content-type' );
	if ( '' === $value ) {
		return wpsw_result( 'warning', __( 'Not set.', 'wp-seo-wizard' ) );
	}
	if ( false !== stripos( $value, 'text/html' ) && false === stripos( $value, 'charset' ) ) {
		/* translators: %s: header value. */
		return wpsw_result( 'warning', sprintf( __( '%s (no charset)', 'wp-seo-wizard' ), $value ) );
	}
	return wpsw_result( 'pass', $value );
}

/**
 * Canonical sent in a Link header (information only).
 *
 * @param array $fetch Fetch result.
 * @return array|null
 */
function wpsw_header_check_link_canonical( $fetch ) {
	$value = wpsw_header( $fetch['final']['headers'], 'link' );
	if ( ! preg_match( '/<([^>]+)>\s*;[^,]*rel="?canonical"?/i', $value, $m ) ) {
		return null;
	}
	/* translators: %s: address. */
	return wpsw_result( 'info', sprintf( __( 'Canonical: %s', 'wp-seo-wizard' ), $m[1] ) );
}

/**
 * Content-Encoding.
 *
 * @param array $fetch Fetch result.
 * @return array
 */
function wpsw_header_check_compression( $fetch ) {
	$value = strtolower( wpsw_header( $fetch['final']['headers'], 'content-encoding' ) );
	if ( preg_match( '/\b(gzip|br|zstd|deflate)\b/', $value ) ) {
		return wpsw_result( 'pass', $value );
	}
	return wpsw_result( 'warning', __( 'Not compressed.', 'wp-seo-wizard' ) );
}

/**
 * Cache-Control.
 *
 * @param array $fetch Fetch result.
 * @return array
 */
function wpsw_header_check_cache_control( $fetch ) {
	$value = wpsw_header( $fetch['final']['headers'], 'cache-control' );
	if ( '' === $value ) {
		return wpsw_result( 'warning', __( 'Not set.', 'wp-seo-wizard' ) );
	}
	return wpsw_result( 'info', $value );
}

/**
 * Response time of the final address.
 *
 * @param array $fetch Fetch result.
 * @return array
 */
function wpsw_header_check_time( $fetch ) {
	$time = $fetch['final']['time'];
	/* translators: %s: seconds. */
	$text = sprintf( __( '%s seconds', 'wp-seo-wizard' ), number_format_i18n( $time, 2 ) );
	if ( $time <= 0.8 ) {
		return wpsw_result( 'pass', $text );
	}
	return wpsw_result( $time <= 2 ? 'warning' : 'fail', $text );
}

/**
 * HSTS on https addresses.
 *
 * @param array $fetch Fetch result.
 * @return array|null
 */
function wpsw_header_check_hsts( $fetch ) {
	if ( 0 !== stripos( $fetch['final']['url'], 'https://' ) ) {
		return null;
	}
	$value = wpsw_header( $fetch['final']['headers'], 'strict-transport-security' );
	return '' === $value
		? wpsw_result( 'warning', __( 'Not set.', 'wp-seo-wizard' ) )
		: wpsw_result( 'pass', $value );
}

/**
 * X-Content-Type-Options: nosniff.
 *
 * @param array $fetch Fetch result.
 * @return array
 */
function wpsw_header_check_nosniff( $fetch ) {
	$value = wpsw_header( $fetch['final']['headers'], 'x-content-type-options' );
	return 'nosniff' === strtolower( trim( $value ) )
		? wpsw_result( 'pass', $value )
		: wpsw_result( 'warning', '' === $value ? __( 'Not set.', 'wp-seo-wizard' ) : $value );
}

/**
 * X-Frame-Options or CSP frame-ancestors.
 *
 * @param array $fetch Fetch result.
 * @return array
 */
function wpsw_header_check_framing( $fetch ) {
	$xfo = wpsw_header( $fetch['final']['headers'], 'x-frame-options' );
	$csp = wpsw_header( $fetch['final']['headers'], 'content-security-policy' );
	if ( '' !== $xfo ) {
		/* translators: %s: header value. */
		return wpsw_result( 'pass', sprintf( __( 'X-Frame-Options: %s', 'wp-seo-wizard' ), $xfo ) );
	}
	if ( false !== stripos( $csp, 'frame-ancestors' ) ) {
		return wpsw_result( 'pass', __( 'Content-Security-Policy sets frame-ancestors.', 'wp-seo-wizard' ) );
	}
	return wpsw_result( 'warning', __( 'Not set.', 'wp-seo-wizard' ) );
}

/**
 * Referrer-Policy.
 *
 * @param array $fetch Fetch result.
 * @return array
 */
function wpsw_header_check_referrer( $fetch ) {
	$value = wpsw_header( $fetch['final']['headers'], 'referrer-policy' );
	if ( '' === $value ) {
		return wpsw_result( 'info', __( 'Not set (browsers use "strict-origin-when-cross-origin").', 'wp-seo-wizard' ) );
	}
	if ( preg_match( '/\b(no-referrer|same-origin)\b/i', $value ) && false === stripos( $value, 'when' ) ) {
		/* translators: %s: header value. */
		return wpsw_result( 'warning', sprintf( __( '%s: other sites will not see that visits came from you.', 'wp-seo-wizard' ), $value ) );
	}
	return wpsw_result( 'pass', $value );
}

/**
 * Server / X-Powered-By show version numbers.
 *
 * @param array $fetch Fetch result.
 * @return array
 */
function wpsw_header_check_server_info( $fetch ) {
	$shown = array();
	foreach ( array( 'server', 'x-powered-by' ) as $name ) {
		$value = wpsw_header( $fetch['final']['headers'], $name );
		if ( preg_match( '/\d+\.\d+/', $value ) ) {
			$shown[] = $value;
		}
	}
	if ( $shown ) {
		/* translators: %s: header values. */
		return wpsw_result( 'warning', sprintf( __( 'Versions shown: %s', 'wp-seo-wizard' ), implode( '; ', $shown ) ) );
	}
	return wpsw_result( 'pass', __( 'No version numbers in Server or X-Powered-By.', 'wp-seo-wizard' ) );
}
