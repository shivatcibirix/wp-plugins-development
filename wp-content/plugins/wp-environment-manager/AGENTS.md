# WP Environment Manager: notes for AI agents and developers

Moves a site's configuration (database login, keys, salts, API keys, `WP_DEBUG`…) out of `wp-config.php` into a
settings file only PHP reads, or into server environment variables. It connects `wp-config.php` to those settings
automatically, and gives administrators a tabbed settings screen to manage them.

- **Prefix:** `wpem` (classes `WPEM_*`, constants `WPEM_*`, function `wpem_env()`, transients `wpem_*`).
- **Text domain:** `wp-environment-manager`, translations in `languages/`. See [docs/features/translations.md](docs/features/translations.md).
- **Version:** 2.2.0, in the plugin header, `readme.txt` (Stable tag) and `WPEM_Dotenv::VERSION`.
- **Status:** built and tested from the command line with WordPress functions stubbed. **Not yet tested inside a real
  WordPress install.** The owner tests next.
- User documentation: [readme.txt](readme.txt). Feature details: [docs/features/](docs/features/).
  Plan: [docs/roadmap.md](docs/roadmap.md).
- [docs/notes.txt](docs/notes.txt) holds the owner's own notes. Read them, don't edit them. They explain why this plugin
  exists: 50+ sites, and a planned "Sensei CRM Connector" plugin that will read its CRM settings from here.

## Exceptions to the global guidelines

Decided by the owner; these override `document/guidelines.md` for this plugin only.

| Rule | This plugin | Decided |
|---|---|---|
| Procedural PHP only | **Classes are allowed.** All code is in static `final class WPEM_*` classes. | Owner, 2026-12-29 |
| readme as the last menu item | The plugin has a single menu item, so `readme.txt` is the last **tab** (Help). | Owner, 2026-12-29 |

Other differences from the guidelines are not decisions, just work not done yet. They are listed under "Not done yet"
in [docs/roadmap.md](docs/roadmap.md): `admin/` asset folders, splitting the admin class, `uninstall.php`. Ask the owner before starting any of them.

## File map

```
wp-environment-manager/
├── wp-environment-manager.php    Plugin header, WPEM_PLUGIN_FILE / WPEM_PLUGIN_DIR, loads includes, activation hook
├── includes/
│   ├── class-wpem-dotenv.php     WPEM_Dotenv: .env parser/writer + boot() that defines constants; wpem_env()
│   │                             Copied verbatim into the settings folder and run from wp-config.php (see rule 1)
│   ├── class-wpem-paths.php      WPEM_Paths: finds the settings folder, project name, file paths, open_basedir checks
│   ├── class-wpem-files.php      WPEM_Files: create folders, atomic writes, backups
│   ├── class-wpem-wpconfig.php   WPEM_WPConfig: builds/installs the wp-config.php block, reads its settings,
│   │                             finds define() lines, moves them out and back, validates and writes wp-config.php
│   ├── class-wpem-admin.php      WPEM_Admin: Settings → Environment page, tabs, form handlers (admin only)
│   └── class-wpem-readme.php     WPEM_Readme: readme.txt → HTML for the Help tab (admin only)
├── languages/
│   └── wp-environment-manager.pot  Translation template; regenerate after changing texts
├── readme.txt                    For users (WordPress.org format); also shown on the Help tab
├── README.md                     Short pointer to the files below
├── AGENTS.md                     This file
├── CLAUDE.md                     @AGENTS.md
└── docs/
    ├── roadmap.md                Done, not done yet, ideas
    ├── notes.txt                 Owner's notes (don't edit)
    └── features/                 One file per feature
```

`class-wpem-dotenv.php` and `class-wpem-paths.php` load on every request (they are tiny and do nothing until called).
The other four load only in the admin.

## How it works

**Every request.** The block at the top of `wp-config.php` runs before WordPress:

1. It finds the settings folder: the `WPEM_PRIVATE_DIR` constant or server variable first. Otherwise, in "outside" mode
   it walks up from `wp-config.php` (8 levels at most) looking for `wp-private/wpem-dotenv.php`. In "inside" mode it uses
   `$fallback`, relative to `wp-config.php`.
2. It loads `wpem-dotenv.php` from that folder and calls `WPEM_Dotenv::boot( $base, WPEM_PROJECT )`. That reads
   `{base}/{project}/.env.php` if it exists, else `.env`, and defines every UPPER_CASE key as a constant.
3. With `$from_env`, it defines the allowed server environment variables that are still undefined.
4. With `$required` (settings were moved out of `wp-config.php`) and nothing loaded, it answers 503 and exits.

The block keeps working when the plugin is deactivated or deleted, because the reader is a copy inside the settings folder.

**Admin.** Forms post to `admin-post.php`, actions `wpem_setup`, `wpem_save`, `wpem_add`, `wpem_migrate` and
`wpem_disconnect`. Each `handle_*()` method:

- starts with `guard()`, which checks the capability, the nonce, read-only mode and the stale reader (see rule 1);
- ends with `finish()`, which stores the messages in the transient `wpem_notice_{user_id}` and redirects back to a tab.

**No database.** There are no options and no tables. Which storage mode is used is read from the block literals in
`wp-config.php` (`$mode`, `$fallback`, `$from_env`, `$required`) by `WPEM_WPConfig::settings()`. The only stored data
are two short-lived transients: `wpem_notice_{user_id}` (messages after a form) and the site transient `wpem_activated`.

**Storage modes:**

