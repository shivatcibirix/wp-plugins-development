<?php
/**
 * Clean file names and automatic title / alt text on upload (roadmap #33). Settings: General Settings tab,
 * in wpmt_settings['upload_rules'] (see includes/upload-rules.php): 'clean_names', 'auto_title', 'auto_alt' (all off by default).
 *
 * - Clean file names: every uploaded file (not only images), before WordPress saves it:
 *   "Café Menu_Final (2).JPG" -> "cafe-menu-final-2.jpg" (accents removed, lowercase, anything else becomes "-").
 *   A name with no Latin letters or digits left becomes "file-{date}-{time}". Icons of the icon library are left alone
 *   (their names are used by [wpmt_icon set name]).
 * - Title: WordPress uses the file name as the title ("Café Menu_Final (2)"). It becomes "Café Menu Final (2)":
 *   "_" becomes a space, "-" and "." too unless between digits (dates stay "2026-12-25"), first letter upper case. Only when the title is still the file name (a title stored
 *   in the photo itself, e.g. by Lightroom, is kept).
 * - Alt text: the title, for images without alt text. Not for camera/phone names such as "IMG_1234", "DSC01234",
 *   "Screenshot 2026-12-25 at 10.15" (they describe nothing; an empty alt is better than a wrong one).
 *
 * Only files uploaded in this request get a title/alt (their original names are remembered by the upload filter),
 * so images added by code are never changed.
 *
 * Loaded on every request (uploads can happen outside the admin, e.g. the REST API).
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

// After the upload checks (10), so their messages still show the name the user knows.
add_filter( 'wp_handle_upload_prefilter', 'wpmt_upload_names_prefilter', 20 );
add_filter( 'wp_handle_sideload_prefilter', 'wpmt_upload_names_prefilter', 20 );
add_action( 'add_attachment', 'wpmt_upload_names_attachment' );

/**
 * Original names (without extension) of the files uploaded in this request.
 *
 * @param string|null $add Name to remember.
 * @return string[]
 */
function wpmt_upload_names_seen( $add = null ) {
	static $names = array();
	if ( null !== $add && '' !== $add ) {
		$names[] = $add;
	}
	return $names;
}

/**
 * Remember the original name, and clean it when 'clean_names' is on.
 *
 * @param array $file Upload: name, type, tmp_name, size, error.
 * @return array
 */
function wpmt_upload_names_prefilter( $file ) {
	if ( ! empty( $file['error'] ) || empty( $file['name'] ) || '' !== wpmt_icons_uploading() ) {
		return $file;
	}
	wpmt_upload_names_seen( wpmt_upload_names_base( $file['name'] ) );

	if ( wpmt_upload_rules_settings()['clean_names'] ) {
		$file['name'] = wpmt_clean_file_name( $file['name'] );
	}
	return $file;
}

/**
 * File name without its extension.
 *
 * @param string $name File name.
 * @return string
 */
function wpmt_upload_names_base( $name ) {
	$name = wp_basename( (string) $name );
	$ext  = pathinfo( $name, PATHINFO_EXTENSION );
	return '' === $ext ? $name : substr( $name, 0, -( strlen( $ext ) + 1 ) );
}

/**
 * A web-friendly file name: "Café Menu_Final (2).JPG" -> "cafe-menu-final-2.jpg".
 *
 * @param string $name File name.
 * @return string
 */
function wpmt_clean_file_name( $name ) {
	$name = wp_basename( (string) $name );
	$ext  = strtolower( (string) preg_replace( '/[^A-Za-z0-9]/', '', pathinfo( $name, PATHINFO_EXTENSION ) ) );
	$base = strtolower( remove_accents( wpmt_upload_names_base( $name ) ) );
	$base = trim( (string) preg_replace( '/[^a-z0-9]+/', '-', $base ), '-' );

	// Keep names short; cut at a "-" when possible.
	if ( strlen( $base ) > 100 ) {
		$base = substr( $base, 0, 100 );
		$cut  = strrpos( $base, '-' );
		$base = $cut > 50 ? substr( $base, 0, $cut ) : $base;
	}
	if ( '' === $base ) {
		$base = 'file-' . wp_date( 'Ymd-His' );
	}
	return '' === $ext ? $base : $base . '.' . $ext;
}

