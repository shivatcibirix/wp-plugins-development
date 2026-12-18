<?php
/**
 * Screen: single entry (?page=wpfw-entries&action=view&entry_id=X).
 *
 * Data from wpfw_render_entry_view() in admin/entries.php:
 *   $args['entry']     Entry row (null if not found). A trashed entry shows Restore / Delete Permanently instead of the usual actions.
 *   $args['form']      Form row.
 *   $args['fields']    Input fields of the form (in form order).
 *   $args['values']    Submitted values keyed by field name.
 *   $args['crms']      CRM results keyed by CRM slug (wpfw_get_entry_crms()).
 *   $args['back_url']  List page to go back to.
 *   $args['newer_id'], $args['older_id']  Neighbour entries (0 = none).
 *   $args['list_args'] List tab + page (status, paged), kept when moving between entries and after actions.
 *   $args['notice']    array( 'type' => success|error, 'message' => ... ) after an action, or null.
 *
 * @package WP_Form_Wizard
 */

defined( 'ABSPATH' ) || exit;

$entry  = $args['entry'];
$form   = $args['form'];
$fields = $args['fields'];
$values = $args['values'];

$date_format = get_option( 'date_format' );
$time_format = get_option( 'time_format' );

wpfw_admin_view( 'header' );
?>
<div class="wrap wpfw-wrap">
	<a class="wpfw-back" href="<?php echo esc_url( $args['back_url'] ); ?>">
		<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
		<?php esc_html_e( 'Back to Entries', 'wp-form-wizard' ); ?>
	</a>

	<?php if ( ! $entry ) : ?>
		<hr class="wp-header-end">
		<div class="notice notice-error"><p><?php esc_html_e( 'Entry not found. It may have been deleted.', 'wp-form-wizard' ); ?></p></div>
	</div>
		<?php
		return;
	endif;
	?>

	<div class="wpfw-page-head">
		<div>
			<h1 class="wpfw-page-title">
				<?php
				/* translators: %s: entry ID */
				echo esc_html( sprintf( __( 'Entry #%s', 'wp-form-wizard' ), absint( $entry->id ) ) );
				?>
				<?php if ( (int) $entry->is_favourite ) : ?>
					<span class="dashicons dashicons-star-filled wpfw-fav" title="<?php esc_attr_e( 'Favourite', 'wp-form-wizard' ); ?>"></span>
				<?php endif; ?>
			</h1>
			<p class="wpfw-page-subtitle">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: form title, 2: date and time */
						__( '%1$s · submitted %2$s', 'wp-form-wizard' ),
						$form ? $form->title : __( '(deleted form)', 'wp-form-wizard' ),
						mysql2date( $date_format . ' ' . $time_format, $entry->created_at )
					)
				);
				?>
			</p>
		</div>

		<div class="wpfw-page-actions">
			<?php
			$is_fav     = (int) $entry->is_favourite;
			$is_trashed = 'trashed' === $entry->status;
			?>

			<?php if ( $is_trashed ) : ?>
				<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_entry_action_url( $entry->id, 'restore', $args['list_args'], 'view' ) ); ?>">
					<span class="dashicons dashicons-undo" aria-hidden="true"></span>
					<?php esc_html_e( 'Restore', 'wp-form-wizard' ); ?>
				</a>

				<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_entry_action_url( $entry->id, 'delete', $args['list_args'] ) ); ?>" data-wpfw-confirm="<?php esc_attr_e( 'Delete this entry permanently? This cannot be undone.', 'wp-form-wizard' ); ?>">
					<span class="dashicons dashicons-trash" aria-hidden="true"></span>
					<?php esc_html_e( 'Delete Permanently', 'wp-form-wizard' ); ?>
				</a>
			<?php else : ?>
				<a class="button button-primary wpfw-btn wpfw-fav-button<?php echo $is_fav ? ' is-active' : ''; ?>" href="<?php echo esc_url( wpfw_entry_action_url( $entry->id, 'toggle_favourite', $args['list_args'], 'view' ) ); ?>">
					<span class="dashicons <?php echo esc_attr( $is_fav ? 'dashicons-star-filled' : 'dashicons-star-empty' ); ?>" aria-hidden="true"></span>
					<?php echo $is_fav ? esc_html__( 'Remove from Favourites', 'wp-form-wizard' ) : esc_html__( 'Add to Favourites', 'wp-form-wizard' ); ?>
				</a>

				<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_entry_action_url( $entry->id, 'mark_unread', $args['list_args'] ) ); ?>">
					<span class="dashicons dashicons-hidden" aria-hidden="true"></span>
					<?php esc_html_e( 'Mark as Unread', 'wp-form-wizard' ); ?>
				</a>

				<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_entry_action_url( $entry->id, 'trash', $args['list_args'] ) ); ?>" data-wpfw-confirm="<?php esc_attr_e( 'Move this entry to the Trash? You can restore it from the Trash later.', 'wp-form-wizard' ); ?>">
					<span class="dashicons dashicons-trash" aria-hidden="true"></span>
					<?php esc_html_e( 'Move to Trash', 'wp-form-wizard' ); ?>
				</a>
			<?php endif; ?>

			<nav class="wpfw-entry-pager" aria-label="<?php esc_attr_e( 'Entries', 'wp-form-wizard' ); ?>">
				<?php if ( $args['newer_id'] ) : ?>
					<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_entry_view_url( $args['newer_id'], $args['list_args'] ) ); ?>" title="<?php esc_attr_e( 'Newer entry', 'wp-form-wizard' ); ?>">
						<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span><?php esc_html_e( 'Previous', 'wp-form-wizard' ); ?>
					</a>
				<?php else : ?>
					<span class="button button-primary wpfw-btn disabled" aria-disabled="true"><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span><?php esc_html_e( 'Previous', 'wp-form-wizard' ); ?></span>
				<?php endif; ?>

				<?php if ( $args['older_id'] ) : ?>
					<a class="button button-primary wpfw-btn" href="<?php echo esc_url( wpfw_entry_view_url( $args['older_id'], $args['list_args'] ) ); ?>" title="<?php esc_attr_e( 'Older entry', 'wp-form-wizard' ); ?>">
						<?php esc_html_e( 'Next', 'wp-form-wizard' ); ?><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
					</a>
				<?php else : ?>
					<span class="button button-primary wpfw-btn disabled" aria-disabled="true"><?php esc_html_e( 'Next', 'wp-form-wizard' ); ?><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></span>
				<?php endif; ?>
			</nav>
		</div>
	</div>
	<hr class="wp-header-end">

	<?php if ( ! empty( $args['notice'] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $args['notice']['type'] ); ?> is-dismissible"><p><?php echo esc_html( $args['notice']['message'] ); ?></p></div>
	<?php endif; ?>

	<?php if ( $is_trashed ) : ?>
		<div class="notice notice-warning"><p><?php esc_html_e( 'This entry is in the Trash. Restore it to work with it again, or delete it permanently.', 'wp-form-wizard' ); ?></p></div>
	<?php endif; ?>

	<div class="wpfw-entry-layout">
		<div class="wpfw-entry-main">
			<!-- Submitted values, in form order. -->
			<div class="wpfw-card wpfw-entry-values">
				<h2 class="wpfw-card-title"><?php esc_html_e( 'Submitted Data', 'wp-form-wizard' ); ?></h2>

				<dl class="wpfw-entry-list">
					<?php foreach ( $fields as $field ) : ?>
						<div class="wpfw-entry-row">
							<dt><?php echo esc_html( ! empty( $field['label'] ) ? $field['label'] : $field['name'] ); ?></dt>
							<dd><?php echo wpfw_entry_value_html( isset( $values[ $field['name'] ] ) ? $values[ $field['name'] ] : '', $field ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wpfw_entry_value_html(). ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>

				<?php
				// Values of fields that were removed from the form (or renamed) after this entry was submitted.
				$extra = array_diff_key( $values, array_flip( wp_list_pluck( $fields, 'name' ) ) );
				if ( $extra ) :
					?>
					<h3 class="wpfw-entry-subtitle"><?php esc_html_e( 'Other submitted data', 'wp-form-wizard' ); ?></h3>
					<p class="wpfw-help"><?php esc_html_e( 'These fields are no longer in the form.', 'wp-form-wizard' ); ?></p>
					<dl class="wpfw-entry-list">
						<?php foreach ( $extra as $key => $value ) : ?>
							<div class="wpfw-entry-row">
								<dt><code><?php echo esc_html( $key ); ?></code></dt>
								<dd><?php echo wpfw_entry_value_html( $value, array( 'type' => 'text' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wpfw_entry_value_html(). ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>
			</div>
		</div>

		<!-- Technical details. -->
		<aside class="wpfw-card wpfw-entry-meta">
			<h2 class="wpfw-card-title"><?php esc_html_e( 'Entry Details', 'wp-form-wizard' ); ?></h2>

			<dl class="wpfw-meta-list">
				<dt><?php esc_html_e( 'Entry ID', 'wp-form-wizard' ); ?></dt>
				<dd>#<?php echo absint( $entry->id ); ?></dd>

				<dt><?php esc_html_e( 'Form', 'wp-form-wizard' ); ?></dt>
				<dd>
					<?php if ( $form ) : ?>
						<a href="<?php echo esc_url( wpfw_form_edit_url( $form->id ) ); ?>"><?php echo esc_html( $form->title ); ?></a>
					<?php else : ?>
						<span class="wpfw-muted"><?php esc_html_e( '(deleted form)', 'wp-form-wizard' ); ?></span>
					<?php endif; ?>
				</dd>

				<dt><?php esc_html_e( 'Status', 'wp-form-wizard' ); ?></dt>
				<dd>
					<?php
					$status_labels = array(
						'unread'  => __( 'Unread', 'wp-form-wizard' ),
						'read'    => __( 'Read', 'wp-form-wizard' ),
						'trashed' => __( 'In Trash', 'wp-form-wizard' ),
					);
					$status_key    = isset( $status_labels[ $entry->status ] ) ? $entry->status : 'read';
					?>
					<span class="wpfw-status wpfw-status-<?php echo esc_attr( $status_key ); ?>"><?php echo esc_html( $status_labels[ $status_key ] ); ?></span>
				</dd>

				<dt><?php esc_html_e( 'Submitted', 'wp-form-wizard' ); ?></dt>
				<dd><?php echo esc_html( mysql2date( $date_format . ' ' . $time_format, $entry->created_at ) ); ?></dd>

				<dt><?php esc_html_e( 'User', 'wp-form-wizard' ); ?></dt>
				<dd>
					<?php
					$user = $entry->user_id ? get_userdata( $entry->user_id ) : false;
					if ( $user ) {
						printf( '<a href="%1$s">%2$s</a>', esc_url( get_edit_user_link( $user->ID ) ), esc_html( $user->display_name ) );
					} else {
						echo '<span class="wpfw-muted">' . esc_html__( 'Guest', 'wp-form-wizard' ) . '</span>';
					}
					?>
				</dd>

				<dt><?php esc_html_e( 'IP Address', 'wp-form-wizard' ); ?></dt>
				<dd><?php echo '' !== $entry->ip_address ? esc_html( $entry->ip_address ) : '<span class="wpfw-muted">&mdash;</span>'; ?></dd>

				<dt><?php esc_html_e( 'Browser', 'wp-form-wizard' ); ?></dt>
				<dd>
					<?php if ( '' !== $entry->user_agent ) : ?>
						<span title="<?php echo esc_attr( $entry->user_agent ); ?>"><?php echo esc_html( wpfw_user_agent_summary( $entry->user_agent ) ); ?></span>
					<?php else : ?>
						<span class="wpfw-muted">&mdash;</span>
					<?php endif; ?>
				</dd>

				<dt><?php esc_html_e( 'Submitted From', 'wp-form-wizard' ); ?></dt>
				<dd class="wpfw-break">
					<?php if ( ! empty( $entry->source_url ) ) : ?>
						<a href="<?php echo esc_url( $entry->source_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '#^https?://#', '', $entry->source_url ) ); ?></a>
					<?php else : ?>
						<span class="wpfw-muted">&mdash;</span>
					<?php endif; ?>
				</dd>
			</dl>
		</aside>
	</div>

	<!-- Second row: two equal boxes side by side (one under the other on small screens). -->
	<div class="wpfw-entry-pair">
		<?php
		// UTM, click ID, captcha score, attribution, tracking (admin/views/entry-lead-source.php).
		wpfw_admin_view( 'entry-lead-source', $args );

		// Results of sending this lead to CRMs (admin/views/entry-crm.php).
		wpfw_admin_view( 'entry-crm', $args );
		?>
	</div>

	<?php
	/**
	 * Print more cards at the bottom of the single entry view (full width, under Lead Source and CRM).
	 *
	 * @param object $entry Entry row.
	 * @param object $form  Form row (null if the form was deleted).
	 */
	do_action( 'wpfw_entry_view_cards', $entry, $form );
	?>
</div>
