<?php
/**
 * SVG & Icons tab: form handlers (upload icons, sets, bulk move/delete, SVG setting) and the tab's script.
 * Logic: includes/icons.php, includes/svg.php. Export/import: admin/icons-io.php.
 *
 * Every handler: nonce + wpmt_capability(); adding SVG icons also needs wpmt_svg_capability() (administrators).
 * Results with a list (e.g. "12 added, 2 refused: why", and what was cleaned in each SVG) are kept for one
 * page view in a per-user transient and shown by wpmt_icons_render_report().
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_wpmt_icons_upload', 'wpmt_handle_icons_upload' );
add_action( 'admin_post_wpmt_icons_set_add', 'wpmt_handle_icons_set_add' );
add_action( 'admin_post_wpmt_icons_set_rename', 'wpmt_handle_icons_set_rename' );
add_action( 'admin_post_wpmt_icons_set_delete', 'wpmt_handle_icons_set_delete' );
add_action( 'admin_post_wpmt_icons_bulk', 'wpmt_handle_icons_bulk' );
add_action( 'admin_post_wpmt_save_svg', 'wpmt_handle_save_svg' );
add_action( 'admin_enqueue_scripts', 'wpmt_icons_assets' );

/**
 * The set chosen in a form: an existing set ID, or a new set by name (created).
 *
 * @return int|WP_Error Term ID.
 */
function wpmt_icons_posted_set() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Callers verify the request first.
	$choice = isset( $_POST['set'] ) ? sanitize_text_field( wp_unslash( $_POST['set'] ) ) : '';
	if ( 'new' === $choice ) {
		return wpmt_icons_set_by_name( isset( $_POST['new_set'] ) ? sanitize_text_field( wp_unslash( $_POST['new_set'] ) ) : '' );
	}
	// phpcs:enable
	$term = get_term( absint( $choice ), WPMT_ICON_TAX );
	return $term && ! is_wp_error( $term ) ? (int) $term->term_id : new WP_Error( 'wpmt_set', __( 'Please choose an icon set.', 'wp-media-toolkit' ) );
}

/**
 * Upload icons (several files at once) into a set.
 */
function wpmt_handle_icons_upload() {
	wpmt_verify_request( 'wpmt_icons_upload' );

	$set_id = wpmt_icons_posted_set();
	if ( is_wp_error( $set_id ) ) {
		wpmt_icons_save_report( 0, array( '' => $set_id->get_error_message() ) );
		wpmt_redirect( 'icons', '', 'library' );
	}

	$added   = 0;
	$refused = array();
	$cleaned = array();
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified above; each file is checked below.
	$files = isset( $_FILES['icons'] ) && is_array( $_FILES['icons']['name'] ) ? $_FILES['icons'] : array( 'name' => array() );

	foreach ( array_keys( $files['name'] ) as $i ) {
		$name = sanitize_file_name( (string) $files['name'][ $i ] );
		if ( '' === $name ) {
			continue;
		}
		if ( UPLOAD_ERR_OK !== (int) $files['error'][ $i ] || ! is_uploaded_file( $files['tmp_name'][ $i ] ) ) {
			$refused[ $name ] = __( 'The upload failed (the file may be larger than the server allows).', 'wp-media-toolkit' );
			continue;
		}
		if ( wpmt_svg_is_svg_name( $name ) && ! current_user_can( wpmt_svg_capability() ) ) {
			$refused[ $name ] = __( 'Only administrators can add SVG files.', 'wp-media-toolkit' );
			continue;
		}
		$result = wpmt_icons_add_file( $files['tmp_name'][ $i ], $name, $set_id );
		if ( is_wp_error( $result ) ) {
			$refused[ $name ] = $result->get_error_message();
		} else {
			$added++;
			$cleaned[ $name ] = wpmt_svg_attachment_report_lines( $result );
		}
	}

	wpmt_icons_save_report( $added, $refused, array_filter( $cleaned ) );
	wp_safe_redirect( add_query_arg( 'icon_set', $set_id, wpmt_tab_url( 'icons', 'library' ) ) );
	exit;
}

