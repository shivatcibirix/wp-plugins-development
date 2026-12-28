<?php
/**
 * Tools tab, "Unused images" section (roadmap #36): scan (batch job 'unused'), the list of images not found anywhere,
 * and Delete / Keep for the selected ones. Logic: admin/unused.php; usage check: admin/usage.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_unused_stats = wpmt_unused_stats();
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only view options.
$wpmt_unused_view    = isset( $_GET['unused_view'] ) && 'kept' === sanitize_key( wp_unslash( $_GET['unused_view'] ) ) ? 'kept' : 'unused';
$wpmt_unused_orderby = isset( $_GET['unused_order'] ) ? sanitize_key( wp_unslash( $_GET['unused_order'] ) ) : 'size';
$wpmt_unused_page    = isset( $_GET['unused_page'] ) ? max( 1, absint( $_GET['unused_page'] ) ) : 1;
// phpcs:enable
$wpmt_unused_orders = array(
	'size'   => __( 'Largest first', 'wp-media-toolkit' ),
	'oldest' => __( 'Oldest first', 'wp-media-toolkit' ),
	'newest' => __( 'Newest first', 'wp-media-toolkit' ),
);
$wpmt_unused_orderby = isset( $wpmt_unused_orders[ $wpmt_unused_orderby ] ) ? $wpmt_unused_orderby : 'size';
$wpmt_unused_count   = 'kept' === $wpmt_unused_view ? $wpmt_unused_stats['kept'] : $wpmt_unused_stats['unused'];
$wpmt_unused_pages   = max( 1, (int) ceil( $wpmt_unused_count / WPMT_UNUSED_PER_PAGE ) );
$wpmt_unused_page    = min( $wpmt_unused_page, $wpmt_unused_pages );
$wpmt_unused_ids     = $wpmt_unused_count ? wpmt_unused_list( $wpmt_unused_view, $wpmt_unused_orderby, $wpmt_unused_page ) : array();
$wpmt_unused_left    = max( 0, $wpmt_unused_stats['total'] - $wpmt_unused_stats['checked'] );
$wpmt_unused_base    = wpmt_tab_url( 'tools', 'unused' );
?>
<p class="wpmt-intro">
	<?php esc_html_e( 'Find images that are not used anywhere on your site, to free disk space and tidy up the Media Library. You choose what to delete.', 'wp-media-toolkit' ); ?>
</p>

<form class="wpmt-batch wpmt-tool" data-job="unused" data-total="<?php echo esc_attr( $wpmt_unused_stats['total'] ); ?>">
	<h3><?php esc_html_e( 'Scan the Media Library', 'wp-media-toolkit' ); ?></h3>
	<p class="wpmt-summary-line">
		<?php
		printf(
			/* translators: 1: images checked, 2: all images. */
			esc_html__( '%1$s of %2$s images checked.', 'wp-media-toolkit' ),
			'<strong>' . esc_html( number_format_i18n( min( $wpmt_unused_stats['checked'], $wpmt_unused_stats['total'] ) ) ) . '</strong>',
			'<strong>' . esc_html( number_format_i18n( $wpmt_unused_stats['total'] ) ) . '</strong>'
		);
		?>
	</p>
	<fieldset class="wpmt-batch-options wpmt-choice-list">
		<legend class="screen-reader-text"><?php esc_html_e( 'What to check', 'wp-media-toolkit' ); ?></legend>
		<label>
			<input type="radio" name="options[mode]" value="missing" <?php checked( $wpmt_unused_left > 0 ); ?>>
			<strong><?php esc_html_e( 'Only images not checked yet', 'wp-media-toolkit' ); ?></strong>
			<span class="wpmt-hint"><?php esc_html_e( 'For example new uploads.', 'wp-media-toolkit' ); ?></span>
		</label>
		<label>
			<input type="radio" name="options[mode]" value="all" <?php checked( 0 === $wpmt_unused_left ); ?>>
			<strong><?php esc_html_e( 'Check all again', 'wp-media-toolkit' ); ?></strong>
			<span class="wpmt-hint"><?php esc_html_e( 'Recommended before cleaning up, when content changed since the last scan.', 'wp-media-toolkit' ); ?></span>
		</label>
	</fieldset>
	<p class="description"><?php esc_html_e( 'The scan only reads: nothing is changed or deleted. It searches posts, pages, featured images, custom fields, page builder data, categories, widgets, theme settings and profile pictures. On big sites it can take a while. Reload this page afterwards to see the results.', 'wp-media-toolkit' ); ?></p>
	<?php
	$wpmt_batch_start_label    = __( 'Scan for unused images', 'wp-media-toolkit' );
	$wpmt_batch_progress_label = __( 'Unused images scan progress', 'wp-media-toolkit' );
	require WPMT_PATH . 'admin/views/parts/batch-controls.php';
	?>
