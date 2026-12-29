=== WP Media Toolkit ===
Contributors:
Tags: media, image sizes, watermark, webp, svg
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Extra controls for the Media Library: image sizes, watermarks, WebP, safe SVG and icons, folders, image groups, and clean-up tools.

== Description ==

Adds a **Media > Media Toolkit** screen with one tab per feature:

* **Overview** - your Media Library at a glance: images, sizes, % with WebP, % watermarked, space saved.
* **General Settings** - image quality, the large-image limit, the allowed image types, file sizes and dimensions, and clean file names, titles and alt text on upload.
* **Image Sizes** - see, edit, enable/disable and add thumbnail sizes.
* **Watermark** - add a text or image watermark to your images, and keep it off logos, banners and backgrounds.
* **WebP Conversion** - convert images to WebP and see which ones are converted.
* **SVG & Icons** - safe SVG uploads for administrators, and an icon library with sets, export and import.
* **AVIF Conversion** - coming soon: shows whether your server can make AVIF files.
* **CDN** - coming soon: a plain guide to CDNs (types, costs, how to set one up) and what they mean for your watermarked and WebP images.
* **Tools** - export and import the plugin's settings, and find duplicate images, unused images and leftover files.

In the Media Library it adds:

* **File size**, **Dimensions**, **WebP**, **Watermark** and **Alt text** columns, with filters, and an always-visible row of buttons under each file (list view);
* **Regenerate sizes**, watermark and WebP buttons for one image, the same as **Bulk actions**, a **Files & sizes** pop-up and **Replace file**;
* an **Image tools** box on the image edit screen;
* **Folders** (Media > Folders) to sort your files, and **Image Groups** (Media > Image Groups) to show a group on a page as a simple gallery.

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

**Old size files are deleted with the image.** When **Re-create all sizes** makes a size with new dimensions (for example after you changed Medium from 300 × 200 to 300 × 169), WordPress saves it under a new file name and forgets the old file. The plugin remembers these old files on the image, lists them in **Files & sizes** ("Older size files"), and deletes them, with their WebP copies, when you delete the image. A file that a post, page, custom field or setting still uses, or that belongs to another image, is kept. Old files left over from before version 0.29.0 can be found with **Tools > Leftover files**.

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
* **Old sizes are kept:** if the new picture has another shape, some sizes get other dimensions and new file names. The old size files stay on disk so pages that use them don't break; they show the old picture until you insert the image again. They are deleted together with the image (unless something still uses them), like the old sizes Regenerate leaves.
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
* **Sizes** - which sizes get the watermark. The 150 × 150 thumbnail is left clean by default. A size larger than 300 px that you leave unticked is marked in yellow, with a note: themes list every size of an image in the page code, so browsers load those sizes on some screens and anyone can open or save them without the watermark.
* **Full-size original** (off by default) - for photos larger than the **Large images** limit (General Settings), WordPress keeps the photo as uploaded next to the copy your pages show, for example `photo.jpg` next to `photo-scaled.jpg`. Pages never show it, but anyone can open it by removing "-scaled" from an image address. Tick this to watermark it too. Its clean copy is then kept in the protected backups folder (as large as the photo), and big photos need more server memory: a photo the server can't open is listed with the memory it needs and gets no watermark. For photos you uploaded before, run **Bulk watermark > Update all to the current settings**.

**Images that never get a watermark**

Logos, banners, backgrounds and similar images should stay clean. They are skipped when:

* they are **smaller** than a minimum width × height (default 300 × 300 px): logos, icons, buttons;
* they are **banner-shaped**: three times wider than tall (or taller than wide), or more;
* their **file name contains** one of your words (default: logo, icon, banner, background, bg, favicon, sprite, pattern), for example "site-logo.jpg";
* they are the **site logo, site icon, header or background image**, or the watermark image itself. When an image becomes one of these, its watermark is removed; images cropped for them in the Customizer are skipped too;
* you **excluded** them: open the image in the Media Library and tick **Don't add a watermark**, or select images in the list view and choose the bulk action **Exclude from watermark**. Excluding an image removes its watermark. **Allow watermark** undoes it.

