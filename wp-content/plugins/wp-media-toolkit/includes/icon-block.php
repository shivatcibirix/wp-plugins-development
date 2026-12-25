<?php
/**
 * Block editor "Icon" block (roadmap #26): pick an icon from the icon library (search, sets), set its size,
 * alignment, colour, accessible name and an optional link.
 *
 * The block is dynamic: it saves only its settings, and the icon is printed on the server by wpmt_icon_html()
 * (includes/icons-render.php), the same code as [wpmt_icon]: SVG is cleaned again and gets unique IDs.
 * SVG icons drawn with currentColor take the block's text colour.
 *
 * Editor script: admin/js/icon-block.js (no build step). Picker data: REST routes in includes/icon-block-rest.php.
 * Styles: public/css/icon-block.css (site and editor), admin/css/icon-block-editor.css (picker).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'wpmt_icon_block_register' );
add_action( 'enqueue_block_editor_assets', 'wpmt_icon_block_editor_data' );

/**
 * Block attributes (the editor script lists the same ones).
 *
 * @return array
 */
function wpmt_icon_block_attributes() {
	return array(
		'iconId'  => array(
			'type'    => 'number',
			'default' => 0,
		),
		'size'    => array(
			'type'    => 'number',
			'default' => 48,
		),
		'label'   => array(
			'type'    => 'string',
			'default' => '',
		),
		'justify' => array(
			'type'    => 'string',
			'default' => 'left',
		),
		'url'     => array(
			'type'    => 'string',
			'default' => '',
		),
		'newTab'  => array(
			'type'    => 'boolean',
			'default' => false,
		),
	);
}

/**
 * Register the scripts, styles and the block.
 */
function wpmt_icon_block_register() {
	wp_register_script(
		'wpmt-icon-block',
		WPMT_URL . 'admin/js/icon-block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-api-fetch', 'wp-url', 'wp-server-side-render' ),
		WPMT_VERSION,
		true
	);
	wp_set_script_translations( 'wpmt-icon-block', 'wp-media-toolkit', WPMT_PATH . 'languages' );
	wp_register_style( 'wpmt-icon-block', WPMT_URL . 'public/css/icon-block.css', array(), WPMT_VERSION );
	wp_register_style( 'wpmt-icon-block-editor', WPMT_URL . 'admin/css/icon-block-editor.css', array(), WPMT_VERSION );

	register_block_type(
		'wpmt/icon',
		array(
			'api_version'     => 3,
			'title'           => __( 'Icon', 'wp-media-toolkit' ),
			'description'     => __( 'An icon from your icon library.', 'wp-media-toolkit' ),
			'category'        => 'media',
			'icon'            => 'star-filled',
			'keywords'        => array( 'icon', 'svg', 'symbol' ),
			'attributes'      => wpmt_icon_block_attributes(),
			'supports'        => array(
				'html'    => false,
				'color'   => array(
					'text'       => true,
					'background' => true,
				),
				'spacing' => array(
					'margin'  => true,
					'padding' => true,
				),
			),
			'editor_script'   => 'wpmt-icon-block',
			'editor_style'    => 'wpmt-icon-block-editor',
			'style'           => 'wpmt-icon-block',
			'render_callback' => 'wpmt_icon_block_render',
		)
	);
}

/**
 * Picker styles, and the data the editor script needs: where to manage icons (only for users who may).
 */
function wpmt_icon_block_editor_data() {
	// The picker modal opens outside the editor canvas, so its styles are loaded in the main page too.
	wp_enqueue_style( 'wpmt-icon-block-editor' );
	wp_add_inline_script(
		'wpmt-icon-block',
		'window.wpmtIconBlock = ' . wp_json_encode(
			array(
				'libraryUrl' => current_user_can( wpmt_capability() ) ? wpmt_icon_block_library_url() : '',
			)
		) . ';',
		'before'
	);
}

/**
 * Address of the icon library (SVG & Icons tab). Built here because admin/admin.php is not loaded on every request.
 *
 * @return string
 */
function wpmt_icon_block_library_url() {
	return add_query_arg(
		array(
			'page' => 'wpmt-media-toolkit',
			'tab'  => 'icons',
		),
		admin_url( 'upload.php' )
	);
}

/**
 * Print the block on the site (and in the editor preview).
 *
 * @param array $attributes Block attributes.
 * @return string HTML.
 */
function wpmt_icon_block_render( $attributes ) {
	$attributes = wp_parse_args( is_array( $attributes ) ? $attributes : array(), wp_list_pluck( wpmt_icon_block_attributes(), 'default' ) );
	$id         = absint( $attributes['iconId'] );
	if ( ! $id ) {
		return '';
	}

	$icon = wpmt_icon_html(
		$id,
		array(
			'size'  => max( 8, min( 512, absint( $attributes['size'] ) ) ),
			'title' => $attributes['label'],
			'class' => 'wpmt-icon-block__icon',
		)
	);
	if ( '' === $icon ) {
		return '';
	}

	$url = esc_url( (string) $attributes['url'] );
	if ( '' !== $url ) {
		$icon = sprintf(
			'<a href="%1$s" class="wpmt-icon-block__link"%2$s>%3$s</a>',
			$url,
			$attributes['newTab'] ? ' target="_blank" rel="noopener"' : '',
			$icon
		);
	}

	$justify = in_array( $attributes['justify'], array( 'left', 'center', 'right' ), true ) ? $attributes['justify'] : 'left';
	return sprintf(
		'<div %1$s>%2$s</div>',
		get_block_wrapper_attributes( array( 'class' => 'is-justified-' . $justify ) ),
		$icon
	);
}
