<?php
/**
 * Authentication and registration module scaffold.
 *
 * @package ArchonDigital\ClientPortal\Modules
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Class AuthModule
 */
final class AuthModule {

	/**
	 * Register module hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'prepare_extension_point' ) );
	}

	/**
	 * Expose Stage 2+ authentication and registration hook point.
	 */
	public function prepare_extension_point(): void {
		do_action( 'archondigital_portal_auth_init' );
	}
}
