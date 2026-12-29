<?php
/**
 * File writing helpers: private folders, atomic writes and backups.
 *
 * @package WP_Environment_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Filesystem helpers.
 */
final class WPEM_Files {

	/** Backups kept per kind (.env, wp-config.php). */
	const KEEP_BACKUPS = 20;

	/**
	 * Creates a folder and any missing parents (at most three levels), each with an empty
	 * index.php. The topmost new folder also gets a deny-all .htaccess.
	 *
	 * @param string $dir Folder.
	 * @return true|WP_Error
	 */
	public static function ensure_dir( $dir ) {
		$access = WPEM_Paths::check_access( $dir );
		if ( ! $access['ok'] && 'missing' !== $access['code'] ) {
			return new WP_Error( 'wpem_access', $access['message'] . ' ' . $access['fix'] );
		}

		$missing = array();
		for ( $d = $dir; ! @is_dir( $d ) && count( $missing ) < 4; $d = dirname( $d ) ) {
			$missing[] = $d;
		}
		if ( count( $missing ) > 3 ) {
			return new WP_Error( 'wpem_no_parent', sprintf( /* translators: %s: file or folder path */ __( 'The folder %s does not exist.', 'wp-environment-manager' ), dirname( end( $missing ) ) ) );
		}

		foreach ( array_reverse( $missing ) as $i => $new ) {
			if ( @is_link( $new ) ) {
				return new WP_Error( 'wpem_symlink', sprintf( /* translators: %s: file or folder path */ __( '%s is a symbolic link; refusing to use it.', 'wp-environment-manager' ), $new ) );
			}
			if ( ! @mkdir( $new, 0750 ) && ! @is_dir( $new ) ) {
				return new WP_Error(
					'wpem_mkdir',
					sprintf( /* translators: 1: folder path, 2: parent folder path */ __( 'Could not create %1$s. Make sure PHP may write to %2$s, or set WPEM_PRIVATE_DIR to a folder it can write to.', 'wp-environment-manager' ), $new, dirname( $new ) )
				);
			}
			if ( 0 === $i ) {
				self::protect( $new );
			}
		}

		if ( @is_link( $dir ) ) {
			return new WP_Error( 'wpem_symlink', sprintf( /* translators: %s: file or folder path */ __( '%s is a symbolic link; refusing to use it.', 'wp-environment-manager' ), $dir ) );
		}
		foreach ( array_merge( array( $dir ), $missing ) as $d ) {
			@chmod( $d, 0750 );
			if ( ! @file_exists( $d . '/index.php' ) ) {
				@file_put_contents( $d . '/index.php', "<?php\n// Silence is golden.\n" );
			}
		}
		return true;
	}

	/**
	 * Adds a deny-all .htaccess (Apache/LiteSpeed). Nginx ignores it, which is why files
	 * inside the web root are also stored as PHP-protected .php files.
	 *
	 * @param string $dir Folder.
	 */
	public static function protect( $dir ) {
		$file = $dir . '/.htaccess';
		if ( @file_exists( $file ) ) {
			return;
		}
		@file_put_contents(
			$file,
			"# Private files: never serve anything from this folder.\n"
			. "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
			. "<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n"
		);
	}

