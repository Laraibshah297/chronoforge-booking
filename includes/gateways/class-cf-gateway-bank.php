<?php
/**
 * Bank transfer: the booking is confirmed now; the customer receives the bank details and the
 * owner marks the booking paid once the transfer arrives.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Gateway_Bank extends CF_Gateway {

	public function id() {
		return 'bank';
	}

	public function get_title() {
		$t = trim( (string) ( CF_DB::get_settings()['bank_title'] ?? '' ) );
		return '' !== $t ? $t : __( 'Bank transfer', 'chronoforge-booking' );
	}

	public function get_description() {
		return __( 'Transfer the amount to our bank account; details are shown after booking', 'chronoforge-booking' );
	}

	public function get_icon() {
		return 'bank';
	}

	public function is_ready() {
		$s = CF_DB::get_settings();
		return ! empty( $s['bank_enabled'] ) && '' !== trim( (string) ( $s['bank_instructions'] ?? '' ) );
	}

	public function payment_instructions( $reference, $amount ) {
		$details = trim( (string) ( CF_DB::get_settings()['bank_instructions'] ?? '' ) );
		if ( '' === $details ) {
			return '';
		}
		return sprintf(
			/* translators: 1: amount, 2: booking reference, 3: bank details. */
			__( "Please transfer %1\$s and use %2\$s as the payment reference.\n%3\$s", 'chronoforge-booking' ),
			CF_Emails::money( $amount ),
			$reference,
			$details
		);
	}
}
