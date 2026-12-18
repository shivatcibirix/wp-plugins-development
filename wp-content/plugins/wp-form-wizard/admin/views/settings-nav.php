<?php
/**
 * Part of a settings screen: the sidebar menu (groups that open and close, one link per section).
 *
 * Used by Global Settings (admin/views/settings.php) and a form's Form Settings (admin/views/form-settings.php).
 * The links reload the page with another section; admin.js only opens and closes the groups.
 *
 * Data:
 *   $args['menu']         Groups with their section keys: group key => array( title, icon, sections => array( key, ... ) ).
 *   $args['sections']     Section definitions (title, menu_title).
 *   $args['section_key']  The section shown now.
 *   $args['section_url']  Callable: function ( $section_key ) returning the URL of a section.
 *   $args['label']        Optional aria-label of the menu.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$menu        = $args['menu'];
$sections    = $args['sections'];
$section_key = $args['section_key'];
?>
<nav class="wpfw-settings-nav" aria-label="<?php echo esc_attr( ! empty( $args['label'] ) ? $args['label'] : __( 'Settings menu', 'wp-form-wizard' ) ); ?>">
	<ul class="wpfw-settings-menu">
		<?php
		foreach ( $menu as $group_key => $group ) :
			$is_open = in_array( $section_key, $group['sections'], true );
			$sub_id  = 'wpfw-settings-sub-' . $group_key;
			?>
			<li class="wpfw-settings-group<?php echo $is_open ? ' is-open is-current' : ''; ?>">
				<button type="button" class="wpfw-settings-group-toggle" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $sub_id ); ?>">
					<span class="dashicons <?php echo esc_attr( $group['icon'] ); ?>" aria-hidden="true"></span>
					<span class="wpfw-settings-group-title"><?php echo esc_html( $group['title'] ); ?></span>
					<span class="dashicons dashicons-arrow-down-alt2 wpfw-settings-chevron" aria-hidden="true"></span>
				</button>
				<ul class="wpfw-settings-submenu" id="<?php echo esc_attr( $sub_id ); ?>">
					<?php
					foreach ( $group['sections'] as $item_key ) :
						$is_active  = $item_key === $section_key;
						$item_title = ! empty( $sections[ $item_key ]['menu_title'] ) ? $sections[ $item_key ]['menu_title'] : $sections[ $item_key ]['title'];
						?>
						<li>
							<a href="<?php echo esc_url( call_user_func( $args['section_url'], $item_key ) ); ?>"
								class="wpfw-settings-link<?php echo $is_active ? ' is-active' : ''; ?>"
								<?php echo $is_active ? 'aria-current="page"' : ''; ?>>
								<?php echo esc_html( $item_title ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
