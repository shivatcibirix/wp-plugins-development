<?php
/**
 * Spam protection for front-end forms.
 *
 * Honeypot (Global Settings > Security Settings > Honeypot Field, on by default):
 *   - wpfw_render_honeypot() prints an extra text field into every form (on the wpfw_before_fields action,
 *     so it also works with a theme's own form template). It is moved off-screen with CSS (public.css),
 *     so visitors never see or fill it in. Simple spam bots fill in every field they find.
 *   - wpfw_ajax_submit() (includes/ajax.php) calls wpfw_honeypot_check() before validation.
 *     If the field is not empty, the submission is rejected: nothing is validated, uploaded or saved.
 *
 * Later: reCAPTCHA and Turnstile checks belong in this file too.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a form gets the honeypot field.
 *
 * Turn it off for one form:
 *   add_filter( 'wpfw_honeypot_enabled', function ( $enabled, $form ) { return 5 === (int) $form->id ? false : $enabled; }, 10, 2 );
 *
 * @param object $form Form row.
 * @return bool
 */
function wpfw_honeypot_enabled( $form ) {
	return (bool) apply_filters( 'wpfw_honeypot_enabled', (bool) wpfw_get_setting( 'honeypot_enabled' ), $form );
}

/**
 * Name of the honeypot input. Kept outside the wpfw[...] array, so it is never validated or saved as a field.
 * The name is deliberately not "email", "website", "url" etc., so browsers don't autofill it for real visitors.
 *
 * @param int $form_id Form ID.
 * @return string
 */
function wpfw_honeypot_field_name( $form_id ) {
	return 'wpfw_hp_' . absint( $form_id );
}

/**
 * Print the honeypot field (on the wpfw_before_fields action of the form template).
 *
 * Hidden from people by moving it off-screen (.wpfw-hp in public.css), not with display:none, which some bots skip.
 * aria-hidden + tabindex="-1" keep it away from screen readers and the keyboard; the label tells anyone
 * who still reaches it to leave it empty.
 *
 * @param object $form Form row.
 */
function wpfw_render_honeypot( $form ) {
	if ( ! wpfw_honeypot_enabled( $form ) ) {
		return;
	}

	$name = wpfw_honeypot_field_name( $form->id );
	$id   = 'wpfw-hp-' . absint( $form->id );
	?>
	<div class="wpfw-hp" aria-hidden="true">
		<label for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Leave this field empty', 'wp-form-wizard' ); ?></label>
		<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="" tabindex="-1" autocomplete="off">
	</div>
	<?php
}
add_action( 'wpfw_before_fields', 'wpfw_render_honeypot' );

/**
 * Check the honeypot of a submission.
 *
 * @param object $form Form row.
 * @return bool True when the submission looks fine (or the honeypot is off), false when the field was filled in.
 */
function wpfw_honeypot_check( $form ) {
	if ( ! wpfw_honeypot_enabled( $form ) ) {
		return true;
	}

	$name = wpfw_honeypot_field_name( $form->id );
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is checked in wpfw_ajax_submit() before this runs.
	$value = isset( $_POST[ $name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) : '';

	return '' === $value;
}
