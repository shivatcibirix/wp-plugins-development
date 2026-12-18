<?php
/**
 * Developer tool: add dummy entries (leads) for testing the Entries screen.
 * Every entry also gets made-up lead tracking data (UTM, click ID, captcha score, attribution, tracking)
 * and CRM results (HubSpot, Zoho), so these can be checked in the database.
 *
 * COMMAND LINE ONLY (it does nothing when opened in a browser). Run from the WordPress folder:
 *
 *   php wp-content/plugins/wp-form-wizard/tools/seed-entries.php
 *       Creates the form "Demo: Customer Enquiries" (once) and adds 45 entries to it.
 *
 *   php wp-content/plugins/wp-form-wizard/tools/seed-entries.php --count=120
 *       Same, with 120 entries.
 *
 *   php wp-content/plugins/wp-form-wizard/tools/seed-entries.php --form=3 --count=20
 *       Adds 20 entries to an existing form (values are made up from each field's type).
 *
 *   php wp-content/plugins/wp-form-wizard/tools/seed-entries.php --count=20 --no-tracking
 *       Same, without tracking data and CRM results (plain form entries only).
 *
 * To remove the dummy data, delete the demo form on the All Forms screen (its entries are deleted with it).
 *
 * @package WP_Form_Wizard
 */

if ( 'cli' !== PHP_SAPI ) {
	exit; // Never run from the web.
}

// Load WordPress: wp-content/plugins/wp-form-wizard/tools -> WordPress root.
$_SERVER['HTTP_HOST']   = isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : 'localhost';
$_SERVER['REQUEST_URI'] = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '/';
require dirname( __DIR__, 4 ) . '/wp-load.php';

if ( ! function_exists( 'wpfw_insert_entry' ) ) {
	fwrite( STDERR, "WP Form Wizard is not active.\n" );
	exit( 1 );
}

$options  = getopt( '', array( 'count::', 'form::', 'no-tracking' ) );
$count    = isset( $options['count'] ) ? max( 1, (int) $options['count'] ) : 45;
$tracking = ! isset( $options['no-tracking'] );
$form_id = isset( $options['form'] ) ? (int) $options['form'] : wpfw_seed_demo_form();
$form    = wpfw_get_form( $form_id );

if ( ! $form ) {
	fwrite( STDERR, "Form #{$form_id} not found.\n" );
	exit( 1 );
}

$fields = wpfw_get_input_fields( wpfw_get_form_fields( $form ) );
if ( ! $fields ) {
	fwrite( STDERR, "Form #{$form_id} has no input fields, nothing to fill in.\n" );
	exit( 1 );
}

$added = wpfw_seed_entries( $form, $fields, $count, $tracking );
echo "Added {$added} entries to form #{$form->id} \"{$form->title}\".\n";

/**
 * Create the demo form once (found again by its title on later runs).
 *
 * @return int Form ID.
 */
function wpfw_seed_demo_form() {
	global $wpdb;

	$title    = 'Demo: Customer Enquiries';
	$existing = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . wpfw_table( 'forms' ) . ' WHERE title = %s ORDER BY id LIMIT 1', $title ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	if ( $existing ) {
		return $existing;
	}

	$raw = array(
		array(
			'type'    => 'container',
			'columns' => array(
				array(
					'fields' => array(
						array(
							'type'  => 'text',
							'name'  => 'full_name',
							'label' => 'Full Name',
							'rules' => array( 'required' => true ),
						),
					),
				),
				array(
					'fields' => array(
						array(
							'type'  => 'email',
							'name'  => 'email',
							'label' => 'Email',
							'rules' => array( 'required' => true ),
						),
					),
				),
			),
		),
		array(
			'type'  => 'tel',
			'name'  => 'phone',
			'label' => 'Phone',
		),
		array(
			'type'    => 'select',
			'name'    => 'department',
			'label'   => 'Department',
			'rules'   => array( 'required' => true ),
			'options' => array(
				array( 'label' => 'Sales', 'value' => 'sales' ),
				array( 'label' => 'Support', 'value' => 'support' ),
				array( 'label' => 'Billing', 'value' => 'billing' ),
			),
		),
		array(
			'type'  => 'text',
			'name'  => 'subject',
			'label' => 'Subject',
		),
		array(
			'type'  => 'textarea',
			'name'  => 'message',
			'label' => 'Message',
			'rules' => array( 'required' => true ),
		),
	);

	list( $fields, $errors ) = wpfw_sanitize_form_fields( $raw );
	if ( $errors ) {
		fwrite( STDERR, 'Demo form is invalid: ' . wp_json_encode( $errors ) . "\n" );
		exit( 1 );
	}

	return wpfw_create_form(
		array(
			'title'  => $title,
			'fields' => $fields,
		)
	);
}

