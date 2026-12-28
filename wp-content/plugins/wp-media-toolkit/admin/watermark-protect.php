<?php
/**
 * Watermark tab: protection of the clean copies (roadmap #39). Logic: includes/watermark-protect.php.
 * Box: admin/views/parts/watermark-protect.php (end of the Bulk watermark section).
 *
 * admin-post 'wpmt_watermark_protect' (nonce 'wpmt_watermark_protect', wpmt_capability()), field 'do':
 * - 'repair': write the protection files into every backup folder again.
 * - 'test':   repair, then ask the site itself, like a visitor (wp_remote_get, no other site is contacted), for
 *             1. a test file put in the backups folder (open = 200 with the file's random content),
 *             2. the folder uploads/wp-media-toolkit/ (listed = its page names the backups folder).
 *             The test file is deleted right after. Result in option 'wpmt_backup_check'. Only when the admin clicks.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_wpmt_watermark_protect', 'wpmt_handle_watermark_protect' );

/**
 * Handle "Protect now" and "Test from the web".
 */
function wpmt_handle_watermark_protect() {
	wpmt_verify_request( 'wpmt_watermark_protect' );
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
	$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';

	if ( 'test' === $do ) {
		update_option( 'wpmt_backup_check', wpmt_watermark_protect_test(), false );
		wpmt_redirect( 'watermark', 'backup_checked', 'bulk' );
	}
	$ok = wpmt_watermark_protect_all();
	if ( $ok ) {
		update_option( 'wpmt_backup_protected', WPMT_BACKUP_PROTECT_VERSION, false );
	}
	wpmt_redirect( 'watermark', $ok ? 'backup_protected' : 'backup_protect_failed', 'bulk' );
}

/**
 * Test the protection from the web.
 *
 * @return array array( 'time' => int, 'file' => 'blocked'|'open'|'error', 'list' => 'blocked'|'open'|'error',
 *                      'code' => HTTP status of the test file, 'error' => message when a request failed )
 */
function wpmt_watermark_protect_test() {
	$result = array(
		'time'  => time(),
		'file'  => 'error',
		'list'  => 'error',
		'code'  => 0,
		'error' => '',
	);

	$root = wpmt_watermark_backups_root();
	if ( ! wp_mkdir_p( $root ) ) {
		$result['error'] = __( 'The folder for the clean copies could not be created (check file permissions).', 'wp-media-toolkit' );
		return $result;
	}
	wpmt_watermark_protect_all();

	$token = wp_generate_password( 32, false );
	$name  = 'wpmt-check-' . strtolower( wp_generate_password( 10, false ) ) . '.txt';
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Small test file, deleted below.
	if ( false === file_put_contents( $root . '/' . $name, $token ) ) {
		$result['error'] = __( 'The test file could not be written (check file permissions).', 'wp-media-toolkit' );
		return $result;
	}

	$uploads = wp_upload_dir( null, false );
	$base    = trailingslashit( $uploads['baseurl'] ) . 'wp-media-toolkit/';
	$args    = array(
		'timeout'     => 10,
		'redirection' => 0,
		/** This filter is documented in wp-includes/class-wp-http-streams.php (WordPress' own loopback requests). */
		'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter.
	);

	// 1. The test file.
	$response = wp_remote_get( $base . wpmt_watermark_backup_folder() . '/' . $name, $args );
	wp_delete_file( $root . '/' . $name );
	if ( is_wp_error( $response ) ) {
		$result['error'] = $response->get_error_message();
		return $result;
	}
	$result['code'] = (int) wp_remote_retrieve_response_code( $response );
	$result['file'] = 200 === $result['code'] && false !== strpos( (string) wp_remote_retrieve_body( $response ), $token ) ? 'open' : 'blocked';

	// 2. The plugin's folder: a listing would give away the backups folder's name.
	$response = wp_remote_get( $base, $args );
	if ( ! is_wp_error( $response ) ) {
		$body           = (string) wp_remote_retrieve_body( $response );
		$result['list'] = 200 === (int) wp_remote_retrieve_response_code( $response ) && false !== strpos( $body, wpmt_watermark_backup_folder() ) ? 'open' : 'blocked';
	}
	return $result;
}

/**
 * Nginx rule for the Help text and the box: the backups folder's address path, with any folder name.
 *
 * @return string
 */
function wpmt_watermark_protect_nginx_rule() {
	$uploads = wp_upload_dir( null, false );
	$path    = (string) wp_parse_url( $uploads['baseurl'], PHP_URL_PATH );
	return 'location ^~ ' . trailingslashit( $path ) . "wp-media-toolkit/backups- {\n    deny all;\n}";
}
