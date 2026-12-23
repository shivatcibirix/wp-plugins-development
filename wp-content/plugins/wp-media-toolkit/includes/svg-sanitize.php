<?php
/**
 * SVG security (roadmap #22): check and clean an SVG file before it is saved. Owner's rules: every security
 * measure is a must; remove XML extras, scripts, styles and events; refuse the file when it looks suspicious.
 *
 * Two passes over the parsed file:
 * 1. Scan (wpmt_svg_scan()): anything that can run code or load something from outside REFUSES the file:
 *    <script>, HTML elements (iframe, object, embed...), event attributes (onload=...), javascript:/data: addresses,
 *    links to other files or sites, CSS @import/url()/expression(), <?xml-stylesheet?>, DOCTYPE with entities
 *    ("billion laughs" / XXE attacks), animations that change links or events.
 * 2. Rebuild (wpmt_svg_copy_children()): a NEW document is built from an allowlist of drawing elements and
 *    attributes (includes/svg-rules.php). Everything else is left out: XML declaration, comments, metadata,
 *    editor data (Inkscape, Illustrator, Sketch), <style> elements and style="" attributes. Safe style values
 *    (fill, stroke, opacity...) are kept as plain attributes, so icons keep their colors.
 *
 * Also refused: files over WPMT_SVG_MAX_BYTES, compressed .svgz, invalid XML, more than 20,000 elements,
 * nesting deeper than 100 levels, files with nothing left to draw.
 *
 * The result also says what was cleaned ('report': counts per kind of change, see wpmt_svg_empty_report()),
 * turned into sentences by wpmt_svg_report_lines() (includes/svg-report.php). Unique ID names: includes/svg-ids.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'WPMT_SVG_NS', 'http://www.w3.org/2000/svg' );
define( 'WPMT_XLINK_NS', 'http://www.w3.org/1999/xlink' );
define( 'WPMT_SVG_MAX_BYTES', 2 * 1024 * 1024 );

/**
 * Check and clean an SVG.
 *
 * @param string $svg File content.
 * @return array array( 'svg' => clean SVG ('' when refused), 'error' => why it was refused ('' when accepted),
 *               'report' => what was changed, see wpmt_svg_empty_report() )
 */
