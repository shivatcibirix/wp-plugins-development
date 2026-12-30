# Guidelines for all plugins

The owner's rules for every plugin in this workspace. A plugin's own `AGENTS.md` may record exceptions.
`{prefix}` is the plugin's short prefix, e.g. `wpmt` (see [plugins.md](plugins.md)).

## Code

- **Procedural PHP only**, no classes or OOP. Functions and options start with `{prefix}_`, constants with `{PREFIX}_`.
- **Simple and developer friendly**, so any developer can make edits.
- **Easy for other AI agents to work on**: a comment block at the top of every file, a file map in the main plugin file,
  and an up-to-date `AGENTS.md`.
- **Small files.** Don't put a lot of code in one file; split it into parts.
- Follow the WordPress coding standards. Every text users see is translatable, with the plugin's own text domain.
- Create custom database tables when they are needed. Table names include the plugin's prefix, e.g. `{$wpdb->prefix}wpmt_items`.

## Folders

Admin and public assets are separate:

```
{plugin}/
├── {plugin}.php      Plugin header, constants, file map, loads the other files
├── uninstall.php
├── readme.txt        For users; shown in the admin
├── AGENTS.md         For AI agents and developers
├── CLAUDE.md         One line: @AGENTS.md
├── admin/
│   ├── css/
│   ├── js/
│   └── views/        Screen templates
├── public/
│   ├── css/
│   └── js/
├── includes/         Code used by both admin and front end
├── languages/
└── docs/             Roadmap and feature files
```

## Security

- Sanitize and validate all input on the server. Escape all output.
- Every action checks a nonce **and** the user's capability.
- Use `$wpdb->prepare()` for every query with values.
- Block direct access to every PHP file (`defined( 'ABSPATH' ) || exit;`).
- Plugins must also withstand AI-driven attacks: assume automated tools will try every form, AJAX action, REST route
  and upload. Treat everything they send as hostile, and never rely on something being hidden or hard to guess.

## Performance

- **Don't add server load.** No remote requests, heavy queries or cron jobs that slow normal page views.
- If a feature really needs it, **ask the owner before building it**.
- Load CSS and JS only on the screens and pages that use them.

## Admin screens

- Very easy for every user, technical or not: plain words, clear labels, few choices at a time.
- **readme.txt (or a tutorial) is visible in the admin**, as the **last** item of the plugin's menu.
- **Hide other plugins' notices** on the plugin's own screens.

## Documentation

- `readme.txt`: features, installation, FAQ and version history, in WordPress.org format.
- **Plugins with several features** also get one file per feature that describes it in detail: `docs/features/{feature}.md`.
  Small plugins don't need this.
- `docs/roadmap.md`: planned and finished features with their status.

## Distribution

- Each plugin must be ready for the WordPress.org plugin repository, but is **not published**: it is distributed through a private repository, as installable code.
- WordPress.org makes the code public, needs a manual review (usually 1 to several weeks for the first version), and reviewers usually flag the unprefixed table name. A private channel (your own GitHub repo or server, with an update checker built into the plugin) updates all sites the same way from the WP dashboard, with no review and the code stays private.

## Way of working

- Build **one feature at a time**. Don't build ahead; the owner decides what comes next.
- After a feature: update the version number, `readme.txt`, `docs/` and `AGENTS.md`, then stop so the owner can test.
- Work only inside the folder of the plugin the chat is about.
