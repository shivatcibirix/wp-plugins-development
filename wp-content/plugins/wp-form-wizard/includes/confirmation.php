<?php
/**
 * Confirmation after a successful submission (Form Settings > Confirmation Settings, admin/form-settings.php).
 *
 * Types (setting "confirmation_type"), like Fluent Forms:
 *   message   Same Page: "Message to show" (visual editor, placeholder tags) in place of the form,
 *             then "after_submit": hide_form (only the message stays) | reset_form (empty form + message).
 *   page      To a Page: the permalink of "redirect_page" (a published page).
 *   redirect  To a Custom URL: "redirect_url".
 * Both redirects can add field data to the address ("redirect_query" + "redirect_query_string", tags URL-encoded)
 * and show "redirect_message" while the next page loads. A redirect whose page is gone falls back to the message.
 *
 * Tags are the email notification tags (includes/notifications.php) without {entry_url} and {admin_email},
 * which visitors must not see.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tags that can be used in confirmation messages and the redirect query string.
 *
 * @param object $form      Form row.
 * @param bool   $for_html  True: for a message (includes {all_fields}). False: for a URL (plain values only).
 * @return array tag => description
 */
function wpfw_confirmation_placeholders( $form, $for_html = true ) {
	$tags = wpfw_email_placeholders( $form );
	unset( $tags['{entry_url}'], $tags['{admin_email}'] );

	if ( ! $for_html ) {
		unset( $tags['{all_fields}'] );
	}

	return apply_filters( 'wpfw_confirmation_placeholders', $tags, $form, $for_html );
}

/**
 * Values of the confirmation tags for one submission.
 *
 * @param object $form     Form row.
 * @param int    $entry_id Entry ID.
 * @param array  $values   Saved values, keyed by field name (passwords already masked).
 * @param bool   $html     True: escaped HTML (message). False: plain text (query string).
 * @return array tag => value
 */
function wpfw_confirmation_tag_values( $form, $entry_id, $values, $html ) {
	$tags = wpfw_email_tag_values( $form, $entry_id, $values, $html );

	// Admin-only information is never shown to visitors.
	$tags['{entry_url}']   = '';
	$tags['{admin_email}'] = '';

	return apply_filters( 'wpfw_confirmation_tag_values', $tags, $form, $entry_id, $values, $html );
}

/**
 * A message from the visual editor as safe HTML: paragraphs added (the editor saves without <p>), then
 * the tags replaced with escaped values, then limited to safe post HTML.
 *
 * @param string $text Message as saved.
 * @param array  $tags Tag values (escaped HTML).
 * @return string
 */
function wpfw_confirmation_html( $text, $tags ) {
	$text = trim( (string) $text );
	if ( '' === $text ) {
		return '';
	}
	return wp_kses_post( wpfw_replace_email_tags( wpautop( $text ), $tags ) );
}

/**
 * Query args from a "Redirect Query String" such as "name={field:full_name}&email={field:email}".
 * Each value has its tags replaced and is URL-encoded; keys keep only safe characters.
 *
 * @param string $template Query string with tags.
 * @param array  $tags     Tag values (plain text).
 * @return array key => URL-encoded value
 */
function wpfw_confirmation_query_args( $template, $tags ) {
	$args = array();

	foreach ( explode( '&', (string) $template ) as $pair ) {
		if ( false === strpos( $pair, '=' ) ) {
			continue;
		}
		list( $key, $value ) = explode( '=', $pair, 2 );

		$key = preg_replace( '/[^A-Za-z0-9_.\-\[\]]/', '', trim( $key ) );
		if ( '' === $key ) {
			continue;
		}
		$args[ $key ] = rawurlencode( wpfw_replace_email_tags( trim( $value ), $tags ) );
	}

	return $args;
}

/**
 * What the browser gets after a successful submission (assets/js/public.js shows / does it).
 *
 * @param object $form     Form row.
 * @param int    $entry_id Entry ID.
 * @param array  $values   Saved values, keyed by field name.
 * @return array( message: safe HTML, redirect_url: '' or a URL, after_submit: hide_form | reset_form )
 */
function wpfw_confirmation_response( $form, $entry_id, $values ) {
	$settings = wpfw_get_form_settings( $form );
	$type     = $settings['confirmation_type'];
	$html     = wpfw_confirmation_tag_values( $form, $entry_id, $values, true );
	$url      = '';

	if ( 'page' === $type ) {
		$page_id = absint( $settings['redirect_page'] );
		$url     = ( $page_id && 'publish' === get_post_status( $page_id ) ) ? (string) get_permalink( $page_id ) : '';
	} elseif ( 'redirect' === $type ) {
		$url = (string) $settings['redirect_url'];
	}

	if ( '' !== $url ) {
		if ( ! empty( $settings['redirect_query'] ) && '' !== trim( (string) $settings['redirect_query_string'] ) ) {
			$plain = wpfw_confirmation_tag_values( $form, $entry_id, $values, false );
			$url   = add_query_arg( wpfw_confirmation_query_args( $settings['redirect_query_string'], $plain ), $url );
		}

		$response = array(
			'message'      => wpfw_confirmation_html( $settings['redirect_message'], $html ),
			'redirect_url' => esc_url_raw( $url ),
			'after_submit' => 'hide_form',
		);
	} else {
		// Same Page (also when the chosen page was deleted or unpublished).
		$response = array(
			'message'      => wpfw_confirmation_html( $settings['confirmation_message'], $html ),
			'redirect_url' => '',
			'after_submit' => 'reset_form' === $settings['after_submit'] ? 'reset_form' : 'hide_form',
		);
	}

	return apply_filters( 'wpfw_confirmation_response', $response, $form, $entry_id, $values );
}
