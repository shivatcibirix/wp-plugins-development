<?php
/**
 * Watermark tab, "Settings" section (#17, #18): the watermark (text or image), position, size, opacity,
 * sizes, and which images are skipped (logos, banners, backgrounds...). Live preview: admin/js/watermark.js.
 * Handler: admin/watermark.php. Settings format: includes/watermark.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_wm        = wpmt_watermark_settings();
$wpmt_gd        = wpmt_watermark_gd_supported();
$wpmt_mark_url  = '';
$wpmt_image_url = '';
$wpmt_full_url  = '';

if ( 'text' === $wpmt_wm['type'] && $wpmt_wm['text_file'] && wpmt_watermark_mark_file() ) {
	$wpmt_uploads  = wp_upload_dir( null, false );
	$wpmt_mark_url = trailingslashit( $wpmt_uploads['baseurl'] ) . 'wp-media-toolkit/watermark/' . rawurlencode( $wpmt_wm['text_file'] );
}
if ( $wpmt_wm['image_id'] ) {
	$wpmt_image_url = (string) wp_get_attachment_image_url( $wpmt_wm['image_id'], 'medium' );
	$wpmt_full_url  = (string) wp_get_attachment_image_url( $wpmt_wm['image_id'], 'full' );
	if ( 'image' === $wpmt_wm['type'] ) {
		$wpmt_mark_url = $wpmt_full_url;
	}
}

// Preview photo: the newest image without a watermark (so the preview shows only the new one).
$wpmt_sample = get_posts(
	array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_mime_type' => array( 'image/jpeg', 'image/webp' ),
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'post__not_in'   => wpmt_watermark_site_image_ids(), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- A handful of IDs.
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One row, admin only.
			array(
				'key'     => WPMT_WATERMARK_FLAG,
				'compare' => 'NOT EXISTS',
			),
		),
	)
);
$wpmt_sample_url = $wpmt_sample ? (string) wp_get_attachment_image_url( $wpmt_sample[0], 'large' ) : '';
?>
<p class="wpmt-intro">
	<?php esc_html_e( 'Add your name, logo or website address to your images, so they are credited when shared.', 'wp-media-toolkit' ); ?>
</p>

<?php if ( ! $wpmt_gd ) : ?>
	<div class="notice notice-error inline">
		<p><?php esc_html_e( 'This server has no GD image library, which the watermark needs. Ask your hosting provider to turn on the PHP "gd" extension.', 'wp-media-toolkit' ); ?></p>
	</div>
<?php elseif ( 'text' === $wpmt_wm['type'] && ! $wpmt_mark_url && $wpmt_wm['text'] && wpmt_get_setting( 'watermark' ) ) : ?>
	<div class="notice notice-warning inline">
		<p><?php esc_html_e( 'The text watermark is not created yet (for example after importing settings). Click Save Changes once.', 'wp-media-toolkit' ); ?></p>
	</div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wpmt-watermark-form" data-wpmt-unsaved>
	<input type="hidden" name="action" value="wpmt_save_watermark">
	<input type="hidden" name="text_png" value="" id="wpmt-wm-text-png">
	<?php wp_nonce_field( 'wpmt_save_watermark' ); ?>

	<div class="wpmt-wm-layout">
		<div class="wpmt-wm-fields">
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Add on upload', 'wp-media-toolkit' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="wm[enabled]" value="1" <?php checked( $wpmt_wm['enabled'] ); ?> <?php disabled( ! $wpmt_gd ); ?>>
							<?php esc_html_e( 'Add the watermark to images when they are uploaded', 'wp-media-toolkit' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'For images you already uploaded, use Bulk watermark.', 'wp-media-toolkit' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Watermark', 'wp-media-toolkit' ); ?></th>
					<td>
						<fieldset class="wpmt-inline-choices">
							<legend class="screen-reader-text"><?php esc_html_e( 'Watermark type', 'wp-media-toolkit' ); ?></legend>
							<label><input type="radio" name="wm[type]" value="text" <?php checked( 'text', $wpmt_wm['type'] ); ?>> <?php esc_html_e( 'Text', 'wp-media-toolkit' ); ?></label>
							<label><input type="radio" name="wm[type]" value="image" <?php checked( 'image', $wpmt_wm['type'] ); ?>> <?php esc_html_e( 'Image (e.g. your logo)', 'wp-media-toolkit' ); ?></label>
						</fieldset>

						<div class="wpmt-wm-text" data-wpmt-wm-show="text">
							<p>
								<label for="wpmt-wm-text" class="screen-reader-text"><?php esc_html_e( 'Watermark text', 'wp-media-toolkit' ); ?></label>
								<input type="text" name="wm[text]" id="wpmt-wm-text" class="regular-text" maxlength="100" value="<?php echo esc_attr( $wpmt_wm['text'] ); ?>">
							</p>
							<p class="wpmt-wm-text-style">
								<label>
									<span class="screen-reader-text"><?php esc_html_e( 'Font', 'wp-media-toolkit' ); ?></span>
									<select name="wm[font]" id="wpmt-wm-font">
										<?php foreach ( wpmt_watermark_fonts() as $wpmt_key => $wpmt_font ) : ?>
											<option value="<?php echo esc_attr( $wpmt_key ); ?>" <?php selected( $wpmt_key, $wpmt_wm['font'] ); ?>><?php echo esc_html( $wpmt_font['label'] ); ?></option>
										<?php endforeach; ?>
									</select>
								</label>
								<label><input type="color" name="wm[color]" id="wpmt-wm-color" value="<?php echo esc_attr( $wpmt_wm['color'] ); ?>"> <?php esc_html_e( 'Color', 'wp-media-toolkit' ); ?></label>
								<label><input type="checkbox" name="wm[bold]" id="wpmt-wm-bold" value="1" <?php checked( $wpmt_wm['bold'] ); ?>> <?php esc_html_e( 'Bold', 'wp-media-toolkit' ); ?></label>
								<label><input type="checkbox" name="wm[shadow]" id="wpmt-wm-shadow" value="1" <?php checked( $wpmt_wm['shadow'] ); ?>> <?php esc_html_e( 'Shadow', 'wp-media-toolkit' ); ?></label>
							</p>
							<p class="description"><?php esc_html_e( 'The shadow keeps white text readable on light photos.', 'wp-media-toolkit' ); ?></p>
						</div>

						<div class="wpmt-wm-image" data-wpmt-wm-show="image">
							<input type="hidden" name="wm[image_id]" id="wpmt-wm-image-id" value="<?php echo esc_attr( $wpmt_wm['image_id'] ); ?>">
							<img src="<?php echo esc_url( $wpmt_image_url ); ?>" data-full="<?php echo esc_url( $wpmt_full_url ); ?>" alt="" class="wpmt-wm-thumb" id="wpmt-wm-thumb" <?php echo $wpmt_image_url ? '' : 'hidden'; ?>>
							<p>
								<button type="button" class="button" id="wpmt-wm-choose"><?php esc_html_e( 'Choose image', 'wp-media-toolkit' ); ?></button>
							</p>
							<p class="description"><?php esc_html_e( 'A PNG with a transparent background works best. The watermark image itself never gets a watermark.', 'wp-media-toolkit' ); ?></p>
						</div>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Position', 'wp-media-toolkit' ); ?></th>
					<td>
						<fieldset class="wpmt-position-grid">
							<legend class="screen-reader-text"><?php esc_html_e( 'Position', 'wp-media-toolkit' ); ?></legend>
							<?php foreach ( wpmt_watermark_positions() as $wpmt_key => $wpmt_label ) : ?>
								<label title="<?php echo esc_attr( $wpmt_label ); ?>">
									<input type="radio" name="wm[position]" value="<?php echo esc_attr( $wpmt_key ); ?>" <?php checked( $wpmt_key, $wpmt_wm['position'] ); ?>>
									<span class="screen-reader-text"><?php echo esc_html( $wpmt_label ); ?></span>
								</label>
							<?php endforeach; ?>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wpmt-wm-width"><?php esc_html_e( 'Size', 'wp-media-toolkit' ); ?></label></th>
					<td>
						<input type="range" name="wm[width]" id="wpmt-wm-width" min="5" max="100" value="<?php echo esc_attr( $wpmt_wm['width'] ); ?>">
						<output for="wpmt-wm-width"><?php echo esc_html( $wpmt_wm['width'] ); ?></output>%
						<p class="description"><?php esc_html_e( 'Width of the watermark, as a share of each image\'s width, so it fits every size.', 'wp-media-toolkit' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wpmt-wm-opacity"><?php esc_html_e( 'Opacity', 'wp-media-toolkit' ); ?></label></th>
					<td>
						<input type="range" name="wm[opacity]" id="wpmt-wm-opacity" min="5" max="100" value="<?php echo esc_attr( $wpmt_wm['opacity'] ); ?>">
						<output for="wpmt-wm-opacity"><?php echo esc_html( $wpmt_wm['opacity'] ); ?></output>%
						<p class="description"><?php esc_html_e( '100% = solid. Lower values let the photo show through.', 'wp-media-toolkit' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wpmt-wm-margin"><?php esc_html_e( 'Margin', 'wp-media-toolkit' ); ?></label></th>
					<td>
						<input type="number" name="wm[margin]" id="wpmt-wm-margin" class="small-text" min="0" max="25" value="<?php echo esc_attr( $wpmt_wm['margin'] ); ?>"> %
						<p class="description"><?php esc_html_e( 'Distance from the edges, as a share of the image width.', 'wp-media-toolkit' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<div class="wpmt-wm-preview-box">
			<strong><?php esc_html_e( 'Preview', 'wp-media-toolkit' ); ?></strong>
			<div class="wpmt-wm-preview" id="wpmt-wm-preview">
				<?php if ( $wpmt_sample_url ) : ?>
					<img src="<?php echo esc_url( $wpmt_sample_url ); ?>" alt="" class="wpmt-wm-preview-photo">
				<?php else : ?>
					<div class="wpmt-wm-preview-blank"></div>
				<?php endif; ?>
				<img src="<?php echo esc_url( $wpmt_mark_url ); ?>" alt="" class="wpmt-wm-preview-mark" id="wpmt-wm-preview-mark" <?php echo $wpmt_mark_url ? '' : 'hidden'; ?>>
			</div>
			<p class="description"><?php esc_html_e( 'Updates as you change the settings. Your newest image is used as the example.', 'wp-media-toolkit' ); ?></p>
		</div>
	</div>

	<?php require WPMT_PATH . 'admin/views/parts/watermark-rules.php'; ?>

	<p>
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Changes', 'wp-media-toolkit' ); ?></button>
	</p>
</form>
