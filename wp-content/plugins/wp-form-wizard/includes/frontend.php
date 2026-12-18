<?php
/**
 * Frontend: shortcode, field rendering and public assets.
 *
 * Usage: [wp_form_wizard id="1"]
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register (not enqueue) public assets. They are enqueued only when a form is shown.
 */
function wpfw_register_public_assets() {
	wp_register_style( 'wpfw-public', WPFW_URL . 'assets/css/public.css', array(), wpfw_asset_version( 'assets/css/public.css' ) );
	wp_register_script( 'wpfw-public', WPFW_URL . 'assets/js/public.js', array(), wpfw_asset_version( 'assets/js/public.js' ), true );

	wp_localize_script(
		'wpfw-public',
		'wpfwPublic',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'i18n'    => array(
				'error'      => __( 'Something went wrong. Please try again.', 'wp-form-wizard' ),
				'submitting' => __( 'Submitting...', 'wp-form-wizard' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'wpfw_register_public_assets' );

/**
 * [wp_form_wizard id="1"]
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function wpfw_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'wp_form_wizard' );
	$form = wpfw_get_form( $atts['id'] );

	if ( ! $form || 'published' !== $form->status ) {
		return '';
	}

	return wpfw_render_form( $form );
}
add_shortcode( 'wp_form_wizard', 'wpfw_shortcode' );

/**
 * Get the HTML of a form (enqueues its assets). Used by the shortcode and the preview page.
 *
 * @param object $form Form row.
 * @return string
 */
function wpfw_render_form( $form ) {
	wp_enqueue_style( 'wpfw-public' );
	wp_enqueue_script( 'wpfw-public' );

	$fields = wpfw_get_form_fields( $form );

	// Which conditional fields start hidden (from the default values); public.js takes over after that.
	wpfw_render_conditions_context( $fields );

	ob_start();
	wpfw_get_template(
		'form.php',
		array(
			'form'     => $form,
			'fields'   => $fields,
			'settings' => wpfw_get_form_settings( $form ),
		)
	);
	wpfw_render_conditions_context( null );
	return ob_get_clean();
}

/**
 * Standalone preview page for admins: /?wpfw_preview={form_id}
 * Works for draft forms too.
 */
function wpfw_maybe_render_preview() {
	if ( ! isset( $_GET['wpfw_preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	if ( ! current_user_can( wpfw_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to preview forms.', 'wp-form-wizard' ), '', array( 'response' => 403 ) );
	}

	$form = wpfw_get_form( absint( $_GET['wpfw_preview'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( ! $form ) {
		wp_die( esc_html__( 'Form not found.', 'wp-form-wizard' ), '', array( 'response' => 404 ) );
	}

	add_filter( 'wp_robots', 'wp_robots_no_robots' );
	show_admin_bar( false );

	wpfw_get_template( 'preview.php', array( 'form' => $form ) );
	exit;
}
add_action( 'template_redirect', 'wpfw_maybe_render_preview' );

/**
 * Render one element of the form structure: a container or an input field.
 *
 * @param array $element Element.
 * @param int   $form_id Form ID.
 */
function wpfw_render_element( $element, $form_id ) {
	if ( wpfw_is_container( $element ) ) {
		wpfw_render_container( $element, $form_id );
	} else {
		wpfw_render_field( $element, $form_id );
	}
}

/**
 * Render a container: a responsive grid of columns, each holding fields.
 * Columns stack on small screens (see public.css).
 *
 * @param array $container Container element.
 * @param int   $form_id   Form ID.
 */
function wpfw_render_container( $container, $form_id ) {
	$columns = ( isset( $container['columns'] ) && is_array( $container['columns'] ) ) ? $container['columns'] : array();
	if ( ! $columns ) {
		return;
	}

	$classes = array( 'wpfw-container', 'wpfw-cols-' . count( $columns ) );
	if ( ! empty( $container['css_class'] ) ) {
		$classes = array_merge( $classes, array_map( 'sanitize_html_class', preg_split( '/\s+/', $container['css_class'] ) ) );
	}
	?>
	<div class="<?php echo esc_attr( implode( ' ', array_filter( $classes ) ) ); ?>" style="--wpfw-cols: <?php echo absint( count( $columns ) ); ?>;">
		<?php foreach ( $columns as $column ) : ?>
			<div class="wpfw-column">
				<?php
				foreach ( ( isset( $column['fields'] ) ? (array) $column['fields'] : array() ) as $field ) {
					wpfw_render_field( $field, $form_id );
				}
				?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Render a field. A field with conditional logic is wrapped in a box that public.js shows / hides:
 *   <div class="wpfw-conditional" data-wpfw-conditions="{match, rules}" data-wpfw-name="field_name" hidden>
 * (display: contents in public.css, so the box doesn't change the layout). Hidden when the page loads if the
 * default values don't match. The server checks the conditions again on submit (includes/conditions.php).
 *
 * @param array $field   Field definition.
 * @param int   $form_id Form ID.
 */
function wpfw_render_field( $field, $form_id ) {
	$logic = is_array( $field ) ? wpfw_field_conditional_logic( $field ) : null;

	if ( ! $logic ) {
		wpfw_render_field_html( $field, $form_id );
		return;
	}

	$context = wpfw_render_conditions_context();
	$visible = wpfw_is_element_visible( $field, $context['values'], $context['visible'] );

	printf(
		'<div class="wpfw-conditional" data-wpfw-conditions="%1$s"%2$s%3$s>',
		esc_attr( wp_json_encode( $logic ) ),
		! empty( $field['name'] ) ? ' data-wpfw-name="' . esc_attr( $field['name'] ) . '"' : '',
		$visible ? '' : ' hidden'
	);
	wpfw_render_field_html( $field, $form_id );
	echo '</div>';
}

/**
 * Render a single field (or a Custom HTML block), without the conditional logic box.
 *
 * No HTML5 validation attributes (required, pattern, accept...) are used:
 * the <form> has "novalidate" and all validation happens on the server.
 *
 * Custom field types: add_action( 'wpfw_render_field_{type}', function ( $field, $form_id ) { ... }, 10, 2 );
 *
 * @param array $field   Field definition.
 * @param int   $form_id Form ID (used for unique HTML ids).
 */
function wpfw_render_field_html( $field, $form_id ) {
	$type = isset( $field['type'] ) ? $field['type'] : 'text';

	if ( has_action( "wpfw_render_field_{$type}" ) ) {
		do_action( "wpfw_render_field_{$type}", $field, $form_id );
		return;
	}

	$classes = array( 'wpfw-field', 'wpfw-field-' . sanitize_html_class( $type ) );
	if ( ! empty( $field['css_class'] ) ) {
		$classes = array_merge( $classes, array_map( 'sanitize_html_class', preg_split( '/\s+/', $field['css_class'] ) ) );
	}
	$class_attr = implode( ' ', array_filter( $classes ) );

	// Custom HTML: content only. It was cleaned when saved (unsafe tags removed unless the
	// admin who saved it may post unfiltered HTML, same as WordPress posts).
	if ( 'custom_html' === $type ) {
		if ( ! empty( $field['html_content'] ) ) {
			echo '<div class="' . esc_attr( $class_attr ) . '">' . $field['html_content'] . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		return;
	}

	// Section Break: a title and description to split a long form.
	if ( 'section_break' === $type ) {
		$title       = isset( $field['section_title'] ) ? $field['section_title'] : '';
		$description = isset( $field['section_description'] ) ? $field['section_description'] : '';
		echo '<div class="' . esc_attr( $class_attr ) . '">';
		if ( '' !== $title ) {
			echo '<h3 class="wpfw-section-title">' . esc_html( $title ) . '</h3>';
		}
		if ( '' !== $description ) {
			echo '<p class="wpfw-section-description">' . nl2br( esc_html( $description ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '<hr class="wpfw-section-line"></div>';
		return;
	}

	// Shortcode: whatever the shortcode prints (it is responsible for escaping its own output).
	if ( 'shortcode' === $type ) {
		if ( ! empty( $field['shortcode'] ) ) {
			echo '<div class="' . esc_attr( $class_attr ) . '">' . do_shortcode( $field['shortcode'] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		return;
	}

	// Action Hook: developers print their own HTML here with add_action( '{hook name}', ..., 10, 2 ).
	if ( 'action_hook' === $type ) {
		if ( ! empty( $field['hook_name'] ) ) {
			do_action( $field['hook_name'], $form_id, $field ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Name chosen by the admin.
		}
		return;
	}

	if ( empty( $field['name'] ) ) {
		return;
	}

	// Hidden Field: no label, no wrapper; nothing to show.
	if ( 'hidden' === $type ) {
		printf(
			'<input type="hidden" name="%1$s" value="%2$s">',
			esc_attr( 'wpfw[' . $field['name'] . ']' ),
			esc_attr( isset( $field['default_value'] ) ? $field['default_value'] : '' )
		);
		return;
	}

	$id        = 'wpfw-' . absint( $form_id ) . '-' . sanitize_html_class( $field['name'] );
	$label     = isset( $field['label'] ) ? $field['label'] : '';
	$help_text = isset( $field['help_text'] ) ? $field['help_text'] : '';
	$required  = wpfw_is_field_required( $field );
	$is_group  = in_array( $type, array( 'radio', 'checkbox', 'rating', 'nps' ), true ); // Several inputs: <fieldset> + <legend>.

	// Terms / GDPR: the checkbox text is the label, so the field label (used in entries and emails) is not shown.
	if ( wpfw_is_agreement_type( $type ) ) {
		$label = '';
	}

	$described = '' !== $help_text ? ' aria-describedby="' . esc_attr( $id . '-help' ) . '"' : '';
	$extra     = ( $required ? ' aria-required="true"' : '' ) . $described; // For single inputs (already escaped).

	$label_html = esc_html( $label ) . ( $required ? ' <span class="wpfw-required" aria-hidden="true">*</span>' : '' );
	?>
	<?php if ( $is_group ) : ?>
		<fieldset class="<?php echo esc_attr( $class_attr ); ?>" data-field="<?php echo esc_attr( $field['name'] ); ?>"<?php echo $described; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<?php if ( '' !== $label ) : ?>
				<legend class="wpfw-label"><?php echo $label_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></legend>
			<?php endif; ?>
	<?php else : ?>
		<div class="<?php echo esc_attr( $class_attr ); ?>" data-field="<?php echo esc_attr( $field['name'] ); ?>">
			<?php if ( '' !== $label ) : ?>
				<label class="wpfw-label" for="<?php echo esc_attr( $id ); ?>"><?php echo $label_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
			<?php endif; ?>
	<?php endif; ?>

			<?php wpfw_render_field_control( $field, $id, $extra ); ?>

			<?php if ( '' !== $help_text ) : ?>
				<div class="wpfw-help" id="<?php echo esc_attr( $id . '-help' ); ?>"><?php echo nl2br( esc_html( $help_text ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<?php endif; ?>

			<div class="wpfw-error" role="alert"></div>
	<?php echo $is_group ? '</fieldset>' : '</div>'; ?>
	<?php
}

/**
 * Print the input element(s) of a field.
 *
 * Input names: wpfw[name] (single value), wpfw[name][] (checkboxes), wpfw_files[name][] (file upload).
 *
 * @param array  $field Field definition.
 * @param string $id    HTML id.
 * @param string $extra Extra attributes, already escaped (aria-*).
 */
function wpfw_render_field_control( $field, $id, $extra ) {
	$type        = $field['type'];
	$name        = 'wpfw[' . $field['name'] . ']';
	$placeholder = isset( $field['placeholder'] ) ? $field['placeholder'] : '';
	$default     = isset( $field['default_value'] ) ? $field['default_value'] : '';
	$options     = ( isset( $field['options'] ) && is_array( $field['options'] ) ) ? $field['options'] : array();

	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $extra is pre-escaped; everything else is escaped inline.
	switch ( $type ) {
		case 'textarea':
			printf(
				'<textarea class="wpfw-input" id="%1$s" name="%2$s" placeholder="%3$s" rows="%4$d"%5$s>%6$s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $placeholder ),
				absint( ! empty( $field['rows'] ) ? $field['rows'] : 4 ),
				$extra,
				esc_textarea( $default )
			);
			break;

		case 'select':
			printf( '<select class="wpfw-input wpfw-select" id="%1$s" name="%2$s"%3$s>', esc_attr( $id ), esc_attr( $name ), $extra );
			printf( '<option value="">%s</option>', esc_html( '' !== $placeholder ? $placeholder : __( '— Select —', 'wp-form-wizard' ) ) );
			foreach ( $options as $option ) {
				printf( '<option value="%1$s">%2$s</option>', esc_attr( $option['value'] ), esc_html( $option['label'] ) );
			}
			echo '</select>';
			break;

		case 'radio':
		case 'checkbox':
			$input_name = 'checkbox' === $type ? $name . '[]' : $name;
			printf( '<div class="wpfw-choices%s">', ! empty( $field['inline'] ) ? ' wpfw-choices-inline' : '' );
			foreach ( $options as $option ) {
				printf(
					'<label class="wpfw-choice"><input type="%1$s" name="%2$s" value="%3$s"> <span>%4$s</span></label>',
					esc_attr( $type ),
					esc_attr( $input_name ),
					esc_attr( $option['value'] ),
					esc_html( $option['label'] )
				);
			}
			echo '</div>';
			break;

		case 'terms':
		case 'gdpr':
			// The text may hold links; only safe post HTML is printed.
			printf(
				'<label class="wpfw-choice wpfw-agreement"><input type="checkbox" id="%1$s" name="%2$s" value="accepted"%3$s> <span>%4$s%5$s</span></label>',
				esc_attr( $id ),
				esc_attr( $name ),
				$extra,
				wp_kses_post( isset( $field['agreement_text'] ) ? $field['agreement_text'] : '' ),
				wpfw_is_field_required( $field ) ? ' <span class="wpfw-required" aria-hidden="true">*</span>' : ''
			);
			break;

		case 'rating':
			// Stars are radio buttons in reverse order, so CSS alone can colour the chosen star and the ones before it.
			$max = wpfw_rating_max( $field );
			echo '<div class="wpfw-rating">';
			for ( $i = $max; $i >= 1; $i-- ) {
				printf(
					'<input class="wpfw-rating-input" type="radio" id="%1$s" name="%2$s" value="%3$d"><label class="wpfw-rating-star" for="%1$s" title="%4$s"><span aria-hidden="true">&#9733;</span><span class="wpfw-sr-only">%4$s</span></label>',
					esc_attr( $id . '-' . $i ),
					esc_attr( $name ),
					absint( $i ),
					/* translators: %d: number of stars */
					esc_attr( sprintf( _n( '%d star', '%d stars', $i, 'wp-form-wizard' ), $i ) )
				);
			}
			echo '</div>';
			break;

		case 'nps':
			echo '<div class="wpfw-nps"><div class="wpfw-nps-options">';
			for ( $i = 0; $i <= 10; $i++ ) {
				printf(
					'<label class="wpfw-nps-option"><input type="radio" name="%1$s" value="%2$d"><span>%2$d</span></label>',
					esc_attr( $name ),
					absint( $i )
				);
			}
			echo '</div>';
			if ( ! empty( $field['nps_low_label'] ) || ! empty( $field['nps_high_label'] ) ) {
				printf(
					'<div class="wpfw-nps-labels"><span>%1$s</span><span>%2$s</span></div>',
					esc_html( isset( $field['nps_low_label'] ) ? $field['nps_low_label'] : '' ),
					esc_html( isset( $field['nps_high_label'] ) ? $field['nps_high_label'] : '' )
				);
			}
			echo '</div>';
			break;

		case 'range_slider':
			// Exception to "no validation attributes" (owner, 2026-12-15): a slider needs min / max / step to draw
			// its scale. The value is still checked on the server (rule "range").
			$range = wpfw_range_settings( $field );
			printf(
				'<div class="wpfw-range"><input class="wpfw-range-input" type="range" id="%1$s" name="%2$s" min="%3$s" max="%4$s" step="%5$s" value="%6$s"%7$s><output class="wpfw-range-value" for="%1$s">%6$s</output></div>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( wpfw_number_string( $range['min'] ) ),
				esc_attr( wpfw_number_string( $range['max'] ) ),
				esc_attr( wpfw_number_string( $range['step'] ) ),
				esc_attr( wpfw_number_string( $range['value'] ) ),
				$extra
			);
			break;

		case 'color':
			// The text box is what is submitted; the browser's colour picker only fills it in (assets/js/public.js).
			$swatch = wpfw_is_hex_color( $default ) ? strtolower( $default ) : '#000000';
			if ( 4 === strlen( $swatch ) ) {
				$swatch = '#' . $swatch[1] . $swatch[1] . $swatch[2] . $swatch[2] . $swatch[3] . $swatch[3]; // #abc => #aabbcc.
			}
			printf(
				'<div class="wpfw-color"><input class="wpfw-color-swatch" type="color" value="%1$s" data-wpfw-color-for="%2$s" aria-label="%3$s" tabindex="-1"><input class="wpfw-input" type="text" id="%2$s" name="%4$s" value="%5$s" placeholder="%6$s" autocomplete="off" spellcheck="false"%7$s></div>',
				esc_attr( $swatch ),
				esc_attr( $id ),
				esc_attr__( 'Pick a colour', 'wp-form-wizard' ),
				esc_attr( $name ),
				esc_attr( $default ),
				esc_attr( $placeholder ),
				$extra
			);
			break;

		case 'password':
			printf(
				'<input class="wpfw-input" type="password" id="%1$s" name="%2$s" placeholder="%3$s" autocomplete="new-password"%4$s>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $placeholder ),
				$extra
			);
			break;

		case 'file':
			$max_files = max( 1, isset( $field['max_files'] ) ? (int) $field['max_files'] : 1 );
			printf(
				'<input class="wpfw-input wpfw-file" type="file" id="%1$s" name="%2$s"%3$s%4$s>',
				esc_attr( $id ),
				esc_attr( 'wpfw_files[' . $field['name'] . '][]' ),
				$max_files > 1 ? ' multiple' : '',
				$extra
			);
			break;

		default:
			$types      = wpfw_field_types();
			$input_type = ! empty( $types[ $type ]['input_type'] ) ? $types[ $type ]['input_type'] : 'text';
			printf(
				'<input class="wpfw-input" type="%1$s" id="%2$s" name="%3$s" value="%4$s" placeholder="%5$s"%6$s>',
				esc_attr( $input_type ),
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $default ),
				esc_attr( $placeholder ),
				$extra
			);
			break;
	}
	// phpcs:enable
}
