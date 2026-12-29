<?php
/**
 * SEO Checklist > Whole Website: "Run checks" button, last saved results, and the to-do list.
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

$wpsw_saved = wpsw_get_site_checks();
?>
<div class="wpsw-toolbar">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpsw-run-form">
		<input type="hidden" name="action" value="wpsw_run_site_checks">
		<?php wp_nonce_field( 'wpsw_run_site_checks' ); ?>
		<button type="submit" class="button button-primary button-hero wpsw-run-button">
			<span class="dashicons dashicons-update" aria-hidden="true"></span>
			<?php echo $wpsw_saved ? esc_html__( 'Run checks again', 'wp-seo-wizard' ) : esc_html__( 'Run checks', 'wp-seo-wizard' ); ?>
		</button>
	</form>
	<p class="description">
		<?php if ( $wpsw_saved ) : ?>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: date and time. */
					__( 'Last checked: %s', 'wp-seo-wizard' ),
					wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $wpsw_saved['time'] )
				)
			);
			?>
		<?php else : ?>
			<?php esc_html_e( 'The checks have not run yet. They load your home page, robots.txt and sitemap once; this takes a few seconds.', 'wp-seo-wizard' ); ?>
		<?php endif; ?>
	</p>
</div>

<?php
if ( $wpsw_saved ) {
	$wpsw_groups = $wpsw_saved['groups'];
	include __DIR__ . '/checklist-results.php';
}

include __DIR__ . '/checklist-todo.php';
