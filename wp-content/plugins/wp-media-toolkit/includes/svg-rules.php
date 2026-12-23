<?php
/**
 * SVG security: the allowlists and the CSS handling used by includes/svg-sanitize.php.
 *
 * Only what is listed here is kept. Anything not listed is removed (or, if it is in the dangerous list,
 * the whole file is refused). <style> rules and style="" attributes are never kept as CSS: their safe
 * properties (colors, strokes, opacity, fonts...) become plain SVG attributes.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Elements that refuse the whole file (lowercase), wherever they are.
 *
 * @return array name => true
 */
function wpmt_svg_dangerous_elements() {
	$names = array( 'script', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'handler', 'listener', 'base', 'link', 'meta', 'form', 'input', 'button', 'textarea', 'select', 'audio', 'video', 'source', 'track', 'canvas', 'html', 'body', 'head', 'img', 'portal', 'template', 'noscript' );
	return array_fill_keys( $names, true );
}

/**
 * Drawing elements that are kept (SVG names, case as in SVG).
 *
 * @return string[]
 */
function wpmt_svg_allowed_elements() {
	return array(
		'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc',
		'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
		'text', 'tspan', 'textPath', 'image',
		'linearGradient', 'radialGradient', 'stop', 'clipPath', 'mask', 'pattern', 'marker',
		'animate', 'animateTransform', 'animateMotion', 'mpath', 'set',
		'filter', 'feBlend', 'feColorMatrix', 'feComponentTransfer', 'feComposite', 'feConvolveMatrix',
		'feDiffuseLighting', 'feDisplacementMap', 'feDistantLight', 'feDropShadow', 'feFlood', 'feFuncA',
		'feFuncB', 'feFuncG', 'feFuncR', 'feGaussianBlur', 'feMerge', 'feMergeNode', 'feMorphology',
		'feOffset', 'fePointLight', 'feSpecularLighting', 'feSpotLight', 'feTile', 'feTurbulence',
	);
}

/**
 * CSS properties that are kept (as attributes of the same name). Also allowed as attributes.
 *
 * @return string[]
 */
function wpmt_svg_css_properties() {
	return array(
		'fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin',
		'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-opacity', 'opacity', 'color',
		'display', 'visibility', 'clip-path', 'clip-rule', 'mask', 'filter', 'stop-color', 'stop-opacity',
		'flood-color', 'flood-opacity', 'lighting-color', 'font-family', 'font-size', 'font-weight', 'font-style',
		'text-anchor', 'dominant-baseline', 'letter-spacing', 'word-spacing', 'text-decoration', 'vector-effect',
		'shape-rendering', 'color-interpolation-filters', 'paint-order', 'overflow',
	);
}

/**
 * Attributes that are kept (no namespace; href is handled on its own).
 *
 * @return string[]
 */
function wpmt_svg_allowed_attributes() {
	static $list = null;
	if ( null === $list ) {
		$list = array_merge(
			wpmt_svg_css_properties(),
			array(
				'id', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'fx', 'fy', 'fr', 'width', 'height',
				'd', 'points', 'pathLength', 'transform', 'viewBox', 'preserveAspectRatio', 'role', 'aria-label', 'aria-hidden', 'focusable',
				'offset', 'gradientUnits', 'gradientTransform', 'spreadMethod', 'patternUnits', 'patternContentUnits',
				'patternTransform', 'clipPathUnits', 'maskUnits', 'maskContentUnits', 'filterUnits', 'primitiveUnits',
				'markerWidth', 'markerHeight', 'markerUnits', 'refX', 'refY', 'orient', 'marker-start', 'marker-mid', 'marker-end',
				'in', 'in2', 'result', 'stdDeviation', 'dx', 'dy', 'mode', 'operator', 'k1', 'k2', 'k3', 'k4', 'values', 'type',
				'tableValues', 'slope', 'intercept', 'amplitude', 'exponent', 'radius', 'scale', 'xChannelSelector',
				'yChannelSelector', 'baseFrequency', 'numOctaves', 'seed', 'stitchTiles', 'kernelMatrix', 'kernelUnitLength', 'order', 'divisor',
				'bias', 'targetX', 'targetY', 'edgeMode', 'preserveAlpha', 'surfaceScale', 'diffuseConstant',
				'specularConstant', 'specularExponent', 'azimuth', 'elevation', 'z', 'pointsAtX', 'pointsAtY', 'pointsAtZ',
				'limitingConeAngle', 'textLength', 'lengthAdjust', 'startOffset', 'rotate', 'method', 'spacing',
				'attributeName', 'attributeType', 'from', 'to', 'by', 'begin', 'dur', 'end', 'min', 'max', 'restart',
				'repeatCount', 'repeatDur', 'calcMode', 'keyTimes', 'keySplines', 'keyPoints', 'additive', 'accumulate', 'path',
			)
		);
	}
	return $list;
}

