# Move settings out of wp-config.php

The **Move from wp-config** tab moves `define()` lines from `wp-config.php` into the settings file, so `wp-config.php`
holds no secrets. Code: `WPEM_WPConfig::scan_defines()`, `apply_migration()`, `WPEM_Admin::handle_migrate()`,
`WPEM_Admin::tab_migrate()`.

The tab is shown for the `outside` and `inside` modes once the settings file exists.

## Which lines can move

`scan_defines()` reads `wp-config.php` with PHP's tokenizer, so `define()` calls inside comments are ignored. A line is
**movable** only when all of these are true:

- **It is a statement of its own:** `define( 'NAME', value );`, preceded by `;`, `{`, `}` or `<?php`.
- **The value is plain:** a quoted string, a whole number (possibly negative), `true`, `false` or `null`. A string
  in double quotes may not contain `$` or `\`.
- **The name is UPPER_CASE and not reserved** (`ABSPATH`, `WPINC`, `WPEM_*`).
- **The name is defined only once** in the file.

Everything else stays, and the tab lists it with the reason:

| Reason shown | Example |
|---|---|
| inside a condition | `if ( ! defined( 'WP_CACHE' ) ) define( 'WP_CACHE', true );` |
| value is calculated, not a plain value | `define( 'WP_HOME', 'https://' . $_SERVER['HTTP_HOST'] );` |
| defined more than once | the same constant in an `if` and an `else` |
| name is reserved or not UPPER_CASE | `define( 'ABSPATH', … )` |

`$table_prefix` is a variable, not a constant, and always stays.

## What moving does

For the ticked lines, `handle_migrate()`:

1. **Adds each value to the settings file**, unless the name is already there. The block loads the file first, so a
   value already in the file is the one in use, and only the `wp-config.php` line is removed.
2. **Checks the result** by reading the new file back. Every moved value must come back identical: same type, same
   characters. Otherwise nothing is saved.
3. **Backs up the settings file and writes it.**
4. **Replaces each `define()` statement in `wp-config.php` with a marker comment:**
   `/* WPEM: DB_PASSWORD is loaded from .env */`. A block comment is used, so other code on the same line stays valid.
5. **Rewrites the block with `$required = true`.** From then on a missing settings file gives the 503 page.
6. **Writes `wp-config.php`** through `WPEM_WPConfig::write()`: syntax check, backup, atomic write.

String values are written double-quoted and escaped (`\"`, `\\`, `\$`, `\n`…), so passwords and salts with quotes,
`$`, `#` or backslashes come back exactly.

## Afterwards

- The markers record which names the site depends on. The Variables tab won't let those be removed or renamed; their
  values can still be changed.
- **Stop using .env** turns every marker back into a `define()` line with the current value
  (see [wp-config-loader.md](wp-config-loader.md#stop-using-env)).
