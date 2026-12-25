<?php
/**
 * Upload Rules tab: save handler.
 *
 * Goes through admin-post.php and redirects back to the tab with a message.
 * Data format: see includes/upload-rules.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_wpmt_save_upload_rules', 'wpmt_handle_save_upload_rules' );

/**
 * Save the Upload Rules form.
 */
function wpmt_handle_save_upload_rules() {
	wpmt_verify_request( 'wpmt_save_upload_rules' );

	$rules = wpmt_upload_rules_settings();

	// #3: quality. Empty = WordPress default (stored as 0).
	$rules['jpeg_quality'] = wpmt_sanitize_quality( 'jpeg_quality' );
	$rules['webp_quality'] = wpmt_sanitize_quality( 'webp_quality' );

	// #4: large-image limit.
	$mode = isset( $_POST['big_image'] ) ? sanitize_key( wp_unslash( $_POST['big_image'] ) ) : 'default';
	$mode = in_array( $mode, array( 'default', 'custom', 'off' ), true ) ? $mode : 'default';
	$size = isset( $_POST['big_image_limit'] ) ? absint( $_POST['big_image_limit'] ) : 0;
	if ( 'custom' === $mode && 0 === $size ) {
		wpmt_redirect( 'upload-rules', 'rules_error_big_image' );
	}
	$rules['big_image']       = $mode;
	$rules['big_image_limit'] = $size ? $size : 2560;

	// #5: allowed types. Unticked checkboxes are not sent, so "missing" means "blocked".
	$allowed = isset( $_POST['allowed_types'] ) && is_array( $_POST['allowed_types'] )
		? array_map( 'sanitize_text_field', wp_unslash( $_POST['allowed_types'] ) )
		: array();
	$rules['blocked_types'] = array_values( array_diff( array_keys( wpmt_upload_rules_types() ), $allowed ) );

	// #6: maximum file size in MB, 2 decimals.
	$max_size               = isset( $_POST['max_file_size'] ) ? (float) sanitize_text_field( wp_unslash( $_POST['max_file_size'] ) ) : 0;
	$rules['max_file_size'] = max( 0, round( $max_size, 2 ) );

	// #7: dimensions.
	foreach ( array( 'min_width', 'min_height', 'max_width', 'max_height' ) as $key ) {
		$rules[ $key ] = isset( $_POST[ $key ] ) ? absint( $_POST[ $key ] ) : 0;
	}
	// #33: file names, title and alt text on upload.
	// #34: photo metadata.
	foreach ( array( 'clean_names', 'auto_title', 'auto_alt', 'strip_meta', 'strip_keep_copyright' ) as $key ) {
		$rules[ $key ] = ! empty( $_POST[ $key ] );
	}

	if ( ( $rules['max_width'] && $rules['min_width'] > $rules['max_width'] )
		|| ( $rules['max_height'] && $rules['min_height'] > $rules['max_height'] ) ) {
		wpmt_redirect( 'upload-rules', 'rules_error_dims' );
	}

	wpmt_update_setting( 'upload_rules', $rules );

	/**
	 * Fires after the Upload Rules are saved.
	 *
	 * @param array $rules Saved wpmt_settings['upload_rules'].
	 */
	do_action( 'wpmt_upload_rules_saved', $rules );

	wpmt_redirect( 'upload-rules', 'saved' );
}

/**
 * A posted quality field: 1-100, or 0 when empty.
 *
 * @param string $key Field name.
 * @return int
 */
function wpmt_sanitize_quality( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in wpmt_handle_save_upload_rules().
	$value = isset( $_POST[ $key ] ) ? absint( $_POST[ $key ] ) : 0;
	return min( 100, $value );
}
