<?php
/**
 * Elementor widget: Customer "My bookings" portal.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Elementor_Portal_Widget extends CF_Elementor_Widget_Base {

	public function get_name() {
		return 'chronoforge_customer_portal';
	}

	public function get_title() {
		return __( 'Customer Panel', 'chronoforge-booking' );
	}

	public function get_icon() {
		return 'eicon-person';
	}

	public function get_keywords() {
		return array( 'customer', 'portal', 'my bookings', 'reschedule', 'cancel', 'chronoforge' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Customer Panel', 'chronoforge-booking' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'info',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Customers look up their bookings with their email and booking code, then reschedule, cancel or pay online.', 'chronoforge-booking' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();
		$this->register_design_controls();
	}

	protected function render() {
		echo CF_Shortcodes::render_customer_portal( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
