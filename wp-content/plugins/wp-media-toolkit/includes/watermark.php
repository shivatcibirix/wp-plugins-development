<?php
/**
 * Watermark (roadmap #17-#18): settings, which images get one, and the hooks (on upload, on delete,
 * site logo/icon changes). Applying and removing: includes/watermark-apply.php. Drawing (GD): includes/watermark-gd.php.
 *
 * Loaded on every request (uploads can happen outside the admin, e.g. the REST API).
 *
 * Settings, in wpmt_settings['watermark']:
 *   'enabled'      => bool    Add the watermark when images are uploaded. Default off.
 *   'type'         => 'image' | 'text'
 *   'image_file'   => string  File name of the watermark image (in wpmt_watermark_dir( 'watermark' ), not in the
 *                             Media Library). The browser sends the chosen file as a PNG; the server re-encodes it with GD.
 *   'image_id'     => int     Before 0.19.0 the watermark image was a Media Library item. Old setups are copied to
 *                             'image_file' (admin/watermark-image.php); the ID only remains to point at the old item until the next save.
 *   'text'         => string  Text of a text watermark.
 *   'font'         => string  Key of wpmt_watermark_fonts().
 *   'bold'         => bool
 *   'color'        => string  '#rrggbb'.
 *   'shadow'       => bool    Soft shadow, so the text stays readable on light and dark photos.
 *   'text_file'    => string  File name of the text drawn as a PNG (in wpmt_watermark_dir()). The browser draws
 *                             it when the settings are saved (admin/js/watermark.js), so the server needs no fonts.
 *   'position'     => string  Key of wpmt_watermark_positions().
 *   'width'        => int     Watermark width, % of the image width (5-100).
 *   'margin'       => int     Distance from the edges, % of the image width (0-25).
 *   'opacity'      => int     5-100 (%).
 *   'types'        => array   Image types to watermark: 'image/jpeg', 'image/png', 'image/webp'.
 *   'skip_sizes'   => array   Size slugs NOT watermarked ('full' = the main image). Stored as "skipped" so new sizes get it.
 *   'original'     => bool    Also watermark the full-size original ('original_image': big photos, next to "-scaled"). Default
 *                             off (owner). Then its clean copy is the backup ('source' with 'of' => its name), see watermark-clean.php.
 *   'min_width'    => int     Images narrower than this (px) are skipped (logos, icons).
 *   'min_height'   => int     Images lower than this (px) are skipped.
 *   'skip_banners' => bool    Skip banner-shaped images (one side 3 times the other, or more).
 *   'keywords'     => string  Comma-separated words: images whose file name contains one are skipped (logo, banner...).
 *   'warn_skipped' => bool    Tell the admin when a new upload doesn't get the watermark, and why (includes/watermark-warnings.php). Default on.
 *
 * Tracking per image (post meta, decided with the owner):
 *   '_wpmt_watermark'    => array( 'time' => int,
 *                               'source' => array( 'backup' => path relative to uploads, 'bytes' => int, 'of' => file name )
 *                                           (the ONE clean copy: of the main file when there is no 'original_image', or of
 *                                           the original when the original itself has a watermark; 'of' set since 0.31.0),
 *                               'files'  => array( 'photo-300x200.jpg' => array( 'time' => int ), ... ) (files with a watermark) )
 *                           Before 0.28.0 each file had its own backup ('files' => name => 'backup', 'bytes'); see
 *                           includes/watermark-clean.php.
 *   '_wpmt_watermarked'  => bytes of the backup (int, 0 when the clean original is used). Only present when the image has
 *                           a watermark (EXISTS / SUM()).
 *   '_wpmt_no_watermark' => 1 when the admin excluded the image (Media Library). Never watermarked while set.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

define( 'WPMT_WATERMARK_META', '_wpmt_watermark' );
define( 'WPMT_WATERMARK_FLAG', '_wpmt_watermarked' );
define( 'WPMT_WATERMARK_EXCLUDE', '_wpmt_no_watermark' );

// Before WebP (priority 20), so the WebP copies are made of the watermarked files.
add_filter( 'wp_generate_attachment_metadata', 'wpmt_watermark_on_generate', 10, 3 );
add_action( 'delete_attachment', 'wpmt_watermark_delete_backups' );

/**
 * Is a size large enough that leaving it without a watermark matters (roadmap #41)? Themes list every size in the
 * image's srcset, so browsers load these on some screens and visitors can save them. Owner (2026-12-28): larger than
 * 300 px (filter `wpmt_watermark_warn_px`). The main image always counts; sizes turned off in Image Sizes never do
 * (they are not created).
 *
 * @param string $slug Size slug ('full' = the main image).
 * @param array  $size From wpmt_webp_size_choices(): width, height (0 = auto), enabled.
 * @return bool
 */
