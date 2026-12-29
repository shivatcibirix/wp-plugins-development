<?php
/**
 * Shared part: score circle (0-100, coloured by grade) and the number of results per status.
 * Included by checklist-results.php and the Dashboard score card.
 *
 * Variables: $wpsw_total (wpsw_score() result).
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Set by the including template.
 *
 * @var array $wpsw_total
 */
?>
<div class="wpsw-summary">
	<div class="wpsw-score wpsw-score-<?php echo esc_attr( wpsw_score_grade( $wpsw_total['score'] ) ); ?>" style="--wpsw-score: <?php echo (int) $wpsw_total['score']; ?>;">
		<span class="wpsw-score-value"><?php echo null === $wpsw_total['score'] ? '-' : (int) $wpsw_total['score']; ?></span>
		<span class="wpsw-score-label"><?php esc_html_e( 'Score', 'wp-seo-wizard' ); ?></span>
	</div>
	<ul class="wpsw-counts">
		<?php foreach ( array( 'pass', 'warning', 'fail', 'info' ) as $wpsw_status ) : ?>
			<?php $wpsw_display = wpsw_status_display( $wpsw_status ); ?>
			<li class="wpsw-status-<?php echo esc_attr( $wpsw_status ); ?>">
				<span class="dashicons <?php echo esc_attr( $wpsw_display['icon'] ); ?>" aria-hidden="true"></span>
				<strong><?php echo (int) $wpsw_total[ $wpsw_status ]; ?></strong>
				<?php echo esc_html( $wpsw_display['label'] ); ?>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
