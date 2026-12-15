<?php
/**
 * Elementor widget: Booking Wizard.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;

class CF_Elementor_Booking_Widget extends CF_Elementor_Widget_Base {

	public function get_name() {
		return 'chronoforge_booking_wizard';
	}

	public function get_title() {
		return __( 'Booking Form', 'chronoforge-booking' );
	}

	public function get_icon() {
		return 'eicon-calendar';
	}

	public function get_keywords() {
		return array( 'booking', 'appointment', 'calendar', 'schedule', 'chronoforge' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Booking Form', 'chronoforge-booking' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'title',
			array(
				'label'   => __( 'Title', 'chronoforge-booking' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Schedule Your Appointment', 'chronoforge-booking' ),
			)
		);
		$this->add_record_select( 'service_id', __( 'Service', 'chronoforge-booking' ), 'services', __( 'Customer chooses', 'chronoforge-booking' ), __( 'Pick one to offer only this service.', 'chronoforge-booking' ) );
		$this->add_record_select( 'category_id', __( 'Show category', 'chronoforge-booking' ), 'categories', __( 'All categories', 'chronoforge-booking' ) );
		$this->add_record_select( 'employee_id', __( 'Staff member', 'chronoforge-booking' ), 'employees', __( 'Any available', 'chronoforge-booking' ) );
		$this->add_record_select( 'location_id', __( 'Location', 'chronoforge-booking' ), 'locations', __( 'Any location', 'chronoforge-booking' ) );
		$this->add_control(
			'show_sidebar',
			array(
				'label'        => __( 'Show summary sidebar', 'chronoforge-booking' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->end_controls_section();

		$this->register_design_controls(
			array(
				'sidebar' => true,
				'cards'   => '.cf-amelia-shell',
			)
		);
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo CF_Shortcodes::render_booking_wizard( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'title'        => $s['title'] ?? '',
				'service'      => self::id_setting( $s, 'service_id' ),
				'category'     => self::id_setting( $s, 'category_id' ),
				'employee'     => self::id_setting( $s, 'employee_id' ),
				'location'     => self::id_setting( $s, 'location_id' ),
				'show_sidebar' => self::yes( $s, 'show_sidebar' ),
			)
		);
	}
}
