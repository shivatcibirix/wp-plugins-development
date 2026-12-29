<?php
/**
 * Watermark warnings in the Media Library (Library and Add New Media File screens):
 * - "Add on upload" is on, but no watermark can be added (shown until fixed);
 * - new uploads that did not get the watermark, with the reason (shown once).
 * Data: includes/watermark-warnings.php. Turned off with the Watermark tab's "Tell me..." checkbox.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_notices', 'wpmt_watermark_warning_notices' );

/**
 * Print the warnings on upload.php and media-new.php.
 */
function wpmt_watermark_warning_notices() {
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'upload', 'media' ), true ) || ! current_user_can( wpmt_capability() ) ) {
		return;
	}
	$settings      = wpmt_watermark_settings();
	$settings_link = sprintf(
		'<a href="%1$s">%2$s</a>',
		esc_url( wpmt_tab_url( 'watermark' ) ),
		esc_html__( 'Open the Watermark settings', 'wp-media-toolkit' )
	);

	$not_ready = $settings['enabled'] ? wpmt_watermark_not_ready_message() : '';
	if ( '' !== $not_ready ) {
		printf(
			'<div class="notice notice-warning wpmt-msg"><p><strong>%1$s</strong> %2$s %3$s</p></div>',
			esc_html__( 'Watermark is on, but new uploads don\'t get it.', 'wp-media-toolkit' ),
			esc_html( $not_ready ),
			$settings_link // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		);
	}

	$skipped = wpmt_watermark_take_skipped();
	if ( ! $settings['enabled'] || ! $settings['warn_skipped'] ) {
		return;
	}
	$items = array();
	foreach ( $skipped as $id => $reason ) {
		// Gone, or watermarked since (e.g. the admin changed a rule and clicked "Add watermark").
		if ( 'attachment' !== get_post_type( $id ) || wpmt_watermark_is_applied( $id ) ) {
			continue;
		}
		$items[] = wpmt_watermark_warning_item( (int) $id, (string) $reason, $settings );
	}
	if ( ! $items ) {
		return;
	}

	printf(
		'<div class="notice notice-warning is-dismissible wpmt-msg"><p><strong>%1$s</strong></p><ul class="ul-disc">%2$s</ul><p>%3$s %4$s</p><p class="description">%5$s</p></div>',
		esc_html(
			sprintf(
				/* translators: %s: number of images. */
				_n( 'The watermark was not added to %s image you uploaded:', 'The watermark was not added to %s images you uploaded:', count( $items ), 'wp-media-toolkit' ),
				number_format_i18n( count( $items ) )
			)
		),
		implode( '', $items ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts in wpmt_watermark_warning_item().
		esc_html__( 'If an image should have it, change the rule, then click "Add watermark" under the image (list view) or use Bulk watermark.', 'wp-media-toolkit' ),
		$settings_link, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		esc_html__( 'To stop these messages, untick "Tell me when a new upload doesn\'t get the watermark" on the Watermark tab.', 'wp-media-toolkit' )
	);
}

/**
 * One line of the "not added" list: image name (linked to its edit screen) and the reason in plain words.
 *
 * @param int    $id       Attachment ID.
 * @param string $reason   Reason code.
 * @param array  $settings Watermark settings.
 * @return string Escaped HTML <li>.
 */
function wpmt_watermark_warning_item( $id, $reason, $settings ) {
	$types = wpmt_watermark_types();
	$mime  = (string) get_post_mime_type( $id );

	switch ( $reason ) {
		case 'not_ready':
			$why = __( 'no watermark was ready when it was uploaded', 'wp-media-toolkit' );
			break;
		case 'type':
			/* translators: %s: image type, e.g. "PNG". */
			$why = sprintf( __( '%s is not ticked in "Image types"', 'wp-media-toolkit' ), isset( $types[ $mime ] ) ? $types[ $mime ] : $mime );
			break;
		case 'small':
			/* translators: 1: minimum width, 2: minimum height (px). */
			$why = sprintf( __( 'smaller than the minimum size (%1$s × %2$s px)', 'wp-media-toolkit' ), number_format_i18n( $settings['min_width'] ), number_format_i18n( $settings['min_height'] ) );
			break;
		case 'banner':
			$why = __( 'banner-shaped (3 times wider than tall, or taller than wide)', 'wp-media-toolkit' );
			break;
		case 'name':
			$word = wpmt_watermark_keyword_match( $id, wp_get_attachment_metadata( $id ) );
			/* translators: %s: the skip word found in the file name, e.g. "logo". */
			$why = '' !== $word ? sprintf( __( 'the file name contains "%s"', 'wp-media-toolkit' ), $word ) : __( 'the file name contains a skip word', 'wp-media-toolkit' );
			break;
		default:
			$labels = wpmt_watermark_skip_labels();
			$why    = isset( $labels[ $reason ] ) ? $labels[ $reason ] : $reason;
	}

	$title = get_the_title( $id );
	$title = '' !== $title ? $title : wp_basename( (string) get_attached_file( $id ) );
	$link  = get_edit_post_link( $id );
	$name  = $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title );

	return '<li>' . $name . ' &#8212; ' . esc_html( $why ) . '</li>';
}
