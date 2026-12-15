<?php
/**
 * Uninstall ChronoForge Booking
 *
 * Cleans up scheduled cron jobs when the plugin is deleted.
 * Data tables are preserved by default unless 'delete_data_on_uninstall' is enabled in settings.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

wp_clear_scheduled_hook( 'chronoforge_hourly_cron' );
wp_clear_scheduled_hook( 'chronoforge_hold_cron' );
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_cf\\_pp\\_token\\_%' OR option_name LIKE '\\_transient\\_timeout\\_cf\\_pp\\_token\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
// Rate-limit counters.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_cf\\_rl\\_%' OR option_name LIKE '\\_transient\\_timeout\\_cf\\_rl\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

// Roles and capabilities are always removed: they mean nothing without the plugin.
remove_role( 'chronoforge_manager' );
foreach ( wp_roles()->role_objects as $cf_role ) {
	$cf_role->remove_cap( 'chronoforge_manage' );
	$cf_role->remove_cap( 'chronoforge_settings' );
}
delete_option( 'chronoforge_roles_version' );

$settings = get_option( 'chronoforge_settings', array() );
if ( ! empty( $settings['delete_data_on_uninstall'] ) ) {
	$tables = array(
		'cf_waitlist',
		'cf_event_bookings',
		'cf_coupons',
		'cf_payments',
		'cf_events',
		'cf_appointments',
		'cf_customers',
		'cf_employee_schedules',
		'cf_days_off',
		'cf_employee_services',
		'cf_employees',
		'cf_locations',
		'cf_service_extras',
		'cf_services',
		'cf_categories',
	);
	foreach ( $tables as $table ) {
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
	delete_option( 'chronoforge_settings' );
	delete_option( 'chronoforge_db_version' );
	delete_option( 'chronoforge_demo_imported' );
}
