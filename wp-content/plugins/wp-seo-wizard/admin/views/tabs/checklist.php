<?php
/**
 * Screen: SEO Checklist. Section tabs on top, then the selected section (admin/views/parts/checklist-{section}.php).
 * Sections are listed in wpsw_checklist_sections() (admin/checklist.php).
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

$wpsw_sections = wpsw_checklist_sections();
$wpsw_section  = wpsw_checklist_current_section();
?>
<nav class="wpsw-sections" aria-label="<?php esc_attr_e( 'SEO Checklist sections', 'wp-seo-wizard' ); ?>">
	<?php foreach ( $wpsw_sections as $wpsw_slug => $wpsw_item ) : ?>
		<a href="<?php echo esc_url( wpsw_screen_url( 'checklist', array( 'section' => $wpsw_slug ) ) ); ?>"
			class="wpsw-section-tab<?php echo $wpsw_slug === $wpsw_section ? ' is-active' : ''; ?>"
			<?php echo $wpsw_slug === $wpsw_section ? 'aria-current="page"' : ''; ?>>
			<span class="dashicons <?php echo esc_attr( $wpsw_item['icon'] ); ?>" aria-hidden="true"></span>
			<?php echo esc_html( $wpsw_item['label'] ); ?>
		</a>
	<?php endforeach; ?>
</nav>

<p class="wpsw-section-intro"><?php echo esc_html( $wpsw_sections[ $wpsw_section ]['description'] ); ?></p>

<?php
$wpsw_part = WPSW_PATH . 'admin/views/parts/checklist-' . $wpsw_section . '.php';
if ( file_exists( $wpsw_part ) ) {
	include $wpsw_part;
} else {
	/**
	 * Renders a section added with the wpsw_checklist_sections filter.
	 *
	 * @param string $wpsw_section Section slug.
	 */
	do_action( 'wpsw_render_checklist_section_' . $wpsw_section, $wpsw_section );
}
