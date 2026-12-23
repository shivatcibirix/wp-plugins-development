<?php
/**
 * Admin screen: one Settings page with tabs for status and setup, variables, adding
 * variables, moving wp-config.php settings, server environment, backups and advanced.
 *
 * @package WP_Environment_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings → Environment.
 */
final class WPEM_Admin {

	const SLUG     = 'wp-environment-manager';
	const MAX_ROWS = 300;

	const MODES = array(
		'outside' => 'Above the web root',
		'inside'  => 'Inside the web root (PHP-protected)',
		'env'     => 'Server environment variables',
	);

	/** Constants offered as suggestions on the Add variable tab. */
	const SUGGESTIONS = array(
		'WP_ENVIRONMENT_TYPE',
		'WP_DEBUG',
		'WP_DEBUG_LOG',
		'WP_DEBUG_DISPLAY',
		'SCRIPT_DEBUG',
		'WP_HOME',
		'WP_SITEURL',
		'WP_MEMORY_LIMIT',
		'WP_MAX_MEMORY_LIMIT',
		'WP_POST_REVISIONS',
		'AUTOSAVE_INTERVAL',
		'EMPTY_TRASH_DAYS',
		'WP_CACHE',
		'FORCE_SSL_ADMIN',
		'DISALLOW_FILE_EDIT',
		'DISABLE_WP_CRON',
		'WP_AUTO_UPDATE_CORE',
	);

	public static function init() {
		$network = is_multisite();
		add_action( $network ? 'network_admin_menu' : 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( $network ? 'network_admin_notices' : 'admin_notices', array( __CLASS__, 'activation_notice' ) );
		add_filter( ( $network ? 'network_admin_' : '' ) . 'plugin_action_links_' . plugin_basename( WPEM_PLUGIN_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_sync_loader' ) );
		foreach ( array( 'setup', 'save', 'add', 'migrate', 'disconnect' ) as $action ) {
			add_action( 'admin_post_wpem_' . $action, array( __CLASS__, 'handle_' . $action ) );
		}
	}

	public static function add_menu() {
		$hook = add_submenu_page(
			is_multisite() ? 'settings.php' : 'options-general.php',
			'Environment (.env)',
			'Environment',
			self::cap(),
			self::SLUG,
			array( __CLASS__, 'render' )
		);
		if ( $hook ) {
			add_action( 'load-' . $hook, array( __CLASS__, 'on_load_page' ) );
		}
	}

	/**
	 * Runs only when our page is opened: keeps other plugins' notices off it.
	 */
	public static function on_load_page() {
		// in_admin_header fires right before WordPress prints notices, so this also catches
		// notices that other plugins register late. Our own messages are printed by render().
		add_action( 'in_admin_header', array( __CLASS__, 'remove_other_notices' ), PHP_INT_MAX );
	}

	public static function remove_other_notices() {
		foreach ( array( 'admin_notices', 'all_admin_notices', 'network_admin_notices', 'user_admin_notices' ) as $hook ) {
			remove_all_actions( $hook );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::page_url() ) . '">Settings</a>' );
		return $links;
	}

	public static function activation_notice() {
		if ( ! get_site_transient( 'wpem_activated' ) || ! current_user_can( self::cap() ) ) {
			return;
		}
		delete_site_transient( 'wpem_activated' );
		echo '<div class="notice notice-info is-dismissible"><p>WP Environment Manager is active. <a href="' . esc_url( self::page_url() ) . '">Open Settings → Environment</a> to set it up.</p></div>';
	}

	/* ------------------------------------------------------------------ */
	/* Helpers                                                             */
	/* ------------------------------------------------------------------ */

	private static function cap() {
		return is_multisite() ? 'manage_network_options' : 'manage_options';
	}

	private static function page_url( $tab = '' ) {
		$base = is_multisite() ? network_admin_url( 'settings.php' ) : admin_url( 'options-general.php' );
		$url  = add_query_arg( 'page', self::SLUG, $base );
		return '' === $tab || 'status' === $tab ? $url : add_query_arg( 'tab', $tab, $url );
	}

	/**
	 * True when file changes from the browser are switched off.
	 */
	private static function read_only() {
		return ( defined( 'WPEM_READONLY' ) && WPEM_READONLY ) || ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS );
	}

	private static function is_sensitive( $key ) {
		return (bool) preg_match( WPEM_Dotenv::SECRET, $key );
	}

	/**
	 * Turns form text into a typed value: true/false/null and whole numbers become
	 * bool/null/int, except for secret-looking keys, which always stay strings.
	 */
	private static function coerce( $key, $text ) {
		if ( self::is_sensitive( $key ) ) {
			return $text;
		}
		$lower = strtolower( $text );
		if ( in_array( $lower, array( 'true', 'false', 'null' ), true ) ) {
			return 'true' === $lower ? true : ( 'false' === $lower ? false : null );
		}
		if ( preg_match( '/^-?(?:0|[1-9][0-9]{0,17})$/', $text ) ) {
			return (int) $text;
		}
		return $text;
	}

	/**
	 * Best guess at the environment from the site's host name.
	 */
	private static function guess_environment() {
		$host = strtolower( (string) wp_parse_url( network_home_url(), PHP_URL_HOST ) );
		if ( in_array( $host, array( 'localhost', '127.0.0.1', '::1', '[::1]' ), true )
			|| preg_match( '/\.(test|local|localhost|lan|example|invalid)$/', $host ) ) {
			return 'local';
		}
		if ( preg_match( '/(^|[.-])(staging|stage|stg|dev|uat|test)([.-]|$)/', $host ) ) {
			return 'staging';
		}
		return 'production';
	}

	/**
	 * Names the block reads from the server environment: the built-in list plus WPEM_ENV_KEYS.
	 *
	 * @return string[]
	 */
	private static function server_names() {
		$extra = preg_split( '/[\s,]+/', (string) getenv( 'WPEM_ENV_KEYS' ), -1, PREG_SPLIT_NO_EMPTY );
		return array_values( array_filter( array_unique( array_merge( WPEM_WPConfig::ENV_KEYS, $extra ) ), array( 'WPEM_Dotenv', 'is_server_name' ) ) );
	}

	/**
	 * Typed values of the server environment variables that are set.
	 *
	 * @return array<string,mixed>
	 */
	private static function server_values() {
		$values = array();
		foreach ( self::server_names() as $key ) {
			list( $found, $value ) = WPEM_Dotenv::server_value( $key );
			if ( $found ) {
				$values[ $key ] = $value;
			}
		}
		return $values;
	}

	/**
	 * After a plugin update, refreshes the loader copy in the private folder.
	 */
	public static function maybe_sync_loader() {
		if ( ! current_user_can( self::cap() ) || self::read_only() ) {
			return;
		}
		$loader = WPEM_Paths::loader_file();
		if ( '' !== $loader && WPEM_Paths::open_basedir_allows( $loader ) && @is_file( $loader ) ) {
			self::sync_loader();
		}
	}

	/**
	 * Copies the loader class into the private folder if it differs from the plugin's copy.
	 *
	 * @return true|WP_Error
	 */
	private static function sync_loader() {
		$source = WPEM_PLUGIN_DIR . '/includes/class-wpem-dotenv.php';
		$target = WPEM_Paths::loader_file();
		if ( '' === $target ) {
			return true;
		}
		if ( @is_file( $target ) && md5_file( $target ) === md5_file( $source ) ) {
			return true;
		}
		$code = file_get_contents( $source );
		if ( false === $code ) {
			return new WP_Error( 'wpem_loader', 'Could not read the plugin\'s loader file.' );
		}
		return WPEM_Files::atomic_write( $target, $code, 0640 );
	}

	/**
	 * True when the WPEM_Dotenv class in memory (normally loaded by wp-config.php from the
	 * private folder) is not the same code as the plugin's copy. Happens for one request
	 * after a plugin update.
	 */
	private static function loader_is_stale() {
		$loaded = ( new ReflectionClass( 'WPEM_Dotenv' ) )->getFileName();
		return md5_file( $loaded ) !== md5_file( WPEM_PLUGIN_DIR . '/includes/class-wpem-dotenv.php' );
	}

	/**
	 * define() lines in wp-config.php for names that .env or the server environment also
	 * provides would be defined twice (PHP warning). A plain line with the same value is
	 * replaced by a marker; anything else is reported.
	 *
	 * @param string $config        wp-config.php.
	 * @param array  $file_values   Typed .env values.
	 * @param array  $server_values Typed server values.
	 * @return array{0:array<string,array>,1:string[]} Records per source, problems.
	 */
	private static function resolve_overlaps( $config, array $file_values, array $server_values ) {
		$replace  = array(
			WPEM_WPConfig::FROM_FILE => array(),
			WPEM_WPConfig::FROM_ENV  => array(),
		);
		$problems = array();
		foreach ( WPEM_WPConfig::scan_defines( $config ) as $r ) {
			if ( array_key_exists( $r['key'], $file_values ) ) {
				$source = WPEM_WPConfig::FROM_FILE;
				$value  = $file_values[ $r['key'] ];
			} elseif ( array_key_exists( $r['key'], $server_values ) ) {
				$source = WPEM_WPConfig::FROM_ENV;
				$value  = $server_values[ $r['key'] ];
			} else {
				continue;
			}
			if ( $r['movable'] && $r['value'] === $value ) {
				$replace[ $source ][] = $r;
			} else {
				$problems[] = sprintf( '%1$s is set in wp-config.php and in %2$s%3$s.', $r['key'], $source, $r['movable'] ? ', with a different value' : '' );
			}
		}
		return array( $replace, $problems );
	}

	/* ------------------------------------------------------------------ */
	/* State                                                               */
	/* ------------------------------------------------------------------ */

	private static function status() {
		$config = WPEM_WPConfig::read();
		$s      = array(
			'config'       => is_wp_error( $config ) ? null : $config,
			'config_error' => is_wp_error( $config ) ? $config->get_error_message() : '',
			'config_path'  => WPEM_Paths::wp_config_path(),
			'project'      => WPEM_Paths::project_key(),
			'runtime'      => WPEM_Dotenv::status(),
			'outside'      => WPEM_Paths::outside_base(),
		);

		$s['config_ok']      = '' !== $s['config_path'] && @is_writable( $s['config_path'] ) && ! @is_link( $s['config_path'] );
		$s['settings']       = null === $s['config'] ? null : WPEM_WPConfig::settings( $s['config'] );
		$s['installed']      = null !== $s['settings'];
		$s['mode']           = $s['installed'] ? $s['settings']['mode'] : '';
		$s['file_mode']      = $s['installed'] && 'env' !== $s['mode'];
		$s['from_env']       = $s['installed'] && ( $s['settings']['from_env'] || 'env' === $s['mode'] );
		$s['sources']        = null === $s['config'] ? array() : WPEM_WPConfig::marker_sources( $s['config'] );
		$s['defines']        = null === $s['config'] ? array() : WPEM_WPConfig::scan_defines( $s['config'] );
		$s['outside_access'] = WPEM_Paths::check_access( $s['outside'] );

		$s['base']         = $s['file_mode'] ? WPEM_Paths::private_base() : '';
		$s['base_exists']  = '' !== $s['base'] && WPEM_Paths::open_basedir_allows( $s['base'] ) && @is_dir( $s['base'] );
		$s['env_file']     = $s['file_mode'] ? WPEM_Paths::env_file() : '';
		$s['env_error']    = '';
		$s['env_contents'] = null;
		$s['env_guarded']  = true;
		if ( '' !== $s['env_file'] && WPEM_Paths::open_basedir_allows( $s['env_file'] ) && @is_file( $s['env_file'] ) ) {
			$s['env_contents'] = WPEM_Dotenv::read_file( $s['env_file'], $s['env_error'] );
			if ( '.php' === substr( $s['env_file'], -4 ) ) {
				$s['env_guarded'] = WPEM_Dotenv::has_guard( (string) @file_get_contents( $s['env_file'] ) );
			}
		}
		$s['env_values'] = null === $s['env_contents'] ? array() : WPEM_Dotenv::parse( $s['env_contents'] );
		$s['env_exposed'] = '' !== $s['env_file'] && ( ! $s['env_guarded'] || ( '.php' !== substr( $s['env_file'], -4 ) && WPEM_Paths::is_public( $s['env_file'] ) ) );

		$s['loader_file'] = $s['file_mode'] ? WPEM_Paths::loader_file() : '';
		if ( ! $s['file_mode'] ) {
			$s['loader'] = 'n/a';
		} elseif ( ! WPEM_Paths::open_basedir_allows( $s['loader_file'] ) || ! @is_file( $s['loader_file'] ) ) {
			$s['loader'] = 'missing';
		} else {
			$s['loader'] = md5_file( $s['loader_file'] ) === md5_file( WPEM_PLUGIN_DIR . '/includes/class-wpem-dotenv.php' ) ? 'ok' : 'outdated';
		}

		if ( ! $s['installed'] ) {
			$s['block'] = 'missing';
		} else {
			$expected   = WPEM_WPConfig::build_block( $s['project'], ! empty( $s['sources'] ), WPEM_WPConfig::eol( $s['config'] ), $s['settings'] );
			$s['block'] = WPEM_WPConfig::current_block( $s['config'] ) === $expected ? 'ok' : 'outdated';
		}

		$s['server_values'] = $s['from_env'] ? self::server_values() : array();
		$in_config          = array_column( $s['defines'], 'key' );
		$s['conflicts']     = array_values( array_intersect( array_unique( $in_config ), array_merge( array_keys( $s['env_values'] ), array_keys( $s['server_values'] ) ) ) );

		$s['needs_setup'] = ! $s['installed'] || 'ok' !== $s['block'] || $s['conflicts']
			|| ( $s['file_mode'] && ( ! $s['base_exists'] || 'ok' !== $s['loader'] || null === $s['env_contents'] || $s['env_exposed'] ) );
		return $s;
	}

	/**
	 * Tabs that apply to the current setup.
	 *
	 * @param array $s status().
	 * @return array<string,string>
	 */
	private static function tabs( array $s ) {
		$editable = $s['file_mode'] && null !== $s['env_contents'];
		$tabs     = array( 'status' => 'Status' );
		if ( $editable ) {
			$tabs['variables'] = 'Variables';
			$tabs['add']       = 'Add variable';
			$tabs['migrate']   = 'Move from wp-config';
		}
		if ( $s['installed'] ) {
			$tabs['server']  = 'Server environment';
			$tabs['backups'] = 'Backups';
		}
		$tabs['advanced'] = 'Advanced';
		return $tabs;
	}

	/* ------------------------------------------------------------------ */
	/* Requests                                                            */
	/* ------------------------------------------------------------------ */

	private static function guard( $action, $tab ) {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( 'You do not have permission to do this.', 403 );
		}
		check_admin_referer( $action, '_wpem_nonce' );
		if ( self::read_only() ) {
			self::finish( 'error', array( 'Changes are switched off on this site (WPEM_READONLY or DISALLOW_FILE_MODS).' ), $tab );
		}
		if ( 'wpem_setup' !== $action && self::loader_is_stale() ) {
			self::sync_loader();
			self::finish( 'error', array( 'The .env reader was just updated to match the plugin, so nothing was saved this time. Please do it again.' ), $tab );
		}
	}

