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
		add_shortcode( 'chronoforge_button', array( __CLASS__, 'render_book_button' ) );
		add_shortcode( 'chronoforge_team', array( __CLASS__, 'render_team' ) );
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
		$columns    = min( 4, max( 1, absint( $atts['columns'] ) ) );
		$style_attr = trim( $style_attr . ';--cf-columns:' . $columns, ';' );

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

	/**
	 * [chronoforge_button] — "Book now" button. Opens the booking form in a popup,
	 * or links to a page when url="" is given.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_book_button( $atts = array() ) {
		wp_enqueue_style( 'chronoforge-public' );
		wp_enqueue_script( 'chronoforge-public' );

		$atts = shortcode_atts(
			array(
				'text'     => '',
				'service'  => '0',
				'category' => '0',
				'employee' => '0',
				'location' => '0',
				'title'    => '',
				'url'      => '',
				'new_tab'  => 'no',
				'align'    => '',
				'accent'   => '',
				'radius'   => '',
			),
			$atts,
			'chronoforge_button'
		);
		$text  = '' !== trim( $atts['text'] ) ? $atts['text'] : __( 'Book now', 'chronoforge-booking' );
		$style = self::build_inline_style( $atts );
		if ( in_array( $atts['align'], array( 'left', 'center', 'right' ), true ) ) {
			$style = trim( $style . ';text-align:' . $atts['align'], ';' );
		}

		ob_start();
		?>
		<div class="cf-root cf-book-button-wrap"<?php echo $style ? ' style="' . esc_attr( $style ) . '"' : ''; ?>>
			<?php if ( '' !== $atts['url'] ) : ?>
				<a class="cf-btn cf-btn-primary cf-book-now" href="<?php echo esc_url( $atts['url'] ); ?>"<?php echo 'yes' === $atts['new_tab'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $text ); ?></a>
			<?php else : ?>
				<button type="button" class="cf-btn cf-btn-primary cf-book-now" data-cf-popup
					data-cf-service="<?php echo esc_attr( absint( $atts['service'] ) ); ?>"
					data-cf-category="<?php echo esc_attr( absint( $atts['category'] ) ); ?>"
					data-cf-employee="<?php echo esc_attr( absint( $atts['employee'] ) ); ?>"
					data-cf-location="<?php echo esc_attr( absint( $atts['location'] ) ); ?>"
					data-cf-title="<?php echo esc_attr( $atts['title'] ); ?>"><?php echo esc_html( $text ); ?></button>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * [chronoforge_team] — Staff cards with photo, title, bio, services and a booking button.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_team( $atts = array() ) {
		global $wpdb;
		wp_enqueue_style( 'chronoforge-public' );
		wp_enqueue_script( 'chronoforge-public' );

		$atts = shortcode_atts(
			array(
				'service'       => '0',
				'ids'           => '',
				'columns'       => '3',
				'show_bio'      => 'yes',
				'show_services' => 'yes',
				'show_button'   => 'yes',
				/* translators: %s: staff member's first name. */
				'button_text'   => __( 'Book with %s', 'chronoforge-booking' ),
				'accent'        => '',
				'surface'       => '',
				'radius'        => '',
			),
			$atts,
			'chronoforge_team'
		);

		$t_emp  = CF_DB::table( 'employees' );
		$t_map  = CF_DB::table( 'employee_services' );
		$t_srv  = CF_DB::table( 'services' );
		$where  = "e.status = 'active'";
		$params = array();
		$sid    = absint( $atts['service'] );
		if ( $sid ) {
			$where   .= " AND e.id IN (SELECT employee_id FROM {$t_map} WHERE service_id = %d)";
			$params[] = $sid;
		}
		$ids = array_filter( array_map( 'absint', explode( ',', (string) $atts['ids'] ) ) );
		if ( $ids ) {
			$where .= ' AND e.id IN (' . implode( ',', $ids ) . ')';
		}
		$sql       = "SELECT e.id, e.first_name, e.last_name, e.title, e.bio, e.avatar_url, e.badge_color FROM {$t_emp} e WHERE {$where} ORDER BY e.id ASC";
		$employees = $wpdb->get_results( $params ? $wpdb->prepare( $sql, $params ) : $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		$services_by_emp = array();
		if ( $employees && 'yes' === $atts['show_services'] ) {
			$rows = $wpdb->get_results( "SELECT m.employee_id, s.name FROM {$t_map} m JOIN {$t_srv} s ON s.id = m.service_id WHERE s.status = 'active' ORDER BY s.sort_order ASC, s.name ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			foreach ( $rows as $r ) {
				$services_by_emp[ (int) $r['employee_id'] ][] = $r['name'];
			}
		}

		$columns = min( 4, max( 1, absint( $atts['columns'] ) ) );
		$style   = trim( self::build_inline_style( $atts ) . ';--cf-columns:' . $columns, ';' );
		$label   = '' !== trim( (string) $atts['button_text'] ) ? (string) $atts['button_text'] : __( 'Book with %s', 'chronoforge-booking' );

		ob_start();
		?>
		<div class="cf-root cf-team" style="<?php echo esc_attr( $style ); ?>">
			<?php if ( ! $employees ) : ?>
				<p class="cf-card-desc"><?php esc_html_e( 'No team members to show yet.', 'chronoforge-booking' ); ?></p>
			<?php else : ?>
			<div class="cf-team-grid">
				<?php
				foreach ( $employees as $e ) :
					$name     = trim( $e['first_name'] . ' ' . $e['last_name'] );
					$initials = strtoupper( mb_substr( $e['first_name'], 0, 1 ) . mb_substr( $e['last_name'], 0, 1 ) );
					$color    = sanitize_hex_color( $e['badge_color'] ) ? $e['badge_color'] : '#0f172a';
					?>
					<div class="cf-team-card" data-employee-id="<?php echo esc_attr( $e['id'] ); ?>">
						<?php if ( ! empty( $e['avatar_url'] ) ) : ?>
							<img class="cf-team-photo" src="<?php echo esc_url( $e['avatar_url'] ); ?>" alt="<?php echo esc_attr( $name ); ?>" loading="lazy" />
						<?php else : ?>
							<span class="cf-team-photo cf-team-initials" style="background:<?php echo esc_attr( $color ); ?>;" aria-hidden="true"><?php echo esc_html( $initials ); ?></span>
						<?php endif; ?>
						<h3 class="cf-team-name"><?php echo esc_html( $name ); ?></h3>
						<?php if ( ! empty( $e['title'] ) ) : ?>
							<p class="cf-team-title"><?php echo esc_html( $e['title'] ); ?></p>
						<?php endif; ?>
						<?php if ( 'yes' === $atts['show_bio'] && ! empty( $e['bio'] ) ) : ?>
							<p class="cf-card-desc cf-team-bio"><?php echo esc_html( $e['bio'] ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $services_by_emp[ (int) $e['id'] ] ) ) : ?>
							<div class="cf-team-services">
								<?php foreach ( $services_by_emp[ (int) $e['id'] ] as $srv_name ) : ?>
									<span class="cf-meta-pill"><?php echo esc_html( $srv_name ); ?></span>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
						<?php if ( 'yes' === $atts['show_button'] ) : ?>
							<button type="button" class="cf-btn cf-btn-primary cf-book-now" data-cf-popup
								data-cf-employee="<?php echo esc_attr( $e['id'] ); ?>"
								data-cf-service="<?php echo esc_attr( $sid ); ?>"><?php echo esc_html( str_replace( '%s', $e['first_name'], $label ) ); ?></button>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
