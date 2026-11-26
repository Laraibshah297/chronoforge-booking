<?php
/**
 * Native Elementor Widget: ChronoForge Step-by-Step Booking Wizard
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Elementor_Booking_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'chronoforge_booking_wizard';
	}

	public function get_title() {
		return 'ChronoForge Booking Wizard';
	}

	public function get_icon() {
		return 'eicon-calendar';
	}

	public function get_categories() {
		return array( 'chronoforge-booking' );
	}

	public function get_keywords() {
		return array( 'booking', 'appointment', 'amelia', 'calendly', 'chronoforge', 'schedule' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => 'Booking Wizard Filters & Layout',
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'title',
			array(
				'label'   => 'Wizard Header Title',
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => 'Schedule Your Appointment',
			)
		);

		$this->add_control(
			'service_id',
			array(
				'label'       => 'Pre-Select Service ID (0 = All Services)',
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'default'     => 0,
				'description' => 'Enter a specific Service ID to lock the wizard to one service, or 0 to let the user pick.',
			)
		);

		$this->add_control(
			'category_id',
			array(
				'label'   => 'Pre-Select Category ID (0 = All)',
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 0,
			)
		);

		$this->add_control(
			'employee_id',
			array(
				'label'   => 'Pre-Select Staff ID (0 = Any Available)',
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 0,
			)
		);

		$this->add_control(
			'show_sidebar',
			array(
				'label'        => 'Show Live Booking Summary Sidebar',
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => 'Yes',
				'label_off'    => 'No',
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => 'Brand Tokens & Appearance',
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'accent_color',
			array(
				'label'   => 'Primary Brand Accent Color',
				'type'    => \Elementor\Controls_Manager::COLOR,
				'default' => '#2563eb',
			)
		);

		$this->add_control(
			'surface_color',
			array(
				'label'   => 'Card Surface Background',
				'type'    => \Elementor\Controls_Manager::COLOR,
				'default' => '#ffffff',
			)
		);

		$this->add_control(
			'border_radius',
			array(
				'label'   => 'Corner Border Radius (px)',
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => '12px',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		echo CF_Shortcodes::render_booking_wizard( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'title'        => $settings['title'] ?? 'Schedule Your Appointment',
				'service'      => $settings['service_id'] ?? '0',
				'category'     => $settings['category_id'] ?? '0',
				'employee'     => $settings['employee_id'] ?? '0',
				'show_sidebar' => ( 'yes' === ( $settings['show_sidebar'] ?? 'yes' ) ) ? 'yes' : 'no',
				'accent'       => $settings['accent_color'] ?? '#2563eb',
				'surface'      => $settings['surface_color'] ?? '#ffffff',
				'radius'       => $settings['border_radius'] ?? '12px',
			)
		);
	}
}
