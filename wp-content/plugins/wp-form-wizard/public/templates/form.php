<?php
/**
 * Frontend form template.
 *
 * Override in your theme: /your-theme/wp-form-wizard/form.php
 *
 * Available: $args['form'] (row object), $args['fields'] (array), $args['settings'] (array).
 * $settings['submit_class']: extra CSS classes for the submit button (sanitize them, see below).
 *
 * The optional heading and text above the form come from the editor's "Form Header" section
 * ($settings['form_heading'], $settings['form_content']: plain text, line breaks kept).
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$form     = $args['form'];
$fields   = $args['fields'];
$settings = $args['settings'];
$heading  = isset( $settings['form_heading'] ) ? (string) $settings['form_heading'] : '';
$content  = isset( $settings['form_content'] ) ? (string) $settings['form_content'] : '';
?>
<div class="wpfw-form-wrap" id="wpfw-form-<?php echo absint( $form->id ); ?>">
	<?php if ( '' !== $heading || '' !== $content ) : ?>
		<div class="wpfw-form-header">
			<?php if ( '' !== $heading ) : ?>
				<h2 class="wpfw-form-heading"><?php echo esc_html( $heading ); ?></h2>
			<?php endif; ?>
			<?php if ( '' !== $content ) : ?>
				<div class="wpfw-form-content"><?php echo wpautop( esc_html( $content ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped first; wpautop() only adds <p> / <br>. ?></div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<form class="wpfw-form" method="post" enctype="multipart/form-data" novalidate data-form-id="<?php echo absint( $form->id ); ?>">
		<input type="hidden" name="action" value="wpfw_submit">
		<input type="hidden" name="form_id" value="<?php echo absint( $form->id ); ?>">
		<?php wp_nonce_field( 'wpfw_submit', '_wpfw_nonce', false ); ?>

		<?php do_action( 'wpfw_before_fields', $form ); ?>

		<?php
		// $fields is the form structure: input fields and containers (with columns of fields).
		foreach ( $fields as $element ) {
			wpfw_render_element( $element, $form->id );
		}
		?>

		<?php do_action( 'wpfw_after_fields', $form ); ?>

		<div class="wpfw-form-message" role="status" aria-live="polite"></div>

		<div class="wpfw-actions">
			<?php
			// Extra classes from the Submit Button popup ("submit_class"), made safe one by one.
			$submit_classes = array( 'wpfw-submit' );
			if ( ! empty( $settings['submit_class'] ) ) {
				$submit_classes = array_merge( $submit_classes, array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $settings['submit_class'] ) ) ) );
			}
			?>
			<button type="submit" class="<?php echo esc_attr( implode( ' ', array_unique( $submit_classes ) ) ); ?>"><?php echo esc_html( $settings['submit_text'] ); ?></button>
		</div>
	</form>
</div>
