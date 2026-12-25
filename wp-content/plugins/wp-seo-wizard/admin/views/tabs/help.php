<?php
/**
 * Screen: Help. Shows readme.txt (see admin/readme.php).
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wpsw-readme">
	<?php echo wp_kses_post( wpsw_readme_html() ); ?>
</div>
