<?php
/**
 * Deactivation handler for ArchonDigital Core.
 *
 * @package ArchonDigital\Core\Lifecycle
 */

declare(strict_types=1);

namespace ArchonDigital\Core\Lifecycle;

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
