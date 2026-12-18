<?php
/**
 * Server-side validation and sanitization.
 *
 * There is NO client-side validation. Every rule is checked here on submit.
 *
 * Built-in rules (set in a field's "rules"):
 *   required, email, url, numeric, phone, min, max, min_length, max_length, regex (pattern without delimiters),
 *   in (value must be one of wpfw_field_choice_labels(): options, "accepted", star numbers, 0-10),
 *   color (hex colour such as #1e90ff), range (Range Slider: between its min and max, on a step).
 * Field types can also force rules (e.g. email fields always use "email", phone fields "phone"),
 * see wpfw_field_types(). The phone check is skipped when the field has its own Regex.
 *
 * Error messages, strongest first:
 *   1. messages.{rule} of the field (e.g. messages.required: "Required Error Message"),
 *   2. the field's "Validation Message" (messages.default),
 *   3. Global Settings > General Settings > Validation Messages (setting "message_{rule}", wpfw_validation_message()),
 *   4. the plugin's standard text (when that setting is empty).
 *
 * Add a custom rule from a theme or another plugin (then set it in a field's "rules", e.g. 'pincode' => true):
 *
 *   add_filter( 'wpfw_validate_rule_pincode', function ( $error, $param, $value, $field ) {
 *       if ( ! preg_match( '/^[1-9][0-9]{5}$/', $value ) ) {
 *           $error = __( 'Please enter a valid 6-digit PIN code.', 'your-text-domain' );
 *       }
 *       return $error;
 *   }, 10, 4 );
 *
 * Change what counts as a valid phone number: filter 'wpfw_is_valid_phone' (see wpfw_is_valid_phone()).
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Validate submitted data against the form fields.
 *
 * @param array $fields Form fields (decoded JSON).
 * @param array $data   Submitted values keyed by field name (already unslashed).
 * @param array $files  Uploaded files keyed by field name (see wpfw_get_submitted_files()).
 * @return array Errors keyed by field name. Empty array = valid.
 */
function wpfw_validate_submission( $fields, $data, $files = array() ) {
	$errors = array();
	$fields = wpfw_get_input_fields( $fields ); // Flatten containers, skip Custom HTML.

	foreach ( $fields as $field ) {
		if ( empty( $field['name'] ) ) {
			continue;
		}

		$name = $field['name'];
		$type = isset( $field['type'] ) ? $field['type'] : 'text';

		// File Upload fields are checked against $_FILES, not $_POST.
		if ( 'file' === $type ) {
			$error = wpfw_validate_file_field( $field, isset( $files[ $name ] ) ? $files[ $name ] : array() );
			if ( '' !== $error ) {
				$errors[ $name ] = ! empty( $field['messages']['default'] ) ? $field['messages']['default'] : $error;
			}
			continue;
		}

		$value = isset( $data[ $name ] ) ? $data[ $name ] : '';

		// Only checkbox-like fields may send a list of values.
		if ( is_array( $value ) && ! wpfw_is_multiple_type( $type ) ) {
			/* translators: %s: field label */
			$errors[ $name ] = sprintf( __( '%s has an invalid value.', 'wp-form-wizard' ), ! empty( $field['label'] ) ? $field['label'] : $name );
			continue;
		}

		$rules = ( isset( $field['rules'] ) && is_array( $field['rules'] ) ) ? $field['rules'] : array();

		// Order: "required" first, then rules of the field type (e.g. email), then the field's own rules.
		$ordered = isset( $rules['required'] ) ? array( 'required' => $rules['required'] ) : array();
		$rules   = $ordered + wpfw_get_field_type_rules( $type ) + $rules;

		foreach ( $rules as $rule => $param ) {
			if ( false === $param || null === $param || '' === $param ) {
				continue; // Rule disabled.
			}

			// A field's own Regex replaces the built-in phone check (e.g. for one country's format).
			if ( 'phone' === $rule && isset( $rules['regex'] ) && '' !== (string) $rules['regex'] ) {
				continue;
			}

			$error = wpfw_validate_rule( $rule, $param, $value, $field );
			if ( '' !== $error ) {
				$errors[ $name ] = $error; // One error per field.
				break;
			}
		}
	}

	return $errors;
}