	private static function finish( $type, array $messages, $tab = 'status' ) {
		set_transient( 'wpem_notice_' . get_current_user_id(), array( $type, $messages ), 300 );
		wp_safe_redirect( self::page_url( $tab ) );
		exit;
	}

	private static function fail_if_error( $result, $tab = 'status' ) {
		if ( is_wp_error( $result ) ) {
			self::finish( 'error', array( $result->get_error_message() ), $tab );
		}
		return $result;
	}

	/**
	 * Set up, repair, or switch server environment variables on/off.
	 */
	public static function handle_setup() {
		self::guard( 'wpem_setup', 'status' );

		$config = self::fail_if_error( WPEM_WPConfig::read() );
		if ( ! @is_writable( WPEM_Paths::wp_config_path() ) ) {
			self::finish( 'error', array( 'wp-config.php is not writable by PHP. The Advanced tab shows the block to add by hand.' ) );
		}

		$settings = WPEM_WPConfig::settings( $config );
		$first    = null === $settings;
		$tab      = isset( $_POST['return_tab'] ) ? sanitize_key( wp_unslash( $_POST['return_tab'] ) ) : 'status';
		if ( $first ) {
			$mode = isset( $_POST['location'] ) ? sanitize_key( wp_unslash( $_POST['location'] ) ) : '';
			if ( ! isset( self::MODES[ $mode ] ) ) {
				self::finish( 'error', array( 'Choose where to keep the settings.' ) );
			}
			$settings = array(
				'mode'     => $mode,
				'fallback' => '',
				'from_env' => 'env' === $mode || ! empty( $_POST['from_env'] ),
			);
		} elseif ( isset( $_POST['from_env'] ) && 'env' !== $settings['mode'] ) {
			$settings['from_env'] = '1' === $_POST['from_env'];
			if ( ! $settings['from_env'] && in_array( WPEM_WPConfig::FROM_ENV, WPEM_WPConfig::marker_sources( $config ), true ) ) {
				self::finish( 'error', array( 'Some settings were moved from wp-config.php to the server environment, so reading it cannot be turned off. Use "Stop using .env" on the Advanced tab instead.' ), $tab );
			}
		}

		$done = array();
		$base = '';
		if ( 'outside' === $settings['mode'] ) {
			$base   = WPEM_Paths::outside_base();
			$access = WPEM_Paths::check_access( $base );
			if ( ! $access['ok'] ) {
				$messages = array( $access['message'], 'How to fix: ' . $access['fix'] );
				if ( $first ) {
					$messages[] = 'Or choose "Inside the web root" or "Server environment variables" below.';
				}
				self::finish( 'error', $messages );
			}
			if ( WPEM_Paths::is_public( $base ) ) {
				self::finish( 'error', array( sprintf( '%s is inside the web root, so it could be downloaded. Define WPEM_PRIVATE_DIR as a folder outside the web root.', $base ) ) );
			}
		} elseif ( 'inside' === $settings['mode'] ) {
			$base = '' !== $settings['fallback']
				? WPEM_Paths::normalize( dirname( WPEM_Paths::wp_config_path() ) . '/' . $settings['fallback'] )
				: WPEM_Paths::inside_candidate();
			$relative = WPEM_Paths::relative_to_config( $base );
			if ( '' === $relative ) {
				self::finish( 'error', array( 'wp-content is not inside the folder that holds wp-config.php, so wp-config.php could not find the settings folder. Set WPEM_PRIVATE_DIR instead.' ) );
			}
			$settings['fallback'] = $relative;
		}

		$file_values = array();
		if ( '' !== $base ) {
			WPEM_Paths::force_base( $base );
			$existed = WPEM_Paths::open_basedir_allows( $base ) && @is_dir( $base );
			self::fail_if_error( WPEM_Files::ensure_dir( $base ) );
			WPEM_Files::protect( $base );
			if ( ! $existed ) {
				$done[] = 'Created the folder ' . $base;
			}
			self::fail_if_error( self::sync_loader() );
			self::fail_if_error( WPEM_Files::ensure_dir( WPEM_Paths::project_dir() ) );
			self::fail_if_error( WPEM_Files::ensure_dir( WPEM_Paths::backup_dir() ) );

			$env_file = WPEM_Paths::env_file();
			if ( @is_file( $env_file ) ) {
				$error = '';
				$env   = WPEM_Dotenv::read_file( $env_file, $error );
				if ( null === $env ) {
					self::finish( 'error', array( sprintf( 'Could not read %1$s: %2$s.', $env_file, $error ) ) );
				}
				$file_values = WPEM_Dotenv::parse( $env );
				$raw         = (string) @file_get_contents( $env_file );
				if ( WPEM_Dotenv::to_file( $env_file, $raw ) !== $raw ) {
					self::fail_if_error( WPEM_Files::atomic_write( $env_file, WPEM_Dotenv::to_file( $env_file, $raw ) ) );
					$done[] = 'Added the protective first line to ' . $env_file;
				}
			} else {
				$in_config = WPEM_WPConfig::defined_keys( $config );
				if ( ! defined( 'WP_ENVIRONMENT_TYPE' ) && ! in_array( 'WP_ENVIRONMENT_TYPE', $in_config, true ) && false === getenv( 'WP_ENVIRONMENT_TYPE' ) ) {
					$file_values['WP_ENVIRONMENT_TYPE'] = self::guess_environment();
				}
				$header = '# Settings for "' . WPEM_Paths::project_key() . '" (' . network_home_url() . ")\n"
					. ( '.php' === substr( $env_file, -4 )
						? "# This file is inside the web root. The first line stops PHP from showing it\n# in a browser: never remove it, and never rename this file to anything without .php.\n"
						: "# Kept outside the web root and loaded by wp-config.php before WordPress starts.\n" )
					. "# UPPER_CASE keys become PHP constants; read any key with wpem_env( 'KEY' ).\n"
					. "# Every server has its own copy. Never commit this file to version control.\n\n";
				$contents = WPEM_Dotenv::update_contents( $header, $file_values );
				self::fail_if_error( WPEM_Files::atomic_write( $env_file, WPEM_Dotenv::to_file( $env_file, $contents ), 0640 ) );
				$done[] = 'Created ' . $env_file;
			}
		}

		$server_values             = $settings['from_env'] ? self::server_values() : array();
		list( $replace, $problems ) = self::resolve_overlaps( $config, $file_values, $server_values );
		if ( $problems ) {
			self::finish(
				'error',
				array_merge(
					array( 'wp-config.php was not changed, because these settings would be defined twice:' ),
					$problems,
					array( 'Remove each one from one of the two places, then run the setup again.' )
				),
				$tab
			);
		}

		$new = $config;
		foreach ( $replace as $source => $records ) {
			if ( $records ) {
				$new    = WPEM_WPConfig::apply_migration( $new, $records, $source );
				$done[] = sprintf( 'Already set in %1$s, so removed from wp-config.php: %2$s.', $source, implode( ', ', wp_list_pluck( $records, 'key' ) ) );
			}
		}
		$block = WPEM_WPConfig::build_block( WPEM_Paths::project_key(), (bool) WPEM_WPConfig::markers( $new ), WPEM_WPConfig::eol( $config ), $settings );
		$new   = self::fail_if_error( WPEM_WPConfig::install_block( $new, $block ) );
		if ( $new !== $config ) {
			$backup = self::fail_if_error( WPEM_WPConfig::write( $new, $config ) );
			$done[] = 'Updated wp-config.php (backup: ' . $backup . ')';
		}

		self::finish( 'success', $done ? $done : array( 'Everything was already set up.' ), $tab );
	}

