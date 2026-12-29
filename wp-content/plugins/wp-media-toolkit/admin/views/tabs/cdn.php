<?php
/**
 * Tab: CDN. "Coming soon" (owner, 2026-12-29): a guide to CDNs for the admin; nothing is sent to a CDN yet.
 * Explains what a CDN is, the types, costs, and what each type means for the watermark and the WebP copies.
 * The setup steps and notes are in admin/views/parts/cdn-guide.php. Developer notes: docs/cdn.md.
 * Read-only: nothing is saved or changed here, and no remote requests are made.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

// Each row: type, how the files get there, watermark and WebP, cost, examples.
$wpmt_cdn_types = array(
	array(
		__( 'Proxy CDN (whole site)', 'wp-media-toolkit' ),
		__( 'Your domain points to the CDN. It keeps a copy of each image the first time a visitor asks for it. Nothing to upload.', 'wp-media-toolkit' ),
		__( 'Yes: it copies the files exactly as your site shows them, watermark and WebP included.', 'wp-media-toolkit' ),
		__( 'Free plan available; paid plans from about $20 a month.', 'wp-media-toolkit' ),
		'Cloudflare',
	),
	array(
		__( 'Pull CDN (own address)', 'wp-media-toolkit' ),
		__( 'Images get a CDN address, e.g. cdn.yoursite.com. The CDN fetches each file from your site the first time. Nothing to upload.', 'wp-media-toolkit' ),
		__( 'Yes, like a proxy CDN.', 'wp-media-toolkit' ),
		__( 'Pay per traffic: about $0.01 to $0.09 per GB. A small site often pays $1 to $5 a month.', 'wp-media-toolkit' ),
		'Bunny CDN, KeyCDN, Amazon CloudFront',
	),
	array(
		__( 'Image CDN', 'wp-media-toolkit' ),
		__( 'A pull CDN that also resizes images and makes WebP or AVIF itself.', 'wp-media-toolkit' ),
		__( 'Watermark: yes. WebP: it makes its own, so the plugin\'s WebP copies are not needed for visitors.', 'wp-media-toolkit' ),
		__( 'Free (Jetpack) to about $10 a month or more.', 'wp-media-toolkit' ),
		'Jetpack Site Accelerator, Bunny Optimizer, Cloudflare Images, ImageKit',
	),
	array(
		__( 'Offload to cloud storage (push)', 'wp-media-toolkit' ),
		__( 'A plugin uploads (copies) each file to cloud storage, and images are shown from there. It can also delete the files from your server.', 'wp-media-toolkit' ),
		__( 'Not with this plugin yet: the WebP copies are usually not uploaded, and later watermark changes don\'t reach the copies in the cloud.', 'wp-media-toolkit' ),
		__( 'Storage about $0.01 to $0.03 per GB a month, plus traffic, plus often a paid plugin.', 'wp-media-toolkit' ),
		'WP Offload Media + Amazon S3, Bunny Storage, DigitalOcean Spaces',
	),
);
?>
<div class="notice notice-info inline">
	<p><strong><?php esc_html_e( 'Coming soon.', 'wp-media-toolkit' ); ?></strong>
	<?php esc_html_e( 'The plugin does not send images to a CDN yet. This page explains what a CDN is and how to choose one. Nothing on this tab changes your site.', 'wp-media-toolkit' ); ?></p>
</div>

<h3><?php esc_html_e( 'What is a CDN?', 'wp-media-toolkit' ); ?></h3>
<p><?php esc_html_e( 'A CDN (content delivery network) is a group of servers around the world that keep copies of your site\'s files: images, CSS, JavaScript, fonts and videos. Visitors get each file from the server nearest to them, so pages load faster and your own server does less work. This plugin only deals with images, so this page is about images.', 'wp-media-toolkit' ); ?></p>
<p><?php esc_html_e( 'By default a CDN copies only these files: the page itself (its HTML) still comes from your server on every visit. Most CDNs can also keep copies of whole pages (for example Cloudflare\'s "Cache Rules" or its paid "APO for WordPress"), which makes pages even faster. You have to turn that on, and it needs care: pages for logged-in users, forms, shopping carts and anything personal must be left out, or one visitor could see another visitor\'s page.', 'wp-media-toolkit' ); ?></p>

<h3><?php esc_html_e( 'Will my watermarked and WebP images be on the CDN?', 'wp-media-toolkit' ); ?></h3>
<ul class="ul-disc">
	<li><?php esc_html_e( 'Right now no image is uploaded anywhere: every file stays on your server.', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'With most CDNs (proxy and pull) you don\'t upload anything. The CDN copies each image the first time a visitor asks for it, exactly as your site shows it: watermarked images stay watermarked and WebP copies are copied too.', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'The clean copies the watermark keeps (backups) are not copied: they are blocked for visitors, so the CDN can\'t get them either. Check it with "Test from the web" in Watermark > Bulk watermark > Protection of the clean copies.', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'Only "offload" plugins really upload files. They don\'t work well with this plugin yet (see the table).', 'wp-media-toolkit' ); ?></li>
</ul>

<h3><?php esc_html_e( 'Types of CDN', 'wp-media-toolkit' ); ?></h3>
<table class="widefat striped wpmt-cdn-types">
	<thead>
		<tr>
			<th><?php esc_html_e( 'Type', 'wp-media-toolkit' ); ?></th>
			<th><?php esc_html_e( 'How images get there', 'wp-media-toolkit' ); ?></th>
			<th><?php esc_html_e( 'Watermark and WebP', 'wp-media-toolkit' ); ?></th>
			<th><?php esc_html_e( 'Cost (about)', 'wp-media-toolkit' ); ?></th>
			<th><?php esc_html_e( 'Examples', 'wp-media-toolkit' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $wpmt_cdn_types as $wpmt_row ) : ?>
			<tr>
				<td><strong><?php echo esc_html( $wpmt_row[0] ); ?></strong></td>
				<td><?php echo esc_html( $wpmt_row[1] ); ?></td>
				<td><?php echo esc_html( $wpmt_row[2] ); ?></td>
				<td><?php echo esc_html( $wpmt_row[3] ); ?></td>
				<td><?php echo esc_html( $wpmt_row[4] ); ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
<p class="description"><?php esc_html_e( 'Prices are rough (2026) and change often: check the provider\'s website. Many hosting companies include a CDN at no extra cost, so ask yours first.', 'wp-media-toolkit' ); ?></p>

<?php require WPMT_PATH . 'admin/views/parts/cdn-guide.php'; ?>
