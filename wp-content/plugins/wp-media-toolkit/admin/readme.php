<?php
/**
 * Help tab: shows readme.txt as HTML, so the plugin's documentation lives in one place.
 *
 * Supports the readme.txt basics: == Section ==, = Sub-section =, "* " and "1. " list items,
 * **bold** and `code`. The header block (Contributors, Tags, ...) is skipped.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Convert readme.txt to safe HTML.
 *
 * @return string
 */
function wpmt_readme_html() {
	$file = WPMT_PATH . 'readme.txt';
	if ( ! is_readable( $file ) ) {
		return '';
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin file.
	$lines     = preg_split( '/\r\n|\r|\n/', (string) file_get_contents( $file ) );
	$html      = '';
	$in_list   = false; // false, or the open list tag: 'ul' / 'ol'.
	$in_header = false;
	$paragraph = array();

	// Closes an open paragraph or list before a new block starts.
	$flush = function () use ( &$html, &$in_list, &$paragraph ) {
		if ( $paragraph ) {
			$html     .= '<p>' . implode( ' ', $paragraph ) . '</p>';
			$paragraph = array();
		}
		if ( $in_list ) {
			$html   .= '</' . $in_list . '>';
			$in_list = false;
		}
	};

	foreach ( $lines as $line ) {
		$line = trim( $line );

		// "=== Plugin Name ===" starts the header block; it ends at the first blank line.
		if ( preg_match( '/^===\s*(.+?)\s*===$/', $line ) ) {
			$in_header = true;
			continue;
		}
		if ( $in_header ) {
			$in_header = ( '' !== $line );
			continue;
		}

		if ( '' === $line ) {
			$flush();
		} elseif ( preg_match( '/^==\s*(.+?)\s*==$/', $line, $m ) ) {
			$flush();
			$html .= '<h3>' . esc_html( $m[1] ) . '</h3>';
		} elseif ( preg_match( '/^=\s*(.+?)\s*=$/', $line, $m ) ) {
			$flush();
			$html .= '<h4>' . esc_html( $m[1] ) . '</h4>';
		} elseif ( preg_match( '/^([*-]|\d+\.)\s+(.+)$/', $line, $m ) ) {
			// "* item" makes a bulleted list, "1. item" a numbered one.
			$tag = ( '*' === $m[1] || '-' === $m[1] ) ? 'ul' : 'ol';
			if ( $paragraph || ( $in_list && $in_list !== $tag ) ) {
				$flush();
			}
			if ( ! $in_list ) {
				$html   .= '<' . $tag . '>';
				$in_list = $tag;
			}
			$html .= '<li>' . wpmt_readme_inline( $m[2] ) . '</li>';
		} else {
			$paragraph[] = wpmt_readme_inline( $line );
		}
	}
	$flush();

	return $html;
}

/**
 * Escape one line of readme text and apply **bold** and `code`.
 *
 * @param string $text Raw text.
 * @return string
 */
function wpmt_readme_inline( $text ) {
	$text = esc_html( $text );
	$text = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text );
	return preg_replace( '/`(.+?)`/', '<code>$1</code>', $text );
}
