<?php
/**
 * Service order module scaffold.
 *
 * @package ArchonDigital\ClientPortal\Modules
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Class ServiceOrderModule
 */
final class ServiceOrderModule {

	/**
	 * Register module hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'prepare_extension_point' ) );
	}

	/**
	 * Expose Stage 2+ service ordering hook point.
	 */
	public function prepare_extension_point(): void {
		do_action( 'archondigital_portal_service_order_init' );
	}
}
