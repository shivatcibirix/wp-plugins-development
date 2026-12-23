# Database structure

Defined in `includes/install.php`. Table names use the site prefix (`wp_` on the local site), so always
get them with `wpfw_table( 'forms' )` and never hard-code `wp_`.

```
wpfw_forms (1) ──< wpfw_entries (many) ──< wpfw_entry_details (many)
     │                one row per submission      one row per field value, plus CRM results ("crm:{slug}")
     └──< wpfw_form_meta (many)   extra per-form data (email notifications)
```

There are no database foreign keys (WordPress doesn't use them). The links are the `form_id` / `entry_id`
columns, and the plugin's delete functions remove the related rows.

To change a table, edit the SQL in `includes/install.php` and bump `WPFW_DB_VERSION` in `wp-form-wizard.php`.
`dbDelta()` then adds new columns and indexes on the next page load. It never drops columns.

## wpfw_forms: one row per form

| Column | Type | Notes |
|---|---|---|
| `id` | bigint, PK | Form ID, used in `[wp_form_wizard id="9"]` |
| `title` | varchar(255) | |
| `status` | varchar(20) | `published` or `draft` (drafts render for admins only) |
| `fields` | longtext | JSON: the form layout (below) |
| `settings` | longtext | JSON: form settings (below) |
| `created_by` | bigint | WP user ID |
| `created_at`, `updated_at` | datetime | Site's local time (`current_time( 'mysql' )`) |

**`fields`** is a list of elements in form order. A container holds columns, and each column holds fields.
Containers are allowed at the top level only.

```json
[
  { "type": "container", "css_class": "", "columns": [
      { "width": 50, "fields": [ { "type": "text",  "name": "full_name", "label": "Full Name", "rules": { "required": true } } ] },
      { "width": 50, "fields": [ { "type": "email", "name": "email",     "label": "Email",     "rules": { "required": true } } ] }
  ]},
  { "type": "tel",    "name": "phone",      "label": "Phone" },
  { "type": "select", "name": "department", "label": "Department",
    "options": [ { "label": "Sales", "value": "sales" }, { "label": "Billing", "value": "billing" } ],
    "rules": { "required": true } }
]
```

**Field keys:**
- **Always:** `type`, `name`, `label`.
- **Optional:** `placeholder`, `default_value`, `help_text`, `css_class`,
  `options` (`[{label, value}]`), `messages` (`{ "default": "Validation Message" }`).
- **`rules`:** `required`, `min_length`, `max_length`, `min`, `max`, `regex` (stored without delimiters).
- **File fields** have their own settings: allowed extensions, max size, max files.
- **`conditional_logic`** (any field, optional; `includes/conditions.php`):
  `{ "enabled": true, "match": "any", "rules": [ { "field": "country", "operator": "=", "value": "IN" } ] }`.
  `match` is `any` | `all`; `operator` is one of `wpfw_condition_operators()` (`=`, `!=`, `>`, `<`, `>=`, `<=`,
  `contains`, `not_contains`, `starts_with`, `ends_with`, `empty`, `not_empty`); `field` is another field's `name`.
  Kept when switched off (`enabled: false`) so the rules aren't lost.
- **Form Step** (multi-step forms; `type: "form_step"`, top level only, never in a column, no `name`):
  `{ "type": "form_step", "step_title": "Your details", "step_next_text": "Next", "step_prev_text": "Previous",
  "step_progress": "bar", "step_first_title": "Contact" }`. It starts a new step: the elements before the first one
  are step 1. `step_progress` (`bar` | `titles` | `none`, default `bar`) and `step_first_title` are form-wide and
  stored on the **first** Form Step only (`wpfw_keep_first_only_settings()`). Not an input field: left out of
  `wpfw_get_input_fields()`, entries and emails.
- **`name`** is unique within a form and matches `^[A-Za-z_][A-Za-z0-9_]{0,63}$`. It is the key used in the entry tables.
- **Built-in type rules** (e.g. `email`, `url`, `numeric`, `phone`) come from `wpfw_field_types()` at validation time.
  They are not stored in the JSON.

Read fields with `wpfw_get_form_fields( $form )` (the layout with containers) or
`wpfw_get_input_fields( $fields )` (a flat list of real input fields, without containers and Custom HTML).

**`settings`:**
```json
{ "form_heading": "Contact Us", "form_content": "We reply within one working day.",
  "submit_text": "Submit", "submit_class": "btn btn-primary", "confirmation_type": "message",
  "confirmation_message": "<strong>Thank you!</strong> ...", "after_submit": "reset_form", "redirect_page": 0,
  "redirect_url": "", "redirect_query": 0, "redirect_query_string": "", "redirect_message": "",
  "custom_css": "#wpfw-form-{form_id} .wpfw-submit { ... }", "custom_js": "form.addEventListener(...)" }
```
Confirmation keys (Form Settings > Confirmation Settings, used by `includes/confirmation.php`):
`confirmation_type` message (Same Page) | page (To a Page) | redirect (To a Custom URL); `confirmation_message` and
`redirect_message` are HTML from the visual editor (no `<p>`, added on output), with placeholder tags;
`after_submit` hide_form | reset_form; `redirect_page` a page ID; `redirect_query_string` e.g.
`name={field:full_name}&email={field:email}`. Defaults: `wpfw_default_form_settings()`.
`form_heading` and `form_content` are the optional text above the form (editor sidebar > Form Header).
`custom_css` / `custom_js` (Form Settings > Custom CSS/JS) are stored as typed; `{form_id}` in the CSS is replaced
when printed. Only users with `unfiltered_html` can change them.
Both are plain text; line breaks in `form_content` are kept.
Read with `wpfw_get_form_settings( $form )`, which fills in defaults from `wpfw_default_form_settings()`.

## wpfw_entries: one row per submission

| Column | Type | Notes |
|---|---|---|
| `id` | bigint, PK | Entry ID (unique across forms). The only entry number: shown as "#69" everywhere |
| `form_id` | bigint | → `wpfw_forms.id` |
| `response` | longtext | JSON snapshot of all submitted values, keyed by field `name` |
| `status` | varchar(20) | `unread`, `read` or `trashed` |
| `is_favourite` | tinyint(1) | 0 / 1 |
| `user_id` | bigint | 0 = guest |
| `ip_address` | varchar(45) | |
| `user_agent` | varchar(255) | |
| `source_url` | text | Page the form was submitted from |
| `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content` | varchar(255) | UTM parameters of the lead (`''` = none) |
| `click_id` | varchar(255) | Ad click ID value, e.g. the gclid |
| `click_type` | varchar(50) | Which click ID it is: `gclid`, `fbclid`, `msclkid`... |
| `captcha_score` | decimal(3,2), NULL | 0.00–1.00 (reCAPTCHA v3). `NULL` = no captcha score |
| `attribution` | longtext | JSON: first touch and last touch (below) |
| `tracking` | longtext | JSON: landing page, referrer, user agent, all URL parameters (below) |
| `created_at`, `updated_at` | datetime | |

Indexes: `(form_id, status)`, `created_at`, `(form_id, utm_source)`,
`(form_id, utm_campaign)`. The UTM indexes use the first 191 characters (MySQL index size limit).

**Lead tracking columns** (added in DB version 1.1.0; there is no CRM column, see "CRM results" below):
- Saved by `wpfw_insert_entry( $form, $data, $tracking )`. `$tracking` is cleaned by `wpfw_sanitize_entry_tracking()`:
  unknown keys are dropped, text is cut at 255 characters, `click_type` is lowercased, the score is kept between 0 and 1.
- **Nothing fills them yet.** Capturing the UTMs on the visitor's landing page and sending them with the form is a later step.
  Entries saved before then have empty values and `NULL` for the score.
- Read `attribution` and `tracking` with `wpfw_get_entry_json_column( $entry, 'tracking' )` (returns an array).

**Planned JSON shape** (agreed with the owner on 2026-12-14; the capturing step will fill it):
```json
attribution: { "first_touch": { "source": "google", "medium": "cpc", "campaign": "winter", "date": "2026-12-01 09:12:00" },
               "last_touch":  { "source": "newsletter", "medium": "email", "campaign": "dec", "date": "2026-12-14 10:30:00" } }
tracking:    { "landing_page": "https://example.com/offer/?utm_source=google", "referrer": "https://www.google.com/",
               "user_agent": "Mozilla/5.0 ...", "params": { "utm_source": "google", "gclid": "Cj0K..." } }
```

**Example `response`:**
```json
{"full_name":"Sophia Patel","email":"sophia.patel41@example.net","phone":"+91 9134628129",
 "department":"billing","subject":"Demo request","message":"Hi, ..."}
```

**How values are stored:**
- Dropdown, radio and checkbox fields store the option **value** (`billing`), not the label.
  Use `wpfw_format_entry_value( $value, $field )` to get labels.
- Checkboxes store a list: `["p","d"]`.
- File fields store a list of file URLs.

## wpfw_entry_details: one row per field value

| Column | Notes |
|---|---|
| `id` | PK |
| `form_id`, `entry_id` | → form and entry |
| `field_name` | Field `name` |
| `sub_field_name` | For future grouped fields (e.g. name → first/last). Empty for now. |
| `field_value` | longtext. Lists are joined with `", "`. |

**Why the values are stored twice:**
- `response` is the quick way to read a whole entry.
- `entry_details` lets MySQL **search and sort by a single field**. The Entries search and the Name/Email sorting use it.
- `wpfw_insert_entry()` writes both. Use the plugin's functions so they stay in sync.

**Rows that are not form values:** a `field_name` with a `:` holds plugin data, e.g. `crm:hubspot`.
Form field names can't contain `:`, so these never clash with a field. They are not in `response`, and the Entries
search skips them.

### CRM results (several CRMs per lead)

Owner's decision (2026-12-14): CRM data is stored in `wpfw_entry_details`, five rows per CRM and entry
(`includes/entry-crm.php`):

| `field_name` | `sub_field_name` | `field_value` |
|---|---|---|
| `crm:hubspot` | `status` | `pending` (queued), `sent`, `failed` or `skipped` (this CRM doesn't take this lead) |
| `crm:hubspot` | `remote_id` | The lead's ID inside the CRM, to update it there later (`''` = unknown) |
| `crm:hubspot` | `attempts` | How often sending was tried (`sent` / `failed` results) |
| `crm:hubspot` | `last_attempt` | Date and time of the last try |
| `crm:hubspot` | `log` | JSON list of the last 20 results, newest last (filter `wpfw_crm_log_limit`) |

Example `log`:
```json
[ { "time": "2026-12-14 10:00:00", "status": "failed", "message": "HTTP 503", "response": "Service unavailable" },
  { "time": "2026-12-14 10:05:00", "status": "sent", "message": "Contact created", "response": { "id": "12345" } } ]
```

- **Save only with `wpfw_save_entry_crm()`**, which updates the five rows and the log together:
  ```php
  wpfw_save_entry_crm( $entry_id, 'hubspot', 'pending' );
  wpfw_save_entry_crm( $entry_id, 'hubspot', 'sent', array( 'remote_id' => '12345', 'message' => 'Contact created' ) );
  wpfw_save_entry_crm( $entry_id, 'zoho', 'failed', array( 'message' => 'HTTP 401', 'response' => $body ) );

  $crms    = wpfw_get_entry_crms( $entry_id );            // array( 'hubspot' => array( 'status' => 'sent', ... ), 'zoho' => ... )
  $hubspot = wpfw_get_entry_crm( $entry_id, 'hubspot' );  // one CRM, or null
  ```
- **Never log API keys or passwords** in `message` or `response`.
- Deleting an entry or a form deletes these rows with the other `entry_details` rows.
- Each form's CRM settings (which CRMs, field mapping) are meant for `wpfw_form_meta`. Not built yet.

## wpfw_form_meta: extra per-form data

Columns are `id`, `form_id`, `meta_key` and `meta_value`, like `wp_postmeta`.
It holds per-form features that don't need their own columns. Duplicating or deleting a form copies or removes its rows.

**`meta_key = 'email_notification'`** (since 2026-12-14): one row per email notification of the form; the row `id`
is the notification's id. `meta_value` is JSON:
```json
{ "name": "Admin email", "enabled": 1, "send_to_type": "email", "send_to_emails": "a@example.com, b@example.com",
  "send_to_field": "", "subject": "New entry: {form_title}", "message": "{all_fields}",
  "reply_to": "{field:email}", "cc": "", "bcc": "" }
```
`message` is HTML from the visual editor (no `<p>`, added with `wpautop()` when sent; older messages are plain
text, which renders the same). `send_to_type` is `email` (the typed addresses) or `field` (`send_to_field` = name of an Email field: auto-reply).
Read / write only with `wpfw_get_form_notifications()`, `wpfw_save_form_notification()`,
`wpfw_delete_form_notification()` (`includes/notifications.php`).

## Outside the tables

- **Option `wpfw_settings`:** the Global Settings screen's values (one array).
  - **Reading:** always use `wpfw_get_setting( 'key' )` or `wpfw_get_settings()`, never `get_option()`.
    They fill in defaults from `wpfw_default_global_settings()` for keys that were never saved, and they decrypt secrets.
  - **Writing:** the Global Settings screen (`admin/settings.php`) merges the saved section into the option.
    Only the keys a user has saved are stored; everything else comes from the defaults.
  - **Keys** (see `wpfw_default_global_settings()` in `includes/functions.php` for all of them and their defaults):
    - SMTP: `smtp_enabled`, `smtp_from_email`, `smtp_from_name`, `smtp_host`, `smtp_encryption`, `smtp_port`,
      `smtp_auth`, `smtp_username`, `smtp_password`.
    - Validation messages: `message_{rule}`, e.g. `message_required`, `message_email`, `message_file_size`.
    - Security: `honeypot_enabled`, `recaptcha_enabled`, `recaptcha_version`, `recaptcha_site_key`,
      `recaptcha_secret_key`, `recaptcha_score`, `turnstile_enabled`, `turnstile_site_key`, `turnstile_secret_key`,
      `turnstile_appearance`, `turnstile_theme`.
  - **Secrets are stored encrypted:** `smtp_password`, `recaptcha_secret_key` and `turnstile_secret_key`
    (every `password` type setting).
    - Stored as `wpfw-enc:v1:` + base64 (AES-256-GCM).
    - The key comes from wp-config.php (`WPFW_ENCRYPTION_KEY`, else `LOGGED_IN_KEY` + `LOGGED_IN_SALT`) and is never in the database.
    - `wpfw_get_settings()` decrypts them. If the key has changed, a secret reads as empty.
    - Details: `includes/encryption.php`. Without PHP OpenSSL (very rare) they are stored as plain text.
  - **Retired keys** (removed from the screen on 2026-12-03, listed in `wpfw_retired_settings()`): `entries_per_page`,
    `save_ip_address`, `save_user_agent`, `default_submit_text`, `default_confirmation_message`, `delete_data_on_uninstall`.
    - They now have fixed values from `wpfw_default_global_settings()`: 20 entries per page, IP and browser always
      saved, data never deleted on uninstall. Developers can change them with the `wpfw_default_global_settings` filter.
    - `wpfw_remove_retired_settings()` (on `plugins_loaded`) deletes old saved values of these keys from the option.
- **Option `wpfw_integrations`:** which integrations are switched on (Form Wizard > Integrations), one array per
  slug: `array( 'webhook' => array( 'enabled' => 1 ) )`. Read it with `wpfw_is_integration_enabled()`,
  `wpfw_integration_status()` or `wpfw_active_integrations()` (`includes/integrations.php`). Connection settings of
  CRMs (API keys, OAuth tokens; secrets encrypted) will be stored here too when they are built.
- **Option `wpfw_webhooks`** (not autoloaded; since 2026-12-22): the global webhooks (Form Wizard > Integrations >
  Webhook > Settings). Every webhook gets every entry of every form with all its fields (owner: no per-form webhooks,
  no field mapping).
  ```json
  { "next_id": 3, "webhooks": { "1": { "name": "Zapier", "enabled": 1, "request_url": "https://hooks.zapier.com/...",
      "request_method": "POST", "request_format": "json", "auth_type": "bearer", "auth_header": "", "auth_username": "",
      "auth_secret": "wpfw-enc:v1:...", "headers_type": "custom", "headers": [ { "key": "X-Source", "value": "website" } ] } } }
  ```
  - `next_id`: ids are never reused (results stored per webhook stay unambiguous).
  - `request_method`: POST, GET, PUT, PATCH or DELETE. `request_format`: `json` or `form`; GET sends the data in the URL.
  - `auth_type`: `none`, `bearer` (Authorization: Bearer), `header` (`auth_header`: secret), `basic` (`auth_username` +
    secret) or `oauth2` (OAuth 2.0 client credentials: `oauth_token_url`, `oauth_client_id`, `oauth_client_secret`,
    `oauth_scope`, `oauth_client_auth` = `body` | `basic`).
  - Secrets (`wpfw_webhook_secret_keys()`): `auth_secret` (bearer / header / basic) and `oauth_client_secret` (oauth2).
    Both are **encrypted** (`wpfw-enc:v1:`); the one the chosen `auth_type` doesn't use is emptied on save.
    Decrypt them with `wpfw_decrypt()` only when sending; never print or log them.
  - **OAuth access tokens** are not in this option: transient `wpfw_webhook_token_{id}_{hash of the OAuth settings}`,
    encrypted, kept until a minute before `expires_in` (15 minutes when the service gives no expiry). Get one with
    `wpfw_webhook_oauth_token( $id, $webhook, $force )`.
  - Nothing is sent yet (Integrations step 4). Read / write only with `wpfw_get_webhooks()`, `wpfw_get_webhook()`,
    `wpfw_save_webhook()` (encrypts the secret), `wpfw_delete_webhook()` (`includes/webhooks.php`).
- **Option `wpfw_db_version`:** the installed table version. When it differs from `WPFW_DB_VERSION`, the tables are upgraded.
- **Uninstall:** deleting the plugin keeps all data: tables, options and uploaded files.
  `uninstall.php` drops the tables and options only if a saved `delete_data_on_uninstall` is 1. That switch is retired
  and `wpfw_remove_retired_settings()` removes any old saved value, so in practice nothing is dropped.
  Uploaded files are never deleted, not even when the tables are dropped.
- **Uploaded files:** `wp-content/uploads/wp-form-wizard/YYYY/MM/{16 random chars}-{name}`.
  The database stores only the URLs. The folder has an `.htaccess` that blocks PHP execution and an empty `index.php`.

## Reading and writing data in PHP

```php
$form    = wpfw_get_form( 9 );
$fields  = wpfw_get_input_fields( wpfw_get_form_fields( $form ) );

$entries = wpfw_get_entries( array(
	'form_id' => 9,
	'status'  => 'unread',          // '' | unread | read | favourite | trash
	'search'  => 'Sophia',
	'orderby' => 'email',           // 'date' (default) or a field name
	'order'   => 'asc',
	'per_page' => 50, 'page' => 1,
) );

foreach ( $entries as $entry ) {
	$values = wpfw_get_entry_values( $entry );   // array( 'full_name' => 'Sophia Patel', ... )
}

$counts = wpfw_count_entries_by_status( 9 );     // array( '' => 46, 'unread' => 12, 'read' => 34, 'favourite' => 5, 'trash' => 0 )
```

**Writing:** use these functions rather than raw SQL. They keep both entry tables in sync and fire the hooks.

| Purpose | Functions |
|---|---|
| Forms | `wpfw_create_form()`, `wpfw_update_form()`, `wpfw_duplicate_form()`, `wpfw_delete_form()` |
| Insert an entry | `wpfw_insert_entry( $form, $data, $tracking )` (`$tracking` optional: UTM, click ID, score, attribution, tracking) |
| CRM results | `wpfw_save_entry_crm()` (stored in `entry_details` as `crm:{slug}`) |
| Change an entry | `wpfw_update_entry_status()`, `wpfw_set_entry_favourite()` |
| Trash / restore | `wpfw_trash_entry()`, `wpfw_restore_entry()` |
| Delete | `wpfw_delete_entry()` (also deletes its details, CRM results and files), `wpfw_empty_entries_trash()` |

**Plain SQL example**: Billing entries with their email:
```sql
SELECT e.id, e.created_at, em.field_value AS email
FROM wp_wpfw_entries e
JOIN wp_wpfw_entry_details d  ON d.entry_id = e.id  AND d.field_name = 'department'
JOIN wp_wpfw_entry_details em ON em.entry_id = e.id AND em.field_name = 'email'
WHERE e.form_id = 9 AND e.status != 'trashed' AND d.field_value = 'billing'
ORDER BY e.created_at DESC;
```

**Plain SQL example**: leads per source and campaign, and leads whose sending failed in any CRM:
```sql
SELECT utm_source, utm_campaign, COUNT(*) AS leads
FROM wp_wpfw_entries WHERE form_id = 9 AND status != 'trashed'
GROUP BY utm_source, utm_campaign ORDER BY leads DESC;

SELECT e.id, d.field_name AS crm
FROM wp_wpfw_entries e
JOIN wp_wpfw_entry_details d ON d.entry_id = e.id AND d.field_name LIKE 'crm:%' AND d.sub_field_name = 'status'
WHERE e.form_id = 9 AND d.field_value = 'failed';
```

## Things to keep in mind

- **Renaming a field** in the editor doesn't change old entries. Their values stay under the old name, and the
  entry page shows them under "Other submitted data".
- **Changing a dropdown option's value** has the same effect: old entries keep the old value.
- **Restoring from the Trash** sets the status to `read` (filter: `wpfw_restored_entry_status`).
