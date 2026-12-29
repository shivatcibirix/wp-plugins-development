# Translations

Since 2.2.0, every text on the plugin's screens can be translated.

| | |
|---|---|
| Text domain | `wp-environment-manager` (header `Text Domain`) |
| Folder | `languages/` (header `Domain Path: /languages`) |
| Template | `languages/wp-environment-manager.pot` |
| Loaded | `load_plugin_textdomain()` on `init`, in the admin only (all texts are on admin screens) |

## Adding a language

1. Open the `.pot` file in Poedit (or use Loco Translate on the site) and save the translation as
   `wp-environment-manager-{locale}.po` / `.mo`, for example `wp-environment-manager-de_DE.mo`.
2. Put both files in `languages/` to ship them with the plugin. A site can also keep its own copy in
   `wp-content/languages/plugins/`, which WordPress loads first.

## What is translated, and what is not

| Text | Translated | Why |
|---|---|---|
| Menu, tabs, tables, buttons, help texts, messages after a form | Yes | |
| Error messages from `WPEM_Paths`, `WPEM_Files`, `WPEM_WPConfig` | Yes | They run after WordPress has loaded |
| Error messages from `WPEM_Dotenv` ("file not found", "missing closing quote"…) | Yes, on screen | The class runs before WordPress, so it keeps English texts; `WPEM_Admin::reader_error()` translates them. A new reader error must be added there too. |
| Plugin name and description on the Plugins screen | Yes | WordPress reads them from the header with the text domain |
| `readme.txt` on the Help tab | No | Shown as written. Only the labels around it (Version, Contents…) are translated. |
| The 503 page "Site configuration is unavailable." | No | Printed by the `wp-config.php` block, before WordPress and its translations load |
| Markers in `wp-config.php` (`/* WPEM: KEY is loaded from .env */`) | No | Read back by code (`WPEM_WPConfig::MARKER_REGEX`) |
| Comments written into the settings file, the block in `wp-config.php`, `error_log()` lines | No | Files and logs for developers and servers |

## Rules for new code

- Wrap every text a user sees in `__()`, `esc_html__()`, `esc_attr__()` or `_n()` with the literal text domain
  `'wp-environment-manager'` (never a constant or variable: the `.pot` tools read the code, they don't run it).
- Use whole sentences with placeholders (`sprintf( __( 'Created %s', ... ), $path )`), never sentences glued from
  pieces. Put a `/* translators: */` comment on the line before every text with a placeholder. When one line holds two
  texts, give the one with the placeholder its own line, or the comment goes to the wrong text.
- Use `_n()` for counts, and `number_format_i18n()` for numbers shown on screen.
- A translated text may contain the tags `<a href>`, `<code>`, `<strong>` and `<br>`. Print it through
  `WPEM_Admin::html()`, which removes any other tag, so a translation cannot add a script. Values put into the text
  (paths, names, URLs) must be escaped first.
- Messages for `finish()` are plain text: they are printed with `esc_html()`.

## Updating the template

After changing texts, regenerate the template from the plugin folder:

```
wp i18n make-pot . languages/wp-environment-manager.pot --exclude=docs
```

The 2.2.0 template (236 texts plus the plugin name and description) was made with an equivalent script, because
WP-CLI is not installed on the development machine.
