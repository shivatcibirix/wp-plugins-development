# Progress, decisions and open questions

Keep this file current: after each finished step, update "Built", add any decision to the log,
and adjust "Open questions" / "Next steps". Newest log entries at the top.

## Built

### All Forms (`admin/forms.php`, `admin/views/forms.php`)
- List with status tabs (All / Published / Draft), search, sorting (ID, Title, Created), pagination.
- "Add New Form" popup with templates; duplicate, delete, Published/Draft switch (AJAX), copy shortcode.

### Form editor (`admin/form-editor.php`, `admin/views/form-edit.php`, `admin/js/form-editor.js`)
- Canvas with drag and drop (jQuery UI). Each item has a gear (settings), duplicate and delete icon.
- Sidebar boxes in one accordion: Form Header / Field Container / General Fields / Advanced Fields.
  **Only one box is open at a time** (owner, 2026-12-15); clicking the open box closes it. The open box is
  remembered in the browser (localStorage `wpfwPaletteOpen`); first visit: Field Container. A Form Header save
  error opens Form Header.
- Containers with 1–4 columns (top level only).
- **General Fields:** text, email, textarea, number, url, tel (Phone), **password**, select, radio, checkbox, file, custom_html.
- **Advanced Fields** (owner, 2026-12-15: "add the fields as Fluent Forms does"):
  - Working: **Hidden Field** (`hidden`), **Section Break** (`section_break`, content only), **Shortcode**
    (`shortcode`, content only, runs `do_shortcode()`), **Terms & Conditions** (`terms`), **GDPR Agreement** (`gdpr`,
    always required), **Action Hook** (`action_hook`, content only, runs `do_action( hook name, $form_id, $field )`),
    **Ratings** (`rating`, 2–10 stars, CSS-only stars), **Net Promoter Score** (`nps`, 0–10), **Color Picker** (`color`),
    **Range Slider** (`range_slider`; Minimum / Maximum Value, Step, Default Value; current value shown next to it).
  - Range Slider is the **only input with `min` / `max` / `step` attributes** (owner allowed this exception to rule 3
    on 2026-12-15). The server checks the value with rule `range` (`wpfw_is_valid_range_value()`: between min and
    max, on a step). A slider always sends a value, so it has no Required switch. The editor refuses min >= max
    and a Default Value off the scale. Message: Validation Messages > "Range Slider" (`{min}`, `{max}`).
  - **Form Step** (multi-step forms, editor part built 2026-12-21; website part not yet, see below).
  - Greyed out with a "Soon" badge, can't be added (`wpfw_coming_soon_field_types()`):
    Checkable Grid, Chained Select, Repeat Field, Post/CPT Selection, Quiz Score, Dynamic Field, Rich Text Input.
  - **Not in the palette on purpose:** reCAPTCHA / hCaptcha / Turnstile. Captcha is switched on for every form in
    Global Settings > Security (owner's earlier decision), so no field is needed.
  - **Agreement Text** (Terms / GDPR) is edited with WordPress' own visual editor in the popup (setting type
    `wysiwyg`: bold, italic, underline, links; Visual / Text tabs). `wp_enqueue_editor()` loads it (bundled with
    WordPress, no CDN); `form-editor.js` starts it with `wp.editor.initialize()` when the textarea is visible and
    removes it before the popup re-renders or closes. Saved with `wp_kses_post()` for every user.
  - Choice values: `wpfw_field_choice_labels( $field )` gives the allowed values + their display text for the `in`
    rule and entries/emails/CSV: options; "accepted" => "Accepted"; rating "4" => "4 / 5"; NPS 0–10.
  - **Password** (placed in General, Fluent has it in Advanced): validated like a text field, then **masked
    before saving** (`wpfw_mask_password_values()`): entries, emails, CSV and `wpfw_after_submission` only get
    `********`. Add-ons that need the real value can read it in the `wpfw_sanitized_data` filter.
    **Confirmed by the owner (2026-12-15): keep it this way.** Don't add an encrypted copy or a "show" button unasked.
  - **Hidden Field** goes in Advanced (as in Fluent): visitors don't see it, and its value can be changed in the
    browser, so it's for tracking values, not for anything trusted.
- **Field settings popup** with tabs General / Validation / Advanced:
  - General: Label, Placeholder, Help Text, Container CSS Class
  - Validation: Required, Validation Message, Min/Max length, Regex
  - Advanced: **Conditional Logic** (owner, 2026-12-18), on every field type; see below
  - The popup has a fixed height, so switching tabs doesn't resize it.
- **Submit Button item** under the canvas: its popup holds **only Button Label and CSS Class** (owner, 2026-12-14).
  - CSS Class (`submit_class`): extra classes for the button on the website, stored as typed, made safe with
    `sanitize_html_class()` in `public/templates/form.php`.
  - The confirmation settings (Confirmation Type, Success Message, Redirect URL) moved to the form's
    **Form Settings** screen (2026-12-14). The editor's save only handles Form Header + Submit Button and keeps
    all other stored settings.
- **Canvas look:** every item (field, container, Submit Button) always shows a dashed box, like containers
  (owner, 2026-12-14, for symmetry). Inside a container, a column with fields shows no box of its own (the fields
  carry it); an empty column keeps its dashed drop area. Fields in columns have the same padding as other fields.
