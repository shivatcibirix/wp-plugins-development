# WP Media Toolkit: instructions for AI agents and developers

Extra controls for the Media Library, on one screen: **Media > Media Toolkit**, with vertical tabs
(Overview, General Settings, Image Sizes, Watermark, WebP Conversion, SVG & Icons, Tools, Help).

## Status

- **Replace an image file** (roadmap #35, 2026-12-25, version 0.24.0). Owner: **same type only**, **keep old size files**.
  `admin/media-replace.php` (button `wpmt_media_replace_link()` in the action bar slot `wpmt_replace`, Image tools box, grid pop-up field;
  page = `upload.php?page=wpmt&wpmt_replace={ID}` routed in `wpmt_render_page()` to `admin/views/replace.php`; admin-post
  `wpmt_replace_file`, nonce `wpmt_replace_{ID}`; result in a 1-minute per-user transient). `admin/media-replace-run.php`
  `wpmt_replace_attachment()`: same mime (wp_check_filetype_and_ext + getimagesize), then `wp_handle_upload_prefilter` (General Settings
  checks); watermark record cleared (backups deleted only after success), WebP copies deleted; new file moved over the original
  (`original_image` or main), old one renamed `.wpmt-old` for roll-back; `wp_generate_attachment_metadata()` like an upload (our upload
  hooks run, 'create'); watermark/WebP redone if the image had them; `_wp_attachment_backup_sizes` dropped; if the old main name (e.g.
  -scaled) is no longer used, the new main file is copied there so the address shows the new picture. Old files no longer in the
  metadata are kept and listed in post meta `_wpmt_replaced_files` (relative to uploads) for #42. Action `wpmt_file_replaced`.
- **Remove photo metadata on upload** (roadmap #34, 2026-12-25, version 0.23.0): `includes/photo-metadata.php`, settings `strip_meta`
  (off) and `strip_keep_copyright` (on; form sends a hidden 0, old exports = on) in `upload_rules`. Owner asked about quality: **lossless**,
  files are never decoded/re-saved; metadata blocks are cut out. JPEG: drop APP1 (Exif/XMP), APP3-13, APP15, COM, non-ICC APP2 (MPF);
  keep APP0, APP2 ICC_PROFILE, APP14 Adobe; a new minimal big-endian Exif with Orientation (if not 1) and, if kept, Artist + Copyright
  (`wpmt_photo_meta_read_tiff()` / `_build_tiff()`). PNG: drop tEXt/zTXt/iTXt (except author/artist/copyright keywords if kept), eXIf, tIME.
  WebP: drop EXIF/XMP chunks, fix VP8X flags + RIFF size, re-add the minimal EXIF only when VP8X exists. Unknown structure = file
  untouched. `wp_generate_attachment_metadata` prio 6 ('create', or 'update' within 10 min): original_image, main file and sizes;
  temp file + rename; `filesize` in the metadata updated. Idempotent. Not for icons. Algorithm checked with a Python port on hand-built
  JPEG/PNG/WebP files (no PHP CLI here). Possible later: a bulk tool for existing images.
- **Missing alt text report and quick editing** (roadmap #32, 2026-12-25, version 0.22.0): `admin/media-alt.php` + `admin/js/media-alt.js`.
  Column `wpmt_alt` after File (text clamped to 3 lines, or "Missing"; Add/Edit opens a textarea in the cell, Enter saves, Esc cancels;
  AJAX `wpmt_alt_save`, one nonce per screen, `wpmt_capability()` + `edit_post`; empty = `delete_post_meta`). Filter `?wpmt_alt=missing|has`
  (meta NOT EXISTS OR '' / != '', icons excluded by tax_query NOT EXISTS on `WPMT_ICON_TAX`, mime 'image'). `wpmt_alt_stats()` (one SQL
  count, images incl. SVG, no icons, not trashed) feeds the Overview "Alt text" card. Only WordPress' `_wp_attachment_image_alt` is used.
  Possible later: mark an image "decorative" (empty alt on purpose) so it stops counting as missing; grid view.
- **Clean file names, auto title/alt** (roadmap #33, 2026-12-25, version 0.21.0): `includes/upload-names.php`, settings `clean_names`,
  `auto_title`, `auto_alt` in `wpmt_settings['upload_rules']` (off by default; General Settings section "File names, titles and alt text").
  Upload/sideload prefilter prio 20 (after the checks) remembers each original base name in a static list and, if on, renames via
  `wpmt_clean_file_name()` (remove_accents, lowercase, non a-z0-9 -> "-", max 100 chars, empty -> `file-{date}-{time}`). All file types;
  skipped while `wpmt_icons_uploading()`. `add_attachment`: only when the new title matches a remembered name (compared by letters/digits
  only, so an IPTC/EXIF title or a code-made attachment is never touched): readable title (`_` -> space, `-`/`.` too unless between digits,
  first letter upper) and, for images with empty alt, alt = title unless `wpmt_upload_names_is_generic()` (IMG_1234, DSC, PXL, Screenshot,
  WhatsApp Image...: fewer than 3 letters left after dropping digits and generic words). Not checked in core (rule 0): that WordPress' default
  title is the original file name; if it isn't, nothing happens (safe).
- **Bulk actions for selected images** (roadmap #30, 2026-12-25, version 0.20.0): `admin/media-bulk-actions.php` +
  `admin/js/media-bulk-actions.js`. "Media Toolkit" optgroup in `bulk_actions-upload` (nested array; WordPress 5.6+), which also takes
  the watermark Exclude/Allow actions of media-watermark.php. Jobs: regenerate, wm_apply, wm_remove, webp_convert, webp_delete, listed
  only when they can work (`wpmt_media_bulk_list()`). `wpmt_media_bulk_run()` = same checks as the single buttons; not applicable =
  'skipped' with the reason. JS intercepts Apply (#doaction/#doaction2) for our values: one AJAX `wpmt_media_bulk` per image (one nonce
  per screen), progress notice + Stop, rows refreshed via `window.wpmtMediaLibrary.api` (exposed by media-library.js). No JS:
  `handle_bulk_actions-upload` runs in the request for max `WPMT_BULK_TIME_LIMIT` (20 s) and reports images not reached.
- **Watermark image outside the Media Library** (owner, 2026-12-25, version 0.19.0): like the text watermark, the image is
  `uploads/wp-media-toolkit/watermark/image-{12 hex}.png` (setting `image_file`). `admin/watermark-image.php`: the browser reads the chosen
  file (no WordPress media picker), scales it to max 2000 px (smaller if the data URL > 5.5 MB) and posts a PNG data URL in `image_png`;
  `wpmt_watermark_save_data_url()` checks it and `wpmt_watermark_store_png()` re-encodes with GD (also used for `text_png`, max 6000×2000).
  Old setups (`image_id` = Media Library item): `wpmt_watermark_migrate_image()` on `admin_init` copies it once (a failure retries after a
  day, transient `wpmt_wm_migrate_failed`); until then `wpmt_watermark_legacy_image_file()` keeps it working. The item is never deleted; the tab
  links to it as "not used any more" until the next save clears `image_id`. Replaced files are deleted on save. Export leaves out `image_file`.
- **Watermark warnings** (owner, 2026-12-25, version 0.18.0): "Add on upload" was on but images got no watermark, silently.
  `includes/watermark-warnings.php`: `wpmt_watermark_not_ready_message()` (no GD / nothing chosen / image missing / text not created;
  used by the Watermark tab, the Image tools box and the notice) and `wpmt_watermark_note_skip()`, called by `wpmt_watermark_on_generate()`
  for skipped uploads (reasons type/small/banner/name/not_ready only; types that can never get one are ignored), per-user transient
  `wpmt_wm_skipped_{user}` (20 newest, 1 day; parallel uploads may overwrite each other, no lock). `admin/watermark-warnings.php`:
  notices on upload.php + media-new.php: persistent "on but not ready", and the skipped list shown once (images watermarked since are left out).
  Setting `watermark.warn_skipped` (default on; form sends a hidden 0, missing in old exports = on).
- **"Upload Rules" tab renamed "General Settings"** (owner, 2026-12-25, version 0.17.0) and moved to 2nd place, after Overview.
  Only the label, icon and position changed: slug `upload-rules`, files `*upload-rules.php`, `wpmt_settings['upload_rules']`,
  export key, form action and hook `wpmt_upload_rules_saved` keep their old names (saved settings, exported files and links still work).
  Code comments may still say "Upload Rules" = this tab.
- **Turned-off sizes are never created** (owner: "strictly follow the settings", 2026-12-25, version 0.16.2). Medium and Extra Large
  were still created for new uploads although turned off: `intermediate_image_sizes_advanced` only covers the first upload request;
  `wp_update_image_subsizes()` (big uploads finished in a second request, Regenerate, other plugins) uses `wp_get_missing_image_subsizes`,
  which skips that filter. Now `wpmt_image_sizes_skip_disabled()` runs on both filters at priority 9999 (after themes/plugins), plus
  `wpmt_image_sizes_drop_disabled()` on `wp_generate_attachment_metadata` prio 5, 'create' only: deletes a turned-off size's file
  (never one shared with a size that stays on, or the main/original file) and its metadata entry, before watermark (10) and WebP (20).
- **Image Sizes**: built (2026-12-22). Data format and where each value is stored: header of `includes/image-sizes.php`.
  Decisions: "off" = not created on upload + hidden from the editor's size list; existing files are never touched
  (regenerating thumbnails is a possible later feature). WordPress' 4 main sizes are saved in WordPress' own options.
- **Rename a custom size** (roadmap #2): built (2026-12-22). Text field for the name of custom sizes in the sizes
  table, saved with the table. Only `label` changes, never the slug (existing files' metadata is keyed by it);
  an emptied name keeps the old one. Theme/core sizes are not renamable. Version 0.4.0.
- **Upload Rules** (roadmap #3–7): built (2026-12-22). Settings format: header of `includes/upload-rules.php`;
  per-upload checks: `includes/upload-checks.php`. Decisions: separate JPEG and WebP quality (empty = WordPress
  default); types are stored as `blocked_types` so new types are allowed by default, and removed with `upload_mimes`
  plus a clearer message from the upload prefilter; size/dimension checks run on uploads and sideloads, images only;
  max dimensions refuse (never resize); no SVG option. Version bumped to 0.2.0.
- **Media Library columns** (roadmap #8): built (2026-12-22) in `admin/media-columns.php`, styles in
  `admin/css/media-library.css` (loaded on `upload.php` only). Read-only: `_wp_attachment_metadata` `filesize`/`width`/`height`,
  falling back to measuring the file when `filesize` is missing (pre-6.0 uploads); nothing is saved. Scaled images show the
  original's values on a second line. Not sortable (the values are inside serialized metadata). Version 0.3.0.
  The WebP column (#16) is in `admin/media-webp.php`; the watermark column (#20) in `admin/media-watermark.php`.
- **WebP settings and conversion on upload** (roadmap #13): built (2026-12-22). `includes/webp.php` (settings, hooks, stats;
  file and post meta format in its header), `includes/webp-convert.php` (`wpmt_webp_convert_attachment( $id )` returns the
  batch-job result format, so #14 can register it as a job), `admin/webp.php` (save), `admin/views/tabs/webp.php`.
  Decisions: copies next to the files as `{file}.webp` (originals never changed); main/scaled file + every size, not the
  unscaled original; JPEG + PNG only (no GIF); kept only if smaller; runs on `wp_generate_attachment_metadata` (upload and
  regenerate), re-converts a file only if it changed after its copy; copies deleted on `delete_attachment` and when their
  source file is gone; quality = WordPress' WebP quality (Upload Rules setting). Off by default. Edited images (WordPress
  image editor) are not converted until #14. Not served to visitors until #15. Uninstall keeps the files and meta.
  #11 (delete files of turned-off sizes) deletes their WebP copies too. Version 0.6.0.
  Owner's addition (0.7.1): "Sizes to convert" checklist (`full` + every registered size), stored as `skip_sizes` so new
  sizes are converted by default; unticking keeps existing copies. Applied in `wpmt_webp_source_files()`.
- **Convert existing images to WebP** (roadmap #14): built (2026-12-22). WebP tab now has sections `settings` / `convert`
  (`admin/views/parts/webp-settings.php`, `webp-convert.php`; router `admin/views/tabs/webp.php`). Batch job `webp`
  registered in `includes/webp-convert.php`: callback `wpmt_webp_batch_convert()` (mode 'missing' = only missing/outdated
  files, 'all' = `$force`), `mime_types` = the chosen types. Works even when "Convert on upload" is off. After saving the
  settings, the message links to the convert section. Version 0.8.0.
- **Show WebP to visitors** (roadmap #15): built (2026-12-22) in `includes/webp-serve.php`. Setting `webp.serve` (off by
  default) on the WebP Settings section. Output buffer started last on `template_redirect` for front-end HTML only (not admin,
  AJAX, REST, feeds, robots, favicon, non-HTML Content-Type). One regex pass: JPEG/PNG addresses in the uploads folder
  (absolute, protocol-relative, root-relative after a quote/bracket/space/comma/=) get `.webp` when `{file}.webp` exists and
  is not older than the file. `<meta>`/`<link>` tags are skipped (og:image stays JPEG/PNG). Posts are never changed. No
  `<picture>` fallback (all current browsers support WebP); could be added as an option. A plain-text image address in content
  is rewritten too (harmless). Hooks `wpmt_webp_serve`, `wpmt_webp_serve_url`. Version 0.9.0.
  Single "Regenerate" now reports its time and the WebP part (`wpmt_webp_timer()`) and shows a spinner: the owner found it slow
  (GD on the CLI did the same work in ~0.4 s, so the web server may use Imagick; not checked, outside the plugin folder).
- **Export/import settings** (roadmap #9): built (2026-12-23). New **Tools** tab (before Help) `admin/views/tabs/tools.php`;
  handlers + file format in `admin/settings-io.php`; section registry `wpmt_settings_io_sections()` (filter
  `wpmt_settings_io_sections`: label, get, sanitize); whole-section cleaners in `admin/settings-sanitize.php` (also usable by
  future save handlers). Export includes WordPress' own size options with the image_sizes section. Import replaces the ticked
  sections; custom sizes clashing with core/theme sizes are skipped; max 512 KB. Watermark is registered (`wpmt_watermark_export_settings()`).
- **WebP status column and filter** (roadmap #16): built (2026-12-23) in `admin/media-webp.php` (own file, not media-columns.php,
  to keep files small). Column after Dimensions; filter dropdown via `restrict_manage_posts` + `pre_get_posts` (meta EXISTS /
  NOT EXISTS on `_wpmt_has_webp`; "without" limited to the chosen types). Both shown only when WebP is in use. Version 0.10.0.
- **Delete files of turned-off sizes** (roadmap #11): built (2026-12-23). Checkbox `options[delete_off]` in the Regenerate
  images form (greyed out when no size is off; confirm via `data-wpmt-confirm-run`, a generic batch.js feature for any
  risky option). `wpmt_regenerate_image()` runs the regenerate, then `wpmt_cleanup_turned_off_sizes()` (`includes/size-cleanup.php`):
  only `sizes` entries of turned-off sizes; never the main file, `original_image` or a file shared with a size that stays on
  (that entry is just dropped); deletes the file + its `.webp`, removes the entry, updates the WebP record. Owner's safety check:
  a file whose name appears in post content (no revisions/auto-drafts), post meta (except attachment metadata, backup sizes,
  `_wpmt_webp`) or options is kept, entry included, and reported as a note. Batch results may now carry `notes` and
  `bytes_freed` (shown as a list and "Disk space freed"). The single-image Regenerate never deletes. Version 0.11.0.
- **Image library = GD** (owner's decision, 2026-12-23): `includes/image-library.php` puts `WP_Image_Editor_GD` first in
  `wp_image_editors` (priority 99, whole site); Imagick stays as fallback for types GD can't handle. Filter `wpmt_prefer_gd`
  (false = WordPress' order). WebP conversion asks for an editor with `output_mime_type` image/webp, so a GD without WebP
  falls back to Imagick. The watermark draws with GD directly (`includes/watermark-gd.php`): WordPress' editor API can't
  paste one image on another. Version 0.11.1.
- **Watermark** (roadmap #17-#20, owner asked for all at once, 2026-12-23): built, version 0.12.0. Files:
  `includes/watermark.php` (settings format + meta format in its header, skip rules, upload hook prio 10 = before WebP's 20,
  stats), `includes/watermark-apply.php` (apply/restore one image, backups, batch job `watermark` modes add/update/remove),
  `includes/watermark-gd.php` (GD: scale to % of each file's width, max 90% height, per-pixel opacity, temp file + rename),
  `includes/watermark-site.php` (site logo/icon/header/background), `admin/watermark.php` (save + `text_png`),
  `admin/views/parts/watermark-{settings,rules,bulk}.php`, `admin/js/watermark.js`, `admin/media-watermark.php`.
  Key decisions:
  - **Never twice**: the first time a file is watermarked it is copied to `uploads/wp-media-toolkit/backups-{random}/`
    (option `wpmt_backup_dir`, random so originals can't be guessed by URL); every (re)apply draws on that backup.
    Restore = copy back + `touch()` (so old WebP copies count as outdated) + delete backup. Record stores each backup's
    path relative to uploads; `wpmt_watermark_backup_abs()` only accepts `wp-media-toolkit/backups-*` without `..`.
  - **Text watermark without server fonts**: the browser draws it on a canvas (160 px font) and posts a PNG data URL;
    the server checks it (PNG, max 6000×2000, 4 MB), re-encodes with GD, saves `uploads/wp-media-toolkit/watermark/text-{md5}.png`.
    Fonts are common system fonts (Arial, Georgia, Courier, Impact).
  - **Skip rules** (owner: logos, banners, backgrounds), `wpmt_watermark_skip_reason()`: excluded meta, type (PNG off by
    default), site images (custom_logo, site_logo, site_icon, header, background, the watermark image, `_wp_attachment_context`,
    during `wp_ajax_crop-image`), smaller than min W×H (300×300), banner shape (≥ 3:1), file-name words. Becoming a site image
    restores it (`customize_save_after`, `update_option_site_icon/site_logo`); before a Customizer crop the source is restored
    and excluded (WordPress' own nonce checked).
  - Original unscaled file (`original_image`) is never watermarked. Main file and ticked sizes only (`skip_sizes`, thumbnail by default).
  - Upload: only 'create' context, or 'update' within 10 min of upload (WordPress finishing big images later), never during
    our regenerate (`wpmt_regenerate_running()`). Regenerate restores first, regenerates, then re-applies (if still eligible).
  - After files change, `wpmt_watermark_refresh_webp()`: force-converts the image's WebP copies if WebP is on, else deletes
    the copies of the changed files.
  - WordPress' image editor works on the watermarked file (documented in the readme FAQ; not handled).
  - Export leaves out `image_id` and `text_file` (site-specific); after import the tab asks to choose/save again.
  - Uninstall deletes `wpmt_backup_dir` only; images keep backups + meta.
- **SVG uploads and icon library** (roadmap #22): built (2026-12-23), version 0.13.0. Tab `icons` ("SVG & Icons"), sections
  library / sets / transfer / svg (`admin/views/parts/icons-*.php`, `svg-settings.php`). Owner's decisions:
  - Media Library SVG uploads follow WordPress' own folders (year/month setting); **administrators only**
    (`wpmt_svg_capability()`, filter `wpmt_svg_capability`, default `manage_options`); off by default (`svg.enabled`).
  - **Security is a must; refuse when suspect.** `includes/svg-sanitize.php` (scan = refuse; rebuild a NEW DOM from the
    allowlists in `includes/svg-rules.php`). Refused: script/HTML/iframe/object... elements, `on*` attributes, javascript:/
    vbscript:/data: values (except raster `data:image/*` in `<image href>`), any href not `#id`, `url()` not `#id`, @import/
    expression/-moz-binding, xml-stylesheet PI, DOCTYPE with internal subset/ENTITY (standard public SVG DOCTYPE is stripped),
    animations targeting href/on*, .svgz, > 2 MB, > 20,000 elements, depth > 100, empty result. Removed silently: XML decl,
    comments, metadata, foreign namespaces (Inkscape/Illustrator/RDF), `<style>` and `style=""` (safe properties from simple
    `.class`/`#id`/`tag` rules and style="" become presentation attributes, so colors survive), `<a>`/`<switch>` unwrapped.
    Parsing: LIBXML_NONET, no entity expansion, entity loader off on PHP 7. Tested against 27 attacks + real exports.
  - Upload path: `wp_handle_(upload|sideload)_prefilter` prio 5 cleans the temp file in place or sets `error`;
    `wp_check_filetype_and_ext` accepts .svg only if allowed for the user AND the content passes again. Metadata gets
    width/height from the SVG; `image_downsize` returns the SVG scaled (up or down) for every size = previews everywhere.
  - **Icons**: SVG, PNG, JPEG, WebP (owner), max 2 MB. Attachments + private taxonomy `wpmt_icon_set`; files in
    `uploads/wpmt-icons/{set-slug}/` via the `upload_dir` filter while `wpmt_icons_uploading()` is set. Duplicates: WordPress'
    unique file name (owner: "just rename"). Renaming a set / moving icons never moves files. Icons: no sizes, no -scaled,
    no Upload Rules, no watermark (skip reason 'icon'), skipped by Regenerate. Icons are added through `media_handle_sideload()`.
  - Export/import (owner): ZIP with `manifest.json` (format in `admin/icons-io.php`), or any ZIP (folder = set). Entry names
    never become paths; per-file 2 MB read cap, 3,000 icons, 200 MB. Needs ZipArchive. SVG setting goes with Tools export.
  - `[wpmt_icon id|set+name size class title]` (`includes/icons-render.php`): SVG inline, re-sanitized and cached per file
    mtime/size; raster as `<img>`. Results of uploads/imports: per-user transient shown once (`wpmt_icons_render_report()`).
  - Not done (possible later): hiding icons from the Media Library grid; editing SVG colors. Next agreed: block editor icon picker (#26).
- **SVG unique IDs, cleaning report, SVG cleanup** (owner's request after #22, 2026-12-23), version 0.14.0:
  - Owner: rename IDs **at upload** so SVGs never clash. `includes/svg-ids.php`: `wpmt_svg_unique_ids()` gives every ID a new random
    prefix `wm{5 chars}-` (`WPMT_SVG_ID_PREFIX`, never stacked) and renames every reference (`href`/`xlink:href` `#id`, `url(#id)` in any
    attribute, `begin`/`end` timing). Uploads always get a new prefix (same file uploaded twice = different names); the batch keeps an
    existing prefix of ours. Rendering (`wpmt_icon_unique_ids()`): the 2nd, 3rd copy of an icon on a page gets `-2`, `-3`; files without our
    prefix (uploaded before 0.14.0) get `wmi{ID}_` at render time.
  - `wpmt_svg_clean()` (`includes/svg-report.php`) = `wpmt_svg_sanitize()` + unique IDs; used by the upload prefilter, the cleanup tool and
    the batch. `wpmt_svg_sanitize()` now also returns `report` (counts, `wpmt_svg_empty_report()`); `wpmt_svg_report_lines()` makes sentences.
    The report is saved as post meta `_wpmt_svg_report` (`WPMT_SVG_REPORT_META`): the prefilter keeps it by md5 of the clean content until
    `wpmt_svg_metadata()` runs for the new attachment. Shown in the icon upload/import report (`cleaned`) and the attachment details
    (`admin/media-svg.php`, read-only "SVG check").
  - Owner: "tell the admin / small cleanup tool". Section `cleanup` of the SVG & Icons tab (`admin/views/parts/svg-cleanup.php`,
    `admin/svg-cleanup.php`, `admin/js/svg-cleanup.js`): AJAX check of one file or pasted code (saves nothing; previews as `<img>` blob URLs,
    never inline), download/copy, add to a set (`wpmt_icons_add_file()`, cleaned again). Batch job `svg_clean` (modes check/clean): a failing
    file is reported as an error and never changed or deleted; files are replaced with temp file + rename; metadata and report updated.
  - Batch engine: SVG is still excluded unless a job lists `image/svg+xml` in `mime_types`.
  - `[wpmt_icon inline="no"]` prints an SVG as `<img>`. Raster icons use an explicit `<img>` at the exact size (WordPress never enlarges).
- **Overview tab** (roadmap #21): built (2026-12-23), first and default tab, `admin/views/tabs/overview.php`. Cards from live
  counts: images, space saved (WebP flag SUM), % WebP, % watermarked (+ excluded, backups), image sizes. Version 0.12.0.
- **Image Sizes tab sections** (owner's request, 2026-12-22): three sub-tabs (All sizes, Regenerate images, Add a custom size), `?section=sizes|regenerate|add`.
  `admin/views/tabs/image-sizes.php` only routes; the templates are `admin/views/parts/image-sizes-table.php`,
  `regenerate.php`, `image-sizes-add.php`. Add-size errors return to the `add` section; success goes to the table.
  Generic helpers in `admin/admin.php`: `wpmt_render_sections()`, `wpmt_current_section()`, `wpmt_tab_url( $tab, $section )`,
  `wpmt_redirect( $tab, $msg, $section )`. Use the same for later tabs with several parts (WebP, Watermark).
  Forms with `data-wpmt-unsaved` warn before leaving with unsaved changes (admin/js/admin.js). Version 0.5.1.
- **Regenerate images** (roadmap #10): built (2026-12-22). Section "Regenerate images" of the Image Sizes tab
  (`admin/views/parts/regenerate.php`); the "saved" / "size added" messages link to it.
  Logic per image: `includes/regenerate.php` (`wpmt_regenerate_image( $id, array( 'mode' => 'missing'|'all' ) )`).
  'missing' = core `wp_update_image_subsizes()` (its "missing sizes" list is filtered by `wp_get_missing_image_subsizes`, see below); 'all' = drop the to-be-created sizes from the metadata, run the same
  core function, then put back old entries of sizes that weren't re-created. Never deletes files (old files may be in
  post content); turned-off sizes are skipped by core's `intermediate_image_sizes_advanced` filter. The "-scaled" main
  file is not redone. Version 0.5.0.
  Exception: the "Also delete files of turned-off sizes" option (#11, see above). Per-image link is #12 (reuse `wpmt_regenerate_image()`).
- **"Regenerate" on a single image** (roadmap #12): built (2026-12-22) in `admin/media-regenerate.php` +
  `admin/js/media-library.js`. Row action in the Media Library list (`media_row_actions`), images the server can resize,
  users with `wpmt_capability()` + `edit_post`. Always mode 'all' via `wpmt_regenerate_image()`. AJAX
  (`wpmt_regenerate_single`, nonce per image) with an admin-post fallback + notice (`?wpmt_regenerated=`). Not in the
  grid view (possible later: a button on the attachment edit screen). Version 0.7.0.
  Owner (0.15.5): the button didn't say what it does. Label "Regenerate sizes"; `title` tooltip + aria-label from
  `wpmt_media_regenerate_help( $id )` (sizes made again from the uploaded file, turned-off sizes skipped, nothing deleted;
  + "WebP copies made again" when WebP is on, + "watermark is kept" when the image has one).
- **Always-visible action bar** (roadmap #29): built (2026-12-24), version 0.15.0. `admin/media-actions-bar.php` (body class
  `wpmt-actions-bar` on `upload.php`, filter `wpmt_media_actions_bar`), `admin/js/media-actions-bar.js`, styles at the end of
  `admin/css/media-library.css`. Owner's choice: improve Media > Library list view, **not** a separate "All Images" screen
  (keeps WordPress' search/filters/bulk/pagination; a new list would need `WP_List_Table`, a class). CSS makes `.row-actions`
  always visible in the title cell (works without JS); JS moves the `.row-actions` element unchanged into a new
  `tr.wpmt-actions-row` (colspan = all columns) under each row, so core/plugin scripts on the links keep working.
  Links show as buttons (" | " separators hidden with font-size 0), delete/trash red; zebra stripes replaced by white row + blue bar.
  **New buttons: add them with WordPress' `media_row_actions` filter** (like Regenerate); they appear in the bar automatically.
  Grid view unchanged.
- **Single-image watermark/WebP** (roadmap #27, #28, owner asked together with #26 and the edit screen, 2026-12-25), version 0.16.0:
  `admin/media-single-actions.php`. Actions `wm_apply` (label "Update watermark" when applied), `wm_remove`, `webp_convert`
  (always force; "again" label when copies exist), `webp_delete` (`wpmt_webp_delete_attachment()` in includes/webp-convert.php).
  Availability `wpmt_media_single_available()`: user has `wpmt_capability()` + `edit_post`; raster image, not SVG/icon; watermark only
  when `wpmt_watermark_skip_reason()` is '' (same rules as bulk, so bulk "update" never undoes it), watermark chosen, GD; remove always
  when applied; WebP for the WebP tab's chosen types + server support; delete when the flag exists. List: one link per slot
  (`wpmt_wm`, `wpmt_webp`) in the action bar. One nonce per image (`wpmt_media_action_{id}`), AJAX `wpmt_media_action` + admin-post
  fallback. Answers carry `wpmt_media_refresh_parts()`: new slot links, WebP/Watermark column HTML, edit-screen boxes (Regenerate's
  answer too). JS: `admin/js/media-library.js` (now generic: regenerate + actions, list + edit screen; `wpmt_media_library_script()`).
- **Image edit screen** (owner's request, 2026-12-25), version 0.16.0/0.16.1: `admin/attachment-edit.php` + `admin/css/attachment-edit.css`.
  Sidebar 360px (WordPress 280px; >= 851px only) and the side boxes fill it (`#side-sortables` width auto), card boxes, checkerboard
  image frame, cleaner Save box. One box "Image tools" (side; raster images, not SVG/icons, `wpmt_capability()`): sizes created of
  enabled, WebP + watermark status, the **"Don't add a watermark" switch** (actions `wm_exclude`/`wm_include`, AJAX, saves at once,
  confirm when the image has a watermark; the old attachment field is hidden on post.php only, the grid pop-up keeps it), buttons incl.
  Regenerate (`wpmt_media_regenerate_link( $post, 'button' )`) and **Files & sizes**. Container `[data-wpmt-box=tools]`.
  Owner (0.16.1): no files table on the edit screen; it is only in the popup.
- **Files & sizes popup** (owner's request, 2026-12-25), version 0.16.1: `admin/media-files-popup.php` (row action slot `wpmt_files`,
  button helper `wpmt_media_files_link()`, AJAX `wpmt_media_files` with the per-image nonce `wpmt_media_action_{id}`, table + summary
  HTML). Loaded on open (list stays fast). JS: native `<dialog>` in `admin/js/media-library.js` (close ×, Esc, click outside); styles
  at the end of `admin/css/media-library.css`. No-JS fallback: the link opens the edit screen.
- **Icon block** (roadmap #26), version 0.16.0: `includes/icon-block.php` (register `wpmt/icon`, dynamic, render via `wpmt_icon_html()`,
  wrapper `get_block_wrapper_attributes()` + `is-justified-{left|center|right}`), `includes/icon-block-rest.php` (GET `wpmt/v1/icon-sets`,
  `wpmt/v1/icons?search&set&page`, 60/page, `edit_posts`), `admin/js/icon-block.js` (no build; attributes iconId, size 8-512 default 48,
  label, justify, url, newTab; supports color text/background, spacing; picker modal with previews as `<img>`; ServerSideRender preview),
  `public/css/icon-block.css` (block style), `admin/css/icon-block-editor.css` (picker; also enqueued on `enqueue_block_editor_assets`
  because the modal is outside the canvas). Only icon-library attachments render (`wpmt_icon_html()` checks the taxonomy).
  Possible later: inline icons inside text (a format button).
- **Batch engine** (`admin/batch.php`, `admin/js/batch.js`): reusable for WebP and watermark. Register a job with the
  `wpmt_batch_jobs` filter (callback per image returns `status` done/skipped/error + `message`, optional `notes` (string[])
  and `bytes_freed`; options sanitizer). A ticked option with `data-wpmt-confirm-run="question"` asks before starting.
  Then add a `<form class="wpmt-batch" data-job="slug" data-total="N">` with `options[...]` fields and the shared
  buttons/progress template. Each request handles images with ID > `after` (no stored state),
  max 10 images or 15 s per request. Trashed attachments are excluded, and SVG unless the job's `mime_types` lists `image/svg+xml`. Stop + Continue (resume from last ID).
  Optional `mime_types` in the job definition limits the images (count and batches). Buttons + progress markup are shared:
  set `$wpmt_batch_start_label` and `$wpmt_batch_progress_label`, then require `admin/views/parts/batch-controls.php`.

## Tracking per image (decided with the owner, 2026-12-22): post meta, no custom table

- Generated sizes: WordPress' own `_wp_attachment_metadata['sizes']`; don't duplicate it.
- WebP and watermark: one post meta per feature on each attachment, holding per-size details
  (WebP: file + bytes saved; watermark: date + path of the backup of the original, so it is never applied
  twice and can be removed), plus a simple yes/no flag meta per feature for fast counts and Media Library filters.
- Consider a custom table only for very large libraries or a full history log, and ask first.

## Hooks

| Hook | Type | Where |
|---|---|---|
| `wpmt_capability` | filter | Capability for all screens/actions (default `manage_options`). |
| `wpmt_tabs` | filter | Add/remove tabs. Render a custom tab with action `wpmt_render_tab_{slug}`. |
| `wpmt_admin_messages` | filter | Messages shown after actions (`?wpmt_msg=code`): `array( type, text [, link text, link URL] )`. |
| `wpmt_image_sizes_list` | filter | Sizes listed on the Image Sizes tab. |
| `wpmt_image_sizes_saved` | action | After the sizes table is saved. |
| `wpmt_upload_rules_saved` | action | After the Upload Rules are saved. |
| `wpmt_upload_check_error` | filter | Error for an uploaded image (`''` = accepted). Return `''` to let a file through. |
| `wpmt_webp_settings_saved` | action | After the WebP settings are saved. |
| `wpmt_watermark_settings_saved` | action | After the Watermark settings are saved. |
| `wpmt_svg_capability` | filter | Capability to upload SVG files and SVG icons (default `manage_options`). |
| `[wpmt_icon]` | shortcode | Show an icon: `id`, or `set` + `name`; `size`, `class`, `title`, `inline="no"` (SVG as `<img>`). |
| `wpmt_prefer_gd` | filter | Return false to let WordPress prefer Imagick again (default: GD first). |
| `wpmt_webp_serve` | filter | Return false to keep the original image addresses on this page. |
| `wpmt_webp_serve_url` | filter | The WebP address replacing one image address (return the original to keep it). |
| `wpmt_settings_io_sections` | filter | Settings sections in export/import: `key => array( label, get, sanitize )`. |
| `wpmt_settings_imported` | action | After an import: `( $imported_keys, $file_data )`. |
| `wpmt_media_actions_bar` | filter | Return false to keep WordPress' hover links in the Media Library list (default: always-visible bar). |
| `wpmt_file_replaced` | action | After an image's file was replaced: `( $attachment_id, $kept_old_files )`. |
| `wpmt_batch_jobs` | filter | Register batch jobs (see Batch engine above). |
| `wpmt_batch_size` | filter | Max images per batch request (default 10), per job. |
| `wpmt_batch_time_limit` | filter | Seconds one batch request may run before handing back (default 15), per job. |

**Feature list, complexity and order: [docs/roadmap.md](docs/roadmap.md).** The owner works on one feature per chat.

## Owner's rules (apply to all of the owner's plugins)

0. **Work only inside this plugin's folder** (`wp-content/plugins/wp-media-toolkit/`). Don't read, search or change
   anything outside it: not other plugins, WordPress core, themes or uploads. If something outside seems needed, ask the owner.

1. **Procedural PHP only**, no classes. Functions start with `wpmt_`, constants with `WPMT_`.
2. **Developer friendly**: simple structure, a comment block at the top of every file, small files (split big code into chunks).
3. **Ready for the WordPress.org repository** (coding standards, i18n with text domain `wp-media-toolkit`),
   but distributed through a **private repository**.
4. **Security**: sanitize input, escape output, nonce + `current_user_can( wpmt_capability() )` on every action,
   `$wpdb->prepare()` for queries with values.
5. **readme.txt is visible in the admin** as the **last** menu item / tab (Help). Keep it up to date.
6. **Assets are split**: `admin/css`, `admin/js` for the admin; `public/css`, `public/js` for the front end.
7. **Hide other plugins' notices** on the plugin's own screens (`wpmt_hide_other_notices()`).
8. Build one feature at a time; the owner decides what comes next.
