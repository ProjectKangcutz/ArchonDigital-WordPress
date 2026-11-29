<?php
/**
 * Service payment checkout module scaffold.
 *
 * @package ArchonDigital\Payments\Modules
 */

declare(strict_types=1);

namespace ArchonDigital\Payments\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Class CheckoutModule
 */
final class CheckoutModule {

	/**
	 * Register module hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'prepare_extension_point' ) );
	}

	/**
	 * Expose Stage 3 checkout initialization hook.
	 */
	public function prepare_extension_point(): void {
		do_action( 'archondigital_payments_checkout_init' );
	}
}
