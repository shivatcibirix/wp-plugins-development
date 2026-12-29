# Starting a new plugin

1. Agree the name, folder and a unique prefix with the owner. Check that the name is free on WordPress.org.
2. In the root chat: add the plugin to [plugins.md](plugins.md), and add `!wp-content/plugins/{folder}` to the root
   `.gitignore` (without this line git ignores the plugin).
3. Create the folder `wp-content/plugins/{folder}/` and open a **new chat in it**. All plugin code is written there.
4. Create the skeleton only: the folders from [guidelines.md](guidelines.md), the admin menu, and a Help screen that shows
   `readme.txt` as the last menu item. Add the `AGENTS.md` below and a `CLAUDE.md` with the line `@AGENTS.md`.
5. List the features in `docs/roadmap.md`, then build them one at a time.

## Starter AGENTS.md

```markdown
# {Plugin Name}: instructions for AI agents and developers

{One or two sentences: what the plugin does and for whom.}

Global rules for all plugins: `document/guidelines.md` in the WordPress root. Read them first.

- Change files only inside `wp-content/plugins/{folder}/`.
- Prefix: functions and options `{prefix}_`, constants `{PREFIX}_`. Text domain: `{folder}`.
- Features and status: `docs/roadmap.md`. File map: header of `{folder}.php`.

## Rules and exceptions for this plugin

{Only what differs from the global rules.}

## Decisions

{Newest first: date, what was decided and why.}
```
