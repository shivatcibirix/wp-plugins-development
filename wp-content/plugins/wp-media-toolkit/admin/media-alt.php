<?php
/**
 * Missing alt text report and quick editing (roadmap #32).
 *
 * - Media Library list view: "Alt text" column (the text, or "Missing"), edited in place without leaving the
 *   list (admin/js/media-alt.js, AJAX 'wpmt_alt_save'), and an "Alt text" filter (All / Missing / Has alt text).
 * - Overview tab: how many images have no alt text (wpmt_alt_stats()), with a link to the filtered list.
 *
 * Counts images (image/* mime types, SVG included) that are not in the trash, without the icon library's icons
 * (taxonomy wpmt_icon_set: decorative, placed with their own label). Alt text = WordPress' own post meta
 * '_wp_attachment_image_alt'; missing = no meta or an empty value. Nothing new is stored.
 * Shown to users with wpmt_capability(); saving also needs edit_post on the image.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'manage_media_columns', 'wpmt_media_alt_column', 25 );
add_action( 'manage_media_custom_column', 'wpmt_media_alt_column_content', 10, 2 );
add_action( 'restrict_manage_posts', 'wpmt_media_alt_filter_dropdown', 12, 2 );
add_action( 'pre_get_posts', 'wpmt_media_alt_filter_query' );
add_action( 'wp_ajax_wpmt_alt_save', 'wpmt_ajax_alt_save' );
add_action( 'admin_enqueue_scripts', 'wpmt_media_alt_assets' );

/**
 * Images, and images without alt text (icons and trashed items not counted).
 *
 * @return array array( 'images' => int, 'missing' => int )
 */
function wpmt_alt_stats() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Simple live count.
	$row = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT COUNT(*) AS images, SUM( CASE WHEN m.meta_value IS NULL OR TRIM( m.meta_value ) = '' THEN 1 ELSE 0 END ) AS missing
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_wp_attachment_image_alt'
			WHERE p.post_type = 'attachment' AND p.post_status = 'inherit' AND p.post_mime_type LIKE %s
			AND p.ID NOT IN (
				SELECT tr.object_id FROM {$wpdb->term_relationships} tr
				INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				WHERE tt.taxonomy = %s
			)",
			$wpdb->esc_like( 'image/' ) . '%',
			WPMT_ICON_TAX
		)
	);
	return array(
		'images'  => $row ? (int) $row->images : 0,
		'missing' => $row ? (int) $row->missing : 0,
	);
}

/**
 * Add the "Alt text" column right after the file name.
 *
 * @param array $columns Column key => label.
 * @return array
 */
function wpmt_media_alt_column( $columns ) {
	if ( ! current_user_can( wpmt_capability() ) ) {
		return $columns;
	}
	$new = array( 'wpmt_alt' => __( 'Alt text', 'wp-media-toolkit' ) );
	if ( ! isset( $columns['title'] ) ) {
		return $columns + $new;
	}
	$result = array();
	foreach ( $columns as $key => $label ) {
		$result[ $key ] = $label;
		if ( 'title' === $key ) {
			$result += $new;
		}
	}
	return $result;
}

/**
 * Does this attachment take alt text here? (Images, not library icons.)
 *
 * @param int $post_id Attachment ID.
 * @return bool
 */
function wpmt_media_alt_applies( $post_id ) {
	return wp_attachment_is_image( $post_id ) && ! wpmt_icons_is_icon( $post_id );
}

/**
 * The cell: the alt text (or "Missing") and an Edit / Add button.
 *
 * @param int $post_id Attachment ID.
 * @return string HTML.
 */
function wpmt_media_alt_cell_html( $post_id ) {
	if ( ! wpmt_media_alt_applies( $post_id ) ) {
		return '<span aria-hidden="true">&#8212;</span><span class="screen-reader-text">' . esc_html__( 'No alt text needed (not an image, or a library icon)', 'wp-media-toolkit' ) . '</span>';
	}
	$alt  = trim( (string) get_post_meta( $post_id, '_wp_attachment_image_alt', true ) );
	$html = '' === $alt
		? '<span class="wpmt-status wpmt-status-no">' . esc_html__( 'Missing', 'wp-media-toolkit' ) . '</span>'
		: '<span class="wpmt-alt-text">' . esc_html( $alt ) . '</span>';

	if ( current_user_can( 'edit_post', $post_id ) ) {
		$html .= sprintf(
			' <button type="button" class="button-link wpmt-alt-edit" data-id="%1$d" data-alt="%2$s" aria-label="%3$s">%4$s</button>',
			(int) $post_id,
			esc_attr( $alt ),
			/* translators: %s: image title. */
			esc_attr( sprintf( __( 'Edit the alt text of "%s"', 'wp-media-toolkit' ), get_the_title( $post_id ) ) ),
			'' === $alt ? esc_html__( 'Add', 'wp-media-toolkit' ) : esc_html__( 'Edit', 'wp-media-toolkit' )
		);
	}
	return '<div class="wpmt-alt-cell">' . $html . '</div>';
}

/**
 * Print the column.
 *
 * @param string $column  Column key.
 * @param int    $post_id Attachment ID.
 */