/**
 * A readable title from a file name: "Café Menu_Final (2)" -> "Café Menu Final (2)".
 *
 * @param string $base File name without extension.
 * @return string
 */
function wpmt_upload_names_title( $base ) {
	// "_" always becomes a space; "-" and "." too, except between digits (dates, times, versions: "2026-12-25", "10.15").
	$title = (string) preg_replace( '/_+|(?<!\d)[\-.]+|[\-.]+(?!\d)/u', ' ', (string) $base );
	$title = trim( (string) preg_replace( '/\s+/u', ' ', $title ) );
	if ( '' === $title ) {
		return '';
	}
	return function_exists( 'mb_strtoupper' )
		? mb_strtoupper( mb_substr( $title, 0, 1 ) ) . mb_substr( $title, 1 )
		: ucfirst( $title );
}

/**
 * Same letters and digits, ignoring case, spaces and punctuation ("My_Photo-1" = "my photo 1").
 *
 * @param string $text Text.
 * @return string
 */
function wpmt_upload_names_key( $text ) {
	$text = strtolower( remove_accents( wp_specialchars_decode( (string) $text, ENT_QUOTES ) ) );
	return (string) preg_replace( '/[^a-z0-9]+/', '', $text );
}

/**
 * Is this a camera/phone/screenshot name that says nothing about the picture ("IMG_1234", "DSC01234",
 * "Screenshot 2026-12-25 at 10.15", "WhatsApp Image 2026-01-02")?
 *
 * @param string $title Title.
 * @return bool
 */
function wpmt_upload_names_is_generic( $title ) {
	$words = array( 'img', 'image', 'images', 'dsc', 'dscn', 'dscf', 'pxl', 'mvimg', 'photo', 'pic', 'picture', 'screenshot', 'screen', 'shot', 'scan', 'whatsapp', 'untitled', 'copy', 'edited', 'final', 'file', 'at', 'am', 'pm', 'gopr', 'dji', 'vid' );
	// Letters only, one word per gap ("IMG_1234" -> "img"), then drop the generic words and see what is left.
	$text = ' ' . trim( (string) preg_replace( '/[^a-z]+/', ' ', strtolower( remove_accents( (string) $title ) ) ) ) . ' ';
	$text = (string) preg_replace( '/ (' . implode( '|', $words ) . ')(?= )/', ' ', $text );
	return strlen( str_replace( ' ', '', $text ) ) < 3;
}

/**
 * New attachment: readable title and alt text, for files uploaded in this request.
 *
 * @param int $attachment_id Attachment ID.
 */
function wpmt_upload_names_attachment( $attachment_id ) {
	$rules = wpmt_upload_rules_settings();
	if ( ( ! $rules['auto_title'] && ! $rules['auto_alt'] ) || '' !== wpmt_icons_uploading() ) {
		return;
	}

	// Which uploaded file is it? The title WordPress gave it is the original file name.
	$post     = get_post( $attachment_id );
	$original = '';
	foreach ( wpmt_upload_names_seen() as $name ) {
		if ( $post && '' !== wpmt_upload_names_key( $name ) && wpmt_upload_names_key( $name ) === wpmt_upload_names_key( $post->post_title ) ) {
			$original = $name;
			break;
		}
	}
	// A title stored in the photo itself (or set by code): not ours to change.
	if ( '' === $original ) {
		return;
	}

	$title = wpmt_upload_names_title( $original );
	if ( $rules['auto_title'] && '' !== $title && $title !== $post->post_title ) {
		wp_update_post(
			array(
				'ID'         => $attachment_id,
				'post_title' => $title,
			)
		);
	}

	if ( $rules['auto_alt'] && wp_attachment_is_image( $attachment_id ) && '' !== $title
		&& '' === (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true )
		&& ! wpmt_upload_names_is_generic( $title ) ) {
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $title ) );
	}
}
