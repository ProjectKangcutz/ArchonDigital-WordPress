<?php
/**
 * Activation handler for ArchonDigital Client Portal.
 *
 * @package ArchonDigital\ClientPortal\Lifecycle
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Lifecycle;

use ArchonDigital\ClientPortal\Database\Migrator;
use ArchonDigital\ClientPortal\Integration\WooCommerceUnifiedDashboard;
use ArchonDigital\ClientPortal\Security\Roles;

defined( 'ABSPATH' ) || exit;

/**
 * Class Activator
 */
final class Activator {

	/**
	 * Execute on plugin activation: create customer role/caps, install/upgrade DB schema, and refresh rewrites.
	 */
	public static function activate(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		Roles::ensure_roles();
		Migrator::install();
		WooCommerceUnifiedDashboard::register_endpoints();

		update_option( 'archondigital_client_portal_version', ARCHONDIGITAL_PORTAL_VERSION, false );
		flush_rewrite_rules();
	}
}
