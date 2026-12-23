<?php
/**
 * SVG cleaning report and "Clean existing SVG files".
 *
 * - wpmt_svg_report_lines(): the cleaner's counts (wpmt_svg_sanitize()['report']) as sentences for the admin,
 *   e.g. "Removed 3 comments", "Gave 4 IDs a unique name", "Size: 14.2 KB → 6.1 KB".
 * - Every uploaded SVG keeps its report in the post meta WPMT_SVG_REPORT_META (array: the report + 'date'),
 *   shown in the attachment details (admin/media-svg.php) and after icon uploads/imports. The upload prefilter
 *   (includes/svg.php) can't know the attachment yet: it remembers the report by the clean file's md5, and
 *   wpmt_svg_metadata() saves it once the attachment exists.
 * - Batch job 'svg_clean' (admin/batch.php): checks SVG files already in the Media Library and the icon library
 *   against today's rules; mode 'check' only reports, mode 'clean' rewrites files that change. A file that
 *   fails the security check is never changed or deleted: it is listed for the admin.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'WPMT_SVG_REPORT_META', '_wpmt_svg_report' );

add_filter( 'wpmt_batch_jobs', 'wpmt_svg_register_job' );

/**
 * Clean an SVG for saving: security check + unique IDs, with the report.
 *
 * @param string $svg     File content.
 * @param bool   $refresh Give new ID names even when the IDs already have a prefix of ours.
 * @return array Like wpmt_svg_sanitize(): 'svg', 'error', 'report'.
 */
function wpmt_svg_clean( $svg, $refresh = true ) {
	$result = wpmt_svg_sanitize( $svg );
	if ( '' !== $result['error'] ) {
		return $result;
	}
	list( $result['svg'], $result['report']['ids'] ) = wpmt_svg_unique_ids( $result['svg'], $refresh );
	$result['report']['bytes_after']                 = strlen( $result['svg'] );
	return $result;
}

/**
 * The report as sentences.
 *
 * @param array $report See wpmt_svg_empty_report().
 * @param bool  $size   Add the size line.
 * @return string[] Empty when nothing was changed.
 */
function wpmt_svg_report_lines( $report, $size = true ) {
	$report = array_merge( wpmt_svg_empty_report(), (array) $report );
	$lines  = array();

	if ( $report['declaration'] ) {
		$lines[] = __( 'Removed the XML declaration (not needed)', 'wp-media-toolkit' );
	}
	if ( $report['doctype'] ) {
		$lines[] = __( 'Removed the DOCTYPE (not needed)', 'wp-media-toolkit' );
	}
	$counted = array(
		/* translators: %s: number. */
		'comments'   => _n_noop( 'Removed %s comment', 'Removed %s comments', 'wp-media-toolkit' ),
		/* translators: %s: number. */
		'editor'     => _n_noop( 'Removed %s piece of editor data (Illustrator, Inkscape, Sketch...)', 'Removed %s pieces of editor data (Illustrator, Inkscape, Sketch...)', 'wp-media-toolkit' ),
		/* translators: %s: number. */
		'metadata'   => _n_noop( 'Removed %s metadata block', 'Removed %s metadata blocks', 'wp-media-toolkit' ),
		/* translators: %s: number. */
		'styles'     => _n_noop( 'Removed %s <style> block, so its rules can\'t change other SVGs on the page', 'Removed %s <style> blocks, so their rules can\'t change other SVGs on the page', 'wp-media-toolkit' ),
		/* translators: %s: number. */
		'converted'  => _n_noop( 'Kept %s color or stroke value from the styles as a plain attribute', 'Kept %s color and stroke values from the styles as plain attributes', 'wp-media-toolkit' ),
		/* translators: %s: number. */
		'elements'   => _n_noop( 'Removed %s unknown or unneeded element', 'Removed %s unknown or unneeded elements', 'wp-media-toolkit' ),
		/* translators: %s: number. */
		'attributes' => _n_noop( 'Removed %s unneeded attribute (class names, data...)', 'Removed %s unneeded attributes (class names, data...)', 'wp-media-toolkit' ),
		/* translators: %s: number. */
		'unwrapped'  => _n_noop( 'Removed %s link, kept its drawing', 'Removed %s links, kept their drawing', 'wp-media-toolkit' ),
		/* translators: %s: number. */
		'ids'        => _n_noop( 'Gave %s ID a unique name, so it can\'t clash with other SVGs', 'Gave %s IDs a unique name, so they can\'t clash with other SVGs', 'wp-media-toolkit' ),
	);
	foreach ( $counted as $key => $text ) {
		if ( $report[ $key ] > 0 ) {
			$lines[] = sprintf( translate_nooped_plural( $text, $report[ $key ], 'wp-media-toolkit' ), number_format_i18n( $report[ $key ] ) );
		}
	}
	if ( $report['viewbox'] ) {
		$lines[] = __( 'Added a viewBox, so it scales to any size', 'wp-media-toolkit' );
	}
	if ( $size && $lines && $report['bytes_before'] && $report['bytes_after'] ) {
		$lines[] = sprintf(
			/* translators: 1: size before, 2: size after, e.g. "14.2 KB". */
			__( 'Size: %1$s → %2$s', 'wp-media-toolkit' ),
			size_format( $report['bytes_before'], 1 ),
			size_format( $report['bytes_after'], 1 )
		);
	}
	return $lines;
}