/**
 * Add entries with made-up values. Dates are spread over the last 60 days (oldest first),
 * most older entries are "read", the newest ones "unread", about 1 in 10 is a favourite.
 *
 * @param object $form     Form row.
 * @param array  $fields   Input fields.
 * @param int    $count    Number of entries.
 * @param bool   $tracking Add lead tracking data and CRM results.
 * @return int Entries added.
 */
function wpfw_seed_entries( $form, $fields, $count, $tracking = true ) {
	global $wpdb;

	$now   = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- Local time, same as created_at.
	$times = array();
	for ( $i = 0; $i < $count; $i++ ) {
		$times[] = $now - wp_rand( 0, 60 * DAY_IN_SECONDS );
	}
	sort( $times );

	$agents = array(
		'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
		'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_5) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Safari/605.1.15',
		'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148',
		'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36',
	);

	$added = 0;
	foreach ( $times as $index => $time ) {
		$person = wpfw_seed_person();
		$data   = array();

		foreach ( $fields as $field ) {
			$data[ $field['name'] ] = wpfw_seed_value( $field, $person );
		}

		$agent      = wpfw_seed_pick( $agents );
		$source_url = home_url( wpfw_seed_pick( array( '/contact/', '/support/', '/pricing/', '/' ) ) );
		$lead       = $tracking ? wpfw_seed_tracking( $time, $agent, $source_url ) : array();

		$entry_id = wpfw_insert_entry( $form, $data, $lead );
		if ( ! $entry_id ) {
			continue;
		}

		$is_newest = $index >= $count - min( 8, (int) ceil( $count / 5 ) );
		$date      = gmdate( 'Y-m-d H:i:s', $time );

		if ( $tracking ) {
			wpfw_seed_crm_results( $entry_id );
		}

		// Backdate + vary status like real data. (Docs-only IP ranges: 192.0.2.x / 198.51.100.x / 203.0.113.x.)
		$wpdb->update(
			wpfw_table( 'entries' ),
			array(
				'status'       => ( $is_newest || 0 === wp_rand( 0, 4 ) ) ? 'unread' : 'read',
				'is_favourite' => 0 === wp_rand( 0, 9 ) ? 1 : 0,
				'ip_address'   => wpfw_seed_pick( array( '192.0.2.', '198.51.100.', '203.0.113.' ) ) . wp_rand( 1, 254 ),
				'user_agent'   => $agent,
				'source_url'   => $source_url,
				'created_at'   => $date,
				'updated_at'   => $date,
			),
			array( 'id' => $entry_id )
		);

		$added++;
	}

	return $added;
}

/**
 * Made-up lead tracking data for wpfw_insert_entry()'s $tracking argument.
 * Channels: Google Ads, Facebook Ads, Bing Ads, LinkedIn Ads (with click IDs), newsletter, Google organic, direct.
 *
 * @param int    $time       Submission time (timestamp, local).
 * @param string $agent      User agent of the entry.
 * @param string $source_url Page the form was submitted from.
 * @return array
 */
