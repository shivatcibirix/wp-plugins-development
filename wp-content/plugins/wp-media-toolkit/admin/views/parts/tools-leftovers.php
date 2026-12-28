<?php
/**
 * Tools tab, "Leftover files" section (roadmap #43): scan the upload folders (batch job 'leftovers') and list image files
 * no Media Library item owns; tick and delete. Logic: admin/leftovers.php, admin/leftovers-delete.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_left_folders = wpmt_leftover_folders();
$wpmt_left_data    = wpmt_leftover_results();
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only view options.
$wpmt_left_orderby = isset( $_GET['left_order'] ) ? sanitize_key( wp_unslash( $_GET['left_order'] ) ) : 'size';
$wpmt_left_page    = isset( $_GET['left_page'] ) ? max( 1, absint( $_GET['left_page'] ) ) : 1;
// phpcs:enable
$wpmt_left_orders  = array(
	'size'   => __( 'Largest first', 'wp-media-toolkit' ),
	'oldest' => __( 'Oldest first', 'wp-media-toolkit' ),
	'folder' => __( 'By folder', 'wp-media-toolkit' ),
);
$wpmt_left_orderby = isset( $wpmt_left_orders[ $wpmt_left_orderby ] ) ? $wpmt_left_orderby : 'size';
$wpmt_left_list    = wpmt_leftover_list( $wpmt_left_orderby );
$wpmt_left_bytes   = array_sum( wp_list_pluck( $wpmt_left_list, 'bytes' ) );
$wpmt_left_pages   = max( 1, (int) ceil( count( $wpmt_left_list ) / WPMT_LEFTOVER_PER_PAGE ) );
$wpmt_left_page    = min( $wpmt_left_page, $wpmt_left_pages );
$wpmt_left_shown   = array_slice( $wpmt_left_list, ( $wpmt_left_page - 1 ) * WPMT_LEFTOVER_PER_PAGE, WPMT_LEFTOVER_PER_PAGE, true );
$wpmt_left_times   = wp_list_pluck( $wpmt_left_data['folders'], 'time' );
$wpmt_left_uploads = wp_upload_dir( null, false );
$wpmt_left_base    = wpmt_tab_url( 'tools', 'leftovers' );
?>
<p class="wpmt-intro">
	<?php esc_html_e( 'Find image files in your uploads folder that no Media Library item owns: old size files left after image sizes changed, WebP copies of deleted images, files of images removed outside WordPress. They take disk space but are not shown anywhere in the Media Library.', 'wp-media-toolkit' ); ?>
</p>

<form class="wpmt-batch wpmt-tool" data-job="leftovers" data-total="<?php echo esc_attr( count( $wpmt_left_folders ) ); ?>">
	<h3><?php esc_html_e( 'Scan the upload folders', 'wp-media-toolkit' ); ?></h3>
	<p class="wpmt-summary-line">
		<?php
		printf(
			/* translators: 1: folders scanned, 2: all folders. */
			esc_html__( '%1$s of %2$s folders scanned.', 'wp-media-toolkit' ),
			'<strong>' . esc_html( number_format_i18n( count( $wpmt_left_data['folders'] ) ) ) . '</strong>',
			'<strong>' . esc_html( number_format_i18n( count( $wpmt_left_folders ) ) ) . '</strong>'
		);
		if ( $wpmt_left_times ) {
			echo ' ';
			/* translators: %s: date and time. */
			echo esc_html( sprintf( __( 'Last scan: %s.', 'wp-media-toolkit' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), max( $wpmt_left_times ) ) ) );
		}
		?>
	</p>
	<p class="description"><?php esc_html_e( 'Only WordPress\' year/month folders are scanned (for example uploads/2026/12), never other plugins\' folders. Only image files are listed. The scan only reads: nothing is deleted. Reload this page afterwards to see the results.', 'wp-media-toolkit' ); ?></p>
	<?php
	$wpmt_batch_start_label    = __( 'Scan for leftover files', 'wp-media-toolkit' );
	$wpmt_batch_progress_label = __( 'Leftover files scan progress', 'wp-media-toolkit' );
	require WPMT_PATH . 'admin/views/parts/batch-controls.php';
	?>
