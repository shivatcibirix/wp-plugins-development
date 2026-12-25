<?php
/**
 * Tab: Overview (roadmap #21). Figures at a glance, from cheap live counts:
 * images (admin/batch.php), image sizes (includes/image-sizes.php), WebP copies and space saved
 * (flag '_wpmt_has_webp', includes/webp.php), watermarks, exclusions and backups (includes/watermark.php),
 * icons and sets (includes/icons.php).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_images   = wpmt_batch_count_images();
$wpmt_sizes    = wpmt_image_sizes_list();
$wpmt_sizes_on = count( wp_list_filter( $wpmt_sizes, array( 'enabled' => true ) ) );
$wpmt_custom   = count( wp_list_filter( $wpmt_sizes, array( 'source' => 'custom' ) ) );

$wpmt_webp       = wpmt_webp_settings();
$wpmt_webp_stats = wpmt_webp_stats();
$wpmt_webp_total = $wpmt_webp['types'] ? wpmt_batch_count_images( $wpmt_webp['types'] ) : 0;
$wpmt_webp_done  = min( $wpmt_webp_stats['images'], $wpmt_webp_total );

$wpmt_wm       = wpmt_watermark_settings();
$wpmt_wm_stats = wpmt_watermark_stats();
$wpmt_wm_total = $wpmt_wm['types'] ? wpmt_batch_count_images( $wpmt_wm['types'] ) : 0;
$wpmt_wm_done  = min( $wpmt_wm_stats['images'], $wpmt_wm_total );

$wpmt_icons  = wpmt_icons_stats();
$wpmt_alt    = wpmt_alt_stats();
$wpmt_alt_ok = $wpmt_alt['images'] - $wpmt_alt['missing'];

/**
 * Whole percentage, 0 when there is nothing to count.
 *
 * @param int $part  Part.
 * @param int $total Total.
 * @return int
 */
$wpmt_percent = function ( $part, $total ) {
	return $total ? (int) floor( $part / $total * 100 ) : 0;
};

/**
 * "On" / "Off" badge.
 *
 * @param bool $on State.
 * @return string HTML.
 */
$wpmt_state = function ( $on ) {
	return $on
		? '<span class="wpmt-state is-on">' . esc_html__( 'On', 'wp-media-toolkit' ) . '</span>'
		: '<span class="wpmt-state">' . esc_html__( 'Off', 'wp-media-toolkit' ) . '</span>';
};
?>
<p class="wpmt-intro"><?php esc_html_e( 'Your Media Library at a glance.', 'wp-media-toolkit' ); ?></p>

