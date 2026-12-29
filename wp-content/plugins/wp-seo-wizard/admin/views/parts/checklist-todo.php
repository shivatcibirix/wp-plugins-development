<?php
/**
 * SEO Checklist > Whole Website: to-do list of tasks the plugin cannot check (ticked by the user).
 * List: includes/checks-manual.php. Saved by wpsw_handle_save_todo() (admin/checklist.php).
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

$wpsw_todo_items = wpsw_manual_checks();
$wpsw_todo_done  = wpsw_get_manual_done();
$wpsw_todo_count = count( array_intersect( wp_list_pluck( $wpsw_todo_items, 'id' ), $wpsw_todo_done ) );
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpsw-todo" id="wpsw-todo">
	<input type="hidden" name="action" value="wpsw_save_todo">
	<?php wp_nonce_field( 'wpsw_save_todo' ); ?>

	<div class="wpsw-todo-head">
		<h2><?php esc_html_e( 'Your SEO to-do list', 'wp-seo-wizard' ); ?></h2>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: tasks done, 2: all tasks. */
					__( 'Things the plugin cannot check for you. Tick them when done: %1$d of %2$d done.', 'wp-seo-wizard' ),
					$wpsw_todo_count,
					count( $wpsw_todo_items )
				)
			);
			?>
		</p>
	</div>

	<div class="wpsw-groups">
		<?php foreach ( wpsw_manual_check_categories() as $wpsw_cat_id => $wpsw_cat ) : ?>
			<?php
			$wpsw_cat_items = wp_list_filter( $wpsw_todo_items, array( 'category' => $wpsw_cat_id ) );
			if ( ! $wpsw_cat_items ) {
				continue;
			}
			?>
			<section class="wpsw-group">
				<header class="wpsw-group-head">
					<span class="dashicons <?php echo esc_attr( $wpsw_cat['icon'] ); ?>" aria-hidden="true"></span>
					<div>
						<h3><?php echo esc_html( $wpsw_cat['label'] ); ?></h3>
						<p><?php echo esc_html( $wpsw_cat['description'] ); ?></p>
					</div>
				</header>
				<ul class="wpsw-results">
					<?php foreach ( $wpsw_cat_items as $wpsw_item ) : ?>
						<?php $wpsw_is_done = in_array( $wpsw_item['id'], $wpsw_todo_done, true ); ?>
						<li class="wpsw-result wpsw-todo-item<?php echo $wpsw_is_done ? ' is-done' : ''; ?>">
							<input type="checkbox" name="wpsw_done[]" value="<?php echo esc_attr( $wpsw_item['id'] ); ?>"
								id="wpsw-done-<?php echo esc_attr( $wpsw_item['id'] ); ?>" <?php checked( $wpsw_is_done ); ?>>
							<div class="wpsw-result-body">
								<label for="wpsw-done-<?php echo esc_attr( $wpsw_item['id'] ); ?>"><strong><?php echo esc_html( $wpsw_item['label'] ); ?></strong></label>
								<span class="wpsw-result-message"><?php echo esc_html( $wpsw_item['help'] ); ?></span>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endforeach; ?>
	</div>

	<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save to-do list', 'wp-seo-wizard' ); ?></button></p>
</form>
