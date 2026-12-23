<?php
/**
 * Image Sizes tab, "Regenerate images" section (?tab=image-sizes&section=regenerate).
 * Runs the 'regenerate' batch job (includes/regenerate.php) with admin/js/batch.js; engine: admin/batch.php.
 * Buttons and progress: admin/views/parts/batch-controls.php.
 * Option "Also delete files of turned-off sizes" (#11): includes/size-cleanup.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_image_count = wpmt_batch_count_images();
$wpmt_off_sizes   = wp_list_pluck( wp_list_filter( wpmt_image_sizes_list(), array( 'enabled' => false ) ), 'label' );
?>
<form id="wpmt-regenerate" class="wpmt-batch" data-job="regenerate" data-total="<?php echo esc_attr( $wpmt_image_count ); ?>">
	<p class="wpmt-intro">
		<?php esc_html_e( 'Create the image sizes again for images you already uploaded, using the sizes saved in the All sizes tab.', 'wp-media-toolkit' ); ?>
	</p>

	<?php if ( 0 === $wpmt_image_count ) : ?>
		<p><?php esc_html_e( 'There are no images in the Media Library yet.', 'wp-media-toolkit' ); ?></p>
	<?php else : ?>
		<fieldset class="wpmt-batch-options wpmt-choice-list">
			<legend class="screen-reader-text"><?php esc_html_e( 'What to regenerate', 'wp-media-toolkit' ); ?></legend>
			<label>
				<input type="radio" name="options[mode]" value="missing" checked>
				<strong><?php esc_html_e( 'Only missing sizes', 'wp-media-toolkit' ); ?></strong>
				<span class="wpmt-hint"><?php esc_html_e( 'Fast. Creates sizes an image doesn\'t have yet. Use after adding a size or turning one back on.', 'wp-media-toolkit' ); ?></span>
			</label>
			<label>
				<input type="radio" name="options[mode]" value="all">
				<strong><?php esc_html_e( 'Re-create all sizes', 'wp-media-toolkit' ); ?></strong>
				<span class="wpmt-hint"><?php esc_html_e( 'Slower. Creates every size again from the original image. Use after changing a size\'s width, height or crop.', 'wp-media-toolkit' ); ?></span>
			</label>

			<label class="wpmt-delete-option<?php echo $wpmt_off_sizes ? '' : ' is-unavailable'; ?>">
				<input type="checkbox" name="options[delete_off]" value="1" <?php disabled( ! $wpmt_off_sizes ); ?>
					data-wpmt-confirm-run="<?php esc_attr_e( 'Files of turned-off sizes will be deleted from the server. Files still used in a post, custom field or setting are kept. This cannot be undone. Continue?', 'wp-media-toolkit' ); ?>">
				<strong><?php esc_html_e( 'Also delete files of turned-off sizes', 'wp-media-toolkit' ); ?></strong>
				<span class="wpmt-hint">
					<?php if ( $wpmt_off_sizes ) : ?>
						<?php
						printf(
							/* translators: %s: list of size names, e.g. "1536x1536, 2048x2048". */
							esc_html__( 'Frees disk space. Turned off now: %s.', 'wp-media-toolkit' ),
							esc_html( implode( ', ', $wpmt_off_sizes ) )
						);
						?>
						<?php esc_html_e( 'Files still used in a post, page, custom field or setting are kept and listed. This cannot be undone: make a backup first.', 'wp-media-toolkit' ); ?>
					<?php else : ?>
						<?php esc_html_e( 'No sizes are turned off, so there is nothing to delete.', 'wp-media-toolkit' ); ?>
					<?php endif; ?>
				</span>
			</label>
		</fieldset>

		<p class="description">
			<?php esc_html_e( 'Unless you tick "Also delete files of turned-off sizes", no files are deleted: old files stay on disk, so images already placed in your posts keep working. Turned-off sizes are not created.', 'wp-media-toolkit' ); ?>
		</p>

		<?php
		$wpmt_batch_start_label = sprintf(
			/* translators: %s: number of images. */
			_n( 'Regenerate %s image', 'Regenerate %s images', $wpmt_image_count, 'wp-media-toolkit' ),
			number_format_i18n( $wpmt_image_count )
		);
		$wpmt_batch_progress_label = __( 'Regenerate images progress', 'wp-media-toolkit' );
		require WPMT_PATH . 'admin/views/parts/batch-controls.php';
		?>
	<?php endif; ?>
</form>