function wpmt_media_alt_column_content( $column, $post_id ) {
	if ( 'wpmt_alt' === $column ) {
		echo wpmt_media_alt_cell_html( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wpmt_media_alt_cell_html().
	}
}

/**
 * Current value of the filter: 'missing', 'has' or ''.
 *
 * @return string
 */
function wpmt_media_alt_filter_value() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
	$value = isset( $_GET['wpmt_alt'] ) ? sanitize_key( wp_unslash( $_GET['wpmt_alt'] ) ) : '';
	return in_array( $value, array( 'missing', 'has' ), true ) ? $value : '';
}

/**
 * The "Alt text" dropdown next to the Media Library's other filters (list view).
 *
 * @param string $post_type Post type of the list.
 * @param string $which     'top' or 'bottom' table navigation.
 */
function wpmt_media_alt_filter_dropdown( $post_type, $which = 'top' ) {
	if ( 'attachment' !== $post_type || 'top' !== $which || ! current_user_can( wpmt_capability() ) ) {
		return;
	}
	$current = wpmt_media_alt_filter_value();
	$options = array(
		''        => __( 'All alt text', 'wp-media-toolkit' ),
		'missing' => __( 'Missing alt text', 'wp-media-toolkit' ),
		'has'     => __( 'Has alt text', 'wp-media-toolkit' ),
	);
	?>
	<label for="wpmt-alt-filter" class="screen-reader-text"><?php esc_html_e( 'Filter by alt text', 'wp-media-toolkit' ); ?></label>
	<select name="wpmt_alt" id="wpmt-alt-filter">
		<?php foreach ( $options as $value => $label ) : ?>
			<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $label ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}

/**
 * Apply the filter: images only, icons left out, alt meta missing/empty or filled.
 *
 * @param WP_Query $query Query.
 */
function wpmt_media_alt_filter_query( $query ) {
	global $pagenow;

	if ( ! is_admin() || 'upload.php' !== $pagenow || ! $query->is_main_query() ) {
		return;
	}
	$value = wpmt_media_alt_filter_value();
	if ( '' === $value || ! current_user_can( wpmt_capability() ) ) {
		return;
	}

	$meta_query = $query->get( 'meta_query' );
	$meta_query = is_array( $meta_query ) ? $meta_query : array();
	if ( 'missing' === $value ) {
		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'     => '_wp_attachment_image_alt',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'   => '_wp_attachment_image_alt',
				'value' => '',
			),
		);
	} else {
		$meta_query[] = array(
			'key'     => '_wp_attachment_image_alt',
			'value'   => '',
			'compare' => '!=',
		);
	}
	$query->set( 'meta_query', $meta_query );

	$tax_query   = $query->get( 'tax_query' );
	$tax_query   = is_array( $tax_query ) ? $tax_query : array();
	$tax_query[] = array(
		'taxonomy' => WPMT_ICON_TAX,
		'operator' => 'NOT EXISTS',
	);
	$query->set( 'tax_query', $tax_query );

	if ( ! $query->get( 'post_mime_type' ) ) {
		$query->set( 'post_mime_type', 'image' );
	}
}

/**
 * Save one image's alt text (empty = remove it). Answers with the new cell.
 */
function wpmt_ajax_alt_save() {
	check_ajax_referer( 'wpmt_alt_edit', 'nonce' );
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	if ( ! current_user_can( wpmt_capability() ) || ! $id || ! current_user_can( 'edit_post', $id ) || ! wpmt_media_alt_applies( $id ) ) {
		wp_send_json_error( array( 'message' => __( 'You can\'t change the alt text of this item.', 'wp-media-toolkit' ) ), 403 );
	}

	$alt = isset( $_POST['alt'] ) ? sanitize_text_field( wp_unslash( $_POST['alt'] ) ) : '';
	$alt = function_exists( 'mb_substr' ) ? mb_substr( $alt, 0, 1000 ) : substr( $alt, 0, 1000 );
	if ( '' === $alt ) {
		delete_post_meta( $id, '_wp_attachment_image_alt' );
	} else {
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	}

	wp_send_json_success(
		array(
			'html'    => wpmt_media_alt_cell_html( $id ),
			'message' => '' === $alt ? __( 'Alt text removed.', 'wp-media-toolkit' ) : __( 'Alt text saved.', 'wp-media-toolkit' ),
		)
	);
}

/**
 * Script for editing in place (Media Library list view).
 *
 * @param string $hook Current admin page hook.
 */
function wpmt_media_alt_assets( $hook ) {
	if ( 'upload.php' !== $hook || ! current_user_can( wpmt_capability() ) ) {
		return;
	}
	wp_enqueue_script( 'wpmt-media-alt', WPMT_URL . 'admin/js/media-alt.js', array(), WPMT_VERSION, true );
	wp_localize_script(
		'wpmt-media-alt',
		'wpmtMediaAlt',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'wpmt_alt_edit' ),
			'i18n'    => array(
				'label'  => __( 'Alt text', 'wp-media-toolkit' ),
				'help'   => __( 'Describe what the image shows, for visitors who can\'t see it. Enter saves, Esc cancels.', 'wp-media-toolkit' ),
				'save'   => __( 'Save', 'wp-media-toolkit' ),
				'cancel' => __( 'Cancel', 'wp-media-toolkit' ),
				'saving' => __( 'Saving...', 'wp-media-toolkit' ),
				'error'  => __( 'The alt text could not be saved. Please try again.', 'wp-media-toolkit' ),
			),
		)
	);
}
