<?php
/**
 * SEO Checklist > Meta Data Checker: load any address and show its SEO tags
 * (search preview, basic tags, Open Graph, X/Twitter, hreflang, structured data, headings, other meta tags).
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

$wpsw_valid = wpsw_check_request_ok();
$wpsw_url   = $wpsw_valid ? wpsw_clean_url( wpsw_check_request_value( 'url' ) ) : '';
$wpsw_input = $wpsw_url ? $wpsw_url : home_url( '/' );
?>
<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="wpsw-check-form">
	<input type="hidden" name="page" value="<?php echo esc_attr( wpsw_page_slug( 'checklist' ) ); ?>">
	<input type="hidden" name="section" value="meta">
	<?php wp_nonce_field( 'wpsw_check', '_wpsw_nonce', false ); ?>

	<label for="wpsw-meta-url" class="wpsw-field-label"><?php esc_html_e( 'Address to check', 'wp-seo-wizard' ); ?></label>
	<div class="wpsw-field-row">
		<input type="url" name="url" id="wpsw-meta-url" class="wpsw-wide-field" value="<?php echo esc_attr( $wpsw_input ); ?>" required>
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Check meta data', 'wp-seo-wizard' ); ?></button>
	</div>
	<p class="description"><?php esc_html_e( 'Any page of your site, or any public website.', 'wp-seo-wizard' ); ?></p>
</form>

<?php
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides which message to show.
$wpsw_submitted = isset( $_GET['url'] );
if ( $wpsw_submitted && ! $wpsw_valid ) {
	echo '<div class="notice notice-error inline"><p>' . esc_html__( 'This link has expired. Click "Check meta data" again.', 'wp-seo-wizard' ) . '</p></div>';
	return;
}
if ( $wpsw_submitted && '' === $wpsw_url ) {
	echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Please enter a valid address starting with http:// or https://.', 'wp-seo-wizard' ) . '</p></div>';
	return;
}
if ( '' === $wpsw_url ) {
	return;
}
if ( ! wpsw_can_parse_html() ) {
	echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The PHP "DOM" extension is missing on this server, so pages cannot be read. Ask your host to enable it.', 'wp-seo-wizard' ) . '</p></div>';
	return;
}

$wpsw_fetch = wpsw_fetch_url( $wpsw_url );
if ( empty( $wpsw_fetch['final'] ) ) {
	/* translators: %s: error message. */
	echo '<div class="notice notice-error inline"><p>' . esc_html( sprintf( __( 'The address could not be loaded: %s', 'wp-seo-wizard' ), $wpsw_fetch['error'] ) ) . '</p></div>';
	return;
}

$wpsw_final = $wpsw_fetch['final'];
$wpsw_doc   = wpsw_parse_html( $wpsw_final['body'], $wpsw_final['url'] );
$wpsw_title = $wpsw_doc['title'];
$wpsw_desc  = wpsw_meta( $wpsw_doc, 'description' );

// Meta tags shown in their own tables; the rest go to "Other meta tags".
$wpsw_basic_keys = array( 'description', 'robots', 'googlebot', 'viewport' );
$wpsw_og         = array();
$wpsw_twitter    = array();
$wpsw_other      = array();
foreach ( $wpsw_doc['meta'] as $wpsw_key => $wpsw_values ) {
	if ( preg_match( '/^(og|article|fb|product|profile|book):/', $wpsw_key ) ) {
		$wpsw_og[ $wpsw_key ] = $wpsw_values;
	} elseif ( 0 === strpos( $wpsw_key, 'twitter:' ) ) {
		$wpsw_twitter[ $wpsw_key ] = $wpsw_values;
	} elseif ( ! in_array( $wpsw_key, $wpsw_basic_keys, true ) ) {
		$wpsw_other[ $wpsw_key ] = $wpsw_values;
	}
}
?>

<div class="wpsw-checked-target">
	<span class="wpsw-badge wpsw-code-<?php echo (int) floor( $wpsw_final['code'] / 100 ); ?>"><?php echo (int) $wpsw_final['code']; ?></span>
	<a href="<?php echo esc_url( $wpsw_final['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $wpsw_final['url'] ); ?></a>
	<?php if ( count( $wpsw_fetch['hops'] ) > 1 ) : ?>
		<span class="description">
			<?php
			/* translators: %s: address that was typed. */
			echo esc_html( sprintf( __( '(redirected from %s)', 'wp-seo-wizard' ), $wpsw_url ) );
			?>
		</span>
	<?php endif; ?>
</div>

<div class="wpsw-card">
	<h3><?php esc_html_e( 'Google search preview', 'wp-seo-wizard' ); ?></h3>
	<div class="wpsw-serp">
		<div class="wpsw-serp-url"><?php echo esc_html( preg_replace( '#^https?://#', '', untrailingslashit( $wpsw_final['url'] ) ) ); ?></div>
		<div class="wpsw-serp-title"><?php echo esc_html( '' !== $wpsw_title ? wp_html_excerpt( $wpsw_title, 60, '...' ) : __( '(no title)', 'wp-seo-wizard' ) ); ?></div>
		<div class="wpsw-serp-desc"><?php echo esc_html( '' !== $wpsw_desc ? wp_html_excerpt( $wpsw_desc, 160, '...' ) : __( 'No meta description: Google will pick some text from the page.', 'wp-seo-wizard' ) ); ?></div>
	</div>
	<p class="description"><?php esc_html_e( 'Approximate: Google may rewrite titles and descriptions, and cuts them by pixel width.', 'wp-seo-wizard' ); ?></p>
