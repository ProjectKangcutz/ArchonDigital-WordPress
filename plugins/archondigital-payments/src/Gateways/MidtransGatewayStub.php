<?php
/**
 * Backward-compatible Midtrans gateway identifier helper.
 *
 * @package ArchonDigital\Payments\Gateways
 */

declare( strict_types=1 );

namespace ArchonDigital\Payments\Gateways;

defined( 'ABSPATH' ) || exit;

/**
 * Class MidtransGatewayStub
 */
final class MidtransGatewayStub {

	/**
	 * Legacy stub gateway identifier.
	 */
	public const GATEWAY_ID = MidtransGateway::GATEWAY_ID;

	/**
	 * Expose gateway extension hook cleanly without duplicating WooCommerce registration.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'prepare_extension_point' ) );
	}

	/**
	 * Fire extension initialization hook.
	 */
	public function prepare_extension_point(): void {
		do_action( 'archondigital_payments_gateway_stub_init', self::GATEWAY_ID );
	}

	/**
	 * Check whether runtime Server Key and Client Key are configured.
	 */
	public static function is_configured(): bool {
		if ( MidtransGateway::has_runtime_server_key() && MidtransGateway::has_runtime_client_key() ) {
			return true;
		}

		$settings = get_option( 'woocommerce_' . MidtransGateway::GATEWAY_ID . '_settings', array() );
		return is_array( $settings ) && ! empty( $settings['server_key'] ) && ! empty( $settings['client_key'] );
	}
}
