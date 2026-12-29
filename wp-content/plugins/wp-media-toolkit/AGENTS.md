# WP Media Toolkit: instructions for AI agents and developers

Extra controls for the Media Library, on one screen: **Media > Media Toolkit**, with vertical tabs
(Overview, General Settings, Image Sizes, Watermark, WebP Conversion, AVIF Conversion and CDN (both "Coming soon"), SVG & Icons, Tools, Help).
Tools has four sections: Export / import settings, Duplicate images, Unused images, Leftover files. WordPress' own screens
Media > Folders and Media > Image Groups belong to the plugin too.

> **✅ Complete (owner, 2026-12-29): version 1.0.0 is finished (same code as 0.35.4). New features belong to the next version, when the owner starts it.**
> Until then only fixes. The open roadmap item (#38 AVIF conversion) and the "possible later" ideas are candidates for the next version.
> 1.1.0 (owner, 2026-12-29): CDN tab "Coming soon" with a guide (#44); CDN features only when the owner asks.
>
> **Finishing (owner, 2026-12-28): do not add new features until the owner asks for one.** Only fixes, tests, polish and release
> readiness. "Possible later" notes below are ideas, not tasks.

## Status

- **CDN tab, "Coming soon"** (roadmap #44, owner 2026-12-29, version 1.1.0). Owner asked whether watermarked and WebP images are
  uploaded to a CDN, doesn't know CDNs yet, and asked for an empty tab marked "Coming soon" that explains everything. Tab `cdn` after
  AVIF (`admin/views/tabs/cdn.php`: what a CDN is, the short answer, table of types proxy/pull/image CDN/offload with rough 2026
  prices; `admin/views/parts/cdn-guide.php`: what to look for, setup steps, notes with this plugin, ideas for later; a read-only
  localhost/private-address note). Nothing saved, no remote requests. Short answer: the plugin uploads nothing; proxy and pull CDNs
  copy what visitors get (watermarked files, `.webp` copies; backups are denied), purge after Replace file / watermark / Regenerate
  (same address); offload plugins don't fit (our `.webp` not in the metadata, later changes not re-uploaded, "remove local files"
  breaks most features). Full guide and developer ideas (CDN address in the WebP output buffer, `?v=` on the front end, purge API
  = remote requests: ask first): [docs/cdn.md](docs/cdn.md). Readme: section "CDN (coming soon)" + FAQ.

- **Other plugins' notices hidden on every plugin screen** (owner 2026-12-28, version 0.35.4). `wpmt_is_quiet_screen()` (admin/admin.php)
  = our page + edit-tags/term screens of `wpmt_group`/`wpmt_folder`. `wpmt_hide_other_notices()` now on those, at `in_admin_header`
  PHP_INT_MAX (was 1000). CSS safety net `admin/css/quiet-screens.css` (body class `wpmt-quiet`) for messages echoed outside the
  notice hooks or added by scripts: hides non-inline `.notice`/`div.error`/`div.updated`/`.update-nag` except `.wpmt-msg` and
  WordPress' `#message` / `#ajax-response` on the term screens. **Our own non-inline messages on these screens need class `wpmt-msg`**
  (admin.php message box, views/replace.php).
  **Extended (owner 2026-12-29, version 1.1.1)** to Media > Library (`upload`, list + grid), Media > Add New (`media`) and the media
  edit screen (`post` + post_type `attachment`; normal post screens untouched). Our own `admin_notices` callbacks on those screens
  are kept: `wpmt_own_notice_callbacks()` collects every callback named `wpmt_*` before `remove_all_actions()` and re-adds it with
  its priority. All of them (folders/groups/bulk/regenerate/single-action/watermark bulk notices, watermark warnings, the JS bulk
  progress box) now carry `wpmt-msg`. CSS keeps WordPress' own messages there: `#message`, `.hide-if-js` (grid needs JS),
  `#notice` / `#lost-connection-notice` / `#local-storage-notice` (edit screen), `#media-upload-error .notice` and
  `#media-items div.error` (upload errors, incl. our upload rules). WordPress core's own nags (update, etc.) are removed there too,
  as on our screens. Tests: scratchpad `quiet/t.php` (PHP), `quiet2/t.html` (CSS in headless Chrome).
  Same version: owner asked for a note so no admin is confused about folders, full width above both columns (edit-tags.php has no
  hook there): after removing the notices, `wpmt_hide_other_notices()` adds `wpmt_quiet_screen_notices()` = action
  `wpmt_screen_notices( $screen )` for our own top-of-screen notes (non-inline + `wpmt-msg`: WordPress' common.js moves them under
  `.wp-header-end`). `wpmt_folders_note()` (admin/folders.php, edit-tags list of `wpmt_folder` only): "labels, not real folders on the server", files never move, why (addresses would
  break: posts, sizes/WebP, watermark backup, outside links). Readme: Folders section + FAQ "Do folders move my files on the server?".

- **Fresh previews in the admin** (owner 2026-12-28, version 0.35.3): after Replace file the list showed the old thumbnail (browser
  cache; same address). `admin/media-cache-bust.php`: on `current_screen` = upload.php, attachment post.php or our page, filters
  `wp_get_attachment_image_src` and `wp_calculate_image_srcset` (99) add `?v={filemtime}` via `wpmt_cache_bust_url()` (uploads
  addresses only, none with a query, file must exist). Never on the front end, AJAX (media pop-up/editors insert addresses into
  posts) or `wp_get_attachment_url()` (the "File URL" field). The Files & sizes popup (AJAX) calls `wpmt_cache_bust_url()` itself.
  Visitors' browsers may still show a cached old picture until their cache expires (address unchanged on purpose).

- **Bug fixed: file sizes after a watermark** (owner's site 2026-12-28, version 0.35.2). The metadata `filesize` (main file and
  each size; read by the File size column, admin/media-columns.php) kept the value from before the watermark (1.jpg: 590 KB saved,
  171 KB on disk). includes/watermark-apply.php: `wpmt_watermark_filesizes( $metadata, $dir )` re-measures entries that have a
  `filesize` (none added for pre-6.0 metadata); `wpmt_watermark_sync_filesizes( $id )` saves it only if something changed. Called at
  the end of `wpmt_watermark_apply()` when files changed and it read the metadata itself (`$standalone`: bulk, single, regenerate,
  replace) and of `wpmt_watermark_restore()`. Upload: `wpmt_watermark_on_generate()` returns the corrected metadata (core saves the
  filter result in 'create' and both 'update' paths), so apply never writes the metadata during the filter. Images watermarked
  before: Bulk watermark > Update. Test: scratchpad `orig/test.php` "file sizes in the metadata follow the files".

- **Narrow Image Groups / Folders columns** (owner 2026-12-28, version 0.35.1). WordPress gives taxonomy columns
  (`column-taxonomy-wpmt_group`, `column-taxonomy-wpmt_folder`) no width, so they took the free space. admin/css/media-library.css:
  10% (fallback) and 110px (like WebP/Watermark) on screens >= 783px, like the other compact columns.

- **Finishing pass** (2026-12-28, version 0.35.0). Release review, no new features: all PHP/JS lint clean; every file has a header
  comment + ABSPATH guard; no debug code; every admin-post/AJAX handler checked for nonce + capability (some via helpers:
  `wpmt_media_files_supported()`, `wpmt_media_can_regenerate()`, `wpmt_media_single_available()`); SQL with values prepared (fragments
  from `wpmt_usage_like_files()` / `wpmt_batch_images_where()` are prepared there, sort orders from fixed lists); no translated string
  before `init`. Added: `wpmt_load_textdomain()` (includes/functions.php, `init` prio 0; the plugin is not on WordPress.org, so its
  `languages/` folder must be loaded by itself) and `languages/wp-media-toolkit.pot` (made by a tokenizer script, no WP-CLI here:
  regenerate it after text changes). Readme: new intro (all features), "Tested up to: 7.2", FAQ "What happens if I deactivate or
  delete the plugin?" (watermarks stay: remove them first; shortcodes show as text; settings/scan results removed, user data kept).
  Plugin header description updated. Still empty (owner to fill): Author, Plugin URI, readme Contributors.

- **Bug fixed: Update deleted pre-0.28.0 backups** (found on the owner's site 2026-12-28, version 0.34.2). Images 89/90 (`1.jpg`,
  `2.jpg`, watermarked 2026-12-25) had the old record format (main file's backup inside `files[main]`). The apply loop replaces each
  entry with `array( 'time' )`, so `wpmt_watermark_lean_record()` no longer saw the backup and deleted it (it deletes every backup of
  `$ctx['record']` except the kept one). Since 0.28.0. Now lean_record also looks in `$ctx['record']` (the record before the run).
  Test: scratchpad `orig/test.php` "record made before 0.28.0" (fails on the old code). The two images lost their clean copies (no
  copy anywhere; uploads not in git): the owner must re-upload them with Replace file.

- **Bulk watermark: clearer after saving** (owner 2026-12-28, version 0.34.1). The owner ticked "Full-size original" but the bulk
  run never happened (default option was Add, and "Test from the web" in the Protection box was clicked instead of Start). Now the
  `watermark_saved` message links "Update existing images" to the bulk section with `?wpmt_mode=update` (not `mode`: WordPress' Media
  Library uses that for list/grid), which pre-selects that option and shows an info note; `<hr class="wpmt-divider">` before the
  Protection box (admin/views/parts/watermark-bulk.php).

- **Media Library folders** (roadmap #25, owner 2026-12-28: very simple like image groups; version 0.34.0). `includes/folders.php`:
  hierarchical taxonomy `wpmt_folder` (`WPMT_FOLDER_TAX`), same settings as groups (not public, no rewrite, `show_ui` + admin column,
  query_var admin only, generic count, caps = `wpmt_capability()`), `meta_box_cb` = `wpmt_folders_meta_box`. **One folder per file**
  (`wpmt_folder_set()` replaces; 0 = none). Any attachment except library icons (`wpmt_folder_can_hold()`). `wpmt_folders_tree()`
  (tree order, by name, depth; a missing parent = top level), `wpmt_folder_label()` ("— — Sub"), `wpmt_folder_of()`.
  `admin/folders.php`: own filter `<select name="wpmt_folder">` (All / "No folder" = `__none` / indented folders with counts);
  `pre_get_posts` on upload.php's main query turns the query var into our tax query with **`include_children` false** (WordPress would
  include sub-folders) or NOT EXISTS, and clears the var (column/count links use the same var, so they behave the same). Bulk
  actions `wpmt_folder_move-{ID}` (0 = remove) in a "Folders" menu group (max 100), message `?wpmt_folder_moved&done&skipped`.
  Media > Folders: intro (`wpmt_folder_pre_add_form`), no Description column, count column "Files". `admin/folders-box.php`: edit
  screen box = dropdown `wpmt_folder_id` + "+ Add new folder" link (nonce `wpmt_folders_box_{ID}`, saved on `edit_attachment`);
  pop-up field `attachments[ID][wpmt_folder_id]` (never the taxonomy name: core's compat save would create terms from it), not on
  post.php. Files never move; deleting a folder = WordPress' behaviour (children move up, files keep no folder). Uninstall keeps the
  folders. Tested with stubs. Owner (2026-12-28): **keep folders as they are, no more folder features** (no grid-view filter, upload into a folder, drag & drop).

- **Image groups and galleries** (roadmap #31, owner 2026-12-28: "very simple", no modal box, slider or lightbox; version 0.33.0).
  `includes/groups.php`: taxonomy `wpmt_group` (`WPMT_GROUP_TAX`) on attachments, flat, `public` false (so WordPress' own
  comma-separated slug field in the image details is not shown), `publicly_queryable`/`rewrite` false (no front-end addresses),
  `show_ui` + `show_admin_column` (WordPress adds **Media > Image Groups** = edit-tags.php and the list column), `query_var`
  `wpmt_group` (admin only: list filter + count links), `_update_generic_term_count` (images are 'inherit'), all four term caps =
  `wpmt_capability()`. Helpers `wpmt_groups_all()`, `wpmt_group_find()` (slug, ID or name), `wpmt_group_can_hold()` (images, not
  library icons). `admin/groups.php`: filter dropdown (`wp_dropdown_categories`, value slug); bulk actions `wpmt_group_add-{ID}` /
  `wpmt_group_remove-{ID}` in two menu groups (max `WPMT_GROUP_BULK_MAX` 100 groups; no JS, normal `handle_bulk_actions-upload`,
  message via `?wpmt_group_do&term&done&skipped`); details field = one checkbox per group named `attachments[ID][wpmt_groups][TERM]`
  (the grid pop-up keeps one value per field name, so no `[]`) + hidden `wpmt_groups_field` (so "none ticked" saves); only existing
  terms are saved. Media > Image Groups: intro text (`wpmt_group_pre_add_form`), Description column replaced by Shortcode, count
  column renamed Images. Owner (0.33.1): on the image edit screen only one control, in the sidebar: taxonomy `meta_box_cb` =
  `wpmt_groups_meta_box()` (`admin/groups-box.php`: current groups ticked (`wpmt_groups_keep[]`, untick = out), dropdown
  `wpmt_group_add` of the other groups, "+ Add new image group" link; nonce `wpmt_groups_box_{ID}`, saved on `edit_attachment`
  with Update); the details checkboxes are skipped on post.php (`$pagenow`), kept in the grid pop-up. `includes/gallery.php`: `[wpmt_gallery group columns size crop order captions limit]`, `get_posts` of
  'inherit' images in the group (max 500), `wp_get_attachment_image()` in `<figure>`s, no links; `public/css/gallery.css` (CSS grid,
  `--wpmt-gallery-columns`, square tiles unless crop="no", 2 columns under 600 px) enqueued only when a gallery renders. Unknown
  group = a note for editors, nothing for visitors. Uninstall keeps the groups (like icon sets). Tested with stubs + headless Chrome
  (layout). Possible later (only if the owner asks): a block with a group dropdown, grid-view filter, drag order.

- **Warn about unticked large sizes** (roadmap #41, owner 2026-12-28: 300 px is fine, version 0.32.0). Watermark > Settings > Sizes:
  `wpmt_watermark_size_is_large( $slug, $size )` (includes/watermark.php): the main image ('full') always; a size turned on in Image
  Sizes whose larger side (width or height, 0 = auto) is above 300 px (filter `wpmt_watermark_warn_px`); turned-off sizes never.
  Large cards get class `is-large` and a label "No watermark: large enough to be saved and reused" (`.wpmt-card-warn`); a yellow inline
  notice `.wpmt-size-warning` follows the grid. PHP renders the first state (`.is-hidden`); CSS `:has()` rules in admin.css switch both
  live when a box changes (no JS). Checked in headless Chrome. Not shown elsewhere (e.g. Overview) yet.

- **AVIF tab, "Coming soon"** (roadmap #38, owner 2026-12-28, version 0.31.1). Owner thought most browsers can't show AVIF yet
  (not so: Chrome, Edge 121+, Firefox 93+, Safari 16+ do; the real limits are server support and slow encoding) and asked for the tab in
  the main menu marked "Coming soon". Tab `avif` after WebP (`admin/views/tabs/avif.php`): plan + read-only server check (GD
  `imageavif` + `gd_info()['AVIF Support']`, Imagick `queryFormats('AVIF')`, `wp_image_editor_supports( image/avif )`). Nothing saved.
  Tabs may now have a `badge` (short text next to the label, `.wpmt-tab-badge`, rendered in `admin/views/page.php`). When AVIF is
  built: remove the badge, reuse the WebP code (copies `{file}.avif`, batch job, serving with a fallback; leftovers already know `.avif`).

- **Watermark the full-size original** (roadmap #40, built 2026-12-28, version 0.31.0). Owner: setting **off by default**
  (`watermark.original`, checkbox "Full-size original" under Sizes, `wm[original]`). `wpmt_watermark_target_files()` adds
  `original_image` **last** (type must be a chosen one). Right before its first watermark, `wpmt_watermark_apply()` copies it into the
  protected backups folder: record `source` => backup, bytes, **`of`** (file name the backup is a clean copy of; set for the main
  file's backup too since 0.31.0; records without `of` = the main file's, `wpmt_watermark_source_is_original()`).
  `wpmt_watermark_clean_context()`: new `original_file`, `original_name`, `original_marked`; `original` = the CLEAN original (the backup
  when the original is marked, '' when marked without a backup) and `backup` is always '' for big photos. `wpmt_watermark_clean_copy()`:
  the original's clean copy = the backup; **distrust rule**: while the original is marked, a size without a watermark (WordPress made it
  later from the watermarked original, e.g. 'update' within 10 min) is remade from the backup instead of being trusted, so never two
  watermarks. `wpmt_watermark_lean_record()` keeps the original's backup only while the original is marked (setting off + Update = original
  restored byte for byte, backup deleted). Replace file no longer deletes a backup the new picture's record uses (same path).
  `wpmt_dup_source_file()` uses the backup for every watermarked image. GD memory check `wpmt_watermark_gd_memory_problem()` before
  loading (≈ w×h×5×1.5 + 2× file size vs `memory_limit`; -1 = no check): an error per file instead of a fatal error during an upload.
  Tested with stubs and real GD images in a scratch folder (watermark strength measured per file, a control for the double watermark,
  setting off/on, Remove all, old records without `of`, memory check). Not tested in a real upload yet.

- **Protect the watermark backups** (roadmap #39, built 2026-12-28, version 0.30.0). Owner's question: can visitors get the clean
  images? Yes on servers with folder listings (WAMP: `Options +Indexes`; its `AllowOverride All` makes .htaccess work).
  `includes/watermark-protect.php`: `wpmt_watermark_protect_path( $dir )` writes `index.php` ("Silence is golden") in the folder and every
  parent up to `uploads/wp-media-toolkit/` (whose listing would show the secret `backups-{random}` name) and the deny-all `.htaccess`
  (Apache 2.4 `Require all denied` + 2.2 `Deny from all`, inside IfModule) in the backups root only (the `watermark/` folder must stay
  public: the admin preview loads it). Called in `wpmt_watermark_apply()` right after `wp_mkdir_p()` and before the clean copy is written.
  Existing folders: `wpmt_watermark_protect_existing()` on `admin_init` (admins only) once per `WPMT_BACKUP_PROTECT_VERSION` (option
  `wpmt_backup_protected`, retried while a write fails). `wpmt_watermark_protect_status()` (exists, index in every folder, htaccess,
  server from WordPress' `$is_apache`/`$is_nginx`/`$is_IIS` globals). `admin/watermark-protect.php` + box
  `admin/views/parts/watermark-protect.php` at the end of the Bulk watermark section: "Protect now" (shown when something is missing)
  and **"Test from the web"**. The owner had not answered whether to add a self-check, so it is **on demand only** (a button, never
  automatic): writes `wpmt-check-{random}.txt` in the backups root, `wp_remote_get()` to the site itself (`https_local_ssl_verify`, no
  redirects, 10 s), then deletes it; also fetches `uploads/wp-media-toolkit/` to see if the backups name is listed. Result in option
  `wpmt_backup_check` (`file`/`list` = blocked|open|error, HTTP code, error). Nginx: rule from `wpmt_watermark_protect_nginx_rule()`
  (`location ^~ {uploads path}/wp-media-toolkit/backups- { deny all; }`) in the box and the readme FAQ; IIS: a short note. Uninstall
  deletes both options (the files stay with the backups). Tested with stubs in a scratch folder; the real test is the button.

- **Delete old size files with the image** (roadmap #42, owner agreed 2026-12-25, built 2026-12-28, version 0.29.0).
  `includes/replaced-files.php` (always loaded: images are also deleted from REST/the block editor). The list is post meta
  `_wpmt_replaced_files` (`WPMT_REPLACED_FILES_META`, constant moved here from admin/media-replace-run.php), paths relative to uploads.
  Filled by `wpmt_replaced_after_regenerate( $id, $old_sizes )` at the end of `wpmt_regenerate_all_sizes()` ('all' mode only; 'missing'
  never renames) and by Replace file through `wpmt_replaced_remember()` (drops entries that are current files again, missing or unsafe).
  `delete_attachment` (fires before core deletes meta and files): each listed file not part of the image now is deleted with
  `{file}.webp` via `wp_delete_file_from_directory( ..., uploads basedir )`, unless `wpmt_cleanup_files_in_use()` finds its name (#11 check,
  bare name = errs on keeping) or `wpmt_replaced_owned_by_other()` (another attachment's main/metadata/list has the same path).
  `wpmt_cleanup_files_in_use()` now also ignores `_wpmt_watermark` and `_wpmt_replaced_files` (the image's own records).
  Action `wpmt_replaced_files_deleted( $id, $deleted, $kept )`. Files & sizes popup lists them ("Older size files",
  `wpmt_attachment_old_files_html()`). Not done: files orphaned before 0.29.0 (no record; Tools > Leftover files finds them); kept files
  become leftovers after the delete. Tested with stubs and a scratch uploads folder (no real site data touched).

- **Watermark: WordPress 7.1+ browser-made sizes + lean backup** (owner, 2026-12-25, version 0.28.0).
  Bug found on the owner's site (WP 7.2, localhost): with client-side media processing (`wp_is_client_side_media_processing_enabled()`:
  HTTPS or localhost) the block editor uploads the image with `generate_sub_sizes=false` (core adds `__return_empty_array` to
  `intermediate_image_sizes_advanced` at 100 during that request), so 'create' had no sizes; the browser sideloads the sizes (made from
  its clean copy) and `finalize_item()` runs `wp_generate_attachment_metadata` with 'update'; our hook skipped 'update' because the flag
  was set. Now: 'create' with that core filter present = do nothing (wait); 'update' within 10 min = `wpmt_watermark_apply( ..., $only_new
  = true )` (files without a watermark yet; also fixes sizes WordPress adds later for big images). The browser only makes sizes from
  `missing_image_sizes` = `wp_get_missing_image_subsizes()` (our prio 9999 filter), so turned-off sizes stay off.
  Lean backup (owner: no copies of every size): `includes/watermark-clean.php`. Clean source = `original_image` when present (not
  watermarked unless setting `original`, #40 0.31.0; no backup), else ONE backup of the main file (record `source` => backup, bytes), made right before the main file's first
  watermark. Sizes are never copied: `wpmt_watermark_clean_copy()` returns the file itself when it has no watermark yet, else remakes it
  (`wpmt_watermark_remake()`: `wp_get_image_editor()`, `maybe_exif_rotate()`, resize to the metadata size with the registered crop or
  auto-crop by shape, save to a temp file with `image_editor_output_format` emptied at 999 so the type never changes). Main file with an
  original but no backup = remade from the original at the metadata width/height. Record `files` => name => `time` only. Pre-0.28.0
  records (`files` => name => `backup`, `bytes`) still work (Update deleted their backup until the 0.34.2 fix); `wpmt_watermark_lean_record()` keeps only the main backup (none if an
  original exists) on the next run. Flag `_wpmt_watermarked` = bytes of the backup (0 with an original). `wpmt_watermark_record_backups()`
  is used by delete, Replace file and the rest; `wpmt_watermark_source_backup()` by duplicates and the legacy watermark image.
  Tested with WordPress loaded (scratch folder only): remake 768×432 + thumbnail crop 150×150 + stamp OK. Not tested yet: a full upload
  in the browser; images uploaded before need Bulk watermark > Update.

- **Find leftover files** (roadmap #43, 2026-12-25, version 0.27.0). Section `leftovers` of the Tools tab (`admin/views/parts/tools-leftovers.php`).
  `admin/leftovers.php`: folders = uploads root (only if some `_wp_attached_file` has no "/") + `YYYY/MM` (no other folders, no
  sub-folders); image extensions only (`WPMT_LEFTOVER_EXTENSIONS`), no hidden files, nothing changed in the last hour. Owned = every
  `wpmt_usage_files()` name of every attachment whose `_wp_attached_file` contains the folder (any status; generous match) plus
  `{name}.webp/.avif` and `{stem}.webp/.avif` (other plugins' copies). **Batch engine extended**: a job may give `items`
  (fn( $after, $limit ): int[] numbered from 1) and `label` (fn( $item ): string) instead of images (`wpmt_batch_item_label()`); job
  `leftovers` = one folder per item. Results in option `wpmt_leftovers` (autoload no; per folder: time + files name => [bytes, mtime,
  likely owner ID from `wpmt_leftover_base()`]), max `WPMT_LEFTOVER_MAX` 10,000 (`capped`). `admin/leftovers-delete.php`:
  `wpmt_leftover_references()` (file path LIKE, plain + JSON-escaped, in post_content (no revisions), postmeta (not attachment-meta keys),
  termmeta, options (not transients/`wpmt_*`), usermeta) = "Still linked", checkbox disabled (computed per page, 25 per page). admin-post
  `wpmt_leftovers_action` (nonce `wpmt_leftovers_action`, max 100): posted name must be in the saved results, `wpmt_leftover_safe_path()`
  (strict pattern, realpath inside uploads), owned again = kept + forgotten, linked = kept, then `wp_delete_file()`; message with counts and
  bytes freed. Uninstall deletes the option. admin.js "Select all" now skips disabled boxes. Files in `_wpmt_replaced_files` count as
  owned here (#42 deletes them with their image).

- **Find unused images** (roadmap #36, 2026-12-25, version 0.26.0). Section `unused` of the Tools tab (`admin/views/parts/tools-unused.php`).
  Shared usage check `admin/usage.php` `wpmt_usage_find( $id )` (sentences; empty = unused), also used by duplicates now. Searches
  (all LIKE needles prepared; an unrelated match = "used", never the reverse): `_thumbnail_id`; post_content of every type except
  revision/attachment, not trash/auto-draft (drafts count): `wp-image-{ID}"`/space, `"id":{ID},`/`}`, `"mediaId":{ID}`, every file of the
  image (`wpmt_usage_files()`: main, original_image, sizes, `_wp_attachment_backup_sizes`, `_wpmt_replaced_files`) as `/{rel path}`, plain
  and JSON-escaped; gallery shortcode `ids`/`include` and old gallery block `"ids":[...]` (PHP regex on candidates); a `[gallery]` without
  ids/include/id in the parent post; postmeta of other posts (file paths, non-underscore key = ID e.g. ACF, `_product_image_gallery`
  FIND_IN_SET); termmeta (ID under keys with thumbnail/image/img/logo/icon/banner/background, or paths); options (not transients, not
  `wpmt_*`, not cron: paths, `wp-image-{ID}`, `"attachment_id";i:{ID};`); usermeta keys with "avatar"; `wpmt_watermark_site_image_ids()`.
  `admin/unused.php`: batch job `unused` (modes missing/all, `mime_types` = all image types + SVG), post meta `_wpmt_usage`
  (`used`/`unused`/`skip` for icon-library icons), `_wpmt_unused_bytes` (files + .webp, unused only, for "Largest first" and the total),
  `_wpmt_keep` (admin's "used elsewhere" mark; Kept view, removable). Results are a snapshot: admin-post `wpmt_unused_action` (nonce
  `wpmt_unused_action`, do = delete/keep/unkeep, max 100 ids, `edit_post`/`delete_post` per image) re-runs the check live before each
  delete; now used = not deleted, counted in the message (`?done&inuse&fail`). 30 per page, sort size/oldest/newest. Uninstall deletes
  the three metas and `_wpmt_hash`. Not searched: theme files/CSS, plugins' own tables, external use (readme FAQ). Possible later: an
  "Unused" filter in the Media Library, an Overview card.

- **Find duplicate images** (roadmap #37, 2026-12-25, version 0.25.0). Tools tab now has sections (`admin/views/tabs/tools.php` = router):
  `settings` (export/import, moved to `admin/views/parts/tools-settings.php`) and `duplicates` (`tools-duplicates.php`).
  `includes/duplicates.php`: post meta `_wpmt_hash` (`WPMT_HASH_META`) = MD5 of the uploaded file (`original_image` if any, else the
  main file; the clean watermark backup when watermarked, so a watermark never hides a copy); `'none'` for images that take no part
  (SVG, library icons) so the scan's "X of Y scanned" can reach the total. Made on `wp_generate_attachment_metadata` prio 30 (upload,
  replace, regenerate) and by batch job `duplicates` (modes missing/all; missing file = error, meta deleted). `wpmt_dup_stats()`,
  `wpmt_dup_groups()` (SQL GROUP BY on the meta, not trashed; groups with most copies first, copies oldest first, 20 per page `?dup_page`).
  `admin/duplicates.php`: `wpmt_dup_usage()` (featured image, `wp-image-{ID}"` or the file path without extension/-scaled/-rotated in
  post content, parent post, `wpmt_watermark_site_image_ids()`); delete one copy via admin-post `wpmt_dup_delete` (nonce
  `wpmt_dup_delete_{ID}`, `wpmt_capability()` + `delete_post`, `wp_delete_attachment( $id, true )`), `data-confirm` with a stronger
  question when the copy is used. Never deletes automatically. Byte-for-byte only (no visual similarity). Page builders/widgets/theme
  options are not searched (said in the readme FAQ). Possible later: "replace usages with the kept copy, then delete".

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
  - Original unscaled file (`original_image`) is not watermarked unless setting `original` is on (#40, 0.31.0). Main file and ticked sizes (`skip_sizes`, thumbnail by default).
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
| `[wpmt_gallery]` | shortcode | Show an image group as a grid: `group` (slug, ID or name), `columns`, `size`, `crop="no"`, `order` (newest/oldest/title), `captions="yes"`, `limit`. |
| `[wpmt_icon]` | shortcode | Show an icon: `id`, or `set` + `name`; `size`, `class`, `title`, `inline="no"` (SVG as `<img>`). |
| `wpmt_prefer_gd` | filter | Return false to let WordPress prefer Imagick again (default: GD first). |
| `wpmt_webp_serve` | filter | Return false to keep the original image addresses on this page. |
| `wpmt_webp_serve_url` | filter | The WebP address replacing one image address (return the original to keep it). |
| `wpmt_settings_io_sections` | filter | Settings sections in export/import: `key => array( label, get, sanitize )`. |
| `wpmt_settings_imported` | action | After an import: `( $imported_keys, $file_data )`. |
| `wpmt_media_actions_bar` | filter | Return false to keep WordPress' hover links in the Media Library list (default: always-visible bar). |
| `wpmt_file_replaced` | action | After an image's file was replaced: `( $attachment_id, $kept_old_files )`. |
| `wpmt_replaced_files_deleted` | action | After an image's old size files were deleted with it: `( $attachment_id, $deleted, $kept )`. |
| `wpmt_watermark_warn_px` | filter | Watermark tab: an unticked size larger than this (px, default 300) gets a warning. |
| `wpmt_batch_jobs` | filter | Register batch jobs (see Batch engine above). |
| `wpmt_batch_size` | filter | Max images per batch request (default 10), per job. |
| `wpmt_batch_time_limit` | filter | Seconds one batch request may run before handing back (default 15), per job. |

**Feature list, complexity and order: [docs/roadmap.md](docs/roadmap.md).** The owner works on one feature per chat.

## Owner's rules (apply to all of the owner's plugins)

0. **Change files only inside this plugin's folder** (`wp-content/plugins/wp-media-toolkit/`). Reading outside it is
   allowed (owner, 2026-12-25), e.g. WordPress core to check how a hook or function behaves, or the uploads folder,
   but never write, edit or delete anything outside it: not other plugins, WordPress core, themes or uploads.
   A chat about this plugin works on this plugin only.

1. **Procedural PHP only**, no classes. Functions start with `wpmt_`, constants with `WPMT_`.
2. **Developer friendly**: simple structure, a comment block at the top of every file, small files (split big code into chunks).
3. **Ready for the WordPress.org repository** (coding standards, i18n with text domain `wp-media-toolkit`),
   but distributed through a **private repository**.
4. **Security**: sanitize input, escape output, nonce + `current_user_can( wpmt_capability() )` on every action,
   `$wpdb->prepare()` for queries with values.
5. **readme.txt is visible in the admin** as the **last** menu item / tab (Help). Keep it up to date.
6. **Assets are split**: `admin/css`, `admin/js` for the admin; `public/css`, `public/js` for the front end.
7. **Hide other plugins' notices** on the plugin's own screens (`wpmt_hide_other_notices()`).
8. Build one feature at a time; the owner decides what comes next. Since 2026-12-28: **no new features until the owner asks.**
