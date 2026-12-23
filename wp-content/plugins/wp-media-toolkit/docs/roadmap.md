# WP Media Toolkit: feature roadmap

Agreed with the owner on 2026-12-22. Work on **one feature per chat**, in the suggested order, then stop for the owner to test.
After finishing a feature: set its status here, update `readme.txt` (shown in the Help tab) and the Status section of `AGENTS.md`.

Complexity: **Low** = a few hours, **Medium** = about a day, **High** = several days.

| # | Feature | Tab | Complexity | How | Status |
|---|---|---|---|---|---|
| 1 | List, edit, turn on/off and add image sizes | Image Sizes | Medium | Built | ✅ Done |
| 2 | Rename a custom size | Image Sizes | Low | Editable name for custom sizes in the table | ✅ Done |
| 3 | Image quality (JPEG/WebP, 1–100) | Upload Rules | Low | One number field per type (JPEG, WebP), applied with the `wp_editor_set_quality` filter | ✅ Done |
| 4 | Large-image limit ("scaled" images) | Upload Rules | Low | Set the limit in px or turn it off, via the `big_image_size_threshold` filter | ✅ Done |
| 5 | Allowed image types | Upload Rules | Low | Checkboxes (JPEG, PNG, GIF, WebP, AVIF) via the `upload_mimes` filter. No SVG (security). | ✅ Done |
| 6 | Maximum file size for images | Upload Rules | Low | Check before saving (`wp_handle_upload_prefilter`), clear error | ✅ Done |
| 7 | Minimum and maximum width/height | Upload Rules | Low | Same check as #6, reading the image's dimensions | ✅ Done |
| 8 | File size and dimensions columns | Media Library list | Low | Two columns from data WordPress already stores | ✅ Done |
| 9 | Export/import settings | Help (or a Tools tab) | Low | Download/upload the plugin's settings as JSON | ✅ Done |
| 10 | Regenerate images (bulk) | Image Sizes | Medium | Box between the sizes table and "Add a custom size"; AJAX batches of ~10 with progress bar and Stop. Base for bulk WebP and watermark. | ✅ Done |
| 11 | Delete files of turned-off sizes | Image Sizes | Medium | Option in #10: delete files and update the image's metadata | ✅ Done (0.11.0) |
| 12 | "Regenerate" link on a single image | Media Library list | Low | Uses #10 for one image | ✅ Done |
| 13 | WebP settings and conversion on upload | WebP | Medium | Save a WebP copy of each size; track in post meta | ✅ Done |
| 14 | Convert existing images to WebP (bulk) | WebP | Medium | Uses the #10 batch engine | ✅ Done |
| 15 | Show WebP to visitors | WebP | Medium–High | Change image URLs in pages to the WebP copy (works on any server, unlike .htaccess) | ✅ Done |
| 16 | WebP status column and filter | Media Library list | Low | Reads the per-image flag from #13 | ✅ Done |
| 17 | Watermark settings (image/text, position, opacity, sizes) | Watermark | Low–Medium | Settings form with the media picker and a live preview | ✅ Done (0.12.0) |
| 18 | Watermark on upload | Watermark | Medium | GD compositing (owner chose GD), backup of the original, track in post meta | ✅ Done (0.12.0) |
| 19 | Bulk watermark and remove/restore | Watermark | High | #10 batches, restore from backup, never watermark twice | ✅ Done (0.12.0) |
| 20 | Watermark status column and filter | Media Library list | Low | Reads the per-image flag from #18 | ✅ Done (0.12.0) |
| 21 | Overview stats (sizes, % WebP, % watermarked, space saved) | Overview tab | Low | Counts from the per-image flags; after WebP and watermark | ✅ Done (0.12.0) |
| 22 | SVG uploads and an icon library | SVG & Icons | Medium–High | Owner's request (2026-12-22), **do last**. Allow SVG uploads only with server-side sanitizing (strip scripts, event handlers, external links), then a library to browse/organise SVG icons. Until then Upload Rules keeps "no SVG". Details to agree with the owner when started. Built: see AGENTS.md. | ✅ Done (0.13.0) |
| 23 | Other media types (PDF, Word/Office documents, etc.) | To decide | To decide | Owner's request (2026-12-22), **at the end, with #22**. Scope (upload rules, previews, tracking, ...) to agree with the owner when started. Until then all features handle **images only**. | Todo (last) |
| 24 | Video and audio files | To decide | To decide | Owner's request (2026-12-22): **maybe needed**, at the end with #22–23. Confirm with the owner before planning or building it. | Maybe (last) |
| 26 | Block editor icon picker | Block editor | Medium | Owner's request (2026-12-23): the sites use the **block editor**. An "Icon" block with a picker (search, sets), size and title; rendered on the server by the same code as `[wpmt_icon]` (security check + unique IDs). Inline icons inside text (a format button) possibly later. Before it: unique SVG IDs, cleaning report and SVG cleanup were built (0.14.0, see AGENTS.md). | Todo (next) |
| 25 | Organise the Media Library: folders, etc. | Media Library (+ maybe a settings tab) | High | Owner's request (2026-12-22), **later, with the end items**. Create, rename, nest and delete folders, and move files into them. Likely a custom taxonomy on attachments (no new table, matches the post-meta decision), so files never move on disk and their URLs stay the same. Scope and UI to agree with the owner when started. | Todo (later) |

**Suggested order:** ~~#3–7 (Upload Rules)~~ → ~~#8, #2~~ → ~~#10~~ → ~~WebP (#13–16)~~ → ~~watermark (#17–20)~~ → ~~#21~~ → **#22 SVG / icon library and #23 other media types (PDF, docs) last**, then **#26 block editor icon picker (next)**, then maybe #24 video/audio; #25 folders / organising the library also at the end (order to agree).