<div class="wpmt-stats-grid">
	<div class="wpmt-stat-card">
		<h3><span class="dashicons dashicons-format-image" aria-hidden="true"></span> <?php esc_html_e( 'Images', 'wp-media-toolkit' ); ?></h3>
		<p class="wpmt-stat-number"><?php echo esc_html( number_format_i18n( $wpmt_images ) ); ?></p>
		<p class="wpmt-stat-line"><?php esc_html_e( 'in the Media Library (SVG files not counted)', 'wp-media-toolkit' ); ?></p>
		<p class="wpmt-stat-link"><a href="<?php echo esc_url( admin_url( 'upload.php?mode=list' ) ); ?>"><?php esc_html_e( 'Open the Media Library', 'wp-media-toolkit' ); ?></a></p>
	</div>

	<div class="wpmt-stat-card">
		<h3><span class="dashicons dashicons-chart-area" aria-hidden="true"></span> <?php esc_html_e( 'Space saved', 'wp-media-toolkit' ); ?></h3>
		<p class="wpmt-stat-number"><?php echo esc_html( $wpmt_webp_stats['saved'] ? size_format( $wpmt_webp_stats['saved'], 1 ) : '0 B' ); ?></p>
		<p class="wpmt-stat-line"><?php esc_html_e( 'smaller pages for visitors, thanks to the WebP copies', 'wp-media-toolkit' ); ?></p>
		<p class="wpmt-stat-line">
			<?php esc_html_e( 'Shown to visitors:', 'wp-media-toolkit' ); ?>
			<?php echo wp_kses_post( $wpmt_state( $wpmt_webp['serve'] ) ); ?>
		</p>
	</div>

	<div class="wpmt-stat-card">
		<h3><span class="dashicons dashicons-update" aria-hidden="true"></span> <?php esc_html_e( 'WebP', 'wp-media-toolkit' ); ?></h3>
		<p class="wpmt-stat-number"><?php echo esc_html( $wpmt_percent( $wpmt_webp_done, $wpmt_webp_total ) ); ?>%</p>
		<div class="wpmt-stat-bar" role="presentation"><span style="width: <?php echo esc_attr( $wpmt_percent( $wpmt_webp_done, $wpmt_webp_total ) ); ?>%"></span></div>
		<p class="wpmt-stat-line">
			<?php
			printf(
				/* translators: 1: images with WebP copies, 2: images that can be converted. */
				esc_html__( '%1$s of %2$s JPEG/PNG images have WebP copies', 'wp-media-toolkit' ),
				esc_html( number_format_i18n( $wpmt_webp_done ) ),
				esc_html( number_format_i18n( $wpmt_webp_total ) )
			);
			?>
		</p>
		<p class="wpmt-stat-line"><?php esc_html_e( 'Convert on upload:', 'wp-media-toolkit' ); ?> <?php echo wp_kses_post( $wpmt_state( $wpmt_webp['enabled'] ) ); ?></p>
		<p class="wpmt-stat-link"><a href="<?php echo esc_url( wpmt_tab_url( 'webp', $wpmt_webp_done < $wpmt_webp_total ? 'convert' : 'settings' ) ); ?>"><?php echo esc_html( $wpmt_webp_done < $wpmt_webp_total ? __( 'Convert existing images', 'wp-media-toolkit' ) : __( 'WebP settings', 'wp-media-toolkit' ) ); ?></a></p>
	</div>

	<div class="wpmt-stat-card">
		<h3><span class="dashicons dashicons-shield" aria-hidden="true"></span> <?php esc_html_e( 'Watermark', 'wp-media-toolkit' ); ?></h3>
		<p class="wpmt-stat-number"><?php echo esc_html( $wpmt_percent( $wpmt_wm_done, $wpmt_wm_total ) ); ?>%</p>
		<div class="wpmt-stat-bar" role="presentation"><span style="width: <?php echo esc_attr( $wpmt_percent( $wpmt_wm_done, $wpmt_wm_total ) ); ?>%"></span></div>
		<p class="wpmt-stat-line">
			<?php
			printf(
				/* translators: 1: watermarked images, 2: images of the chosen types. */
				esc_html__( '%1$s of %2$s images of the chosen types are watermarked', 'wp-media-toolkit' ),
				esc_html( number_format_i18n( $wpmt_wm_done ) ),
				esc_html( number_format_i18n( $wpmt_wm_total ) )
			);
			?>
		</p>
		<p class="wpmt-stat-line">
			<?php
			printf(
				/* translators: 1: number of excluded images, 2: disk space of the backups, e.g. "120 MB". */
				esc_html__( 'Excluded by you: %1$s · Backups: %2$s', 'wp-media-toolkit' ),
				esc_html( number_format_i18n( $wpmt_wm_stats['excluded'] ) ),
				esc_html( $wpmt_wm_stats['backup_bytes'] ? size_format( $wpmt_wm_stats['backup_bytes'], 1 ) : '0 B' )
			);
			?>
		</p>
		<p class="wpmt-stat-line"><?php esc_html_e( 'Add on upload:', 'wp-media-toolkit' ); ?> <?php echo wp_kses_post( $wpmt_state( $wpmt_wm['enabled'] ) ); ?></p>
		<p class="wpmt-stat-link"><a href="<?php echo esc_url( wpmt_tab_url( 'watermark', wpmt_watermark_ready() ? 'bulk' : 'settings' ) ); ?>"><?php echo esc_html( wpmt_watermark_ready() ? __( 'Bulk watermark', 'wp-media-toolkit' ) : __( 'Choose a watermark', 'wp-media-toolkit' ) ); ?></a></p>
	</div>

	<div class="wpmt-stat-card">
		<h3><span class="dashicons dashicons-universal-access-alt" aria-hidden="true"></span> <?php esc_html_e( 'Alt text', 'wp-media-toolkit' ); ?></h3>
		<p class="wpmt-stat-number"><?php echo esc_html( $wpmt_percent( $wpmt_alt_ok, $wpmt_alt['images'] ) ); ?>%</p>
		<div class="wpmt-stat-bar" role="presentation"><span style="width: <?php echo esc_attr( $wpmt_percent( $wpmt_alt_ok, $wpmt_alt['images'] ) ); ?>%"></span></div>
		<p class="wpmt-stat-line">
			<?php
			printf(
				/* translators: 1: images with alt text, 2: all images. */
				esc_html__( '%1$s of %2$s images have alt text (icons not counted)', 'wp-media-toolkit' ),
				esc_html( number_format_i18n( $wpmt_alt_ok ) ),
				esc_html( number_format_i18n( $wpmt_alt['images'] ) )
			);
			?>
		</p>
		<p class="wpmt-stat-line">
			<?php
			/* translators: %s: number of images. */
			echo esc_html( sprintf( _n( '%s image without alt text', '%s images without alt text', $wpmt_alt['missing'], 'wp-media-toolkit' ), number_format_i18n( $wpmt_alt['missing'] ) ) );
			?>
		</p>
		<?php if ( $wpmt_alt['missing'] ) : ?>
			<p class="wpmt-stat-link"><a href="<?php echo esc_url( admin_url( 'upload.php?mode=list&wpmt_alt=missing' ) ); ?>"><?php esc_html_e( 'Add the missing alt text', 'wp-media-toolkit' ); ?></a></p>
		<?php endif; ?>
	</div>

	<div class="wpmt-stat-card">
		<h3><span class="dashicons dashicons-art" aria-hidden="true"></span> <?php esc_html_e( 'Icons', 'wp-media-toolkit' ); ?></h3>
		<p class="wpmt-stat-number"><?php echo esc_html( number_format_i18n( $wpmt_icons['icons'] ) ); ?></p>
		<p class="wpmt-stat-line">
			<?php
			/* translators: %s: number of icon sets. */
			echo esc_html( sprintf( _n( 'icons in %s set', 'icons in %s sets', $wpmt_icons['sets'], 'wp-media-toolkit' ), number_format_i18n( $wpmt_icons['sets'] ) ) );
			?>
		</p>
		<p class="wpmt-stat-line"><?php esc_html_e( 'SVG uploads:', 'wp-media-toolkit' ); ?> <?php echo wp_kses_post( $wpmt_state( wpmt_svg_settings()['enabled'] ) ); ?></p>
		<p class="wpmt-stat-link"><a href="<?php echo esc_url( wpmt_tab_url( 'icons' ) ); ?>"><?php esc_html_e( 'Open the icon library', 'wp-media-toolkit' ); ?></a></p>
	</div>

	<div class="wpmt-stat-card">
		<h3><span class="dashicons dashicons-images-alt2" aria-hidden="true"></span> <?php esc_html_e( 'Image sizes', 'wp-media-toolkit' ); ?></h3>
		<p class="wpmt-stat-number">
			<?php
			printf(
				/* translators: 1: sizes turned on, 2: all sizes. */
				esc_html__( '%1$s of %2$s', 'wp-media-toolkit' ),
				esc_html( number_format_i18n( $wpmt_sizes_on ) ),
				esc_html( number_format_i18n( count( $wpmt_sizes ) ) )
			);
			?>
		</p>
		<p class="wpmt-stat-line"><?php esc_html_e( 'sizes are created for each upload', 'wp-media-toolkit' ); ?></p>
		<p class="wpmt-stat-line">
			<?php
			printf(
				/* translators: 1: sizes turned off, 2: custom sizes. */
				esc_html__( 'Turned off: %1$s · Custom: %2$s', 'wp-media-toolkit' ),
				esc_html( number_format_i18n( count( $wpmt_sizes ) - $wpmt_sizes_on ) ),
				esc_html( number_format_i18n( $wpmt_custom ) )
			);
			?>
		</p>
		<p class="wpmt-stat-link"><a href="<?php echo esc_url( wpmt_tab_url( 'image-sizes' ) ); ?>"><?php esc_html_e( 'Manage image sizes', 'wp-media-toolkit' ); ?></a></p>
	</div>
</div>