	/**
	 * Moves selected define() lines from wp-config.php into the settings file.
	 */
	public static function handle_migrate() {
		self::guard( 'wpem_migrate', 'migrate' );

		$wanted   = isset( $_POST['keys'] ) && is_array( $_POST['keys'] ) ? array_map( 'strval', wp_unslash( $_POST['keys'] ) ) : array();
		$config   = self::fail_if_error( WPEM_WPConfig::read(), 'migrate' );
		$settings = WPEM_WPConfig::settings( $config );
		if ( null === $settings || 'env' === $settings['mode'] ) {
			self::finish( 'error', array( 'Run the setup with a settings file first.' ) );
		}

		$records = array_values(
			array_filter(
				WPEM_WPConfig::scan_defines( $config ),
				function ( $r ) use ( $wanted ) {
					return $r['movable'] && in_array( $r['key'], $wanted, true );
				}
			)
		);
		if ( ! $records ) {
			self::finish( 'error', array( 'Nothing selected to move.' ), 'migrate' );
		}

		$env_file = WPEM_Paths::env_file();
		$error    = '';
		$env      = WPEM_Dotenv::read_file( $env_file, $error );
		if ( null === $env ) {
			self::finish( 'error', array( sprintf( 'Could not read %1$s: %2$s.', $env_file, $error ) ), 'migrate' );
		}

		// The file is loaded before wp-config.php's own lines, so a value already in it is the live one.
		$values = WPEM_Dotenv::parse( $env );
		foreach ( $records as $r ) {
			if ( ! array_key_exists( $r['key'], $values ) ) {
				$values[ $r['key'] ] = $r['value'];
			}
		}
		$backup_env = self::write_env( $env_file, $env, $values, wp_list_pluck( $records, 'key' ), 'migrate' );

		$new_config = WPEM_WPConfig::apply_migration( $config, $records, WPEM_WPConfig::FROM_FILE );
		$new_config = self::fail_if_error(
			WPEM_WPConfig::install_block( $new_config, WPEM_WPConfig::build_block( WPEM_Paths::project_key(), true, WPEM_WPConfig::eol( $config ), $settings ) ),
			'migrate'
		);
		$backup = self::fail_if_error( WPEM_WPConfig::write( $new_config, $config ), 'migrate' );

		self::finish(
			'success',
			array(
				'Moved to ' . basename( $env_file ) . ': ' . implode( ', ', wp_list_pluck( $records, 'key' ) ) . '.',
				'wp-config.php backup: ' . $backup,
				$backup_env ? 'Previous settings file: ' . $backup_env : '',
			),
			'migrate'
		);
	}

