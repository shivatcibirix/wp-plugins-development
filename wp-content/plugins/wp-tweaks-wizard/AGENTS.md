# WP Tweaks Wizard: instructions for AI agents and developers

A collection of small, unrelated tweaks that improve the admin UI or do one very small task: the kind of code usually
put in a theme's `functions.php`. As a plugin it can be used on any site, with any theme.

Global rules for all plugins: `document/guidelines.md` in the WordPress root. Read them first.

- Change files only inside `wp-content/plugins/wp-tweaks-wizard/`.
- Prefix: functions and options `wptw_`, constants `WPTW_`. Text domain: `wp-tweaks-wizard`.
- Tweaks and status: `docs/roadmap.md`. File map: header of `wp-tweaks-wizard.php`.

## Status

Version 0.6.0: on/off switches, one file per tweak, ten tweaks in groups, search and filters. The full list is in `docs/roadmap.md`.
Option `wptw_tweaks` holds the slugs of the tweaks that are on.

## Rules and exceptions for this plugin

- **Settings menu, not a top-level menu**: one screen, **Settings > WP Tweaks Wizard**.
- **More screens are tabs** on that screen (horizontal or vertical), never extra menu items. **Help (readme.txt) is the
  last tab**; this replaces the global "last menu item" rule.
- **Every tweak has its own on/off switch, off by default.** A tweak that is off must not run any of its code.
- **One file per tweak**, with its name and description in the top comment. Exceptions to the global rules: a tweak's CSS and
  JavaScript are inside its PHP file, and its name and description are in English only (not translatable).
- **Only small tweaks.** If an idea needs its own screens, database tables or a lot of code, suggest a separate plugin.

Planned and dropped tasks: `docs/planned-tasks.md`.

## Adding a tweak

1. Create `includes/tweaks/{slug}.php` (slug: lowercase letters, numbers, hyphens). It starts with this comment, each value
   on **one line**, in English. The tweak and its switch then appear on the Tweaks tab by themselves:

   ```php
   <?php
   /*
    * Tweak Name: Name shown in the list
    * Group: Website
    * Description: What it does, in plain words.
    */

   defined( 'ABSPATH' ) || exit;
   ```

   Groups and their order: `wptw_get_groups()` in `includes/tweaks.php`. A missing or unknown group becomes "Other".

2. All its code goes in that file, CSS and JavaScript too. Load them only on the screens that need them, with
   `wp_add_inline_style()` and `wp_add_inline_script()` (example: `category-editor.php`).
3. The file is loaded on `init` (priority 5), only when the tweak is on, so it can add its hooks directly. Hooks that run
   before that are too late.
4. Describe it in `docs/features/{slug}.md`, `docs/roadmap.md` and `readme.txt`. Delete any option it saves in `uninstall.php`.
5. Don't rename the file later: the slug is saved in the option, so the tweak would be switched off.

## Adding a tab

Add a line to `wptw_get_tabs()` in `admin/admin.php`, before Help, and a template `admin/views/tabs/{slug}.php`.

## Not decided yet

- How are tweaks grouped into tabs? Ask the owner when there are enough tweaks to need it.

## Decisions

- 2026-12-30: `editor-full-height.php` must keep working without the plugin, because the owner copies it to other projects:
  don't use the plugin's functions or constants in it (owner).
- 2026-12-30: The list has fixed groups with tweaks sorted by name, a search box and group and on/off filters, all in the
  browser (`admin/js/admin.js`). On/Off follows the saved state, not unsaved clicks (owner approved the plan).
- 2026-12-30: No adding of tweaks in the admin: PHP code from a form is too risky. Tweaks are created by hand as files (owner).
- 2026-12-30: The owner asked for more useful tweaks; the AI agent chose eight (0.4.0). Left out on purpose: security tweaks
  (XML-RPC, hiding the WordPress version), because a Security plugin is planned, and media tweaks, which are in WP Media Toolkit.
- 2026-12-30: One file per tweak, listed from its comment; English only is fine (owner). The comments are read only when the
  list is shown or saved, not on normal page views.
- 2026-12-30: `category-editor` covers the edit form too, because formatted text would show as raw HTML code there.
  It is limited to categories, as the owner asked.
- 2026-12-30: Plugin created under the Settings menu, with tabs when more screens are needed (owner).
- 2026-12-30: Each tweak gets its own on/off switch, off by default, because sites need different tweaks (owner).
- 2026-12-30: Name, folder and prefix confirmed by the owner. The folder name was free on WordPress.org on that date.
