# The settings screen

One page, **Settings → Environment** (on multisite **Network Admin → Settings → Environment**), with tabs instead of
several menu items. Code: `WPEM_Admin::render()`, `tabs()`, `status()`, the `tab_*()` methods.

## Tabs

`WPEM_Admin::tabs()` shows only the tabs that apply. The current tab is `?tab=…` in the URL.

| Tab | Shown when | Contents | Details |
|---|---|---|---|
| Status | always | Health table; **Set up** (first time) or **Repair** (when something needs it). A red dot on the tab means attention needed. | [storage-and-setup.md](storage-and-setup.md) |
| Variables | settings file readable | Edit, rename and remove variables; filter by name; count on the tab | [variables.md](variables.md) |
| Add variable | settings file readable | Add one or more variables, with suggestions | [variables.md](variables.md) |
| Move from wp-config | settings file readable | Move `define()` lines into the file | [move-from-wp-config.md](move-from-wp-config.md) |
| Server environment | set up | Which server variables are set; turn reading on or off | [server-environment.md](server-environment.md) |
| Backups | set up | List of backups, how to restore | [backups.md](backups.md) |
| Advanced | always | Locations; options (`WPEM_PRIVATE_DIR`, `WPEM_READONLY`, `WPEM_ENV_KEYS`); the block to paste by hand; **Stop using .env** | [wp-config-loader.md](wp-config-loader.md) |
| Help | always, last | `readme.txt` | [below](#help-tab) |

## Status table

`WPEM_Admin::status()` gathers everything the tabs need: the mode and settings from the block, paths, whether the
settings file is readable and protected, the reader copy, the block state, overlaps and server variables.

| Row | Shows |
|---|---|
| Environment | The value of `wp_get_environment_type()` |
| Storage | Not set up yet; or one of the three modes |
| Folder above the web root | Only before setup: usable, or the reason and the fix |
| Private folder | Exists or missing |
| Settings file | Number of variables and unreadable lines; or the error |
| Reader | ok, out of date, or missing |
| wp-config.php | Loads the settings / block out of date / not connected / not writable |
| Moved to the file, From the server | Names whose `define()` lines became markers |
| Server variables | How many of the names are set on this server |
| Defined twice | Names set both in `wp-config.php` and in the file or on the server |
| This page load | Whether `wp-config.php` actually read the settings on this request |

Each row has a green, orange, red or grey icon. When anything is wrong (`needs_setup`), Repair is offered.

## Messages

- **After a form.** Each handler stores its messages in the transient `wpem_notice_{user_id}` and redirects back to a
  tab. `render()` shows them once. Errors list every problem in plain words, with the fix where there is one.
- **Plugin updates.** After an update the old reader class can still be in memory for one request. The page then only
  says "reload this page", and forms refuse once with "please do it again". See rule 1 in [AGENTS.md](../../AGENTS.md).

## Help tab

The global guidelines want `readme.txt` visible in the admin as the last item. This plugin has a single menu item, so
the readme is the last tab. `WPEM_Admin::tab_help()` reads `readme.txt` from the plugin folder. `WPEM_Readme` turns it into HTML:

- a summary line;
- version, requirements and license, from the header;
- a contents list linking to each `== section ==`;
- the sections themselves, with `= subsections =`, `*` and `1.` lists, `code`, **bold** and `https` links.

All text is escaped before these tags are added, and the result also goes through `wp_kses_post()`. Edit `readme.txt`
and the tab follows; nothing else needs updating.

## Other plugins' notices are hidden

This follows the global guidelines, and only applies on this page:

- `on_load_page()` runs on `load-{page hook}` and clears the hooks `admin_notices`, `all_admin_notices`,
  `network_admin_notices` and `user_admin_notices` at `in_admin_header`, priority `PHP_INT_MAX`. That is just before
  WordPress prints them, so late-registered notices are removed too.
- A CSS rule hides `.notice`, `div.updated`, `div.error` and `.update-nag` elements that lack the class `wpem-notice`.
  This covers notices printed some other way or moved in by WordPress's JavaScript.
- **Every notice of our own must carry the class `wpem-notice`.** Notices on other admin pages are not affected.

## Translations

Every text on the screen is translatable (text domain `wp-environment-manager`). See [translations.md](translations.md).

## Look and feel

- Standard WordPress admin markup: `nav-tab-wrapper`, `widefat` tables, `card`, `submit_button()`.
- CSS and JS are printed inline and only on this page; they are not yet in `admin/` files (see the roadmap).
- Every form uses `form_open()`, which adds the action and a nonce.
- Labels and help text use plain words. Technical names are shown in `<code>` where the user needs to type them.