	/**
	 * Saves the Variables tab: edits, renames and removals.
	 */
	public static function handle_save() {
		self::guard( 'wpem_save', 'variables' );
		list( $file, $contents ) = self::read_for_edit( 'variables' );

		$keys  = isset( $_POST['env_key'] ) && is_array( $_POST['env_key'] ) ? array_values( wp_unslash( $_POST['env_key'] ) ) : array();
		$texts = isset( $_POST['env_value'] ) && is_array( $_POST['env_value'] ) ? array_values( wp_unslash( $_POST['env_value'] ) ) : array();
		$origs = isset( $_POST['env_orig'] ) && is_array( $_POST['env_orig'] ) ? array_values( wp_unslash( $_POST['env_orig'] ) ) : array();
		if ( count( $keys ) !== count( $texts ) || count( $keys ) !== count( $origs ) || count( $keys ) > self::MAX_ROWS ) {
			self::finish( 'error', array( 'The form was incomplete. Reload and try again.' ), 'variables' );
		}

		$current   = WPEM_Dotenv::parse( $contents );
		$config    = WPEM_WPConfig::read();
		$in_config = is_wp_error( $config ) ? array() : WPEM_WPConfig::defined_keys( $config );
		$values    = array();
		$changed   = array();
		$errors    = array();

		foreach ( $keys as $i => $key ) {
			if ( ! is_string( $key ) || ! is_string( $texts[ $i ] ) || ! is_string( $origs[ $i ] ) ) {
				self::finish( 'error', array( 'The form was incomplete. Reload and try again.' ), 'variables' );
			}
			$key  = trim( $key );
			$text = $texts[ $i ];
			$orig = $origs[ $i ];

			$error = self::validate_name( $key, $values, $current, $in_config, $orig );
			if ( '' !== $error ) {
				$errors[] = $error;
				continue;
			}
			if ( '' !== $orig && array_key_exists( $orig, $current ) ) {
				$old = $current[ $orig ];
				// Secret fields are sent empty when left alone; other fields come back unchanged.
				if ( ( self::is_sensitive( $orig ) && '' === $text ) || WPEM_Dotenv::display( $old ) === $text ) {
					$values[ $key ] = $old;
					if ( $key !== $orig ) {
						$changed[] = $key;
					}
					continue;
				}
			}
			$values[ $key ] = self::coerce( $key, $text );
			$changed[]      = $key;
		}

		// Constants moved out of wp-config.php exist only in this file now; removing one would break the site.
		$sources = is_wp_error( $config ) ? array() : WPEM_WPConfig::marker_sources( $config );
		foreach ( array_keys( $sources, WPEM_WPConfig::FROM_FILE, true ) as $key ) {
			if ( ! array_key_exists( $key, $values ) ) {
				$errors[] = sprintf( '%s was moved here from wp-config.php and the site needs it, so it cannot be removed or renamed. Change its value instead.', $key );
			}
		}
		if ( $errors ) {
			self::finish( 'error', $errors, 'variables' );
		}

		$backup  = self::write_env( $file, $contents, $values, $changed, 'variables' );
		$removed = array_diff( array_keys( $current ), array_keys( $values ) );
		self::finish(
			'success',
			array(
				'Saved. The new values apply from the next page load.',
				$removed ? 'Removed: ' . implode( ', ', $removed ) . '.' : '',
				'Previous version: ' . $backup,
			),
			'variables'
		);
	}

	/**
	 * Adds new variables from the Add variable tab.
	 */
	public static function handle_add() {
		self::guard( 'wpem_add', 'add' );
		list( $file, $contents ) = self::read_for_edit( 'add' );

		$keys  = isset( $_POST['add_key'] ) && is_array( $_POST['add_key'] ) ? array_values( wp_unslash( $_POST['add_key'] ) ) : array();
		$texts = isset( $_POST['add_value'] ) && is_array( $_POST['add_value'] ) ? array_values( wp_unslash( $_POST['add_value'] ) ) : array();
		if ( count( $keys ) !== count( $texts ) || count( $keys ) > 50 ) {
			self::finish( 'error', array( 'The form was incomplete. Reload and try again.' ), 'add' );
		}

		$current   = WPEM_Dotenv::parse( $contents );
		$config    = WPEM_WPConfig::read();
		$in_config = is_wp_error( $config ) ? array() : WPEM_WPConfig::defined_keys( $config );
		$new       = array();
		$errors    = array();
		foreach ( $keys as $i => $key ) {
			if ( ! is_string( $key ) || ! is_string( $texts[ $i ] ) ) {
				continue;
			}
			$key = trim( $key );
			if ( '' === $key && '' === $texts[ $i ] ) {
				continue;
			}
			if ( array_key_exists( $key, $current ) ) {
				$errors[] = sprintf( '%s already exists. Change it on the Variables tab.', $key );
				continue;
			}
			$error = self::validate_name( $key, $new, $current, $in_config, '' );
			if ( '' !== $error ) {
				$errors[] = $error;
				continue;
			}
			$new[ $key ] = self::coerce( $key, $texts[ $i ] );
		}
		if ( $errors ) {
			self::finish( 'error', $errors, 'add' );
		}
		if ( ! $new ) {
			self::finish( 'error', array( 'Enter a name for the new variable.' ), 'add' );
		}

		$backup = self::write_env( $file, $contents, $current + $new, array_keys( $new ), 'add' );
		self::finish(
			'success',
			array(
				'Added: ' . implode( ', ', array_keys( $new ) ) . '. They apply from the next page load.',
				'Previous version: ' . $backup,
			),
			'variables'
		);
	}

	/**
	 * Puts every value back into wp-config.php and removes the loader block.
	 */
	public static function handle_disconnect() {
		self::guard( 'wpem_disconnect', 'advanced' );
		if ( empty( $_POST['confirm'] ) ) {
			self::finish( 'error', array( 'Tick the confirmation box first.' ), 'advanced' );
		}

		$config   = self::fail_if_error( WPEM_WPConfig::read(), 'advanced' );
		$settings = WPEM_WPConfig::settings( $config );
		$file     = null !== $settings && 'env' !== $settings['mode'] ? WPEM_Paths::env_file() : '';
		$error    = '';
		$env      = '' === $file ? null : WPEM_Dotenv::read_file( $file, $error );
		$files    = null === $env ? array() : WPEM_Dotenv::parse( $env );
		$server   = null !== $settings && ( $settings['from_env'] || 'env' === $settings['mode'] ) ? self::server_values() : array();

		$restore = array();
		$missing = array();
		foreach ( WPEM_WPConfig::marker_sources( $config ) as $key => $source ) {
			$pool = WPEM_WPConfig::FROM_ENV === $source ? $server : $files;
			if ( array_key_exists( $key, $pool ) ) {
				$restore[ $key ] = $pool[ $key ];
			} else {
				$missing[] = $key;
			}
		}
		if ( $missing ) {
			self::finish( 'error', array( 'No current value for ' . implode( ', ', $missing ) . ', so wp-config.php cannot be restored automatically.' ), 'advanced' );
		}

		$new      = WPEM_WPConfig::revert_markers( $config, $restore );
		$in_place = array_merge( array_keys( $restore ), WPEM_WPConfig::defined_keys( $config ) );
		$extra    = array();
		foreach ( $files + $server as $key => $value ) {
			if ( WPEM_Dotenv::is_constant_name( $key ) && ! in_array( $key, $in_place, true ) ) {
				$extra[] = WPEM_WPConfig::define_statement( $key, $value );
			}
		}
		$eol         = WPEM_WPConfig::eol( $config );
		$replacement = $extra ? '// Restored by WP Environment Manager.' . $eol . implode( $eol, $extra ) . $eol : '';
		$new         = WPEM_WPConfig::remove_block( $new, $replacement );
		$base        = '' === $file ? '' : WPEM_Paths::private_base(); // Before the block is gone.
		$backup      = self::fail_if_error( WPEM_WPConfig::write( $new, $config ), 'advanced' );

		self::finish(
			'success',
			array(
				'wp-config.php no longer loads settings through this plugin; the values were written back into wp-config.php.',
				'' !== $base ? 'The folder ' . $base . ' was left in place. Delete it yourself if you no longer need it.' : '',
				'wp-config.php backup: ' . $backup,
			)
		);
	}

	/**
	 * Reads the settings file for an edit and checks it has not changed since the page loaded.
	 *
	 * @param string $tab Tab to return to on error.
	 * @return array{0:string,1:string} Path, contents.
	 */
	private static function read_for_edit( $tab ) {
		$file     = WPEM_Paths::env_file();
		$error    = '';
		$contents = '' === $file ? null : WPEM_Dotenv::read_file( $file, $error );
		if ( null === $contents ) {
			self::finish( 'error', array( sprintf( 'Could not read the settings file %1$s: %2$s.', $file, $error ) ), $tab );
		}
		$hash = isset( $_POST['env_hash'] ) ? sanitize_text_field( wp_unslash( $_POST['env_hash'] ) ) : '';
		if ( ! hash_equals( md5( $contents ), $hash ) ) {
			self::finish( 'error', array( 'The settings file changed after you opened this page. Nothing was saved; reload and try again.' ), $tab );
		}
		return array( $file, $contents );
	}

	/**
	 * '' if $key can be used, else the reason.
	 */
	private static function validate_name( $key, array $taken, array $current, array $in_config, $orig ) {
		if ( ! preg_match( '/^[A-Za-z_][A-Za-z0-9_]*$/', $key ) ) {
			return sprintf( '"%s" is not a valid name: use letters, digits and _, and do not start with a digit.', $key );
		}
		if ( array_key_exists( $key, $taken ) ) {
			return sprintf( '%s appears twice.', $key );
		}
		if ( in_array( $key, WPEM_Dotenv::RESERVED, true ) || 0 === strpos( $key, 'WPEM_' ) ) {
			return sprintf( '%s is reserved.', $key );
		}
		if ( $key !== $orig && ! array_key_exists( $key, $current ) && in_array( $key, $in_config, true ) ) {
			return sprintf( '%s is defined in wp-config.php. Use the "Move from wp-config" tab for it.', $key );
		}
		return '';
	}

