=== WP Media Toolkit ===
Contributors:
Tags: media, image sizes, watermark, webp, svg
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 0.24.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Extra controls for the Media Library: image sizes, watermarks, WebP conversion, safe SVG uploads, an icon library and upload rules.

== Description ==

Adds a **Media > Media Toolkit** screen with one tab per feature:

* **Overview** - your Media Library at a glance: images, sizes, % with WebP, % watermarked, space saved.
* **General Settings** - image quality, the large-image limit, the allowed image types, file sizes and dimensions, and clean file names, titles and alt text on upload.
* **Image Sizes** - see, edit, enable/disable and add thumbnail sizes.
* **Watermark** - add a text or image watermark to your images, and keep it off logos, banners and backgrounds.
* **WebP Conversion** - convert images to WebP and see which ones are converted.
* **SVG & Icons** - safe SVG uploads for administrators, and an icon library with sets, export and import.
* **Tools** - export and import the plugin's settings.

It also adds **File size**, **Dimensions**, **WebP** and **Watermark** columns to the Media Library list.

This plugin is in development. Still to come: other media types (PDF, documents), and folders for the Media Library.

= Overview =

The first tab shows your Media Library at a glance, with links to the tab where you can act on each figure:

* **Images** - how many images are in the Media Library.
* **Space saved** - how much smaller the WebP copies are than the originals, in total.
* **WebP** - the share of JPEG/PNG images that have WebP copies.
* **Watermark** - the share of images (of the chosen types) that have a watermark, how many you excluded, and the disk space used by the backups of the originals.
* **Alt text** - the share of images that have alt text, how many don't, and a link to list them.
* **Image sizes** - how many sizes are created for each upload, how many are turned off, and how many are your own.

= General Settings =

* **Image quality** - the JPEG and WebP quality (1-100) WordPress uses when it saves the image sizes. Lower means smaller files. Leave empty for the WordPress default (JPEG 82, WebP 86). The file you upload is not changed.
* **Large images** - WordPress makes a smaller "-scaled" copy of photos bigger than 2560 px and uses it on your site. Keep that limit, set your own, or turn it off to always use the original.
* **Allowed image types** - untick JPEG, PNG, GIF, WebP or AVIF to stop people uploading that type. SVG is not offered here because SVG files can contain code: see **SVG & Icons**.
* **Maximum file size** - images bigger than this (in MB) are refused. Your server's own upload limit still applies.
* **Minimum and maximum size** - images narrower, shorter, wider or taller than these limits (in pixels) are refused.
* **Clean file names** - uploaded files get web-friendly names: "Café Menu_Final (2).JPG" is saved as "cafe-menu-final-2.jpg". All file types; icons of the icon library keep their names.
* **Readable title** - WordPress uses the file name as the title ("my-holiday_photo"); this makes it "My holiday photo". Dates stay as they are, and a title saved in the photo itself (e.g. by Lightroom) is kept.
* **Alt text** - images without alt text get their title as alt text. Camera, phone and screenshot names such as "IMG_1234" or "Screenshot 2026-12-25" are left empty, because they don't describe the picture.

* **Remove photo data** - removes the hidden data phones and cameras put in photos: the place where it was taken (GPS), camera and serial number, dates, editing software, comments. JPEG, PNG and WebP. The orientation and color profile are kept; **Keep the author and copyright** (on by default) keeps those two as well.

These are off by default and apply to new uploads only.

When an image breaks a rule, the upload stops with a message that says why, for example "This image is 640 × 480 px. Images must be at least 800 px wide." The rules apply to new uploads only, and only to images: PDFs, videos and other files are not checked.

= Image Sizes =

Every time you upload an image, WordPress saves extra copies of it in several sizes. The tab has three sections: **All sizes**, **Regenerate images** and **Add a custom size**. You can:

