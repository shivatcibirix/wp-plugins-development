<?php
/**
 * SVG & Icons tab, "Icon sets" section: create, rename and delete sets. Handlers: admin/icons.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_sets = wpmt_icons_sets();
?>
<p class="wpmt-intro">
	<?php esc_html_e( 'Group your icons, for example "Arrows", "Social" or "Payment". Each set has its own folder.', 'wp-media-toolkit' ); ?>
</p>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpmt-add-size">
	<input type="hidden" name="action" value="wpmt_icons_set_add">
	<?php wp_nonce_field( 'wpmt_icons_set_add' ); ?>
	<div class="wpmt-field">
		<label for="wpmt-new-set"><?php esc_html_e( 'New set', 'wp-media-toolkit' ); ?></label>
		<input type="text" name="name" id="wpmt-new-set" class="regular-text" maxlength="100" required>
	</div>
	<button type="submit" class="button button-primary"><?php esc_html_e( 'Create set', 'wp-media-toolkit' ); ?></button>
</form>

<?php if ( ! $wpmt_sets ) : ?>
	<p><?php esc_html_e( 'No icon sets yet.', 'wp-media-toolkit' ); ?></p>
<?php else : ?>
	<table class="widefat wpmt-table">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Name', 'wp-media-toolkit' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Folder', 'wp-media-toolkit' ); ?></th>
				<th scope="col" class="wpmt-col-num"><?php esc_html_e( 'Icons', 'wp-media-toolkit' ); ?></th>
				<th scope="col" class="wpmt-col-actions"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'wp-media-toolkit' ); ?></span></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $wpmt_sets as $wpmt_set ) : ?>
				<tr>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpmt-inline-form">
							<input type="hidden" name="action" value="wpmt_icons_set_rename">
							<input type="hidden" name="set_id" value="<?php echo esc_attr( $wpmt_set->term_id ); ?>">
							<?php wp_nonce_field( 'wpmt_icons_set_rename' ); ?>
							<label class="screen-reader-text" for="wpmt-set-<?php echo esc_attr( $wpmt_set->term_id ); ?>"><?php esc_html_e( 'Set name', 'wp-media-toolkit' ); ?></label>
							<input type="text" name="name" id="wpmt-set-<?php echo esc_attr( $wpmt_set->term_id ); ?>" value="<?php echo esc_attr( $wpmt_set->name ); ?>" maxlength="100" required>
							<button type="submit" class="button"><?php esc_html_e( 'Rename', 'wp-media-toolkit' ); ?></button>
						</form>
					</td>
					<td><code>uploads/wpmt-icons/<?php echo esc_html( $wpmt_set->slug ); ?>/</code></td>
					<td class="wpmt-col-num">
						<a href="<?php echo esc_url( add_query_arg( 'icon_set', $wpmt_set->term_id, wpmt_tab_url( 'icons', 'library' ) ) ); ?>"><?php echo esc_html( number_format_i18n( $wpmt_set->count ) ); ?></a>
					</td>
					<td class="wpmt-col-actions">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="wpmt_icons_set_delete">
							<input type="hidden" name="set_id" value="<?php echo esc_attr( $wpmt_set->term_id ); ?>">
							<?php wp_nonce_field( 'wpmt_icons_set_delete' ); ?>
							<?php /* translators: 1: set name, 2: number of icons. */ ?>
							<button type="submit" class="button-link wpmt-delete" data-confirm="<?php echo esc_attr( sprintf( __( 'Delete the set "%1$s" and its %2$s icons? Their files are deleted too. This cannot be undone.', 'wp-media-toolkit' ), $wpmt_set->name, number_format_i18n( $wpmt_set->count ) ) ); ?>"><?php esc_html_e( 'Delete', 'wp-media-toolkit' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p class="description"><?php esc_html_e( 'Renaming a set changes only its name: the folder keeps its first name, so icons already used on your site keep working.', 'wp-media-toolkit' ); ?></p>
<?php endif; ?>
