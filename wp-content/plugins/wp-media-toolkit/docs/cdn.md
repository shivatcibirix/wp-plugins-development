# CDN: guide and notes

Owner's request (2026-12-29): "another important part of this plugin is upload images on CDN? are our watermark and webp
images will be uploaded on cdn?" The owner doesn't know CDNs yet, so the plugin has a **CDN tab marked "Coming soon"** that
explains everything in plain words (`admin/views/tabs/cdn.php` + `admin/views/parts/cdn-guide.php`). Nothing is built yet:
**the plugin sends no file to any CDN and makes no remote request.** This file holds the full explanation and the developer
notes for a later version. Prices are rough (2026) and change often.

## 1. What a CDN is

A CDN (content delivery network) is a group of servers around the world (“edge servers” or “points of presence”) that keep
copies of a site's files: images, CSS, JavaScript, fonts, videos, downloads (a proxy CDN can even cache whole pages). This
plugin only deals with images, so this guide is about images. A visitor in India gets the image from a server in Mumbai instead of from the site's server in,
say, Germany. Results: faster pages, less traffic and work for the site's server, and some protection against traffic peaks.

**Pages are not copied by default.** A CDN normally caches only the files a page uses; the page itself (HTML) still comes from
the site's server on every visit. Caching whole pages is optional (Cloudflare "Cache Rules" or the paid "APO for WordPress",
similar settings elsewhere): faster, but pages for logged-in users, forms, carts and anything personal must be excluded, or one
visitor could see another visitor's page.

The site's own server is the **origin**. The CDN's copy is a **cache**; it is kept for a set time (TTL), then fetched again.
**Purge** = tell the CDN to forget its copy now.

## 2. Types of CDN

| Type | How images get there | Watermark / WebP of this plugin | Cost (rough, 2026) | Examples |
|---|---|---|---|---|
| **Proxy CDN** (whole site) | The domain's name servers point to the CDN; all traffic passes through it. Images are cached on the first visit. Nothing is uploaded. Addresses stay the same. | ✅ Copied exactly as served: watermarked files stay watermarked, `.webp` copies are cached too. | Cloudflare: free plan (no traffic limit); Pro about $20–25/month. | Cloudflare (also included by some hosts) |
| **Pull CDN** (own address) | A “pull zone” with the site as origin. Image addresses are changed to the CDN host (`cdn.example.com` or `example.b-cdn.net`) by the CDN's plugin or a rewrite plugin. The CDN fetches each file on first request. Nothing is uploaded. | ✅ Same as proxy. Check that the address rewrite and our WebP rewrite work together (§6). | Per GB of traffic: Bunny about $0.01/GB (Europe/N. America, $1/month minimum); KeyCDN about $0.04/GB; Amazon CloudFront 1 TB/month free, then about $0.085/GB. | Bunny CDN, KeyCDN, Amazon CloudFront, StackPath, Fastly |
| **Image CDN** | A pull CDN that also resizes, compresses and converts (WebP/AVIF) on the fly, from the file on the site. | ✅ Watermark kept (it starts from the watermarked file). WebP: it makes its own, so ours are not needed for visitors. Make sure it starts from a watermarked file, not the clean full-size original (§6). | Jetpack Site Accelerator free; Bunny Optimizer about $9.50/month per site; Cloudflare Images/Polish on paid plans; ImageKit has a free tier. | Jetpack, Bunny Optimizer, Cloudflare Images, ImageKit, imgix |
| **Offload / push** (cloud storage) | A plugin **uploads** each file to cloud storage (bucket) and changes the addresses to the bucket or a CDN in front of it. Optionally deletes the files from the server. | ❌ Not with this plugin yet. See §5. | Storage about $0.01–0.03/GB/month + traffic (S3 about $0.023/GB/month storage, $0.09/GB traffic) + often a paid plugin (WP Offload Media about $100+/year; a free “lite” version exists). | WP Offload Media + Amazon S3, Media Cloud, Bunny Storage, DigitalOcean Spaces, Google Cloud Storage |

Many hosting companies include a CDN (often Cloudflare) at no extra cost: ask the host first.

**Example costs for a small site** sending 50 GB of images a month: Cloudflare free = $0; Bunny ≈ $1 (minimum); CloudFront = $0
(free tier); offload to S3 + CloudFront ≈ $0–5 + plugin licence.

## 3. What to look for

- Edge servers near the site's visitors (each provider shows a map).
- Simple pricing: per GB, low or no monthly minimum, no surprise request fees.
- Free HTTPS certificates, custom address (`cdn.yoursite.com` via a CNAME record).
- Purge per file and purge all, in the dashboard and by API.
- A WordPress plugin or clear guide for changing image addresses.
- Optional: image optimisation (WebP/AVIF, resizing), hotlink protection, traffic reports, HTTP/2 and HTTP/3.

