<?php
/**
 * Works out where the private folder, the .env file and wp-config.php are.
 *
 * @package WP_Environment_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Path helpers. Nothing is hard-coded: the private folder is found from the web root.
 *
 * Storage modes (chosen at setup, recorded in the wp-config.php block):
 *   outside  wp-private/ in a folder above the web root (preferred)
 *   inside   wp-content/wpem-private-<random>/, files stored as PHP-protected .env.php
 *   env      no files; settings come from server environment variables
 */
final class WPEM_Paths {

	/** Name of the private folder created above the web root. */
	const FOLDER = 'wp-private';

	/** Loader file inside the private folder. */
	const LOADER = 'wpem-dotenv.php';

	/** Prefix of the fallback folder inside wp-content. */
	const INSIDE_PREFIX = 'wpem-private-';

	/** Folder names that are usually web roots themselves. */
	const WEBROOT_NAMES = array( 'www', 'htdocs', 'public_html', 'httpdocs', 'wwwroot' );

	/**
	 * Base set by the setup handler while it creates a new location.
	 *
	 * @var string
	 */
	private static $forced = '';

	/**
	 * @param string $dir Base to use for the rest of this request ('' to clear).
	 */
	public static function force_base( $dir ) {
		self::$forced = '' === $dir ? '' : self::normalize( $dir );
	}

	/**
	 * The private folder in use, or '' when settings come only from the server environment.
	 *
	 * @return string
	 */
	public static function private_base() {
		if ( '' !== self::$forced ) {
			return self::$forced;
		}
		$override = self::override_base();
		if ( '' !== $override ) {
			return $override;
		}
		$runtime = WPEM_Dotenv::status();
		if ( '' !== $runtime['base'] ) {
			return self::normalize( $runtime['base'] );
		}
		$settings = class_exists( 'WPEM_WPConfig', false ) ? WPEM_WPConfig::current_settings() : null;
		if ( $settings && 'inside' === $settings['mode'] && '' !== $settings['fallback'] ) {
			return self::normalize( dirname( self::wp_config_path() ) . '/' . $settings['fallback'] );
		}
		if ( $settings && 'env' === $settings['mode'] ) {
			return '';
		}
		return self::outside_base();
	}

	/**
	 * WPEM_PRIVATE_DIR from a constant or a server variable, or ''.
	 *
	 * @return string
	 */
	public static function override_base() {
		if ( defined( 'WPEM_PRIVATE_DIR' ) && '' !== (string) WPEM_PRIVATE_DIR ) {
			return self::normalize( WPEM_PRIVATE_DIR );
		}
		$env = getenv( 'WPEM_PRIVATE_DIR' );
		return ( is_string( $env ) && '' !== $env ) ? self::normalize( $env ) : '';
	}

	/**
	 * The folder above the web root, e.g. /home/<user>/wp-private or E:/wamp/wp-private.
	 * If the parent of the web root is itself a typical web root ("www", "public_html"...),
	 * one more level up.
	 *
	 * @return string
	 */
	public static function outside_base() {
		$override = self::override_base();
		if ( '' !== $override ) {
			return $override;
		}
		$site    = self::real( ABSPATH );
		$docroot = self::document_root();
		$start   = ( '' !== $docroot && self::is_inside( $site, $docroot ) ) ? $docroot : $site;
		$parent  = dirname( $start );
		$up      = dirname( $parent );

		if ( in_array( strtolower( basename( $parent ) ), self::WEBROOT_NAMES, true )
			&& $up !== $parent
			&& self::open_basedir_allows( $up )
			&& @is_writable( $up ) ) {
			$parent = $up;
		}
		return self::normalize( $parent ) . '/' . self::FOLDER;
	}

	/**
	 * The fallback folder inside wp-content: an existing one, or a new random name.
	 *
	 * @return string
	 */
	public static function inside_candidate() {
		$content  = self::normalize( WP_CONTENT_DIR );
		$existing = @glob( $content . '/' . self::INSIDE_PREFIX . '*', GLOB_ONLYDIR );
		if ( is_array( $existing ) && $existing ) {
			sort( $existing );
			return self::normalize( $existing[0] );
		}
		return $content . '/' . self::INSIDE_PREFIX . bin2hex( random_bytes( 6 ) );
	}

