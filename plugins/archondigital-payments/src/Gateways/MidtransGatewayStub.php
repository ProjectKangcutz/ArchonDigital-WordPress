<?php
/**
 * Midtrans gateway stub (no credentials stored, no live HTTP requests in Stage 1).
 *
 * @package ArchonDigital\Payments\Gateways
 */

declare(strict_types=1);

namespace ArchonDigital\Payments\Gateways;

defined( 'ABSPATH' ) || exit;

/**
 * Class MidtransGatewayStub
 */
final class MidtransGatewayStub {

	/**
	 * Gateway identifier.
	 */
	public const GATEWAY_ID = 'midtrans';

	/**
	 * Register gateway stub filter/hook points.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'prepare_extension_point' ) );
	}

	/**
	 * Expose gateway registration hook without performing any API call.
	 */
	public function prepare_extension_point(): void {
		do_action( 'archondigital_payments_gateway_stub_init', self::GATEWAY_ID );
	}

	/**
	 * Check whether runtime environment defines Midtrans mode without storing secrets in repo.
	 */
	public static function is_configured(): bool {
		return defined( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY' ) && '' !== (string) constant( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY' );
	}
}
