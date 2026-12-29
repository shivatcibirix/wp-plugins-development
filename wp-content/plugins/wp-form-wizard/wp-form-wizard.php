<?php
/**
 * Plugin Name:       WP Form Wizard
 * Plugin URI:
 * Description:       Create unlimited forms with AJAX submission and server-side validation.
 * Version:           1.0.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-form-wizard
 * Domain Path:       /languages
 *
 * File map (procedural, no classes):
 *   includes/functions.php   General helpers (table names, form getters, templates).
 *   includes/encryption.php  Encrypts secret settings (SMTP password, secret keys) in the database.
 *   includes/install.php     Activation, custom tables, DB upgrades.
 *   includes/forms.php       Forms CRUD: list, count, create, update, duplicate, delete.
 *   includes/fields.php      Field types registry + editor setting controls + field sanitizing.
 *   includes/conditions.php  Conditional logic: which fields are shown (front end + submit).
 *   includes/uploads.php     File Upload field: validate + store uploaded files.
 *   includes/validation.php  Server-side validation + sanitization.
 *   includes/security.php    Spam protection: honeypot field.
 *   includes/entries.php     Saving submissions (entries).
 *   includes/notifications.php  Email notifications: storage, placeholder tags, sending (SMTP).
 *   includes/confirmation.php   What visitors see after submitting: message, Hide / Reset Form, redirects.
 *   includes/entry-crm.php   CRM results per entry (stored in wpfw_entry_details as "crm:{slug}").
 *   includes/integrations.php  Integrations registry (Webhook, CRMs): definitions, on/off state.
 *   includes/webhooks.php    Global webhooks (every entry of every form): storage (option wpfw_webhooks).
 *   includes/frontend.php    Shortcode, field rendering, public assets.
 *   includes/ajax.php        AJAX submit handler.
 *   admin/admin.php          Admin menu, admin assets, URL helpers, page callbacks.
 *   admin/forms.php          All Forms screen + its AJAX actions.
 *   admin/form-editor.php    Form Editor screen assets + save AJAX action.
 *   admin/entries.php        Entries screen (list + pagination).
 *   tools/seed-entries.php   Developer tool (command line only): add dummy entries for testing.
 *   admin/views/*.php        Admin screen templates.
 *   admin/css, admin/js      Admin styles and scripts (all screens, form editor, block editor).
 *   public/css, public/js    Front-end styles and scripts (loaded only where a form is shown).
 *   public/templates/*.php   Frontend templates (overridable in theme: /wp-form-wizard/).
 *
 * All functions, hooks, options and tables use the "wpfw_" prefix.
 */

defined( 'ABSPATH' ) || exit;

define( 'WPFW_VERSION', '1.0.1' );
define( 'WPFW_DB_VERSION', '1.3.0' ); // Bump this whenever table structure changes.
define( 'WPFW_FILE', __FILE__ );
define( 'WPFW_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPFW_URL', plugin_dir_url( __FILE__ ) );
define( 'WPFW_TEXT_DOMAIN', 'wp-form-wizard' );

require_once WPFW_PATH . 'includes/functions.php';
require_once WPFW_PATH . 'includes/encryption.php';
require_once WPFW_PATH . 'includes/install.php';
require_once WPFW_PATH . 'includes/forms.php';
require_once WPFW_PATH . 'includes/fields.php';
require_once WPFW_PATH . 'includes/conditions.php';
require_once WPFW_PATH . 'includes/uploads.php';
require_once WPFW_PATH . 'includes/validation.php';
require_once WPFW_PATH . 'includes/security.php';
require_once WPFW_PATH . 'includes/entries.php';
require_once WPFW_PATH . 'includes/entry-crm.php';
require_once WPFW_PATH . 'includes/integrations.php'; // Uses entry-crm.php (slugs, labels).
require_once WPFW_PATH . 'includes/notifications.php';
require_once WPFW_PATH . 'includes/webhooks.php';
require_once WPFW_PATH . 'includes/confirmation.php';
require_once WPFW_PATH . 'includes/frontend.php';
require_once WPFW_PATH . 'includes/block.php'; // Block editor block (uses frontend.php).
require_once WPFW_PATH . 'includes/ajax.php';

if ( is_admin() ) {
	require_once WPFW_PATH . 'admin/admin.php';
}

register_activation_hook( WPFW_FILE, 'wpfw_activate' );
register_deactivation_hook( WPFW_FILE, 'wpfw_deactivate' );

/**
 * Load translations from /languages (e.g. wp-form-wizard-hi_IN.mo).
 * Translations placed in wp-content/languages/plugins/ take priority automatically.
 */
function wpfw_load_textdomain() {
	load_plugin_textdomain( 'wp-form-wizard', false, dirname( plugin_basename( WPFW_FILE ) ) . '/languages' );
}
add_action( 'init', 'wpfw_load_textdomain' );
