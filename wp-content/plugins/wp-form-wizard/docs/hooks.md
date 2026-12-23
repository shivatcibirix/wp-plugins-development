# Actions and filters

Every hook the plugin provides, with its arguments. Use them from a theme or another plugin instead of
editing the plugin's files. When you add a hook to the plugin, add it here too.

(F) = filter (return the value), (A) = action.

## Access and general

| Hook | Args | Purpose |
|---|---|---|
| `wpfw_capability` (F) | `$cap` | Capability needed for the plugin's admin screens and actions (default `manage_options`) |
| `wpfw_admin_pages` (F) | `$pages` | Admin pages in the plugin's top navigation (slug => label) |
| `wpfw_hide_admin_notices` (F) | `$hide` (true) | Hide other plugins' / WordPress' admin notices on the plugin's screens. Return false to show them |
| `wpfw_form_tabs` (F) | `$tabs, $form_id` | Tabs in the top bar on a form's screens (key => `label`, `url`): Form Editor, Form Settings, Form Entries |
| `wpfw_form_settings_screen` (A) | `$form, $section_key` | Print extra content in a section of a form's Form Settings screen (inside its form, after the settings) |
| `wpfw_form_settings_groups` (F) | `$groups` | Groups of a form's Form Settings sidebar menu (`title`, `icon`): Settings, Email Notifications, Custom CSS/JS |
| `wpfw_form_settings_sections` (F) | `$sections, $form` | Sections and settings of a form's Form Settings screen (same definitions as Global Settings; `coming_soon` = placeholder) |
| `wpfw_form_settings_screen_errors` (F) | `$errors, $clean, $form, $section_key` | Errors of a Form Settings save (one section at a time). Any error stops the save |
| `wpfw_form_settings_saved` (A) | `$form_id, $settings, $section_key` | After a section of a form's Form Settings is saved |
| `wpfw_client_ip` (F) | `$ip` | IP address saved with an entry |
| `wpfw_template_path` (F) | `$file, $template, $args` | Path of a front-end template (themes can also override in `/wp-form-wizard/`) |

## Global settings (Form Wizard > Global Settings)

| Hook | Args | Purpose |
|---|---|---|
| `wpfw_default_global_settings` (F) | `$defaults` | Default values of the global settings (add a default for a new setting here) |
| `wpfw_settings_groups` (F) | `$groups` | Groups of the Settings sidebar menu (`title`, `icon` = dashicons class) |
| `wpfw_settings_sections` (F) | `$sections` | Sections and settings on the Settings screen (add or change settings; `group` puts a section in a menu group) |
| `wpfw_settings_errors` (F) | `$errors, $clean, $raw, $section_key` | Validation errors of a save (one section is saved at a time). Any error stops the save |
| `wpfw_sanitize_global_settings` (F) | `$clean, $raw, $section_key` | Settings after sanitizing, before saving |
| `wpfw_settings_saved` (A) | `$clean, $section_key` | After a section's settings are saved. Secrets in `$clean` are encrypted: read them with `wpfw_get_setting()` |
| `wpfw_secret_setting_keys` (F) | `$keys` | Settings whose old plain-text values are encrypted automatically (default: SMTP password, reCAPTCHA / Turnstile Secret Keys). New `password` settings are encrypted on save anyway |
| `wpfw_settings_screen_after` (A) | `$values, $errors, $section_key` | Print extra HTML after the settings of the section on screen, inside the form |
| `wpfw_test_email_message` (F) | `$message, $to` | HTML body of the SMTP section's test email (`admin/test-email.php`) |
| `wpfw_test_email_sent` (A) | `$sent, $to, $error` | After a test email: `$sent` true / false, `$error` = the mail server's message when it failed |

## Forms

| Hook | Args | Purpose |
|---|---|---|
| `wpfw_get_form` (F) | `$form, $form_id` | Form row after loading |
| `wpfw_form_fields` (F) | `$fields, $form` | Decoded field layout of a form |
| `wpfw_form_settings` (F) | `$settings, $form` | Form settings (with defaults) |
| `wpfw_new_form_data` (F) | `array( 'title', 'fields' )` | Data of the blank form created by "Add New Form" (e.g. start with default fields) |
| `wpfw_form_data_before_insert` (F) | `$row, $data` | Row before a new form is inserted |
| `wpfw_form_created` (A) | `$form_id, $row` | After a form is created |
| `wpfw_form_updated` (A) | `$form_id, $data` | After a form is saved |
| `wpfw_form_duplicated` (A) | `$new_id, $original_id` | After a form is duplicated |
| `wpfw_before_form_delete` (A) | `$form_id` | Before a form, its entries and files are deleted |
| `wpfw_form_deleted` (A) | `$form_id` | After a form is deleted |
| `wpfw_forms_per_page` (F) | `20` | Rows per page on All Forms |

