<?php
/**
 * SVG & Icons tab, "Icon library" section: upload icons into a set (with a preview of the chosen files),
 * browse/search them, copy the shortcode or SVG code, move or delete them.
 * Handlers: admin/icons.php. Script: admin/js/icons.js. Logic: includes/icons.php, includes/icons-render.php.
 *
 * @package WP_Media_Toolkit
 */

defined( 'ABSPATH' ) || exit;

$wpmt_sets = wpmt_icons_sets();
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters.
$wpmt_set_id = isset( $_GET['icon_set'] ) ? absint( $_GET['icon_set'] ) : 0;
$wpmt_search = isset( $_GET['icon_search'] ) ? sanitize_text_field( wp_unslash( $_GET['icon_search'] ) ) : '';
$wpmt_paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
// phpcs:enable

$wpmt_query = new WP_Query(
	array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => 96,
		'paged'          => $wpmt_paged,
		'orderby'        => 'title',
		'order'          => 'ASC',
		's'              => $wpmt_search,
		'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Listing icons.
			$wpmt_set_id
				? array(
					'taxonomy' => WPMT_ICON_TAX,
					'terms'    => $wpmt_set_id,
				)
				: array(
					'taxonomy' => WPMT_ICON_TAX,
					'operator' => 'EXISTS',
				),
		),
	)
);
$wpmt_here = add_query_arg(
	array_filter(
		array(
			'icon_set'    => $wpmt_set_id,
			'icon_search' => $wpmt_search,
			'paged'       => $wpmt_paged > 1 ? $wpmt_paged : 0,
		)
	),
	wpmt_tab_url( 'icons', 'library' )
);
$wpmt_max_files = (int) ini_get( 'max_file_uploads' );
?>
<p class="wpmt-intro">
	<?php esc_html_e( 'Keep your icons in sets and use them anywhere: SVG, PNG, JPEG or WebP. Icons are stored per set in uploads/wpmt-icons/, not in the year/month folders.', 'wp-media-toolkit' ); ?>
</p>

<?php wpmt_icons_render_report(); ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="wpmt-tool wpmt-icon-upload">
	<h3><?php esc_html_e( 'Add icons', 'wp-media-toolkit' ); ?></h3>
	<input type="hidden" name="action" value="wpmt_icons_upload">
	<?php wp_nonce_field( 'wpmt_icons_upload' ); ?>
	<p class="wpmt-icon-upload-row">
		<label>
			<?php esc_html_e( 'Set:', 'wp-media-toolkit' ); ?>
			<select name="set" id="wpmt-icon-set-choice">
				<?php foreach ( $wpmt_sets as $wpmt_set ) : ?>
					<option value="<?php echo esc_attr( $wpmt_set->term_id ); ?>" <?php selected( $wpmt_set_id, $wpmt_set->term_id ); ?>><?php echo esc_html( $wpmt_set->name ); ?></option>
				<?php endforeach; ?>
				<option value="new" <?php selected( ! $wpmt_sets ); ?>><?php esc_html_e( 'New set...', 'wp-media-toolkit' ); ?></option>
			</select>
		</label>
		<label id="wpmt-icon-new-set" <?php echo $wpmt_sets ? 'hidden' : ''; ?>>
			<span class="screen-reader-text"><?php esc_html_e( 'Name of the new set', 'wp-media-toolkit' ); ?></span>
			<input type="text" name="new_set" class="regular-text" maxlength="100" placeholder="<?php esc_attr_e( 'Name of the new set, e.g. Arrows', 'wp-media-toolkit' ); ?>">
		</label>
	</p>
	<p>
		<input type="file" name="icons[]" id="wpmt-icon-files" multiple accept=".svg,.png,.jpg,.jpeg,.webp,image/svg+xml,image/png,image/jpeg,image/webp">
	</p>
	<ul class="wpmt-icon-preview" id="wpmt-icon-preview" aria-live="polite"></ul>
	<p class="description">
		<?php
		printf(
			/* translators: 1: number of files, 2: size, e.g. "8 MB". */
			esc_html__( 'Up to %1$s files at once, each at most 2 MB (this server accepts %2$s per upload in total). A file name already in the set gets a number, e.g. arrow-1.svg.', 'wp-media-toolkit' ),
			esc_html( number_format_i18n( $wpmt_max_files ? $wpmt_max_files : 20 ) ),
			esc_html( size_format( wp_max_upload_size() ) )
		);
		?>
		<?php esc_html_e( 'Every SVG is checked: files with scripts, events or links to outside files are refused, and styles and editor data are removed.', 'wp-media-toolkit' ); ?>
	</p>
	<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Upload icons', 'wp-media-toolkit' ); ?></button></p>
