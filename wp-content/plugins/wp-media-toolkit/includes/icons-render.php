<?php
/**
 * Icon library: show an icon on the site with the [wpmt_icon] shortcode.
 *
 *   [wpmt_icon id="123"]                        by ID (shown on the icon library screen)
 *   [wpmt_icon set="arrows" name="Arrow right"] by set (name or slug) and icon name
 *   Options: size="24" (px, width; height follows), class="my-class", title="Accessible name",
 *            inline="no" (SVG as <img> instead of inline code).
 *
 * SVG icons are printed inline (they can use the text color when drawn with currentColor), after being
 * cleaned again (cached per file version), so a file changed on the server can never add code to a page.
 * Their IDs are unique per page (includes/svg-ids.php): files got a unique prefix on upload; files uploaded
 * before that get one from their attachment ID here; the 2nd, 3rd... copy of an icon on a page gets "-2", "-3".
 * PNG, JPEG and WebP icons, and SVG with inline="no", are printed as <img> at exactly the asked size
 * (a small icon is enlarged too).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'wpmt_icon', 'wpmt_icon_shortcode' );

/**
 * The [wpmt_icon] shortcode.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string HTML.
 */
function wpmt_icon_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'id'     => 0,
			'set'    => '',
			'name'   => '',
			'size'   => 24,
			'class'  => '',
			'title'  => '',
			'inline' => 'yes',
		),
		$atts,
		'wpmt_icon'
	);

	$id = absint( $atts['id'] );
	if ( ! $id && '' !== $atts['name'] ) {
		$id = wpmt_icon_find( $atts['set'], $atts['name'] );
	}
	return $id ? wpmt_icon_html( $id, $atts ) : '';
}

/**
 * Find an icon by set (name or slug) and icon name.
 *
 * @param string $set  Set name or slug ('' = any set).
 * @param string $name Icon name (its title in the Media Library).
 * @return int Attachment ID, or 0.
 */
function wpmt_icon_find( $set, $name ) {
	$tax = array(
		'taxonomy' => WPMT_ICON_TAX,
		'operator' => 'EXISTS',
	);
	if ( '' !== trim( $set ) ) {
		$term = get_term_by( 'slug', sanitize_title( $set ), WPMT_ICON_TAX );
		$term = $term ? $term : get_term_by( 'name', $set, WPMT_ICON_TAX );
		if ( ! $term ) {
			return 0;
		}
		$tax = array(
			'taxonomy' => WPMT_ICON_TAX,
			'terms'    => (int) $term->term_id,
		);
	}
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'title'          => sanitize_text_field( $name ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'tax_query'      => array( $tax ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- One icon.
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/**
 * HTML of one icon.
 *
 * @param int   $attachment_id Attachment ID (must be in the icon library).
 * @param array $args          'size' (px), 'class', 'title', 'inline' ('no' = SVG as <img>).
 * @return string
 */
function wpmt_icon_html( $attachment_id, $args = array() ) {
	if ( ! has_term( '', WPMT_ICON_TAX, $attachment_id ) ) {
		return '';
	}
	$size  = max( 1, min( 1000, absint( isset( $args['size'] ) ? $args['size'] : 24 ) ) );
	$class = trim( 'wpmt-icon ' . implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', isset( $args['class'] ) ? (string) $args['class'] : '' ) ) ) );
	$title = isset( $args['title'] ) ? sanitize_text_field( $args['title'] ) : '';

	$meta   = wp_get_attachment_metadata( $attachment_id );
	$height = max( 1, (int) round( $size * ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ? $meta['height'] / $meta['width'] : 1 ) ) );

	$inline = ! isset( $args['inline'] ) || ! in_array( strtolower( trim( (string) $args['inline'] ) ), array( 'no', 'false', '0', 'off' ), true );

	// PNG, JPEG, WebP (and SVG as an image): the file at exactly the asked size (WordPress' own output never enlarges).
	if ( 'image/svg+xml' !== get_post_mime_type( $attachment_id ) || ! $inline ) {
		$url = wp_get_attachment_url( $attachment_id );
		if ( ! $url ) {
			return '';
		}
		return sprintf(
			'<img src="%1$s" width="%2$d" height="%3$d" alt="%4$s" class="%5$s" loading="lazy" decoding="async">',
			esc_url( $url ),
			$size,
			$height,
			esc_attr( $title ),
			esc_attr( $class )
		);
	}

	$svg = wpmt_icon_clean_svg( $attachment_id );
	if ( '' === $svg ) {
		return '';
	}
	$dom = wpmt_svg_parse( $svg );
	if ( ! $dom || ! $dom->documentElement ) {
		return '';
	}
	wpmt_icon_unique_ids( $dom, $attachment_id );
	$root = $dom->documentElement;
	$root->setAttribute( 'width', (string) $size );
	$root->setAttribute( 'height', (string) $height );
	$root->setAttribute( 'class', $class );
	$root->setAttribute( 'focusable', 'false' );
	if ( '' !== $title ) {
		$root->setAttribute( 'role', 'img' );
		$root->setAttribute( 'aria-label', $title );
	} else {
		$root->setAttribute( 'aria-hidden', 'true' );
	}
	return $dom->saveXML( $root );
}

/**
 * Make the IDs of one printed copy of an icon unique on the page.
 *
 * @param DOMDocument $dom           Parsed icon (changed in place).
 * @param int         $attachment_id Attachment ID.
 */
function wpmt_icon_unique_ids( $dom, $attachment_id ) {
	static $printed = array();
	$printed[ $attachment_id ] = isset( $printed[ $attachment_id ] ) ? $printed[ $attachment_id ] + 1 : 1;
	$copy                      = $printed[ $attachment_id ];

	wpmt_svg_rename_ids(
		$dom,
		function ( $id ) use ( $attachment_id, $copy ) {
			// Uploaded before IDs got a unique prefix: use the attachment ID ("_" so it never looks like ours).
			$id = preg_match( WPMT_SVG_ID_PREFIX, $id ) ? $id : 'wmi' . $attachment_id . '_' . $id;
			return $copy > 1 ? $id . '-' . $copy : $id;
		}
	);
}

/**
 * The icon's SVG, cleaned (again) and cached until the file changes.
 *
 * @param int $attachment_id Attachment ID.
 * @return string Clean SVG, or '' when the file is missing or now fails the check.
 */
function wpmt_icon_clean_svg( $attachment_id ) {
	$file = get_attached_file( $attachment_id );
	if ( ! $file || ! is_file( $file ) ) {
		return '';
	}
	$key   = 'wpmt_icon_' . $attachment_id . '_' . filemtime( $file ) . '_' . filesize( $file );
	$cache = wp_cache_get( $key, 'wpmt' );
	if ( false === $cache ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
		$cache = wpmt_svg_sanitize( file_get_contents( $file ) )['svg'];
		wp_cache_set( $key, $cache, 'wpmt', DAY_IN_SECONDS );
	}
	return $cache;
}
