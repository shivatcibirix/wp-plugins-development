=== WP Form Wizard ===
Tags: forms, contact form, form builder, ajax form, entries
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create unlimited forms with a drag-and-drop editor, AJAX submission and server-side validation, and manage the entries in the admin.

== Description ==

WP Form Wizard lets you build as many forms as you need and manage everything that is submitted.

= Forms =

* Drag-and-drop form editor with 1 to 4 column layouts.
* General fields: Text, Email, Textarea, Number, URL, Phone, Password, Dropdown, Radio, Checkbox, File Upload and Custom HTML.
* Advanced fields: Hidden Field, Section Break, Shortcode, Terms & Conditions, GDPR Agreement, Action Hook, Ratings, Net Promoter Score, Range Slider and Color Picker.
* Every field has its own label, placeholder, help text and validation rules (required, length, regex, custom message).
* Conditional logic: show a field only when other answers match (for example "Company name" only when "Are you a company?" is Yes). Hidden fields are not checked or saved.
* Forms are sent by AJAX, without reloading the page. All validation happens on the server.
* After submitting (Form Settings > Confirmation Settings): show a formatted message on the same page and hide or reset the form, or send the visitor to one of your pages or any URL, optionally with their answers in the address (for example `?name={field:full_name}`).
* Add a form to any page with the "WP Form Wizard" block (pick the form from a list, with a live preview), or with a shortcode: `[wp_form_wizard id="1"]`.
* Custom CSS and JavaScript per form (Form Settings > Custom CSS/JS), for example to restyle one form or to run code after a submission.

= Email notifications =

* Any number of email notifications per form: to you, your team, or the visitor (an automatic reply).
* A new form already emails the site admin about every entry ("Admin Notification"). Change, switch off or delete it in Form Settings > Email Notifications.
* Subject and message with tags that are replaced by the submission, such as `{all_fields}` or `{field:email}`.
* Write the message in the visual editor: bold, lists, alignment and links.
* Reply-To, CC and BCC.
* Sent through your SMTP server when SMTP is switched on in Global Settings.

= Entries =

* List, search, sort and filter the submissions of every form.
* Read / unread status, favourites, Trash with restore, and bulk actions.
* Export the entries to a CSV file.

= Integrations =

* Form Wizard > Integrations lists the services your entries can be sent to, each with an on/off switch. The first one is Webhook (send entries to any URL, such as Zapier, Make or n8n).
* Webhook > Settings: add as many webhooks as you need. Each webhook receives every new entry of every form, with all its fields and the form's ID and title. Set its URL, method (POST, GET, PUT, PATCH, DELETE), format (JSON or form data), authentication (Bearer token, API key header, Basic auth, or OAuth 2.0 with a client ID and client secret; secrets are stored encrypted) and extra headers.
* OAuth 2.0 webhooks get an access token from the service's token URL and renew it automatically. "Test Connection" checks the client ID and secret right away.
* Sending entries is not available yet: it comes in a later version, followed by CRMs.

= Global settings =

* SMTP settings for the plugin's emails, with a "Send Test Email" button that shows the mail server's error when sending fails.
* Default validation messages for all forms.
* Spam protection: a hidden honeypot field (on by default), plus Google reCAPTCHA and Cloudflare Turnstile settings.

= Security =

* Passwords and secret keys (SMTP password, reCAPTCHA and Turnstile Secret Keys) are stored encrypted. See the FAQ below.
* Uploaded files are stored with random names in a folder where PHP files cannot run.

== Installation ==

1. Upload the `wp-form-wizard` folder to `/wp-content/plugins/`, or install the plugin zip from Plugins > Add New > Upload Plugin.
2. Activate the plugin from the Plugins screen.
3. Go to Form Wizard > All Forms and click "Add New Form".
4. Build your form, save it, and copy its shortcode into a page.

== Frequently Asked Questions ==

= Can the confirmation message show the visitor's answers? =

Yes. In Form Settings > Confirmation Settings, click a tag under "Message to show", for example `{field:full_name}` or `{all_fields}` (all answers as a table). The tags are replaced when the form is sent. Links to the entry in the admin and the admin email address are never shown to visitors.

= How do I run my own JavaScript after a submission? =

In Form Settings > Custom CSS/JS, add code to "Custom JavaScript". It runs when the form is ready, with `form` (the form element) and `formId`. For example:

`form.addEventListener('wpfw:success', function (event) { console.log(event.detail.entry_id); });`

Use `wpfw:error` for a submission that failed. Only administrators (users who may add unfiltered HTML) can change this code.

= How do I show a form on a page? =

In the block editor, add the "WP Form Wizard" block (search for "form") and choose the form from the list. The form is shown as a preview in the editor.

Or copy the form's shortcode from Form Wizard > All Forms, for example `[wp_form_wizard id="1"]`, and paste it into a page or post (also works in the Classic editor and in widgets).

Only published forms are listed and shown to visitors. A draft form must be published first.

= Are the SMTP password and the secret keys stored safely? =

Yes. The SMTP password and the reCAPTCHA / Turnstile Secret Keys are encrypted (AES-256) before they are saved in the WordPress database. Someone who gets a copy of the database, for example from a backup, sees only scrambled text.

The encryption key is not stored in the database. It is made from the security keys in your `wp-config.php` file (`LOGGED_IN_KEY` and `LOGGED_IN_SALT`), or from your own key (see the next question).

Saved passwords and secret keys are never shown again on the settings screens. Leave the box empty to keep the saved value.

The SMTP username is not a secret and is stored as normal text.

= I moved my site and now the SMTP password or a secret key is "no longer readable". Why? =

The saved secrets can only be decrypted with the same key they were encrypted with. If the security keys in `wp-config.php` change, the old secrets can no longer be read. That happens, for example, when a site moves to a new server with a new `wp-config.php`, or when the keys are renewed after a security clean-up.

The settings screen then shows a warning under the field. Enter the password or secret key again and save.

= How can I keep the secrets working when I move the site? =

Add your own encryption key to `wp-config.php`, above the line `/* That's all, stop editing! */`:

`define( 'WPFW_ENCRYPTION_KEY', 'put-a-long-random-text-here' );`

* Use at least 32 random characters and keep them secret, like a password.
* After adding the line, enter the passwords and secret keys again in Form Wizard > Global Settings and save.
* Copy the same line to the new `wp-config.php` when you move the site. The saved secrets then keep working.
* If you change or remove the line later, enter the passwords and secret keys again.

The settings screens show which key a site uses under "How passwords and secret keys are stored".

= What if my server cannot encrypt? =

Encryption needs the PHP OpenSSL extension, which almost every host has. Without it, passwords and secret keys are saved as plain text, and the settings screen shows a warning. Ask your hosting provider to enable OpenSSL, then save the settings again.

= How does the honeypot spam protection work? =

Every form gets an extra field that visitors cannot see. Spam bots usually fill in every field, so a submission with this field filled in is rejected and not saved. You can switch it off in Form Wizard > Global Settings > Honeypot Field.

= Are passwords from a Password field saved? =

No. The password is checked (required, length, pattern) and then replaced by `********` before the entry is saved. It is never shown in the admin, sent in emails or exported. A developer who needs the real value (for example to create a user account) can read it with the `wpfw_sanitized_data` filter.

= Can visitors change a Hidden Field? =

Yes. A hidden field is not shown, but anyone can change its value in the browser before sending the form. Use it for tracking values (such as a campaign name), never for prices or anything that must be trusted.

= How do I use the Action Hook field? =

Give the field a hook name, for example `my_form_notice`. Where the field sits on the form, the plugin runs `do_action( 'my_form_notice', $form_id, $field )`. A developer can print anything there with `add_action( 'my_form_notice', 'my_function', 10, 2 );`.

= Where are the reCAPTCHA and Turnstile fields? =

They are not fields: captcha is set up once in Form Wizard > Global Settings > Security Settings and applies to every form. Note: the settings can be saved already, but the check on the website is not built yet.

= Can I change how a form looks in my theme? =

Yes. Copy `public/templates/form.php` from the plugin to `your-theme/wp-form-wizard/form.php` and change the copy.

= Is my data deleted when I uninstall the plugin? =

No. Forms, entries, settings and uploaded files are kept when the plugin is deleted.

== Changelog ==

= 1.0.1 =
* Internal: styles and scripts moved from assets/ to admin/ and public/, like the owner's other plugins. Nothing changes for users.

= 1.0.0 =
* First version.
