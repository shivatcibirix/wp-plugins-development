# WP SEO Wizard: instructions for AI agents and developers

Top-level admin menu **WP SEO Wizard** with one submenu item per screen (Dashboard, Settings, Help).
Each screen's template is `admin/views/tabs/{slug}.php`; screens are listed in `wpsw_get_screens()` (`admin/admin.php`).

## Status

- **Empty plugin** (2026-12-25, version 0.1.0): menu, placeholder (lorem ipsum) Dashboard and Settings screens,
  Help screen showing readme.txt. No settings are saved yet. The owner will provide the real content and features.

## Where things are

- **Owner's reference images and feature notes: [reference/](reference/)** (`reference/features.txt` and `reference/features.md`: read both; `reference/images/`).
  Read them before building a feature. Not part of the released plugin (leave the folder out of release ZIPs).
- **Feature list, complexity and order: [docs/roadmap.md](docs/roadmap.md).**
- File map: header of `wp-seo-wizard.php`.

## Owner's rules (apply to all of the owner's plugins)

0. **Work only inside this plugin's folder** (`wp-content/plugins/wp-seo-wizard/`). Don't change anything outside it:
   not other plugins, WordPress core, themes or uploads. If something outside seems needed, ask the owner.

1. **Procedural PHP only**, no classes. Functions start with `wpsw_`, constants with `WPSW_`, options with `wpsw_`.
2. **Developer friendly**: simple structure, a comment block at the top of every file, small files (split big code into chunks).
3. **Ready for the WordPress.org repository** (coding standards, i18n with text domain `wp-seo-wizard`),
   but distributed through a **private repository**.
4. **Security**: sanitize input, escape output, nonce + `current_user_can( wpsw_capability() )` on every action,
   `$wpdb->prepare()` for queries with values.
5. **readme.txt is visible in the admin** as the **last** menu item (Help). Keep it up to date.
6. **Assets are split**: `admin/css`, `admin/js` for the admin; `public/css`, `public/js` for the front end.
7. **Hide other plugins' notices** on the plugin's own screens (`wpsw_hide_other_notices()`).
8. Build one feature at a time; the owner decides what comes next. After a feature: update the roadmap status,
   readme.txt, this file and the version number, then stop for testing.
