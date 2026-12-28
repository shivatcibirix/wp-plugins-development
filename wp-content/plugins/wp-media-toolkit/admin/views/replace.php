<?php
/**
 * Replace file page (roadmap #35): Media > Media Toolkit with ?wpmt_replace={ID}. Shown by wpmt_render_page().
 * Handler: admin/media-replace.php. Work: admin/media-replace-run.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Set by wpmt_render_page().
 *
 * @var int $replace_id
 */
$wpmt_id     = (int) $replace_id;
$wpmt_result = wpmt_replace_take_result( $wpmt_id );
$wpmt_meta   = wp_get_attachment_metadata( $wpmt_id );
$wpmt_target = wpmt_replace_target_file( $wpmt_id );
$wpmt_main   = (string) get_attached_file( $wpmt_id );
$wpmt_mime   = (string) get_post_mime_type( $wpmt_id );
$wpmt_ext    = strtoupper( (string) pathinfo( $wpmt_target, PATHINFO_EXTENSION ) );
$wpmt_kept   = get_post_meta( $wpmt_id, WPMT_REPLACED_FILES_META, true );
// The file's time in the preview address, so the browser shows the new picture after a replace.
$wpmt_thumb = wp_get_attachment_image_url( $wpmt_id, 'medium' );
$wpmt_thumb = $wpmt_thumb && file_exists( $wpmt_main ) ? add_query_arg( 'v', filemtime( $wpmt_main ), $wpmt_thumb ) : $wpmt_thumb;
$wpmt_back  = wp_get_referer() && false === strpos( (string) wp_get_referer(), 'wpmt_replace' ) ? wp_get_referer() : admin_url( 'upload.php?mode=list' );
?>
<div class="wrap wpmt-wrap wpmt-replace">
	<h1>
		<?php
		/* translators: %s: image title. */
		echo esc_html( sprintf( __( 'Replace file: %s', 'wp-media-toolkit' ), get_the_title( $wpmt_id ) ) );
		?>
	</h1>
	<p class="wpmt-replace-nav">
		<a href="<?php echo esc_url( $wpmt_back ); ?>">&larr; <?php esc_html_e( 'Back to the Media Library', 'wp-media-toolkit' ); ?></a>
		<a href="<?php echo esc_url( (string) get_edit_post_link( $wpmt_id ) ); ?>"><?php esc_html_e( 'Edit image', 'wp-media-toolkit' ); ?></a>
	</p>

	<?php if ( $wpmt_result ) : ?>
		<div class="notice wpmt-msg notice-<?php echo 'done' === $wpmt_result['status'] ? 'success' : 'error'; ?>">
			<p><strong><?php echo esc_html( $wpmt_result['message'] ); ?></strong></p>
			<?php if ( 'done' === $wpmt_result['status'] ) : ?>
				<p><?php esc_html_e( 'If you still see the old picture on your site, your browser (or a cache plugin / CDN) is showing a saved copy: reload the page, or clear the cache.', 'wp-media-toolkit' ); ?></p>
				<?php if ( $wpmt_result['kept'] ) : ?>
					<p>
						<?php
						/* translators: %s: number of files. */
						echo esc_html( sprintf( _n( '%s older size file has other dimensions than the new ones. It was kept, so pages that use it don\'t break; it still shows the old picture.', '%s older size files have other dimensions than the new ones. They were kept, so pages that use them don\'t break; they still show the old picture.', $wpmt_result['kept'], 'wp-media-toolkit' ), number_format_i18n( $wpmt_result['kept'] ) ) );
						?>
					</p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="wpmt-replace-layout">
		<div class="wpmt-replace-current">
			<h2><?php esc_html_e( 'Current file', 'wp-media-toolkit' ); ?></h2>
			<?php if ( $wpmt_thumb ) : ?>
				<img src="<?php echo esc_url( $wpmt_thumb ); ?>" alt="" class="wpmt-replace-thumb">
			<?php endif; ?>
			<dl class="wpmt-replace-facts">
				<dt><?php esc_html_e( 'File name', 'wp-media-toolkit' ); ?></dt>
				<dd><code><?php echo esc_html( wp_basename( $wpmt_target ) ); ?></code></dd>
				<dt><?php esc_html_e( 'Type', 'wp-media-toolkit' ); ?></dt>
				<dd><?php echo esc_html( $wpmt_ext ); ?></dd>
				<?php if ( ! empty( $wpmt_meta['width'] ) ) : ?>
					<dt><?php esc_html_e( 'Dimensions', 'wp-media-toolkit' ); ?></dt>
					<dd><?php echo esc_html( sprintf( '%s × %s px', number_format_i18n( $wpmt_meta['width'] ), number_format_i18n( $wpmt_meta['height'] ) ) ); ?></dd>
				<?php endif; ?>
				<?php if ( file_exists( $wpmt_target ) ) : ?>
					<dt><?php esc_html_e( 'File size', 'wp-media-toolkit' ); ?></dt>
					<dd><?php echo esc_html( size_format( (int) filesize( $wpmt_target ), 1 ) ); ?></dd>
				<?php endif; ?>
			</dl>
		</div>

		<div class="wpmt-replace-new">
			<h2><?php esc_html_e( 'Upload the new version', 'wp-media-toolkit' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<input type="hidden" name="action" value="wpmt_replace_file">
				<input type="hidden" name="attachment_id" value="<?php echo esc_attr( $wpmt_id ); ?>">
				<?php wp_nonce_field( 'wpmt_replace_' . $wpmt_id ); ?>
				<p>
					<label for="wpmt-replace-file" class="screen-reader-text"><?php esc_html_e( 'New file', 'wp-media-toolkit' ); ?></label>
					<input type="file" name="wpmt_file" id="wpmt-replace-file" accept="<?php echo esc_attr( $wpmt_mime ); ?>" required>
				</p>
				<p class="description">
					<?php
					printf(
						/* translators: 1: file type, e.g. "JPG", 2: largest upload, e.g. "64 MB". */
						esc_html__( 'Same type only: a %1$s image. At most %2$s.', 'wp-media-toolkit' ),
						esc_html( $wpmt_ext ),
						esc_html( size_format( wp_max_upload_size() ) )
					);
					?>
				</p>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Replace file', 'wp-media-toolkit' ); ?></button></p>
			</form>

			<div class="wpmt-note">
				<strong><?php esc_html_e( 'What happens', 'wp-media-toolkit' ); ?></strong>
				<ul>
					<li><?php esc_html_e( 'Stays the same: the file name and address, the title, alt text, caption and description, and every page, post and featured image that uses it.', 'wp-media-toolkit' ); ?></li>
					<li><?php esc_html_e( 'The sizes are created again from the new file. The WebP copies and the watermark are made again too, and your General Settings apply (for example "Remove photo data").', 'wp-media-toolkit' ); ?></li>
					<li><?php esc_html_e( 'If the new picture has another shape, some sizes get other dimensions and new file names. The old size files are kept, so pages that use them don\'t break, but they show the old picture until you insert the image again.', 'wp-media-toolkit' ); ?></li>
					<li><?php esc_html_e( 'The name of the file you upload doesn\'t matter: it is saved under the current name.', 'wp-media-toolkit' ); ?></li>
				</ul>
			</div>
			<?php if ( is_array( $wpmt_kept ) && $wpmt_kept ) : ?>
				<p class="description">
					<?php
					/* translators: %s: number of files. */
					echo esc_html( sprintf( _n( '%s file of an earlier version is still on disk.', '%s files of earlier versions are still on disk.', count( $wpmt_kept ), 'wp-media-toolkit' ), number_format_i18n( count( $wpmt_kept ) ) ) );
					?>
				</p>
			<?php endif; ?>
		</div>
	</div>
</div>
