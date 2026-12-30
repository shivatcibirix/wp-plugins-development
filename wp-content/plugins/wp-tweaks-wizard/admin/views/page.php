<?php
/**
 * Layout of the WP Tweaks Wizard screen: title, tabs, then the active tab's template.
 *
 * @package WP_Tweaks_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Set by wptw_render_page().
 *
 * @var array  $tabs
 * @var string $active_tab One of the keys of $tabs.
 */
?>
<div class="wrap wptw-wrap">
	<h1><?php esc_html_e( 'WP Tweaks Wizard', 'wp-tweaks-wizard' ); ?></h1>
	<hr class="wp-header-end">

	<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'WP Tweaks Wizard tabs', 'wp-tweaks-wizard' ); ?>">
		<?php foreach ( $tabs as $wptw_slug => $wptw_label ) : ?>
			<a href="<?php echo esc_url( wptw_tab_url( $wptw_slug ) ); ?>"
				class="nav-tab<?php echo $wptw_slug === $active_tab ? ' nav-tab-active' : ''; ?>"
				<?php echo $wptw_slug === $active_tab ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $wptw_label ); ?></a>
		<?php endforeach; ?>
	</nav>

	<div class="wptw-panel">
		<?php include WPTW_PATH . 'admin/views/tabs/' . $active_tab . '.php'; ?>
	</div>
</div>
