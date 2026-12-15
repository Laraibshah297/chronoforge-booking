<?php
/**
 * ChronoForge Native Elementor Integration Loader
 *
 * Registers the "ChronoForge Booking" Elementor category and its widgets:
 * Booking Form, Service Catalog, Events & Classes, Book Now Button (popup),
 * Team Members, Customer Panel and Employee Panel.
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
				'title' => __( 'ChronoForge Booking', 'chronoforge-booking' ),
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

		$dir = CHRONOFORGE_PATH . 'includes/widgets/';
		require_once $dir . 'class-cf-elementor-widget-base.php';
		$widgets = array(
			'booking'  => 'CF_Elementor_Booking_Widget',
			'catalog'  => 'CF_Elementor_Catalog_Widget',
			'events'   => 'CF_Elementor_Events_Widget',
			'button'   => 'CF_Elementor_Button_Widget',
			'team'     => 'CF_Elementor_Team_Widget',
			'portal'   => 'CF_Elementor_Portal_Widget',
			'staff'    => 'CF_Elementor_Staff_Widget',
		);
		foreach ( $widgets as $file => $class ) {
			require_once $dir . 'class-cf-elementor-' . $file . '-widget.php';
			$widgets_manager->register( new $class() );
		}
	}
}