**Bulk watermark**

* **Add to images without a watermark** - for images uploaded before.
* **Update all to the current settings** - after changing the watermark: redraws it, adds it where missing, and removes it from images that are now skipped. After you save the settings, the **Update existing images** link in the "Changes saved" message opens this section with this option already chosen: just click **Start**.
* **Remove all watermarks** - puts the original files back.

Like Regenerate images, it works a few images at a time with a progress bar, **Stop** and **Continue**.

**Your originals are safe, without wasting space.** For photos larger than the **Large images** limit (General Settings), WordPress keeps the full-resolution original next to the "-scaled" copy your site shows; that original is not watermarked and is the clean copy, so no backup is made at all (unless you tick **Full-size original**: then the original gets the watermark and one clean copy of it is kept). For other images, **one** clean copy of the main file is kept in a folder with a hidden name in your uploads folder. The sizes are never copied: when the watermark is changed or removed, they are made again from the clean image (like **Regenerate sizes**). A watermark is always drawn on a clean version, so an image never gets two watermarks, and removing it puts the clean image back. WebP copies are made again from the watermarked files, and **Regenerate images** keeps the watermark. The clean copies' disk space is shown on the Overview tab; they are deleted when you remove the watermark or delete the image.

**Visitors can't get the clean copies.** Their folder has a secret random name, every folder in it has an empty index.php (so a server that lists folders shows an empty page instead of the files), and a .htaccess file blocks every request to them on Apache and LiteSpeed servers. Folders made before version 0.30.0 are protected automatically the next time an administrator opens the admin. At the end of **Watermark > Bulk watermark**, **Protection of the clean copies** shows the status, and **Test from the web** checks it: your site asks itself for a small test file in that folder, like a visitor would (no other website is contacted). Nginx and IIS servers ignore .htaccess files: the box then shows the rule to add (see also the FAQ).

**WordPress 7.1 and newer:** on HTTPS sites (and localhost) the block editor makes the image sizes in your browser and uploads them after the image. The watermark is added once all sizes have arrived, so the sizes get it too.

In the Media Library list, a **Watermark** column shows Yes, No (with the reason when an image is skipped) or Excluded, and a **Watermark** dropdown lists images with, without, or excluded from the watermark.

= AVIF Conversion (coming soon) =

AVIF is a newer image format than WebP: photos are usually smaller again at the same quality, and all current major browsers show it (Chrome, Edge, Firefox, Safari 16 and later). The conversion is planned for a later version and will work like WebP Conversion: copies next to your files (originals never changed), bulk conversion, and showing the copies to visitors. The tab already shows whether your server can make AVIF files (GD on PHP 8.1 or later with AVIF support, or Imagick with an AVIF encoder, and WordPress 6.5 or later). Nothing on this tab changes your images yet.

= CDN (coming soon) =

A CDN (content delivery network) keeps copies of your site's files (images, CSS, JavaScript, fonts and videos) on servers around the world, so pages load faster. The plugin does not send images to a CDN yet. The **CDN** tab explains, in plain words, the types of CDN (proxy, pull, image CDN and offload to cloud storage), rough costs, what to look for, how to set one up, and what each type means for your watermarked images and WebP copies. Nothing on this tab changes your site.

= Media Library folders =

Sort your files into folders. **These folders are labels, not real folders on the server:** they only help you sort and find files in the admin. Putting a file in a folder never moves it; it stays in the uploads folder (for example uploads/2026/12/) with the same address forever. See the FAQ "Do folders move my files on the server?".

* **Create folders** in **Media > Folders**: add, rename and delete them there. Choose a **Parent folder** to put a folder inside another one.
* **Each file is in one folder at most.** Any file can go in a folder (images, PDFs and so on), except library icons, which have icon sets.
* **Move files** in **Media > Library** (list view): select them, choose **Move to: folder name** in **Bulk actions** and click Apply. **Remove from folder** takes them out. Or choose the folder on a file's edit screen (the **Folders** box in the sidebar, saved with **Update**, with a link to add a new folder) or in the Media Library pop-up (saved at once).
* **Browse a folder**: the **All folders** filter above the list shows one folder's own files (not those of its sub-folders), or the files in **No folder**. The **Folders** column shows each file's folder.
* Deleting a folder never deletes its files: they simply have no folder, and its sub-folders move up one level.