function wpfw_seed_tracking( $time, $agent, $source_url ) {
	$channels = array(
		array( 'google', 'cpc', 'gclid', 'https://www.google.com/' ),
		array( 'google', 'cpc', 'gclid', 'https://www.google.com/' ),
		array( 'facebook', 'paid_social', 'fbclid', 'https://l.facebook.com/' ),
		array( 'bing', 'cpc', 'msclkid', 'https://www.bing.com/' ),
		array( 'linkedin', 'paid_social', 'li_fat_id', 'https://www.linkedin.com/' ),
		array( 'newsletter', 'email', '', '' ),
		array( 'google', 'organic', '', 'https://www.google.com/' ),
		array( '', '', '', '' ), // Direct visit: no UTMs.
	);
	$campaigns = array( 'winter_sale_2026', 'brand_search', 'free_trial', 'retargeting_q4', 'webinar_dec' );

	list( $source, $medium, $click_type, $referrer ) = wpfw_seed_pick( $channels );

	$paid  = in_array( $medium, array( 'cpc', 'paid_social' ), true );
	$utm   = array(
		'utm_source'   => $source,
		'utm_medium'   => $medium,
		'utm_campaign' => ( $paid || 'email' === $medium ) ? wpfw_seed_pick( $campaigns ) : '',
		'utm_term'     => 'cpc' === $medium ? wpfw_seed_pick( array( 'form builder', 'contact form plugin', 'crm integration', 'lead capture' ) ) : '',
		'utm_content'  => $paid ? wpfw_seed_pick( array( 'banner_a', 'banner_b', 'video_15s', 'text_ad' ) ) : '',
	);
	$click_id = $click_type ? wpfw_seed_click_id( $click_type ) : '';

	// Landing page with the URL parameters the visitor arrived with.
	$params = array_filter( $utm );
	if ( $click_id ) {
		$params[ $click_type ] = $click_id;
	}
	$landing = $params ? add_query_arg( $params, home_url( wpfw_seed_pick( array( '/', '/offer/', '/pricing/' ) ) ) ) : home_url( '/' );

	// Last touch = this visit. First touch = an earlier visit, sometimes from another channel.
	$last_touch  = array(
		'source'   => $utm['utm_source'] ? $utm['utm_source'] : '(direct)',
		'medium'   => $utm['utm_medium'] ? $utm['utm_medium'] : '(none)',
		'campaign' => $utm['utm_campaign'],
		'date'     => gmdate( 'Y-m-d H:i:s', $time - wp_rand( 60, 1800 ) ),
	);
	$first_touch = $last_touch;
	if ( 0 === wp_rand( 0, 2 ) ) {
		list( $first_source, $first_medium ) = wpfw_seed_pick( $channels );
		$first_touch                         = array(
			'source'   => $first_source ? $first_source : '(direct)',
			'medium'   => $first_medium ? $first_medium : '(none)',
			'campaign' => $first_medium ? wpfw_seed_pick( $campaigns ) : '',
			'date'     => gmdate( 'Y-m-d H:i:s', $time - wp_rand( DAY_IN_SECONDS, 14 * DAY_IN_SECONDS ) ),
		);
	}

	$lead = array_merge(
		$utm,
		array(
			'click_id'    => $click_id,
			'click_type'  => $click_type,
			'attribution' => array(
				'first_touch' => $first_touch,
				'last_touch'  => $last_touch,
			),
			'tracking'    => array(
				'landing_page' => $landing,
				'referrer'     => $referrer,
				'submit_page'  => $source_url,
				'user_agent'   => $agent,
				'params'       => $params,
			),
		)
	);

	// About 3 in 4 leads have a captcha score (reCAPTCHA v3); the rest none (NULL).
	if ( wp_rand( 0, 3 ) ) {
		$lead['captcha_score'] = wp_rand( 30, 99 ) / 100;
	}

	return $lead;
}

/**
 * A made-up click ID in the usual format of each ad network.
 *
 * @param string $type gclid | fbclid | msclkid | li_fat_id.
 * @return string
 */
function wpfw_seed_click_id( $type ) {
	switch ( $type ) {
		case 'gclid':
			return 'Cj0KCQiA' . wp_generate_password( 80, false );
		case 'fbclid':
			return 'IwAR' . wp_generate_password( 60, false );
		case 'msclkid':
			return md5( wp_generate_password( 20, false ) );
		default:
			return wp_generate_uuid4();
	}
}

/**
 * Made-up CRM results: HubSpot for every lead (mostly sent, some failed then retried, a few still pending),
 * Zoho for about half (sent, failed or skipped).
 *
 * @param int $entry_id Entry ID.
 */
function wpfw_seed_crm_results( $entry_id ) {
	$roll = wp_rand( 1, 10 );
	if ( $roll <= 6 ) {
		wpfw_save_entry_crm( $entry_id, 'hubspot', 'sent', array( 'remote_id' => (string) wp_rand( 100000, 999999 ), 'message' => 'Contact created', 'response' => array( 'id' => 'seed' ) ) );
	} elseif ( $roll <= 8 ) {
		wpfw_save_entry_crm( $entry_id, 'hubspot', 'failed', array( 'message' => 'HTTP 503', 'response' => 'Service unavailable' ) );
		wpfw_save_entry_crm( $entry_id, 'hubspot', 'sent', array( 'remote_id' => (string) wp_rand( 100000, 999999 ), 'message' => 'Contact created (retry)' ) );
	} elseif ( 9 === $roll ) {
		wpfw_save_entry_crm( $entry_id, 'hubspot', 'failed', array( 'message' => 'HTTP 401', 'response' => array( 'status' => 'error', 'message' => 'Authentication credentials not found' ) ) );
	} else {
		wpfw_save_entry_crm( $entry_id, 'hubspot', 'pending' );
	}

	if ( wp_rand( 0, 1 ) ) {
		$status = wpfw_seed_pick( array( 'sent', 'sent', 'failed', 'skipped' ) );
		$args   = array(
			'sent'    => array( 'remote_id' => 'ZC' . wp_rand( 10000000, 99999999 ), 'message' => 'Lead created' ),
			'failed'  => array( 'message' => 'INVALID_DATA', 'response' => array( 'code' => 'INVALID_DATA', 'details' => array( 'api_name' => 'Phone' ) ) ),
			'skipped' => array( 'message' => 'Not sent: department is not Sales' ),
		);
		wpfw_save_entry_crm( $entry_id, 'zoho', $status, $args[ $status ] );
	}
}