/**
 * Safe declarations of a CSS block: property => value, only allowed properties and plain values.
 *
 * @param string $css e.g. "fill:#000; stroke-width: 2".
 * @return array
 */
function wpmt_svg_css_declarations( $css ) {
	$allowed = wpmt_svg_css_properties();
	$result  = array();

	foreach ( explode( ';', preg_replace( '#/\*.*?\*/#s', '', (string) $css ) ) as $declaration ) {
		$parts = explode( ':', $declaration, 2 );
		if ( 2 !== count( $parts ) ) {
			continue;
		}
		$property = strtolower( trim( $parts[0] ) );
		$value    = trim( str_ireplace( '!important', '', $parts[1] ) );

		if ( ! in_array( $property, $allowed, true ) || '' === $value || strlen( $value ) > 200 ) {
			continue;
		}
		// Plain values only: colors, numbers, keywords, font names and local references url(#id).
		if ( preg_match( '/[<>{}\\\\@`]/', $value ) || preg_match( '/url\((?![\'"]?#)/i', $value ) || preg_match( '/(expression|javascript|data:)/i', $value ) ) {
			continue;
		}
		$result[ $property ] = $value;
	}
	return $result;
}

/**
 * Simple rules from the file's <style> elements: ".class", "#id", "tag", "tag.class" (and lists of them).
 * Other selectors are ignored.
 *
 * @param DOMDocument $dom Parsed SVG.
 * @return array list of array( 'tag', 'class', 'id', 'declarations' ), in document order.
 */
function wpmt_svg_css_rules( $dom ) {
	$rules = array();
	foreach ( $dom->getElementsByTagName( 'style' ) as $style ) {
		$css = preg_replace( '#/\*.*?\*/#s', '', $style->textContent );
		if ( ! preg_match_all( '/([^{}]+)\{([^{}]*)\}/', $css, $matches, PREG_SET_ORDER ) ) {
			continue;
		}
		foreach ( $matches as $match ) {
			$declarations = wpmt_svg_css_declarations( $match[2] );
			if ( ! $declarations ) {
				continue;
			}
			foreach ( explode( ',', $match[1] ) as $selector ) {
				if ( preg_match( '/^\s*([a-zA-Z][\w-]*)?(?:\.([\w-]+))?(?:#([\w-]+))?\s*$/', $selector, $parts ) && trim( $selector ) ) {
					$rules[] = array(
						'tag'          => isset( $parts[1] ) ? $parts[1] : '',
						'class'        => isset( $parts[2] ) ? $parts[2] : '',
						'id'           => isset( $parts[3] ) ? $parts[3] : '',
						'declarations' => $declarations,
					);
				}
			}
		}
	}
	return $rules;
}

/**
 * Declarations of the rules that match an element (later rules win).
 *
 * @param DOMElement $element Element.
 * @param array      $rules   See wpmt_svg_css_rules().
 * @return array property => value
 */
function wpmt_svg_matching_rules( $element, $rules ) {
	$result  = array();
	$classes = preg_split( '/\s+/', trim( $element->getAttribute( 'class' ) ) );
	foreach ( $rules as $rule ) {
		if ( ( '' !== $rule['tag'] && $rule['tag'] !== $element->localName )
			|| ( '' !== $rule['class'] && ! in_array( $rule['class'], $classes, true ) )
			|| ( '' !== $rule['id'] && $rule['id'] !== $element->getAttribute( 'id' ) ) ) {
			continue;
		}
		$result = array_merge( $result, $rule['declarations'] );
	}
	return $result;
}
