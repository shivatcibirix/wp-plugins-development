# The wp-config.php loader block

The short block at the top of `wp-config.php` that loads the settings before WordPress starts, plus **Stop using .env**.
Code: `WPEM_WPConfig::build_block()`, `install_block()`, `settings()`, `WPEM_Dotenv::boot()`,
`WPEM_Admin::handle_disconnect()`.

## Where it goes

Right after the opening `<?php` of `wp-config.php`, between these two lines:

```php
// BEGIN WP Environment Manager
// END WP Environment Manager
```

`wp-config.php` must start with `<?php`, with no blank line or byte-order mark before it. Otherwise setup refuses.
Because the block comes first, constants from the settings file exist everywhere in `wp-config.php`.

## What it contains

```php
if ( ! defined( 'WPEM_PROJECT' ) ) {
	define( 'WPEM_PROJECT', 'mysite' );
}
( static function () {
	$mode     = 'outside';  // outside | inside | env
	$fallback = '';         // inside: folder relative to wp-config.php
	$from_env = false;      // also read server environment variables
	$required = true;       // settings were moved out of wp-config.php
	// … find the folder, WPEM_Dotenv::boot(), read the environment, 503 if needed
} )();
```

These four literals are the plugin's only stored configuration. `WPEM_WPConfig::settings()` reads them back. A block
from version 2.0.0 has none of these lines and is read as `outside`.

## What happens on each request

1. **Find the folder.** The `WPEM_PRIVATE_DIR` constant or server variable comes first. In `outside` mode the block
   then walks up from `__DIR__`, 8 levels at most, looking for `wp-private/wpem-dotenv.php`. That's why the same block
   works on every server without a hard-coded path. In `inside` mode it uses `__DIR__ . '/' . $fallback`.
2. **Load the settings file.** It requires `wpem-dotenv.php` and calls `WPEM_Dotenv::boot( $base, WPEM_PROJECT )`. That
   reads `{project}/.env.php` if present, else `{project}/.env`, and defines each UPPER_CASE key that isn't already
   defined. Every key, lower-case ones included, can be read with `wpem_env()`.
3. **Read server variables** if `$from_env` is on (see [server-environment.md](server-environment.md)).
4. **Stop safely.** If `$required` is on and nothing was loaded, it writes to the error log, sends
   `503 Service Unavailable` (except on the command line), prints "Site configuration is unavailable." and exits with
   code 1. That replaces a fatal "undefined constant DB_USER" error, which could show paths.

The block doesn't need the plugin, so deactivating or deleting the plugin changes nothing. WP-CLI evaluates
`wp-config.php` with `__DIR__` replaced by the real path, so it gets the same values.

## Kept up to date

`WPEM_Admin::status()` compares the block in the file with `build_block()` for the same settings. Any difference shows
"its block is out of date; run Repair". **Changing `build_block()` therefore asks every site to Repair once.**

## Nothing defined twice

The block runs first. A `define()` in `wp-config.php` for a name that the settings file or the server also provides
would therefore give a PHP warning ("Constant already defined"). Setup and Repair run `resolve_overlaps()`:

- **A plain `define()` line with exactly the same value** is replaced by a marker comment, like a move
  (see [move-from-wp-config.md](move-from-wp-config.md)).
- **Anything else** (a different value, or a line that can't be moved) is listed, and nothing is changed.

The Status tab shows any remaining overlap as "Defined twice".

## Stop using .env

Advanced tab, with a confirmation box. `handle_disconnect()`:

1. Replaces every marker with a `define()` line, using the current value from the settings file or the server. If a
   value is missing, it stops and changes nothing.
2. Writes every other UPPER_CASE value from the file and the server as `define()` lines where the block was, under
   `// Restored by WP Environment Manager.`
3. Removes the block and writes `wp-config.php` through `WPEM_WPConfig::write()`, backup first.
4. Leaves the settings folder in place and says where it is, so the owner can delete it.
