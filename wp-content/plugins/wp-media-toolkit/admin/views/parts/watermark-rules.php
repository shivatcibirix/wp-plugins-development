<?php
/**
 * Watermark settings, second half: which images and sizes get the watermark, and which are skipped
 * (owner's request: logos, banners, backgrounds...). Included inside the form of watermark-settings.php.
 * Skip logic: wpmt_watermark_skip_reason() in includes/watermark.php.
 *
 * Variables: $wpmt_wm (settings).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;
?>
<h3 class="wpmt-section-title"><?php esc_html_e( 'Which images', 'wp-media-toolkit' ); ?></h3>
<table class="form-table" role="presentation">
	<tr>
		<th scope="row"><?php esc_html_e( 'Image types', 'wp-media-toolkit' ); ?></th>
		<td>
			<fieldset class="wpmt-inline-choices">
				<legend class="screen-reader-text"><?php esc_html_e( 'Image types to watermark', 'wp-media-toolkit' ); ?></legend>
				<?php foreach ( wpmt_watermark_types() as $wpmt_mime => $wpmt_label ) : ?>
					<label>
						<input type="checkbox" name="wm[types][]" value="<?php echo esc_attr( $wpmt_mime ); ?>" <?php checked( in_array( $wpmt_mime, $wpmt_wm['types'], true ) ); ?>>
						<?php echo esc_html( $wpmt_label ); ?>
					</label>
				<?php endforeach; ?>
			</fieldset>
			<p class="description"><?php esc_html_e( 'Photos are usually JPEG. Logos, icons and graphics are often PNG, so PNG is off by default. GIF images are never watermarked (animations would be lost).', 'wp-media-toolkit' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Sizes', 'wp-media-toolkit' ); ?></th>
		<td>
			<p class="wpmt-select-links">
				<button type="button" class="button-link" data-wpmt-check="1"><?php esc_html_e( 'Select all', 'wp-media-toolkit' ); ?></button>
				<span aria-hidden="true">|</span>
				<button type="button" class="button-link" data-wpmt-check="0"><?php esc_html_e( 'Select none', 'wp-media-toolkit' ); ?></button>
			</p>
			<fieldset class="wpmt-card-grid" data-wpmt-check-group>
				<legend class="screen-reader-text"><?php esc_html_e( 'Sizes that get the watermark', 'wp-media-toolkit' ); ?></legend>
				<?php foreach ( wpmt_webp_size_choices() as $wpmt_slug => $wpmt_size ) : ?>
					<?php
					$wpmt_title = 'full' === $wpmt_slug ? __( 'Full size', 'wp-media-toolkit' ) : $wpmt_size['label'];
					$wpmt_meta  = 'full' === $wpmt_slug ? __( 'Main image file', 'wp-media-toolkit' ) : sprintf(
						/* translators: 1: width in px, 2: height in px. */
						__( '%1$s × %2$s px', 'wp-media-toolkit' ),
						$wpmt_size['width'] ? number_format_i18n( $wpmt_size['width'] ) : __( 'auto', 'wp-media-toolkit' ),
						$wpmt_size['height'] ? number_format_i18n( $wpmt_size['height'] ) : __( 'auto', 'wp-media-toolkit' )
					);
					?>
					<label class="wpmt-card">
						<input type="checkbox" name="sizes[]" value="<?php echo esc_attr( $wpmt_slug ); ?>" <?php checked( ! in_array( (string) $wpmt_slug, $wpmt_wm['skip_sizes'], true ) ); ?>>
						<span class="wpmt-card-text">
							<strong class="wpmt-card-title" title="<?php echo esc_attr( $wpmt_title ); ?>"><?php echo esc_html( $wpmt_title ); ?></strong>
							<span class="wpmt-card-meta"><?php echo esc_html( $wpmt_meta ); ?></span>
							<?php if ( ! $wpmt_size['enabled'] ) : ?>
								<span class="wpmt-card-note"><?php esc_html_e( 'Turned off in Image Sizes', 'wp-media-toolkit' ); ?></span>
							<?php endif; ?>
						</span>
					</label>
				<?php endforeach; ?>
			</fieldset>
			<p class="description"><?php esc_html_e( 'Small sizes such as the 150 × 150 thumbnail are usually left clean. Files too small for a readable watermark are skipped anyway.', 'wp-media-toolkit' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Skip these images', 'wp-media-toolkit' ); ?></th>
		<td>
			<fieldset class="wpmt-skip-rules">
				<legend class="screen-reader-text"><?php esc_html_e( 'Images that never get a watermark', 'wp-media-toolkit' ); ?></legend>
				<p>
					<?php esc_html_e( 'Smaller than', 'wp-media-toolkit' ); ?>
					<label class="screen-reader-text" for="wpmt-wm-min-width"><?php esc_html_e( 'Minimum width', 'wp-media-toolkit' ); ?></label>
					<input type="number" name="wm[min_width]" id="wpmt-wm-min-width" class="small-text" min="0" value="<?php echo esc_attr( $wpmt_wm['min_width'] ); ?>">
					&times;
					<label class="screen-reader-text" for="wpmt-wm-min-height"><?php esc_html_e( 'Minimum height', 'wp-media-toolkit' ); ?></label>
					<input type="number" name="wm[min_height]" id="wpmt-wm-min-height" class="small-text" min="0" value="<?php echo esc_attr( $wpmt_wm['min_height'] ); ?>">
					<?php esc_html_e( 'px (width × height): logos, icons, buttons', 'wp-media-toolkit' ); ?>
				</p>
				<p>
					<label>
						<input type="checkbox" name="wm[skip_banners]" value="1" <?php checked( $wpmt_wm['skip_banners'] ); ?>>
						<?php esc_html_e( 'Banner-shaped images: 3 times wider than tall (or taller than wide), or more', 'wp-media-toolkit' ); ?>
					</label>
				</p>
				<p>
					<label for="wpmt-wm-keywords"><?php esc_html_e( 'File name contains one of these words:', 'wp-media-toolkit' ); ?></label><br>
					<input type="text" name="wm[keywords]" id="wpmt-wm-keywords" class="large-text" value="<?php echo esc_attr( $wpmt_wm['keywords'] ); ?>">
					<span class="description"><?php esc_html_e( 'Separate with commas. Not case-sensitive. Example: "site-logo.png" contains "logo".', 'wp-media-toolkit' ); ?></span>
				</p>
			</fieldset>
			<div class="wpmt-note">
				<strong><?php esc_html_e( 'Always skipped', 'wp-media-toolkit' ); ?></strong>
				<ul>
					<li><?php esc_html_e( 'The site logo, site icon, header image and background image (set in Appearance or the Customizer), and images cropped for them. An image that becomes one of these has its watermark removed.', 'wp-media-toolkit' ); ?></li>
					<li><?php esc_html_e( 'Images you exclude: open an image in the Media Library and tick "Don\'t add a watermark", or select images in the list view and use the bulk action "Exclude from watermark".', 'wp-media-toolkit' ); ?></li>
				</ul>
			</div>
		</td>
	</tr>
</table>

<div class="wpmt-note">
	<strong><?php esc_html_e( 'How it works', 'wp-media-toolkit' ); ?></strong>
	<ul>
		<li><?php esc_html_e( 'Before an image gets a watermark, its original files are saved as a backup in a hidden folder. You can remove the watermark at any time (Bulk watermark > Remove).', 'wp-media-toolkit' ); ?></li>
		<li><?php esc_html_e( 'An image never gets two watermarks: when you change these settings and update, the new watermark is drawn on the clean backup.', 'wp-media-toolkit' ); ?></li>
		<li><?php esc_html_e( 'WebP copies are made again from the watermarked files. Regenerate images keeps the watermark.', 'wp-media-toolkit' ); ?></li>
		<li><?php esc_html_e( 'To edit or crop a watermarked image with WordPress\' image editor, first tick "Don\'t add a watermark" on the image (this removes it), edit the image, then untick it and run Bulk watermark > Add.', 'wp-media-toolkit' ); ?></li>
	</ul>
</div>
