<?php
/**
 * Folders in the Media Library list (roadmap #25). The taxonomy: includes/folders.php.
 *
 * - WordPress adds the "Folders" column (show_admin_column).
 * - Filter dropdown "All folders" / "No folder" / each folder (indented). A folder shows only its own files, not those of
 *   its sub-folders (WordPress would include them): the query var is turned into our own tax query on upload.php.
 * - Bulk actions "Move to folder": one entry per folder plus "No folder" (no JavaScript; WordPress checked its bulk nonce).
 * - Media > Folders (WordPress' screen): a short explanation; Description column hidden, count column named "Files".
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/** Most folders listed in the Bulk actions menu. */
define( 'WPMT_FOLDER_BULK_MAX', 100 );

/** Filter value for files without a folder. */
define( 'WPMT_FOLDER_NONE', '__none' );

add_action( 'restrict_manage_posts', 'wpmt_folders_filter_dropdown', 11, 2 );
add_action( 'pre_get_posts', 'wpmt_folders_filter_query' );
add_filter( 'bulk_actions-upload', 'wpmt_folders_bulk_actions', 25 );
add_filter( 'handle_bulk_actions-upload', 'wpmt_folders_handle_bulk', 10, 3 );
add_action( 'admin_notices', 'wpmt_folders_bulk_notice' );
add_filter( 'removable_query_args', 'wpmt_folders_removable_args' );
add_action( WPMT_FOLDER_TAX . '_pre_add_form', 'wpmt_folders_screen_intro' );
add_action( 'wpmt_screen_notices', 'wpmt_folders_note' );
add_filter( 'manage_edit-' . WPMT_FOLDER_TAX . '_columns', 'wpmt_folders_screen_columns' );

/**
 * The folder filter's current value: a folder slug, WPMT_FOLDER_NONE or ''.
 *
 * @return string
 */
function wpmt_folders_filter_value() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
	$value = isset( $_GET[ WPMT_FOLDER_TAX ] ) ? sanitize_title( wp_unslash( $_GET[ WPMT_FOLDER_TAX ] ) ) : '';
	// sanitize_title() keeps the underscores of "__none".
	return $value;
}

/**
 * Folder dropdown above the Media Library list.
 *
 * @param string $post_type Post type of the list.
 * @param string $which     'top' or 'bottom'.
 */
function wpmt_folders_filter_dropdown( $post_type, $which = 'top' ) {
	if ( 'attachment' !== $post_type || 'top' !== $which || ! current_user_can( wpmt_capability() ) ) {
		return;
	}
	$tree = wpmt_folders_tree();
	if ( ! $tree ) {
		return;
	}
	$current = wpmt_folders_filter_value();
	echo '<label for="wpmt-folder-filter" class="screen-reader-text">' . esc_html__( 'Filter by folder', 'wp-media-toolkit' ) . '</label>';
	echo '<select name="' . esc_attr( WPMT_FOLDER_TAX ) . '" id="wpmt-folder-filter">';
	echo '<option value="">' . esc_html__( 'All folders', 'wp-media-toolkit' ) . '</option>';
	echo '<option value="' . esc_attr( WPMT_FOLDER_NONE ) . '"' . selected( $current, WPMT_FOLDER_NONE, false ) . '>' . esc_html__( 'No folder', 'wp-media-toolkit' ) . '</option>';
	foreach ( $tree as $item ) {
		printf(
			'<option value="%1$s"%2$s>%3$s (%4$s)</option>',
			esc_attr( $item['term']->slug ),
			selected( $current, $item['term']->slug, false ),
			esc_html( wpmt_folder_label( $item ) ),
			esc_html( number_format_i18n( (int) $item['term']->count ) )
		);
	}
	echo '</select>';
}

/**
 * Media Library list: a folder shows its own files only; "No folder" shows files without one.
 *
 * @param WP_Query $query Query.
 */
