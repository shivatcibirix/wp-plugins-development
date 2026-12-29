# WP Environment Manager

Keeps a WordPress site's database password, keys and other settings out of `wp-config.php`. They go in a settings file
only PHP can read, or in server environment variables, loaded before WordPress starts. Each server keeps its own
settings, and `wp-config.php` is connected to them automatically.

| Read | For |
|---|---|
| [readme.txt](readme.txt) | Users: features, installation, FAQ, changelog |
| [AGENTS.md](AGENTS.md) | Developers and AI agents: file map, how it works, rules that must not be broken, testing |
| [docs/roadmap.md](docs/roadmap.md) | What is done, not done yet, and ideas |
| [docs/features/](docs/features/) | One file per feature, in detail |
