<?php
/**
 * SVG & Icons tab, "SVG cleanup" section: AJAX handlers and script (view: admin/views/parts/svg-cleanup.php).
 *
 * - wpmt_svg_cleanup_check: posted SVG code => the cleaned SVG and what was changed, or why it is refused.
 *   Nothing is saved. The admin can then download the clean file (in the browser) or add it to an icon set.
 * - wpmt_svg_cleanup_add: posted SVG code + file name + set => added to the icon library through
 *   wpmt_icons_add_file(), so it is checked and cleaned again like every upload.
 * The "Clean existing SVG files" box is the batch job 'svg_clean' (includes/svg-report.php).
 *
 * Both handlers: nonce 'wpmt_svg_cleanup', wpmt_capability() and wpmt_svg_capability() (administrators).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_wpmt_svg_cleanup_check', 'wpmt_ajax_svg_cleanup_check' );
add_action( 'wp_ajax_wpmt_svg_cleanup_add', 'wpmt_ajax_svg_cleanup_add' );
add_action( 'admin_enqueue_scripts', 'wpmt_svg_cleanup_assets' );

/**
 * Check the nonce and the user; stop with an error otherwise.
 */
function wpmt_svg_cleanup_verify() {
	check_ajax_referer( 'wpmt_svg_cleanup', 'nonce' );
	if ( ! current_user_can( wpmt_capability() ) || ! current_user_can( wpmt_svg_capability() ) ) {
		wp_send_json_error( array( 'message' => __( 'Only administrators can work with SVG files.', 'wp-media-toolkit' ) ), 403 );
	}
}

/**
 * The posted SVG code. Not sanitized as text: it goes straight into the SVG security check.
 *
 * @return string
 */
function wpmt_svg_cleanup_posted_svg() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked by the caller; the SVG check is the sanitizer.
	return isset( $_POST['svg'] ) && is_string( $_POST['svg'] ) ? wp_unslash( $_POST['svg'] ) : '';
}

/**
 * AJAX: check and clean an SVG, save nothing.
 */
function wpmt_ajax_svg_cleanup_check() {
	wpmt_svg_cleanup_verify();

	$result = wpmt_svg_clean( wpmt_svg_cleanup_posted_svg() );
	if ( '' !== $result['error'] ) {
		wp_send_json_success(
			array(
				/* translators: %s: reason, e.g. "it contains a <script> element". */
				'error' => sprintf( __( 'Refused for security reasons: %s. This file would not be accepted as an upload.', 'wp-media-toolkit' ), $result['error'] ),
			)
		);
	}

	$lines = wpmt_svg_report_lines( $result['report'], false );
	wp_send_json_success(
		array(
			'error'  => '',
			'svg'    => $result['svg'],
			'lines'  => $lines ? $lines : array( __( 'Already clean: nothing had to change.', 'wp-media-toolkit' ) ),
			'before' => size_format( $result['report']['bytes_before'], 1 ),
			'after'  => size_format( $result['report']['bytes_after'], 1 ),
		)
	);
}

/**
 * AJAX: add a checked SVG to an icon set.
 */
function wpmt_ajax_svg_cleanup_add() {
	wpmt_svg_cleanup_verify();

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in wpmt_svg_cleanup_verify().
	$set_id = isset( $_POST['set'] ) ? absint( $_POST['set'] ) : 0;
	$name   = isset( $_POST['name'] ) ? sanitize_file_name( wp_basename( wp_unslash( $_POST['name'] ) ) ) : '';
	// phpcs:enable
	$name = preg_replace( '/\.svgz?$/i', '', $name );
	$name = ( '' !== $name ? $name : 'icon' ) . '.svg';

	$svg  = wpmt_svg_cleanup_posted_svg();
	$temp = wp_tempnam( $name );
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Temporary file.
	if ( ! $temp || false === file_put_contents( $temp, $svg ) ) {
		wp_send_json_error( array( 'message' => __( 'The file could not be saved (check file permissions).', 'wp-media-toolkit' ) ) );
	}

	$id = wpmt_icons_add_file( $temp, $name, $set_id );
	if ( is_wp_error( $id ) ) {
		wp_send_json_error( array( 'message' => $id->get_error_message() ) );
	}
	wp_send_json_success(
		array(
			/* translators: %s: icon name. */
			'message' => sprintf( __( 'Added to the icon library as "%s".', 'wp-media-toolkit' ), get_the_title( $id ) ),
			'url'     => add_query_arg( 'icon_set', $set_id, wpmt_tab_url( 'icons', 'library' ) ),
		)
	);
}

/**
 * Script of the SVG cleanup section.
 *
 * @param string $hook Current admin page hook.
 */
function wpmt_svg_cleanup_assets( $hook ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
	$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
	if ( 'media_page_' . WPMT_PAGE !== $hook || 'icons' !== wpmt_current_tab() || 'cleanup' !== $section ) {
		return;
	}
	wp_enqueue_script( 'wpmt-svg-cleanup', WPMT_URL . 'admin/js/svg-cleanup.js', array(), WPMT_VERSION, true );
	wp_localize_script(
		'wpmt-svg-cleanup',
		'wpmtSvgCleanup',
		array(
			'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'wpmt_svg_cleanup' ),
			'maxBytes' => WPMT_SVG_MAX_BYTES,
			'i18n'     => array(
				'empty'    => __( 'Choose an SVG file or paste SVG code first.', 'wp-media-toolkit' ),
				'tooBig'   => __( 'This file is larger than 2 MB.', 'wp-media-toolkit' ),
				'checking' => __( 'Checking...', 'wp-media-toolkit' ),
				'adding'   => __( 'Adding...', 'wp-media-toolkit' ),
				'failed'   => __( 'The server did not answer correctly. Please try again.', 'wp-media-toolkit' ),
				'copied'   => __( 'Copied!', 'wp-media-toolkit' ),
				'noSet'    => __( 'Please choose an icon set.', 'wp-media-toolkit' ),
				'open'     => __( 'Open the icon set', 'wp-media-toolkit' ),
				/* translators: 1: size before, 2: size after. */
				'size'     => __( 'Size: %1$s → %2$s', 'wp-media-toolkit' ),
			),
		)
	);
}
