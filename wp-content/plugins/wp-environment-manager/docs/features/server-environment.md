# Server environment variables

Settings can come from server environment variables: as the only source (`env` mode), or together with a settings
file (`$from_env` on). Code: the `$from_env` part of `WPEM_WPConfig::build_block()`, `WPEM_WPConfig::ENV_KEYS`,
`WPEM_Dotenv::server_value()`, `WPEM_Dotenv::is_server_name()`, `WPEM_Admin::tab_server()`.

## Which names are read

Only a fixed list, never every variable, because servers also set names like `PATH` and `HOME`:

```
DB_NAME DB_USER DB_PASSWORD DB_HOST DB_CHARSET DB_COLLATE
AUTH_KEY SECURE_AUTH_KEY LOGGED_IN_KEY NONCE_KEY AUTH_SALT SECURE_AUTH_SALT LOGGED_IN_SALT NONCE_SALT
WP_ENVIRONMENT_TYPE WP_DEBUG WP_DEBUG_LOG WP_DEBUG_DISPLAY WP_HOME WP_SITEURL
```

More names can be added with the server variable `WPEM_ENV_KEYS`, comma- or space-separated, for example
`WPEM_ENV_KEYS="STRIPE_SECRET,CRM_CLIENT_SECRET"`.

These are always ignored, even when listed:

- **names starting with `HTTP_`.** Under FastCGI, `getenv()` also returns the visitor's request headers as `HTTP_*`
  names, so a visitor could set them.
- **`WPEM_*`, `ABSPATH` and `WPINC`.**
- **names that are not UPPER_CASE.**

## How values are used

- **The settings file comes first.** A name already defined from the file, or earlier in `wp-config.php`, is skipped.
- **Text is converted** like an unquoted value in the settings file: `true`, `false`, `null` and whole numbers become
  typed values. Secret names (PASS, KEY, SALT…) always stay text.
- **Each value becomes a constant.** In `env` mode `wpem_env()` does not see server variables, because there is no
  settings file to load; use the constants or `getenv()`.
- **Loaded settings count for `$required`.** If at least one variable was found, the 503 check passes.

`WPEM_Dotenv::server_value()` repeats the block's rules for the admin screen. The two must stay identical.

## Setting them on the server

| Where | Example |
|---|---|
| Hosting panel | Many managed hosts have an "Environment variables" screen |
| Apache (virtual host or `.htaccess`) | `SetEnv DB_PASSWORD "secret"` |
| PHP-FPM pool | `env[DB_PASSWORD] = secret` |
| Nginx | `fastcgi_param DB_PASSWORD "secret";` |

## In the admin

- **Setup.** "Server environment variables only" is a storage choice. "Also read server environment variables" is a
  checkbox for the other two choices. The setup card shows how many names are already set.
- **Server environment tab.**
  - Turn reading on or off. This runs Repair with the new setting.
  - Turning it off is refused while some `wp-config.php` lines were moved to the server environment.
  - A table lists every name with whether it is set on this server and where the value in use comes from: settings
    file, server, `wp-config.php` or nowhere.
  - **Values are never shown**, and the page explains how to set them.
- **Overlap with wp-config.php.** If `wp-config.php` defines the same name with the same value, setup replaces that line
  with `/* WPEM: NAME is loaded from the server environment */`. A different value is refused.
- **Stop using .env** writes server values back into `wp-config.php` as `define()` lines.