function wpmt_watermark_size_is_large( $slug, $size ) {
	if ( 'full' === $slug ) {
		return true;
	}
	if ( empty( $size['enabled'] ) ) {
		return false;
	}
	/**
	 * Filters the limit above which an unticked size gets a warning on the Watermark tab.
	 *
	 * @param int $px Largest side in px (default 300).
	 */
	$limit = (int) apply_filters( 'wpmt_watermark_warn_px', 300 );
	return max( (int) $size['width'], (int) $size['height'] ) > $limit;
}

/**
 * Image types that can get a watermark. GIF is left out (animations would be lost).
 *
 * @return array mime type => label
 */
function wpmt_watermark_types() {
	return array(
		'image/jpeg' => __( 'JPEG', 'wp-media-toolkit' ),
		'image/png'  => __( 'PNG', 'wp-media-toolkit' ),
		'image/webp' => __( 'WebP', 'wp-media-toolkit' ),
	);
}

/**
 * Where the watermark can be placed.
 *
 * @return array key => label
 */
function wpmt_watermark_positions() {
	return array(
		'top-left'      => __( 'Top left', 'wp-media-toolkit' ),
		'top-center'    => __( 'Top center', 'wp-media-toolkit' ),
		'top-right'     => __( 'Top right', 'wp-media-toolkit' ),
		'middle-left'   => __( 'Middle left', 'wp-media-toolkit' ),
		'center'        => __( 'Center', 'wp-media-toolkit' ),
		'middle-right'  => __( 'Middle right', 'wp-media-toolkit' ),
		'bottom-left'   => __( 'Bottom left', 'wp-media-toolkit' ),
		'bottom-center' => __( 'Bottom center', 'wp-media-toolkit' ),
		'bottom-right'  => __( 'Bottom right', 'wp-media-toolkit' ),
	);
}

/**
 * Fonts for text watermarks: common fonts every computer has (the browser draws the text).
 *
 * @return array key => array( 'label', 'stack' (CSS font-family) )
 */
function wpmt_watermark_fonts() {
	return array(
		'sans'   => array(
			'label' => __( 'Sans-serif (Arial)', 'wp-media-toolkit' ),
			'stack' => 'Arial, Helvetica, sans-serif',
		),
		'serif'  => array(
			'label' => __( 'Serif (Georgia)', 'wp-media-toolkit' ),
			'stack' => 'Georgia, "Times New Roman", serif',
		),
		'mono'   => array(
			'label' => __( 'Monospace (Courier)', 'wp-media-toolkit' ),
			'stack' => '"Courier New", Courier, monospace',
		),
		'impact' => array(
			'label' => __( 'Heavy (Impact)', 'wp-media-toolkit' ),
			'stack' => 'Impact, "Arial Black", sans-serif',
		),
	);
}

/**
 * Default settings.
 *
 * @return array
 */
function wpmt_watermark_defaults() {
	return array(
		'enabled'      => false,
		'type'         => 'text',
		'image_file'   => '',
		'image_id'     => 0,
		/* translators: %s: site name. */
		'text'         => sprintf( __( '© %s', 'wp-media-toolkit' ), get_bloginfo( 'name' ) ),
		'font'         => 'sans',
		'bold'         => true,
		'color'        => '#ffffff',
		'shadow'       => true,
		'text_file'    => '',
		'position'     => 'bottom-right',
		'width'        => 25,
		'margin'       => 3,
		'opacity'      => 70,
		'types'        => array( 'image/jpeg', 'image/webp' ),
		'skip_sizes'   => array( 'thumbnail' ),
		'original'     => false,
		'min_width'    => 300,
		'min_height'   => 300,
		'skip_banners' => true,
		'keywords'     => 'logo, icon, banner, background, bg, favicon, sprite, pattern',
		'warn_skipped' => true,
	);
}

