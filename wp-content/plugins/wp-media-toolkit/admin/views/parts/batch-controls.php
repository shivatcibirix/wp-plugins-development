<?php
/**
 * Buttons and progress area of a batch form (<form class="wpmt-batch">), shared by every bulk task
 * (Regenerate images, Convert existing images to WebP...). Driven by admin/js/batch.js; engine: admin/batch.php.
 *
 * Set before including:
 *   $wpmt_batch_start_label    string  Text of the start button, e.g. "Regenerate 63 images".
 *   $wpmt_batch_progress_label string  Accessible name of the progress bar.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;
?>
<p class="wpmt-batch-buttons">
	<button type="submit" class="button button-primary wpmt-batch-start"><?php echo esc_html( $wpmt_batch_start_label ); ?></button>
	<button type="button" class="button wpmt-batch-continue" hidden><?php esc_html_e( 'Continue', 'wp-media-toolkit' ); ?></button>
	<button type="button" class="button wpmt-batch-stop" hidden><?php esc_html_e( 'Stop', 'wp-media-toolkit' ); ?></button>
</p>

<div class="wpmt-batch-progress" hidden>
	<div class="wpmt-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="<?php echo esc_attr( $wpmt_batch_progress_label ); ?>">
		<div class="wpmt-progress-bar"></div>
	</div>
	<p>
		<strong class="wpmt-batch-count"></strong>
		<span class="wpmt-batch-summary"></span>
	</p>
	<p class="wpmt-batch-status" aria-live="polite"></p>
	<ul class="wpmt-batch-errors"></ul>
	<ul class="wpmt-batch-notes"></ul>
</div>
