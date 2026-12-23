<?php
/**
 * Image Sizes tab, "All sizes" section: a table of every size (on/off, width, height, crop; name for custom sizes).
 * Handler: wpmt_handle_save_image_sizes() in admin/image-sizes.php. Data: includes/image-sizes.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_sizes        = wpmt_image_sizes_list();
$wpmt_crop_options = wpmt_image_sizes_crop_options();
$wpmt_enabled      = count( wp_list_filter( $wpmt_sizes, array( 'enabled' => true ) ) );
$wpmt_sources      = array(
	'core'   => __( 'WordPress', 'wp-media-toolkit' ),
	'theme'  => __( 'Theme / plugin', 'wp-media-toolkit' ),
	'custom' => __( 'Custom', 'wp-media-toolkit' ),
);
// Sizes the Media Library itself uses for previews: warn before turning them off.
$wpmt_preview_sizes = array( 'thumbnail', 'medium' );
?>
<p class="wpmt-intro">
	<?php esc_html_e( 'When you upload an image, WordPress also saves a copy in each size below. Turn off the sizes you don\'t need to save disk space.', 'wp-media-toolkit' ); ?>
</p>

<p class="wpmt-summary">
	<?php
	printf(
		/* translators: %s: number of image sizes that are turned on. */
		esc_html( _n( 'Each upload creates up to %s extra image file.', 'Each upload creates up to %s extra image files.', $wpmt_enabled, 'wp-media-toolkit' ) ),
		'<strong>' . esc_html( number_format_i18n( $wpmt_enabled ) ) . '</strong>'
	);
	?>
