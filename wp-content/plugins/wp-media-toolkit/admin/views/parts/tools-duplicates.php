<?php
/**
 * Tools tab, "Duplicate images" section (roadmap #37): scan (batch job 'duplicates', includes/duplicates.php) and the
 * groups of identical files, with where each copy is used and a Delete button per copy (admin/duplicates.php).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_dup_total = wpmt_batch_count_images();
$wpmt_dup_stats = wpmt_dup_stats();
$wpmt_dup_per   = 20;
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination.
$wpmt_dup_page   = isset( $_GET['dup_page'] ) ? max( 1, absint( $_GET['dup_page'] ) ) : 1;
$wpmt_dup_pages  = max( 1, (int) ceil( $wpmt_dup_stats['groups'] / $wpmt_dup_per ) );
$wpmt_dup_page   = min( $wpmt_dup_page, $wpmt_dup_pages );
$wpmt_dup_groups = $wpmt_dup_stats['groups'] ? wpmt_dup_groups( $wpmt_dup_per, ( $wpmt_dup_page - 1 ) * $wpmt_dup_per ) : array();
$wpmt_dup_left   = max( 0, $wpmt_dup_total - $wpmt_dup_stats['scanned'] );
?>
<p class="wpmt-intro">
	<?php esc_html_e( 'Find images that were uploaded more than once: the same file, byte for byte. Look at where each copy is used, then delete the copies you don\'t need.', 'wp-media-toolkit' ); ?>
</p>

<form class="wpmt-batch wpmt-tool" data-job="duplicates" data-total="<?php echo esc_attr( $wpmt_dup_total ); ?>">
	<h3><?php esc_html_e( 'Scan the Media Library', 'wp-media-toolkit' ); ?></h3>
	<p class="wpmt-summary-line">
		<?php
		printf(
			/* translators: 1: images scanned, 2: all images. */
			esc_html__( '%1$s of %2$s images scanned.', 'wp-media-toolkit' ),
			'<strong>' . esc_html( number_format_i18n( min( $wpmt_dup_stats['scanned'], $wpmt_dup_total ) ) ) . '</strong>',
			'<strong>' . esc_html( number_format_i18n( $wpmt_dup_total ) ) . '</strong>'
		);
		?>
		<?php esc_html_e( 'New uploads are checked automatically.', 'wp-media-toolkit' ); ?>
	</p>
	<fieldset class="wpmt-batch-options wpmt-choice-list">
		<legend class="screen-reader-text"><?php esc_html_e( 'What to scan', 'wp-media-toolkit' ); ?></legend>
		<label>
			<input type="radio" name="options[mode]" value="missing" <?php checked( $wpmt_dup_left > 0 ); ?>>
			<strong><?php esc_html_e( 'Only images not scanned yet', 'wp-media-toolkit' ); ?></strong>
		</label>
		<label>
			<input type="radio" name="options[mode]" value="all" <?php checked( 0 === $wpmt_dup_left ); ?>>
			<strong><?php esc_html_e( 'Scan all again', 'wp-media-toolkit' ); ?></strong>
			<span class="wpmt-hint"><?php esc_html_e( 'After files were changed outside WordPress, or with the image editor.', 'wp-media-toolkit' ); ?></span>
		</label>
	</fieldset>
	<p class="description"><?php esc_html_e( 'Nothing is changed or deleted by the scan. Reload this page afterwards to see the results.', 'wp-media-toolkit' ); ?></p>
	<?php
	$wpmt_batch_start_label    = __( 'Scan for duplicates', 'wp-media-toolkit' );
	$wpmt_batch_progress_label = __( 'Duplicate scan progress', 'wp-media-toolkit' );
	require WPMT_PATH . 'admin/views/parts/batch-controls.php';
	?>
</form>

<h3 class="wpmt-section-title"><?php esc_html_e( 'Duplicates found', 'wp-media-toolkit' ); ?></h3>
<?php if ( ! $wpmt_dup_stats['scanned'] ) : ?>
	<p><?php esc_html_e( 'Run a scan first.', 'wp-media-toolkit' ); ?></p>
<?php elseif ( ! $wpmt_dup_groups ) : ?>
	<p><?php esc_html_e( 'No duplicates among the scanned images.', 'wp-media-toolkit' ); ?></p>
