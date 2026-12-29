# Variables and Add variable

Two tabs for managing the settings file from the admin. Code: `WPEM_Admin::tab_variables()`, `tab_add()`,
`handle_save()`, `handle_add()`, `write_env()`, and the parser and writer in `WPEM_Dotenv`.

The tabs are shown for the `outside` and `inside` modes once the settings file exists and can be read. In read-only
mode the fields are read-only and there is no Save button.

## File format

One assignment per line. `WPEM_Dotenv::scan()` reads it line by line:

```dotenv
# A comment
NAME=value                 # unquoted; text after " #" is a comment
NAME="value"               # escapes \n \r \t \" \\ \$ ; ${OTHER} is replaced by OTHER's value
NAME='value'               # exactly as written; nothing is replaced
export NAME=value          # "export " is ignored
```

**Types** (`WPEM_Dotenv::typed()`):

- Unquoted `true`, `false`, `null` and whole numbers become bool, null and int. `WP_DEBUG=false` really is false.
- Quoted values are always text.
- If a name appears twice, the last one wins.

**Lines that can't be read** (no `=`, or a missing closing quote) are skipped. The Variables tab lists them with their
line number, and saving keeps them as they are.

**Constants:**

- UPPER_CASE names become PHP constants. Lower-case names are only available through `wpem_env()`; the tab labels
  them "wpem_env() only".
- `ABSPATH`, `WPINC` and `WPEM_*` names are reserved and refused.
- The file may be up to 256 KB.

## Variables tab

A table of every variable:

- **Filter.** A box at the top filters the rows by name, with no page reload.
- **Edit.** Change a value, rename a variable, or remove a row, then press **Save changes**.
- **Labels on each row:**

  | Label | Meaning |
  |---|---|
  | secret | The value is hidden |
  | from wp-config.php | Moved out of `wp-config.php`: it can't be removed or renamed |
  | wpem_env() only | Lower-case name, not a constant |
  | also set on the server | The same name exists as a server variable; the file's value wins |

- **Secrets.** Names matching `WPEM_Dotenv::SECRET` (PASS, PWD, SECRET, TOKEN, SALT, PRIVATE, CREDENTIAL, KEY) are
  never printed. The box is an empty password field with `autocomplete="new-password"`, so browsers don't fill in a
  login password. Left empty, the current value is kept. Secret values always stay text, even `12345`.

How saving works (`handle_save()`):

1. **The file must not have changed since the page opened.** An MD5 of its contents is sent with the form. Otherwise
   nothing is saved.
2. **Each row is checked:** name format, duplicates, reserved names. A name that `wp-config.php` defines can't be added
   by renaming.
3. **Unchanged rows keep their exact line**, so quoting, comments and `${…}` references stay untouched. Changed values
   are rewritten in place, removed rows are dropped, and comments and blank lines stay. This is
   `WPEM_Dotenv::update_contents()`.
4. **Changed values are read back.** Each must come back identical, or nothing is saved.
5. **The old file is backed up, then the new one is written atomically.** Inside the web root the guard line is kept.

## Add variable tab

One or more rows of name and value, with an **Add another row** button, at most 50 rows.

- **Suggestions.** The name field suggests common WordPress constants (`WP_DEBUG_LOG`, `WP_MEMORY_LIMIT`,
  `DISALLOW_FILE_EDIT`…) that are not set yet.
- **Refused:** a name that already exists (it is edited on the Variables tab), and a name that `wp-config.php` defines
  (it is moved on the Move from wp-config tab).
- **Saving** goes through the same `write_env()` as the Variables tab. New variables are added at the end of the file.

## Reading values in code

```php
// UPPER_CASE names are constants, defined before WordPress loads:
$secret = defined( 'STRIPE_SECRET' ) ? STRIPE_SECRET : '';

// Any name, with a default:
$url = wpem_env( 'crm_api_url', 'https://example.com' );
```
