<?php
/**
 * ChronoForge Database Installer, Schema Manager & Demo Data Seeder
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_DB {

	/**
	 * Return full table name with WordPress prefix
	 *
	 * @param string $short_name Short table suffix without cf_ prefix (e.g., 'services').
	 * @return string
	 */
	public static function table( $short_name ) {
		global $wpdb;
		return $wpdb->prefix . 'cf_' . $short_name;
	}

	/**
	 * Default settings with zero-cost configuration
	 *
	 * @return array
	 */
	public static function get_settings() {
		$defaults = array(
			'business_name'            => get_bloginfo( 'name' ) ? get_bloginfo( 'name' ) : 'ChronoForge Studio',
			'business_email'           => get_option( 'admin_email', 'hello@example.com' ),
			'business_phone'           => '+1 (555) 234-5678',
			'currency'                 => 'USD',
			'currency_symbol'          => '$',
			'slot_step'                => 30,
			'min_Cancel_notice_hours'  => 12,
			'accent_color'             => '#2563eb',
			'onsite_enabled'           => 1,
			'stripe_enabled'           => 1,
			'stripe_mode'              => 'test',
			'stripe_publishable_key'   => '',
			'stripe_secret_key'        => '',
			'stripe_webhook_secret'    => '',
			'paypal_enabled'           => 1,
			'paypal_mode'              => 'sandbox',
			'paypal_client_id'         => '',
			'paypal_client_secret'     => '',
			'paypal_webhook_id'        => '',
			'payment_hold_minutes'     => 30,
			'customer_portal_url'      => '',
			'staff_portal_url'         => '',
			'admin_notifications'      => 1,
			'outgoing_webhook_url'     => '',
			'gemini_api_key'           => '',
			'delete_data_on_uninstall' => 0,
		);
		$saved = get_option( 'chronoforge_settings', array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
	}

	/**
	 * Settings keys that hold credentials and must never be echoed back in full.
	 *
	 * @return string[]
	 */
	public static function secret_setting_keys() {
		return array( 'stripe_secret_key', 'stripe_webhook_secret', 'paypal_client_secret', 'gemini_api_key' );
	}

	/**
	 * Run the installer again when the stored schema version is older than the plugin version.
	 * dbDelta() only adds missing tables/columns/indexes, so this is safe on live sites.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'chronoforge_db_version' ) !== CHRONOFORGE_VERSION ) {
			self::install();
			self::backfill_payment_references();
		}
	}

	/**
	 * Repair data written by versions before 1.1.0: payment references and event status.
	 */
	public static function backfill_payment_references() {
		global $wpdb;
		$t_pay   = self::table( 'payments' );
		$t_appts = self::table( 'appointments' );
		$wpdb->query( "UPDATE {$t_pay} p INNER JOIN {$t_appts} a ON a.id = p.appointment_id SET p.reference = a.booking_code WHERE ( p.reference = '' OR p.reference IS NULL ) AND p.appointment_id > 0" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		// Events saved from the admin screen before 1.1.0 could end up with no status and never show publicly.
		$t_events = self::table( 'events' );
		$wpdb->query( "UPDATE {$t_events} SET status = 'open' WHERE status IS NULL OR status = ''" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Current time as a GMT MySQL datetime string.
	 *
	 * @param int $offset_seconds Optional offset from now.
	 * @return string
	 */
	public static function gmt_now( $offset_seconds = 0 ) {
		return gmdate( 'Y-m-d H:i:s', time() + (int) $offset_seconds );
	}

	/**
	 * Install all 14 custom tables and seed initial demo catalog if empty
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		$t_categories         = self::table( 'categories' );
		$t_services           = self::table( 'services' );
		$t_service_extras     = self::table( 'service_extras' );
		$t_locations          = self::table( 'locations' );
		$t_employees          = self::table( 'employees' );
		$t_employee_services  = self::table( 'employee_services' );
		$t_employee_schedules = self::table( 'employee_schedules' );
		$t_customers          = self::table( 'customers' );
		$t_appointments       = self::table( 'appointments' );
		$t_events             = self::table( 'events' );
		$t_payments           = self::table( 'payments' );
		$t_coupons            = self::table( 'coupons' );
		$t_waitlist           = self::table( 'waitlist' );
		$t_event_bookings     = self::table( 'event_bookings' );

		$sql = "
CREATE TABLE {$t_categories} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	name varchar(150) NOT NULL,
	slug varchar(150) NOT NULL,
	description text,
	color varchar(20) DEFAULT '#2563eb',
	sort_order int(11) DEFAULT 0,
	status varchar(20) DEFAULT 'active',
	created_at datetime DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY  (id),
	KEY idx_status_order (status, sort_order)
) {$charset_collate};

CREATE TABLE {$t_services} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	category_id bigint(20) unsigned NOT NULL DEFAULT 0,
	name varchar(190) NOT NULL,
	description text,
	duration int(11) NOT NULL DEFAULT 60,
	slot_step int(11) NOT NULL DEFAULT 30,
	buffer_before int(11) NOT NULL DEFAULT 0,
	buffer_after int(11) NOT NULL DEFAULT 0,
	price decimal(10,2) NOT NULL DEFAULT 0.00,
	deposit_type varchar(20) DEFAULT 'none',
	deposit_amount decimal(10,2) DEFAULT 0.00,
	min_capacity int(11) NOT NULL DEFAULT 1,
	max_capacity int(11) NOT NULL DEFAULT 1,
	allow_recurring tinyint(1) DEFAULT 0,
	color varchar(20) DEFAULT '#2563eb',
	image_url varchar(500) DEFAULT '',
	custom_fields_json longtext,
	status varchar(20) DEFAULT 'active',
	sort_order int(11) DEFAULT 0,
	created_at datetime DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY  (id),
	KEY idx_category_status (category_id, status)
) {$charset_collate};

CREATE TABLE {$t_service_extras} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	service_id bigint(20) unsigned NOT NULL,
	name varchar(190) NOT NULL,
	description text,
	price decimal(10,2) NOT NULL DEFAULT 0.00,
	duration int(11) NOT NULL DEFAULT 0,
	max_quantity int(11) NOT NULL DEFAULT 1,
	status varchar(20) DEFAULT 'active',
	PRIMARY KEY  (id),
	KEY idx_service (service_id)
) {$charset_collate};

CREATE TABLE {$t_locations} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	name varchar(190) NOT NULL,
	address varchar(300) DEFAULT '',
	phone varchar(50) DEFAULT '',
	timezone varchar(64) DEFAULT 'UTC',
	is_virtual tinyint(1) DEFAULT 0,
	meeting_url varchar(500) DEFAULT '',
	status varchar(20) DEFAULT 'active',
	PRIMARY KEY  (id)
) {$charset_collate};

CREATE TABLE {$t_employees} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	wp_user_id bigint(20) unsigned DEFAULT 0,
	location_id bigint(20) unsigned DEFAULT 1,
	first_name varchar(100) NOT NULL,
	last_name varchar(100) NOT NULL,
	email varchar(190) NOT NULL,
	phone varchar(50) DEFAULT '',
	title varchar(150) DEFAULT '',
	bio text,
	avatar_url varchar(500) DEFAULT '',
	badge_color varchar(20) DEFAULT '#0f172a',
	portal_token varchar(64) DEFAULT '',
	status varchar(20) DEFAULT 'active',
	created_at datetime DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY  (id),
	KEY idx_email (email),
	KEY idx_status (status)
) {$charset_collate};

CREATE TABLE {$t_employee_services} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	employee_id bigint(20) unsigned NOT NULL,
	service_id bigint(20) unsigned NOT NULL,
	custom_price decimal(10,2) DEFAULT NULL,
	custom_capacity int(11) DEFAULT NULL,
	PRIMARY KEY  (id),
	UNIQUE KEY idx_emp_srv (employee_id, service_id)
) {$charset_collate};

CREATE TABLE {$t_employee_schedules} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	employee_id bigint(20) unsigned NOT NULL,
	day_of_week tinyint(1) NOT NULL,
	start_time time NOT NULL DEFAULT '09:00:00',
	end_time time NOT NULL DEFAULT '17:00:00',
	break_start time DEFAULT NULL,
	break_end time DEFAULT NULL,
	is_working tinyint(1) NOT NULL DEFAULT 1,
	PRIMARY KEY  (id),
	UNIQUE KEY idx_emp_day (employee_id, day_of_week)
) {$charset_collate};

CREATE TABLE {$t_customers} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	wp_user_id bigint(20) unsigned DEFAULT 0,
	first_name varchar(100) NOT NULL,
	last_name varchar(100) NOT NULL,
	email varchar(190) NOT NULL,
	phone varchar(50) DEFAULT '',
	timezone varchar(64) DEFAULT 'UTC',
	notes text,
	total_bookings int(11) DEFAULT 0,
	total_spent decimal(10,2) DEFAULT 0.00,
	no_show_count int(11) DEFAULT 0,
	portal_token varchar(64) NOT NULL,
	created_at datetime DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY  (id),
	UNIQUE KEY idx_email (email),
	KEY idx_portal_token (portal_token)
) {$charset_collate};

CREATE TABLE {$t_appointments} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	booking_code varchar(32) NOT NULL,
	service_id bigint(20) unsigned NOT NULL,
	employee_id bigint(20) unsigned NOT NULL,
	customer_id bigint(20) unsigned NOT NULL,
	location_id bigint(20) unsigned DEFAULT 1,
	booking_date date NOT NULL,
	start_time time NOT NULL,
	end_time time NOT NULL,
	duration int(11) NOT NULL DEFAULT 60,
	persons int(11) NOT NULL DEFAULT 1,
	extras_json longtext,
	custom_fields_json longtext,
	coupon_code varchar(50) DEFAULT '',
	discount_amount decimal(10,2) DEFAULT 0.00,
	total_amount decimal(10,2) NOT NULL DEFAULT 0.00,
	deposit_amount decimal(10,2) NOT NULL DEFAULT 0.00,
	paid_amount decimal(10,2) NOT NULL DEFAULT 0.00,
	payment_method varchar(30) DEFAULT 'onsite',
	payment_status varchar(30) DEFAULT 'pending',
	status varchar(30) DEFAULT 'confirmed',
	customer_timezone varchar(64) DEFAULT 'UTC',
	notes text,
	recurring_group_id varchar(64) DEFAULT '',
	manage_token varchar(64) NOT NULL,
	reminder_sent tinyint(1) DEFAULT 0,
	hold_expires_at datetime DEFAULT NULL,
	created_at datetime DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY  (id),
	UNIQUE KEY idx_booking_code (booking_code),
	KEY idx_status_hold (status, hold_expires_at),
	KEY idx_recurring_group (recurring_group_id),
	KEY idx_emp_date_status (employee_id, booking_date, status),
	KEY idx_cust_date (customer_id, booking_date),
	KEY idx_manage_token (manage_token)
) {$charset_collate};

CREATE TABLE {$t_events} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	title varchar(200) NOT NULL,
	description text,
	organizer_id bigint(20) unsigned DEFAULT 1,
	location_id bigint(20) unsigned DEFAULT 1,
	event_date date NOT NULL,
	start_time time NOT NULL,
	end_time time NOT NULL,
	price decimal(10,2) NOT NULL DEFAULT 0.00,
	max_capacity int(11) NOT NULL DEFAULT 30,
	booked_count int(11) NOT NULL DEFAULT 0,
	color varchar(20) DEFAULT '#10b981',
	status varchar(20) DEFAULT 'open',
	created_at datetime DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY  (id),
	KEY idx_event_date (event_date, status)
) {$charset_collate};

CREATE TABLE {$t_payments} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	appointment_id bigint(20) unsigned DEFAULT 0,
	event_id bigint(20) unsigned DEFAULT 0,
	event_booking_id bigint(20) unsigned DEFAULT 0,
	customer_id bigint(20) unsigned NOT NULL,
	reference varchar(40) DEFAULT '',
	gateway varchar(30) NOT NULL,
	gateway_order_id varchar(190) DEFAULT '',
	transaction_id varchar(190) DEFAULT '',
	amount decimal(10,2) NOT NULL DEFAULT 0.00,
	refunded_amount decimal(10,2) NOT NULL DEFAULT 0.00,
	currency varchar(10) DEFAULT 'USD',
	payment_type varchar(30) DEFAULT 'full',
	status varchar(30) DEFAULT 'pending',
	raw_response longtext,
	created_at datetime DEFAULT CURRENT_TIMESTAMP,
	updated_at datetime DEFAULT NULL,
	PRIMARY KEY  (id),
	KEY idx_appointment (appointment_id),
	KEY idx_event_booking (event_booking_id),
	KEY idx_reference (reference),
	KEY idx_gateway_order (gateway_order_id),
	KEY idx_transaction (transaction_id)
) {$charset_collate};

CREATE TABLE {$t_event_bookings} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	ticket_code varchar(32) NOT NULL,
	event_id bigint(20) unsigned NOT NULL,
	customer_id bigint(20) unsigned DEFAULT 0,
	attendee_name varchar(190) NOT NULL,
	attendee_email varchar(190) NOT NULL,
	attendee_phone varchar(50) DEFAULT '',
	tickets int(11) NOT NULL DEFAULT 1,
	total_amount decimal(10,2) NOT NULL DEFAULT 0.00,
	paid_amount decimal(10,2) NOT NULL DEFAULT 0.00,
	payment_method varchar(30) DEFAULT 'onsite',
	payment_status varchar(30) DEFAULT 'pending',
	status varchar(30) DEFAULT 'confirmed',
	manage_token varchar(64) NOT NULL,
	hold_expires_at datetime DEFAULT NULL,
	created_at datetime DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY  (id),
	UNIQUE KEY idx_ticket_code (ticket_code),
	KEY idx_event_status (event_id, status),
	KEY idx_status_hold (status, hold_expires_at)
) {$charset_collate};

CREATE TABLE {$t_coupons} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	code varchar(64) NOT NULL,
	discount_type varchar(20) NOT NULL DEFAULT 'percentage',
	discount_value decimal(10,2) NOT NULL DEFAULT 10.00,
	max_uses int(11) NOT NULL DEFAULT 100,
	used_count int(11) NOT NULL DEFAULT 0,
	min_order_amount decimal(10,2) DEFAULT 0.00,
	expires_at date DEFAULT NULL,
	status varchar(20) DEFAULT 'active',
	created_at datetime DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY  (id),
	UNIQUE KEY idx_code (code)
) {$charset_collate};

CREATE TABLE {$t_waitlist} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	service_id bigint(20) unsigned DEFAULT 0,
	event_id bigint(20) unsigned DEFAULT 0,
	desired_date date NOT NULL,
	preferred_time varchar(50) DEFAULT 'any',
	customer_name varchar(190) NOT NULL,
	customer_email varchar(190) NOT NULL,
	customer_phone varchar(50) DEFAULT '',
	status varchar(20) DEFAULT 'waiting',
	created_at datetime DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY  (id),
	KEY idx_service_date (service_id, desired_date, status)
) {$charset_collate};
";

		dbDelta( $sql );
		update_option( 'chronoforge_db_version', CHRONOFORGE_VERSION );

		self::seed_demo_data();
	}

	/**
	 * Seed plug-and-play demo categories, services, extras, staff, shifts, events, and coupons if tables are empty
	 */
	public static function seed_demo_data() {
		global $wpdb;

		$t_categories = self::table( 'categories' );
		$count        = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_categories}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $count > 0 ) {
			return;
		}

		// 1. Seed Categories
		$categories = array(
			array(
				'name'        => 'Strategy & Advisory',
				'slug'        => 'strategy-advisory',
				'description' => '1-on-1 executive consulting, architecture reviews, and growth roadmaps.',
				'color'       => '#2563eb',
				'sort_order'  => 1,
			),
			array(
				'name'        => 'Clinical & Aesthetic Care',
				'slug'        => 'clinical-aesthetic',
				'description' => 'Specialist consultations, diagnostics, and personalized treatment sessions.',
				'color'       => '#0ea5e9',
				'sort_order'  => 2,
			),
			array(
				'name'        => 'Performance & Recovery',
				'slug'        => 'performance-recovery',
				'description' => 'Athletic physiotherapy, sports recovery, and guided group sessions.',
				'color'       => '#10b981',
				'sort_order'  => 3,
			),
		);
		$cat_ids = array();
		foreach ( $categories as $cat ) {
			$wpdb->insert( $t_categories, $cat );
			$cat_ids[] = (int) $wpdb->insert_id;
		}

		// 2. Seed Locations
		$t_locations = self::table( 'locations' );
		$wpdb->insert(
			$t_locations,
			array(
				'name'       => 'Downtown Flagship Suite',
				'address'    => '450 Lexington Ave, Suite 1200',
				'phone'      => '+1 (555) 234-5678',
				'timezone'   => 'UTC',
				'is_virtual' => 0,
			)
		);
		$loc_hq = (int) $wpdb->insert_id;

		$wpdb->insert(
			$t_locations,
			array(
				'name'        => 'Virtual HD Consultation Room',
				'address'     => 'Google Meet / Zoom Direct Link',
				'phone'       => '+1 (555) 234-5679',
				'timezone'    => 'UTC',
				'is_virtual'  => 1,
				'meeting_url' => 'https://meet.google.com/chronoforge-room',
			)
		);

		// 3. Seed Services (with deposits, buffers, custom fields, and group capacity)
		$t_services = self::table( 'services' );
		$default_custom_fields = wp_json_encode(
			array(
				array(
					'id'       => 'goal',
					'label'    => 'Primary Objective for This Session',
					'type'     => 'text',
					'required' => true,
				),
				array(
					'id'       => 'experience_level',
					'label'    => 'Preferred Session Format',
					'type'     => 'select',
					'options'  => array( 'In-Person Flagship Suite', 'Virtual Video Session' ),
					'required' => false,
				),
			)
		);

		$services_data = array(
			array(
				'category_id'        => $cat_ids[0],
				'name'               => 'Executive Strategy & Roadmap Session',
				'description'        => 'Comprehensive 60-minute 1-on-1 discovery and actionable execution plan tailored to your business targets.',
				'duration'           => 60,
				'slot_step'          => 30,
				'buffer_before'      => 0,
				'buffer_after'       => 15,
				'price'              => 150.00,
				'deposit_type'       => 'percentage',
				'deposit_amount'     => 30.00,
				'min_capacity'       => 1,
				'max_capacity'       => 3,
				'allow_recurring'    => 1,
				'color'              => '#2563eb',
				'custom_fields_json' => $default_custom_fields,
				'sort_order'         => 1,
			),
			array(
				'category_id'        => $cat_ids[0],
				'name'               => 'Deep Systems Architecture & Performance Audit',
				'description'        => '90-minute technical & operational teardown with a complete prioritized remediation blueprint.',
				'duration'           => 90,
				'slot_step'          => 30,
				'buffer_before'      => 15,
				'buffer_after'       => 15,
				'price'              => 260.00,
				'deposit_type'       => 'fixed',
				'deposit_amount'     => 75.00,
				'min_capacity'       => 1,
				'max_capacity'       => 5,
				'allow_recurring'    => 0,
				'color'              => '#1d4ed8',
				'custom_fields_json' => $default_custom_fields,
				'sort_order'         => 2,
			),
			array(
				'category_id'        => $cat_ids[1],
				'name'               => 'Precision Diagnostic & Wellness Assessment',
				'description'        => 'Full clinical baseline screening, biomarker analysis review, and tailored longevity protocol.',
				'duration'           => 45,
				'slot_step'          => 30,
				'buffer_before'      => 0,
				'buffer_after'       => 15,
				'price'              => 180.00,
				'deposit_type'       => 'percentage',
				'deposit_amount'     => 25.00,
				'min_capacity'       => 1,
				'max_capacity'       => 1,
				'allow_recurring'    => 1,
				'color'              => '#0ea5e9',
				'custom_fields_json' => $default_custom_fields,
				'sort_order'         => 3,
			),
			array(
				'category_id'        => $cat_ids[2],
				'name'               => 'Athletic Mobility & Myofascial Recovery',
				'description'        => 'Targeted 60-minute physical recovery protocol combining neuromuscular release and mobility coaching.',
				'duration'           => 60,
				'slot_step'          => 30,
				'buffer_before'      => 0,
				'buffer_after'       => 10,
				'price'              => 120.00,
				'deposit_type'       => 'none',
				'deposit_amount'     => 0.00,
				'min_capacity'       => 1,
				'max_capacity'       => 4,
				'allow_recurring'    => 1,
				'color'              => '#10b981',
				'custom_fields_json' => $default_custom_fields,
				'sort_order'         => 4,
			),
		);

		$service_ids = array();
		foreach ( $services_data as $srv ) {
			$wpdb->insert( $t_services, $srv );
			$service_ids[] = (int) $wpdb->insert_id;
		}

		// 4. Seed Service Extras (Add-ons)
		$t_extras = self::table( 'service_extras' );
		$extras   = array(
			array(
				'service_id'   => $service_ids[0],
				'name'         => 'Written Action Roadmap PDF Deliverable',
				'description'  => 'Receive a 10-page custom executive summary within 24 hours of your session.',
				'price'        => 35.00,
				'duration'     => 15,
				'max_quantity' => 1,
			),
			array(
				'service_id'   => $service_ids[0],
				'name'         => '14-Day Priority Follow-Up Review Call',
				'description'  => 'Adds a dedicated follow-up check-in to review implementation progress.',
				'price'        => 45.00,
				'duration'     => 15,
				'max_quantity' => 1,
			),
			array(
				'service_id'   => $service_ids[1],
				'name'         => 'Security & Compliance Checklist Add-On',
				'description'  => 'Extended audit covering OWASP, data privacy, and access controls.',
				'price'        => 60.00,
				'duration'     => 30,
				'max_quantity' => 1,
			),
			array(
				'service_id'   => $service_ids[2],
				'name'         => 'Comprehensive Micronutrient Panel Review',
				'description'  => 'In-depth walkthrough of lab markers with supplementation protocol.',
				'price'        => 40.00,
				'duration'     => 15,
				'max_quantity' => 1,
			),
			array(
				'service_id'   => $service_ids[3],
				'name'         => 'NormaTec Compression & Cryo Finish (+20 min)',
				'description'  => 'Post-session pneumatic compression recovery boost.',
				'price'        => 30.00,
				'duration'     => 20,
				'max_quantity' => 2,
			),
		);
		foreach ( $extras as $ext ) {
			$wpdb->insert( $t_extras, $ext );
		}

		// 5. Seed Employees / Staff
		$t_employees = self::table( 'employees' );
		$staff_list  = array(
			array(
				'location_id'  => $loc_hq,
				'first_name'   => 'Dr. Sarah',
				'last_name'    => 'Jenkins',
				'email'        => 'sarah.jenkins@chronoforge.demo',
				'phone'        => '+1 (555) 301-1101',
				'title'        => 'Principal Strategist & Lead Consultant',
				'bio'          => '12+ years advising high-growth teams and clinical enterprises.',
				'badge_color'  => '#2563eb',
				'portal_token' => bin2hex( random_bytes( 16 ) ),
			),
			array(
				'location_id'  => $loc_hq,
				'first_name'   => 'Marcus',
				'last_name'    => 'Vance',
				'email'        => 'marcus.vance@chronoforge.demo',
				'phone'        => '+1 (555) 301-1102',
				'title'        => 'Senior Systems Architect',
				'bio'          => 'Specializes in enterprise scaling, workflow automation, and performance audits.',
				'badge_color'  => '#0f172a',
				'portal_token' => bin2hex( random_bytes( 16 ) ),
			),
			array(
				'location_id'  => $loc_hq,
				'first_name'   => 'Elena',
				'last_name'    => 'Rostova',
				'email'        => 'elena.rostova@chronoforge.demo',
				'phone'        => '+1 (555) 301-1103',
				'title'        => 'Clinical Recovery & Performance Lead',
				'bio'          => 'Board-certified sports recovery specialist and longevity practitioner.',
				'badge_color'  => '#10b981',
				'portal_token' => bin2hex( random_bytes( 16 ) ),
			),
		);

		$emp_ids = array();
		foreach ( $staff_list as $st ) {
			$wpdb->insert( $t_employees, $st );
			$emp_ids[] = (int) $wpdb->insert_id;
		}

		// 6. Map Employees to Services & Seed Weekly Working Schedules (Mon-Sat 09:00-18:00, Lunch 13:00-14:00)
		$t_emp_srv   = self::table( 'employee_services' );
		$t_schedules = self::table( 'employee_schedules' );

		foreach ( $emp_ids as $emp_id ) {
			foreach ( $service_ids as $srv_id ) {
				$wpdb->insert(
					$t_emp_srv,
					array(
						'employee_id' => $emp_id,
						'service_id'  => $srv_id,
					)
				);
			}

			for ( $day = 1; $day <= 7; $day++ ) {
				$is_working = ( $day <= 6 ) ? 1 : 0; // Working Monday through Saturday
				$wpdb->insert(
					$t_schedules,
					array(
						'employee_id' => $emp_id,
						'day_of_week' => $day,
						'start_time'  => '09:00:00',
						'end_time'    => '18:00:00',
						'break_start' => '13:00:00',
						'break_end'   => '14:00:00',
						'is_working'  => $is_working,
					)
				);
			}
		}

		// 7. Seed Upcoming Events & Workshops
		$t_events = self::table( 'events' );
		$wpdb->insert(
			$t_events,
			array(
				'title'        => 'AI-Native Operations & Automation Masterclass',
				'description'  => 'Live 3-hour interactive workshop on deploying autonomous workflows, CRM pipelines, and revenue systems.',
				'organizer_id' => $emp_ids[0],
				'location_id'  => $loc_hq,
				'event_date'   => gmdate( 'Y-m-d', strtotime( '+5 days' ) ),
				'start_time'   => '14:00:00',
				'end_time'     => '17:00:00',
				'price'        => 89.00,
				'max_capacity' => 25,
				'booked_count' => 18,
				'color'        => '#2563eb',
				'status'       => 'open',
			)
		);

		$wpdb->insert(
			$t_events,
			array(
				'title'        => 'High-Performance Longevity & Mobility Clinic',
				'description'  => 'Small-group guided diagnostic and physical recovery summit with live practitioner Q&A.',
				'organizer_id' => $emp_ids[2],
				'location_id'  => $loc_hq,
				'event_date'   => gmdate( 'Y-m-d', strtotime( '+10 days' ) ),
				'start_time'   => '10:00:00',
				'end_time'     => '13:00:00',
				'price'        => 65.00,
				'max_capacity' => 20,
				'booked_count' => 7,
				'color'        => '#10b981',
				'status'       => 'open',
			)
		);

		// 8. Seed Sample Coupon Codes
		$t_coupons = self::table( 'coupons' );
		$wpdb->insert(
			$t_coupons,
			array(
				'code'             => 'WELCOME20',
				'discount_type'    => 'percentage',
				'discount_value'   => 20.00,
				'max_uses'         => 500,
				'used_count'       => 3,
				'min_order_amount' => 50.00,
				'expires_at'       => gmdate( 'Y-m-d', strtotime( '+365 days' ) ),
				'status'           => 'active',
			)
		);

		$wpdb->insert(
			$t_coupons,
			array(
				'code'             => 'VIP50',
				'discount_type'    => 'fixed',
				'discount_value'   => 50.00,
				'max_uses'         => 100,
				'used_count'       => 1,
				'min_order_amount' => 150.00,
				'expires_at'       => gmdate( 'Y-m-d', strtotime( '+365 days' ) ),
				'status'           => 'active',
			)
		);

		// 9. Seed 2 Sample Customers & Bookings so Dashboard Analytics look rich immediately
		$t_customers    = self::table( 'customers' );
		$t_appointments = self::table( 'appointments' );
		$t_payments     = self::table( 'payments' );

		$wpdb->insert(
			$t_customers,
			array(
				'first_name'     => 'Daniel',
				'last_name'      => 'Mercer',
				'email'          => 'daniel.mercer@example.com',
				'phone'          => '+1 (555) 890-4411',
				'timezone'       => 'America/New_York',
				'total_bookings' => 1,
				'total_spent'    => 150.00,
				'portal_token'   => bin2hex( random_bytes( 16 ) ),
			)
		);
		$cust_1 = (int) $wpdb->insert_id;

		$tomorrow = gmdate( 'Y-m-d', strtotime( '+1 day' ) );
		if ( '7' === gmdate( 'N', strtotime( $tomorrow ) ) ) {
			$tomorrow = gmdate( 'Y-m-d', strtotime( '+2 days' ) );
		}

		$wpdb->insert(
			$t_appointments,
			array(
				'booking_code'      => 'CF-100241',
				'service_id'        => $service_ids[0],
				'employee_id'       => $emp_ids[0],
				'customer_id'       => $cust_1,
				'location_id'       => $loc_hq,
				'booking_date'      => $tomorrow,
				'start_time'        => '10:00:00',
				'end_time'          => '11:00:00',
				'duration'          => 60,
				'persons'           => 1,
				'total_amount'      => 150.00,
				'deposit_amount'    => 45.00,
				'paid_amount'       => 150.00,
				'payment_method'    => 'stripe',
				'payment_status'    => 'paid',
				'status'            => 'confirmed',
				'customer_timezone' => 'America/New_York',
				'notes'             => 'Q1 Enterprise expansion roadmap review.',
				'manage_token'      => bin2hex( random_bytes( 16 ) ),
			)
		);
		$appt_1 = (int) $wpdb->insert_id;

		$wpdb->insert(
			$t_payments,
			array(
				'appointment_id' => $appt_1,
				'customer_id'    => $cust_1,
				'reference'      => 'CF-100241',
				'gateway'        => 'stripe',
				'transaction_id' => 'pi_3QDemoStripe99281',
				'amount'         => 150.00,
				'currency'       => 'USD',
				'payment_type'   => 'full',
				'status'         => 'completed',
			)
		);
	}
}