* See every size: WordPress's own, the ones your theme or plugins add, and your custom ones.
* Turn a size off, so it is no longer created for new uploads (and is hidden from the size list in the editor).
* Change a size's width, height and crop.
* Add your own sizes, rename them, and delete them again.
* Regenerate images: create the sizes again for images you already uploaded.

Width or height 0 means "no limit". Changes apply to images uploaded from now on, until you regenerate.

= Regenerate images =

On the Image Sizes tab, in the **Regenerate images** section. Save your size changes first, then choose:

* **Only missing sizes** (fast) - creates the sizes an image doesn't have yet. Use it after adding a size or turning one back on.
* **Re-create all sizes** (slower) - creates every size again from the original image. Use it after changing a size's width, height or crop.

Images are handled a few at a time, with a progress bar. You can click **Stop** at any time and **Continue** later from where it stopped. Images that could not be processed are listed with the reason. Keep the page open while it runs.

Unless you tick the option below, no files are deleted: old files stay on disk, so images already placed in your posts keep working. Sizes that are turned off are not created.

**Also delete files of turned-off sizes** frees disk space. Tick it to delete, for every image, the files (and their WebP copies) of the sizes you turned off on the All sizes tab. Safety rules:

* Only files WordPress made for a turned-off size are deleted. The original image, the main image and the files of sizes that stay on are never touched.
* Before a file is deleted, the plugin checks whether a post, page, custom field or setting still uses it. Such files are kept, and listed under the progress bar with the image they belong to.
* You are asked to confirm before it starts. **This cannot be undone: make a backup of your uploads folder first.**

The space freed is shown under the progress bar. The option is greyed out when no sizes are turned off.

**One image only:** in **Media > Library**, list view, click **Regenerate sizes** under an image. All sizes of that image are created again, without leaving the page; the result is shown under the file name. Hold the mouse over the button to see what it will do for that image (WebP copies made again, watermark kept...).

= WebP Conversion =

WebP images are usually 25-35% smaller than JPEG or PNG. The tab has two sections: **Settings** and **Convert existing images**. In Settings you can:

* Turn on **Convert on upload**: every JPEG or PNG you upload gets a WebP copy of the image and of each of its sizes. Regenerating images creates the missing copies too.
* Choose which types to convert (JPEG, PNG). GIF is not converted, because animated GIFs would lose their animation.
* Choose which sizes to convert: the full-size image and each image size. For example, untick Thumbnail (150 × 150): small sizes save very little. Unticking a size keeps the copies already made.

The quality is the **WebP quality** in General Settings (WordPress default 86).

Good to know:

* Your original files are never changed. Copies are saved next to them, for example `photo-300x200.jpg.webp`.
* A copy is kept only when it is smaller than the original.
* Deleting an image from the Media Library deletes its WebP copies too.
* Images uploaded before you turned this on are not converted automatically: use **Convert existing images**.
* **Show to visitors**: turn this on to show the WebP copies on your site instead of the JPEG/PNG files. Image addresses in your pages are changed to the copy when an up-to-date one exists (images without a copy keep their original). It works on any server. Your posts are not changed, so turning it off goes back to the originals at once. Social share images (og:image) keep the original file. If you use a page cache plugin, clear its cache after changing this.

The tab shows how many images have WebP copies and how much smaller they are in total. If the server can't create WebP files, the tab says so and the option is turned off.

**Convert existing images** creates WebP copies for images already in the Media Library, using the types, sizes and quality from Settings (it works even if "Convert on upload" is off). Choose:

* **Only missing copies** (fast) - converts files that have no WebP copy yet, or that changed since their copy was made.
* **Convert all again** (slower) - makes every copy again. Use it after changing the WebP quality.

Like Regenerate images, it works a few images at a time with a progress bar, **Stop** and **Continue**, and lists images that could not be converted.

= Media Library columns =

In **Media > Library**, list view (not the grid), these columns are added:

* **File size** - the size of the file your site uses.
* **Dimensions** - width × height in pixels, for images and videos.
* **Alt text** - the image's alt text, or **Missing**. Click **Add** or **Edit** to change it right there: type, then press Enter (or click Save); Esc cancels. Empty removes it.