	/**
	 * Writes a file through a temporary file and a rename, so readers never see half a file.
	 * An existing file keeps its permissions; a new one gets $mode.
	 *
	 * @param string $path     Target.
	 * @param string $contents Contents.
	 * @param int    $mode     Permissions for a new file.
	 * @return true|WP_Error
	 */
	public static function atomic_write( $path, $contents, $mode = 0640 ) {
		if ( @is_link( $path ) ) {
			return new WP_Error( 'wpem_symlink', sprintf( /* translators: %s: file or folder path */ __( '%s is a symbolic link; refusing to replace it.', 'wp-environment-manager' ), $path ) );
		}
		$exists = @file_exists( $path );
		if ( $exists && ! @is_writable( $path ) ) {
			return new WP_Error( 'wpem_not_writable', sprintf( /* translators: %s: file or folder path */ __( '%s is not writable by PHP.', 'wp-environment-manager' ), $path ) );
		}

		$tmp    = dirname( $path ) . '/.wpem-' . bin2hex( random_bytes( 6 ) ) . '.tmp.php';
		$handle = @fopen( $tmp, 'xb' );
		if ( ! $handle ) {
			return new WP_Error( 'wpem_tmp', sprintf( /* translators: %s: file or folder path */ __( 'Could not create a temporary file in %s.', 'wp-environment-manager' ), dirname( $path ) ) );
		}
		$written = fwrite( $handle, $contents );
		fflush( $handle );
		fclose( $handle );
		if ( strlen( $contents ) !== $written ) {
			@unlink( $tmp );
			return new WP_Error( 'wpem_write', sprintf( /* translators: %s: file or folder path */ __( 'Could not write %s (disk full?).', 'wp-environment-manager' ), $path ) );
		}
		@chmod( $tmp, $exists ? ( fileperms( $path ) & 0777 ) : $mode );

		if ( ! @rename( $tmp, $path ) ) {
			// Windows refuses to replace a file another process has open; write in place instead.
			$ok = false !== @file_put_contents( $path, $contents, LOCK_EX );
			@unlink( $tmp );
			if ( ! $ok ) {
				return new WP_Error( 'wpem_replace', sprintf( /* translators: %s: file or folder path */ __( 'Could not replace %s.', 'wp-environment-manager' ), $path ) );
			}
		}

		clearstatcache( true, $path );
		if ( function_exists( 'opcache_invalidate' ) ) {
			@opcache_invalidate( $path, true );
		}
		return true;
	}

	/**
	 * Copies a file into the backup folder and keeps only the newest KEEP_BACKUPS.
	 * Inside the web root the copy is stored as .php with the PHP_GUARD line first, so a
	 * browser request for it prints nothing.
	 *
	 * @param string $src    File to copy.
	 * @param string $dir    Backup folder.
	 * @param string $prefix File name prefix.
	 * @param string $suffix File name suffix (outside the web root).
	 * @return string|WP_Error Backup path.
	 */
	public static function backup( $src, $dir, $prefix, $suffix ) {
		$ok = self::ensure_dir( $dir );
		if ( is_wp_error( $ok ) ) {
			return $ok;
		}
		$public = WPEM_Paths::is_public( $dir );
		$dest   = $dir . '/' . $prefix . '-' . gmdate( 'Ymd-His' ) . '-' . bin2hex( random_bytes( 3 ) ) . ( $public ? '.php' : $suffix );

		$data = @file_get_contents( $src );
		if ( false === $data ) {
			return new WP_Error( 'wpem_backup', sprintf( /* translators: %s: file or folder path */ __( 'Could not read %s to back it up; nothing was changed.', 'wp-environment-manager' ), $src ) );
		}
		if ( $public && ! WPEM_Dotenv::has_guard( $data ) ) {
			$data = WPEM_Dotenv::PHP_GUARD . "\n" . $data;
		}
		if ( false === @file_put_contents( $dest, $data ) ) {
			return new WP_Error( 'wpem_backup', sprintf( /* translators: %s: file or folder path */ __( 'Could not write a backup of %s; nothing was changed.', 'wp-environment-manager' ), $src ) );
		}
		@chmod( $dest, 0640 );

		$all = self::list_backups( $dir, $prefix );
		if ( count( $all ) > self::KEEP_BACKUPS ) {
			foreach ( array_slice( $all, self::KEEP_BACKUPS ) as $old ) {
				@unlink( $old );
			}
		}
		return $dest;
	}

	/**
	 * Backups of one kind, newest first.
	 *
	 * @param string $dir    Backup folder.
	 * @param string $prefix "env" or "wp-config".
	 * @return string[]
	 */
	public static function list_backups( $dir, $prefix ) {
		$all = WPEM_Paths::open_basedir_allows( $dir ) ? @glob( $dir . '/' . $prefix . '-[0-9]*' ) : array();
		$all = is_array( $all ) ? $all : array();
		rsort( $all );
		return $all;
	}
}
