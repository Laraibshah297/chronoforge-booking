<?php
/**
 * ChronoForge WordPress REST API Controller (/wp-json/chronoforge/v1)
 *
 * Public booking, slot engine, payment checkout/return, webhooks, customer & staff portals,
 * and authenticated admin Command Center endpoints.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_REST {

	const NAMESPACE = 'chronoforge/v1';

	/**
	 * Helper to register a route.
	 *
	 * @param string       $route    Route.
	 * @param string|array $methods  Methods.
	 * @param callable     $callback Callback.
	 * @param bool|string  $admin    true = admin only; a string = public, rate-limited under that bucket.
	 */
	private static function route( $route, $methods, $callback, $admin = false ) {
		if ( true === $admin ) {
			$permission = array( __CLASS__, 'check_admin_auth' );
		} elseif ( is_string( $admin ) && '' !== $admin ) {
			$permission = CF_Security::permission( $admin ); // Public, rate-limited bucket.
		} else {
			$permission = '__return_true';
		}
		register_rest_route(
			self::NAMESPACE,
			$route,
			array(
				'methods'             => $methods,
				'callback'            => array( __CLASS__, $callback ),
				'permission_callback' => $permission,
			)
		);
	}

	/**
	 * Register all REST API endpoints
	 */
	public static function register_routes() {
		// Public booking flow.
		self::route( '/catalog', 'GET', 'get_catalog' );
		self::route( '/slots', 'GET', 'get_slots' );
		self::route( '/availability/month', 'GET', 'get_month_availability' );
		self::route( '/coupons/validate', 'POST', 'validate_coupon', 'coupon' );
		self::route( '/bookings', 'POST', 'create_booking', 'booking' );
		self::route( '/bookings/status', 'POST', 'booking_status' );
		self::route( '/payments/retry', 'POST', 'retry_payment' );
		self::route( '/events', 'GET', 'get_public_events' );
		self::route( '/events/book', 'POST', 'book_event', 'event' );
		self::route( '/waitlist', 'POST', 'join_waitlist', 'waitlist' );

		// Portals (authorised inside the callbacks by token / login).
		self::route( '/portal/customer', 'POST', 'customer_portal_lookup', 'lookup' );
		self::route( '/portal/customer/action', 'POST', 'customer_portal_action' );
		self::route( '/portal/staff', 'POST', 'staff_portal_lookup', 'lookup' );
		self::route( '/portal/staff/status', 'POST', 'staff_portal_update_status' );

		// Gateway webhooks (authenticated by signature).
		self::route( '/webhooks/stripe', 'POST', 'handle_stripe_webhook' );
		self::route( '/webhooks/paypal', 'POST', 'handle_paypal_webhook' );

		self::route( '/ai/concierge', 'POST', 'ai_concierge' );

		// Admin Command Center.
		self::route( '/admin/dashboard', 'GET', 'admin_get_dashboard', true );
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
		self::route( '/admin/appointments/status', 'POST', 'admin_update_appointment_status', true );
		self::crud_route( '/admin/services', 'admin_get_services', 'admin_save_service', 'admin_delete_service' );
		self::route( '/admin/categories', 'POST', 'admin_save_category', true );
		self::crud_route( '/admin/extras', null, 'admin_save_extra', 'admin_delete_extra' );
		self::crud_route( '/admin/employees', 'admin_get_employees', 'admin_save_employee', 'admin_delete_employee' );
		self::crud_route( '/admin/days-off', null, 'admin_save_day_off', 'admin_delete_day_off' );
		self::crud_route( '/admin/events', 'admin_get_events', 'admin_save_event', 'admin_delete_event' );
		self::route( '/admin/customers', 'GET', 'admin_get_customers', true );
		self::crud_route( '/admin/coupons', 'admin_get_coupons', 'admin_save_coupon', 'admin_delete_coupon' );
		self::route( '/admin/payments', 'GET', 'admin_get_payments_and_waitlist', true );
		self::route( '/admin/payments/refund', 'POST', 'admin_refund_payment', true );
		self::route( '/admin/payments/test', 'POST', 'admin_test_gateway', true );
		self::route( '/admin/demo', 'POST', 'admin_import_demo', true );
		register_rest_route(
			self::NAMESPACE,
			'/admin/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'admin_get_settings' ),
					'permission_callback' => array( __CLASS__, 'check_settings_auth' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'admin_save_settings' ),
					'permission_callback' => array( __CLASS__, 'check_settings_auth' ),
				),
			)
		);
	}

	/**
	 * Register GET/POST/DELETE admin routes on one path.
	 *
	 * @param string      $route  Route.
	 * @param string|null $get    GET callback.
	 * @param string|null $post   POST callback.
	 * @param string|null $delete DELETE callback.
	 */
	private static function crud_route( $route, $get, $post, $delete ) {
		$handlers = array();
		foreach ( array( 'GET' => $get, 'POST' => $post, 'DELETE' => $delete ) as $method => $cb ) {
			if ( $cb ) {
				$handlers[] = array(
					'methods'             => $method,
					'callback'            => array( __CLASS__, $cb ),
					'permission_callback' => array( __CLASS__, 'check_admin_auth' ),
				);
			}
		}
		register_rest_route( self::NAMESPACE, $route, $handlers );
	}

	/**
	 * Capability required for the Command Center (settings include payment secrets).
	 *
	 * @return string
	 */
	public static function admin_capability() {
		return CF_Roles::manage_capability();
	}

	/**
	 * Verify administrator permission
	 *
	 * @return bool
	 */
	public static function check_admin_auth() {
		return CF_Roles::can_manage();
	}

	/**
	 * Verify permission to read/change settings (payment credentials live there).
	 *
	 * @return bool
	 */
	public static function check_settings_auth() {
		return CF_Roles::can_edit_settings();
	}

	/**
	 * JSON params with a fallback to body params.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	private static function params( WP_REST_Request $request ) {
		$p = $request->get_json_params();
		if ( ! is_array( $p ) ) {
			$p = $request->get_body_params();
		}
		return is_array( $p ) ? $p : array();
	}

	/**
	 * Validate a YYYY-MM-DD date.
	 *
	 * @param string $date Date.
	 * @return bool
	 */
	private static function is_date( $date ) {
		return (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $date ) && checkdate( (int) substr( $date, 5, 2 ), (int) substr( $date, 8, 2 ), (int) substr( $date, 0, 4 ) );
	}

	/**
	 * Normalise HH:MM or HH:MM:SS to HH:MM:SS, or '' if invalid.
	 *
	 * @param string $time Time.
	 * @return string
	 */
	private static function norm_time( $time ) {
		if ( preg_match( '/^([01]\d|2[0-3]):([0-5]\d)(:([0-5]\d))?$/', trim( (string) $time ), $m ) ) {
			return $m[1] . ':' . $m[2] . ':' . ( isset( $m[4] ) ? $m[4] : '00' );
		}
		return '';
	}

	// =========================================================================
	// PUBLIC CATALOG & BOOKING
	// =========================================================================

	/**
	 * GET /catalog — Returns categories, services, extras, employees, locations, events, and public settings
	 */
	public static function get_catalog() {
		global $wpdb;

		$t_categories = CF_DB::table( 'categories' );
		$t_services   = CF_DB::table( 'services' );
		$t_extras     = CF_DB::table( 'service_extras' );
		$t_employees  = CF_DB::table( 'employees' );
		$t_emp_srv    = CF_DB::table( 'employee_services' );
		$t_locations  = CF_DB::table( 'locations' );
		$t_events     = CF_DB::table( 'events' );

		$categories = $wpdb->get_results( "SELECT * FROM {$t_categories} WHERE status = 'active' ORDER BY sort_order ASC, id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$services   = $wpdb->get_results( "SELECT * FROM {$t_services} WHERE status = 'active' ORDER BY sort_order ASC, id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$extras     = $wpdb->get_results( "SELECT * FROM {$t_extras} WHERE status = 'active' ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$employees  = $wpdb->get_results( "SELECT id, location_id, first_name, last_name, title, bio, avatar_url, badge_color FROM {$t_employees} WHERE status = 'active' ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$mappings   = $wpdb->get_results( "SELECT employee_id, service_id FROM {$t_emp_srv}", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$locations  = $wpdb->get_results( "SELECT id, name, address, phone, timezone, is_virtual FROM {$t_locations} WHERE status = 'active' ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$events     = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t_events} WHERE status IN ('open', 'sold_out') AND event_date >= %s ORDER BY event_date ASC, start_time ASC", current_time( 'Y-m-d' ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$extras_by_srv = array();
		foreach ( $extras as $ext ) {
			$extras_by_srv[ (int) $ext['service_id'] ][] = $ext;
		}
		$emps_by_srv = array();
		foreach ( $mappings as $m ) {
			$emps_by_srv[ (int) $m['service_id'] ][] = (int) $m['employee_id'];
		}

		foreach ( $services as &$srv ) {
			$sid                  = (int) $srv['id'];
			$srv['extras']        = $extras_by_srv[ $sid ] ?? array();
			$srv['employee_ids']  = $emps_by_srv[ $sid ] ?? array();
			$srv['custom_fields'] = ! empty( $srv['custom_fields_json'] ) ? json_decode( $srv['custom_fields_json'], true ) : array();
			unset( $srv['custom_fields_json'] );
		}
		unset( $srv );

		return rest_ensure_response(
			array(
				'categories' => $categories,
				'services'   => $services,
				'employees'  => $employees,
				'locations'  => $locations,
				'events'     => $events,
				'settings'   => self::public_settings(),
			)
		);
	}

	/**
	 * Settings safe to expose to the public front end.
	 *
	 * @return array
	 */
	public static function public_settings() {
		$s        = CF_DB::get_settings();
		$gateways = CF_Payments::available_gateways();
		return array(
			'business_name'   => $s['business_name'],
			'currency'        => $s['currency'],
			'currency_symbol' => $s['currency_symbol'],
			'timezone'        => wp_timezone_string(),
			'gateways'        => $gateways,
			'gateway_details' => CF_Gateways::public_list(),
			'min_lead_minutes' => absint( $s['min_lead_minutes'] ),
			'max_advance_days' => max( 1, absint( $s['max_advance_days'] ) ),
			'days_off'        => CF_Availability::company_days_off_list(),
			'onsite_enabled'  => in_array( 'onsite', $gateways, true ),
			'stripe_enabled'  => in_array( 'stripe', $gateways, true ),
			'paypal_enabled'  => in_array( 'paypal', $gateways, true ),
			'hold_minutes'    => CF_Payments::hold_minutes(),
			'notice_hours'    => absint( $s['min_Cancel_notice_hours'] ),
			'accent_color'    => $s['accent_color'],
		);
	}

	/**
	 * GET /slots — Real-time slot matrix calculation
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function get_slots( WP_REST_Request $request ) {
		$extras_raw = $request->get_param( 'extras' );
		$extras     = array();
		if ( is_string( $extras_raw ) && '' !== $extras_raw ) {
			$decoded = json_decode( $extras_raw, true );
			$extras  = is_array( $decoded ) ? $decoded : explode( ',', $extras_raw );
		} elseif ( is_array( $extras_raw ) ) {
			$extras = $extras_raw;
		}

		// When rescheduling, the customer's own booking must not block the slots around it.
		$exclude = 0;
		$token   = (string) $request->get_param( 'manage_token' );
		if ( '' !== $token ) {
			$own = CF_Bookings::get_by_token( $token );
			if ( $own ) {
				$exclude = (int) $own['id'];
			}
		}

		return rest_ensure_response(
			CF_Availability::get_available_slots(
				absint( $request->get_param( 'service_id' ) ),
				sanitize_text_field( (string) $request->get_param( 'date' ) ),
				absint( $request->get_param( 'employee_id' ) ),
				$extras,
				max( 1, absint( $request->get_param( 'persons' ) ) ),
				$exclude
			)
		);
	}

	/**
	 * GET /availability/month — Days of a month that still have open slots.
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function get_month_availability( WP_REST_Request $request ) {
		$extras_raw = $request->get_param( 'extras' );
		$extras     = array();
		if ( is_string( $extras_raw ) && '' !== $extras_raw ) {
			$decoded = json_decode( $extras_raw, true );
			$extras  = is_array( $decoded ) ? $decoded : array();
		}
		return rest_ensure_response(
			CF_Availability::get_month_availability(
				absint( $request->get_param( 'service_id' ) ),
				sanitize_text_field( (string) $request->get_param( 'month' ) ),
				absint( $request->get_param( 'employee_id' ) ),
				$extras,
				max( 1, absint( $request->get_param( 'persons' ) ) )
			)
		);
	}

	/**
	 * POST /coupons/validate — Validate promo code
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function validate_coupon( WP_REST_Request $request ) {
		$params = self::params( $request );
		return rest_ensure_response( CF_Payments::validate_coupon( (string) ( $params['code'] ?? '' ), (float) ( $params['subtotal'] ?? 0 ) ) );
	}

	/**
	 * POST /bookings — Create appointment and start checkout when paying online
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function create_booking( WP_REST_Request $request ) {
		$res = CF_Bookings::create( self::params( $request ), array( 'context' => 'public' ) );
		return is_wp_error( $res ) ? $res : rest_ensure_response( $res );
	}

	/**
	 * POST /bookings/status — Current state of a booking or event ticket (requires its manage token)
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function booking_status( WP_REST_Request $request ) {
		CF_Payments::expire_stale_holds();
		$params = self::params( $request );
		$token  = (string) ( $params['manage_token'] ?? '' );

		$appt = CF_Bookings::get_by_token( $token );
		if ( $appt ) {
			return rest_ensure_response( array_merge( array( 'type' => 'appointment' ), CF_Bookings::summary( $appt ) ) );
		}
		$ticket = CF_Events::get_by_token( $token );
		if ( $ticket ) {
			return rest_ensure_response( array_merge( array( 'type' => 'event' ), CF_Events::summary( $ticket ) ) );
		}
		return new WP_Error( 'cf_not_found', __( 'Booking not found.', 'chronoforge-booking' ), array( 'status' => 404 ) );
	}

	/**
	 * POST /payments/retry — Open a fresh checkout for a booking still on hold
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function retry_payment( WP_REST_Request $request ) {
		global $wpdb;
		CF_Payments::expire_stale_holds();

		$params  = self::params( $request );
		$token   = (string) ( $params['manage_token'] ?? '' );
		$gateway = sanitize_key( (string) ( $params['gateway'] ?? '' ) );

		$appt   = CF_Bookings::get_by_token( $token );
		$ticket = $appt ? null : CF_Events::get_by_token( $token );
		$row    = $appt ? $appt : $ticket;
		if ( ! $row ) {
			return new WP_Error( 'cf_not_found', __( 'Booking not found.', 'chronoforge-booking' ), array( 'status' => 404 ) );
		}
		if ( 'pending' !== $row['status'] ) {
			return new WP_Error( 'cf_not_pending', __( 'This booking is no longer awaiting payment.', 'chronoforge-booking' ), array( 'status' => 409 ) );
		}

		$reference = $appt ? $appt['booking_code'] : $ticket['ticket_code'];
		$payment   = CF_Payments::get_payment_by_reference( $reference );
		if ( ! $payment || 'pending' !== $payment['status'] ) {
			return new WP_Error( 'cf_not_pending', __( 'This booking is no longer awaiting payment.', 'chronoforge-booking' ), array( 'status' => 409 ) );
		}

		if ( $gateway && $gateway !== $payment['gateway'] ) {
			if ( ! CF_Gateways::is_online( $gateway ) || ! CF_Gateways::is_ready( $gateway ) ) {
				return new WP_Error( 'cf_gateway_unavailable', __( 'The selected payment method is not available.', 'chronoforge-booking' ), array( 'status' => 400 ) );
			}
			CF_Payments::update_payment( (int) $payment['id'], array( 'gateway' => $gateway, 'gateway_order_id' => '' ) );
			$table = $appt ? CF_DB::table( 'appointments' ) : CF_DB::table( 'event_bookings' );
			$wpdb->update( $table, array( 'payment_method' => $gateway ), array( 'id' => (int) $row['id'] ) );
		}

		$session = CF_Payments::start_checkout( (int) $payment['id'], esc_url_raw( (string) ( $params['return_url'] ?? '' ) ) );
		if ( is_wp_error( $session ) ) {
			return $session;
		}
		return rest_ensure_response(
			array(
				'success'         => true,
				'payment_session' => $session,
			)
		);
	}

	/**
	 * GET /events — Upcoming public events & workshops
	 */
	public static function get_public_events() {
		global $wpdb;
		CF_Payments::expire_stale_holds();
		$t_events    = CF_DB::table( 'events' );
		$t_employees = CF_DB::table( 'employees' );
		$t_locations = CF_DB::table( 'locations' );

		$events = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ev.*, CONCAT(e.first_name, ' ', e.last_name) AS organizer_name, l.name AS location_name
				FROM {$t_events} ev
				LEFT JOIN {$t_employees} e ON ev.organizer_id = e.id
				LEFT JOIN {$t_locations} l ON ev.location_id = l.id
				WHERE ev.status IN ('open', 'sold_out') AND ev.event_date >= %s
				ORDER BY ev.event_date ASC, ev.start_time ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				current_time( 'Y-m-d' )
			),
			ARRAY_A
		);

		return rest_ensure_response(
			array(
				'events'   => $events,
				'settings' => self::public_settings(),
			)
		);
	}

	/**
	 * POST /events/book — Book tickets for an event or workshop
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function book_event( WP_REST_Request $request ) {
		$res = CF_Events::book( self::params( $request ) );
		return is_wp_error( $res ) ? $res : rest_ensure_response( $res );
	}

	/**
	 * POST /waitlist — Join Smart Waitlist
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function join_waitlist( WP_REST_Request $request ) {
		global $wpdb;

		$params       = self::params( $request );
		$name         = sanitize_text_field( (string) ( $params['name'] ?? '' ) );
		$email        = sanitize_email( (string) ( $params['email'] ?? '' ) );
		$desired_date = sanitize_text_field( (string) ( $params['desired_date'] ?? current_time( 'Y-m-d' ) ) );

		if ( '' === $name || ! is_email( $email ) ) {
			return new WP_Error( 'cf_waitlist_invalid', __( 'Name and a valid email are required to join the priority waitlist.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}
		if ( ! self::is_date( $desired_date ) ) {
			return new WP_Error( 'cf_waitlist_invalid', __( 'Please choose a valid date.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}

		$wpdb->insert(
			CF_DB::table( 'waitlist' ),
			array(
				'service_id'     => absint( $params['service_id'] ?? 0 ),
				'event_id'       => absint( $params['event_id'] ?? 0 ),
				'desired_date'   => $desired_date,
				'preferred_time' => sanitize_text_field( (string) ( $params['preferred_time'] ?? 'any' ) ),
				'customer_name'  => $name,
				'customer_email' => $email,
				'customer_phone' => sanitize_text_field( (string) ( $params['phone'] ?? '' ) ),
				'status'         => 'waiting',
			)
		);

		return rest_ensure_response(
			array(
				'success'     => true,
				'waitlist_id' => (int) $wpdb->insert_id,
				'message'     => __( 'You are on the priority waitlist! We will notify you automatically the moment a spot opens.', 'chronoforge-booking' ),
			)
		);
	}

	// =========================================================================
	// CUSTOMER PORTAL
	// =========================================================================

	/**
	 * POST /portal/customer — Look up a booking by manage token, or by booking code + email.
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function customer_portal_lookup( WP_REST_Request $request ) {
		$params = self::params( $request );
		$token  = (string) ( $params['manage_token'] ?? '' );
		$code   = sanitize_text_field( (string) ( $params['booking_code'] ?? '' ) );
		$email  = sanitize_email( (string) ( $params['email'] ?? '' ) );

		if ( '' !== $token ) {
			$appt = CF_Bookings::get_by_token( $token );
		} elseif ( '' !== $code && '' !== $email ) {
			$appt = CF_Bookings::get_by_code_and_email( $code, $email );
		} else {
			return new WP_Error( 'cf_portal_auth', __( 'Please enter your email address and booking code.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}

		if ( ! $appt ) {
			return new WP_Error( 'cf_no_bookings', __( 'No matching booking found for those details.', 'chronoforge-booking' ), array( 'status' => 404 ) );
		}

		$rows = array( $appt );
		// Include the rest of a recurring series.
		if ( ! empty( $appt['recurring_group_id'] ) ) {
			global $wpdb;
			$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . CF_DB::table( 'appointments' ) . ' WHERE recurring_group_id = %s AND id <> %d ORDER BY booking_date ASC', $appt['recurring_group_id'], (int) $appt['id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			foreach ( $ids as $id ) {
				$rows[] = CF_Bookings::get_by_id( (int) $id );
			}
		}

		$out = array();
		foreach ( $rows as $r ) {
			$out[] = array_merge( CF_Bookings::summary( $r ), array( 'manage_token' => $r['manage_token'] ) );
		}
		return rest_ensure_response( array( 'appointments' => $out ) );
	}

	/**
	 * POST /portal/customer/action — Customer self-service reschedule or cancel
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function customer_portal_action( WP_REST_Request $request ) {
		$params = self::params( $request );
		$action = sanitize_key( (string) ( $params['action'] ?? '' ) );
		$token  = (string) ( $params['manage_token'] ?? '' );
		$appt   = CF_Bookings::get_by_token( $token );

		if ( ! $appt ) {
			// An unpaid event-ticket hold can be abandoned with its token too.
			$ticket = CF_Events::get_by_token( $token );
			if ( $ticket && 'cancel' === $action && 'pending' === $ticket['status'] ) {
				CF_Events::release_booking( (int) $ticket['id'], 'cancelled' );
				return rest_ensure_response(
					array(
						'success' => true,
						'message' => __( 'Your ticket reservation has been released.', 'chronoforge-booking' ),
					)
				);
			}
			return new WP_Error( 'cf_invalid_token', __( 'Invalid booking manage token.', 'chronoforge-booking' ), array( 'status' => 403 ) );
		}

		// Unpaid holds can always be abandoned.
		if ( 'cancel' === $action && 'pending' === $appt['status'] ) {
			return rest_ensure_response( CF_Bookings::cancel( $appt ) );
		}

		if ( ! CF_Bookings::can_modify( $appt ) ) {
			$hours = absint( CF_DB::get_settings()['min_Cancel_notice_hours'] );
			return new WP_Error( 'cf_too_late', sprintf( /* translators: %d: hours. */ __( 'Changes must be made at least %d hours before the appointment. Please contact us directly.', 'chronoforge-booking' ), $hours ), array( 'status' => 409 ) );
		}

		if ( 'cancel' === $action ) {
			return rest_ensure_response( CF_Bookings::cancel( $appt ) );
		}

		if ( 'reschedule' === $action ) {
			$new_date = sanitize_text_field( (string) ( $params['new_date'] ?? '' ) );
			$new_time = sanitize_text_field( (string) ( $params['new_time'] ?? '' ) );
			if ( ! self::is_date( $new_date ) || '' === self::norm_time( $new_time ) ) {
				return new WP_Error( 'cf_missing_reschedule', __( 'Please select a new date and time slot.', 'chronoforge-booking' ), array( 'status' => 400 ) );
			}
			if ( 'pending' === $appt['status'] ) {
				return new WP_Error( 'cf_unpaid', __( 'Please complete payment before rescheduling.', 'chronoforge-booking' ), array( 'status' => 409 ) );
			}
			$res = CF_Bookings::reschedule( $appt, $new_date, $new_time );
			return is_wp_error( $res ) ? $res : rest_ensure_response( $res );
		}

		return new WP_Error( 'cf_unknown_action', __( 'Unsupported portal action.', 'chronoforge-booking' ), array( 'status' => 400 ) );
	}

	// =========================================================================
	// STAFF PORTAL
	// =========================================================================

	/**
	 * Resolve the employee a staff-portal request acts as.
	 *
	 * Allowed: a valid personal portal token, a logged-in WP user linked to the employee
	 * (by user ID or email), or an administrator choosing an employee.
	 *
	 * @param array $params Request params.
	 * @return array|WP_Error Employee row.
	 */
	private static function resolve_staff( $params ) {
		global $wpdb;
		$t     = CF_DB::table( 'employees' );
		$token = preg_replace( '/[^a-f0-9]/', '', strtolower( (string) ( $params['token'] ?? '' ) ) );

		if ( strlen( $token ) >= 32 ) {
			$emp = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE portal_token = %s AND status = 'active'", $token ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( $emp && hash_equals( (string) $emp['portal_token'], $token ) ) {
				return $emp;
			}
			return new WP_Error( 'cf_staff_auth', __( 'This staff portal link is invalid or has been revoked.', 'chronoforge-booking' ), array( 'status' => 403 ) );
		}

		if ( is_user_logged_in() ) {
			if ( self::check_admin_auth() ) {
				$emp_id = absint( $params['employee_id'] ?? 0 );
				$emp    = $emp_id
					? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $emp_id ), ARRAY_A ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					: $wpdb->get_row( "SELECT * FROM {$t} WHERE status = 'active' ORDER BY id ASC LIMIT 1", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				if ( $emp ) {
					return $emp;
				}
			}
			$user = wp_get_current_user();
			$emp  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE status = 'active' AND (wp_user_id = %d OR LOWER(email) = LOWER(%s)) LIMIT 1", $user->ID, $user->user_email ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( $emp ) {
				return $emp;
			}
		}

		return new WP_Error( 'cf_staff_auth', __( 'Please log in or open your personal staff portal link to view your schedule.', 'chronoforge-booking' ), array( 'status' => 401 ) );
	}

	/**
	 * POST /portal/staff — Staff schedule lookup
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function staff_portal_lookup( WP_REST_Request $request ) {
		global $wpdb;
		$emp = self::resolve_staff( self::params( $request ) );
		if ( is_wp_error( $emp ) ) {
			return $emp;
		}

		$t_appts     = CF_DB::table( 'appointments' );
		$t_services  = CF_DB::table( 'services' );
		$t_customers = CF_DB::table( 'customers' );

		$appointments = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT a.id, a.booking_code, a.booking_date, a.start_time, a.end_time, a.persons, a.status, a.payment_status,
				        a.total_amount, a.paid_amount, a.notes, s.name AS service_name,
				        CONCAT(c.first_name, ' ', c.last_name) AS customer_name, c.email AS customer_email, c.phone AS customer_phone
				FROM {$t_appts} a
				LEFT JOIN {$t_services} s ON a.service_id = s.id
				LEFT JOIN {$t_customers} c ON a.customer_id = c.id
				WHERE a.employee_id = %d AND a.booking_date >= %s AND a.status <> 'cancelled'
				ORDER BY a.booking_date ASC, a.start_time ASC
				LIMIT 100", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				(int) $emp['id'],
				wp_date( 'Y-m-d', time() - 7 * DAY_IN_SECONDS )
			),
			ARRAY_A
		);

		return rest_ensure_response(
			array(
				'employee'     => array(
					'id'         => (int) $emp['id'],
					'first_name' => $emp['first_name'],
					'last_name'  => $emp['last_name'],
					'title'      => $emp['title'],
				),
				'appointments' => $appointments,
			)
		);
	}

	/**
	 * POST /portal/staff/status — Staff marks one of their appointments completed or no_show
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function staff_portal_update_status( WP_REST_Request $request ) {
		global $wpdb;
		$params = self::params( $request );
		$emp    = self::resolve_staff( $params );
		if ( is_wp_error( $emp ) ) {
			return $emp;
		}

		$appointment_id = absint( $params['appointment_id'] ?? 0 );
		$status         = sanitize_key( (string) ( $params['status'] ?? '' ) );
		if ( ! in_array( $status, array( 'confirmed', 'completed', 'no_show' ), true ) ) {
			return new WP_Error( 'cf_invalid_status', __( 'Invalid appointment status.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}

		$t_appts = CF_DB::table( 'appointments' );
		$appt    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_appts} WHERE id = %d AND employee_id = %d", $appointment_id, (int) $emp['id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $appt ) {
			return new WP_Error( 'cf_not_found', __( 'Appointment not found in your schedule.', 'chronoforge-booking' ), array( 'status' => 404 ) );
		}

		self::apply_attendance_status( $appt, $status );

		return rest_ensure_response(
			array(
				'success'        => true,
				'appointment_id' => $appointment_id,
				'status'         => $status,
			)
		);
	}

	/**
	 * Set completed/no_show and keep the customer's no-show counter accurate.
	 *
	 * @param array  $appt   Appointment row.
	 * @param string $status New status.
	 */
	private static function apply_attendance_status( $appt, $status ) {
		global $wpdb;
		$wpdb->update( CF_DB::table( 'appointments' ), array( 'status' => $status ), array( 'id' => (int) $appt['id'] ) );
		$t_c = CF_DB::table( 'customers' );
		if ( 'no_show' === $status && 'no_show' !== $appt['status'] ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$t_c} SET no_show_count = no_show_count + 1 WHERE id = %d", (int) $appt['customer_id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} elseif ( 'no_show' !== $status && 'no_show' === $appt['status'] ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$t_c} SET no_show_count = GREATEST(no_show_count - 1, 0) WHERE id = %d", (int) $appt['customer_id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
	}

	// =========================================================================
	// WEBHOOKS
	// =========================================================================

	/**
	 * POST /webhooks/stripe
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function handle_stripe_webhook( WP_REST_Request $request ) {
		$res = CF_Payments::handle_stripe_webhook( $request->get_body(), (string) $request->get_header( 'stripe_signature' ) );
		return is_wp_error( $res ) ? $res : rest_ensure_response( $res );
	}

	/**
	 * POST /webhooks/paypal
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function handle_paypal_webhook( WP_REST_Request $request ) {
		$headers = array();
		foreach ( array( 'paypal-auth-algo', 'paypal-cert-url', 'paypal-transmission-id', 'paypal-transmission-sig', 'paypal-transmission-time' ) as $h ) {
			$headers[ $h ] = (string) $request->get_header( str_replace( '-', '_', $h ) );
		}
		$res = CF_Payments::handle_paypal_webhook( $headers, $request->get_body() );
		return is_wp_error( $res ) ? $res : rest_ensure_response( $res );
	}

	/**
	 * POST /ai/concierge — Conversational Booking Assistant & MCP Helper
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function ai_concierge( WP_REST_Request $request ) {
		global $wpdb;

		$params  = self::params( $request );
		$message = strtolower( sanitize_text_field( (string) ( $params['message'] ?? '' ) ) );

		$t_services = CF_DB::table( 'services' );
		$services   = $wpdb->get_results( "SELECT id, name, duration, price, deposit_type, deposit_amount FROM {$t_services} WHERE status = 'active' ORDER BY sort_order ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( preg_match( '/(\d{4}-\d{2}-\d{2})/', $message, $m ) && self::is_date( $m[1] ) ) {
			$target_date = $m[1];
		} elseif ( false !== strpos( $message, 'today' ) ) {
			$target_date = current_time( 'Y-m-d' );
		} else {
			$target_date = wp_date( 'Y-m-d', time() + DAY_IN_SECONDS );
		}

		$matched_service = $services[0] ?? null;
		foreach ( $services as $srv ) {
			foreach ( explode( ' ', strtolower( $srv['name'] ) ) as $w ) {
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

		$reply = $matched_service
			? sprintf(
				'For "%s" on %s, we have %d open slots%s',
				$matched_service['name'],
				$target_date,
				count( $slots_preview ),
				! empty( $slot_labels ) ? ' including: ' . implode( ', ', $slot_labels ) . '.' : '. You can join the priority waitlist.'
			)
			: __( 'No services are available for booking right now.', 'chronoforge-booking' );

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
		CF_Payments::expire_stale_holds();

		$t_appts     = CF_DB::table( 'appointments' );
		$t_services  = CF_DB::table( 'services' );
		$t_employees = CF_DB::table( 'employees' );
		$t_customers = CF_DB::table( 'customers' );
		$t_events    = CF_DB::table( 'events' );
		$t_waitlist  = CF_DB::table( 'waitlist' );
		$t_payments  = CF_DB::table( 'payments' );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_revenue = (float) $wpdb->get_var( "SELECT COALESCE(SUM(total_amount), 0) FROM {$t_appts} WHERE status IN ('confirmed', 'completed')" );
		$collected_rev = (float) $wpdb->get_var( "SELECT COALESCE(SUM(amount - refunded_amount), 0) FROM {$t_payments} WHERE status IN ('completed', 'partially_refunded', 'refunded')" );
		$total_appts   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_appts}" );
		$confirmed_cnt = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_appts} WHERE status IN ('confirmed', 'completed')" );
		$pending_cnt   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_appts} WHERE status = 'pending'" );
		$noshow_cnt    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_appts} WHERE status = 'no_show'" );
		$customers_cnt = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_customers}" );
		$waitlist_cnt  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_waitlist} WHERE status = 'waiting'" );

		$recent = $wpdb->get_results(
			"SELECT a.*, s.name AS service_name, s.color AS service_color,
			        CONCAT(e.first_name, ' ', e.last_name) AS employee_name,
			        CONCAT(c.first_name, ' ', c.last_name) AS customer_name, c.email AS customer_email, c.phone AS customer_phone
			FROM {$t_appts} a
			LEFT JOIN {$t_services} s ON a.service_id = s.id
			LEFT JOIN {$t_employees} e ON a.employee_id = e.id
			LEFT JOIN {$t_customers} c ON a.customer_id = c.id
			ORDER BY a.booking_date DESC, a.start_time ASC
			LIMIT 15",
			ARRAY_A
		);

		$top_services = $wpdb->get_results(
			"SELECT s.id, s.name, s.price, s.color, COUNT(a.id) AS bookings_count, COALESCE(SUM(a.total_amount), 0) AS revenue
			FROM {$t_services} s
			LEFT JOIN {$t_appts} a ON s.id = a.service_id AND a.status IN ('confirmed', 'completed')
			GROUP BY s.id
			ORDER BY bookings_count DESC, s.id ASC",
			ARRAY_A
		);

		$events = $wpdb->get_results( "SELECT * FROM {$t_events} ORDER BY event_date ASC LIMIT 5", ARRAY_A );
		// phpcs:enable

		return rest_ensure_response(
			array(
				'kpis'         => array(
					'total_revenue'     => round( $total_revenue, 2 ),
					'collected_revenue' => round( $collected_rev, 2 ),
					'total_bookings'    => $total_appts,
					'confirmed_count'   => $confirmed_cnt,
					'pending_count'     => $pending_cnt,
					'no_show_count'     => $noshow_cnt,
					'total_customers'   => $customers_cnt,
					'active_waitlist'   => $waitlist_cnt,
				),
				'recent'       => $recent,
				'top_services' => $top_services,
				'events'       => $events,
				'can_import_demo' => CF_Demo::can_import(),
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
		CF_Payments::expire_stale_holds();

		$t_appts     = CF_DB::table( 'appointments' );
		$t_services  = CF_DB::table( 'services' );
		$t_employees = CF_DB::table( 'employees' );
		$t_customers = CF_DB::table( 'customers' );

		$status      = sanitize_key( (string) $request->get_param( 'status' ) );
		$employee_id = absint( $request->get_param( 'employee_id' ) );
		$search      = sanitize_text_field( (string) $request->get_param( 'search' ) );

		$where = array( '1=1' );
		$args  = array();

		if ( '' !== $status && 'all' !== $status ) {
			$where[] = 'a.status = %s';
			$args[]  = $status;
		}
		if ( $employee_id > 0 ) {
			$where[] = 'a.employee_id = %d';
			$args[]  = $employee_id;
		}
		if ( '' !== $search ) {
			$where[] = '(a.booking_code LIKE %s OR c.first_name LIKE %s OR c.last_name LIKE %s OR c.email LIKE %s)';
			$like    = '%' . $wpdb->esc_like( $search ) . '%';
			array_push( $args, $like, $like, $like, $like );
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
		              LIMIT 300";

		$rows = ! empty( $args )
			? $wpdb->get_results( $wpdb->prepare( $query, $args ), ARRAY_A ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			: $wpdb->get_results( $query, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		return rest_ensure_response( array( 'appointments' => $rows ) );
	}

	/**
	 * POST /admin/appointments — Create walk-in or admin appointment (paid on-site, no payment hold)
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_save_appointment( WP_REST_Request $request ) {
		$res = CF_Bookings::create( self::params( $request ), array( 'context' => 'admin' ) );
		return is_wp_error( $res ) ? $res : rest_ensure_response( $res );
	}

	/**
	 * POST /admin/appointments/status — Update appointment & payment status
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_update_appointment_status( WP_REST_Request $request ) {
		global $wpdb;

		$params         = self::params( $request );
		$id             = absint( $params['id'] ?? 0 );
		$status         = sanitize_key( (string) ( $params['status'] ?? '' ) );
		$payment_status = sanitize_key( (string) ( $params['payment_status'] ?? '' ) );

		$t_appts = CF_DB::table( 'appointments' );
		$appt    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_appts} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $appt ) {
			return new WP_Error( 'cf_not_found', __( 'Appointment not found.', 'chronoforge-booking' ), array( 'status' => 404 ) );
		}

		if ( '' !== $status ) {
			if ( ! in_array( $status, array( 'pending', 'confirmed', 'completed', 'no_show', 'cancelled' ), true ) ) {
				return new WP_Error( 'cf_invalid_status', __( 'Invalid status.', 'chronoforge-booking' ), array( 'status' => 400 ) );
			}
			if ( 'cancelled' === $status && 'cancelled' !== $appt['status'] ) {
				CF_Bookings::cancel( $appt );
			} elseif ( in_array( $status, array( 'completed', 'no_show' ), true ) ) {
				self::apply_attendance_status( $appt, $status );
			} else {
				$wpdb->update( $t_appts, array( 'status' => $status, 'hold_expires_at' => null ), array( 'id' => $id ) );
			}
		}

		if ( 'paid' === $payment_status ) {
			$balance        = round( (float) $appt['total_amount'] - (float) $appt['paid_amount'], 2 );
			$offline_method = ( CF_Gateways::get( $appt['payment_method'] ) && ! CF_Gateways::is_online( $appt['payment_method'] ) ) ? $appt['payment_method'] : 'onsite';
			if ( $balance > 0 ) {
				$wpdb->insert(
					CF_DB::table( 'payments' ),
					array(
						'appointment_id' => $id,
						'customer_id'    => (int) $appt['customer_id'],
						'reference'      => $appt['booking_code'],
						'gateway'        => $offline_method,
						'transaction_id' => strtoupper( $offline_method ) . '-' . strtoupper( bin2hex( random_bytes( 4 ) ) ),
						'amount'         => $balance,
						'currency'       => strtoupper( CF_DB::get_settings()['currency'] ),
						'payment_type'   => 'balance',
						'status'         => 'completed',
						'updated_at'     => CF_DB::gmt_now(),
					)
				);
				$wpdb->query( $wpdb->prepare( 'UPDATE ' . CF_DB::table( 'customers' ) . ' SET total_spent = total_spent + %f WHERE id = %d', $balance, (int) $appt['customer_id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			}
			$wpdb->update(
				$t_appts,
				array(
					'payment_status' => 'paid',
					'paid_amount'    => (float) $appt['total_amount'],
				),
				array( 'id' => $id )
			);
		}

		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * GET /admin/services — Get all categories, services, and extras
	 */
	public static function admin_get_services() {
		global $wpdb;
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$categories = $wpdb->get_results( 'SELECT * FROM ' . CF_DB::table( 'categories' ) . ' ORDER BY sort_order ASC, id ASC', ARRAY_A );
		$services   = $wpdb->get_results( 'SELECT * FROM ' . CF_DB::table( 'services' ) . ' ORDER BY sort_order ASC, id ASC', ARRAY_A );
		$extras     = $wpdb->get_results( 'SELECT * FROM ' . CF_DB::table( 'service_extras' ) . ' ORDER BY id ASC', ARRAY_A );
		// phpcs:enable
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

		$params     = self::params( $request );
		$id         = absint( $params['id'] ?? 0 );
		$t_services = CF_DB::table( 'services' );
		$name       = sanitize_text_field( (string) ( $params['name'] ?? '' ) );
		if ( '' === $name ) {
			return new WP_Error( 'cf_invalid', __( 'Service name is required.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}

		$deposit_type = in_array( $params['deposit_type'] ?? 'none', array( 'none', 'percentage', 'fixed' ), true ) ? $params['deposit_type'] : 'none';
		$min_cap      = max( 1, absint( $params['min_capacity'] ?? 1 ) );
		$color        = sanitize_hex_color( (string) ( $params['color'] ?? '' ) );

		$data = array(
			'category_id'     => absint( $params['category_id'] ?? 0 ),
			'name'            => $name,
			'description'     => sanitize_textarea_field( (string) ( $params['description'] ?? '' ) ),
			'duration'        => max( 5, absint( $params['duration'] ?? 60 ) ),
			'slot_step'       => max( 5, absint( $params['slot_step'] ?? 30 ) ),
			'buffer_before'   => absint( $params['buffer_before'] ?? 0 ),
			'buffer_after'    => absint( $params['buffer_after'] ?? 0 ),
			'price'           => max( 0, round( (float) ( $params['price'] ?? 0 ), 2 ) ),
			'deposit_type'    => $deposit_type,
			'deposit_amount'  => max( 0, round( (float) ( $params['deposit_amount'] ?? 0 ), 2 ) ),
			'min_capacity'    => $min_cap,
			'max_capacity'    => max( $min_cap, absint( $params['max_capacity'] ?? 1 ) ),
			'allow_recurring' => ! empty( $params['allow_recurring'] ) ? 1 : 0,
			'color'           => $color ? $color : '#2563eb',
			'status'          => in_array( $params['status'] ?? 'active', array( 'active', 'inactive' ), true ) ? $params['status'] : 'active',
		);

		if ( $id > 0 ) {
			$wpdb->update( $t_services, $data, array( 'id' => $id ) );
		} else {
			$wpdb->insert( $t_services, $data );
			$id = (int) $wpdb->insert_id;

			// Map all active employees to the new service automatically.
			$emps = $wpdb->get_col( 'SELECT id FROM ' . CF_DB::table( 'employees' ) . " WHERE status = 'active'" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			foreach ( $emps as $emp_id ) {
				$wpdb->replace(
					CF_DB::table( 'employee_services' ),
					array(
						'employee_id' => (int) $emp_id,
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
	 * DELETE /admin/services — Delete a service with its extras and staff mappings
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_delete_service( WP_REST_Request $request ) {
		global $wpdb;
		$id = absint( $request->get_param( 'id' ) );
		$wpdb->delete( CF_DB::table( 'services' ), array( 'id' => $id ) );
		$wpdb->delete( CF_DB::table( 'service_extras' ), array( 'service_id' => $id ) );
		$wpdb->delete( CF_DB::table( 'employee_services' ), array( 'service_id' => $id ) );
		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * POST /admin/categories — Save service category
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_save_category( WP_REST_Request $request ) {
		global $wpdb;
		$params = self::params( $request );
		$name   = sanitize_text_field( (string) ( $params['name'] ?? '' ) );
		if ( '' === $name ) {
			return new WP_Error( 'cf_invalid', __( 'Category name is required.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}
		$color = sanitize_hex_color( (string) ( $params['color'] ?? '' ) );

		$wpdb->insert(
			CF_DB::table( 'categories' ),
			array(
				'name'   => $name,
				'slug'   => sanitize_title( $name ),
				'color'  => $color ? $color : '#2563eb',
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
		$params = self::params( $request );
		$name   = sanitize_text_field( (string) ( $params['name'] ?? '' ) );
		if ( '' === $name || ! absint( $params['service_id'] ?? 0 ) ) {
			return new WP_Error( 'cf_invalid', __( 'Extra name and service are required.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}

		$wpdb->insert(
			CF_DB::table( 'service_extras' ),
			array(
				'service_id'   => absint( $params['service_id'] ),
				'name'         => $name,
				'description'  => sanitize_textarea_field( (string) ( $params['description'] ?? '' ) ),
				'price'        => max( 0, round( (float) ( $params['price'] ?? 0 ), 2 ) ),
				'duration'     => absint( $params['duration'] ?? 0 ),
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
		$wpdb->delete( CF_DB::table( 'service_extras' ), array( 'id' => absint( $request->get_param( 'id' ) ) ) );
		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * GET /admin/employees — List employees with schedules and portal links
	 */
	public static function admin_get_employees() {
		global $wpdb;
		$t_employees = CF_DB::table( 'employees' );
		$t_schedules = CF_DB::table( 'employee_schedules' );
		$portal_url  = trim( (string) CF_DB::get_settings()['staff_portal_url'] );

		$employees = $wpdb->get_results( "SELECT * FROM {$t_employees} ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $employees as &$emp ) {
			$emp['schedules']   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t_schedules} WHERE employee_id = %d ORDER BY day_of_week ASC", (int) $emp['id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$emp['portal_link'] = $portal_url ? add_query_arg( 'cf_staff', $emp['portal_token'], $portal_url ) : '';
			$emp['service_ids'] = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( 'SELECT service_id FROM ' . CF_DB::table( 'employee_services' ) . ' WHERE employee_id = %d', (int) $emp['id'] ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			unset( $emp['portal_token'] );
		}
		unset( $emp );

		$services = $wpdb->get_results( 'SELECT id, name FROM ' . CF_DB::table( 'services' ) . " WHERE status = 'active' ORDER BY sort_order ASC, id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		return rest_ensure_response(
			array(
				'employees' => $employees,
				'services'  => $services,
				'days_off'  => $wpdb->get_results( 'SELECT * FROM ' . CF_DB::table( 'days_off' ) . ' ORDER BY date_from ASC', ARRAY_A ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			)
		);
	}

	/**
	 * POST /admin/employees — Save employee & weekly schedule
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_save_employee( WP_REST_Request $request ) {
		global $wpdb;

		$params      = self::params( $request );
		$id          = absint( $params['id'] ?? 0 );
		$t_employees = CF_DB::table( 'employees' );
		$t_schedules = CF_DB::table( 'employee_schedules' );
		$first       = sanitize_text_field( (string) ( $params['first_name'] ?? '' ) );
		$email       = sanitize_email( (string) ( $params['email'] ?? '' ) );

		if ( '' === $first || ! is_email( $email ) ) {
			return new WP_Error( 'cf_invalid', __( 'First name and a valid email are required.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}

		$shift_start = self::norm_time( $params['shift_start'] ?? '' );
		$shift_end   = self::norm_time( $params['shift_end'] ?? '' );
		if ( $shift_start && $shift_end && $shift_start >= $shift_end ) {
			return new WP_Error( 'cf_invalid', __( 'Shift end must be after shift start.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}
		$badge = sanitize_hex_color( (string) ( $params['badge_color'] ?? '' ) );

		$data = array(
			'first_name'  => $first,
			'last_name'   => sanitize_text_field( (string) ( $params['last_name'] ?? '' ) ),
			'email'       => $email,
			'phone'       => sanitize_text_field( (string) ( $params['phone'] ?? '' ) ),
			'title'       => sanitize_text_field( (string) ( $params['title'] ?? '' ) ),
			'bio'         => sanitize_textarea_field( (string) ( $params['bio'] ?? '' ) ),
			'badge_color' => $badge ? $badge : '#2563eb',
			'status'      => in_array( $params['status'] ?? 'active', array( 'active', 'inactive' ), true ) ? ( $params['status'] ?? 'active' ) : 'active',
		);

		// Validate per-day hours before anything is written.
		$schedule_rows = array();
		if ( ! empty( $params['schedules'] ) && is_array( $params['schedules'] ) ) {
			foreach ( $params['schedules'] as $row ) {
				$day = absint( $row['day_of_week'] ?? 0 );
				if ( $day < 1 || $day > 7 ) {
					continue;
				}
				$start = self::norm_time( $row['start_time'] ?? '' );
				$end   = self::norm_time( $row['end_time'] ?? '' );
				$work  = ! empty( $row['is_working'] ) ? 1 : 0;
				if ( $work && ( ! $start || ! $end || $start >= $end ) ) {
					/* translators: %d: ISO day number (1 = Monday). */
					return new WP_Error( 'cf_invalid', sprintf( __( 'Working hours for day %d: the end time must be after the start time.', 'chronoforge-booking' ), $day ), array( 'status' => 400 ) );
				}
				$b_start = self::norm_time( $row['break_start'] ?? '' );
				$b_end   = self::norm_time( $row['break_end'] ?? '' );
				if ( ! $b_start || ! $b_end || $b_start >= $b_end ) {
					$b_start = null;
					$b_end   = null;
				}
				$schedule_rows[] = array(
					'day_of_week' => $day,
					'start_time'  => $start ? $start : '09:00:00',
					'end_time'    => $end ? $end : '17:00:00',
					'break_start' => $b_start,
					'break_end'   => $b_end,
					'is_working'  => $work,
				);
			}
		}

		if ( $id > 0 ) {
			$wpdb->update( $t_employees, $data, array( 'id' => $id ) );
		} else {
			$data['portal_token'] = bin2hex( random_bytes( 16 ) );
			$wpdb->insert( $t_employees, $data );
			$id = (int) $wpdb->insert_id;

			for ( $day = 1; $day <= 7; $day++ ) {
				$wpdb->insert(
					$t_schedules,
					array(
						'employee_id' => $id,
						'day_of_week' => $day,
						'start_time'  => $shift_start ? $shift_start : '09:00:00',
						'end_time'    => $shift_end ? $shift_end : '18:00:00',
						'break_start' => '13:00:00',
						'break_end'   => '14:00:00',
						'is_working'  => ( $day <= 6 ) ? 1 : 0,
					)
				);
			}

			$srvs = $wpdb->get_col( 'SELECT id FROM ' . CF_DB::table( 'services' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			foreach ( $srvs as $sid ) {
				$wpdb->replace(
					CF_DB::table( 'employee_services' ),
					array(
						'employee_id' => $id,
						'service_id'  => (int) $sid,
					)
				);
			}
		}

		if ( $shift_start && $shift_end && empty( $params['schedules'] ) ) {
			$wpdb->query(
				$wpdb->prepare( "UPDATE {$t_schedules} SET start_time = %s, end_time = %s WHERE employee_id = %d AND is_working = 1", $shift_start, $shift_end, $id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			);
		}

		// Per-day working hours and breaks.
		foreach ( $schedule_rows as $row ) {
			$wpdb->replace( $t_schedules, array_merge( array( 'employee_id' => $id ), $row ) );
		}

		// Services this employee performs.
		if ( isset( $params['service_ids'] ) && is_array( $params['service_ids'] ) ) {
			$t_map = CF_DB::table( 'employee_services' );
			$wpdb->delete( $t_map, array( 'employee_id' => $id ) );
			foreach ( array_unique( array_map( 'absint', $params['service_ids'] ) ) as $sid ) {
				if ( $sid > 0 ) {
					$wpdb->insert(
						$t_map,
						array(
							'employee_id' => $id,
							'service_id'  => $sid,
						)
					);
				}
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
	 * POST /admin/days-off — Add a company holiday (employee_id 0) or an employee's time off.
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_save_day_off( WP_REST_Request $request ) {
		global $wpdb;
		$params = self::params( $request );
		$from   = sanitize_text_field( (string) ( $params['date_from'] ?? '' ) );
		$to     = sanitize_text_field( (string) ( $params['date_to'] ?? $from ) );
		$to     = '' === $to ? $from : $to;
		if ( ! self::is_date( $from ) || ! self::is_date( $to ) || $to < $from ) {
			return new WP_Error( 'cf_invalid', __( 'Please choose a valid start and end date.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}
		$wpdb->insert(
			CF_DB::table( 'days_off' ),
			array(
				'employee_id'   => absint( $params['employee_id'] ?? 0 ),
				'date_from'     => $from,
				'date_to'       => $to,
				'note'          => sanitize_text_field( (string) ( $params['note'] ?? '' ) ),
				'repeat_yearly' => empty( $params['repeat_yearly'] ) ? 0 : 1,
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
	 * DELETE /admin/days-off — Remove a day-off entry.
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_delete_day_off( WP_REST_Request $request ) {
		global $wpdb;
		$wpdb->delete( CF_DB::table( 'days_off' ), array( 'id' => absint( $request->get_param( 'id' ) ) ) );
		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * DELETE /admin/employees — Delete employee with schedule and service mappings
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_delete_employee( WP_REST_Request $request ) {
		global $wpdb;
		$id = absint( $request->get_param( 'id' ) );
		$wpdb->delete( CF_DB::table( 'employees' ), array( 'id' => $id ) );
		$wpdb->delete( CF_DB::table( 'employee_schedules' ), array( 'employee_id' => $id ) );
		$wpdb->delete( CF_DB::table( 'employee_services' ), array( 'employee_id' => $id ) );
		if ( $id ) {
			$wpdb->delete( CF_DB::table( 'days_off' ), array( 'employee_id' => $id ) );
		}
		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * GET /admin/events — All events with attendee lists
	 */
	public static function admin_get_events() {
		global $wpdb;
		CF_Payments::expire_stale_holds();
		$t_events = CF_DB::table( 'events' );
		$t_eb     = CF_DB::table( 'event_bookings' );
		$events   = $wpdb->get_results( "SELECT * FROM {$t_events} ORDER BY event_date ASC, start_time ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $events as &$ev ) {
			$ev['attendees'] = $wpdb->get_results( $wpdb->prepare( "SELECT id, ticket_code, attendee_name, attendee_email, tickets, total_amount, paid_amount, payment_method, payment_status, status, created_at FROM {$t_eb} WHERE event_id = %d ORDER BY id DESC", (int) $ev['id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		unset( $ev );
		return rest_ensure_response( array( 'events' => $events ) );
	}

	/**
	 * POST /admin/events — Save event / workshop
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_save_event( WP_REST_Request $request ) {
		global $wpdb;
		$params   = self::params( $request );
		$id       = absint( $params['id'] ?? 0 );
		$t_events = CF_DB::table( 'events' );

		$title = sanitize_text_field( (string) ( $params['title'] ?? '' ) );
		$date  = sanitize_text_field( (string) ( $params['event_date'] ?? '' ) );
		$start = self::norm_time( $params['start_time'] ?? '10:00' );
		$end   = self::norm_time( $params['end_time'] ?? '12:00' );
		if ( '' === $title || ! self::is_date( $date ) || ! $start || ! $end || $start >= $end ) {
			return new WP_Error( 'cf_invalid', __( 'Title, a valid date, and a start time before the end time are required.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}
		$color  = sanitize_hex_color( (string) ( $params['color'] ?? '' ) );
		$status = sanitize_key( (string) ( $params['status'] ?? 'open' ) );
		if ( ! in_array( $status, array( 'open', 'sold_out', 'closed', 'cancelled' ), true ) ) {
			$status = 'open';
		}

		$data = array(
			'title'        => $title,
			'description'  => sanitize_textarea_field( (string) ( $params['description'] ?? '' ) ),
			'event_date'   => $date,
			'start_time'   => $start,
			'end_time'     => $end,
			'price'        => max( 0, round( (float) ( $params['price'] ?? 0 ), 2 ) ),
			'max_capacity' => max( 1, absint( $params['max_capacity'] ?? 25 ) ),
			'color'        => $color ? $color : '#2563eb',
			'status'       => $status,
		);

		if ( $id > 0 ) {
			$wpdb->update( $t_events, $data, array( 'id' => $id ) );
		} else {
			$wpdb->insert( $t_events, $data );
			$id = (int) $wpdb->insert_id;
		}
		CF_Events::sync_event_status( $id );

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
		$wpdb->delete( CF_DB::table( 'events' ), array( 'id' => absint( $request->get_param( 'id' ) ) ) );
		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * GET /admin/customers — Customer CRM directory
	 */
	public static function admin_get_customers() {
		global $wpdb;
		$t_customers = CF_DB::table( 'customers' );
		$customers   = $wpdb->get_results( "SELECT id, first_name, last_name, email, phone, timezone, notes, total_bookings, total_spent, no_show_count, created_at FROM {$t_customers} ORDER BY total_spent DESC, id DESC LIMIT 500", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return rest_ensure_response( array( 'customers' => $customers ) );
	}

	/**
	 * GET /admin/coupons — List discount coupons
	 */
	public static function admin_get_coupons() {
		global $wpdb;
		$coupons = $wpdb->get_results( 'SELECT * FROM ' . CF_DB::table( 'coupons' ) . ' ORDER BY id DESC', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return rest_ensure_response( array( 'coupons' => $coupons ) );
	}

	/**
	 * POST /admin/coupons — Create or update a coupon code (keeps its redemption count)
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_save_coupon( WP_REST_Request $request ) {
		global $wpdb;
		$params = self::params( $request );
		$code   = strtoupper( preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $params['code'] ?? '' ) ) );
		if ( '' === $code ) {
			return new WP_Error( 'cf_invalid', __( 'Coupon code is required (letters, numbers, - and _).', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}
		$type  = in_array( $params['discount_type'] ?? 'percentage', array( 'percentage', 'fixed' ), true ) ? $params['discount_type'] : 'percentage';
		$value = max( 0.01, round( (float) ( $params['discount_value'] ?? 10 ), 2 ) );
		if ( 'percentage' === $type && $value > 100 ) {
			return new WP_Error( 'cf_invalid', __( 'Percentage discounts cannot exceed 100%.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}
		$expires = sanitize_text_field( (string) ( $params['expires_at'] ?? '' ) );

		$data = array(
			'code'             => $code,
			'discount_type'    => $type,
			'discount_value'   => $value,
			'max_uses'         => absint( $params['max_uses'] ?? 100 ),
			'min_order_amount' => max( 0, (float) ( $params['min_order_amount'] ?? 0 ) ),
			'expires_at'       => self::is_date( $expires ) ? $expires : null,
			'status'           => in_array( $params['status'] ?? 'active', array( 'active', 'inactive' ), true ) ? $params['status'] : 'active',
		);

		$t        = CF_DB::table( 'coupons' );
		$existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE code = %s", $code ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $existing ) {
			$wpdb->update( $t, $data, array( 'id' => $existing ) );
		} else {
			$wpdb->insert( $t, $data );
		}

		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * DELETE /admin/coupons — Delete coupon
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_delete_coupon( WP_REST_Request $request ) {
		global $wpdb;
		$wpdb->delete( CF_DB::table( 'coupons' ), array( 'id' => absint( $request->get_param( 'id' ) ) ) );
		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * GET /admin/payments — Financial ledger & waitlist entries
	 */
	public static function admin_get_payments_and_waitlist() {
		global $wpdb;
		CF_Payments::expire_stale_holds();

		$t_payments  = CF_DB::table( 'payments' );
		$t_customers = CF_DB::table( 'customers' );
		$t_eb        = CF_DB::table( 'event_bookings' );
		$t_waitlist  = CF_DB::table( 'waitlist' );
		$t_services  = CF_DB::table( 'services' );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$payments = $wpdb->get_results(
			"SELECT p.id, p.appointment_id, p.event_booking_id, p.reference, p.reference AS booking_code, p.gateway, p.gateway_order_id,
			        p.transaction_id, p.amount, p.refunded_amount, p.currency, p.payment_type, p.status, p.created_at, p.updated_at,
			        COALESCE(CONCAT(c.first_name, ' ', c.last_name), eb.attendee_name) AS customer_name,
			        COALESCE(c.email, eb.attendee_email) AS customer_email
			FROM {$t_payments} p
			LEFT JOIN {$t_customers} c ON p.customer_id = c.id AND p.customer_id > 0
			LEFT JOIN {$t_eb} eb ON p.event_booking_id = eb.id AND p.event_booking_id > 0
			ORDER BY p.id DESC
			LIMIT 200",
			ARRAY_A
		);

		$waitlist = $wpdb->get_results(
			"SELECT w.*, s.name AS service_name
			FROM {$t_waitlist} w
			LEFT JOIN {$t_services} s ON w.service_id = s.id
			ORDER BY w.id DESC
			LIMIT 100",
			ARRAY_A
		);
		// phpcs:enable

		return rest_ensure_response(
			array(
				'payments' => $payments,
				'waitlist' => $waitlist,
			)
		);
	}

	/**
	 * POST /admin/payments/refund — Refund a Stripe/PayPal payment
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_refund_payment( WP_REST_Request $request ) {
		$params = self::params( $request );
		$amount = ( isset( $params['amount'] ) && '' !== $params['amount'] ) ? (float) $params['amount'] : null;
		$res    = CF_Payments::refund( absint( $params['payment_id'] ?? 0 ), $amount );
		return is_wp_error( $res ) ? $res : rest_ensure_response( $res );
	}

	/**
	 * POST /admin/payments/test — Test Stripe/PayPal credentials
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_test_gateway( WP_REST_Request $request ) {
		if ( ! CF_Roles::can_edit_settings() ) {
			return new WP_Error( 'rest_forbidden', __( 'You are not allowed to change payment settings.', 'chronoforge-booking' ), array( 'status' => 403 ) );
		}
		$params = self::params( $request );
		return rest_ensure_response( CF_Payments::test_connection( sanitize_key( (string) ( $params['gateway'] ?? '' ) ) ) );
	}

	/**
	 * Mask a secret for display.
	 *
	 * @param string $value Secret.
	 * @return string
	 */
	private static function mask( $value ) {
		$value = (string) $value;
		if ( '' === $value ) {
			return '';
		}
		return str_repeat( '•', 8 ) . substr( $value, -4 );
	}

	/**
	 * POST /admin/demo — Load the demo catalog into an empty site.
	 */
	public static function admin_import_demo() {
		if ( ! CF_Demo::can_import() ) {
			return new WP_Error( 'cf_demo_not_empty', __( 'Demo data can only be loaded into an empty site (no services, staff or bookings yet).', 'chronoforge-booking' ), array( 'status' => 409 ) );
		}
		CF_Demo::import();
		return rest_ensure_response(
			array(
				'success' => true,
				'message' => __( 'Demo services, staff, events and coupons were added.', 'chronoforge-booking' ),
			)
		);
	}

	/**
	 * GET /admin/settings — Configuration with secrets masked, plus webhook URLs and gateway status
	 */
	public static function admin_get_settings() {
		$settings = CF_DB::get_settings();
		foreach ( CF_DB::secret_setting_keys() as $key ) {
			$settings[ $key ] = self::mask( $settings[ $key ] ?? '' );
		}
		return rest_ensure_response(
			array(
				'settings' => $settings,
				'webhooks' => array(
					'stripe' => rest_url( self::NAMESPACE . '/webhooks/stripe' ),
					'paypal' => rest_url( self::NAMESPACE . '/webhooks/paypal' ),
				),
				'gateways' => array_map(
					static function ( $g ) {
						return $g->is_ready();
					},
					CF_Gateways::all()
				),
				'email_templates' => CF_Emails::for_admin(),
				'placeholders'    => CF_Emails::placeholders(),
			)
		);
	}

	/**
	 * POST /admin/settings — Save plugin configuration (Stripe, PayPal, Brand, Webhooks)
	 *
	 * Masked secret values (unchanged fields) keep the stored secret; an empty value clears it.
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public static function admin_save_settings( WP_REST_Request $request ) {
		$params    = self::params( $request );
		$current   = CF_DB::get_settings();
		$secrets   = CF_DB::secret_setting_keys();
		$sanitized = array();

		foreach ( $current as $key => $current_val ) {
			if ( ! array_key_exists( $key, $params ) ) {
				$sanitized[ $key ] = $current_val;
				continue;
			}
			$raw = $params[ $key ];

			if ( in_array( $key, $secrets, true ) ) {
				$raw = trim( (string) $raw );
				$sanitized[ $key ] = ( false !== strpos( $raw, '•' ) ) ? $current_val : sanitize_text_field( $raw );
				continue;
			}

			switch ( $key ) {
				case 'currency':
					$cur               = strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) $raw ) );
					if ( 3 !== strlen( $cur ) ) {
						return new WP_Error( 'cf_invalid_currency', __( 'Currency must be a 3-letter ISO code such as USD, EUR or GBP.', 'chronoforge-booking' ), array( 'status' => 400 ) );
					}
					$sanitized[ $key ] = $cur;
					break;
				case 'accent_color':
					$hex               = sanitize_hex_color( (string) $raw );
					$sanitized[ $key ] = $hex ? $hex : $current_val;
					break;
				case 'business_email':
					$em                = sanitize_email( (string) $raw );
					$sanitized[ $key ] = is_email( $em ) ? $em : $current_val;
					break;
				case 'paypal_mode':
					$sanitized[ $key ] = ( 'live' === $raw ) ? 'live' : 'sandbox';
					break;
				case 'outgoing_webhook_url':
				case 'customer_portal_url':
				case 'staff_portal_url':
					$sanitized[ $key ] = esc_url_raw( trim( (string) $raw ) );
					break;
				case 'min_lead_minutes':
					$sanitized[ $key ] = min( 60 * 24 * 30, absint( $raw ) );
					break;
				case 'max_advance_days':
					$sanitized[ $key ] = max( 1, min( 730, absint( $raw ) ) );
					break;
				case 'rate_limit_per_hour':
					$sanitized[ $key ] = min( 1000, absint( $raw ) );
					break;
				case 'bank_instructions':
					$sanitized[ $key ] = sanitize_textarea_field( (string) $raw );
					break;
				case 'email_templates':
					$sanitized[ $key ] = CF_Emails::sanitize_templates( $raw );
					break;
				case 'payment_hold_minutes':
					$sanitized[ $key ] = max( 30, min( 1380, absint( $raw ) ) );
					break;
				default:
					$sanitized[ $key ] = ( is_int( $current_val ) || is_bool( $raw ) || in_array( $key, array( 'stripe_enabled', 'paypal_enabled', 'onsite_enabled', 'bank_enabled', 'admin_notifications', 'delete_data_on_uninstall' ), true ) )
						? absint( $raw )
						: sanitize_text_field( (string) $raw );
			}
		}

		if ( '' !== $sanitized['stripe_secret_key'] && ! preg_match( '/^(sk|rk)_(test|live)_/', $sanitized['stripe_secret_key'] ) ) {
			return new WP_Error( 'cf_invalid_key', __( 'The Stripe secret key should start with sk_test_ or sk_live_ (not the publishable pk_ key).', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}
		if ( '' !== $sanitized['stripe_webhook_secret'] && 0 !== strpos( $sanitized['stripe_webhook_secret'], 'whsec_' ) ) {
			return new WP_Error( 'cf_invalid_key', __( 'The Stripe webhook signing secret should start with whsec_.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}

		update_option( 'chronoforge_settings', $sanitized );

		return self::admin_get_settings();
	}
}