For an image WordPress made smaller (a "-scaled" copy, see **General Settings > Large images**), a second line shows the original's size and dimensions. To hide a column, untick it in **Screen Options** at the top of the screen.

**Missing alt text:** the **Alt text** filter above the list shows only images **missing alt text** (or only those that have it). Use it with the Alt text column to fill in the gaps quickly. Alt text describes the image for visitors who can't see it and for search engines. Icons of the icon library are not listed or counted.

**Action bar:** the links for each file (Edit, Delete Permanently, View, Copy URL, Regenerate sizes and others) no longer appear only when you move the mouse over a file. They are always shown as buttons in a full-width coloured bar under each file. Delete is in red.

**Watermark and WebP on one image:** the bar also has **Add watermark** (or **Remove watermark** when the image has one) and **Convert to WebP** (or **Delete WebP copies** when it has them). They follow the same rules as the bulk tools: an image the watermark rules skip (too small, banner-shaped, a logo, excluded...) gets no "Add watermark" button, and WebP is offered for the types chosen on the WebP tab. The result shows under the file, and its WebP and Watermark columns update at once.

**Many images at once:** tick the images in the list view, open **Bulk actions** and choose one of the **Media Toolkit** actions: **Regenerate sizes**, **Add or update watermark**, **Remove watermark**, **Convert to WebP**, **Delete WebP copies**, **Exclude from watermark** or **Allow watermark**, then click **Apply**. The page doesn't reload: the images are done one by one, a message at the top shows the progress (with a **Stop** button) and then the totals, and each image's result shows in its row. Images an action doesn't apply to are skipped with the reason, for example "Skipped: Banner-shaped". To do your whole library, use the tools on the Media Toolkit tabs instead (Regenerate images, Convert existing images, Bulk watermark).

= Replace a file =

