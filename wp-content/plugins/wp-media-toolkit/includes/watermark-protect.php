<?php
/**
 * Watermark: keep the clean copies (backups) away from visitors (roadmap #39).
 *
 * The clean copies are in uploads/wp-media-toolkit/backups-{random}/{year}/{month}/. The random name stops guessing,
 * but a server that lists folders (e.g. WAMP, some Apache setups) would show it, and then every clean image.
 *
 * - index.php ("Silence is golden") in uploads/wp-media-toolkit/ and in EVERY folder of the backups: a folder address
 *   shows an empty page instead of a list of files. Works on every server.
 * - .htaccess in the backups folder: denies every request (Apache 2.2 and 2.4, LiteSpeed). Nginx and IIS ignore it:
 *   the readme (Help) gives the Nginx rule. The watermark/ folder stays public (its images are shown in the admin).
 *
 * When: every new backup folder at once (wpmt_watermark_protect_path(), called when a backup is made), and existing
 * folders once on admin_init (option 'wpmt_backup_protected' = WPMT_BACKUP_PROTECT_VERSION; retried while it fails).
 * The Watermark tab shows the status (wpmt_watermark_protect_status()) and can test it from the web
 * (admin/watermark-protect.php).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/** Raise to write the protection files into existing folders again (e.g. after changing their content). */
define( 'WPMT_BACKUP_PROTECT_VERSION', 1 );

add_action( 'admin_init', 'wpmt_watermark_protect_existing' );

/**
 * The backups folder (absolute path, no trailing slash). Its name is created on first use.
 *
 * @return string
 */
function wpmt_watermark_backups_root() {
	return wp_normalize_path( wpmt_watermark_dir( wpmt_watermark_backup_folder() ) );
}

/**
 * Content of the .htaccess file in the backups folder.
 *
 * @return string
 */
function wpmt_watermark_protect_htaccess() {
	return "# WP Media Toolkit: clean copies of watermarked images. Never served to visitors.\n"
		. "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
		. "<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n";
}

/**
 * Write a small file if it is missing or different.
 *
 * @param string $path    Path.
 * @param string $content Content.
 * @return bool True when the file is there with this content.
 */
function wpmt_watermark_protect_write( $path, $content ) {
	if ( is_file( $path ) && (string) file_get_contents( $path ) === $content ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
		return true;
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Small local file.
	return false !== @file_put_contents( $path, $content ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Failure is reported by the status.
}

/**
 * Protect one folder of the backups (and the folders above it, up to uploads/wp-media-toolkit/).
 *
 * @param string $dir Absolute path of a folder inside the backups folder (or the backups folder itself).
 * @return bool All files written.
 */
function wpmt_watermark_protect_path( $dir ) {
	$top  = wp_normalize_path( wpmt_watermark_dir() );
	$root = wpmt_watermark_backups_root();
	$dir  = untrailingslashit( wp_normalize_path( $dir ) );
	if ( 0 !== strpos( $dir . '/', $root . '/' ) || false !== strpos( $dir, '..' ) ) {
		return false;
	}

	$ok = wpmt_watermark_protect_write( $root . '/.htaccess', wpmt_watermark_protect_htaccess() );
	$ok = wpmt_watermark_protect_write( $top . '/index.php', "<?php\n// Silence is golden.\n" ) && $ok;
	for ( $folder = $dir; strlen( $folder ) >= strlen( $root ); $folder = dirname( $folder ) ) {
		$ok = wpmt_watermark_protect_write( $folder . '/index.php', "<?php\n// Silence is golden.\n" ) && $ok;
	}
	return $ok;
}

/**
 * Protect every folder of the backups that exists now.
 *
 * @return bool All files written (also true when there is no backups folder yet).
 */
function wpmt_watermark_protect_all() {
	$root = wpmt_watermark_backups_root();
	if ( ! is_dir( $root ) ) {
		return true;
	}
	$ok      = wpmt_watermark_protect_path( $root );
	$folders = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::SELF_FIRST );
	foreach ( $folders as $item ) {
		if ( $item->isDir() ) {
			$ok = wpmt_watermark_protect_write( wp_normalize_path( $item->getPathname() ) . '/index.php', "<?php\n// Silence is golden.\n" ) && $ok;
		}
	}
	return $ok;
}

/**
 * Once (per WPMT_BACKUP_PROTECT_VERSION): protect the folders made before this feature. Retried while it fails.
 */
function wpmt_watermark_protect_existing() {
	if ( (int) get_option( 'wpmt_backup_protected' ) >= WPMT_BACKUP_PROTECT_VERSION || ! current_user_can( wpmt_capability() ) ) {
		return;
	}
	if ( wpmt_watermark_protect_all() ) {
		update_option( 'wpmt_backup_protected', WPMT_BACKUP_PROTECT_VERSION, false );
	}
}

/**
 * Protection status for the Watermark tab.
 *
 * @return array array(
 *     'exists'   => bool   The backups folder exists,
 *     'index'    => bool   index.php in the plugin's folder and in every backup folder,
 *     'htaccess' => bool   .htaccess with the deny rules in the backups folder,
 *     'server'   => string 'apache' (also LiteSpeed), 'nginx', 'iis' or 'other',
 * )
 */
function wpmt_watermark_protect_status() {
	global $is_apache, $is_nginx, $is_iis7, $is_IIS; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- WordPress globals.

	$root   = wpmt_watermark_backups_root();
	$exists = is_dir( $root );
	$index  = is_file( wp_normalize_path( wpmt_watermark_dir() ) . '/index.php' );
	if ( $exists ) {
		$folders = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::SELF_FIRST );
		$index   = $index && is_file( $root . '/index.php' );
		foreach ( $folders as $item ) {
			if ( $item->isDir() && ! is_file( $item->getPathname() . '/index.php' ) ) {
				$index = false;
				break;
			}
		}
	}
	$htaccess = $exists && is_file( $root . '/.htaccess' ) && false !== strpos( (string) file_get_contents( $root . '/.htaccess' ), 'Require all denied' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.

	$server = 'other';
	if ( ! empty( $is_nginx ) ) {
		$server = 'nginx';
	} elseif ( ! empty( $is_apache ) ) {
		$server = 'apache';
	} elseif ( ! empty( $is_iis7 ) || ! empty( $is_IIS ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- WordPress global.
		$server = 'iis';
	}

	return array(
		'exists'   => $exists,
		'index'    => $index,
		'htaccess' => $htaccess,
		'server'   => $server,
	);
}
