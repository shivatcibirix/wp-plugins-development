<?php
/**
 * Media Library: an "SVG check" line in the details of an SVG file (media modal and edit screen), saying what
 * the security check cleaned when the file was uploaded (or by "Clean existing SVG files"). Read-only.
 * Data: post meta WPMT_SVG_REPORT_META (includes/svg-report.php).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'attachment_fields_to_edit', 'wpmt_media_svg_field', 10, 2 );

/**
 * Add the "SVG check" line to SVG attachments.
 *
 * @param array   $fields Fields.
 * @param WP_Post $post   Attachment.
 * @return array
 */
function wpmt_media_svg_field( $fields, $post ) {
	if ( 'image/svg+xml' !== $post->post_mime_type || ! current_user_can( wpmt_capability() ) ) {
		return $fields;
	}
	$report = get_post_meta( $post->ID, WPMT_SVG_REPORT_META, true );

	if ( ! is_array( $report ) ) {
		$html = esc_html__( 'Uploaded before the SVG check kept a report. Run "Clean existing SVG files" to check it.', 'wp-media-toolkit' );
	} else {
		$lines = wpmt_svg_report_lines( $report );
		$html  = '<strong>' . esc_html__( 'Passed the security check.', 'wp-media-toolkit' ) . '</strong> ';
		$html .= $lines ? esc_html( implode( '; ', $lines ) . '.' ) : esc_html__( 'Nothing had to be cleaned.', 'wp-media-toolkit' );
	}
	$html .= ' <a href="' . esc_url( wpmt_tab_url( 'icons', 'cleanup' ) ) . '">' . esc_html__( 'SVG cleanup', 'wp-media-toolkit' ) . '</a>';

	$fields['wpmt_svg_check'] = array(
		'label' => __( 'SVG check', 'wp-media-toolkit' ),
		'input' => 'html',
		'html'  => '<p class="wpmt-svg-check">' . $html . '</p>',
	);
	return $fields;
}
