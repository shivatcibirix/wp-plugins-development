<?php
/**
 * Conditional logic: show a field only when other answers match (like Fluent Forms).
 *
 * Set in the form editor: field popup > Advanced tab > "Conditional Logic". Stored in the field's JSON:
 *
 *   "conditional_logic": {
 *     "enabled": true,
 *     "match": "any",                       // any | all of the rules must match.
 *     "rules": [ { "field": "country", "operator": "=", "value": "IN" } ]
 *   }
 *
 * Operators: see wpfw_condition_operators(). Text is compared without case; > < >= <= only compare numbers.
 * Checkboxes (a list of values): "equal to" / "contains" = that option is ticked.
 *
 * Where it is used:
 *   - Front end: the field is wrapped in <div class="wpfw-conditional" data-wpfw-conditions="{...}"> and
 *     assets/js/public.js shows / hides it while the visitor types. That is only display.
 *   - Submit (includes/ajax.php): wpfw_visible_form_fields() removes the hidden fields BEFORE validation, so a
 *     hidden field is never checked (e.g. "required") and its answer is never saved, emailed or sent to hooks.
 *     The server works this out again from the submitted values; the browser is not trusted.
 *   - A field that is hidden counts as empty for the fields that depend on it (chains work).
 *
 * The same rules are written twice: here (PHP) and in public.js (evaluate()). Change both together.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Operators of a condition (key => label shown in the editor).
 *
 * @return array
 */
function wpfw_condition_operators() {
	return array(
		'='            => __( 'equal to', 'wp-form-wizard' ),
		'!='           => __( 'not equal to', 'wp-form-wizard' ),
		'>'            => __( 'greater than', 'wp-form-wizard' ),
		'<'            => __( 'less than', 'wp-form-wizard' ),
		'>='           => __( 'greater than or equal to', 'wp-form-wizard' ),
		'<='           => __( 'less than or equal to', 'wp-form-wizard' ),
		'contains'     => __( 'contains', 'wp-form-wizard' ),
		'not_contains' => __( 'does not contain', 'wp-form-wizard' ),
		'starts_with'  => __( 'starts with', 'wp-form-wizard' ),
		'ends_with'    => __( 'ends with', 'wp-form-wizard' ),
		'empty'        => __( 'is empty', 'wp-form-wizard' ),
		'not_empty'    => __( 'is not empty', 'wp-form-wizard' ),
	);
}

/**
 * Field types that can't be used in a condition (their value isn't known until the files are uploaded).
 *
 * @return array
 */
function wpfw_condition_excluded_source_types() {
	return apply_filters( 'wpfw_condition_excluded_source_types', array( 'file' ) );
}

/**
 * Sanitize the "Conditional Logic" setting of a field (from the editor).
 * Rules are kept when the switch is off, so switching it on again doesn't lose them.
 * Whether the chosen fields exist is checked later: wpfw_check_conditional_logic_sources().
 *
 * @param mixed $raw Raw value.
 * @return array|null|WP_Error Null = nothing to store.
 */
