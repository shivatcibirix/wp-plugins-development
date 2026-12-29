<?php
/**
 * Reads and edits wp-config.php: the loader block and moving define() lines to .env.
 *
 * @package WP_Environment_Manager
 */

defined( 'ABSPATH' ) || exit;

/**
 * wp-config.php editing. Every change is checked for PHP syntax errors and backed up
 * outside the web root before it is written.
 */
final class WPEM_WPConfig {

	const BEGIN  = '// BEGIN WP Environment Manager';
	const END    = '// END WP Environment Manager';
	const MARKER = '/* WPEM: %s is loaded from %s */';

	/** Marker sources: what replaced a define() line. */
	const FROM_FILE = '.env';
	const FROM_ENV  = 'the server environment';

	const MARKER_REGEX = '/\/\* WPEM: ([A-Z_][A-Z0-9_]*) is loaded from (\.env|the server environment) \*\//';

	/**
	 * Server environment variables the block reads when that is switched on. More names
	 * can be added on the server with WPEM_ENV_KEYS="NAME_ONE,NAME_TWO".
	 */
	const ENV_KEYS = array(
		'DB_NAME',
		'DB_USER',
		'DB_PASSWORD',
		'DB_HOST',
		'DB_CHARSET',
		'DB_COLLATE',
		'AUTH_KEY',
		'SECURE_AUTH_KEY',
		'LOGGED_IN_KEY',
		'NONCE_KEY',
		'AUTH_SALT',
		'SECURE_AUTH_SALT',
		'LOGGED_IN_SALT',
		'NONCE_SALT',
		'WP_ENVIRONMENT_TYPE',
		'WP_DEBUG',
		'WP_DEBUG_LOG',
		'WP_DEBUG_DISPLAY',
		'WP_HOME',
		'WP_SITEURL',
	);

	/**
	 * Settings of the installed block, cached for this request.
	 *
	 * @var array|null|false
	 */
	private static $cached = false;

	/**
	 * @return string|WP_Error
	 */
	public static function read() {
		$path = WPEM_Paths::wp_config_path();
		if ( '' === $path ) {
			return new WP_Error( 'wpem_no_config', __( 'wp-config.php was not found.', 'wp-environment-manager' ) );
		}
		$contents = @file_get_contents( $path );
		if ( false === $contents ) {
			return new WP_Error( 'wpem_config_read', sprintf( /* translators: %s: file or folder path */ __( 'Could not read %s.', 'wp-environment-manager' ), $path ) );
		}
		return $contents;
	}

	/**
	 * Line ending used by the file.
	 *
	 * @param string $contents wp-config.php.
	 * @return string
	 */
	public static function eol( $contents ) {
		return false !== strpos( $contents, "\r\n" ) ? "\r\n" : "\n";
	}

	/**
	 * Settings recorded in the block, or null when there is no block.
	 * Blocks written by version 2.0.0 have none of these lines and mean "outside".
	 *
	 * @param string $contents wp-config.php.
	 * @return array{mode:string,fallback:string,from_env:bool}|null
	 */
	public static function settings( $contents ) {
		$block = self::current_block( $contents );
		if ( null === $block ) {
			return null;
		}
		$settings = array(
			'mode'     => 'outside',
			'fallback' => '',
			'from_env' => false,
		);
		if ( preg_match( "/\\\$mode\s*=\s*'(outside|inside|env)';/", $block, $m ) ) {
			$settings['mode'] = $m[1];
		}
		if ( preg_match( "/\\\$fallback\s*=\s*'([A-Za-z0-9._\/-]*)';/", $block, $m ) && false === strpos( $m[1], '..' ) ) {
			$settings['fallback'] = $m[1];
		}
		if ( preg_match( '/\$from_env\s*=\s*(true|false);/', $block, $m ) ) {
			$settings['from_env'] = 'true' === $m[1];
		}
		return $settings;
	}

	/**
	 * settings() of the wp-config.php on disk, read once per request.
	 *
	 * @return array|null
	 */
	public static function current_settings() {
		if ( false === self::$cached ) {
			$contents     = self::read();
			self::$cached = is_wp_error( $contents ) ? null : self::settings( $contents );
		}
		return self::$cached;
	}

