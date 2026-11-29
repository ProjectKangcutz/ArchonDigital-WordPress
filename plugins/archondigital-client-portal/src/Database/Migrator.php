<?php
/**
 * Database migration and upgrade manager.
 *
 * @package ArchonDigital\ClientPortal\Database
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Database;

defined( 'ABSPATH' ) || exit;

/**
 * Class Migrator
 */
final class Migrator {

	/**
	 * Run schema installation or upgrade using WordPress dbDelta().
	 */
	public static function install(): void {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta( Schema::get_schema_sql() );
		update_option( Schema::DB_VERSION_OPTION, Schema::DB_VERSION, false );
	}

	/**
	 * Check installed DB version and upgrade automatically if outdated.
	 */
	public static function maybe_upgrade(): void {
		$installed_db = (string) get_option( Schema::DB_VERSION_OPTION, '' );
		$plugin_ver   = (string) get_option( 'archondigital_client_portal_version', '' );

		if ( Schema::DB_VERSION !== $installed_db || ARCHONDIGITAL_PORTAL_VERSION !== $plugin_ver ) {
			self::install();
			update_option( 'archondigital_client_portal_version', ARCHONDIGITAL_PORTAL_VERSION, false );
		}
	}
}
