<?php
/**
 * PayPal Orders v2 gateway (PayPal balance, Pay Later and cards through PayPal).
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Gateway_PayPal extends CF_Gateway {

	public function id() {
		return 'paypal';
	}

	public function get_title() {
		return __( 'PayPal', 'chronoforge-booking' );
	}

	public function get_description() {
		return __( 'Pay with your PayPal account or Pay Later', 'chronoforge-booking' );
	}

	public function get_icon() {
		return 'paypal';
	}

	public function is_online() {
		return true;
	}

	public function supports_refunds() {
		return true;
	}

	public function is_ready() {
		$s = CF_DB::get_settings();
		return ! empty( $s['paypal_enabled'] ) && '' !== trim( (string) $s['paypal_client_id'] ) && '' !== trim( (string) $s['paypal_client_secret'] );
	}

	public function start_checkout( $payment, $return_url ) {
		return CF_Payments::create_paypal_order( $payment, $return_url );
	}

	public function confirm_return( $payment, $query ) {
		$order_id = sanitize_text_field( (string) ( $query['token'] ?? '' ) );
		if ( '' === $order_id || $order_id !== $payment['gateway_order_id'] ) {
			return new WP_Error( 'cf_paypal_mismatch', __( 'PayPal order mismatch.', 'chronoforge-booking' ) );
		}
		return CF_Payments::capture_paypal_order( $order_id );
	}

	public function refund( $payment, $amount ) {
		$res = CF_Payments::paypal_request(
			'POST',
			'/v2/payments/captures/' . rawurlencode( $payment['transaction_id'] ) . '/refund',
			array(
				'amount' => array(
					'value'         => CF_Payments::paypal_amount( $amount, $payment['currency'] ),
					'currency_code' => strtoupper( $payment['currency'] ),
				),
			),
			array( 'PayPal-Request-Id' => 'cf-refund-' . $payment['id'] . '-' . wp_generate_password( 8, false ) )
		);
		return is_wp_error( $res ) ? $res : (string) ( $res['id'] ?? '' );
	}

	public function test_connection() {
		$s = CF_DB::get_settings();
		CF_Payments::forget_paypal_token();
		$token = CF_Payments::paypal_access_token();
		if ( is_wp_error( $token ) ) {
			return array(
				'ok'      => false,
				'message' => $token->get_error_message(),
			);
		}
		return array(
			'ok'      => true,
			/* translators: %s: SANDBOX or LIVE. */
			'message' => sprintf( __( 'Connected to PayPal (%s).', 'chronoforge-booking' ), 'live' === $s['paypal_mode'] ? 'LIVE' : 'SANDBOX' ),
		);
	}
}