	/**
	 * $dir relative to the folder of wp-config.php, or '' if it is not under it.
	 *
	 * @param string $dir Folder.
	 * @return string
	 */
	public static function relative_to_config( $dir ) {
		$root   = rtrim( self::real( dirname( self::wp_config_path() ) ), '/' ) . '/';
		$full   = self::real( dirname( $dir ) ) . '/' . basename( $dir ); // $dir may not exist yet.
		$inside = '\\' === DIRECTORY_SEPARATOR ? 0 === stripos( $full, $root ) : 0 === strpos( $full, $root );
		if ( ! $inside ) {
			return '';
		}
		$relative = substr( $full, strlen( $root ) );
		return preg_match( '#^[A-Za-z0-9._/-]+$#', $relative ) && false === strpos( $relative, '..' ) ? $relative : '';
	}

	/**
	 * Whether PHP can use $dir: open_basedir allows it, and it exists and is writable or
	 * can be created. Never touches a path open_basedir forbids, so no warnings appear.
	 *
	 * @param string $dir Folder.
	 * @return array{ok:bool,code:string,message:string,fix:string}
	 */
	public static function check_access( $dir ) {
		$result = array(
			'ok'      => true,
			'code'    => '',
			'message' => '',
			'fix'     => '',
		);
		$parent = dirname( $dir );

		if ( ! self::open_basedir_allows( $dir ) ) {
			return array(
				'ok'      => false,
				'code'    => 'open_basedir',
				'message' => sprintf(
					/* translators: 1: list of folders, 2: folder path */
					__( 'This server only lets PHP use these folders (the open_basedir setting): %1$s. %2$s is outside them.', 'wp-environment-manager' ),
					implode( ', ', self::open_basedir_list() ),
					$dir
				),
				'fix'     => sprintf(
					/* translators: %s: folder path */
					__( 'Add %s to open_basedir in your hosting panel\'s PHP settings (cPanel: MultiPHP INI Editor; Plesk: PHP Settings), or ask your host to. Many hosts allow the whole home folder.', 'wp-environment-manager' ),
					$parent
				),
			);
		}
		if ( @is_dir( $dir ) ) {
			if ( @is_readable( $dir ) && @is_writable( $dir ) ) {
				return $result;
			}
			return array(
				'ok'      => false,
				'code'    => 'permissions',
				/* translators: %s: folder path */
				'message' => sprintf( __( '%s exists, but PHP cannot read and write in it.', 'wp-environment-manager' ), $dir ),
				'fix'     => __( 'Give the account PHP runs as read and write access to it (for example owner = that account, permissions 750).', 'wp-environment-manager' ),
			);
		}
		if ( ! @is_dir( $parent ) ) {
			return array(
				'ok'      => false,
				'code'    => 'missing',
				/* translators: %s: folder path */
				'message' => sprintf( __( '%s does not exist or PHP cannot see it.', 'wp-environment-manager' ), $parent ),
				'fix'     => __( 'Set WPEM_PRIVATE_DIR to a folder outside the web root that PHP can write to.', 'wp-environment-manager' ),
			);
		}
		if ( ! @is_writable( $parent ) ) {
			return array(
				'ok'      => false,
				'code'    => 'permissions',
				/* translators: %s: folder path */
				'message' => sprintf( __( 'PHP is not allowed to create folders in %s.', 'wp-environment-manager' ), $parent ),
				'fix'     => sprintf(
					/* translators: %s: folder path */
					__( 'Create the folder %s yourself with FTP or your hosting file manager, make it writable by PHP, then run the setup again.', 'wp-environment-manager' ),
					$dir
				),
			);
		}
		return $result;
	}

	/**
	 * @return string[] Folders allowed by open_basedir; empty when unrestricted.
	 */
	public static function open_basedir_list() {
		$setting = trim( (string) ini_get( 'open_basedir' ) );
		if ( '' === $setting ) {
			return array();
		}
		return array_values( array_filter( array_map( 'trim', explode( PATH_SEPARATOR, $setting ) ), 'strlen' ) );
	}