function wpmt_svg_sanitize( $svg ) {
	$svg    = (string) $svg;
	$report = wpmt_svg_empty_report();

	$report['bytes_before'] = strlen( $svg );
	if ( strlen( $svg ) > WPMT_SVG_MAX_BYTES ) {
		/* translators: %s: size, e.g. "2 MB". */
		return wpmt_svg_refuse( sprintf( __( 'the file is larger than %s', 'wp-media-toolkit' ), size_format( WPMT_SVG_MAX_BYTES ) ) );
	}
	if ( "\x1f\x8b" === substr( $svg, 0, 2 ) ) {
		return wpmt_svg_refuse( __( 'compressed SVG files (.svgz) are not accepted', 'wp-media-toolkit' ) );
	}

	// UTF-8 byte order mark, then the standard SVG DOCTYPE (no internal part): harmless, removed.
	$svg                   = preg_replace( '/^\xEF\xBB\xBF/', '', $svg );
	$report['declaration'] = (int) preg_match( '/^\s*<\?xml\s/', $svg );
	$svg                   = preg_replace( '/<!DOCTYPE\s+svg\s+PUBLIC\s+"[^"\[\]<>]*"\s*(?:"[^"\[\]<>]*")?\s*>/i', '', $svg, -1, $doctypes );
	$report['doctype']     = (int) $doctypes;
	if ( preg_match( '/<!DOCTYPE|<!ENTITY|<!ELEMENT|<!ATTLIST/i', $svg ) ) {
		return wpmt_svg_refuse( __( 'it contains a DOCTYPE or entity declaration, which can be used to attack the server', 'wp-media-toolkit' ) );
	}

	$dom = wpmt_svg_parse( $svg );
	if ( ! $dom || ! $dom->documentElement || 'svg' !== $dom->documentElement->localName ) {
		return wpmt_svg_refuse( __( 'it is not a valid SVG file', 'wp-media-toolkit' ) );
	}
	$root = $dom->documentElement;
	if ( null !== $root->namespaceURI && WPMT_SVG_NS !== $root->namespaceURI ) {
		return wpmt_svg_refuse( __( 'it is not a valid SVG file', 'wp-media-toolkit' ) );
	}
	if ( $dom->getElementsByTagName( '*' )->length > 20000 ) {
		return wpmt_svg_refuse( __( 'it has too many elements', 'wp-media-toolkit' ) );
	}

	$problem = wpmt_svg_scan( $dom );
	if ( '' !== $problem ) {
		return wpmt_svg_refuse( $problem );
	}

	$xpath                  = new DOMXPath( $dom );
	$report['comments']     = $xpath->query( '//comment()' )->length;
	$report['instructions'] = $xpath->query( '//processing-instruction()' )->length;

	$out   = new DOMDocument( '1.0', 'UTF-8' );
	$state = array(
		'rules'  => wpmt_svg_css_rules( $dom ),
		'error'  => '',
		'shown'  => 0,
		'report' => $report,
	);
	$new   = $out->createElementNS( WPMT_SVG_NS, 'svg' );
	$out->appendChild( $new );
	wpmt_svg_copy_attributes( $root, $new, $state );
	wpmt_svg_copy_children( $root, $new, $state, 1 );
	$state['report']['viewbox'] = (int) wpmt_svg_add_viewbox( $new );

	if ( '' !== $state['error'] ) {
		return wpmt_svg_refuse( $state['error'] );
	}
	if ( 0 === $state['shown'] ) {
		return wpmt_svg_refuse( __( 'nothing is left to show after removing the unsafe parts', 'wp-media-toolkit' ) );
	}

	$clean                           = $out->saveXML( $new );
	$state['report']['bytes_after'] = strlen( $clean );
	return array(
		'svg'    => $clean,
		'error'  => '',
		'report' => $state['report'],
	);
}

/**
 * What the cleaner can report, all 0: counts of removed or changed things, and the size before and after.
 *
 * @return array
 */
function wpmt_svg_empty_report() {
	return array(
		'declaration'  => 0, // The XML declaration line at the top.
		'doctype'      => 0, // Standard SVG DOCTYPE.
		'comments'     => 0,
		'instructions' => 0, // Other processing instructions (editors' data).
		'editor'       => 0, // Elements and attributes from editors (Illustrator, Inkscape, Sketch...).
		'metadata'     => 0, // <metadata> blocks.
		'styles'       => 0, // <style> blocks removed.
		'converted'    => 0, // Style values turned into plain attributes.
		'elements'     => 0, // Other elements removed (unknown, not needed).
		'attributes'   => 0, // Other attributes removed (class, data-*...).
		'unwrapped'    => 0, // Links (<a>) and <switch> removed, their drawing kept.
		'viewbox'      => 0, // viewBox added.
		'ids'          => 0, // IDs given a unique name (includes/svg-ids.php).
		'bytes_before' => 0,
		'bytes_after'  => 0,
	);
}

/**
 * Refused result.
 *
 * @param string $reason Why.
 * @return array
 */
function wpmt_svg_refuse( $reason ) {
	return array(
		'svg'    => '',
		'error'  => $reason,
		'report' => wpmt_svg_empty_report(),
	);
}

/**
 * Parse XML safely: no network, no external entities, no entity expansion.
 *
 * @param string $svg XML.
 * @return DOMDocument|null
 */
