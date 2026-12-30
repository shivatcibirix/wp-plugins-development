<?php
/*
 * Tweak Name: Visual editor for category descriptions
 * Group: Editor
 * Description: Replaces the plain Description box with an editor (bold, headings, lists, links, images) when you add or edit a category.
 *
 * Contents: 1. saving (allowed HTML), 2. loading on the category screens, 3. CSS, 4. JavaScript.
 * Details: docs/features/category-editor.md
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_enqueue_scripts', 'wptw_category_editor_assets' );
add_action( 'init', 'wptw_category_editor_allow_html', 1000 );

/**
 * Let category descriptions use the same safe HTML as posts. Every other taxonomy keeps its current rule.
 *
 * The current rule is one of these:
 * - wp_filter_kses: WordPress's own; removes headings, lists and images.
 * - wp_kses_post: set by Rank Math (on "init", priority 999, so this runs after it). It is not made for
 *   the slashed text used here and breaks links and images: src="a.jpg" becomes src="&quot;a.jpg&quot;".
 */
function wptw_category_editor_allow_html() {
	foreach ( array( 'wp_filter_kses', 'wp_kses_post' ) as $rule ) {
		if ( ! remove_filter( 'pre_term_description', $rule ) ) {
			continue;
		}
		add_filter(
			'pre_term_description',
			function ( $description, $taxonomy = '' ) use ( $rule ) {
				return 'category' === $taxonomy ? wp_filter_post_kses( $description ) : $rule( $description );
			},
			10,
			2
		);
	}
}

/**
 * Load the editor on the category screens only.
 */
function wptw_category_editor_assets() {
	$screen = get_current_screen();
	if ( ! $screen || 'category' !== $screen->taxonomy || ! in_array( $screen->base, array( 'edit-tags', 'term' ), true ) ) {
		return;
	}

	$can_upload = current_user_can( 'upload_files' );
	if ( $can_upload ) {
		wp_enqueue_media();
	}
	wp_enqueue_editor();

	// No files of their own (src false): the CSS and JavaScript are the two functions below.
	wp_register_style( 'wptw-category-editor', false, array(), WPTW_VERSION );
	wp_enqueue_style( 'wptw-category-editor' );
	wp_add_inline_style( 'wptw-category-editor', wptw_category_editor_css() );

	$options = array(
		'visual' => user_can_richedit(), // False when the user has turned the visual editor off in their profile.
		'media'  => $can_upload,
	);
	wp_register_script( 'wptw-category-editor', false, array( 'jquery', 'editor' ), WPTW_VERSION, true );
	wp_enqueue_script( 'wptw-category-editor' );
	wp_add_inline_script( 'wptw-category-editor', 'var wptwCategoryEditor = ' . wp_json_encode( $options ) . ';' );
	wp_add_inline_script( 'wptw-category-editor', wptw_category_editor_js() );
}

/**
 * CSS of the category screens.
 *
 * @return string
 */
function wptw_category_editor_css() {
	ob_start();
	?>
/* WordPress stretches every input in these forms; keep the editor's own buttons small. */
.term-description-wrap .quicktags-toolbar input.ed_button {
	width: auto;
}

.term-description-wrap .wp-editor-container textarea.wp-editor-area,
.term-description-wrap .wp-editor-container textarea {
	width: 100%;
	min-height: 200px;
	border: 0;
	box-shadow: none;
}

#addtag .term-description-wrap .wp-editor-wrap {
	max-width: 95%;
}
	<?php
	return ob_get_clean();
}

/**
 * JavaScript of the category screens.
 *
 * Add form (#tag-description): WordPress saves it in the background, so the editor's text is
 * copied to the box before saving, and the editor is emptied after a category is added.
 * Edit form (#description): a normal form; the editor copies its text by itself.
 *
 * @return string
 */
function wptw_category_editor_js() {
	ob_start();
	?>
( function ( $ ) {
	'use strict';

	var options = window.wptwCategoryEditor || {};

	$( function () {
		var box = document.getElementById( 'tag-description' ) || document.getElementById( 'description' );
		var button = document.getElementById( 'submit' );

		if ( ! box || 'TEXTAREA' !== box.tagName || ! window.wp || ! window.wp.editor || ! window.wp.editor.initialize ) {
			return;
		}

		window.wp.editor.initialize( box.id, {
			tinymce: options.visual ? {
				wpautop: true, // Same line break handling as the post editor; keeps old plain text readable.
				height: 200,
				toolbar1: 'formatselect,bold,italic,bullist,numlist,blockquote,alignleft,aligncenter,alignright,link,undo,redo'
			} : false,
			quicktags: true,
			mediaButtons: !! options.media
		} );

		if ( 'tag-description' !== box.id || ! button ) {
			return;
		}

		// "true" = run before WordPress's own click handler, which reads the form.
		button.addEventListener( 'click', function () {
			if ( window.tinymce ) {
				window.tinymce.triggerSave();
			}
		}, true );

		$( document ).on( 'ajaxSuccess', function ( event, xhr, settings ) {
			var isAdd = 'string' === typeof settings.data && /(^|&)action=add-tag(&|$)/.test( settings.data );
			var editor = window.tinymce && window.tinymce.get( box.id );

			// On an error (e.g. no name) keep the text, so nothing is lost.
			if ( ! isAdd || ! xhr.responseText || -1 !== xhr.responseText.indexOf( '<wp_error' ) ) {
				return;
			}
			box.value = '';
			if ( editor ) {
				editor.setContent( '' );
			}
		} );
	} );
}( jQuery ) );
	<?php
	return ob_get_clean();
}
