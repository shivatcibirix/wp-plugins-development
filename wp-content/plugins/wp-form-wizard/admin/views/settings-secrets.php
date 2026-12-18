<?php
/**
 * Part of the Global Settings screen: "How passwords and secret keys are stored".
 *
 * Shown under the settings of every section that has a "password" type setting (SMTP, reCAPTCHA, Turnstile),
 * from admin/views/settings.php. Explains the encryption (includes/encryption.php), shows which key this site
 * uses, and how to keep secrets readable when the site moves (WPFW_ENCRYPTION_KEY in wp-config.php).
 *
 * The box is open by default (owner, 2026-12-14); the title still closes and opens it.
 *
 * Data: $args['section'] (the section definition).
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$can_encrypt = wpfw_can_encrypt();
$own_key     = defined( 'WPFW_ENCRYPTION_KEY' ) && '' !== (string) WPFW_ENCRYPTION_KEY;

// Any secret of this section that can't be decrypted any more?
$unreadable = false;
foreach ( $args['section']['fields'] as $secret_key => $secret_def ) {
	if ( 'password' === $secret_def['type'] && wpfw_secret_unreadable( $secret_key ) ) {
		$unreadable = true;
		break;
	}
}

$snippet = "define( 'WPFW_ENCRYPTION_KEY', 'put-a-long-random-text-here' );";
?>
<details class="wpfw-secrets-info" open>
	<summary>
		<span class="dashicons dashicons-lock" aria-hidden="true"></span>
		<?php esc_html_e( 'How passwords and secret keys are stored', 'wp-form-wizard' ); ?>
	</summary>

	<div class="wpfw-secrets-info-body">
		<?php if ( $can_encrypt ) : ?>
			<p><?php esc_html_e( 'Passwords and secret keys on this screen are saved encrypted (AES-256) in the WordPress database. The encryption key comes from your wp-config.php file and is never saved in the database, so a database backup or leak does not reveal them.', 'wp-form-wizard' ); ?></p>

			<p class="wpfw-secrets-status">
				<strong><?php esc_html_e( 'Encryption key on this site:', 'wp-form-wizard' ); ?></strong>
				<?php if ( $own_key ) : ?>
					<?php
					/* translators: %s: the constant name WPFW_ENCRYPTION_KEY */
					printf( esc_html__( 'your own %s in wp-config.php.', 'wp-form-wizard' ), '<code>WPFW_ENCRYPTION_KEY</code>' );
					?>
				<?php else : ?>
					<?php
					/* translators: 1: LOGGED_IN_KEY, 2: LOGGED_IN_SALT */
					printf( esc_html__( 'the WordPress security keys %1$s and %2$s in wp-config.php.', 'wp-form-wizard' ), '<code>LOGGED_IN_KEY</code>', '<code>LOGGED_IN_SALT</code>' );
					?>
				<?php endif; ?>
			</p>

			<?php if ( $unreadable ) : ?>
				<p class="wpfw-secrets-alert">
					<span class="dashicons dashicons-warning" aria-hidden="true"></span>
					<?php esc_html_e( 'A saved value on this screen can no longer be read because the encryption key has changed. Please enter it again and save.', 'wp-form-wizard' ); ?>
				</p>
			<?php endif; ?>

			<h3><?php esc_html_e( 'Moving this site or changing wp-config.php', 'wp-form-wizard' ); ?></h3>
			<p>
				<?php
				if ( $own_key ) {
					esc_html_e( 'Keep the same WPFW_ENCRYPTION_KEY line in wp-config.php when you move the site, and the saved secrets keep working. If you change or remove it, enter the passwords and secret keys again.', 'wp-form-wizard' );
				} else {
					esc_html_e( 'If the security keys in wp-config.php change (for example a new wp-config.php after moving the site, or new keys after a security clean-up), the saved secrets can no longer be read and you have to enter them again.', 'wp-form-wizard' );
				}
				?>
			</p>

			<?php if ( ! $own_key ) : ?>
				<p><?php esc_html_e( 'To avoid this, add your own encryption key to wp-config.php, above the line "That\'s all, stop editing!":', 'wp-form-wizard' ); ?></p>
				<pre class="wpfw-secrets-code"><code><?php echo esc_html( $snippet ); ?></code></pre>
				<ul>
					<li><?php esc_html_e( 'Use at least 32 random characters and keep them secret, like a password.', 'wp-form-wizard' ); ?></li>
					<li><?php esc_html_e( 'After adding it, enter the passwords and secret keys on these screens again and save.', 'wp-form-wizard' ); ?></li>
					<li><?php esc_html_e( 'Keep the same line when you move the site to a new server.', 'wp-form-wizard' ); ?></li>
				</ul>
			<?php endif; ?>
		<?php else : ?>
			<p class="wpfw-secrets-alert">
				<span class="dashicons dashicons-warning" aria-hidden="true"></span>
				<?php esc_html_e( 'This server cannot encrypt (the PHP OpenSSL extension is missing), so passwords and secret keys are saved as plain text in the database. Ask your hosting provider to enable OpenSSL, then save these settings again.', 'wp-form-wizard' ); ?>
			</p>
		<?php endif; ?>
	</div>
</details>