function wpmt_svg_parse( $svg ) {
	$errors = libxml_use_internal_errors( true );
	$loader = null;
	if ( PHP_VERSION_ID < 80000 && function_exists( 'libxml_disable_entity_loader' ) ) {
		$loader = libxml_disable_entity_loader( true ); // phpcs:ignore PHPCompatibility.FunctionUse.RemovedFunctions -- Only on PHP 7.
	}

	$dom    = new DOMDocument();
	$parsed = '' !== trim( $svg ) && $dom->loadXML( $svg, LIBXML_NONET );

	if ( null !== $loader ) {
		libxml_disable_entity_loader( $loader ); // phpcs:ignore PHPCompatibility.FunctionUse.RemovedFunctions -- Only on PHP 7.
	}
	libxml_clear_errors();
	libxml_use_internal_errors( $errors );

	return $parsed ? $dom : null;
}

/**
 * Pass 1: look for anything that can run code or load something. Returns the reason, or ''.
 *
 * @param DOMDocument $dom Parsed SVG.
 * @return string
 */
function wpmt_svg_scan( $dom ) {
	$xpath = new DOMXPath( $dom );

	foreach ( $xpath->query( '//processing-instruction()' ) as $instruction ) {
		if ( false !== stripos( $instruction->nodeName, 'stylesheet' ) ) {
			return __( 'it loads an outside style sheet', 'wp-media-toolkit' );
		}
	}

	$danger = wpmt_svg_dangerous_elements();
	foreach ( $xpath->query( '//*' ) as $element ) {
		$name = strtolower( (string) $element->localName );

		if ( isset( $danger[ $name ] ) ) {
			/* translators: %s: element name, e.g. "<script>". */
			return sprintf( __( 'it contains a %s element', 'wp-media-toolkit' ), '<' . $name . '>' );
		}
		if ( $element->namespaceURI && ! in_array( $element->namespaceURI, array( WPMT_SVG_NS ), true ) && false !== stripos( $element->namespaceURI, 'xhtml' ) ) {
			return __( 'it contains HTML', 'wp-media-toolkit' );
		}
		if ( 'style' === $name && '' !== wpmt_svg_css_problem( $element->textContent ) ) {
			return wpmt_svg_css_problem( $element->textContent );
		}
		if ( in_array( $name, array( 'animate', 'animatetransform', 'animatemotion', 'set' ), true ) ) {
			$target = strtolower( $element->getAttribute( 'attributeName' ) );
			if ( false !== strpos( $target, 'href' ) || 0 === strpos( $target, 'on' ) ) {
				return __( 'it has an animation that changes a link or an event', 'wp-media-toolkit' );
			}
		}

		foreach ( $element->attributes as $attribute ) {
			$problem = wpmt_svg_attribute_problem( $name, $attribute );
			if ( '' !== $problem ) {
				return $problem;
			}
		}
	}
	return '';
}

/**
 * Why one attribute is dangerous, or ''.
 *
 * @param string  $element   Element name, lowercase.
 * @param DOMAttr $attribute Attribute.
 * @return string
 */
function wpmt_svg_attribute_problem( $element, $attribute ) {
	$name  = strtolower( (string) $attribute->localName );
	$value = wpmt_svg_squash( $attribute->value );

	if ( 0 === strpos( $name, 'on' ) ) {
		/* translators: %s: attribute name, e.g. "onload". */
		return sprintf( __( 'it has an event attribute (%s) that can run code', 'wp-media-toolkit' ), $name );
	}
	foreach ( array( 'javascript:', 'vbscript:', 'livescript:', 'expression(', '-moz-binding', 'behavior:', '@import' ) as $bad ) {
		if ( false !== strpos( $value, $bad ) ) {
			return __( 'it contains code in an attribute', 'wp-media-toolkit' );
		}
	}
	if ( 'href' === $name ) {
		$local  = 0 === strpos( $value, '#' );
		$raster = 'image' === $element && preg_match( '#^data:image/(png|jpe?g|gif|webp);base64,#', $value );
		if ( ! $local && ! $raster ) {
			return __( 'it links to another file or website', 'wp-media-toolkit' );
		}
		return '';
	}
	if ( false !== strpos( $value, 'data:' ) ) {
		return __( 'it contains embedded data in an attribute', 'wp-media-toolkit' );
	}
	if ( 'style' === $name ) {
		return wpmt_svg_css_problem( $attribute->value );
	}
	if ( preg_match( '/url\((?![\'"]?#)/', $value ) ) {
		return __( 'it loads something from outside the file', 'wp-media-toolkit' );
	}
	return '';
}

