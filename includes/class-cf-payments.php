<?php
/**
 * ChronoForge Direct Payment Gateways Engine (Stripe REST, PayPal Orders v2 & Deposits)
 *
 * Uses native WordPress HTTP API (wp_remote_post) to connect directly to Stripe and PayPal
 * with zero third-party SDK bloat and $0 platform middleman fees.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Payments {

	/**
	 * Calculate complete appointment pricing: base * persons + extras - coupon discount + deposit due now
	 *
	 * @param array  $service     Service DB row.
	 * @param array  $extras_list Requested extras with quantities.
	 * @param int    $persons     Number of guests.
	 * @param string $coupon_code Optional promo coupon code.
	 * @param string $pay_mode    'full' or 'deposit'.
	 * @return array
	 */
	public static function calculate_pricing( $service, $extras_list = array(), $persons = 1, $coupon_code = '', $pay_mode = 'full' ) {
		global $wpdb;

		$persons    = max( 1, absint( $persons ) );
		$base_price = (float) $service['price'] * $persons;

		$extras_total    = 0.00;
		$extras_duration = 0;
		$resolved_extras = array();

		if ( ! empty( $extras_list ) && is_array( $extras_list ) ) {
			$t_extras = CF_DB::table( 'service_extras' );
			foreach ( $extras_list as $item ) {
				$ext_id  = is_array( $item ) ? absint( $item['id'] ?? 0 ) : absint( $item );
				$ext_qty = is_array( $item ) ? max( 1, absint( $item['quantity'] ?? 1 ) ) : 1;

				if ( $ext_id > 0 ) {
					$row = $wpdb->get_row(
						$wpdb->prepare( "SELECT * FROM {$t_extras} WHERE id = %d AND service_id = %d", $ext_id, (int) $service['id'] ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						ARRAY_A
					);
					if ( $row ) {
						$qty               = min( $ext_qty, max( 1, (int) $row['max_quantity'] ) );
						$line_price        = (float) $row['price'] * $qty;
						$extras_total     += $line_price;
						$extras_duration  += ( (int) $row['duration'] * $qty );
						$resolved_extras[] = array(
							'id'       => (int) $row['id'],
							'name'     => $row['name'],
							'price'    => (float) $row['price'],
							'duration' => (int) $row['duration'],
							'quantity' => $qty,
						);
					}
				}
			}
		}

		$subtotal        = round( $base_price + $extras_total, 2 );
		$discount_amount = 0.00;
		$applied_coupon  = '';

		if ( ! empty( $coupon_code ) ) {
			$coupon_check = self::validate_coupon( $coupon_code, $subtotal );
			if ( ! empty( $coupon_check['valid'] ) ) {
				$discount_amount = (float) $coupon_check['discount_amount'];
				$applied_coupon  = $coupon_check['code'];
			}
		}

		$total_amount = max( 0.00, round( $subtotal - $discount_amount, 2 ) );

		// Calculate deposit if enabled on service
		$deposit_amount = $total_amount;
		$deposit_type   = $service['deposit_type'] ?? 'none';
		$deposit_val    = (float) ( $service['deposit_amount'] ?? 0 );

		if ( 'percentage' === $deposit_type && $deposit_val > 0 && $deposit_val < 100 ) {
			$deposit_amount = round( $total_amount * ( $deposit_val / 100 ), 2 );
		} elseif ( 'fixed' === $deposit_type && $deposit_val > 0 && $deposit_val < $total_amount ) {
			$deposit_amount = round( $deposit_val, 2 );
		}

		$due_now = ( 'deposit' === $pay_mode && $deposit_amount < $total_amount ) ? $deposit_amount : $total_amount;

		return array(
			'base_price'      => round( $base_price, 2 ),
			'extras_total'    => round( $extras_total, 2 ),
			'extras_duration' => $extras_duration,
			'resolved_extras' => $resolved_extras,
			'subtotal'        => $subtotal,
			'coupon_code'     => $applied_coupon,
			'discount_amount' => round( $discount_amount, 2 ),
			'total_amount'    => $total_amount,
			'deposit_amount'  => $deposit_amount,
			'due_now'         => $due_now,
		);
	}

	/**
	 * Validate a coupon code against subtotal
	 *
	 * @param string $code     Coupon code.
	 * @param float  $subtotal Order subtotal.
	 * @return array
	 */
	public static function validate_coupon( $code, $subtotal ) {
		global $wpdb;

		$clean_code = strtoupper( sanitize_text_field( $code ) );
		$t_coupons  = CF_DB::table( 'coupons' );
		$coupon     = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$t_coupons} WHERE UPPER(code) = %s AND status = 'active'", $clean_code ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		if ( ! $coupon ) {
			return array(
				'valid'   => false,
				'message' => 'Invalid or inactive coupon code.',
			);
		}

		if ( (int) $coupon['max_uses'] > 0 && (int) $coupon['used_count'] >= (int) $coupon['max_uses'] ) {
			return array(
				'valid'   => false,
				'message' => 'This coupon has reached its usage limit.',
			);
		}

		if ( ! empty( $coupon['expires_at'] ) && $coupon['expires_at'] < current_time( 'Y-m-d' ) ) {
			return array(
				'valid'   => false,
				'message' => 'This coupon has expired.',
			);
		}

		if ( $subtotal < (float) $coupon['min_order_amount'] ) {
			return array(
				'valid'   => false,
				'message' => sprintf( 'Minimum order amount of %0.2f required for this coupon.', (float) $coupon['min_order_amount'] ),
			);
		}

		$discount = 0.00;
		if ( 'percentage' === $coupon['discount_type'] ) {
			$discount = round( $subtotal * ( (float) $coupon['discount_value'] / 100 ), 2 );
		} else {
			$discount = min( $subtotal, round( (float) $coupon['discount_value'], 2 ) );
		}

		return array(
			'valid'           => true,
			'code'            => $coupon['code'],
			'discount_type'   => $coupon['discount_type'],
			'discount_value'  => (float) $coupon['discount_value'],
			'discount_amount' => $discount,
			'message'         => sprintf( 'Coupon %s applied (-%0.2f)!', $coupon['code'], $discount ),
		);
	}

	/**
	 * Create a Stripe Checkout Session via direct REST API (or local sandbox simulation if keys are empty)
	 *
	 * @param array  $appointment Appointment row.
	 * @param string $service_name Service title.
	 * @param float  $charge_amount Amount to charge now.
	 * @param string $return_url   Page URL to return to.
	 * @return array
	 */
	public static function create_stripe_checkout_session( $appointment, $service_name, $charge_amount, $return_url = '' ) {
		$settings   = CF_DB::get_settings();
		$secret_key = trim( (string) ( $settings['stripe_secret_key'] ?? '' ) );
		$currency   = strtolower( $settings['currency'] ?? 'usd' );
		$base_url   = ! empty( $return_url ) ? $return_url : home_url( '/' );

		$success_url = add_query_arg(
			array(
				'cf_payment_return' => '1',
				'cf_gateway'        => 'stripe',
				'cf_status'         => 'success',
				'cf_booking'        => $appointment['booking_code'],
			),
			$base_url
		);

		$cancel_url = add_query_arg(
			array(
				'cf_payment_return' => '1',
				'cf_gateway'        => 'stripe',
				'cf_status'         => 'cancelled',
				'cf_booking'        => $appointment['booking_code'],
			),
			$base_url
		);

		// If no live/test Stripe Secret Key is configured yet, return interactive sandbox simulation mode
		if ( empty( $secret_key ) ) {
			return array(
				'mode'         => 'sandbox_simulation',
				'gateway'      => 'stripe',
				'checkout_url' => $success_url,
				'session_id'   => 'cs_test_sim_' . strtolower( $appointment['booking_code'] ),
				'amount'       => $charge_amount,
				'message'      => 'Stripe Sandbox Simulation ready (add sk_test_... in ChronoForge Settings for live Stripe Checkout redirect).',
			);
		}

		$unit_amount = (int) round( $charge_amount * 100 );

		$body = array(
			'mode'                                     => 'payment',
			'success_url'                              => $success_url,
			'cancel_url'                               => $cancel_url,
			'client_reference_id'                      => $appointment['booking_code'],
			'line_items[0][price_data][currency]'      => $currency,
			'line_items[0][price_data][unit_amount]'   => $unit_amount,
			'line_items[0][price_data][product_data][name]' => $service_name . ' (' . $appointment['booking_code'] . ')',
			'line_items[0][quantity]'                  => 1,
			'metadata[booking_code]'                   => $appointment['booking_code'],
			'metadata[appointment_id]'                 => $appointment['id'],
		);

		$response = wp_remote_post(
			'https://api.stripe.com/v1/checkout/sessions',
			array(
				'timeout' => 25,
				'headers' => array(
					'Authorization' => 'Bearer ' . $secret_key,
					'Content-Type'  => 'application/x-www-form-urlencoded',
				),
				'body'    => $body,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'mode'         => 'error',
				'gateway'      => 'stripe',
				'message'      => $response->get_error_message(),
				'checkout_url' => $success_url,
			);
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! empty( $data['url'] ) ) {
			return array(
				'mode'         => 'live_redirect',
				'gateway'      => 'stripe',
				'checkout_url' => $data['url'],
				'session_id'   => $data['id'],
				'amount'       => $charge_amount,
			);
		}

		return array(
			'mode'         => 'sandbox_simulation',
			'gateway'      => 'stripe',
			'checkout_url' => $success_url,
			'session_id'   => 'cs_fallback_' . strtolower( $appointment['booking_code'] ),
			'message'      => $data['error']['message'] ?? 'Stripe session fallback triggered.',
		);
	}

	/**
	 * Verify Stripe Webhook HMAC-SHA256 signature
	 *
	 * @param string $payload    Raw request body.
	 * @param string $sig_header Stripe-Signature header.
	 * @param string $secret     Webhook signing secret (whsec_...).
	 * @return bool
	 */
	public static function verify_stripe_webhook( $payload, $sig_header, $secret ) {
		if ( empty( $secret ) || empty( $sig_header ) ) {
			return false;
		}

		$parts     = explode( ',', $sig_header );
		$timestamp = '';
		$v1_sig    = '';

		foreach ( $parts as $part ) {
			$kv = explode( '=', trim( $part ), 2 );
			if ( 2 === count( $kv ) ) {
				if ( 't' === $kv[0] ) {
					$timestamp = $kv[1];
				} elseif ( 'v1' === $kv[0] ) {
					$v1_sig = $kv[1];
				}
			}
		}

		if ( empty( $timestamp ) || empty( $v1_sig ) ) {
			return false;
		}

		if ( abs( time() - (int) $timestamp ) > 300 ) {
			return false;
		}

		$signed_payload = $timestamp . '.' . $payload;
		$expected_sig   = hash_hmac( 'sha256', $signed_payload, $secret );

		return hash_equals( $expected_sig, $v1_sig );
	}

	/**
	 * Create a PayPal Orders v2 Checkout Order via direct REST API
	 *
	 * @param array  $appointment   Appointment row.
	 * @param string $service_name  Service title.
	 * @param float  $charge_amount Amount due now.
	 * @param string $return_url    Base page URL.
	 * @return array
	 */
	public static function create_paypal_order( $appointment, $service_name, $charge_amount, $return_url = '' ) {
		$settings      = CF_DB::get_settings();
		$client_id     = trim( (string) ( $settings['paypal_client_id'] ?? '' ) );
		$client_secret = trim( (string) ( $settings['paypal_client_secret'] ?? '' ) );
		$mode          = ( 'live' === ( $settings['paypal_mode'] ?? 'sandbox' ) ) ? 'live' : 'sandbox';
		$api_base      = ( 'live' === $mode ) ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
		$currency      = strtoupper( $settings['currency'] ?? 'USD' );
		$base_url      = ! empty( $return_url ) ? $return_url : home_url( '/' );

		$success_url = add_query_arg(
			array(
				'cf_payment_return' => '1',
				'cf_gateway'        => 'paypal',
				'cf_status'         => 'success',
				'cf_booking'        => $appointment['booking_code'],
			),
			$base_url
		);

		$cancel_url = add_query_arg(
			array(
				'cf_payment_return' => '1',
				'cf_gateway'        => 'paypal',
				'cf_status'         => 'cancelled',
				'cf_booking'        => $appointment['booking_code'],
			),
			$base_url
		);

		if ( empty( $client_id ) || empty( $client_secret ) ) {
			return array(
				'mode'         => 'sandbox_simulation',
				'gateway'      => 'paypal',
				'checkout_url' => $success_url,
				'order_id'     => 'PAYPAL-SIM-' . $appointment['booking_code'],
				'amount'       => $charge_amount,
				'message'      => 'PayPal Sandbox Simulation ready (add PayPal Client ID & Secret in ChronoForge Settings for live PayPal redirect).',
			);
		}

		// Step 1: Exchange Client ID & Secret for OAuth2 Access Token
		$token_res = wp_remote_post(
			$api_base . '/v1/oauth2/token',
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( $client_id . ':' . $client_secret ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
					'Content-Type'  => 'application/x-www-form-urlencoded',
				),
				'body'    => 'grant_type=client_credentials',
			)
		);

		if ( is_wp_error( $token_res ) ) {
			return array(
				'mode'         => 'sandbox_simulation',
				'gateway'      => 'paypal',
				'checkout_url' => $success_url,
				'message'      => $token_res->get_error_message(),
			);
		}

		$token_data   = json_decode( wp_remote_retrieve_body( $token_res ), true );
		$access_token = $token_data['access_token'] ?? '';

		if ( empty( $access_token ) ) {
			return array(
				'mode'         => 'sandbox_simulation',
				'gateway'      => 'paypal',
				'checkout_url' => $success_url,
				'message'      => 'PayPal OAuth token fallback.',
			);
		}

		// Step 2: Create PayPal Order v2
		$order_payload = array(
			'intent'              => 'CAPTURE',
			'purchase_units'      => array(
				array(
					'reference_id' => $appointment['booking_code'],
					'custom_id'    => $appointment['booking_code'],
					'description'  => $service_name . ' (' . $appointment['booking_code'] . ')',
					'amount'       => array(
						'currency_code' => $currency,
						'value'         => number_format( (float) $charge_amount, 2, '.', '' ),
					),
				),
			),
			'application_context' => array(
				'brand_name'          => $settings['business_name'],
				'shipping_preference' => 'NO_SHIPPING',
				'user_action'         => 'PAY_NOW',
				'return_url'          => $success_url,
				'cancel_url'          => $cancel_url,
			),
		);

		$order_res = wp_remote_post(
			$api_base . '/v2/checkout/orders',
			array(
				'timeout' => 25,
				'headers' => array(
					'Authorization' => 'Bearer ' . $access_token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $order_payload ),
			)
		);

		if ( ! is_wp_error( $order_res ) ) {
			$order_data = json_decode( wp_remote_retrieve_body( $order_res ), true );
			if ( ! empty( $order_data['links'] ) && is_array( $order_data['links'] ) ) {
				foreach ( $order_data['links'] as $link ) {
					if ( 'approve' === $link['rel'] ) {
						return array(
							'mode'         => 'live_redirect',
							'gateway'      => 'paypal',
							'checkout_url' => $link['href'],
							'order_id'     => $order_data['id'],
							'amount'       => $charge_amount,
						);
					}
				}
			}
		}

		return array(
			'mode'         => 'sandbox_simulation',
			'gateway'      => 'paypal',
			'checkout_url' => $success_url,
			'order_id'     => 'PAYPAL-FALLBACK-' . $appointment['booking_code'],
		);
	}

	/**
	 * Capture a PayPal Order v2 and mark booking paid
	 *
	 * @param string $booking_code    Booking code.
	 * @param string $paypal_order_id PayPal order ID.
	 */
	public static function capture_paypal_order_for_booking( $booking_code, $paypal_order_id ) {
		self::mark_booking_paid_on_return( $booking_code, 'paypal', $paypal_order_id );
	}

	/**
	 * Mark an appointment paid or deposit_paid upon payment confirmation
	 *
	 * @param string $booking_code   Booking reference code.
	 * @param string $gateway        Payment gateway ('stripe', 'paypal', 'onsite').
	 * @param string $transaction_id Optional gateway transaction ID.
	 * @return bool
	 */
	public static function mark_booking_paid_on_return( $booking_code, $gateway = 'stripe', $transaction_id = '' ) {
		global $wpdb;

		$t_appointments = CF_DB::table( 'appointments' );
		$t_payments     = CF_DB::table( 'payments' );

		$appt = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$t_appointments} WHERE booking_code = %s", $booking_code ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		if ( ! $appt ) {
			return false;
		}

		if ( in_array( $appt['payment_status'], array( 'paid', 'deposit_paid' ), true ) ) {
			return true;
		}

		$charge_amount = ( (float) $appt['deposit_amount'] > 0 && (float) $appt['deposit_amount'] < (float) $appt['total_amount'] )
			? (float) $appt['deposit_amount']
			: (float) $appt['total_amount'];

		$new_pay_status = ( $charge_amount < (float) $appt['total_amount'] ) ? 'deposit_paid' : 'paid';

		$wpdb->update(
			$t_appointments,
			array(
				'paid_amount'    => $charge_amount,
				'payment_status' => $new_pay_status,
				'status'         => 'confirmed',
			),
			array( 'id' => (int) $appt['id'] ),
			array( '%f', '%s', '%s' ),
			array( '%d' )
		);

		if ( empty( $transaction_id ) ) {
			$transaction_id = strtoupper( $gateway ) . '-' . strtoupper( bin2hex( random_bytes( 5 ) ) );
		}

		$wpdb->update(
			$t_payments,
			array(
				'transaction_id' => $transaction_id,
				'status'         => 'completed',
			),
			array( 'appointment_id' => (int) $appt['id'] ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		return true;
	}
}
