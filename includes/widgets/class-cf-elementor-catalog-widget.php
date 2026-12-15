<?php
/**
 * Elementor widget: Service Catalog.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;

class CF_Elementor_Catalog_Widget extends CF_Elementor_Widget_Base {

	public function get_name() {
		return 'chronoforge_service_catalog';
	}

	public function get_title() {
		return __( 'Service Catalog', 'chronoforge-booking' );
	}

	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	public function get_keywords() {
		return array( 'services', 'catalog', 'pricing', 'booking', 'chronoforge' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Catalog', 'chronoforge-booking' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_record_select( 'category_id', __( 'Start on category', 'chronoforge-booking' ), 'categories', __( 'All categories', 'chronoforge-booking' ) );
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
				'selectors'      => array( '{{WRAPPER}} .cf-catalog-grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ),
			)
		);
		$this->add_control(
			'show_search',
			array(
				'label'        => __( 'Show search and category tabs', 'chronoforge-booking' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->end_controls_section();

		$this->register_design_controls( array( 'cards' => '.cf-catalog-card' ) );
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo CF_Shortcodes::render_service_catalog( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'category'    => self::id_setting( $s, 'category_id' ),
				'columns'     => (string) absint( $s['columns'] ?? 3 ),
				'show_search' => self::yes( $s, 'show_search' ),
			)
		);
	}
}