## Form editor

| Hook | Args | Purpose |
|---|---|---|
| `wpfw_field_types` (F) | `$types` | Field type registry (add or change field types) |
| `wpfw_field_setting_controls` (F) | `$controls` | Setting controls available in the field popup |
| `wpfw_field_setting_tabs` (F) | `$tabs` | Tabs of the field popup (General / Validation / Advanced) |
| `wpfw_palette_groups` (F) | `$groups` | Palette accordion groups |
| `wpfw_palette_items` (F) | `$items, $group` | Items in a palette group (items with `coming_soon` are greyed out) |
| `wpfw_coming_soon_field_types` (F) | `$types` | Field types shown greyed out with a "Soon" badge in the palette |
| `wpfw_container_types` (F) | `$types` | Column containers (1–4 columns) |
| `wpfw_container_settings` (F) | `array( 'css_class' )` | Settings of a container |
| `wpfw_form_editor_data` (F) | `$data, $form` | Data passed to `form-editor.js` (`window.wpfwEditorData`) |
| `wpfw_sanitize_field` (F) | `$field, $raw, $type` | A field after sanitizing on save |
| `wpfw_field_errors` (F) | `$field_errors, $field, $raw, $type` | Save errors of a field |
| `wpfw_condition_excluded_source_types` (F) | `array( 'file' )` | Field types that can't be used in a conditional logic rule |
| `wpfw_sanitize_container` (F) | `$container, $raw` | A container after sanitizing on save |
| `wpfw_sanitize_form_settings` (F) | `$settings, $raw, $form` | Form settings after sanitizing on save (editor save and Form Settings screen save) |
| `wpfw_form_settings_errors` (F) | `$errors, $settings, $raw, $form` | Save errors of the settings saved by the editor (Form Header, Submit Button) |
| `wpfw_form_settings_popup` (A) | `$form, $settings` | Print extra settings in the "Submit Button" popup (inputs need `data-form-setting="key"`) |

JavaScript: `window.wpfwEditorPreviews = { my_type: function (field) { ... } }` adds a canvas preview for a
custom field type (load the script before `form-editor.js`).

## Front end and submission

| Hook | Args | Purpose |
|---|---|---|
| `wpfw_before_fields` (A) | `$form` | Output before the fields in the form template |
| `wpfw_after_fields` (A) | `$form` | Output after the fields |
| `wpfw_render_field_{type}` (A) | `$field, $form_id` | Render a custom field type |
| `wpfw_honeypot_enabled` (F) | `$enabled, $form` | Whether a form gets the honeypot field (default: Global Settings > Honeypot Field) |
| `wpfw_spam_blocked` (A) | `$form, $reason` | A submission was rejected as spam (`$reason`: `honeypot`), e.g. to log it |
| `wpfw_validate_rule_{rule}` (F) | `$error, $param, $value, $field` | Custom validation rule. Return an error message or `''` |
| `wpfw_is_valid_phone` (F) | `$valid, $value, $field` | Change the built-in phone check |
| `wpfw_validation_message` (F) | `$message, $rule, $replace` | Default error message of a rule (from Global Settings > Validation Messages), after placeholders are replaced. A field's own messages still win |
| `wpfw_validate_file_field` (F) | `$error, $field, $files` | Extra checks for file uploads |
| `wpfw_default_file_extensions` (F) | `array( 'jpg', 'jpeg', 'png', 'pdf' )` | Allowed extensions when a file field sets none |
| `wpfw_visible_form_fields` (F) | `$visible, $elements, $data` | The form structure without the fields hidden by conditional logic for this submission. Only these fields are validated, saved and emailed |
| `wpfw_validation_errors` (F) | `$errors, $form, $data, $files` | All validation errors of a submission |
| `wpfw_sanitize_value` (F) | `$value, $field` | One submitted value after sanitizing |
| `wpfw_field_choice_labels` (F) | `$labels, $field` | Allowed values of a choice field (value => display text): options, Terms/GDPR "accepted", Ratings 1–N, NPS 0–10. Used by the `in` rule and to show values in entries, emails and CSV |
| `{hook name}` (A) | `$form_id, $field` | Fired by an **Action Hook** field where it sits on the form; the admin chooses the name |
| `wpfw_sanitized_data` (F) | `$clean, $fields, $data` | All sanitized values. The only place with the real value of Password fields: they are masked (`********`) right after this |
| `wpfw_file_uploaded` (A) | `$upload, $field` | After a file is stored |
| `wpfw_block_html` (F) | `$output, $form_id, $attributes` | HTML of the "WP Form Wizard" block (the form inside its wrapper) |
| `wpfw_block_forms` (F) | `$forms` | Forms in the block's dropdown: list of `id`, `title` (default: published). Everyone who can edit posts sees it |
| `wpfw_after_submission` (A) | `$entry_id, $form, $clean` | After a successful submission (e.g. send email, CRM). The email notifications run here (priority 10) |