	/**
	 * Checks, backs up and writes the settings file. Finishes the request on any error.
	 *
	 * @param string $file     Path.
	 * @param string $contents Current text.
	 * @param array  $values   Complete set of typed values.
	 * @param array  $changed  Keys whose values must read back exactly.
	 * @param string $tab      Tab to return to on error.
	 * @return string Backup path, '' if nothing changed.
	 */
	private static function write_env( $file, $contents, array $values, array $changed, $tab ) {
		$new = WPEM_Dotenv::update_contents( $contents, $values );
		if ( $new === $contents ) {
			if ( 'migrate' === $tab ) {
				return '';
			}
			self::finish( 'info', array( 'No changes.' ), $tab );
		}
		if ( strlen( $new ) > WPEM_Dotenv::MAX_BYTES ) {
			self::finish( 'error', array( 'The settings file would be larger than 256 KB.' ), $tab );
		}
		$check = WPEM_Dotenv::parse( $new );
		foreach ( $changed as $key ) {
			if ( ! array_key_exists( $key, $check ) || $check[ $key ] !== $values[ $key ] ) {
				self::finish( 'error', array( sprintf( 'Safety check failed for %s; nothing was saved.', $key ) ), $tab );
			}
		}
		$backup = self::fail_if_error( WPEM_Files::backup( $file, WPEM_Paths::backup_dir(), 'env', '.bak' ), $tab );
		self::fail_if_error( WPEM_Files::atomic_write( $file, WPEM_Dotenv::to_file( $file, $new ) ), $tab );
		return $backup;
	}

	/* ------------------------------------------------------------------ */
	/* Page                                                                */
	/* ------------------------------------------------------------------ */

	public static function render() {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( 'You do not have permission to view this page.', 403 );
		}

		echo '<div class="wrap wpem">';
		self::styles();
		echo '<h1>Environment (.env)</h1>';

		if ( self::loader_is_stale() ) {
			self::sync_loader();
			echo '<div class="notice notice-info wpem-notice"><p>The .env reader was just updated to match the plugin. <a href="' . esc_url( self::page_url() ) . '">Reload this page</a>.</p></div></div>';
			return;
		}

		$s    = self::status();
		$tabs = self::tabs( $s );
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'status';
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'status';

		echo '<p class="wpem-lead">Keeps this site\'s configuration (database login, keys, debug settings…) out of <code>wp-config.php</code>, in a file only PHP can read, loaded before WordPress starts. Each server keeps its own settings.</p>';

		$notice = get_transient( 'wpem_notice_' . get_current_user_id() );
		if ( is_array( $notice ) ) {
			delete_transient( 'wpem_notice_' . get_current_user_id() );
			echo '<div class="notice notice-' . esc_attr( $notice[0] ) . ' is-dismissible wpem-notice">';
			foreach ( array_filter( $notice[1] ) as $line ) {
				echo '<p>' . esc_html( $line ) . '</p>';
			}
			echo '</div>';
		}
		if ( self::read_only() ) {
			echo '<div class="notice notice-info wpem-notice"><p>Read-only: changes from the browser are switched off on this site (<code>WPEM_READONLY</code> or <code>DISALLOW_FILE_MODS</code>). Edit the files on the server instead.</p></div>';
		}

