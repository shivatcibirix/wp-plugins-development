<?php
/**
 * Image Sizes tab, "Add a custom size" section.
 * Handler: wpmt_handle_add_image_size() in admin/image-sizes.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_crop_options = wpmt_image_sizes_crop_options();
?>
<p class="wpmt-intro">
	<?php esc_html_e( 'Add your own image size. WordPress will create it for every image you upload from now on. To create it for images you already uploaded, use the Regenerate images tab afterwards.', 'wp-media-toolkit' ); ?>
</p>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpmt-add-size">
	<input type="hidden" name="action" value="wpmt_add_image_size">
	<?php wp_nonce_field( 'wpmt_add_image_size' ); ?>

	<p class="wpmt-field">
		<label for="wpmt-size-label"><?php esc_html_e( 'Name', 'wp-media-toolkit' ); ?></label>
		<input type="text" id="wpmt-size-label" name="label" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. Hero Banner', 'wp-media-toolkit' ); ?>">
	</p>
	<p class="wpmt-field">
		<label for="wpmt-size-width"><?php esc_html_e( 'Width (px)', 'wp-media-toolkit' ); ?></label>
		<input type="number" id="wpmt-size-width" name="width" class="small-text" min="0" step="1" value="0">
	</p>
	<p class="wpmt-field">
		<label for="wpmt-size-height"><?php esc_html_e( 'Height (px)', 'wp-media-toolkit' ); ?></label>
		<input type="number" id="wpmt-size-height" name="height" class="small-text" min="0" step="1" value="0">
	</p>
	<p class="wpmt-field">
		<label for="wpmt-size-crop"><?php esc_html_e( 'Crop', 'wp-media-toolkit' ); ?></label>
		<select id="wpmt-size-crop" name="crop">
			<?php foreach ( $wpmt_crop_options as $wpmt_key => $wpmt_label ) : ?>
				<option value="<?php echo esc_attr( $wpmt_key ); ?>"><?php echo esc_html( $wpmt_label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p class="wpmt-field wpmt-field-submit">
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Add Size', 'wp-media-toolkit' ); ?></button>
	</p>
</form>
