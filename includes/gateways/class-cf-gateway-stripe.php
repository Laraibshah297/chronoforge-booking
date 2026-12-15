<?php
/**
 * Stripe Checkout gateway (cards, Apple Pay, Google Pay and other methods enabled in Stripe).
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Gateway_Stripe extends CF_Gateway {

	public function id() {
		return 'stripe';
	}

	public function get_title() {
		return __( 'Card', 'chronoforge-booking' );
	}

	public function get_description() {
		return __( 'Visa, Mastercard, Amex, Apple Pay and Google Pay, secured by Stripe', 'chronoforge-booking' );
	}

	public function get_icon() {
		return 'card';
	}

	public function is_online() {
		return true;
	}

	public function supports_refunds() {
		return true;
	}

	public function is_ready() {
		$s = CF_DB::get_settings();
		return ! empty( $s['stripe_enabled'] ) && '' !== trim( (string) $s['stripe_secret_key'] );
	}

	public function start_checkout( $payment, $return_url ) {
		return CF_Payments::create_stripe_checkout_session( $payment, $return_url );
	}

	public function confirm_return( $payment, $query ) {
		$session_id = sanitize_text_field( (string) ( $query['session_id'] ?? '' ) );
		// Never trust the session id from the URL over the one stored for this payment.
		if ( '' === $session_id || $session_id !== $payment['gateway_order_id'] ) {
			$session_id = $payment['gateway_order_id'];
		}
		return CF_Payments::confirm_stripe_session( $session_id );
	}

	public function refund( $payment, $amount ) {
		$res = CF_Payments::stripe_request(
			'POST',
			'/refunds',
			array(
				'payment_intent'       => $payment['transaction_id'],
				'amount'               => CF_Payments::to_minor_units( $amount, $payment['currency'] ),
				'metadata[payment_id]' => (int) $payment['id'],
			),
			'cf-refund-' . $payment['id'] . '-' . wp_generate_password( 8, false )
		);
		return is_wp_error( $res ) ? $res : (string) ( $res['id'] ?? '' );
	}

	public function test_connection() {
		$s   = CF_DB::get_settings();
		$key = trim( (string) $s['stripe_secret_key'] );
		if ( '' === $key ) {
			return array(
				'ok'      => false,
				'message' => __( 'Add your Stripe secret key first.', 'chronoforge-booking' ),
			);
		}
		if ( ! preg_match( '/^(sk|rk)_(test|live)_/', $key ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Stripe secret keys start with sk_test_ or sk_live_.', 'chronoforge-booking' ),
			);
		}
		$res = CF_Payments::stripe_request( 'GET', '/balance' );
		if ( is_wp_error( $res ) ) {
			return array(
				'ok'      => false,
				'message' => $res->get_error_message(),
			);
		}
		$mode = ( false !== strpos( $key, '_live_' ) ) ? 'LIVE' : 'TEST';
		return array(
			'ok'      => true,
			/* translators: %s: TEST or LIVE. */
			'message' => sprintf( __( 'Connected to Stripe in %s mode.', 'chronoforge-booking' ), $mode ),
		);
	}
}
