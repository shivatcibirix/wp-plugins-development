<?php
/**
 * Tab: General Settings (slug upload-rules; called "Upload Rules" before 0.17.0). Image quality, large-image limit, allowed image types,
 * file size and dimensions, file names / title / alt text on upload (includes/upload-names.php).
 * Handler: admin/upload-rules.php. Data and filters: includes/upload-rules.php, includes/upload-checks.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_rules      = wpmt_upload_rules_settings();
$wpmt_types      = wpmt_upload_rules_types();
$wpmt_server_max = wp_max_upload_size();

/**
 * Value for a number field: empty when 0 ("not set").
 *
 * @param int|float $value Saved value.
 * @return string
 */
$wpmt_num = static function ( $value ) {
	return $value > 0 ? (string) $value : '';
};
?>
<p class="wpmt-intro">
	<?php esc_html_e( 'Control which images can be uploaded to the Media Library, and how WordPress saves them.', 'wp-media-toolkit' ); ?>
</p>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpmt-rules" data-wpmt-unsaved>
	<input type="hidden" name="action" value="wpmt_save_upload_rules">
	<?php wp_nonce_field( 'wpmt_save_upload_rules' ); ?>

	<h3><?php esc_html_e( 'Image quality', 'wp-media-toolkit' ); ?></h3>
	<p class="description">
		<?php esc_html_e( 'Quality WordPress uses when it saves the image sizes (thumbnails, medium, large...). Lower means smaller files; 100 is the best quality. Leave empty to use the WordPress default. The file you upload is not changed.', 'wp-media-toolkit' ); ?>
	</p>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="wpmt-jpeg-quality"><?php esc_html_e( 'JPEG quality', 'wp-media-toolkit' ); ?></label></th>
			<td>
				<input type="number" id="wpmt-jpeg-quality" name="jpeg_quality" class="small-text" min="1" max="100" step="1" placeholder="82" value="<?php echo esc_attr( $wpmt_num( $wpmt_rules['jpeg_quality'] ) ); ?>">
				<span class="wpmt-muted"><?php esc_html_e( 'WordPress default: 82', 'wp-media-toolkit' ); ?></span>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="wpmt-webp-quality"><?php esc_html_e( 'WebP quality', 'wp-media-toolkit' ); ?></label></th>
			<td>
				<input type="number" id="wpmt-webp-quality" name="webp_quality" class="small-text" min="1" max="100" step="1" placeholder="86" value="<?php echo esc_attr( $wpmt_num( $wpmt_rules['webp_quality'] ) ); ?>">
				<span class="wpmt-muted"><?php esc_html_e( 'WordPress default: 86', 'wp-media-toolkit' ); ?></span>
			</td>
		</tr>
	</table>

	<h3><?php esc_html_e( 'Large images', 'wp-media-toolkit' ); ?></h3>
	<p class="description">
		<?php esc_html_e( 'When you upload a very large photo, WordPress makes a smaller "-scaled" copy and uses it on your site instead. The original file is kept.', 'wp-media-toolkit' ); ?>
	</p>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Large-image limit', 'wp-media-toolkit' ); ?></th>
			<td>
				<fieldset class="wpmt-choice-list">
					<legend class="screen-reader-text"><?php esc_html_e( 'Large-image limit', 'wp-media-toolkit' ); ?></legend>
					<label>
						<input type="radio" name="big_image" value="default" <?php checked( $wpmt_rules['big_image'], 'default' ); ?>>
						<?php esc_html_e( 'WordPress default (2560 px)', 'wp-media-toolkit' ); ?>
					</label>
					<label>
						<input type="radio" name="big_image" value="custom" id="wpmt-big-image-custom" <?php checked( $wpmt_rules['big_image'], 'custom' ); ?>>
						<?php esc_html_e( 'Custom:', 'wp-media-toolkit' ); ?>
					</label>
					<label for="wpmt-big-image-limit" class="screen-reader-text"><?php esc_html_e( 'Limit in pixels', 'wp-media-toolkit' ); ?></label>
					<input type="number" id="wpmt-big-image-limit" name="big_image_limit" class="small-text" min="1" step="1" value="<?php echo esc_attr( $wpmt_rules['big_image_limit'] ); ?>"> px
					<br>
					<label>
						<input type="radio" name="big_image" value="off" <?php checked( $wpmt_rules['big_image'], 'off' ); ?>>
						<?php esc_html_e( 'Off: always use the original image', 'wp-media-toolkit' ); ?>
					</label>
				</fieldset>
				<p class="description"><?php esc_html_e( 'The limit is for the longer side (width or height). Images smaller than the limit are not changed.', 'wp-media-toolkit' ); ?></p>
			</td>
		</tr>
	</table>

	<h3><?php esc_html_e( 'Allowed image types', 'wp-media-toolkit' ); ?></h3>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Image types', 'wp-media-toolkit' ); ?></th>
			<td>
				<fieldset class="wpmt-choice-list">
					<legend class="screen-reader-text"><?php esc_html_e( 'Allowed image types', 'wp-media-toolkit' ); ?></legend>
					<?php foreach ( $wpmt_types as $wpmt_mime => $wpmt_type ) : ?>
						<label>
							<input type="checkbox" name="allowed_types[]" value="<?php echo esc_attr( $wpmt_mime ); ?>" <?php checked( ! in_array( $wpmt_mime, $wpmt_rules['blocked_types'], true ) ); ?>>
							<?php echo esc_html( $wpmt_type['label'] ); ?>
							<span class="wpmt-muted">(<?php echo esc_html( $wpmt_type['ext'] ); ?>)</span>
							<?php if ( 'image/avif' === $wpmt_mime && ! is_wp_version_compatible( '6.5' ) ) : ?>
								<span class="wpmt-hint"><?php esc_html_e( 'Needs WordPress 6.5 or later.', 'wp-media-toolkit' ); ?></span>
							<?php elseif ( ! wp_image_editor_supports( array( 'mime_type' => $wpmt_mime ) ) ) : ?>
								<span class="wpmt-hint"><?php esc_html_e( 'Your server can\'t create image sizes for this type: only the original file is saved.', 'wp-media-toolkit' ); ?></span>
							<?php endif; ?>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<p class="description">
					<?php esc_html_e( 'Unticked types can\'t be uploaded. Images already in the Media Library are not affected. SVG is not offered here: SVG files can contain code. Administrators can allow SVG on the SVG & Icons tab, where every SVG is checked and cleaned.', 'wp-media-toolkit' ); ?>
				</p>
			</td>
		</tr>
	</table>

	<h3><?php esc_html_e( 'File size and dimensions', 'wp-media-toolkit' ); ?></h3>
	<p class="description">
		<?php esc_html_e( 'Images outside these limits are refused when uploaded, with a message saying why. Leave a field empty for no limit. Other files (PDFs, videos...) are not checked.', 'wp-media-toolkit' ); ?>
	</p>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="wpmt-max-file-size"><?php esc_html_e( 'Maximum file size', 'wp-media-toolkit' ); ?></label></th>
			<td>
				<input type="number" id="wpmt-max-file-size" name="max_file_size" class="small-text" min="0" step="0.01" value="<?php echo esc_attr( $wpmt_num( $wpmt_rules['max_file_size'] ) ); ?>"> MB
				<p class="description">
					<?php
					printf(
						/* translators: %s: largest file the server accepts, e.g. "64 MB". */
						esc_html__( 'Your server accepts files up to %s, whatever you set here.', 'wp-media-toolkit' ),
						esc_html( size_format( $wpmt_server_max ) )
					);
					?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Minimum size', 'wp-media-toolkit' ); ?></th>
			<td>
				<label for="wpmt-min-width" class="wpmt-inline-label"><?php esc_html_e( 'Width', 'wp-media-toolkit' ); ?></label>
				<input type="number" id="wpmt-min-width" name="min_width" class="small-text" min="0" step="1" value="<?php echo esc_attr( $wpmt_num( $wpmt_rules['min_width'] ) ); ?>"> px
				<label for="wpmt-min-height" class="wpmt-inline-label wpmt-inline-gap"><?php esc_html_e( 'Height', 'wp-media-toolkit' ); ?></label>
				<input type="number" id="wpmt-min-height" name="min_height" class="small-text" min="0" step="1" value="<?php echo esc_attr( $wpmt_num( $wpmt_rules['min_height'] ) ); ?>"> px
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Maximum size', 'wp-media-toolkit' ); ?></th>
			<td>
				<label for="wpmt-max-width" class="wpmt-inline-label"><?php esc_html_e( 'Width', 'wp-media-toolkit' ); ?></label>
				<input type="number" id="wpmt-max-width" name="max_width" class="small-text" min="0" step="1" value="<?php echo esc_attr( $wpmt_num( $wpmt_rules['max_width'] ) ); ?>"> px
				<label for="wpmt-max-height" class="wpmt-inline-label wpmt-inline-gap"><?php esc_html_e( 'Height', 'wp-media-toolkit' ); ?></label>
				<input type="number" id="wpmt-max-height" name="max_height" class="small-text" min="0" step="1" value="<?php echo esc_attr( $wpmt_num( $wpmt_rules['max_height'] ) ); ?>"> px
				<p class="description">
					<?php esc_html_e( 'Bigger images are refused, not resized. To shrink big images automatically instead, use the large-image limit above.', 'wp-media-toolkit' ); ?>
				</p>
			</td>
		</tr>
	</table>

	<h3><?php esc_html_e( 'File names, titles and alt text', 'wp-media-toolkit' ); ?></h3>
	<p class="description">
		<?php esc_html_e( 'For new uploads only. Files already in the Media Library keep their names, titles and alt text.', 'wp-media-toolkit' ); ?>
	</p>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'File names', 'wp-media-toolkit' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="clean_names" value="1" <?php checked( $wpmt_rules['clean_names'] ); ?>>
					<?php esc_html_e( 'Clean file names: lowercase, no spaces, accents or special characters', 'wp-media-toolkit' ); ?>
				</label>
				<p class="description">
					<?php
					printf(
						/* translators: 1: example file name, 2: the cleaned file name. */
						esc_html__( 'Example: %1$s is saved as %2$s. Applies to every uploaded file (images, PDFs...), not to icons of the icon library.', 'wp-media-toolkit' ),
						'<code>Café Menu_Final (2).JPG</code>',
						'<code>cafe-menu-final-2.jpg</code>'
					);
					?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Title', 'wp-media-toolkit' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="auto_title" value="1" <?php checked( $wpmt_rules['auto_title'] ); ?>>
					<?php esc_html_e( 'Make a readable title from the file name', 'wp-media-toolkit' ); ?>
				</label>
				<p class="description">
					<?php
					printf(
						/* translators: 1: title WordPress would use, 2: the readable title. */
						esc_html__( 'WordPress uses the file name as the title (%1$s); this makes it %2$s. A title saved in the photo itself (e.g. by Lightroom) is kept.', 'wp-media-toolkit' ),
						'<code>my-holiday_photo</code>',
						'<code>My holiday photo</code>'
					);
					?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Alt text', 'wp-media-toolkit' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="auto_alt" value="1" <?php checked( $wpmt_rules['auto_alt'] ); ?>>
					<?php esc_html_e( 'Use the title as alt text when an image has none', 'wp-media-toolkit' ); ?>
				</label>
				<p class="description">
					<?php esc_html_e( 'Not for camera, phone and screenshot names such as "IMG_1234" or "Screenshot 2026-12-25": they don\'t describe the picture, so the alt text stays empty for you to write. Alt text from a file name is a start; a real description is better for visitors who can\'t see the image.', 'wp-media-toolkit' ); ?>
				</p>
			</td>
		</tr>
	</table>

	<h3><?php esc_html_e( 'Photo data (EXIF)', 'wp-media-toolkit' ); ?></h3>
	<p class="description">
		<?php esc_html_e( 'Photos from phones and cameras carry hidden data: often the exact place where they were taken (GPS), the camera and its serial number, dates and editing software. Anyone who downloads the image can read it.', 'wp-media-toolkit' ); ?>
	</p>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Remove photo data', 'wp-media-toolkit' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="strip_meta" value="1" <?php checked( $wpmt_rules['strip_meta'] ); ?>>
					<?php esc_html_e( 'Remove location, camera, dates and other hidden data from uploaded photos (JPEG, PNG, WebP)', 'wp-media-toolkit' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'No quality loss: the picture is not saved again, only the hidden data is cut out of the file. The orientation (so phone photos stay upright) and the color profile are kept. The camera details shown in the image details are read by WordPress before the data is removed. New uploads only.', 'wp-media-toolkit' ); ?></p>
				<p>
					<input type="hidden" name="strip_keep_copyright" value="0">
					<label>
						<input type="checkbox" name="strip_keep_copyright" value="1" <?php checked( $wpmt_rules['strip_keep_copyright'] ); ?>>
						<?php esc_html_e( 'Keep the author and copyright', 'wp-media-toolkit' ); ?>
					</label>
				</p>
			</td>
		</tr>
	</table>

	<p>
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Changes', 'wp-media-toolkit' ); ?></button>
	</p>
</form>