/**
 * Create a set.
 */
function wpmt_handle_icons_set_add() {
	wpmt_verify_request( 'wpmt_icons_set_add' );
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
	$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$id   = wpmt_icons_set_by_name( $name );
	wpmt_redirect( 'icons', is_wp_error( $id ) ? 'icons_error_set_name' : 'icons_set_added', 'sets' );
}

/**
 * Rename a set (its name only; the folder and the icon addresses stay the same).
 */
function wpmt_handle_icons_set_rename() {
	wpmt_verify_request( 'wpmt_icons_set_rename' );
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
	$id   = isset( $_POST['set_id'] ) ? absint( $_POST['set_id'] ) : 0;
	$name = isset( $_POST['name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['name'] ) ) ) : '';
	// phpcs:enable
	$taken = $name ? get_term_by( 'name', $name, WPMT_ICON_TAX ) : false;
	if ( '' === $name || ( $taken && (int) $taken->term_id !== $id ) ) {
		wpmt_redirect( 'icons', 'icons_error_set_name', 'sets' );
	}
	wp_update_term( $id, WPMT_ICON_TAX, array( 'name' => mb_substr( $name, 0, 100 ) ) );
	wpmt_redirect( 'icons', 'icons_set_renamed', 'sets' );
}

/**
 * Delete a set and its icons.
 */
function wpmt_handle_icons_set_delete() {
	wpmt_verify_request( 'wpmt_icons_set_delete' );
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
	wpmt_icons_delete_set( isset( $_POST['set_id'] ) ? absint( $_POST['set_id'] ) : 0 );
	wpmt_redirect( 'icons', 'icons_set_deleted', 'sets' );
}

/**
 * Move the ticked icons to another set, or delete them.
 */
function wpmt_handle_icons_bulk() {
	wpmt_verify_request( 'wpmt_icons_bulk' );
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
	$ids    = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? array_map( 'absint', wp_unslash( $_POST['ids'] ) ) : array();
	$action = isset( $_POST['bulk'] ) ? sanitize_text_field( wp_unslash( $_POST['bulk'] ) ) : '';
	$back   = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : '';
	// phpcs:enable
	$ids  = array_filter( $ids, 'wpmt_icons_is_icon' );
	$back = $back ? $back : wpmt_tab_url( 'icons', 'library' );

	if ( 'delete' === $action ) {
		foreach ( $ids as $id ) {
			wp_delete_attachment( $id, true );
		}
		wp_safe_redirect( add_query_arg( 'wpmt_msg', 'icons_deleted', $back ) );
		exit;
	}
	if ( 0 === strpos( $action, 'move-' ) ) {
		$term = get_term( absint( substr( $action, 5 ) ), WPMT_ICON_TAX );
		if ( $term && ! is_wp_error( $term ) ) {
			foreach ( $ids as $id ) {
				wp_set_object_terms( $id, (int) $term->term_id, WPMT_ICON_TAX );
			}
			wp_safe_redirect( add_query_arg( 'wpmt_msg', 'icons_moved', $back ) );
			exit;
		}
	}
	wp_safe_redirect( $back );
	exit;
}

/**
 * Save the SVG setting.
 */
function wpmt_handle_save_svg() {
	wpmt_verify_request( 'wpmt_save_svg' );
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
	wpmt_update_setting( 'svg', wpmt_sanitize_svg_settings( array( 'enabled' => ! empty( $_POST['enabled'] ) ) ) );
	wpmt_redirect( 'icons', 'saved', 'svg' );
}

/**
 * Keep the result of an upload or import for the next page view.
 *
 * @param int   $added   Icons added.
 * @param array $refused File name => reason.
 * @param array $cleaned File name => what was cleaned (string[]), SVG files only.
 */
function wpmt_icons_save_report( $added, $refused, $cleaned = array() ) {
	set_transient(
		'wpmt_icons_report_' . get_current_user_id(),
		array(
			'added'   => (int) $added,
			'refused' => $refused,
			'cleaned' => $cleaned,
		),
		5 * MINUTE_IN_SECONDS
	);
}

/**
 * Print (once) the result kept by wpmt_icons_save_report().
 */
function wpmt_icons_render_report() {
	$key    = 'wpmt_icons_report_' . get_current_user_id();
	$report = get_transient( $key );
	if ( ! is_array( $report ) ) {
		return;
	}
	delete_transient( $key );

	$type = $report['refused'] ? ( $report['added'] ? 'warning' : 'error' ) : 'success';
	echo '<div class="notice notice-' . esc_attr( $type ) . ' inline wpmt-report"><p>';
	printf(
		/* translators: %s: number of icons. */
		esc_html( _n( '%s icon added.', '%s icons added.', $report['added'], 'wp-media-toolkit' ) ),
		esc_html( number_format_i18n( $report['added'] ) )
	);
	if ( $report['refused'] ) {
		echo ' ' . esc_html(
			sprintf(
				/* translators: %s: number of files. */
				_n( '%s file was not added:', '%s files were not added:', count( $report['refused'] ), 'wp-media-toolkit' ),
				number_format_i18n( count( $report['refused'] ) )
			)
		);
	}
	echo '</p>';
	if ( $report['refused'] ) {
		echo '<ul>';
		foreach ( array_slice( $report['refused'], 0, 50, true ) as $name => $reason ) {
			echo '<li>' . ( '' !== (string) $name ? '<strong>' . esc_html( $name ) . '</strong>: ' : '' ) . esc_html( $reason ) . '</li>';
		}
		echo '</ul>';
	}
	if ( ! empty( $report['cleaned'] ) ) {
		echo '<details class="wpmt-svg-cleaned"><summary>' . esc_html(
			sprintf(
				/* translators: %s: number of SVG files. */
				_n( 'What was cleaned in %s SVG file', 'What was cleaned in %s SVG files', count( $report['cleaned'] ), 'wp-media-toolkit' ),
				number_format_i18n( count( $report['cleaned'] ) )
			)
		) . '</summary><ul>';
		foreach ( array_slice( $report['cleaned'], 0, 100, true ) as $name => $lines ) {
			echo '<li><strong>' . esc_html( $name ) . '</strong>: ' . esc_html( implode( '; ', (array) $lines ) ) . '</li>';
		}
		echo '</ul></details>';
	}
	echo '</div>';
}

/**
 * Script for the SVG & Icons tab: file preview before upload, copy buttons, select all.
 *
 * @param string $hook Current admin page hook.
 */
function wpmt_icons_assets( $hook ) {
	if ( 'media_page_' . WPMT_PAGE !== $hook || 'icons' !== wpmt_current_tab() ) {
		return;
	}
	wp_enqueue_script( 'wpmt-icons', WPMT_URL . 'admin/js/icons.js', array(), WPMT_VERSION, true );
	wp_localize_script(
		'wpmt-icons',
		'wpmtIcons',
		array(
			'types'    => array_keys( wpmt_icons_types() ),
			'maxBytes' => WPMT_SVG_MAX_BYTES,
			'i18n'     => array(
				'copied'        => __( 'Copied!', 'wp-media-toolkit' ),
				'copyFailed'    => __( 'Could not copy', 'wp-media-toolkit' ),
				'badType'       => __( 'Not accepted: only SVG, PNG, JPEG and WebP', 'wp-media-toolkit' ),
				'tooBig'        => __( 'Too large (max 2 MB)', 'wp-media-toolkit' ),
				'svgNote'       => __( 'Checked for security when uploaded', 'wp-media-toolkit' ),
				'confirmDelete' => __( 'Delete the selected icons? Their files are deleted too. This cannot be undone.', 'wp-media-toolkit' ),
			),
		)
	);
}
