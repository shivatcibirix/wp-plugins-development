=== WP SEO Wizard ===
Contributors:
Tags: seo
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lorem ipsum dolor sit amet, consectetur adipiscing elit. Placeholder description, to be replaced.

== Description ==

Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.

Adds a **WP SEO Wizard** menu with these screens:

* **Dashboard** - your website SEO score at a glance.
* **SEO Checklist** - find what to fix, for the whole website and for each page, plus a meta data checker and an HTTP header checker.
* **Settings** - consectetur adipiscing elit.
* **Help** - this page.

This plugin is in development. More features will be added later.

= Dashboard =

The **Website SEO score** card shows the score of the last Whole Website check (0-100), a bar for each category and the 3 problems to **fix first**. Click **Check my website** (or **Run checks again**) to update it, or **See all results** for the full list.

= SEO Checklist =

Open **WP SEO Wizard > SEO Checklist**. It has four sections. Each result is grouped by category and marked:

* **Passed** (green) - nothing to do.
* **Needs attention** (orange) - worth improving. Click **How to fix** for advice.
* **Failed** (red) - fix this first.
* **Information** (blue) - for your information, not scored.

The **Score** (0-100) counts a passed check as 1, a warning as half and a failed check as 0.

The checks only run when you click a button, never on normal page views, so they add no load to your site.

= Whole Website =

Click **Run checks**. The plugin loads your home page, robots.txt and sitemap once and checks:

* **Indexing & Crawling** - search engines allowed, permalinks, home page loads, no "noindex", robots.txt, XML sitemap.
* **Homepage** - title, meta description, one H1, Open Graph tags, structured data.
* **HTTPS & Security** - site uses https://, http:// redirects to https:// with a 301.
* **Site Identity & Trust** - site title, tagline, site icon, one version of the address, privacy policy page.
* **Content** - demo content removed, "Uncategorized" renamed, no separate pages for media files.
* **Speed & Technical** - response time, compression, WordPress and PHP versions.

The results are saved, so they show again next time. Click **Run checks again** after you fix something.

Below the results is **Your SEO to-do list**: tasks the plugin cannot check (Search Console, Bing, Analytics, Google Business Profile, keywords, About/Contact pages, 404 page). Tick them when done and click **Save to-do list**.

= Individual Page =

Choose a published page or post and click **Check page**, or click **SEO Check** under a title in the Posts or Pages list. Categories: Indexing, Title & Description, Content & Headings, Images, Links, URL, Social Sharing, Structured Data.

= Meta Data Checker =

Enter any address (your site or any public website) and click **Check meta data**. You see a Google search preview and every SEO tag: title, description, robots, canonical, language, viewport, favicon, Open Graph, X (Twitter) card, hreflang, structured data, the headings outline, and counts of words, images and links.

= HTTP Header Checker =

Enter any address, choose to check as a **browser**, **Googlebot** or **Bingbot**, and click **Check headers**. You see each redirect step with its status code, checks on status, indexing, caching/speed and security headers, and the full list of response headers.

Addresses outside your site that point to a private or local network are refused, for safety.

== Installation ==

1. Upload the `wp-seo-wizard` folder to `/wp-content/plugins/`.
2. Activate the plugin on the **Plugins** screen.
3. Open **WP SEO Wizard** in the admin menu.

== Frequently Asked Questions ==

= Why does a check say "noindex" or "search engines are asked not to index this site"? =

Settings > Reading > "Discourage search engines from indexing this site" is ticked. That is normal on a test site; untick it on the live site.

= Why is the meta description missing? =

WordPress does not add a meta description by itself. A later version of this plugin will let you write one for each page.

== Changelog ==

= 0.3.0 =
* New: Website SEO score on the Dashboard: score, a bar per category, the 3 problems to fix first, and a button to run the checks.

= 0.2.0 =
* New: SEO Checklist with four sections: Whole Website (automatic checks in 6 categories + to-do list), Individual Page (8 categories), Meta Data Checker and HTTP Header Checker.
* New: "SEO Check" link under each published post and page in the admin lists.

= 0.1.0 =
* Empty plugin: admin menu, placeholder Dashboard and Settings screens, Help screen showing this file.
