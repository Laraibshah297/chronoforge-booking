<?php
/**
 * Shared base for ChronoForge Elementor widgets.
 *
 * Gives every widget the same pickers (services, categories, staff, locations
 * loaded from the database) and the same Style tab: colours, typography,
 * corner radius, spacing and buttons. Styling works through the CSS custom
 * properties in cf-public.css, so one control restyles the whole widget.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;

abstract class CF_Elementor_Widget_Base extends \Elementor\Widget_Base {

	/**
	 * Cached option lists for this request.
	 *
	 * @var array
	 */
	private static $option_cache = array();

	public function get_categories() {
		return array( 'chronoforge-booking' );
	}

	public function get_script_depends() {
		return array( 'chronoforge-public' );
	}

	public function get_style_depends() {
		return array( 'chronoforge-public' );
	}

	public function get_custom_help_url() {
		return 'https://github.com/Laraibshah297/chronoforge-booking#elementor-widgets';
	}

	/**
	 * Rows from a plugin table as id => label, with a "none" choice first.
	 *
	 * @param string $what     services|categories|employees|locations|events.
	 * @param string $none     Label for the empty choice.
	 * @return array
	 */
	protected static function options( $what, $none ) {
		if ( ! isset( self::$option_cache[ $what ] ) ) {
			global $wpdb;
			$list = array();
			if ( class_exists( 'CF_DB' ) ) {
				$table = CF_DB::table( $what );
				switch ( $what ) {
					case 'employees':
						$rows = $wpdb->get_results( "SELECT id, CONCAT(first_name, ' ', last_name) AS label FROM {$table} WHERE status = 'active' ORDER BY first_name ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						break;
					case 'events':
						$rows = $wpdb->get_results( "SELECT id, CONCAT(title, ' (', event_date, ')') AS label FROM {$table} ORDER BY event_date DESC LIMIT 200", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						break;
					default:
						$rows = $wpdb->get_results( "SELECT id, name AS label FROM {$table} WHERE status = 'active' ORDER BY name ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				}
				foreach ( (array) $rows as $row ) {
					$list[ (string) $row['id'] ] = $row['label'];
				}
			}
			self::$option_cache[ $what ] = $list;
		}
		return array( '0' => $none ) + self::$option_cache[ $what ];
	}

	/**
	 * A SELECT control filled from the database.
	 *
	 * @param string $id    Control id.
	 * @param string $label Control label.
	 * @param string $what  Table (see options()).
	 * @param string $none  Label for "no preset".
	 * @param string $desc  Optional description.
	 */
	protected function add_record_select( $id, $label, $what, $none, $desc = '' ) {
		$this->add_control(
			$id,
			array(
				'label'       => $label,
				'type'        => Controls_Manager::SELECT,
				'default'     => '0',
				'options'     => self::options( $what, $none ),
				'description' => $desc,
			)
		);
	}

	/**
	 * Standard Style tab. Every widget renders inside `.cf-root`.
	 *
	 * @param array $opts sidebar (bool) adds the wizard sidebar colour; cards (string) selector for cards.
	 */
	protected function register_design_controls( $opts = array() ) {
		$root  = '{{WRAPPER}} .cf-root';
		$cards = $opts['cards'] ?? '';

		// Colours.
		$this->start_controls_section(
			'section_cf_colors',
			array(
				'label' => __( 'Colors', 'chronoforge-booking' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$colors = array(
			'accent_color'  => array( __( 'Brand color', 'chronoforge-booking' ), '--cf-accent-brand' ),
			'text_color'    => array( __( 'Text', 'chronoforge-booking' ), '--cf-text-primary' ),
			'muted_color'   => array( __( 'Secondary text', 'chronoforge-booking' ), '--cf-text-secondary' ),
			'surface_color' => array( __( 'Card background', 'chronoforge-booking' ), '--cf-bg-surface' ),
			'subtle_color'  => array( __( 'Soft background', 'chronoforge-booking' ), '--cf-bg-subtle' ),
			'border_color'  => array( __( 'Borders', 'chronoforge-booking' ), '--cf-border' ),
		);
		if ( ! empty( $opts['sidebar'] ) ) {
			$colors['sidebar_color'] = array( __( 'Sidebar background', 'chronoforge-booking' ), '--cf-sidebar-bg' );
		}
		foreach ( $colors as $id => $c ) {
			$this->add_control(
				$id,
				array(
					'label'     => $c[0],
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $root => $c[1] . ': {{VALUE}};' ),
				)
			);
		}
		$this->end_controls_section();

		// Typography.
		$this->start_controls_section(
			'section_cf_type',
			array(
				'label' => __( 'Typography', 'chronoforge-booking' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'cf_body_type',
				'label'    => __( 'Body text', 'chronoforge-booking' ),
				'selector' => $root,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'cf_heading_type',
				'label'    => __( 'Headings', 'chronoforge-booking' ),
				'selector' => "{$root} h2, {$root} h3, {$root} .cf-card-title, {$root} .cf-team-name",
			)
		);
		$this->end_controls_section();

		// Shape & spacing.
		$this->start_controls_section(
			'section_cf_box',
			array(
				'label' => __( 'Shape & Spacing', 'chronoforge-booking' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'cf_radius',
			array(
				'label'      => __( 'Corner radius', 'chronoforge-booking' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array(
					$root => '--cf-radius: {{SIZE}}{{UNIT}}; --cf-radius-md: calc({{SIZE}}{{UNIT}} * 0.75); --cf-radius-sm: calc({{SIZE}}{{UNIT}} * 0.56);',
				),
			)
		);
		$this->add_responsive_control(
			'cf_padding',
			array(
				'label'      => __( 'Outer padding', 'chronoforge-booking' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array( $root => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		if ( $cards ) {
			$card_sel = '{{WRAPPER}} ' . $cards;
			$this->add_group_control(
				Group_Control_Border::get_type(),
				array(
					'name'     => 'cf_card_border',
					'label'    => __( 'Card border', 'chronoforge-booking' ),
					'selector' => $card_sel,
				)
			);
			$this->add_group_control(
				Group_Control_Box_Shadow::get_type(),
				array(
					'name'     => 'cf_card_shadow',
					'label'    => __( 'Card shadow', 'chronoforge-booking' ),
					'selector' => $card_sel,
				)
			);
		}
		$this->end_controls_section();

		$this->register_button_style_controls( '{{WRAPPER}} .cf-btn-primary' );
	}

	/**
	 * Style controls for the main call-to-action buttons.
	 *
	 * @param string $selector Button selector.
	 */
	protected function register_button_style_controls( $selector ) {
		$this->start_controls_section(
			'section_cf_buttons',
			array(
				'label' => __( 'Buttons', 'chronoforge-booking' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'cf_btn_type',
				'selector' => $selector,
			)
		);
		$this->start_controls_tabs( 'cf_btn_tabs' );
		$this->start_controls_tab( 'cf_btn_normal', array( 'label' => __( 'Normal', 'chronoforge-booking' ) ) );
		$this->add_control(
			'cf_btn_color',
			array(
				'label'     => __( 'Text color', 'chronoforge-booking' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $selector => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'cf_btn_bg',
			array(
				'label'     => __( 'Background', 'chronoforge-booking' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $selector => 'background: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();
		$this->start_controls_tab( 'cf_btn_hover', array( 'label' => __( 'Hover', 'chronoforge-booking' ) ) );
		$this->add_control(
			'cf_btn_color_hover',
			array(
				'label'     => __( 'Text color', 'chronoforge-booking' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $selector . ':hover' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'cf_btn_bg_hover',
			array(
				'label'     => __( 'Background', 'chronoforge-booking' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $selector . ':hover' => 'background: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_responsive_control(
			'cf_btn_padding',
			array(
				'label'      => __( 'Padding', 'chronoforge-booking' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'separator'  => 'before',
				'selectors'  => array( $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'cf_btn_radius',
			array(
				'label'      => __( 'Corner radius', 'chronoforge-booking' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( $selector => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Setting value as a string id ("0" when empty).
	 *
	 * @param array  $settings Widget settings.
	 * @param string $key      Setting key.
	 * @return string
	 */
	protected static function id_setting( $settings, $key ) {
		return (string) absint( $settings[ $key ] ?? 0 );
	}

	/**
	 * Is a SWITCHER setting on?
	 *
	 * @param array  $settings Widget settings.
	 * @param string $key      Setting key.
	 * @param bool   $default  Default.
	 * @return string yes|no
	 */
	protected static function yes( $settings, $key, $default = true ) {
		if ( ! isset( $settings[ $key ] ) ) {
			return $default ? 'yes' : 'no';
		}
		return 'yes' === $settings[ $key ] ? 'yes' : 'no';
	}
}