</form>

<form method="get" action="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>" class="wpmt-icon-filter">
	<input type="hidden" name="page" value="<?php echo esc_attr( WPMT_PAGE ); ?>">
	<input type="hidden" name="tab" value="icons">
	<input type="hidden" name="section" value="library">
	<label>
		<span class="screen-reader-text"><?php esc_html_e( 'Icon set', 'wp-media-toolkit' ); ?></span>
		<select name="icon_set">
			<option value="0"><?php esc_html_e( 'All sets', 'wp-media-toolkit' ); ?></option>
			<?php foreach ( $wpmt_sets as $wpmt_set ) : ?>
				<option value="<?php echo esc_attr( $wpmt_set->term_id ); ?>" <?php selected( $wpmt_set_id, $wpmt_set->term_id ); ?>>
					<?php echo esc_html( sprintf( '%s (%s)', $wpmt_set->name, number_format_i18n( $wpmt_set->count ) ) ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</label>
	<label>
		<span class="screen-reader-text"><?php esc_html_e( 'Search icons', 'wp-media-toolkit' ); ?></span>
		<input type="search" name="icon_search" value="<?php echo esc_attr( $wpmt_search ); ?>" placeholder="<?php esc_attr_e( 'Search icons', 'wp-media-toolkit' ); ?>">
	</label>
	<button type="submit" class="button"><?php esc_html_e( 'Filter', 'wp-media-toolkit' ); ?></button>
	<span class="wpmt-muted">
		<?php
		/* translators: %s: number of icons. */
		echo esc_html( sprintf( _n( '%s icon', '%s icons', $wpmt_query->found_posts, 'wp-media-toolkit' ), number_format_i18n( $wpmt_query->found_posts ) ) );
		?>
	</span>
</form>

<?php if ( ! $wpmt_query->have_posts() ) : ?>
	<p class="wpmt-icon-empty"><?php echo esc_html( $wpmt_sets ? __( 'No icons found.', 'wp-media-toolkit' ) : __( 'No icons yet: create a set and upload your first icons above.', 'wp-media-toolkit' ) ); ?></p>
<?php else : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wpmt-icon-bulk">
		<input type="hidden" name="action" value="wpmt_icons_bulk">
		<input type="hidden" name="back" value="<?php echo esc_url( $wpmt_here ); ?>">
		<?php wp_nonce_field( 'wpmt_icons_bulk' ); ?>
		<p class="wpmt-icon-bulk-bar">
			<label><input type="checkbox" id="wpmt-icon-select-all"> <?php esc_html_e( 'Select all', 'wp-media-toolkit' ); ?></label>
			<label>
				<span class="screen-reader-text"><?php esc_html_e( 'Action for the selected icons', 'wp-media-toolkit' ); ?></span>
				<select name="bulk" id="wpmt-icon-bulk-action">
					<option value=""><?php esc_html_e( 'With selected icons...', 'wp-media-toolkit' ); ?></option>
					<?php foreach ( $wpmt_sets as $wpmt_set ) : ?>
						<?php /* translators: %s: icon set name. */ ?>
						<option value="move-<?php echo esc_attr( $wpmt_set->term_id ); ?>"><?php echo esc_html( sprintf( __( 'Move to "%s"', 'wp-media-toolkit' ), $wpmt_set->name ) ); ?></option>
					<?php endforeach; ?>
					<option value="delete"><?php esc_html_e( 'Delete', 'wp-media-toolkit' ); ?></option>
				</select>
			</label>
			<button type="submit" class="button"><?php esc_html_e( 'Apply', 'wp-media-toolkit' ); ?></button>
		</p>

		<ul class="wpmt-icon-grid">
			<?php foreach ( $wpmt_query->posts as $wpmt_icon ) : ?>
				<?php
				$wpmt_url   = wp_get_attachment_url( $wpmt_icon->ID );
				$wpmt_is_sv = 'image/svg+xml' === $wpmt_icon->post_mime_type;
				$wpmt_terms = get_the_terms( $wpmt_icon->ID, WPMT_ICON_TAX );
				$wpmt_type  = strtoupper( (string) pathinfo( (string) $wpmt_url, PATHINFO_EXTENSION ) );
				?>
				<li class="wpmt-icon-card">
					<label class="wpmt-icon-pick">
						<input type="checkbox" name="ids[]" value="<?php echo esc_attr( $wpmt_icon->ID ); ?>">
						<span class="screen-reader-text"><?php echo esc_html( $wpmt_icon->post_title ); ?></span>
					</label>
					<span class="wpmt-icon-type"><?php echo esc_html( $wpmt_type ); ?></span>
					<span class="wpmt-icon-image"><img src="<?php echo esc_url( $wpmt_url ); ?>" alt="" loading="lazy"></span>
					<strong class="wpmt-icon-name" title="<?php echo esc_attr( $wpmt_icon->post_title ); ?>"><?php echo esc_html( $wpmt_icon->post_title ); ?></strong>
					<span class="wpmt-icon-set"><?php echo esc_html( $wpmt_terms && ! is_wp_error( $wpmt_terms ) ? $wpmt_terms[0]->name : '' ); ?></span>
					<span class="wpmt-icon-actions">
						<button type="button" class="button-link" data-wpmt-copy="<?php echo esc_attr( '[wpmt_icon id="' . $wpmt_icon->ID . '"]' ); ?>"><?php esc_html_e( 'Shortcode', 'wp-media-toolkit' ); ?></button>
						<?php if ( $wpmt_is_sv ) : ?>
							<button type="button" class="button-link" data-wpmt-copy-url="<?php echo esc_url( $wpmt_url ); ?>"><?php esc_html_e( 'SVG code', 'wp-media-toolkit' ); ?></button>
						<?php else : ?>
							<button type="button" class="button-link" data-wpmt-copy="<?php echo esc_attr( $wpmt_url ); ?>"><?php esc_html_e( 'Address', 'wp-media-toolkit' ); ?></button>
						<?php endif; ?>
						<a href="<?php echo esc_url( (string) get_edit_post_link( $wpmt_icon->ID ) ); ?>"><?php esc_html_e( 'Rename', 'wp-media-toolkit' ); ?></a>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	</form>

	<?php
	$wpmt_pages = paginate_links(
		array(
			'base'    => add_query_arg( 'paged', '%#%', remove_query_arg( 'paged', $wpmt_here ) ),
			'format'  => '',
			'current' => $wpmt_paged,
			'total'   => $wpmt_query->max_num_pages,
		)
	);
	if ( $wpmt_pages ) {
		echo '<p class="wpmt-icon-pages">' . wp_kses_post( $wpmt_pages ) . '</p>';
	}
	?>
<?php endif; ?>

<div class="wpmt-note">
	<strong><?php esc_html_e( 'Using an icon', 'wp-media-toolkit' ); ?></strong>
	<ul>
		<li><?php esc_html_e( 'Shortcode: paste it in a post, page or Shortcode block, e.g. [wpmt_icon id="12" size="32"]. Options: size (px), class, title (read out by screen readers). You can also use set="Arrows" name="Arrow right" instead of id.', 'wp-media-toolkit' ); ?></li>
		<li><?php esc_html_e( 'SVG icons are shown inline, so an icon drawn with "currentColor" takes the text color around it. Their IDs are made unique on the page, so icons never clash, even the same icon twice. Add inline="no" to show an SVG as a normal image instead (cached by the browser, but its colors can\'t change with CSS).', 'wp-media-toolkit' ); ?></li>
		<li><?php esc_html_e( 'Icons are also in the Media Library, so you can insert them with the Image block. They get no extra sizes, watermark or General Settings limits.', 'wp-media-toolkit' ); ?></li>
	</ul>
</div>
