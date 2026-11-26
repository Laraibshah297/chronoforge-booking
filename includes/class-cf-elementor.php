<?php
/**
 * ChronoForge Native Elementor Integration Loader
 *
 * Registers the "ChronoForge Booking" Elementor category and 3 native Elementor widgets:
 * 1. ChronoForge Booking Wizard
 * 2. ChronoForge Service Catalog
 * 3. ChronoForge Events Calendar
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Elementor {

	/**
	 * Hook into Elementor lifecycle actions if Elementor is active
	 */
	public static function init() {
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widgets' ) );
	}

	/**
	 * Register custom Elementor widget category
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor Elements Manager.
	 */
	public static function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'chronoforge-booking',
			array(
				'title' => 'ChronoForge Booking',
				'icon'  => 'eicon-calendar',
			)
		);
	}

	/**
	 * Register native Elementor widgets
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor Widgets Manager.
	 */
	public static function register_widgets( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}

		require_once CHRONOFORGE_PATH . 'includes/widgets/class-cf-elementor-booking-widget.php';
		require_once CHRONOFORGE_PATH . 'includes/widgets/class-cf-elementor-catalog-widget.php';
		require_once CHRONOFORGE_PATH . 'includes/widgets/class-cf-elementor-events-widget.php';

		$widgets_manager->register( new CF_Elementor_Booking_Widget() );
		$widgets_manager->register( new CF_Elementor_Catalog_Widget() );
		$widgets_manager->register( new CF_Elementor_Events_Widget() );
	}
}