= Image groups and galleries =

Collect images in groups and show a group on a page as a simple grid of images.

* **Create groups** in **Media > Image Groups**: add, rename and delete them there. The list shows each group's shortcode and how many images it has (click the number to see them in the Media Library).
* **Put images in a group** in **Media > Library** (list view): select images, choose **Add to "group name"** in **Bulk actions** and click Apply. **Remove from "group name"** takes them out again. Or open an image: in the Media Library pop-up, tick its groups under **Image groups** (saved at once); on the image's edit screen, use the **Image Groups** box in the sidebar: untick a group to take the image out, choose one in the dropdown to add it, then click **Update**. The box also links to **Add new image group**.
* One image can be in several groups. Files never move, so image addresses don't change. Deleting a group never deletes its images.
* The Media Library shows an **Image Groups** column and an **All image groups** filter.
* **Show a group** with its shortcode, for example `[wpmt_gallery group="travel"]` (in the block editor, use a **Shortcode** block). The images are shown in a grid, with no links or pop-ups. Options: `columns="3"` (1 to 8; at most 2 on phones), `size="medium"` (any image size, or full), `crop="no"` (keep each image's shape instead of square tiles), `order="oldest"` or `order="title"` (default: newest first), `captions="yes"`, `limit="12"`.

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

On the **Tools** tab, section **Export / import settings**:


* **Export settings** downloads a small .json file with all settings: image sizes (including WordPress' Thumbnail, Medium and Large), General Settings, WebP and Watermark. Images are not included: after importing Watermark settings, upload the watermark image again (or, for a text watermark, click Save Changes once) on the Watermark tab.
* **Import settings** reads such a file. Tick which parts to import; they replace the current settings on this site. Custom sizes that would replace a size of this site's theme or plugins are skipped. Afterwards, use **Regenerate images** if image sizes changed.

= Tools: duplicate images =

Section **Duplicate images** of the **Tools** tab finds images that were uploaded more than once.

* Click **Scan for duplicates** once to check the images already in your Media Library. The scan changes and deletes nothing. New uploads are checked automatically.
* Each group shows the copies of one picture, oldest first, with the file name, size, upload date and **where each copy is used** (the same search as for unused images, below).
* Keep the copy that is used (or the oldest) and click **Delete this copy** on the others. Deleting removes that copy and all its files, and can't be undone. A copy that is used somewhere asks again first.

= Tools: unused images =

Section **Unused images** of the **Tools** tab lists images that are not used anywhere on your site.

* Click **Scan for unused images**. The scan only reads; nothing is changed. It searches: posts, pages and other content (drafts too, plus galleries, reusable blocks and templates), featured images (also WooCommerce product images and galleries), custom fields and page builder data, category and tag images, widgets, theme and plugin settings, profile pictures, and the site logo, icon, header and background. Older versions of an image (other sizes, edited or replaced files) count too.
* The results show how many images are unused and how much disk space they take. Sort them by size, oldest or newest.
* Tick images and click **Delete selected permanently** (the image and all its files), or **Keep selected** for images you use somewhere the scan can't see (a newsletter, social media, another site). Kept images move to the **Kept** list and are never listed as unused; you can remove the mark there.
* Each image is checked again right before it is deleted: if it was put into a post since the scan, it is not deleted.
* Make a backup before deleting. New uploads are listed only after the next scan.

= Tools: leftover files =

Section **Leftover files** of the **Tools** tab finds image files in your uploads folder that no Media Library item owns: old size files left after image sizes changed, WebP copies of deleted images, files of images removed outside WordPress. They take disk space but you can't see them in the Media Library.

* Click **Scan for leftover files**. Only WordPress' year/month folders (for example uploads/2026/12) are scanned, never other plugins' folders, and only image files. Files changed in the last hour are skipped (an upload may be in progress). The scan deletes nothing.
* Each file shows a preview, its folder, size and date, and, when the name matches, the image it probably belonged to.
* Files whose address is still found in your content, custom fields, categories, settings or user profiles are marked **Still linked** and can't be ticked.
* Tick files and click **Delete selected files**. Each file is checked again right before it is deleted. Files that now belong to an image, or are linked, are kept.
* WebP copies made by this plugin or another plugin (photo.jpg.webp, photo.webp) next to a Media Library file are not leftovers and are never listed.

== Installation ==

1. Upload the `wp-media-toolkit` folder to `/wp-content/plugins/`.
2. Activate the plugin on the **Plugins** screen.
3. Go to **Media > Media Toolkit**.

== Frequently Asked Questions ==

= Will my watermarked and WebP images be uploaded to a CDN? =

The plugin uploads nothing: every file stays on your server. With most CDNs (proxy CDNs such as Cloudflare, and pull CDNs such as Bunny CDN) you don't upload anything either: the CDN copies each image the first time a visitor asks for it, exactly as your site shows it. Watermarked images stay watermarked and the WebP copies are copied too, while the protected clean copies are not. After Replace file, a watermark change or Regenerate, purge (clear) the CDN's cache so it shows the new picture. "Offload" plugins that upload files to cloud storage don't work well with this plugin yet. See the **CDN** tab.

= Do folders move my files on the server? =

No. The folders in **Media > Folders** are labels, not real folders on the server, and no file is ever moved.

They are there to organise the Media Library in the admin: in a big library with hundreds of files you can group them (for example "Products", "Blog", "Team photos") and find them quickly with the folder filter.

Why not real folders? Moving a file changes its web address, which would break:

* every image and link already used in your posts and pages;
* the image's sizes and WebP copies;
* its watermark backup, and links from other sites and search engines.

So the plugin works like most Media Library folder plugins: the folder is a label stored in the database, and the file stays in its uploads folder (for example uploads/2026/12/) with the same address forever. Deleting a folder never deletes its files.

= What happens if I deactivate or delete the plugin? =

Your files stay as they are. In particular:

* **Watermarks stay on your images.** To remove them, use **Watermark > Bulk watermark > Remove all watermarks** before you deactivate the plugin: it puts the clean images back.
* WebP copies stay next to your images, but visitors get the JPEG/PNG files again.
* Galleries and icons are no longer shown: the shortcodes `[wpmt_gallery]` and `[wpmt_icon]` appear as plain text on your pages, and Icon blocks show nothing. SVG uploads are turned off (SVG files already uploaded stay).
* Sizes you turned off are made again for new uploads and your custom sizes are no longer made. Thumbnail, Medium and Large keep the values you set, because they are WordPress' own settings. Files already made are kept.
* Upload rules (image quality, large-image limit, allowed types, size checks, file names) go back to WordPress' defaults.
* Folders, image groups and icon sets are kept, in case you install the plugin again.

Deleting the plugin also removes its settings and its scan results (duplicates, unused images, leftover files). The clean copies of watermarked images are kept, so images that still have a watermark can get their clean version back if you install the plugin again.

= I turned on "Add on upload". Why didn't my image get a watermark? =
Open **Media > Library**: a message lists the images you just uploaded that didn't get it, and why. The usual reasons: the image type is not ticked (PNG is off by default, and screenshots are PNG), the image is smaller than the minimum size (300 × 300 px), it is banner-shaped, or its file name contains a skip word such as "logo". The **Watermark** column of the list view shows the reason for every image. After changing a rule, click **Add watermark** under the image, or use **Bulk watermark**.

= Does removing photo data make my images worse? =
No. The picture is not saved again: only the hidden data is cut out of the file, so the image data stays exactly the same. The orientation (so phone photos stay upright) and the color profile (so colors look the same) are kept. The camera details shown in the image details (camera, aperture, ISO...) are still saved by WordPress, because it reads them before the data is removed. Images uploaded before you turned it on keep their data.

= Why doesn't the duplicate scan find two copies of the same photo? =
It finds files that are exactly the same, byte for byte. The same photo saved again (a different size or quality, edited, exported again, or with its photo data removed) is a different file and is not listed. SVG files and the icon library are not checked.

= Can the duplicate list miss a place where an image is used? =
It checks featured images, the content of posts and pages (also older copies of the address), the post an image was uploaded to and the site logo, icon, header and background. Images used by a page builder, a widget, a theme setting or another plugin may not be found. Open the copy and check before you delete it.

= Can "Unused images" list an image that is actually used? =
Yes, in a few cases: images used only in your theme's files or CSS, by plugins that keep their data in their own database tables, or outside this site (newsletters, social media, other sites linking to the file). Mark those **Keep**. When in doubt, open the image (its title opens the edit screen in a new tab) before deleting, and always keep a backup. A match that only looks like the image (for example a field that happens to hold the same number) counts as "used", so the tool errs on the side of keeping.

= Is it safe to delete leftover files? =
The tool only lists files no Media Library item owns and that are not linked in your content, fields or settings, and checks each one again before deleting it. What it can't see: a theme or plugin that builds a file's address in its code, or other sites and emails linking to the file. Make a backup first, and leave files you are unsure about. A file that is still needed and gets deleted shows as a broken image.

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

= My server runs Nginx. How do I protect the clean copies? =

Nginx ignores the .htaccess file the plugin writes. Add this to your site's server block, before other location rules for images (change the path if your uploads folder is elsewhere; the Watermark tab shows the exact rule for your site), then reload Nginx:

`location ^~ /wp-content/uploads/wp-media-toolkit/backups- { deny all; }`

Then click **Test from the web** at the end of **Watermark > Bulk watermark**. Without the rule, the clean copies are still hidden by their secret folder name and the empty index.php files, but anyone who learns an address could open it.

= Can I remove a watermark again? =

Yes. A clean version is always kept (the original upload, or one clean copy). Remove it from one image by excluding it, or from all images with **Bulk watermark > Remove all watermarks**.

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

= 1.1.1 =
* Other plugins' messages and warnings are now also hidden on Media > Library (list and grid), Media > Add New and the edit screen of a media file. The plugin's own messages and WordPress' own messages (for example "Media file updated", upload errors and "Connection lost") still show.

= 1.1.0 =
* New tab **CDN**, marked "Coming soon": a plain guide to CDNs (types, rough costs, what to look for, how to set one up) and what each type means for your watermarked images and WebP copies. Nothing is sent to a CDN yet.
* New FAQ: "Will my watermarked and WebP images be uploaded to a CDN?"

= 1.0.0 =
* First complete release. Same features as 0.35.4; new features will come in the next version.

= 0.35.4 =
* Media > Folders: a clear note that folders are labels in the admin, not real folders on the server, and why files are never moved. Also in the FAQ.
* Other plugins' messages and warnings are now hidden on all of the plugin's screens: Media Toolkit, Media > Folders and Media > Image Groups. This includes messages printed outside WordPress' notice system.

= 0.35.3 =
* Fix: after Replace file, a watermark or Regenerate, the Media Library list and the image's edit screen could still show the old picture from the browser's cache. Previews in the admin now load the new file at once. Addresses inserted into posts are not changed.

= 0.35.2 =
* Fix: after a watermark was added or removed, the Media Library's File size column still showed the size from before (for example 590 KB for a file of 171 KB). The saved sizes now follow the files. For images watermarked earlier, run Watermark > Bulk watermark > Update once.

= 0.35.1 =
* Media Library list: the Image Groups and Folders columns are now narrow like the other columns (they took up most of the row).

= 0.35.0 =
* Finishing pass: no new features. Translations are now loaded from the plugin's languages folder, and a translation template (wp-media-toolkit.pot) is included.
* Help: a new introduction listing every feature, and a FAQ on what happens when you deactivate or delete the plugin.
* Tested with WordPress 7.2.

= 0.34.2 =
* Fixed: "Update all to the current settings" deleted the clean copy of images watermarked before version 0.28.0, after redrawing their watermark. Those images could then no longer have their watermark removed. If it happened to an image, upload it again with **Replace file**.

= 0.34.1 =
* Watermark: after saving the settings, the "Update existing images" link opens Bulk watermark with "Update all to the current settings" already chosen.
* Watermark > Bulk watermark: a divider now separates the bulk run from the "Protection of the clean copies" box, so its buttons aren't mistaken for the bulk run's.

= 0.34.0 =
* New: **Media Library folders**. Create and nest folders in Media > Folders, move files with the bulk action "Move to", choose a file's folder on its edit screen or in the pop-up, and browse a folder with the new filter. Files never move on disk.

= 0.33.1 =
* Image groups: on the image edit screen, the sidebar box now has a dropdown and an "Add new image group" link instead of a text box, and the second groups list under the image is gone.

= 0.33.0 =
* New: **image groups**. Create groups in Media > Image Groups, put images in them from the Media Library (bulk actions, a checkbox list in the image details, a column and a filter), and show a group with `[wpmt_gallery group="slug"]` as a simple grid.

= 0.32.0 =
* Watermark > Settings: sizes larger than 300 px that are left without a watermark are marked in yellow, with a note explaining that visitors can open and save them. The mark follows the boxes as you tick them.

= 0.31.1 =
* New tab **AVIF Conversion**, marked "Coming soon": what is planned and whether your server can make AVIF files. Nothing is converted yet.

= 0.31.0 =
* Watermark: new setting **Full-size original** (off by default) adds the watermark to the photo as uploaded too, which WordPress keeps next to the "-scaled" copy of big photos. One clean copy of it is kept in the protected backups folder; turning the setting off and running Update puts the original back exactly as uploaded.
* Watermark: sizes WordPress makes later from a watermarked original are made again from the clean copy, so they never get two watermarks.
* Watermark: an image too large for the server's memory is now reported (with the memory it needs) instead of stopping the upload.
* Duplicate images: images whose original has a watermark are compared by their clean copy.

= 0.30.0 =
* Watermark: the clean copies of watermarked images are protected from visitors: an empty index.php in every folder (no folder lists) and a .htaccess file that blocks every request (Apache, LiteSpeed). Existing folders are protected automatically.
* Watermark > Bulk watermark: new "Protection of the clean copies" box with the status, "Protect now", "Test from the web", and the rule for Nginx servers.

= 0.29.0 =
* Old size files are no longer left behind: when Regenerate or Replace file gives a size new dimensions (a new file name), the old file is remembered and deleted with its WebP copy when the image is deleted, unless a post, custom field or setting still uses it or another image owns it.
* Files & sizes popup: new "Older size files" list.

= 0.28.0 =
* Fix: with WordPress 7.1+ (HTTPS sites and localhost), images uploaded in the block editor got the watermark only on the main file, not on the sizes made by the browser. The watermark is now added in WordPress' final upload step, to every file. Sizes WordPress adds later for big images get it too. To fix images uploaded before: **Bulk watermark > Update**.
* Watermark backups use much less space: no copy at all for large photos (WordPress' clean original is used), one copy of the main file for other images, never copies of the sizes (made again when needed). Existing backups of sizes are removed the next time an image is watermarked or updated.

= 0.27.0 =
* Tools: find leftover files, image files in the uploads folder that no Media Library item owns (old sizes, stray WebP copies). Shows size, preview and the image a file probably belonged to; delete the ticked files (files still linked on the site can't be deleted).

= 0.26.0 =
* Tools: find unused images. Scan the Media Library, see how much disk space unused images take, and delete the ones you select (each is checked again first) or mark them "Keep".
* Duplicate images: the "where is it used" check now also searches custom fields, page builder data, galleries, categories, widgets, settings and profile pictures.

= 0.25.0 =
* Tools: find duplicate images (the same file uploaded more than once). Each copy shows where it is used, and unneeded copies can be deleted one at a time. The Tools tab now has two sections: Export / import settings and Duplicate images.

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