</div>

<div class="wpsw-card">
	<h3><?php esc_html_e( 'Basic SEO tags', 'wp-seo-wizard' ); ?></h3>
	<table class="widefat striped wpsw-table">
		<tbody>
			<?php
			$wpsw_rows = array(
				array( __( 'Title', 'wp-seo-wizard' ), $wpsw_title, wpsw_length_status( wpsw_strlen( $wpsw_title ), 30, 60 ), sprintf( /* translators: %d: characters. */ __( '%d characters (best: 30-60)', 'wp-seo-wizard' ), wpsw_strlen( $wpsw_title ) ) ),
				array( __( 'Meta description', 'wp-seo-wizard' ), $wpsw_desc, wpsw_length_status( wpsw_strlen( $wpsw_desc ), 70, 160 ), sprintf( /* translators: %d: characters. */ __( '%d characters (best: 70-160)', 'wp-seo-wizard' ), wpsw_strlen( $wpsw_desc ) ) ),
				array( __( 'Robots', 'wp-seo-wizard' ), implode( ', ', isset( $wpsw_doc['meta']['robots'] ) ? $wpsw_doc['meta']['robots'] : array() ), wpsw_is_noindex( implode( ',', isset( $wpsw_doc['meta']['robots'] ) ? $wpsw_doc['meta']['robots'] : array() ) ) ? 'fail' : 'info', '' ),
				array( __( 'X-Robots-Tag header', 'wp-seo-wizard' ), wpsw_header( $wpsw_final['headers'], 'x-robots-tag' ), wpsw_is_noindex( wpsw_header( $wpsw_final['headers'], 'x-robots-tag' ) ) ? 'fail' : 'info', '' ),
				array( __( 'Canonical', 'wp-seo-wizard' ), implode( "\n", $wpsw_doc['canonical'] ), $wpsw_doc['canonical'] ? ( wpsw_same_url( $wpsw_doc['canonical'][0], $wpsw_final['url'] ) ? 'pass' : 'warning' ) : 'warning', $wpsw_doc['canonical'] && ! wpsw_same_url( $wpsw_doc['canonical'][0], $wpsw_final['url'] ) ? __( 'Points to another address', 'wp-seo-wizard' ) : '' ),
				array( __( 'Language', 'wp-seo-wizard' ), $wpsw_doc['lang'], '' !== $wpsw_doc['lang'] ? 'pass' : 'warning', '' ),
				array( __( 'Viewport (mobile)', 'wp-seo-wizard' ), wpsw_meta( $wpsw_doc, 'viewport' ), '' !== wpsw_meta( $wpsw_doc, 'viewport' ) ? 'pass' : 'fail', '' ),
				array( __( 'Charset', 'wp-seo-wizard' ), $wpsw_doc['charset'], '' !== $wpsw_doc['charset'] ? 'pass' : 'info', '' ),
				array( __( 'Favicon', 'wp-seo-wizard' ), implode( "\n", $wpsw_doc['icons'] ), $wpsw_doc['icons'] ? 'pass' : 'warning', '' ),
			);
			foreach ( $wpsw_rows as $wpsw_row ) :
				$wpsw_display = wpsw_status_display( $wpsw_row[2] );
				?>
				<tr>
					<th scope="row"><?php echo esc_html( $wpsw_row[0] ); ?></th>
					<td class="wpsw-status-<?php echo esc_attr( $wpsw_row[2] ); ?>">
						<span class="dashicons <?php echo esc_attr( $wpsw_display['icon'] ); ?>" title="<?php echo esc_attr( $wpsw_display['label'] ); ?>"></span>
						<?php if ( '' !== $wpsw_row[1] ) : ?>
							<span class="wpsw-value"><?php echo nl2br( esc_html( $wpsw_row[1] ) ); ?></span>
						<?php else : ?>
							<em><?php esc_html_e( 'Not set', 'wp-seo-wizard' ); ?></em>
						<?php endif; ?>
						<?php if ( '' !== $wpsw_row[3] ) : ?>
							<span class="description"><?php echo esc_html( $wpsw_row[3] ); ?></span>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>

