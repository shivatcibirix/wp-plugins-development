<?php
/**
 * Single entry view: "Lead Source" card (UTM, click ID, captcha score, landing page, referrer, attribution).
 *
 * Included by admin/views/entry.php with the same $args (needs $args['entry']).
 * Data: the entry's tracking columns, see docs/database.md > wpfw_entries > Lead tracking columns.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$entry       = $args['entry'];
$attribution = wpfw_get_entry_json_column( $entry, 'attribution' );
$tracking    = wpfw_get_entry_json_column( $entry, 'tracking' );
$date_format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

$utm_rows = array(
	'utm_source'   => __( 'UTM Source', 'wp-form-wizard' ),
	'utm_medium'   => __( 'UTM Medium', 'wp-form-wizard' ),
	'utm_campaign' => __( 'UTM Campaign', 'wp-form-wizard' ),
	'utm_term'     => __( 'UTM Term', 'wp-form-wizard' ),
	'utm_content'  => __( 'UTM Content', 'wp-form-wizard' ),
);

// Entries saved before tracking existed (or without any tracking data) only get a short note.
$has_data = $attribution || $tracking || null !== $entry->captcha_score || '' !== $entry->click_id;
foreach ( array_keys( $utm_rows ) as $wpfw_key ) {
	$has_data = $has_data || '' !== (string) $entry->$wpfw_key;
}

$dash = '<span class="wpfw-muted">&mdash;</span>';

/**
 * A URL as a link without "https://", or a dash.
 *
 * @param string $url URL.
 * @return string Safe HTML.
 */
$link = function ( $url ) use ( $dash ) {
	if ( ! is_string( $url ) || '' === $url ) {
		return $dash;
	}
	return sprintf( '<a href="%1$s" target="_blank" rel="noopener nofollow">%2$s</a>', esc_url( $url ), esc_html( preg_replace( '#^https?://#', '', $url ) ) );
};

/**
 * One touch of the attribution ("google / cpc · winter_sale · date"), or a dash.
 *
 * @param mixed $touch Touch array.
 * @return string Safe HTML.
 */
$touch_html = function ( $touch ) use ( $dash, $date_format ) {
	if ( ! is_array( $touch ) ) {
		return $dash;
	}
	$parts   = array();
	$channel = trim( ( isset( $touch['source'] ) ? $touch['source'] : '' ) . ' / ' . ( isset( $touch['medium'] ) ? $touch['medium'] : '' ), ' /' );
	if ( '' !== $channel ) {
		$parts[] = '<strong>' . esc_html( $channel ) . '</strong>';
	}
	if ( ! empty( $touch['campaign'] ) && is_string( $touch['campaign'] ) ) {
		$parts[] = esc_html( $touch['campaign'] );
	}
	if ( ! empty( $touch['date'] ) && is_string( $touch['date'] ) ) {
		$parts[] = '<span class="wpfw-muted">' . esc_html( mysql2date( $date_format, $touch['date'] ) ) . '</span>';
	}
	return $parts ? implode( ' &middot; ', $parts ) : $dash;
};
?>
<div class="wpfw-card wpfw-entry-lead-source">
	<h2 class="wpfw-card-title"><?php esc_html_e( 'Lead Source', 'wp-form-wizard' ); ?></h2>

	<?php if ( ! $has_data ) : ?>
		<p class="wpfw-muted"><?php esc_html_e( 'No lead source data was saved with this entry.', 'wp-form-wizard' ); ?></p>
	<?php else : ?>
		<dl class="wpfw-entry-list">
			<?php foreach ( $utm_rows as $wpfw_key => $wpfw_label ) : ?>
				<div class="wpfw-entry-row">
					<dt><?php echo esc_html( $wpfw_label ); ?></dt>
					<dd><?php echo '' !== (string) $entry->$wpfw_key ? esc_html( $entry->$wpfw_key ) : $dash; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $dash is fixed HTML. ?></dd>
				</div>
			<?php endforeach; ?>

			<div class="wpfw-entry-row">
				<dt><?php esc_html_e( 'Click Type', 'wp-form-wizard' ); ?></dt>
				<dd><?php echo '' !== (string) $entry->click_type ? esc_html( $entry->click_type ) : $dash; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $dash is fixed HTML. ?></dd>
			</div>

			<div class="wpfw-entry-row">
				<dt><?php esc_html_e( 'Click ID', 'wp-form-wizard' ); ?></dt>
				<dd class="wpfw-break"><?php echo '' !== (string) $entry->click_id ? esc_html( $entry->click_id ) : $dash; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $dash is fixed HTML. ?></dd>
			</div>

			<div class="wpfw-entry-row">
				<dt><?php esc_html_e( 'Captcha Score', 'wp-form-wizard' ); ?></dt>
				<dd>
					<?php
					if ( null !== $entry->captcha_score ) {
						echo esc_html( number_format_i18n( (float) $entry->captcha_score, 2 ) );
						echo ' <span class="wpfw-muted">' . esc_html__( '(0 = likely a bot, 1 = likely a person)', 'wp-form-wizard' ) . '</span>';
					} else {
						echo '<span class="wpfw-muted">' . esc_html__( 'No score', 'wp-form-wizard' ) . '</span>';
					}
					?>
				</dd>
			</div>

			<div class="wpfw-entry-row">
				<dt><?php esc_html_e( 'Landing Page', 'wp-form-wizard' ); ?></dt>
				<dd><?php echo $link( isset( $tracking['landing_page'] ) ? $tracking['landing_page'] : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in $link. ?></dd>
			</div>

			<div class="wpfw-entry-row">
				<dt><?php esc_html_e( 'Referrer', 'wp-form-wizard' ); ?></dt>
				<dd><?php echo $link( isset( $tracking['referrer'] ) ? $tracking['referrer'] : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in $link. ?></dd>
			</div>

			<div class="wpfw-entry-row">
				<dt><?php esc_html_e( 'First Touch', 'wp-form-wizard' ); ?></dt>
				<dd><?php echo $touch_html( isset( $attribution['first_touch'] ) ? $attribution['first_touch'] : null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in $touch_html. ?></dd>
			</div>

			<div class="wpfw-entry-row">
				<dt><?php esc_html_e( 'Last Touch', 'wp-form-wizard' ); ?></dt>
				<dd><?php echo $touch_html( isset( $attribution['last_touch'] ) ? $attribution['last_touch'] : null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in $touch_html. ?></dd>
			</div>

			<?php if ( ! empty( $tracking['params'] ) && is_array( $tracking['params'] ) ) : ?>
				<div class="wpfw-entry-row">
					<dt><?php esc_html_e( 'URL Parameters', 'wp-form-wizard' ); ?></dt>
					<dd>
						<details class="wpfw-details">
							<summary>
								<?php
								/* translators: %s: number of URL parameters */
								echo esc_html( sprintf( _n( 'Show %s parameter', 'Show %s parameters', count( $tracking['params'] ), 'wp-form-wizard' ), number_format_i18n( count( $tracking['params'] ) ) ) );
								?>
							</summary>
							<table class="wpfw-kv-table">
								<?php foreach ( $tracking['params'] as $wpfw_param => $wpfw_value ) : ?>
									<tr>
										<th scope="row"><code><?php echo esc_html( $wpfw_param ); ?></code></th>
										<td class="wpfw-break"><?php echo esc_html( is_scalar( $wpfw_value ) ? (string) $wpfw_value : wp_json_encode( $wpfw_value ) ); ?></td>
									</tr>
								<?php endforeach; ?>
							</table>
						</details>
					</dd>
				</div>
			<?php endif; ?>
		</dl>
	<?php endif; ?>
</div>
