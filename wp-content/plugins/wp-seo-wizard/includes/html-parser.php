<?php
/**
 * Read the SEO data out of an HTML page (title, meta tags, links, headings, images, structured data).
 *
 * Uses PHP's DOM extension. Result of wpsw_parse_html():
 *   array(
 *     'title'      => first <title> text,      'title_count' => number of <title> tags,
 *     'lang'       => <html lang="">,
 *     'meta'       => name/property => array( content, ... ) (names lowercase, e.g. 'description', 'og:title'),
 *     'charset'    => <meta charset>,
 *     'canonical'  => array( href, ... ),
 *     'hreflang'   => array( array( 'lang', 'href' ), ... ),
 *     'icons'      => array( href, ... ),
 *     'headings'   => array( array( 'level' => 1-6, 'text' ), ... ) in page order,
 *     'images'     => array( 'total', 'missing_alt' => count, 'empty_alt' => count, 'missing_list' => array( src, ... ) ),
 *     'links'      => array( 'internal' => count, 'external' => count, 'nofollow' => count ),
 *     'schema'     => array( 'types' => array( '@type', ... ), 'blocks' => count, 'invalid' => count ),
 *     'word_count' => words in visible text (approximate),
 *   )
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Can pages be read? (needs PHP's DOM extension).
 *
 * @return bool
 */
function wpsw_can_parse_html() {
	return class_exists( 'DOMDocument' );
}

/**
 * Parse an HTML string (see file header for the result).
 *
 * @param string $html     HTML.
 * @param string $base_url Address of the page, to tell internal from external links.
 * @return array
 */
