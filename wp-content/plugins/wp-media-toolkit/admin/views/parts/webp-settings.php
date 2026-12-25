<?php
/**
 * WebP Conversion tab, "Settings" section (#13): convert on upload, types, sizes, quality.
 * Handler: admin/webp.php. Logic: includes/webp.php, includes/webp-convert.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_webp      = wpmt_webp_settings();
$wpmt_supported = wpmt_webp_server_supported();
$wpmt_stats     = wpmt_webp_stats();
?>
<p class="wpmt-intro">
	<?php esc_html_e( 'Save a WebP copy of your images. WebP files are usually 25-35% smaller than JPEG or PNG, so pages load faster.', 'wp-media-toolkit' ); ?>
</p>

<?php if ( ! $wpmt_supported ) : ?>
	<div class="notice notice-error inline">
		<p><?php esc_html_e( 'This server can\'t create WebP images: its PHP image library (GD or Imagick) has no WebP support. Ask your hosting provider to turn it on.', 'wp-media-toolkit' ); ?></p>
	</div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wpmt-unsaved>
	<input type="hidden" name="action" value="wpmt_save_webp">
	<?php wp_nonce_field( 'wpmt_save_webp' ); ?>

	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Convert on upload', 'wp-media-toolkit' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="enabled" value="1" <?php checked( $wpmt_webp['enabled'] && $wpmt_supported ); ?> <?php disabled( ! $wpmt_supported ); ?>>
					<?php esc_html_e( 'Create WebP copies when images are uploaded', 'wp-media-toolkit' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'Also runs when you regenerate images (Image Sizes > Regenerate images).', 'wp-media-toolkit' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Show to visitors', 'wp-media-toolkit' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="serve" value="1" <?php checked( $wpmt_webp['serve'] ); ?>>
					<?php esc_html_e( 'Show the WebP copies to visitors instead of the JPEG/PNG files', 'wp-media-toolkit' ); ?>
				</label>
				<p class="description">
					<?php esc_html_e( 'Image addresses in your pages are changed to the WebP copy when an up-to-date copy exists. Works on any server. Your posts are not changed: turn this off to go back to the original files.', 'wp-media-toolkit' ); ?>
				</p>
				<p class="description">
					<?php esc_html_e( 'All current browsers show WebP. Social share images (og:image) keep the original file. If you use a page cache plugin, clear its cache after changing this.', 'wp-media-toolkit' ); ?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Image types', 'wp-media-toolkit' ); ?></th>
			<td>
				<fieldset class="wpmt-choice-list">
					<legend class="screen-reader-text"><?php esc_html_e( 'Image types to convert', 'wp-media-toolkit' ); ?></legend>
					<?php foreach ( wpmt_webp_source_types() as $wpmt_mime => $wpmt_label ) : ?>
						<label>
							<input type="checkbox" name="types[]" value="<?php echo esc_attr( $wpmt_mime ); ?>" <?php checked( in_array( $wpmt_mime, $wpmt_webp['types'], true ) ); ?>>
							<?php echo esc_html( $wpmt_label ); ?>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<p class="description"><?php esc_html_e( 'GIF images are not converted: animated GIFs would lose their animation.', 'wp-media-toolkit' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Sizes to convert', 'wp-media-toolkit' ); ?></th>
			<td>
				<p class="wpmt-select-links">
					<button type="button" class="button-link" data-wpmt-check="1"><?php esc_html_e( 'Select all', 'wp-media-toolkit' ); ?></button>
					<span aria-hidden="true">|</span>
					<button type="button" class="button-link" data-wpmt-check="0"><?php esc_html_e( 'Select none', 'wp-media-toolkit' ); ?></button>
				</p>
				<fieldset class="wpmt-card-grid" data-wpmt-check-group>
					<legend class="screen-reader-text"><?php esc_html_e( 'Sizes to convert', 'wp-media-toolkit' ); ?></legend>
					<?php foreach ( wpmt_webp_size_choices() as $wpmt_slug => $wpmt_size ) : ?>
						<?php
						if ( 'full' === $wpmt_slug ) {
							$wpmt_meta = __( 'Main image file', 'wp-media-toolkit' );
						} else {
							$wpmt_meta = sprintf(
								/* translators: 1: width in px, 2: height in px. */
								__( '%1$s × %2$s px', 'wp-media-toolkit' ),
								$wpmt_size['width'] ? number_format_i18n( $wpmt_size['width'] ) : __( 'auto', 'wp-media-toolkit' ),
								$wpmt_size['height'] ? number_format_i18n( $wpmt_size['height'] ) : __( 'auto', 'wp-media-toolkit' )
							);
						}
						?>
						<label class="wpmt-card">
							<input type="checkbox" name="sizes[]" value="<?php echo esc_attr( $wpmt_slug ); ?>" <?php checked( ! in_array( (string) $wpmt_slug, $wpmt_webp['skip_sizes'], true ) ); ?>>
							<span class="wpmt-card-text">
								<?php $wpmt_title = 'full' === $wpmt_slug ? __( 'Full size', 'wp-media-toolkit' ) : $wpmt_size['label']; ?>
								<strong class="wpmt-card-title" title="<?php echo esc_attr( $wpmt_title ); ?>"><?php echo esc_html( $wpmt_title ); ?></strong>
								<span class="wpmt-card-meta"><?php echo esc_html( $wpmt_meta ); ?></span>
								<?php if ( ! $wpmt_size['enabled'] ) : ?>
									<span class="wpmt-card-note"><?php esc_html_e( 'Turned off in Image Sizes', 'wp-media-toolkit' ); ?></span>
								<?php endif; ?>
							</span>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<p class="description"><?php esc_html_e( 'Small sizes such as the 150 × 150 thumbnail save very little. Unticking a size keeps the WebP copies already made; new ones are no longer created.', 'wp-media-toolkit' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Quality', 'wp-media-toolkit' ); ?></th>
			<td>
				<strong><?php echo esc_html( wpmt_webp_quality() ); ?></strong>
				<a href="<?php echo esc_url( wpmt_tab_url( 'upload-rules' ) ); ?>" class="wpmt-inline-gap"><?php esc_html_e( 'Change it in General Settings', 'wp-media-toolkit' ); ?></a>
				<p class="description"><?php esc_html_e( 'WebP copies use the WebP quality set in General Settings (WordPress default: 86).', 'wp-media-toolkit' ); ?></p>
			</td>
		</tr>
	</table>

	<div class="wpmt-note">
		<strong><?php esc_html_e( 'How it works', 'wp-media-toolkit' ); ?></strong>
		<ul>
			<li><?php esc_html_e( 'Your original files are kept. A WebP copy is saved next to the image and each of its sizes, for example photo-300x200.jpg.webp.', 'wp-media-toolkit' ); ?></li>
			<li><?php esc_html_e( 'A copy is kept only when it is smaller than the original file.', 'wp-media-toolkit' ); ?></li>
			<li><?php esc_html_e( 'When you delete an image from the Media Library, its WebP copies are deleted too.', 'wp-media-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Images uploaded before you turn this on are not converted automatically: use Convert existing images.', 'wp-media-toolkit' ); ?></li>
			<?php if ( $wpmt_webp['serve'] ) : ?>
				<li><?php esc_html_e( 'Visitors are shown the WebP copies. Images without a copy keep their original file.', 'wp-media-toolkit' ); ?></li>
			<?php else : ?>
				<li><strong><?php esc_html_e( 'Visitors don\'t see the WebP copies yet:', 'wp-media-toolkit' ); ?></strong> <?php esc_html_e( 'turn on "Show to visitors" above.', 'wp-media-toolkit' ); ?></li>
			<?php endif; ?>
		</ul>
	</div>

	<p class="wpmt-summary-line">
		<?php
		if ( $wpmt_stats['images'] ) {
			printf(
				/* translators: 1: number of images, 2: disk space saved, e.g. "12.5 MB". */
				esc_html( _n( '%1$s image has WebP copies, %2$s smaller in total.', '%1$s images have WebP copies, %2$s smaller in total.', $wpmt_stats['images'], 'wp-media-toolkit' ) ),
				'<strong>' . esc_html( number_format_i18n( $wpmt_stats['images'] ) ) . '</strong>',
				'<strong>' . esc_html( size_format( $wpmt_stats['saved'], 1 ) ) . '</strong>'
			);
		} else {
			esc_html_e( 'No images have WebP copies yet.', 'wp-media-toolkit' );
		}
		?>
	</p>

	<p>
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Changes', 'wp-media-toolkit' ); ?></button>
	</p>
</form>
