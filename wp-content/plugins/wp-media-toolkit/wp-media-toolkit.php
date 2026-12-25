<?php
/**
 * Plugin Name:       WP Media Toolkit
 * Plugin URI:
 * Description:       Extra controls for the Media Library: image sizes, watermarks, WebP conversion, safe SVG uploads, an icon library and upload rules.
 * Version:           0.24.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-media-toolkit
 * Domain Path:       /languages
 *
 * File map (procedural, no classes):
 *   includes/functions.php        General helpers (capability, settings getters/setters).
 *   includes/image-library.php    Use GD (not Imagick) for all image work: uploads, regenerate, WebP.
 *   includes/image-sizes.php      Image Sizes: list sizes, apply on/off, changed and custom sizes.
 *   includes/upload-rules.php     Upload Rules: settings, image quality, large-image limit, allowed types.
 *   includes/upload-checks.php    Upload Rules: checks on each uploaded image (type, file size, dimensions).
 *   includes/upload-names.php     Clean file names, readable title and alt text on upload (General Settings).
 *   includes/photo-metadata.php   Remove photo metadata (GPS, camera...) on upload, without re-saving the picture.
 *   includes/regenerate.php       Regenerate images: create the sizes again for one image (batch job 'regenerate').
 *   includes/size-cleanup.php     Delete files of turned-off sizes for one image, keeping files still in use.
 *   includes/webp.php             WebP: settings, server support, hooks (convert on upload, delete with the image).
 *   includes/webp-convert.php     WebP: create the copies of one image and record them in post meta.
 *   includes/webp-serve.php       WebP: show the copies to visitors (front-end output buffer, image addresses).
 *   includes/watermark.php        Watermark: settings, which images are skipped, hooks (on upload, delete), stats.
 *   includes/watermark-apply.php  Watermark: add/remove on one image (backups of originals), batch job 'watermark'.
 *   includes/watermark-gd.php     Watermark: drawing with GD (scale, opacity, position, safe save).
 *   includes/watermark-site.php   Watermark: kept off the site logo, icon, header and background images.
 *   includes/watermark-warnings.php Watermark: why it can't be added, remembers skipped uploads (per user).
 *   includes/svg-sanitize.php     SVG security: refuse unsafe files, rebuild safe ones from an allowlist.
 *   includes/svg-rules.php        SVG security: allowed elements/attributes, dangerous elements, CSS to attributes.
 *   includes/svg-ids.php          SVG IDs: unique names on upload and per printed copy, so SVGs never clash.
 *   includes/svg-report.php       SVG: clean for saving (check + IDs), what was cleaned, batch job 'svg_clean'.
 *   includes/svg.php              SVG uploads for administrators: settings, upload cleaning, preview sizes.
 *   includes/icons.php            Icon library: sets (taxonomy), folders uploads/wpmt-icons/{set}/, adding files.
 *   includes/icons-render.php     Icon library: [wpmt_icon] shortcode (inline SVG, <img> for PNG/JPEG/WebP).
 *   includes/icon-block.php       Block editor "Icon" block: registration and server output. JS: admin/js/icon-block.js.
 *   includes/icon-block-rest.php  Icon block: REST routes for the picker (icon sets, icons with search).
 *   admin/admin.php               Admin menu (Media > Media Toolkit), tabs registry, assets,
 *                                 request checks, messages, hides other plugins' notices.
 *   admin/image-sizes.php         Image Sizes tab: save / add / delete handlers.
 *   admin/upload-rules.php        General Settings tab (slug upload-rules): save handler.
 *   admin/webp.php                WebP Conversion tab: save handler.
 *   admin/watermark.php           Watermark tab: save handler (incl. the text drawn as PNG), scripts. JS: admin/js/watermark.js.
 *   admin/watermark-image.php     Watermark pictures saved outside the Media Library (text and image), old setups copied.
 *   admin/watermark-warnings.php  Watermark warnings in the Media Library (not ready, skipped uploads with the reason).
 *   admin/icons.php               SVG & Icons tab: upload icons, sets, bulk move/delete, SVG setting. JS: admin/js/icons.js.
 *   admin/icons-io.php            SVG & Icons tab: export/import icon sets as a ZIP file.
 *   admin/svg-cleanup.php         SVG & Icons tab: check and clean one SVG (AJAX). JS: admin/js/svg-cleanup.js.
 *   admin/settings-io.php         Tools tab: export/import settings (JSON file).
 *   admin/settings-sanitize.php   Clean whole settings sections coming from an imported file.
 *   admin/media-columns.php       Media Library list: File size and Dimensions columns.
 *   admin/media-regenerate.php    Media Library list: "Regenerate" link on a single image. JS: admin/js/media-library.js.
 *   admin/media-webp.php          Media Library list: WebP status column and With/Without WebP filter.
 *   admin/media-watermark.php     Media Library: watermark column, filter, exclude bulk actions, "Don't add a watermark".
 *   admin/media-actions-bar.php   Media Library list: links always visible as buttons in a full-width bar. JS: admin/js/media-actions-bar.js.
 *   admin/media-single-actions.php Watermark and WebP actions on one image (list buttons, edit screen, AJAX).
 *   admin/media-bulk-actions.php  Bulk actions for selected images (list view). JS: admin/js/media-bulk-actions.js.
 *   admin/media-alt.php           Alt text column (edit in place), Missing alt text filter, counts. JS: admin/js/media-alt.js.
 *   admin/media-replace.php       Replace file: buttons, page (admin/views/replace.php), form handler.
 *   admin/media-replace-run.php   Replace file: the work (same type only, sizes again, old size files kept).
 *   admin/attachment-edit.php     Image edit screen: wider sidebar, "Image tools" box (status, switch, buttons).
 *   admin/media-files-popup.php   "Files & sizes" popup (list button + edit screen button): every file of an image.
 *   admin/media-svg.php           Media Library: "SVG check" line (what was cleaned) in an SVG file's details.
 *   admin/batch.php               Batch engine: AJAX runner for jobs on every image (progress, Stop). JS: admin/js/batch.js.
 *   admin/readme.php              Help tab: renders readme.txt as HTML.
 *   admin/views/page.php          Settings screen layout with vertical tabs.
 *   admin/views/tabs/*.php        One template per tab (Overview, General Settings, Image Sizes, Watermark, WebP, SVG & Icons, Tools, Help).
 *   admin/views/parts/*.php       Sections (sub-tabs) of a tab, e.g. Image Sizes: table, regenerate, add;
 *                                 batch-controls.php = buttons + progress shared by bulk tasks.
 *   admin/css/, admin/js/         Admin-only styles and scripts (media-library.css: Media Library list).
 *   public/css/, public/js/       Front-end styles and scripts (empty for now).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'WPMT_VERSION', '0.24.0' );
define( 'WPMT_FILE', __FILE__ );
define( 'WPMT_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPMT_URL', plugin_dir_url( __FILE__ ) );

require_once WPMT_PATH . 'includes/functions.php';
require_once WPMT_PATH . 'includes/image-library.php';
require_once WPMT_PATH . 'includes/image-sizes.php';
require_once WPMT_PATH . 'includes/upload-rules.php';
require_once WPMT_PATH . 'includes/upload-checks.php';
require_once WPMT_PATH . 'includes/upload-names.php';
require_once WPMT_PATH . 'includes/photo-metadata.php';
require_once WPMT_PATH . 'includes/regenerate.php';
require_once WPMT_PATH . 'includes/size-cleanup.php';
require_once WPMT_PATH . 'includes/webp.php';
require_once WPMT_PATH . 'includes/webp-convert.php';
require_once WPMT_PATH . 'includes/webp-serve.php';
require_once WPMT_PATH . 'includes/watermark.php';
require_once WPMT_PATH . 'includes/watermark-apply.php';
require_once WPMT_PATH . 'includes/watermark-gd.php';
require_once WPMT_PATH . 'includes/watermark-site.php';
require_once WPMT_PATH . 'includes/watermark-warnings.php';
require_once WPMT_PATH . 'includes/svg-sanitize.php';
require_once WPMT_PATH . 'includes/svg-rules.php';
require_once WPMT_PATH . 'includes/svg-ids.php';
require_once WPMT_PATH . 'includes/svg-report.php';
require_once WPMT_PATH . 'includes/svg.php';
require_once WPMT_PATH . 'includes/icons.php';
require_once WPMT_PATH . 'includes/icons-render.php';
require_once WPMT_PATH . 'includes/icon-block.php';
require_once WPMT_PATH . 'includes/icon-block-rest.php';

if ( is_admin() ) {
	require_once WPMT_PATH . 'admin/admin.php';
	require_once WPMT_PATH . 'admin/image-sizes.php';
	require_once WPMT_PATH . 'admin/upload-rules.php';
	require_once WPMT_PATH . 'admin/media-columns.php';
	require_once WPMT_PATH . 'admin/media-regenerate.php';
	require_once WPMT_PATH . 'admin/media-webp.php';
	require_once WPMT_PATH . 'admin/media-watermark.php';
	require_once WPMT_PATH . 'admin/media-actions-bar.php';
	require_once WPMT_PATH . 'admin/media-single-actions.php';
	require_once WPMT_PATH . 'admin/media-bulk-actions.php';
	require_once WPMT_PATH . 'admin/media-alt.php';
	require_once WPMT_PATH . 'admin/media-replace-run.php';
	require_once WPMT_PATH . 'admin/media-replace.php';
	require_once WPMT_PATH . 'admin/attachment-edit.php';
	require_once WPMT_PATH . 'admin/media-files-popup.php';
	require_once WPMT_PATH . 'admin/batch.php';
	require_once WPMT_PATH . 'admin/webp.php';
	require_once WPMT_PATH . 'admin/watermark.php';
	require_once WPMT_PATH . 'admin/watermark-image.php';
	require_once WPMT_PATH . 'admin/watermark-warnings.php';
	require_once WPMT_PATH . 'admin/icons.php';
	require_once WPMT_PATH . 'admin/icons-io.php';
	require_once WPMT_PATH . 'admin/svg-cleanup.php';
	require_once WPMT_PATH . 'admin/media-svg.php';
	require_once WPMT_PATH . 'admin/settings-sanitize.php';
	require_once WPMT_PATH . 'admin/settings-io.php';
	require_once WPMT_PATH . 'admin/readme.php';
}
