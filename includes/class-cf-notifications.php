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
			'display'  => 'Every 5 minutes (ChronoForge)',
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
		$summary = $service_name . ( $staff_name ? ' with ' . $staff_name : '' );
		$desc    = 'Booking Code: ' . $appt['booking_code'];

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
		$details = 'Booking Reference: ' . $appt['booking_code'];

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
		$s = CF_DB::get_settings();
		return $s['currency_symbol'] . number_format( (float) $amount, 2 );
	}

	/**
	 * Send an email to a customer/admin. Filterable for HTML templates.
	 *
	 * @param string $to      Recipient.
	 * @param string $subject Subject.
	 * @param string $body    Plain text body.
	 * @param string $type    Template type.
	 * @param array  $context Context.
	 * @return bool
	 */
	private static function mail( $to, $subject, $body, $type, $context = array() ) {
		if ( ! is_email( $to ) ) {
			return false;
		}
		$s       = CF_DB::get_settings();
		$headers = array();
		if ( is_email( $s['business_email'] ) ) {
			$headers[] = 'Reply-To: ' . $s['business_name'] . ' <' . $s['business_email'] . '>';
		}
		$mail = apply_filters(
			'chronoforge_email',
			array(
				'to'      => $to,
				'subject' => $subject,
				'body'    => $body,
				'headers' => $headers,
			),
			$type,
			$context
		);
		return wp_mail( $mail['to'], $mail['subject'], $mail['body'], $mail['headers'] );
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

		$s        = CF_DB::get_settings();
		$titles   = array(
			'confirmed'   => 'Booking Confirmed',
			'rescheduled' => 'Booking Rescheduled',
			'reminder'    => 'Reminder: Your Appointment Tomorrow',
		);
		$headline = $titles[ $type ] ?? $titles['confirmed'];
		$subject  = sprintf( '[%s] %s — %s (%s)', $s['business_name'], $headline, $appt['service_name'], $appt['booking_code'] );
		$time     = CF_Availability::minutes_to_label( CF_Availability::time_to_minutes( $appt['start_time'] ) );
		$balance  = max( 0, (float) $appt['total_amount'] - (float) $appt['paid_amount'] );

		$body  = "Hello {$appt['first_name']},\n\n";
		$body .= ( 'reminder' === $type ) ? "This is a friendly reminder of your upcoming appointment.\n\n" : "Your appointment with {$s['business_name']} is {$type}.\n\n";
		$body .= "Booking Code: {$appt['booking_code']}\n";
		$body .= "Service: {$appt['service_name']}\n";
		$body .= "Specialist: {$appt['employee_name']}\n";
		$body .= 'Date: ' . mysql2date( get_option( 'date_format' ), $appt['booking_date'] ) . "\n";
		$body .= "Time: {$time}\n";
		if ( ! empty( $appt['location_name'] ) ) {
			$body .= "Location: {$appt['location_name']}" . ( $appt['location_address'] ? ", {$appt['location_address']}" : '' ) . "\n";
		}
		if ( ! empty( $appt['is_virtual'] ) && ! empty( $appt['meeting_url'] ) ) {
			$body .= "Join online: {$appt['meeting_url']}\n";
		}
		$body .= "\nTotal: " . self::money( $appt['total_amount'] ) . "\n";
		$body .= 'Paid: ' . self::money( $appt['paid_amount'] ) . "\n";
		if ( $balance > 0 ) {
			$body .= 'Balance due at appointment: ' . self::money( $balance ) . "\n";
		}

		$manage = self::manage_url( $appt['manage_token'] );
		$body  .= $manage
			? "\nNeed to reschedule or cancel? {$manage}\n"
			: "\nTo reschedule or cancel, use your booking code {$appt['booking_code']} and this email address on our website.\n";
		$body  .= "\nThank you,\n{$s['business_name']}";

		self::mail( $appt['customer_email'], $subject, $body, 'booking_' . $type, $appt );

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
		$s       = CF_DB::get_settings();
		$subject = sprintf( '[%s] Booking Cancelled — %s (%s)', $s['business_name'], $appt['service_name'], $appt['booking_code'] );
		$body    = "Hello {$appt['first_name']},\n\nYour appointment {$appt['booking_code']} ({$appt['service_name']} on {$appt['booking_date']}) has been cancelled.\n";
		if ( (float) $appt['paid_amount'] > 0 ) {
			$body .= "\nYou paid " . self::money( $appt['paid_amount'] ) . ". Any refund will be processed according to our cancellation policy.\n";
		}
		$body .= "\n— {$s['business_name']}";
		self::mail( $appt['customer_email'], $subject, $body, 'booking_cancelled', $appt );

		if ( ! empty( $s['admin_notifications'] ) ) {
			self::mail( $s['business_email'], sprintf( '[%s] Cancelled: %s', $s['business_name'], $appt['booking_code'] ), "Booking {$appt['booking_code']} for {$appt['first_name']} {$appt['last_name']} on {$appt['booking_date']} was cancelled.", 'admin_cancelled', $appt );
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
		$state = ( 'pending' === $appt['status'] ) ? 'awaiting online payment' : 'confirmed';
		$body  = sprintf(
			"New booking %s (%s)\n\nCustomer: %s %s <%s> %s\nService: %s\nSpecialist: %s\nDate: %s %s\nTotal: %s via %s",
			$appt['booking_code'],
			$state,
			$appt['first_name'],
			$appt['last_name'],
			$appt['customer_email'],
			$appt['customer_phone'],
			$appt['service_name'],
			$appt['employee_name'],
			$appt['booking_date'],
			substr( $appt['start_time'], 0, 5 ),
			self::money( $appt['total_amount'] ),
			$appt['payment_method']
		);
		self::mail( $s['business_email'], sprintf( '[%s] New booking %s', $s['business_name'], $appt['booking_code'] ), $body, 'admin_new_booking', $appt );
	}

	/**
	 * Alert the business that money arrived for a booking that could no longer be honoured.
	 *
	 * @param array      $booking Appointment or event booking row.
	 * @param array|null $payment Payment row.
	 * @param float      $amount  Amount received.
	 */
	public static function notify_admin_payment_needs_review( $booking, $payment, $amount ) {
		$s    = CF_DB::get_settings();
		$ref  = $booking['booking_code'] ?? $booking['ticket_code'] ?? '';
		$body = sprintf(
			"A payment of %s was received for %s after its reservation had expired and the slot/seats were taken by someone else.\n\nPlease contact the customer to rebook, or refund the payment from ChronoForge → Coupons & Payments.",
			self::money( $amount ),
			$ref
		);
		self::mail( $s['business_email'], sprintf( '[%s] Action needed: payment for expired booking %s', $s['business_name'], $ref ), $body, 'admin_payment_review', $booking );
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
		$s       = CF_DB::get_settings();
		$subject = sprintf( '[%s] Your ticket for %s (%s)', $s['business_name'], $b['title'], $b['ticket_code'] );
		$body    = sprintf(
			"Hello %s,\n\nYou're booked!\n\nEvent: %s\nDate: %s\nTime: %s – %s\nTickets: %d\nTicket code: %s\nTotal: %s (%s)\n\nSee you there,\n%s",
			$b['attendee_name'],
			$b['title'],
			mysql2date( get_option( 'date_format' ), $b['event_date'] ),
			substr( $b['start_time'], 0, 5 ),
			substr( $b['end_time'], 0, 5 ),
			(int) $b['tickets'],
			$b['ticket_code'],
			self::money( $b['total_amount'] ),
			'paid' === $b['payment_status'] ? 'paid' : 'pay at the door',
			$s['business_name']
		);
		self::mail( $b['attendee_email'], $subject, $body, 'event_ticket', $b );
		self::dispatch_webhook( 'event.booked', array( 'ticket_code' => $b['ticket_code'], 'event_id' => (int) $b['event_id'], 'tickets' => (int) $b['tickets'] ) );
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

		$settings = CF_DB::get_settings();
		$notified = 0;
		$label    = $freed_time ? CF_Availability::minutes_to_label( CF_Availability::time_to_minutes( $freed_time ) ) : 'A time slot';

		foreach ( $waiting as $row ) {
			$subject = sprintf( '[%s] A Spot Just Opened for %s on %s!', $settings['business_name'], $row['service_name'], $date );
			$msg     = sprintf(
				"Hello %s,\n\nGood news! %s just opened up for %s on %s.\nVisit %s now to claim it before it fills up!\n\n— %s",
				$row['customer_name'],
				$label,
				$row['service_name'],
				$date,
				home_url( '/' ),
				$settings['business_name']
			);

			self::mail( $row['customer_email'], $subject, $msg, 'waitlist', $row );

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
