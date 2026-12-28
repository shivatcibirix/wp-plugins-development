<?php
/**
 * Watermark tab, end of the "Bulk watermark" section: are the clean copies (backups) safe from visitors? (roadmap #39)
 * Status: wpmt_watermark_protect_status() (includes/watermark-protect.php). Buttons: admin/watermark-protect.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_protect = wpmt_watermark_protect_status();
$wpmt_check   = get_option( 'wpmt_backup_check' );
$wpmt_check   = is_array( $wpmt_check ) ? $wpmt_check : array();
$wpmt_all_ok  = $wpmt_protect['index'] && ( $wpmt_protect['htaccess'] || ! $wpmt_protect['exists'] );

/**
 * One status line: a yes/no mark and the text.
 *
 * @param bool   $ok   Good or not.
 * @param string $text Text.
 */
$wpmt_line = function ( $ok, $text ) {
	printf(
		'<li class="%1$s"><span class="dashicons %2$s" aria-hidden="true"></span> %3$s</li>',
		$ok ? 'is-ok' : 'is-bad',
		$ok ? 'dashicons-yes-alt' : 'dashicons-warning',
		esc_html( $text )
	);
};
?>
<div class="wpmt-tool wpmt-protect" id="wpmt-protect">
	<h3><?php esc_html_e( 'Protection of the clean copies', 'wp-media-toolkit' ); ?></h3>
	<p><?php esc_html_e( 'The clean copies of watermarked images must never reach visitors, or the watermark would be useless. They are in a folder with a secret random name, and protected as below.', 'wp-media-toolkit' ); ?></p>

	<?php if ( ! $wpmt_protect['exists'] ) : ?>
		<p class="wpmt-muted"><?php esc_html_e( 'There are no clean copies yet. Their folder is protected as soon as the first one is made.', 'wp-media-toolkit' ); ?></p>
	<?php else : ?>
		<ul class="wpmt-protect-list">
			<?php
			$wpmt_line(
				$wpmt_protect['index'],
				$wpmt_protect['index']
					? __( 'Folder lists are hidden: every folder has an empty index.php, so its address shows an empty page instead of the files (works on every server).', 'wp-media-toolkit' )
					: __( 'Some folders have no index.php yet, so a server that lists folders could show the files. Click "Protect now".', 'wp-media-toolkit' )
			);
			if ( 'nginx' === $wpmt_protect['server'] || 'iis' === $wpmt_protect['server'] ) {
				$wpmt_line( false, __( 'Your server ignores .htaccess files, so the clean copies can be opened by anyone who knows their address. Add the rule below to the server settings (or ask your hosting provider).', 'wp-media-toolkit' ) );
			} else {
				$wpmt_line(
					$wpmt_protect['htaccess'],
					$wpmt_protect['htaccess']
						? __( 'Opening the files is blocked: a .htaccess file denies every request (Apache and LiteSpeed servers).', 'wp-media-toolkit' )
						: __( 'The .htaccess file that blocks the files is missing. Click "Protect now".', 'wp-media-toolkit' )
				);
			}
			?>
		</ul>
		<?php if ( 'nginx' === $wpmt_protect['server'] ) : ?>
			<p><?php esc_html_e( 'Nginx rule (in the site\'s server block, before other location rules for images):', 'wp-media-toolkit' ); ?></p>
			<pre class="wpmt-code"><?php echo esc_html( wpmt_watermark_protect_nginx_rule() ); ?></pre>
		<?php elseif ( 'iis' === $wpmt_protect['server'] ) : ?>
			<p><?php esc_html_e( 'On IIS, deny all requests to the folder uploads/wp-media-toolkit/ with its backups-... subfolder (Request Filtering > Hidden Segments, or URL Authorization).', 'wp-media-toolkit' ); ?></p>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( $wpmt_check ) : ?>
		<?php
		$wpmt_when = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $wpmt_check['time'] );
		if ( 'error' === $wpmt_check['file'] ) {
			$wpmt_type = 'warning';
			/* translators: 1: date and time, 2: error message. */
			$wpmt_text = sprintf( __( 'Test from the web (%1$s) could not be done: %2$s. Some servers can\'t call themselves; try opening a clean copy\'s address in a private browser window instead.', 'wp-media-toolkit' ), $wpmt_when, $wpmt_check['error'] );
		} elseif ( 'open' === $wpmt_check['file'] ) {
			$wpmt_type = 'error';
			/* translators: %s: date and time. */
			$wpmt_text = sprintf( __( 'Test from the web (%s): the clean copies CAN be opened by visitors: your server does not follow the .htaccess file. Ask your hosting provider to block every request to uploads/wp-media-toolkit/backups-... (on Nginx: the rule above).', 'wp-media-toolkit' ), $wpmt_when );
		} elseif ( 'open' === $wpmt_check['list'] ) {
			$wpmt_type = 'warning';
			/* translators: %s: date and time. */
			$wpmt_text = sprintf( __( 'Test from the web (%s): the files are blocked, but the folder list of uploads/wp-media-toolkit/ shows the secret folder name. Click "Protect now".', 'wp-media-toolkit' ), $wpmt_when );
		} else {
			$wpmt_type = 'success';
			/* translators: 1: date and time, 2: HTTP status code, e.g. 403. */
			$wpmt_text = sprintf( __( 'Test from the web (%1$s): protected. A test file in the folder could not be opened (the server answered %2$s), and the folder name is not listed.', 'wp-media-toolkit' ), $wpmt_when, (int) $wpmt_check['code'] );
		}
		?>
		<div class="notice notice-<?php echo esc_attr( $wpmt_type ); ?> inline"><p><?php echo esc_html( $wpmt_text ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpmt-inline-form">
		<input type="hidden" name="action" value="wpmt_watermark_protect">
		<?php wp_nonce_field( 'wpmt_watermark_protect' ); ?>
		<?php if ( $wpmt_protect['exists'] && ! $wpmt_all_ok ) : ?>
			<button type="submit" name="do" value="repair" class="button button-primary"><?php esc_html_e( 'Protect now', 'wp-media-toolkit' ); ?></button>
		<?php endif; ?>
		<button type="submit" name="do" value="test" class="button"><?php esc_html_e( 'Test from the web', 'wp-media-toolkit' ); ?></button>
	</form>
	<p class="description"><?php esc_html_e( 'The test asks your own site for a small test file in the folder, like a visitor would, then deletes it. No other website is contacted.', 'wp-media-toolkit' ); ?></p>
</div>
