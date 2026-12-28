<?php
/**
 * Tools tab, "Export / import" section: export and import the plugin's settings (roadmap #9).
 * Handlers and file format: admin/settings-io.php. Cleaning of imported values: admin/settings-sanitize.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_sections = wpmt_settings_io_sections();
?>
<p class="wpmt-intro">
	<?php esc_html_e( 'Copy your Media Toolkit settings to another site, or keep a backup of them.', 'wp-media-toolkit' ); ?>
</p>

<div class="wpmt-tool">
	<h3><?php esc_html_e( 'Export settings', 'wp-media-toolkit' ); ?></h3>
	<p class="description">
		<?php esc_html_e( 'Download a small .json file with all settings: image sizes (including WordPress\' Thumbnail, Medium and Large), General Settings, WebP and Watermark. Images (including the watermark image) are not included.', 'wp-media-toolkit' ); ?>
	</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="wpmt_export_settings">
		<?php wp_nonce_field( 'wpmt_export_settings' ); ?>
		<button type="submit" class="button button-primary">
			<span class="dashicons dashicons-download" aria-hidden="true"></span>
			<?php esc_html_e( 'Download settings file', 'wp-media-toolkit' ); ?>
		</button>
	</form>
</div>

<div class="wpmt-tool">
	<h3><?php esc_html_e( 'Import settings', 'wp-media-toolkit' ); ?></h3>
	<p class="description">
		<?php esc_html_e( 'Choose a settings file exported from Media Toolkit, then tick what to import. The ticked parts replace the current settings on this site.', 'wp-media-toolkit' ); ?>
	</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
		<input type="hidden" name="action" value="wpmt_import_settings">
		<?php wp_nonce_field( 'wpmt_import_settings' ); ?>

		<p>
			<label for="wpmt-import-file" class="wpmt-field-label"><?php esc_html_e( 'Settings file (.json)', 'wp-media-toolkit' ); ?></label>
			<input type="file" id="wpmt-import-file" name="import_file" accept=".json,application/json" required>
		</p>

		<fieldset class="wpmt-choice-list wpmt-import-sections">
			<legend class="wpmt-field-label"><?php esc_html_e( 'Import', 'wp-media-toolkit' ); ?></legend>
			<?php foreach ( $wpmt_sections as $wpmt_key => $wpmt_section ) : ?>
				<label>
					<input type="checkbox" name="sections[]" value="<?php echo esc_attr( $wpmt_key ); ?>" checked>
					<?php echo esc_html( $wpmt_section['label'] ); ?>
				</label>
			<?php endforeach; ?>
		</fieldset>

		<p class="description">
			<?php esc_html_e( 'Custom sizes that would replace a size of this site\'s theme or plugins are skipped. Imported sizes apply to new uploads; use Regenerate images for images already uploaded.', 'wp-media-toolkit' ); ?>
		</p>

		<p>
			<button type="submit" class="button" data-confirm="<?php esc_attr_e( 'Replace the ticked settings on this site with the ones from the file?', 'wp-media-toolkit' ); ?>">
				<span class="dashicons dashicons-upload" aria-hidden="true"></span>
				<?php esc_html_e( 'Import settings', 'wp-media-toolkit' ); ?>
			</button>
		</p>
	</form>
</div>
