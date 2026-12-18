<?php
/**
 * Screen: Entries.
 *
 * Data from wpfw_render_entries_page() in admin/entries.php:
 *   $args['forms']    All forms (with entries_count, unread_count) for the form picker.
 *   $args['form']     Current form row (null if there are no forms).
 *   $args['columns']  Table columns: the first fields of the form (wpfw_entries_list_columns()).
 *   $args['sortable'] Names of the columns that can be sorted (text / email fields).
 *   $args['entries']    Entry rows for this page.
 *   $args['counts']     Entries per status: '' (all), unread, read, favourite (shown in the status dropdown).
 *   $args['list_args']  Current filters + page: array( 'status' => ..., 'search' => ..., 'paged' => ... ).
 *   $args['total'], $args['pages'], $args['page'], $args['per_page']  Pagination (of the filtered list).
 *
 * The filter bar is a GET form and pagination uses normal links (?status=unread&s=john&paged=N): each is a full page load.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$forms     = $args['forms'];
$form      = $args['form'];
$columns   = $args['columns'];
$entries   = $args['entries'];
$counts    = $args['counts'];
$list_args = $args['list_args'];
$total     = $args['total'];

$date_format = get_option( 'date_format' );
$time_format = get_option( 'time_format' );

wpfw_admin_view( 'header' );
?>
<div class="wrap wpfw-wrap">
	<div class="wpfw-page-head">
		<div>
			<h1 class="wpfw-page-title"><?php esc_html_e( 'Entries', 'wp-form-wizard' ); ?></h1>
			<?php if ( $form ) : ?>
				<?php
				// Count per status, each a link to the list with that filter (the current one in bold).
				$status_summary = array(
					/* translators: %s: number of entries (not trashed) */
					''          => _n( '%s entry', '%s entries', $counts[''], 'wp-form-wizard' ),
					/* translators: %s: number of unread entries */
					'unread'    => __( '%s unread', 'wp-form-wizard' ),
					/* translators: %s: number of read entries */
					'read'      => __( '%s read', 'wp-form-wizard' ),
					/* translators: %s: number of favourite entries */
					'favourite' => _n( '%s favourite', '%s favourites', $counts['favourite'], 'wp-form-wizard' ),
					/* translators: %s: number of entries in the trash */
					'trash'     => __( '%s in trash', 'wp-form-wizard' ),
				);
				$summary_links  = array();
				foreach ( $status_summary as $summary_key => $summary_text ) {
					$summary_text = esc_html( sprintf( $summary_text, number_format_i18n( $counts[ $summary_key ] ) ) );

					$summary_links[] = $summary_key === $list_args['status']
						? '<strong class="is-current" aria-current="page">' . $summary_text . '</strong>'
						: '<a href="' . esc_url( wpfw_entries_list_url( $form->id, array( 'status' => $summary_key ) ) ) . '">' . $summary_text . '</a>';
				}
				?>
				<p class="wpfw-page-subtitle wpfw-status-summary">
					<?php echo implode( ' <span aria-hidden="true">&middot;</span> ', $summary_links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above. ?>
				</p>
			<?php endif; ?>
		</div>

		<?php if ( $forms ) : ?>
			<div class="wpfw-page-actions">
				<form class="wpfw-form-picker" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
					<input type="hidden" name="page" value="wpfw-entries">
					<label for="wpfw-entries-form"><?php esc_html_e( 'Form', 'wp-form-wizard' ); ?></label>
					<select id="wpfw-entries-form" name="form_id" class="wpfw-autosubmit">
						<?php foreach ( $forms as $item ) : ?>
							<option value="<?php echo absint( $item->id ); ?>" <?php selected( (int) $item->id, (int) $form->id ); ?>>
								<?php
								/* translators: 1: form title, 2: number of entries */
								echo esc_html( sprintf( __( '%1$s (%2$s)', 'wp-form-wizard' ), '' !== $item->title ? $item->title : __( '(no title)', 'wp-form-wizard' ), number_format_i18n( $item->entries_count ) ) );
								?>
							</option>
						<?php endforeach; ?>
					</select>
					<noscript><button type="submit" class="button button-primary wpfw-btn"><?php esc_html_e( 'View', 'wp-form-wizard' ); ?></button></noscript>
				</form>

				<?php if ( $total ) : ?>
					<!-- Downloads the entries the current filters show (all pages, same sort): admin/entries-export.php -->
					<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_entries_export_url( $form->id, $list_args ) ); ?>"
						title="<?php echo esc_attr( sprintf( /* translators: %s: number of entries */ _n( 'Download %s entry (current filters) as a CSV file', 'Download %s entries (current filters) as a CSV file', $total, 'wp-form-wizard' ), number_format_i18n( $total ) ) ); ?>">
						<span class="dashicons dashicons-download" aria-hidden="true"></span>
						<?php esc_html_e( 'Export CSV', 'wp-form-wizard' ); ?>
					</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<hr class="wp-header-end">

	<?php if ( ! empty( $args['notice'] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $args['notice']['type'] ); ?> is-dismissible"><p><?php echo esc_html( $args['notice']['message'] ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! $forms ) : ?>

		<div class="wpfw-card wpfw-empty">
			<span class="dashicons dashicons-list-view" aria-hidden="true"></span>
			<h2><?php esc_html_e( 'No forms yet', 'wp-form-wizard' ); ?></h2>
			<p><?php esc_html_e( 'Create a form first; its submissions will show here.', 'wp-form-wizard' ); ?></p>
			<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_admin_url( 'wpfw-forms' ) ); ?>"><?php esc_html_e( 'Go to All Forms', 'wp-form-wizard' ); ?></a>
		</div>

	<?php elseif ( ! $counts[''] && ! $counts['trash'] ) : ?>

		<div class="wpfw-card wpfw-empty">
			<span class="dashicons dashicons-list-view" aria-hidden="true"></span>
			<h2><?php esc_html_e( 'No entries yet', 'wp-form-wizard' ); ?></h2>
			<p><?php esc_html_e( 'When someone submits this form, the entry will show here.', 'wp-form-wizard' ); ?></p>
			<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_form_preview_url( $form->id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview Form', 'wp-form-wizard' ); ?></a>
		</div>

	<?php else : ?>

		<?php
		$is_filtered = '' !== $list_args['status'] || '' !== $list_args['search'];
		$in_trash    = 'trash' === $list_args['status'];
		?>

		<div class="wpfw-toolbar">
			<?php if ( $entries ) : ?>
				<!--
					Bulk actions (like WordPress list tables): POST to this same list URL, handled by
					wpfw_handle_entries_bulk_action() before the page loads. The row checkboxes are in the
					table below and belong to this form through their form="wpfw-bulk-form" attribute.
				-->
				<form id="wpfw-bulk-form" class="wpfw-bulk" method="post" action="<?php echo esc_url( wpfw_entries_list_url( $form->id, $list_args ) ); ?>">
					<?php wp_nonce_field( 'wpfw_bulk_entries' ); ?>
					<input type="hidden" name="wpfw_bulk" value="1">

					<label class="screen-reader-text" for="wpfw-bulk-action"><?php esc_html_e( 'Select bulk action', 'wp-form-wizard' ); ?></label>
					<select id="wpfw-bulk-action" name="wpfw_bulk_action">
						<option value=""><?php esc_html_e( 'Bulk actions', 'wp-form-wizard' ); ?></option>
						<?php
						// Actions that ask first (the "Apply" click is handled in assets/js/admin.js).
						$bulk_confirms = array(
							'delete' => __( 'Delete the selected entries permanently? This cannot be undone.', 'wp-form-wizard' ),
							'trash'  => __( 'Move the selected entries to the Trash? You can restore them from the Trash later.', 'wp-form-wizard' ),
						);
						foreach ( wpfw_entries_bulk_actions( $in_trash ) as $bulk_key => $bulk_label ) :
							?>
							<option value="<?php echo esc_attr( $bulk_key ); ?>"<?php echo isset( $bulk_confirms[ $bulk_key ] ) ? ' data-wpfw-confirm="' . esc_attr( $bulk_confirms[ $bulk_key ] ) . '"' : ''; ?>><?php echo esc_html( $bulk_label ); ?></option>
						<?php endforeach; ?>
					</select>

					<button type="submit" class="button button-primary wpfw-btn wpfw-bulk-apply">
						<span class="dashicons dashicons-yes" aria-hidden="true"></span>
						<?php esc_html_e( 'Apply', 'wp-form-wizard' ); ?>
					</button>

					<?php if ( $in_trash ) : ?>
						<button type="submit" name="wpfw_empty_trash" value="1" class="button button-primary wpfw-btn" data-wpfw-confirm="<?php esc_attr_e( 'Delete all entries in the Trash permanently? This cannot be undone.', 'wp-form-wizard' ); ?>">
							<span class="dashicons dashicons-trash" aria-hidden="true"></span>
							<?php esc_html_e( 'Empty Trash', 'wp-form-wizard' ); ?>
						</button>
					<?php endif; ?>
				</form>
			<?php endif; ?>

			<!-- Filter bar: a GET form, "Filter" reloads the page from page 1. -->
			<form class="wpfw-filters" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="wpfw-entries">
				<input type="hidden" name="form_id" value="<?php echo absint( $form->id ); ?>">
				<?php // Keep the current sort when filtering. ?>
				<?php if ( '' !== $list_args['orderby'] ) : ?>
					<input type="hidden" name="orderby" value="<?php echo esc_attr( $list_args['orderby'] ); ?>">
				<?php endif; ?>
				<?php if ( '' !== $list_args['order'] ) : ?>
					<input type="hidden" name="order" value="<?php echo esc_attr( $list_args['order'] ); ?>">
				<?php endif; ?>

				<label class="screen-reader-text" for="wpfw-filter-status"><?php esc_html_e( 'Filter by status', 'wp-form-wizard' ); ?></label>
				<select id="wpfw-filter-status" name="status">
					<?php foreach ( wpfw_entry_status_filters() as $filter_key => $filter_label ) : ?>
						<option value="<?php echo esc_attr( $filter_key ); ?>" <?php selected( $list_args['status'], $filter_key ); ?>>
							<?php
							/* translators: 1: status name, 2: number of entries */
							echo esc_html( sprintf( __( '%1$s (%2$s)', 'wp-form-wizard' ), '' === $filter_key ? __( 'All statuses', 'wp-form-wizard' ) : $filter_label, number_format_i18n( $counts[ $filter_key ] ) ) );
							?>
						</option>
					<?php endforeach; ?>
				</select>

				<span class="wpfw-search">
					<label class="screen-reader-text" for="wpfw-filter-search"><?php esc_html_e( 'Search entries', 'wp-form-wizard' ); ?></label>
					<span class="dashicons dashicons-search" aria-hidden="true"></span>
					<input type="search" id="wpfw-filter-search" name="s" value="<?php echo esc_attr( $list_args['search'] ); ?>" placeholder="<?php esc_attr_e( 'Search entries...', 'wp-form-wizard' ); ?>">
				</span>

				<button type="submit" class="button button-primary wpfw-btn">
					<span class="dashicons dashicons-filter" aria-hidden="true"></span>
					<?php esc_html_e( 'Filter', 'wp-form-wizard' ); ?>
				</button>

				<?php if ( $is_filtered ) : ?>
					<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_entries_list_url( $form->id ) ); ?>">
						<span class="dashicons dashicons-image-rotate" aria-hidden="true"></span>
						<?php esc_html_e( 'Reset', 'wp-form-wizard' ); ?>
					</a>
				<?php endif; ?>
			</form>
		</div>

		<?php if ( ! $entries ) : ?>

			<div class="wpfw-card wpfw-empty">
				<?php if ( '' !== $list_args['search'] ) : ?>
					<span class="dashicons dashicons-search" aria-hidden="true"></span>
					<h2><?php esc_html_e( 'No entries found', 'wp-form-wizard' ); ?></h2>
					<p>
						<?php
						/* translators: %s: search text */
						echo esc_html( sprintf( __( 'No entries match "%s". Try another search or status.', 'wp-form-wizard' ), $list_args['search'] ) );
						?>
					</p>
				<?php else : ?>
					<?php
					$empty_icons = array(
						'favourite' => 'dashicons-star-empty',
						'trash'     => 'dashicons-trash',
					);
					?>
					<span class="dashicons <?php echo esc_attr( isset( $empty_icons[ $list_args['status'] ] ) ? $empty_icons[ $list_args['status'] ] : 'dashicons-list-view' ); ?>" aria-hidden="true"></span>
					<h2>
						<?php
						$empty_titles = array(
							'unread'    => __( 'No unread entries', 'wp-form-wizard' ),
							'read'      => __( 'No read entries', 'wp-form-wizard' ),
							'favourite' => __( 'No favourite entries', 'wp-form-wizard' ),
							'trash'     => __( 'The Trash is empty', 'wp-form-wizard' ),
						);
						echo esc_html( isset( $empty_titles[ $list_args['status'] ] ) ? $empty_titles[ $list_args['status'] ] : __( 'No entries', 'wp-form-wizard' ) );
						?>
					</h2>
					<?php if ( 'favourite' === $list_args['status'] ) : ?>
						<p><?php esc_html_e( 'Click the star next to an entry to add it to your favourites.', 'wp-form-wizard' ); ?></p>
					<?php elseif ( $in_trash ) : ?>
						<p><?php esc_html_e( 'Entries you move to the Trash show here. You can restore them or delete them permanently.', 'wp-form-wizard' ); ?></p>
					<?php endif; ?>
				<?php endif; ?>
				<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_entries_list_url( $form->id ) ); ?>"><?php esc_html_e( 'Show all entries', 'wp-form-wizard' ); ?></a>
			</div>

		<?php else : ?>

		<div class="wpfw-card wpfw-table-card">
			<div class="wpfw-table-scroll">
				<table class="wpfw-table wpfw-entries-table">
					<thead>
						<tr>
							<td class="wpfw-col-check">
								<label class="wpfw-check">
									<span class="screen-reader-text"><?php esc_html_e( 'Select all entries on this page', 'wp-form-wizard' ); ?></span>
									<input type="checkbox" class="wpfw-check-all">
								</label>
							</td>
							<th class="wpfw-col-id"><?php esc_html_e( 'ID', 'wp-form-wizard' ); ?></th>
							<?php
							// Sortable headers are links (page reload): wpfw_entries_sortable_th() in admin/entries.php.
							foreach ( $columns as $column ) :
								$column_label = ! empty( $column['label'] ) ? $column['label'] : $column['name'];
								if ( in_array( $column['name'], $args['sortable'], true ) ) :
									echo wpfw_entries_sortable_th( $column_label, $column['name'], $form->id, $list_args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the function.
								else :
									?>
									<th><?php echo esc_html( $column_label ); ?></th>
									<?php
								endif;
							endforeach;

							echo wpfw_entries_sortable_th( __( 'Submitted', 'wp-form-wizard' ), 'date', $form->id, $list_args, 'wpfw-col-date' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the function.
							?>
							<th class="wpfw-col-actions"><?php esc_html_e( 'Actions', 'wp-form-wizard' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						foreach ( $entries as $entry ) :
							$values    = wpfw_get_entry_values( $entry );
							$is_unread = 'unread' === $entry->status;
							$is_fav    = (int) $entry->is_favourite;
							$view_url  = wpfw_entry_view_url( $entry->id, $list_args );
							$fav_label = $is_fav ? __( 'Remove from favourites', 'wp-form-wizard' ) : __( 'Add to favourites', 'wp-form-wizard' );
							?>
							<!-- Whole row opens the entry (assets/js/admin.js); the # link does the same without JS. Unread rows are bold. -->
							<tr class="wpfw-row-link<?php echo $is_unread ? ' is-unread' : ''; ?>" data-href="<?php echo esc_url( $view_url ); ?>">
								<td class="wpfw-col-check">
									<label class="wpfw-check">
										<span class="screen-reader-text">
											<?php
											/* translators: %s: entry ID */
											echo esc_html( sprintf( __( 'Select entry #%s', 'wp-form-wizard' ), absint( $entry->id ) ) );
											?>
										</span>
										<input type="checkbox" name="entry_ids[]" value="<?php echo absint( $entry->id ); ?>" form="wpfw-bulk-form" class="wpfw-check-row">
									</label>
								</td>
								<td class="wpfw-col-id">
									<?php if ( ! $in_trash ) : ?>
										<!-- Star: toggles favourite and comes back to this same tab/page. -->
										<a class="wpfw-fav-toggle<?php echo $is_fav ? ' is-active' : ''; ?>" href="<?php echo esc_url( wpfw_entry_action_url( $entry->id, 'toggle_favourite', $list_args, 'list' ) ); ?>" title="<?php echo esc_attr( $fav_label ); ?>" aria-label="<?php echo esc_attr( $fav_label ); ?>">
											<span class="dashicons <?php echo esc_attr( $is_fav ? 'dashicons-star-filled' : 'dashicons-star-empty' ); ?>" aria-hidden="true"></span>
										</a>
									<?php endif; ?>
									<a href="<?php echo esc_url( $view_url ); ?>" title="<?php esc_attr_e( 'View entry', 'wp-form-wizard' ); ?>">#<?php echo absint( $entry->id ); ?></a>
								</td>

								<?php foreach ( $columns as $column ) : ?>
									<td>
										<?php
										$value = isset( $values[ $column['name'] ] ) ? $values[ $column['name'] ] : '';
										echo wpfw_entry_cell_html( $value, $column ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wpfw_entry_cell_html().
										?>
									</td>
								<?php endforeach; ?>

								<td class="wpfw-col-date">
									<span title="<?php echo esc_attr( mysql2date( $date_format . ' ' . $time_format, $entry->created_at ) ); ?>">
										<?php echo esc_html( mysql2date( $date_format, $entry->created_at ) ); ?>
									</span>
								</td>

								<!--
									Row actions: GET links with a nonce, handled by wpfw_handle_entry_action() (admin/entries.php),
									which redirects back to this same filtered list page with a notice.
								-->
								<td class="wpfw-col-actions">
									<div class="wpfw-entry-actions">
										<a href="<?php echo esc_url( $view_url ); ?>"><?php esc_html_e( 'View', 'wp-form-wizard' ); ?></a>
										<span class="wpfw-sep" aria-hidden="true">|</span>
										<?php if ( $in_trash ) : ?>
											<a href="<?php echo esc_url( wpfw_entry_action_url( $entry->id, 'restore', $list_args ) ); ?>"><?php esc_html_e( 'Restore', 'wp-form-wizard' ); ?></a>
											<span class="wpfw-sep" aria-hidden="true">|</span>
											<a class="wpfw-link-danger" href="<?php echo esc_url( wpfw_entry_action_url( $entry->id, 'delete', $list_args ) ); ?>" data-wpfw-confirm="<?php esc_attr_e( 'Delete this entry permanently? This cannot be undone.', 'wp-form-wizard' ); ?>"><?php esc_html_e( 'Delete Permanently', 'wp-form-wizard' ); ?></a>
										<?php else : ?>
											<a class="wpfw-link-danger" href="<?php echo esc_url( wpfw_entry_action_url( $entry->id, 'trash', $list_args ) ); ?>" data-wpfw-confirm="<?php esc_attr_e( 'Move this entry to the Trash? You can restore it from the Trash later.', 'wp-form-wizard' ); ?>"><?php esc_html_e( 'Trash', 'wp-form-wizard' ); ?></a>
										<?php endif; ?>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="wpfw-table-footer">
				<span class="wpfw-table-info">
					<?php
					$first = ( $args['page'] - 1 ) * $args['per_page'] + 1;
					$last  = $first + count( $entries ) - 1;
					/* translators: 1: first item number, 2: last item number, 3: total items */
					echo esc_html( sprintf( __( 'Showing %1$s–%2$s of %3$s', 'wp-form-wizard' ), number_format_i18n( $first ), number_format_i18n( $last ), number_format_i18n( $total ) ) );
					?>
				</span>

				<?php if ( $args['pages'] > 1 ) : ?>
					<nav class="wpfw-pagination" aria-label="<?php esc_attr_e( 'Entries pages', 'wp-form-wizard' ); ?>">
						<?php
						echo wp_kses_post(
							paginate_links(
								array(
									'base'      => add_query_arg( 'paged', '%#%', wpfw_entries_list_url( $form->id, array_merge( $list_args, array( 'paged' => 1 ) ) ) ),
									'format'    => '',
									'current'   => $args['page'],
									'total'     => $args['pages'],
									'prev_text' => '&lsaquo;',
									'next_text' => '&rsaquo;',
								)
							)
						);
						?>
					</nav>
				<?php endif; ?>
			</div>
		</div>

		<?php endif; // Entries in this tab. ?>

	<?php endif; ?>
</div>
