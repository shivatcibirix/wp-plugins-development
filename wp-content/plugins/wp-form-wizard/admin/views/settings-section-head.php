<?php
/**
 * Part of a settings screen: the title, description (with optional link) and note of one section.
 *
 * Used by Global Settings and a form's Form Settings. Data: $args['section'] (title, description, link, note, note_link).
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$section = $args['section'];
?>
<div class="wpfw-settings-head">
	<h2 class="wpfw-settings-title"><?php echo esc_html( $section['title'] ); ?></h2>

	<?php if ( ! empty( $section['description'] ) ) : ?>
		<p class="wpfw-settings-description">
			<?php echo esc_html( $section['description'] ); ?>
			<?php
			if ( ! empty( $section['link'] ) ) {
				echo wpfw_settings_new_tab_link( $section['link'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the helper.
			}
			?>
		</p>
	<?php endif; ?>

	<?php if ( ! empty( $section['note'] ) ) : ?>
		<p class="wpfw-settings-note">
			<?php
			$note = esc_html( $section['note'] );
			if ( ! empty( $section['note_link'] ) ) {
				$note = false !== strpos( $note, '%s' )
					? sprintf( $note, wpfw_settings_new_tab_link( $section['note_link'] ) )
					: $note . ' ' . wpfw_settings_new_tab_link( $section['note_link'] );
			}
			echo $note; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			?>
		</p>
	<?php endif; ?>
</div>
