<?php
/**
 * ChronoForge Notifications, RFC 5545 .ics Generator, Waitlist Auto-Fill & WP-Cron Engine
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Notifications {

	/**
	 * Hook into WP-Cron
	 */
	public static function init() {
		add_filter( 'cron_schedules', array( __CLASS__, 'add_cron_schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval
		add_action( 'chronoforge_hourly_cron', array( __CLASS__, 'run_hourly_cron' ) );
		add_action( 'chronoforge_hold_cron', array( 'CF_Payments', 'expire_stale_holds' ) );
		self::schedule_cron();
	}

	/**
	 * Register a 5-minute interval used to release expired payment holds.
	 *
	 * @param array $schedules Schedules.
	 * @return array
	 */
	public static function add_cron_schedules( $schedules ) {
		$schedules['chronoforge_five_minutes'] = array(
			'interval' => 5 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 5 minutes (ChronoForge)', 'chronoforge-booking' ),
		);
		return $schedules;
	}

	/**
	 * Schedule cron jobs (idempotent).
	 */
	public static function schedule_cron() {
		if ( ! wp_next_scheduled( 'chronoforge_hourly_cron' ) ) {
			wp_schedule_event( time(), 'hourly', 'chronoforge_hourly_cron' );
		}
		if ( ! wp_next_scheduled( 'chronoforge_hold_cron' ) ) {
			add_filter( 'cron_schedules', array( __CLASS__, 'add_cron_schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval
			wp_schedule_event( time() + 300, 'chronoforge_five_minutes', 'chronoforge_hold_cron' );
		}
	}

	/**
	 * Clear cron jobs on deactivation
	 */
	public static function clear_cron() {
		wp_clear_scheduled_hook( 'chronoforge_hourly_cron' );
		wp_clear_scheduled_hook( 'chronoforge_hold_cron' );
	}

	/**
	 * Convert a site-local date + time to a UTC iCalendar timestamp.
	 *
	 * @param string $date YYYY-MM-DD.
	 * @param string $time HH:MM(:SS).
	 * @param string $fmt  Output format.
	 * @return string
	 */
	public static function local_to_utc( $date, $time, $fmt = 'Ymd\THis\Z' ) {
		try {
			$dt = new DateTimeImmutable( $date . ' ' . $time, wp_timezone() );
			return $dt->setTimezone( new DateTimeZone( 'UTC' ) )->format( $fmt );
		} catch ( Exception $e ) {
			return gmdate( $fmt );
		}
	}

	/**
	 * Generate RFC 5545 iCalendar (.ics) string for an appointment
	 *
	 * @param array  $appt         Appointment row.
	 * @param string $service_name Service title.
	 * @param string $staff_name   Employee name.
	 * @param string $location_str Location address.
	 * @return string
	 */
	public static function generate_ics( $appt, $service_name, $staff_name = '', $location_str = '' ) {
		$uid     = $appt['booking_code'] . '@' . wp_parse_url( home_url(), PHP_URL_HOST );
		/* translators: 1: service name, 2: staff name. */
		$summary = $staff_name ? sprintf( __( '%1$s with %2$s', 'chronoforge-booking' ), $service_name, $staff_name ) : $service_name;
		/* translators: %s: booking code. */
		$desc = sprintf( __( 'Booking code: %s', 'chronoforge-booking' ), $appt['booking_code'] );

		$lines = array(
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//ChronoForge Booking//WordPress//EN',
			'CALSCALE:GREGORIAN',
			'METHOD:PUBLISH',
			'BEGIN:VEVENT',
			'UID:' . $uid,
			'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
			'DTSTART:' . self::local_to_utc( $appt['booking_date'], $appt['start_time'] ),
			'DTEND:' . self::local_to_utc( $appt['booking_date'], $appt['end_time'] ),
			'SUMMARY:' . self::escape_ics_text( $summary ),
			'DESCRIPTION:' . self::escape_ics_text( $desc ),
			'LOCATION:' . self::escape_ics_text( $location_str ),
			'STATUS:' . ( 'cancelled' === ( $appt['status'] ?? '' ) ? 'CANCELLED' : 'CONFIRMED' ),
			'END:VEVENT',
			'END:VCALENDAR',
		);

		return implode( "\r\n", $lines );
	}

	/**
	 * Escape text for RFC 5545 ICS format
	 *
	 * @param string $text Raw string.
	 * @return string
	 */
	private static function escape_ics_text( $text ) {
		return str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\;', '\,', '\n', '\n' ), (string) $text );
	}

	/**
	 * Generate 1-Click Google Calendar & Outlook Calendar URLs
	 *
	 * @param array  $appt         Appointment row.
	 * @param string $service_name Service title.
	 * @param string $staff_name   Employee name.
	 * @param string $location_str Location address.
	 * @return array
	 */
	public static function get_calendar_links( $appt, $service_name, $staff_name = '', $location_str = '' ) {
		$title   = $service_name . ( $staff_name ? ' — ' . $staff_name : '' );
		/* translators: %s: booking code. */
		$details = sprintf( __( 'Booking code: %s', 'chronoforge-booking' ), $appt['booking_code'] );

		$gcal = add_query_arg(
			array(
				'action'   => 'TEMPLATE',
				'text'     => rawurlencode( $title ),
				'dates'    => self::local_to_utc( $appt['booking_date'], $appt['start_time'] ) . '/' . self::local_to_utc( $appt['booking_date'], $appt['end_time'] ),
				'details'  => rawurlencode( $details ),
				'location' => rawurlencode( $location_str ),
			),
			'https://calendar.google.com/calendar/render'
		);

		$outlook = add_query_arg(
			array(
				'path'     => '/calendar/action/compose',
				'rru'      => 'addevent',
				'subject'  => rawurlencode( $title ),
				'startdt'  => self::local_to_utc( $appt['booking_date'], $appt['start_time'], 'Y-m-d\TH:i:s\Z' ),
				'enddt'    => self::local_to_utc( $appt['booking_date'], $appt['end_time'], 'Y-m-d\TH:i:s\Z' ),
				'body'     => rawurlencode( $details ),
				'location' => rawurlencode( $location_str ),
			),
			'https://outlook.live.com/calendar/0/deeplink/compose'
		);

		return array(
			'google'  => $gcal,
			'outlook' => $outlook,
		);
	}

	/**
	 * Self-service link for a booking, if a customer portal page is configured.
	 *
	 * @param string $manage_token Token.
	 * @return string
	 */
	public static function manage_url( $manage_token ) {
		$portal = trim( (string) CF_DB::get_settings()['customer_portal_url'] );
		if ( '' === $portal ) {
			return '';
		}
		return add_query_arg( 'cf_manage', rawurlencode( $manage_token ), $portal );
	}

	/**
	 * Format money with the configured symbol.
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	private static function money( $amount ) {
		return CF_Emails::money( $amount );
	}

	/**
	 * Human label for a payment method id.
	 *
	 * @param string $method Gateway id.
	 * @return string
	 */
	public static function payment_method_label( $method ) {
		$gateway = CF_Gateways::get( (string) $method );
		if ( $gateway ) {
			return $gateway->get_title();
		}
		return 'free' === $method ? __( 'Free', 'chronoforge-booking' ) : (string) $method;
	}

	/**
	 * Placeholder values for an appointment email.
	 *
	 * @param array $appt Appointment row from CF_Bookings::get_by_id().
	 * @return array
	 */
	public static function appointment_vars( $appt ) {
		$time     = CF_Availability::minutes_to_label( CF_Availability::time_to_minutes( $appt['start_time'] ) );
		$end      = CF_Availability::minutes_to_label( CF_Availability::time_to_minutes( $appt['end_time'] ) );
		$date     = mysql2date( get_option( 'date_format' ), $appt['booking_date'] );
		$balance  = max( 0, (float) $appt['total_amount'] - (float) $appt['paid_amount'] );
		$location = trim( (string) ( $appt['location_name'] ?? '' ) . ( ! empty( $appt['location_address'] ) ? ', ' . $appt['location_address'] : '' ), ', ' );
		$meeting  = ( ! empty( $appt['is_virtual'] ) && ! empty( $appt['meeting_url'] ) ) ? $appt['meeting_url'] : '';
		$manage   = self::manage_url( $appt['manage_token'] );
		$method   = self::payment_method_label( $appt['payment_method'] );

		$details = array(
			__( 'Booking code', 'chronoforge-booking' ) => $appt['booking_code'],
			__( 'Service', 'chronoforge-booking' )      => $appt['service_name'],
			__( 'Specialist', 'chronoforge-booking' )   => $appt['employee_name'],
			__( 'Date', 'chronoforge-booking' )         => $date,
			__( 'Time', 'chronoforge-booking' )         => $time . ' – ' . $end,
			__( 'Location', 'chronoforge-booking' )     => $location,
			__( 'Join online', 'chronoforge-booking' )  => $meeting,
			__( 'Total', 'chronoforge-booking' )        => self::money( $appt['total_amount'] ),
			__( 'Paid', 'chronoforge-booking' )         => self::money( $appt['paid_amount'] ),
			__( 'Balance due', 'chronoforge-booking' )  => $balance > 0 ? self::money( $balance ) : '',
		);
		$details_text = '';
		foreach ( $details as $label => $value ) {
			if ( '' !== (string) $value ) {
				$details_text .= $label . ': ' . $value . "\n";
			}
		}

		$instructions = CF_Gateways::payment_instructions( (string) $appt['payment_method'], $appt['booking_code'], $balance );

		return array(
			'first_name'                => $appt['first_name'],
			'customer_name'             => trim( $appt['first_name'] . ' ' . $appt['last_name'] ),
			'customer_email'            => $appt['customer_email'],
			'customer_phone'            => $appt['customer_phone'],
			'booking_code'              => $appt['booking_code'],
			'service'                   => $appt['service_name'],
			'employee'                  => $appt['employee_name'],
			'date'                      => $date,
			'time'                      => $time,
			'end_time'                  => $end,
			'duration'                  => (int) $appt['duration'],
			'location'                  => $location,
			'meeting_url'               => $meeting,
			'total'                     => self::money( $appt['total_amount'] ),
			'paid'                      => self::money( $appt['paid_amount'] ),
			'balance'                   => self::money( $balance ),
			'payment_method'            => $method,
			'payment_instructions'      => $instructions,
			'manage_url'                => $manage,
			'manage_button'             => $manage ? $manage : sprintf(
				/* translators: %s: booking code. */
				__( 'To reschedule or cancel, use your booking code %s and this email address on our website.', 'chronoforge-booking' ),
				$appt['booking_code']
			),
			'manage_button_html'        => $manage
				? CF_Emails::button( $manage, __( 'Reschedule or cancel', 'chronoforge-booking' ) )
				: esc_html(
					sprintf(
						/* translators: %s: booking code. */
						__( 'To reschedule or cancel, use your booking code %s and this email address on our website.', 'chronoforge-booking' ),
						$appt['booking_code']
					)
				),
			'booking_details'           => trim( $details_text ),
			'booking_details_html'      => CF_Emails::details_table( $details ),
			'payment_instructions_html' => '' !== $instructions ? '<div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:12px 14px;">' . nl2br( esc_html( $instructions ) ) . '</div>' : '',
			'booking_state'             => ( 'pending' === $appt['status'] ) ? __( 'awaiting online payment', 'chronoforge-booking' ) : __( 'confirmed', 'chronoforge-booking' ),
			'refund_note'               => (float) $appt['paid_amount'] > 0
				? sprintf(
					/* translators: %s: amount paid. */
					__( 'You paid %s. Any refund will be processed according to our cancellation policy.', 'chronoforge-booking' ),
					self::money( $appt['paid_amount'] )
				)
				: '',
		);
	}

	/**
	 * Send confirmation (or reschedule / reminder) email & trigger outgoing webhook.
	 *
	 * @param int    $appointment_id Appointment ID.
	 * @param string $type           confirmed|rescheduled|reminder.
	 */
	public static function send_booking_confirmation( $appointment_id, $type = 'confirmed' ) {
		$appt = CF_Bookings::get_by_id( $appointment_id );
		if ( ! $appt || empty( $appt['customer_email'] ) ) {
			return;
		}
		$type     = in_array( $type, array( 'confirmed', 'rescheduled', 'reminder' ), true ) ? $type : 'confirmed';
		$location = trim( (string) ( $appt['location_name'] ?? '' ) . ( ! empty( $appt['location_address'] ) ? ', ' . $appt['location_address'] : '' ), ', ' );
		$ics      = self::generate_ics( $appt, $appt['service_name'], $appt['employee_name'], $location );

		CF_Emails::send( $appt['customer_email'], 'customer_' . $type, self::appointment_vars( $appt ), $appt, array( $appt['booking_code'] . '.ics' => $ics ) );

		if ( 'reminder' !== $type ) {
			self::dispatch_webhook( 'booking.' . $type, CF_Bookings::summary( $appt ) );
		}
	}

	/**
	 * Send a cancellation email.
	 *
	 * @param int $appointment_id Appointment ID.
	 */
	public static function send_cancellation( $appointment_id ) {
		$appt = CF_Bookings::get_by_id( $appointment_id );
		if ( ! $appt ) {
			return;
		}
		$s    = CF_DB::get_settings();
		$vars = self::appointment_vars( $appt );
		CF_Emails::send( $appt['customer_email'], 'customer_cancelled', $vars, $appt );

		if ( ! empty( $s['admin_notifications'] ) ) {
			CF_Emails::send( $s['business_email'], 'admin_cancelled', $vars, $appt );
		}
		self::dispatch_webhook( 'booking.cancelled', CF_Bookings::summary( $appt ) );
	}

	/**
	 * Notify the business of a new booking.
	 *
	 * @param int $appointment_id Appointment ID.
	 */
	public static function notify_admin_new_booking( $appointment_id ) {
		$s = CF_DB::get_settings();
		if ( empty( $s['admin_notifications'] ) ) {
			return;
		}
		$appt = CF_Bookings::get_by_id( $appointment_id );
		if ( ! $appt ) {
			return;
		}
		CF_Emails::send( $s['business_email'], 'admin_new_booking', self::appointment_vars( $appt ), $appt );
	}

	/**
	 * Alert the business that money arrived for a booking that could no longer be honoured.
	 *
	 * @param array      $booking Appointment or event booking row.
	 * @param array|null $payment Payment row.
	 * @param float      $amount  Amount received.
	 */
	public static function notify_admin_payment_needs_review( $booking, $payment, $amount ) {
		$s   = CF_DB::get_settings();
		$ref = $booking['booking_code'] ?? $booking['ticket_code'] ?? '';
		CF_Emails::send(
			$s['business_email'],
			'admin_payment_review',
			array(
				'booking_code' => $ref,
				'amount'       => self::money( $amount ),
			),
			$booking
		);
	}

	/**
	 * Send an event ticket confirmation.
	 *
	 * @param int $event_booking_id Event booking ID.
	 */
	public static function send_event_ticket_confirmation( $event_booking_id ) {
		global $wpdb;
		$t_eb = CF_DB::table( 'event_bookings' );
		$t_ev = CF_DB::table( 'events' );
		$b    = $wpdb->get_row( $wpdb->prepare( "SELECT b.*, e.title, e.event_date, e.start_time, e.end_time FROM {$t_eb} b LEFT JOIN {$t_ev} e ON e.id = b.event_id WHERE b.id = %d", absint( $event_booking_id ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $b ) {
			return;
		}
		$due          = max( 0, (float) $b['total_amount'] - (float) $b['paid_amount'] );
		$instructions = CF_Gateways::payment_instructions( (string) $b['payment_method'], $b['ticket_code'], $due );
		CF_Emails::send(
			$b['attendee_email'],
			'event_ticket',
			array(
				'customer_name'             => $b['attendee_name'],
				'first_name'                => $b['attendee_name'],
				'event'                     => $b['title'],
				'date'                      => mysql2date( get_option( 'date_format' ), $b['event_date'] ),
				'time'                      => CF_Availability::minutes_to_label( CF_Availability::time_to_minutes( $b['start_time'] ) ),
				'end_time'                  => CF_Availability::minutes_to_label( CF_Availability::time_to_minutes( $b['end_time'] ) ),
				'tickets'                   => (int) $b['tickets'],
				'ticket_code'               => $b['ticket_code'],
				'booking_code'              => $b['ticket_code'],
				'total'                     => self::money( $b['total_amount'] ),
				'payment_state'             => 'paid' === $b['payment_status'] ? __( 'paid', 'chronoforge-booking' ) : __( 'pay at the door', 'chronoforge-booking' ),
				'payment_instructions'      => $instructions,
				'payment_instructions_html' => '' !== $instructions ? '<div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:12px 14px;">' . nl2br( esc_html( $instructions ) ) . '</div>' : '',
			),
			$b
		);
		self::dispatch_webhook(
			'event.booked',
			array(
				'ticket_code' => $b['ticket_code'],
				'event_id'    => (int) $b['event_id'],
				'tickets'     => (int) $b['tickets'],
			)
		);
	}

	/**
	 * Smart Waitlist Auto-Fill Agent: notify waitlisted customers when a slot opens up
	 *
	 * @param int    $service_id Service ID.
	 * @param string $date       Date YYYY-MM-DD.
	 * @param string $freed_time Time HH:MM:SS.
	 * @return int Number of waitlisted customers notified.
	 */
	public static function notify_waitlist( $service_id, $date, $freed_time = '' ) {
		global $wpdb;

		$t_waitlist = CF_DB::table( 'waitlist' );
		$t_services = CF_DB::table( 'services' );

		$waiting = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT w.*, s.name AS service_name
				FROM {$t_waitlist} w
				LEFT JOIN {$t_services} s ON w.service_id = s.id
				WHERE w.service_id = %d AND w.desired_date = %s AND w.status = 'waiting'
				ORDER BY w.created_at ASC
				LIMIT 3",
				absint( $service_id ),
				$date
			), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		if ( empty( $waiting ) ) {
			return 0;
		}

		$notified = 0;
		$label    = $freed_time ? CF_Availability::minutes_to_label( CF_Availability::time_to_minutes( $freed_time ) ) : __( 'A time slot', 'chronoforge-booking' );

		foreach ( $waiting as $row ) {
			CF_Emails::send(
				$row['customer_email'],
				'waitlist',
				array(
					'customer_name' => $row['customer_name'],
					'first_name'    => $row['customer_name'],
					'service'       => $row['service_name'],
					'date'          => mysql2date( get_option( 'date_format' ), $date ),
					'time'          => $label,
					'booking_url'   => home_url( '/' ),
				),
				$row
			);

			$wpdb->update(
				$t_waitlist,
				array( 'status' => 'notified' ),
				array( 'id' => (int) $row['id'] ),
				array( '%s' ),
				array( '%d' )
			);
			++$notified;
		}

		return $notified;
	}

	/**
	 * Dispatch outgoing webhook to n8n / Zapier / Make if configured
	 *
	 * @param string $event_name Event type.
	 * @param array  $payload    Data payload.
	 */
	public static function dispatch_webhook( $event_name, $payload ) {
		$settings    = CF_DB::get_settings();
		$webhook_url = trim( (string) ( $settings['outgoing_webhook_url'] ?? '' ) );

		if ( empty( $webhook_url ) || ! wp_http_validate_url( $webhook_url ) ) {
			return;
		}

		// Never leak calendar blobs or tokens to third parties.
		unset( $payload['ics_content'], $payload['manage_token'] );

		wp_remote_post(
			$webhook_url,
			array(
				'timeout'  => 5,
				'blocking' => false,
				'headers'  => array( 'Content-Type' => 'application/json' ),
				'body'     => wp_json_encode(
					array(
						'event'     => $event_name,
						'timestamp' => current_time( 'mysql' ),
						'data'      => $payload,
					)
				),
			)
		);
	}

	/**
	 * Hourly WP-Cron routine: release stale holds, send 24h reminders.
	 */
	public static function run_hourly_cron() {
		global $wpdb;

		CF_Payments::expire_stale_holds();

		$t_appts    = CF_DB::table( 'appointments' );
		$tomorrow   = wp_date( 'Y-m-d', time() + DAY_IN_SECONDS );
		$candidates = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id FROM {$t_appts}
				WHERE booking_date = %s AND status = 'confirmed' AND reminder_sent = 0
				LIMIT 50",
				$tomorrow
			), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		foreach ( $candidates as $row ) {
			$wpdb->update(
				$t_appts,
				array( 'reminder_sent' => 1 ),
				array( 'id' => (int) $row['id'] ),
				array( '%d' ),
				array( '%d' )
			);
			self::send_booking_confirmation( (int) $row['id'], 'reminder' );
		}
	}
}