</form>

<h3 class="wpmt-section-title"><?php esc_html_e( 'Results', 'wp-media-toolkit' ); ?></h3>
<?php if ( ! $wpmt_unused_stats['checked'] ) : ?>
	<p><?php esc_html_e( 'Run a scan first.', 'wp-media-toolkit' ); ?></p>
<?php else : ?>
	<p class="wpmt-summary-line">
		<?php
		printf(
			/* translators: 1: number of images, 2: disk space, e.g. "12 MB". */
			esc_html__( '%1$s unused images, using %2$s of disk space.', 'wp-media-toolkit' ),
			'<strong>' . esc_html( number_format_i18n( $wpmt_unused_stats['unused'] ) ) . '</strong>',
			'<strong>' . esc_html( size_format( $wpmt_unused_stats['bytes'], 1 ) ? size_format( $wpmt_unused_stats['bytes'], 1 ) : '0 B' ) . '</strong>'
		);
		?>
	</p>

	<nav class="wpmt-unused-views">
		<a href="<?php echo esc_url( $wpmt_unused_base ); ?>" <?php echo 'unused' === $wpmt_unused_view ? 'class="current" aria-current="page"' : ''; ?>>
			<?php
			/* translators: %s: number of images. */
			echo esc_html( sprintf( __( 'Unused (%s)', 'wp-media-toolkit' ), number_format_i18n( $wpmt_unused_stats['unused'] ) ) );
			?>
		</a>
		|
		<a href="<?php echo esc_url( add_query_arg( 'unused_view', 'kept', $wpmt_unused_base ) ); ?>" <?php echo 'kept' === $wpmt_unused_view ? 'class="current" aria-current="page"' : ''; ?>>
			<?php
			/* translators: %s: number of images. */
			echo esc_html( sprintf( __( 'Kept (%s)', 'wp-media-toolkit' ), number_format_i18n( $wpmt_unused_stats['kept'] ) ) );
			?>
		</a>
	</nav>

	<?php if ( 'unused' === $wpmt_unused_view ) : ?>
		<div class="notice notice-warning inline wpmt-unused-warning">
			<p>
				<strong><?php esc_html_e( 'Before you delete:', 'wp-media-toolkit' ); ?></strong>
				<?php esc_html_e( 'make a backup of your site. Deleting removes the image and all its files and can\'t be undone. Images used only by your theme\'s files, by plugins with their own database tables, or outside this site (newsletters, social media, other sites) are not found and are listed here: mark those "Keep". Each image is checked again right before it is deleted; one that is used by then is not deleted.', 'wp-media-toolkit' ); ?>
			</p>
		</div>
	<?php else : ?>
		<p class="description"><?php esc_html_e( 'Images you marked "Keep" are never listed as unused. Remove the mark to list them again (if they are still unused).', 'wp-media-toolkit' ); ?></p>
	<?php endif; ?>

	<?php if ( ! $wpmt_unused_ids ) : ?>
		<p><?php echo 'kept' === $wpmt_unused_view ? esc_html__( 'No images are marked "Keep".', 'wp-media-toolkit' ) : esc_html__( 'No unused images among the checked images.', 'wp-media-toolkit' ); ?></p>
	<?php else : ?>
		<form method="get" action="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>" class="wpmt-unused-sort">
			<input type="hidden" name="page" value="<?php echo esc_attr( WPMT_PAGE ); ?>">
			<input type="hidden" name="tab" value="tools">
			<input type="hidden" name="section" value="unused">
			<?php if ( 'kept' === $wpmt_unused_view ) : ?>
				<input type="hidden" name="unused_view" value="kept">
			<?php endif; ?>
			<label for="wpmt-unused-order"><?php esc_html_e( 'Sort:', 'wp-media-toolkit' ); ?></label>
			<select id="wpmt-unused-order" name="unused_order">
				<?php foreach ( $wpmt_unused_orders as $wpmt_unused_key => $wpmt_unused_label ) : ?>
					<option value="<?php echo esc_attr( $wpmt_unused_key ); ?>" <?php selected( $wpmt_unused_orderby, $wpmt_unused_key ); ?>><?php echo esc_html( $wpmt_unused_label ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Apply', 'wp-media-toolkit' ); ?></button>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="wpmt_unused_action">
			<input type="hidden" name="view" value="<?php echo esc_attr( $wpmt_unused_view ); ?>">
			<?php wp_nonce_field( 'wpmt_unused_action' ); ?>

			<p class="wpmt-unused-select">
				<button type="button" class="button-link" data-wpmt-check="1"><?php esc_html_e( 'Select all on this page', 'wp-media-toolkit' ); ?></button>
				|
				<button type="button" class="button-link" data-wpmt-check="0"><?php esc_html_e( 'Select none', 'wp-media-toolkit' ); ?></button>
			</p>

			<div class="wpmt-unused-grid" data-wpmt-check-group>
				<?php foreach ( $wpmt_unused_ids as $wpmt_unused_id ) : ?>
					<?php
					$wpmt_unused_meta   = wp_get_attachment_metadata( $wpmt_unused_id );
					$wpmt_unused_file   = (string) get_attached_file( $wpmt_unused_id );
					$wpmt_unused_bytes  = (int) get_post_meta( $wpmt_unused_id, WPMT_UNUSED_BYTES_META, true );
					$wpmt_unused_title  = get_the_title( $wpmt_unused_id );
					$wpmt_unused_parent = (int) wp_get_post_parent_id( $wpmt_unused_id );
					?>
					<label class="wpmt-unused-item">
						<input type="checkbox" name="ids[]" value="<?php echo esc_attr( $wpmt_unused_id ); ?>">
						<?php echo wp_get_attachment_image( $wpmt_unused_id, 'thumbnail', false, array( 'class' => 'wpmt-unused-thumb' ) ); ?>
						<span class="wpmt-unused-info">
							<a class="wpmt-unused-title" href="<?php echo esc_url( (string) get_edit_post_link( $wpmt_unused_id ) ); ?>" target="_blank"><?php echo esc_html( '' !== $wpmt_unused_title ? $wpmt_unused_title : wp_basename( $wpmt_unused_file ) ); ?></a>
							<span class="wpmt-muted"><?php echo esc_html( wp_basename( $wpmt_unused_file ) ); ?></span>
							<span class="wpmt-muted">
								<?php
								echo esc_html(
									implode(
										' · ',
										array_filter(
											array(
												! empty( $wpmt_unused_meta['width'] ) ? $wpmt_unused_meta['width'] . ' × ' . $wpmt_unused_meta['height'] . ' px' : '',
												$wpmt_unused_bytes ? size_format( $wpmt_unused_bytes, 1 ) : '',
												get_the_date( '', $wpmt_unused_id ),
											)
										)
									)
								);
								?>
							</span>
							<?php if ( $wpmt_unused_parent && get_post( $wpmt_unused_parent ) ) : ?>
								<span class="wpmt-muted">
									<?php
									/* translators: %s: post title. */
									echo esc_html( sprintf( __( 'Uploaded to "%s" (not shown there)', 'wp-media-toolkit' ), get_the_title( $wpmt_unused_parent ) ) );
									?>
								</span>
							<?php endif; ?>
						</span>
					</label>
				<?php endforeach; ?>
			</div>

			<p class="wpmt-unused-actions">
				<?php if ( 'kept' === $wpmt_unused_view ) : ?>
					<button type="submit" name="do" value="unkeep" class="button"><?php esc_html_e( 'Remove "Keep" from selected', 'wp-media-toolkit' ); ?></button>
				<?php else : ?>
					<button type="submit" name="do" value="delete" class="button wpmt-button-danger" data-confirm="<?php esc_attr_e( 'Delete the selected images and all their files permanently? This can\'t be undone.', 'wp-media-toolkit' ); ?>"><?php esc_html_e( 'Delete selected permanently', 'wp-media-toolkit' ); ?></button>
					<button type="submit" name="do" value="keep" class="button"><?php esc_html_e( 'Keep selected (used elsewhere)', 'wp-media-toolkit' ); ?></button>
				<?php endif; ?>
			</p>
		</form>

		<?php if ( $wpmt_unused_pages > 1 ) : ?>
			<p class="wpmt-dup-pages">
				<?php
				$wpmt_unused_page_base = add_query_arg( 'unused_order', $wpmt_unused_orderby, $wpmt_unused_base );
				if ( 'kept' === $wpmt_unused_view ) {
					$wpmt_unused_page_base = add_query_arg( 'unused_view', 'kept', $wpmt_unused_page_base );
				}
				echo wp_kses_post(
					paginate_links(
						array(
							'base'    => add_query_arg( 'unused_page', '%#%', $wpmt_unused_page_base ),
							'format'  => '',
							'current' => $wpmt_unused_page,
							'total'   => $wpmt_unused_pages,
						)
					)
				);
				?>
			</p>
		<?php endif; ?>
	<?php endif; ?>
<?php endif; ?>
