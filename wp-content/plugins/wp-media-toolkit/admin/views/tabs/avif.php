<?php
/**
 * Tab: AVIF Conversion (roadmap #38). "Coming soon" (owner, 2026-12-28): the tab is in the menu, the conversion is not built yet.
 * Shows what is planned and, read-only, whether this server can make AVIF files. Nothing is saved or changed here.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_gd_info    = function_exists( 'gd_info' ) ? gd_info() : array();
$wpmt_avif_check = array(
	array(
		__( 'GD library (used first by this plugin)', 'wp-media-toolkit' ),
		function_exists( 'imageavif' ) && ! empty( $wpmt_gd_info['AVIF Support'] ),
		__( 'Needs PHP 8.1 or later with AVIF support built into GD.', 'wp-media-toolkit' ),
	),
	array(
		__( 'Imagick library', 'wp-media-toolkit' ),
		class_exists( 'Imagick' ) && array() !== Imagick::queryFormats( 'AVIF' ),
		__( 'Needs ImageMagick with an AVIF encoder.', 'wp-media-toolkit' ),
	),
	array(
		__( 'WordPress can save AVIF files', 'wp-media-toolkit' ),
		wp_image_editor_supports( array( 'mime_type' => 'image/avif' ) ),
		__( 'Needs WordPress 6.5 or later and one of the libraries above.', 'wp-media-toolkit' ),
	),
);
?>
<div class="notice notice-info inline">
	<p><strong><?php esc_html_e( 'Coming soon.', 'wp-media-toolkit' ); ?></strong>
	<?php esc_html_e( 'AVIF conversion is planned for a later version. Nothing on this tab changes your images yet.', 'wp-media-toolkit' ); ?></p>
</div>

<h3><?php esc_html_e( 'What is planned', 'wp-media-toolkit' ); ?></h3>
<p><?php esc_html_e( 'AVIF is a newer image format than WebP: photos are usually smaller again at the same quality. It will work like WebP Conversion:', 'wp-media-toolkit' ); ?></p>
<ul class="ul-disc">
	<li><?php esc_html_e( 'AVIF copies made next to your JPEG and PNG files on upload, kept only when smaller. Your original files are never changed.', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'Convert images you already uploaded, in bulk.', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'Show the AVIF copy to visitors, with the WebP or original file for browsers that can\'t show AVIF.', 'wp-media-toolkit' ); ?></li>
</ul>
<p class="description"><?php esc_html_e( 'Making AVIF files is much slower than WebP and only works on servers that support it (see below).', 'wp-media-toolkit' ); ?></p>

<h3><?php esc_html_e( 'Can this server make AVIF files?', 'wp-media-toolkit' ); ?></h3>
<table class="widefat striped wpmt-avif-check">
	<tbody>
		<?php foreach ( $wpmt_avif_check as $wpmt_row ) : ?>
			<tr>
				<td><?php echo esc_html( $wpmt_row[0] ); ?></td>
				<td>
					<?php if ( $wpmt_row[1] ) : ?>
						<span class="wpmt-badge wpmt-badge-custom"><?php esc_html_e( 'Yes', 'wp-media-toolkit' ); ?></span>
					<?php else : ?>
						<span class="wpmt-badge"><?php esc_html_e( 'No', 'wp-media-toolkit' ); ?></span>
						<span class="description"><?php echo esc_html( $wpmt_row[2] ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
<p class="description">
	<?php
	/* translators: %s: PHP version, e.g. 8.2.29. */
	echo esc_html( sprintf( __( 'This server runs PHP %s. Ask your hosting provider if AVIF support is missing.', 'wp-media-toolkit' ), PHP_VERSION ) );
	?>
</p>