function wpmt_folders_filter_query( $query ) {
	global $pagenow;
	if ( ! is_admin() || ! $query->is_main_query() || 'upload.php' !== $pagenow ) {
		return;
	}
	$value = (string) $query->get( WPMT_FOLDER_TAX );
	if ( '' === $value ) {
		return;
	}
	if ( WPMT_FOLDER_NONE === $value ) {
		$clause = array(
			'taxonomy' => WPMT_FOLDER_TAX,
			'operator' => 'NOT EXISTS',
		);
	} else {
		$term = get_term_by( 'slug', sanitize_title( $value ), WPMT_FOLDER_TAX );
		if ( ! $term instanceof WP_Term ) {
			return; // WordPress' own query finds nothing for an unknown folder.
		}
		$clause = array(
			'taxonomy'         => WPMT_FOLDER_TAX,
			'field'            => 'term_id',
			'terms'            => (int) $term->term_id,
			'include_children' => false,
		);
	}
	$query->set( WPMT_FOLDER_TAX, '' );
	$tax_query   = $query->get( 'tax_query' ); // '' when not set: (array) '' would add an empty entry.
	$tax_query   = is_array( $tax_query ) ? $tax_query : array();
	$tax_query[] = $clause;
	$query->set( 'tax_query', $tax_query );
}

/**
 * Bulk actions: a "Move to folder" menu group.
 *
 * @param array $actions Bulk actions.
 * @return array
 */
function wpmt_folders_bulk_actions( $actions ) {
	if ( ! current_user_can( wpmt_capability() ) ) {
		return $actions;
	}
	$tree = array_slice( wpmt_folders_tree(), 0, WPMT_FOLDER_BULK_MAX );
	if ( ! $tree ) {
		return $actions;
	}
	$move = array();
	foreach ( $tree as $item ) {
		/* translators: %s: folder name (sub-folders start with dashes). */
		$move[ 'wpmt_folder_move-' . $item['term']->term_id ] = sprintf( __( 'Move to: %s', 'wp-media-toolkit' ), wpmt_folder_label( $item ) );
	}
	$move['wpmt_folder_move-0'] = __( 'Remove from folder', 'wp-media-toolkit' );

	$actions[ __( 'Folders', 'wp-media-toolkit' ) ] = $move;
	return $actions;
}

/**
 * Move the selected files to a folder (or out of their folder).
 *
 * @param string $redirect Where to go back.
 * @param string $action   Chosen action.
 * @param int[]  $ids      Selected attachment IDs.
 * @return string
 */
function wpmt_folders_handle_bulk( $redirect, $action, $ids ) {
	if ( ! preg_match( '/^wpmt_folder_move-(\d+)$/', (string) $action, $match ) || ! current_user_can( wpmt_capability() ) ) {
		return $redirect;
	}
	$folder = (int) $match[1];
	if ( $folder && ! get_term( $folder, WPMT_FOLDER_TAX ) instanceof WP_Term ) {
		return $redirect;
	}
	$done    = 0;
	$skipped = 0;
	foreach ( array_map( 'absint', (array) $ids ) as $id ) {
		if ( ! wpmt_folder_can_hold( $id ) || ! current_user_can( 'edit_post', $id ) || ! wpmt_folder_set( $id, $folder ) ) {
			$skipped++;
			continue;
		}
		$done++;
	}
	return add_query_arg(
		array(
			'wpmt_folder_moved'   => $folder,
			'wpmt_folder_done'    => $done,
			'wpmt_folder_skipped' => $skipped,
		),
		$redirect
	);
}

/**
 * Message after a bulk move.
 */
