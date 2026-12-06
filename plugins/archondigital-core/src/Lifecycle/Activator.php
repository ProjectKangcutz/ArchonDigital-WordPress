<?php
/**
 * Activation handler for ArchonDigital Core.
 *
 * @package ArchonDigital\Core\Lifecycle
 */

declare(strict_types=1);

namespace ArchonDigital\Core\Lifecycle;

use ArchonDigital\Core\Portfolio\PortfolioModule;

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

		( new PortfolioModule() )->register_post_type_and_taxonomy();
		update_option( 'archondigital_core_version', ARCHONDIGITAL_CORE_VERSION, false );
		flush_rewrite_rules();
	}
}
