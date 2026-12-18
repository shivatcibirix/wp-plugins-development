<?php
/**
 * Single entry view: "CRM" card. One block per CRM the lead was sent to: status, lead ID in the CRM,
 * attempts and the log (newest first).
 *
 * Included by admin/views/entry.php with the same $args (needs $args['crms'] from wpfw_get_entry_crms()).
 * Storage: wpfw_entry_details rows "crm:{slug}", see includes/entry-crm.php.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$crms        = isset( $args['crms'] ) ? $args['crms'] : array();
$date_format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
?>
<div class="wpfw-card wpfw-entry-crm">
	<h2 class="wpfw-card-title"><?php esc_html_e( 'CRM', 'wp-form-wizard' ); ?></h2>

	<?php if ( ! $crms ) : ?>
		<p class="wpfw-muted"><?php esc_html_e( 'This entry has not been sent to any CRM.', 'wp-form-wizard' ); ?></p>
	<?php endif; ?>

	<?php foreach ( $crms as $wpfw_slug => $wpfw_crm ) : ?>
		<section class="wpfw-crm">
			<header class="wpfw-crm-head">
				<h3 class="wpfw-crm-name"><?php echo esc_html( wpfw_crm_label( $wpfw_slug ) ); ?></h3>
				<?php echo wpfw_crm_status_badge( $wpfw_crm['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wpfw_crm_status_badge(). ?>
			</header>

			<ul class="wpfw-crm-facts">
				<li>
					<span class="wpfw-muted"><?php esc_html_e( 'Lead ID in CRM:', 'wp-form-wizard' ); ?></span>
					<?php echo '' !== $wpfw_crm['remote_id'] ? '<code>' . esc_html( $wpfw_crm['remote_id'] ) . '</code>' : '&mdash;'; ?>
				</li>
				<li>
					<span class="wpfw-muted"><?php esc_html_e( 'Attempts:', 'wp-form-wizard' ); ?></span>
					<?php echo esc_html( number_format_i18n( (int) $wpfw_crm['attempts'] ) ); ?>
				</li>
				<li>
					<span class="wpfw-muted"><?php esc_html_e( 'Last attempt:', 'wp-form-wizard' ); ?></span>
					<?php echo '' !== $wpfw_crm['last_attempt'] ? esc_html( mysql2date( $date_format, $wpfw_crm['last_attempt'] ) ) : '&mdash;'; ?>
				</li>
			</ul>

			<?php if ( ! empty( $wpfw_crm['log'] ) ) : ?>
				<table class="widefat striped wpfw-crm-log">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Time', 'wp-form-wizard' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'wp-form-wizard' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Message', 'wp-form-wizard' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Response', 'wp-form-wizard' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( array_reverse( $wpfw_crm['log'] ) as $wpfw_log ) : ?>
							<?php
							if ( ! is_array( $wpfw_log ) ) {
								continue;
							}
							$wpfw_response = isset( $wpfw_log['response'] ) ? $wpfw_log['response'] : '';
							$wpfw_response = is_array( $wpfw_response ) ? wp_json_encode( $wpfw_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) : (string) $wpfw_response;
							?>
							<tr>
								<td class="wpfw-nowrap"><?php echo ! empty( $wpfw_log['time'] ) ? esc_html( mysql2date( $date_format, $wpfw_log['time'] ) ) : '&mdash;'; ?></td>
								<td><?php echo wpfw_crm_status_badge( isset( $wpfw_log['status'] ) ? $wpfw_log['status'] : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wpfw_crm_status_badge(). ?></td>
								<td class="wpfw-break"><?php echo ! empty( $wpfw_log['message'] ) ? esc_html( $wpfw_log['message'] ) : '<span class="wpfw-muted">&mdash;</span>'; ?></td>
								<td>
									<?php if ( '' !== $wpfw_response ) : ?>
										<details class="wpfw-details">
											<summary><?php esc_html_e( 'View', 'wp-form-wizard' ); ?></summary>
											<pre class="wpfw-pre"><?php echo esc_html( $wpfw_response ); ?></pre>
										</details>
									<?php else : ?>
										<span class="wpfw-muted">&mdash;</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</section>
	<?php endforeach; ?>
</div>
