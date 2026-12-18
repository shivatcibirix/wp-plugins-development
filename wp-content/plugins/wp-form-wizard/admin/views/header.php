<?php
/**
 * Shared top navigation bar for all plugin screens.
 *
 * Usually it shows All Forms / Entries / Settings.
 * On a form's own screens it shows that form's tabs instead (like Fluent Forms):
 *   wpfw_admin_view( 'header', array( 'form_id' => 5, 'form_tab' => 'editor' ) );
 * Tabs come from wpfw_form_tabs() in admin/admin.php.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$wpfw_current = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$wpfw_form_id = ! empty( $args['form_id'] ) ? absint( $args['form_id'] ) : 0;
$wpfw_tab     = ! empty( $args['form_tab'] ) ? $args['form_tab'] : '';
?>
<div class="wpfw-header">
	<a class="wpfw-header-brand" href="<?php echo esc_url( admin_url( 'admin.php?page=wpfw-forms' ) ); ?>" title="<?php esc_attr_e( 'All Forms', 'wp-form-wizard' ); ?>">
		<span class="dashicons dashicons-feedback" aria-hidden="true"></span>
		<?php esc_html_e( 'WP Form Wizard', 'wp-form-wizard' ); ?>
	</a>
	<nav class="wpfw-header-nav" aria-label="<?php echo $wpfw_form_id ? esc_attr__( 'Form menu', 'wp-form-wizard' ) : esc_attr__( 'WP Form Wizard menu', 'wp-form-wizard' ); ?>">
		<?php if ( $wpfw_form_id ) : ?>
			<?php foreach ( wpfw_form_tabs( $wpfw_form_id ) as $wpfw_key => $wpfw_item ) : ?>
				<a href="<?php echo esc_url( $wpfw_item['url'] ); ?>" class="<?php echo $wpfw_key === $wpfw_tab ? 'is-active' : ''; ?>"<?php echo $wpfw_key === $wpfw_tab ? ' aria-current="page"' : ''; ?>>
					<?php echo esc_html( $wpfw_item['label'] ); ?>
				</a>
			<?php endforeach; ?>
		<?php else : ?>
			<?php foreach ( wpfw_admin_pages() as $wpfw_slug => $wpfw_label ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $wpfw_slug ) ); ?>" class="<?php echo $wpfw_slug === $wpfw_current ? 'is-active' : ''; ?>"<?php echo $wpfw_slug === $wpfw_current ? ' aria-current="page"' : ''; ?>>
					<?php echo esc_html( $wpfw_label ); ?>
				</a>
			<?php endforeach; ?>
		<?php endif; ?>
	</nav>
</div>
