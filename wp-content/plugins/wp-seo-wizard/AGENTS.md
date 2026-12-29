# WP SEO Wizard: instructions for AI agents and developers

Top-level admin menu **WP SEO Wizard** with one submenu item per screen (Dashboard, SEO Checklist, Settings, Help).
Each screen's template is `admin/views/tabs/{slug}.php`; screens are listed in `wpsw_get_screens()` (`admin/admin.php`).

## Status

- **Empty plugin** (2026-12-25, version 0.1.0): menu, placeholder (lorem ipsum) Dashboard and Settings screens,
  Help screen showing readme.txt. No settings are saved yet. The owner will provide the real content and features.
- **SEO Checklist** (2026-12-29, version 0.2.0; roadmap #1). The owner called it "highly important" and will extend it.
  Screen `checklist` with sections (`?section=`): **site** (Whole Website), **page** (Individual Page),
  **meta** (Meta Data Checker), **headers** (HTTP Header Checker). Owner's rule: checks are split into
  **categories**, never one long list. Decisions:
  - Checks run **only when an administrator clicks a button** (owner: no server overhead). Whole Website results are
    saved in the option `wpsw_site_checks` (`time`, `groups`); page/meta/header results are not saved.
  - Checkers are GET forms with nonce `wpsw_check` (`_wpsw_nonce`), so the "SEO Check" row link in Posts/Pages works.
  - Addresses on this site are fetched with `wp_remote_get()`, any other with `wp_safe_remote_get()` (no private IPs).
    Redirects are followed one hop at a time (`includes/http.php`) so each hop can be shown.
  - HTML is read with PHP's DOM extension (`includes/html-parser.php`).
  - Score: pass = 1, warning = 0.5, fail = 0, info not counted.
  - To-do list (tasks the plugin cannot detect) is ticked by the user; option `wpsw_manual_checks` (array of ids).
  - Meta description and Open Graph will fail on most sites until the plugin can write them (later feature).
- **Dashboard website score** (2026-12-29, version 0.3.0; roadmap #2): card at the top of the Dashboard
  (`admin/views/parts/dashboard-score.php`) built from the saved Whole Website results: score circle
  (`score-summary.php`, shared with the checklist), a bar per category, the 3 most urgent problems
  (`wpsw_top_problems()`: fails first, then warnings). Its button posts `wpsw_return=dashboard` so
  `wpsw_handle_run_site_checks()` comes back to the Dashboard. Score colours: `wpsw_score_grade()` (80+ good, 50+ fair).

## Adding a check or category (SEO Checklist)

Checks are data: add an array to the list in the right file, plus a callback in the same file.
Format and engine: header of `includes/checklist.php`.

| Section | Categories + checks | Filters |
|---|---|---|
| Whole Website | `includes/checks-site.php` | `wpsw_site_check_categories`, `wpsw_site_checks` |
| Whole Website to-do list | `includes/checks-manual.php` | `wpsw_manual_check_categories`, `wpsw_manual_checks` |
| Individual Page | `includes/checks-page.php` | `wpsw_page_check_categories`, `wpsw_page_checks` |
| HTTP Header Checker | `includes/checks-headers.php` | `wpsw_header_check_categories`, `wpsw_header_checks` |

Other hooks: `wpsw_checklist_sections` (add a section; render it with `wpsw_render_checklist_section_{slug}`),
`wpsw_screens`, `wpsw_messages`, `wpsw_capability`.
A callback returns `wpsw_result( 'pass'|'warning'|'fail'|'info', $message )`, or `null` when the check does not apply.
The Whole Website "Homepage" category reuses the Individual Page callbacks (context with `'post' => null`).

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
9. **No extra server load**: don't add code that slows normal page views (remote requests, heavy queries, cron).
   If it is really needed, ask the owner first. Database tables are fine when needed.
10. **Easy for non-technical users** (Rank Math-like layout, plain words, a "How to fix" for every problem),
    and code that other AI agents can work on easily (data-driven lists, comments, small files).
