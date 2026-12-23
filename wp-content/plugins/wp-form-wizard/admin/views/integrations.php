<?php
/**
 * Screen: Integrations (Form Wizard > Integrations). A grid of cards, one per integration.
 *
 * Data from wpfw_render_integrations_page() in admin/integrations.php:
 *   $args['cards']       slug => definition (includes/integrations.php) + slug, enabled (bool), status,
 *                        settings_url ('' when the integration has no settings screen).
 *   $args['categories']  category key => label.
 *   $args['statuses']    status => label (off | needs_setup | active).
 *   $args['notice']      array( 'type', 'message' ) or null.
 *
 * Each card's switch is a submit button in its own small POST form (role="switch"), so switching works
 * without JavaScript and reloads the page.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$cards      = $args['cards'];
$categories = $args['categories'];
$statuses   = $args['statuses'];

wpfw_admin_view( 'header' );
?>
<div class="wrap wpfw-wrap">
	<div class="wpfw-page-head">
		<div>
			<h1 class="wpfw-page-title"><?php esc_html_e( 'Integrations', 'wp-form-wizard' ); ?></h1>
			<p class="wpfw-page-subtitle"><?php esc_html_e( 'Send your entries to CRMs and other services. Switch an integration on here, then choose in each form what to send.', 'wp-form-wizard' ); ?></p>
		</div>
	</div>
	<hr class="wp-header-end">

	<?php if ( ! empty( $args['notice'] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $args['notice']['type'] ); ?> is-dismissible"><p><?php echo esc_html( $args['notice']['message'] ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! $cards ) : ?>
		<div class="wpfw-card wpfw-empty">
			<span class="dashicons dashicons-admin-plugins" aria-hidden="true"></span>
			<h2><?php esc_html_e( 'No integrations available', 'wp-form-wizard' ); ?></h2>
		</div>
	<?php else : ?>
		<div class="wpfw-integrations-grid">
			<?php
			foreach ( $cards as $wpfw_slug => $wpfw_card ) :
				$wpfw_category = isset( $categories[ $wpfw_card['category'] ] ) ? $categories[ $wpfw_card['category'] ] : $categories['other'];
				$wpfw_status   = $wpfw_card['status'];
				$wpfw_title_id = 'wpfw-integration-' . $wpfw_slug . '-title';
				?>
				<section class="wpfw-card wpfw-integration-card<?php echo $wpfw_card['enabled'] ? ' is-enabled' : ''; ?>" aria-labelledby="<?php echo esc_attr( $wpfw_title_id ); ?>">
					<div class="wpfw-integration-head">
						<span class="wpfw-integration-icon dashicons <?php echo esc_attr( $wpfw_card['icon'] ); ?>" aria-hidden="true"></span>
						<div>
							<h2 class="wpfw-integration-title" id="<?php echo esc_attr( $wpfw_title_id ); ?>"><?php echo esc_html( $wpfw_card['title'] ); ?></h2>
							<span class="wpfw-integration-category"><?php echo esc_html( $wpfw_category ); ?></span>
						</div>
					</div>

					<p class="wpfw-integration-desc"><?php echo esc_html( $wpfw_card['description'] ); ?></p>

					<p class="wpfw-integration-auth wpfw-muted">
						<span class="dashicons dashicons-admin-network" aria-hidden="true"></span>
						<?php echo esc_html( wpfw_integration_auth_label( $wpfw_card['auth'] ) ); ?>
					</p>

					<div class="wpfw-integration-foot">
						<span class="wpfw-status wpfw-integration-status-<?php echo esc_attr( $wpfw_status ); ?>"><?php echo esc_html( $statuses[ $wpfw_status ] ); ?></span>

						<?php if ( '' !== $wpfw_card['settings_url'] ) : ?>
							<a class="wpfw-integration-settings" href="<?php echo esc_url( $wpfw_card['settings_url'] ); ?>">
								<span class="dashicons dashicons-admin-generic" aria-hidden="true"></span>
								<?php esc_html_e( 'Settings', 'wp-form-wizard' ); ?>
								<span class="screen-reader-text">
									<?php
									/* translators: %s: integration name */
									echo esc_html( sprintf( __( 'of %s', 'wp-form-wizard' ), $wpfw_card['title'] ) );
									?>
								</span>
							</a>
						<?php endif; ?>

						<form method="post" action="<?php echo esc_url( wpfw_integrations_url() ); ?>" novalidate>
							<?php wp_nonce_field( 'wpfw_toggle_integration_' . $wpfw_slug ); ?>
							<input type="hidden" name="wpfw_toggle_integration" value="1">
							<input type="hidden" name="integration" value="<?php echo esc_attr( $wpfw_slug ); ?>">
							<input type="hidden" name="enabled" value="<?php echo $wpfw_card['enabled'] ? '0' : '1'; ?>">
							<button type="submit" class="wpfw-switch wpfw-switch-button" role="switch"
								aria-checked="<?php echo $wpfw_card['enabled'] ? 'true' : 'false'; ?>"
								aria-label="<?php echo esc_attr( $wpfw_card['title'] ); ?>">
								<span class="wpfw-switch-slider" aria-hidden="true"></span>
							</button>
						</form>
					</div>
				</section>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
