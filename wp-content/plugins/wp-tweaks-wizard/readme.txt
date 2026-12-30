=== WP Tweaks Wizard ===
Contributors:
Tags: tweaks, admin, functions
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.6.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A collection of small tweaks for WordPress and its admin screens.

== Description ==

WP Tweaks Wizard is a home for small improvements to WordPress: the kind usually added to a theme's `functions.php` file. Because they are in a plugin, they keep working when you change your theme, and you can use them on any website.

Every tweak has its own on/off switch and is off until you switch it on.

Open **Settings > WP Tweaks Wizard**. It has these tabs:

* **Tweaks** - switch each tweak on or off, then click **Save Changes**. The tweaks are in groups. Use the search box, the group list or All / On / Off to find one.
* **Help** - this page.

= Visual editor for category descriptions =

Replaces the plain Description box in **Posts > Categories** with an editor, when you add or edit a category. You can use bold, headings, lists, links and images. Your theme decides whether category descriptions are shown on the website.

= Classic editor =

Uses the classic editor instead of the block editor for posts and pages. Content made with blocks stays, but is harder to edit.

= Clean dashboard =

Removes the Welcome panel, "WordPress Events and News" and "Quick Draft" from the Dashboard.

= Duplicate posts and pages =

Adds a "Duplicate" link under each post and page in the lists. The copy is a draft with the same content, categories, tags, featured image and custom fields.

= Featured image column =

Shows a small featured image in the lists of posts and pages, so you can see which ones have no image.

= Full height block editor =

Shows the block editor and the meta boxes below it at their full height, with one scrollbar for both instead of two small scrolling areas.

= ID column =

Shows the ID number in the lists of posts, pages, media, categories, tags and users. Useful for shortcodes and settings that ask for an ID.

= Remove emoji script =

Removes the extra emoji script and styles from every page, which makes pages a little lighter. Emojis still work in all modern browsers.

= Turn off comments =

Closes comments on the whole website, hides existing ones and removes the Comments menu. Nothing is deleted. WooCommerce product reviews keep working.

= Your logo on the login page =

Replaces the WordPress logo on the login page with your site logo (or site icon) and links it to your website.

== Installation ==

1. Upload the `wp-tweaks-wizard` folder to `/wp-content/plugins/`, or upload the ZIP file under **Plugins > Add New > Upload Plugin**.
2. Activate **WP Tweaks Wizard** on the **Plugins** screen.
3. Open **Settings > WP Tweaks Wizard** and switch on the tweaks you want.

== Frequently Asked Questions ==

= Does it change my website when I activate it? =

No. Every tweak is off until you switch it on.

= What happens to my category descriptions if I switch the visual editor off? =

They stay as they are. If you then edit and save a category, WordPress removes the formatting it does not allow, such as headings and images.

= Will the tweaks stop working if I change my theme? =

No. They belong to the plugin, not to the theme.

== Changelog ==

= 0.6.0 =
* New tweak: full height block editor.

= 0.5.0 =
* New: tweaks are shown in groups, with a search box and filters for group and on/off.

= 0.4.0 =
* New tweaks: classic editor, clean dashboard, duplicate posts and pages, featured image column, ID column, remove emoji script, turn off comments, your logo on the login page.

= 0.3.0 =
* Changed: each tweak is now one file. Nothing changes in how the tweaks work, and your switches stay as they are.

= 0.2.0 =
* New: on/off switch for every tweak.
* New tweak: visual editor for category descriptions.

= 0.1.0 =
* First version: settings screen with the Tweaks and Help tabs. No tweaks yet.
