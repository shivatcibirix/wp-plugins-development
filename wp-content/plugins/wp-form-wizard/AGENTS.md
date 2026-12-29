# WP Form Wizard: instructions for AI agents and developers

Read this file before changing anything in this plugin. It records the owner's goals and rules,
which are not obvious from the code. Details are in `docs/`:

| File | What it holds |
|---|---|
| [docs/progress.md](docs/progress.md) | What is built, decisions made, open questions, next steps. **Update it after every change.** |
| [docs/database.md](docs/database.md) | Tables, JSON formats, how to read and write the data |
| [docs/hooks.md](docs/hooks.md) | Every action and filter the plugin provides |
| [readme.txt](readme.txt) | For people who **use** the plugin (WordPress.org format). Update its features / FAQ when something users see or must know changes. |

## Objective

A **general-purpose** form builder plugin for any WordPress site (owner, 2026-12-15: no longer built for one
company's own sites, so don't assume a known set of sites, hosts or privacy notices; features that affect visitors'
privacy need a setting and sensible defaults):

- Admins create as many forms as they need with a drag-and-drop editor. Forms are stored in the plugin's own tables.
- Visitors submit forms by **AJAX**. **All validation is server-side.**
- Submissions ("entries") are managed in the admin: list, filter, search, sort, favourites, trash, CSV export.
- **UI reference: Fluent Forms**, installed locally at `../fluentform`. The owner likes its design and the way it shows data.
  When unsure how a screen should look or behave, check how Fluent Forms does it.
- Must be **ready for the WordPress.org plugin repository** (coding standards, security, i18n),
  but it is distributed through a **private repository**, not published.

## Hard rules (set by the owner)

1. **Procedural PHP only.** No classes or OOP. Functions start with `wpfw_`, constants with `WPFW_`.
2. **Developer friendly.** Simple file structure, a comment block at the top of every file, comments on
   non-obvious code, and actions/filters at the points other developers may want to change.
3. **AJAX submit, NO client-side validation.** Forms have `novalidate`. Never add `required`, `pattern`,
   `min`, `max`, `minlength`, `maxlength` or `accept` attributes, and never validate in JavaScript.
   Every rule is checked in `includes/validation.php` (file uploads in `includes/uploads.php`).
   JavaScript may only help: e.g. a confirm prompt before deleting, or a "select all" checkbox.
   **Only exception** (owner, 2026-12-15): the Range Slider's `<input type="range">` gets `min`, `max` and `step`,
   because a slider needs them to draw its scale. Its value is still checked on the server (rule `range`).
   Don't extend this exception to other fields without asking.
4. **Multilingual.** Every user-facing string goes through `__()`, `esc_html__()`, `_n()`, etc. with the text
   domain `wp-form-wizard`. Add `/* translators: */` comments for placeholders. JavaScript gets its
   strings from PHP (`i18n` objects in the localized data), never hard-coded.
5. **One screen or feature at a time.** Build only what was asked, test it, then propose the next step.
   Keep steps small. Don't build ahead. Ask before larger redesigns.
6. **WordPress.org standards.** Sanitize all input, escape all output, nonce plus `current_user_can( wpfw_capability() )`
   on every action, `$wpdb->prepare()` for every query with values, no external requests or CDNs.
   **Exception** (owner, 2026-12-22): Integrations (`includes/integrations.php`) may send entry data from the
   server (`wp_remote_*`) to services the admin set up themselves: a Webhook URL, a CRM's API. Never to us or to
   any service the admin didn't configure, and never from the visitor's browser.
7. **Never read anything outside `wp-content/plugins/`.** Don't open, grep, list or cat files elsewhere: not the
   WordPress root, WordPress core (`wp-admin/`, `wp-includes/`), `wp-content/uploads/`, or the owner's other folders.
   This applies even if the editor shows such a file as open. If something outside seems needed, ask the owner.

## UI conventions (decided with the owner)

- **Buttons:** every normal button uses the "Add New Form" style: `class="button button-primary wpfw-btn"`
  (blue, 36px high, optional dashicon in front). The height comes from `--wpfw-control-height` in `admin.css`.
  Exceptions: small icon buttons (`wpfw-icon-btn`), text links, tabs, pagination.
- **Admin lists use full page loads, not AJAX:** filters, search, pagination, sorting and actions.
  - Single actions are GET links with a nonce.
  - Bulk actions are a POST form.
  - Both are handled on `admin_init`, then redirect back with `?wpfw_notice=...`.
- **List filters look like WordPress list tables:** dropdown + search + Filter button + Reset, and bulk actions on the left.
- **Settings open in modal popups:**
  - field settings: a popup with tabs General / Validation / Advanced (Advanced holds Conditional Logic)
  - form settings: the "Submit Button" popup under the canvas holds only the button's Label and CSS Class.
    Other per-form settings (confirmation first) belong on the form's **Form Settings** screen, not Global Settings.
