<?php
/**
 * Watermark: keep it off the images the site itself uses (owner's request: logos, banners, backgrounds...).
 *
 * - When an image becomes the site logo, site icon, header or background image (Customizer, Settings >
 *   General, or the block editor's Site Logo), its watermark is removed. These images are skipped from then on
 *   (wpmt_watermark_skip_reason() code 'site').
 * - Before WordPress crops an image for the logo/icon/header (Customizer), the image's watermark is removed,
 *   so the cropped copy is clean. The cropped copy itself is skipped too.
 *
 * Other ways to keep images clean: per-image "Don't add a watermark" (admin/media-watermark.php) and the
 * skip rules on the Watermark tab (size, banner shape, file name words, types).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'customize_save_after', 'wpmt_watermark_release_site_images' );
foreach ( array( 'site_icon', 'site_logo' ) as $wpmt_option ) {
	add_action( 'update_option_' . $wpmt_option, 'wpmt_watermark_release_site_images' );
	add_action( 'add_option_' . $wpmt_option, 'wpmt_watermark_release_site_images' );
}
unset( $wpmt_option );
add_action( 'wp_ajax_crop-image', 'wpmt_watermark_before_crop', 0 );

/**
 * Remove the watermark from the images the site uses as logo, icon, header, background or watermark.
 */
function wpmt_watermark_release_site_images() {
	foreach ( wpmt_watermark_site_image_ids( true ) as $attachment_id ) {
		if ( wpmt_watermark_is_applied( $attachment_id ) ) {
			wpmt_watermark_restore( $attachment_id );
		}
	}
}

/**
 * Runs just before WordPress crops an image (Customizer: logo, icon, header). Checks the same nonce
 * and permission as WordPress, removes the watermark of the source image, and excludes that image.
 */
function wpmt_watermark_before_crop() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified below with WordPress' own nonce.
	$attachment_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$nonce         = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	// phpcs:enable

	if ( ! $attachment_id || ! wp_verify_nonce( $nonce, 'image_editor-' . $attachment_id ) || ! current_user_can( 'edit_post', $attachment_id ) ) {
		return;
	}
	if ( wpmt_watermark_is_applied( $attachment_id ) ) {
		wpmt_watermark_restore( $attachment_id );
	}
	update_post_meta( $attachment_id, WPMT_WATERMARK_EXCLUDE, 1 );
}