/**
 * Why CSS (a <style> element or a style="" attribute) is dangerous, or ''.
 *
 * @param string $css CSS.
 * @return string
 */
function wpmt_svg_css_problem( $css ) {
	$css = wpmt_svg_squash( preg_replace( '#/\*.*?\*/#s', '', (string) $css ) );
	foreach ( array( '@import', 'expression(', 'javascript:', 'vbscript:', '-moz-binding', 'behavior:', '</', '\\' ) as $bad ) {
		if ( false !== strpos( $css, $bad ) ) {
			return __( 'its styles contain code or tricks', 'wp-media-toolkit' );
		}
	}
	if ( preg_match( '/url\((?![\'"]?#)/', $css ) ) {
		return __( 'its styles load something from outside the file', 'wp-media-toolkit' );
	}
	return '';
}

/**
 * Lowercase, without spaces and control characters (so "java script:" or "JaVaScRiPt:" can't hide).
 *
 * @param string $value Value.
 * @return string
 */
function wpmt_svg_squash( $value ) {
	return strtolower( (string) preg_replace( '/[\s\x00-\x1F\x7F]+/', '', (string) $value ) );
}

/**
 * Pass 2: copy the allowed children of an element into the new document.
 *
 * @param DOMElement $from  Source element.
 * @param DOMElement $to    New element.
 * @param array      $state Rules, error, number of drawn elements (by reference).
 * @param int        $depth Nesting level.
 */
function wpmt_svg_copy_children( $from, $to, &$state, $depth ) {
	if ( $depth > 100 ) {
		$state['error'] = __( 'it is nested too deeply', 'wp-media-toolkit' );
		return;
	}
	$elements = wpmt_svg_allowed_elements();
	$texts    = array( 'text', 'tspan', 'textPath', 'title', 'desc' );

	foreach ( $from->childNodes as $node ) {
		if ( '' !== $state['error'] ) {
			return;
		}
		if ( XML_TEXT_NODE === $node->nodeType || XML_CDATA_SECTION_NODE === $node->nodeType ) {
			if ( in_array( $to->localName, $texts, true ) ) {
				$to->appendChild( $to->ownerDocument->createTextNode( $node->textContent ) );
			}
			continue;
		}
		if ( XML_ELEMENT_NODE !== $node->nodeType ) {
			continue; // Comments (counted before), processing instructions.
		}
		if ( null !== $node->namespaceURI && WPMT_SVG_NS !== $node->namespaceURI ) {
			$state['report']['editor']++; // Editor data (Inkscape, Illustrator...).
			continue;
		}

		$name = $node->localName;
		if ( 'a' === $name || 'switch' === $name ) {
			$state['report']['unwrapped']++;
			wpmt_svg_copy_children( $node, $to, $state, $depth + 1 ); // Keep the drawing, drop the link / switch.
			continue;
		}
		if ( ! in_array( $name, $elements, true ) ) {
			// <style>, <metadata>, <foreignObject>, unknown elements.
			$kind = 'style' === $name ? 'styles' : ( 'metadata' === $name ? 'metadata' : 'elements' );
			$state['report'][ $kind ]++;
			continue;
		}

		$copy = $to->ownerDocument->createElementNS( WPMT_SVG_NS, $name );
		wpmt_svg_copy_attributes( $node, $copy, $state );
		wpmt_svg_copy_children( $node, $copy, $state, $depth + 1 );
		$to->appendChild( $copy );
		if ( ! in_array( $name, array( 'title', 'desc', 'defs' ), true ) ) {
			$state['shown']++;
		}
	}
}

/**
 * Copy the allowed attributes, then the safe parts of matching <style> rules and of style="", as attributes.
 *
 * @param DOMElement $from  Source element.
 * @param DOMElement $to    New element.
 * @param array      $state Rules (by reference).
 */