function wpsw_parse_html( $html, $base_url = '' ) {
	$data = array(
		'title'       => '',
		'title_count' => 0,
		'lang'        => '',
		'meta'        => array(),
		'charset'     => '',
		'canonical'   => array(),
		'hreflang'    => array(),
		'icons'       => array(),
		'headings'    => array(),
		'images'      => array(
			'total'        => 0,
			'missing_alt'  => 0,
			'empty_alt'    => 0,
			'missing_list' => array(),
		),
		'links'       => array(
			'internal' => 0,
			'external' => 0,
			'nofollow' => 0,
		),
		'schema'      => array(
			'types'   => array(),
			'blocks'  => 0,
			'invalid' => 0,
		),
		'word_count'  => 0,
	);

	if ( '' === trim( (string) $html ) || ! wpsw_can_parse_html() ) {
		return $data;
	}

	$dom      = new DOMDocument();
	$previous = libxml_use_internal_errors( true );
	// The XML declaration makes DOMDocument read the page as UTF-8.
	$dom->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );

	$html_tag = $dom->getElementsByTagName( 'html' )->item( 0 );
	if ( $html_tag ) {
		$data['lang'] = trim( $html_tag->getAttribute( 'lang' ) );
	}

	$titles              = $dom->getElementsByTagName( 'title' );
	$data['title_count'] = $titles->length;
	if ( $titles->length ) {
		$data['title'] = wpsw_clean_text( $titles->item( 0 )->textContent );
	}

	foreach ( $dom->getElementsByTagName( 'meta' ) as $meta ) {
		if ( $meta->hasAttribute( 'charset' ) ) {
			$data['charset'] = $meta->getAttribute( 'charset' );
			continue;
		}
		$key = $meta->getAttribute( 'name' );
		if ( '' === $key ) {
			$key = $meta->getAttribute( 'property' );
		}
		if ( '' === $key ) {
			$key = $meta->getAttribute( 'http-equiv' );
		}
		if ( '' !== $key ) {
			$data['meta'][ strtolower( trim( $key ) ) ][] = trim( $meta->getAttribute( 'content' ) );
		}
	}

	foreach ( $dom->getElementsByTagName( 'link' ) as $link ) {
		$rel  = strtolower( ' ' . $link->getAttribute( 'rel' ) . ' ' );
		$href = trim( $link->getAttribute( 'href' ) );
		if ( false !== strpos( $rel, ' canonical ' ) ) {
			$data['canonical'][] = $href;
		} elseif ( false !== strpos( $rel, ' alternate ' ) && $link->hasAttribute( 'hreflang' ) ) {
			$data['hreflang'][] = array(
				'lang' => $link->getAttribute( 'hreflang' ),
				'href' => $href,
			);
		} elseif ( false !== strpos( $rel, ' icon ' ) ) {
			$data['icons'][] = $href;
		}
	}

	$xpath = new DOMXPath( $dom );
	foreach ( $xpath->query( '//h1|//h2|//h3|//h4|//h5|//h6' ) as $heading ) {
		$data['headings'][] = array(
			'level' => (int) substr( $heading->nodeName, 1 ),
			'text'  => wpsw_clean_text( $heading->textContent ),
		);
	}

	foreach ( $dom->getElementsByTagName( 'img' ) as $img ) {
		++$data['images']['total'];
		if ( ! $img->hasAttribute( 'alt' ) ) {
			++$data['images']['missing_alt'];
			if ( count( $data['images']['missing_list'] ) < 20 ) {
				$data['images']['missing_list'][] = $img->getAttribute( 'src' );
			}
		} elseif ( '' === trim( $img->getAttribute( 'alt' ) ) ) {
			++$data['images']['empty_alt'];
		}
	}

	$host = strtolower( (string) wp_parse_url( $base_url ? $base_url : home_url(), PHP_URL_HOST ) );
	foreach ( $dom->getElementsByTagName( 'a' ) as $anchor ) {
		$href = trim( $anchor->getAttribute( 'href' ) );
		if ( '' === $href || '#' === $href[0] || preg_match( '#^(mailto|tel|javascript):#i', $href ) ) {
			continue;
		}
		$link_host = strtolower( (string) wp_parse_url( $href, PHP_URL_HOST ) );
		if ( '' === $link_host || $link_host === $host ) {
			++$data['links']['internal'];
		} else {
			++$data['links']['external'];
		}
		if ( false !== stripos( $anchor->getAttribute( 'rel' ), 'nofollow' ) ) {
			++$data['links']['nofollow'];
		}
	}

	foreach ( $xpath->query( '//script[@type="application/ld+json"]' ) as $script ) {
		++$data['schema']['blocks'];
		$json = json_decode( trim( $script->textContent ), true );
		if ( null === $json ) {
			++$data['schema']['invalid'];
			continue;
		}
		$data['schema']['types'] = array_merge( $data['schema']['types'], wpsw_schema_types( $json ) );
	}
	$data['schema']['types'] = array_values( array_unique( $data['schema']['types'] ) );

	// Visible text: the body without scripts, styles and templates.
	$body = $dom->getElementsByTagName( 'body' )->item( 0 );
	if ( $body ) {
		foreach ( iterator_to_array( $xpath->query( './/script|.//style|.//noscript|.//template', $body ) ) as $node ) {
			$node->parentNode->removeChild( $node );
		}
		$data['word_count'] = wpsw_word_count( $body->textContent );
	}

	return $data;
}

/**
 * All "@type" values in a JSON-LD block (also inside "@graph" and nested items).
 *
 * @param mixed $json Decoded JSON.
 * @return array
 */
function wpsw_schema_types( $json ) {
	$types = array();
	if ( ! is_array( $json ) ) {
		return $types;
	}
	if ( isset( $json['@type'] ) ) {
		$types = array_merge( $types, array_map( 'strval', (array) $json['@type'] ) );
	}
	foreach ( $json as $value ) {
		if ( is_array( $value ) ) {
			$types = array_merge( $types, wpsw_schema_types( $value ) );
		}
	}
	return $types;
}

/**
 * Collapse white space in a text.
 *
 * @param string $text Text.
 * @return string
 */
function wpsw_clean_text( $text ) {
	return trim( (string) preg_replace( '/\s+/u', ' ', (string) $text ) );
}

/**
 * Approximate number of words in a text (works for any language that separates words with spaces).
 *
 * @param string $text Plain text.
 * @return int
 */
function wpsw_word_count( $text ) {
	$text = wpsw_clean_text( html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) );
	if ( '' === $text ) {
		return 0;
	}
	return count( preg_split( '/\s+/u', $text ) );
}

/**
 * First value of a meta tag from wpsw_parse_html(), or ''.
 *
 * @param array  $data Parsed page.
 * @param string $name Meta name/property, lowercase (e.g. 'description', 'og:image').
 * @return string
 */
function wpsw_meta( $data, $name ) {
	return isset( $data['meta'][ $name ][0] ) ? $data['meta'][ $name ][0] : '';
}
