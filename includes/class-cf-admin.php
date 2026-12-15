<?php
/**
 * ChronoForge WP-Admin Command Center Menu & SPA Mount
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Admin {

	/**
	 * Initialize admin menu and CSV export handler
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_csv_export' ) );
	}

	/**
	 * Register top-level ChronoForge menu and submenus in wp-admin
	 */
	public static function register_menu() {
		add_menu_page(
			__( 'ChronoForge Booking', 'chronoforge-booking' ),
			__( 'Bookings', 'chronoforge-booking' ),
			CF_REST::admin_capability(),
			'chronoforge',
			array( __CLASS__, 'render_admin_spa' ),
			'dashicons-calendar-alt',
			26
		);

		$subpages = array(
			'dashboard'    => __( '%s', 'chronoforge-booking' ),
			'calendar'     => __( '%s', 'chronoforge-booking' ),
			'appointments' => __( '%s', 'chronoforge-booking' ),
			'services'     => __( '%s', 'chronoforge-booking' ),
			'employees'    => __( '%s', 'chronoforge-booking' ),
			'events'       => __( '%s', 'chronoforge-booking' ),
			'customers'    => __( '%s', 'chronoforge-booking' ),
			'coupons'      => __( '%s', 'chronoforge-booking' ),
			'settings'     => __( '%s', 'chronoforge-booking' ),
		);

		if ( ! CF_Roles::can_edit_settings() ) {
			unset( $subpages['settings'] );
		}

		foreach ( $subpages as $slug => $label ) {
			add_submenu_page(
				'chronoforge',
				/* translators: %s: admin page name. */
				sprintf( __( 'ChronoForge — %s', 'chronoforge-booking' ), $label ),
				$label,
				CF_REST::admin_capability(),
				'dashboard' === $slug ? 'chronoforge' : 'chronoforge-' . $slug,
				array( __CLASS__, 'render_admin_spa' )
			);
		}
	}

	/**
	 * Render the Admin Command Center SPA Root Mount
	 */
	public static function render_admin_spa() {
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : 'chronoforge'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab  = str_replace( 'chronoforge-', '', $page );
		if ( 'chronoforge' === $tab ) {
			$tab = 'dashboard';
		}
		?>
		<div class="wrap cf-admin-wrap">
			<div id="chronoforge-admin-app" data-initial-tab="<?php echo esc_attr( $tab ); ?>">
				<div class="cf-admin-loading">
					<h2><?php esc_html_e( 'Loading bookings…', 'chronoforge-booking' ); ?></h2>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Export Appointments CSV when ?cf_export_csv=appointments is requested in wp-admin
	 */
	public static function handle_csv_export() {
		if ( empty( $_GET['cf_export_csv'] ) || ! CF_Roles::can_manage() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		check_admin_referer( 'cf_export_csv_nonce' );

		global $wpdb;
		$t_appts     = CF_DB::table( 'appointments' );
		$t_services  = CF_DB::table( 'services' );
		$t_employees = CF_DB::table( 'employees' );
		$t_customers = CF_DB::table( 'customers' );

		$rows = $wpdb->get_results(
			"SELECT a.booking_code, a.booking_date, a.start_time, a.end_time, s.name AS service,
			        CONCAT(e.first_name, ' ', e.last_name) AS staff,
			        CONCAT(c.first_name, ' ', c.last_name) AS customer, c.email, c.phone,
			        a.total_amount, a.paid_amount, a.payment_method, a.payment_status, a.status
			FROM {$t_appts} a
			LEFT JOIN {$t_services} s ON a.service_id = s.id
			LEFT JOIN {$t_employees} e ON a.employee_id = e.id
			LEFT JOIN {$t_customers} c ON a.customer_id = c.id
			ORDER BY a.booking_date DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=chronoforge-bookings-' . gmdate( 'Y-m-d' ) . '.csv' );

		$output = fopen( 'php://output', 'w' );
		fputcsv( $output, array( __( 'Booking Code', 'chronoforge-booking' ), __( 'Date', 'chronoforge-booking' ), __( 'Start', 'chronoforge-booking' ), __( 'End', 'chronoforge-booking' ), __( 'Service', 'chronoforge-booking' ), __( 'Staff', 'chronoforge-booking' ), __( 'Customer', 'chronoforge-booking' ), __( 'Email', 'chronoforge-booking' ), __( 'Phone', 'chronoforge-booking' ), __( 'Total', 'chronoforge-booking' ), __( 'Paid', 'chronoforge-booking' ), __( 'Gateway', 'chronoforge-booking' ), __( 'Payment Status', 'chronoforge-booking' ), __( 'Status', 'chronoforge-booking' ) ) );
		foreach ( $rows as $row ) {
			fputcsv( $output, array_map( array( 'CF_Security', 'csv_cell' ), $row ) );
		}
		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