function wpmt_svg_copy_attributes( $from, $to, &$state ) {
	$allowed = wpmt_svg_allowed_attributes();

	foreach ( $from->attributes as $attribute ) {
		$name = $attribute->localName;
		$ns   = $attribute->namespaceURI;

		if ( 'href' === $name && ( null === $ns || WPMT_XLINK_NS === $ns ) ) {
			if ( WPMT_XLINK_NS === $ns ) {
				$to->setAttributeNS( WPMT_XLINK_NS, 'xlink:href', $attribute->value );
			} else {
				$to->setAttribute( 'href', $attribute->value );
			}
			continue;
		}
		if ( 'space' === $name && 'http://www.w3.org/XML/1998/namespace' === $ns ) {
			$to->setAttribute( 'xml:space', 'preserve' === $attribute->value ? 'preserve' : 'default' );
			continue;
		}
		if ( null === $ns && in_array( $name, $allowed, true ) ) {
			$to->setAttribute( $name, $attribute->value );
		} elseif ( null !== $ns ) {
			$state['report']['editor']++;
		} elseif ( 'style' !== $name ) {
			$state['report']['attributes']++;
		}
	}

	// Styles, in CSS order: <style> rules, then style="" (wins). Both override plain attributes, like in a browser.
	$declarations = wpmt_svg_matching_rules( $from, $state['rules'] );
	if ( $from->hasAttribute( 'style' ) ) {
		$declarations = array_merge( $declarations, wpmt_svg_css_declarations( $from->getAttribute( 'style' ) ) );
	}
	foreach ( $declarations as $property => $value ) {
		$to->setAttribute( $property, $value );
	}
	if ( isset( $state['report'] ) ) {
		$state['report']['converted'] += count( $declarations );
	}
}

/**
 * If the SVG has a width and height but no viewBox, add one, so it scales when shown at another size.
 *
 * @param DOMElement $svg Root element.
 * @return bool Whether one was added.
 */
function wpmt_svg_add_viewbox( $svg ) {
	if ( $svg->hasAttribute( 'viewBox' ) ) {
		return false;
	}
	$width  = (float) $svg->getAttribute( 'width' );
	$height = (float) $svg->getAttribute( 'height' );
	if ( $width > 0 && $height > 0 && preg_match( '/^[\d.]+(px)?$/', trim( $svg->getAttribute( 'width' ) ) ) ) {
		$svg->setAttribute( 'viewBox', '0 0 ' . $width . ' ' . $height );
		return true;
	}
	return false;
}

/**
 * Width and height of an SVG in pixels: from width/height (px or plain numbers), else from the viewBox.
 *
 * @param string $svg Clean SVG.
 * @return array array( width, height ), 0 when unknown.
 */
function wpmt_svg_dimensions( $svg ) {
	$dom = wpmt_svg_parse( $svg );
	if ( ! $dom || ! $dom->documentElement ) {
		return array( 0, 0 );
	}
	$root   = $dom->documentElement;
	$width  = preg_match( '/^\s*([\d.]+)\s*(px)?\s*$/', $root->getAttribute( 'width' ), $w ) ? (float) $w[1] : 0;
	$height = preg_match( '/^\s*([\d.]+)\s*(px)?\s*$/', $root->getAttribute( 'height' ), $h ) ? (float) $h[1] : 0;
	$box    = preg_split( '/[\s,]+/', trim( $root->getAttribute( 'viewBox' ) ) );

	if ( ( ! $width || ! $height ) && 4 === count( $box ) && (float) $box[2] > 0 && (float) $box[3] > 0 ) {
		$ratio  = (float) $box[3] / (float) $box[2];
		$width  = $width ? $width : ( $height ? $height / $ratio : (float) $box[2] );
		$height = $height ? $height : $width * $ratio;
	}
	return array( (int) round( $width ), (int) round( $height ) );
}
