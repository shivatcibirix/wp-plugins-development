<?php
/**
 * Tab: Help. Shows readme.txt (see admin/readme.php).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wpmt-readme">
	<?php echo wp_kses_post( wpmt_readme_html() ); ?>
</div>
