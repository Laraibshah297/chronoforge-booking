<?php
/**
 * ChronoForge Events & Workshop Ticketing Service
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Events {

	/**
	 * Book seats for an event, holding them until payment completes when paying online.
	 *
	 * @param array $params Raw request params.
	 * @return array|WP_Error
	 */
	public static function book( $params ) {
		global $wpdb;

		CF_Payments::expire_stale_holds();

		$event_id   = absint( $params['event_id'] ?? 0 );
		$tickets    = max( 1, min( 20, absint( $params['tickets'] ?? 1 ) ) );
		$name       = sanitize_text_field( (string) ( $params['name'] ?? '' ) );
		$email      = sanitize_email( (string) ( $params['email'] ?? '' ) );
		$phone      = sanitize_text_field( (string) ( $params['phone'] ?? '' ) );
		$gateway    = sanitize_key( (string) ( $params['payment_method'] ?? 'onsite' ) );
		$return_url = esc_url_raw( (string) ( $params['return_url'] ?? '' ) );

		if ( '' === $name || ! is_email( $email ) ) {
			return new WP_Error( 'cf_event_fields', __( 'Please enter the attendee name and a valid email address.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}

		$t_ev  = CF_DB::table( 'events' );
		$event = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_ev} WHERE id = %d", $event_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $event ) {
			return new WP_Error( 'cf_event_not_found', __( 'Event not found.', 'chronoforge-booking' ), array( 'status' => 404 ) );
		}
		if ( ! in_array( $event['status'], array( 'open', 'sold_out' ), true ) || $event['event_date'] < current_time( 'Y-m-d' ) ) {
			return new WP_Error( 'cf_event_closed', __( 'Bookings for this event are closed.', 'chronoforge-booking' ), array( 'status' => 409 ) );
		}

		$total = round( (float) $event['price'] * $tickets, 2 );
		if ( $total <= 0 ) {
			$gateway = 'free';
		} elseif ( ! CF_Gateways::is_ready( $gateway ) ) {
			return new WP_Error( 'cf_gateway_unavailable', __( 'The selected payment method is not available.', 'chronoforge-booking' ), array( 'status' => 400 ) );
		}
		$online = CF_Gateways::is_online( $gateway );

		// Atomic seat reservation — never oversells, even under concurrent requests.
		$reserved = $wpdb->query(
			$wpdb->prepare( "UPDATE {$t_ev} SET booked_count = booked_count + %d WHERE id = %d AND booked_count + %d <= max_capacity", $tickets, $event_id, $tickets ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		if ( ! $reserved ) {
			return new WP_Error( 'cf_event_full', __( 'Not enough remaining seats for this event. Please join the waitlist.', 'chronoforge-booking' ), array( 'status' => 409 ) );
		}
		self::sync_event_status( $event_id );

		$settings     = CF_DB::get_settings();
		$ticket_code  = CF_Bookings::unique_code( 'EV', 'event_bookings', 'ticket_code' );
		$manage_token = bin2hex( random_bytes( 16 ) );
		$t_eb         = CF_DB::table( 'event_bookings' );

		$wpdb->insert(
			$t_eb,
			array(
				'ticket_code'     => $ticket_code,
				'event_id'        => $event_id,
				'attendee_name'   => $name,
				'attendee_email'  => $email,
				'attendee_phone'  => $phone,
				'tickets'         => $tickets,
				'total_amount'    => $total,
				'paid_amount'     => 0,
				'payment_method'  => 'free' === $gateway ? 'onsite' : $gateway,
				'payment_status'  => 'free' === $gateway ? 'paid' : 'pending',
				'status'          => $online ? 'pending' : 'confirmed',
				'manage_token'    => $manage_token,
				'hold_expires_at' => $online ? CF_Payments::hold_expiry() : null,
			)
		);
		$booking_id = (int) $wpdb->insert_id;

		$payment_session = array(
			'mode'    => 'free' === $gateway ? 'free' : 'onsite',
			'gateway' => $gateway,
		);
		if ( 'free' !== $gateway && ! $online ) {
			$payment_session['instructions'] = CF_Gateways::payment_instructions( $gateway, $ticket_code, $total );
		}

		if ( $online ) {
			$wpdb->insert(
				CF_DB::table( 'payments' ),
				array(
					'event_id'         => $event_id,
					'event_booking_id' => $booking_id,
					'customer_id'      => 0,
					'reference'        => $ticket_code,
					'gateway'          => $gateway,
					'amount'           => $total,
					'currency'         => strtoupper( $settings['currency'] ),
					'payment_type'     => 'event_ticket',
					'status'           => 'pending',
				)
			);
			$payment_id = (int) $wpdb->insert_id;
			$session    = CF_Payments::start_checkout( $payment_id, $return_url );
			if ( is_wp_error( $session ) ) {
				self::release_booking( $booking_id, 'cancelled' );
				return new WP_Error( 'cf_checkout_failed', sprintf( /* translators: %s: gateway error message. */ __( 'We could not start the online payment: %s', 'chronoforge-booking' ), $session->get_error_message() ), array( 'status' => 502 ) );
			}
			$payment_session = $session;
		} else {
			CF_Notifications::send_event_ticket_confirmation( $booking_id );
		}

		return array(
			'success'         => true,
			'ticket_code'     => $ticket_code,
			'manage_token'    => $manage_token,
			'event_title'     => $event['title'],
			'event_date'      => $event['event_date'],
			'tickets'         => $tickets,
			'total_price'     => $total,
			'status'          => $online ? 'pending' : 'confirmed',
			'payment_session' => $payment_session,
		);
	}

	/**
	 * Cancel an event booking and give its seats back.
	 *
	 * @param int    $booking_id     Event booking ID.
	 * @param string $payment_status New payment status label (expired|cancelled).
	 * @return bool
	 */
	public static function release_booking( $booking_id, $payment_status = 'cancelled' ) {
		global $wpdb;
		$t_eb    = CF_DB::table( 'event_bookings' );
		$booking = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_eb} WHERE id = %d", absint( $booking_id ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $booking || 'cancelled' === $booking['status'] ) {
			return false;
		}
		$done = $wpdb->query(
			$wpdb->prepare( "UPDATE {$t_eb} SET status = 'cancelled', payment_status = IF(payment_status = 'pending', %s, payment_status), hold_expires_at = NULL WHERE id = %d AND status <> 'cancelled'", $payment_status, (int) $booking['id'] ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		if ( ! $done ) {
			return false;
		}
		$wpdb->query(
			$wpdb->prepare( 'UPDATE ' . CF_DB::table( 'events' ) . ' SET booked_count = GREATEST(booked_count - %d, 0) WHERE id = %d', (int) $booking['tickets'], (int) $booking['event_id'] ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		);
		$wpdb->query(
			$wpdb->prepare( 'UPDATE ' . CF_DB::table( 'payments' ) . " SET status = %s, updated_at = %s WHERE event_booking_id = %d AND status = 'pending'", $payment_status, CF_DB::gmt_now(), (int) $booking['id'] ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		);
		self::sync_event_status( (int) $booking['event_id'] );
		return true;
	}

	/**
	 * Flip an event between open and sold_out based on remaining seats.
	 *
	 * @param int $event_id Event ID.
	 */
	public static function sync_event_status( $event_id ) {
		global $wpdb;
		$t = CF_DB::table( 'events' );
		$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = IF(booked_count >= max_capacity, 'sold_out', 'open') WHERE id = %d AND status IN ('open', 'sold_out')", absint( $event_id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Load an event booking by token.
	 *
	 * @param string $token Manage token.
	 * @return array|null
	 */
	public static function get_by_token( $token ) {
		global $wpdb;
		$token = preg_replace( '/[^a-f0-9]/', '', strtolower( (string) $token ) );
		if ( strlen( $token ) < 32 ) {
			return null;
		}
		$t_eb = CF_DB::table( 'event_bookings' );
		$t_ev = CF_DB::table( 'events' );
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT b.*, e.title AS event_title, e.event_date, e.start_time, e.end_time FROM {$t_eb} b LEFT JOIN {$t_ev} e ON e.id = b.event_id WHERE b.manage_token = %s", $token ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
	}

	/**
	 * Public-safe summary of an event booking.
	 *
	 * @param array $b Booking row from get_by_token().
	 * @return array
	 */
	public static function summary( $b ) {
		return array(
			'ticket_code'     => $b['ticket_code'],
			'event_title'     => $b['event_title'],
			'event_date'      => $b['event_date'],
			'start_time'      => substr( (string) $b['start_time'], 0, 5 ),
			'tickets'         => (int) $b['tickets'],
			'total_price'     => (float) $b['total_amount'],
			'paid_amount'     => (float) $b['paid_amount'],
			'payment_due'     => 'pending' === $b['status'] ? max( 0, round( (float) $b['total_amount'] - (float) $b['paid_amount'], 2 ) ) : 0.0,
			'status'          => $b['status'],
			'payment_status'  => $b['payment_status'],
			'payment_method'  => $b['payment_method'],
			'payment_instructions' => CF_Gateways::payment_instructions( (string) $b['payment_method'], (string) $b['ticket_code'], 'confirmed' === $b['status'] ? max( 0, round( (float) $b['total_amount'] - (float) $b['paid_amount'], 2 ) ) : 0 ),
			'hold_expires_at' => $b['hold_expires_at'] ? mysql2date( 'c', $b['hold_expires_at'] . ' +0000' ) : null,
		);
	}
}
