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
			<?php $wpmt_any_clean = false; ?>
			<fieldset class="wpmt-card-grid" data-wpmt-check-group>
				<legend class="screen-reader-text"><?php esc_html_e( 'Sizes that get the watermark', 'wp-media-toolkit' ); ?></legend>
				<?php foreach ( wpmt_webp_size_choices() as $wpmt_slug => $wpmt_size ) : ?>
					<?php
					// #41: a large size left unticked gets a warning label (shown/hidden live by CSS when the box changes).
					$wpmt_large    = wpmt_watermark_size_is_large( (string) $wpmt_slug, $wpmt_size );
					$wpmt_ticked   = ! in_array( (string) $wpmt_slug, $wpmt_wm['skip_sizes'], true );
					$wpmt_any_clean = $wpmt_any_clean || ( $wpmt_large && ! $wpmt_ticked );
					$wpmt_title = 'full' === $wpmt_slug ? __( 'Full size', 'wp-media-toolkit' ) : $wpmt_size['label'];
					$wpmt_meta  = 'full' === $wpmt_slug ? __( 'Main image file', 'wp-media-toolkit' ) : sprintf(
						/* translators: 1: width in px, 2: height in px. */
						__( '%1$s × %2$s px', 'wp-media-toolkit' ),
						$wpmt_size['width'] ? number_format_i18n( $wpmt_size['width'] ) : __( 'auto', 'wp-media-toolkit' ),
						$wpmt_size['height'] ? number_format_i18n( $wpmt_size['height'] ) : __( 'auto', 'wp-media-toolkit' )
					);
					?>
					<label class="wpmt-card<?php echo $wpmt_large ? ' is-large' : ''; ?>">
						<input type="checkbox" name="sizes[]" value="<?php echo esc_attr( $wpmt_slug ); ?>" <?php checked( $wpmt_ticked ); ?>>
						<span class="wpmt-card-text">
							<strong class="wpmt-card-title" title="<?php echo esc_attr( $wpmt_title ); ?>"><?php echo esc_html( $wpmt_title ); ?></strong>
							<span class="wpmt-card-meta"><?php echo esc_html( $wpmt_meta ); ?></span>
							<?php if ( ! $wpmt_size['enabled'] ) : ?>
								<span class="wpmt-card-note"><?php esc_html_e( 'Turned off in Image Sizes', 'wp-media-toolkit' ); ?></span>
							<?php endif; ?>
							<?php if ( $wpmt_large ) : ?>
								<span class="wpmt-card-warn<?php echo $wpmt_ticked ? ' is-hidden' : ''; ?>"><?php esc_html_e( 'No watermark: large enough to be saved and reused', 'wp-media-toolkit' ); ?></span>
							<?php endif; ?>
						</span>
					</label>
				<?php endforeach; ?>
			</fieldset>
			<div class="notice notice-warning inline wpmt-size-warning<?php echo $wpmt_any_clean ? '' : ' is-hidden'; ?>">
				<p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: size limit in px, e.g. 300. */
							__( 'Some sizes larger than %s px are unticked (marked above), so they stay without a watermark. Themes list every size of an image in the page code, so browsers load them on some screens, and anyone can open or save them. Tick them unless you want that.', 'wp-media-toolkit' ),
							number_format_i18n( (int) apply_filters( 'wpmt_watermark_warn_px', 300 ) )
						)
					);
					?>
				</p>
			</div>
			<p class="description"><?php esc_html_e( 'Small sizes such as the 150 × 150 thumbnail are usually left clean. Files too small for a readable watermark are skipped anyway.', 'wp-media-toolkit' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Full-size original', 'wp-media-toolkit' ); ?></th>
		<td>
			<label>
				<input type="checkbox" name="wm[original]" value="1" <?php checked( $wpmt_wm['original'] ); ?>>
				<?php esc_html_e( 'Also watermark the full-size original of big photos', 'wp-media-toolkit' ); ?>
			</label>
			<p class="description">
				<?php esc_html_e( 'For photos larger than the "Large images" limit (General Settings), WordPress keeps the photo as uploaded next to the copy your pages show, e.g. photo.jpg next to photo-scaled.jpg. Pages never show it, but anyone can open it by removing "-scaled" from an image address.', 'wp-media-toolkit' ); ?>
			</p>
			<p class="description">
				<?php esc_html_e( 'When ticked, it gets the watermark too, and its clean copy is kept in the protected backups folder instead (as large as the photo). Big photos need more server memory: a file that doesn\'t fit is listed and keeps no watermark. For photos you already uploaded, run Bulk watermark > Update.', 'wp-media-toolkit' ); ?>
			</p>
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
		<li><?php esc_html_e( 'You can remove the watermark at any time (Bulk watermark > Remove). For large photos, WordPress keeps the clean original upload anyway; for other images, one clean copy of the main file is kept in a hidden folder. The sizes are not copied: they are made again from the clean image when needed.', 'wp-media-toolkit' ); ?></li>
		<li><?php esc_html_e( 'An image never gets two watermarks: when you change these settings and update, the new watermark is drawn on a clean version of the image.', 'wp-media-toolkit' ); ?></li>
		<li><?php esc_html_e( 'WebP copies are made again from the watermarked files. Regenerate images keeps the watermark.', 'wp-media-toolkit' ); ?></li>
		<li><?php esc_html_e( 'To edit or crop a watermarked image with WordPress\' image editor, first tick "Don\'t add a watermark" on the image (this removes it), edit the image, then untick it and run Bulk watermark > Add.', 'wp-media-toolkit' ); ?></li>
	</ul>
</div>
