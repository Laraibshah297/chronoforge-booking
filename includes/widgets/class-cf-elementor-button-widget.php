<?php
/**
 * Elementor widget: "Book now" button that opens the booking form in a popup.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;

class CF_Elementor_Button_Widget extends CF_Elementor_Widget_Base {

	public function get_name() {
		return 'chronoforge_book_button';
	}

	public function get_title() {
		return __( 'Book Now Button', 'chronoforge-booking' );
	}

	public function get_icon() {
		return 'eicon-button';
	}

	public function get_keywords() {
		return array( 'button', 'book now', 'popup', 'modal', 'booking', 'chronoforge' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Button', 'chronoforge-booking' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'chronoforge-booking' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Book now', 'chronoforge-booking' ),
			)
		);
		$this->add_control(
			'action',
			array(
				'label'   => __( 'On click', 'chronoforge-booking' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'popup',
				'options' => array(
					'popup' => __( 'Open booking form in a popup', 'chronoforge-booking' ),
					'link'  => __( 'Go to a page', 'chronoforge-booking' ),
				),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'     => __( 'Link', 'chronoforge-booking' ),
				'type'      => Controls_Manager::URL,
				'condition' => array( 'action' => 'link' ),
			)
		);
		$this->add_record_select( 'service_id', __( 'Service', 'chronoforge-booking' ), 'services', __( 'Customer chooses', 'chronoforge-booking' ) );
		$this->add_record_select( 'employee_id', __( 'Staff member', 'chronoforge-booking' ), 'employees', __( 'Any available', 'chronoforge-booking' ) );
		$this->add_record_select( 'category_id', __( 'Show category', 'chronoforge-booking' ), 'categories', __( 'All categories', 'chronoforge-booking' ) );
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'chronoforge-booking' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'    => array(
						'title' => __( 'Left', 'chronoforge-booking' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'  => array(
						'title' => __( 'Center', 'chronoforge-booking' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'   => array(
						'title' => __( 'Right', 'chronoforge-booking' ),
						'icon'  => 'eicon-text-align-right',
					),
					'stretch' => array(
						'title' => __( 'Full width', 'chronoforge-booking' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'selectors_dictionary' => array(
					'left'    => 'text-align:left;',
					'center'  => 'text-align:center;',
					'right'   => 'text-align:right;',
					'stretch' => '--cf-button-width:100%;',
				),
				'selectors' => array( '{{WRAPPER}} .cf-book-button-wrap' => '{{VALUE}}' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_cf_colors',
			array(
				'label' => __( 'Popup', 'chronoforge-booking' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'accent_color',
			array(
				'label'     => __( 'Brand color', 'chronoforge-booking' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cf-root' => '--cf-accent-brand: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
		$this->register_button_style_controls( '{{WRAPPER}} .cf-book-now' );
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$atts = array(
			'text'     => $s['text'] ?? '',
			'service'  => self::id_setting( $s, 'service_id' ),
			'employee' => self::id_setting( $s, 'employee_id' ),
			'category' => self::id_setting( $s, 'category_id' ),
		);
		if ( 'link' === ( $s['action'] ?? 'popup' ) && ! empty( $s['link']['url'] ) ) {
			$atts['url']        = $s['link']['url'];
			$atts['new_tab']    = ! empty( $s['link']['is_external'] ) ? 'yes' : 'no';
		}
		echo CF_Shortcodes::render_book_button( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
