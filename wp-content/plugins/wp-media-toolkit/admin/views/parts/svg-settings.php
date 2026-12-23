<?php
/**
 * SVG & Icons tab, "SVG uploads" section: allow administrators to upload SVG files to the Media Library,
 * and explain the security check. Handler: admin/icons.php. Logic: includes/svg.php, includes/svg-sanitize.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_svg = wpmt_svg_settings();
?>
<p class="wpmt-intro">
	<?php esc_html_e( 'SVG images stay sharp at any size and are usually tiny, which makes them ideal for logos and icons. WordPress doesn\'t allow them by default, because an SVG file can contain code.', 'wp-media-toolkit' ); ?>
</p>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wpmt-unsaved>
	<input type="hidden" name="action" value="wpmt_save_svg">
	<?php wp_nonce_field( 'wpmt_save_svg' ); ?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'SVG uploads', 'wp-media-toolkit' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="enabled" value="1" <?php checked( $wpmt_svg['enabled'] ); ?>>
					<?php esc_html_e( 'Allow administrators to upload SVG files to the Media Library', 'wp-media-toolkit' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'Other users (editors, authors...) can never upload SVG files. SVG files are saved like other uploads (in the year/month folders, if WordPress is set to use them). The icon library accepts SVG icons from administrators even when this is off.', 'wp-media-toolkit' ); ?></p>
			</td>
		</tr>
	</table>

	<div class="wpmt-note">
		<strong><?php esc_html_e( 'How every SVG is checked (uploads, icons and imports)', 'wp-media-toolkit' ); ?></strong>
		<ul>
			<li><?php esc_html_e( 'Refused: files with scripts, event handlers (onload, onclick...), javascript: links, links to other files or websites, embedded HTML (iframe, object...), outside style sheets, DOCTYPE or entity tricks that attack the server, compressed .svgz files, and files over 2 MB.', 'wp-media-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Removed: the XML declaration, comments, metadata, editor data (Illustrator, Inkscape, Sketch), styles and unknown elements or attributes. Safe colors, strokes and fonts from the styles are kept as plain attributes, so your icons look the same.', 'wp-media-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Only a list of known drawing elements and attributes is kept. A refused file is not uploaded, and the reason is shown.', 'wp-media-toolkit' ); ?></li>
			<li><?php esc_html_e( 'Every ID in the file gets a unique name, so two SVGs on one page never borrow each other\'s gradients, masks or clip shapes.', 'wp-media-toolkit' ); ?></li>
			<li>
				<?php esc_html_e( 'What was cleaned is shown in the file\'s details in the Media Library.', 'wp-media-toolkit' ); ?>
				<a href="<?php echo esc_url( wpmt_tab_url( 'icons', 'cleanup' ) ); ?>"><?php esc_html_e( 'Check a file, or clean the SVG files uploaded before', 'wp-media-toolkit' ); ?></a>
			</li>
			<li><?php esc_html_e( 'SVG files show a preview in the Media Library, like other images.', 'wp-media-toolkit' ); ?></li>
		</ul>
	</div>

	<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save Changes', 'wp-media-toolkit' ); ?></button></p>
</form>
