<?php
/**
 * Plugin Name: ChronoForge — fake gateways (TESTS ONLY)
 * Description: Points ChronoForge's Stripe and PayPal API calls at the local fake server in
 *              tests/e2e/fake-gateways.mjs. Copy into wp-content/mu-plugins on a throwaway test
 *              site only. Never install this on a real site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cf_fake_origin = getenv( 'CF_FAKE_GATEWAY_ORIGIN' ) ? getenv( 'CF_FAKE_GATEWAY_ORIGIN' ) : 'http://127.0.0.1:4242';

add_filter(
	'chronoforge_stripe_api_base',
	static function () use ( $cf_fake_origin ) {
		return $cf_fake_origin . '/v1';
	}
);

add_filter(
	'chronoforge_paypal_api_base',
	static function () use ( $cf_fake_origin ) {
		return $cf_fake_origin . '/paypal';
	}
);

// Never send real email from the test site: record it instead so tests can assert on it.
add_filter(
	'pre_wp_mail',
	static function ( $short, $atts ) {
		$log   = get_option( 'cf_test_mail_log', array() );
		$headers = is_array( $atts['headers'] ) ? implode( "\n", $atts['headers'] ) : (string) $atts['headers'];
		$log[]   = array(
			'to'          => is_array( $atts['to'] ) ? implode( ',', $atts['to'] ) : $atts['to'],
			'subject'     => $atts['subject'],
			'html'        => false !== stripos( $headers, 'text/html' ),
			'body'        => substr( wp_strip_all_tags( (string) $atts['message'] ), 0, 3000 ),
			'attachments' => array_map( 'basename', (array) $atts['attachments'] ),
		);
		update_option( 'cf_test_mail_log', array_slice( $log, -50 ), false );
		return true;
	},
	10,
	2
);