- Save with the button or Ctrl+S. Validation errors from the server open the popup that holds the error.
- **Conditional Logic** (`includes/conditions.php`; owner, 2026-12-18, "like Fluent Forms", in the popup's Advanced tab):
  - Switch "Enable Conditional Logic", then "Show this field if [any / all] of these conditions match:" and rows of
    [field] [comparison] [value] with Add / Remove. Fields with answer lists (Dropdown, Radio, Checkboxes, Ratings, NPS,
    Terms / GDPR) get a dropdown of their answers; others a text box. File Upload can't be used in a condition.
  - Comparisons: equal / not equal, greater / less (or equal; numbers only), contains / does not contain, starts / ends
    with, is empty / is not empty. Text compared without case. Checkboxes: "equal to" / "contains" = that option ticked.
  - Every field type has it (also Custom HTML, Section Break, Shortcode, Action Hook, Hidden Field); a type can opt out
    with `'conditional_logic' => false`. Containers have none yet.
  - Save refuses: no condition, a condition without a field, a field that was deleted, a field depending on itself,
    and fields that show / hide each other in a loop. A small icon after the label on the canvas marks such fields.
  - **Website:** the field is wrapped in `<div class="wpfw-conditional" data-wpfw-conditions=...>` (`display: contents`)
    and `public.js` shows / hides it while the visitor types. It starts hidden when the default values don't match.
  - **Submit:** `wpfw_visible_form_fields()` drops the hidden fields **before validation**: a hidden required field
    gives no error, and a hidden field's answer is not saved, emailed, uploaded or sent to hooks. The server works it
    out from the submitted answers again (nothing from the browser is trusted).
  - A hidden field counts as empty for the fields that depend on it (chains). The same rules exist in PHP and in
    `public.js`; a standalone test runs one table of cases through both.
  - Not built yet: conditions on containers and on email notifications ("send only when...").

### Form tabs and Form Settings screen (`admin/views/header.php`, `admin/views/form-settings.php`)
- On a form's screens the top bar shows **Form Editor / Form Settings / Form Entries** instead of the main menu
  (like Fluent Forms). Tabs come from `wpfw_form_tabs()` (`admin/admin.php`, filterable).
  - Form Editor: `?page=wpfw-forms&action=edit&form_id=X`.
  - Form Settings: `?page=wpfw-forms&action=settings&form_id=X&section=confirmation` (see below).
  - Form Entries: the Entries list opened on this form (`wpfw_entries_list_url()`).
- The "WP Form Wizard" brand in the top bar links to All Forms.

### Form Settings screen (`admin/form-settings.php`, `admin/views/form-settings.php`; owner, 2026-12-14)
- **Same design and code as Global Settings:** sidebar menu with groups, one section on the right (`&section=`),
  normal POST form, "Save Settings" per section, full page reload, errors shown next to the fields with the
  typed values kept. Both screens use the shared views `settings-nav.php`, `settings-section-head.php`,
  `settings-fields.php` and the shared sanitizer `wpfw_sanitize_setting_fields()` (`admin/settings.php`).
- Saved in the form's own `settings` JSON (merged: other keys such as the button text are kept).
- **Settings > Confirmation Settings** (owner, 2026-12-18: "do the same as Fluent Forms"; same fields, wording
  and tooltips as Fluent's Confirmation Settings card):
  - Confirmation Type (boxed radios): **Same Page** (`message`) / **To a Page** (`page`) / **To a Custom URL** (`redirect`).
  - Same Page: **Message to show** (WordPress visual editor, tag buttons: field answers, {all_fields}, form title...,
    required) and **After Form Submission**: Hide Form / Reset Form (default Reset Form = how forms worked before).
  - To a Page: **Select Page** (published pages). To a Custom URL: **Custom URL** (http(s)://).
  - Both redirects: **Pass Field Data Via Query String** (switch) + **Redirect Query String** (e.g.
    `name={field:full_name}`; values URL-encoded) and an optional **Redirection Message** shown while redirecting.
  - On submit: `includes/confirmation.php` builds `message` (safe HTML), `redirect_url`, `after_submit`;
    `public.js` hides the form (class `wpfw-is-done`) or resets it. A deleted / unpublished page falls back to
    the message. `{entry_url}` and `{admin_email}` are never shown to visitors.
  - New shared setting features (Global Settings can use them too): types `editor` (wp_editor(), saved with
    wp_kses_post()) and `page`; radio `style => boxed`; `show_if` with several values and several settings (JSON).
  - Not built (Fluent has them elsewhere): Double Opt-in, Admin Approval, Form Layout, Scheduling & Restrictions,
    Advanced Form Validation, Compliance, Other Confirmations (conditional).
- **Custom CSS/JS** (own menu group, owner 2026-12-21, like Fluent Forms > Custom CSS/JS):
  - **Custom CSS**: printed in a `<style id="wpfw-custom-css-{id}">` just before the form (once per page).
    `{form_id}` is replaced with the form ID; help text suggests `#wpfw-form-{id}` as the selector prefix.
  - **Custom JavaScript**: printed in the footer (`wp_footer` priority 100, after `public.js`), in its own
    `<script>` per form, wrapped in try/catch. Runs once per copy of the form on the page with `form` (the
    `<form>` element) and `formId`. After a submission: listen to the form's `wpfw:success` / `wpfw:error` events.
    No jQuery is loaded by the plugin.
  - Both boxes use **WordPress' own code editor** (CodeMirror with CSS / JS highlighting and hints, bundled with
    WordPress; owner 2026-12-21): `wpfw_custom_code_editor_assets()` loads it only on this section with
    `wp_enqueue_code_editor()`, `admin.js` starts it on `textarea[data-wpfw-code]`. Users who switched syntax
    highlighting off in their profile keep the plain boxes. An "Example" under each box (the editor hides placeholders).
  - Setting type `code` (shared settings code): monospace textarea. **Only users with `unfiltered_html`** can
    change it (others see it read-only, a note explains it, and the saved value is kept whatever they send),
    same rule as WordPress' Custom HTML block and Fluent Forms. `<style>` / `<script>` tags and HTML comments are
    refused on save and checked again before printing (`wpfw_is_safe_custom_code()`), so the code can't close
    its tag. Max 50,000 characters each.
- **Integrations** placeholder **removed** (owner, 2026-12-21: "we will do this in another section"). Sending
  entries to CRMs / mailing lists / webhooks is being built as its own menu item, Form Wizard > Integrations
  (2026-12-22). Webhooks there are global (all forms), so Form Settings has no Integrations section. The generic `coming_soon => true`
  section option stays (placeholder card, no Save button, saving refused), unused for now.
- A section with a `render` callback prints its own content (used by Email Notifications) and is not saved by
  the Form Settings save handler.

### Email notifications (owner, 2026-12-14; `includes/notifications.php`, `admin/form-notifications.php`)
- **Form Settings > Email Notifications:** a list like Fluent Forms (Name, Send To, Subject, On/Off) with
  "Add Notification" and row actions Edit | Duplicate | Switch on/off | Delete (GET + nonce, page reload; Delete
  asks first). Any number of notifications per form.
- **Editor** (own page, `&notification=new|ID`, same grid / views / sanitizer as the settings screens):
  Notification Name, Send To (radio: email addresses | an Email field of the form = auto-reply), Email Addresses
  (comma separated) or Email Field (dropdown of the form's Email fields), Subject, Message (visual editor like
  Confirmation Settings: bold, lists, links; older plain-text messages still look the same), Reply To (address or `{field:...}`), CC, BCC, "Send this notification" switch.
  Server checks: name/subject/message required, every address valid, field chosen for "field", Reply To = one
  address or one field tag.
- **Placeholder tags** (owner chose simple tags): buttons under the Message insert at the cursor of Subject or
  Message (admin.js): `{all_fields}` (table of answered fields; options as labels, files as links, empty answers
  left out), `{form_title}`, `{entry_id}`, `{entry_url}` (admin link), `{submission_date}`, `{page_url}`,
  `{site_name}`, `{site_url}`, `{admin_email}`, and `{field:name}` per field. Unknown tags stay as typed.
- **Storage:** `wpfw_form_meta`, one row per notification (`meta_key = email_notification`, JSON value; the row id
  is the notification id). Duplicating / deleting a form copies / removes them (existing code).
- **Sending:** on `wpfw_after_submission`, every switched-on notification = one HTML email via `wp_mail()`.
  Message HTML goes through `wp_kses_post()`, tag values are escaped, then `wpautop()`. Subject is plain text on one line.
  - **SMTP** (Global Settings) is used when it is on and has a host: the PHPMailer setup is added only around the
    plugin's own `wp_mail()` call (other WordPress emails unchanged). The password comes decrypted from
    `wpfw_get_setting()`.
  - **Sender:** From = Global Settings > SMTP "From email / From name" when filled in, **also when SMTP is off**;
    otherwise WordPress's default address with the site title as name.
  - Header values are cleaned (no line breaks / `<>`), all addresses checked with `is_email()`.
  - A failed email never stops the submission: `wpfw_notification_failed` fires (no log is stored yet).
- **Default "Admin Notification" on new forms** (owner, 2026-12-21; like Fluent Forms): "Add New Form"
  (`wpfw_handle_new_form()`) calls `wpfw_add_default_notification()`: name "Admin Notification", **switched on**
  (Fluent adds it switched off; the owner wants new forms to email without setup), to the site admin email,
  subject "New entry: {form_title}", message `{all_fields}` + page, date and entry link.
  - Only "Add New Form": duplicates copy the original's notifications; forms made by code get none.
    Existing forms were not changed.
  - Not added when the admin email isn't valid. Filters `wpfw_add_default_notification` (false = none) and
    `wpfw_new_form_notification`.
  - Sender (From) is built by `wpfw_email_sender()`, shared with the test email.
- Tested (2026-12-21) with a standalone PHP CLI script: 39 checks for the default notification, the shared
  sender and the test email (handler, nonce / capability, address checks, SMTP on / off, error text, view).
  **Not tested:** a real email, the database, the screens in a browser.
- Tested with a standalone PHP CLI script (WordPress not loaded, fake `wp_mail()`): 32 checks incl. escaping,
  header injection, recipients, tags, SMTP hook only during sending, editor validation. **Not tested:** a real
  email, the SMTP connection, the database functions, the screens in a browser.
- New setting options for both screens: type `url`, key `rows` (textarea height).
- Tested with a standalone PHP CLI script (WordPress not loaded): Global Settings checks unchanged after the
  refactor (SMTP rules, number check, password keep / remove), confirmation rules, menus. Not tested in a browser.

### Block editor block (owner, 2026-12-21; `blocks/form/block.json`, `includes/block.php`, `admin/js/block.js`)
- Block **"WP Form Wizard"** (`wp-form-wizard/form`, category Widgets): pick a form from a dropdown instead of
  copying the shortcode (like Fluent Forms' block). Plain JavaScript, no build step; texts from PHP (`window.wpfwBlock`).
- **Dynamic:** the post stores only `{"formId":3}`; `wpfw_render_block()` prints the form through `wpfw_shortcode()`,
  so block and shortcode always show the same. Wrapper `get_block_wrapper_attributes()` (class `wpfw-block`,
  "Additional CSS class", margin / padding).
- **Dropdown = published forms only**, newest first, "Title (#ID)" (like Fluent: everyone who can edit posts sees
  the list, Contributors included). A draft / deleted form: the editor says so and offers the dropdown; the site
  shows nothing (same as the shortcode).
- **Editor:** no form → placeholder with the dropdown (no forms: a message, plus "Create a form" for managers).
  Form chosen → live preview (`ServerSideRender` inside `Disabled`, styled by `public.css` = block.json
  `editorStyle`); sidebar: dropdown, Form ID, and for users with `wpfw_capability()` "Edit this form" /
  "Form Settings" links (new tab). The form's Custom JS does not run in the editor.
- `wpfw_register_public_assets()` now runs once (also called on `init` by the block for the editor styles).
- Needs WordPress 6.0+ (block.json with PHP `render_callback`, single `editorStyle` handle).
- Tested (2026-12-21): PHP CLI script (17 checks: registration, render, forms query, editor data per role) and
  block.js run in Node with a fake `wp` (22 checks: placeholder, dropdown, preview, links, missing form, no forms).
  **Not tested in the block editor**, and not with the real REST preview.

### Front end (`includes/frontend.php`, `includes/ajax.php`, `public/`)
- Shortcode `[wp_form_wizard id="X"]` or the block, admin preview at `/?wpfw_preview=X`.
- AJAX submit; server-side validation only.
- **Phone fields** have a built-in format check: optional leading +, then digits / spaces / ( ) - . with 7–15 digits.
  A field's own Regex replaces this check.
- **Honeypot** (`includes/security.php`, owner asked 2026-12-11): when the Honeypot Field setting is on, every form
  gets a hidden text field `wpfw_hp_{form_id}` (printed on `wpfw_before_fields`, so theme templates get it too).
  - Hidden by moving it off-screen (`.wpfw-hp` in public.css), not `display:none`; `aria-hidden`, `tabindex="-1"`,
    `autocomplete="off"`. Its name avoids words browsers autofill (email, website...).
  - `wpfw_ajax_submit()` checks it after the nonce and form checks, before validation. If filled in: error
    "Sorry, your submission could not be sent. Please try again." (403); nothing is validated, uploaded or saved.
    An error, not a fake success, so a real visitor hit by mistake knows the message didn't go through.
  - Hooks: `wpfw_honeypot_enabled` (per form), `wpfw_spam_blocked` (e.g. to log blocked submissions).
- **File uploads** are stored in `uploads/wp-form-wizard/Y/m/` with a random prefix. PHP and folder listing are blocked there.

### Entries (`admin/entries.php`, `admin/entries-export.php`, `admin/views/entries.php`, `admin/views/entry.php`)
- **List:**
  - Columns: the form's first 3 fields + Submitted.
  - Sorting on text and email columns and on Submitted. Unread rows are bold.
  - Pagination with full page reloads.
  - **Actions column** (last column, always visible; owner, 2026-12-11): **View | Trash** text links.
    In the Trash view: **View | Restore | Delete Permanently**. GET links with a nonce,
    handled by `wpfw_handle_entry_action()`, which returns to the same filtered list page with a notice.
- **Filter bar:** status dropdown (All / Unread / Read / Favourites / Trash, with counts), search box, Filter and Reset buttons.
- **Status summary under the title** (owner, 2026-12-14): "45 entries · 12 unread · 33 read · 5 favourites · 2 in trash".
  Each part links to the list with that status filter (search and sort are reset); the current filter is bold.
- **Search:** looks in all values, in dropdown/radio/checkbox labels, and in the entry ID ("#12").
- **Favourites:** a star in each row, and a button on the entry page.
- **Single entry page:** all values, entry details (IP, browser, user, page), Previous/Next.
  - **Lead Source card** (owner, 2026-12-14; `admin/views/entry-lead-source.php`): UTM source/medium/campaign/term/content,
    Click Type (own row above Click ID, owner 2026-12-14), Click ID,
    captcha score, landing page, referrer, first and last touch, and the URL parameters
    (in a "Show N parameters" box that opens). Entries without any tracking data show one short note.
  - **CRM card** (`admin/views/entry-crm.php`): one block per CRM with a status badge (Pending / Sent / Failed /
    Skipped), lead ID in the CRM, attempts, last attempt, and the log as a table (newest first; each response
    opens with "View"). No CRM results: one short note.
  - Layout (owner, 2026-12-14: "two boxes in one row"): row 1 = Submitted Data | Entry Details (Entry Details
    420px wide, was 320px; owner asked for a wider box);
    row 2 = Lead Source | CRM, two equal columns at full width with equal heights (`.wpfw-entry-pair`).
    Below 1100px wide they stack. Other code can add full-width cards under them with `wpfw_entry_view_cards`.
  - Tested with a standalone PHP render (WordPress not loaded): full lead, old entry without data, escaping.
    **Not checked in a browser yet.**
  Opening an entry marks it as read; Mark as Unread is available.
- **Trash:**
  - Move to Trash, Restore, Delete Permanently (only for trashed entries), Empty Trash.
  - Permanent delete also removes the entry's uploaded files.
  - Deleting a form also removes its entries' files.
- **Confirm prompts** (owner, 2026-12-11: trashing happened too quickly): Move to Trash asks first everywhere
  (list row link, entry page button, bulk action), as do Delete Permanently and Empty Trash.
- **Bulk actions:** checkboxes + dropdown + Apply.
  - Normal views: Mark as Read/Unread, Add to/Remove from Favourites, Move to Trash.
  - Trash view: Restore, Delete Permanently.
- **CSV export:**
  - Exports the current filters/sort across all pages, with all form fields as columns.
  - UTF-8 with BOM, protected against spreadsheet formula injection.

### Global Settings (`admin/settings.php`, `admin/views/settings.php`)
- **Layout like Fluent Forms > Global Settings:** sidebar menu on the left with groups that open/close
  (General Settings, Security Settings), one section on the right. Each section has its own URL
  (`&section=smtp`), loaded with a full page reload. "Save Settings" saves only the section on screen.
- Saved in the `wpfw_settings` option. Normal POST form + page reload, server-side validation.
  - On errors nothing is saved, and the screen shows the errors next to the fields with the typed values kept.
- **General Settings**
  - **SMTP Settings** (only item): on/off, from email, from name, host, encryption (TLS/SSL/none), port, authentication,
    username, password. Checks: host required when on; username and password required with authentication.
    **Only for this plugin's emails** (owner, 2026-12-03); other WordPress emails are not changed.
    **Used by the email notifications** (2026-12-14). From email / From name are used for the plugin's emails
    even when SMTP is off.
    - **Send a Test Email** box below Save Settings (owner, 2026-12-21; `admin/test-email.php`,
      `admin/views/settings-test-email.php`): address (default: the current user's email) + button. Sent with
      `wpfw_mail()` and the **saved** settings (same route and From as notifications). The result is shown in the
      box: "sent" (accepted by the server; check spam) or the mail server's error caught from `wp_mail_failed`.
      Its inputs belong to a separate empty form (`form="wpfw-test-email-form"`), so it never saves settings.
  - **Validation Messages** (below SMTP, like Fluent Forms > Validation Messages; owner, 2026-12-03): default
    error messages for all forms, one text box with an "i" tooltip per rule: Required Field, Email, URL, Numeric,
    Phone, Minimum/Maximum Value, Minimum/Maximum Length, Regex Pattern, Invalid Option, and File Upload
    (Too Many Files, File Too Large, File Type Not Allowed). Settings `message_{rule}`.
    - **In use on the front end:** `wpfw_validation_message()` (`includes/validation.php`) is used by every rule
      and by the file upload checks.
    - Placeholders: {label}, {limit}, {file}, {types}.
    - Which message wins: field's messages.{rule} > field's Validation Message > this screen >
      standard text (when a box is left empty).
    - **The owner wants this screen updated whenever field types or rules are added.**
- **Security Settings** (reCAPTCHA and Turnstile are **settings only: not used on the front end yet**)
  - **Honeypot Field:** on/off (on by default). **Works on the front end** (2026-12-11), see Front end > Honeypot.
  - **reCAPTCHA Settings:** laid out like Fluent Forms' "Google reCAPTCHA Settings" (owner's screenshot, 2026-12-03):
    title, description with "Read more" link, bold note linking to the Google admin console, "reCAPTCHA Version" as
    two radio buttons (Version 2 visible / Version 3 invisible; "v2 invisible" was dropped), Site Key, Secret Key,
    "i" tooltips next to the labels, full-width inputs. Minimum Score shows only for Version 3 (`show_if`).
    "Use reCAPTCHA on all forms" switch at the bottom. Fluent's "Validate Keys" is not built yet.
  - **Turnstile Settings:** same layout as reCAPTCHA (owner, 2026-12-03): "Cloudflare Turnstile Settings" title,
    description with "Read more" link, note linking to the Cloudflare dashboard, Site Key, Secret Key,
    Appearance Mode (Managed = always / Non-interactive = execute / Invisible = interaction-only, Turnstile's
    "appearance" option, same values as Fluent Forms; default Managed), Theme as radio buttons (Auto / Light / Dark),
    "i" tooltips, "Use Turnstile on all forms" switch at the bottom.
  - Both captchas apply to **every form** when on (owner, 2026-12-03). Only one can be on at a time.
    When on, both keys are required; when off, the keys are both filled in or both empty.
- **Removed settings (owner, 2026-12-03), now fixed values** in `wpfw_default_global_settings()`, listed in
  `wpfw_retired_settings()` (`includes/install.php`):
  - Entries per page: always 20 (developers: `wpfw_entries_per_page` filter).
  - Visitor IP address and browser details: always saved.
  - Default Submit text and Success message for new forms: each form sets its own in the editor.
  - Delete data on uninstall: never, for now. The owner may want this switch back later.
  - `wpfw_remove_retired_settings()` (on `plugins_loaded`) deletes old saved values of these keys from the option,
    so an earlier "save IP = off" or "delete data = on" no longer applies.
- **Secrets** (SMTP password, secret keys) use the `password` type: never printed back on the screen or kept in
  the error transient; an empty box keeps the saved value; "Remove the saved value" clears it.
  - **Stored encrypted** (owner, 2026-12-14; `includes/encryption.php`): AES-256-GCM via PHP OpenSSL, stored as
    `wpfw-enc:v1:...`. Key from `WPFW_ENCRYPTION_KEY` in wp-config.php if defined, else `LOGGED_IN_KEY` +
    `LOGGED_IN_SALT`; never in the database. Encrypted on save (every `password` type setting);
    `wpfw_get_settings()` decrypts. Old plain values are encrypted once on `admin_init`.
  - If the wp-config keys change, a saved secret can't be decrypted: it reads as empty, the screen shows a red
    warning under the field, and "keep the saved value" no longer counts (so "password required" asks again).
  - Without OpenSSL (very rare) secrets are saved as plain text, as before.
  - **Explained to users** (owner, 2026-12-14): an open (collapsible) "How passwords and secret keys are stored" box
    (`admin/views/settings-secrets.php`) under every section with a `password` setting (SMTP, reCAPTCHA, Turnstile).
    Shows which key the site uses (own `WPFW_ENCRYPTION_KEY` or LOGGED_IN_KEY/SALT) and the wp-config.php line to
    copy. Open by default (owner's choice); red warning inside when a saved secret can't be read or the server
    can't encrypt. Also in readme.txt (FAQ).
  - Tested with a standalone PHP CLI script (WordPress not loaded): round trips incl. special characters and
    Unicode, random IV, tamper detection, migration of plain values, other key = unreadable. Not tested in a browser.
- **Layout of the fields (owner, 2026-12-14: "form looking too big, fields too broad"):** a 12-column grid; each
  setting has a `width` (full / half / third). Switches stay full width.
  - SMTP: From email | From name · Host | Encryption | Port · Username | Password.
  - Validation Messages: 3 per row. reCAPTCHA / Turnstile: Site Key | Secret Key; Turnstile Appearance | Theme.
  - Up to 1400px wide screens thirds become halves; up to 782px (phones) one per row.
- Setting types: number, text, textarea, email, select, radio, password, toggle. Extra keys: width, help, tooltip, show_if;
  sections: menu_title, description, link, note, note_link. See the comment at the top of `admin/settings.php`.
- Settings are described once in `wpfw_settings_sections()` (menu groups in `wpfw_settings_groups()`).
  The menu, screen, validation and saving are built from it, so a new setting is one array entry plus a
  default in `wpfw_default_global_settings()`.

### Lead tracking and CRM data: database only (owner, 2026-12-14; `includes/install.php`, `includes/entry-crm.php`)
- DB version 1.2.0. Tables are upgraded on the next page load (`dbDelta()` + `wpfw_remove_retired_db_items()`).
- **New columns on `wpfw_entries`:**
  - `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`, `click_id`, `click_type`
  - `captcha_score` (NULL = none)
  - `attribution` and `tracking` (JSON)
- `wpfw_insert_entry( $form, $data, $tracking )` saves them, cleaned by `wpfw_sanitize_entry_tracking()`.
  **Nothing passes `$tracking` yet**, so new entries have empty values until the capturing step is built.
- **CRM results are stored in `wpfw_entry_details`** (owner's choice): field_name `crm:{slug}` with sub fields
  status, remote_id, attempts, last_attempt and log (JSON, last 20). Save with `wpfw_save_entry_crm()`.
  - The `:` keeps them apart from form values, because form field names can't contain it.
  - The Entries search skips rows with `:` in field_name.
  - They are deleted with the entry or form.
- 1.1.0 had a `crm_status` column and a `wpfw_entry_meta` table. Both were removed the same day (owner).
  `wpfw_remove_retired_db_items()` drops the column and its index, and drops the table only when it is empty.
- **Tested:** `php -l`, and a standalone PHP CLI check of `wpfw_sanitize_entry_tracking()` (WordPress not loaded).
  **Not tested:** the table upgrade/cleanup and the CRM functions against the database.
  They run on the site's next page load; check in phpMyAdmin.

### Integrations, step 1: menu and cards (owner, 2026-12-22; `includes/integrations.php`, `admin/integrations.php`)
- **Own menu item** "Integrations", below Global Settings (also in the plugin's top bar; owner's choice).
- **Screen:** a grid of cards like Fluent Forms > Integrations: icon, name, category, description, how it connects
  ("Set up in each form" / "API key" / "OAuth sign-in"), a status badge (Off / Needs setup / Active) and an on/off switch.
  - The switch is a submit button (`role="switch"`) in a small POST form per card: full page load, nonce
    `wpfw_toggle_integration_{slug}` + capability, redirect with `?wpfw_notice=integration_on|integration_off`.
- **Registry:** `wpfw_integrations()` (filter `wpfw_integrations`). Each definition has `title`, `description`, `icon`,
  `category`, `auth` (`none` | `api_key` | `oauth2`) and an optional `is_ready` callback.
  Only one integration so far: **Webhook** (`auth` = `none`; its webhooks and their keys are on its Settings screen).
- **State:** option `wpfw_integrations` = `array( slug => array( 'enabled' => 0|1 ) )`.
  `wpfw_active_integrations()` = switched on and set up (the ones entries can be sent to).
- **Nothing is sent yet.** A card with a `settings` callback gets a "Settings" link (`&integration={slug}`), see steps 2-3.
- **Tested:** `php -l` on the changed PHP files, CSS braces balanced. **Not checked in a browser yet.**

### Integrations, steps 2-3: global webhooks (owner, 2026-12-22; `includes/webhooks.php`, `admin/webhooks.php`)
- **Global, not per form** (owner changed it the same day, after per-form webhooks were built): every webhook receives
  every entry of **every** form with **all** its fields; no per-form choice, no field mapping. Several webhooks allowed.
- **Where:** Form Wizard > Integrations > Webhook card > **Settings** (`?page=wpfw-integrations&integration=webhook`).
  Any integration with a `settings` callback gets that link and the frame `admin/views/integration-settings.php`.
  Form Settings has no Integrations section any more.
- **Card status:** "Needs setup" until at least one webhook is switched on and has a URL (`is_ready` =
  `wpfw_has_enabled_webhooks()`). The list can be managed while the integration is off; a warning says nothing is sent.
- **List** like Email Notifications: Name (Edit | Duplicate | Switch on/off | Delete with confirm), method + URL,
  On/Off pill, "Add Webhook". An info note says webhooks are not sent yet (remove it in step 4).
- **Editor** (like Fluent Forms' WebHook feed, without the body mapping): Name, Request URL (http/https), Request Method
  (POST/GET/PUT/PATCH/DELETE), Request Format (JSON / Form data; hidden for GET), Authentication (None / Bearer token /
  API key in a header / Basic auth) with Header Name, Username and a secret, Request Headers (No headers / With
  headers + rows), "Send this webhook".
- **OAuth 2.0** (owner, 2026-12-22: "add OAuth with the Test connection button"): Authentication option
  "OAuth 2.0 (client ID and client secret)" = client credentials grant (server to server, no sign-in).
  - Fields: Token URL, Client ID, Client Secret (encrypted, like the other secret), Scope (optional), Send Client
    Details (in the body / as a Basic header: services differ). Custom headers can't add Authorization then.
  - `wpfw_webhook_oauth_token()` (`includes/webhooks.php`): token from cache (transient, encrypted, keyed by a hash of
    the OAuth settings) or from the token URL via `wp_safe_remote_post()` (no redirects, 15 s timeout). Errors show the
    service's `error: error_description` or the HTTP status, never the secret. Only Bearer tokens accepted.
  - **Test Connection** box under Save (like SMTP's "Send a Test Email"; shown only while OAuth is chosen): POST + nonce,
    tests the SAVED webhook (asks for a fresh token), shows success with validity / scope or the error, once.
    New webhooks: "save first". The token is never shown.
  - Not decided yet: local / private token URLs are refused by `wp_safe_remote_post()` (same open question as sending).
  - The "sign in with your account" OAuth (authorization code + redirect, refresh tokens) stays planned for CRMs.
- **Storage:** option `wpfw_webhooks` (`next_id` + `webhooks`), not autoloaded; ids never reused.
- **Secret:** a `password` setting: never printed, empty keeps the saved one, "Remove the saved value", stored encrypted
  by `wpfw_save_webhook()`, dropped when Authentication is None, never kept in the failed-save transient.
  Warning when it can't be decrypted any more (new `unreadable` option of password settings).
- **Checks** (`wpfw_validate_webhook()`): header name format (RFC token), Basic username without ":", secret required
  unless None, at least one row when "With headers", no custom header that the authentication already sends
  (Authorization / the API key header). Hidden settings don't block saving.
- **New shared setting type `key_value`** (`admin/views/settings-fields.php`, `wpfw_sanitize_key_value_rows()`):
  rows of key + value, two empty rows always printed (works without JS), admin.js "Add row" / bin. Empty rows dropped,
  control characters removed (no header injection), duplicate keys refused (any case), max rows. Also new:
  `placeholder` for text settings, `tags_help`, and tag buttons that fill the first empty value box of a key_value.
- **Leftovers of the per-form version:** none in the code. If webhooks were saved on a form while it existed, their
  rows (`wpfw_form_meta`, meta_key `webhook`) are unused; nothing deletes them (owner to decide).
- **Tested:** `php -l`, `node --check admin.js`, CSS braces, and a standalone PHP test (WordPress not loaded, HTTP faked;
  64 checks incl. OAuth: request body / Basic header encoding, cache and forced refresh, cache key changes with settings,
  401 / 500 / no token / non-Bearer / network errors with the secret hidden, editor box and results).
  **Not checked in a browser yet**, and no real token server was called (the Test Connection handler itself, which
  redirects, was not run). Also not the "Add row" JavaScript.

### Not built yet
- Integrations step 4 (sending: queue, retries, log, Resend), then steps 5-6 (see "Integrations plan" under Decision log, 2026-12-22).
- Email notifications: conditional sending (only when a field has a value), a log of sent / failed emails.
- Capturing UTMs / click IDs / attribution on the front end and passing them to `wpfw_insert_entry()`.
- Sending leads to CRMs, retries, and showing UTM / CRM data in the admin (entry page, list filters, CSV export).
- Using the reCAPTCHA and Turnstile settings (the settings screen exists; nothing reads them yet).
- Multi-step forms on the website (step 2 of the plan below): Form Steps are saved but print nothing yet.
- Advanced fields marked "Soon" in the editor palette (Checkable Grid, Chained Select,
  Repeat Field, Post/CPT Selection, Quiz Score, Dynamic Field, Rich Text Input).

## Open questions (the owner said "we will discuss later")

- **Form Settings screen content** (per form): Confirmation Settings and Email Notifications are built
  (2026-12-14). Where Integrations will live (removed from Form Settings on 2026-12-21), and whether other Fluent Forms sections
  (Form Layout, Scheduling & Restrictions, ...) are wanted, is not decided yet.
- **Email notifications extras** not discussed yet: conditional sending, sent/failed log, and whether
  "From email / From name" should move out of the SMTP section (they now apply even when SMTP is off).
  ("Send test email" and the default "Admin Notification" were built on 2026-12-21.)
- **SMTP: gaps found in a review (2026-12-18)**, after a colleague said the SMTP feature "is not enough". The owner
  will implement these later; nothing changed yet. Code read only, nothing sent or tested. Suggested order: 1–3, 4, 5, 6, 7.
  1. **No timeout:** PHPMailer waits up to 300 s when the host doesn't answer, so the visitor's AJAX submit hangs.
     Set `$phpmailer->Timeout` (15–30 s; WP Mail SMTP uses 30) in `wpfw_configure_smtp()`.
  2. **From email may be empty while SMTP is on:** WordPress then uses `wordpress@domain`, which Gmail rewrites and
     Microsoft 365 / most hosts reject. Require it in `wpfw_validate_smtp_settings()` when SMTP is on, or default to
     the username when that is an email. Most servers also need From to belong to the login account.
  3. **Error text is lost:** `wpfw_notification_failed` only gets `'wp_mail'`. Listen to `wp_mail_failed` (a
     `WP_Error` with PHPMailer's message, e.g. "SMTP connect() failed", "535 Authentication failed") inside
     `wpfw_mail()` and pass the message on. (2026-12-21: the **test email** now shows this message; notifications
     still don't.) Note: with no timeout (gap 1), a test against a host that doesn't answer also waits up to 300 s.
  4. **SMTP values left on the shared PHPMailer:** WordPress reuses one global PHPMailer per request. After
     `wpfw_mail()`, `SMTPAuth`, `Username`, `Password`, `SMTPAutoTLS`, `Host` stay set. Core calls `isMail()` on the next
     `wp_mail()`, but another SMTP setup without authentication (e.g. WP Mail SMTP "Other SMTP" with auth off, which
     only sets these when its auth is on) would send our username/password to its own host. Fix: save these
     properties before sending and restore them after. (Core behaviour from memory; `wp-includes` not opened, rule 7.)
  5. **Other SMTP plugins** (checked in WP Mail SMTP 4.11.0 at `../wp-mail-smtp`):
     - Its `phpmailer_init` runs at priority 10, ours at 99: with its mailer "Other SMTP" or "Default (none)" our
       settings win.
     - With an **API mailer** (SendLayer, Gmail, Outlook, Brevo, Mailgun, SendGrid...) its MailCatcher `send()` sends
       through that API and **ignores our SMTP settings silently** (`src/MailCatcherTrait.php`, `send()` → `api_send()`).
     - Its "Force From Email / Name" filters run at `PHP_INT_MAX` and replace our From, which our SMTP server may refuse.
     - Proposal: detect WP Mail SMTP / FluentSMTP / Post SMTP and show a notice in the SMTP section ("already sends
       all site emails; leave this off unless form emails need another account"). Fluent Forms (the UI reference) has
       no SMTP of its own and points users to FluentSMTP.
  6. **"Send test email" button** in the SMTP section, showing PHPMailer's transcript (`SMTPDebug` 3; level 4 shows
     the password, don't use it). Model: WP Mail SMTP > Tools > Email Test.
  7. Later / optional: sent/failed email log, sending in the background so the submit isn't slowed down, password
     in wp-config.php (see "Secrets in wp-config.php" below).
  - **Not code, for readme.txt / help texts:** SPF, DKIM and DMARC DNS records for the From domain (else spam even
    via SMTP; WP Mail SMTP's Domain Checker calls its own server, which rule 6 doesn't allow us). Gmail needs 2-step
    verification + an App Password (587 TLS / 465 SSL). Microsoft is retiring username/password SMTP login for
    Microsoft 365 in favour of OAuth (check the current timeline); OAuth / API mailers are not proposed, WP Mail SMTP
    covers them. Hosts often block port 25, sometimes 465/587.

- Which palette fields go under **General Fields** vs **Advanced Fields**.
- What else goes in the field popup's **Advanced** tab (Conditional Logic is built). Suggestions already given:
  Field Name, Default Value, CSS classes, Admin Label, Label Placement, per-type extras.
- **Restored entries come back as "Read"**, because the previous read/unread status is not stored.
  Keeping it needs one extra column. Offered; no answer yet.
- **Undo link** after "Move to Trash" (like WordPress posts): offered, not built.
- **Phone column on the Entries list** stays because the list shows the first 3 fields. Removing it was offered.
- **More global settings**, e.g. default file types and size for uploads, a global default email notification. Not discussed yet.
- **Delete data on uninstall:** removed for now (data is always kept). The owner may bring the switch back later.
- **Nonce on the front-end form and page caching:** a cached page can serve an expired nonce (12–24 h) and
  visitors' submissions then fail with "Your session has expired". Many form plugins skip the nonce check for
  logged-out visitors and rely on honeypot / captcha. Raised with the owner on 2026-12-11; not decided.
- **Secrets in wp-config.php instead of the database** (e.g. `define( 'WPFW_SMTP_PASSWORD', '...' )`, "option 2"):
  offered on 2026-12-14; the owner chose encryption only for now.
- **Blocked spam count / log:** blocked submissions are not stored anywhere (hook `wpfw_spam_blocked` exists). Not discussed.
- **How UTMs are captured:** proposed (2026-12-15): captured directly by a small script (not hidden fields),
  first touch in localStorage (expiry in days, setting), current visit in sessionStorage, no cookies; switchable in
  Global Settings, respects the WP Consent API when present. Waiting for the owner's go-ahead.
- **CRMs:** decided 2026-12-22 (see Decision log): Webhook first, then HubSpot, then an OAuth CRM (Zoho or
  Salesforce, not chosen yet). Sending goes through a background queue with retries.
- **Hidden Field dynamic values** (page URL, user ID, UTM...) like Fluent's smart codes: not built. Fixed value only.
- **Delete uploaded files on uninstall:** "Delete all data" currently keeps `uploads/wp-form-wizard/`. Not discussed yet.

## Next steps (proposed)

0. Integrations step 4: send the webhooks in the background (WP-Cron queue, retries, results in the entry's CRM card,
   Resend). To decide first: the JSON body (proposed: flat field names + entry_id, form_id, form_title, submitted_at),
   and whether local / private URLs are allowed (`wp_safe_remote_*` refuses them, e.g. a local n8n).
1. Lead tracking: capture UTMs / click ID / attribution / tracking on the front end and save them with the entry.
   Then show them on the single entry page and in the CSV export.
2. reCAPTCHA / Turnstile on the front end, on every form when switched on.
3. "Export selected" bulk action (CSV of the checked entries only).

## Decision log

- **2026-12-29**
  - **Assets moved** (owner, version 1.0.1): CSS and JS moved from `assets/` to `admin/css`, `admin/js` (admin.*, form-editor.*,
    block.js) and `public/css`, `public/js` (public.*), as the global guidelines ask. Moved with `git mv`; every enqueue and comment
    updated. Handles, block.json and `wpfw_asset_version()` unchanged. The `assets/` folder is gone.

- **2026-12-22**
  - **Integrations plan** (owner agreed; "this chat is for CRM integration only"):
    1. Own menu item "Integrations" below Global Settings, with a card per integration and an on/off switch. **Built.**
    2. Webhook as the first integration (works with Zapier, Make, n8n, custom scripts). Card built; sending not yet.
    3. Form Settings > Integrations: "feeds" per form (like Email Notifications, stored in `wpfw_form_meta`) with
       field mapping and conditions. **Hidden** while no integration is switched on and set up.
    4. Sending in the background (WP-Cron queue) with retries (about 5 min / 30 min / 2 h), results in the entry's CRM
       card, plus a Resend button. CRM results will be keyed per feed, so two feeds to one CRM don't overwrite each other.
    5. HubSpot (private app token = `api_key`).
    6. OAuth 2.0 (each site creates its own app at the CRM: Client ID / Secret, Redirect URL, Connect), then Zoho or Salesforce.
  - Two ways to connect a CRM (owner): an endpoint with an API key, or OAuth.
  - AGENTS.md rule 6 got an exception: integrations may send entry data to services the admin set up.
  - Steps 2-3 first built per form (Form Settings > Integrations > Webhooks, with field mapping). The owner then
    asked for **global webhooks** ("I want to send all forms to webhook") and chose: **global only** (per-form section
    removed), **always all forms**, **all fields only** (no mapping), **a list** of webhooks. Rebuilt the same day.
    Authentication stays per webhook (None / Bearer / API key header / Basic): each webhook can go to another app.
  - OAuth 2.0 client credentials added to the webhook's Authentication, with "Test Connection" (owner chose it after
    a comparison of None / Bearer / API key header / Basic / OAuth). Authorization-code OAuth stays for CRMs.
  - This replaces plan item 3 above ("feeds" per form with field mapping) for the Webhook. Whether CRMs (step 5-6)
    get per-form mapping is still open.
- **2026-12-21**
  - Default "Admin Notification" on new forms, **switched on** (Fluent's is off; owner wants email without setup).
  - "Send a Test Email" on Global Settings > SMTP (not per notification): it checks delivery, and shows the server's error.
  - The owner also asked for a Gutenberg block and multi-step forms; built one at a time (rule 5), block next.
  - Gutenberg block built (owner: "yes, build the Gutenberg block"): dynamic, published forms only (like Fluent),
    live preview. Multi-step forms next.
  - **Multi-step forms: design decided** (owner answered 4 questions; not built yet):
    1. "Next" checks that step's fields **on the server** (a small AJAX request with the same rules and messages as
       the submit); errors show on that step. The final submit still checks everything.
    2. Progress indicator **chosen per form**: Progress bar ("Step 2 of 4" + bar, default), Step titles, or None.
    3. Editor: **"Form Step" breaks** like Fluent (drag between fields; everything after it is the next step). Each
       break holds its step title and Previous / Next texts; the progress setting sits in the first break's popup.
    4. **No saving of progress** in the browser for now (maybe later as a per-form option, off by default).
    Smaller defaults (not objected to): Submit only on the last step; Enter = Next; scroll to the form's top on a
    step change, no animation; a step whose fields are all hidden by conditional logic is skipped and not counted;
    after a failed final submit, jump to the first step with an error; forms without Form Steps work as before.
  - Form Settings > **Integrations placeholder removed** (owner): integrations will be built in another section.
  - **Multi-step step 1 (editor) built** (owner: "yes, start with the editor step"):
    - "Form Step" in Advanced Fields (was "Soon"): `top_level` type (only directly on the form: columns refuse it
      when dragged, the palette item only connects to the canvas, `wpfw_sanitize_container()` refuses it), content
      only, no Conditional Logic (`'conditional_logic' => false`).
    - Popup (General): Step Title, Next Button Text (the step above), Previous Button Text (this step); on the
      **first** Form Step only also Progress Indicator (new `select` control type) and Title of Step 1. Controls
      with `'first_only' => true` are hidden on other steps and removed from them when saved.
    - Canvas: each Form Step shows the buttons of the step above and "Step N · title"; "Step 1 · title" at the top.
      A note in its popup says the website still shows one page.
    - Save refuses empty steps (a Form Step first, last, or two in a row), with the error on that Form Step.
    - Website: a Form Step prints nothing yet (`wpfw_render_field_html()`), so forms still show as one page.
    - Tested: PHP CLI script (19 checks: registry, select sanitizing, first-only settings, empty steps, steps in a
      column, website output) and the editor helpers in Node (8 checks: step numbers, first-only settings). The
      drag-and-drop and the popup were **not tested in a browser**. Two older checks updated (7 "Soon" types now;
      Form Step has no Conditional Logic).
  - Form Settings > Custom CSS/JS built (owner asked, reference: Fluent Forms). Only `unfiltered_html` users can
    edit it; CSS before the form, JS in the footer with `form` / `formId`.

- **2026-12-18**
  - Conditional Logic built in the field popup's Advanced tab (owner asked, like Fluent Forms). Hidden fields are not
    validated or saved; the server decides, the browser only shows / hides. Default "any" like Fluent.
    Email notification conditions left for a later step.

- **2026-12-18**
  - Other plugins' and WordPress' admin notices are hidden on our screens (owner asked; Fluent Forms does the same):
    `wpfw_hide_admin_notices()` in `admin/admin.php` clears the notice hooks. Our own notices are printed in the
    views, so they still show. Don't print plugin notices through `admin_notices` on our screens.

- **2026-12-18**
  - Email notification Message is now a visual editor (owner asked, for formatting and links), the same `editor`
    setting type as Confirmation Settings. Saved and sent with `wp_kses_post()`; old plain-text messages unchanged.

- **2026-12-18**
  - SMTP reviewed against WP Mail SMTP (a colleague said the feature "is not enough"). Gaps and a suggested order
    recorded under Open questions > "SMTP: gaps found in a review". The owner will implement them later; no code changed.

- **2026-12-18**
  - Confirmation Settings rebuilt like Fluent Forms (Same Page / To a Page / To a Custom URL, visual editor message,
    Hide / Reset Form, query string, redirection message). Existing forms keep working: "Reset Form" is the default.

- **2026-12-15**
  - Form editor sidebar: only one box open at a time (accordion), instead of each box opening on its own.
  - Advanced Fields added like Fluent Forms. Password placed in General Fields (it's a normal text input) and
    Hidden Field in Advanced (not visible, for tracking). Passwords are masked, never saved. Complex Fluent types
    are shown greyed out with a "Soon" badge; captcha fields left out (captcha is a global setting).
  - Range Slider built: the owner allowed `min` / `max` / `step` on the slider only (exception to rule 3).
  - Password fields stay masked (owner confirmed): only `********` is saved; no encrypted copy, no "show" button.
  - The plugin is now a **general-purpose plugin** for any WordPress site, not only the owner's company sites.
  - Terms & Conditions / GDPR "Agreement Text" uses WordPress' visual editor (owner: to add links easily).

- **2026-12-14**
  - Email Notifications built (owner chose: settings + sending, a list like Fluent Forms, simple placeholder
    tags). Sent through the SMTP settings when SMTP is on. Stored in wpfw_form_meta.
  - Form Settings screen built with the Global Settings design: Settings > Confirmation Settings (working),
    Email Notifications and Integrations as "Coming soon" placeholders. The settings screens' views and
    sanitizer were split into shared parts used by both screens.
  - Submit Button popup trimmed to Button Label + new CSS Class. Confirmation settings removed from it (kept in
    the data, kept on save); they will move to the form's Form Settings screen later.
  - Editor canvas: every field always shows a dashed box like containers, for a symmetric look.
  - The per-form serial number was removed (owner: "I will use only entry id at all places"). DB 1.3.0 drops the
    `serial_number` column and its index. The Entries list ("ID" column), the entry page title, the search ("#12")
    and the CSV export ("Entry ID" column) now all use the entry ID.
  - Entry page: a redesign of the Lead Source / CRM boxes (tiles, score meter, timelines, copy buttons) was tried
    and reverted at the owner's request. Instead the Entry Details box was widened (320px -> 420px).
  - `tools/seed-entries.php` now also fills the lead tracking columns and CRM results (HubSpot for every lead,
    Zoho for about half) of the dummy entries it creates. `--no-tracking` adds plain entries as before.
    CRM log times are the time the tool ran (not backdated like the entry dates).
  - Lead tracking and CRM data (owner): UTM fields, `click_id` + `click_type`, `captcha_score`, `attribution` and
    `tracking` (JSON) are columns on `wpfw_entries`.
    - Attribution = first and last touch (source, medium, campaign, date).
    - Tracking = landing page, referrer, user agent, all URL parameters.
    - CRM results go in `wpfw_entry_details` (owner's choice), as `crm:{slug}` rows with sub fields
      status / remote_id / attempts / last_attempt / log. There are no `crm_status` or `crm_log` columns on the entry.
      A first version (DB 1.1.0) used a new `wpfw_entry_meta` table plus a `crm_status` column. The owner asked to
      remove both the same day; DB 1.2.0 removes them.
  - docs/database.md "Outside the tables" brought up to date: current `wpfw_settings` keys, encrypted secrets,
    retired keys, uninstall keeps all data. Docs only, no code changed.
  - readme.txt created (WordPress.org format) with features, installation and FAQ, including how secrets are
    encrypted and how to keep them working when a site moves (`WPFW_ENCRYPTION_KEY`). Same explanation on the
    settings screens in a collapsible box. "Tested up to" and "Contributors" are left out: the owner fills them in.
  - Secrets (SMTP password, reCAPTCHA / Turnstile Secret Keys) are now stored encrypted, not as plain text.
    The SMTP username stays plain text (not a secret).
  - Global Settings fields re-arranged 2–3 per row (new `width` key). Replaces the earlier "inputs full width"
    from the reCAPTCHA redesign of 2026-12-03.
- **2026-12-11**
  - Honeypot built on the front end (`includes/security.php`). A filled-in honeypot gets an error message
    (not a fake success) and nothing is saved.
  - Entries list: "Actions" column added as the last column with View and Trash links (text links, like the
    All Forms row actions). Trash view rows show View, Restore and Delete Permanently instead.
  - Move to Trash now asks for confirmation (list link, entry page, bulk action), not only Delete Permanently.

- **2026-12-03**
  - "Settings" renamed to "Global Settings" (WordPress left menu, top bar, page title, help texts).
  - Form screens get their own tabs in the top bar: Form Editor, Form Settings (new empty screen), Form Entries.
  - Validation Messages added under General Settings: default messages for all forms; a form's field
    Validation Message still overrides them. Validation now reads every message from there.
  - Turnstile settings given the same layout as reCAPTCHA.
  - reCAPTCHA settings redesigned after Fluent Forms' layout (owner's screenshot). Added radio type, tooltips,
    show_if, section links/notes; settings inputs are full width now.
  - Settings trimmed: General Settings holds only SMTP. Entries per page, privacy, new form texts and
    delete-data-on-uninstall were removed from the screen; their values are fixed (see Built > Global Settings).
  - SMTP is for this plugin's emails only. reCAPTCHA / Turnstile work on every form when switched on;
    an on/off switch was added to each, and only one can be on at a time.
  - Settings screen redesigned like Fluent Forms > Global Settings: sidebar groups General Settings / Security Settings,
    one section per page, save per section. New sections: SMTP, Honeypot Field, reCAPTCHA, Turnstile
    (settings only; the front end doesn't use them yet).
  - Global Settings screen built with 6 settings: entries per page, save IP, save browser,
    default submit text, default success message, delete data on uninstall.
    Saved by a normal form POST with a page reload, like the other admin screens.
  - Added AGENTS.md / CLAUDE.md / docs so new chats know the objective and rules.
- **2026-12-02**
  - CSV export added. It follows the current filters and sort, includes all fields, and uses file URLs for uploads.
  - Trash and bulk actions added. Delete Permanently is allowed only for trashed entries. Restore → "read".
  - Phone fields: built-in format check; a field's own Regex replaces it.
  - Editor "Editor / Settings" tabs removed. Form settings now open from the Submit Button item, in a popup like field settings.
  - Entries list:
    - the status tabs were replaced by a WordPress-style filter bar (dropdown + search + Filter + Reset)
    - Department / Subject / Message / Status columns removed (now the first 3 fields only)
    - sorting added on Name, Email and Submitted
  - Every button in the plugin uses the "Add New Form" style. Equal 36px height for buttons, dropdowns and search boxes.
  - Entries list and single entry view: pagination, tabs and actions use full page reloads (owner: "pagination with page refresh, not AJAX").
- **Earlier** (form editor):
  - The palette went accordion → tabs → accordion again, at the owner's request.
  - Field settings went sidebar tabs → sidebar panel → **modal popup** with General/Validation/Advanced tabs.
  - The field label moved into the popup header. The "Field Name" setting is hidden for now.
