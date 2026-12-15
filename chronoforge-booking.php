<?php
/**
 * Plugin Name:       ChronoForge Booking
 * Plugin URI:        https://github.com/Laraibshah297/chronoforge-booking
 * Description:       Appointment and event booking for WordPress: step-by-step booking wizard, service catalog, events and tickets, customer and staff portals, waitlists, Elementor widgets, and Stripe, PayPal and offline payments.
 * Version:           1.2.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Laraib Shahzad
 * Author URI:        https://laraibshahzad.com
 * License:           GPL-2.0-or-later
 * Text Domain:       chronoforge-booking
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CHRONOFORGE_VERSION', '1.2.0' );
define( 'CHRONOFORGE_FILE', __FILE__ );
define( 'CHRONOFORGE_PATH', plugin_dir_path( __FILE__ ) );
define( 'CHRONOFORGE_URL', plugin_dir_url( __FILE__ ) );

require_once CHRONOFORGE_PATH . 'includes/class-cf-db.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-roles.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-demo.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-security.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-emails.php';
require_once CHRONOFORGE_PATH . 'includes/gateways/class-cf-gateway.php';
require_once CHRONOFORGE_PATH . 'includes/gateways/class-cf-gateways.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-availability.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-payments.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-notifications.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-bookings.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-events.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-rest.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-shortcodes.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-admin.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-elementor.php';

/**
 * Main ChronoForge Booking Bootstrap Singleton
 */
final class ChronoForge_Booking {

	/**
	 * Singleton instance
	 *
	 * @var ChronoForge_Booking|null
	 */
	private static $instance = null;

	/**
	 * Get instance
	 *
	 * @return ChronoForge_Booking
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		register_activation_hook( __FILE__, array( $this, 'activate' ) );
		register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

		add_action( 'plugins_loaded', array( 'CF_DB', 'maybe_upgrade' ) );
		add_action( 'init', array( $this, 'load_textdomain' ), 1 );
		add_action( 'init', array( $this, 'init' ) );
		add_action( 'rest_api_init', array( 'CF_REST', 'register_routes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_public_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'template_redirect', array( $this, 'handle_payment_return_redirect' ) );
	}

	/**
	 * Plugin activation: create custom tables, seed demo catalog, and schedule cron
	 */
	public function activate() {
		CF_DB::install();
		CF_Roles::install();
		CF_Notifications::schedule_cron();
	}

	/**
	 * Load translations from /languages (and from wp-content/languages/plugins).
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'chronoforge-booking', false, dirname( plugin_basename( CHRONOFORGE_FILE ) ) . '/languages' );
	}

	/**
	 * Plugin deactivation: clear cron hook
	 */
	public function deactivate() {
		CF_Notifications::clear_cron();
	}

	/**
	 * Initialize components
	 */
	public function init() {
		CF_Shortcodes::init();
		CF_Admin::init();
		CF_Notifications::init();
		CF_Elementor::init();
	}

	/**
	 * Register and localize public CSS/JS assets
	 */
	public function register_public_assets() {
		wp_register_style(
			'chronoforge-public',
			CHRONOFORGE_URL . 'assets/css/cf-public.css',
			array(),
			CHRONOFORGE_VERSION
		);
		$cf_accent = sanitize_hex_color( CF_DB::get_settings()['accent_color'] ?? '' );
		if ( $cf_accent ) {
			wp_add_inline_style( 'chronoforge-public', '.cf-root{--cf-accent-brand:' . $cf_accent . ';}' );
		}

		wp_register_script(
			'chronoforge-public',
			CHRONOFORGE_URL . 'assets/js/cf-public.js',
			array( 'wp-i18n' ),
			CHRONOFORGE_VERSION,
			true
		);
		wp_set_script_translations( 'chronoforge-public', 'chronoforge-booking', CHRONOFORGE_PATH . 'languages' );

		$public = CF_REST::public_settings();

		wp_localize_script(
			'chronoforge-public',
			'ChronoForgePublic',
			array(
				'restUrl'        => esc_url_raw( rest_url( 'chronoforge/v1' ) ),
				'nonce'          => wp_create_nonce( 'wp_rest' ),
				'siteName'       => get_bloginfo( 'name' ),
				'currency'       => $public['currency'],
				'currencySymbol' => $public['currency_symbol'],
				'gateways'       => $public['gateways'],
				'gatewayDetails' => $public['gateway_details'],
				'stripeEnabled'  => $public['stripe_enabled'],
				'paypalEnabled'  => $public['paypal_enabled'],
				'onsiteEnabled'  => $public['onsite_enabled'],
				'holdMinutes'    => $public['hold_minutes'],
				'accentColor'    => $public['accent_color'],
			)
		);
	}