- **Global Settings screen** looks like Fluent Forms > Global Settings: a sidebar menu with groups
  (General Settings, Security Settings) and their sections; one section on the right (`&section=smtp`),
  full page loads, and "Save Settings" saves only that section.
  - Settings sit in a 12-column grid, 2–3 per row (each setting's `width`), not one full-width box per row.
  - SMTP is used **only for this plugin's emails**: send them with `wpfw_mail()` (`includes/notifications.php`),
    never by hooking `phpmailer_init` globally. reCAPTCHA / Turnstile apply to **every form** when switched on.
  - Entries per page, privacy, new-form texts and delete-on-uninstall are **not** settings any more (owner's
    choice): IP and browser are always saved, data is never deleted on uninstall. Don't add them back unasked.
- **A form's own screens** (editor, Form Settings) show the form's tabs in the top bar instead of
  All Forms / Entries / Settings, like Fluent Forms: **Form Editor**, **Form Settings**, **Form Entries**
  (`wpfw_form_tabs()`; the header view gets `form_id` + `form_tab`). Form Entries opens the Entries list on that form.
  Form Settings looks and works exactly like Global Settings (shared views and sanitizer); keep them alike.
  The "WP Form Wizard" brand links back to All Forms.
- **Other plugins' notices are hidden** on our screens (`wpfw_hide_admin_notices()`, owner 2026-12-18). Print our own
  notices inside the views; anything hooked to `admin_notices` won't show there.
- **Destructive actions** ask first with `data-wpfw-confirm="..."` (handled in `admin/js/admin.js`).
- **Asset versions** use `wpfw_asset_version()` (based on file modification time), so browsers always load the latest CSS/JS.

## File map

```
wp-form-wizard.php        Plugin header, constants (WPFW_VERSION, WPFW_DB_VERSION), loads files
uninstall.php             Keeps all data for now (the "delete_data_on_uninstall" switch was removed)
readme.txt                User documentation (WordPress.org format): features, installation, FAQ
includes/                 Loaded on front end and admin
  functions.php           Shared helpers: wpfw_table(), wpfw_get_form(), settings, templates
  encryption.php          Encrypts secret settings in the database (AES-256-GCM, key from wp-config.php)
  install.php             Table definitions (dbDelta) + upgrade check
  forms.php               Form CRUD, templates, duplicate, delete
  fields.php              Field type registry, setting controls, sanitizing the editor's JSON
  conditions.php          Conditional logic: rules, which fields are shown, dropping hidden fields on submit
  validation.php          Server-side validation rules + sanitizing submitted values
  security.php            Spam protection: honeypot field (later reCAPTCHA / Turnstile)
  uploads.php             File upload checks and storage (uploads/wp-form-wizard/)
  entries.php             Entry insert / query / count / trash / delete, lead tracking columns (UTM etc.)
  entry-crm.php           CRM results per entry, stored in wpfw_entry_details as "crm:{slug}"
  integrations.php        Integrations registry (Webhook, later CRMs): definitions, on/off state (option wpfw_integrations)
  webhooks.php            Global webhooks, every entry of every form: storage (option wpfw_webhooks; secret encrypted)
  notifications.php       Email notifications: storage (wpfw_form_meta), tags, sending via wp_mail (+ SMTP)
  confirmation.php        After a submission: message (tags, safe HTML), Hide / Reset Form, redirect + query string
  frontend.php            Shortcode [wp_form_wizard id="X"], rendering, preview (/?wpfw_preview=X)
  block.php               Block editor block "WP Form Wizard" (blocks/form/block.json + admin/js/block.js): dynamic,
                          renders through the shortcode
  ajax.php                Front-end submit handler (wp_ajax(_nopriv)_wpfw_submit)
admin/                    Admin only
  admin.php               Menu, assets, shared admin helpers, URL helpers
  forms.php               All Forms screen + its AJAX actions
  form-editor.php         Form editor data, palette, save AJAX
  form-settings.php       A form's Form Settings screen: sections (Confirmation, Email Notifications, Custom CSS/JS),
                          save
  form-notifications.php  Form Settings > Email Notifications: list, editor, actions
  integrations.php        Form Wizard > Integrations screen (menu item below Global Settings): cards + on/off switch
  webhooks.php            Integrations > Webhook > Settings: list of global webhooks, editor, actions
  entries.php             Entries list + single entry, actions, bulk actions, notices
  entries-export.php      CSV export
  settings.php            Global Settings screen: setting definitions, validation, save
                          (views/settings-secrets.php: "How passwords and secret keys are stored" box)
  test-email.php          Global Settings > SMTP: "Send a Test Email" box (views/settings-test-email.php)
  views/                  Screen templates (plain PHP/HTML). settings-nav / settings-section-head / settings-fields
                          are shared by Global Settings and Form Settings
admin/css, admin/js       admin.css/admin.js (all screens), form-editor.*, block.js (block editor, no build step)
public/css, public/js     public.css / public.js (front end, loaded only where a form is shown)
blocks/form/block.json    Block definition (name, attribute formId, editor script / style handles)
public/templates/         Front-end form template (themes can override in /wp-form-wizard/)
tools/seed-entries.php    CLI only: adds demo entries for testing
docs/                     Notes for developers / AI agents (not needed at runtime)
```

## Common tasks

- **New field type:**
  1. Add it to `wpfw_field_types()` in `includes/fields.php` (settings per tab, built-in `rules`).
  2. Add a canvas preview in `admin/js/form-editor.js` (`previews`), or with `window.wpfwEditorPreviews`.
  3. Add the HTML in `wpfw_render_field_control()` (`includes/frontend.php`).
  4. Add sanitizing in `wpfw_sanitize_value()` if needed.
  5. A choice-like type (fixed list of allowed values)? Add it to `wpfw_field_choice_labels()` and use the `in` rule.
  6. If it was listed in `wpfw_coming_soon_field_types()` (greyed out "Soon" in the palette), remove it there.
  - Password values are never saved: `wpfw_mask_password_values()` masks them before the entry is stored.
  - `'top_level' => true` keeps a type out of container columns (Form Step); a control with `'first_only' => true`
    is shown and kept only on the first element of its type (Form Step's progress setting).
  - Conditional Logic is added to its Advanced tab automatically; it works if the field's HTML is printed through
    `wpfw_render_field()` and its inputs are named `wpfw[name]` / `wpfw[name][]`.
- **Conditional logic rules** exist twice: `includes/conditions.php` (decides on submit) and `public/js/public.js`
  (shows / hides while typing). Change both together and keep them giving the same answers.
- **New validation rule:** add a `case` in `wpfw_validate_rule()`, or use the `wpfw_validate_rule_{rule}` filter.
  Get its text with `wpfw_validation_message( $rule, $replace )`, and add a `message_{rule}` setting to the
  "Validation Messages" section (`admin/settings.php`) plus its default in `wpfw_default_global_settings()`.
  The owner wants that screen to grow with every new field type or rule.
- **New field setting:** add a control to `wpfw_field_setting_controls()` and list its key in the field type's `settings` tab.
- **New global setting:** add it to `wpfw_settings_sections()` (`admin/settings.php`) and its default to
  `wpfw_default_global_settings()` (`includes/functions.php`). Read it with `wpfw_get_setting( 'key' )`.
  A section's `group` decides its place in the sidebar menu; groups are in `wpfw_settings_groups()`.
  Secrets use the `password` type (never printed back; empty keeps the saved value; stored **encrypted**, see
  `includes/encryption.php`). Read them only with `wpfw_get_setting()`, which decrypts; never with `get_option()`.
  Give short settings a `width` (`half` / `third`, default `full`) so related ones share a row (owner, 2026-12-14:
  full-width boxes looked too big). Switches and textareas stay full width.
- **New per-form setting:** add it to a section in `wpfw_form_settings_sections()` (`admin/form-settings.php`), same
  definitions as global settings, plus a default in `wpfw_default_form_settings()`. Read it with
  `wpfw_get_form_settings( $form )`. A new menu group goes in `wpfw_form_settings_groups()`.
- **New integration** (CRM, webhook...): add a definition to `wpfw_integrations()` (`includes/integrations.php`,
  keys explained at the top of that file) or with the `wpfw_integrations` filter. It then gets a card on the
  Integrations screen. `auth` is `none`, `api_key` or `oauth2` (the last two are not built yet).
- **New admin screen:** add it to `wpfw_admin_pages()` and the menu in `admin/admin.php`, and create `admin/views/{name}.php`.
- **Table change:** edit the SQL in `includes/install.php` **and** bump `WPFW_DB_VERSION`.

## Local development and testing

- **Site:** http://localhost/wordpress (WAMP on Windows). PHP CLI: `/e/wamp/bin/php/php8.5.0/php.exe`.
  A "Failed loading ... xdebug" warning from it is harmless.
- **Checks after each change:** `php -l` on changed PHP files, `node --check` on changed JS files, and balanced
  braces in changed CSS files.
- **Don't load WordPress for now:** no PHP scripts that load WordPress, and no scripted requests to the site.
  The owner checks changes in the browser. Ask before doing more.
- **IDE "Undefined function" warnings** for WordPress functions are noise: WordPress core is not in this workspace.
- **Data safety (important):**
  - **Never modify or delete the owner's forms:** IDs 1–8 and 10, and any form you did not create yourself.
  - Form **#9 "Demo: Customer Enquiries"** holds seeded demo entries (`php tools/seed-entries.php`).
    Entry ID 46 on it was submitted through the live form on 2026-12-02 (not seeded): don't delete it.
    If a test changes statuses or favourites, restore them.
  - Test with **temporary forms**, delete them afterwards, and reset `AUTO_INCREMENT` to `MAX(id)+1`.
- **Never write credentials** (logins, API keys) into plugin files.
- **Report honestly:** say what was tested and how, and say when something was not checked in a browser.