	/**
	 * Same prefix rule PHP uses for open_basedir.
	 *
	 * @param string $path Path.
	 * @return bool
	 */
	public static function open_basedir_allows( $path ) {
		$list = self::open_basedir_list();
		if ( ! $list ) {
			return true;
		}
		$target = self::normalize( $path ) . '/';
		foreach ( $list as $entry ) {
			if ( '.' === $entry ) {
				$entry = (string) getcwd();
			}
			$entry = str_replace( '\\', '/', $entry );
			if ( '\\' === DIRECTORY_SEPARATOR ) {
				$match = 0 === stripos( $target, $entry );
			} else {
				$match = 0 === strpos( $target, $entry );
			}
			if ( $match ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Folder name of this site inside the private folder. Several sites can share one
	 * private folder (for example every project under E:/wamp/www).
	 *
	 * @return string
	 */
	public static function project_key() {
		if ( defined( 'WPEM_PROJECT' ) && WPEM_Dotenv::is_valid_project( (string) WPEM_PROJECT ) ) {
			return (string) WPEM_PROJECT;
		}

		$name = basename( self::real( ABSPATH ) );
		if ( in_array( strtolower( $name ), array_merge( self::WEBROOT_NAMES, array( 'html', 'web', 'public' ) ), true ) ) {
			$name = (string) wp_parse_url( network_home_url(), PHP_URL_HOST );
		}

		$name = strtolower( (string) preg_replace( '/[^A-Za-z0-9._-]+/', '-', $name ) );
		$name = trim( str_replace( '..', '.', $name ), '.-_' );
		return WPEM_Dotenv::is_valid_project( $name ) ? $name : 'site';
	}

	/** @return string '' in server-environment mode. */
	public static function project_dir() {
		$base = self::private_base();
		return '' === $base ? '' : $base . '/' . self::project_key();
	}

	/**
	 * The settings file: an existing .env.php or .env, else .env.php inside the web root
	 * and .env outside it. '' in server-environment mode.
	 *
	 * @return string
	 */
	public static function env_file() {
		$dir = self::project_dir();
		if ( '' === $dir ) {
			return '';
		}
		foreach ( array( '/.env.php', '/.env' ) as $name ) {
			if ( self::open_basedir_allows( $dir ) && @is_file( $dir . $name ) ) {
				return $dir . $name;
			}
		}
		return $dir . ( self::is_public( $dir ) ? '/.env.php' : '/.env' );
	}

	/**
	 * Where backups go: the project folder, or in server-environment mode the folder above
	 * the web root if PHP can use it, else the fallback folder inside wp-content.
	 *
	 * @return string
	 */
	public static function backup_dir() {
		$base = self::private_base();
		if ( '' === $base || ! self::check_access( $base )['ok'] ) {
			$outside = self::outside_base();
			$base    = self::check_access( $outside )['ok'] ? $outside : self::inside_candidate();
		}
		return $base . '/' . self::project_key() . '/backups';
	}

	/** @return string '' in server-environment mode. */
	public static function loader_file() {
		$base = self::private_base();
		return '' === $base ? '' : $base . '/' . self::LOADER;
	}

	/**
	 * wp-config.php, in the WordPress folder or one level above it.
	 *
	 * @return string Empty if not found.
	 */
	public static function wp_config_path() {
		if ( file_exists( ABSPATH . 'wp-config.php' ) ) {
			return self::normalize( ABSPATH . 'wp-config.php' );
		}
		$up = dirname( ABSPATH );
		if ( self::open_basedir_allows( $up ) && @file_exists( $up . '/wp-config.php' ) && ! @file_exists( $up . '/wp-settings.php' ) ) {
			return self::normalize( $up . '/wp-config.php' );
		}
		return '';
	}

	/**
	 * The web server's document root for this request, or '' (for example under WP-CLI).
	 *
	 * @return string
	 */
	public static function document_root() {
		$root = isset( $_SERVER['DOCUMENT_ROOT'] ) ? (string) $_SERVER['DOCUMENT_ROOT'] : '';
		return ( '' !== $root && @is_dir( $root ) ) ? self::real( $root ) : '';
	}

	/**
	 * Whether a path could be served by the web server.
	 *
	 * @param string $path Path.
	 * @return bool
	 */
	public static function is_public( $path ) {
		$docroot = self::document_root();
		return self::is_inside( $path, ABSPATH ) || ( '' !== $docroot && self::is_inside( $path, $docroot ) );
	}

	/**
	 * Whether $path is $dir or inside it.
	 *
	 * @param string $path Path.
	 * @param string $dir  Folder.
	 * @return bool
	 */
	public static function is_inside( $path, $dir ) {
		$path = rtrim( self::real( $path ), '/' ) . '/';
		$dir  = rtrim( self::real( $dir ), '/' ) . '/';
		if ( '\\' === DIRECTORY_SEPARATOR ) {
			$path = strtolower( $path );
			$dir  = strtolower( $dir );
		}
		return 0 === strpos( $path, $dir );
	}

	/**
	 * Resolved path with forward slashes; the input is kept if it does not exist yet or
	 * open_basedir hides it.
	 *
	 * @param string $path Path.
	 * @return string
	 */
	public static function real( $path ) {
		$real = self::open_basedir_allows( $path ) ? @realpath( $path ) : false;
		return self::normalize( false !== $real ? $real : $path );
	}

	/**
	 * Forward slashes, no trailing slash.
	 *
	 * @param string $path Path.
	 * @return string
	 */
	public static function normalize( $path ) {
		$path = str_replace( '\\', '/', (string) $path );
		return strlen( $path ) > 3 ? rtrim( $path, '/' ) : $path;
	}
}
