<?php
/**
 * Turns readme.txt (WordPress.org format) into HTML for the Help tab.
 *
 * Supports what readme.txt uses: === title ===, Key: value header lines, == section ==,
 * = subsection =, "* " and "1. " lists, paragraphs, `code`, **bold** and [text](https://link).
 * All text is escaped first; only these tags are added.
 *
 * @package WP_Environment_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * readme.txt → HTML.
 */
final class WPEM_Readme {

	/**
	 * Parses readme.txt into its parts.
	 *
	 * @param string $text readme.txt contents.
	 * @return array{title:string,meta:array<string,string>,summary:string,sections:array<int,array{title:string,id:string,html:string}>}
	 */
	public static function parse( $text ) {
		$result = array(
			'title'    => '',
			'meta'     => array(),
			'summary'  => '',
			'sections' => array(),
		);
		$lines  = preg_split( '/\r\n|\n|\r/', (string) $text );
		$i      = 0;
		$count  = count( $lines );

		// Header: title, "Key: value" lines, then the one-line summary, up to the first "== section ==".
		for ( ; $i < $count && ! preg_match( '/^==[^=].*==\s*$/', $lines[ $i ] ); $i++ ) {
			$line = trim( $lines[ $i ] );
			if ( preg_match( '/^===\s*(.+?)\s*===$/', $line, $m ) ) {
				$result['title'] = $m[1];
			} elseif ( '' === $result['summary'] && preg_match( '/^([A-Za-z][A-Za-z ]{1,30}):\s*(.+)$/', $line, $m ) ) {
				$result['meta'][ $m[1] ] = $m[2];
			} elseif ( '' !== $line ) {
				$result['summary'] .= ( '' === $result['summary'] ? '' : ' ' ) . $line;
			}
		}

		// Sections.
		$current = null;
		$body    = array();
		for ( ; $i < $count; $i++ ) {
			if ( preg_match( '/^==\s*(.+?)\s*==\s*$/', $lines[ $i ], $m ) && ! preg_match( '/^===/', $lines[ $i ] ) ) {
				if ( null !== $current ) {
					$result['sections'][] = self::section( $current, $body );
				}
				$current = $m[1];
				$body    = array();
				continue;
			}
			$body[] = $lines[ $i ];
		}
		if ( null !== $current ) {
			$result['sections'][] = self::section( $current, $body );
		}
		return $result;
	}

	/**
	 * @param string   $title Section title.
	 * @param string[] $lines Section lines.
	 * @return array{title:string,id:string,html:string}
	 */
	private static function section( $title, array $lines ) {
		return array(
			'title' => $title,
			'id'    => 'wpem-help-' . sanitize_title( $title ),
			'html'  => self::blocks( $lines ),
		);
	}

	/**
	 * Block-level markup: subsections, lists and paragraphs.
	 *
	 * @param string[] $lines Lines.
	 * @return string
	 */
	private static function blocks( array $lines ) {
		$html = '';
		$para = array();
		$list = '';

		$flush_para = function () use ( &$html, &$para ) {
			if ( $para ) {
				$html .= '<p>' . self::inline( implode( ' ', $para ) ) . '</p>';
				$para  = array();
			}
		};
		$close_list = function () use ( &$html, &$list ) {
			if ( '' !== $list ) {
				$html .= '</' . $list . '>';
				$list  = '';
			}
		};

		foreach ( $lines as $raw ) {
			$line = trim( $raw );
			if ( '' === $line ) {
				$flush_para();
				$close_list();
				continue;
			}
			if ( preg_match( '/^=\s*(.+?)\s*=$/', $line, $m ) ) {
				$flush_para();
				$close_list();
				$html .= '<h3>' . self::inline( $m[1] ) . '</h3>';
				continue;
			}
			if ( preg_match( '/^(?:[*-]|(\d+)\.)\s+(.+)$/', $line, $m ) ) {
				$flush_para();
				$type = '' !== $m[1] ? 'ol' : 'ul';
				if ( $type !== $list ) {
					$close_list();
					$html .= '<' . $type . '>';
					$list  = $type;
				}
				$html .= '<li>' . self::inline( $m[2] ) . '</li>';
				continue;
			}
			if ( '' !== $list ) {
				$close_list();
			}
			$para[] = $line;
		}
		$flush_para();
		$close_list();
		return $html;
	}

	/**
	 * Inline markup on escaped text: `code`, **bold**, [text](https://link).
	 *
	 * @param string $text Raw text.
	 * @return string HTML.
	 */
	public static function inline( $text ) {
		$out = '';
		foreach ( preg_split( '/(`[^`]+`)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE ) as $i => $part ) {
			if ( 1 === $i % 2 ) {
				$out .= '<code>' . esc_html( substr( $part, 1, -1 ) ) . '</code>';
				continue;
			}
			$part = esc_html( $part );
			$part = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $part );
			$part = preg_replace_callback(
				'/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/',
				function ( $m ) {
					return '<a href="' . esc_url( html_entity_decode( $m[2] ) ) . '" target="_blank" rel="noopener noreferrer">' . $m[1] . '</a>';
				},
				$part
			);
			$out .= $part;
		}
		return $out;
	}
}