	/**
	 * The loader block that goes at the top of wp-config.php.
	 *
	 * In "outside" mode it walks up from wp-config.php to find wp-private/wpem-dotenv.php,
	 * so the same block works on every server without a hard-coded path. In "inside" mode
	 * it uses $fallback, relative to wp-config.php. With $from_env it also defines the
	 * ENV_KEYS server variables; the file's values come first. When $required is true
	 * (settings were moved out of wp-config.php) and nothing could be loaded, the site
	 * stops with a plain 503 instead of a fatal error that could print paths.
	 *
	 * @param string $project  Project folder name.
	 * @param bool   $required Whether the site cannot run without loaded settings.
	 * @param string $eol      Line ending.
	 * @param array  $settings mode, fallback, from_env.
	 * @return string
	 */
	public static function build_block( $project, $required, $eol = "\n", array $settings = array() ) {
		$settings = array_merge(
			array(
				'mode'     => 'outside',
				'fallback' => '',
				'from_env' => false,
			),
			$settings
		);
		$keys     = "'" . implode( "', '", self::ENV_KEYS ) . "'";
		$keys     = wordwrap( $keys, 88, $eol . "\t\t\t", false );

		$lines = array(
			self::BEGIN,
			'// Loads this site\'s settings before WordPress starts. Managed by the',
			'// WP Environment Manager plugin; it keeps working if the plugin is removed.',
			'//   outside: ' . WPEM_Paths::FOLDER . '/' . $project . '/.env in a folder above the web root',
			'//   inside:  <$fallback>/' . $project . '/.env.php in the web root (PHP-protected)',
			'//   env:     server environment variables only',
			'if ( ! defined( \'WPEM_PROJECT\' ) ) {',
			"\tdefine( 'WPEM_PROJECT', " . var_export( (string) $project, true ) . ' );',
			'}',
			'( static function () {',
			"\t\$mode     = '" . $settings['mode'] . "';",
			"\t\$fallback = '" . $settings['fallback'] . "';",
			"\t\$from_env = " . ( $settings['from_env'] ? 'true' : 'false' ) . ';',
			"\t\$required = " . ( $required ? 'true' : 'false' ) . ';',
			"\t\$base     = defined( 'WPEM_PRIVATE_DIR' ) ? (string) WPEM_PRIVATE_DIR : (string) getenv( 'WPEM_PRIVATE_DIR' );",
			"\tfor ( \$dir = __DIR__, \$i = 0; 'outside' === \$mode && '' === \$base && \$i < 8; \$i++ ) {",
			"\t\tif ( @is_file( \$dir . '/" . WPEM_Paths::FOLDER . '/' . WPEM_Paths::LOADER . "' ) ) {",
			"\t\t\t\$base = \$dir . '/" . WPEM_Paths::FOLDER . "';",
			"\t\t\tbreak;",
			"\t\t}",
			"\t\tif ( dirname( \$dir ) === \$dir ) {",
			"\t\t\tbreak;",
			"\t\t}",
			"\t\t\$dir = dirname( \$dir );",
			"\t}",
			"\tif ( '' === \$base && 'inside' === \$mode && '' !== \$fallback ) {",
			"\t\t\$base = __DIR__ . '/' . \$fallback;",
			"\t}",
			"\t\$loaded = false;",
			"\tif ( '' !== \$base && @is_file( \$base . '/" . WPEM_Paths::LOADER . "' ) ) {",
			"\t\trequire_once \$base . '/" . WPEM_Paths::LOADER . "';",
			"\t\t\$loaded = WPEM_Dotenv::boot( \$base, WPEM_PROJECT );",
			"\t}",
			"\tif ( \$from_env ) {",
			"\t\t\$keys = array_merge(",
			"\t\t\tarray( " . $keys . ' ),',
			"\t\t\tpreg_split( '/[\\s,]+/', (string) getenv( 'WPEM_ENV_KEYS' ), -1, PREG_SPLIT_NO_EMPTY )",
			"\t\t);",
			"\t\tforeach ( \$keys as \$key ) {",
			"\t\t\t\$value = getenv( \$key );",
			"\t\t\t// HTTP_* can come from request headers under FastCGI, so never use those.",
			"\t\t\tif ( false === \$value || defined( \$key ) || ! preg_match( '/^[A-Z][A-Z0-9_]*\$/', \$key ) || preg_match( '/^(HTTP_|WPEM_)/', \$key ) || in_array( \$key, array( 'ABSPATH', 'WPINC' ), true ) ) {",
			"\t\t\t\tcontinue;",
			"\t\t\t}",
			"\t\t\tif ( ! preg_match( '" . WPEM_Dotenv::SECRET . "', \$key ) ) {",
			"\t\t\t\t\$lower = strtolower( \$value );",
			"\t\t\t\tif ( 'true' === \$lower || 'false' === \$lower ) {",
			"\t\t\t\t\t\$value = 'true' === \$lower;",
			"\t\t\t\t} elseif ( 'null' === \$lower ) {",
			"\t\t\t\t\t\$value = null;",
			"\t\t\t\t} elseif ( preg_match( '/^-?(?:0|[1-9][0-9]{0,17})\$/', \$value ) ) {",
			"\t\t\t\t\t\$value = (int) \$value;",
			"\t\t\t\t}",
			"\t\t\t}",
			"\t\t\tdefine( \$key, \$value );",
			"\t\t\t\$loaded = true;",
			"\t\t}",
			"\t}",
			"\tif ( \$required && ! \$loaded ) {",
			"\t\terror_log( 'WP Environment Manager: no settings could be loaded for \"' . WPEM_PROJECT . '\".' );",
			"\t\tif ( 'cli' !== PHP_SAPI && ! headers_sent() ) {",
			"\t\t\theader( 'HTTP/1.1 503 Service Unavailable', true, 503 );",
			"\t\t\theader( 'Retry-After: 300' );",
			"\t\t}",
			"\t\techo \"Site configuration is unavailable.\\n\";",
			"\t\texit( 1 );",
			"\t}",
			'} )();',
			self::END,
		);
		return implode( $eol, $lines ) . $eol;
	}