Fixed a typo on a banner, or have a better photo? Click **Replace file** (in the Media Library list, the image's edit screen, or the image details in grid view) and upload the new version. The file name and address, the title, alt text and caption, and every page, post and featured image that uses the image stay the same; the sizes, WebP copies and watermark are made again from the new file, and your General Settings apply.

* **Same type only:** a JPEG can be replaced with a JPEG, a PNG with a PNG (another type would need another file name and address).
* **Old sizes are kept:** if the new picture has another shape, some sizes get other dimensions and new file names. The old size files stay on disk so pages that use them don't break; they show the old picture until you insert the image again.
* **Cache:** browsers, cache plugins and CDNs may show the old picture for a while, because the address didn't change. Reload or clear the cache.
* SVG files and icons of the icon library can't be replaced here.

= Image edit screen =

When you open an image (**Edit**), the screen has a wider sidebar and a cleaner layout: the image is framed on a light checkerboard (so transparent parts are visible), and the boxes look like cards. The **Image tools** box in the sidebar has:

* **Status** - how many sizes exist, and the WebP and watermark status.
* **Don't add a watermark** - a switch that saves at once (no need to press Update). If the image has a watermark, it asks first and then removes it. Bulk watermarking skips the image too.
* **Buttons** - Regenerate sizes, Add / Update watermark, Remove watermark, Convert to WebP (again), Delete WebP copies. The box updates right after a button finishes.
* **Files & sizes** - opens the files table in a popup (see below).

= Files & sizes popup =

Click **Files & sizes** in a file's action bar (Media Library list) or in the Image tools box. A popup shows the image's thumbnail, name and total space used, and a table of every file: the original (if WordPress made a smaller "-scaled" copy), the full size and each size, with dimensions, file size, the size of its WebP copy, whether it has the watermark, and a **View** link. Sizes that were not created (usually because the image is smaller) or are turned off are listed too. Close it with ×, the Esc key or a click outside.

Once WebP is in use, a **WebP** column shows for each JPEG/PNG whether it has WebP copies, how many, and how much smaller they are ("No" if it has none yet). A **WebP** dropdown next to the other filters lists only images **with** or **without** WebP copies: handy to find images that still need converting.

= Watermark =

Adds your name, website address or logo to your images. The tab has two sections: **Settings** and **Bulk watermark**.

**Settings**

* **Add on upload** - add the watermark to new uploads automatically.
* **Watermark** - **Text** (font, color, bold, shadow) or an **Image** you upload on this tab (PNG, JPEG or WebP; a PNG with a transparent background works best). The watermark image is kept in the plugin's own folder, not in the Media Library, so it never gets sizes, WebP copies or a watermark itself.
* **Position** (9 places), **Size** (as a share of each image's width, so it fits every size), **Opacity** and **Margin**.
* A **live preview** on your newest image shows the result as you change the settings.
* **Image types** - JPEG, PNG and WebP. PNG is off by default, because logos and graphics are usually PNG.
* **Sizes** - which sizes get the watermark. The 150 × 150 thumbnail is left clean by default.

**Images that never get a watermark**

Logos, banners, backgrounds and similar images should stay clean. They are skipped when:

* they are **smaller** than a minimum width × height (default 300 × 300 px): logos, icons, buttons;
* they are **banner-shaped**: three times wider than tall (or taller than wide), or more;
* their **file name contains** one of your words (default: logo, icon, banner, background, bg, favicon, sprite, pattern), for example "site-logo.jpg";
* they are the **site logo, site icon, header or background image**, or the watermark image itself. When an image becomes one of these, its watermark is removed; images cropped for them in the Customizer are skipped too;
* you **excluded** them: open the image in the Media Library and tick **Don't add a watermark**, or select images in the list view and choose the bulk action **Exclude from watermark**. Excluding an image removes its watermark. **Allow watermark** undoes it.

**Bulk watermark**

* **Add to images without a watermark** - for images uploaded before.
* **Update all to the current settings** - after changing the watermark: redraws it, adds it where missing, and removes it from images that are now skipped.
* **Remove all watermarks** - puts the original files back.

Like Regenerate images, it works a few images at a time with a progress bar, **Stop** and **Continue**.

**Your originals are safe.** Before an image gets a watermark, its original files are copied to a backup folder with a hidden name in your uploads folder. A watermark is always drawn on that clean copy, so an image never gets two watermarks, and removing it puts the original back. WebP copies are made again from the watermarked files, and **Regenerate images** keeps the watermark. Backups use extra disk space (shown on the Overview tab); they are deleted when you remove the watermark or delete the image. For photos larger than the **Large images** limit (General Settings), WordPress keeps the full-resolution original next to the "-scaled" copy your site shows; that original is not watermarked, because WordPress makes the sizes from it.

In the Media Library list, a **Watermark** column shows Yes, No (with the reason when an image is skipped) or Excluded, and a **Watermark** dropdown lists images with, without, or excluded from the watermark.

= SVG & Icons =

**SVG uploads.** Turn on **SVG & Icons > SVG uploads** to let **administrators** upload SVG files to the Media Library. Other users can never upload SVG. SVG files are saved like other uploads (in the year/month folders, if WordPress is set to use them) and show a preview in the Media Library.

**Every SVG is checked** (uploads, icons and imports), because an SVG file can contain code:

* **Refused**, with the reason shown: scripts, event handlers (onload, onclick...), javascript: links, links to other files or websites, embedded HTML (iframe, object...), outside style sheets, DOCTYPE/entity tricks that attack the server, compressed .svgz files, files over 2 MB.
* **Removed**: the XML declaration, comments, metadata, editor data (Illustrator, Inkscape, Sketch), styles and anything not on the list of known drawing elements and attributes. Safe colors, strokes and fonts from the styles are kept as plain attributes, so the icon looks the same, and rules such as `.st0 { fill: red }` can't change other SVGs on the page.
* **Unique IDs**: every ID in the file gets a unique name (for example `a` becomes `wmk7q2x-a`), and everything that points to it is updated. Two SVGs on one page then never borrow each other's gradients, masks or clip shapes.
* **What was cleaned** is listed after icon uploads and imports, and in the file's details in the Media Library ("SVG check").

**SVG cleanup.** Under **SVG & Icons > SVG cleanup**:

* **Check and clean an SVG** - choose a file or paste SVG code to see the original and the cleaned version side by side, what was changed and the size before and after. Download or copy the clean file, or add it to an icon set. Nothing is saved until you add it. Both previews are shown as images, which never run code, so checking a suspicious file is safe.
* **Clean existing SVG files** - checks the SVG files already uploaded (Media Library and icon library). "Check only" lists what would change; "Clean the files" rewrites the files that need it, at the same address. A file that fails the security check is never changed or deleted: it is listed so you can check where it came from.

**Icon library.** Keep icons (SVG, PNG, JPEG or WebP, up to 2 MB each) in sets such as "Arrows" or "Social":

* **Icon library** - choose a set (or create one), pick several files and see a preview before uploading. Browse, search, and copy an icon's shortcode or SVG code. Move or delete selected icons.
* **Icon sets** - create, rename and delete sets.
* **Export / Import** - download chosen sets as a ZIP file (one folder per set), and import such a file on another site. Any ZIP of icons works too: each folder becomes a set.
* Icons are stored per set in **uploads/wpmt-icons/{set}/**, not in the year/month folders. A file name already in the set gets a number (arrow-1.svg). Renaming a set or moving icons never changes their addresses.
* Icons are normal Media Library items, so the Image block can use them. They get no extra sizes, no watermark and no General Settings limits.
* Show an icon with the shortcode `[wpmt_icon id="12" size="32"]` (options: size in px, class, title for screen readers, `inline="no"`; or `set="Arrows" name="Arrow right"` instead of id). SVG icons are printed inline, so icons drawn with "currentColor" take the text color. The same icon can be used several times on a page: each copy gets its own ID names. With `inline="no"` an SVG is shown as a normal image instead: the browser caches it, but its colors can't change with CSS. PNG, JPEG and WebP icons are shown at exactly the size asked for.

**Icon block.** In the block editor, add the **Icon** block (in the Media group, or type /icon). Click **Choose icon** to open the picker: search by name, choose a set, and click an icon. In the block's settings you can change the size (8-512 px) and add an accessible name for screen readers (leave it empty when the icon is only decoration) and a link. The toolbar sets the alignment (left, centre, right) and has **Replace icon**. The block's **Text colour** colours SVG icons drawn with "currentColor"; a background colour and spacing can be set too. The icon is printed the same safe way as the shortcode.

= Tools: export and import settings =

* **Export settings** downloads a small .json file with all settings: image sizes (including WordPress' Thumbnail, Medium and Large), General Settings, WebP and Watermark. Images are not included: after importing Watermark settings, upload the watermark image again (or, for a text watermark, click Save Changes once) on the Watermark tab.
* **Import settings** reads such a file. Tick which parts to import; they replace the current settings on this site. Custom sizes that would replace a size of this site's theme or plugins are skipped. Afterwards, use **Regenerate images** if image sizes changed.

== Installation ==

1. Upload the `wp-media-toolkit` folder to `/wp-content/plugins/`.
2. Activate the plugin on the **Plugins** screen.
3. Go to **Media > Media Toolkit**.

== Frequently Asked Questions ==

= I turned on "Add on upload". Why didn't my image get a watermark? =
Open **Media > Library**: a message lists the images you just uploaded that didn't get it, and why. The usual reasons: the image type is not ticked (PNG is off by default, and screenshots are PNG), the image is smaller than the minimum size (300 × 300 px), it is banner-shaped, or its file name contains a skip word such as "logo". The **Watermark** column of the list view shows the reason for every image. After changing a rule, click **Add watermark** under the image, or use **Bulk watermark**.

= Does removing photo data make my images worse? =
No. The picture is not saved again: only the hidden data is cut out of the file, so the image data stays exactly the same. The orientation (so phone photos stay upright) and the color profile (so colors look the same) are kept. The camera details shown in the image details (camera, aperture, ISO...) are still saved by WordPress, because it reads them before the data is removed. Images uploaded before you turned it on keep their data.

= Where is the help for this plugin? =

In **Media > Media Toolkit > Help**. It shows this readme.

= I changed or turned off a size. Why do my old images still have the old files? =

Changes only affect images you upload afterwards. To update images you already uploaded, use **Regenerate images** on the Image Sizes tab. Files of turned-off sizes stay on disk unless you tick **Also delete files of turned-off sizes** there.

= Can deleting turned-off sizes break images on my site? =

The plugin keeps any file that is still used in a post, page, custom field or setting. Files used only by a page builder that stores its data elsewhere, a theme file, or another website linking to your images can't be found by this check, so make a backup first. Images placed through the editor with a size that is still on are not affected.

= I renamed a custom size. Why didn't its code name change? =

The code name (shown in grey next to the name) is how WordPress finds that size's files for images you already uploaded. Changing it would break those images, so only the name you see changes.

= Is it safe to turn off Thumbnail or Medium? =

Yes, but the Media Library uses them for its previews, so previews may load the larger original image instead.

= Where are the Thumbnail, Medium and Large sizes saved? =

In WordPress's own settings, the same ones as **Settings > Media**, so both screens always show the same values.

= I set a maximum width. Why are big images refused instead of made smaller? =

The maximum size is a hard rule: images over it are refused. To keep big uploads but make them smaller automatically, leave the maximum empty and use **Large images** instead.

= I changed the image quality. Why didn't my old images change? =

The quality is used when WordPress creates image sizes, so it applies to images uploaded from now on.

= How do I check that visitors get the WebP copies? =

Open a page of your site, right-click an image and choose "Open image in new tab": the address ends in `.webp`. Or press F12, open the Network tab, reload, and filter by "Img". Images uploaded before WebP was turned on need **Convert existing images** first.

= Why does "Regenerate" on one image take a few seconds? =

It creates every size of the image again and, if WebP is on, a WebP copy of each. The message afterwards says how long it took and how much of that was WebP.

= Which image library does the plugin use, GD or Imagick? =

GD, for all image work on the site: creating sizes on upload, Regenerate images and WebP copies. GD is faster and uses less memory. Imagick (if your server has it) is only used for files GD can't handle. A developer can switch back to WordPress' default order with `add_filter( 'wpmt_prefer_gd', '__return_false' );`.

= How do I keep the watermark off my logo, banners and backgrounds? =

Several ways, all on the Watermark tab or in the Media Library: images used as site logo, icon, header or background are skipped automatically; small images and banner-shaped images are skipped; images whose file name contains a word such as "logo" or "banner" are skipped; and you can exclude any image yourself ("Don't add a watermark" in its details, or the bulk action **Exclude from watermark**). Excluding an image that already has a watermark removes it.

= Can I remove a watermark again? =

Yes. The original files are kept as a backup. Remove it from one image by excluding it, or from all images with **Bulk watermark > Remove all watermarks**.

= I edited a watermarked image in WordPress' image editor. What happens? =

The editor works on the watermarked file, so the edited image keeps the watermark, and removing it afterwards brings back the files from before the edit. To edit an image cleanly, first tick **Don't add a watermark** on it (this removes the watermark), edit it, then untick it and run **Bulk watermark > Add**.

= Is it safe to allow SVG uploads? =

The plugin makes it as safe as it can be: only administrators can upload SVG files, every file is checked on the server, anything that can run code or load something from outside gets the file refused, and the rest is rebuilt from a list of known safe drawing elements. SVG icons shown with the shortcode are checked again before they are printed.

= My SVG was refused. What can I do? =

The message says why. Most often the file has a script, an event (onclick...) or a link to another file, usually added by a design tool or an icon website. Open it in your design tool and export it again as a plain SVG (in Illustrator: "SVG 1.1", no JavaScript or links), or remove the part named in the message.

= Where are the icons stored? =

In uploads/wpmt-icons/, one folder per set, for example uploads/wpmt-icons/arrows/arrow-right.svg. They are also listed in the Media Library.

= Why don't I see notices from other plugins on this screen? =

The Media Toolkit screen hides other plugins' admin notices to keep it clean. They still show on the rest of the admin.

== Changelog ==

= 0.24.0 =
* Replace file: upload a new version of an image (same type), keeping its address, title, alt text and every place it is used. Sizes, WebP copies and watermark are made again; old size files with other dimensions are kept so nothing breaks.

= 0.23.0 =
* General Settings: remove photo data (GPS location, camera, dates, software...) from uploaded JPEG, PNG and WebP files, without any quality loss. The orientation and color profile are kept; the author and copyright too, if you choose. Off by default.

= 0.22.0 =
* Media Library: Alt text column with editing in place, and a "Missing alt text" filter. Overview: share of images with alt text and a link to those without.

= 0.21.0 =
* General Settings: clean file names on upload (lowercase, no spaces, accents or special characters), a readable title made from the file name, and the title as alt text for images that have none (not for camera names like IMG_1234). All off by default.

= 0.20.0 =
* Media Library: bulk actions for the selected images (list view): Regenerate sizes, Add or update watermark, Remove watermark, Convert to WebP, Delete WebP copies, in a "Media Toolkit" group of the Bulk actions menu. Done one image at a time with progress and a Stop button.

= 0.19.0 =
* Watermark: the watermark image is uploaded on the Watermark tab and kept in the plugin's own folder (like the text watermark), not in the Media Library. A watermark image chosen from the Media Library before is copied there automatically; the Media Library item is no longer used and can be deleted.

= 0.18.0 =
* Watermark: clear warnings when the watermark is not added. If "Add on upload" is on but no watermark is ready, Media > Library says why. New uploads that were skipped are listed once in Media > Library with the reason (for example "PNG is not ticked in Image types"). Turn this off with "Tell me when a new upload doesn't get the watermark" on the Watermark tab.

= 0.17.0 =
* The Upload Rules tab is now called **General Settings** and is the second tab, right after Overview. Saved settings, exported files and old links keep working.

= 0.16.2 =
* Image Sizes: turned-off sizes are never created any more, also when WordPress finishes a big upload in a second step, during Regenerate, or when another plugin or the theme adds sizes. A turned-off size that still appears on a new upload is removed at once.

= 0.16.1 =
* Image edit screen: sidebar boxes use the full sidebar width; "Don't add a watermark" is now a switch in the Image tools box that saves at once.
* New "Files & sizes" popup with every file of an image, from the Media Library list and the Image tools box (replaces the box under the description).

= 0.16.0 =
* Media Library: Add/Remove watermark and Convert to WebP/Delete WebP copies on a single image.
* Image edit screen: wider sidebar, cleaner layout, new "Image tools" and "Files and sizes" boxes.
* New Icon block for the block editor, with an icon picker (search, sets), size, alignment, colour, accessible name and link.

= 0.15.5 =
* Media Library: the "Regenerate" button is now "Regenerate sizes", with a tooltip that says what it does for that image.

= 0.15.4 =
* Media Library list: a little more space between columns.

= 0.15.3 =
* Media Library list: narrower File size, Dimensions, WebP, Watermark, Author, Uploaded to, Comments and Date columns, so the File column gets more room. Action bar a little darker.

= 0.15.2 =
* Media Library action bar: now shown under every file, not only the first few.

= 0.15.1 =
* Media Library action bar: now exactly as wide as the table when columns are hidden in Screen Options.

= 0.15.0 =
* Media Library list: each file's links are always visible, as buttons in a full-width bar under the file.

= 0.14.0 =
* SVG IDs get a unique name on upload, and each printed copy of an icon gets its own, so SVGs on one page never clash.
* What was cleaned in each SVG is shown after icon uploads/imports and in the Media Library ("SVG check").
* New SVG cleanup section: check and clean one SVG with a before/after preview (download, copy or add to a set), and check or clean the SVG files already uploaded.
* [wpmt_icon]: new inline="no" option; PNG, JPEG and WebP icons are shown at exactly the size asked for.

= 0.13.0 =
* SVG uploads for administrators, with a strict security check: unsafe files are refused, the rest is cleaned (no scripts, events, styles, editor data). SVG previews in the Media Library.
* Icon library: icon sets (SVG, PNG, JPEG, WebP) stored in uploads/wpmt-icons/{set}/, upload with preview, search, copy shortcode or SVG code, move and delete.
* Icon sets: export and import as a ZIP file (duplicate file names are renamed).
* [wpmt_icon] shortcode.
* Overview tab: icons card.

= 0.12.0 =
* New Overview tab: images, image sizes, % with WebP, % watermarked, space saved, backups.
* Watermark: text or image watermark with position, size, opacity, margin, sizes and a live preview.
* Watermark: added on upload (optional), with backups of the originals; never added twice.
* Watermark: bulk add, update to the current settings, or remove (restore the originals).
* Watermark: logos, banners, backgrounds, small images, the site logo/icon/header/background and images you exclude are skipped.
* Media Library: Watermark status column and filter, bulk actions "Exclude from watermark" / "Allow watermark", and "Don't add a watermark" in the image details.
* Regenerate images keeps the watermark (the sizes are made from the clean originals).

= 0.11.1 =
* All image work (uploads, Regenerate images, WebP) now uses the GD image library, which is faster. Imagick is only used for files GD can't handle.

= 0.11.0 =
* Regenerate images: option "Also delete files of turned-off sizes", which keeps files still used in a post, custom field or setting, and shows the space freed.

= 0.10.0 =
* Tools tab: export and import settings.
* Media Library list: WebP status column and With/Without WebP filter.

= 0.9.0 =
* WebP Conversion: "Show to visitors" - pages use the WebP copies instead of the JPEG/PNG files.
* Media Library: "Regenerate" on one image shows a spinner while it works and how long it took.

= 0.8.0 =
* WebP Conversion: new "Convert existing images" section to create WebP copies in bulk.
* WebP Conversion: the tab is now split into Settings and Convert existing images.

= 0.7.2 =
* WebP Conversion: sizes shown as a grid of cards, with Select all / Select none.

= 0.7.1 =
* WebP Conversion: choose which sizes get a WebP copy.

= 0.7.0 =
* Media Library list: "Regenerate" link on each image, to create all its sizes again.

= 0.6.0 =
* WebP Conversion: create WebP copies of JPEG and PNG images (and all their sizes) on upload and when regenerating.

= 0.5.1 =
* Image Sizes: the sizes table, Regenerate images and Add a custom size are now separate sections (sub-tabs) of the tab.
* A warning appears if you leave the sizes table or Upload Rules with unsaved changes.

= 0.5.0 =
* Image Sizes: Regenerate images in bulk (only missing sizes, or all sizes), with progress, Stop and Continue.

= 0.4.0 =
* Image Sizes: rename custom sizes in the table.

= 0.3.0 =
* Media Library list: File size and Dimensions columns.

= 0.2.0 =
* Upload Rules: image quality (JPEG/WebP), large-image limit, allowed image types, maximum file size, minimum and maximum dimensions.

= 0.1.0 =
* Plugin skeleton: menu, vertical tabs, placeholder screens, Help tab.
* Image Sizes: list all sizes, turn them on/off, edit width/height/crop, add and delete custom sizes.
