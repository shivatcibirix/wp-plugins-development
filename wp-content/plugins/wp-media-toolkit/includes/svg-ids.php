<?php
/**
 * SVG IDs: give every ID in an SVG a unique name, so two SVGs on one page never clash.
 *
 * Every ID on a page must be unique. Exported SVGs often reuse the same IDs (Illustrator: "a", "b", "clip-path"...),
 * and when two inline SVGs share one, the browser uses the first for both: the second icon gets the wrong
 * gradient or clip shape, or disappears.
 *
 * - On upload (includes/svg.php) and by the cleanup tool, every ID gets a random prefix: "a" => "wmk7q2x-a".
 *   The prefix is new for every upload, so two files never clash, inline or not.
 * - When the same icon is printed again on one page (includes/icons-render.php), its IDs get "-2", "-3"...
 *   so a copy never points into another copy (which breaks when the first copy is hidden, e.g. a mobile menu).
 *
 * Every place that points to an ID is renamed too: href="#a", xlink:href="#a", url(#a) in any attribute
 * (fill, stroke, clip-path, mask, filter, marker-*) and animation timing (begin="a.end"). The security check
 * allows no other kind of reference, so nothing is missed. Styles are already turned into attributes.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'WPMT_SVG_ID_PREFIX', '/^wm[a-z0-9]{5}-/' );

/**
 * Give every ID in a clean SVG a unique name.
 *
 * @param string $svg     Clean SVG (from wpmt_svg_sanitize()).
 * @param bool   $refresh true = always a new prefix (uploads); false = keep IDs that already have one of ours.
 * @return array array( SVG, number of IDs renamed )
 */
function wpmt_svg_unique_ids( $svg, $refresh = true ) {
	$dom = wpmt_svg_parse( $svg );
	if ( ! $dom || ! $dom->documentElement ) {
		return array( $svg, 0 );
	}
	$ids = wpmt_svg_ids( $dom );
	if ( ! $ids ) {
		return array( $svg, 0 );
	}
	if ( ! $refresh && wpmt_svg_has_our_prefix( $ids ) ) {
		return array( $svg, 0 );
	}

	$prefix = 'wm' . strtolower( wp_generate_password( 5, false ) ) . '-';
	$count  = wpmt_svg_rename_ids(
		$dom,
		function ( $id ) use ( $prefix ) {
			return $prefix . preg_replace( WPMT_SVG_ID_PREFIX, '', $id ); // Never stack prefixes.
		}
	);
	return array( $dom->saveXML( $dom->documentElement ), $count );
}

/**
 * The IDs in an SVG.
 *
 * @param DOMDocument $dom Parsed SVG.
 * @return string[]
 */
function wpmt_svg_ids( $dom ) {
	$ids   = array();
	$xpath = new DOMXPath( $dom );
	foreach ( $xpath->query( '//*[@id]' ) as $element ) {
		$ids[] = $element->getAttribute( 'id' );
	}
	return array_values( array_unique( $ids ) );
}

/**
 * Do all these IDs share one prefix of ours (given on upload)?
 *
 * @param string[] $ids IDs.
 * @return bool
 */
function wpmt_svg_has_our_prefix( $ids ) {
	$prefixes = array();
	foreach ( $ids as $id ) {
		if ( ! preg_match( WPMT_SVG_ID_PREFIX, $id, $match ) ) {
			return false;
		}
		$prefixes[ $match[0] ] = true;
	}
	return 1 === count( $prefixes );
}

/**
 * Rename the IDs of an SVG and every reference to them.
 *
 * @param DOMDocument $dom    Parsed SVG (changed in place).
 * @param callable    $rename fn( string $id ): string New name.
 * @return int Number of IDs renamed.
 */
function wpmt_svg_rename_ids( $dom, $rename ) {
	$map = array();
	foreach ( wpmt_svg_ids( $dom ) as $id ) {
		$new = (string) call_user_func( $rename, $id );
		if ( '' !== $new && $new !== $id ) {
			$map[ $id ] = $new;
		}
	}
	if ( ! $map ) {
		return 0;
	}

	$xpath = new DOMXPath( $dom );
	foreach ( $xpath->query( '//*' ) as $element ) {
		$changes = array();
		foreach ( $element->attributes as $attribute ) {
			$value = wpmt_svg_rename_in_value( $attribute->localName, $attribute->value, $map );
			if ( $value !== $attribute->value ) {
				$changes[] = array( $attribute->namespaceURI, $attribute->nodeName, $value );
			}
		}
		foreach ( $changes as $change ) {
			if ( $change[0] ) {
				$element->setAttributeNS( $change[0], $change[1], $change[2] );
			} else {
				$element->setAttribute( $change[1], $change[2] );
			}
		}
	}
	return count( $map );
}

/**
 * One attribute value with the IDs renamed.
 *
 * @param string $name  Attribute name, without namespace prefix.
 * @param string $value Value.
 * @param array  $map   Old ID => new ID.
 * @return string
 */
function wpmt_svg_rename_in_value( $name, $value, $map ) {
	if ( 'id' === $name ) {
		return isset( $map[ $value ] ) ? $map[ $value ] : $value;
	}
	if ( 'href' === $name ) {
		$id = substr( trim( $value ), 1 );
		return 0 === strpos( trim( $value ), '#' ) && isset( $map[ $id ] ) ? '#' . $map[ $id ] : $value;
	}
	if ( 'begin' === $name || 'end' === $name ) {
		// "a.end; b.click+1s": the part before the last dot of each item is an ID.
		$parts = explode( ';', $value );
		foreach ( $parts as $i => $part ) {
			if ( preg_match( '/^(\s*)(.+)(\.[a-zA-Z]+(?:\(\d+\))?\s*(?:[+-].*)?)$/', $part, $match ) && isset( $map[ $match[2] ] ) ) {
				$parts[ $i ] = $match[1] . $map[ $match[2] ] . $match[3];
			}
		}
		return implode( ';', $parts );
	}
	if ( false === strpos( $value, 'url(' ) ) {
		return $value;
	}
	return preg_replace_callback(
		'/url\(\s*([\'"]?)#([^\'")\s]+)\1\s*\)/',
		function ( $match ) use ( $map ) {
			return isset( $map[ $match[2] ] ) ? 'url(#' . $map[ $match[2] ] . ')' : $match[0];
		},
		$value
	);
}