<?php
$wpsw_tables = array(
	array( __( 'Open Graph (Facebook, LinkedIn, WhatsApp)', 'wp-seo-wizard' ), $wpsw_og, __( 'No Open Graph tags found.', 'wp-seo-wizard' ) ),
	array( __( 'X (Twitter) card', 'wp-seo-wizard' ), $wpsw_twitter, __( 'No twitter: tags found. X uses the Open Graph tags instead.', 'wp-seo-wizard' ) ),
	array( __( 'Other meta tags', 'wp-seo-wizard' ), $wpsw_other, __( 'None.', 'wp-seo-wizard' ) ),
);
foreach ( $wpsw_tables as $wpsw_table ) :
	?>
	<div class="wpsw-card">
		<h3><?php echo esc_html( $wpsw_table[0] ); ?></h3>
		<?php if ( $wpsw_table[1] ) : ?>
			<table class="widefat striped wpsw-table">
				<tbody>
					<?php foreach ( $wpsw_table[1] as $wpsw_key => $wpsw_values ) : ?>
						<?php foreach ( $wpsw_values as $wpsw_value ) : ?>
							<tr>
								<th scope="row"><code><?php echo esc_html( $wpsw_key ); ?></code></th>
								<td class="wpsw-value">
									<?php echo esc_html( $wpsw_value ); ?>
									<?php if ( preg_match( '/:image(:url|:secure_url)?$/', $wpsw_key ) && wpsw_clean_url( $wpsw_value ) ) : ?>
										<br><img src="<?php echo esc_url( $wpsw_value ); ?>" alt="" class="wpsw-og-image" loading="lazy">
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p class="description"><?php echo esc_html( $wpsw_table[2] ); ?></p>
		<?php endif; ?>
	</div>
<?php endforeach; ?>

<div class="wpsw-card">
	<h3><?php esc_html_e( 'Language versions (hreflang)', 'wp-seo-wizard' ); ?></h3>
	<?php if ( $wpsw_doc['hreflang'] ) : ?>
		<table class="widefat striped wpsw-table">
			<tbody>
				<?php foreach ( $wpsw_doc['hreflang'] as $wpsw_alt ) : ?>
					<tr>
						<th scope="row"><code><?php echo esc_html( $wpsw_alt['lang'] ); ?></code></th>
						<td class="wpsw-value"><?php echo esc_html( $wpsw_alt['href'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<p class="description"><?php esc_html_e( 'None (only needed when the page exists in several languages).', 'wp-seo-wizard' ); ?></p>
	<?php endif; ?>
</div>

<div class="wpsw-card">
	<h3><?php esc_html_e( 'Structured data (JSON-LD)', 'wp-seo-wizard' ); ?></h3>
	<?php if ( $wpsw_doc['schema']['blocks'] ) : ?>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: number of blocks, 2: list of types. */
					_n( '%1$d block. Types: %2$s', '%1$d blocks. Types: %2$s', $wpsw_doc['schema']['blocks'], 'wp-seo-wizard' ),
					$wpsw_doc['schema']['blocks'],
					$wpsw_doc['schema']['types'] ? implode( ', ', $wpsw_doc['schema']['types'] ) : '-'
				)
			);
			?>
		</p>
		<?php if ( $wpsw_doc['schema']['invalid'] ) : ?>
			<p class="wpsw-status-fail"><span class="dashicons dashicons-dismiss"></span><?php esc_html_e( 'Some blocks are not valid JSON.', 'wp-seo-wizard' ); ?></p>
		<?php endif; ?>
	<?php else : ?>
		<p class="description"><?php esc_html_e( 'No structured data found.', 'wp-seo-wizard' ); ?></p>
	<?php endif; ?>
</div>

<div class="wpsw-card">
	<h3><?php esc_html_e( 'Headings outline', 'wp-seo-wizard' ); ?></h3>
	<?php if ( $wpsw_doc['headings'] ) : ?>
		<ul class="wpsw-outline">
			<?php foreach ( $wpsw_doc['headings'] as $wpsw_heading ) : ?>
				<li class="wpsw-outline-h<?php echo (int) $wpsw_heading['level']; ?>">
					<span class="wpsw-badge">H<?php echo (int) $wpsw_heading['level']; ?></span>
					<?php echo esc_html( '' !== $wpsw_heading['text'] ? $wpsw_heading['text'] : __( '(empty)', 'wp-seo-wizard' ) ); ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p class="description"><?php esc_html_e( 'No headings found.', 'wp-seo-wizard' ); ?></p>
	<?php endif; ?>
</div>

<div class="wpsw-card">
	<h3><?php esc_html_e( 'Page at a glance', 'wp-seo-wizard' ); ?></h3>
	<ul class="wpsw-facts">
		<?php /* translators: %d: number. */ ?>
		<li><?php echo esc_html( sprintf( __( 'About %d words', 'wp-seo-wizard' ), $wpsw_doc['word_count'] ) ); ?></li>
		<?php /* translators: 1: images, 2: images without alt. */ ?>
		<li><?php echo esc_html( sprintf( __( '%1$d images (%2$d without alt attribute)', 'wp-seo-wizard' ), $wpsw_doc['images']['total'], $wpsw_doc['images']['missing_alt'] ) ); ?></li>
		<?php /* translators: 1: internal links, 2: external links, 3: nofollow links. */ ?>
		<li><?php echo esc_html( sprintf( __( '%1$d internal links, %2$d external links, %3$d nofollow', 'wp-seo-wizard' ), $wpsw_doc['links']['internal'], $wpsw_doc['links']['external'], $wpsw_doc['links']['nofollow'] ) ); ?></li>
	</ul>
</div>
