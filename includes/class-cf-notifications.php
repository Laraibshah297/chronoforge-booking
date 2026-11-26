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
		add_action( 'chronoforge_hourly_cron', array( __CLASS__, 'run_hourly_cron' ) );
	}

	/**
	 * Schedule hourly cron job on activation
	 */
	public static function schedule_cron() {
		if ( ! wp_next_scheduled( 'chronoforge_hourly_cron' ) ) {
			wp_schedule_event( time(), 'hourly', 'chronoforge_hourly_cron' );
		}
	}

	/**
	 * Clear cron job on deactivation
	 */
	public static function clear_cron() {
		wp_clear_scheduled_hook( 'chronoforge_hourly_cron' );
	}

	/**
	 * Generate RFC 5545 iCalendar (.ics) string for an appointment
	 *
	 * @param array $appt         Appointment row.
	 * @param string $service_name Service title.
	 * @param string $staff_name   Employee name.
	 * @param string $location_str Location address.
	 * @return string
	 */
	public static function generate_ics( $appt, $service_name, $staff_name = '', $location_str = '' ) {
		$dt_start = gmdate( 'Ymd\THis\Z', strtotime( $appt['booking_date'] . ' ' . $appt['start_time'] ) );
		$dt_end   = gmdate( 'Ymd\THis\Z', strtotime( $appt['booking_date'] . ' ' . $appt['end_time'] ) );
		$dt_stamp = gmdate( 'Ymd\THis\Z' );
		$uid      = $appt['booking_code'] . '@' . wp_parse_url( home_url(), PHP_URL_HOST );
		$summary  = $service_name . ( $staff_name ? ' with ' . $staff_name : '' );
		$desc     = 'Booking Code: ' . $appt['booking_code'];

		$lines = array(
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//ChronoForge Booking//WordPress//EN',
			'CALSCALE:GREGORIAN',
			'METHOD:PUBLISH',
			'BEGIN:VEVENT',
			'UID:' . $uid,
			'DTSTAMP:' . $dt_stamp,
			'DTSTART:' . $dt_start,
			'DTEND:' . $dt_end,
			'SUMMARY:' . self::escape_ics_text( $summary ),
			'DESCRIPTION:' . self::escape_ics_text( $desc ),
			'LOCATION:' . self::escape_ics_text( $location_str ),
			'STATUS:CONFIRMED',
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
		$text = str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\;', '\,', '\n', '\n' ), (string) $text );
		return $text;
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
		$dt_start = gmdate( 'Ymd\THis\Z', strtotime( $appt['booking_date'] . ' ' . $appt['start_time'] ) );
		$dt_end   = gmdate( 'Ymd\THis\Z', strtotime( $appt['booking_date'] . ' ' . $appt['end_time'] ) );
		$title    = $service_name . ( $staff_name ? ' — ' . $staff_name : '' );
		$details  = 'Booking Reference: ' . $appt['booking_code'];

		$gcal = add_query_arg(
			array(
				'action'   => 'TEMPLATE',
				'text'     => rawurlencode( $title ),
				'dates'    => $dt_start . '/' . $dt_end,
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
				'startdt'  => gmdate( 'Y-m-d\TH:i:s\Z', strtotime( $appt['booking_date'] . ' ' . $appt['start_time'] ) ),
				'enddt'    => gmdate( 'Y-m-d\TH:i:s\Z', strtotime( $appt['booking_date'] . ' ' . $appt['end_time'] ) ),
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
	 * Send confirmation email & trigger outgoing webhook when a booking is created
	 *
	 * @param int $appointment_id Appointment ID.
	 */
	public static function send_booking_confirmation( $appointment_id ) {
		global $wpdb;

		$t_appts     = CF_DB::table( 'appointments' );
		$t_services  = CF_DB::table( 'services' );
		$t_employees = CF_DB::table( 'employees' );
		$t_customers = CF_DB::table( 'customers' );

		$appt = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT a.*, s.name AS service_name,
				        CONCAT(e.first_name, ' ', e.last_name) AS employee_name,
				        c.first_name AS cust_first, c.last_name AS cust_last, c.email AS cust_email, c.phone AS cust_phone
				FROM {$t_appts} a
				LEFT JOIN {$t_services} s ON a.service_id = s.id
				LEFT JOIN {$t_employees} e ON a.employee_id = e.id
				LEFT JOIN {$t_customers} c ON a.customer_id = c.id
				WHERE a.id = %d",
				absint( $appointment_id )
			), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		if ( ! $appt || empty( $appt['cust_email'] ) ) {
			return;
		}

		$settings = CF_DB::get_settings();
		$subject  = sprintf( '[%s] Booking Confirmed — %s (%s)', $settings['business_name'], $appt['service_name'], $appt['booking_code'] );

		$body  = "Hello {$appt['cust_first']},\n\n";
		$body .= "Your appointment has been scheduled with {$settings['business_name']}.\n\n";
		$body .= "Booking Code: {$appt['booking_code']}\n";
		$body .= "Service: {$appt['service_name']}\n";
		$body .= "Specialist: {$appt['employee_name']}\n";
		$body .= "Date: {$appt['booking_date']}\n";
		$body .= "Time: {$appt['start_time']} - {$appt['end_time']}\n";
		$body .= "Total Amount: {$settings['currency_symbol']}{$appt['total_amount']}\n";
		$body .= "Manage / Reschedule Token: {$appt['manage_token']}\n\n";
		$body .= "Thank you,\n{$settings['business_name']}";

		wp_mail( $appt['cust_email'], $subject, $body );

		self::dispatch_webhook( 'booking.created', $appt );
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

		foreach ( $waiting as $row ) {
			$subject = sprintf( '[%s] A Spot Just Opened for %s on %s!', $settings['business_name'], $row['service_name'], $date );
			$msg     = sprintf(
				"Hello %s,\n\nGood news! A time slot (%s) just opened up for %s on %s.\nVisit %s now to claim the slot before it fills up!\n\n— %s",
				$row['customer_name'],
				$freed_time ? $freed_time : 'Available Slot',
				$row['service_name'],
				$date,
				home_url( '/' ),
				$settings['business_name']
			);

			wp_mail( $row['customer_email'], $subject, $msg );

			$wpdb->update(
				$t_waitlist,
				array( 'status' => 'notified' ),
				array( 'id' => (int) $row['id'] ),
				array( '%s' ),
				array( '%d' )
			);
			$notified++;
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

		if ( empty( $webhook_url ) || ! filter_var( $webhook_url, FILTER_VALIDATE_URL ) ) {
			return;
		}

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
	 * Hourly WP-Cron routine: send 24h reminders
	 */
	public static function run_hourly_cron() {
		global $wpdb;

		$t_appts    = CF_DB::table( 'appointments' );
		$tomorrow   = gmdate( 'Y-m-d', strtotime( '+1 day' ) );
		$candidates = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id FROM {$t_appts}
				WHERE booking_date = %s AND status = 'confirmed' AND reminder_sent = 0
				LIMIT 25",
				$tomorrow
			), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		foreach ( $candidates as $row ) {
			self::send_booking_confirmation( (int) $row['id'] );
			$wpdb->update(
				$t_appts,
				array( 'reminder_sent' => 1 ),
				array( 'id' => (int) $row['id'] ),
				array( '%d' ),
				array( '%d' )
			);
		}
	}
}
