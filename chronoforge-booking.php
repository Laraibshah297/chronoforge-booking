<?php
/**
 * Plugin Name:       ChronoForge Booking — Enterprise Appointments, Events & Elementor Scheduler
 * Plugin URI:        https://github.com/Laraibshah297/chronoforge-booking
 * Description:       Outclasses Amelia Elite & Calendly Teams. 100% Free, self-hosted WordPress appointment & event booking engine with native Elementor widgets, split-pane booking wizard, service catalog, customer/staff portals, smart waitlists, and direct Stripe & PayPal REST API checkout.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Laraib Shahzad
 * Author URI:        https://laraibshahzad.com
 * License:           GPL-2.0-or-later
 * Text Domain:       chronoforge-booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CHRONOFORGE_VERSION', '1.0.0' );
define( 'CHRONOFORGE_PATH', plugin_dir_path( __FILE__ ) );
define( 'CHRONOFORGE_URL', plugin_dir_url( __FILE__ ) );

require_once CHRONOFORGE_PATH . 'includes/class-cf-db.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-availability.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-payments.php';
require_once CHRONOFORGE_PATH . 'includes/class-cf-notifications.php';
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

		add_action( 'init', array( $this, 'init' ) );
		add_action( 'rest_api_init', array( 'CF_REST', 'register_routes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_public_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'template_redirect', array( $this, 'handle_payment_return_redirect' ) );
	}

	/**
	 * Plugin activation: create 13 custom tables, seed demo catalog, and schedule cron
	 */
	public function activate() {
		CF_DB::install();
		CF_Notifications::schedule_cron();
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

		wp_register_script(
			'chronoforge-public',
			CHRONOFORGE_URL . 'assets/js/cf-public.js',
			array(),
			CHRONOFORGE_VERSION,
			true
		);

		$settings = CF_DB::get_settings();

		wp_localize_script(
			'chronoforge-public',
			'ChronoForgePublic',
			array(
				'restUrl'        => esc_url_raw( rest_url( 'chronoforge/v1' ) ),
				'nonce'          => wp_create_nonce( 'wp_rest' ),
				'siteName'       => get_bloginfo( 'name' ),
				'currency'       => $settings['currency'],
				'currencySymbol' => $settings['currency_symbol'],
				'stripeEnabled'  => ! empty( $settings['stripe_enabled'] ),
				'paypalEnabled'  => ! empty( $settings['paypal_enabled'] ),
				'onsiteEnabled'  => ! empty( $settings['onsite_enabled'] ),
				'accentColor'    => $settings['accent_color'],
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
			array(),
			CHRONOFORGE_VERSION,
			true
		);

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
			)
		);
	}

	/**
	 * Handle Stripe Checkout or PayPal return URL parameters (?cf_payment_return=1&cf_booking=CF-XXXX)
	 */
	public function handle_payment_return_redirect() {
		if ( empty( $_GET['cf_payment_return'] ) || empty( $_GET['cf_booking'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$booking_code = sanitize_text_field( wp_unslash( $_GET['cf_booking'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status       = isset( $_GET['cf_status'] ) ? sanitize_text_field( wp_unslash( $_GET['cf_status'] ) ) : 'success'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$gateway      = isset( $_GET['cf_gateway'] ) ? sanitize_text_field( wp_unslash( $_GET['cf_gateway'] ) ) : 'stripe'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( 'success' === $status ) {
			if ( 'paypal' === $gateway && ! empty( $_GET['token'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$paypal_order_id = sanitize_text_field( wp_unslash( $_GET['token'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				CF_Payments::capture_paypal_order_for_booking( $booking_code, $paypal_order_id );
			} else {
				CF_Payments::mark_booking_paid_on_return( $booking_code, $gateway );
			}
		}
	}
}

ChronoForge_Booking::instance();
