# Plugins

All plugins are in `wp-content/plugins/`. For status and features, read the plugin's own files.

## Our plugins

| Plugin | Folder | Prefix | Purpose | Status and plans |
|---|---|---|---|---|
| WP Form Wizard | `wp-form-wizard` | `wpfw` | Form builder with AJAX submit, entries and notifications | `docs/progress.md` |
| WP Media Toolkit | `wp-media-toolkit` | `wpmt` | Image sizes, watermark, WebP, SVG and icons, folders, clean-up tools | `docs/roadmap.md` |
| WP SEO Wizard | `wp-seo-wizard` | `wpsw` | SEO checklist and website score | `docs/roadmap.md` |
| WP Tweaks Wizard | `wp-tweaks-wizard` | `wptw` | Small tweaks for the admin and the site, instead of a theme's `functions.php` | `docs/roadmap.md` |
| WP Environment Manager | `wp-environment-manager` | `wpem` | Keeps configuration in a `.env` file outside the web root | `README.md` |

Add a row when a new plugin starts. Prefixes must be unique.

### Differences from the guidelines

Existing differences, listed so nobody copies them into a new plugin or "fixes" them without asking:

- **WP Environment Manager** uses classes, and has a `README.md` but no `readme.txt` or `AGENTS.md`.

## Installed for reference or testing

Made by others; never change them: `fluentform` (UI reference for WP Form Wizard), `seo-by-rank-math` (reference for
WP SEO Wizard), `wp-mail-smtp`, `fluent-smtp`, `google-site-kit`, `ai-provider-for-anthropic`.

## New Plugin Ideas

Not started. Don't build one until the owner asks.

| Idea | Notes |
|---|---|
| Sensei CRM Connector | Sends website leads to the Sensei CRM with ad tracking. Settings: client ID, client secret, token URL, API URL, optional scope; "Test Connection" button; saves the access token. For 50+ sites, some with custom forms and some with Gravity Forms. Full notes: `plugin-development.php` |
| Site Global Settings | Logo, favicon and general site information |
| Speed Improvement | |
| Security | |
| Field Manager | Custom fields for all post types, categories, users etc. Important: an editable section for archives such as custom taxonomies |
| PPC Manager | This plugin will use to manage all PPC operation, as our plugin SEO Wizard is used to manage all SEO operation. |

## Open questions

- How to use the WordPress.org plugin repository without making the plugins public?
- How to create a must-use plugin?
- How to use git repository for making the plugins public and installable?
- WP Media Toolkit: upload images to a CDN, including the watermarked and WebP versions?
- Sensei CRM Connector: encrypt the client secret? For now the owner wants it saved as plain text, because a key based on
  the `wp-config.php` salts stops working when the salts change. To be discussed.
