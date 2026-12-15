<?php
/**
 * Elementor widget: Team / staff list with "Book with ..." buttons.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;

class CF_Elementor_Team_Widget extends CF_Elementor_Widget_Base {

	public function get_name() {
		return 'chronoforge_team';
	}

	public function get_title() {
		return __( 'Team Members', 'chronoforge-booking' );
	}

	public function get_icon() {
		return 'eicon-person';
	}

	public function get_keywords() {
		return array( 'team', 'staff', 'employees', 'specialists', 'chronoforge' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Team', 'chronoforge-booking' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_record_select( 'service_id', __( 'Only people who do', 'chronoforge-booking' ), 'services', __( 'Everyone', 'chronoforge-booking' ) );
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'chronoforge-booking' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'selectors'      => array( '{{WRAPPER}} .cf-team-grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ),
			)
		);
		foreach (
			array(
				'show_bio'      => __( 'Show bio', 'chronoforge-booking' ),
				'show_services' => __( 'Show services', 'chronoforge-booking' ),
				'show_button'   => __( 'Show booking button', 'chronoforge-booking' ),
			) as $id => $label
		) {
			$this->add_control(
				$id,
				array(
					'label'        => $label,
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
					'default'      => 'yes',
				)
			);
		}
		$this->add_control(
			'button_text',
			array(
				'label'       => __( 'Button text', 'chronoforge-booking' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Book with %s', 'chronoforge-booking' ),
				'description' => __( '%s is replaced with the first name.', 'chronoforge-booking' ),
				'condition'   => array( 'show_button' => 'yes' ),
			)
		);
		$this->end_controls_section();

		$this->register_design_controls( array( 'cards' => '.cf-team-card' ) );
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo CF_Shortcodes::render_team( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'service'       => self::id_setting( $s, 'service_id' ),
				'columns'       => (string) absint( $s['columns'] ?? 3 ),
				'show_bio'      => self::yes( $s, 'show_bio' ),
				'show_services' => self::yes( $s, 'show_services' ),
				'show_button'   => self::yes( $s, 'show_button' ),
				'button_text'   => $s['button_text'] ?? '',
			)
		);
	}
}