/**
 * A made-up person (used so name, email and phone of one entry match).
 *
 * @return array
 */
function wpfw_seed_person() {
	$first = wpfw_seed_pick( array( 'Aarav', 'Priya', 'Rahul', 'Ananya', 'Vikram', 'Sneha', 'Arjun', 'Kavya', 'John', 'Emma', 'Liam', 'Olivia', 'Noah', 'Sophia', 'Mateo', 'Yuki', 'Fatima', 'Lucas' ) );
	$last  = wpfw_seed_pick( array( 'Sharma', 'Patel', 'Iyer', 'Reddy', 'Gupta', 'Nair', 'Mehta', 'Smith', 'Johnson', 'Brown', 'Garcia', 'Müller', 'Tanaka', 'Khan', 'Rossi' ) );

	return array(
		'name'  => $first . ' ' . $last,
		'email' => strtolower( remove_accents( $first . '.' . $last ) ) . wp_rand( 1, 99 ) . '@' . wpfw_seed_pick( array( 'example.com', 'example.org', 'example.net' ) ),
		'phone' => '+91 9' . wp_rand( 100000000, 999999999 ),
	);
}

/**
 * A made-up value that passes the field's type (and option) rules.
 *
 * @param array $field  Field definition.
 * @param array $person From wpfw_seed_person().
 * @return mixed
 */
function wpfw_seed_value( $field, $person ) {
	$name    = strtolower( $field['name'] . ' ' . ( isset( $field['label'] ) ? $field['label'] : '' ) );
	$options = isset( $field['options'] ) ? wp_list_pluck( $field['options'], 'value' ) : array();

	switch ( $field['type'] ) {
		case 'email':
			return $person['email'];
		case 'tel':
			return $person['phone'];
		case 'number':
			$min = isset( $field['rules']['min'] ) ? (int) $field['rules']['min'] : 1;
			$max = isset( $field['rules']['max'] ) ? (int) $field['rules']['max'] : 100;
			return (string) wp_rand( $min, max( $min, $max ) );
		case 'url':
			return 'https://www.example.com/' . wpfw_seed_pick( array( 'shop', 'blog', 'about', 'portfolio' ) );
		case 'select':
		case 'radio':
			return $options ? wpfw_seed_pick( $options ) : '';
		case 'checkbox':
			if ( ! $options ) {
				return array();
			}
			shuffle( $options );
			return array_slice( $options, 0, wp_rand( 1, count( $options ) ) );
		case 'file':
			return array(); // No real files are created.
		case 'textarea':
			return wpfw_seed_pick(
				array(
					'Hi, I would like to know more about your pricing for small teams. Do you offer a monthly plan?',
					'My order has not arrived yet. Could you please check the status? Thanks!',
					'I was charged twice this month. Please refund the extra payment.',
					'Can we schedule a demo next week? Tuesday or Wednesday afternoon works best for us.',
					'The login page shows an error after I reset my password. Screenshot available on request.',
					"Great product! Just one suggestion: please add a dark mode.\nKeep up the good work.",
					'We are interested in a partnership for our regional stores. Who should we talk to?',
				)
			);
		default:
			if ( false !== strpos( $name, 'name' ) ) {
				return $person['name'];
			}
			if ( false !== strpos( $name, 'subject' ) ) {
				return wpfw_seed_pick( array( 'Pricing question', 'Order status', 'Refund request', 'Demo request', 'Login problem', 'Feedback', 'Partnership' ) );
			}
			if ( false !== strpos( $name, 'company' ) ) {
				return wpfw_seed_pick( array( 'Acme Corp', 'Globex', 'Initech', 'Umbrella Ltd', 'Stark Traders' ) );
			}
			return wpfw_seed_pick( array( 'Lorem ipsum', 'Sample text', 'Test value', 'Hello world' ) );
	}
}

/**
 * Random item of a list.
 *
 * @param array $items Items.
 * @return mixed
 */
function wpfw_seed_pick( $items ) {
	return $items[ wp_rand( 0, count( $items ) - 1 ) ];
}
