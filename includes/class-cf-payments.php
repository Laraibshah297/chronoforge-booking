<?php
/**
 * ChronoForge Payments Engine — Stripe Checkout & PayPal Orders v2
 *
 * Talks to Stripe and PayPal directly through the WordPress HTTP API (no SDKs).
 *
 * Lifecycle of a paid booking:
 *  1. The booking is stored as status `pending` with a slot hold (`hold_expires_at`).
 *  2. A Stripe Checkout Session / PayPal Order is created and the customer is redirected to it.
 *  3. On return (or via webhook) the plugin asks Stripe/PayPal for the real payment state,
 *     checks the amount, currency and reference, and only then confirms the booking.
 *  4. Holds that are never paid expire automatically and the slot is released.
 *
 * Nothing on the client side can mark a booking as paid.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Payments {

	const STRIPE_API         = 'https://api.stripe.com/v1';
	const PAYPAL_API_LIVE    = 'https://api-m.paypal.com';
	const PAYPAL_API_SANDBOX = 'https://api-m.sandbox.paypal.com';

	/**
	 * Currencies without minor units on Stripe.
	 *
	 * @var string[]
	 */
	const ZERO_DECIMAL = array( 'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF' );

	/**
	 * Currencies PayPal only accepts as whole numbers.
	 *
	 * @var string[]
	 */
	const PAYPAL_ZERO_DECIMAL = array( 'HUF', 'JPY', 'TWD' );

	// =========================================================================
	// PRICING & COUPONS
	// =========================================================================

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
						$wpdb->prepare( "SELECT * FROM {$t_extras} WHERE id = %d AND service_id = %d AND status = 'active'", $ext_id, (int) $service['id'] ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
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

		// Deposit configured on the service.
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
			'due_now'         => round( $due_now, 2 ),
			'pay_mode'        => ( $due_now < $total_amount ) ? 'deposit' : 'full',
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

		$clean_code = strtoupper( trim( sanitize_text_field( $code ) ) );
		if ( '' === $clean_code ) {
			return array(
				'valid'   => false,
				'message' => 'Please enter a coupon code.',
			);
		}

		$t_coupons = CF_DB::table( 'coupons' );
		$coupon    = $wpdb->get_row(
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

		if ( 'percentage' === $coupon['discount_type'] ) {
			$discount = round( $subtotal * ( min( 100, (float) $coupon['discount_value'] ) / 100 ), 2 );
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

	// =========================================================================
	// GATEWAY CONFIGURATION
	// =========================================================================

	/**
	 * Whether a gateway is switched on AND has the credentials it needs.
	 *
	 * @param string $gateway stripe|paypal|onsite.
	 * @return bool
	 */
	public static function is_gateway_ready( $gateway ) {
		$s = CF_DB::get_settings();
		switch ( $gateway ) {
			case 'stripe':
				return ! empty( $s['stripe_enabled'] ) && '' !== trim( (string) $s['stripe_secret_key'] );
			case 'paypal':
				return ! empty( $s['paypal_enabled'] ) && '' !== trim( (string) $s['paypal_client_id'] ) && '' !== trim( (string) $s['paypal_client_secret'] );
			case 'onsite':
				return ! empty( $s['onsite_enabled'] );
		}
		return false;
	}

	/**
	 * Gateways customers can choose from right now.
	 *
	 * @return string[]
	 */
	public static function available_gateways() {
		return array_values( array_filter( array( 'stripe', 'paypal', 'onsite' ), array( __CLASS__, 'is_gateway_ready' ) ) );
	}

	/**
	 * Stripe API base URL (filterable so tests can point at a local fake server).
	 *
	 * @return string
	 */
	public static function stripe_api_base() {
		return untrailingslashit( apply_filters( 'chronoforge_stripe_api_base', self::STRIPE_API ) );
	}

	/**
	 * PayPal API base URL for the configured mode (filterable).
	 *
	 * @return string
	 */
	public static function paypal_api_base() {
		$s    = CF_DB::get_settings();
		$base = ( 'live' === ( $s['paypal_mode'] ?? 'sandbox' ) ) ? self::PAYPAL_API_LIVE : self::PAYPAL_API_SANDBOX;
		return untrailingslashit( apply_filters( 'chronoforge_paypal_api_base', $base ) );
	}

	/**
	 * Minutes an unpaid booking holds its slot.
	 *
	 * Never shorter than Stripe's 30 minute minimum Checkout Session lifetime, so a session
	 * can never be paid after its slot has been released.
	 *
	 * @return int
	 */
	public static function hold_minutes() {
		$s = CF_DB::get_settings();
		return max( 30, min( 1380, absint( $s['payment_hold_minutes'] ?? 30 ) ) );
	}

	/**
	 * GMT datetime at which a new booking hold expires. A few minutes longer than the
	 * gateway session so a customer paying at the last second is still redirected back in time.
	 *
	 * @return string
	 */
	public static function hold_expiry() {
		return CF_DB::gmt_now( ( self::hold_minutes() + 5 ) * MINUTE_IN_SECONDS );
	}

	/**
	 * Convert an amount to the gateway's smallest currency unit.
	 *
	 * @param float  $amount   Amount.
	 * @param string $currency ISO currency.
	 * @return int
	 */
	public static function to_minor_units( $amount, $currency ) {
		if ( in_array( strtoupper( $currency ), self::ZERO_DECIMAL, true ) ) {
			return (int) round( (float) $amount );
		}
		return (int) round( (float) $amount * 100 );
	}

	/**
	 * Convert from the smallest currency unit back to a decimal amount.
	 *
	 * @param int    $minor    Minor units.
	 * @param string $currency ISO currency.
	 * @return float
	 */
	public static function from_minor_units( $minor, $currency ) {
		if ( in_array( strtoupper( $currency ), self::ZERO_DECIMAL, true ) ) {
			return (float) $minor;
		}
		return round( (int) $minor / 100, 2 );
	}

	/**
	 * Format an amount the way PayPal expects it.
	 *
	 * @param float  $amount   Amount.
	 * @param string $currency ISO currency.
	 * @return string
	 */
	public static function paypal_amount( $amount, $currency ) {
		$decimals = in_array( strtoupper( $currency ), self::PAYPAL_ZERO_DECIMAL, true ) ? 0 : 2;
		return number_format( (float) $amount, $decimals, '.', '' );
	}

	// =========================================================================
	// PAYMENT RECORDS
	// =========================================================================

	/**
	 * Load a payment row.
	 *
	 * @param int $payment_id Payment ID.
	 * @return array|null
	 */
	public static function get_payment( $payment_id ) {
		global $wpdb;
		$t = CF_DB::table( 'payments' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", absint( $payment_id ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Latest payment row for a booking/ticket reference.
	 *
	 * @param string $reference Booking code (CF-…) or ticket code (EV-…).
	 * @return array|null
	 */
	public static function get_payment_by_reference( $reference ) {
		global $wpdb;
		if ( '' === (string) $reference ) {
			return null;
		}
		$t = CF_DB::table( 'payments' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE reference = %s ORDER BY id DESC LIMIT 1", $reference ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Find a payment by gateway order/session ID.
	 *
	 * @param string $order_id Stripe session ID or PayPal order ID.
	 * @return array|null
	 */
	public static function get_payment_by_gateway_order( $order_id ) {
		global $wpdb;
		if ( '' === (string) $order_id ) {
			return null;
		}
		$t = CF_DB::table( 'payments' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE gateway_order_id = %s ORDER BY id DESC LIMIT 1", $order_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Find a payment by gateway transaction ID (Stripe PaymentIntent / PayPal capture).
	 *
	 * @param string $txn Transaction ID.
	 * @return array|null
	 */
	public static function get_payment_by_transaction( $txn ) {
		global $wpdb;
		if ( '' === (string) $txn ) {
			return null;
		}
		$t = CF_DB::table( 'payments' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE transaction_id = %s ORDER BY id DESC LIMIT 1", $txn ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Load the booking (appointment or event ticket) a payment belongs to.
	 *
	 * @param array $payment Payment row.
	 * @return array{type:string,row:array|null}
	 */
	public static function get_payment_subject( $payment ) {
		global $wpdb;
		if ( ! empty( $payment['event_booking_id'] ) ) {
			$t = CF_DB::table( 'event_bookings' );
			return array(
				'type' => 'event',
				'row'  => $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", (int) $payment['event_booking_id'] ), ARRAY_A ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			);
		}
		$t = CF_DB::table( 'appointments' );
		return array(
			'type' => 'appointment',
			'row'  => $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", (int) $payment['appointment_id'] ), ARRAY_A ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	/**
	 * Human-readable line item name for a payment.
	 *
	 * @param array $payment Payment row.
	 * @return string
	 */
	public static function describe_payment( $payment ) {
		global $wpdb;
		$subject = self::get_payment_subject( $payment );
		$row     = $subject['row'];
		$name    = 'Booking';
		if ( $row && 'event' === $subject['type'] ) {
			$t    = CF_DB::table( 'events' );
			$name = (string) $wpdb->get_var( $wpdb->prepare( "SELECT title FROM {$t} WHERE id = %d", (int) $row['event_id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$name = sprintf( '%s × %d', $name ? $name : 'Event ticket', (int) $row['tickets'] );
		} elseif ( $row ) {
			$t    = CF_DB::table( 'services' );
			$name = (string) $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$t} WHERE id = %d", (int) $row['service_id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( 'deposit' === $payment['payment_type'] ) {
				$name .= ' — deposit';
			}
		}
		return trim( $name . ' (' . $payment['reference'] . ')' );
	}

	/**
	 * Customer email for a payment, if known.
	 *
	 * @param array $payment Payment row.
	 * @return string
	 */
	private static function payment_customer_email( $payment ) {
		global $wpdb;
		$subject = self::get_payment_subject( $payment );
		if ( 'event' === $subject['type'] && $subject['row'] ) {
			return (string) $subject['row']['attendee_email'];
		}
		if ( ! empty( $payment['customer_id'] ) ) {
			$t = CF_DB::table( 'customers' );
			return (string) $wpdb->get_var( $wpdb->prepare( "SELECT email FROM {$t} WHERE id = %d", (int) $payment['customer_id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return '';
	}

	/**
	 * Build the URL the gateway sends the customer back to.
	 *
	 * @param string $base      Page the customer booked from.
	 * @param string $gateway   stripe|paypal.
	 * @param string $status    success|cancelled.
	 * @param string $reference Booking/ticket code.
	 * @return string
	 */
	public static function build_return_url( $base, $gateway, $status, $reference ) {
		$base = wp_validate_redirect( $base, home_url( '/' ) );
		$base = remove_query_arg( array( 'cf_payment_return', 'cf_gateway', 'cf_status', 'cf_booking', 'cf_payment_result', 'session_id', 'token', 'PayerID' ), $base );
		return add_query_arg(
			array(
				'cf_payment_return' => '1',
				'cf_gateway'        => $gateway,
				'cf_status'         => $status,
				'cf_booking'        => rawurlencode( $reference ),
			),
			$base
		);
	}

	// =========================================================================
	// CHECKOUT START
	// =========================================================================

	/**
	 * Create a hosted checkout for a pending payment and return the redirect URL.
	 *
	 * @param int    $payment_id Payment ID.
	 * @param string $return_url Page to come back to.
	 * @return array|WP_Error {mode:'redirect', gateway, checkout_url, order_id}
	 */
	public static function start_checkout( $payment_id, $return_url = '' ) {
		$payment = self::get_payment( $payment_id );
		if ( ! $payment ) {
			return new WP_Error( 'cf_payment_missing', 'Payment record not found.', array( 'status' => 404 ) );
		}
		if ( 'pending' !== $payment['status'] ) {
			return new WP_Error( 'cf_payment_not_pending', 'This payment is no longer awaiting checkout.', array( 'status' => 409 ) );
		}
		if ( ! self::is_gateway_ready( $payment['gateway'] ) ) {
			return new WP_Error( 'cf_gateway_unavailable', 'This payment method is not available right now.', array( 'status' => 400 ) );
		}

		$return_url = $return_url ? $return_url : home_url( '/' );

		if ( 'stripe' === $payment['gateway'] ) {
			$result = self::create_stripe_checkout_session( $payment, $return_url );
		} elseif ( 'paypal' === $payment['gateway'] ) {
			$result = self::create_paypal_order( $payment, $return_url );
		} else {
			return new WP_Error( 'cf_gateway_invalid', 'Unsupported payment gateway.', array( 'status' => 400 ) );
		}

		if ( is_wp_error( $result ) ) {
			self::log( 'checkout_failed', array( 'payment_id' => (int) $payment['id'], 'error' => $result->get_error_message() ) );
			return $result;
		}

		self::update_payment(
			(int) $payment['id'],
			array( 'gateway_order_id' => $result['order_id'] )
		);

		return $result;
	}

	/**
	 * Create a Stripe Checkout Session.
	 *
	 * @param array  $payment    Payment row.
	 * @param string $return_url Base return URL.
	 * @return array|WP_Error
	 */
	public static function create_stripe_checkout_session( $payment, $return_url ) {
		$currency = strtolower( $payment['currency'] );
		$ref      = $payment['reference'];
		// {CHECKOUT_SESSION_ID} is substituted by Stripe; appended raw so it is not URL-encoded.
		$success  = self::build_return_url( $return_url, 'stripe', 'success', $ref ) . '&session_id={CHECKOUT_SESSION_ID}';
		$cancel   = self::build_return_url( $return_url, 'stripe', 'cancelled', $ref );
		$email    = self::payment_customer_email( $payment );

		$body = array(
			'mode'                                          => 'payment',
			'success_url'                                   => $success,
			'cancel_url'                                    => $cancel,
			'client_reference_id'                           => $ref,
			'expires_at'                                    => time() + ( self::hold_minutes() * MINUTE_IN_SECONDS ),
			'line_items[0][quantity]'                       => 1,
			'line_items[0][price_data][currency]'           => $currency,
			'line_items[0][price_data][unit_amount]'        => self::to_minor_units( $payment['amount'], $currency ),
			'line_items[0][price_data][product_data][name]' => self::describe_payment( $payment ),
			'metadata[payment_id]'                          => (int) $payment['id'],
			'metadata[reference]'                           => $ref,
			'payment_intent_data[metadata][payment_id]'     => (int) $payment['id'],
			'payment_intent_data[metadata][reference]'      => $ref,
			'payment_intent_data[description]'              => self::describe_payment( $payment ),
		);
		if ( is_email( $email ) ) {
			$body['customer_email'] = $email;
		}

		$session = self::stripe_request( 'POST', '/checkout/sessions', apply_filters( 'chronoforge_stripe_session_args', $body, $payment ), 'cf-session-' . $payment['id'] . '-' . wp_generate_password( 8, false ) );
		if ( is_wp_error( $session ) ) {
			return $session;
		}
		if ( empty( $session['url'] ) || empty( $session['id'] ) ) {
			return new WP_Error( 'cf_stripe_no_url', 'Stripe did not return a checkout URL.', array( 'status' => 502 ) );
		}

		return array(
			'mode'         => 'redirect',
			'gateway'      => 'stripe',
			'checkout_url' => $session['url'],
			'order_id'     => $session['id'],
		);
	}

	/**
	 * Create a PayPal Orders v2 order.
	 *
	 * @param array  $payment    Payment row.
	 * @param string $return_url Base return URL.
	 * @return array|WP_Error
	 */
	public static function create_paypal_order( $payment, $return_url ) {
		$settings = CF_DB::get_settings();
		$currency = strtoupper( $payment['currency'] );
		$ref      = $payment['reference'];

		$payload = array(
			'intent'         => 'CAPTURE',
			'purchase_units' => array(
				array(
					'reference_id' => $ref,
					'custom_id'    => (string) $payment['id'],
					'invoice_id'   => $ref . '-' . $payment['id'],
					'description'  => mb_substr( self::describe_payment( $payment ), 0, 127 ),
					'amount'       => array(
						'currency_code' => $currency,
						'value'         => self::paypal_amount( $payment['amount'], $currency ),
					),
				),
			),
			'payment_source' => array(
				'paypal' => array(
					'experience_context' => array(
						'brand_name'          => mb_substr( (string) $settings['business_name'], 0, 127 ),
						'shipping_preference' => 'NO_SHIPPING',
						'user_action'         => 'PAY_NOW',
						'return_url'          => self::build_return_url( $return_url, 'paypal', 'success', $ref ),
						'cancel_url'          => self::build_return_url( $return_url, 'paypal', 'cancelled', $ref ),
					),
				),
			),
		);

		$order = self::paypal_request( 'POST', '/v2/checkout/orders', apply_filters( 'chronoforge_paypal_order_args', $payload, $payment ), array( 'PayPal-Request-Id' => 'cf-order-' . $payment['id'] . '-' . wp_generate_password( 8, false ) ) );
		if ( is_wp_error( $order ) ) {
			return $order;
		}

		$approve = '';
		foreach ( (array) ( $order['links'] ?? array() ) as $link ) {
			if ( in_array( $link['rel'] ?? '', array( 'approve', 'payer-action' ), true ) ) {
				$approve = $link['href'];
				break;
			}
		}
		if ( empty( $order['id'] ) || '' === $approve ) {
			return new WP_Error( 'cf_paypal_no_url', 'PayPal did not return an approval URL.', array( 'status' => 502 ) );
		}

		return array(
			'mode'         => 'redirect',
			'gateway'      => 'paypal',
			'checkout_url' => $approve,
			'order_id'     => $order['id'],
		);
	}

	// =========================================================================
	// RETURN FROM GATEWAY
	// =========================================================================

	/**
	 * Handle a customer returning from Stripe/PayPal. Verifies the payment with the gateway.
	 *
	 * @param string $gateway   stripe|paypal.
	 * @param string $reference Booking/ticket code from the return URL.
	 * @param string $status    success|cancelled.
	 * @param array  $query     Extra query vars (session_id, token).
	 * @return array {result: paid|pending|cancelled|failed|expired, message}
	 */
	public static function handle_return( $gateway, $reference, $status, $query = array() ) {
		self::expire_stale_holds();

		$payment = self::get_payment_by_reference( $reference );
		if ( ! $payment || $payment['gateway'] !== $gateway ) {
			return array(
				'result'  => 'failed',
				'message' => 'We could not find that payment.',
			);
		}

		if ( 'completed' === $payment['status'] ) {
			return array(
				'result'  => 'paid',
				'message' => 'Payment received — your booking is confirmed.',
			);
		}

		if ( 'cancelled' === $status ) {
			return array(
				'result'  => ( 'pending' === $payment['status'] ) ? 'cancelled' : 'expired',
				'message' => 'Payment was not completed.',
			);
		}

		if ( 'pending' !== $payment['status'] ) {
			return array(
				'result'  => 'expired',
				'message' => 'This checkout has expired. Please make a new booking.',
			);
		}

		if ( 'stripe' === $gateway ) {
			$session_id = sanitize_text_field( (string) ( $query['session_id'] ?? '' ) );
			if ( '' === $session_id || $session_id !== $payment['gateway_order_id'] ) {
				$session_id = $payment['gateway_order_id'];
			}
			$res = self::confirm_stripe_session( $session_id );
		} elseif ( 'paypal' === $gateway ) {
			$order_id = sanitize_text_field( (string) ( $query['token'] ?? '' ) );
			if ( '' === $order_id || $order_id !== $payment['gateway_order_id'] ) {
				return array(
					'result'  => 'failed',
					'message' => 'PayPal order mismatch.',
				);
			}
			$res = self::capture_paypal_order( $order_id );
		} else {
			$res = new WP_Error( 'cf_gateway_invalid', 'Unsupported gateway.' );
		}

		if ( is_wp_error( $res ) ) {
			return array(
				'result'  => ( 'cf_payment_processing' === $res->get_error_code() ) ? 'pending' : 'failed',
				'message' => $res->get_error_message(),
			);
		}

		return array(
			'result'  => 'paid',
			'message' => 'Payment received — your booking is confirmed.',
		);
	}

	/**
	 * Retrieve a Checkout Session from Stripe and complete the payment if it is paid.
	 *
	 * @param string $session_id Checkout Session ID.
	 * @return true|WP_Error
	 */
	public static function confirm_stripe_session( $session_id ) {
		$payment = self::get_payment_by_gateway_order( $session_id );
		if ( ! $payment ) {
			return new WP_Error( 'cf_payment_missing', 'Unknown Stripe checkout session.' );
		}
		$session = self::stripe_request( 'GET', '/checkout/sessions/' . rawurlencode( $session_id ) );
		if ( is_wp_error( $session ) ) {
			return $session;
		}
		return self::apply_stripe_session( $payment, $session );
	}

	/**
	 * Validate a Stripe Checkout Session object against our payment record and complete it.
	 *
	 * @param array $payment Payment row.
	 * @param array $session Session object from Stripe.
	 * @return true|WP_Error
	 */
	public static function apply_stripe_session( $payment, $session ) {
		if ( ( $session['id'] ?? '' ) !== $payment['gateway_order_id'] ) {
			return new WP_Error( 'cf_stripe_mismatch', 'Stripe session does not belong to this booking.' );
		}
		if ( ( $session['client_reference_id'] ?? '' ) !== $payment['reference'] ) {
			return new WP_Error( 'cf_stripe_mismatch', 'Stripe session reference mismatch.' );
		}
		if ( 'paid' !== ( $session['payment_status'] ?? '' ) ) {
			if ( 'complete' === ( $session['status'] ?? '' ) ) {
				// Delayed payment methods (e.g. bank debits): webhook will finish it.
				return new WP_Error( 'cf_payment_processing', 'Your payment is processing. You will receive a confirmation email once it clears.' );
			}
			return new WP_Error( 'cf_stripe_unpaid', 'Stripe reports this checkout as unpaid.' );
		}
		if ( strtoupper( (string) ( $session['currency'] ?? '' ) ) !== strtoupper( $payment['currency'] ) ) {
			return new WP_Error( 'cf_amount_mismatch', 'Payment currency does not match the booking.' );
		}
		if ( (int) ( $session['amount_total'] ?? -1 ) !== self::to_minor_units( $payment['amount'], $payment['currency'] ) ) {
			return new WP_Error( 'cf_amount_mismatch', 'Paid amount does not match the booking total.' );
		}

		$intent = $session['payment_intent'] ?? '';
		if ( is_array( $intent ) ) {
			$intent = $intent['id'] ?? '';
		}

		return self::complete_payment(
			(int) $payment['id'],
			(string) ( $intent ? $intent : $session['id'] ),
			self::from_minor_units( (int) $session['amount_total'], $payment['currency'] ),
			$session
		);
	}

	/**
	 * Capture an approved PayPal order and complete the payment.
	 *
	 * @param string $order_id PayPal order ID.
	 * @return true|WP_Error
	 */
	public static function capture_paypal_order( $order_id ) {
		$payment = self::get_payment_by_gateway_order( $order_id );
		if ( ! $payment ) {
			return new WP_Error( 'cf_payment_missing', 'Unknown PayPal order.' );
		}
		if ( 'completed' === $payment['status'] ) {
			return true;
		}
		if ( 'pending' !== $payment['status'] ) {
			return new WP_Error( 'cf_payment_expired', 'This booking hold has expired, so the PayPal payment was not captured.' );
		}

		$capture = self::paypal_request( 'POST', '/v2/checkout/orders/' . rawurlencode( $order_id ) . '/capture', new stdClass(), array( 'PayPal-Request-Id' => 'cf-capture-' . $payment['id'] ) );

		if ( is_wp_error( $capture ) ) {
			// Already captured (e.g. by webhook) — fetch the order instead.
			if ( false !== strpos( $capture->get_error_message(), 'ORDER_ALREADY_CAPTURED' ) ) {
				$capture = self::paypal_request( 'GET', '/v2/checkout/orders/' . rawurlencode( $order_id ) );
			}
			if ( is_wp_error( $capture ) ) {
				return $capture;
			}
		}

		return self::apply_paypal_order( $payment, $capture );
	}

	/**
	 * Validate a captured PayPal order against our record and complete it.
	 *
	 * @param array $payment Payment row.
	 * @param array $order   Order object returned by PayPal.
	 * @return true|WP_Error
	 */
	public static function apply_paypal_order( $payment, $order ) {
		if ( ( $order['id'] ?? '' ) !== $payment['gateway_order_id'] ) {
			return new WP_Error( 'cf_paypal_mismatch', 'PayPal order does not belong to this booking.' );
		}
		$unit    = $order['purchase_units'][0] ?? array();
		$capture = $unit['payments']['captures'][0] ?? null;

		if ( ! $capture ) {
			return new WP_Error( 'cf_paypal_unpaid', 'PayPal has not captured this payment.' );
		}
		$cap_status = $capture['status'] ?? '';
		if ( 'PENDING' === $cap_status ) {
			self::update_payment( (int) $payment['id'], array( 'transaction_id' => (string) $capture['id'] ) );
			return new WP_Error( 'cf_payment_processing', 'PayPal is reviewing this payment. You will receive a confirmation email once it clears.' );
		}
		if ( 'COMPLETED' !== $cap_status ) {
			return new WP_Error( 'cf_paypal_unpaid', 'PayPal capture status: ' . $cap_status );
		}

		$currency = strtoupper( (string) ( $capture['amount']['currency_code'] ?? '' ) );
		$value    = (string) ( $capture['amount']['value'] ?? '' );
		if ( $currency !== strtoupper( $payment['currency'] ) || self::paypal_amount( $value, $currency ) !== self::paypal_amount( $payment['amount'], $currency ) ) {
			return new WP_Error( 'cf_amount_mismatch', 'Paid amount does not match the booking total.' );
		}

		return self::complete_payment( (int) $payment['id'], (string) $capture['id'], (float) $value, $order );
	}

	// =========================================================================
	// COMPLETION, EXPIRY, CANCELLATION
	// =========================================================================

	/**
	 * Mark a payment completed and confirm its booking. Idempotent and race-safe.
	 *
	 * @param int    $payment_id     Payment ID.
	 * @param string $transaction_id Gateway transaction ID.
	 * @param float  $amount_paid    Verified amount.
	 * @param mixed  $raw            Raw gateway response.
	 * @return true|WP_Error
	 */
	public static function complete_payment( $payment_id, $transaction_id, $amount_paid, $raw = null ) {
		global $wpdb;
		$t_pay   = CF_DB::table( 'payments' );
		$payment = self::get_payment( $payment_id );

		if ( ! $payment ) {
			return new WP_Error( 'cf_payment_missing', 'Payment record not found.' );
		}
		if ( 'completed' === $payment['status'] ) {
			return true;
		}

		// Atomic transition: only one of (return handler, webhook) wins.
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$t_pay} SET status = 'completed', transaction_id = %s, raw_response = %s, updated_at = %s WHERE id = %d AND status <> 'completed'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$transaction_id,
				wp_json_encode( $raw ),
				CF_DB::gmt_now(),
				$payment_id
			)
		);
		if ( ! $updated ) {
			return true;
		}

		$amount_paid = round( (float) $amount_paid, 2 );
		$subject     = self::get_payment_subject( $payment );
		$row         = $subject['row'];

		if ( ! $row ) {
			return true;
		}

		if ( 'event' === $subject['type'] ) {
			self::confirm_event_booking_after_payment( $row, $amount_paid );
		} else {
			self::confirm_appointment_after_payment( $row, $amount_paid, $payment );
		}

		do_action( 'chronoforge_payment_completed', self::get_payment( $payment_id ), $subject['type'], $row );
		return true;
	}

	/**
	 * Confirm an appointment (and its recurring series) once paid.
	 *
	 * @param array $appt        Appointment row.
	 * @param float $amount_paid Amount paid.
	 * @param array $payment     Payment row.
	 */
	private static function confirm_appointment_after_payment( $appt, $amount_paid, $payment ) {
		global $wpdb;
		$t_appts = CF_DB::table( 'appointments' );
		$t_cust  = CF_DB::table( 'customers' );

		$new_paid       = round( (float) $appt['paid_amount'] + $amount_paid, 2 );
		$payment_status = ( $new_paid + 0.001 >= (float) $appt['total_amount'] ) ? 'paid' : 'deposit_paid';
		$status         = $appt['status'];
		$needs_review   = false;

		if ( 'pending' === $status ) {
			$status = 'confirmed';
		} elseif ( 'cancelled' === $status ) {
			// Paid after the hold was released (e.g. a late webhook). Re-instate if the slot is still free.
			$avail = CF_Availability::get_available_slots(
				(int) $appt['service_id'],
				$appt['booking_date'],
				(int) $appt['employee_id'],
				json_decode( (string) $appt['extras_json'], true ) ? json_decode( (string) $appt['extras_json'], true ) : array(),
				(int) $appt['persons'],
				(int) $appt['id']
			);
			$free  = false;
			foreach ( $avail['slots'] as $slot ) {
				if ( substr( $slot['time'], 0, 5 ) === substr( $appt['start_time'], 0, 5 ) ) {
					$free = true;
					break;
				}
			}
			if ( $free ) {
				$status = 'confirmed';
			} else {
				$needs_review = true;
			}
		}

		$wpdb->update(
			$t_appts,
			array(
				'paid_amount'     => $new_paid,
				'payment_status'  => $payment_status,
				'status'          => $status,
				'hold_expires_at' => null,
			),
			array( 'id' => (int) $appt['id'] )
		);

		// The rest of a recurring series follows the first occurrence.
		if ( ! empty( $appt['recurring_group_id'] ) && 'confirmed' === $status ) {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$t_appts} SET status = 'confirmed', hold_expires_at = NULL WHERE recurring_group_id = %s AND id <> %d AND status = 'pending'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$appt['recurring_group_id'],
					(int) $appt['id']
				)
			);
		}

		$wpdb->query(
			$wpdb->prepare( "UPDATE {$t_cust} SET total_spent = total_spent + %f WHERE id = %d", $amount_paid, (int) $appt['customer_id'] ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		if ( $needs_review ) {
			CF_Notifications::notify_admin_payment_needs_review( $appt, $payment, $amount_paid );
		} elseif ( 'pending' === $appt['status'] || 'cancelled' === $appt['status'] ) {
			CF_Notifications::send_booking_confirmation( (int) $appt['id'] );
		} else {
			CF_Notifications::dispatch_webhook( 'payment.completed', array( 'booking_code' => $appt['booking_code'], 'amount' => $amount_paid ) );
		}
	}

	/**
	 * Confirm an event ticket once paid.
	 *
	 * @param array $booking     Event booking row.
	 * @param float $amount_paid Amount paid.
	 */
	private static function confirm_event_booking_after_payment( $booking, $amount_paid ) {
		global $wpdb;
		$t_eb  = CF_DB::table( 'event_bookings' );
		$t_ev  = CF_DB::table( 'events' );
		$seats = (int) $booking['tickets'];

		if ( 'cancelled' === $booking['status'] ) {
			// Seats were released when the hold expired: try to take them again.
			$got = $wpdb->query(
				$wpdb->prepare( "UPDATE {$t_ev} SET booked_count = booked_count + %d WHERE id = %d AND booked_count + %d <= max_capacity", $seats, (int) $booking['event_id'], $seats ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			);
			if ( ! $got ) {
				$wpdb->update( $t_eb, array( 'payment_status' => 'paid', 'paid_amount' => $amount_paid ), array( 'id' => (int) $booking['id'] ) );
				CF_Notifications::notify_admin_payment_needs_review( $booking, null, $amount_paid );
				return;
			}
			CF_Events::sync_event_status( (int) $booking['event_id'] );
		}

		$wpdb->update(
			$t_eb,
			array(
				'status'          => 'confirmed',
				'payment_status'  => 'paid',
				'paid_amount'     => round( (float) $booking['paid_amount'] + $amount_paid, 2 ),
				'hold_expires_at' => null,
			),
			array( 'id' => (int) $booking['id'] )
		);
		CF_Notifications::send_event_ticket_confirmation( (int) $booking['id'] );
	}

	/**
	 * Release unpaid holds whose time ran out. Cheap enough to run on every slot lookup.
	 *
	 * @return int Number of bookings released.
	 */
	public static function expire_stale_holds() {
		global $wpdb;
		$now     = CF_DB::gmt_now();
		$t_appts = CF_DB::table( 'appointments' );
		$t_pay   = CF_DB::table( 'payments' );
		$t_eb    = CF_DB::table( 'event_bookings' );
		$t_cp    = CF_DB::table( 'coupons' );
		$count   = 0;

		$stale = $wpdb->get_results(
			$wpdb->prepare( "SELECT id, coupon_code, recurring_group_id FROM {$t_appts} WHERE status = 'pending' AND hold_expires_at IS NOT NULL AND hold_expires_at < %s LIMIT 100", $now ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		foreach ( $stale as $row ) {
			$done = $wpdb->query(
				$wpdb->prepare( "UPDATE {$t_appts} SET status = 'cancelled', payment_status = 'expired' WHERE id = %d AND status = 'pending'", (int) $row['id'] ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			);
			if ( ! $done ) {
				continue;
			}
			++$count;
			$wpdb->query( $wpdb->prepare( "UPDATE {$t_pay} SET status = 'expired', updated_at = %s WHERE appointment_id = %d AND status = 'pending'", $now, (int) $row['id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( ! empty( $row['coupon_code'] ) ) {
				$wpdb->query( $wpdb->prepare( "UPDATE {$t_cp} SET used_count = GREATEST(used_count - 1, 0) WHERE code = %s", $row['coupon_code'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
		}

		$stale_ev = $wpdb->get_results(
			$wpdb->prepare( "SELECT id, event_id, tickets FROM {$t_eb} WHERE status = 'pending' AND hold_expires_at IS NOT NULL AND hold_expires_at < %s LIMIT 100", $now ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		foreach ( $stale_ev as $row ) {
			if ( CF_Events::release_booking( (int) $row['id'], 'expired' ) ) {
				++$count;
			}
		}

		return $count;
	}

	/**
	 * Cancel an unpaid pending booking right away (customer abandoned checkout or Stripe session expired).
	 *
	 * @param array $payment Payment row.
	 * @return bool
	 */
	public static function cancel_pending_payment( $payment ) {
		global $wpdb;
		if ( 'pending' !== $payment['status'] ) {
			return false;
		}
		$subject = self::get_payment_subject( $payment );
		if ( ! $subject['row'] || 'pending' !== $subject['row']['status'] ) {
			return false;
		}
		// Expiring the hold now lets the shared expiry routine do the clean-up consistently.
		$table = ( 'event' === $subject['type'] ) ? CF_DB::table( 'event_bookings' ) : CF_DB::table( 'appointments' );
		$wpdb->update( $table, array( 'hold_expires_at' => CF_DB::gmt_now( -60 ) ), array( 'id' => (int) $subject['row']['id'] ) );
		self::expire_stale_holds();
		return true;
	}

	/**
	 * Update columns on a payment row.
	 *
	 * @param int   $payment_id Payment ID.
	 * @param array $data       Columns.
	 */
	public static function update_payment( $payment_id, $data ) {
		global $wpdb;
		$data['updated_at'] = CF_DB::gmt_now();
		$wpdb->update( CF_DB::table( 'payments' ), $data, array( 'id' => absint( $payment_id ) ) );
	}

	// =========================================================================
	// REFUNDS
	// =========================================================================

	/**
	 * Refund a completed Stripe or PayPal payment (fully or partially).
	 *
	 * @param int        $payment_id Payment ID.
	 * @param float|null $amount     Amount to refund, null for the remaining balance.
	 * @return array|WP_Error
	 */
	public static function refund( $payment_id, $amount = null ) {
		$payment = self::get_payment( $payment_id );
		if ( ! $payment ) {
			return new WP_Error( 'cf_payment_missing', 'Payment not found.', array( 'status' => 404 ) );
		}
		if ( ! in_array( $payment['status'], array( 'completed', 'partially_refunded' ), true ) ) {
			return new WP_Error( 'cf_refund_invalid', 'Only completed payments can be refunded.', array( 'status' => 400 ) );
		}
		if ( ! in_array( $payment['gateway'], array( 'stripe', 'paypal' ), true ) ) {
			return new WP_Error( 'cf_refund_manual', 'On-site payments must be refunded manually.', array( 'status' => 400 ) );
		}

		$remaining = round( (float) $payment['amount'] - (float) $payment['refunded_amount'], 2 );
		$amount    = ( null === $amount || '' === $amount ) ? $remaining : round( (float) $amount, 2 );
		if ( $amount <= 0 || $amount > $remaining + 0.001 ) {
			return new WP_Error( 'cf_refund_amount', sprintf( 'Refund amount must be between 0.01 and %0.2f.', $remaining ), array( 'status' => 400 ) );
		}

		if ( 'stripe' === $payment['gateway'] ) {
			$res = self::stripe_request(
				'POST',
				'/refunds',
				array(
					'payment_intent'       => $payment['transaction_id'],
					'amount'               => self::to_minor_units( $amount, $payment['currency'] ),
					'metadata[payment_id]' => (int) $payment['id'],
				),
				'cf-refund-' . $payment['id'] . '-' . wp_generate_password( 8, false )
			);
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$refund_id = $res['id'] ?? '';
		} else {
			$res = self::paypal_request(
				'POST',
				'/v2/payments/captures/' . rawurlencode( $payment['transaction_id'] ) . '/refund',
				array(
					'amount' => array(
						'value'         => self::paypal_amount( $amount, $payment['currency'] ),
						'currency_code' => strtoupper( $payment['currency'] ),
					),
				),
				array( 'PayPal-Request-Id' => 'cf-refund-' . $payment['id'] . '-' . wp_generate_password( 8, false ) )
			);
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$refund_id = $res['id'] ?? '';
		}

		self::record_refund( $payment, $amount );

		return array(
			'success'   => true,
			'refund_id' => $refund_id,
			'amount'    => $amount,
		);
	}

	/**
	 * Store a refund on the payment and its booking.
	 *
	 * @param array $payment Payment row.
	 * @param float $amount  Amount refunded now.
	 */
	public static function record_refund( $payment, $amount ) {
		global $wpdb;
		$refunded = min( (float) $payment['amount'], round( (float) $payment['refunded_amount'] + $amount, 2 ) );
		$full     = $refunded + 0.001 >= (float) $payment['amount'];
		self::update_payment(
			(int) $payment['id'],
			array(
				'refunded_amount' => $refunded,
				'status'          => $full ? 'refunded' : 'partially_refunded',
			)
		);

		$subject = self::get_payment_subject( $payment );
		if ( $subject['row'] ) {
			$table = ( 'event' === $subject['type'] ) ? CF_DB::table( 'event_bookings' ) : CF_DB::table( 'appointments' );
			$paid  = max( 0, round( (float) $subject['row']['paid_amount'] - $amount, 2 ) );
			$wpdb->update(
				$table,
				array(
					'paid_amount'    => $paid,
					'payment_status' => ( $paid <= 0 ) ? 'refunded' : 'partially_refunded',
				),
				array( 'id' => (int) $subject['row']['id'] )
			);
			if ( 'appointment' === $subject['type'] ) {
				$wpdb->query( $wpdb->prepare( 'UPDATE ' . CF_DB::table( 'customers' ) . ' SET total_spent = GREATEST(total_spent - %f, 0) WHERE id = %d', $amount, (int) $subject['row']['customer_id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			}
		}
		do_action( 'chronoforge_payment_refunded', $payment, $amount );
	}

	// =========================================================================
	// WEBHOOKS
	// =========================================================================

	/**
	 * Verify Stripe Webhook HMAC-SHA256 signature
	 *
	 * @param string $payload    Raw request body.
	 * @param string $sig_header Stripe-Signature header.
	 * @param string $secret     Webhook signing secret (whsec_...).
	 * @param int    $tolerance  Allowed clock skew in seconds.
	 * @return bool
	 */
	public static function verify_stripe_webhook( $payload, $sig_header, $secret, $tolerance = 300 ) {
		if ( empty( $secret ) || empty( $sig_header ) ) {
			return false;
		}

		$timestamp = '';
		$sigs      = array();
		foreach ( explode( ',', $sig_header ) as $part ) {
			$kv = explode( '=', trim( $part ), 2 );
			if ( 2 === count( $kv ) ) {
				if ( 't' === $kv[0] ) {
					$timestamp = $kv[1];
				} elseif ( 'v1' === $kv[0] ) {
					$sigs[] = $kv[1];
				}
			}
		}

		if ( '' === $timestamp || empty( $sigs ) || abs( time() - (int) $timestamp ) > $tolerance ) {
			return false;
		}

		$expected = hash_hmac( 'sha256', $timestamp . '.' . $payload, $secret );
		foreach ( $sigs as $sig ) {
			if ( hash_equals( $expected, $sig ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Process a Stripe webhook.
	 *
	 * @param string $payload    Raw body.
	 * @param string $sig_header Stripe-Signature header.
	 * @return array|WP_Error
	 */
	public static function handle_stripe_webhook( $payload, $sig_header ) {
		$settings = CF_DB::get_settings();
		$secret   = trim( (string) $settings['stripe_webhook_secret'] );

		if ( '' === $secret ) {
			return new WP_Error( 'cf_webhook_not_configured', 'Stripe webhook signing secret is not configured.', array( 'status' => 400 ) );
		}
		if ( ! self::verify_stripe_webhook( $payload, (string) $sig_header, $secret ) ) {
			return new WP_Error( 'cf_stripe_sig_invalid', 'Invalid Stripe webhook signature.', array( 'status' => 400 ) );
		}

		$event = json_decode( $payload, true );
		$type  = $event['type'] ?? '';
		$obj   = $event['data']['object'] ?? array();

		switch ( $type ) {
			case 'checkout.session.completed':
			case 'checkout.session.async_payment_succeeded':
				$payment = self::get_payment_by_gateway_order( $obj['id'] ?? '' );
				if ( $payment && 'paid' === ( $obj['payment_status'] ?? '' ) ) {
					$res = self::apply_stripe_session( $payment, $obj );
					if ( is_wp_error( $res ) ) {
						self::log( 'stripe_webhook_rejected', array( 'event' => $event['id'] ?? '', 'error' => $res->get_error_message() ) );
					}
				}
				break;

			case 'checkout.session.expired':
			case 'checkout.session.async_payment_failed':
				$payment = self::get_payment_by_gateway_order( $obj['id'] ?? '' );
				if ( $payment ) {
					self::cancel_pending_payment( $payment );
				}
				break;

			case 'charge.refunded':
				$payment = self::get_payment_by_transaction( $obj['payment_intent'] ?? '' );
				if ( $payment && isset( $obj['amount_refunded'] ) ) {
					$total_refunded = self::from_minor_units( (int) $obj['amount_refunded'], $payment['currency'] );
					$delta          = round( $total_refunded - (float) $payment['refunded_amount'], 2 );
					if ( $delta > 0 ) {
						self::record_refund( $payment, $delta );
					}
				}
				break;
		}

		return array( 'received' => true );
	}

	/**
	 * Process a PayPal webhook (signature verified through PayPal's API).
	 *
	 * @param array  $headers Lower-cased request headers.
	 * @param string $payload Raw body.
	 * @return array|WP_Error
	 */
	public static function handle_paypal_webhook( $headers, $payload ) {
		$settings   = CF_DB::get_settings();
		$webhook_id = trim( (string) $settings['paypal_webhook_id'] );

		if ( '' === $webhook_id || ! self::is_gateway_ready( 'paypal' ) ) {
			return new WP_Error( 'cf_webhook_not_configured', 'PayPal webhook ID is not configured.', array( 'status' => 400 ) );
		}

		$event = json_decode( $payload, true );
		if ( ! is_array( $event ) ) {
			return new WP_Error( 'cf_webhook_invalid', 'Invalid JSON.', array( 'status' => 400 ) );
		}

		$verify = self::paypal_request(
			'POST',
			'/v1/notifications/verify-webhook-signature',
			array(
				'auth_algo'         => $headers['paypal-auth-algo'] ?? '',
				'cert_url'          => $headers['paypal-cert-url'] ?? '',
				'transmission_id'   => $headers['paypal-transmission-id'] ?? '',
				'transmission_sig'  => $headers['paypal-transmission-sig'] ?? '',
				'transmission_time' => $headers['paypal-transmission-time'] ?? '',
				'webhook_id'        => $webhook_id,
				'webhook_event'     => $event,
			)
		);
		if ( is_wp_error( $verify ) || 'SUCCESS' !== ( $verify['verification_status'] ?? '' ) ) {
			return new WP_Error( 'cf_paypal_sig_invalid', 'Invalid PayPal webhook signature.', array( 'status' => 400 ) );
		}

		$type     = $event['event_type'] ?? '';
		$resource = $event['resource'] ?? array();

		switch ( $type ) {
			case 'CHECKOUT.ORDER.APPROVED':
				// Customer approved but never came back to the site: capture now.
				$payment = self::get_payment_by_gateway_order( $resource['id'] ?? '' );
				if ( $payment && 'pending' === $payment['status'] ) {
					self::capture_paypal_order( $resource['id'] );
				}
				break;

			case 'PAYMENT.CAPTURE.COMPLETED':
				$order_id = $resource['supplementary_data']['related_ids']['order_id'] ?? '';
				$payment  = self::get_payment_by_gateway_order( $order_id );
				if ( ! $payment ) {
					$payment = self::get_payment_by_transaction( $resource['id'] ?? '' );
				}
				if ( $payment && 'completed' !== $payment['status'] ) {
					$currency = strtoupper( (string) ( $resource['amount']['currency_code'] ?? '' ) );
					$value    = (string) ( $resource['amount']['value'] ?? '0' );
					if ( $currency === strtoupper( $payment['currency'] ) && self::paypal_amount( $value, $currency ) === self::paypal_amount( $payment['amount'], $currency ) ) {
						self::complete_payment( (int) $payment['id'], (string) $resource['id'], (float) $value, $event );
					}
				}
				break;

			case 'PAYMENT.CAPTURE.DENIED':
				$payment = self::get_payment_by_gateway_order( $resource['supplementary_data']['related_ids']['order_id'] ?? '' );
				if ( $payment ) {
					self::cancel_pending_payment( $payment );
				}
				break;

			case 'PAYMENT.CAPTURE.REFUNDED':
				$capture_id = '';
				foreach ( (array) ( $resource['links'] ?? array() ) as $link ) {
					if ( 'up' === ( $link['rel'] ?? '' ) ) {
						$capture_id = basename( wp_parse_url( $link['href'], PHP_URL_PATH ) );
					}
				}
				$payment = self::get_payment_by_transaction( $capture_id );
				if ( $payment ) {
					$total_refunded = (float) ( $resource['seller_payable_breakdown']['total_refunded_amount']['value'] ?? $resource['amount']['value'] ?? 0 );
					$delta          = round( $total_refunded - (float) $payment['refunded_amount'], 2 );
					if ( $delta > 0 ) {
						self::record_refund( $payment, $delta );
					}
				}
				break;
		}

		return array( 'received' => true );
	}

	// =========================================================================
	// CONNECTION TEST
	// =========================================================================

	/**
	 * Check stored credentials against the gateway.
	 *
	 * @param string $gateway stripe|paypal.
	 * @return array {ok:bool, message:string}
	 */
	public static function test_connection( $gateway ) {
		$s = CF_DB::get_settings();
		if ( 'stripe' === $gateway ) {
			$key = trim( (string) $s['stripe_secret_key'] );
			if ( '' === $key ) {
				return array( 'ok' => false, 'message' => 'Add your Stripe secret key first.' );
			}
			if ( ! preg_match( '/^(sk|rk)_(test|live)_/', $key ) ) {
				return array( 'ok' => false, 'message' => 'Stripe secret keys start with sk_test_ or sk_live_.' );
			}
			$res = self::stripe_request( 'GET', '/balance' );
			if ( is_wp_error( $res ) ) {
				return array( 'ok' => false, 'message' => $res->get_error_message() );
			}
			$mode = ( false !== strpos( $key, '_live_' ) ) ? 'LIVE' : 'TEST';
			return array( 'ok' => true, 'message' => sprintf( 'Connected to Stripe in %s mode.', $mode ) );
		}
		if ( 'paypal' === $gateway ) {
			delete_transient( self::paypal_token_cache_key() );
			$token = self::paypal_access_token();
			if ( is_wp_error( $token ) ) {
				return array( 'ok' => false, 'message' => $token->get_error_message() );
			}
			return array( 'ok' => true, 'message' => sprintf( 'Connected to PayPal (%s).', 'live' === $s['paypal_mode'] ? 'LIVE' : 'SANDBOX' ) );
		}
		return array( 'ok' => false, 'message' => 'Unknown gateway.' );
	}

	// =========================================================================
	// HTTP CLIENTS
	// =========================================================================

	/**
	 * Call the Stripe REST API.
	 *
	 * @param string      $method          GET|POST.
	 * @param string      $path            Path such as /checkout/sessions.
	 * @param array       $body            Form fields.
	 * @param string|null $idempotency_key Optional Idempotency-Key.
	 * @return array|WP_Error
	 */
	public static function stripe_request( $method, $path, $body = array(), $idempotency_key = null ) {
		$s   = CF_DB::get_settings();
		$key = trim( (string) $s['stripe_secret_key'] );
		if ( '' === $key ) {
			return new WP_Error( 'cf_stripe_not_configured', 'Stripe is not configured.', array( 'status' => 400 ) );
		}

		$headers = array(
			'Authorization'  => 'Bearer ' . $key,
			'Stripe-Version' => '2024-06-20',
		);
		if ( $idempotency_key ) {
			$headers['Idempotency-Key'] = $idempotency_key;
		}

		$args = array(
			'method'  => $method,
			'timeout' => 30,
			'headers' => $headers,
		);
		if ( 'GET' !== $method ) {
			$headers['Content-Type'] = 'application/x-www-form-urlencoded';
			$args['headers']         = $headers;
			$args['body']            = $body;
		}

		$response = wp_remote_request( self::stripe_api_base() . $path, $args );
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'cf_stripe_http', 'Could not reach Stripe: ' . $response->get_error_message(), array( 'status' => 502 ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
			$msg = is_array( $data ) && ! empty( $data['error']['message'] ) ? $data['error']['message'] : 'Unexpected response (HTTP ' . $code . ').';
			return new WP_Error( 'cf_stripe_api', 'Stripe: ' . $msg, array( 'status' => 502 ) );
		}
		return $data;
	}

	/**
	 * Transient key for the cached PayPal access token.
	 *
	 * @return string
	 */
	private static function paypal_token_cache_key() {
		$s = CF_DB::get_settings();
		return 'cf_pp_token_' . md5( self::paypal_api_base() . '|' . $s['paypal_client_id'] . '|' . $s['paypal_client_secret'] );
	}

	/**
	 * Get (and cache) a PayPal OAuth2 access token.
	 *
	 * @return string|WP_Error
	 */
	public static function paypal_access_token() {
		$cache_key = self::paypal_token_cache_key();
		$cached    = get_transient( $cache_key );
		if ( $cached ) {
			return $cached;
		}

		$s      = CF_DB::get_settings();
		$id     = trim( (string) $s['paypal_client_id'] );
		$secret = trim( (string) $s['paypal_client_secret'] );
		if ( '' === $id || '' === $secret ) {
			return new WP_Error( 'cf_paypal_not_configured', 'Add your PayPal Client ID and Secret first.', array( 'status' => 400 ) );
		}

		$response = wp_remote_post(
			self::paypal_api_base() . '/v1/oauth2/token',
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( $id . ':' . $secret ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
					'Content-Type'  => 'application/x-www-form-urlencoded',
				),
				'body'    => 'grant_type=client_credentials',
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'cf_paypal_http', 'Could not reach PayPal: ' . $response->get_error_message(), array( 'status' => 502 ) );
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $data['access_token'] ) ) {
			$msg = $data['error_description'] ?? 'Authentication failed — check the Client ID, Secret and Sandbox/Live mode.';
			return new WP_Error( 'cf_paypal_auth', 'PayPal: ' . $msg, array( 'status' => 502 ) );
		}

		set_transient( $cache_key, $data['access_token'], max( 60, (int) ( $data['expires_in'] ?? 3600 ) - 120 ) );
		return $data['access_token'];
	}

	/**
	 * Call the PayPal REST API.
	 *
	 * @param string     $method  GET|POST.
	 * @param string     $path    Path such as /v2/checkout/orders.
	 * @param mixed|null $body    JSON body.
	 * @param array      $headers Extra headers.
	 * @return array|WP_Error
	 */
	public static function paypal_request( $method, $path, $body = null, $headers = array() ) {
		$token = self::paypal_access_token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$args = array(
			'method'  => $method,
			'timeout' => 30,
			'headers' => array_merge(
				array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
					'Prefer'        => 'return=representation',
				),
				$headers
			),
		);
		if ( null !== $body && 'GET' !== $method ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( self::paypal_api_base() . $path, $args );
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'cf_paypal_http', 'Could not reach PayPal: ' . $response->get_error_message(), array( 'status' => 502 ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 401 === $code ) {
			delete_transient( self::paypal_token_cache_key() );
		}
		if ( $code < 200 || $code >= 300 ) {
			$issue = '';
			if ( is_array( $data ) && ! empty( $data['details'][0]['issue'] ) ) {
				$issue = ' [' . $data['details'][0]['issue'] . ']';
			}
			$msg = is_array( $data ) && ! empty( $data['message'] ) ? $data['message'] : 'Unexpected response (HTTP ' . $code . ').';
			return new WP_Error( 'cf_paypal_api', 'PayPal: ' . $msg . $issue, array( 'status' => 502 ) );
		}
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Write a line to the PHP error log when WP_DEBUG is on.
	 *
	 * @param string $event   Event name.
	 * @param array  $context Context.
	 */
	private static function log( $event, $context = array() ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( '[ChronoForge] ' . $event . ' ' . wp_json_encode( $context ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}
}
