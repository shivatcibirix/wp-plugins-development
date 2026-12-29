# WordPress plugin workspace: global instructions

One WordPress install used to develop several of the owner's plugins. This root folder holds only the **global notes and
guidelines** shared by all of them. For AI agents and developers.

## Do not code in any plugin from here

- **A chat opened in this root folder is for global notes only.** Change only `AGENTS.md`, `CLAUDE.md`, `document/` and,
  when needed for these files, `.gitignore`. Reading plugins is fine; never create, edit or delete their files.
- If the owner asks for a plugin change here, say that it belongs in a chat opened in that plugin's folder.
- **A chat opened in a plugin's folder** (`wp-content/plugins/{plugin}/`) works on that plugin only. That plugin's
  `AGENTS.md` applies there, together with the global guidelines.
- Never change WordPress core, themes, uploads or third-party plugins from any chat.

## Global files

| File | What it holds |
|---|---|
| [document/guidelines.md](document/guidelines.md) | Rules for **every** plugin. Read before writing plugin code. |
| [document/plugins.md](document/plugins.md) | Our plugins with their prefixes, reference plugins, ideas, open questions |
| [document/new-plugin.md](document/new-plugin.md) | Steps to start a new plugin, with a starter `AGENTS.md` |

The other files in `document/` (`*.php`, `*.txt`) are the owner's own notes: read them, but don't edit them unless asked.
They are plain text despite the `.php` extension. If they differ from the `.md` files, ask the owner which is right.

## Which rule wins

1. What the owner says in the current chat.
2. The plugin's own `AGENTS.md` (it records decisions and exceptions for that plugin).
3. `document/guidelines.md`.

## Keeping these notes useful

- A rule for all plugins goes in `document/guidelines.md`. A decision about one plugin goes in that plugin's `AGENTS.md` or `docs/`.
- Status, versions and feature lists stay in each plugin's own files; don't copy them here.
- Never write passwords, API keys or other secrets in these files: they are committed to git.
