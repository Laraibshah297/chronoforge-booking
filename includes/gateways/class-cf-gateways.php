<?php
/**
 * Registry of payment gateways.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-cf-gateway-stripe.php';
require_once __DIR__ . '/class-cf-gateway-paypal.php';
require_once __DIR__ . '/class-cf-gateway-onsite.php';
require_once __DIR__ . '/class-cf-gateway-bank.php';

class CF_Gateways {

	/**
	 * Cached gateway objects.
	 *
	 * @var CF_Gateway[]|null
	 */
	private static $gateways = null;

	/**
	 * All registered gateways, in checkout order.
	 *
	 * @return CF_Gateway[]
	 */
	public static function all() {
		if ( null === self::$gateways ) {
			$list = array(
				'stripe' => new CF_Gateway_Stripe(),
				'paypal' => new CF_Gateway_PayPal(),
				'bank'   => new CF_Gateway_Bank(),
				'onsite' => new CF_Gateway_Onsite(),
			);
			/**
			 * Register extra payment gateways or replace the built-in ones.
			 *
			 * @param CF_Gateway[] $list Gateways keyed by id.
			 */
			$list           = apply_filters( 'chronoforge_payment_gateways', $list );
			self::$gateways = array();
			foreach ( (array) $list as $gateway ) {
				if ( $gateway instanceof CF_Gateway && preg_match( '/^[a-z0-9_]{1,30}$/', $gateway->id() ) && 'free' !== $gateway->id() ) {
					self::$gateways[ $gateway->id() ] = $gateway;
				}
			}
		}
		return self::$gateways;
	}

	/**
	 * Forget cached gateways (after settings change, or in tests).
	 */
	public static function reset() {
		self::$gateways = null;
	}

	/**
	 * Gateway by id.
	 *
	 * @param string $id Id.
	 * @return CF_Gateway|null
	 */
	public static function get( $id ) {
		$all = self::all();
		return $all[ (string) $id ] ?? null;
	}

	/**
	 * Whether a gateway exists and is ready to take payments.
	 *
	 * @param string $id Id.
	 * @return bool
	 */
	public static function is_ready( $id ) {
		$g = self::get( $id );
		return $g ? (bool) $g->is_ready() : false;
	}

	/**
	 * Whether a gateway uses a hosted online checkout.
	 *
	 * @param string $id Id.
	 * @return bool
	 */
	public static function is_online( $id ) {
		$g = self::get( $id );
		return $g ? (bool) $g->is_online() : false;
	}

	/**
	 * Ids of gateways customers can choose right now.
	 *
	 * @return string[]
	 */
	public static function available_ids() {
		$ids = array();
		foreach ( self::all() as $id => $g ) {
			if ( $g->is_ready() ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}

	/**
	 * Checkout data for available gateways.
	 *
	 * @return array[]
	 */
	public static function public_list() {
		$out = array();
		foreach ( self::all() as $g ) {
			if ( $g->is_ready() ) {
				$out[] = $g->to_public_array();
			}
		}
		return $out;
	}

	/**
	 * Payment instructions for a booking paid with an offline gateway.
	 *
	 * @param string $id        Gateway id.
	 * @param string $reference Booking or ticket code.
	 * @param float  $amount    Amount due.
	 * @return string
	 */
	public static function payment_instructions( $id, $reference, $amount ) {
		$g = self::get( $id );
		if ( ! $g || $g->is_online() || $amount <= 0 ) {
			return '';
		}
		return (string) $g->payment_instructions( $reference, $amount );
	}
}
