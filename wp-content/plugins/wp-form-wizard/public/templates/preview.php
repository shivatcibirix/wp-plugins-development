<?php
/**
 * Standalone form preview page (admins only): /?wpfw_preview={form_id}
 *
 * Override in your theme: /your-theme/wp-form-wizard/preview.php
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$form = $args['form'];
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( sprintf( /* translators: %s: form title */ __( 'Preview: %s', 'wp-form-wizard' ), $form->title ) ); ?></title>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'wpfw-preview-page' ); ?>>
	<div class="wpfw-preview">
		<div class="wpfw-preview-head">
			<span class="wpfw-preview-tag"><?php esc_html_e( 'Preview', 'wp-form-wizard' ); ?></span>
			<h1><?php echo esc_html( $form->title ); ?></h1>
		</div>

		<?php if ( 'published' !== $form->status ) : ?>
			<p class="wpfw-preview-note">
				<?php esc_html_e( 'This form is a draft. It is hidden on your site; only administrators can see and submit it here.', 'wp-form-wizard' ); ?>
			</p>
		<?php endif; ?>

		<div class="wpfw-preview-card">
			<?php echo wpfw_render_form( $form ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template. ?>
		</div>
	</div>
	<?php wp_footer(); ?>
</body>
</html>
