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
			'business_phone'           => '',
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
			'min_lead_minutes'         => 30,
			'max_advance_days'         => 90,
			'bank_enabled'             => 0,
			'bank_title'               => __( 'Bank transfer', 'chronoforge-booking' ),
			'bank_instructions'        => '',
			'rate_limit_per_hour'      => 20,
			'email_templates'          => array(),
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
		CF_Roles::maybe_install();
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
	 * Install all custom tables and seed initial demo catalog if empty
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
		$t_days_off           = self::table( 'days_off' );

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

CREATE TABLE {$t_days_off} (
	id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
	employee_id bigint(20) unsigned NOT NULL DEFAULT 0,
	date_from date NOT NULL,
	date_to date NOT NULL,
	note varchar(190) DEFAULT '',
	repeat_yearly tinyint(1) NOT NULL DEFAULT 0,
	created_at datetime DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY  (id),
	KEY idx_emp_range (employee_id, date_from, date_to)
) {$charset_collate};
";

		dbDelta( $sql );
		update_option( 'chronoforge_db_version', CHRONOFORGE_VERSION );

		self::ensure_defaults();
	}

	/**
	 * Make sure a fresh site has the minimum records the booking flow needs (one location).
	 * Demo services, staff and bookings are only added on request (CF_Demo::import()).
	 */
	public static function ensure_defaults() {
		global $wpdb;
		$t_locations = self::table( 'locations' );
		$count       = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_locations}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		if ( 0 === $count ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$t_locations,
				array(
					'name'     => get_bloginfo( 'name' ) ? get_bloginfo( 'name' ) : __( 'Main location', 'chronoforge-booking' ),
					'timezone' => wp_timezone_string(),
				)
			);
		}
	}
}