/**
 * Saved watermark settings, with defaults.
 *
 * @return array
 */
function wpmt_watermark_settings() {
	$saved    = wpmt_get_setting( 'watermark', array() );
	$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), wpmt_watermark_defaults() );

	foreach ( array( 'enabled', 'bold', 'shadow', 'skip_banners', 'warn_skipped', 'original' ) as $key ) {
		$settings[ $key ] = (bool) $settings[ $key ];
	}
	foreach ( array( 'image_id', 'width', 'margin', 'opacity', 'min_width', 'min_height' ) as $key ) {
		$settings[ $key ] = absint( $settings[ $key ] );
	}
	foreach ( array( 'types', 'skip_sizes' ) as $key ) {
		$settings[ $key ] = is_array( $settings[ $key ] ) ? $settings[ $key ] : array();
	}
	return $settings;
}

/**
 * Folder for the plugin's own files in uploads: the text watermark PNG and the backups of originals.
 *
 * @param string $sub Optional sub-folder.
 * @return string Absolute path, no trailing slash.
 */
function wpmt_watermark_dir( $sub = '' ) {
	$uploads = wp_upload_dir( null, false );
	$dir     = trailingslashit( $uploads['basedir'] ) . 'wp-media-toolkit';
	return '' === $sub ? $dir : $dir . '/' . $sub;
}

/**
 * Path of the watermark picture to paste on images (the uploaded image or the text drawn as a PNG, both in
 * wpmt_watermark_dir( 'watermark' )), or ''. Old setups not copied yet use their Media Library image.
 *
 * @return string
 */
function wpmt_watermark_mark_file() {
	$settings = wpmt_watermark_settings();

	if ( 'text' === $settings['type'] ) {
		$file = $settings['text_file'] ? wpmt_watermark_dir( 'watermark' ) . '/' . wp_basename( $settings['text_file'] ) : '';
		return $file && file_exists( $file ) ? $file : '';
	}

	if ( $settings['image_file'] ) {
		$file = wpmt_watermark_dir( 'watermark' ) . '/' . wp_basename( $settings['image_file'] );
		return file_exists( $file ) ? $file : '';
	}
	return wpmt_watermark_legacy_image_file();
}

/**
 * Before 0.19.0: the watermark image chosen in the Media Library (its clean backup if it has a watermark itself), or ''.
 * Used until the image is copied to the plugin's folder (wpmt_watermark_migrate_image()).
 *
 * @return string
 */
function wpmt_watermark_legacy_image_file() {
	$settings = wpmt_watermark_settings();
	if ( ! $settings['image_id'] || ! wp_attachment_is_image( $settings['image_id'] ) ) {
		return '';
	}
	$file   = get_attached_file( $settings['image_id'] );
	$backup = $file ? wpmt_watermark_source_backup( wpmt_watermark_get_record( $settings['image_id'] ), wp_basename( $file ) ) : '';
	if ( '' !== $backup ) {
		return $backup;
	}
	return $file && file_exists( $file ) ? $file : '';
}

/**
 * Can watermarks be added: GD is available and a watermark is chosen?
 *
 * @return bool
 */
function wpmt_watermark_ready() {
	return wpmt_watermark_gd_supported() && '' !== wpmt_watermark_mark_file();
}

/**
 * Images the site uses as logo, icon, header or background, and the watermark image itself:
 * these never get a watermark.
 *
 * @param bool $fresh Read again (after these settings changed).
 * @return int[]
 */
