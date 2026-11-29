<?php
/**
 * Client dashboard module scaffold.
 *
 * @package ArchonDigital\ClientPortal\Modules
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Class DashboardModule
 */
final class DashboardModule {

	/**
	 * Register module hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'prepare_extension_point' ) );
	}

	/**
	 * Expose Stage 2+ client dashboard hook point.
	 */
	public function prepare_extension_point(): void {
		do_action( 'archondigital_portal_dashboard_init' );
	}
}
