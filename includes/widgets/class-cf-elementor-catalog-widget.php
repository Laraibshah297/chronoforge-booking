<?php
/**
 * Native Elementor Widget: ChronoForge Service Catalog Grid
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Elementor_Catalog_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'chronoforge_service_catalog';
	}

	public function get_title() {
		return 'ChronoForge Service Catalog';
	}

	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	public function get_categories() {
		return array( 'chronoforge-booking' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => 'Catalog Grid Settings',
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'columns',
			array(
				'label'   => 'Grid Columns',
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '3',
				'options' => array(
					'2' => '2 Columns',
					'3' => '3 Columns',
				),
			)
		);

		$this->add_control(
			'show_search',
			array(
				'label'        => 'Show Instant Search & Category Filter Bar',
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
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
		echo CF_Shortcodes::render_service_catalog( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'columns'     => $settings['columns'] ?? '3',
				'show_search' => ( 'yes' === ( $settings['show_search'] ?? 'yes' ) ) ? 'yes' : 'no',
				'accent'      => $settings['accent_color'] ?? '#2563eb',
			)
		);
	}
}
