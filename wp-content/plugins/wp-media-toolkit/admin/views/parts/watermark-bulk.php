<?php
/**
 * Watermark tab, "Bulk watermark" section (#19): add, update or remove the watermark on images already uploaded.
 * Runs the 'watermark' batch job (includes/watermark-apply.php) with admin/js/batch.js; engine: admin/batch.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_wm    = wpmt_watermark_settings();
$wpmt_ready = wpmt_watermark_ready();
$wpmt_total = wpmt_batch_count_images();
$wpmt_stats = wpmt_watermark_stats();
?>
<form id="wpmt-watermark-bulk" class="wpmt-batch" data-job="watermark" data-total="<?php echo esc_attr( $wpmt_total ); ?>">
	<p class="wpmt-intro">
		<?php esc_html_e( 'Add the watermark to images you uploaded before, update it after changing the settings, or remove it.', 'wp-media-toolkit' ); ?>
	</p>

	<?php if ( ! wpmt_watermark_gd_supported() ) : ?>
		<div class="notice notice-error inline">
			<p><?php esc_html_e( 'This server has no GD image library, which the watermark needs. Ask your hosting provider to turn on the PHP "gd" extension.', 'wp-media-toolkit' ); ?></p>
		</div>
	<?php elseif ( 0 === $wpmt_total ) : ?>
		<p><?php esc_html_e( 'There are no images in the Media Library yet.', 'wp-media-toolkit' ); ?></p>
	<?php else : ?>
		<?php if ( ! $wpmt_ready ) : ?>
			<div class="notice notice-warning inline">
				<p>
					<?php esc_html_e( 'No watermark is chosen yet, so watermarks can only be removed.', 'wp-media-toolkit' ); ?>
					<a href="<?php echo esc_url( wpmt_tab_url( 'watermark', 'settings' ) ); ?>"><?php esc_html_e( 'Choose a watermark', 'wp-media-toolkit' ); ?></a>
				</p>
			</div>
		<?php endif; ?>

		<p class="wpmt-summary-line">
			<?php
			printf(
				/* translators: 1: watermarked images, 2: all images, 3: images excluded by the admin. */
				esc_html__( '%1$s of %2$s images have a watermark. %3$s excluded by you.', 'wp-media-toolkit' ),
				'<strong>' . esc_html( number_format_i18n( $wpmt_stats['images'] ) ) . '</strong>',
				'<strong>' . esc_html( number_format_i18n( $wpmt_total ) ) . '</strong>',
				'<strong>' . esc_html( number_format_i18n( $wpmt_stats['excluded'] ) ) . '</strong>'
			);
			?>
			<a href="<?php echo esc_url( wpmt_tab_url( 'watermark', 'settings' ) ); ?>" class="wpmt-inline-gap"><?php esc_html_e( 'Change the watermark or the skip rules', 'wp-media-toolkit' ); ?></a>
		</p>

		<fieldset class="wpmt-batch-options wpmt-choice-list">
			<legend class="screen-reader-text"><?php esc_html_e( 'What to do', 'wp-media-toolkit' ); ?></legend>
			<label>
				<input type="radio" name="options[mode]" value="add" <?php checked( $wpmt_ready ); ?> <?php disabled( ! $wpmt_ready ); ?>
					data-wpmt-confirm-run="<?php esc_attr_e( 'The watermark will be added to your images. The original files are kept as a backup, so you can remove it later. Continue?', 'wp-media-toolkit' ); ?>">
				<strong><?php esc_html_e( 'Add to images without a watermark', 'wp-media-toolkit' ); ?></strong>
				<span class="wpmt-hint"><?php esc_html_e( 'Images that already have one, and images skipped by the settings (logos, small images, excluded...), are left as they are.', 'wp-media-toolkit' ); ?></span>
			</label>
			<label>
				<input type="radio" name="options[mode]" value="update" <?php disabled( ! $wpmt_ready ); ?>
					data-wpmt-confirm-run="<?php esc_attr_e( 'Every image will be updated to the current watermark settings. Continue?', 'wp-media-toolkit' ); ?>">
				<strong><?php esc_html_e( 'Update all to the current settings', 'wp-media-toolkit' ); ?></strong>
				<span class="wpmt-hint"><?php esc_html_e( 'After changing the watermark, position, size, opacity or sizes. Also adds it where missing, and removes it from images that are now skipped.', 'wp-media-toolkit' ); ?></span>
			</label>
			<label>
				<input type="radio" name="options[mode]" value="remove" <?php checked( ! $wpmt_ready ); ?>>
				<strong><?php esc_html_e( 'Remove all watermarks', 'wp-media-toolkit' ); ?></strong>
				<span class="wpmt-hint"><?php esc_html_e( 'Puts the original files back from the backup and deletes the backup.', 'wp-media-toolkit' ); ?></span>
			</label>
		</fieldset>

		<p class="description">
			<?php
			printf(
				/* translators: %s: disk space used by backups, e.g. "120 MB". */
				esc_html__( 'Backups of the original files use %s of disk space. WebP copies of changed images are made again.', 'wp-media-toolkit' ),
				esc_html( $wpmt_stats['backup_bytes'] ? size_format( $wpmt_stats['backup_bytes'], 1 ) : '0 B' )
			);
			?>
		</p>

		<?php
		$wpmt_batch_start_label    = sprintf(
			/* translators: %s: number of images. */
			_n( 'Start (%s image)', 'Start (%s images)', $wpmt_total, 'wp-media-toolkit' ),
			number_format_i18n( $wpmt_total )
		);
		$wpmt_batch_progress_label = __( 'Bulk watermark progress', 'wp-media-toolkit' );
		require WPMT_PATH . 'admin/views/parts/batch-controls.php';
		?>
	<?php endif; ?>
</form>
