<?php
/**
 * WPEM_Dotenv: a small, dependency-free .env reader and writer.
 *
 * A copy of this file is placed in the private folder outside the web root and is
 * required from wp-config.php before WordPress starts. It must therefore never call
 * a WordPress function, and it must stay compatible with PHP 7.4+.
 *
 * Supported syntax, one assignment per line:
 *   KEY=value          unquoted; anything after " #" is a comment
 *   KEY="value"        escapes \n \r \t \" \\ \$ ; ${OTHER_KEY} is expanded
 *   KEY='value'        literal; nothing is expanded
 *   export KEY=value   the "export " prefix is ignored
 *   # a comment
 *
 * Unquoted true / false / null and whole numbers become bool / null / int.
 * Quoted values are always strings.
 *
 * @package WP_Environment_Manager
 */

if ( ! class_exists( 'WPEM_Dotenv', false ) ) :

	/**
	 * Parses .env files and defines their values as PHP constants.
	 */
	final class WPEM_Dotenv {

		const VERSION   = '2.0.0';
		const MAX_BYTES = 262144;

		/**
		 * Names a .env file may never define.
		 */
		const RESERVED = array( 'ABSPATH', 'WPINC', 'WPEM_PROJECT', 'WPEM_PRIVATE_DIR' );

		/**
		 * First line of a .env.php file. If the web server is asked for the file, PHP runs
		 * this line and stops, so nothing is sent to the browser.
		 */
		const PHP_GUARD = '<?php exit; ?>';

		/**
		 * Names whose values are secrets: never printed, never converted to bool/int.
		 */
		const SECRET = '/PASS|PWD|SECRET|TOKEN|SALT|PRIVATE|CREDENTIAL|KEY/i';

		/**
		 * Values loaded by boot().
		 *
		 * @var array<string,mixed>
		 */
		private static $values = array();

		/**
		 * What happened in boot(), shown on the plugin's admin screen.
		 *
		 * @var array<string,mixed>
		 */
		private static $status = array(
			'booted' => false,
			'loaded' => false,
			'base'   => '',
			'file'   => '',
			'error'  => '',
		);

		/**
		 * Loads <base>/<project>/.env and defines each UPPER_CASE key as a constant.
		 * Called from wp-config.php.
		 *
		 * @param string $base    Private folder, outside the web root.
		 * @param string $project Folder name of this site inside $base.
		 * @return bool True if the file was read.
		 */
		public static function boot( $base, $project ) {
			$base    = rtrim( str_replace( '\\', '/', (string) $base ), '/' );
			$project = (string) $project;

			self::$status['booted'] = true;
			self::$status['base']   = $base;

			if ( ! self::is_valid_project( $project ) ) {
				self::$status['error'] = 'invalid project name';
				return false;
			}

			// .env.php is the PHP-protected form used inside the web root.
			$dir                   = $base . '/' . $project;
			$file                  = @is_file( $dir . '/.env.php' ) ? $dir . '/.env.php' : $dir . '/.env';
			self::$status['file'] = $file;

			$error    = '';
			$contents = self::read_file( $file, $error );
			if ( null === $contents ) {
				self::$status['error'] = $error;
				return false;
			}

			foreach ( self::parse( $contents ) as $key => $value ) {
				self::$values[ $key ] = $value;
				if ( self::is_constant_name( $key ) && ! defined( $key ) ) {
					define( $key, $value );
				}
			}

			self::$status['loaded'] = true;
			return true;
		}

		/**
		 * Returns a loaded value.
		 *
		 * @param string $key     Name.
		 * @param mixed  $default Returned when the key is not set.
		 * @return mixed
		 */
		public static function get( $key, $default = null ) {
			return array_key_exists( $key, self::$values ) ? self::$values[ $key ] : $default;
		}

		/**
		 * What boot() did on this request.
		 *
		 * @return array<string,mixed>
		 */
		public static function status() {
			return self::$status;
		}

		/**
		 * Reads a .env file. Returns null and sets $error when it cannot.
		 *
		 * @param string $file  Path.
		 * @param string $error Set to the reason on failure.
		 * @return string|null
		 */
		public static function read_file( $file, &$error = '' ) {
			if ( ! @is_file( $file ) ) {
				$error = 'file not found';
				return null;
			}
			$size = @filesize( $file );
			if ( false === $size || $size > self::MAX_BYTES ) {
				$error = 'file is unreadable or larger than 256 KB';
				return null;
			}
			$contents = @file_get_contents( $file );
			if ( false === $contents ) {
				$error = 'file is not readable';
				return null;
			}
			if ( 0 === strncmp( $contents, "\xEF\xBB\xBF", 3 ) ) {
				$contents = substr( $contents, 3 );
			}
			if ( self::has_guard( $contents ) ) {
				$contents = (string) preg_replace( '/^[^\r\n]*(\r\n|\n|\r)?/', '', $contents, 1 );
			}
			return $contents;
		}

		/**
		 * Whether raw file contents start with the PHP_GUARD line.
		 *
		 * @param string $raw Contents as stored on disk.
		 * @return bool
		 */
		public static function has_guard( $raw ) {
			return 0 === strncmp( ltrim( (string) $raw, "\xEF\xBB\xBF" ), self::PHP_GUARD, strlen( self::PHP_GUARD ) );
		}

		/**
		 * Contents as they must be stored in $file: .php files get the PHP_GUARD line first.
		 *
		 * @param string $file     Target path.
		 * @param string $contents .env text.
		 * @return string
		 */
		public static function to_file( $file, $contents ) {
			if ( '.php' !== substr( $file, -4 ) || self::has_guard( $contents ) ) {
				return $contents;
			}
			$eol = false !== strpos( $contents, "\r\n" ) ? "\r\n" : "\n";
			return self::PHP_GUARD . $eol . $contents;
		}

		/**
		 * Reads a server environment variable the same way the wp-config.php block does.
		 *
		 * @param string $key Name.
		 * @return array{0:bool,1:mixed} Found, typed value.
		 */
		public static function server_value( $key ) {
			if ( ! self::is_server_name( $key ) ) {
				return array( false, null );
			}
			$value = getenv( $key );
			if ( false === $value ) {
				return array( false, null );
			}
			if ( preg_match( self::SECRET, $key ) ) {
				return array( true, $value );
			}
			return array(
				true,
				self::typed(
					array(
						'value'  => $value,
						'quoted' => false,
					)
				),
			);
		}

		/**
		 * Whether a server environment variable may become a constant. HTTP_* names are
		 * refused because under FastCGI they come from request headers.
		 *
		 * @param string $key Name.
		 * @return bool
		 */
		public static function is_server_name( $key ) {
			return (bool) preg_match( '/^[A-Z][A-Z0-9_]*$/', $key )
				&& ! preg_match( '/^(HTTP_|WPEM_)/', $key )
				&& ! in_array( $key, array( 'ABSPATH', 'WPINC' ), true );
		}

		/**
		 * Parses .env text into typed values. Lines with errors are skipped;
		 * when a key repeats, the last one wins.
		 *
		 * @param string $contents File contents.
		 * @return array<string,mixed>
		 */
		public static function parse( $contents ) {
			$values = array();
			foreach ( self::scan( $contents ) as $record ) {
				if ( null !== $record['key'] ) {
					$values[ $record['key'] ] = self::typed( $record );
				}
			}
			return $values;
		}

		/**
		 * Splits .env text into one record per line.
		 *
		 * Each record: line, raw, key (null for comments, blank and invalid lines),
		 * value (decoded string), quoted, error.
		 *
		 * @param string $contents File contents.
		 * @return array<int,array<string,mixed>>
		 */
		public static function scan( $contents ) {
			$records = array();
			$context = array();
			$lines   = preg_split( '/\r\n|\n|\r/', (string) $contents );

			foreach ( $lines as $index => $raw ) {
				$record = array(
					'line'   => $index + 1,
					'raw'    => $raw,
					'key'    => null,
					'value'  => null,
					'quoted' => false,
					'error'  => '',
				);

				$text = trim( $raw );
				if ( '' === $text || '#' === $text[0] ) {
					$records[] = $record;
					continue;
				}
				if ( 0 === strncmp( $text, 'export ', 7 ) ) {
					$text = ltrim( substr( $text, 7 ) );
				}
				if ( ! preg_match( '/^([A-Za-z_][A-Za-z0-9_]*)[ \t]*=[ \t]*(.*)$/s', $text, $m ) ) {
					$record['error'] = 'expected KEY=value';
					$records[]       = $record;
					continue;
				}

				list( $value, $quoted, $error ) = self::parse_value( $m[2], $context );
				if ( '' !== $error ) {
					$record['error'] = $error;
				} else {
					$record['key']      = $m[1];
					$record['value']    = $value;
					$record['quoted']   = $quoted;
					$context[ $m[1] ] = $value;
				}
				$records[] = $record;
			}

			return $records;
		}

		/**
		 * Decodes the part after "=".
		 *
		 * @param string               $text    Raw value text.
		 * @param array<string,string> $context Values of earlier keys, for ${KEY}.
		 * @return array{0:string|null,1:bool,2:string} Value, quoted, error.
		 */
		private static function parse_value( $text, array $context ) {
			$first = '' === $text ? '' : $text[0];

			if ( "'" === $first ) {
				$end = strpos( $text, "'", 1 );
				if ( false === $end ) {
					return array( null, true, 'missing closing quote' );
				}
				$value = substr( $text, 1, $end - 1 );
				$rest  = substr( $text, $end + 1 );
			} elseif ( '"' === $first ) {
				$value  = '';
				$end    = -1;
				$length = strlen( $text );
				$escape = array(
					'n'  => "\n",
					'r'  => "\r",
					't'  => "\t",
					'"'  => '"',
					'\\' => '\\',
					'$'  => '$',
				);
				for ( $i = 1; $i < $length; $i++ ) {
					$char = $text[ $i ];
					if ( '\\' === $char && $i + 1 < $length ) {
						$next   = $text[ $i + 1 ];
						$value .= isset( $escape[ $next ] ) ? $escape[ $next ] : $char . $next;
						++$i;
						continue;
					}
					if ( '"' === $char ) {
						$end = $i;
						break;
					}
					if ( '$' === $char && $i + 1 < $length && '{' === $text[ $i + 1 ] ) {
						$close = strpos( $text, '}', $i + 2 );
						if ( false !== $close ) {
							$name = substr( $text, $i + 2, $close - $i - 2 );
							if ( preg_match( '/^[A-Za-z_][A-Za-z0-9_]*$/', $name ) ) {
								$value .= self::lookup( $name, $context );
								$i      = $close;
								continue;
							}
						}
					}
					$value .= $char;
				}
				if ( -1 === $end ) {
					return array( null, true, 'missing closing quote' );
				}
				$rest = substr( $text, $end + 1 );
			} else {
				$value = '#' === $first ? '' : trim( (string) preg_replace( '/\s#.*$/s', '', $text ) );
				$value = preg_replace_callback(
					'/\$\{([A-Za-z_][A-Za-z0-9_]*)\}/',
					function ( $m ) use ( $context ) {
						return WPEM_Dotenv::lookup( $m[1], $context );
					},
					$value
				);
				return array( $value, false, '' );
			}

			$rest = trim( $rest );
			if ( '' !== $rest && '#' !== $rest[0] ) {
				return array( null, true, 'unexpected text after the closing quote' );
			}
			return array( $value, true, '' );
		}

		/**
		 * Value for ${NAME}: an earlier key in the same file, else the process environment.
		 *
		 * @param string               $name    Name.
		 * @param array<string,string> $context Earlier keys.
		 * @return string
		 */
		public static function lookup( $name, array $context ) {
			if ( array_key_exists( $name, $context ) ) {
				return (string) $context[ $name ];
			}
			$env = getenv( $name );
			return false === $env ? '' : (string) $env;
		}

		/**
		 * Typed value of a scanned record.
		 *
		 * @param array<string,mixed> $record From scan().
		 * @return mixed
		 */
		public static function typed( array $record ) {
			$value = (string) $record['value'];
			if ( $record['quoted'] ) {
				return $value;
			}
			switch ( strtolower( $value ) ) {
				case 'true':
					return true;
				case 'false':
					return false;
				case 'null':
					return null;
			}
			if ( preg_match( '/^-?(?:0|[1-9][0-9]{0,17})$/', $value ) ) {
				return (int) $value;
			}
			return $value;
		}

		/**
		 * Text shown for a typed value.
		 *
		 * @param mixed $value Value.
		 * @return string
		 */
		public static function display( $value ) {
			if ( true === $value ) {
				return 'true';
			}
			if ( false === $value ) {
				return 'false';
			}
			if ( null === $value ) {
				return 'null';
			}
			return (string) $value;
		}

		/**
		 * Formats a typed value for the right-hand side of KEY=. Strings are always
		 * double-quoted and escaped, so they read back exactly as written.
		 *
		 * @param mixed $value Value.
		 * @return string
		 */
		public static function format_value( $value ) {
			if ( is_bool( $value ) || null === $value ) {
				return self::display( $value );
			}
			if ( is_int( $value ) ) {
				return (string) $value;
			}
			return '"' . strtr(
				(string) $value,
				array(
					'\\' => '\\\\',
					'"'  => '\\"',
					'$'  => '\\$',
					"\n" => '\\n',
					"\r" => '\\r',
					"\t" => '\\t',
				)
			) . '"';
		}

		/**
		 * Applies $values to existing .env text. Comments, blank lines and unchanged
		 * lines stay as they are; changed keys are rewritten in place; keys missing
		 * from $values are removed; new keys are appended.
		 *
		 * @param string              $contents Current file contents.
		 * @param array<string,mixed> $values   The complete set of typed values to keep.
		 * @return string
		 */
		public static function update_contents( $contents, array $values ) {
			$eol  = false !== strpos( (string) $contents, "\r\n" ) ? "\r\n" : "\n";
			$out  = array();
			$seen = array();

			$records = self::scan( $contents );
			if ( $records && '' === $records[ count( $records ) - 1 ]['raw'] ) {
				array_pop( $records ); // The empty "line" after the final line break.
			}

			foreach ( $records as $record ) {
				$key = $record['key'];
				if ( null === $key ) {
					$out[] = $record['raw'];
					continue;
				}
				if ( ! array_key_exists( $key, $values ) || isset( $seen[ $key ] ) ) {
					continue;
				}
				$seen[ $key ] = true;
				$out[]        = self::typed( $record ) === $values[ $key ]
					? $record['raw']
					: $key . '=' . self::format_value( $values[ $key ] );
			}

			foreach ( $values as $key => $value ) {
				if ( ! isset( $seen[ $key ] ) ) {
					$out[] = $key . '=' . self::format_value( $value );
				}
			}

			while ( $out && '' === trim( (string) end( $out ) ) ) {
				array_pop( $out );
			}
			return implode( $eol, $out ) . $eol;
		}

		/**
		 * Whether a key is defined as a PHP constant by boot().
		 *
		 * @param string $key Name.
		 * @return bool
		 */
		public static function is_constant_name( $key ) {
			return (bool) preg_match( '/^[A-Z_][A-Z0-9_]*$/', $key )
				&& ! in_array( $key, self::RESERVED, true )
				&& 0 !== strpos( $key, 'WPEM_' );
		}

		/**
		 * Whether a project folder name is safe to use in a path.
		 *
		 * @param string $project Name.
		 * @return bool
		 */
		public static function is_valid_project( $project ) {
			return (bool) preg_match( '/^[A-Za-z0-9][A-Za-z0-9._-]{0,99}$/', $project )
				&& false === strpos( $project, '..' );
		}
	}

	if ( ! function_exists( 'wpem_env' ) ) {
		/**
		 * Reads a value from the site's .env file.
		 *
		 * @param string $key     Name.
		 * @param mixed  $default Returned when the key is not set.
		 * @return mixed
		 */
		function wpem_env( $key, $default = null ) {
			return WPEM_Dotenv::get( $key, $default );
		}
	}

endif;
