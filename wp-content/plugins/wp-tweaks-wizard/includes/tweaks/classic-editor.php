<?php
/*
 * Tweak Name: Classic editor
 * Group: Editor
 * Description: Uses the classic editor instead of the block editor for posts and pages. Content made with blocks stays, but is harder to edit.
 *
 * Details: docs/features/classic-editor.md
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'use_block_editor_for_post', '__return_false', 100 );