<?php else : ?>
	<p class="wpmt-summary-line">
		<?php
		printf(
			/* translators: 1: number of groups, 2: number of extra copies. */
			esc_html__( '%1$s images were uploaded more than once: %2$s extra copies.', 'wp-media-toolkit' ),
			'<strong>' . esc_html( number_format_i18n( $wpmt_dup_stats['groups'] ) ) . '</strong>',
			'<strong>' . esc_html( number_format_i18n( $wpmt_dup_stats['extra'] ) ) . '</strong>'
		);
		?>
	</p>
	<p class="description"><?php esc_html_e( 'Usually you keep the copy that is used (or the oldest one) and delete the others. Deleting removes that copy and all its files, and can\'t be undone. Places that use a deleted copy show a broken image: insert the copy you keep there instead.', 'wp-media-toolkit' ); ?></p>

	<?php foreach ( $wpmt_dup_groups as $wpmt_dup_ids ) : ?>
		<div class="wpmt-dup-group">
			<?php foreach ( $wpmt_dup_ids as $wpmt_dup_index => $wpmt_dup_id ) : ?>
				<?php
				$wpmt_dup_meta  = wp_get_attachment_metadata( $wpmt_dup_id );
				$wpmt_dup_file  = (string) get_attached_file( $wpmt_dup_id );
				$wpmt_dup_size  = ! empty( $wpmt_dup_meta['filesize'] ) ? (int) $wpmt_dup_meta['filesize'] : ( file_exists( $wpmt_dup_file ) ? (int) filesize( $wpmt_dup_file ) : 0 );
				$wpmt_dup_uses  = wpmt_dup_usage( $wpmt_dup_id );
				$wpmt_dup_title = get_the_title( $wpmt_dup_id );
				$wpmt_dup_ask   = $wpmt_dup_uses
					/* translators: %s: image title. */
					? sprintf( __( '"%s" is used on your site (see the list under it). Deleting it leaves a broken image there. Delete this copy and all its files anyway?', 'wp-media-toolkit' ), $wpmt_dup_title )
					/* translators: %s: image title. */
					: sprintf( __( 'Delete this copy of "%s" and all its files? This can\'t be undone.', 'wp-media-toolkit' ), $wpmt_dup_title );
				?>
				<div class="wpmt-dup-item">
					<?php echo wp_get_attachment_image( $wpmt_dup_id, 'thumbnail', false, array( 'class' => 'wpmt-dup-thumb' ) ); ?>
					<div class="wpmt-dup-info">
						<p class="wpmt-dup-title">
							<a href="<?php echo esc_url( (string) get_edit_post_link( $wpmt_dup_id ) ); ?>"><?php echo esc_html( '' !== $wpmt_dup_title ? $wpmt_dup_title : wp_basename( $wpmt_dup_file ) ); ?></a>
							<?php if ( 0 === $wpmt_dup_index ) : ?>
								<span class="wpmt-state is-on"><?php esc_html_e( 'Oldest', 'wp-media-toolkit' ); ?></span>
							<?php endif; ?>
						</p>
						<p class="wpmt-muted">
							<?php
							echo esc_html(
								implode(
									' · ',
									array_filter(
										array(
											wp_basename( $wpmt_dup_file ),
											! empty( $wpmt_dup_meta['width'] ) ? $wpmt_dup_meta['width'] . ' × ' . $wpmt_dup_meta['height'] . ' px' : '',
											$wpmt_dup_size ? size_format( $wpmt_dup_size, 1 ) : '',
											/* translators: %s: upload date. */
											sprintf( __( 'uploaded %s', 'wp-media-toolkit' ), get_the_date( '', $wpmt_dup_id ) ),
										)
									)
								)
							);
							?>
						</p>
						<?php if ( $wpmt_dup_uses ) : ?>
							<ul class="wpmt-dup-uses">
								<?php foreach ( $wpmt_dup_uses as $wpmt_dup_use ) : ?>
									<li><?php echo esc_html( $wpmt_dup_use ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php else : ?>
							<p class="wpmt-dup-unused"><?php esc_html_e( 'Not found anywhere on your site.', 'wp-media-toolkit' ); ?></p>
						<?php endif; ?>
						<p class="wpmt-dup-actions">
							<a href="<?php echo esc_url( (string) get_edit_post_link( $wpmt_dup_id ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'wp-media-toolkit' ); ?></a>
							<?php if ( current_user_can( 'delete_post', $wpmt_dup_id ) ) : ?>
								<a href="<?php echo esc_url( wpmt_dup_delete_url( $wpmt_dup_id ) ); ?>" class="button button-small wpmt-button-danger" data-confirm="<?php echo esc_attr( $wpmt_dup_ask ); ?>"><?php esc_html_e( 'Delete this copy', 'wp-media-toolkit' ); ?></a>
							<?php endif; ?>
						</p>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endforeach; ?>

	<?php if ( $wpmt_dup_pages > 1 ) : ?>
		<p class="wpmt-dup-pages">
			<?php
			echo wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'dup_page', '%#%', wpmt_tab_url( 'tools', 'duplicates' ) ),
						'format'  => '',
						'current' => $wpmt_dup_page,
						'total'   => $wpmt_dup_pages,
					)
				)
			);
			?>
		</p>
	<?php endif; ?>
<?php endif; ?>
