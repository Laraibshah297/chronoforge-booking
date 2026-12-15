<?php
/**
 * ChronoForge Front-End Shortcodes & Gutenberg Block Renderers
 *
 * Shortcodes:
 * - [chronoforge_booking]         Split-Pane Step-by-Step Booking Wizard
 * - [chronoforge_catalog]         Filterable Service Catalog Grid
 * - [chronoforge_events]          Events & Workshops Ticket Calendar
 * - [chronoforge_customer_portal] Customer Self-Service Reschedule/Cancel Portal
 * - [chronoforge_staff_portal]    Employee Daily Agenda & Attendance Portal
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Shortcodes {

	/**
	 * Register all shortcodes
	 */
	public static function init() {
		add_shortcode( 'chronoforge_booking', array( __CLASS__, 'render_booking_wizard' ) );
		add_shortcode( 'chronoforge_catalog', array( __CLASS__, 'render_service_catalog' ) );
		add_shortcode( 'chronoforge_events', array( __CLASS__, 'render_events_calendar' ) );
		add_shortcode( 'chronoforge_customer_portal', array( __CLASS__, 'render_customer_portal' ) );
		add_shortcode( 'chronoforge_staff_portal', array( __CLASS__, 'render_staff_portal' ) );
	}

	/**
	 * Build inline CSS custom property overrides from shortcode/Elementor attributes
	 *
	 * @param array $atts Shortcode or widget attributes.
	 * @return string
	 */
	private static function build_inline_style( $atts ) {
		$styles = array();
		if ( ! empty( $atts['accent'] ) ) {
			$styles[] = '--cf-accent-brand:' . esc_attr( $atts['accent'] );
		}
		if ( ! empty( $atts['surface'] ) ) {
			$styles[] = '--cf-bg-surface:' . esc_attr( $atts['surface'] );
		}
		if ( ! empty( $atts['radius'] ) ) {
			$styles[] = '--cf-radius:' . esc_attr( $atts['radius'] );
		}
		return ! empty( $styles ) ? implode( ';', $styles ) : '';
	}

	/**
	 * [chronoforge_booking] — Split-Pane Step-by-Step Booking Wizard
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_booking_wizard( $atts = array() ) {
		wp_enqueue_style( 'chronoforge-public' );
		wp_enqueue_script( 'chronoforge-public' );

		$atts = shortcode_atts(
			array(
				'service'      => '0',
				'category'     => '0',
				'employee'     => '0',
				'location'     => '0',
				'accent'       => '',
				'surface'      => '',
				'radius'       => '',
				'show_sidebar' => 'yes',
				'title'        => __( 'Schedule Your Appointment', 'chronoforge-booking' ),
			),
			$atts,
			'chronoforge_booking'
		);

		$style_attr = self::build_inline_style( $atts );

		ob_start();
		?>
		<div class="cf-root cf-wizard-mount"
			data-cf-view="wizard"
			data-cf-service="<?php echo esc_attr( $atts['service'] ); ?>"
			data-cf-category="<?php echo esc_attr( $atts['category'] ); ?>"
			data-cf-employee="<?php echo esc_attr( $atts['employee'] ); ?>"
			data-cf-location="<?php echo esc_attr( $atts['location'] ); ?>"
			data-cf-sidebar="<?php echo esc_attr( $atts['show_sidebar'] ); ?>"
			data-cf-title="<?php echo esc_attr( $atts['title'] ); ?>"
			<?php echo $style_attr ? 'style="' . esc_attr( $style_attr ) . '"' : ''; ?>>
			<div class="cf-skeleton-shell">
				<div class="cf-skeleton-bar"></div>
				<div class="cf-skeleton-grid"></div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * [chronoforge_catalog] — Filterable Service Catalog Grid
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_service_catalog( $atts = array() ) {
		wp_enqueue_style( 'chronoforge-public' );
		wp_enqueue_script( 'chronoforge-public' );

		$atts = shortcode_atts(
			array(
				'category'    => '0',
				'columns'     => '3',
				'show_search' => 'yes',
				'accent'      => '',
				'surface'     => '',
				'radius'      => '',
			),
			$atts,
			'chronoforge_catalog'
		);

		$style_attr = self::build_inline_style( $atts );

		ob_start();
		?>
		<div class="cf-root cf-catalog-mount"
			data-cf-view="catalog"
			data-cf-category="<?php echo esc_attr( $atts['category'] ); ?>"
			data-cf-columns="<?php echo esc_attr( $atts['columns'] ); ?>"
			data-cf-search="<?php echo esc_attr( $atts['show_search'] ); ?>"
			<?php echo $style_attr ? 'style="' . esc_attr( $style_attr ) . '"' : ''; ?>>
			<div class="cf-skeleton-shell">
				<div class="cf-skeleton-bar"></div>
				<div class="cf-skeleton-grid"></div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * [chronoforge_events] — Upcoming Workshops & Multi-Seat Events Calendar
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_events_calendar( $atts = array() ) {
		wp_enqueue_style( 'chronoforge-public' );
		wp_enqueue_script( 'chronoforge-public' );

		$atts = shortcode_atts(
			array(
				'limit'   => '6',
				'accent'  => '',
				'surface' => '',
				'radius'  => '',
			),
			$atts,
			'chronoforge_events'
		);

		$style_attr = self::build_inline_style( $atts );

		ob_start();
		?>
		<div class="cf-root cf-events-mount"
			data-cf-view="events"
			data-cf-limit="<?php echo esc_attr( $atts['limit'] ); ?>"
			<?php echo $style_attr ? 'style="' . esc_attr( $style_attr ) . '"' : ''; ?>>
			<div class="cf-skeleton-shell">
				<div class="cf-skeleton-bar"></div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * [chronoforge_customer_portal] — Self-Service Customer Reschedule/Cancel Portal
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_customer_portal( $atts = array() ) {
		wp_enqueue_style( 'chronoforge-public' );
		wp_enqueue_script( 'chronoforge-public' );

		$atts       = shortcode_atts( array( 'accent' => '' ), $atts, 'chronoforge_customer_portal' );
		$style_attr = self::build_inline_style( $atts );

		ob_start();
		?>
		<div class="cf-root cf-portal-mount"
			data-cf-view="customer_portal"
			<?php echo $style_attr ? 'style="' . esc_attr( $style_attr ) . '"' : ''; ?>>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * [chronoforge_staff_portal] — Employee Agenda & Check-In Portal
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_staff_portal( $atts = array() ) {
		wp_enqueue_style( 'chronoforge-public' );
		wp_enqueue_script( 'chronoforge-public' );

		$atts       = shortcode_atts( array( 'accent' => '' ), $atts, 'chronoforge_staff_portal' );
		$style_attr = self::build_inline_style( $atts );

		ob_start();
		?>
		<div class="cf-root cf-staff-mount"
			data-cf-view="staff_portal"
			<?php echo $style_attr ? 'style="' . esc_attr( $style_attr ) . '"' : ''; ?>>
		</div>
		<?php
		return ob_get_clean();
	}
}
