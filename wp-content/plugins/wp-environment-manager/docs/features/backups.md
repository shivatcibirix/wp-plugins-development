# Backups and safe writing

Every change to the settings file or to `wp-config.php` is backed up first and written in one step. Code:
`WPEM_Files::backup()`, `list_backups()`, `atomic_write()`, `WPEM_WPConfig::write()`, `WPEM_Admin::tab_backups()`.

## Where backups go

`WPEM_Paths::backup_dir()` returns `{settings folder}/{project}/backups/`.

In `env` mode there is no settings folder. Backups then go to the folder above the web root if PHP can use it, else to
the `wp-content/wpem-private-*` folder.

| Kind | Name outside the web root | Name inside the web root |
|---|---|---|
| Settings file | `env-YYYYmmdd-HHMMSS-xxxxxx.bak` | `env-YYYYmmdd-HHMMSS-xxxxxx.php` |
| wp-config.php | `wp-config-YYYYmmdd-HHMMSS-xxxxxx.php` | the same |

Inside the web root every backup is a `.php` file whose first line is `<?php exit; ?>`, so a browser request returns
nothing. A plain copy there could otherwise be downloaded. A backup of `wp-config.php` without that line would even run
WordPress's own setup from a strange location.

The newest 20 of each kind are kept (`WPEM_Files::KEEP_BACKUPS`); older ones are deleted. Times in file names are UTC;
the Backups tab shows them in the site's time zone.

## Backups tab

- Lists both kinds, newest first, with file name, date and size.
- Backups can't be downloaded or viewed there, because they contain secrets.
- To restore one, copy it over the current file with FTP or the hosting file manager. Inside the web root, remove the
  `<?php exit; ?>` line from a `wp-config.php` backup first; keep it in a `.env.php` backup.

## How files are written

`WPEM_Files::atomic_write()`:

1. **Refuses symbolic links**, and files PHP can't write.
2. **Writes a temporary file** (`.wpem-{random}.tmp.php`) in the same folder and checks that every byte was written.
3. **Renames it over the target.** Windows can refuse to replace a file another process has open; in that case the
   target is written in place, with a lock.
4. **Clears PHP's file caches**, including OPcache, so the next request reads the new version.

New files get permissions 0640 and folders 0750. Existing files keep their permissions.

`WPEM_WPConfig::write()` adds three checks for `wp-config.php`:

- **It refuses if the file changed** since it was read.
- **It refuses if the new code has a PHP syntax error.** The check is `token_get_all( TOKEN_PARSE )`.
- **It always makes a backup first.** If the backup fails, nothing is written.

## Read-only mode

With `define( 'WPEM_READONLY', true );` or `DISALLOW_FILE_MODS`, every form handler refuses and the screen hides the
buttons, so only the server can change the files. Recommended for live sites.
