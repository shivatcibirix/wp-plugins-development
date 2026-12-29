<?php
/**
 * SEO Checklist engine: runs a list of checks and groups the results by category.
 *
 * A check is an array:
 *   array(
 *     'id'       => 'unique_id',
 *     'category' => category id,
 *     'label'    => short name shown in the list,
 *     'callback' => function( $context ) returning array( 'status' => pass|warning|fail|info, 'message' => text ),
 *     'help'     => how to fix it (plain text), shown when the check does not pass,
 *   )
 * Categories: id => array( 'label', 'icon' (dashicon class), 'description' ).
 * Lists of checks and categories: includes/checks-site.php, includes/checks-page.php, includes/checks-headers.php.
 * To add a check, add it to one of those lists (or use their filters).
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Run checks and group the results by category.
 *
 * @param array $checks     List of checks (see file header).
 * @param array $categories Category id => array( label, icon, description ).
 * @param mixed $context    Data passed to every check callback.
 * @return array Category id => category + 'items' => array( result, ... ), in category order; empty categories are left out.
 */
function wpsw_run_checks( $checks, $categories, $context ) {
	$groups = array();
	foreach ( $categories as $id => $category ) {
		$groups[ $id ]          = $category;
		$groups[ $id ]['items'] = array();
	}

	foreach ( $checks as $check ) {
		if ( empty( $check['id'] ) || empty( $check['category'] ) || ! isset( $groups[ $check['category'] ] ) || ! is_callable( $check['callback'] ) ) {
			continue;
		}
		$result = call_user_func( $check['callback'], $context );
		if ( ! is_array( $result ) || empty( $result['status'] ) ) {
			continue; // The check does not apply here.
		}
		$groups[ $check['category'] ]['items'][] = array(
			'id'      => $check['id'],
			'label'   => $check['label'],
			'status'  => in_array( $result['status'], array( 'pass', 'warning', 'fail', 'info' ), true ) ? $result['status'] : 'info',
			'message' => isset( $result['message'] ) ? (string) $result['message'] : '',
			'help'    => isset( $check['help'] ) ? (string) $check['help'] : '',
		);
	}

	return array_filter(
		$groups,
		function ( $group ) {
			return ! empty( $group['items'] );
		}
	);
}

/**
 * Result of one check.
 *
 * @param string $status  pass|warning|fail|info.
 * @param string $message Text shown next to the check.
 * @return array
 */
function wpsw_result( $status, $message ) {
	return array(
		'status'  => $status,
		'message' => $message,
	);
}

/**
 * Count results by status and work out a score (pass = 1, warning = 0.5, fail = 0; info is not counted).
 *
 * @param array $items Results (one category's items, or all items).
 * @return array( 'pass', 'warning', 'fail', 'info', 'score' => 0-100 or null when nothing is scored ).
 */
function wpsw_score( $items ) {
	$counts = array(
		'pass'    => 0,
		'warning' => 0,
		'fail'    => 0,
		'info'    => 0,
	);
	foreach ( $items as $item ) {
		++$counts[ $item['status'] ];
	}
	$scored          = $counts['pass'] + $counts['warning'] + $counts['fail'];
	$counts['score'] = $scored ? (int) round( ( $counts['pass'] + $counts['warning'] / 2 ) / $scored * 100 ) : null;
	return $counts;
}

/**
 * Grade of a score, used for its colour: good (80+), fair (50-79), poor (under 50), none (no score).
 *
 * @param int|null $score Score 0-100, or null.
 * @return string
 */
function wpsw_score_grade( $score ) {
	if ( null === $score ) {
		return 'none';
	}
	return $score >= 80 ? 'good' : ( $score >= 50 ? 'fair' : 'poor' );
}

/**
 * The most urgent problems: failed checks first, then warnings, in category order.
 *
 * @param array $groups Result of wpsw_run_checks().
 * @param int   $limit  Most problems to return.
 * @return array Results, each with an extra 'category' => category label.
 */
function wpsw_top_problems( $groups, $limit = 3 ) {
	$problems = array(
		'fail'    => array(),
		'warning' => array(),
	);
	foreach ( $groups as $group ) {
		foreach ( $group['items'] as $item ) {
			if ( isset( $problems[ $item['status'] ] ) ) {
				$item['category']              = $group['label'];
				$problems[ $item['status'] ][] = $item;
			}
		}
	}
	return array_slice( array_merge( $problems['fail'], $problems['warning'] ), 0, $limit );
}

/**
 * All results of grouped checks in one list.
 *
 * @param array $groups Result of wpsw_run_checks().
 * @return array
 */
function wpsw_all_items( $groups ) {
	$items = array();
	foreach ( $groups as $group ) {
		$items = array_merge( $items, $group['items'] );
	}
	return $items;
}

/**
 * Status of a text length: pass inside min-max, warning outside, fail when empty.
 *
 * @param int $length Length in characters.
 * @param int $min    Shortest good length.
 * @param int $max    Longest good length.
 * @return string pass|warning|fail
 */
function wpsw_length_status( $length, $min, $max ) {
	if ( $length <= 0 ) {
		return 'fail';
	}
	return ( $length >= $min && $length <= $max ) ? 'pass' : 'warning';
}

/**
 * Length of a text in characters (multibyte safe).
 *
 * @param string $text Text.
 * @return int
 */
function wpsw_strlen( $text ) {
	$text = html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
	return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
}

/**
 * Do the robots directives (meta robots or X-Robots-Tag) contain "noindex" (or "none")?
 *
 * @param string $directives Comma-separated directives.
 * @return bool
 */
function wpsw_is_noindex( $directives ) {
	return (bool) preg_match( '/(^|[\s,:])(noindex|none)([\s,]|$)/i', (string) $directives );
}

/**
 * Compare two addresses ignoring case of the host and a trailing slash.
 *
 * @param string $a Address.
 * @param string $b Address.
 * @return bool
 */
function wpsw_same_url( $a, $b ) {
	$normalize = function ( $url ) {
		$parts = wp_parse_url( trim( (string) $url ) );
		if ( empty( $parts['host'] ) ) {
			return untrailingslashit( (string) $url );
		}
		$path  = isset( $parts['path'] ) ? untrailingslashit( $parts['path'] ) : '';
		$query = isset( $parts['query'] ) ? '?' . $parts['query'] : '';
		return ( isset( $parts['scheme'] ) ? strtolower( $parts['scheme'] ) : '' ) . '://' . strtolower( $parts['host'] ) . $path . $query;
	};
	return $normalize( $a ) === $normalize( $b );
}