## 4. How “uploading to a CDN” works

**Proxy (Cloudflare):** add the domain → change the name servers at the domain registrar → wait for “active”. Nothing to upload,
no plugin needed; the CDN caches images on the first visit.

**Pull (e.g. Bunny):** create a pull zone with the site URL as origin → optional custom hostname with a CNAME record → install the
CDN's plugin (or a rewrite plugin such as CDN Enabler) and enter the CDN address → open a page and check image addresses start
with the CDN host. Nothing to upload.

**Image CDN (e.g. Jetpack Site Accelerator):** turn it on in its plugin; it changes image addresses to its own servers.

**Offload (e.g. WP Offload Media + S3):** create a bucket and an access key → enter them in the offload plugin → new uploads are
copied to the bucket; existing ones with its bulk tool → addresses point to the bucket or its CDN. Only this type really uploads.

**A CDN can't reach a site on localhost or a private address.** Test on a live (staging) site.

## 5. This plugin with each type (the owner's question)

**Today no file is uploaded anywhere: every file stays on the server.**

- **Proxy and pull CDNs work today.** They copy what visitors receive:
  - watermarked files (main file, ticked sizes, the full-size original if “Full-size original” is on) are cached watermarked;
  - with “Show WebP to visitors” on, pages ask for `photo.jpg.webp`, so the CDN caches the WebP copies;
  - the clean backups (`uploads/wp-media-toolkit/backups-{random}/`) are never requested by pages and are denied by the protection
    (#39), so the CDN gets “403 Forbidden” for them too. On Nginx the deny rule must be added by hand (shown in the Protection box).
- **Same address after changes.** Replace file (#35), Bulk watermark Update/Remove, single watermark buttons and Regenerate change a
  file but keep its address. The admin shows fresh previews (`?v=` in admin/media-cache-bust.php, admin only), but a CDN (and
  visitors' browsers) keep the old copy until the TTL ends. Purge the CDN after such changes. Important after adding a watermark to
  images that were already cached clean.
- **Offload plugins don't fit yet:**
  - they upload the files listed in WordPress' metadata (main, sizes, `original_image`); our `{file}.webp` copies are not in the
    metadata, so they usually stay on the server only, and “Show WebP to visitors” only rewrites addresses of the uploads folder;
  - later changes by this plugin (watermark, Replace file, Regenerate) happen on the server; unless the offload plugin re-uploads,
    the bucket keeps the old file, possibly **without** a watermark;
  - their “remove files from the server” option breaks every feature that needs the local files: watermark (draws on the files and
    keeps the backups), WebP conversion, Regenerate, Replace file, duplicates, unused images, leftover files.
- **Image CDNs:** fine with the watermark. Most start from the address in the page (main file or a size), which is watermarked.
  If one fetches the unscaled original (`photo.jpg` next to `photo-scaled.jpg`), tick “Full-size original” in Watermark settings.
  Our WebP copies are then not needed for visitors (the image CDN converts itself); WebP conversion can stay on, it does no harm.

## 6. Notes for a developer (when the owner asks to build it)

Ideas only; decide with the owner. Guideline: **no remote requests or extra server load without asking the owner** (document/guidelines.md).

1. **“CDN address” setting (pull CDN).** In `includes/webp-serve.php` the front-end output buffer already rewrites uploads addresses
   to `.webp` in one regex pass. The same pass could replace the uploads base URL with the CDN host (setting `cdn.url`, validated
   with `esc_url_raw`, https only). Then no third-party rewrite plugin is needed and the order of the two rewrites can't go wrong.
   Today, with another plugin's rewrite: if it rewrites in filters (`wp_get_attachment_url`, `the_content`) before our buffer, our
   regex no longer sees uploads addresses and visitors get no WebP; if it uses its own output buffer started earlier, ours runs first
   and both work. Test both.
2. **Fresh files without purging.** Add `?v={filemtime}` (like admin/media-cache-bust.php) to front-end image addresses that changed
   after the upload (e.g. only images with a watermark/replace record), in the same output buffer. No API keys, no remote requests.
   Most CDNs treat a new query string as a new file (Cloudflare does by default; Bunny needs “vary by query string” on).
3. **Purge by API** after Replace file / watermark / Regenerate (Cloudflare, Bunny): needs API keys stored encrypted and remote
   requests from the admin action. Ask the owner first.
4. **Offload support** (upload our `.webp` files, re-upload after changes, keep local files): high complexity, depends on each
   offload plugin's hooks. Not recommended; suggest a pull CDN instead.
5. A read-only **check** on the tab: is the site reachable (not localhost, done: `cdn-guide.php`), is a known CDN/offload plugin
   active, does the front page show CDN addresses.
