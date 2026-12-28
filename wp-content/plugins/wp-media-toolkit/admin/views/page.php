<?php
/**
 * Media Toolkit screen: vertical tabs on the left, tab content on the right.
 *
 * Variables: $tabs (array), $active_tab (string).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Set by wpmt_render_page().
 *
 * @var array  $tabs
 * @var string $active_tab
 */
?>
<div class="wrap wpmt-wrap">
	<h1><?php esc_html_e( 'Media Toolkit', 'wp-media-toolkit' ); ?></h1>
	<?php wpmt_render_message(); ?>

	<div class="wpmt-layout">
		<nav class="wpmt-tabs" aria-label="<?php esc_attr_e( 'Media Toolkit sections', 'wp-media-toolkit' ); ?>">
			<?php foreach ( $tabs as $slug => $tab ) : ?>
				<a href="<?php echo esc_url( wpmt_tab_url( $slug ) ); ?>"
					class="wpmt-tab<?php echo $slug === $active_tab ? ' is-active' : ''; ?>"
					<?php echo $slug === $active_tab ? 'aria-current="page"' : ''; ?>>
					<span class="dashicons <?php echo esc_attr( $tab['icon'] ); ?>"></span>
					<?php echo esc_html( $tab['label'] ); ?>
					<?php if ( ! empty( $tab['badge'] ) ) : ?>
						<span class="wpmt-tab-badge"><?php echo esc_html( $tab['badge'] ); ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</nav>

		<div class="wpmt-panel">
			<h2 class="wpmt-panel-title"><?php echo esc_html( $tabs[ $active_tab ]['label'] ); ?></h2>
			<?php
			$wpmt_tab_file = WPMT_PATH . 'admin/views/tabs/' . $active_tab . '.php';
			if ( file_exists( $wpmt_tab_file ) ) {
				include $wpmt_tab_file;
			} else {
				/**
				 * Renders a tab added with the wpmt_tabs filter.
				 *
				 * @param string $active_tab Tab slug.
				 */
				do_action( 'wpmt_render_tab_' . $active_tab, $active_tab );
			}
			?>
		</div>
	</div>
</div>
