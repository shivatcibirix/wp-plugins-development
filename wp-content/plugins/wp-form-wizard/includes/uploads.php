<?php
/**
 * File Upload field: reading, validating and storing uploaded files.
 *
 * Flow (see includes/ajax.php):
 *   1. wpfw_get_submitted_files()  Read $_FILES['wpfw_files'][field_name][] into a simple list per field.
 *   2. wpfw_validate_file_field()  Called by wpfw_validate_submission(): required, max files, size, real file type.
 *   3. wpfw_handle_uploads()       Only after the WHOLE form is valid: move files to
 *                                  wp-content/uploads/wp-form-wizard/{year}/{month}/ and return their URLs.
 *
 * Files get a random prefix in their name, and the folder has an .htaccess that blocks PHP execution
 * and directory listing (Apache). On Nginx, add an equivalent rule for /wp-content/uploads/wp-form-wizard/.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default allowed extensions when a field doesn't set its own.
 *
 * @return array
 */
function wpfw_default_file_extensions() {
	return apply_filters( 'wpfw_default_file_extensions', array( 'jpg', 'jpeg', 'png', 'pdf' ) );
}

/**
 * Every file extension WordPress allows for the current user.
 *
 * @return array
 */
function wpfw_wp_allowed_extensions() {
	$extensions = array();
	foreach ( array_keys( get_allowed_mime_types() ) as $pattern ) {
		$extensions = array_merge( $extensions, explode( '|', $pattern ) );
	}
	return $extensions;
}

/**
 * Allowed extensions for a field (always limited to what WordPress allows).
 *
 * @param array $field File field.
 * @return array
 */
function wpfw_file_allowed_extensions( $field ) {
	$list = ! empty( $field['allowed_extensions'] )
		? array_filter( array_map( 'trim', explode( ',', strtolower( $field['allowed_extensions'] ) ) ) )
		: wpfw_default_file_extensions();

	return array_values( array_intersect( $list, wpfw_wp_allowed_extensions() ) );
}

/**
 * Extension => MIME type map for the given extensions (used for the real file type check).
 *
 * @param array $extensions Extensions.
 * @return array
 */
function wpfw_mimes_for_extensions( $extensions ) {
	$mimes = array();
	foreach ( get_allowed_mime_types() as $pattern => $mime ) {
		foreach ( explode( '|', $pattern ) as $ext ) {
			if ( in_array( $ext, $extensions, true ) ) {
				$mimes[ $ext ] = $mime;
			}
		}
	}
	return $mimes;
}

/**
 * Max size in bytes for one file of this field (never more than the server allows).
 *
 * @param array $field File field.
 * @return int
 */
function wpfw_file_max_bytes( $field ) {
	$mb = isset( $field['max_file_size'] ) ? (float) $field['max_file_size'] : 2;
	return (int) min( $mb * MB_IN_BYTES, wp_max_upload_size() );
}

/**
 * Read uploaded files (inputs named wpfw_files[field_name][]) into:
 *   array( 'field_name' => array( array( name, type, tmp_name, error, size ), ... ) )
 * Empty file inputs are skipped.
 *
 * @return array
 */
function wpfw_get_submitted_files() {
	$files = array();

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is checked in wpfw_ajax_submit().
	if ( empty( $_FILES['wpfw_files']['name'] ) || ! is_array( $_FILES['wpfw_files']['name'] ) ) {
		return $files;
	}

	$raw = $_FILES['wpfw_files']; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput

	foreach ( $raw['name'] as $field_name => $names ) {
		foreach ( (array) $names as $i => $name ) {
			$get = function ( $key ) use ( $raw, $field_name, $i ) {
				$value = isset( $raw[ $key ][ $field_name ] ) ? $raw[ $key ][ $field_name ] : null;
				return is_array( $value ) ? ( isset( $value[ $i ] ) ? $value[ $i ] : null ) : $value;
			};

			$error = (int) $get( 'error' );
			if ( UPLOAD_ERR_NO_FILE === $error || ! is_string( $name ) ) {
				continue;
			}

			$files[ (string) $field_name ][] = array(
				'name'     => $name,
				'type'     => (string) $get( 'type' ),
				'tmp_name' => (string) $get( 'tmp_name' ),
				'error'    => $error,
				'size'     => (int) $get( 'size' ),
			);
		}
	}

	return $files;
}

/**
 * Validate the files sent for one File Upload field. Nothing is saved here.
 *
 * @param array $field File field.
 * @param array $files Files for this field (from wpfw_get_submitted_files()).
 * @return string Error message, or '' if valid.
 */