## Integrations (`includes/integrations.php`, `admin/integrations.php`)

| Hook | Args | Purpose |
|---|---|---|
| `wpfw_integrations` (F) | `$integrations` | Available integrations, slug => definition (`title`, `description`, `icon`, `category`, `auth`, `is_ready`, `settings`). Each one gets a card on Form Wizard > Integrations; with a `settings` callback also a "Settings" link |
| `wpfw_integration_categories` (F) | `$categories` | Category labels on the cards (key => label): `crm`, `marketing`, `automation`, `other` |
| `wpfw_integration_toggled` (A) | `$slug, $enabled` | After an integration was switched on or off |

## Webhooks (`includes/webhooks.php`, `admin/webhooks.php`)

Webhooks are global: each one gets every entry of every form.

| Hook | Args | Purpose |
|---|---|---|
| `wpfw_default_webhook` (F) | `$defaults` | Settings of a new webhook |
| `wpfw_webhook_fields` (F) | `$fields` | Settings in the webhook editor (same definitions as Global Settings) |
| `wpfw_webhook_errors` (F) | `$errors, $clean, $webhook_id` | Errors when saving a webhook. Any error stops the save |
| `wpfw_sanitize_webhook` (F) | `$clean, $raw` | A webhook's settings before they are saved (the secret is encrypted after this) |
| `wpfw_webhook_saved` (A) | `$webhook_id, $clean` | After a webhook is saved (`$clean` without the secret) |
| `wpfw_webhook_action_{action}` (A) | `$webhook_id, $webhook` | Custom list action (GET link with nonce `wpfw_webhook_{action}_{id}`) |
| `wpfw_oauth_token_request` (F) | `$args, $webhook` | Arguments of the OAuth token request (`wp_safe_remote_post()`): `timeout`, `redirection`, `headers`, `body`. E.g. add an `audience` to the body |
| `wpfw_oauth_tested` (A) | `$webhook_id, $result` | After "Test Connection": `ok`, `message` (failure), `expires_in`, `scope`. Never the token |

## Email notifications (`includes/notifications.php`, `admin/form-notifications.php`)

| Hook | Args | Purpose |
|---|---|---|
| `wpfw_default_notification` (F) | `$defaults` | Settings of a new notification |
| `wpfw_add_default_notification` (F) | `$add, $form_id` | Give a form made with "Add New Form" its "Admin Notification" (default true) |
| `wpfw_new_form_notification` (F) | `$notification, $form_id` | That default notification's settings (switched on, to the admin email) |
| `wpfw_notification_fields` (F) | `$fields, $form` | Settings in the notification editor (same definitions as Global Settings) |
| `wpfw_notification_errors` (F) | `$errors, $clean, $form, $notification_id` | Errors when saving a notification. Any error stops the save |
| `wpfw_sanitize_notification` (F) | `$clean, $raw, $form` | A notification's settings before they are saved |
| `wpfw_notification_saved` (A) | `$notification_id, $clean, $form` | After a notification is saved |
| `wpfw_notification_action_{action}` (A) | `$notification_id, $notification, $form` | Custom list action (GET link with nonce `wpfw_notification_{action}_{id}`) |
| `wpfw_email_placeholders` (F) | `$tags, $form` | Tag buttons under the message: tag => description |
| `wpfw_email_tag_values` (F) | `$tags, $form, $entry_id, $values, $html` | Values of the tags for one email (`$html`: message (escaped HTML) or subject (plain text)). Add your own tags here |
| `wpfw_notification_email` (F) | `$email, $notification, $entry_id, $form` | The email before sending: `to` (array), `subject`, `message` (HTML), `headers`. Empty `to` = don't send |
| `wpfw_notification_sent` (A) | `$notification_id, $notification, $entry_id, $form, $email` | After `wp_mail()` accepted the email |
| `wpfw_notification_failed` (A) | `$notification_id, $notification, $entry_id, $form, $reason` | Not sent: `$reason` = `no_recipient` or `wp_mail` (e.g. to log it) |
| `wpfw_submit_response` (F) | `$response, $entry_id, $form` | JSON sent back to the browser |
| `wpfw_form_custom_css` (F) | `$css, $form` | The form's Custom CSS before it is printed (`{form_id}` already replaced) |
| `wpfw_form_custom_js` (F) | `$js, $form` | The form's Custom JavaScript before it is printed |
| `wpfw_confirmation_response` (F) | `$response, $form, $entry_id, $values` | Confirmation part of that JSON: `message` (safe HTML), `redirect_url`, `after_submit` (hide_form / reset_form) |
| `wpfw_confirmation_placeholders` (F) | `$tags, $form, $for_html` | Tag buttons under the confirmation message / query string (`$for_html` false = query string) |
| `wpfw_confirmation_tag_values` (F) | `$tags, $form, $entry_id, $values, $html` | Tag values in confirmations. `{entry_url}` and `{admin_email}` are always empty here |
| `wpfw_setting_page_options` (F) | `$options` | Pages offered by a `page` setting (e.g. Confirmation > To a Page): ID => title |

