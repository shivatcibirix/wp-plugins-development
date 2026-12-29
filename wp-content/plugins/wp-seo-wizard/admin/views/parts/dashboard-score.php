<?php
/**
 * Dashboard: Website SEO score card. Shows the last saved Whole Website results (option 'wpsw_site_checks'):
 * score circle, a bar per category, the most urgent problems, and buttons to run the checks or see all results.
 * Reads the saved results only; the checks run only when the button is clicked.
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

$wpsw_saved       = wpsw_get_site_checks();
$wpsw_details_url = wpsw_screen_url( 'checklist', array( 'section' => 'site' ) );
?>
<section class="wpsw-card wpsw-dash-score">
	<header class="wpsw-dash-score-head">
		<h2><?php esc_html_e( 'Website SEO score', 'wp-seo-wizard' ); ?></h2>
		<?php if ( $wpsw_saved ) : ?>
			<span class="description">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: how long ago, e.g. "5 mins". */
						__( 'Last checked %s ago', 'wp-seo-wizard' ),
						human_time_diff( $wpsw_saved['time'] )
					)
				);
				?>
			</span>
		<?php endif; ?>
	</header>

	<?php if ( ! $wpsw_saved ) : ?>
		<p><?php esc_html_e( 'Find out how search-engine friendly your website is. The check takes a few seconds and gives you a score from 0 to 100, with advice for every problem.', 'wp-seo-wizard' ); ?></p>
	<?php else : ?>
		<?php
		$wpsw_groups = $wpsw_saved['groups'];
		$wpsw_total  = wpsw_score( wpsw_all_items( $wpsw_groups ) );
		$wpsw_top    = wpsw_top_problems( $wpsw_groups, 3 );
		?>
		<div class="wpsw-dash-score-body">
			<?php include __DIR__ . '/score-summary.php'; ?>

			<ul class="wpsw-bars">
				<?php foreach ( $wpsw_groups as $wpsw_group ) : ?>
					<?php
					$wpsw_count = wpsw_score( $wpsw_group['items'] );
					if ( null === $wpsw_count['score'] ) {
						continue;
					}
					?>
					<li>
						<span class="wpsw-bar-label">
							<span class="dashicons <?php echo esc_attr( $wpsw_group['icon'] ); ?>" aria-hidden="true"></span>
							<?php echo esc_html( $wpsw_group['label'] ); ?>
						</span>
						<span class="wpsw-bar wpsw-score-<?php echo esc_attr( wpsw_score_grade( $wpsw_count['score'] ) ); ?>" role="img"
							aria-label="<?php echo esc_attr( sprintf( /* translators: %d: score. */ __( 'Score %d of 100', 'wp-seo-wizard' ), $wpsw_count['score'] ) ); ?>">
							<span style="width: <?php echo (int) $wpsw_count['score']; ?>%;"></span>
						</span>
						<span class="wpsw-bar-value"><?php echo (int) $wpsw_count['score']; ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>

		<?php if ( $wpsw_top ) : ?>
			<h3><?php esc_html_e( 'Fix these first', 'wp-seo-wizard' ); ?></h3>
			<ul class="wpsw-results wpsw-top-problems">
				<?php foreach ( $wpsw_top as $wpsw_item ) : ?>
					<?php $wpsw_display = wpsw_status_display( $wpsw_item['status'] ); ?>
					<li class="wpsw-result wpsw-status-<?php echo esc_attr( $wpsw_item['status'] ); ?>">
						<span class="dashicons <?php echo esc_attr( $wpsw_display['icon'] ); ?>" title="<?php echo esc_attr( $wpsw_display['label'] ); ?>"></span>
						<span class="screen-reader-text"><?php echo esc_html( $wpsw_display['label'] ); ?>:</span>
						<div class="wpsw-result-body">
							<strong><?php echo esc_html( $wpsw_item['label'] ); ?></strong>
							<span class="description">(<?php echo esc_html( $wpsw_item['category'] ); ?>)</span>
							<span class="wpsw-result-message"><?php echo esc_html( $wpsw_item['message'] ); ?></span>
							<?php if ( '' !== $wpsw_item['help'] ) : ?>
								<details class="wpsw-help">
									<summary><?php esc_html_e( 'How to fix', 'wp-seo-wizard' ); ?></summary>
									<p><?php echo esc_html( $wpsw_item['help'] ); ?></p>
								</details>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p class="wpsw-status-pass"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <?php esc_html_e( 'Great work: every website check passed.', 'wp-seo-wizard' ); ?></p>
		<?php endif; ?>
	<?php endif; ?>

	<div class="wpsw-dash-score-actions">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpsw-run-form">
			<input type="hidden" name="action" value="wpsw_run_site_checks">
			<input type="hidden" name="wpsw_return" value="dashboard">
			<?php wp_nonce_field( 'wpsw_run_site_checks' ); ?>
			<button type="submit" class="button button-primary wpsw-run-button">
				<span class="dashicons dashicons-update" aria-hidden="true"></span>
				<?php echo $wpsw_saved ? esc_html__( 'Run checks again', 'wp-seo-wizard' ) : esc_html__( 'Check my website', 'wp-seo-wizard' ); ?>
			</button>
		</form>
		<?php if ( $wpsw_saved ) : ?>
			<a href="<?php echo esc_url( $wpsw_details_url ); ?>" class="button"><?php esc_html_e( 'See all results', 'wp-seo-wizard' ); ?></a>
		<?php endif; ?>
	</div>
</section>