function wpfw_validate_file_field( $field, $files ) {
	$label = ! empty( $field['label'] ) ? $field['label'] : $field['name'];
	$count = count( $files );

	if ( 0 === $count ) {
		if ( empty( $field['rules']['required'] ) ) {
			return '';
		}
		if ( ! empty( $field['messages']['required'] ) ) {
			return $field['messages']['required'];
		}
		return wpfw_validation_message( 'required', array( 'label' => $label ) );
	}

	$max_files = max( 1, isset( $field['max_files'] ) ? (int) $field['max_files'] : 1 );
	if ( $count > $max_files ) {
		return wpfw_validation_message(
			'file_count',
			array(
				'label' => $label,
				'limit' => $max_files,
			)
		);
	}

	$max_bytes  = wpfw_file_max_bytes( $field );
	$extensions = wpfw_file_allowed_extensions( $field );
	$mimes      = wpfw_mimes_for_extensions( $extensions );

	foreach ( $files as $file ) {
		$name = sanitize_file_name( $file['name'] );

		if ( in_array( $file['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) || $file['size'] > $max_bytes ) {
			return wpfw_validation_message(
				'file_size',
				array(
					'label' => $label,
					'file'  => $name,
					'limit' => size_format( $max_bytes ),
				)
			);
		}

		if ( UPLOAD_ERR_OK !== $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
			/* translators: %s: file name */
			return sprintf( __( '%s could not be uploaded. Please try again.', 'wp-form-wizard' ), $name );
		}

		// Checks the extension AND the real file content against the allowed types.
		$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], $mimes );
		if ( empty( $check['ext'] ) || empty( $check['type'] ) ) {
			return wpfw_validation_message(
				'file_type',
				array(
					'label' => $label,
					'file'  => $name,
					'types' => implode( ', ', $extensions ),
				)
			);
		}
	}

	return (string) apply_filters( 'wpfw_validate_file_field', '', $field, $files );
}

/**
 * Move the uploaded files of all File Upload fields. Call only after the whole form passed validation.
 *
 * @param array $fields Form structure.
 * @param array $files  From wpfw_get_submitted_files().
 * @return array|WP_Error field_name => array of file URLs.
 */
function wpfw_handle_uploads( $fields, $files ) {
	$result = array();

	foreach ( wpfw_get_input_fields( $fields ) as $field ) {
		if ( 'file' !== $field['type'] || empty( $field['name'] ) ) {
			continue;
		}

		$urls = array();
		foreach ( isset( $files[ $field['name'] ] ) ? $files[ $field['name'] ] : array() as $file ) {
			$url = wpfw_move_uploaded_file( $file, $field );
			if ( is_wp_error( $url ) ) {
				return $url;
			}
			$urls[] = $url;
		}

		$result[ $field['name'] ] = $urls;
	}

	return $result;
}

/**
 * Move one validated file into the plugin's upload folder.
 *
 * @param array $file  One file from wpfw_get_submitted_files().
 * @param array $field File field.
 * @return string|WP_Error File URL.
 */
function wpfw_move_uploaded_file( $file, $field ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';

	wpfw_prepare_upload_dir();

	add_filter( 'upload_dir', 'wpfw_upload_dir' );
	$upload = wp_handle_upload(
		$file,
		array(
			'test_form'                => false,
			'mimes'                    => wpfw_mimes_for_extensions( wpfw_file_allowed_extensions( $field ) ),
			'unique_filename_callback' => 'wpfw_unique_upload_filename',
		)
	);
	remove_filter( 'upload_dir', 'wpfw_upload_dir' );

	if ( isset( $upload['error'] ) ) {
		return new WP_Error( 'wpfw_upload_failed', $upload['error'] );
	}

	do_action( 'wpfw_file_uploaded', $upload, $field );

	return $upload['url'];
}

/**
 * "upload_dir" filter: put form uploads in uploads/wp-form-wizard/{year}/{month}.
 *
 * @param array $dirs Upload dir data.
 * @return array
 */
function wpfw_upload_dir( $dirs ) {
	$dirs['subdir'] = '/wp-form-wizard' . $dirs['subdir'];
	$dirs['path']   = $dirs['basedir'] . $dirs['subdir'];
	$dirs['url']    = $dirs['baseurl'] . $dirs['subdir'];
	return $dirs;
}

/**
 * Random prefix so uploaded file URLs can't be guessed.
 *
 * @param string $dir  Directory.
 * @param string $name Sanitized file name (with extension).
 * @param string $ext  Extension.
 * @return string
 */
function wpfw_unique_upload_filename( $dir, $name, $ext ) {
	do {
		$filename = strtolower( wp_generate_password( 16, false ) ) . '-' . $name;
	} while ( file_exists( trailingslashit( $dir ) . $filename ) );

	return $filename;
}

/**
 * Create uploads/wp-form-wizard/ with protection files (once).
 */
function wpfw_prepare_upload_dir() {
	$uploads = wp_upload_dir( null, false );
	$base    = trailingslashit( $uploads['basedir'] ) . 'wp-form-wizard';

	if ( ! wp_mkdir_p( $base ) ) {
		return;
	}

	if ( ! file_exists( $base . '/.htaccess' ) ) {
		$rules = "# WP Form Wizard: no script execution or folder listing.\n"
			. "Options -Indexes\n"
			. "<FilesMatch \"\\.(php|php[0-9]|phtml|phar|pl|py|cgi|sh)$\">\n"
			. "\tRequire all denied\n"
			. "</FilesMatch>\n";
		file_put_contents( $base . '/.htaccess', $rules ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	if ( ! file_exists( $base . '/index.php' ) ) {
		file_put_contents( $base . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}
}