	/**
	 * Enqueue back-office Command Center SPA assets
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( false === strpos( $hook, 'chronoforge' ) ) {
			return;
		}

		wp_enqueue_style(
			'chronoforge-admin',
			CHRONOFORGE_URL . 'assets/css/cf-admin.css',
			array(),
			CHRONOFORGE_VERSION
		);

		wp_enqueue_script(
			'chronoforge-admin',
			CHRONOFORGE_URL . 'assets/js/cf-admin.js',
			array( 'wp-i18n' ),
			CHRONOFORGE_VERSION,
			true
		);
		wp_set_script_translations( 'chronoforge-admin', 'chronoforge-booking', CHRONOFORGE_PATH . 'languages' );

		$settings = CF_DB::get_settings();

		wp_localize_script(
			'chronoforge-admin',
			'ChronoForgeAdmin',
			array(
				'restUrl'        => esc_url_raw( rest_url( 'chronoforge/v1' ) ),
				'nonce'          => wp_create_nonce( 'wp_rest' ),
				'siteUrl'        => esc_url_raw( home_url() ),
				'currency'       => $settings['currency'],
				'currencySymbol' => $settings['currency_symbol'],
				'version'        => CHRONOFORGE_VERSION,
				'canEditSettings' => CF_Roles::can_edit_settings(),
			)
		);
	}

	/**
	 * Handle the customer coming back from Stripe Checkout or PayPal.
	 *
	 * The payment is verified with the gateway's API (never trusted from the URL), then the
	 * customer is redirected to a clean URL carrying only the outcome: ?cf_payment_result=…&cf_booking=…
	 */
	public function handle_payment_return_redirect() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Return from external gateway; verified via gateway API.
		if ( empty( $_GET['cf_payment_return'] ) || empty( $_GET['cf_booking'] ) ) {
			return;
		}

		$reference = sanitize_text_field( wp_unslash( $_GET['cf_booking'] ) );
		$gateway   = sanitize_key( wp_unslash( $_GET['cf_gateway'] ?? '' ) );
		$status    = ( 'success' === sanitize_key( wp_unslash( $_GET['cf_status'] ?? '' ) ) ) ? 'success' : 'cancelled';
		$query     = array(
			'session_id' => sanitize_text_field( wp_unslash( $_GET['session_id'] ?? '' ) ),
			'token'      => sanitize_text_field( wp_unslash( $_GET['token'] ?? '' ) ),
		);
		// phpcs:enable

		$result = CF_Payments::handle_return( $gateway, $reference, $status, $query );

		$scheme  = is_ssl() ? 'https://' : 'http://';
		$current = $scheme . ( isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '' ) . ( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/' );
		$clean   = remove_query_arg( array( 'cf_payment_return', 'cf_gateway', 'cf_status', 'session_id', 'token', 'PayerID', 'cf_booking' ), $current );
		$target  = add_query_arg(
			array(
				'cf_payment_result' => $result['result'],
				'cf_booking'        => rawurlencode( $reference ),
			),
			$clean
		);

		wp_safe_redirect( $target );
		exit;
	}
}

ChronoForge_Booking::instance();
