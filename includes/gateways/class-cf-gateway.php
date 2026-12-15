<?php
/**
 * Base class for payment gateways.
 *
 * Two kinds of gateway exist:
 *  - Online (is_online() = true): the customer is sent to a hosted checkout. The booking is held as
 *    `pending` until the gateway confirms the money (return URL or webhook), then
 *    CF_Payments::complete_payment() confirms it. Stripe and PayPal work this way.
 *  - Offline (is_online() = false): the booking is confirmed straight away and the balance is
 *    collected later (pay at venue, bank transfer, cash on delivery...). Offline gateways can
 *    show payment instructions on the receipt and in the confirmation email.
 *
 * Add your own gateway:
 *
 *     add_filter( 'chronoforge_payment_gateways', function ( $gateways ) {
 *         $gateways['razorpay'] = new My_Razorpay_Gateway();
 *         return $gateways;
 *     } );
 *
 * An online gateway implements start_checkout() and confirm_return(), and calls
 * CF_Payments::complete_payment( $payment_id, $transaction_id, $amount ) once the provider has
 * verified the payment (from confirm_return() or from its own webhook route).
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class CF_Gateway {

	/**
	 * Unique id, stored on bookings and payments (lowercase, max 30 chars).
	 *
	 * @return string
	 */
	abstract public function id();

	/**
	 * Name shown to customers.
	 *
	 * @return string
	 */
	abstract public function get_title();

	/**
	 * Whether the gateway is switched on and has everything it needs.
	 *
	 * @return bool
	 */
	abstract public function is_ready();

	/**
	 * Short line shown under the title at checkout.
	 *
	 * @return string
	 */
	public function get_description() {
		return '';
	}

	/**
	 * Icon key understood by the front end (card, paypal, venue, bank) or an image URL.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'card';
	}

	/**
	 * Whether the customer pays through a hosted checkout before the booking is confirmed.
	 *
	 * @return bool
	 */
	public function is_online() {
		return false;
	}

	/**
	 * Whether refunds can be issued from the payments ledger.
	 *
	 * @return bool
	 */
	public function supports_refunds() {
		return false;
	}

	/**
	 * Create a hosted checkout for a pending payment.
	 *
	 * @param array  $payment    Payment row.
	 * @param string $return_url Page the customer returns to.
	 * @return array|WP_Error {mode:'redirect', gateway, checkout_url, order_id}
	 */
	public function start_checkout( $payment, $return_url ) {
		return new WP_Error( 'cf_gateway_offline', __( 'This payment method does not use an online checkout.', 'chronoforge-booking' ), array( 'status' => 400 ) );
	}

	/**
	 * Verify a payment when the customer comes back from checkout.
	 *
	 * @param array $payment Payment row (status pending).
	 * @param array $query   Query vars from the return URL.
	 * @return true|WP_Error WP_Error code cf_payment_processing means "not settled yet".
	 */
	public function confirm_return( $payment, $query ) {
		return new WP_Error( 'cf_gateway_offline', __( 'This payment method does not use an online checkout.', 'chronoforge-booking' ) );
	}

	/**
	 * Refund part or all of a completed payment.
	 *
	 * @param array $payment Payment row.
	 * @param float $amount  Amount.
	 * @return string|WP_Error Provider refund id.
	 */
	public function refund( $payment, $amount ) {
		return new WP_Error( 'cf_refund_manual', __( 'Payments made with this method must be refunded manually.', 'chronoforge-booking' ), array( 'status' => 400 ) );
	}

	/**
	 * Check the stored credentials.
	 *
	 * @return array {ok:bool, message:string}
	 */
	public function test_connection() {
		return array(
			'ok'      => $this->is_ready(),
			'message' => $this->is_ready() ? __( 'Ready.', 'chronoforge-booking' ) : __( 'Not configured.', 'chronoforge-booking' ),
		);
	}

	/**
	 * Instructions for paying later (offline gateways), shown on the receipt and in emails.
	 *
	 * @param string $reference Booking or ticket code.
	 * @param float  $amount    Amount still due.
	 * @return string
	 */
	public function payment_instructions( $reference, $amount ) {
		return '';
	}

	/**
	 * Data for the checkout screen.
	 *
	 * @return array
	 */
	public function to_public_array() {
		return array(
			'id'          => $this->id(),
			'title'       => $this->get_title(),
			'description' => $this->get_description(),
			'icon'        => $this->get_icon(),
			'online'      => $this->is_online(),
		);
	}
}
