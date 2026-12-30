<?php
/**
 * Tab: Tweaks. Search and filters, then one on/off switch per tweak under its group.
 *
 * List: includes/tweaks.php. Saving: admin/settings.php. Search and filters: admin/js/admin.js.
 *
 * @package WP_Tweaks_Wizard
 */

defined( 'ABSPATH' ) || exit;

$wptw_tweaks = wptw_get_tweaks();
$wptw_active = array_intersect( array_keys( $wptw_tweaks ), wptw_active_tweaks() );

// Tweaks by group, in the order of wptw_get_groups(); empty groups are left out.
$wptw_groups = array();
foreach ( wptw_get_groups() as $wptw_group => $wptw_group_label ) {
	$wptw_in_group = wp_list_filter( $wptw_tweaks, array( 'group' => $wptw_group ) );
	if ( $wptw_in_group ) {
		$wptw_groups[ $wptw_group ] = array(
			'label'  => $wptw_group_label,
			'tweaks' => $wptw_in_group,
		);
	}
}

$wptw_statuses = array(
	'all' => array( __( 'All', 'wp-tweaks-wizard' ), count( $wptw_tweaks ) ),
	'on'  => array( __( 'On', 'wp-tweaks-wizard' ), count( $wptw_active ) ),
	'off' => array( __( 'Off', 'wp-tweaks-wizard' ), count( $wptw_tweaks ) - count( $wptw_active ) ),
);
?>
<p><?php esc_html_e( 'Switch on the tweaks you want, then click Save Changes.', 'wp-tweaks-wizard' ); ?></p>

<div class="wptw-filters" hidden>
	<div class="wptw-statuses" role="group" aria-label="<?php esc_attr_e( 'Show tweaks that are', 'wp-tweaks-wizard' ); ?>">
		<?php foreach ( $wptw_statuses as $wptw_status => $wptw_item ) : ?>
			<button type="button" class="button-link" data-status="<?php echo esc_attr( $wptw_status ); ?>"
				aria-pressed="<?php echo 'all' === $wptw_status ? 'true' : 'false'; ?>"><?php echo esc_html( $wptw_item[0] ); ?> <span class="count">(<?php echo esc_html( number_format_i18n( $wptw_item[1] ) ); ?>)</span></button>
		<?php endforeach; ?>
	</div>

	<label for="wptw-group" class="screen-reader-text"><?php esc_html_e( 'Group', 'wp-tweaks-wizard' ); ?></label>
	<select id="wptw-group">
		<option value=""><?php esc_html_e( 'All groups', 'wp-tweaks-wizard' ); ?></option>
		<?php foreach ( $wptw_groups as $wptw_group => $wptw_section ) : ?>
			<option value="<?php echo esc_attr( $wptw_group ); ?>"><?php echo esc_html( $wptw_section['label'] ); ?></option>
		<?php endforeach; ?>
	</select>

	<label for="wptw-search" class="screen-reader-text"><?php esc_html_e( 'Search tweaks', 'wp-tweaks-wizard' ); ?></label>
	<input type="search" id="wptw-search" placeholder="<?php esc_attr_e( 'Search tweaks...', 'wp-tweaks-wizard' ); ?>">
</div>

<form method="post" action="options.php">
	<?php settings_fields( 'wptw_tweaks' ); ?>

	<?php foreach ( $wptw_groups as $wptw_group => $wptw_section ) : ?>
		<div class="wptw-group" data-group="<?php echo esc_attr( $wptw_group ); ?>">
			<h2><?php echo esc_html( $wptw_section['label'] ); ?></h2>

			<?php
			foreach ( $wptw_section['tweaks'] as $wptw_slug => $wptw_tweak ) :
				$wptw_is_on = in_array( $wptw_slug, $wptw_active, true );
				?>
				<div class="wptw-tweak" data-on="<?php echo $wptw_is_on ? 'on' : 'off'; ?>">
					<input type="checkbox" role="switch" class="wptw-switch" name="wptw_tweaks[]"
						id="wptw-<?php echo esc_attr( $wptw_slug ); ?>"
						value="<?php echo esc_attr( $wptw_slug ); ?>"
						aria-describedby="wptw-<?php echo esc_attr( $wptw_slug ); ?>-description"
						<?php checked( $wptw_is_on ); ?>>
					<div>
						<label for="wptw-<?php echo esc_attr( $wptw_slug ); ?>"><?php echo esc_html( $wptw_tweak['label'] ); ?></label>
						<p class="description" id="wptw-<?php echo esc_attr( $wptw_slug ); ?>-description"><?php echo esc_html( $wptw_tweak['description'] ); ?></p>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endforeach; ?>

	<div role="status"><p class="wptw-empty" hidden><?php esc_html_e( 'No tweaks found.', 'wp-tweaks-wizard' ); ?></p></div>

	<?php submit_button(); ?>
</form>
