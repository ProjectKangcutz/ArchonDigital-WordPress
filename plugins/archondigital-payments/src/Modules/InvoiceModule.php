<?php
/**
 * Invoice domain scaffold.
 *
 * @package ArchonDigital\Payments\Modules
 */

declare(strict_types=1);

namespace ArchonDigital\Payments\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Class InvoiceModule
 */
final class InvoiceModule {

	/**
	 * Register module hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'prepare_extension_point' ) );
	}

	/**
	 * Expose Stage 3 invoice initialization hook.
	 */
	public function prepare_extension_point(): void {
		do_action( 'archondigital_payments_invoice_init' );
	}
}