function wpmt_watermark_site_image_ids( $fresh = false ) {
	static $ids = null;
	if ( null !== $ids && ! $fresh ) {
		return $ids;
	}

	$ids    = array( (int) get_theme_mod( 'custom_logo' ), (int) get_option( 'site_logo' ), (int) get_option( 'site_icon' ) );
	$header = get_theme_mod( 'header_image_data' );
	if ( is_object( $header ) && ! empty( $header->attachment_id ) ) {
		$ids[] = (int) $header->attachment_id;
	} elseif ( is_array( $header ) && ! empty( $header['attachment_id'] ) ) {
		$ids[] = (int) $header['attachment_id'];
	}
	$background = get_theme_mod( 'background_image' );
	if ( $background ) {
		$ids[] = (int) attachment_url_to_postid( $background );
	}
	$settings = wpmt_watermark_settings();
	if ( 'image' === $settings['type'] ) {
		$ids[] = $settings['image_id'];
	}

	$ids = array_values( array_unique( array_filter( $ids ) ) );
	return $ids;
}

/**
 * Why an image does not get a watermark, or '' when it does. Codes: see wpmt_watermark_skip_labels().
 *
 * @param int        $attachment_id Attachment ID.
 * @param array|null $metadata      Attachment metadata (null = read it).
 * @return string
 */
function wpmt_watermark_skip_reason( $attachment_id, $metadata = null ) {
	$settings = wpmt_watermark_settings();

	if ( get_post_meta( $attachment_id, WPMT_WATERMARK_EXCLUDE, true ) ) {
		return 'excluded';
	}
	if ( wpmt_icons_is_icon( $attachment_id ) ) {
		return 'icon';
	}
	if ( ! in_array( get_post_mime_type( $attachment_id ), $settings['types'], true ) ) {
		return 'type';
	}
	// Site logo, icon, header, background, the watermark image, and images cropped for them in the Customizer.
	if ( in_array( (int) $attachment_id, wpmt_watermark_site_image_ids(), true )
		|| get_post_meta( $attachment_id, '_wp_attachment_context', true )
		|| doing_action( 'wp_ajax_crop-image' ) ) {
		return 'site';
	}

	$metadata = null === $metadata ? wp_get_attachment_metadata( $attachment_id ) : $metadata;
	$width    = isset( $metadata['width'] ) ? (int) $metadata['width'] : 0;
	$height   = isset( $metadata['height'] ) ? (int) $metadata['height'] : 0;
	if ( $width && $height ) {
		if ( $width < $settings['min_width'] || $height < $settings['min_height'] ) {
			return 'small';
		}
		if ( $settings['skip_banners'] && max( $width, $height ) >= 3 * min( $width, $height ) ) {
			return 'banner';
		}
	}

	if ( '' !== wpmt_watermark_keyword_match( $attachment_id, $metadata ) ) {
		return 'name';
	}
	return '';
}

/**
 * The first keyword found in the image's file name (case-insensitive), or ''.
 *
 * @param int        $attachment_id Attachment ID.
 * @param array|null $metadata      Attachment metadata.
 * @return string
 */
function wpmt_watermark_keyword_match( $attachment_id, $metadata = null ) {
	$file = ! empty( $metadata['original_image'] ) ? $metadata['original_image'] : get_attached_file( $attachment_id );
	$name = strtolower( wp_basename( (string) $file ) );

	foreach ( wpmt_watermark_keywords() as $keyword ) {
		if ( '' !== $name && false !== strpos( $name, $keyword ) ) {
			return $keyword;
		}
	}
	return '';
}

/**
 * The "skip images whose file name contains" words, lowercase.
 *
 * @param string|null $keywords Comma-separated list (null = the saved one).
 * @return string[]
 */
function wpmt_watermark_keywords( $keywords = null ) {
	$keywords = null === $keywords ? wpmt_watermark_settings()['keywords'] : $keywords;
	$list     = array_map( 'trim', explode( ',', strtolower( (string) $keywords ) ) );
	return array_values( array_unique( array_filter( $list, 'strlen' ) ) );
}

/**
 * Text for each skip reason (Media Library column, attachment details).
 *
 * @return array code => label
 */
