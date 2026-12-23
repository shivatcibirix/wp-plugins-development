<?php
/**
 * SVG & Icons tab, "SVG cleanup" section:
 * 1. Check and clean one SVG (file or pasted code): original and clean version side by side, what changed,
 *    download / copy the clean file or add it to an icon set. Handlers + script: admin/svg-cleanup.php,
 *    admin/js/svg-cleanup.js. Nothing is saved until the admin chooses to.
 * 2. Clean existing SVG files: batch job 'svg_clean' (includes/svg-report.php), "check only" or "clean".
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_sets  = wpmt_icons_sets();
$wpmt_total = wpmt_batch_count_images( array( 'image/svg+xml' ) );
$wpmt_admin = current_user_can( wpmt_svg_capability() );
?>
<p class="wpmt-intro">
	<?php esc_html_e( 'Check an SVG file before you use it, and clean the SVG files already on the site. Cleaning removes everything an icon doesn\'t need and everything that could cause trouble on a page, without changing how it looks.', 'wp-media-toolkit' ); ?>
</p>

<?php if ( ! $wpmt_admin ) : ?>
	<div class="notice notice-warning inline"><p><?php esc_html_e( 'Only administrators can work with SVG files.', 'wp-media-toolkit' ); ?></p></div>
	<?php return; ?>
<?php endif; ?>

<div class="wpmt-tool wpmt-svg-tool">
	<h3><?php esc_html_e( 'Check and clean an SVG', 'wp-media-toolkit' ); ?></h3>
	<p>
		<label for="wpmt-svg-file"><?php esc_html_e( 'Choose an SVG file:', 'wp-media-toolkit' ); ?></label>
		<input type="file" id="wpmt-svg-file" accept=".svg,image/svg+xml">
	</p>
	<p>
		<label for="wpmt-svg-code"><?php esc_html_e( 'Or paste SVG code:', 'wp-media-toolkit' ); ?></label><br>
		<textarea id="wpmt-svg-code" rows="5" class="large-text code" spellcheck="false" placeholder="&lt;svg xmlns=&quot;http://www.w3.org/2000/svg&quot; ...&gt;"></textarea>
	</p>
	<p>
		<button type="button" class="button button-primary" id="wpmt-svg-check"><?php esc_html_e( 'Check and clean', 'wp-media-toolkit' ); ?></button>
		<span id="wpmt-svg-status" class="wpmt-muted" aria-live="polite"></span>
	</p>

	<div id="wpmt-svg-result" hidden>
		<div id="wpmt-svg-message" class="notice inline"><p></p></div>

		<div class="wpmt-svg-compare" id="wpmt-svg-compare">
			<figure>
				<span class="wpmt-svg-frame"><img id="wpmt-svg-before" alt=""></span>
				<figcaption><?php esc_html_e( 'Original', 'wp-media-toolkit' ); ?></figcaption>
			</figure>
			<figure>
				<span class="wpmt-svg-frame"><img id="wpmt-svg-after" alt=""></span>
				<figcaption><?php esc_html_e( 'Cleaned', 'wp-media-toolkit' ); ?></figcaption>
			</figure>
		</div>
		<ul id="wpmt-svg-lines" class="wpmt-svg-lines"></ul>

		<div id="wpmt-svg-actions">
			<p>
				<button type="button" class="button" id="wpmt-svg-download"><?php esc_html_e( 'Download the clean file', 'wp-media-toolkit' ); ?></button>
				<button type="button" class="button" id="wpmt-svg-copy"><?php esc_html_e( 'Copy the clean code', 'wp-media-toolkit' ); ?></button>
			</p>
			<?php if ( $wpmt_sets ) : ?>
				<p class="wpmt-inline-form">
					<label>
						<?php esc_html_e( 'Add to the icon set', 'wp-media-toolkit' ); ?>
						<select id="wpmt-svg-set">
							<?php foreach ( $wpmt_sets as $wpmt_set ) : ?>
								<option value="<?php echo esc_attr( $wpmt_set->term_id ); ?>"><?php echo esc_html( $wpmt_set->name ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label>
						<?php esc_html_e( 'as', 'wp-media-toolkit' ); ?>
						<input type="text" id="wpmt-svg-name" class="regular-text" maxlength="100" value="icon.svg">
					</label>
					<button type="button" class="button" id="wpmt-svg-add"><?php esc_html_e( 'Add', 'wp-media-toolkit' ); ?></button>
					<span id="wpmt-svg-add-status" aria-live="polite"></span>
				</p>
			<?php else : ?>
				<p>
					<a href="<?php echo esc_url( wpmt_tab_url( 'icons', 'sets' ) ); ?>"><?php esc_html_e( 'Create an icon set', 'wp-media-toolkit' ); ?></a>
					<?php esc_html_e( 'to add clean files to the icon library from here.', 'wp-media-toolkit' ); ?>
				</p>
			<?php endif; ?>
		</div>
	</div>
	<p class="description"><?php esc_html_e( 'Both previews are shown as images, which never run code inside an SVG, so checking a suspicious file here is safe. Nothing is saved until you add the file to an icon set.', 'wp-media-toolkit' ); ?></p>
</div>

<form class="wpmt-batch wpmt-tool" data-job="svg_clean" data-total="<?php echo esc_attr( $wpmt_total ); ?>">
	<h3><?php esc_html_e( 'Clean existing SVG files', 'wp-media-toolkit' ); ?></h3>
	<?php if ( 0 === $wpmt_total ) : ?>
		<p><?php esc_html_e( 'There are no SVG files in the Media Library or the icon library yet.', 'wp-media-toolkit' ); ?></p>
	<?php else : ?>
		<p><?php esc_html_e( 'Checks the SVG files already uploaded (Media Library and icon library) with today\'s rules, including unique ID names. Files uploaded with this plugin are usually clean already.', 'wp-media-toolkit' ); ?></p>
		<fieldset class="wpmt-batch-options wpmt-choice-list">
			<legend class="screen-reader-text"><?php esc_html_e( 'What to do', 'wp-media-toolkit' ); ?></legend>
			<label>
				<input type="radio" name="options[mode]" value="check" checked>
				<strong><?php esc_html_e( 'Check only', 'wp-media-toolkit' ); ?></strong>
				<span class="wpmt-hint"><?php esc_html_e( 'Lists the files that would change ("Updated" counts them) and the files that fail the security check. Nothing is saved.', 'wp-media-toolkit' ); ?></span>
			</label>
			<label>
				<input type="radio" name="options[mode]" value="clean"
					data-wpmt-confirm-run="<?php esc_attr_e( 'SVG files that need cleaning will be rewritten. Check a few of them on the site afterwards. Continue?', 'wp-media-toolkit' ); ?>">
				<strong><?php esc_html_e( 'Clean the files', 'wp-media-toolkit' ); ?></strong>
				<span class="wpmt-hint"><?php esc_html_e( 'Rewrites the files that need it, at the same address. Files that fail the security check are never changed or deleted: they are listed, so you can check where they came from.', 'wp-media-toolkit' ); ?></span>
			</label>
		</fieldset>
		<?php
		$wpmt_batch_start_label    = sprintf(
			/* translators: %s: number of SVG files. */
			_n( 'Start (%s SVG file)', 'Start (%s SVG files)', $wpmt_total, 'wp-media-toolkit' ),
			number_format_i18n( $wpmt_total )
		);
		$wpmt_batch_progress_label = __( 'SVG cleanup progress', 'wp-media-toolkit' );
		require WPMT_PATH . 'admin/views/parts/batch-controls.php';
		?>
	<?php endif; ?>
</form>

<div class="wpmt-note">
	<strong><?php esc_html_e( 'Why SVG files are cleaned', 'wp-media-toolkit' ); ?></strong>
	<ul>
		<li><?php esc_html_e( 'Security: scripts, events and links to outside files are refused, so an SVG can never run code on your site.', 'wp-media-toolkit' ); ?></li>
		<li><?php esc_html_e( 'No clashing styles: design programs put rules like .st0 { fill: red } in a <style> block, and on a page they change every SVG that uses the same class. The colors are kept on each shape instead, and the <style> block is removed.', 'wp-media-toolkit' ); ?></li>
		<li><?php esc_html_e( 'No clashing IDs: gradients, masks and clip shapes are found by their ID, and many files use the same IDs (a, b, clip-path...). Every uploaded SVG gets its own ID names, so two icons on one page never borrow each other\'s gradient or shape.', 'wp-media-toolkit' ); ?></li>
		<li><?php esc_html_e( 'Smaller files: comments, metadata and editor data (Illustrator, Inkscape, Sketch) are removed.', 'wp-media-toolkit' ); ?></li>
	</ul>
</div>
