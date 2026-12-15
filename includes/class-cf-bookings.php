<?php
/**
 * ChronoForge Appointment Booking Service
 *
 * Creates appointments (with slot locking, recurring series and payment holds),
 * and exposes lookups used by the customer portal and payment return screens.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Bookings {

	const LOCK_NAME = 'chronoforge_booking_lock';

	/**
	 * Acquire a database-level lock so two customers cannot grab the same slot simultaneously.
	 *
	 * @return bool
	 */
	public static function acquire_lock() {
		global $wpdb;
		return '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $wpdb->prefix . self::LOCK_NAME ) );
	}

	/**
	 * Release the booking lock.
	 */
	public static function release_lock() {
		global $wpdb;
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $wpdb->prefix . self::LOCK_NAME ) );
	}

	/**
	 * Generate a unique short reference code.
	 *
	 * @param string $prefix CF or EV.
	 * @param string $table  Table short name.
	 * @param string $column Column name.
	 * @return string
	 */
	public static function unique_code( $prefix, $table, $column ) {
		global $wpdb;
		$t = CF_DB::table( $table );
		do {
			$code   = $prefix . '-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE {$column} = %s", $code ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} while ( $exists );
		return $code;
	}

	/**
	 * Find a slot matching a requested start time.
	 *
	 * @param array  $avail Result of CF_Availability::get_available_slots().
	 * @param string $time  HH:MM.
	 * @return array|null
	 */
	public static function match_slot( $avail, $time ) {
		foreach ( (array) ( $avail['slots'] ?? array() ) as $slot ) {
			if ( substr( $slot['time'], 0, 5 ) === substr( (string) $time, 0, 5 ) ) {
				return $slot;
			}
		}
		return null;
	}

	/**
	 * Insert or update the customer CRM profile.
	 *
	 * @param array $c Customer fields (first_name, last_name, email, phone, timezone).
	 * @return int Customer ID.
	 */
	public static function upsert_customer( $c ) {
		global $wpdb;
		$t        = CF_DB::table( 'customers' );
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE email = %s", $c['email'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( $existing ) {
			$wpdb->update(
				$t,
				array(
					'first_name'     => $c['first_name'],
					'last_name'      => $c['last_name'],
					'phone'          => $c['phone'] ? $c['phone'] : $existing['phone'],
					'timezone'       => $c['timezone'],
					'total_bookings' => (int) $existing['total_bookings'] + 1,
				),
				array( 'id' => (int) $existing['id'] )
			);
			return (int) $existing['id'];
		}

		$wpdb->insert(
			$t,
			array(
				'wp_user_id'     => get_current_user_id(),
				'first_name'     => $c['first_name'],
				'last_name'      => $c['last_name'],
				'email'          => $c['email'],
				'phone'          => $c['phone'],
				'timezone'       => $c['timezone'],
				'total_bookings' => 1,
				'total_spent'    => 0,
				'portal_token'   => bin2hex( random_bytes( 16 ) ),
			)
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * Sanitize a customer-supplied IANA timezone.
	 *
	 * @param string $tz Timezone.
	 * @return string
	 */
	public static function sanitize_timezone( $tz ) {
		$tz = sanitize_text_field( (string) $tz );
		return in_array( $tz, timezone_identifiers_list(), true ) ? $tz : 'UTC';
	}

	/**
	 * Create an appointment from wizard / admin input.
	 *
	 * @param array $params  Raw request params.
	 * @param array $options { context: public|admin }.
	 * @return array|WP_Error
	 */
	public static function create( $params, $options = array() ) {
		global $wpdb;

		$is_admin = ( 'admin' === ( $options['context'] ?? 'public' ) );

		$service_id   = absint( $params['service_id'] ?? 0 );
		$employee_id  = absint( $params['employee_id'] ?? 0 );
		$location_id  = max( 1, absint( $params['location_id'] ?? 1 ) );
		$booking_date = sanitize_text_field( (string) ( $params['booking_date'] ?? '' ) );
		$start_time   = sanitize_text_field( (string) ( $params['start_time'] ?? '' ) );
		$persons      = max( 1, absint( $params['persons'] ?? 1 ) );
		$extras       = is_array( $params['extras'] ?? null ) ? $params['extras'] : array();
		$coupon_code  = sanitize_text_field( (string) ( $params['coupon_code'] ?? '' ) );
		$pay_mode     = in_array( $params['pay_mode'] ?? 'full', array( 'full', 'deposit' ), true ) ? $params['pay_mode'] : 'full';
		$gateway      = sanitize_key( (string) ( $params['payment_method'] ?? 'onsite' ) );
		$return_url   = esc_url_raw( (string) ( $params['return_url'] ?? '' ) );

		$custom_fields = array();
		foreach ( (array) ( $params['custom_fields'] ?? array() ) as $k => $v ) {
			$custom_fields[ sanitize_key( $k ) ] = sanitize_textarea_field( is_scalar( $v ) ? (string) $v : '' );
		}

		$cin      = is_array( $params['customer'] ?? null ) ? $params['customer'] : array();
		$customer = array(
			'first_name' => sanitize_text_field( (string) ( $cin['first_name'] ?? '' ) ),
			'last_name'  => sanitize_text_field( (string) ( $cin['last_name'] ?? '' ) ),
			'email'      => sanitize_email( (string) ( $cin['email'] ?? '' ) ),
			'phone'      => sanitize_text_field( (string) ( $cin['phone'] ?? '' ) ),
			'timezone'   => self::sanitize_timezone( $cin['timezone'] ?? 'UTC' ),
		);
		$notes = sanitize_textarea_field( (string) ( $cin['notes'] ?? '' ) );

		if ( ! $service_id || '' === $booking_date || '' === $start_time || '' === $customer['first_name'] ) {
			return new WP_Error( 'cf_missing_fields', __( 'Please complete all required service, date, time, and customer fields.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}
		if ( ! is_email( $customer['email'] ) ) {
			return new WP_Error( 'cf_invalid_email', __( 'Please enter a valid email address.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}

		$t_services = CF_DB::table( 'services' );
		$service    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_services} WHERE id = %d AND status = 'active'", $service_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $service ) {
			return new WP_Error( 'cf_invalid_service', __( 'Selected service could not be found.', 'chronoforge-booking' ), array( 'status' => 404 ) );
		}
		if ( $persons > (int) $service['max_capacity'] ) {
			return new WP_Error( 'cf_capacity', sprintf( /* translators: %d: maximum number of people. */ __( 'This service allows at most %d people per booking.', 'chronoforge-booking' ), (int) $service['max_capacity'] ), array( 'status' => 400 ) );
		}

		// Required custom fields.
		$field_defs = json_decode( (string) $service['custom_fields_json'], true );
		foreach ( (array) $field_defs as $def ) {
			if ( ! empty( $def['required'] ) && ! empty( $def['id'] ) && '' === trim( (string) ( $custom_fields[ sanitize_key( $def['id'] ) ] ?? '' ) ) && ! $is_admin ) {
				return new WP_Error( 'cf_custom_field_required', sprintf( /* translators: %s: field label. */ __( '"%s" is required.', 'chronoforge-booking' ), $def['label'] ?? $def['id'] ), array( 'status' => 400 ) );
			}
		}

		$pricing = CF_Payments::calculate_pricing( $service, $extras, $persons, $coupon_code, $pay_mode );

		if ( '' !== $coupon_code && '' === $pricing['coupon_code'] ) {
			$check = CF_Payments::validate_coupon( $coupon_code, $pricing['subtotal'] );
			return new WP_Error( 'cf_coupon_invalid', $check['message'], array( 'status' => 400 ) );
		}

		// Payment method.
		if ( $is_admin ) {
			$gateway = 'onsite';
		} elseif ( $pricing['due_now'] <= 0 ) {
			$gateway = 'free';
		} elseif ( ! CF_Gateways::is_ready( $gateway ) ) {
			return new WP_Error( 'cf_gateway_unavailable', __( 'The selected payment method is not available.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}
		$needs_online_payment = CF_Gateways::is_online( $gateway );

		if ( ! self::acquire_lock() ) {
			return new WP_Error( 'cf_busy', __( 'We are processing many bookings right now. Please try again.', 'chronoforge-booking' ), array( 'status' => 503 ) );
		}

		try {
			$avail = CF_Availability::get_available_slots( $service_id, $booking_date, $employee_id, $extras, $persons, 0, ! $is_admin );
			$slot  = self::match_slot( $avail, $start_time );
			if ( ! $slot ) {
				return new WP_Error( 'cf_slot_taken', __( 'That time slot was just booked or is no longer available. Please pick another time.', 'chronoforge-booking' ), array( 'status' => 409 ) );
			}

			$resolved_emp_id = (int) $slot['employee_id'];
			$total_duration  = (int) $avail['total_duration'];
			$start_sql       = substr( $slot['time'], 0, 5 ) . ':00';
			$end_sql         = $slot['end_time'] . ':00';

			$customer_id  = self::upsert_customer( $customer );
			$booking_code = self::unique_code( 'CF', 'appointments', 'booking_code' );
			$manage_token = bin2hex( random_bytes( 16 ) );
			$status       = $needs_online_payment ? 'pending' : 'confirmed';
			$hold_until   = $needs_online_payment ? CF_Payments::hold_expiry() : null;
			$settings     = CF_DB::get_settings();

			// Recurring series (validated before anything is written).
			$recurring       = is_array( $params['recurring'] ?? null ) ? $params['recurring'] : array();
			$recurring_dates = array();
			$skipped_dates   = array();
			if ( ! empty( $recurring['enabled'] ) && ! empty( $service['allow_recurring'] ) ) {
				$freq  = in_array( $recurring['frequency'] ?? 'weekly', array( 'weekly', 'biweekly', 'monthly' ), true ) ? $recurring['frequency'] : 'weekly';
				$count = min( 12, max( 1, absint( $recurring['count'] ?? 1 ) ) );
				for ( $i = 1; $i < $count; $i++ ) {
					$offset    = ( 'biweekly' === $freq ) ? '+' . ( $i * 14 ) . ' days' : ( ( 'monthly' === $freq ) ? '+' . $i . ' months' : '+' . ( $i * 7 ) . ' days' );
					$next_date = gmdate( 'Y-m-d', strtotime( $booking_date . ' ' . $offset ) );
					$next      = self::match_slot( CF_Availability::get_available_slots( $service_id, $next_date, $resolved_emp_id, $extras, $persons, 0, false ), $start_sql );
					if ( $next ) {
						$recurring_dates[] = $next_date;
					} else {
						$skipped_dates[] = $next_date;
					}
				}
			}
			$group_id = ! empty( $recurring_dates ) ? 'REC-' . $booking_code : '';

			$base_row = array(
				'service_id'         => $service_id,
				'employee_id'        => $resolved_emp_id,
				'customer_id'        => $customer_id,
				'location_id'        => $location_id,
				'start_time'         => $start_sql,
				'end_time'           => $end_sql,
				'duration'           => $total_duration,
				'persons'            => $persons,
				'extras_json'        => wp_json_encode( $pricing['resolved_extras'] ),
				'custom_fields_json' => wp_json_encode( $custom_fields ),
				'customer_timezone'  => $customer['timezone'],
				'recurring_group_id' => $group_id,
				'status'             => $status,
				'hold_expires_at'    => $hold_until,
			);

			$t_appts = CF_DB::table( 'appointments' );
			$wpdb->insert(
				$t_appts,
				array_merge(
					$base_row,
					array(
						'booking_code'    => $booking_code,
						'booking_date'    => $booking_date,
						'coupon_code'     => $pricing['coupon_code'],
						'discount_amount' => $pricing['discount_amount'],
						'total_amount'    => $pricing['total_amount'],
						'deposit_amount'  => $pricing['deposit_amount'],
						'paid_amount'     => 0,
						'payment_method'  => 'free' === $gateway ? 'onsite' : $gateway,
						'payment_status'  => ( 'free' === $gateway ) ? 'paid' : 'pending',
						'notes'           => $notes,
						'manage_token'    => $manage_token,
					)
				)
			);
			$appointment_id = (int) $wpdb->insert_id;
			if ( ! $appointment_id ) {
				return new WP_Error( 'cf_db_error', __( 'Could not save the booking. Please try again.', 'chronoforge-booking' ), array( 'status' => 500 ) );
			}

			// Later occurrences of a recurring series are paid at the venue.
			foreach ( $recurring_dates as $i => $date ) {
				$wpdb->insert(
					$t_appts,
					array_merge(
						$base_row,
						array(
							'booking_code'   => $booking_code . '-R' . ( $i + 2 ),
							'booking_date'   => $date,
							'total_amount'   => $pricing['total_amount'],
							'deposit_amount' => $pricing['total_amount'],
							'payment_method' => 'onsite',
							'payment_status' => 'pending',
							'manage_token'   => bin2hex( random_bytes( 16 ) ),
						)
					)
				);
			}
		} finally {
			self::release_lock();
		}

		if ( ! empty( $pricing['coupon_code'] ) ) {
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . CF_DB::table( 'coupons' ) . ' SET used_count = used_count + 1 WHERE code = %s', $pricing['coupon_code'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		$payment_session = array(
			'mode'    => ( 'free' === $gateway ) ? 'free' : 'onsite',
			'gateway' => $gateway,
		);
		if ( 'free' !== $gateway && ! $needs_online_payment ) {
			$payment_session['instructions'] = CF_Gateways::payment_instructions( $gateway, $booking_code, $pricing['total_amount'] );
		}

		if ( $needs_online_payment ) {
			$wpdb->insert(
				CF_DB::table( 'payments' ),
				array(
					'appointment_id' => $appointment_id,
					'customer_id'    => $customer_id,
					'reference'      => $booking_code,
					'gateway'        => $gateway,
					'amount'         => $pricing['due_now'],
					'currency'       => strtoupper( $settings['currency'] ),
					'payment_type'   => $pricing['pay_mode'],
					'status'         => 'pending',
				)
			);
			$payment_id = (int) $wpdb->insert_id;

			$session = CF_Payments::start_checkout( $payment_id, $return_url );
			if ( is_wp_error( $session ) ) {
				// Do not keep a slot locked for a checkout that never opened.
				CF_Payments::cancel_pending_payment( CF_Payments::get_payment( $payment_id ) );
				return new WP_Error( 'cf_checkout_failed', sprintf( /* translators: %s: gateway error message. */ __( 'We could not start the online payment: %s Please try another payment method.', 'chronoforge-booking' ), $session->get_error_message() ), array( 'status' => 502 ) );
			}
			$payment_session = $session;
		} else {
			CF_Notifications::send_booking_confirmation( $appointment_id );
		}

		CF_Notifications::notify_admin_new_booking( $appointment_id );

		$appt = self::get_by_id( $appointment_id );
		return array_merge(
			self::summary( $appt ),
			array(
				'success'           => true,
				'appointment_id'    => $appointment_id,
				'manage_token'      => $manage_token,
				'pricing'           => $pricing,
				'payment_session'   => $payment_session,
				'recurring_created' => count( $recurring_dates ),
				'recurring_skipped' => $skipped_dates,
			)
		);
	}

	/**
	 * Load an appointment with service/employee/customer names.
	 *
	 * @param int $id Appointment ID.
	 * @return array|null
	 */
	public static function get_by_id( $id ) {
		return self::query_one( 'a.id = %d', absint( $id ) );
	}

	/**
	 * Load an appointment by its manage token.
	 *
	 * @param string $token Manage token.
	 * @return array|null
	 */
	public static function get_by_token( $token ) {
		$token = preg_replace( '/[^a-f0-9]/', '', strtolower( (string) $token ) );
		if ( strlen( $token ) < 32 ) {
			return null;
		}
		return self::query_one( 'a.manage_token = %s', $token );
	}

	/**
	 * Load an appointment by booking code + customer email.
	 *
	 * @param string $code  Booking code.
	 * @param string $email Customer email.
	 * @return array|null
	 */
	public static function get_by_code_and_email( $code, $email ) {
		global $wpdb;
		$row = self::query_one( 'UPPER(a.booking_code) = %s', strtoupper( trim( (string) $code ) ) );
		if ( $row && strtolower( (string) $row['customer_email'] ) === strtolower( trim( (string) $email ) ) ) {
			return $row;
		}
		return null;
	}

	/**
	 * Shared single-row query.
	 *
	 * @param string $where SQL WHERE with one placeholder.
	 * @param mixed  $value Placeholder value.
	 * @return array|null
	 */
	private static function query_one( $where, $value ) {
		global $wpdb;
		$t_a = CF_DB::table( 'appointments' );
		$t_s = CF_DB::table( 'services' );
		$t_e = CF_DB::table( 'employees' );
		$t_c = CF_DB::table( 'customers' );
		$t_l = CF_DB::table( 'locations' );
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT a.*, s.name AS service_name, CONCAT(e.first_name, ' ', e.last_name) AS employee_name,
				        c.first_name, c.last_name, c.email AS customer_email, c.phone AS customer_phone,
				        l.name AS location_name, l.address AS location_address, l.is_virtual, l.meeting_url
				FROM {$t_a} a
				LEFT JOIN {$t_s} s ON a.service_id = s.id
				LEFT JOIN {$t_e} e ON a.employee_id = e.id
				LEFT JOIN {$t_c} c ON a.customer_id = c.id
				LEFT JOIN {$t_l} l ON a.location_id = l.id
				WHERE {$where} LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$value
			),
			ARRAY_A
		);
	}

	/**
	 * Amount of the payment still awaiting the gateway for a pending booking (0 if none).
	 *
	 * @param array $a Appointment row.
	 * @return float
	 */
	public static function pending_payment_amount( $a ) {
		if ( 'pending' !== ( $a['status'] ?? '' ) ) {
			return 0.0;
		}
		$payment = CF_Payments::get_payment_by_reference( (string) $a['booking_code'] );
		return ( $payment && 'pending' === $payment['status'] ) ? (float) $payment['amount'] : 0.0;
	}

	/**
	 * Public-safe summary of an appointment (for receipts and the portal).
	 *
	 * @param array $a Appointment row from query_one().
	 * @return array
	 */
	public static function summary( $a ) {
		if ( ! $a ) {
			return array();
		}
		$location = trim( (string) ( $a['location_name'] ?? '' ) . ( ! empty( $a['location_address'] ) ? ', ' . $a['location_address'] : '' ), ', ' );
		$hours    = CF_DB::get_settings()['min_Cancel_notice_hours'];
		return array(
			'id'              => (int) $a['id'],
			'booking_code'    => $a['booking_code'],
			'service_id'      => (int) $a['service_id'],
			'employee_id'     => (int) $a['employee_id'],
			'service_name'    => $a['service_name'],
			'employee_name'   => $a['employee_name'],
			'location'        => $location,
			'booking_date'    => $a['booking_date'],
			'start_time'      => CF_Availability::minutes_to_label( CF_Availability::time_to_minutes( $a['start_time'] ) ),
			'start_time_24'   => substr( $a['start_time'], 0, 5 ),
			'end_time'        => substr( $a['end_time'], 0, 5 ),
			'duration'        => (int) $a['duration'],
			'persons'         => (int) $a['persons'],
			'status'          => $a['status'],
			'payment_status'  => $a['payment_status'],
			'payment_method'  => $a['payment_method'],
			'total_amount'    => (float) $a['total_amount'],
			'paid_amount'     => (float) $a['paid_amount'],
			'balance_due'     => max( 0, round( (float) $a['total_amount'] - (float) $a['paid_amount'], 2 ) ),
			'payment_due'     => self::pending_payment_amount( $a ),
			'payment_instructions' => CF_Gateways::payment_instructions( (string) $a['payment_method'], (string) $a['booking_code'], max( 0, round( (float) $a['total_amount'] - (float) $a['paid_amount'], 2 ) ) ),
			'hold_expires_at' => $a['hold_expires_at'] ? mysql2date( 'c', $a['hold_expires_at'] . ' +0000' ) : null,
			'can_modify'      => self::can_modify( $a ),
			'notice_hours'    => (int) $hours,
			'calendar_links'  => CF_Notifications::get_calendar_links( $a, $a['service_name'], $a['employee_name'], $location ),
			'ics_content'     => CF_Notifications::generate_ics( $a, $a['service_name'], $a['employee_name'], $location ),
		);
	}

	/**
	 * Whether the customer may still cancel/reschedule (status + notice period).
	 *
	 * @param array $a Appointment row.
	 * @return bool
	 */
	public static function can_modify( $a ) {
		if ( ! in_array( $a['status'], array( 'confirmed', 'pending', 'approved' ), true ) ) {
			return false;
		}
		$hours = absint( CF_DB::get_settings()['min_Cancel_notice_hours'] );
		$start = self::start_timestamp( $a );
		return ( $start - time() ) >= $hours * HOUR_IN_SECONDS;
	}

	/**
	 * Unix timestamp of an appointment start, interpreted in the site timezone.
	 *
	 * @param array $a Appointment row.
	 * @return int
	 */
	public static function start_timestamp( $a ) {
		try {
			$dt = new DateTimeImmutable( $a['booking_date'] . ' ' . $a['start_time'], wp_timezone() );
			return $dt->getTimestamp();
		} catch ( Exception $e ) {
			return 0;
		}
	}

	/**
	 * Cancel an appointment (customer or admin).
	 *
	 * @param array $appt Appointment row.
	 * @return array
	 */
	public static function cancel( $appt ) {
		global $wpdb;
		$wpdb->update(
			CF_DB::table( 'appointments' ),
			array(
				'status'          => 'cancelled',
				'hold_expires_at' => null,
			),
			array( 'id' => (int) $appt['id'] )
		);
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . CF_DB::table( 'payments' ) . " SET status = 'cancelled', updated_at = %s WHERE appointment_id = %d AND status = 'pending'", CF_DB::gmt_now(), (int) $appt['id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		CF_Notifications::send_cancellation( (int) $appt['id'] );
		$notified = CF_Notifications::notify_waitlist( (int) $appt['service_id'], $appt['booking_date'], $appt['start_time'] );

		return array(
			'success'           => true,
			'status'            => 'cancelled',
			'waitlist_notified' => $notified,
			'refund_note'       => (float) $appt['paid_amount'] > 0 ? __( 'Your payment will be refunded according to our cancellation policy.', 'chronoforge-booking' ) : '',
			'message'           => __( 'Your appointment has been cancelled.', 'chronoforge-booking' ),
		);
	}

	/**
	 * Move an appointment to a new date/time if free.
	 *
	 * @param array  $appt     Appointment row.
	 * @param string $new_date YYYY-MM-DD.
	 * @param string $new_time HH:MM.
	 * @return array|WP_Error
	 */
	public static function reschedule( $appt, $new_date, $new_time ) {
		global $wpdb;

		$extras = json_decode( (string) $appt['extras_json'], true );
		if ( ! self::acquire_lock() ) {
			return new WP_Error( 'cf_busy', __( 'Please try again.', 'chronoforge-booking' ), array( 'status' => 503 ) );
		}
		try {
			$avail   = CF_Availability::get_available_slots( (int) $appt['service_id'], $new_date, (int) $appt['employee_id'], is_array( $extras ) ? $extras : array(), (int) $appt['persons'], (int) $appt['id'] );
			$matched = self::match_slot( $avail, $new_time );
			if ( ! $matched ) {
				return new WP_Error( 'cf_slot_unavailable', __( 'The requested new time slot is not available.', 'chronoforge-booking' ), array( 'status' => 409 ) );
			}
			$wpdb->update(
				CF_DB::table( 'appointments' ),
				array(
					'booking_date'  => $new_date,
					'start_time'    => $matched['time'] . ':00',
					'end_time'      => $matched['end_time'] . ':00',
					'reminder_sent' => 0,
				),
				array( 'id' => (int) $appt['id'] )
			);
		} finally {
			self::release_lock();
		}

		CF_Notifications::notify_waitlist( (int) $appt['service_id'], $appt['booking_date'], $appt['start_time'] );
		CF_Notifications::send_booking_confirmation( (int) $appt['id'], 'rescheduled' );

		return array(
			'success'  => true,
			'new_date' => $new_date,
			'new_time' => $matched['label'],
			'message'  => sprintf( /* translators: 1: date, 2: time. */ __( 'Appointment rescheduled to %1$s at %2$s.', 'chronoforge-booking' ), $new_date, $matched['label'] ),
		);
	}
}