</form>

<h3 class="wpmt-section-title"><?php esc_html_e( 'Results', 'wp-media-toolkit' ); ?></h3>
<?php if ( ! $wpmt_left_data['folders'] ) : ?>
	<p><?php esc_html_e( 'Run a scan first.', 'wp-media-toolkit' ); ?></p>
<?php elseif ( ! $wpmt_left_list ) : ?>
	<p><?php esc_html_e( 'No leftover files found. Every image file belongs to a Media Library item.', 'wp-media-toolkit' ); ?></p>
<?php else : ?>
	<p class="wpmt-summary-line">
		<?php
		printf(
			/* translators: 1: number of files, 2: disk space, e.g. "12 MB". */
			esc_html__( '%1$s leftover files, using %2$s of disk space.', 'wp-media-toolkit' ),
			'<strong>' . esc_html( number_format_i18n( count( $wpmt_left_list ) ) ) . '</strong>',
			'<strong>' . esc_html( size_format( $wpmt_left_bytes, 1 ) ? size_format( $wpmt_left_bytes, 1 ) : '0 B' ) . '</strong>'
		);
		?>
	</p>
	<?php if ( $wpmt_left_data['capped'] ) : ?>
		<p class="description">
			<?php
			/* translators: %s: maximum number of files. */
			echo esc_html( sprintf( __( 'Only the first %s files are listed. Delete some, then scan again to see the rest.', 'wp-media-toolkit' ), number_format_i18n( WPMT_LEFTOVER_MAX ) ) );
			?>
		</p>
	<?php endif; ?>

	<div class="notice notice-warning inline wpmt-unused-warning">
		<p>
			<strong><?php esc_html_e( 'Before you delete:', 'wp-media-toolkit' ); ?></strong>
			<?php esc_html_e( 'make a backup of your site. A deleted file can\'t be restored. Files still linked in your content, custom fields or settings can\'t be ticked; each file is checked again right before it is deleted. A theme or plugin that builds a file\'s address in its code can\'t be detected: if you are unsure about a file, leave it.', 'wp-media-toolkit' ); ?>
		</p>
	</div>

	<form method="get" action="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>" class="wpmt-unused-sort">
		<input type="hidden" name="page" value="<?php echo esc_attr( WPMT_PAGE ); ?>">
		<input type="hidden" name="tab" value="tools">
		<input type="hidden" name="section" value="leftovers">
		<label for="wpmt-left-order"><?php esc_html_e( 'Sort:', 'wp-media-toolkit' ); ?></label>
		<select id="wpmt-left-order" name="left_order">
			<?php foreach ( $wpmt_left_orders as $wpmt_left_key => $wpmt_left_label ) : ?>
				<option value="<?php echo esc_attr( $wpmt_left_key ); ?>" <?php selected( $wpmt_left_orderby, $wpmt_left_key ); ?>><?php echo esc_html( $wpmt_left_label ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit" class="button"><?php esc_html_e( 'Apply', 'wp-media-toolkit' ); ?></button>
	</form>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="wpmt_leftovers_action">
		<?php wp_nonce_field( 'wpmt_leftovers_action' ); ?>

		<p class="wpmt-unused-select">
			<button type="button" class="button-link" data-wpmt-check="1"><?php esc_html_e( 'Select all on this page', 'wp-media-toolkit' ); ?></button>
			|
			<button type="button" class="button-link" data-wpmt-check="0"><?php esc_html_e( 'Select none', 'wp-media-toolkit' ); ?></button>
		</p>

		<div class="wpmt-unused-grid" data-wpmt-check-group>
			<?php foreach ( $wpmt_left_shown as $wpmt_left_rel => $wpmt_left_info ) : ?>
				<?php
				$wpmt_left_refs  = wpmt_leftover_references( $wpmt_left_rel );
				$wpmt_left_owner = $wpmt_left_info['owner'] && 'attachment' === get_post_type( $wpmt_left_info['owner'] ) ? $wpmt_left_info['owner'] : 0;
				$wpmt_left_url   = trailingslashit( $wpmt_left_uploads['baseurl'] ) . implode( '/', array_map( 'rawurlencode', explode( '/', $wpmt_left_rel ) ) );
				?>
				<label class="wpmt-unused-item<?php echo $wpmt_left_refs ? ' is-linked' : ''; ?>">
					<input type="checkbox" name="files[]" value="<?php echo esc_attr( $wpmt_left_rel ); ?>" <?php disabled( (bool) $wpmt_left_refs ); ?>>
					<a href="<?php echo esc_url( $wpmt_left_url ); ?>" target="_blank" class="wpmt-left-preview">
						<img src="<?php echo esc_url( $wpmt_left_url ); ?>" alt="" loading="lazy" class="wpmt-unused-thumb">
					</a>
					<span class="wpmt-unused-info">
						<span class="wpmt-unused-title"><?php echo esc_html( wp_basename( $wpmt_left_rel ) ); ?></span>
						<span class="wpmt-muted">
							<?php
							$wpmt_left_folder = dirname( $wpmt_left_rel );
							echo esc_html(
								implode(
									' · ',
									array(
										'.' === $wpmt_left_folder ? __( 'main uploads folder', 'wp-media-toolkit' ) : $wpmt_left_folder,
										size_format( $wpmt_left_info['bytes'], 1 ) ? size_format( $wpmt_left_info['bytes'], 1 ) : '0 B',
										wp_date( get_option( 'date_format' ), $wpmt_left_info['modified'] ),
									)
								)
							);
							?>
						</span>
						<?php if ( $wpmt_left_owner ) : ?>
							<span class="wpmt-muted">
								<?php esc_html_e( 'Probably an old file of:', 'wp-media-toolkit' ); ?>
								<a href="<?php echo esc_url( (string) get_edit_post_link( $wpmt_left_owner ) ); ?>" target="_blank"><?php echo esc_html( get_the_title( $wpmt_left_owner ) ); ?></a>
							</span>
						<?php else : ?>
							<span class="wpmt-muted"><?php esc_html_e( 'No Media Library item with this name.', 'wp-media-toolkit' ); ?></span>
						<?php endif; ?>
						<?php if ( $wpmt_left_refs ) : ?>
							<span class="wpmt-left-linked">
								<?php
								/* translators: %s: list of places, e.g. "the content of 2 posts or pages". */
								echo esc_html( sprintf( __( 'Still linked in %s. Not deletable here.', 'wp-media-toolkit' ), implode( ', ', $wpmt_left_refs ) ) );
								?>
							</span>
						<?php endif; ?>
					</span>
				</label>
			<?php endforeach; ?>
		</div>

		<p class="wpmt-unused-actions">
			<button type="submit" class="button wpmt-button-danger" data-confirm="<?php esc_attr_e( 'Delete the selected files permanently? This can\'t be undone.', 'wp-media-toolkit' ); ?>"><?php esc_html_e( 'Delete selected files', 'wp-media-toolkit' ); ?></button>
		</p>
	</form>

	<?php if ( $wpmt_left_pages > 1 ) : ?>
		<p class="wpmt-dup-pages">
			<?php
			echo wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'left_page', '%#%', add_query_arg( 'left_order', $wpmt_left_orderby, $wpmt_left_base ) ),
						'format'  => '',
						'current' => $wpmt_left_page,
						'total'   => $wpmt_left_pages,
					)
				)
			);
			?>
		</p>
	<?php endif; ?>
<?php endif; ?>
