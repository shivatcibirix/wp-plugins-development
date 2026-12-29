<?php
/**
 * Shared part: score summary (score-summary.php) + one card per category with its results.
 * Included by the Whole Website, Individual Page and HTTP Header sections.
 *
 * Variables: $wpsw_groups (wpsw_run_checks() result).
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Set by the including template.
 *
 * @var array $wpsw_groups
 */
$wpsw_total = wpsw_score( wpsw_all_items( $wpsw_groups ) );
include __DIR__ . '/score-summary.php';
?>

<div class="wpsw-groups">
	<?php foreach ( $wpsw_groups as $wpsw_group ) : ?>
		<?php $wpsw_count = wpsw_score( $wpsw_group['items'] ); ?>
		<section class="wpsw-group">
			<header class="wpsw-group-head">
				<span class="dashicons <?php echo esc_attr( $wpsw_group['icon'] ); ?>" aria-hidden="true"></span>
				<div>
					<h3><?php echo esc_html( $wpsw_group['label'] ); ?></h3>
					<?php if ( ! empty( $wpsw_group['description'] ) ) : ?>
						<p><?php echo esc_html( $wpsw_group['description'] ); ?></p>
					<?php endif; ?>
				</div>
				<?php if ( null !== $wpsw_count['score'] ) : ?>
					<span class="wpsw-group-score">
						<?php
						/* translators: 1: passed checks, 2: scored checks. */
						echo esc_html( sprintf( __( '%1$d / %2$d passed', 'wp-seo-wizard' ), $wpsw_count['pass'], $wpsw_count['pass'] + $wpsw_count['warning'] + $wpsw_count['fail'] ) );
						?>
					</span>
				<?php endif; ?>
			</header>
			<ul class="wpsw-results">
				<?php foreach ( $wpsw_group['items'] as $wpsw_item ) : ?>
					<?php $wpsw_display = wpsw_status_display( $wpsw_item['status'] ); ?>
					<li class="wpsw-result wpsw-status-<?php echo esc_attr( $wpsw_item['status'] ); ?>">
						<span class="dashicons <?php echo esc_attr( $wpsw_display['icon'] ); ?>" title="<?php echo esc_attr( $wpsw_display['label'] ); ?>"></span>
						<span class="screen-reader-text"><?php echo esc_html( $wpsw_display['label'] ); ?>:</span>
						<div class="wpsw-result-body">
							<strong><?php echo esc_html( $wpsw_item['label'] ); ?></strong>
							<?php if ( '' !== $wpsw_item['message'] ) : ?>
								<span class="wpsw-result-message"><?php echo esc_html( $wpsw_item['message'] ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== $wpsw_item['help'] && in_array( $wpsw_item['status'], array( 'warning', 'fail' ), true ) ) : ?>
								<details class="wpsw-help">
									<summary><?php esc_html_e( 'How to fix', 'wp-seo-wizard' ); ?></summary>
									<p><?php echo esc_html( $wpsw_item['help'] ); ?></p>
								</details>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endforeach; ?>
</div>
