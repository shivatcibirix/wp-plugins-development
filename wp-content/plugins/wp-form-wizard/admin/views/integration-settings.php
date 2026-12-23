<?php
/**
 * Screen: one integration's settings (Form Wizard > Integrations > a card's "Settings" link,
 * ?page=wpfw-integrations&integration={slug}). Prints the page frame (top bar, back link, title); the content
 * comes from the integration's 'settings' callback, e.g. wpfw_render_webhooks_screen() (admin/webhooks.php).
 *
 * Data from wpfw_render_integrations_page() in admin/integrations.php:
 *   $args['slug']         Integration slug.
 *   $args['integration']  Its definition (includes/integrations.php).
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$integration = $args['integration'];

wpfw_admin_view( 'header' );
?>
<div class="wrap wpfw-wrap">
	<a class="wpfw-back" href="<?php echo esc_url( wpfw_integrations_url() ); ?>">
		<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
		<?php esc_html_e( 'All integrations', 'wp-form-wizard' ); ?>
	</a>
	<div class="wpfw-page-head">
		<div class="wpfw-integration-head">
			<span class="wpfw-integration-icon dashicons <?php echo esc_attr( $integration['icon'] ); ?>" aria-hidden="true"></span>
			<div>
				<h1 class="wpfw-page-title"><?php echo esc_html( $integration['title'] ); ?></h1>
				<p class="wpfw-page-subtitle"><?php echo esc_html( $integration['description'] ); ?></p>
			</div>
		</div>
	</div>
	<hr class="wp-header-end">

	<?php call_user_func( $integration['settings'], $integration ); ?>
</div>