	/**
	 * Offset and length of the loader block, or null.
	 *
	 * @param string $contents wp-config.php.
	 * @return array{0:int,1:int}|null
	 */
	public static function block_range( $contents ) {
		$pattern = '/^[ \t]*' . preg_quote( self::BEGIN, '/' ) . '.*?^[ \t]*' . preg_quote( self::END, '/' ) . '[^\r\n]*(?:\r?\n)?/ms';
		if ( ! preg_match( $pattern, $contents, $m, PREG_OFFSET_CAPTURE ) ) {
			return null;
		}
		return array( $m[0][1], strlen( $m[0][0] ) );
	}

	/**
	 * @param string $contents wp-config.php.
	 * @return string|null
	 */
	public static function current_block( $contents ) {
		$range = self::block_range( $contents );
		return null === $range ? null : substr( $contents, $range[0], $range[1] );
	}

	/**
	 * Adds the block right after "<?php", or replaces the existing one.
	 *
	 * @param string $contents wp-config.php.
	 * @param string $block    From build_block().
	 * @return string|WP_Error
	 */
	public static function install_block( $contents, $block ) {
		$range = self::block_range( $contents );
		if ( null !== $range ) {
			return substr_replace( $contents, $block, $range[0], $range[1] );
		}
		$tokens = token_get_all( $contents );
		if ( empty( $tokens[0] ) || ! is_array( $tokens[0] ) || T_OPEN_TAG !== $tokens[0][0] ) {
			return new WP_Error( 'wpem_config_format', __( 'wp-config.php must start with "<?php" (no blank line or byte-order mark before it).', 'wp-environment-manager' ) );
		}
		$tag = $tokens[0][1];
		$eol = self::eol( $contents );
		$gap = ( "\n" === substr( $tag, -1 ) ) ? '' : $eol;
		return $tag . $gap . $block . $eol . substr( $contents, strlen( $tag ) );
	}

	/**
	 * Removes the block (and the blank line after it), putting $replacement in its place.
	 *
	 * @param string $contents    wp-config.php.
	 * @param string $replacement Text to put where the block was.
	 * @return string
	 */
	public static function remove_block( $contents, $replacement = '' ) {
		$range = self::block_range( $contents );
		if ( null === $range ) {
			return $contents;
		}
		$after = substr( $contents, $range[0] + $range[1] );
		if ( '' === $replacement ) {
			$after = (string) preg_replace( '/^\r?\n/', '', $after );
		}
		return substr( $contents, 0, $range[0] ) . $replacement . $after;
	}