function wpfw_sanitize_conditional_logic( $raw ) {
	if ( ! is_array( $raw ) ) {
		return null;
	}

	$enabled   = isset( $raw['enabled'] ) && in_array( $raw['enabled'], array( true, 1, '1', 'true' ), true );
	$operators = wpfw_condition_operators();
	$rules     = array();
	$no_field  = false;

	foreach ( ( isset( $raw['rules'] ) && is_array( $raw['rules'] ) ) ? $raw['rules'] : array() as $rule ) {
		if ( ! is_array( $rule ) ) {
			continue;
		}

		$field    = isset( $rule['field'] ) && is_scalar( $rule['field'] ) ? trim( (string) $rule['field'] ) : '';
		$operator = isset( $rule['operator'] ) && is_scalar( $rule['operator'] ) ? (string) $rule['operator'] : '=';
		$value    = isset( $rule['value'] ) && is_scalar( $rule['value'] ) ? sanitize_text_field( (string) $rule['value'] ) : '';

		if ( '' === $field || ! preg_match( '/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $field ) ) {
			$no_field = true;
			continue;
		}

		$rules[] = array(
			'field'    => $field,
			'operator' => isset( $operators[ $operator ] ) ? $operator : '=',
			'value'    => in_array( $operator, array( 'empty', 'not_empty' ), true ) ? '' : mb_substr( $value, 0, 500 ),
		);
	}

	if ( $enabled && $no_field ) {
		return new WP_Error( 'wpfw_invalid', __( 'Choose a field for every condition, or remove the condition.', 'wp-form-wizard' ) );
	}
	if ( $enabled && ! $rules ) {
		return new WP_Error( 'wpfw_invalid', __( 'Add at least one condition, or switch Conditional Logic off.', 'wp-form-wizard' ) );
	}
	if ( ! $enabled && ! $rules ) {
		return null;
	}

	return array(
		'enabled' => $enabled,
		'match'   => isset( $raw['match'] ) && 'all' === $raw['match'] ? 'all' : 'any',
		'rules'   => $rules,
	);
}

/**
 * After the whole form is sanitized: every condition must use a field that is on the form (not itself, not a
 * File Upload), and fields must not depend on each other in a loop (A shown by B, B shown by A).
 * Raw elements are walked so the error paths match the editor's ("2", "2.1.0").
 *
 * @param array $raw_elements Form structure from the editor (raw).
 * @param array $elements     Sanitized form structure.
 * @param array $errors       Errors (by reference): path => array( setting key => message ).
 */
function wpfw_check_conditional_logic_sources( $raw_elements, $elements, &$errors ) {
	$types = array();
	foreach ( wpfw_get_input_fields( $elements ) as $field ) {
		if ( ! empty( $field['name'] ) ) {
			$types[ $field['name'] ] = $field['type'];
		}
	}

	$deps  = array(); // Field name => names of the fields its conditions use.
	$paths = array(); // Field name => path.

	$check = function ( $raw, $path ) use ( $types, &$errors, &$deps, &$paths ) {
		if ( ! is_array( $raw ) || isset( $errors[ $path ]['conditional_logic'] ) ) {
			return;
		}

		$logic = wpfw_sanitize_conditional_logic( wpfw_array_get( $raw, 'conditional_logic' ) );
		if ( ! is_array( $logic ) || empty( $logic['enabled'] ) ) {
			return;
		}

		$own = isset( $raw['name'] ) && is_scalar( $raw['name'] ) ? trim( (string) $raw['name'] ) : '';

		foreach ( $logic['rules'] as $rule ) {
			if ( '' !== $own && $rule['field'] === $own ) {
				$errors[ $path ]['conditional_logic'] = __( 'A field cannot depend on its own answer. Choose another field.', 'wp-form-wizard' );
				return;
			}
			if ( ! isset( $types[ $rule['field'] ] ) || in_array( $types[ $rule['field'] ], wpfw_condition_excluded_source_types(), true ) ) {
				$errors[ $path ]['conditional_logic'] = __( 'A condition uses a field that is no longer on the form. Choose another field or remove the condition.', 'wp-form-wizard' );
				return;
			}
		}

		if ( '' !== $own ) {
			$deps[ $own ]  = wp_list_pluck( $logic['rules'], 'field' );
			$paths[ $own ] = $path;
		}
	};

	foreach ( array_values( (array) $raw_elements ) as $index => $raw ) {
		if ( wpfw_is_container( $raw ) ) {
			foreach ( array_values( isset( $raw['columns'] ) && is_array( $raw['columns'] ) ? $raw['columns'] : array() ) as $c => $column ) {
				$fields = is_array( $column ) && isset( $column['fields'] ) && is_array( $column['fields'] ) ? array_values( $column['fields'] ) : array();
				foreach ( $fields as $j => $raw_field ) {
					$check( $raw_field, $index . '.' . $c . '.' . $j );
				}
			}
		} else {
			$check( $raw, (string) $index );
		}
	}

	// Loops: can this field be reached again by following the fields its conditions use?
	foreach ( $deps as $name => $list ) {
		$seen  = array();
		$queue = $list;
		while ( $queue ) {
			$next = array_shift( $queue );
			if ( $next === $name ) {
				$errors[ $paths[ $name ] ]['conditional_logic'] = __( 'This field and another field show or hide each other in a loop. Remove one of the conditions.', 'wp-form-wizard' );
				break;
			}
			if ( isset( $seen[ $next ] ) ) {
				continue;
			}
			$seen[ $next ] = true;
			if ( isset( $deps[ $next ] ) ) {
				$queue = array_merge( $queue, $deps[ $next ] );
			}
		}
	}
}

/**
 * The field's conditional logic when it is switched on, else null.
 *
 * @param array $field Field definition.
 * @return array|null array( match, rules )
 */
function wpfw_field_conditional_logic( $field ) {
	$logic = isset( $field['conditional_logic'] ) && is_array( $field['conditional_logic'] ) ? $field['conditional_logic'] : array();

	if ( empty( $logic['enabled'] ) || empty( $logic['rules'] ) || ! is_array( $logic['rules'] ) ) {
		return null;
	}

	return array(
		'match' => isset( $logic['match'] ) && 'all' === $logic['match'] ? 'all' : 'any',
		'rules' => array_values( $logic['rules'] ),
	);
}

/**
 * Values to compare: field name => trimmed text, or a list of texts for Checkboxes.
 *
 * @param array $inputs Input fields (flat).
 * @param array $data   Submitted (or default) values, keyed by field name.
 * @return array
 */
function wpfw_condition_values( $inputs, $data ) {
	$values = array();

	foreach ( $inputs as $field ) {
		if ( empty( $field['name'] ) ) {
			continue;
		}
		$value = isset( $data[ $field['name'] ] ) ? $data[ $field['name'] ] : '';

		if ( wpfw_is_multiple_type( $field['type'] ) ) {
			$list = array();
			foreach ( (array) $value as $single ) {
				if ( is_scalar( $single ) && '' !== trim( (string) $single ) ) {
					$list[] = trim( (string) $single );
				}
			}
			$values[ $field['name'] ] = $list;
		} else {
			$values[ $field['name'] ] = is_scalar( $value ) ? trim( (string) $value ) : '';
		}
	}

	return $values;
}

/**
 * Is this text a plain number ("12", "-3.5", ".5")? Same pattern as public.js, so both sides agree.
 *
 * @param mixed $value Value.
 * @return bool
 */
function wpfw_condition_is_number( $value ) {
	return is_scalar( $value ) && 1 === preg_match( '/^-?(?:\d+(?:\.\d+)?|\.\d+)$/', trim( (string) $value ) );
}

/**
 * Does one condition match?
 *
 * @param string       $operator Operator (see wpfw_condition_operators()).
 * @param string|array $actual   The answer (a list for Checkboxes; '' when the field is hidden).
 * @param string       $expected The value typed in the condition.
 * @return bool
 */
function wpfw_condition_matches( $operator, $actual, $expected ) {
	if ( 'empty' === $operator || 'not_empty' === $operator ) {
		$is_empty = is_array( $actual ) ? ! $actual : '' === $actual;
		return 'empty' === $operator ? $is_empty : ! $is_empty;
	}

	$expected = mb_strtolower( trim( (string) $expected ) );

	// Checkboxes: "equal to" / "contains" = that option is ticked.
	if ( is_array( $actual ) ) {
		$ticked = in_array( $expected, array_map( 'mb_strtolower', $actual ), true );
		if ( '=' === $operator || 'contains' === $operator ) {
			return $ticked;
		}
		if ( '!=' === $operator || 'not_contains' === $operator ) {
			return ! $ticked;
		}
		return false;
	}

	if ( in_array( $operator, array( '>', '<', '>=', '<=' ), true ) ) {
		if ( ! wpfw_condition_is_number( $actual ) || ! wpfw_condition_is_number( $expected ) ) {
			return false;
		}
		$a = (float) $actual;
		$b = (float) $expected;
		switch ( $operator ) {
			case '>':
				return $a > $b;
			case '<':
				return $a < $b;
			case '>=':
				return $a >= $b;
			default:
				return $a <= $b;
		}
	}

	$actual = mb_strtolower( (string) $actual );

	switch ( $operator ) {
		case '=':
			return $actual === $expected;
		case '!=':
			return $actual !== $expected;
		case 'contains':
			return '' === $expected || false !== mb_strpos( $actual, $expected );
		case 'not_contains':
			return '' !== $expected && false === mb_strpos( $actual, $expected );
		case 'starts_with':
			return mb_substr( $actual, 0, mb_strlen( $expected ) ) === $expected;
		case 'ends_with':
			return '' === $expected || mb_substr( $actual, -mb_strlen( $expected ) ) === $expected;
	}

	return false;
}

/**
 * Do the conditions of a field match? A field that is hidden counts as empty.
 *
 * @param array $logic   From wpfw_field_conditional_logic().
 * @param array $values  From wpfw_condition_values().
 * @param array $visible Field name => visible (from wpfw_field_visibility()).
 * @return bool
 */
function wpfw_conditions_met( $logic, $values, $visible ) {
	$all = 'all' === $logic['match'];

	foreach ( $logic['rules'] as $rule ) {
		$name   = isset( $rule['field'] ) ? (string) $rule['field'] : '';
		$shown  = ! isset( $visible[ $name ] ) || $visible[ $name ];
		$actual = $shown && isset( $values[ $name ] ) ? $values[ $name ] : '';
		$match  = wpfw_condition_matches( isset( $rule['operator'] ) ? $rule['operator'] : '=', $actual, isset( $rule['value'] ) ? $rule['value'] : '' );

		if ( $match && ! $all ) {
			return true;
		}
		if ( ! $match && $all ) {
			return false;
		}
	}

	return $all;
}

/**
 * Which input fields are shown for these values: field name => bool.
 *
 * Starts with every field shown and re-checks the fields in form order until nothing changes, so a field that
 * depends on a hidden field is worked out too. The number of rounds is capped (a loop of fields that depend on
 * each other can't run forever). public.js does exactly the same.
 *
 * @param array $elements Form structure.
 * @param array $data     Submitted (or default) values.
 * @return array
 */
function wpfw_field_visibility( $elements, $data ) {
	$inputs  = wpfw_get_input_fields( $elements );
	$values  = wpfw_condition_values( $inputs, $data );
	$visible = array();

	foreach ( $inputs as $field ) {
		if ( ! empty( $field['name'] ) ) {
			$visible[ $field['name'] ] = true;
		}
	}

	for ( $round = 0; $round <= count( $inputs ); $round++ ) {
		$changed = false;

		foreach ( $inputs as $field ) {
			$logic = empty( $field['name'] ) ? null : wpfw_field_conditional_logic( $field );
			if ( ! $logic ) {
				continue;
			}

			$shown = wpfw_conditions_met( $logic, $values, $visible );
			if ( $shown !== $visible[ $field['name'] ] ) {
				$visible[ $field['name'] ] = $shown;
				$changed                   = true;
			}
		}

		if ( ! $changed ) {
			break;
		}
	}

	return $visible;
}

/**
 * Is this element (input field or content like Custom HTML) shown?
 *
 * @param array $element Field.
 * @param array $values  From wpfw_condition_values().
 * @param array $visible From wpfw_field_visibility().
 * @return bool
 */
function wpfw_is_element_visible( $element, $values, $visible ) {
	if ( ! empty( $element['name'] ) && isset( $visible[ $element['name'] ] ) ) {
		return $visible[ $element['name'] ];
	}

	$logic = wpfw_field_conditional_logic( $element );
	return $logic ? wpfw_conditions_met( $logic, $values, $visible ) : true;
}

/**
 * The form structure without the fields that are hidden by conditional logic for these values.
 * Used on submit before validation, so hidden fields are not checked and not saved.
 *
 * @param array $elements Form structure.
 * @param array $data     Submitted values.
 * @return array
 */
function wpfw_visible_form_fields( $elements, $data ) {
	$visible = wpfw_field_visibility( $elements, $data );
	$values  = wpfw_condition_values( wpfw_get_input_fields( $elements ), $data );
	$result  = array();

	foreach ( (array) $elements as $element ) {
		if ( wpfw_is_container( $element ) ) {
			foreach ( ( isset( $element['columns'] ) && is_array( $element['columns'] ) ? $element['columns'] : array() ) as $c => $column ) {
				$kept = array();
				foreach ( isset( $column['fields'] ) ? (array) $column['fields'] : array() as $field ) {
					if ( wpfw_is_element_visible( $field, $values, $visible ) ) {
						$kept[] = $field;
					}
				}
				$element['columns'][ $c ]['fields'] = $kept;
			}
			$result[] = $element;
		} elseif ( is_array( $element ) && wpfw_is_element_visible( $element, $values, $visible ) ) {
			$result[] = $element;
		}
	}

	return apply_filters( 'wpfw_visible_form_fields', $result, $elements, $data );
}

/**
 * Starting values of a form (Default Value, a Range Slider's start), to decide which fields are hidden when the
 * page loads. public.js checks again straight away with what is really in the form.
 *
 * @param array $elements Form structure.
 * @return array field name => value
 */
function wpfw_form_default_values( $elements ) {
	$values = array();

	foreach ( wpfw_get_input_fields( $elements ) as $field ) {
		if ( empty( $field['name'] ) ) {
			continue;
		}
		if ( 'range_slider' === $field['type'] ) {
			$range                     = wpfw_range_settings( $field );
			$values[ $field['name'] ] = wpfw_number_string( $range['value'] );
		} elseif ( isset( $field['default_value'] ) && is_scalar( $field['default_value'] ) ) {
			$values[ $field['name'] ] = (string) $field['default_value'];
		}
	}

	return $values;
}

/**
 * What the form being printed looks like when the page loads (set by wpfw_render_form(), read by
 * wpfw_render_field()). Null resets it.
 *
 * @param array|null|false $elements Form structure to start with; null to reset; false (default) to read.
 * @return array array( values, visible )
 */
function wpfw_render_conditions_context( $elements = false ) {
	static $context = array(
		'values'  => array(),
		'visible' => array(),
	);

	if ( null === $elements ) {
		$context = array(
			'values'  => array(),
			'visible' => array(),
		);
	} elseif ( false !== $elements ) {
		$defaults = wpfw_form_default_values( $elements );
		$context  = array(
			'values'  => wpfw_condition_values( wpfw_get_input_fields( $elements ), $defaults ),
			'visible' => wpfw_field_visibility( $elements, $defaults ),
		);
	}

	return $context;
}
