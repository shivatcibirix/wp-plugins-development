<?php
/**
 * SEO Checklist > HTTP Header Checker: load any address as a browser or search engine bot,
 * show the redirect chain, the checks (includes/checks-headers.php) and all response headers.
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

$wpsw_valid  = wpsw_check_request_ok();
$wpsw_url    = $wpsw_valid ? wpsw_clean_url( wpsw_check_request_value( 'url' ) ) : '';
$wpsw_agents = wpsw_user_agents();
$wpsw_ua     = $wpsw_valid ? sanitize_key( wpsw_check_request_value( 'ua' ) ) : '';
$wpsw_ua     = isset( $wpsw_agents[ $wpsw_ua ] ) ? $wpsw_ua : 'browser';
?>
<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="wpsw-check-form">
	<input type="hidden" name="page" value="<?php echo esc_attr( wpsw_page_slug( 'checklist' ) ); ?>">
	<input type="hidden" name="section" value="headers">
	<?php wp_nonce_field( 'wpsw_check', '_wpsw_nonce', false ); ?>

	<label for="wpsw-headers-url" class="wpsw-field-label"><?php esc_html_e( 'Address to check', 'wp-seo-wizard' ); ?></label>
	<div class="wpsw-field-row">
		<input type="url" name="url" id="wpsw-headers-url" class="wpsw-wide-field" value="<?php echo esc_attr( $wpsw_url ? $wpsw_url : home_url( '/' ) ); ?>" required>
		<label for="wpsw-headers-ua" class="screen-reader-text"><?php esc_html_e( 'Check as', 'wp-seo-wizard' ); ?></label>
		<select name="ua" id="wpsw-headers-ua">
			<?php foreach ( $wpsw_agents as $wpsw_key => $wpsw_agent ) : ?>
				<option value="<?php echo esc_attr( $wpsw_key ); ?>" <?php selected( $wpsw_ua, $wpsw_key ); ?>><?php echo esc_html( $wpsw_agent['label'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Check headers', 'wp-seo-wizard' ); ?></button>
	</div>
	<p class="description"><?php esc_html_e( 'Tip: check as Googlebot to see exactly what Google gets (some servers answer bots differently).', 'wp-seo-wizard' ); ?></p>
</form>

<?php
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides which message to show.
$wpsw_submitted = isset( $_GET['url'] );
if ( $wpsw_submitted && ! $wpsw_valid ) {
	echo '<div class="notice notice-error inline"><p>' . esc_html__( 'This link has expired. Click "Check headers" again.', 'wp-seo-wizard' ) . '</p></div>';
	return;
}
if ( $wpsw_submitted && '' === $wpsw_url ) {
	echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Please enter a valid address starting with http:// or https://.', 'wp-seo-wizard' ) . '</p></div>';
	return;
}
if ( '' === $wpsw_url ) {
	return;
}

$wpsw_fetch = wpsw_fetch_url( $wpsw_url, $wpsw_ua );
?>

<?php if ( $wpsw_fetch['hops'] ) : ?>
	<div class="wpsw-card">
		<h3><?php esc_html_e( 'Redirect chain', 'wp-seo-wizard' ); ?></h3>
		<table class="widefat striped wpsw-table">
			<thead>
				<tr>
					<th scope="col">#</th>
					<th scope="col"><?php esc_html_e( 'Status', 'wp-seo-wizard' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Address', 'wp-seo-wizard' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Time', 'wp-seo-wizard' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $wpsw_fetch['hops'] as $wpsw_i => $wpsw_hop ) : ?>
					<tr>
						<td><?php echo (int) $wpsw_i + 1; ?></td>
						<td><span class="wpsw-badge wpsw-code-<?php echo (int) floor( $wpsw_hop['code'] / 100 ); ?>"><?php echo (int) $wpsw_hop['code']; ?></span> <?php echo esc_html( $wpsw_hop['message'] ); ?></td>
						<td class="wpsw-value">
							<?php echo esc_html( $wpsw_hop['url'] ); ?>
							<?php $wpsw_location = wpsw_header( $wpsw_hop['headers'], 'location' ); ?>
							<?php if ( '' !== $wpsw_location ) : ?>
								<br><span class="description">&rarr; <?php echo esc_html( $wpsw_location ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<?php
							/* translators: %s: seconds. */
							echo esc_html( sprintf( __( '%s s', 'wp-seo-wizard' ), number_format_i18n( $wpsw_hop['time'], 2 ) ) );
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>

<?php
if ( '' !== $wpsw_fetch['error'] ) {
	/* translators: %s: error message. */
	echo '<div class="notice notice-error inline"><p>' . esc_html( sprintf( __( 'Problem: %s', 'wp-seo-wizard' ), $wpsw_fetch['error'] ) ) . '</p></div>';
}
if ( empty( $wpsw_fetch['final'] ) ) {
	return;
}

$wpsw_groups = wpsw_run_checks( wpsw_header_checks(), wpsw_header_check_categories(), $wpsw_fetch );
include __DIR__ . '/checklist-results.php';
?>

<div class="wpsw-card">
	<h3><?php esc_html_e( 'All response headers', 'wp-seo-wizard' ); ?></h3>
	<?php
	$wpsw_hop_count = count( $wpsw_fetch['hops'] );
	foreach ( $wpsw_fetch['hops'] as $wpsw_i => $wpsw_hop ) :
		$wpsw_is_final = ( $wpsw_hop_count - 1 === $wpsw_i );
		?>
		<details class="wpsw-headers"<?php echo $wpsw_is_final ? ' open' : ''; ?>>
			<summary>
				<span class="wpsw-badge wpsw-code-<?php echo (int) floor( $wpsw_hop['code'] / 100 ); ?>"><?php echo (int) $wpsw_hop['code']; ?></span>
				<?php echo esc_html( $wpsw_hop['url'] ); ?>
			</summary>
			<table class="widefat striped wpsw-table">
				<tbody>
					<?php foreach ( $wpsw_hop['headers'] as $wpsw_name => $wpsw_values ) : ?>
						<?php foreach ( $wpsw_values as $wpsw_value ) : ?>
							<tr>
								<th scope="row"><code><?php echo esc_html( $wpsw_name ); ?></code></th>
								<td class="wpsw-value"><?php echo esc_html( $wpsw_value ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endforeach; ?>
				</tbody>
			</table>
		</details>
	<?php endforeach; ?>
</div>
