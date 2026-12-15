<?php
/**
 * Optional demo catalog: categories, services, extras, staff, shifts, events, coupons and a sample booking.
 *
 * Nothing here runs automatically. The site owner imports it from the dashboard
 * ("Load demo data") on an empty site, or a developer runs CF_Demo::import().
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Demo {

	/**
	 * Demo data may only be imported into a site that has no services, staff or bookings yet.
	 *
	 * @return bool
	 */
	public static function can_import() {
		global $wpdb;
		foreach ( array( 'services', 'employees', 'appointments', 'categories' ) as $table ) {
			$t = CF_DB::table( $table );
			if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" ) > 0 ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
				return false;
			}
		}
		return true;
	}

	/**
	 * Seed plug-and-play demo categories, services, extras, staff, shifts, events, and coupons if tables are empty
	 */
	public static function import() {
		global $wpdb;

		if ( ! self::can_import() ) {
			return false;
		}
		$t_categories = CF_DB::table( 'categories' );

		// 1. Seed Categories
		$categories = array(
			array(
				'name'        => 'Strategy & Advisory',
				'slug'        => 'strategy-advisory',
				'description' => '1-on-1 executive consulting, architecture reviews, and growth roadmaps.',
				'color'       => '#2563eb',
				'sort_order'  => 1,
			),
			array(
				'name'        => 'Clinical & Aesthetic Care',
				'slug'        => 'clinical-aesthetic',
				'description' => 'Specialist consultations, diagnostics, and personalized treatment sessions.',
				'color'       => '#0ea5e9',
				'sort_order'  => 2,
			),
			array(
				'name'        => 'Performance & Recovery',
				'slug'        => 'performance-recovery',
				'description' => 'Athletic physiotherapy, sports recovery, and guided group sessions.',
				'color'       => '#10b981',
				'sort_order'  => 3,
			),
		);
		$cat_ids = array();
		foreach ( $categories as $cat ) {
			$wpdb->insert( $t_categories, $cat );
			$cat_ids[] = (int) $wpdb->insert_id;
		}

		// 2. Seed Locations (reuse the default location created on activation).
		$t_locations = CF_DB::table( 'locations' );
		$wpdb->query( "DELETE FROM {$t_locations}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery -- No bookings exist yet (checked by can_import()).
		$wpdb->insert(
			$t_locations,
			array(
				'name'       => 'Downtown Flagship Suite',
				'address'    => '450 Lexington Ave, Suite 1200',
				'phone'      => '+1 (555) 234-5678',
				'timezone'   => 'UTC',
				'is_virtual' => 0,
			)
		);
		$loc_hq = (int) $wpdb->insert_id;

		$wpdb->insert(
			$t_locations,
			array(
				'name'        => 'Virtual HD Consultation Room',
				'address'     => 'Google Meet / Zoom Direct Link',
				'phone'       => '+1 (555) 234-5679',
				'timezone'    => 'UTC',
				'is_virtual'  => 1,
				'meeting_url' => 'https://meet.google.com/chronoforge-room',
			)
		);

		// 3. Seed Services (with deposits, buffers, custom fields, and group capacity)
		$t_services = CF_DB::table( 'services' );
		$default_custom_fields = wp_json_encode(
			array(
				array(
					'id'       => 'goal',
					'label'    => 'Primary Objective for This Session',
					'type'     => 'text',
					'required' => true,
				),
				array(
					'id'       => 'experience_level',
					'label'    => 'Preferred Session Format',
					'type'     => 'select',
					'options'  => array( 'In-Person Flagship Suite', 'Virtual Video Session' ),
					'required' => false,
				),
			)
		);

		$services_data = array(
			array(
				'category_id'        => $cat_ids[0],
				'name'               => 'Executive Strategy & Roadmap Session',
				'description'        => 'Comprehensive 60-minute 1-on-1 discovery and actionable execution plan tailored to your business targets.',
				'duration'           => 60,
				'slot_step'          => 30,
				'buffer_before'      => 0,
				'buffer_after'       => 15,
				'price'              => 150.00,
				'deposit_type'       => 'percentage',
				'deposit_amount'     => 30.00,
				'min_capacity'       => 1,
				'max_capacity'       => 3,
				'allow_recurring'    => 1,
				'color'              => '#2563eb',
				'custom_fields_json' => $default_custom_fields,
				'sort_order'         => 1,
			),
			array(
				'category_id'        => $cat_ids[0],
				'name'               => 'Deep Systems Architecture & Performance Audit',
				'description'        => '90-minute technical & operational teardown with a complete prioritized remediation blueprint.',
				'duration'           => 90,
				'slot_step'          => 30,
				'buffer_before'      => 15,
				'buffer_after'       => 15,
				'price'              => 260.00,
				'deposit_type'       => 'fixed',
				'deposit_amount'     => 75.00,
				'min_capacity'       => 1,
				'max_capacity'       => 5,
				'allow_recurring'    => 0,
				'color'              => '#1d4ed8',
				'custom_fields_json' => $default_custom_fields,
				'sort_order'         => 2,
			),
			array(
				'category_id'        => $cat_ids[1],
				'name'               => 'Precision Diagnostic & Wellness Assessment',
				'description'        => 'Full clinical baseline screening, biomarker analysis review, and tailored longevity protocol.',
				'duration'           => 45,
				'slot_step'          => 30,
				'buffer_before'      => 0,
				'buffer_after'       => 15,
				'price'              => 180.00,
				'deposit_type'       => 'percentage',
				'deposit_amount'     => 25.00,
				'min_capacity'       => 1,
				'max_capacity'       => 1,
				'allow_recurring'    => 1,
				'color'              => '#0ea5e9',
				'custom_fields_json' => $default_custom_fields,
				'sort_order'         => 3,
			),
			array(
				'category_id'        => $cat_ids[2],
				'name'               => 'Athletic Mobility & Myofascial Recovery',
				'description'        => 'Targeted 60-minute physical recovery protocol combining neuromuscular release and mobility coaching.',
				'duration'           => 60,
				'slot_step'          => 30,
				'buffer_before'      => 0,
				'buffer_after'       => 10,
				'price'              => 120.00,
				'deposit_type'       => 'none',
				'deposit_amount'     => 0.00,
				'min_capacity'       => 1,
				'max_capacity'       => 4,
				'allow_recurring'    => 1,
				'color'              => '#10b981',
				'custom_fields_json' => $default_custom_fields,
				'sort_order'         => 4,
			),
		);

		$service_ids = array();
		foreach ( $services_data as $srv ) {
			$wpdb->insert( $t_services, $srv );
			$service_ids[] = (int) $wpdb->insert_id;
		}

		// 4. Seed Service Extras (Add-ons)
		$t_extras = CF_DB::table( 'service_extras' );
		$extras   = array(
			array(
				'service_id'   => $service_ids[0],
				'name'         => 'Written Action Roadmap PDF Deliverable',
				'description'  => 'Receive a 10-page custom executive summary within 24 hours of your session.',
				'price'        => 35.00,
				'duration'     => 15,
				'max_quantity' => 1,
			),
			array(
				'service_id'   => $service_ids[0],
				'name'         => '14-Day Priority Follow-Up Review Call',
				'description'  => 'Adds a dedicated follow-up check-in to review implementation progress.',
				'price'        => 45.00,
				'duration'     => 15,
				'max_quantity' => 1,
			),
			array(
				'service_id'   => $service_ids[1],
				'name'         => 'Security & Compliance Checklist Add-On',
				'description'  => 'Extended audit covering OWASP, data privacy, and access controls.',
				'price'        => 60.00,
				'duration'     => 30,
				'max_quantity' => 1,
			),
			array(
				'service_id'   => $service_ids[2],
				'name'         => 'Comprehensive Micronutrient Panel Review',
				'description'  => 'In-depth walkthrough of lab markers with supplementation protocol.',
				'price'        => 40.00,
				'duration'     => 15,
				'max_quantity' => 1,
			),
			array(
				'service_id'   => $service_ids[3],
				'name'         => 'NormaTec Compression & Cryo Finish (+20 min)',
				'description'  => 'Post-session pneumatic compression recovery boost.',
				'price'        => 30.00,
				'duration'     => 20,
				'max_quantity' => 2,
			),
		);
		foreach ( $extras as $ext ) {
			$wpdb->insert( $t_extras, $ext );
		}

		// 5. Seed Employees / Staff
		$t_employees = CF_DB::table( 'employees' );
		$staff_list  = array(
			array(
				'location_id'  => $loc_hq,
				'first_name'   => 'Dr. Sarah',
				'last_name'    => 'Jenkins',
				'email'        => 'sarah.jenkins@chronoforge.demo',
				'phone'        => '+1 (555) 301-1101',
				'title'        => 'Principal Strategist & Lead Consultant',
				'bio'          => '12+ years advising high-growth teams and clinical enterprises.',
				'badge_color'  => '#2563eb',
				'portal_token' => bin2hex( random_bytes( 16 ) ),
			),
			array(
				'location_id'  => $loc_hq,
				'first_name'   => 'Marcus',
				'last_name'    => 'Vance',
				'email'        => 'marcus.vance@chronoforge.demo',
				'phone'        => '+1 (555) 301-1102',
				'title'        => 'Senior Systems Architect',
				'bio'          => 'Specializes in enterprise scaling, workflow automation, and performance audits.',
				'badge_color'  => '#0f172a',
				'portal_token' => bin2hex( random_bytes( 16 ) ),
			),
			array(
				'location_id'  => $loc_hq,
				'first_name'   => 'Elena',
				'last_name'    => 'Rostova',
				'email'        => 'elena.rostova@chronoforge.demo',
				'phone'        => '+1 (555) 301-1103',
				'title'        => 'Clinical Recovery & Performance Lead',
				'bio'          => 'Board-certified sports recovery specialist and longevity practitioner.',
				'badge_color'  => '#10b981',
				'portal_token' => bin2hex( random_bytes( 16 ) ),
			),
		);

		$emp_ids = array();
		foreach ( $staff_list as $st ) {
			$wpdb->insert( $t_employees, $st );
			$emp_ids[] = (int) $wpdb->insert_id;
		}

		// 6. Map Employees to Services & Seed Weekly Working Schedules (Mon-Sat 09:00-18:00, Lunch 13:00-14:00)
		$t_emp_srv   = CF_DB::table( 'employee_services' );
		$t_schedules = CF_DB::table( 'employee_schedules' );

		foreach ( $emp_ids as $emp_id ) {
			foreach ( $service_ids as $srv_id ) {
				$wpdb->insert(
					$t_emp_srv,
					array(
						'employee_id' => $emp_id,
						'service_id'  => $srv_id,
					)
				);
			}

			for ( $day = 1; $day <= 7; $day++ ) {
				$is_working = ( $day <= 6 ) ? 1 : 0; // Working Monday through Saturday
				$wpdb->insert(
					$t_schedules,
					array(
						'employee_id' => $emp_id,
						'day_of_week' => $day,
						'start_time'  => '09:00:00',
						'end_time'    => '18:00:00',
						'break_start' => '13:00:00',
						'break_end'   => '14:00:00',
						'is_working'  => $is_working,
					)
				);
			}
		}

		// 7. Seed Upcoming Events & Workshops
		$t_events = CF_DB::table( 'events' );
		$wpdb->insert(
			$t_events,
			array(
				'title'        => 'AI-Native Operations & Automation Masterclass',
				'description'  => 'Live 3-hour interactive workshop on deploying autonomous workflows, CRM pipelines, and revenue systems.',
				'organizer_id' => $emp_ids[0],
				'location_id'  => $loc_hq,
				'event_date'   => gmdate( 'Y-m-d', strtotime( '+5 days' ) ),
				'start_time'   => '14:00:00',
				'end_time'     => '17:00:00',
				'price'        => 89.00,
				'max_capacity' => 25,
				'booked_count' => 18,
				'color'        => '#2563eb',
				'status'       => 'open',
			)
		);

		$wpdb->insert(
			$t_events,
			array(
				'title'        => 'High-Performance Longevity & Mobility Clinic',
				'description'  => 'Small-group guided diagnostic and physical recovery summit with live practitioner Q&A.',
				'organizer_id' => $emp_ids[2],
				'location_id'  => $loc_hq,
				'event_date'   => gmdate( 'Y-m-d', strtotime( '+10 days' ) ),
				'start_time'   => '10:00:00',
				'end_time'     => '13:00:00',
				'price'        => 65.00,
				'max_capacity' => 20,
				'booked_count' => 7,
				'color'        => '#10b981',
				'status'       => 'open',
			)
		);

		// 8. Seed Sample Coupon Codes
		$t_coupons = CF_DB::table( 'coupons' );
		$wpdb->insert(
			$t_coupons,
			array(
				'code'             => 'WELCOME20',
				'discount_type'    => 'percentage',
				'discount_value'   => 20.00,
				'max_uses'         => 500,
				'used_count'       => 3,
				'min_order_amount' => 50.00,
				'expires_at'       => gmdate( 'Y-m-d', strtotime( '+365 days' ) ),
				'status'           => 'active',
			)
		);

		$wpdb->insert(
			$t_coupons,
			array(
				'code'             => 'VIP50',
				'discount_type'    => 'fixed',
				'discount_value'   => 50.00,
				'max_uses'         => 100,
				'used_count'       => 1,
				'min_order_amount' => 150.00,
				'expires_at'       => gmdate( 'Y-m-d', strtotime( '+365 days' ) ),
				'status'           => 'active',
			)
		);

		// 9. Seed 2 Sample Customers & Bookings so Dashboard Analytics look rich immediately
		$t_customers    = CF_DB::table( 'customers' );
		$t_appointments = CF_DB::table( 'appointments' );
		$t_payments     = CF_DB::table( 'payments' );

		$wpdb->insert(
			$t_customers,
			array(
				'first_name'     => 'Daniel',
				'last_name'      => 'Mercer',
				'email'          => 'daniel.mercer@example.com',
				'phone'          => '+1 (555) 890-4411',
				'timezone'       => 'America/New_York',
				'total_bookings' => 1,
				'total_spent'    => 150.00,
				'portal_token'   => bin2hex( random_bytes( 16 ) ),
			)
		);
		$cust_1 = (int) $wpdb->insert_id;

		$tomorrow = gmdate( 'Y-m-d', strtotime( '+1 day' ) );
		if ( '7' === gmdate( 'N', strtotime( $tomorrow ) ) ) {
			$tomorrow = gmdate( 'Y-m-d', strtotime( '+2 days' ) );
		}

		$wpdb->insert(
			$t_appointments,
			array(
				'booking_code'      => 'CF-100241',
				'service_id'        => $service_ids[0],
				'employee_id'       => $emp_ids[0],
				'customer_id'       => $cust_1,
				'location_id'       => $loc_hq,
				'booking_date'      => $tomorrow,
				'start_time'        => '10:00:00',
				'end_time'          => '11:00:00',
				'duration'          => 60,
				'persons'           => 1,
				'total_amount'      => 150.00,
				'deposit_amount'    => 45.00,
				'paid_amount'       => 150.00,
				'payment_method'    => 'stripe',
				'payment_status'    => 'paid',
				'status'            => 'confirmed',
				'customer_timezone' => 'America/New_York',
				'notes'             => 'Q1 Enterprise expansion roadmap review.',
				'manage_token'      => bin2hex( random_bytes( 16 ) ),
			)
		);
		$appt_1 = (int) $wpdb->insert_id;

		$wpdb->insert(
			$t_payments,
			array(
				'appointment_id' => $appt_1,
				'customer_id'    => $cust_1,
				'reference'      => 'CF-100241',
				'gateway'        => 'stripe',
				'transaction_id' => 'pi_3QDemoStripe99281',
				'amount'         => 150.00,
				'currency'       => 'USD',
				'payment_type'   => 'full',
				'status'         => 'completed',
			)
		);

		update_option( 'chronoforge_demo_imported', 1, false );
		return true;
	}
}