| Mode | Settings | Reader | Backups |
|---|---|---|---|
| `outside` | `{above web root}/wp-private/{project}/.env` | `wp-private/wpem-dotenv.php` | `wp-private/{project}/backups/` |
| `inside` | `wp-content/wpem-private-{random}/{project}/.env.php` | same folder | same folder, as guarded `.php` |
| `env` | server environment variables | none | the folder above if usable, else the inside folder |

## Rules that must not be broken

1. **`class-wpem-dotenv.php` runs before WordPress.** It must never call a WordPress function, and must stay PHP 7.4
   compatible.
   - It is copied to the settings folder. `WPEM_Admin::maybe_sync_loader()` refreshes the copy on `admin_init` when
     the code differs.
   - For one request after an update, the **old** class is still in memory. So `render()` shows "reload", and `guard()`
     refuses actions until the next request. Keep those checks whenever new methods or constants are added to it.
2. **Always write `wp-config.php` through `WPEM_WPConfig::write()`.** It refuses a file that changed meanwhile, checks
   PHP syntax with `token_get_all( TOKEN_PARSE )`, backs up, then writes atomically. Never write `wp-config.php` directly.
3. **The block is generated by `build_block()`.** Changing its text marks every existing site "out of date" until
   Repair. `settings()` must keep reading older blocks: a 2.0.0 block without `$mode` means "outside".
4. **Secrets are never printed.** Names matching `WPEM_Dotenv::SECRET` (PASS, KEY, SALT, SECRET, TOKEN…) have no
   value in the HTML: the input is empty, and empty means "keep". They are never converted to bool or int.
5. **Files inside the web root are `.php` and start with `WPEM_Dotenv::PHP_GUARD` (`<?php exit; ?>`).** Use
   `WPEM_Dotenv::to_file()` when writing settings files. `WPEM_Files::backup()` does this for backups.
6. **Never read `HTTP_*` names from the environment.** Under FastCGI they come from request headers. See
   `WPEM_Dotenv::is_server_name()` and the matching check in the block.
7. **Nothing may define a constant twice.** The block loads first, so a `define()` in `wp-config.php` for a name that is
   also in the file or on the server would cause a PHP warning.
   - Setup and Repair turn such lines into markers when the values match, and refuse otherwise (`resolve_overlaps()`).
   - The editor refuses names that `wp-config.php` defines.
8. **Keys moved out of `wp-config.php` can't be removed or renamed** in the editor: the site needs them. The markers
   `/* WPEM: KEY is loaded from .env */` and `... from the server environment */` record them.
9. **Deactivating or uninstalling must not touch `wp-config.php` or the settings files.**
10. **Changes from the browser are off** when `WPEM_READONLY` or `DISALLOW_FILE_MODS` is true.
11. **Other plugins' notices are hidden on this screen** (global guideline): the notice hooks are cleared at
    `in_admin_header`, and a CSS fallback hides the rest. Give every notice of our own the class `wpem-notice`.
12. **Every text a user sees is translatable** (global guideline). Use the literal text domain
    `'wp-environment-manager'`, whole sentences with placeholders and a `/* translators: */` comment, `_n()` for counts.
    Translated text with markup goes through `WPEM_Admin::html()`. `WPEM_Dotenv` can't translate (rule 1): add any
    new reader error to `WPEM_Admin::reader_error()`. Markers, file contents and the 503 text stay English. Regenerate
    `languages/wp-environment-manager.pot` after changing texts. Details: [docs/features/translations.md](docs/features/translations.md).

## Constants and server variables

| Name | Where | Purpose |
|---|---|---|
| `WPEM_PROJECT` | Written into the block | Folder name of this site inside the settings folder |
| `WPEM_PRIVATE_DIR` | `wp-config.php` above the block, or a server variable | Use this settings folder instead of finding one |
| `WPEM_READONLY` | `wp-config.php` | Turn off changes from the admin |
| `WPEM_ENV_KEYS` | Server variable | Extra names to read from the environment, comma-separated |
| `WPEM_PLUGIN_FILE`, `WPEM_PLUGIN_DIR` | Main plugin file | Paths |

A settings file can't define `ABSPATH`, `WPINC` or any `WPEM_*` name (`WPEM_Dotenv::RESERVED`).

## Hooks used

- `admin_menu` or `network_admin_menu`: the page under Settings, or Network Settings on multisite.
- `load-{page hook}`: hides other notices on our page.
- `admin_init`: syncs the reader copy.
- `admin_post_wpem_*`: the five form handlers.
- `admin_notices` / `network_admin_notices`: the one-time activation notice.
- `plugin_action_links_*`: the "Settings" link on the Plugins screen.

## How to test

No automated tests are kept in the plugin yet. Development tests used a temporary harness that:

- ran the handlers in separate PHP processes, against a fake site tree with WordPress functions stubbed;
- used WAMP's PHP CLI;
- set `open_basedir` through `ini_set()` for the blocked-server case.

For a manual test in WordPress, use a copy of a site:

1. Status → Set up "Above the web root". Check that `wp-private/` and the block exist and that the site loads.
2. Move from wp-config → move all. Check that the site still loads and that the Status tab shows "Settings were read from".
3. Variables: change `WP_DEBUG`, rename and remove a variable, leave a secret empty (it must keep its value). Then try
   to remove a moved key (it must be refused).
4. Add variable: add an UPPER_CASE and a lower-case name. Check them in code with the constant and `wpem_env()`.
5. Rename the settings file → the site shows "Site configuration is unavailable". Rename it back.
6. Advanced → Stop using .env → `wp-config.php` has its `define()` lines again, and the site loads.
7. Repeat with "Inside the web root" and with "Server environment variables only" (`SetEnv` in Apache), and once on a
   server with `open_basedir` set.
8. Open the settings file and a backup in the browser (inside mode): the page must be empty.