	/**
	 * Finds define() calls outside the loader block.
	 *
	 * Each result: key, value (typed), start, end, movable, reason. A call is movable
	 * only when it is a whole statement of its own with a plain literal value, such as
	 * define( 'DB_NAME', 'shop' ); so replacing it with a comment cannot change the code
	 * around it.
	 *
	 * @param string $contents wp-config.php.
	 * @return array<int,array<string,mixed>>
	 */
	public static function scan_defines( $contents ) {
		$significant = array();
		$offset      = 0;
		foreach ( token_get_all( $contents ) as $token ) {
			$id   = is_array( $token ) ? $token[0] : $token;
			$text = is_array( $token ) ? $token[1] : $token;
			if ( ! in_array( $id, array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
				$significant[] = array(
					'id'    => $id,
					'text'  => $text,
					'start' => $offset,
					'end'   => $offset + strlen( $text ),
				);
			}
			$offset += strlen( $text );
		}

		$block = self::block_range( $contents );
		$found = array();
		$count = count( $significant );

		for ( $i = 0; $i < $count; $i++ ) {
			$t = $significant[ $i ];
			if ( T_STRING !== $t['id'] || 'define' !== strtolower( $t['text'] ) ) {
				continue;
			}
			if ( ! isset( $significant[ $i + 2 ] ) || '(' !== $significant[ $i + 1 ]['id'] || T_CONSTANT_ENCAPSED_STRING !== $significant[ $i + 2 ]['id'] ) {
				continue;
			}
			if ( null !== $block && $t['start'] >= $block[0] && $t['start'] < $block[0] + $block[1] ) {
				continue;
			}
			$key = self::php_string( $significant[ $i + 2 ]['text'] );
			if ( null === $key ) {
				continue;
			}

			$record = array(
				'key'     => $key,
				'value'   => null,
				'start'   => $t['start'],
				'end'     => 0,
				'movable' => false,
				'reason'  => '',
			);

			// Expect: define ( 'KEY' , [-] value ) ;
			$prev = $i > 0 ? $significant[ $i - 1 ]['id'] : null;
			$j    = $i + 3;
			$v    = null;
			$neg  = false;
			if ( isset( $significant[ $j ] ) && ',' === $significant[ $j ]['id'] ) {
				++$j;
				if ( isset( $significant[ $j ] ) && '-' === $significant[ $j ]['id'] ) {
					$neg = true;
					++$j;
				}
				$v = isset( $significant[ $j ] ) ? $significant[ $j ] : null;
				++$j;
			}
			$ok = false;

			if ( $v ) {
				$lower = strtolower( $v['text'] );
				if ( T_CONSTANT_ENCAPSED_STRING === $v['id'] && ! $neg ) {
					$record['value'] = self::php_string( $v['text'] );
					$ok              = null !== $record['value'];
				} elseif ( T_LNUMBER === $v['id'] && preg_match( '/^(?:0|[1-9][0-9]{0,17})$/', $v['text'] ) ) {
					$record['value'] = $neg ? -(int) $v['text'] : (int) $v['text'];
					$ok              = true;
				} elseif ( T_STRING === $v['id'] && ! $neg && in_array( $lower, array( 'true', 'false', 'null' ), true ) ) {
					$record['value'] = 'true' === $lower ? true : ( 'false' === $lower ? false : null );
					$ok              = true;
				}
			}
			$ok = $ok && isset( $significant[ $j + 1 ] ) && ')' === $significant[ $j ]['id'] && ';' === $significant[ $j + 1 ]['id'];

			if ( ! WPEM_Dotenv::is_constant_name( $key ) ) {
				$record['reason'] = __( 'name is reserved or not UPPER_CASE', 'wp-environment-manager' );
			} elseif ( ! $ok ) {
				$record['reason'] = __( 'value is calculated, not a plain value', 'wp-environment-manager' );
			} elseif ( null !== $prev && ! in_array( $prev, array( ';', '{', '}', T_OPEN_TAG ), true ) ) {
				$record['reason'] = __( 'inside a condition', 'wp-environment-manager' );
			} else {
				$record['movable'] = true;
				$record['end']     = $significant[ $j + 1 ]['end'];
			}
			$found[] = $record;
		}

		// A constant defined more than once (for example in if/else branches) is left alone.
		$counts = array_count_values( array_column( $found, 'key' ) );
		foreach ( $found as &$record ) {
			if ( $record['movable'] && $counts[ $record['key'] ] > 1 ) {
				$record['movable'] = false;
				$record['reason']  = __( 'defined more than once', 'wp-environment-manager' );
			}
		}
		unset( $record );

		return $found;
	}

	/**
	 * Names defined anywhere in wp-config.php outside the block.
	 *
	 * @param string $contents wp-config.php.
	 * @return string[]
	 */
	public static function defined_keys( $contents ) {
		return array_values( array_unique( array_column( self::scan_defines( $contents ), 'key' ) ) );
	}

	/**
	 * Names already moved to .env.
	 *
	 * @param string $contents wp-config.php.
	 * @return string[]
	 */
	public static function markers( $contents ) {
		return array_keys( self::marker_sources( $contents ) );
	}

	/**
	 * Names already moved out, with where each one now comes from (FROM_FILE or FROM_ENV).
	 *
	 * @param string $contents wp-config.php.
	 * @return array<string,string>
	 */
	public static function marker_sources( $contents ) {
		preg_match_all( self::MARKER_REGEX, $contents, $m, PREG_SET_ORDER );
		$sources = array();
		foreach ( $m as $match ) {
			$sources[ $match[1] ] = $match[2];
		}
		return $sources;
	}

	/**
	 * Replaces define() statements with marker comments.
	 *
	 * @param string $contents wp-config.php.
	 * @param array  $records  Movable records from scan_defines().
	 * @param string $source   FROM_FILE or FROM_ENV.
	 * @return string
	 */
	public static function apply_migration( $contents, array $records, $source = self::FROM_FILE ) {
		usort(
			$records,
			function ( $a, $b ) {
				return $b['start'] - $a['start'];
			}
		);
		foreach ( $records as $r ) {
			$contents = substr_replace( $contents, sprintf( self::MARKER, $r['key'], $source ), $r['start'], $r['end'] - $r['start'] );
		}
		return $contents;
	}

	/**
	 * Turns marker comments back into define() statements.
	 *
	 * @param string              $contents wp-config.php.
	 * @param array<string,mixed> $values   Typed values.
	 * @return string
	 */
	public static function revert_markers( $contents, array $values ) {
		return (string) preg_replace_callback(
			self::MARKER_REGEX,
			function ( $m ) use ( $values ) {
				return array_key_exists( $m[1], $values ) ? self::define_statement( $m[1], $values[ $m[1] ] ) : $m[0];
			},
			$contents
		);
	}

	/**
	 * @param string $key   Name.
	 * @param mixed  $value Typed value.
	 * @return string
	 */
	public static function define_statement( $key, $value ) {
		$php = ( is_bool( $value ) || null === $value ) ? WPEM_Dotenv::display( $value ) : var_export( $value, true );
		return "define( '" . $key . "', " . $php . ' );';
	}

	/**
	 * Fails if the code has a PHP syntax error.
	 *
	 * @param string $contents PHP code.
	 * @return true|WP_Error
	 */
	public static function validate( $contents ) {
		try {
			token_get_all( $contents, TOKEN_PARSE );
		} catch ( ParseError $e ) {
			return new WP_Error( 'wpem_syntax', sprintf( /* translators: %s: PHP error message */ __( 'The change would have broken wp-config.php (%s), so nothing was written.', 'wp-environment-manager' ), $e->getMessage() ) );
		}
		return true;
	}

	/**
	 * Checks, backs up and writes wp-config.php.
	 *
	 * @param string $new Contents to write.
	 * @param string $old Contents the change was based on.
	 * @return string|WP_Error Backup path.
	 */
	public static function write( $new, $old ) {
		$path = WPEM_Paths::wp_config_path();
		if ( '' === $path || ! is_writable( $path ) ) {
			return new WP_Error( 'wpem_config_locked', __( 'wp-config.php is not writable by PHP.', 'wp-environment-manager' ) );
		}
		$valid = self::validate( $new );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
		if ( @file_get_contents( $path ) !== $old ) {
			return new WP_Error( 'wpem_config_changed', __( 'wp-config.php changed while this was running. Reload the page and try again.', 'wp-environment-manager' ) );
		}
		$backup = WPEM_Files::backup( $path, WPEM_Paths::backup_dir(), 'wp-config', '.php' );
		if ( is_wp_error( $backup ) ) {
			return $backup;
		}
		$written      = WPEM_Files::atomic_write( $path, $new );
		self::$cached = false;
		return is_wp_error( $written ) ? $written : $backup;
	}

	/**
	 * Decodes a PHP string literal. Double-quoted strings are only accepted without
	 * "$" or "\", so nothing has to be interpreted.
	 *
	 * @param string $literal Token text, quotes included.
	 * @return string|null
	 */
	private static function php_string( $literal ) {
		$quote = substr( $literal, 0, 1 );
		$inner = substr( $literal, 1, -1 );
		if ( "'" === $quote ) {
			return strtr( $inner, array( '\\\\' => '\\', "\\'" => "'" ) );
		}
		if ( '"' === $quote && false === strpbrk( $inner, '\\$' ) ) {
			return $inner;
		}
		return null;
	}
}