/**
 * Remember the report of an SVG cleaned during an upload, until its attachment exists.
 *
 * @param string $svg    Clean SVG (as saved).
 * @param array  $report Report.
 * @return array|null The report for this content when $report is null.
 */
function wpmt_svg_pending_report( $svg, $report = null ) {
	static $pending = array();
	$key = md5( $svg );
	if ( null !== $report ) {
		$pending[ $key ] = $report;
		return null;
	}
	return isset( $pending[ $key ] ) ? $pending[ $key ] : null;
}

/**
 * Save the report kept for this attachment's file (called when WordPress creates its metadata).
 *
 * @param int    $attachment_id Attachment ID.
 * @param string $svg           File content.
 */
function wpmt_svg_save_pending_report( $attachment_id, $svg ) {
	$report = wpmt_svg_pending_report( $svg );
	if ( $report ) {
		$report['date'] = time();
		update_post_meta( $attachment_id, WPMT_SVG_REPORT_META, $report );
	}
}

/**
 * What was cleaned in an uploaded SVG, as sentences (from WPMT_SVG_REPORT_META).
 *
 * @param int $attachment_id Attachment ID.
 * @return string[] Empty for other files, or when nothing had to change.
 */
function wpmt_svg_attachment_report_lines( $attachment_id ) {
	$report = get_post_meta( $attachment_id, WPMT_SVG_REPORT_META, true );
	return is_array( $report ) ? wpmt_svg_report_lines( $report ) : array();
}

/**
 * Register the batch job.
 *
 * @param array $jobs Jobs.
 * @return array
 */
function wpmt_svg_register_job( $jobs ) {
	$jobs['svg_clean'] = array(
		'callback'   => 'wpmt_svg_batch_clean',
		'options'    => 'wpmt_svg_batch_options',
		'mime_types' => array( 'image/svg+xml' ),
	);
	return $jobs;
}

/**
 * Options of the job.
 *
 * @param array $raw Posted options.
 * @return array
 */
function wpmt_svg_batch_options( $raw ) {
	return array(
		'mode' => isset( $raw['mode'] ) && 'clean' === $raw['mode'] ? 'clean' : 'check',
	);
}

/**
 * Check, and in 'clean' mode clean, one SVG file already uploaded.
 *
 * @param int   $attachment_id Attachment ID.
 * @param array $options       'mode' => 'check'|'clean'.
 * @return array Batch result.
 */
function wpmt_svg_batch_clean( $attachment_id, $options ) {
	$file = get_attached_file( $attachment_id );
	if ( ! $file || ! is_file( $file ) ) {
		return array(
			'status'  => 'error',
			'message' => __( 'The file is missing.', 'wp-media-toolkit' ),
		);
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
	$before = (string) file_get_contents( $file );
	$result = wpmt_svg_clean( $before, false );

	if ( '' !== $result['error'] ) {
		return array(
			'status'  => 'error',
			/* translators: %s: reason, e.g. "it contains a <script> element". */
			'message' => sprintf( __( 'Fails the security check (%s). The file was not changed: check where it came from, and delete it if it is not yours.', 'wp-media-toolkit' ), $result['error'] ),
		);
	}
	if ( $result['svg'] === $before ) {
		return array(
			'status'  => 'skipped',
			'message' => __( 'Already clean.', 'wp-media-toolkit' ),
		);
	}

	$lines = wpmt_svg_report_lines( $result['report'] );
	$lines = $lines ? $lines : array( __( 'Small changes in the file\'s layout', 'wp-media-toolkit' ) );
	if ( 'clean' !== $options['mode'] ) {
		return array(
			'status' => 'done',
			/* translators: %s: list of changes. */
			'notes'  => array( sprintf( __( 'Would change: %s.', 'wp-media-toolkit' ), implode( '; ', $lines ) ) ),
		);
	}

	if ( ! wpmt_svg_write_file( $file, $result['svg'] ) ) {
		return array(
			'status'  => 'error',
			'message' => __( 'The file could not be saved (check file permissions).', 'wp-media-toolkit' ),
		);
	}
	$result['report']['date'] = time();
	update_post_meta( $attachment_id, WPMT_SVG_REPORT_META, $result['report'] );
	wp_update_attachment_metadata( $attachment_id, wpmt_svg_metadata( wp_get_attachment_metadata( $attachment_id ), $attachment_id ) );

	return array(
		'status'      => 'done',
		/* translators: %s: list of changes. */
		'notes'       => array( sprintf( __( 'Cleaned: %s.', 'wp-media-toolkit' ), implode( '; ', $lines ) ) ),
		'bytes_freed' => max( 0, strlen( $before ) - strlen( $result['svg'] ) ),
	);
}

/**
 * Replace a file's content safely: write a temporary file next to it, then rename it over the file.
 *
 * @param string $file    Path.
 * @param string $content New content.
 * @return bool
 */
function wpmt_svg_write_file( $file, $content ) {
	$temp = $file . '.wpmt-tmp';
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local file.
	if ( false === file_put_contents( $temp, $content ) ) {
		return false;
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Same folder: atomic replace.
	if ( ! rename( $temp, $file ) ) {
		wp_delete_file( $temp );
		return false;
	}
	return true;
}