## Entries

| Hook | Args | Purpose |
|---|---|---|
| `wpfw_entry_data_before_insert` (F) | `$entry, $form, $data` | Entry row before insert |
| `wpfw_before_entry_insert` (A) | `$entry, $form, $data` | Before an entry is inserted |
| `wpfw_entry_inserted` (A) | `$entry_id, $form, $data` | After an entry and its details are saved |
| `wpfw_entry_status_changed` (A) | `$entry_id, $status` | read / unread / trashed |
| `wpfw_entry_favourite_changed` (A) | `$entry_id, $favourite` | Star added or removed |
| `wpfw_restored_entry_status` (F) | `'read', $entry_id` | Status of an entry restored from the Trash |
| `wpfw_before_entry_delete` (A) | `$entry` | Before permanent delete (files, details, row) |
| `wpfw_entry_deleted` (A) | `$entry_id, $entry` | After permanent delete |
| `wpfw_entries_per_page` (F) | `$per_page` | Rows per page on the Entries list (default: the "Entries per page" setting) |
| `wpfw_entries_max_columns` (F) | `3, $form` | How many fields the Entries list shows |
| `wpfw_entries_columns` (F) | `$fields, $form` | Fields shown as columns |
| `wpfw_entries_sortable_field_types` (F) | `array( 'text', 'email' )` | Field types whose columns can be sorted |
| `wpfw_entries_sortable_columns` (F) | `$sortable, $columns, $form` | Field names that can be sorted |
| `wpfw_entries_search_clause` (F) | `$clause, $form_id, $search` | SQL of the search (`array( $sql, $params )`, entries alias `e`) |
| `wpfw_entries_bulk_actions` (F) | `$actions, $in_trash` | Bulk actions in the dropdown |
| `wpfw_entries_bulk_action_{action}` (A) | `$entry_ids, $form_id` | Run a custom bulk action |
| `wpfw_entry_action_{action}` (A) | `$entry` | Run a custom single-entry action (`?wpfw_action=...` link) |
| `wpfw_sanitize_entry_tracking` (F) | `$clean, $tracking` | Cleaned UTM / click ID / captcha score / attribution / tracking columns of a new entry |
| `wpfw_entry_crm_saved` (A) | `$entry_id, $crm, $record` | After a CRM result is saved for an entry (`$record` = status, remote_id, attempts, last_attempt, log) |
| `wpfw_crm_log_limit` (F) | `20, $crm` | Log lines kept per CRM and entry (oldest removed first) |
| `wpfw_crm_labels` (F) | `$labels` | Display names of CRMs (slug => name), e.g. `hubspot` => `HubSpot` |
| `wpfw_entry_view_cards` (A) | `$entry, $form` | Print more cards at the bottom of the single entry view (full width, under Lead Source and CRM) |

## CSV export

| Hook | Args | Purpose |
|---|---|---|
| `wpfw_export_columns` (F) | `$columns, $form` | Columns (key => header). Field keys are `field:{name}` |
| `wpfw_export_row` (F) | `$row, $entry, $form` | One row, keyed like the columns |
| `wpfw_export_filename` (F) | `$filename, $form` | Download file name |
