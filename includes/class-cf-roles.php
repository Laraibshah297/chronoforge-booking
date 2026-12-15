<?php
/**
 * Capabilities and the "Booking Manager" role.
 *
 * - chronoforge_manage   : run the booking back office (appointments, services, staff, customers, refunds).
 * - chronoforge_settings : change plugin settings, including payment gateway credentials.
 *
 * Administrators get both. Booking Managers get only chronoforge_manage, so front-desk staff can run the
 * calendar without seeing Stripe/PayPal secrets.
 *
 * @package ChronoForge_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF_Roles {

	const CAP_MANAGE   = 'chronoforge_manage';
	const CAP_SETTINGS = 'chronoforge_settings';
	const ROLE         = 'chronoforge_manager';

	/**
	 * Add capabilities to administrators and create the Booking Manager role.
	 */
	public static function install() {
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( self::CAP_MANAGE );
			$admin->add_cap( self::CAP_SETTINGS );
		}
		if ( ! get_role( self::ROLE ) ) {
			add_role(
				self::ROLE,
				__( 'Booking Manager', 'chronoforge-booking' ),
				array(
					'read'           => true,
					self::CAP_MANAGE => true,
				)
			);
		}
		update_option( 'chronoforge_roles_version', 1, false );
	}

	/**
	 * Run install() once on sites that were activated before roles existed.
	 */
	public static function maybe_install() {
		if ( 1 !== (int) get_option( 'chronoforge_roles_version' ) ) {
			self::install();
		}
	}

	/**
	 * Remove the role and capabilities (uninstall).
	 */
	public static function uninstall() {
		remove_role( self::ROLE );
		foreach ( wp_roles()->role_objects as $role ) {
			$role->remove_cap( self::CAP_MANAGE );
			$role->remove_cap( self::CAP_SETTINGS );
		}
		delete_option( 'chronoforge_roles_version' );
	}

	/**
	 * Whether the current user may use the booking back office.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( self::manage_capability() ) || current_user_can( 'manage_options' );
	}

	/**
	 * Whether the current user may change settings and payment credentials.
	 *
	 * @return bool
	 */
	public static function can_edit_settings() {
		return current_user_can( self::CAP_SETTINGS ) || current_user_can( 'manage_options' );
	}

	/**
	 * Capability used for the admin menu (filterable for custom setups).
	 *
	 * @return string
	 */
	public static function manage_capability() {
		return apply_filters( 'chronoforge_admin_capability', self::CAP_MANAGE );
	}
}