/**
 * Validate one rule.
 *
 * @param string $rule  Rule name.
 * @param mixed  $param Rule parameter (true, a number, etc).
 * @param mixed  $value Submitted value.
 * @param array  $field Field definition.
 * @return string Error message, or empty string if valid.
 */
function wpfw_validate_rule( $rule, $param, $value, $field ) {
	$label    = ! empty( $field['label'] ) ? $field['label'] : $field['name'];
	$is_empty = is_array( $value )
		? 0 === count( array_filter( $value, 'wpfw_is_filled' ) )
		: ! wpfw_is_filled( $value );

	// Optional + empty field: skip all rules except "required".
	if ( 'required' !== $rule && $is_empty ) {
		return '';
	}

	// Arrays are only valid for "required" and "in" (checkbox / multi-select).
	if ( is_array( $value ) && ! in_array( $rule, array( 'required', 'in' ), true ) ) {
		/* translators: %s: field label */
		return sprintf( __( '%s has an invalid value.', 'wp-form-wizard' ), $label );
	}

	$error = '';

	// Placeholders for the messages in Global Settings > Validation Messages.
	$replace = array(
		'label' => $label,
		'limit' => is_scalar( $param ) ? $param : '',
	);

	switch ( $rule ) {
		case 'required':
			if ( $is_empty ) {
				$error = wpfw_validation_message( 'required', $replace );
			}
			break;

		case 'email':
			if ( ! is_email( $value ) ) {
				$error = wpfw_validation_message( 'email', $replace );
			}
			break;

		case 'url':
			if ( ! filter_var( $value, FILTER_VALIDATE_URL ) ) {
				$error = wpfw_validation_message( 'url', $replace );
			}
			break;

		case 'numeric':
			if ( ! is_numeric( $value ) ) {
				$error = wpfw_validation_message( 'numeric', $replace );
			}
			break;

		case 'phone':
			if ( ! wpfw_is_valid_phone( $value, $field ) ) {
				$error = wpfw_validation_message( 'phone', $replace );
			}
			break;

		case 'min_length':
			if ( mb_strlen( (string) $value ) < (int) $param ) {
				$error = wpfw_validation_message( 'min_length', $replace );
			}
			break;

		case 'max_length':
			if ( mb_strlen( (string) $value ) > (int) $param ) {
				$error = wpfw_validation_message( 'max_length', $replace );
			}
			break;

		case 'min':
			if ( ! is_numeric( $value ) || $value + 0 < $param + 0 ) {
				$error = wpfw_validation_message( 'min', $replace );
			}
			break;

		case 'max':
			if ( ! is_numeric( $value ) || $value + 0 > $param + 0 ) {
				$error = wpfw_validation_message( 'max', $replace );
			}
			break;

		case 'range':
			// Range Slider: on the slider's scale (the browser's min / max / step are not trusted).
			if ( ! wpfw_is_valid_range_value( $value, $field ) ) {
				$range = wpfw_range_settings( $field );
				$error = wpfw_validation_message(
					'range',
					array_merge(
						$replace,
						array(
							'min' => wpfw_number_string( $range['min'] ),
							'max' => wpfw_number_string( $range['max'] ),
						)
					)
				);
			}
			break;

		case 'color':
			if ( ! wpfw_is_hex_color( $value ) ) {
				$error = wpfw_validation_message( 'color', $replace );
			}
			break;

		case 'regex':
			// Pattern was checked when the form was saved; a broken one still fails safely (no match).
			if ( 1 !== @preg_match( wpfw_regex_pattern( (string) $param ), (string) $value ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				$error = wpfw_validation_message( 'regex', $replace );
			}
			break;

		case 'in':
			// Options of a Dropdown / Radio / Checkboxes; "accepted" for Terms / GDPR; 1..N for Ratings; 0..10 for NPS.
			$allowed = array_map( 'strval', array_keys( wpfw_field_choice_labels( $field ) ) );
			foreach ( (array) $value as $single ) {
				if ( ! in_array( (string) $single, $allowed, true ) ) {
					$error = wpfw_validation_message( 'in', $replace );
					break;
				}
			}
			break;

		default:
			// Custom rules: add_filter( 'wpfw_validate_rule_{rule}', ... ).
			$error = (string) apply_filters( "wpfw_validate_rule_{$rule}", '', $param, $value, $field );
			break;
	}

	// Custom messages: one for this rule (messages.required...), else the field's Validation Message.
	if ( '' !== $error ) {
		if ( ! empty( $field['messages'][ $rule ] ) ) {
			$error = $field['messages'][ $rule ];
		} elseif ( ! empty( $field['messages']['default'] ) ) {
			$error = $field['messages']['default'];
		}
	}

	return $error;
}

/**
 * Default error message of a rule, from Global Settings > General Settings > Validation Messages
 * (setting "message_{rule}"). An empty setting falls back to the plugin's standard text.
 *
 * Placeholders in the message are replaced with $replace, e.g. array( 'label' => 'Name', 'limit' => 5 )
 * turns {label} into "Name" and {limit} into "5".
 *
 * A field's own messages (Validation Message in the form editor) still win; see wpfw_validate_rule().
 *
 * @param string $rule    Rule name: required, email, url, numeric, phone, min, max, min_length, max_length,
 *                        regex, in, color, range, file_count, file_size, file_type, or a custom rule.
 * @param array  $replace Placeholder => value.
 * @return string Message ('' when the rule has no message).
 */
function wpfw_validation_message( $rule, $replace = array() ) {
	$key     = 'message_' . $rule;
	$message = trim( (string) wpfw_get_setting( $key, '' ) );

	if ( '' === $message ) {
		$defaults = wpfw_default_global_settings();
		$message  = isset( $defaults[ $key ] ) ? (string) $defaults[ $key ] : '';
	}

	$pairs = array();
	foreach ( $replace as $placeholder => $value ) {
		$pairs[ '{' . $placeholder . '}' ] = (string) $value;
	}

	return (string) apply_filters( 'wpfw_validation_message', strtr( $message, $pairs ), $rule, $replace );
}

/**
 * Built-in phone number check (works for international numbers):
 *   - an optional "+" at the start,
 *   - then only digits, spaces, brackets, dashes and dots,
 *   - 7 to 15 digits in total (15 = the longest international number).
 *
 * Valid:   +91 98765 43210   (022) 2345-6789   9876543210   +1-202-555-0143
 * Invalid: abc123   98765   +91 98765 4321x   12345678901234567
 *
 * Stricter rules (e.g. only Indian mobile numbers): give the field a Regex, or use the filter:
 *   add_filter( 'wpfw_is_valid_phone', function ( $valid, $value, $field ) {
 *       return $valid && preg_match( '/^(\+91[ -]?)?[6-9][0-9]{9}$/', $value );
 *   }, 10, 3 );
 *
 * @param string $value Submitted value.
 * @param array  $field Field definition.
 * @return bool
 */
function wpfw_is_valid_phone( $value, $field = array() ) {
	$value  = trim( (string) $value );
	$digits = preg_replace( '/\D/', '', $value );
	$valid  = 1 === preg_match( '/^\+?[0-9 ().-]+$/', $value )
		&& strlen( $digits ) >= 7
		&& strlen( $digits ) <= 15;

	return (bool) apply_filters( 'wpfw_is_valid_phone', $valid, $value, $field );
}

/**
 * Is this a hex colour: "#" and 3 or 6 hex digits (#1e90ff, #FFF)?
 *
 * @param string $value Value.
 * @return bool
 */
function wpfw_is_hex_color( $value ) {
	return is_string( $value ) && 1 === preg_match( '/^#(?:[0-9a-fA-F]{3}){1,2}$/', trim( $value ) );
}

/**
 * Whether a scalar value counts as "filled in".
 *
 * @param mixed $value Value.
 * @return bool
 */
function wpfw_is_filled( $value ) {
	return ! is_array( $value ) && '' !== trim( (string) $value );
}

/**
 * Sanitize submitted data. Only keys defined in the form are kept.
 *
 * @param array $fields Form fields.
 * @param array $data   Submitted values (already unslashed).
 * @return array
 */
function wpfw_sanitize_submission( $fields, $data ) {
	$clean  = array();
	$fields = wpfw_get_input_fields( $fields ); // Flatten containers.

	foreach ( $fields as $field ) {
		if ( empty( $field['name'] ) ) {
			continue;
		}

		$name = $field['name'];

		// File fields: filled with the stored file URLs by wpfw_handle_uploads(), never from $_POST.
		if ( 'file' === $field['type'] ) {
			$clean[ $name ] = array();
			continue;
		}

		$value          = isset( $data[ $name ] ) ? $data[ $name ] : '';
		$clean[ $name ] = wpfw_sanitize_value( $value, $field );
	}

	return apply_filters( 'wpfw_sanitized_data', $clean, $fields, $data );
}

/**
 * Sanitize a single value based on field type. Arrays are sanitized recursively.
 *
 * @param mixed $value Value.
 * @param array $field Field definition.
 * @return mixed
 */
function wpfw_sanitize_value( $value, $field ) {
	if ( is_array( $value ) ) {
		$sanitized = array();
		foreach ( $value as $key => $single ) {
			$sanitized[ sanitize_key( $key ) ] = wpfw_sanitize_value( $single, $field );
		}
		return $sanitized;
	}

	$type = isset( $field['type'] ) ? $field['type'] : 'text';

	switch ( $type ) {
		case 'email':
			$value = sanitize_email( $value );
			break;
		case 'url':
			$value = esc_url_raw( $value );
			break;
		case 'textarea':
			$value = sanitize_textarea_field( $value );
			break;
		case 'number':
		case 'rating':
		case 'nps':
		case 'range_slider':
			$value = is_numeric( $value ) ? (string) $value : '';
			break;
		case 'color':
			$value = wpfw_is_hex_color( $value ) ? strtolower( trim( $value ) ) : '';
			break;
		case 'terms':
		case 'gdpr':
			$value = 'accepted' === $value ? 'accepted' : '';
			break;
		case 'password':
			// Kept as typed (no tag stripping or trimming) so add-ons get the real password from the
			// 'wpfw_sanitized_data' filter. It is masked before saving: wpfw_mask_password_values().
			$value = (string) $value;
			break;
		default:
			$value = sanitize_text_field( $value );
			break;
	}

	return apply_filters( 'wpfw_sanitize_value', $value, $field );
}

/**
 * Replace the values of Password fields with a mask before the entry is saved.
 * Passwords are never stored, shown in the admin, emailed or exported: only "********" when one was typed.
 *
 * Need the real password (e.g. to create a user account)? Read it from the 'wpfw_sanitized_data'
 * filter, which runs before this, and never save it as plain text.
 *
 * @param array $fields Form fields.
 * @param array $clean  Sanitized values keyed by field name.
 * @return array
 */
function wpfw_mask_password_values( $fields, $clean ) {
	foreach ( wpfw_get_input_fields( $fields ) as $field ) {
		if ( isset( $field['type'], $field['name'] ) && 'password' === $field['type'] && isset( $clean[ $field['name'] ] ) ) {
			$clean[ $field['name'] ] = '' === (string) $clean[ $field['name'] ] ? '' : '********';
		}
	}
	return $clean;
}