function wpmt_watermark_skip_labels() {
	return array(
		'excluded' => __( 'Excluded by you', 'wp-media-toolkit' ),
		'icon'     => __( 'Part of the icon library', 'wp-media-toolkit' ),
		'type'     => __( 'Image type not chosen', 'wp-media-toolkit' ),
		'site'     => __( 'Used as site logo, icon, header, background or watermark', 'wp-media-toolkit' ),
		'small'    => __( 'Smaller than the minimum size', 'wp-media-toolkit' ),
		'banner'   => __( 'Banner-shaped', 'wp-media-toolkit' ),
		'name'     => __( 'File name contains a skip word', 'wp-media-toolkit' ),
	);
}

/**
 * Add the watermark after WordPress has created the image sizes on upload ('create'). Regenerate images
 * handles watermarks itself (includes/regenerate.php). An 'update' right after an upload (WordPress
 * finishing the sizes of a big image in a second request) counts as an upload.
 *
 * @param array  $metadata      Attachment metadata.
 * @param int    $attachment_id Attachment ID.
 * @param string $context       'create' or 'update'.
 * @return array Metadata (file sizes corrected when a watermark was added; WordPress saves what is returned).
 */
function wpmt_watermark_on_generate( $metadata, $attachment_id, $context = 'create' ) {
	$settings = wpmt_watermark_settings();
	if ( ! $settings['enabled'] || ! is_array( $metadata ) || wpmt_regenerate_running() ) {
		return $metadata;
	}
	// WordPress 7.1+ (HTTPS sites and localhost): the block editor makes the sizes in the browser. The upload arrives
	// without sizes ('create', with core's "no sizes" filter on); the sizes are uploaded next and WordPress' final step
	// runs this filter again ('update') with every file. The watermark waits for that step.
	if ( 'create' === $context && false !== has_filter( 'intermediate_image_sizes_advanced', '__return_empty_array' ) ) {
		return $metadata;
	}
	if ( 'create' !== $context ) {
		// Finishing an upload: the browser's final step, or WordPress making the remaining sizes of a big image.
		// Only files without a watermark yet are drawn.
		$uploaded = get_post_time( 'U', true, $attachment_id );
		if ( ! $uploaded || time() - $uploaded > 10 * MINUTE_IN_SECONDS ) {
			return $metadata;
		}
	}
	// Skipped uploads are remembered, so the Media Library can say why (includes/watermark-warnings.php).
	$reason = wpmt_watermark_skip_reason( $attachment_id, $metadata );
	if ( '' === $reason && ! wpmt_watermark_ready() ) {
		$reason = 'not_ready';
	}
	if ( '' !== $reason ) {
		wpmt_watermark_note_skip( (int) $attachment_id, $reason );
		return $metadata;
	}

	// The upload must never fail because of the watermark: errors are only kept in the result.
	$result = wpmt_watermark_apply( (int) $attachment_id, $metadata, false, 'create' !== $context );
	if ( 'skipped' !== $result['status'] ) {
		$metadata = wpmt_watermark_filesizes( $metadata, dirname( (string) get_attached_file( $attachment_id ) ) );
	}
	return $metadata;
}

/**
 * Delete an image's backups when the image is deleted from the Media Library.
 *
 * @param int $post_id Attachment ID.
 */
function wpmt_watermark_delete_backups( $post_id ) {
	foreach ( wpmt_watermark_record_backups( get_post_meta( $post_id, WPMT_WATERMARK_META, true ) ) as $backup ) {
		if ( file_exists( $backup ) ) {
			wp_delete_file( $backup );
		}
	}
}

/**
 * Watermarked images, bytes of their backups, and images excluded by the admin.
 *
 * @return array array( 'images' => int, 'backup_bytes' => int, 'excluded' => int )
 */
function wpmt_watermark_stats() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Simple live count.
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS images, COALESCE(SUM(meta_value), 0) AS bytes FROM {$wpdb->postmeta} WHERE meta_key = %s", WPMT_WATERMARK_FLAG ) );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Simple live count.
	$excluded = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s", WPMT_WATERMARK_EXCLUDE ) );
	return array(
		'images'       => $row ? (int) $row->images : 0,
		'backup_bytes' => $row ? (int) $row->bytes : 0,
		'excluded'     => $excluded,
	);
}
