<?php
/**
 * Admin-client communication module scaffold.
 *
 * @package ArchonDigital\ClientPortal\Modules
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Class CommunicationModule
 */
final class CommunicationModule {

	/**
	 * Register module hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'prepare_extension_point' ) );
	}

	/**
	 * Expose Stage 2+ admin communication hook point.
	 */
	public function prepare_extension_point(): void {
		do_action( 'archondigital_portal_communication_init' );
	}
}
