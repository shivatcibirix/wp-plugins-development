<?php
/**
 * Block editor (Gutenberg): the "WP Form Wizard" block. Insert a form by picking it from a list, instead of
 * copying the shortcode (like Fluent Forms' block).
 *
 *   blocks/form/block.json   Block definition: name wp-form-wizard/form, one attribute "formId".
 *   assets/js/block.js       Editor UI (plain JavaScript, no build step): form dropdown, live preview.
 *   This file                Registration, the front-end output, and the data the editor needs.
 *
 * It is a dynamic block: the post stores only <!-- wp:wp-form-wizard/form {"formId":3} /-->, and the form is
 * rendered when the page is shown, exactly like [wp_form_wizard id="3"] (wpfw_shortcode()). So the shortcode and
 * the block always show the same, and changes to the form appear on every page without editing the pages.
 *
 * Which forms are offered: only PUBLISHED ones (like Fluent Forms). Anyone who can open the editor sees the list,
 * Contributors included, and a draft form isn't shown to visitors anyway. A block whose form was deleted or
 * switched to draft shows a message in the editor and nothing on the site.
 *
 * Preview in the editor: WordPress's ServerSideRender asks the server for the block's HTML (REST
 * /wp/v2/block-renderer, which checks the user can edit posts) and shows it disabled (no typing or submitting).
 * Custom JavaScript of the form does not run in the editor.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the block and its editor script (on init).
 */
function wpfw_register_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	// The editor script must be registered before the block, because block.json names its handle.
	wp_register_script(
		'wpfw-block-editor',
		WPFW_URL . 'assets/js/block.js',
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render' ),
		wpfw_asset_version( 'assets/js/block.js' ),
		true
	);

	// block.json's "editorStyle" is wpfw-public (the front-end form styles), so the preview looks like the site.
	wpfw_register_public_assets();

	register_block_type(
		WPFW_PATH . 'blocks/form',
		array(
			'render_callback' => 'wpfw_render_block',
		)
	);
}
add_action( 'init', 'wpfw_register_block' );

/**
 * Front-end HTML of the block: the form, inside the block's wrapper (custom CSS class, margin / padding).
 * Nothing when no form is chosen, or the form was deleted or is a draft (same rule as the shortcode).
 *
 * @param array $attributes Block attributes (formId).
 * @return string
 */
function wpfw_render_block( $attributes ) {
	$form_id = isset( $attributes['formId'] ) ? absint( $attributes['formId'] ) : 0;
	if ( ! $form_id ) {
		return '';
	}

	$html = wpfw_shortcode( array( 'id' => $form_id ) );
	if ( '' === $html ) {
		return '';
	}

	/**
	 * The block's HTML (the form inside its wrapper).
	 *
	 * @param string $output     HTML.
	 * @param int    $form_id    Form ID.
	 * @param array  $attributes Block attributes.
	 */
	return apply_filters(
		'wpfw_block_html',
		'<div ' . get_block_wrapper_attributes( array( 'class' => 'wpfw-block' ) ) . '>' . $html . '</div>',
		$form_id,
		$attributes
	);
}

/**
 * Forms offered in the block's dropdown: published ones, newest first.
 *
 * @return array List of array( id, title ).
 */
function wpfw_block_forms() {
	global $wpdb;

	$table = wpfw_table( 'forms' );
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, title FROM {$table} WHERE status = %s ORDER BY id DESC", 'published' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	$forms = array();
	foreach ( (array) $rows as $row ) {
		$forms[] = array(
			'id'    => (int) $row->id,
			'title' => '' !== trim( (string) $row->title ) ? (string) $row->title : __( '(no title)', 'wp-form-wizard' ),
		);
	}

	/**
	 * Forms offered in the block's dropdown. Only add forms visitors may see: everyone who can edit posts sees
	 * this list.
	 *
	 * @param array $forms List of array( id, title ).
	 */
	return apply_filters( 'wpfw_block_forms', $forms );
}

/**
 * Data and texts for the block editor script (only on screens with the block editor).
 */
function wpfw_block_editor_data() {
	$can_manage = current_user_can( wpfw_capability() ) && function_exists( 'wpfw_admin_url' );

	// Links for people who manage forms (same URLs as wpfw_form_edit_url() / wpfw_form_settings_url());
	// block.js replaces {id} with the chosen form's ID.
	$form_url = function ( $action ) {
		return wpfw_admin_url(
			'wpfw-forms',
			array(
				'action'  => $action,
				'form_id' => '{id}',
			)
		);
	};

	$data = array(
		'forms'       => wpfw_block_forms(),
		'canManage'   => $can_manage,
		'editUrl'     => $can_manage ? $form_url( 'edit' ) : '',
		'settingsUrl' => $can_manage ? $form_url( 'settings' ) : '',
		'newFormUrl'  => $can_manage ? wpfw_new_form_url() : '',
		'i18n'        => array(
			'title'        => __( 'WP Form Wizard', 'wp-form-wizard' ),
			'form'         => __( 'Form', 'wp-form-wizard' ),
			'select'       => __( '— Select a form —', 'wp-form-wizard' ),
			'instructions' => __( 'Choose the form to show here.', 'wp-form-wizard' ),
			'noForms'      => __( 'There is no published form yet. Create a form and publish it first.', 'wp-form-wizard' ),
			'missing'      => __( 'The form chosen here was deleted or is a draft, so visitors don\'t see it. Choose another form.', 'wp-form-wizard' ),
			'editForm'     => __( 'Edit this form', 'wp-form-wizard' ),
			'formSettings' => __( 'Form Settings', 'wp-form-wizard' ),
			'newForm'      => __( 'Create a form', 'wp-form-wizard' ),
			/* translators: %d: form ID */
			'formId'       => __( 'Form ID: %d', 'wp-form-wizard' ),
			'previewNote'  => __( 'Preview: the form can\'t be filled in here. Custom JavaScript runs only on the site.', 'wp-form-wizard' ),
		),
	);

	wp_add_inline_script( 'wpfw-block-editor', 'window.wpfwBlock = ' . wp_json_encode( $data ) . ';', 'before' );
}
add_action( 'enqueue_block_editor_assets', 'wpfw_block_editor_data' );
