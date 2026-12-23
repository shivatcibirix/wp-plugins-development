# WP Environment Manager

Keeps a WordPress site's configuration (database login, salts, API keys, `WP_DEBUG`…) out of `wp-config.php`, in a settings file only PHP reads, loaded before WordPress starts. Every server has its own settings. The plugin connects `wp-config.php` to them automatically: no hand-edited paths, no Composer library.

## Where settings are kept

Setup offers three options. The first one that works on the server is the best choice.

| Option | Location | Protection |
|---|---|---|
| **Above the web root** (recommended) | `E:/wamp/wp-private/wordpress/.env` on WAMP, `/home/<user>/wp-private/<domain>/.env` on cPanel | The web server never serves this folder. |
| **Inside the web root, PHP-protected** | `wp-content/wpem-private-<random>/<project>/.env.php` | The file starts with `<?php exit; ?>`, so a browser request shows nothing. This is the same protection `wp-config.php` relies on, and like `wp-config.php` it fails if PHP ever stops running on the server. The folder also has a random name and a deny-all `.htaccess`. |
| **Server environment variables only** | Set in the hosting panel or server configuration | No settings file at all. |

The folder above the web root is found automatically from the web server's document root. If the server blocks it, the Status tab says why and how to fix it:

- **`open_basedir`:** PHP may only use certain folders. Add the parent folder in the hosting panel's PHP settings (cPanel: MultiPHP INI Editor; Plesk: PHP Settings), or ask the host.
- **Permissions:** PHP may not create the folder. Create `wp-private` yourself with FTP or the file manager and make it writable by PHP.

To choose the folder yourself, define `WPEM_PRIVATE_DIR` above the plugin's block in `wp-config.php`, or set it as a server variable.

## The settings screen

**Settings → Environment** (Network Settings on multisite) has these tabs. Tabs that don't apply to the current setup are hidden.

| Tab | What it does |
|---|---|
| Status | Shows what is set up and what needs attention, including the Set up and Repair buttons. |
| Variables | Lists and edits the current variables, with a name filter. |
| Add variable | Adds one or more variables and suggests common WordPress constants. |
| Move from wp-config | Moves `define()` lines from `wp-config.php` into the settings file. |
| Server environment | Shows which server variables are set (never their values) and turns reading them on or off. |
| Backups | Lists the last 20 versions of the settings file and of `wp-config.php`. |
| Advanced | Shows locations and options, the `wp-config.php` block for adding by hand, and "Stop using .env". |

## Setup

1. Activate the plugin (network-activate on multisite).
2. **Status** tab: choose where to keep the settings and click **Set up**. This:
   - creates the folder and the small reader file;
   - creates the settings file with `WP_ENVIRONMENT_TYPE` (`local` for `localhost`/`*.test`, `staging` for `staging.*`/`dev.*`, otherwise `production`);
   - adds a block at the top of `wp-config.php`, after backing it up.
3. **Move from wp-config** tab: tick the lines to move and click **Move selected**. Each line becomes a comment such as `/* WPEM: DB_PASSWORD is loaded from .env */`.

After step 3 `wp-config.php` holds no secrets and can be identical on every server.

Only `define()` lines with a plain value are moved: text, numbers, `true`/`false`/`null`. These stay in `wp-config.php`:

- lines inside an `if`;
- calculated values;
- constants defined twice;
- `$table_prefix`.

### Server environment variables

The block can also read these server variables:

- `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_HOST`, `DB_CHARSET`, `DB_COLLATE`
- the eight keys and salts
- `WP_ENVIRONMENT_TYPE`, `WP_DEBUG`, `WP_DEBUG_LOG`, `WP_DEBUG_DISPLAY`, `WP_HOME`, `WP_SITEURL`
- any names listed in the server variable `WPEM_ENV_KEYS="STRIPE_SECRET,SMTP_PASSWORD"`.

Where to set them:

- **Hosting panel:** many managed hosts have an "Environment variables" screen.
- **Apache:** `SetEnv DB_PASSWORD "…"`
- **PHP-FPM pool:** `env[DB_PASSWORD] = …`
- **Nginx:** `fastcgi_param DB_PASSWORD "…";`

How they interact with other settings:

- Values in the settings file win over server variables.
- Names starting with `HTTP_` are always ignored, because under FastCGI they can come from the visitor's request.
- If `wp-config.php` defines the same name with the same value, setup replaces that line with a comment. A different value is reported and nothing is changed.

### When settings cannot be loaded

Once settings have been moved out of `wp-config.php`, a missing settings file or missing server variables stop the site with a plain **503 "Site configuration is unavailable"**. You get that instead of a database error that could show file paths.

## Using values

- Every `UPPER_CASE` key becomes a PHP constant before WordPress loads: `DB_NAME`, `WP_DEBUG`, `STRIPE_SECRET`…
- Any key, including lower-case ones, can be read with `wpem_env( 'KEY', $default )`.
- Unquoted `true`, `false`, `null` and whole numbers become typed values. Quoted values are always text.
- Names containing PASSWORD, KEY, SECRET, TOKEN or SALT are always text and are never shown in the admin.

```dotenv
# comment
WP_ENVIRONMENT_TYPE="production"
DB_PASSWORD="p@ss\"word\$1"     # double quotes: \n \t \" \\ \$ escapes, ${OTHER} expands
API_BASE='https://api.example.com/${not-expanded}'
WP_DEBUG=false
WP_POST_REVISIONS=5
```

## Editing safely

- Every save backs up the previous file. Comments and line order in the file are kept.
- Settings moved out of `wp-config.php` can be changed but not removed, because the site needs them.
- A save is refused if the file changed since the page was opened.
- To turn off all changes from the browser (for example on production), add `define( 'WPEM_READONLY', true );`. `DISALLOW_FILE_MODS` does the same.

## Backups

The last 20 versions of the settings file and of `wp-config.php` are kept in `<folder>/<project>/backups/`. They are listed on the Backups tab, but cannot be downloaded from there because they contain secrets. To restore one, copy it over the current file with FTP or the file manager.

Backups inside the web root start with `<?php exit; ?>` so they cannot be viewed in a browser. Remove that line from a `wp-config.php` backup before restoring it; keep it in a `.env.php` backup.

## Removing it

- **Deactivating or deleting the plugin changes nothing.** `wp-config.php` keeps loading the settings through the reader copy in the settings folder.
- **Advanced → Stop using .env** writes every value, including ones from server variables, back into `wp-config.php` and removes the block. Files are left in place.

## Moving a site to another server

Install the plugin there, run **Set up**, then fill in the settings, or copy the settings file across. Never commit `.env` or `.env.php` to Git. `wp-config.php` can be committed once its secrets are moved out, as long as every server uses the same storage option, because the block records which one is used.

## Requirements

- PHP 7.4+ and WordPress 6.0+.
- For automatic setup, `wp-config.php` must be writable by PHP. If it isn't, the Advanced tab shows the block to paste in by hand.
