# Roadmap

Status of every feature. The owner decides what comes next; build one item at a time.

## Done

| Feature | Version | Details |
|---|---|---|
| Edit a hand-configured `.env` file | 1.0.0 | Replaced by 2.0.0 |
| Settings folder found automatically, one-click Set up and Repair | 2.0.0 | [storage-and-setup.md](features/storage-and-setup.md) |
| Loader block in `wp-config.php`, 503 when settings are missing | 2.0.0 | [wp-config-loader.md](features/wp-config-loader.md) |
| Storage choices: above the web root, inside it (PHP-protected), server environment | 2.0.0 | [storage-and-setup.md](features/storage-and-setup.md) |
| Clear message when `open_basedir` or permissions block the folder above the web root | 2.0.0 | [storage-and-setup.md](features/storage-and-setup.md) |
| Move `define()` lines out of `wp-config.php` | 2.0.0 | [move-from-wp-config.md](features/move-from-wp-config.md) |
| Variables and Add variable tabs | 2.0.0 | [variables.md](features/variables.md) |
| Server environment variables | 2.0.0 | [server-environment.md](features/server-environment.md) |
| Backups, and "Stop using .env" | 2.0.0 | [backups.md](features/backups.md), [wp-config-loader.md](features/wp-config-loader.md) |
| Tabbed settings screen, other plugins' notices hidden | 2.0.0 | [admin-screen.md](features/admin-screen.md) |
| Help tab showing readme.txt | 2.1.0 | [admin-screen.md](features/admin-screen.md#help-tab) |
| Translatable texts, `languages/` with a `.pot` template | 2.2.0 | [translations.md](features/translations.md) |

## Next: test

- [ ] Owner tests 2.2.0 in a real WordPress install (checklist in [AGENTS.md](../AGENTS.md#how-to-test)).
- [ ] Set "Tested up to" in `readme.txt` to the WordPress version used for that test.

## Not done yet

These items differ from `document/guidelines.md`. Ask the owner before starting any of them.

| Item | Note |
|---|---|
| `admin/css`, `admin/js`, `admin/views` | CSS and JS are printed inline by `WPEM_Admin`. They only load on this plugin's screen. |
| Smaller admin file | `class-wpem-admin.php` is about 1,680 lines; split one view per tab. |
| `uninstall.php` | Deliberately absent, because uninstalling must not touch `wp-config.php` or the settings. It could delete the two transients only. |
| Automated tests | Only manual and temporary command-line tests so far. |

## Ideas (not planned)

- **Encrypt secret values before saving**, from the owner's notes (`docs/notes.txt`, `CRM_CLIENT_SECRET`). The key would
  have to live somewhere other than the settings file.
- **Help for other plugins.** The planned Sensei CRM Connector reads `CRM_CLIENT_ID`, `CRM_CLIENT_SECRET`,
  `CRM_TOKEN_URL` and `CRM_API_URL` with `wpem_env()` or as constants. It might register its names so they show up
  as suggestions on the Add variable tab.
- **Restore a backup from the Backups tab.** Today a backup is restored by hand.
