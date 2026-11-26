<?php
/**
 * Native Elementor Widget: ChronoForge Events & Workshops Calendar
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Elementor_Events_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'chronoforge_events_calendar';
	}

	public function get_title() {
		return 'ChronoForge Events Calendar';
	}

	public function get_icon() {
		return 'eicon-post-list';
	}

	public function get_categories() {
		return array( 'chronoforge-booking' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => 'Events Display',
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'limit',
			array(
				'label'   => 'Max Events to Display',
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 6,
			)
		);

		$this->add_control(
			'accent_color',
			array(
				'label'   => 'Brand Accent Color',
				'type'    => \Elementor\Controls_Manager::COLOR,
				'default' => '#2563eb',
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		echo CF_Shortcodes::render_events_calendar( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'limit'  => $settings['limit'] ?? '6',
				'accent' => $settings['accent_color'] ?? '#2563eb',
			)
		);
	}
}
