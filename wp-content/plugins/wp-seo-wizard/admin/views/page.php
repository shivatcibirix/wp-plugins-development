<?php
/**
 * Shared layout of every WP SEO Wizard screen: title, then the screen's template.
 *
 * Variables: $screens (array), $active_screen (string).
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Set by wpsw_render_page().
 *
 * @var array  $screens
 * @var string $active_screen
 */
?>
<div class="wrap wpsw-wrap">
	<h1>
		<?php esc_html_e( 'WP SEO Wizard', 'wp-seo-wizard' ); ?>
		<span class="wpsw-subtitle"><?php echo esc_html( $screens[ $active_screen ]['label'] ); ?></span>
	</h1>
	<hr class="wp-header-end">
	<?php wpsw_render_message(); ?>

	<div class="wpsw-panel">
		<?php
		$wpsw_screen_file = WPSW_PATH . 'admin/views/tabs/' . $active_screen . '.php';
		if ( file_exists( $wpsw_screen_file ) ) {
			include $wpsw_screen_file;
		} else {
			/**
			 * Renders a screen added with the wpsw_screens filter.
			 *
			 * @param string $active_screen Screen slug.
			 */
			do_action( 'wpsw_render_screen_' . $active_screen, $active_screen );
		}
		?>
	</div>
</div>
