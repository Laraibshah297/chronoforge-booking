<?php
/**
 * Abuse protection for the public REST endpoints.
 *
 * Bookings, ticket purchases, waitlist sign-ups, coupon checks and portal look-ups are open to
 * anonymous visitors. A simple per-IP fixed-window limiter stops scripted spam and brute-force
 * guessing of booking codes without needing a CAPTCHA.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Security {

	/**
	 * Requests allowed per hour and per visitor for each bucket, before the setting is applied.
	 * The "write" buckets use the rate_limit_per_hour setting; look-ups get a larger allowance.
	 *
	 * @param string $bucket Bucket name.
	 * @return int 0 = unlimited.
	 */
	public static function limit_for( $bucket ) {
		$s    = CF_DB::get_settings();
		$base = absint( $s['rate_limit_per_hour'] ?? 20 );
		if ( 0 === $base ) {
			$limit = 0;
		} elseif ( in_array( $bucket, array( 'lookup', 'coupon' ), true ) ) {
			$limit = $base * 3;
		} else {
			$limit = $base;
		}
		/**
		 * Filters the hourly request limit for a public endpoint bucket.
		 *
		 * @param int    $limit  Requests per hour (0 = unlimited).
		 * @param string $bucket booking|event|waitlist|coupon|lookup.
		 */
		return (int) apply_filters( 'chronoforge_rate_limit', $limit, $bucket );
	}

	/**
	 * Visitor IP used for rate limiting. Proxies are not trusted unless a site opts in via the filter.
	 *
	 * @return string
	 */
	public static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return (string) apply_filters( 'chronoforge_client_ip', $ip );
	}

	/**
	 * Count one request in a bucket and say whether it is allowed.
	 *
	 * @param string $bucket Bucket name.
	 * @return true|WP_Error
	 */
	public static function hit( $bucket ) {
		// WordPress may run a route's permission callback more than once per request
		// (e.g. again for the Allow header), so count each request only once.
		static $decided = array();
		if ( isset( $decided[ $bucket ] ) ) {
			return $decided[ $bucket ];
		}
		$decided[ $bucket ] = self::count_hit( $bucket );
		return $decided[ $bucket ];
	}

	/**
	 * Increment the counter for a bucket.
	 *
	 * @param string $bucket Bucket name.
	 * @return true|WP_Error
	 */
	private static function count_hit( $bucket ) {
		if ( CF_Roles::can_manage() ) {
			return true; // Staff working in the back office are never throttled.
		}
		$limit = self::limit_for( $bucket );
		if ( $limit <= 0 ) {
			return true;
		}
		$window = (int) floor( time() / HOUR_IN_SECONDS );
		$key    = 'cf_rl_' . md5( $bucket . '|' . self::client_ip() . '|' . $window );
		$count  = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return new WP_Error(
				'cf_rate_limited',
				__( 'Too many requests from your connection. Please wait a little and try again, or contact us directly.', 'chronoforge-booking' ),
				array( 'status' => 429 )
			);
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return true;
	}

	/**
	 * Build a REST permission callback for a bucket.
	 *
	 * @param string $bucket Bucket name.
	 * @return callable
	 */
	public static function permission( $bucket ) {
		return static function () use ( $bucket ) {
			return self::hit( $bucket );
		};
	}

	/**
	 * Neutralise spreadsheet formulas in a CSV cell (CSV injection).
	 *
	 * @param mixed $value Cell value.
	 * @return string
	 */
	public static function csv_cell( $value ) {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) && ! is_numeric( $value ) ) {
			$value = "'" . $value;
		}
		return $value;
	}
}
