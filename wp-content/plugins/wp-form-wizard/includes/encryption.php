<?php
/**
 * Encryption of secret settings (SMTP password, reCAPTCHA / Turnstile Secret Keys).
 *
 * Why: these values are stored in the database (option "wpfw_settings"). Encrypted, a database backup or leak
 * shows only scrambled text. The plugin still needs the real value (e.g. to log in to the SMTP server),
 * so they are encrypted (can be turned back), not hashed.
 *
 * How:
 *   - AES-256-GCM (PHP OpenSSL). GCM also detects a wrong key or a changed value.
 *   - Stored format: "wpfw-enc:v1:" + base64( 12-byte IV + 16-byte tag + encrypted text ).
 *   - Key: from the WPFW_ENCRYPTION_KEY constant if wp-config.php defines one, otherwise from the site's
 *     LOGGED_IN_KEY + LOGGED_IN_SALT in wp-config.php. The key is never stored in the database.
 *
 * Where it is used:
 *   - Saving (admin/settings.php): every "password" type setting is encrypted before update_option().
 *   - Reading: wpfw_get_settings() (includes/functions.php) decrypts every value with the "wpfw-enc:" prefix,
 *     so wpfw_get_setting( 'smtp_password' ) returns the real password.
 *   - Older plain-text values are encrypted once by wpfw_encrypt_saved_secrets() (admin_init).
 *
 * If the key changes (new security keys in wp-config.php, or the site moved with a new wp-config.php), saved
 * secrets can't be decrypted any more: they read as empty and the Settings screen asks to enter them again.
 * To keep secrets readable across such changes, define your own key in wp-config.php:
 *   define( 'WPFW_ENCRYPTION_KEY', 'a long random text' );
 * (Changing or adding this constant later also means entering the secrets again.)
 *
 * Without OpenSSL (very rare), values are saved as plain text, as before.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

define( 'WPFW_ENCRYPTED_PREFIX', 'wpfw-enc:v1:' );

/**
 * Keys of the secret settings. Used to encrypt values saved before encryption existed.
 * (New "password" type settings are encrypted on save anyway; add their keys here only for old plain values.)
 *
 * @return string[]
 */
function wpfw_secret_setting_keys() {
	return apply_filters( 'wpfw_secret_setting_keys', array( 'smtp_password', 'recaptcha_secret_key', 'turnstile_secret_key' ) );
}

/**
 * Whether this server can encrypt (PHP OpenSSL with AES-256-GCM).
 *
 * @return bool
 */
function wpfw_can_encrypt() {
	return function_exists( 'openssl_encrypt' )
		&& function_exists( 'openssl_get_cipher_methods' )
		&& in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true );
}

/**
 * The 32-byte encryption key, made from secrets in wp-config.php (never from the database).
 *
 * @return string Binary key.
 */
function wpfw_encryption_key() {
	if ( defined( 'WPFW_ENCRYPTION_KEY' ) && '' !== (string) WPFW_ENCRYPTION_KEY ) {
		$material = (string) WPFW_ENCRYPTION_KEY;
	} elseif ( defined( 'LOGGED_IN_KEY' ) && defined( 'LOGGED_IN_SALT' ) ) {
		$material = LOGGED_IN_KEY . LOGGED_IN_SALT;
	} else {
		// No keys in wp-config.php (badly set up site): this only hides the value, it doesn't protect it.
		$material = 'wpfw-no-wp-config-keys';
	}

	return hash_hmac( 'sha256', 'wp-form-wizard-secrets', $material, true );
}

/**
 * Whether a stored value is encrypted by this plugin.
 *
 * @param mixed $value Stored value.
 * @return bool
 */
function wpfw_is_encrypted( $value ) {
	return is_string( $value ) && 0 === strpos( $value, WPFW_ENCRYPTED_PREFIX );
}

/**
 * Encrypt a secret for storage. Empty and already encrypted values are returned unchanged.
 *
 * @param string $plain Secret in plain text.
 * @return string Encrypted value (or the plain value when this server can't encrypt).
 */
function wpfw_encrypt( $plain ) {
	$plain = (string) $plain;
	if ( '' === $plain || wpfw_is_encrypted( $plain ) || ! wpfw_can_encrypt() ) {
		return $plain;
	}

	$iv     = random_bytes( 12 );
	$tag    = '';
	$cipher = openssl_encrypt( $plain, 'aes-256-gcm', wpfw_encryption_key(), OPENSSL_RAW_DATA, $iv, $tag );

	if ( false === $cipher ) {
		return $plain;
	}

	return WPFW_ENCRYPTED_PREFIX . base64_encode( $iv . $tag . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Stores binary data as text, not obfuscation.
}

/**
 * Decrypt a stored secret. Values without the prefix (older plain text) are returned unchanged.
 *
 * @param string $value Stored value.
 * @return string|false The secret, or false when it can't be decrypted (the key changed, or the value is damaged).
 */
function wpfw_decrypt( $value ) {
	if ( ! wpfw_is_encrypted( $value ) ) {
		return (string) $value;
	}

	if ( ! wpfw_can_encrypt() ) {
		return false;
	}

	$data = base64_decode( substr( $value, strlen( WPFW_ENCRYPTED_PREFIX ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- See wpfw_encrypt().
	if ( false === $data || strlen( $data ) <= 28 ) {
		return false;
	}

	$plain = openssl_decrypt( substr( $data, 28 ), 'aes-256-gcm', wpfw_encryption_key(), OPENSSL_RAW_DATA, substr( $data, 0, 12 ), substr( $data, 12, 16 ) );

	return false === $plain ? false : $plain;
}

/**
 * Whether a saved secret exists but can't be decrypted any more (the key changed).
 * The Settings screen uses this to ask for the value again.
 *
 * @param string $key Setting key.
 * @return bool
 */
function wpfw_secret_unreadable( $key ) {
	$saved = get_option( 'wpfw_settings', array() );

	return is_array( $saved ) && isset( $saved[ $key ] ) && wpfw_is_encrypted( $saved[ $key ] ) && false === wpfw_decrypt( $saved[ $key ] );
}

/**
 * Encrypt secrets that were saved as plain text before encryption was added.
 * Runs in the admin; writes to the database only when a plain value is found.
 */
function wpfw_encrypt_saved_secrets() {
	if ( ! wpfw_can_encrypt() ) {
		return;
	}

	$saved = get_option( 'wpfw_settings', array() );
	if ( ! is_array( $saved ) ) {
		return;
	}

	$changed = false;
	foreach ( wpfw_secret_setting_keys() as $key ) {
		if ( isset( $saved[ $key ] ) && is_string( $saved[ $key ] ) && '' !== $saved[ $key ] && ! wpfw_is_encrypted( $saved[ $key ] ) ) {
			$saved[ $key ] = wpfw_encrypt( $saved[ $key ] );
			$changed       = true;
		}
	}

	if ( $changed ) {
		update_option( 'wpfw_settings', $saved );
	}
}
add_action( 'admin_init', 'wpfw_encrypt_saved_secrets' );
