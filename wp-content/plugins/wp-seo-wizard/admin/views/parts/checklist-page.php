<?php
/**
 * SEO Checklist > Individual Page: pick a published post/page, run the page checks (includes/checks-page.php).
 * Also opened from the "SEO Check" link in the Posts/Pages lists.
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

$wpsw_valid   = wpsw_check_request_ok();
$wpsw_post_id = $wpsw_valid ? absint( wpsw_check_request_value( 'post_id' ) ) : 0;
$wpsw_post    = $wpsw_post_id ? get_post( $wpsw_post_id ) : null;
$wpsw_choices = wpsw_checkable_posts( $wpsw_post_id );
?>
<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="wpsw-check-form">
	<input type="hidden" name="page" value="<?php echo esc_attr( wpsw_page_slug( 'checklist' ) ); ?>">
	<input type="hidden" name="section" value="page">
	<?php wp_nonce_field( 'wpsw_check', '_wpsw_nonce', false ); ?>

	<label for="wpsw-post-id" class="wpsw-field-label"><?php esc_html_e( 'Page or post to check', 'wp-seo-wizard' ); ?></label>
	<div class="wpsw-field-row">
		<select name="post_id" id="wpsw-post-id" class="wpsw-wide-field">
			<option value=""><?php esc_html_e( '— Select —', 'wp-seo-wizard' ); ?></option>
			<?php foreach ( $wpsw_choices as $wpsw_type_label => $wpsw_list ) : ?>
				<optgroup label="<?php echo esc_attr( $wpsw_type_label ); ?>">
					<?php foreach ( $wpsw_list as $wpsw_id => $wpsw_title ) : ?>
						<option value="<?php echo (int) $wpsw_id; ?>" <?php selected( $wpsw_post_id, $wpsw_id ); ?>><?php echo esc_html( $wpsw_title ); ?></option>
					<?php endforeach; ?>
				</optgroup>
			<?php endforeach; ?>
		</select>
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Check page', 'wp-seo-wizard' ); ?></button>
	</div>
	<p class="description"><?php esc_html_e( 'Published content only. Tip: the Posts and Pages lists have an "SEO Check" link under each title.', 'wp-seo-wizard' ); ?></p>
</form>

<?php
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides whether to show the "expired" message.
if ( ! $wpsw_valid && isset( $_GET['post_id'] ) ) :
	?>
	<div class="notice notice-error inline"><p><?php esc_html_e( 'This link has expired. Choose the page and click "Check page" again.', 'wp-seo-wizard' ); ?></p></div>
	<?php
elseif ( $wpsw_post_id && ( ! $wpsw_post || 'publish' !== $wpsw_post->post_status || ! array_key_exists( $wpsw_post->post_type, wpsw_checkable_post_types() ) ) ) :
	?>
	<div class="notice notice-error inline"><p><?php esc_html_e( 'Only published, public content can be checked.', 'wp-seo-wizard' ); ?></p></div>
	<?php
elseif ( $wpsw_post ) :
	$wpsw_run    = wpsw_run_page_checks( $wpsw_post );
	$wpsw_groups = $wpsw_run['groups'];
	?>
	<div class="wpsw-checked-target">
		<strong><?php echo esc_html( get_the_title( $wpsw_post ) ); ?></strong>
		<a href="<?php echo esc_url( $wpsw_run['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $wpsw_run['url'] ); ?></a>
		<span class="wpsw-target-links">
			<?php if ( current_user_can( 'edit_post', $wpsw_post->ID ) ) : ?>
				<a href="<?php echo esc_url( get_edit_post_link( $wpsw_post->ID ) ); ?>"><?php esc_html_e( 'Edit', 'wp-seo-wizard' ); ?></a> |
			<?php endif; ?>
			<a href="<?php echo esc_url( wp_nonce_url( wpsw_screen_url( 'checklist', array( 'section' => 'meta', 'url' => rawurlencode( $wpsw_run['url'] ) ) ), 'wpsw_check', '_wpsw_nonce' ) ); ?>"><?php esc_html_e( 'All meta data', 'wp-seo-wizard' ); ?></a> |
			<a href="<?php echo esc_url( wp_nonce_url( wpsw_screen_url( 'checklist', array( 'section' => 'headers', 'url' => rawurlencode( $wpsw_run['url'] ) ) ), 'wpsw_check', '_wpsw_nonce' ) ); ?>"><?php esc_html_e( 'HTTP headers', 'wp-seo-wizard' ); ?></a>
		</span>
	</div>
	<?php
	include __DIR__ . '/checklist-results.php';
endif;
