<?php
/**
 * ChronoForge Real-Time Slot & Capacity Availability Engine
 *
 * Computes available appointment slots across employee shift windows, breaks,
 * buffer times (before/after), service extras duration, and active group capacity.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Availability {

	/**
	 * Calculate available slots for a service on a given YYYY-MM-DD date
	 *
	 * @param int   $service_id  Service ID.
	 * @param string $date       Date string in YYYY-MM-DD format.
	 * @param int   $employee_id Optional employee ID (0 = any available staff).
	 * @param array $extras      Array of selected extra objects or IDs.
	 * @param int   $persons     Requested number of seats/persons.
	 * @param int   $exclude_appointment_id Appointment to ignore (used when rescheduling it).
	 * @param bool  $enforce_rules Apply the minimum notice and booking-window rules (off for back-office bookings).
	 * @return array
	 */
	public static function get_available_slots( $service_id, $date, $employee_id = 0, $extras = array(), $persons = 1, $exclude_appointment_id = 0, $enforce_rules = true ) {
		global $wpdb;

		CF_Payments::expire_stale_holds();

		$exclude_appointment_id = absint( $exclude_appointment_id );
		$service_id  = absint( $service_id );
		$employee_id = absint( $employee_id );
		$persons     = max( 1, absint( $persons ) );

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! checkdate( (int) substr( $date, 5, 2 ), (int) substr( $date, 8, 2 ), (int) substr( $date, 0, 4 ) ) ) {
			return array(
				'date'           => $date,
				'total_duration' => 60,
				'slots'          => array(),
			);
		}

		// Do not return slots for past dates, inside the minimum notice, or beyond the booking window.
		$today    = current_time( 'Y-m-d' );
		$settings = CF_DB::get_settings();
		$lead     = $enforce_rules ? absint( $settings['min_lead_minutes'] ?? 30 ) : 0;
		$earliest = current_time( 'timestamp' ) + $lead * MINUTE_IN_SECONDS; // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- Site-local wall clock is what slots are compared with.
		$earliest_date = gmdate( 'Y-m-d', $earliest );
		$max_days      = max( 1, absint( $settings['max_advance_days'] ?? 90 ) );
		$last_date     = gmdate( 'Y-m-d', current_time( 'timestamp' ) + $max_days * DAY_IN_SECONDS ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
		if ( $date < $today || ( $enforce_rules && ( $date < $earliest_date || $date > $last_date ) ) || self::is_day_off( 0, $date ) ) {
			return array(
				'date'           => $date,
				'total_duration' => 60,
				'slots'          => array(),
			);
		}

		$t_services = CF_DB::table( 'services' );
		$service    = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$t_services} WHERE id = %d AND status = 'active'", $service_id ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		if ( ! $service ) {
			return array(
				'date'           => $date,
				'total_duration' => 60,
				'slots'          => array(),
			);
		}

		// Calculate extra duration from selected service extras
		$extra_duration = 0;
		if ( ! empty( $extras ) && is_array( $extras ) ) {
			$t_extras = CF_DB::table( 'service_extras' );
			foreach ( $extras as $ext_item ) {
				$ext_id  = is_array( $ext_item ) ? absint( $ext_item['id'] ?? 0 ) : absint( $ext_item );
				$ext_qty = is_array( $ext_item ) ? max( 1, absint( $ext_item['quantity'] ?? 1 ) ) : 1;
				if ( $ext_id > 0 ) {
					$dur = (int) $wpdb->get_var(
						$wpdb->prepare( "SELECT duration FROM {$t_extras} WHERE id = %d AND service_id = %d", $ext_id, $service_id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					);
					$extra_duration += ( $dur * $ext_qty );
				}
			}
		}

		$total_duration = max( 15, (int) $service['duration'] + $extra_duration );
		$buffer_before  = max( 0, (int) $service['buffer_before'] );
		$buffer_after   = max( 0, (int) $service['buffer_after'] );
		$slot_step      = max( 15, (int) $service['slot_step'] );
		$max_capacity   = max( 1, (int) $service['max_capacity'] );

		// Determine eligible employees for this service
		$t_employees = CF_DB::table( 'employees' );
		$t_emp_srv   = CF_DB::table( 'employee_services' );

		$mapped_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_emp_srv} WHERE service_id = %d", $service_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( $employee_id > 0 ) {
			if ( $mapped_count > 0 ) {
				$employees = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT e.* FROM {$t_employees} e INNER JOIN {$t_emp_srv} es ON e.id = es.employee_id WHERE e.id = %d AND es.service_id = %d AND e.status = 'active'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$employee_id,
						$service_id
					),
					ARRAY_A
				);
			} else {
				$employees = $wpdb->get_results(
					$wpdb->prepare( "SELECT * FROM {$t_employees} WHERE id = %d AND status = 'active'", $employee_id ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					ARRAY_A
				);
			}
		} else {
			$employees = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT e.* FROM {$t_employees} e
					INNER JOIN {$t_emp_srv} es ON e.id = es.employee_id
					WHERE es.service_id = %d AND e.status = 'active'
					ORDER BY e.id ASC",
					$service_id
				), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				ARRAY_A
			);
			// Fallback to all active employees if junction mapping wasn't explicitly set for a newly created service
			if ( empty( $employees ) ) {
				$employees = $wpdb->get_results( "SELECT * FROM {$t_employees} WHERE status = 'active' ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
		}

		if ( empty( $employees ) ) {
			return array(
				'date'           => $date,
				'total_duration' => $total_duration,
				'slots'          => array(),
			);
		}

		$day_of_week    = (int) gmdate( 'N', strtotime( $date ) ); // 1 (Mon) .. 7 (Sun)
		$t_schedules    = CF_DB::table( 'employee_schedules' );
		$t_appointments = CF_DB::table( 'appointments' );

		if ( $date === $earliest_date ) {
			$now_minutes = (int) gmdate( 'G', $earliest ) * 60 + (int) gmdate( 'i', $earliest );
		} elseif ( $date === $today ) {
			$now_minutes = (int) current_time( 'G' ) * 60 + (int) current_time( 'i' ); // Back office: anything later today.
		} else {
			$now_minutes = -1;
		}

		$merged_slots = array();

		foreach ( $employees as $emp ) {
			$emp_id   = (int) $emp['id'];
			$emp_name = trim( $emp['first_name'] . ' ' . $emp['last_name'] );

			$schedule = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$t_schedules} WHERE employee_id = %d AND day_of_week = %d",
					$emp_id,
					$day_of_week
				), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				ARRAY_A
			);

			if ( ! $schedule || empty( $schedule['is_working'] ) || self::is_day_off( $emp_id, $date ) ) {
				continue;
			}

			$shift_start = self::time_to_minutes( $schedule['start_time'] );
			$shift_end   = self::time_to_minutes( $schedule['end_time'] );
			$break_start = ! empty( $schedule['break_start'] ) ? self::time_to_minutes( $schedule['break_start'] ) : -1;
			$break_end   = ! empty( $schedule['break_end'] ) ? self::time_to_minutes( $schedule['break_end'] ) : -1;

			// Load existing active appointments for this employee on this date
			$booked_rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT a.service_id, a.start_time, a.end_time, a.persons,
					        COALESCE(s.buffer_before, 0) AS buffer_before, COALESCE(s.buffer_after, 0) AS buffer_after
					FROM {$t_appointments} a
					LEFT JOIN {$t_services} s ON s.id = a.service_id
					WHERE a.employee_id = %d
					  AND a.booking_date = %s
					  AND a.id <> %d
					  AND a.status IN ('confirmed', 'pending', 'approved')",
					$emp_id,
					$date,
					$exclude_appointment_id
				), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				ARRAY_A
			);

			for ( $cursor = $shift_start; $cursor + $total_duration <= $shift_end; $cursor += $slot_step ) {
				if ( $now_minutes >= 0 && $cursor < $now_minutes ) {
					continue;
				}

				$candidate_start        = $cursor;
				$candidate_end          = $cursor + $total_duration;
				$candidate_window_start = $candidate_start - $buffer_before;
				$candidate_window_end   = $candidate_end + $buffer_after;

				// Check break window overlap
				if ( $break_start >= 0 && $break_end > $break_start ) {
					if ( $candidate_start < $break_end && $candidate_end > $break_start ) {
						continue;
					}
				}

				// Check existing appointments overlap & capacity
				$has_conflict    = false;
				$remaining_spots = $max_capacity;

				foreach ( $booked_rows as $booked ) {
					$b_start = self::time_to_minutes( $booked['start_time'] );
					$b_end   = self::time_to_minutes( $booked['end_time'] );
					// The booked appointment's own buffers also block the calendar.
					$b_block_start = $b_start - (int) $booked['buffer_before'];
					$b_block_end   = $b_end + (int) $booked['buffer_after'];

					if ( ( $candidate_window_start < $b_end && $candidate_window_end > $b_start )
						|| ( $candidate_start < $b_block_end && $candidate_end > $b_block_start ) ) {
						// If it's the exact same service & start time and group capacity allows more guests
						if ( (int) $booked['service_id'] === $service_id && $b_start === $candidate_start ) {
							$remaining_spots -= (int) $booked['persons'];
							if ( $remaining_spots < $persons ) {
								$has_conflict = true;
								break;
							}
						} else {
							$has_conflict = true;
							break;
						}
					}
				}

				if ( $has_conflict || $remaining_spots < $persons ) {
					continue;
				}

				$time_key = self::minutes_to_time( $candidate_start );
				if ( ! isset( $merged_slots[ $time_key ] ) ) {
					$period = 'morning';
					if ( $candidate_start >= 720 && $candidate_start < 1020 ) {
						$period = 'afternoon';
					} elseif ( $candidate_start >= 1020 ) {
						$period = 'evening';
					}

					$merged_slots[ $time_key ] = array(
						'time'            => $time_key,
						'label'           => self::minutes_to_label( $candidate_start ),
						'end_time'        => self::minutes_to_time( $candidate_end ),
						'period'          => $period,
						'employee_id'     => $emp_id,
						'employee_name'   => $emp_name,
						'available_spots' => $remaining_spots,
					);
				}
			}
		}

		ksort( $merged_slots );

		return array(
			'date'           => $date,
			'service_id'     => $service_id,
			'total_duration' => $total_duration,
			'slots'          => array_values( $merged_slots ),
		);
	}

	/**
	 * Number of open slots on every day of a month, for the booking calendar.
	 *
	 * @param int    $service_id  Service ID.
	 * @param string $month       YYYY-MM.
	 * @param int    $employee_id Employee ID (0 = any).
	 * @param array  $extras      Selected extras.
	 * @param int    $persons     Persons.
	 * @return array {month, days: {YYYY-MM-DD: int}}
	 */
	public static function get_month_availability( $service_id, $month, $employee_id = 0, $extras = array(), $persons = 1 ) {
		$out = array(
			'month' => $month,
			'days'  => array(),
		);
		if ( ! preg_match( '/^(\d{4})-(\d{2})$/', (string) $month, $m ) || (int) $m[2] < 1 || (int) $m[2] > 12 ) {
			return $out;
		}
		$days_in_month = (int) gmdate( 't', gmmktime( 0, 0, 0, (int) $m[2], 1, (int) $m[1] ) );
		$today         = current_time( 'Y-m-d' );
		for ( $d = 1; $d <= $days_in_month; $d++ ) {
			$date = sprintf( '%s-%02d', $month, $d );
			if ( $date < $today ) {
				continue;
			}
			$avail = self::get_available_slots( $service_id, $date, $employee_id, $extras, $persons );
			if ( ! empty( $avail['slots'] ) ) {
				$out['days'][ $date ] = count( $avail['slots'] );
			}
		}
		return $out;
	}

	/**
	 * Whether a date is a day off for an employee (or, with $employee_id = 0, a company holiday).
	 * Company holidays apply to every employee.
	 *
	 * @param int    $employee_id Employee ID (0 = company-wide only).
	 * @param string $date        YYYY-MM-DD.
	 * @return bool
	 */
	public static function is_day_off( $employee_id, $date ) {
		global $wpdb;
		static $cache = array();
		$key = (int) $employee_id . '|' . $date;
		if ( isset( $cache[ $key ] ) ) {
			return $cache[ $key ];
		}
		$t   = CF_DB::table( 'days_off' );
		$md  = substr( $date, 5 );
		$hit = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$t}
				WHERE employee_id IN (0, %d)
				  AND ( ( %s BETWEEN date_from AND date_to )
				     OR ( repeat_yearly = 1 AND (
				            ( DATE_FORMAT(date_from, '%%m-%%d') <= DATE_FORMAT(date_to, '%%m-%%d') AND %s BETWEEN DATE_FORMAT(date_from, '%%m-%%d') AND DATE_FORMAT(date_to, '%%m-%%d') )
				         OR ( DATE_FORMAT(date_from, '%%m-%%d') > DATE_FORMAT(date_to, '%%m-%%d') AND ( %s >= DATE_FORMAT(date_from, '%%m-%%d') OR %s <= DATE_FORMAT(date_to, '%%m-%%d') ) )
				     ) ) )", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				absint( $employee_id ),
				$date,
				$md,
				$md,
				$md
			)
		);
		$cache[ $key ] = $hit > 0;
		return $cache[ $key ];
	}

	/**
	 * Company-wide closed days in the bookable window, for greying out the public calendar.
	 *
	 * @return string[] Dates as YYYY-MM-DD.
	 */
	public static function company_days_off_list() {
		global $wpdb;
		$t    = CF_DB::table( 'days_off' );
		$rows = $wpdb->get_results( "SELECT date_from, date_to, repeat_yearly FROM {$t} WHERE employee_id = 0", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery
		if ( empty( $rows ) ) {
			return array();
		}
		$settings = CF_DB::get_settings();
		$days     = min( 730, max( 1, absint( $settings['max_advance_days'] ?? 90 ) ) );
		$out      = array();
		$start    = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
		for ( $i = 0; $i <= $days; $i++ ) {
			$d = gmdate( 'Y-m-d', $start + $i * DAY_IN_SECONDS );
			if ( self::is_day_off( 0, $d ) ) {
				$out[] = $d;
			}
		}
		return $out;
	}

	/**
	 * Convert HH:MM(:SS) string to minutes since midnight
	 *
	 * @param string $time_str Time string.
	 * @return int
	 */
	public static function time_to_minutes( $time_str ) {
		$parts = explode( ':', (string) $time_str );
		$h     = isset( $parts[0] ) ? (int) $parts[0] : 0;
		$m     = isset( $parts[1] ) ? (int) $parts[1] : 0;
		return ( $h * 60 ) + $m;
	}

	/**
	 * Convert minutes since midnight to 24h HH:MM
	 *
	 * @param int $minutes Minutes since midnight.
	 * @return string
	 */
	public static function minutes_to_time( $minutes ) {
		$h = floor( $minutes / 60 );
		$m = $minutes % 60;
		return sprintf( '%02d:%02d', $h, $m );
	}

	/**
	 * Convert minutes since midnight to 12h AM/PM label
	 *
	 * @param int $minutes Minutes since midnight.
	 * @return string
	 */
	public static function minutes_to_label( $minutes ) {
		$h      = (int) floor( $minutes / 60 );
		$m      = (int) ( $minutes % 60 );
		$suffix = ( $h >= 12 ) ? 'PM' : 'AM';
		$h12    = $h % 12;
		if ( 0 === $h12 ) {
			$h12 = 12;
		}
		return sprintf( '%02d:%02d %s', $h12, $m, $suffix );
	}
}
