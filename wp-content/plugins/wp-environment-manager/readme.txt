=== WP Environment Manager ===
Tags: env, dotenv, wp-config, environment, security
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 2.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Keeps database passwords, keys and other settings out of wp-config.php, in a .env file only PHP can read. Each server has its own settings.

== Description ==

WordPress keeps its secrets (database password, security keys, API keys) in `wp-config.php`, inside the website folder. WP Environment Manager moves them into a separate settings file, loaded before WordPress starts, and connects `wp-config.php` to it automatically. You never type a server path by hand, and you don't need Composer or any extra library.

Each server (your computer, staging, the live site) keeps its own settings. `wp-config.php` can then be the same everywhere and is safe to keep in Git.

= Where the settings are kept =

You choose one of three places when you set it up:

* **Above the web root (recommended).** For example `/home/username/wp-private/example.com/.env` on cPanel, or `E:/wamp/wp-private/mysite/.env` on WAMP. The web server never sends this folder to a browser. The plugin finds the folder by itself.
* **Inside the web root, PHP-protected.** For servers that don't let PHP use the folder above. The file is `wp-content/wpem-private-(random)/…/.env.php` and starts with `<?php exit; ?>`, so a browser request shows nothing. This is the same protection `wp-config.php` has.
* **Server environment variables only.** No settings file at all. The values are set in your hosting panel or server configuration.

If the server blocks the folder above the web root, the plugin tells you why and how to fix it.

= Features =

* **One-click setup and Repair.** Creates the folder, the settings file and a short block at the top of `wp-config.php`, after backing it up.
* **Move settings out of wp-config.php.** Tick the `define()` lines to move. Each one is replaced by a comment, and the value goes into the settings file.
* **Edit variables in the admin.** Change, rename, remove and add variables. Passwords and keys are never shown on screen.
* **Typed values.** `true`, `false` and whole numbers work as real values, so `WP_DEBUG=false` really means false.
* **Server environment variables**, alone or together with a settings file.
* **Backups.** The last 20 versions of the settings file and of `wp-config.php` are kept.
* **Safe by design.** Every change is checked before it is written. If the settings can't be found, the site shows a plain "Site configuration is unavailable" page instead of an error that could reveal file paths.
* **Keeps working without the plugin.** Deactivating or deleting the plugin changes nothing.
* **Read-only mode** for live sites.
* **Multisite support.**

= Using the values in your code =

Every UPPER_CASE name becomes a PHP constant before WordPress loads, for example `DB_PASSWORD` or `STRIPE_SECRET`. Any name can also be read with:

`wpem_env( 'NAME', 'default value' );`

== Installation ==

1. Upload the `wp-environment-manager` folder to `/wp-content/plugins/`, or upload the zip under Plugins → Add New → Upload Plugin.
2. Activate the plugin. On multisite, Network Activate it.
3. Go to **Settings → Environment** (on multisite: **Network Admin → Settings → Environment**).
4. On the **Status** tab, choose where to keep the settings and click **Set up**.
5. Optional: on the **Move from wp-config** tab, move your database settings and keys into the settings file.

`wp-config.php` must be writable by PHP for the automatic setup. If it isn't, the **Advanced** tab shows the short block to paste in by hand.

== Frequently Asked Questions ==

= Is it safe to let a plugin read and write my passwords? =

The plugin can only do what PHP can already do on your server, and on most servers PHP can already change `wp-config.php`. Only administrators can use the settings screen. Every change is checked, backed up, and written in one step so a half-written file is never used. Passwords and keys are never shown on the page. On a live site you can turn editing off completely with `define( 'WPEM_READONLY', true );`.

= What does a file outside the web root protect against? =

It protects against your secrets being downloaded through the website: leftover copies such as `wp-config.php.bak`, a server that stops running PHP, exposed backups or Git folders. It does not protect against someone who can already run code on your server, so keep WordPress, plugins and themes up to date.

= My host does not allow PHP to use the folder above the website. What now? =

The Status tab explains why: either the `open_basedir` PHP setting or folder permissions. It also explains how to fix it in your hosting panel. If you can't change that, choose "Inside the web root, PHP-protected" or "Server environment variables only".

= What happens if I deactivate or delete the plugin? =

Nothing changes. `wp-config.php` keeps loading the settings through a small reader file stored next to them. To go back to a normal `wp-config.php`, use **Advanced → Stop using .env** before removing the plugin. That writes every value back into `wp-config.php`.

= What if the settings file goes missing? =

Once settings are moved out of `wp-config.php`, the site shows a plain "Site configuration is unavailable" page until the file is back. Restore it from the Backups folder.

= How do I move a site to another server? =

Install the plugin on the new server and run Set up, then fill in the settings or copy the settings file across. Never put `.env` or `.env.php` files in Git.

= Does it work with WP-CLI? =

Yes. The settings are loaded by `wp-config.php` itself, so WP-CLI sees the same values as the website.

= How do I add my own variables? =

Use the **Add variable** tab, or edit the file on the server. Lines look like `NAME="value"`. Lines starting with `#` are comments.

= Can I use it in my language? =

Yes. The screens are translatable. Translate `languages/wp-environment-manager.pot` with Poedit or Loco Translate, and save the result as `wp-environment-manager-{locale}.mo` in the plugin's `languages` folder or in `wp-content/languages/plugins/`. This readme and the short "Site configuration is unavailable" page stay in English.

== Changelog ==

= 2.2.0 =
* Translatable: every text on the settings screen can be translated (text domain `wp-environment-manager`, template in `languages/`).

= 2.1.0 =
* New Help tab: this readme, shown as the last tab of the settings screen.

= 2.0.0 =
* Rewritten. The settings folder is found automatically; no path in `wp-config.php` to edit by hand.
* One-click setup and Repair, with a backup of `wp-config.php` before every change.
* Three storage choices: above the web root, inside the web root (PHP-protected `.env.php`), or server environment variables.
* Clear explanation when the server blocks the folder above the web root (`open_basedir` or permissions).
* Move `define()` lines from `wp-config.php` into the settings file.
* Settings screen with tabs: Status, Variables, Add variable, Move from wp-config, Server environment, Backups, Advanced.
* Passwords and keys are never shown on screen. Typed values (`true`, `false`, numbers).
* "Stop using .env" writes everything back into `wp-config.php`.
* Read-only mode (`WPEM_READONLY`). Multisite support.
* Notices from other plugins are hidden on this plugin's screen.

= 1.0.0 =
* First version: edit a `.env` file whose path was set by hand in `wp-config.php` (`WP_ENV_MANAGER_FILE`).

== Upgrade Notice ==

= 2.0.0 =
Complete rewrite. If wp-config.php still has your own .env loading code and the `WP_ENV_MANAGER_FILE` line from version 1.0.0, remove them, then run Set up on the Status tab.
