<?php
/**
 * Pay at the venue: the booking is confirmed now and paid in person.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Gateway_Onsite extends CF_Gateway {

	public function id() {
		return 'onsite';
	}

	public function get_title() {
		return __( 'Pay at venue', 'chronoforge-booking' );
	}

	public function get_description() {
		return __( 'Book now and pay in person at your appointment', 'chronoforge-booking' );
	}

	public function get_icon() {
		return 'venue';
	}

	public function is_ready() {
		return ! empty( CF_DB::get_settings()['onsite_enabled'] );
	}
}
