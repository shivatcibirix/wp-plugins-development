# Storage and setup

Where a site's settings are kept, how that place is found, and what **Set up** and **Repair** do.
Code: `WPEM_Paths`, `WPEM_Files`, `WPEM_Admin::handle_setup()`, `WPEM_Admin::setup_card()`.

## The three storage modes

| Mode | Settings file | When to use |
|---|---|---|
| `outside` (recommended) | `{folder above the web root}/wp-private/{project}/.env` | Whenever PHP may use the folder above the web root |
| `inside` | `wp-content/wpem-private-{12 random hex}/{project}/.env.php` | The server blocks the folder above |
| `env` | No file: server environment variables | Managed hosts with their own place for secrets |

The mode is chosen once, at the first Set up. It is recorded in the `wp-config.php` block as `$mode`, not in the
database. To switch mode, use **Stop using .env** on the Advanced tab, then run Set up again.

Reading server variables can be added to `outside` and `inside` with a checkbox at setup, or later on the Server
environment tab (see [server-environment.md](server-environment.md)).

## Finding the folder above the web root

`WPEM_Paths::outside_base()`:

1. If `WPEM_PRIVATE_DIR` is set (a constant above the block, or a server variable), use it.
2. Otherwise take the web server's document root. Without one (WP-CLI), take the WordPress folder.
3. Go one folder up.
4. If that folder is itself a typical web root (`www`, `htdocs`, `public_html`, `httpdocs`, `wwwroot`), and the folder
   above it is allowed and writable, go up once more. That way a WAMP virtual host at `E:/wamp/www/site` still gets
   `E:/wamp/wp-private`.
5. Add `/wp-private`.

| Server | Result |
|---|---|
| WAMP, `E:/wamp/www/wordpress` | `E:/wamp/wp-private` |
| cPanel, `/home/user/public_html` | `/home/user/wp-private` |
| cPanel subfolder or add-on domain | `/home/user/wp-private` |

**Project name** (`WPEM_Paths::project_key()`): the `WPEM_PROJECT` constant if set, otherwise the WordPress folder's
name. If that name is generic (`public_html`, `www`, `html`…), the site's host name is used instead. Several sites can
therefore share one `wp-private` folder, each in its own subfolder.

## When the server blocks it

`WPEM_Paths::check_access( $dir )` never touches a path that `open_basedir` forbids, so it causes no PHP warnings. It
returns one of these codes:

| Code | Meaning | Fix shown to the user |
|---|---|---|
| `open_basedir` | PHP may only use the listed folders | Add the parent folder to `open_basedir` in the hosting panel, or ask the host |
| `permissions` | The folder exists but PHP can't write to it, or PHP may not create it | Create the folder by FTP or file manager and make it writable |
| `missing` | The parent folder doesn't exist | Set `WPEM_PRIVATE_DIR` |

When the check fails, the Status tab shows the reason and the fix, and the "Above the web root" choice is disabled.
`handle_setup()` refuses that choice with the same message.

## The "inside" mode

- **Folder.** `WPEM_Paths::inside_candidate()` reuses an existing `wp-content/wpem-private-*` folder, or picks a new
  random name. The name is recorded in the block as `$fallback`, relative to `wp-config.php`. If `wp-content` is not
  under the folder of `wp-config.php`, setup refuses and asks for `WPEM_PRIVATE_DIR`.
- **The settings file** is `.env.php`. Its first line is `<?php exit; ?>` (`WPEM_Dotenv::PHP_GUARD`), so a browser
  request runs it and gets nothing. `WPEM_Dotenv::read_file()` skips that line and `to_file()` adds it.
- **The reader file** only declares a class, so running it prints nothing either. Backups are guarded too
  (see [backups.md](backups.md)).
- **Status.** The Status tab shows an error if the first line is missing, or if a plain `.env` sits inside the web root.

## What Set up does

`handle_setup()`, the first time:

1. Checks that `wp-config.php` is writable, and that the chosen location can be used.
2. Creates the folder (`WPEM_Files::ensure_dir()`, permissions 0750). Every new folder gets an empty `index.php`; the
   topmost one also gets a deny-all `.htaccess`.
3. Copies `includes/class-wpem-dotenv.php` into it as `wpem-dotenv.php`.
4. Creates `{project}/` and `{project}/backups/`.
5. Creates the settings file if it is missing. The file starts with a comment header and
   `WP_ENVIRONMENT_TYPE="local|staging|production"`, guessed from the host name. That line is left out when the
   constant is already set somewhere.
6. Checks for names that would be defined twice (see [wp-config-loader.md](wp-config-loader.md#nothing-defined-twice)).
7. Adds or updates the block at the top of `wp-config.php`, through `WPEM_WPConfig::write()`, which backs up first.

**Repair** is the same action on a site that already has a block. It keeps the recorded mode and recreates anything
missing or out of date:

- the folder, the reader copy and the settings file;
- the protective first line of `.env.php`;
- the block itself.

It also fixes names defined twice where it safely can. The Status tab shows Repair whenever `WPEM_Admin::status()`
reports `needs_setup`.
