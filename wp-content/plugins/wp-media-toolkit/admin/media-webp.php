<?php
/**
 * Media Library list view: "WebP" status column and "With / Without WebP" filter (roadmap #16).
 *
 * Read-only. Uses the per-image post meta written by the WebP conversion (header of includes/webp.php):
 * '_wpmt_webp' (one entry per converted file) and the flag '_wpmt_has_webp' (bytes saved; only present
 * when the image has at least one WebP copy), which the filter queries with EXISTS / NOT EXISTS.
 *
 * Column and filter are shown only once WebP is in use (conversion or "Show to visitors" turned on,
 * or some image already has copies). The column can be hidden in Screen Options. Not in the grid view.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'manage_media_columns', 'wpmt_media_webp_column', 20 );
add_action( 'manage_media_custom_column', 'wpmt_media_webp_column_content', 10, 2 );
add_action( 'restrict_manage_posts', 'wpmt_media_webp_filter_dropdown', 10, 2 );
add_action( 'pre_get_posts', 'wpmt_media_webp_filter_query' );

/**
 * Is WebP in use on this site? (Decides whether the column and filter are shown.)
 *
 * @return bool
 */
function wpmt_media_webp_in_use() {
	static $in_use = null;

	if ( null === $in_use ) {
		$settings = wpmt_webp_settings();
		$in_use   = $settings['enabled'] || $settings['serve'] || wpmt_webp_stats()['images'] > 0;
	}
	return $in_use;
}

/**
 * Add the "WebP" column after "Dimensions" (or at the end).
 *
 * @param array $columns Column key => label.
 * @return array
 */
function wpmt_media_webp_column( $columns ) {
	if ( ! wpmt_media_webp_in_use() ) {
		return $columns;
	}

	$new = array( 'wpmt_webp' => __( 'WebP', 'wp-media-toolkit' ) );
	if ( ! isset( $columns['wpmt_dimensions'] ) ) {
		return $columns + $new;
	}

	$result = array();
	foreach ( $columns as $key => $label ) {
		$result[ $key ] = $label;
		if ( 'wpmt_dimensions' === $key ) {
			$result += $new;
		}
	}
	return $result;
}

/**
 * Print the WebP status of one file.
 *
 * - Yes: number of copies and how much smaller they are.
 * - No (copies were larger): converted, but no copy was smaller than its original.
 * - No: a JPEG/PNG without copies (yet).
 * - Already WebP / dash: WebP files, and types that are never converted (GIF, PDF...).
 *
 * @param string $column  Column key.
 * @param int    $post_id Attachment ID.
 */
function wpmt_media_webp_column_content( $column, $post_id ) {
	if ( 'wpmt_webp' !== $column ) {
		return;
	}

	$mime = get_post_mime_type( $post_id );
	if ( 'image/webp' === $mime ) {
		echo '<span class="wpmt-muted">' . esc_html__( 'Already WebP', 'wp-media-toolkit' ) . '</span>';
		return;
	}
	if ( ! array_key_exists( $mime, wpmt_webp_source_types() ) ) {
		echo '<span aria-hidden="true">&#8212;</span><span class="screen-reader-text">' . esc_html__( 'Not converted to WebP (not a JPEG or PNG)', 'wp-media-toolkit' ) . '</span>';
		return;
	}

	$record = get_post_meta( $post_id, WPMT_WEBP_META, true );
	$files  = is_array( $record ) && ! empty( $record['files'] ) && is_array( $record['files'] ) ? $record['files'] : array();
	$copies = 0;
	$before = 0;
	$after  = 0;

	foreach ( $files as $entry ) {
		if ( ! empty( $entry['webp'] ) ) {
			$copies++;
			$before += (int) $entry['source_bytes'];
			$after  += (int) $entry['webp_bytes'];
		}
	}

	if ( $copies ) {
		$percent = $before ? round( ( $before - $after ) / $before * 100 ) : 0;
		echo '<span class="wpmt-status wpmt-status-yes">' . esc_html__( 'Yes', 'wp-media-toolkit' ) . '</span>';
		printf(
			'<span class="wpmt-original">%s</span>',
			esc_html(
				sprintf(
					/* translators: 1: number of WebP copies, 2: percentage smaller, 3: bytes saved, e.g. "120 KB". */
					_n( '%1$s copy, %2$s%% smaller (%3$s)', '%1$s copies, %2$s%% smaller (%3$s)', $copies, 'wp-media-toolkit' ),
					number_format_i18n( $copies ),
					number_format_i18n( $percent ),
					size_format( max( 0, $before - $after ), 1 )
				)
			)
		);
		return;
	}

	echo '<span class="wpmt-status wpmt-status-no">' . esc_html__( 'No', 'wp-media-toolkit' ) . '</span>';
	if ( $files ) {
		echo '<span class="wpmt-original">' . esc_html__( 'WebP copies were larger, so none were kept', 'wp-media-toolkit' ) . '</span>';
	}
}

/**
 * Current value of the filter: 'yes', 'no' or ''.
 *
 * @return string
 */
function wpmt_media_webp_filter_value() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
	$value = isset( $_GET['wpmt_webp'] ) ? sanitize_key( wp_unslash( $_GET['wpmt_webp'] ) ) : '';
	return in_array( $value, array( 'yes', 'no' ), true ) ? $value : '';
}

/**
 * The "WebP" dropdown next to the Media Library's other filters (list view).
 *
 * @param string $post_type Post type of the list.
 * @param string $which     'top' or 'bottom' table navigation.
 */
function wpmt_media_webp_filter_dropdown( $post_type, $which = 'top' ) {
	if ( 'attachment' !== $post_type || 'top' !== $which || ! wpmt_media_webp_in_use() ) {
		return;
	}

	$current = wpmt_media_webp_filter_value();
	$options = array(
		''    => __( 'All WebP statuses', 'wp-media-toolkit' ),
		'yes' => __( 'With WebP copies', 'wp-media-toolkit' ),
		'no'  => __( 'Without WebP copies', 'wp-media-toolkit' ),
	);
	?>
	<label for="wpmt-webp-filter" class="screen-reader-text"><?php esc_html_e( 'Filter by WebP status', 'wp-media-toolkit' ); ?></label>
	<select name="wpmt_webp" id="wpmt-webp-filter">
		<?php foreach ( $options as $value => $label ) : ?>
			<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $label ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}

/**
 * Apply the filter to the Media Library list query.
 * "Without" lists only the image types chosen for conversion (JPEG/PNG), unless another type filter is set.
 *
 * @param WP_Query $query Query.
 */
function wpmt_media_webp_filter_query( $query ) {
	global $pagenow;

	if ( ! is_admin() || 'upload.php' !== $pagenow || ! $query->is_main_query() ) {
		return;
	}
	$value = wpmt_media_webp_filter_value();
	if ( '' === $value ) {
		return;
	}

	$meta_query   = $query->get( 'meta_query' );
	$meta_query   = is_array( $meta_query ) ? $meta_query : array();
	$meta_query[] = array(
		'key'     => WPMT_WEBP_FLAG,
		'compare' => 'yes' === $value ? 'EXISTS' : 'NOT EXISTS',
	);
	$query->set( 'meta_query', $meta_query );

	if ( 'no' === $value && ! $query->get( 'post_mime_type' ) ) {
		$types = wpmt_webp_settings()['types'];
		$query->set( 'post_mime_type', $types ? $types : array_keys( wpmt_webp_source_types() ) );
	}
}
