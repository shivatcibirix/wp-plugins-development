<?php
/**
 * SVG & Icons tab, "Export / Import" section: icon sets as a ZIP file. Handlers and ZIP format: admin/icons-io.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_sets = wpmt_icons_sets();
$wpmt_zip  = wpmt_icons_zip_supported();
?>
<p class="wpmt-intro">
	<?php esc_html_e( 'Copy icon sets to another site, or keep a backup of them. The SVG uploads setting is exported with the other settings on the Tools tab.', 'wp-media-toolkit' ); ?>
</p>

<?php wpmt_icons_render_report(); ?>

<?php if ( ! $wpmt_zip ) : ?>
	<div class="notice notice-error inline">
		<p><?php esc_html_e( 'This server can\'t read or write ZIP files (the PHP "zip" extension is missing). Ask your hosting provider to turn it on.', 'wp-media-toolkit' ); ?></p>
	</div>
<?php endif; ?>

<div class="wpmt-tool">
	<h3><?php esc_html_e( 'Export icon sets', 'wp-media-toolkit' ); ?></h3>
	<?php if ( ! $wpmt_sets ) : ?>
		<p><?php esc_html_e( 'There are no icon sets to export yet.', 'wp-media-toolkit' ); ?></p>
	<?php else : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="wpmt_icons_export">
			<?php wp_nonce_field( 'wpmt_icons_export' ); ?>
			<p class="wpmt-select-links">
				<button type="button" class="button-link" data-wpmt-check="1"><?php esc_html_e( 'Select all', 'wp-media-toolkit' ); ?></button>
				<span aria-hidden="true">|</span>
				<button type="button" class="button-link" data-wpmt-check="0"><?php esc_html_e( 'Select none', 'wp-media-toolkit' ); ?></button>
			</p>
			<fieldset class="wpmt-card-grid" data-wpmt-check-group>
				<legend class="screen-reader-text"><?php esc_html_e( 'Sets to export', 'wp-media-toolkit' ); ?></legend>
				<?php foreach ( $wpmt_sets as $wpmt_set ) : ?>
					<label class="wpmt-card">
						<input type="checkbox" name="sets[]" value="<?php echo esc_attr( $wpmt_set->term_id ); ?>" checked>
						<span class="wpmt-card-text">
							<strong class="wpmt-card-title"><?php echo esc_html( $wpmt_set->name ); ?></strong>
							<?php /* translators: %s: number of icons. */ ?>
							<span class="wpmt-card-meta"><?php echo esc_html( sprintf( _n( '%s icon', '%s icons', $wpmt_set->count, 'wp-media-toolkit' ), number_format_i18n( $wpmt_set->count ) ) ); ?></span>
						</span>
					</label>
				<?php endforeach; ?>
			</fieldset>
			<p class="description"><?php esc_html_e( 'A .zip file with one folder per set and a list of the icon names.', 'wp-media-toolkit' ); ?></p>
			<p>
				<button type="submit" class="button button-primary" <?php disabled( ! $wpmt_zip ); ?>>
					<span class="dashicons dashicons-download" aria-hidden="true"></span>
					<?php esc_html_e( 'Download ZIP file', 'wp-media-toolkit' ); ?>
				</button>
			</p>
		</form>
	<?php endif; ?>
</div>

<div class="wpmt-tool">
	<h3><?php esc_html_e( 'Import icon sets', 'wp-media-toolkit' ); ?></h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
		<input type="hidden" name="action" value="wpmt_icons_import">
		<?php wp_nonce_field( 'wpmt_icons_import' ); ?>
		<p><input type="file" name="icons_zip" accept=".zip,application/zip" required></p>
		<ul class="wpmt-hint-list">
			<li><?php esc_html_e( 'A ZIP exported from Media Toolkit, or any ZIP of icons: each folder becomes a set (files at the top go to "Imported icons").', 'wp-media-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Sets with the same name are added to; missing sets are created. A file name already in the set gets a number, e.g. arrow-1.svg.', 'wp-media-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Every SVG is checked like an upload; unsafe files are refused and listed. Other files than SVG, PNG, JPEG and WebP are ignored.', 'wp-media-toolkit' ); ?></li>
			<?php /* translators: %s: size, e.g. "8 MB". */ ?>
			<li><?php echo esc_html( sprintf( __( 'At most 3,000 icons, 2 MB each. The ZIP file must be smaller than %s (this server\'s upload limit).', 'wp-media-toolkit' ), size_format( wp_max_upload_size() ) ) ); ?></li>
		</ul>
		<p>
			<button type="submit" class="button button-primary" <?php disabled( ! $wpmt_zip ); ?>>
				<span class="dashicons dashicons-upload" aria-hidden="true"></span>
				<?php esc_html_e( 'Import ZIP file', 'wp-media-toolkit' ); ?>
			</button>
		</p>
	</form>
</div>
