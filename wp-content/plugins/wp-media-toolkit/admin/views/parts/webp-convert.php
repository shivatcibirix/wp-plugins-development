<?php
/**
 * WebP Conversion tab, "Convert existing images" section (#14).
 * Runs the 'webp' batch job (includes/webp-convert.php) with admin/js/batch.js; engine: admin/batch.php.
 * Uses the types, sizes and quality of the Settings section.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_webp      = wpmt_webp_settings();
$wpmt_supported = wpmt_webp_server_supported();
$wpmt_total     = $wpmt_webp['types'] ? wpmt_batch_count_images( $wpmt_webp['types'] ) : 0;
$wpmt_stats     = wpmt_webp_stats();
$wpmt_types     = array_intersect_key( wpmt_webp_source_types(), array_flip( $wpmt_webp['types'] ) );
?>
<form id="wpmt-webp-convert" class="wpmt-batch" data-job="webp" data-total="<?php echo esc_attr( $wpmt_total ); ?>">
	<p class="wpmt-intro">
		<?php esc_html_e( 'Create WebP copies for images you uploaded before WebP conversion was turned on, or that are missing copies.', 'wp-media-toolkit' ); ?>
	</p>

	<?php if ( ! $wpmt_supported ) : ?>
		<div class="notice notice-error inline">
			<p><?php esc_html_e( 'This server can\'t create WebP images: its PHP image library (GD or Imagick) has no WebP support. Ask your hosting provider to turn it on.', 'wp-media-toolkit' ); ?></p>
		</div>
	<?php elseif ( 0 === $wpmt_total ) : ?>
		<p><?php esc_html_e( 'There are no images of the chosen types in the Media Library.', 'wp-media-toolkit' ); ?></p>
	<?php else : ?>
		<p class="wpmt-summary-line">
			<?php
			printf(
				/* translators: 1: images with WebP copies, 2: images that can be converted, 3: image types, e.g. "JPEG, PNG". */
				esc_html__( '%1$s of %2$s images (%3$s) already have WebP copies.', 'wp-media-toolkit' ),
				'<strong>' . esc_html( number_format_i18n( min( $wpmt_stats['images'], $wpmt_total ) ) ) . '</strong>',
				'<strong>' . esc_html( number_format_i18n( $wpmt_total ) ) . '</strong>',
				esc_html( implode( ', ', $wpmt_types ) )
			);
			?>
			<a href="<?php echo esc_url( wpmt_tab_url( 'webp', 'settings' ) ); ?>" class="wpmt-inline-gap"><?php esc_html_e( 'Change types, sizes or quality', 'wp-media-toolkit' ); ?></a>
		</p>

		<fieldset class="wpmt-batch-options wpmt-choice-list">
			<legend class="screen-reader-text"><?php esc_html_e( 'What to convert', 'wp-media-toolkit' ); ?></legend>
			<label>
				<input type="radio" name="options[mode]" value="missing" checked>
				<strong><?php esc_html_e( 'Only missing copies', 'wp-media-toolkit' ); ?></strong>
				<span class="wpmt-hint"><?php esc_html_e( 'Fast. Converts files that have no WebP copy yet, or that changed since their copy was made.', 'wp-media-toolkit' ); ?></span>
			</label>
			<label>
				<input type="radio" name="options[mode]" value="all">
				<strong><?php esc_html_e( 'Convert all again', 'wp-media-toolkit' ); ?></strong>
				<span class="wpmt-hint"><?php esc_html_e( 'Slower. Makes every WebP copy again. Use after changing the WebP quality.', 'wp-media-toolkit' ); ?></span>
			</label>
		</fieldset>

		<p class="description">
			<?php esc_html_e( 'Your original files are not changed. A copy is kept only when it is smaller than the original. Sizes unticked in Settings are skipped.', 'wp-media-toolkit' ); ?>
		</p>

		<?php
		$wpmt_batch_start_label    = sprintf(
			/* translators: %s: number of images. */
			_n( 'Convert %s image', 'Convert %s images', $wpmt_total, 'wp-media-toolkit' ),
			number_format_i18n( $wpmt_total )
		);
		$wpmt_batch_progress_label = __( 'WebP conversion progress', 'wp-media-toolkit' );
		require WPMT_PATH . 'admin/views/parts/batch-controls.php';
		?>
	<?php endif; ?>
</form>
