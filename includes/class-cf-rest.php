<?php
/**
 * ChronoForge WordPress REST API Controller (/wp-json/chronoforge/v1)
 *
 * Exposes public booking, slot engine, payment checkout, customer/staff portals,
 * conversational AI concierge, and authenticated admin Command Center CRUD endpoints.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_REST {

	const NAMESPACE = 'chronoforge/v1';

	/**
	 * Register all REST API endpoints
	 */
	public static function register_routes() {
		// 1. Public Catalog & Initial State
		register_rest_route(
			self::NAMESPACE,
			'/catalog',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_catalog' ),
				'permission_callback' => '__return_true',
			)
		);

		// 2. Public Real-Time Slot Calculation
		register_rest_route(
			self::NAMESPACE,
			'/slots',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_slots' ),
				'permission_callback' => '__return_true',
			)
		);

		// 3. Public Coupon Validation
		register_rest_route(
			self::NAMESPACE,
			'/coupons/validate',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'validate_coupon' ),
				'permission_callback' => '__return_true',
			)
		);

		// 4. Public Create Booking & Initiate Stripe/PayPal/On-Site Checkout
		register_rest_route(
			self::NAMESPACE,
			'/bookings',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_booking' ),
				'permission_callback' => '__return_true',
			)
		);

		// 5. Public Events & Workshops Listing & Ticket Booking
		register_rest_route(
			self::NAMESPACE,
			'/events',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_events' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/events/book',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'book_event' ),
				'permission_callback' => '__return_true',
			)
		);

		// 6. Smart Waitlist Enrollment
		register_rest_route(
			self::NAMESPACE,
			'/waitlist',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'join_waitlist' ),
				'permission_callback' => '__return_true',
			)
		);

		// 7. Customer Self-Service Portal Lookup & Reschedule/Cancel
		register_rest_route(
			self::NAMESPACE,
			'/portal/customer',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'customer_portal_lookup' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/portal/customer/action',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'customer_portal_action' ),
				'permission_callback' => '__return_true',
			)
		);

		// 8. Employee / Staff Front-End Portal
		register_rest_route(
			self::NAMESPACE,
			'/portal/staff',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'staff_portal_lookup' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/portal/staff/status',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'staff_portal_update_status' ),
				'permission_callback' => '__return_true',
			)
		);

		// 9. Payment Sandbox Simulation & Stripe/PayPal Webhooks
		register_rest_route(
			self::NAMESPACE,
			'/payments/simulate-complete',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'simulate_payment_complete' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/webhooks/stripe',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_stripe_webhook' ),
				'permission_callback' => '__return_true',
			)
		);

		// 10. AI Conversational Concierge / MCP Endpoint
		register_rest_route(
			self::NAMESPACE,
			'/ai/concierge',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'ai_concierge' ),
				'permission_callback' => '__return_true',
			)
		);

		// =========================================================================
		// ADMIN COMMAND CENTER SPA ENDPOINTS (Requires manage_options / edit_posts)
		// =========================================================================
		register_rest_route(
			self::NAMESPACE,
			'/admin/dashboard',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'admin_get_dashboard' ),
				'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/admin/appointments',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'admin_get_appointments' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'admin_save_appointment' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/admin/appointments/status',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'admin_update_appointment_status' ),
				'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/admin/services',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'admin_get_services' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'admin_save_service' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'admin_delete_service' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/admin/categories',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'admin_save_category' ),
				'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/admin/extras',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'admin_save_extra' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'admin_delete_extra' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/admin/employees',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'admin_get_employees' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'admin_save_employee' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'admin_delete_employee' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/admin/events',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'get_events' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'admin_save_event' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'admin_delete_event' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/admin/customers',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'admin_get_customers' ),
				'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/admin/coupons',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'admin_get_coupons' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'admin_save_coupon' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'admin_delete_coupon' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/admin/payments',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'admin_get_payments_and_waitlist' ),
				'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/admin/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'admin_get_settings' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'admin_save_settings' ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				),
			)
		);
	}

	/**
	 * Verify administrator / manager permission
	 *
	 * @return bool
	 */
	public static function check_admin_auth() {
		return current_user_can( 'manage_options' ) || current_user_can( 'edit_posts' );
	}

	/**
	 * GET /catalog — Returns categories, services, extras, employees, locations, events, and public settings
	 */
	public static function get_catalog() {
		global $wpdb;

		$t_categories = CF_DB::table( 'categories' );
		$t_services   = CF_DB::table( 'services' );
		$t_extras     = CF_DB::table( 'service_extras' );
		$t_employees  = CF_DB::table( 'employees' );
		$t_locations  = CF_DB::table( 'locations' );
		$t_events     = CF_DB::table( 'events' );

		$categories = $wpdb->get_results( "SELECT * FROM {$t_categories} WHERE status = 'active' ORDER BY sort_order ASC, id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$services   = $wpdb->get_results( "SELECT * FROM {$t_services} WHERE status = 'active' ORDER BY sort_order ASC, id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$extras     = $wpdb->get_results( "SELECT * FROM {$t_extras} WHERE status = 'active' ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$employees  = $wpdb->get_results( "SELECT id, location_id, first_name, last_name, title, bio, avatar_url, badge_color FROM {$t_employees} WHERE status = 'active' ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$locations  = $wpdb->get_results( "SELECT * FROM {$t_locations} WHERE status = 'active' ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$events     = $wpdb->get_results( "SELECT * FROM {$t_events} WHERE status IN ('open', 'sold_out') ORDER BY event_date ASC, start_time ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		// Group extras by service_id
		$extras_by_srv = array();
		foreach ( $extras as $ext ) {
			$sid = (int) $ext['service_id'];
			if ( ! isset( $extras_by_srv[ $sid ] ) ) {
				$extras_by_srv[ $sid ] = array();
			}
			$extras_by_srv[ $sid ][] = $ext;
		}

		foreach ( $services as &$srv ) {
			$sid                  = (int) $srv['id'];
			$srv['extras']        = $extras_by_srv[ $sid ] ?? array();
			$srv['custom_fields'] = ! empty( $srv['custom_fields_json'] ) ? json_decode( $srv['custom_fields_json'], true ) : array();
		}

		$settings = CF_DB::get_settings();

		return rest_ensure_response(
			array(
				'categories' => $categories,
				'services'   => $services,
				'employees'  => $employees,
				'locations'  => $locations,
				'events'     => $events,
				'settings'   => array(
					'business_name'   => $settings['business_name'],
					'currency'        => $settings['currency'],
					'currency_symbol' => $settings['currency_symbol'],
					'onsite_enabled'  => ! empty( $settings['onsite_enabled'] ),
					'stripe_enabled'  => ! empty( $settings['stripe_enabled'] ),
					'paypal_enabled'  => ! empty( $settings['paypal_enabled'] ),
					'accent_color'    => $settings['accent_color'],
				),
			)
		);
	}

	/**
	 * GET /slots — Real-time slot matrix calculation
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function get_slots( WP_REST_Request $request ) {
		$service_id  = absint( $request->get_param( 'service_id' ) );
		$date        = sanitize_text_field( (string) $request->get_param( 'date' ) );
		$employee_id = absint( $request->get_param( 'employee_id' ) );
		$persons     = max( 1, absint( $request->get_param( 'persons' ) ) );
		$extras_raw  = $request->get_param( 'extras' );

		$extras = array();
		if ( is_string( $extras_raw ) && ! empty( $extras_raw ) ) {
			$decoded = json_decode( $extras_raw, true );
			$extras  = is_array( $decoded ) ? $decoded : explode( ',', $extras_raw );
		} elseif ( is_array( $extras_raw ) ) {
			$extras = $extras_raw;
		}

		$result = CF_Availability::get_available_slots( $service_id, $date, $employee_id, $extras, $persons );
		return rest_ensure_response( $result );
	}

	/**
	 * POST /coupons/validate — Validate promo code
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function validate_coupon( WP_REST_Request $request ) {
		$params   = $request->get_json_params();
		$code     = sanitize_text_field( $params['code'] ?? '' );
		$subtotal = (float) ( $params['subtotal'] ?? 0 );

		$res = CF_Payments::validate_coupon( $code, $subtotal );
		return rest_ensure_response( $res );
	}

	/**
	 * POST /bookings — Create appointment, calculate deposit/coupon, and initiate payment
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function create_booking( WP_REST_Request $request ) {
		global $wpdb;

		$params         = $request->get_json_params();
		$service_id     = absint( $params['service_id'] ?? 0 );
		$employee_id    = absint( $params['employee_id'] ?? 0 );
		$location_id    = max( 1, absint( $params['location_id'] ?? 1 ) );
		$booking_date   = sanitize_text_field( $params['booking_date'] ?? '' );
		$start_time     = sanitize_text_field( $params['start_time'] ?? '' );
		$persons        = max( 1, absint( $params['persons'] ?? 1 ) );
		$extras         = is_array( $params['extras'] ?? null ) ? $params['extras'] : array();
		$custom_fields  = is_array( $params['custom_fields'] ?? null ) ? $params['custom_fields'] : array();
		$coupon_code    = sanitize_text_field( $params['coupon_code'] ?? '' );
		$pay_mode       = in_array( $params['pay_mode'] ?? 'full', array( 'full', 'deposit' ), true ) ? $params['pay_mode'] : 'full';
		$payment_method = in_array( $params['payment_method'] ?? 'onsite', array( 'onsite', 'stripe', 'paypal' ), true ) ? $params['payment_method'] : 'onsite';
		$return_url     = esc_url_raw( $params['return_url'] ?? home_url( '/' ) );

		$customer_input = is_array( $params['customer'] ?? null ) ? $params['customer'] : array();
		$first_name     = sanitize_text_field( $customer_input['first_name'] ?? '' );
		$last_name      = sanitize_text_field( $customer_input['last_name'] ?? '' );
		$email          = sanitize_email( $customer_input['email'] ?? '' );
		$phone          = sanitize_text_field( $customer_input['phone'] ?? '' );
		$notes          = sanitize_textarea_field( $customer_input['notes'] ?? '' );
		$timezone       = sanitize_text_field( $customer_input['timezone'] ?? 'UTC' );

		if ( ! $service_id || empty( $booking_date ) || empty( $start_time ) || empty( $first_name ) || empty( $email ) ) {
			return new WP_Error( 'cf_missing_fields', 'Please complete all required service, date, time, and customer fields.', array( 'status' => 400 ) );
		}

		$t_services = CF_DB::table( 'services' );
		$service    = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$t_services} WHERE id = %d AND status = 'active'", $service_id ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		if ( ! $service ) {
			return new WP_Error( 'cf_invalid_service', 'Selected service could not be found.', array( 'status' => 404 ) );
		}

		// Verify slot availability and resolve employee if "Any Available Staff" (0) was chosen
		$avail = CF_Availability::get_available_slots( $service_id, $booking_date, $employee_id, $extras, $persons );
		$matched_slot = null;
		foreach ( $avail['slots'] as $slot ) {
			if ( substr( $slot['time'], 0, 5 ) === substr( $start_time, 0, 5 ) ) {
				$matched_slot = $slot;
				break;
			}
		}

		if ( ! $matched_slot ) {
			return new WP_Error( 'cf_slot_taken', 'That time slot was just booked or is no longer available. Please pick another time.', array( 'status' => 409 ) );
		}

		$resolved_emp_id = (int) $matched_slot['employee_id'];
		$total_duration  = (int) $avail['total_duration'];
		$end_time        = $matched_slot['end_time'] . ':00';
		$start_time_sql  = substr( $matched_slot['time'], 0, 5 ) . ':00';

		// Calculate pricing, coupon discount, and deposit due now
		$pricing = CF_Payments::calculate_pricing( $service, $extras, $persons, $coupon_code, $pay_mode );

		// Upsert Customer CRM profile
		$t_customers = CF_DB::table( 'customers' );
		$existing_cust = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$t_customers} WHERE email = %s", $email ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		if ( $existing_cust ) {
			$customer_id = (int) $existing_cust['id'];
			$wpdb->update(
				$t_customers,
				array(
					'first_name'     => $first_name,
					'last_name'      => $last_name,
					'phone'          => $phone ? $phone : $existing_cust['phone'],
					'timezone'       => $timezone,
					'total_bookings' => (int) $existing_cust['total_bookings'] + 1,
					'total_spent'    => (float) $existing_cust['total_spent'] + $pricing['total_amount'],
				),
				array( 'id' => $customer_id )
			);
		} else {
			$wpdb->insert(
				$t_customers,
				array(
					'wp_user_id'     => get_current_user_id(),
					'first_name'     => $first_name,
					'last_name'      => $last_name,
					'email'          => $email,
					'phone'          => $phone,
					'timezone'       => $timezone,
					'total_bookings' => 1,
					'total_spent'    => $pricing['total_amount'],
					'portal_token'   => bin2hex( random_bytes( 16 ) ),
				)
			);
			$customer_id = (int) $wpdb->insert_id;
		}

		// Increment coupon usage count if applied
		if ( ! empty( $pricing['coupon_code'] ) ) {
			$t_coupons = CF_DB::table( 'coupons' );
			$wpdb->query(
				$wpdb->prepare( "UPDATE {$t_coupons} SET used_count = used_count + 1 WHERE code = %s", $pricing['coupon_code'] ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			);
		}

		$booking_code = 'CF-' . strtoupper( substr( bin2hex( random_bytes( 4 ) ), 0, 6 ) );
		$manage_token = bin2hex( random_bytes( 16 ) );

		$t_appointments = CF_DB::table( 'appointments' );
		$wpdb->insert(
			$t_appointments,
			array(
				'booking_code'       => $booking_code,
				'service_id'         => $service_id,
				'employee_id'        => $resolved_emp_id,
				'customer_id'        => $customer_id,
				'location_id'        => $location_id,
				'booking_date'       => $booking_date,
				'start_time'         => $start_time_sql,
				'end_time'           => $end_time,
				'duration'           => $total_duration,
				'persons'            => $persons,
				'extras_json'        => wp_json_encode( $pricing['resolved_extras'] ),
				'custom_fields_json' => wp_json_encode( $custom_fields ),
				'coupon_code'        => $pricing['coupon_code'],
				'discount_amount'    => $pricing['discount_amount'],
				'total_amount'       => $pricing['total_amount'],
				'deposit_amount'     => $pricing['deposit_amount'],
				'paid_amount'        => 0.00,
				'payment_method'     => $payment_method,
				'payment_status'     => 'pending',
				'status'             => 'confirmed',
				'customer_timezone'  => $timezone,
				'notes'              => $notes,
				'manage_token'       => $manage_token,
			)
		);
		$appointment_id = (int) $wpdb->insert_id;

		// Handle optional recurring appointments series (weekly / biweekly / monthly)
		$recurring = is_array( $params['recurring'] ?? null ) ? $params['recurring'] : array();
		$recurring_created = 0;
		if ( ! empty( $recurring['enabled'] ) && ! empty( $service['allow_recurring'] ) ) {
			$freq      = sanitize_text_field( $recurring['frequency'] ?? 'weekly' );
			$rec_count = min( 6, max( 1, absint( $recurring['count'] ?? 1 ) ) );
			$group_id  = 'REC-' . $booking_code;

			for ( $i = 1; $i < $rec_count; $i++ ) {
				$offset = ( 'biweekly' === $freq ) ? ( $i * 14 ) . ' days' : ( ( 'monthly' === $freq ) ? $i . ' months' : ( $i * 7 ) . ' days' );
				$next_date = gmdate( 'Y-m-d', strtotime( $booking_date . ' +' . $offset ) );

				$wpdb->insert(
					$t_appointments,
					array(
						'booking_code'       => $booking_code . '-R' . ( $i + 1 ),
						'service_id'         => $service_id,
						'employee_id'        => $resolved_emp_id,
						'customer_id'        => $customer_id,
						'location_id'        => $location_id,
						'booking_date'       => $next_date,
						'start_time'         => $start_time_sql,
						'end_time'           => $end_time,
						'duration'           => $total_duration,
						'persons'            => $persons,
						'extras_json'        => wp_json_encode( $pricing['resolved_extras'] ),
						'custom_fields_json' => wp_json_encode( $custom_fields ),
						'total_amount'       => $pricing['total_amount'],
						'deposit_amount'     => $pricing['deposit_amount'],
						'payment_method'     => $payment_method,
						'payment_status'     => 'pending',
						'status'             => 'confirmed',
						'customer_timezone'  => $timezone,
						'recurring_group_id' => $group_id,
						'manage_token'       => bin2hex( random_bytes( 16 ) ),
					)
				);
				$recurring_created++;
			}
		}

		// Record Payment Ledger Entry
		$t_payments = CF_DB::table( 'payments' );
		$settings   = CF_DB::get_settings();
		$wpdb->insert(
			$t_payments,
			array(
				'appointment_id' => $appointment_id,
				'customer_id'    => $customer_id,
				'gateway'        => $payment_method,
				'amount'         => $pricing['due_now'],
				'currency'       => $settings['currency'],
				'payment_type'   => $pay_mode,
				'status'         => 'pending',
			)
		);

		$appt_row = array(
			'id'           => $appointment_id,
			'booking_code' => $booking_code,
			'booking_date' => $booking_date,
			'start_time'   => $start_time_sql,
			'end_time'     => $end_time,
			'total_amount' => $pricing['total_amount'],
			'due_now'      => $pricing['due_now'],
			'manage_token' => $manage_token,
		);

		// Create payment gateway session if Stripe or PayPal selected
		$payment_session = array(
			'mode'    => 'onsite',
			'gateway' => 'onsite',
		);

		if ( 'stripe' === $payment_method && $pricing['due_now'] > 0 ) {
			$payment_session = CF_Payments::create_stripe_checkout_session( $appt_row, $service['name'], $pricing['due_now'], $return_url );
		} elseif ( 'paypal' === $payment_method && $pricing['due_now'] > 0 ) {
			$payment_session = CF_Payments::create_paypal_order( $appt_row, $service['name'], $pricing['due_now'], $return_url );
		}

		$ics_content = CF_Notifications::generate_ics( $appt_row, $service['name'], $matched_slot['employee_name'], $settings['business_name'] );
		$cal_links   = CF_Notifications::get_calendar_links( $appt_row, $service['name'], $matched_slot['employee_name'], $settings['business_name'] );

		CF_Notifications::send_booking_confirmation( $appointment_id );

		return rest_ensure_response(
			array(
				'success'           => true,
				'appointment_id'    => $appointment_id,
				'booking_code'      => $booking_code,
				'manage_token'      => $manage_token,
				'service_name'      => $service['name'],
				'employee_name'     => $matched_slot['employee_name'],
				'booking_date'      => $booking_date,
				'start_time'        => $matched_slot['label'],
				'end_time'          => $matched_slot['end_time'],
				'duration'          => $total_duration,
				'pricing'           => $pricing,
				'payment_method'    => $payment_method,
				'payment_session'   => $payment_session,
				'recurring_created' => $recurring_created,
				'calendar_links'    => $cal_links,
				'ics_content'       => $ics_content,
			)
		);
	}

	/**
	 * GET /events — List upcoming events & workshops
	 */
	public static function get_events() {
		global $wpdb;
		$t_events    = CF_DB::table( 'events' );
		$t_employees = CF_DB::table( 'employees' );
		$t_locations = CF_DB::table( 'locations' );

		$events = $wpdb->get_results(
			"SELECT ev.*, CONCAT(e.first_name, ' ', e.last_name) AS organizer_name, l.name AS location_name
			FROM {$t_events} ev
			LEFT JOIN {$t_employees} e ON ev.organizer_id = e.id
			LEFT JOIN {$t_locations} l ON ev.location_id = l.id
			ORDER BY ev.event_date ASC, ev.start_time ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		return rest_ensure_response( array( 'events' => $events ) );
	}

	/**
	 * POST /events/book — Book tickets for an event or workshop
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function book_event( WP_REST_Request $request ) {
		global $wpdb;

		$params   = $request->get_json_params();
		$event_id = absint( $params['event_id'] ?? 0 );
		$tickets  = max( 1, absint( $params['tickets'] ?? 1 ) );
		$name     = sanitize_text_field( $params['name'] ?? '' );
		$email    = sanitize_email( $params['email'] ?? '' );
		$phone    = sanitize_text_field( $params['phone'] ?? '' );
		$gateway  = in_array( $params['payment_method'] ?? 'onsite', array( 'onsite', 'stripe', 'paypal' ), true ) ? $params['payment_method'] : 'onsite';

		$t_events = CF_DB::table( 'events' );
		$event    = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$t_events} WHERE id = %d", $event_id ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		if ( ! $event ) {
			return new WP_Error( 'cf_event_not_found', 'Event not found.', array( 'status' => 404 ) );
		}

		$remaining = (int) $event['max_capacity'] - (int) $event['booked_count'];
		if ( $remaining < $tickets ) {
			return new WP_Error( 'cf_event_full', 'Not enough remaining seats for this event. Please join the waitlist.', array( 'status' => 409 ) );
		}

		$new_booked = (int) $event['booked_count'] + $tickets;
		$new_status = ( $new_booked >= (int) $event['max_capacity'] ) ? 'sold_out' : $event['status'];

		$wpdb->update(
			$t_events,
			array(
				'booked_count' => $new_booked,
				'status'       => $new_status,
			),
			array( 'id' => $event_id )
		);

		$ticket_code = 'EV-' . strtoupper( substr( bin2hex( random_bytes( 4 ) ), 0, 6 ) );
		$total_price = round( (float) $event['price'] * $tickets, 2 );

		$t_payments = CF_DB::table( 'payments' );
		$settings   = CF_DB::get_settings();
		$wpdb->insert(
			$t_payments,
			array(
				'event_id'       => $event_id,
				'customer_id'    => 0,
				'gateway'        => $gateway,
				'transaction_id' => $ticket_code,
				'amount'         => $total_price,
				'currency'       => $settings['currency'],
				'payment_type'   => 'event_ticket',
				'status'         => ( 'onsite' === $gateway ) ? 'pending' : 'completed',
			)
		);

		return rest_ensure_response(
			array(
				'success'     => true,
				'ticket_code' => $ticket_code,
				'event_title' => $event['title'],
				'event_date'  => $event['event_date'],
				'tickets'     => $tickets,
				'total_price' => $total_price,
				'guest_name'  => $name,
				'guest_email' => $email,
				'guest_phone' => $phone,
			)
		);
	}

	/**
	 * POST /waitlist — Join Smart Waitlist
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function join_waitlist( WP_REST_Request $request ) {
		global $wpdb;

		$params         = $request->get_json_params();
		$service_id     = absint( $params['service_id'] ?? 0 );
		$event_id       = absint( $params['event_id'] ?? 0 );
		$desired_date   = sanitize_text_field( $params['desired_date'] ?? current_time( 'Y-m-d' ) );
		$preferred_time = sanitize_text_field( $params['preferred_time'] ?? 'any' );
		$name           = sanitize_text_field( $params['name'] ?? '' );
		$email          = sanitize_email( $params['email'] ?? '' );
		$phone          = sanitize_text_field( $params['phone'] ?? '' );

		if ( empty( $name ) || empty( $email ) ) {
			return new WP_Error( 'cf_waitlist_invalid', 'Name and email are required to join the priority waitlist.', array( 'status' => 400 ) );
		}

		$t_waitlist = CF_DB::table( 'waitlist' );
		$wpdb->insert(
			$t_waitlist,
			array(
				'service_id'     => $service_id,
				'event_id'       => $event_id,
				'desired_date'   => $desired_date,
				'preferred_time' => $preferred_time,
				'customer_name'  => $name,
				'customer_email' => $email,
				'customer_phone' => $phone,
				'status'         => 'waiting',
			)
		);

		return rest_ensure_response(
			array(
				'success'     => true,
				'waitlist_id' => (int) $wpdb->insert_id,
				'message'     => 'You are on the priority waitlist! We will notify you automatically the moment a spot opens.',
			)
		);
	}

	/**
	 * POST /portal/customer — Customer Self-Service Portal Lookup
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function customer_portal_lookup( WP_REST_Request $request ) {
		global $wpdb;

		$params       = $request->get_json_params();
		$booking_code = strtoupper( sanitize_text_field( $params['booking_code'] ?? '' ) );
		$email        = sanitize_email( $params['email'] ?? '' );
		$manage_token = sanitize_text_field( $params['manage_token'] ?? '' );

		$t_appts     = CF_DB::table( 'appointments' );
		$t_services  = CF_DB::table( 'services' );
		$t_employees = CF_DB::table( 'employees' );
		$t_customers = CF_DB::table( 'customers' );

		if ( ! empty( $manage_token ) ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT a.*, s.name AS service_name, CONCAT(e.first_name, ' ', e.last_name) AS employee_name, c.email AS customer_email, c.first_name, c.last_name
					FROM {$t_appts} a
					LEFT JOIN {$t_services} s ON a.service_id = s.id
					LEFT JOIN {$t_employees} e ON a.employee_id = e.id
					LEFT JOIN {$t_customers} c ON a.customer_id = c.id
					WHERE a.manage_token = %s",
					$manage_token
				), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				ARRAY_A
			);
		} else {
			if ( empty( $email ) ) {
				return new WP_Error( 'cf_portal_auth', 'Please enter your email address and booking code.', array( 'status' => 400 ) );
			}
			$sql = "SELECT a.*, s.name AS service_name, CONCAT(e.first_name, ' ', e.last_name) AS employee_name, c.email AS customer_email, c.first_name, c.last_name
					FROM {$t_appts} a
					INNER JOIN {$t_customers} c ON a.customer_id = c.id
					LEFT JOIN {$t_services} s ON a.service_id = s.id
					LEFT JOIN {$t_employees} e ON a.employee_id = e.id
					WHERE LOWER(c.email) = LOWER(%s)";
			if ( ! empty( $booking_code ) ) {
				$rows = $wpdb->get_results(
					$wpdb->prepare( $sql . ' AND UPPER(a.booking_code) = %s ORDER BY a.booking_date DESC', $email, $booking_code ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
					ARRAY_A
				);
			} else {
				$rows = $wpdb->get_results(
					$wpdb->prepare( $sql . ' ORDER BY a.booking_date DESC LIMIT 15', $email ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
					ARRAY_A
				);
			}
		}

		if ( empty( $rows ) ) {
			return new WP_Error( 'cf_no_bookings', 'No matching bookings found for those credentials.', array( 'status' => 404 ) );
		}

		foreach ( $rows as &$r ) {
			$r['ics_content']    = CF_Notifications::generate_ics( $r, $r['service_name'], $r['employee_name'] );
			$r['calendar_links'] = CF_Notifications::get_calendar_links( $r, $r['service_name'], $r['employee_name'] );
		}

		return rest_ensure_response( array( 'appointments' => $rows ) );
	}

	/**
	 * POST /portal/customer/action — Customer self-service reschedule or cancel
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function customer_portal_action( WP_REST_Request $request ) {
		global $wpdb;

		$params       = $request->get_json_params();
		$manage_token = sanitize_text_field( $params['manage_token'] ?? '' );
		$action       = sanitize_text_field( $params['action'] ?? '' );
		$new_date     = sanitize_text_field( $params['new_date'] ?? '' );
		$new_time     = sanitize_text_field( $params['new_time'] ?? '' );

		$t_appts = CF_DB::table( 'appointments' );
		$appt    = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$t_appts} WHERE manage_token = %s", $manage_token ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		if ( ! $appt ) {
			return new WP_Error( 'cf_invalid_token', 'Invalid booking manage token.', array( 'status' => 403 ) );
		}

		if ( 'cancel' === $action ) {
			$wpdb->update(
				$t_appts,
				array( 'status' => 'cancelled' ),
				array( 'id' => (int) $appt['id'] )
			);

			// Trigger Smart Waitlist Auto-Fill Agent!
			$notified_count = CF_Notifications::notify_waitlist( (int) $appt['service_id'], $appt['booking_date'], $appt['start_time'] );

			return rest_ensure_response(
				array(
					'success'           => true,
					'status'            => 'cancelled',
					'waitlist_notified' => $notified_count,
					'message'           => 'Your appointment has been cancelled.',
				)
			);
		}

		if ( 'reschedule' === $action ) {
			if ( empty( $new_date ) || empty( $new_time ) ) {
				return new WP_Error( 'cf_missing_reschedule', 'Please select a new date and time slot.', array( 'status' => 400 ) );
			}

			$avail = CF_Availability::get_available_slots( (int) $appt['service_id'], $new_date, (int) $appt['employee_id'] );
			$matched = null;
			foreach ( $avail['slots'] as $slot ) {
				if ( substr( $slot['time'], 0, 5 ) === substr( $new_time, 0, 5 ) ) {
					$matched = $slot;
					break;
				}
			}

			if ( ! $matched ) {
				return new WP_Error( 'cf_slot_unavailable', 'The requested new time slot is not available.', array( 'status' => 409 ) );
			}

			$old_date = $appt['booking_date'];
			$old_time = $appt['start_time'];

			$wpdb->update(
				$t_appts,
				array(
					'booking_date' => $new_date,
					'start_time'   => $matched['time'] . ':00',
					'end_time'     => $matched['end_time'] . ':00',
					'status'       => 'confirmed',
				),
				array( 'id' => (int) $appt['id'] )
			);

			// Notify waitlist for the old released slot
			CF_Notifications::notify_waitlist( (int) $appt['service_id'], $old_date, $old_time );

			return rest_ensure_response(
				array(
					'success'  => true,
					'new_date' => $new_date,
					'new_time' => $matched['label'],
					'message'  => sprintf( 'Appointment rescheduled to %s at %s.', $new_date, $matched['label'] ),
				)
			);
		}

		return new WP_Error( 'cf_unknown_action', 'Unsupported portal action.', array( 'status' => 400 ) );
	}

	/**
	 * POST /portal/staff — Staff front-end schedule lookup
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function staff_portal_lookup( WP_REST_Request $request ) {
		global $wpdb;

		$params = $request->get_json_params();
		$email  = sanitize_email( $params['email'] ?? '' );

		$t_employees = CF_DB::table( 'employees' );
		$t_appts     = CF_DB::table( 'appointments' );
		$t_services  = CF_DB::table( 'services' );
		$t_customers = CF_DB::table( 'customers' );

		if ( empty( $email ) ) {
			// Default to first active employee if admin is previewing the staff portal
			$emp = $wpdb->get_row( "SELECT * FROM {$t_employees} WHERE status = 'active' ORDER BY id ASC LIMIT 1", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$emp = $wpdb->get_row(
				$wpdb->prepare( "SELECT * FROM {$t_employees} WHERE LOWER(email) = LOWER(%s)", $email ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				ARRAY_A
			);
		}

		if ( ! $emp ) {
			return new WP_Error( 'cf_staff_not_found', 'No active staff profile found for that email.', array( 'status' => 404 ) );
		}

		$appointments = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT a.*, s.name AS service_name,
				        CONCAT(c.first_name, ' ', c.last_name) AS customer_name, c.email AS customer_email, c.phone AS customer_phone
				FROM {$t_appts} a
				LEFT JOIN {$t_services} s ON a.service_id = s.id
				LEFT JOIN {$t_customers} c ON a.customer_id = c.id
				WHERE a.employee_id = %d
				ORDER BY a.booking_date ASC, a.start_time ASC
				LIMIT 50",
				(int) $emp['id']
			), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		return rest_ensure_response(
			array(
				'employee'     => $emp,
				'appointments' => $appointments,
			)
		);
	}

	/**
	 * POST /portal/staff/status — Staff marks appointment completed or no_show
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function staff_portal_update_status( WP_REST_Request $request ) {
		global $wpdb;

		$params         = $request->get_json_params();
		$appointment_id = absint( $params['appointment_id'] ?? 0 );
		$status         = sanitize_text_field( $params['status'] ?? 'completed' );

		if ( ! in_array( $status, array( 'confirmed', 'completed', 'no_show', 'cancelled' ), true ) ) {
			return new WP_Error( 'cf_invalid_status', 'Invalid appointment status.', array( 'status' => 400 ) );
		}

		$t_appts = CF_DB::table( 'appointments' );
		$wpdb->update(
			$t_appts,
			array( 'status' => $status ),
			array( 'id' => $appointment_id )
		);

		return rest_ensure_response(
			array(
				'success'        => true,
				'appointment_id' => $appointment_id,
				'status'         => $status,
			)
		);
	}

	/**
	 * POST /payments/simulate-complete — Instant sandbox payment confirmation
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function simulate_payment_complete( WP_REST_Request $request ) {
		$params       = $request->get_json_params();
		$booking_code = sanitize_text_field( $params['booking_code'] ?? '' );
		$gateway      = sanitize_text_field( $params['gateway'] ?? 'stripe' );

		$ok = CF_Payments::mark_booking_paid_on_return( $booking_code, $gateway );
		return rest_ensure_response(
			array(
				'success'      => $ok,
				'booking_code' => $booking_code,
				'gateway'      => $gateway,
			)
		);
	}

	/**
	 * POST /webhooks/stripe — Stripe Webhook receiver with HMAC-SHA256 verification
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function handle_stripe_webhook( WP_REST_Request $request ) {
		$payload    = $request->get_body();
		$sig_header = $request->get_header( 'stripe-signature' );
		$settings   = CF_DB::get_settings();
		$secret     = trim( (string) ( $settings['stripe_webhook_secret'] ?? '' ) );

		if ( ! empty( $secret ) ) {
			if ( ! CF_Payments::verify_stripe_webhook( $payload, $sig_header, $secret ) ) {
				return new WP_Error( 'cf_stripe_sig_invalid', 'Invalid Stripe webhook signature.', array( 'status' => 400 ) );
			}
		}

		$event = json_decode( $payload, true );
		$type  = $event['type'] ?? '';

		if ( in_array( $type, array( 'checkout.session.completed', 'payment_intent.succeeded' ), true ) ) {
			$obj          = $event['data']['object'] ?? array();
			$booking_code = $obj['metadata']['booking_code'] ?? ( $obj['client_reference_id'] ?? '' );
			$tx_id        = $obj['payment_intent'] ?? ( $obj['id'] ?? '' );

			if ( ! empty( $booking_code ) ) {
				CF_Payments::mark_booking_paid_on_return( $booking_code, 'stripe', $tx_id );
			}
		}

		return rest_ensure_response( array( 'received' => true ) );
	}

	/**
	 * POST /ai/concierge — Conversational Booking Assistant & MCP Helper
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function ai_concierge( WP_REST_Request $request ) {
		global $wpdb;

		$params  = $request->get_json_params();
		$message = strtolower( sanitize_text_field( $params['message'] ?? '' ) );

		$t_services = CF_DB::table( 'services' );
		$services   = $wpdb->get_results( "SELECT id, name, duration, price, deposit_type, deposit_amount FROM {$t_services} WHERE status = 'active' ORDER BY sort_order ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$target_date = current_time( 'Y-m-d' );
		if ( false !== strpos( $message, 'tomorrow' ) ) {
			$target_date = gmdate( 'Y-m-d', strtotime( '+1 day' ) );
		} elseif ( preg_match( '/(\d{4}-\d{2}-\d{2})/', $message, $m ) ) {
			$target_date = $m[1];
		} else {
			$target_date = gmdate( 'Y-m-d', strtotime( '+1 day' ) );
		}

		$matched_service = $services[0] ?? null;
		foreach ( $services as $srv ) {
			$words = explode( ' ', strtolower( $srv['name'] ) );
			foreach ( $words as $w ) {
				if ( strlen( $w ) > 4 && false !== strpos( $message, $w ) ) {
					$matched_service = $srv;
					break 2;
				}
			}
		}

		$slots_preview = array();
		if ( $matched_service ) {
			$avail         = CF_Availability::get_available_slots( (int) $matched_service['id'], $target_date );
			$slots_preview = array_slice( $avail['slots'], 0, 5 );
		}

		$slot_labels = array_map(
			function ( $s ) {
				return $s['label'] . ' (' . $s['employee_name'] . ')';
			},
			$slots_preview
		);

		$reply = sprintf(
			'For "%s" on %s, we have %d open slots including: %s. You can also apply code WELCOME20 for 20%% off!',
			$matched_service['name'] ?? 'our services',
			$target_date,
			count( $slots_preview ),
			! empty( $slot_labels ) ? implode( ', ', $slot_labels ) : 'join the priority waitlist'
		);

		return rest_ensure_response(
			array(
				'reply'             => $reply,
				'suggested_service' => $matched_service,
				'date'              => $target_date,
				'top_slots'         => $slots_preview,
			)
		);
	}

	// =========================================================================
	// ADMIN COMMAND CENTER ENDPOINTS
	// =========================================================================

	/**
	 * GET /admin/dashboard — Executive KPIs, revenue, occupancy & recent bookings
	 */
	public static function admin_get_dashboard() {
		global $wpdb;

		$t_appts     = CF_DB::table( 'appointments' );
		$t_services  = CF_DB::table( 'services' );
		$t_employees = CF_DB::table( 'employees' );
		$t_customers = CF_DB::table( 'customers' );
		$t_events    = CF_DB::table( 'events' );
		$t_waitlist  = CF_DB::table( 'waitlist' );

		$total_revenue = (float) $wpdb->get_var( "SELECT COALESCE(SUM(total_amount), 0) FROM {$t_appts} WHERE status IN ('confirmed', 'completed')" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$collected_rev = (float) $wpdb->get_var( "SELECT COALESCE(SUM(paid_amount), 0) FROM {$t_appts} WHERE status IN ('confirmed', 'completed')" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_appts   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_appts}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$confirmed_cnt = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_appts} WHERE status IN ('confirmed', 'completed')" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$noshow_cnt    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_appts} WHERE status = 'no_show'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$customers_cnt = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_customers}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$waitlist_cnt  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_waitlist} WHERE status = 'waiting'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$recent = $wpdb->get_results(
			"SELECT a.*, s.name AS service_name, s.color AS service_color,
			        CONCAT(e.first_name, ' ', e.last_name) AS employee_name,
			        CONCAT(c.first_name, ' ', c.last_name) AS customer_name, c.email AS customer_email, c.phone AS customer_phone
			FROM {$t_appts} a
			LEFT JOIN {$t_services} s ON a.service_id = s.id
			LEFT JOIN {$t_employees} e ON a.employee_id = e.id
			LEFT JOIN {$t_customers} c ON a.customer_id = c.id
			ORDER BY a.booking_date DESC, a.start_time ASC
			LIMIT 15", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		$top_services = $wpdb->get_results(
			"SELECT s.id, s.name, s.price, s.color, COUNT(a.id) AS bookings_count, COALESCE(SUM(a.total_amount), 0) AS revenue
			FROM {$t_services} s
			LEFT JOIN {$t_appts} a ON s.id = a.service_id AND a.status IN ('confirmed', 'completed')
			GROUP BY s.id
			ORDER BY bookings_count DESC, s.id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		$events = $wpdb->get_results( "SELECT * FROM {$t_events} ORDER BY event_date ASC LIMIT 5", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return rest_ensure_response(
			array(
				'kpis'         => array(
					'total_revenue'     => round( $total_revenue, 2 ),
					'collected_revenue' => round( $collected_rev, 2 ),
					'total_bookings'    => $total_appts,
					'confirmed_count'   => $confirmed_cnt,
					'no_show_count'     => $noshow_cnt,
					'total_customers'   => $customers_cnt,
					'active_waitlist'   => $waitlist_cnt,
				),
				'recent'       => $recent,
				'top_services' => $top_services,
				'events'       => $events,
			)
		);
	}

	/**
	 * GET /admin/appointments — List & filter appointments
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_get_appointments( WP_REST_Request $request ) {
		global $wpdb;

		$t_appts     = CF_DB::table( 'appointments' );
		$t_services  = CF_DB::table( 'services' );
		$t_employees = CF_DB::table( 'employees' );
		$t_customers = CF_DB::table( 'customers' );

		$status      = sanitize_text_field( (string) $request->get_param( 'status' ) );
		$employee_id = absint( $request->get_param( 'employee_id' ) );
		$search      = sanitize_text_field( (string) $request->get_param( 'search' ) );

		$where = array( '1=1' );
		$args  = array();

		if ( ! empty( $status ) && 'all' !== $status ) {
			$where[] = 'a.status = %s';
			$args[]  = $status;
		}
		if ( $employee_id > 0 ) {
			$where[] = 'a.employee_id = %d';
			$args[]  = $employee_id;
		}
		if ( ! empty( $search ) ) {
			$where[] = '(a.booking_code LIKE %s OR c.first_name LIKE %s OR c.last_name LIKE %s OR c.email LIKE %s)';
			$like    = '%' . $wpdb->esc_like( $search ) . '%';
			$args[]  = $like;
			$args[]  = $like;
			$args[]  = $like;
			$args[]  = $like;
		}

		$where_sql = implode( ' AND ', $where );
		$query     = "SELECT a.*, s.name AS service_name, s.color AS service_color,
		                     CONCAT(e.first_name, ' ', e.last_name) AS employee_name,
		                     CONCAT(c.first_name, ' ', c.last_name) AS customer_name, c.email AS customer_email, c.phone AS customer_phone
		              FROM {$t_appts} a
		              LEFT JOIN {$t_services} s ON a.service_id = s.id
		              LEFT JOIN {$t_employees} e ON a.employee_id = e.id
		              LEFT JOIN {$t_customers} c ON a.customer_id = c.id
		              WHERE {$where_sql}
		              ORDER BY a.booking_date DESC, a.start_time ASC
		              LIMIT 200";

		if ( ! empty( $args ) ) {
			$rows = $wpdb->get_results( $wpdb->prepare( $query, $args ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		} else {
			$rows = $wpdb->get_results( $query, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		return rest_ensure_response( array( 'appointments' => $rows ) );
	}

	/**
	 * POST /admin/appointments — Create walk-in or admin appointment
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_save_appointment( WP_REST_Request $request ) {
		return self::create_booking( $request );
	}

	/**
	 * POST /admin/appointments/status — Update appointment & payment status
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_update_appointment_status( WP_REST_Request $request ) {
		global $wpdb;

		$params         = $request->get_json_params();
		$id             = absint( $params['id'] ?? 0 );
		$status         = sanitize_text_field( $params['status'] ?? '' );
		$payment_status = sanitize_text_field( $params['payment_status'] ?? '' );

		$t_appts = CF_DB::table( 'appointments' );
		$appt    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_appts} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( ! $appt ) {
			return new WP_Error( 'cf_not_found', 'Appointment not found.', array( 'status' => 404 ) );
		}

		$updates = array();
		if ( ! empty( $status ) ) {
			$updates['status'] = $status;
		}
		if ( ! empty( $payment_status ) ) {
			$updates['payment_status'] = $payment_status;
			if ( 'paid' === $payment_status ) {
				$updates['paid_amount'] = (float) $appt['total_amount'];
			}
		}

		if ( ! empty( $updates ) ) {
			$wpdb->update( $t_appts, $updates, array( 'id' => $id ) );
		}

		if ( 'cancelled' === $status ) {
			CF_Notifications::notify_waitlist( (int) $appt['service_id'], $appt['booking_date'], $appt['start_time'] );
		}

		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * GET /admin/services — Get all categories, services, and extras
	 */
	public static function admin_get_services() {
		global $wpdb;

		$t_categories = CF_DB::table( 'categories' );
		$t_services   = CF_DB::table( 'services' );
		$t_extras     = CF_DB::table( 'service_extras' );

		$categories = $wpdb->get_results( "SELECT * FROM {$t_categories} ORDER BY sort_order ASC, id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$services   = $wpdb->get_results( "SELECT * FROM {$t_services} ORDER BY sort_order ASC, id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$extras     = $wpdb->get_results( "SELECT * FROM {$t_extras} ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return rest_ensure_response(
			array(
				'categories' => $categories,
				'services'   => $services,
				'extras'     => $extras,
			)
		);
	}

	/**
	 * POST /admin/services — Create or update a service
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_save_service( WP_REST_Request $request ) {
		global $wpdb;

		$params     = $request->get_json_params();
		$id         = absint( $params['id'] ?? 0 );
		$t_services = CF_DB::table( 'services' );

		$data = array(
			'category_id'     => absint( $params['category_id'] ?? 1 ),
			'name'            => sanitize_text_field( $params['name'] ?? 'New Service' ),
			'description'     => sanitize_textarea_field( $params['description'] ?? '' ),
			'duration'        => max( 15, absint( $params['duration'] ?? 60 ) ),
			'slot_step'       => max( 15, absint( $params['slot_step'] ?? 30 ) ),
			'buffer_before'   => max( 0, absint( $params['buffer_before'] ?? 0 ) ),
			'buffer_after'    => max( 0, absint( $params['buffer_after'] ?? 0 ) ),
			'price'           => max( 0, (float) ( $params['price'] ?? 0 ) ),
			'deposit_type'    => sanitize_text_field( $params['deposit_type'] ?? 'none' ),
			'deposit_amount'  => max( 0, (float) ( $params['deposit_amount'] ?? 0 ) ),
			'min_capacity'    => max( 1, absint( $params['min_capacity'] ?? 1 ) ),
			'max_capacity'    => max( 1, absint( $params['max_capacity'] ?? 1 ) ),
			'allow_recurring' => ! empty( $params['allow_recurring'] ) ? 1 : 0,
			'color'           => sanitize_hex_color( $params['color'] ?? '#2563eb' ) ? sanitize_hex_color( $params['color'] ?? '#2563eb' ) : '#2563eb',
			'status'          => sanitize_text_field( $params['status'] ?? 'active' ),
		);

		if ( $id > 0 ) {
			$wpdb->update( $t_services, $data, array( 'id' => $id ) );
		} else {
			$wpdb->insert( $t_services, $data );
			$id = (int) $wpdb->insert_id;

			// Map all active employees to the new service automatically
			$t_employees = CF_DB::table( 'employees' );
			$t_emp_srv   = CF_DB::table( 'employee_services' );
			$emps        = $wpdb->get_results( "SELECT id FROM {$t_employees} WHERE status = 'active'", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			foreach ( $emps as $e ) {
				$wpdb->replace(
					$t_emp_srv,
					array(
						'employee_id' => (int) $e['id'],
						'service_id'  => $id,
					)
				);
			}
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'id'      => $id,
			)
		);
	}

	/**
	 * DELETE /admin/services — Delete a service
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_delete_service( WP_REST_Request $request ) {
		global $wpdb;
		$id = absint( $request->get_param( 'id' ) );
		$wpdb->delete( CF_DB::table( 'services' ), array( 'id' => $id ) );
		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * POST /admin/categories — Save service category
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_save_category( WP_REST_Request $request ) {
		global $wpdb;
		$params = $request->get_json_params();
		$name   = sanitize_text_field( $params['name'] ?? '' );
		$color  = sanitize_text_field( $params['color'] ?? '#2563eb' );

		$wpdb->insert(
			CF_DB::table( 'categories' ),
			array(
				'name'   => $name,
				'slug'   => sanitize_title( $name ),
				'color'  => $color,
				'status' => 'active',
			)
		);

		return rest_ensure_response(
			array(
				'success' => true,
				'id'      => (int) $wpdb->insert_id,
			)
		);
	}

	/**
	 * POST /admin/extras — Save service extra / add-on
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_save_extra( WP_REST_Request $request ) {
		global $wpdb;
		$params = $request->get_json_params();

		$wpdb->insert(
			CF_DB::table( 'service_extras' ),
			array(
				'service_id'   => absint( $params['service_id'] ?? 1 ),
				'name'         => sanitize_text_field( $params['name'] ?? '' ),
				'description'  => sanitize_textarea_field( $params['description'] ?? '' ),
				'price'        => max( 0, (float) ( $params['price'] ?? 0 ) ),
				'duration'     => max( 0, absint( $params['duration'] ?? 0 ) ),
				'max_quantity' => max( 1, absint( $params['max_quantity'] ?? 1 ) ),
				'status'       => 'active',
			)
		);

		return rest_ensure_response(
			array(
				'success' => true,
				'id'      => (int) $wpdb->insert_id,
			)
		);
	}

	/**
	 * DELETE /admin/extras — Delete service extra
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_delete_extra( WP_REST_Request $request ) {
		global $wpdb;
		$id = absint( $request->get_param( 'id' ) );
		$wpdb->delete( CF_DB::table( 'service_extras' ), array( 'id' => $id ) );
		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * GET /admin/employees — List employees with schedules
	 */
	public static function admin_get_employees() {
		global $wpdb;
		$t_employees = CF_DB::table( 'employees' );
		$t_schedules = CF_DB::table( 'employee_schedules' );

		$employees = $wpdb->get_results( "SELECT * FROM {$t_employees} ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $employees as &$emp ) {
			$emp['schedules'] = $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM {$t_schedules} WHERE employee_id = %d ORDER BY day_of_week ASC", (int) $emp['id'] ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				ARRAY_A
			);
		}

		return rest_ensure_response( array( 'employees' => $employees ) );
	}

	/**
	 * POST /admin/employees — Save employee & weekly schedule
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_save_employee( WP_REST_Request $request ) {
		global $wpdb;

		$params      = $request->get_json_params();
		$id          = absint( $params['id'] ?? 0 );
		$t_employees = CF_DB::table( 'employees' );
		$t_schedules = CF_DB::table( 'employee_schedules' );

		$data = array(
			'first_name'  => sanitize_text_field( $params['first_name'] ?? '' ),
			'last_name'   => sanitize_text_field( $params['last_name'] ?? '' ),
			'email'       => sanitize_email( $params['email'] ?? '' ),
			'phone'       => sanitize_text_field( $params['phone'] ?? '' ),
			'title'       => sanitize_text_field( $params['title'] ?? '' ),
			'bio'         => sanitize_textarea_field( $params['bio'] ?? '' ),
			'badge_color' => sanitize_text_field( $params['badge_color'] ?? '#2563eb' ),
			'status'      => sanitize_text_field( $params['status'] ?? 'active' ),
		);

		if ( $id > 0 ) {
			$wpdb->update( $t_employees, $data, array( 'id' => $id ) );
		} else {
			$data['portal_token'] = bin2hex( random_bytes( 16 ) );
			$wpdb->insert( $t_employees, $data );
			$id = (int) $wpdb->insert_id;

			// Seed default Mon-Sat 09:00-18:00 shift schedule
			for ( $day = 1; $day <= 7; $day++ ) {
				$wpdb->insert(
					$t_schedules,
					array(
						'employee_id' => $id,
						'day_of_week' => $day,
						'start_time'  => sanitize_text_field( $params['shift_start'] ?? '09:00:00' ),
						'end_time'    => sanitize_text_field( $params['shift_end'] ?? '18:00:00' ),
						'break_start' => '13:00:00',
						'break_end'   => '14:00:00',
						'is_working'  => ( $day <= 6 ) ? 1 : 0,
					)
				);
			}

			// Assign to all services
			$t_services = CF_DB::table( 'services' );
			$t_emp_srv  = CF_DB::table( 'employee_services' );
			$srvs       = $wpdb->get_results( "SELECT id FROM {$t_services}", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			foreach ( $srvs as $s ) {
				$wpdb->replace(
					$t_emp_srv,
					array(
						'employee_id' => $id,
						'service_id'  => (int) $s['id'],
					)
				);
			}
		}

		if ( ! empty( $params['shift_start'] ) && ! empty( $params['shift_end'] ) ) {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$t_schedules} SET start_time = %s, end_time = %s WHERE employee_id = %d AND is_working = 1",
					sanitize_text_field( $params['shift_start'] ),
					sanitize_text_field( $params['shift_end'] ),
					$id
				) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			);
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'id'      => $id,
			)
		);
	}

	/**
	 * DELETE /admin/employees — Delete employee
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_delete_employee( WP_REST_Request $request ) {
		global $wpdb;
		$id = absint( $request->get_param( 'id' ) );
		$wpdb->delete( CF_DB::table( 'employees' ), array( 'id' => $id ) );
		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * POST /admin/events — Save event / workshop
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_save_event( WP_REST_Request $request ) {
		global $wpdb;
		$params   = $request->get_json_params();
		$id       = absint( $params['id'] ?? 0 );
		$t_events = CF_DB::table( 'events' );

		$data = array(
			'title'        => sanitize_text_field( $params['title'] ?? '' ),
			'description'  => sanitize_textarea_field( $params['description'] ?? '' ),
			'event_date'   => sanitize_text_field( $params['event_date'] ?? current_time( 'Y-m-d' ) ),
			'start_time'   => sanitize_text_field( $params['start_time'] ?? '10:00:00' ),
			'end_time'     => sanitize_text_field( $params['end_time'] ?? '12:00:00' ),
			'price'        => max( 0, (float) ( $params['price'] ?? 0 ) ),
			'max_capacity' => max( 1, absint( $params['max_capacity'] ?? 25 ) ),
			'color'        => sanitize_text_field( $params['color'] ?? '#2563eb' ),
			'status'       => sanitize_text_field( $params['status'] ?? 'open' ),
		);

		if ( $id > 0 ) {
			$wpdb->update( $t_events, $data, array( 'id' => $id ) );
		} else {
			$wpdb->insert( $t_events, $data );
			$id = (int) $wpdb->insert_id;
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'id'      => $id,
			)
		);
	}

	/**
	 * DELETE /admin/events — Delete event
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_delete_event( WP_REST_Request $request ) {
		global $wpdb;
		$id = absint( $request->get_param( 'id' ) );
		$wpdb->delete( CF_DB::table( 'events' ), array( 'id' => $id ) );
		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * GET /admin/customers — Customer CRM directory
	 */
	public static function admin_get_customers() {
		global $wpdb;
		$t_customers = CF_DB::table( 'customers' );
		$customers   = $wpdb->get_results( "SELECT * FROM {$t_customers} ORDER BY total_spent DESC, id DESC LIMIT 200", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return rest_ensure_response( array( 'customers' => $customers ) );
	}

	/**
	 * GET /admin/coupons — List discount coupons
	 */
	public static function admin_get_coupons() {
		global $wpdb;
		$t_coupons = CF_DB::table( 'coupons' );
		$coupons   = $wpdb->get_results( "SELECT * FROM {$t_coupons} ORDER BY id DESC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return rest_ensure_response( array( 'coupons' => $coupons ) );
	}

	/**
	 * POST /admin/coupons — Create coupon code
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_save_coupon( WP_REST_Request $request ) {
		global $wpdb;
		$params = $request->get_json_params();

		$wpdb->replace(
			CF_DB::table( 'coupons' ),
			array(
				'code'             => strtoupper( sanitize_text_field( $params['code'] ?? 'PROMO10' ) ),
				'discount_type'    => in_array( $params['discount_type'] ?? 'percentage', array( 'percentage', 'fixed' ), true ) ? $params['discount_type'] : 'percentage',
				'discount_value'   => max( 1, (float) ( $params['discount_value'] ?? 10 ) ),
				'max_uses'         => max( 1, absint( $params['max_uses'] ?? 100 ) ),
				'min_order_amount' => max( 0, (float) ( $params['min_order_amount'] ?? 0 ) ),
				'expires_at'       => ! empty( $params['expires_at'] ) ? sanitize_text_field( $params['expires_at'] ) : gmdate( 'Y-m-d', strtotime( '+365 days' ) ),
				'status'           => 'active',
			)
		);

		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * DELETE /admin/coupons — Delete coupon
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_delete_coupon( WP_REST_Request $request ) {
		global $wpdb;
		$id = absint( $request->get_param( 'id' ) );
		$wpdb->delete( CF_DB::table( 'coupons' ), array( 'id' => $id ) );
		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * GET /admin/payments — Financial ledger & waitlist entries
	 */
	public static function admin_get_payments_and_waitlist() {
		global $wpdb;

		$t_payments  = CF_DB::table( 'payments' );
		$t_appts     = CF_DB::table( 'appointments' );
		$t_customers = CF_DB::table( 'customers' );
		$t_waitlist  = CF_DB::table( 'waitlist' );
		$t_services  = CF_DB::table( 'services' );

		$payments = $wpdb->get_results(
			"SELECT p.*, a.booking_code, CONCAT(c.first_name, ' ', c.last_name) AS customer_name, c.email AS customer_email
			FROM {$t_payments} p
			LEFT JOIN {$t_appts} a ON p.appointment_id = a.id
			LEFT JOIN {$t_customers} c ON p.customer_id = c.id
			ORDER BY p.id DESC
			LIMIT 100", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		$waitlist = $wpdb->get_results(
			"SELECT w.*, s.name AS service_name
			FROM {$t_waitlist} w
			LEFT JOIN {$t_services} s ON w.service_id = s.id
			ORDER BY w.id DESC
			LIMIT 100", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		return rest_ensure_response(
			array(
				'payments' => $payments,
				'waitlist' => $waitlist,
			)
		);
	}

	/**
	 * GET /admin/settings — Fetch plugin configuration
	 */
	public static function admin_get_settings() {
		return rest_ensure_response( array( 'settings' => CF_DB::get_settings() ) );
	}

	/**
	 * POST /admin/settings — Save plugin configuration (Stripe, PayPal, Brand, Webhooks)
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_save_settings( WP_REST_Request $request ) {
		$params   = $request->get_json_params();
		$current  = CF_DB::get_settings();
		$sanitized = array();

		foreach ( $current as $key => $default_val ) {
			if ( isset( $params[ $key ] ) ) {
				if ( is_int( $default_val ) ) {
					$sanitized[ $key ] = absint( $params[ $key ] );
				} else {
					$sanitized[ $key ] = sanitize_text_field( (string) $params[ $key ] );
				}
			} else {
				$sanitized[ $key ] = $default_val;
			}
		}

		update_option( 'chronoforge_settings', $sanitized );

		return rest_ensure_response(
			array(
				'success'  => true,
				'settings' => $sanitized,
			)
		);
	}
}