		echo '<nav class="nav-tab-wrapper wp-clearfix" aria-label="Environment sections">';
		foreach ( $tabs as $id => $label ) {
			$badge = '';
			if ( 'status' === $id && $s['needs_setup'] ) {
				$badge = '<span class="wpem-dot" title="Needs attention"></span>';
			} elseif ( 'variables' === $id ) {
				$badge = '<span class="wpem-count">' . count( $s['env_values'] ) . '</span>';
			}
			printf(
				'<a href="%1$s" class="nav-tab%2$s"%3$s>%4$s%5$s</a>',
				esc_url( self::page_url( $id ) ),
				$tab === $id ? ' nav-tab-active' : '',
				$tab === $id ? ' aria-current="page"' : '',
				esc_html( $label ),
				$badge // phpcs:ignore WordPress.Security.EscapeOutput -- static markup.
			);
		}
		echo '</nav><div class="wpem-panel">';
		call_user_func( array( __CLASS__, 'tab_' . $tab ), $s );
		echo '</div></div>';
	}

	/* ---------------------------- Status ------------------------------ */

	private static function tab_status( array $s ) {
		$code = function ( $text ) {
			return '<code>' . esc_html( $text ) . '</code>';
		};

		echo '<table class="widefat striped wpem-status"><tbody>';
		self::row( 'Environment', $code( wp_get_environment_type() ), 'info' );

		if ( $s['installed'] ) {
			$storage = self::MODES[ $s['mode'] ] . ( $s['from_env'] && 'env' !== $s['mode'] ? ' + server environment variables' : '' );
			self::row( 'Storage', esc_html( $storage ), 'inside' === $s['mode'] ? 'warn' : 'ok' );
		} else {
			self::row( 'Storage', 'Not set up yet', 'warn' );
			$a = $s['outside_access'];
			self::row(
				'Folder above the web root',
				$code( $s['outside'] ) . ( $a['ok'] ? ' — PHP can use it' : '<br>' . esc_html( $a['message'] ) . '<br><strong>How to fix:</strong> ' . esc_html( $a['fix'] ) ),
				$a['ok'] ? 'ok' : 'bad'
			);
		}

		if ( $s['file_mode'] ) {
			if ( 'outside' === $s['mode'] && WPEM_Paths::is_public( $s['base'] ) ) {
				self::row( 'Private folder', $code( $s['base'] ) . ' — inside the web root, so it could be downloaded. Define <code>WPEM_PRIVATE_DIR</code>.', 'bad' );
			} else {
				self::row( 'Private folder', $code( $s['base'] ) . ( $s['base_exists'] ? '' : ' — missing; run Repair' ), $s['base_exists'] ? 'ok' : 'bad' );
			}

			if ( $s['env_exposed'] ) {
				$why = $s['env_guarded'] ? 'is inside the web root and could be downloaded. Rename it to .env.php and run Repair.' : 'is missing its first line <?php exit; ?>, so a browser could show it. Run Repair now.';
				self::row( 'Settings file', $code( $s['env_file'] ) . ' ' . esc_html( $why ), 'bad' );
			} elseif ( null !== $s['env_contents'] ) {
				$errors = array_filter( wp_list_pluck( WPEM_Dotenv::scan( $s['env_contents'] ), 'error' ) );
				$count  = count( $s['env_values'] );
				$note   = sprintf( ' — %d %s', $count, 1 === $count ? 'variable' : 'variables' );
				if ( $errors ) {
					$note .= sprintf( '; %d line(s) could not be read and are ignored', count( $errors ) );
				}
				self::row( 'Settings file', $code( $s['env_file'] ) . esc_html( $note ), $errors ? 'warn' : 'ok' );
			} else {
				$why = @is_file( $s['env_file'] ) ? ' — ' . $s['env_error'] : ' — missing; run Repair';
				self::row( 'Settings file', $code( $s['env_file'] ) . esc_html( $why ), 'bad' );
			}

			$loader = array(
				'ok'       => array( '', 'ok' ),
				'outdated' => array( ' — older than this plugin; run Repair', 'warn' ),
				'missing'  => array( ' — missing; run Repair', 'bad' ),
			);
			self::row( 'Reader', $code( $s['loader_file'] ) . esc_html( $loader[ $s['loader'] ][0] ), $loader[ $s['loader'] ][1] );
		}

		if ( null === $s['config'] ) {
			self::row( 'wp-config.php', esc_html( $s['config_error'] ), 'bad' );
		} else {
			$text  = array(
				'ok'       => array( ' — loads the settings', 'ok' ),
				'outdated' => array( ' — its block is out of date; run Repair', 'warn' ),
				'missing'  => array( ' — not connected yet', 'warn' ),
			);
			$extra = $s['config_ok'] ? '' : ' (not writable by PHP)';
			self::row( 'wp-config.php', $code( $s['config_path'] ) . esc_html( $text[ $s['block'] ][0] . $extra ), $text[ $s['block'] ][1] );
		}

		$to_file = array_keys( $s['sources'], WPEM_WPConfig::FROM_FILE, true );
		$to_env  = array_keys( $s['sources'], WPEM_WPConfig::FROM_ENV, true );
		if ( $to_file ) {
			self::row( 'Moved to the file', esc_html( implode( ', ', $to_file ) ), 'ok' );
		}
		if ( $to_env ) {
			self::row( 'From the server', esc_html( implode( ', ', $to_env ) ), 'ok' );
		}
		if ( $s['from_env'] ) {
			$found = count( $s['server_values'] );
			self::row( 'Server variables', sprintf( '%d of %d names are set on this server. <a href="%s">Details</a>', $found, count( self::server_names() ), esc_url( self::page_url( 'server' ) ) ), $found || 'env' !== $s['mode'] ? 'ok' : 'bad' );
		}
		if ( $s['conflicts'] ) {
			self::row( 'Defined twice', esc_html( implode( ', ', $s['conflicts'] ) . ' — set in wp-config.php and also in the settings file or on the server. Run Repair.' ), 'bad' );
		}

		$rt = $s['runtime'];
		if ( $rt['loaded'] ) {
			self::row( 'This page load', 'Settings were read from ' . $code( $rt['file'] ), 'ok' );
		} elseif ( $rt['booted'] ) {
			self::row( 'This page load', 'wp-config.php could not read ' . $code( $rt['file'] ) . ': ' . esc_html( $rt['error'] ), 'bad' );
		} elseif ( 'env' === $s['mode'] ) {
			self::row( 'This page load', 'Settings come from server environment variables only.', 'info' );
		} elseif ( $s['installed'] ) {
			self::row( 'This page load', 'The settings were not read. Reload the page; if this stays, run Repair.', 'warn' );
		}
		echo '</tbody></table>';

		if ( ! $s['installed'] ) {
			self::setup_card( $s );
		} elseif ( $s['needs_setup'] ) {
			echo '<div class="card wpem-card"><h2>Repair</h2><p>Recreates whatever is missing or out of date (folder, reader, settings file, the block in wp-config.php) and fixes settings that are defined twice where it safely can. Your settings are kept. wp-config.php is backed up first.</p>';
			if ( ! self::read_only() && $s['config_ok'] ) {
				self::form_open( 'wpem_setup' );
				submit_button( 'Repair', 'primary', 'submit', false );
				echo '</form>';
			}
			echo '</div>';
		}
	}

	private static function setup_card( array $s ) {
		$a        = $s['outside_access'];
		$selected = $a['ok'] ? 'outside' : '';
		$found    = self::server_values();

		echo '<div class="card wpem-card wpem-setup"><h2>Set up</h2><p>Choose where this server keeps its settings:</p>';
		if ( self::read_only() || ! $s['config_ok'] ) {
			echo '<p class="wpem-bad">' . ( self::read_only() ? 'Changes are switched off on this site.' : 'wp-config.php is not writable by PHP. The Advanced tab shows the block to add by hand.' ) . '</p>';
		}
		self::form_open( 'wpem_setup' );

		echo '<label class="wpem-choice"><input type="radio" name="location" value="outside" required' . checked( $selected, 'outside', false ) . disabled( ! $a['ok'], true, false ) . '>';
		echo '<span><strong>Above the web root</strong> <span class="wpem-tag">recommended</span><br>';
		echo '<code>' . esc_html( $s['outside'] . '/' . $s['project'] . '/.env' ) . '</code><br>';
		if ( $a['ok'] ) {
			echo 'The web server can never send this file to a browser.';
		} else {
			echo '<span class="wpem-bad">Not available on this server: ' . esc_html( $a['message'] ) . '</span><br><strong>How to fix:</strong> ' . esc_html( $a['fix'] );
		}
		echo '</span></label>';

		echo '<label class="wpem-choice"><input type="radio" name="location" value="inside"' . checked( $selected, '', false ) . '>';
		echo '<span><strong>Inside the web root, PHP-protected</strong><br>';
		echo '<code>' . esc_html( WPEM_Paths::normalize( WP_CONTENT_DIR ) . '/' . WPEM_Paths::INSIDE_PREFIX . '…/' . $s['project'] . '/.env.php' ) . '</code><br>';
		echo 'For servers that block the folder above. The file starts with <code>&lt;?php exit; ?&gt;</code>, so a browser request shows nothing, the same protection <code>wp-config.php</code> has. Like <code>wp-config.php</code>, it could be exposed if PHP ever stopped running on the server. The folder name is random and has a deny-all <code>.htaccess</code>.</span></label>';

		echo '<label class="wpem-choice"><input type="radio" name="location" value="env">';
		echo '<span><strong>Server environment variables only</strong><br>';
		echo 'No settings file. Values such as <code>DB_PASSWORD</code> are set in your hosting panel or server configuration. ';
		echo esc_html( sprintf( 'Right now %d of the %d names it reads are set on this server.', count( $found ), count( self::server_names() ) ) );
		echo ' Set them first; the Server environment tab lists them after setup.</span></label>';

		echo '<p><label><input type="checkbox" name="from_env" value="1"> Also read server environment variables with a settings file (values in the file win)</label></p>';
		echo '<p class="description">Setup creates the folder and a small reader (no Composer library needed), creates the settings file with <code>WP_ENVIRONMENT_TYPE=' . esc_html( self::guess_environment() ) . '</code>, and adds a short block at the top of <code>wp-config.php</code> after backing it up. Your current settings keep working; moving them out of <code>wp-config.php</code> is a separate step.</p>';
		if ( ! self::read_only() && $s['config_ok'] ) {
			submit_button( 'Set up', 'primary', 'submit', false );
		}
		echo '</form></div>';
	}

	/* --------------------------- Variables ---------------------------- */

	private static function tab_variables( array $s ) {
		$contents = (string) $s['env_contents'];
		$values   = $s['env_values'];
		$ro       = self::read_only();
		$moved    = array_keys( $s['sources'], WPEM_WPConfig::FROM_FILE, true );

		if ( ! $values ) {
			echo '<p>No variables yet. <a href="' . esc_url( self::page_url( 'add' ) ) . '">Add one</a> or <a href="' . esc_url( self::page_url( 'migrate' ) ) . '">move settings from wp-config.php</a>.</p>';
			return;
		}

		self::ignored_lines_notice( $contents );
		echo '<div class="wpem-toolbar"><input type="search" id="wpem-filter" class="regular-text" placeholder="Filter by name…" aria-label="Filter variables by name">';
		echo '<span class="description">File: <code>' . esc_html( $s['env_file'] ) . '</code></span></div>';

		self::form_open( 'wpem_save' );
		echo '<input type="hidden" name="env_hash" value="' . esc_attr( md5( $contents ) ) . '">';
		echo '<table class="widefat striped wpem-table"><thead><tr><th style="width:32%">Name</th><th>Value</th><th style="width:90px"><span class="screen-reader-text">Actions</span></th></tr></thead><tbody id="wpem-rows">';
		foreach ( $values as $key => $value ) {
			$locked = in_array( $key, $moved, true );
			$secret = self::is_sensitive( $key );
			$tags   = array();
			if ( $secret ) {
				$tags[] = 'secret';
			}
			if ( $locked ) {
				$tags[] = 'from wp-config.php';
			}
			if ( ! WPEM_Dotenv::is_constant_name( $key ) ) {
				$tags[] = 'wpem_env() only';
			}
			if ( array_key_exists( $key, $s['server_values'] ) ) {
				$tags[] = 'also set on the server';
			}

			echo '<tr data-name="' . esc_attr( strtolower( $key ) ) . '"><td><input type="hidden" name="env_orig[]" value="' . esc_attr( $key ) . '">';
			printf(
				'<input class="regular-text code" name="env_key[]" value="%1$s" pattern="[A-Za-z_][A-Za-z0-9_]*" required aria-label="Name"%2$s>',
				esc_attr( $key ),
				( $ro || $locked ) ? ' readonly' : ''
			);
			foreach ( $tags as $tag ) {
				echo ' <span class="wpem-tag">' . esc_html( $tag ) . '</span>';
			}
			echo '</td><td>';
			if ( $secret ) {
				printf( '<input class="large-text code" type="password" name="env_value[]" value="" placeholder="•••••••• unchanged" autocomplete="new-password" aria-label="%1$s"%2$s>', esc_attr( 'New value for ' . $key ), $ro ? ' readonly' : '' );
			} else {
				printf( '<input class="large-text code" type="text" name="env_value[]" value="%1$s" autocomplete="off" aria-label="%2$s"%3$s>', esc_attr( WPEM_Dotenv::display( $value ) ), esc_attr( 'Value of ' . $key ), $ro ? ' readonly' : '' );
			}
			echo '</td><td>';
			if ( ! $ro && ! $locked ) {
				echo '<button type="button" class="button-link wpem-remove">Remove</button>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<p class="description">Secret values are never shown: leave the box empty to keep the current value. <code>true</code>, <code>false</code> and whole numbers are saved as typed values. Settings moved from wp-config.php can be changed but not removed.</p>';
		if ( ! $ro ) {
			submit_button( 'Save changes' );
		}
		echo '</form>';
		echo '<script>(function(){var b=document.getElementById("wpem-rows"),f=document.getElementById("wpem-filter");'
			. 'b.addEventListener("click",function(e){if(e.target.classList.contains("wpem-remove")){e.target.closest("tr").remove();}});'
			. 'f.addEventListener("input",function(){var q=f.value.trim().toLowerCase();b.querySelectorAll("tr").forEach(function(r){r.hidden=q!==""&&r.dataset.name.indexOf(q)===-1;});});})();</script>';
	}

	/* ------------------------- Add variable --------------------------- */

	private static function tab_add( array $s ) {
		if ( self::read_only() ) {
			echo '<p>Changes are switched off on this site.</p>';
			return;
		}
		$in_config   = array_column( $s['defines'], 'key' );
		$suggestions = array_diff( self::SUGGESTIONS, array_keys( $s['env_values'] ), $in_config );

		echo '<p>New variables are added to the end of <code>' . esc_html( $s['env_file'] ) . '</code> and apply from the next page load.</p>';
		echo '<ul class="wpem-help"><li><strong>UPPER_CASE</strong> names become PHP constants, e.g. <code>STRIPE_SECRET</code> → <code>STRIPE_SECRET</code> in code. Lower-case names are read with <code>wpem_env( \'name\' )</code>.</li>';
		echo '<li><code>true</code>, <code>false</code>, <code>null</code> and whole numbers become typed values; anything else is text. Names containing PASSWORD, KEY, SECRET, TOKEN or SALT always stay text and are never shown again.</li>';
		echo '<li>A constant already defined in wp-config.php can\'t be added here; use the <a href="' . esc_url( self::page_url( 'migrate' ) ) . '">Move from wp-config</a> tab.</li></ul>';

		self::form_open( 'wpem_add' );
		echo '<input type="hidden" name="env_hash" value="' . esc_attr( md5( (string) $s['env_contents'] ) ) . '">';
		echo '<datalist id="wpem-suggest">';
		foreach ( $suggestions as $name ) {
			echo '<option value="' . esc_attr( $name ) . '">';
		}
		echo '</datalist>';
		echo '<table class="widefat wpem-table"><thead><tr><th style="width:32%">Name</th><th>Value</th><th style="width:90px"><span class="screen-reader-text">Actions</span></th></tr></thead><tbody id="wpem-add-rows">';
		$row = '<tr><td><input class="regular-text code" name="add_key[]" list="wpem-suggest" pattern="[A-Za-z_][A-Za-z0-9_]*" placeholder="NEW_NAME" aria-label="Name"></td>'
			. '<td><input class="large-text code" type="text" name="add_value[]" autocomplete="off" aria-label="Value"></td>'
			. '<td><button type="button" class="button-link wpem-remove">Remove</button></td></tr>';
		echo $row; // phpcs:ignore WordPress.Security.EscapeOutput -- static markup.
		echo '</tbody></table>';
		echo '<template id="wpem-add-row">' . $row . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput -- static markup.
		echo '<p><button type="button" class="button" id="wpem-add-more">Add another row</button></p>';
		submit_button( 'Add to settings file' );
		echo '</form>';
		echo '<script>(function(){var b=document.getElementById("wpem-add-rows"),t=document.getElementById("wpem-add-row");'
			. 'document.getElementById("wpem-add-more").addEventListener("click",function(){b.appendChild(t.content.cloneNode(true));b.lastElementChild.querySelector("input").focus();});'
			. 'b.addEventListener("click",function(e){if(e.target.classList.contains("wpem-remove")&&b.rows.length>1){e.target.closest("tr").remove();}});})();</script>';
	}

	/* ----------------------- Move from wp-config ---------------------- */

	private static function tab_migrate( array $s ) {
		$movable = array_filter(
			$s['defines'],
			function ( $r ) {
				return $r['movable'];
			}
		);
		$skipped = array_column(
			array_filter(
				$s['defines'],
				function ( $r ) {
					return ! $r['movable'] && WPEM_Dotenv::is_constant_name( $r['key'] );
				}
			),
			null,
			'key'
		);
		$moved   = array_keys( $s['sources'] );

		if ( $movable ) {
			echo '<p>These <code>define()</code> lines in <code>wp-config.php</code> can be moved into the settings file. Each line is replaced by a comment, the value goes into the file, and from then on the site shows a plain "Site configuration is unavailable" page (503) if the settings cannot be loaded, instead of a database error.</p>';
			self::form_open( 'wpem_migrate' );
			echo '<table class="widefat striped wpem-table"><thead><tr><td class="check-column"><input type="checkbox" id="wpem-all" checked aria-label="Select all"></td><th>Constant</th><th>Value in wp-config.php</th><th>Note</th></tr></thead><tbody>';
			foreach ( $movable as $r ) {
				$shown = self::is_sensitive( $r['key'] ) ? '•••••••• (hidden)' : WPEM_Dotenv::display( $r['value'] );
				$note  = array_key_exists( $r['key'], $s['env_values'] ) ? 'Already in the settings file; that value is the one in use. The wp-config.php line is just removed.' : '';
				echo '<tr><th class="check-column"><input type="checkbox" name="keys[]" value="' . esc_attr( $r['key'] ) . '" checked></th>';
				echo '<td><code>' . esc_html( $r['key'] ) . '</code></td><td><code>' . esc_html( $shown ) . '</code></td><td>' . esc_html( $note ) . '</td></tr>';
			}
			echo '</tbody></table>';
			if ( ! self::read_only() ) {
				submit_button( 'Move selected' );
			}
			echo '</form>';
			echo '<script>document.getElementById("wpem-all").addEventListener("change",function(e){document.querySelectorAll("input[name=\'keys[]\']").forEach(function(c){c.checked=e.target.checked;});});</script>';
		} else {
			echo '<p>Nothing left to move: <code>wp-config.php</code> has no plain <code>define()</code> lines.</p>';
		}

		if ( $moved ) {
			echo '<h3>Already moved</h3><p>' . esc_html( implode( ', ', $moved ) ) . '</p>';
		}
		if ( $skipped ) {
			echo '<h3>Left in wp-config.php</h3><ul class="wpem-help">';
			foreach ( $skipped as $r ) {
				echo '<li><code>' . esc_html( $r['key'] ) . '</code>: ' . esc_html( $r['reason'] ) . '</li>';
			}
			echo '</ul><p class="description"><code>$table_prefix</code> is a variable, not a constant, and also stays.</p>';
		}
	}

	/* ----------------------- Server environment ----------------------- */

	private static function tab_server( array $s ) {
		$on = $s['from_env'];
		if ( 'env' === $s['mode'] ) {
			echo '<p>This site takes its settings from <strong>server environment variables only</strong>. Values are never shown here, only whether each name is set.</p>';
		} else {
			echo '<p>Reading server environment variables is <strong>' . ( $on ? 'on' : 'off' ) . '</strong>. When on, they fill in anything the settings file does not set; values in the file win.</p>';
			if ( ! self::read_only() && $s['config_ok'] ) {
				self::form_open( 'wpem_setup' );
				echo '<input type="hidden" name="from_env" value="' . ( $on ? '0' : '1' ) . '"><input type="hidden" name="return_tab" value="server">';
				submit_button( $on ? 'Turn off' : 'Turn on', 'secondary', 'submit', false );
				echo '</form>';
			}
		}

		$in_config = array_column( $s['defines'], 'key' );
		echo '<table class="widefat striped wpem-table"><thead><tr><th>Name</th><th>Set on this server</th><th>Value used from</th></tr></thead><tbody>';
		foreach ( self::server_names() as $name ) {
			list( $found ) = WPEM_Dotenv::server_value( $name );
			if ( array_key_exists( $name, $s['env_values'] ) ) {
				$used = 'settings file';
			} elseif ( $found && $on ) {
				$used = 'server';
			} elseif ( in_array( $name, $in_config, true ) ) {
				$used = 'wp-config.php';
			} else {
				$used = '—';
			}
			echo '<tr><td><code>' . esc_html( $name ) . '</code></td><td>' . ( $found ? '<span class="dashicons dashicons-yes wpem-ok"></span> yes' : 'no' ) . '</td><td>' . esc_html( $used ) . '</td></tr>';
		}
		echo '</tbody></table>';

		echo '<h3>Setting them</h3><ul class="wpem-help">';
		echo '<li>Hosting panel: many managed hosts have an "Environment variables" screen.</li>';
		echo '<li>Apache (virtual host or <code>.htaccess</code>): <code>SetEnv DB_PASSWORD "secret"</code></li>';
		echo '<li>PHP-FPM pool: <code>env[DB_PASSWORD] = secret</code></li>';
		echo '<li>Nginx: <code>fastcgi_param DB_PASSWORD "secret";</code></li>';
		echo '<li>More names: set <code>WPEM_ENV_KEYS="STRIPE_SECRET,SMTP_PASSWORD"</code> on the server the same way. Names starting with <code>HTTP_</code> are always ignored, because they can come from the visitor\'s request.</li></ul>';
	}

	/* ----------------------------- Backups ---------------------------- */

	private static function tab_backups( array $s ) {
		$dir = WPEM_Paths::backup_dir();
		echo '<p>The last ' . (int) WPEM_Files::KEEP_BACKUPS . ' versions of each file are kept in <code>' . esc_html( $dir ) . '</code>. A backup is made before every change.</p>';
		if ( WPEM_Paths::is_public( $dir ) ) {
			echo '<p class="description">These backups are inside the web root, so each one starts with the line <code>&lt;?php exit; ?&gt;</code>. Delete that line from a wp-config.php backup before restoring it; keep it in a .env.php backup.</p>';
		}
		echo '<p class="description">To restore, copy a backup over the current file with FTP or your hosting file manager. Backups are not downloadable from here because they contain secrets.</p>';

		foreach ( array(
			'env'       => 'Settings file',
			'wp-config' => 'wp-config.php',
		) as $prefix => $label ) {
			$files = WPEM_Files::list_backups( $dir, $prefix );
			echo '<h3>' . esc_html( $label ) . '</h3>';
			if ( ! $files ) {
				echo '<p>No backups yet.</p>';
				continue;
			}
			echo '<table class="widefat striped wpem-table"><thead><tr><th>File</th><th>Saved</th><th>Size</th></tr></thead><tbody>';
			foreach ( $files as $file ) {
				$time = @filemtime( $file );
				echo '<tr><td><code>' . esc_html( basename( $file ) ) . '</code></td><td>' . esc_html( $time ? wp_date( 'Y-m-d H:i:s', $time ) : '' ) . '</td><td>' . esc_html( size_format( (int) @filesize( $file ) ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
	}

	/* ----------------------------- Advanced --------------------------- */

	private static function tab_advanced( array $s ) {
		echo '<h2>Locations</h2><table class="widefat striped wpem-status"><tbody>';
		self::row( 'Storage', esc_html( $s['installed'] ? self::MODES[ $s['mode'] ] : 'Not set up yet' ), 'info' );
		self::row( 'Project name', '<code>' . esc_html( $s['project'] ) . '</code> (folder name for this site; <code>WPEM_PROJECT</code>)', 'info' );
		if ( $s['file_mode'] ) {
			self::row( 'Private folder', '<code>' . esc_html( $s['base'] ) . '</code>', 'info' );
			self::row( 'Settings file', '<code>' . esc_html( $s['env_file'] ) . '</code>', 'info' );
		}
		self::row( 'Backups', '<code>' . esc_html( WPEM_Paths::backup_dir() ) . '</code>', 'info' );
		self::row( 'wp-config.php', '<code>' . esc_html( $s['config_path'] ) . '</code>', 'info' );
		echo '</tbody></table>';

		echo '<h2>Options</h2><p>Set these in <code>wp-config.php</code> above the plugin\'s block, or as server variables where noted.</p><table class="widefat striped wpem-table"><tbody>';
		$options = array(
			array( 'WPEM_PRIVATE_DIR', 'Use this folder instead of finding one automatically. Also works as a server variable.', '' !== WPEM_Paths::override_base() ),
			array( 'WPEM_READONLY', 'Turn off all changes from this screen, for example on production.', defined( 'WPEM_READONLY' ) && WPEM_READONLY ),
			array( 'WPEM_ENV_KEYS', 'Server variable: extra names to read from the server environment, comma-separated.', false !== getenv( 'WPEM_ENV_KEYS' ) ),
		);
		foreach ( $options as $o ) {
			echo '<tr><td style="width:200px"><code>' . esc_html( $o[0] ) . '</code></td><td>' . esc_html( $o[1] ) . '</td><td style="width:60px">' . ( $o[2] ? 'set' : '—' ) . '</td></tr>';
		}
		echo '</tbody></table>';

		$block = WPEM_WPConfig::build_block(
			$s['project'],
			! empty( $s['sources'] ),
			"\n",
			$s['installed'] ? $s['settings'] : array( 'mode' => $s['outside_access']['ok'] ? 'outside' : 'inside' )
		);
		echo '<details class="wpem-details"' . ( $s['config_ok'] ? '' : ' open' ) . '><summary>The wp-config.php block (to add by hand)</summary>';
		echo '<p>If PHP cannot write <code>wp-config.php</code>, paste this right after the opening <code>&lt;?php</code> line, then run Repair on the Status tab for the rest.' . ( 'inside' === ( $s['settings']['mode'] ?? '' ) || ! $s['installed'] ? ' For "inside" storage, Repair fills in the folder name.' : '' ) . '</p>';
		echo '<textarea class="large-text code" rows="14" readonly>' . esc_textarea( $block ) . '</textarea></details>';

		if ( $s['installed'] && ! self::read_only() ) {
			echo '<div class="wpem-danger"><h2>Stop using this plugin\'s settings</h2>';
			echo '<p>Writes every value back into <code>wp-config.php</code> as <code>define()</code> lines and removes the block, so the site no longer depends on the settings file or server variables. Files are not deleted. wp-config.php is backed up first.</p>';
			self::form_open( 'wpem_disconnect' );
			echo '<p><label><input type="checkbox" name="confirm" value="1" required> Put the settings back into wp-config.php</label></p>';
			submit_button( 'Stop using .env', 'delete', 'submit', false );
			echo '</form></div>';
		}
	}

	/* ----------------------------- Parts ------------------------------ */

	private static function row( $label, $value_html, $state ) {
		$icons = array(
			'ok'   => 'yes-alt',
			'warn' => 'warning',
			'bad'  => 'dismiss',
			'info' => 'info-outline',
		);
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td><span class="dashicons dashicons-' . esc_attr( $icons[ $state ] ) . ' wpem-' . esc_attr( $state ) . '" aria-hidden="true"></span> ' . $value_html . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
	}

	private static function ignored_lines_notice( $contents ) {
		$items = array();
		foreach ( WPEM_Dotenv::scan( $contents ) as $r ) {
			if ( '' !== $r['error'] ) {
				$items[] = 'line ' . (int) $r['line'] . ' (' . esc_html( $r['error'] ) . ')';
			}
		}
		if ( $items ) {
			echo '<div class="notice notice-warning inline wpem-notice"><p>These lines in the file are ignored: ' . implode( ', ', $items ) . '. Fix them on the server; saving here keeps them as they are.</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		}
	}

	private static function form_open( $action ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		wp_nonce_field( $action, '_wpem_nonce' );
	}

	private static function styles() {
		echo '<style>
			.wpem .wpem-lead{max-width:860px;font-size:14px}
			.wpem .wpem-panel{margin-top:16px}
			.wpem .wpem-status,.wpem .wpem-table{max-width:1100px}
			.wpem .wpem-status th{width:170px;font-weight:600}
			.wpem .wpem-status .dashicons{vertical-align:text-bottom}
			.wpem .wpem-ok{color:#008a20}.wpem .wpem-warn{color:#996800}.wpem .wpem-bad{color:#d63638}.wpem .wpem-info{color:#646970}
			.wpem .wpem-card{max-width:860px;margin-top:20px}
			.wpem .wpem-choice{display:flex;gap:10px;align-items:flex-start;padding:12px;margin:8px 0;border:1px solid #dcdcde;border-radius:4px}
			.wpem .wpem-choice input{margin-top:3px}
			.wpem .wpem-tag{display:inline-block;padding:0 6px;border-radius:9px;background:#f0f0f1;color:#50575e;font-size:11px;line-height:18px;vertical-align:middle}
			.wpem .wpem-count{display:inline-block;min-width:18px;margin-left:6px;padding:0 5px;border-radius:9px;background:#dcdcde;font-size:11px;line-height:18px;text-align:center}
			.wpem .wpem-dot{display:inline-block;width:8px;height:8px;margin-left:6px;border-radius:50%;background:#d63638;vertical-align:middle}
			.wpem .wpem-toolbar{display:flex;gap:16px;align-items:center;margin:0 0 10px}
			.wpem .wpem-table input.large-text{width:100%}
			.wpem .wpem-help{list-style:disc;padding-left:20px;max-width:860px}
			.wpem .wpem-details{margin:24px 0;max-width:1100px}
			.wpem .wpem-details summary{cursor:pointer;font-weight:600}
			.wpem .wpem-danger{margin-top:32px;max-width:860px;padding:4px 16px 12px;border:1px solid #d63638;border-radius:4px}
			.wpem .wpem-danger h2{color:#d63638}
			/* Notices from other plugins that skip the notice hooks or are added by JavaScript. */
			#wpbody-content .notice:not(.wpem-notice),#wpbody-content div.updated:not(.wpem-notice),#wpbody-content div.error:not(.wpem-notice),#wpbody-content .update-nag{display:none!important}
		</style>';
	}
}
