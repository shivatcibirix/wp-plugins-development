<?php
/**
 * Tab: Help. Shows readme.txt (see admin/readme.php).
 *
 * @package WP_Tweaks_Wizard
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wptw-readme">
	<?php echo wp_kses_post( wptw_readme_html() ); ?>
</div>
