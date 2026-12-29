<?php
/**
 * CDN tab, second half: what to look for, how to set up a CDN, things to know with this plugin,
 * and what the plugin may do later. Included by admin/views/tabs/cdn.php. Read-only.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

// A CDN must be able to reach the site from the internet: not possible for localhost or a private address.
$wpmt_cdn_host  = (string) wp_parse_url( home_url(), PHP_URL_HOST );
$wpmt_cdn_local = in_array( $wpmt_cdn_host, array( 'localhost', '127.0.0.1', '::1' ), true )
	|| '.local' === substr( $wpmt_cdn_host, -6 )
	|| ( filter_var( $wpmt_cdn_host, FILTER_VALIDATE_IP ) && ! filter_var( $wpmt_cdn_host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) );
?>
<h3><?php esc_html_e( 'What to look for', 'wp-media-toolkit' ); ?></h3>
<ul class="ul-disc">
	<li><?php esc_html_e( 'Servers near your visitors (most CDNs show a map).', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'A simple price: per GB of traffic, with a low or no monthly minimum.', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'Free HTTPS, and your own address if you want one (cdn.yoursite.com).', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'A "purge" button to clear the CDN\'s copy of one file or of everything.', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'A WordPress plugin or guide from the CDN, so image addresses change without code.', 'wp-media-toolkit' ); ?></li>
</ul>

<h3><?php esc_html_e( 'How to set one up', 'wp-media-toolkit' ); ?></h3>
<p><strong><?php esc_html_e( 'Proxy CDN (for example Cloudflare, free plan):', 'wp-media-toolkit' ); ?></strong></p>
<ol>
	<li><?php esc_html_e( 'Create an account and add your domain.', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'Change your domain\'s name servers to the ones the CDN gives you (at the company where you bought the domain).', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'Wait until the CDN says the domain is active. Images are now copied and served by the CDN; image addresses stay the same.', 'wp-media-toolkit' ); ?></li>
</ol>
<p><strong><?php esc_html_e( 'Pull CDN (for example Bunny CDN):', 'wp-media-toolkit' ); ?></strong></p>
<ol>
	<li><?php esc_html_e( 'Create an account and a "pull zone" with your site\'s address as the origin.', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'Optional: add your own address (cdn.yoursite.com) with a CNAME record at your domain company.', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'Install the CDN\'s WordPress plugin (or a "CDN rewrite" plugin) and enter the CDN address. It changes image addresses in your pages to the CDN.', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'Open a page, right-click an image and open it in a new tab: its address should start with the CDN address.', 'wp-media-toolkit' ); ?></li>
</ol>

<h3><?php esc_html_e( 'Good to know with this plugin', 'wp-media-toolkit' ); ?></h3>
<ul class="ul-disc">
	<li><?php esc_html_e( 'After Replace file, a watermark change (Bulk watermark, Update or Remove) or Regenerate, the image keeps the same address. The CDN keeps showing its old copy until that copy expires: purge the CDN\'s cache to show the new picture at once.', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'With a pull CDN and "Show WebP to visitors" on, open a page and check that images end in .webp and start with the CDN address. If not, tell the developer: the two address changes must work together.', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'Offload plugins that delete files from your server would stop the watermark, WebP, Regenerate and the Tools scans from working: these need the files on your server. Don\'t use that option with this plugin.', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'A CDN only works on a live site that the internet can reach.', 'wp-media-toolkit' ); ?>
		<?php if ( $wpmt_cdn_local ) : ?>
			<strong>
			<?php
			/* translators: %s: the site's host name, e.g. localhost. */
			echo esc_html( sprintf( __( 'This site (%s) runs on your own computer, so a CDN can\'t reach it.', 'wp-media-toolkit' ), $wpmt_cdn_host ) );
			?>
			</strong>
		<?php endif; ?>
	</li>
</ul>

<h3><?php esc_html_e( 'What the plugin may do later', 'wp-media-toolkit' ); ?></h3>
<p><?php esc_html_e( 'Ideas to decide together, not promises:', 'wp-media-toolkit' ); ?></p>
<ul class="ul-disc">
	<li><?php esc_html_e( 'A "CDN address" setting: image addresses in your pages point to the CDN, together with the WebP copies. No extra plugin needed.', 'wp-media-toolkit' ); ?></li>
	<li><?php esc_html_e( 'Show the new picture at once after Replace file or a watermark change, without purging by hand.', 'wp-media-toolkit' ); ?></li>
</ul>
