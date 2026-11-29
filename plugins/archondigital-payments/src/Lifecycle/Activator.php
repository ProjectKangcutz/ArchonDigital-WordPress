<?php
/**
 * Activation handler for ArchonDigital Payments.
 *
 * @package ArchonDigital\Payments\Lifecycle
 */

declare(strict_types=1);

namespace ArchonDigital\Payments\Lifecycle;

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

		update_option( 'archondigital_payments_version', ARCHONDIGITAL_PAYMENTS_VERSION, false );
		flush_rewrite_rules();
	}
}