</p>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wpmt-unsaved>
	<input type="hidden" name="action" value="wpmt_save_image_sizes">
	<?php wp_nonce_field( 'wpmt_save_image_sizes' ); ?>

	<table class="widefat wpmt-table wpmt-sizes-table">
		<thead>
			<tr>
				<th class="wpmt-col-toggle"><?php esc_html_e( 'On', 'wp-media-toolkit' ); ?></th>
				<th><?php esc_html_e( 'Size', 'wp-media-toolkit' ); ?></th>
				<th><?php esc_html_e( 'Added by', 'wp-media-toolkit' ); ?></th>
				<th class="wpmt-col-num"><?php esc_html_e( 'Width (px)', 'wp-media-toolkit' ); ?></th>
				<th class="wpmt-col-num"><?php esc_html_e( 'Height (px)', 'wp-media-toolkit' ); ?></th>
				<th><?php esc_html_e( 'Crop', 'wp-media-toolkit' ); ?></th>
				<th class="wpmt-col-actions"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'wp-media-toolkit' ); ?></span></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $wpmt_sizes as $wpmt_slug => $wpmt_size ) : ?>
				<?php $wpmt_name = 'sizes[' . $wpmt_slug . ']'; ?>
				<tr class="<?php echo $wpmt_size['enabled'] ? '' : 'is-off'; ?>">
					<td class="wpmt-col-toggle">
						<label class="wpmt-switch">
							<input type="checkbox" class="wpmt-size-toggle" name="<?php echo esc_attr( $wpmt_name ); ?>[enabled]" value="1" <?php checked( $wpmt_size['enabled'] ); ?>>
							<span class="wpmt-switch-slider" aria-hidden="true"></span>
							<span class="screen-reader-text">
								<?php
								/* translators: %s: image size name. */
								echo esc_html( sprintf( __( 'Create the %s size', 'wp-media-toolkit' ), $wpmt_size['label'] ) );
								?>
							</span>
						</label>
					</td>
					<td>
						<?php if ( 'custom' === $wpmt_size['source'] ) : ?>
							<?php // Custom sizes can be renamed. Only the name changes; the slug (used by existing files) stays. ?>
							<label for="wpmt-label-<?php echo esc_attr( $wpmt_slug ); ?>" class="screen-reader-text"><?php esc_html_e( 'Name', 'wp-media-toolkit' ); ?></label>
							<input type="text" id="wpmt-label-<?php echo esc_attr( $wpmt_slug ); ?>" class="wpmt-size-label" name="<?php echo esc_attr( $wpmt_name ); ?>[label]" value="<?php echo esc_attr( $wpmt_size['label'] ); ?>" maxlength="100" required>
						<?php else : ?>
							<strong><?php echo esc_html( $wpmt_size['label'] ); ?></strong>
						<?php endif; ?>
						<code class="wpmt-slug"><?php echo esc_html( $wpmt_slug ); ?></code>
						<?php if ( in_array( $wpmt_slug, $wpmt_preview_sizes, true ) ) : ?>
							<span class="wpmt-hint"><?php esc_html_e( 'Used for Media Library previews.', 'wp-media-toolkit' ); ?></span>
						<?php endif; ?>
						<?php if ( $wpmt_size['original'] ) : ?>
							<span class="wpmt-hint">
								<?php
								printf(
									/* translators: 1: width in pixels, 2: height in pixels. */
									esc_html__( 'Changed. Original: %1$s × %2$s', 'wp-media-toolkit' ),
									esc_html( $wpmt_size['original']['width'] ),
									esc_html( $wpmt_size['original']['height'] )
								);
								?>
							</span>
						<?php endif; ?>
					</td>
					<td>
						<span class="wpmt-badge wpmt-badge-<?php echo esc_attr( $wpmt_size['source'] ); ?>">
							<?php echo esc_html( $wpmt_sources[ $wpmt_size['source'] ] ); ?>
						</span>
					</td>
					<td class="wpmt-col-num">
						<input type="number" class="small-text" min="0" step="1" name="<?php echo esc_attr( $wpmt_name ); ?>[width]" value="<?php echo esc_attr( $wpmt_size['width'] ); ?>">
					</td>
					<td class="wpmt-col-num">
						<input type="number" class="small-text" min="0" step="1" name="<?php echo esc_attr( $wpmt_name ); ?>[height]" value="<?php echo esc_attr( $wpmt_size['height'] ); ?>">
					</td>
					<td>
						<?php if ( 'none' === $wpmt_size['crop_control'] ) : ?>
							<span class="wpmt-muted"><?php echo esc_html( $wpmt_crop_options[''] ); ?></span>
						<?php else : ?>
							<?php
							$wpmt_choices = 'simple' === $wpmt_size['crop_control']
								? array_intersect_key( $wpmt_crop_options, array_flip( array( '', 'center-center' ) ) )
								: $wpmt_crop_options;
							?>
							<select name="<?php echo esc_attr( $wpmt_name ); ?>[crop]">
								<?php foreach ( $wpmt_choices as $wpmt_key => $wpmt_label ) : ?>
									<option value="<?php echo esc_attr( $wpmt_key ); ?>" <?php selected( $wpmt_size['crop'], $wpmt_key ); ?>><?php echo esc_html( $wpmt_label ); ?></option>
								<?php endforeach; ?>
							</select>
						<?php endif; ?>
					</td>
					<td class="wpmt-col-actions">
						<?php if ( 'custom' === $wpmt_size['source'] ) : ?>
							<a href="<?php echo esc_url( wpmt_delete_image_size_url( $wpmt_slug ) ); ?>"
								class="wpmt-delete"
								data-confirm="<?php esc_attr_e( 'Delete this image size? Images already created in this size stay on disk.', 'wp-media-toolkit' ); ?>">
								<?php esc_html_e( 'Delete', 'wp-media-toolkit' ); ?>
							</a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<p class="description wpmt-table-note">
		<?php esc_html_e( 'Width or height 0 means no limit. Changes apply to images you upload from now on; to update images you already uploaded, use the Regenerate images tab. You can rename your custom sizes: only the name changes, the code name next to it stays the same.', 'wp-media-toolkit' ); ?>
	</p>

	<p>
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Changes', 'wp-media-toolkit' ); ?></button>
	</p>
</form>
