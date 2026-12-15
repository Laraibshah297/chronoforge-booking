<?php
/**
 * Elementor widget: Events list.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;

class CF_Elementor_Events_Widget extends CF_Elementor_Widget_Base {

	public function get_name() {
		return 'chronoforge_events_calendar';
	}

	public function get_title() {
		return __( 'Events & Classes', 'chronoforge-booking' );
	}

	public function get_icon() {
		return 'eicon-post-list';
	}

	public function get_keywords() {
		return array( 'events', 'classes', 'workshop', 'tickets', 'chronoforge' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Events', 'chronoforge-booking' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'limit',
			array(
				'label'   => __( 'How many events', 'chronoforge-booking' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 50,
				'default' => 6,
			)
		);
		$this->end_controls_section();

		$this->register_design_controls( array( 'cards' => '.cf-catalog-card' ) );
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo CF_Shortcodes::render_events_calendar( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array( 'limit' => (string) max( 1, absint( $s['limit'] ?? 6 ) ) )
		);
	}
}