function wpmt_folders_bulk_notice() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only message after a redirect.
	$screen = get_current_screen();
	if ( ! $screen || 'upload' !== $screen->id || ! isset( $_GET['wpmt_folder_moved'] ) ) {
		return;
	}
	$folder  = absint( $_GET['wpmt_folder_moved'] );
	$done    = isset( $_GET['wpmt_folder_done'] ) ? absint( $_GET['wpmt_folder_done'] ) : 0;
	$skipped = isset( $_GET['wpmt_folder_skipped'] ) ? absint( $_GET['wpmt_folder_skipped'] ) : 0;
	// phpcs:enable
	$term = $folder ? get_term( $folder, WPMT_FOLDER_TAX ) : null;
	if ( $folder && ! $term instanceof WP_Term ) {
		return;
	}
	$text = $term
		/* translators: 1: number of files, 2: folder name. */
		? sprintf( _n( '%1$s file moved to “%2$s”.', '%1$s files moved to “%2$s”.', $done, 'wp-media-toolkit' ), number_format_i18n( $done ), $term->name )
		/* translators: %s: number of files. */
		: sprintf( _n( '%s file removed from its folder.', '%s files removed from their folders.', $done, 'wp-media-toolkit' ), number_format_i18n( $done ) );
	if ( $skipped ) {
		/* translators: %s: number of items. */
		$text .= ' ' . sprintf( _n( '%s item skipped (a library icon, or you can\'t edit it).', '%s items skipped (library icons, or you can\'t edit them).', $skipped, 'wp-media-toolkit' ), number_format_i18n( $skipped ) );
	}
	printf( '<div class="notice notice-success is-dismissible wpmt-msg"><p>%s</p></div>', esc_html( $text ) );
}

/**
 * Keep the message's arguments out of the address after it is shown.
 *
 * @param string[] $args Removable query arguments.
 * @return string[]
 */
function wpmt_folders_removable_args( $args ) {
	return array_merge( $args, array( 'wpmt_folder_moved', 'wpmt_folder_done', 'wpmt_folder_skipped' ) );
}

/**
 * Short explanation above "Add new folder" on Media > Folders.
 */
function wpmt_folders_screen_intro() {
	echo '<p>' . esc_html__( 'Choose a parent folder to put a folder inside another one. Each file is in one folder at most.', 'wp-media-toolkit' ) . '</p>';
	echo '<p>' . esc_html__( 'Move files in Media > Library (list view): select them and choose "Move to: …" in Bulk actions, or choose the folder on a file\'s edit screen. Deleting a folder never deletes its files.', 'wp-media-toolkit' ) . '</p>';
}

/**
 * Note at the top of Media > Folders, full width under the heading (admin/admin.php wpmt_quiet_screen_notices()).
 * Owner (2026-12-28): say clearly that these are not folders on the server, so no admin is confused.
 *
 * @param WP_Screen|null $screen Current screen.
 */
function wpmt_folders_note( $screen ) {
	if ( ! $screen || 'edit-tags' !== $screen->base || WPMT_FOLDER_TAX !== $screen->taxonomy ) {
		return;
	}
	echo '<div class="notice notice-info wpmt-msg wpmt-folders-note">';
	echo '<p><strong>' . esc_html__( 'These folders are labels, not real folders on the server.', 'wp-media-toolkit' ) . '</strong></p>';
	echo '<p>' . esc_html__( 'They only help you sort and find files here in the admin. Putting a file in a folder never moves it: it stays in the uploads folder (for example uploads/2026/12/) with the same address forever.', 'wp-media-toolkit' ) . '</p>';
	echo '<p>' . esc_html__( 'Why: moving a file changes its address. That would break the images and links already used in your posts and pages, the image\'s sizes and WebP copies, its watermark backup, and links from other sites and search engines.', 'wp-media-toolkit' ) . '</p>';
	echo '</div>';
}

/**
 * Columns of Media > Folders: no Description; the count column is named "Files".
 *
 * @param array $columns Columns.
 * @return array
 */
function wpmt_folders_screen_columns( $columns ) {
	unset( $columns['description'] );
	if ( isset( $columns['posts'] ) ) {
		$columns['posts'] = __( 'Files', 'wp-media-toolkit' );
	}
	return $columns;
}
