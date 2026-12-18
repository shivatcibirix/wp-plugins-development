<?php
/**
 * Screen: All Forms.
 *
 * Data comes from wpfw_render_forms_page() in admin/forms.php:
 *   $args['request']     Current filters (status, search, orderby, order, page, per_page).
 *   $args['forms']       Rows for this page (with entries_count, unread_count).
 *   $args['total']       Total matching forms.
 *   $args['total_pages'] Number of pages.
 *   $args['counts']      Counts per status + 'all'.
 *   $args['notice']      Success message after reload, or ''.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$request     = $args['request'];
$forms       = $args['forms'];
$total       = $args['total'];
$total_pages = $args['total_pages'];
$counts      = $args['counts'];
$is_filtered = '' !== $request['search'] || '' !== $request['status'];
$statuses    = wpfw_form_statuses();
$date_format = get_option( 'date_format' );
$time_format = get_option( 'time_format' );

wpfw_admin_view( 'header' );
?>
<div class="wrap wpfw-wrap">
	<div class="wpfw-page-head">
		<h1 class="wpfw-page-title"><?php esc_html_e( 'All Forms', 'wp-form-wizard' ); ?></h1>
		<?php // Creates a blank form and opens it in the editor (wpfw_handle_new_form() in admin/forms.php). ?>
		<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_new_form_url() ); ?>">
			<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
			<?php esc_html_e( 'Add New Form', 'wp-form-wizard' ); ?>
		</a>
	</div>
	<hr class="wp-header-end">

	<?php if ( $args['notice'] ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $args['notice'] ); ?></p></div>
	<?php endif; ?>

	<?php if ( $counts['all'] > 0 ) : ?>
		<div class="wpfw-toolbar">
			<ul class="wpfw-status-tabs">
				<?php
				$tabs = array( '' => __( 'All', 'wp-form-wizard' ) ) + $statuses;
				foreach ( $tabs as $tab_key => $tab_label ) :
					$tab_count = '' === $tab_key ? $counts['all'] : ( isset( $counts[ $tab_key ] ) ? $counts[ $tab_key ] : 0 );
					$tab_url   = wpfw_admin_url( 'wpfw-forms', $tab_key ? array( 'status' => $tab_key ) : array() );
					?>
					<li>
						<a href="<?php echo esc_url( $tab_url ); ?>" class="<?php echo $request['status'] === $tab_key ? 'is-active' : ''; ?>">
							<?php echo esc_html( $tab_label ); ?>
							<span class="wpfw-count"><?php echo absint( $tab_count ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>

			<form class="wpfw-search" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="wpfw-forms">
				<?php if ( $request['status'] ) : ?>
					<input type="hidden" name="status" value="<?php echo esc_attr( $request['status'] ); ?>">
				<?php endif; ?>
				<label class="screen-reader-text" for="wpfw-search-input"><?php esc_html_e( 'Search forms', 'wp-form-wizard' ); ?></label>
				<span class="dashicons dashicons-search" aria-hidden="true"></span>
				<input type="search" id="wpfw-search-input" name="s" value="<?php echo esc_attr( $request['search'] ); ?>" placeholder="<?php esc_attr_e( 'Search by title or ID...', 'wp-form-wizard' ); ?>">
				<button type="submit" class="button button-primary wpfw-btn">
					<span class="dashicons dashicons-search" aria-hidden="true"></span>
					<?php esc_html_e( 'Search', 'wp-form-wizard' ); ?>
				</button>
			</form>
		</div>
	<?php endif; ?>

	<?php if ( empty( $forms ) ) : ?>

		<div class="wpfw-card wpfw-empty">
			<?php if ( $is_filtered ) : ?>
				<span class="dashicons dashicons-search" aria-hidden="true"></span>
				<h2><?php esc_html_e( 'No forms found', 'wp-form-wizard' ); ?></h2>
				<p><?php esc_html_e( 'Try a different search or filter.', 'wp-form-wizard' ); ?></p>
				<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_admin_url( 'wpfw-forms' ) ); ?>"><?php esc_html_e( 'Clear filters', 'wp-form-wizard' ); ?></a>
			<?php else : ?>
				<span class="dashicons dashicons-feedback" aria-hidden="true"></span>
				<h2><?php esc_html_e( 'You have not created any forms yet', 'wp-form-wizard' ); ?></h2>
				<p><?php esc_html_e( 'Create your first form and add it to any page with a shortcode.', 'wp-form-wizard' ); ?></p>
				<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_new_form_url() ); ?>"><?php esc_html_e( 'Create Your First Form', 'wp-form-wizard' ); ?></a>
			<?php endif; ?>
		</div>

	<?php else : ?>

		<div class="wpfw-card wpfw-table-card">
			<table class="wpfw-table">
				<thead>
					<tr>
						<th class="wpfw-col-id"><?php wpfw_forms_sort_link( 'id', __( 'ID', 'wp-form-wizard' ), $request ); ?></th>
						<th class="wpfw-col-title"><?php wpfw_forms_sort_link( 'title', __( 'Title', 'wp-form-wizard' ), $request ); ?></th>
						<th class="wpfw-col-shortcode"><?php esc_html_e( 'Shortcode', 'wp-form-wizard' ); ?></th>
						<th class="wpfw-col-entries"><?php esc_html_e( 'Entries', 'wp-form-wizard' ); ?></th>
						<th class="wpfw-col-status"><?php esc_html_e( 'Status', 'wp-form-wizard' ); ?></th>
						<th class="wpfw-col-date"><?php wpfw_forms_sort_link( 'created_at', __( 'Created', 'wp-form-wizard' ), $request ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $forms as $form ) :
						$form_id      = absint( $form->id );
						$shortcode    = wpfw_get_shortcode( $form_id );
						$is_published = 'published' === $form->status;
						$title        = '' !== $form->title ? $form->title : __( '(no title)', 'wp-form-wizard' );
						?>
						<tr data-form-id="<?php echo $form_id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- absint. ?>">
							<td class="wpfw-col-id">#<?php echo $form_id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- absint. ?></td>

							<td class="wpfw-col-title">
								<a class="wpfw-form-title" href="<?php echo esc_url( wpfw_form_edit_url( $form_id ) ); ?>"><?php echo esc_html( $title ); ?></a>
								<div class="wpfw-row-actions">
									<a href="<?php echo esc_url( wpfw_form_edit_url( $form_id ) ); ?>"><?php esc_html_e( 'Edit', 'wp-form-wizard' ); ?></a>
									<span class="wpfw-sep" aria-hidden="true">|</span>
									<a href="<?php echo esc_url( wpfw_form_entries_url( $form_id ) ); ?>"><?php esc_html_e( 'Entries', 'wp-form-wizard' ); ?></a>
									<span class="wpfw-sep" aria-hidden="true">|</span>
									<a href="<?php echo esc_url( wpfw_form_preview_url( $form_id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview', 'wp-form-wizard' ); ?></a>
									<span class="wpfw-sep" aria-hidden="true">|</span>
									<button type="button" class="wpfw-link wpfw-action-duplicate" data-form-id="<?php echo $form_id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- absint. ?>"><?php esc_html_e( 'Duplicate', 'wp-form-wizard' ); ?></button>
									<span class="wpfw-sep" aria-hidden="true">|</span>
									<button type="button" class="wpfw-link wpfw-link-danger wpfw-action-delete" data-form-id="<?php echo $form_id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- absint. ?>"><?php esc_html_e( 'Delete', 'wp-form-wizard' ); ?></button>
								</div>
							</td>

							<td class="wpfw-col-shortcode">
								<button type="button" class="wpfw-shortcode" data-copy="<?php echo esc_attr( $shortcode ); ?>" title="<?php esc_attr_e( 'Click to copy', 'wp-form-wizard' ); ?>">
									<code><?php echo esc_html( $shortcode ); ?></code>
									<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
								</button>
							</td>

							<td class="wpfw-col-entries">
								<a href="<?php echo esc_url( wpfw_form_entries_url( $form_id ) ); ?>"><?php echo esc_html( number_format_i18n( $form->entries_count ) ); ?></a>
								<?php if ( (int) $form->unread_count > 0 ) : ?>
									<span class="wpfw-badge">
										<?php
										/* translators: %s: number of unread entries */
										echo esc_html( sprintf( __( '%s new', 'wp-form-wizard' ), number_format_i18n( $form->unread_count ) ) );
										?>
									</span>
								<?php endif; ?>
							</td>

							<td class="wpfw-col-status">
								<label class="wpfw-switch">
									<input type="checkbox" class="wpfw-status-toggle" data-form-id="<?php echo $form_id; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- absint. ?>" <?php checked( $is_published ); ?>>
									<span class="wpfw-switch-slider" aria-hidden="true"></span>
									<span class="wpfw-status-label"><?php echo esc_html( isset( $statuses[ $form->status ] ) ? $statuses[ $form->status ] : $form->status ); ?></span>
								</label>
							</td>

							<td class="wpfw-col-date">
								<?php if ( $form->created_at ) : ?>
									<span title="<?php echo esc_attr( mysql2date( $date_format . ' ' . $time_format, $form->created_at ) ); ?>">
										<?php echo esc_html( mysql2date( $date_format, $form->created_at ) ); ?>
									</span>
								<?php else : ?>
									&mdash;
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<div class="wpfw-table-footer">
				<span class="wpfw-table-info">
					<?php
					$first = ( $request['page'] - 1 ) * $request['per_page'] + 1;
					$last  = $first + count( $forms ) - 1;
					/* translators: 1: first item number, 2: last item number, 3: total items */
					echo esc_html( sprintf( __( 'Showing %1$s–%2$s of %3$s', 'wp-form-wizard' ), number_format_i18n( $first ), number_format_i18n( $last ), number_format_i18n( $total ) ) );
					?>
				</span>

				<?php if ( $total_pages > 1 ) : ?>
					<div class="wpfw-pagination">
						<?php
						echo wp_kses_post(
							paginate_links(
								array(
									'base'      => add_query_arg( 'paged', '%#%', remove_query_arg( 'wpfw_notice' ) ),
									'format'    => '',
									'current'   => $request['page'],
									'total'     => $total_pages,
									'prev_text' => '&lsaquo;',
									'next_text' => '&rsaquo;',
								)
							)
						);
						?>
					</div>
				<?php endif; ?>
			</div>
		</div>

	<?php endif; ?>
</div>
