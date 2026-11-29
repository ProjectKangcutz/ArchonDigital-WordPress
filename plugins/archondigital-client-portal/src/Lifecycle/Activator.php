<?php
/**
 * Activation handler for ArchonDigital Client Portal.
 *
 * @package ArchonDigital\ClientPortal\Lifecycle
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Lifecycle;

defined( 'ABSPATH' ) || exit;

/**
 * Class Activator
 */
final class Activator {

	/**
	 * Execute on plugin activation.
	 */
	public static function activate(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		update_option( 'archondigital_client_portal_version', ARCHONDIGITAL_PORTAL_VERSION, false );
		flush_rewrite_rules();
	}
}
