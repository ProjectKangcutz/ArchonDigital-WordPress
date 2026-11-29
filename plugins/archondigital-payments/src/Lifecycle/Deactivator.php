<?php
/**
 * Deactivation handler for ArchonDigital Payments.
 *
 * @package ArchonDigital\Payments\Lifecycle
 */

declare(strict_types=1);

namespace ArchonDigital\Payments\Lifecycle;

defined( 'ABSPATH' ) || exit;

/**
 * Class Deactivator
 */
final class Deactivator {

	/**
	 * Execute on plugin deactivation.
	 */
	public static function deactivate(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		flush_rewrite_rules();
	}
}
