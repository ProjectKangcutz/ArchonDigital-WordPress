<?php
/**
 * WooCommerce Checkout Block Payment Method integration for Midtrans Snap.
 *
 * Exposes ONLY public metadata (title, description, supports, environment label)
 * to the Checkout Block frontend and never passes Server Key.
 *
 * @package ArchonDigital\Payments\Gateways
 */

declare( strict_types=1 );

namespace ArchonDigital\Payments\Gateways;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
	return;
}

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Class MidtransBlocksSupport
 */
final class MidtransBlocksSupport extends AbstractPaymentMethodType {

	/**
	 * Payment method name matching MidtransGateway::GATEWAY_ID.
	 *
	 * @var string
	 */
	protected $name = MidtransGateway::GATEWAY_ID;

	/**
	 * Gateway instance.
	 */
	private ?MidtransGateway $gateway = null;

	/**
	 * Initialize payment method settings from WooCommerce gateways registry.
	 */
	public function initialize(): void {
		$this->settings = get_option( 'woocommerce_' . MidtransGateway::GATEWAY_ID . '_settings', array() );

		if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
			$gateways = WC()->payment_gateways()->payment_gateways();
			if ( isset( $gateways[ MidtransGateway::GATEWAY_ID ] ) && $gateways[ MidtransGateway::GATEWAY_ID ] instanceof MidtransGateway ) {
				$this->gateway = $gateways[ MidtransGateway::GATEWAY_ID ];
			}
		}
	}

	/**
	 * Determine whether this payment method is active for WooCommerce Checkout Block.
	 */
	public function is_active(): bool {
		return $this->gateway instanceof MidtransGateway && $this->gateway->is_available();
	}

	/**
	 * Register and return Checkout Block frontend script handles.
	 *
	 * @return string[]
	 */
	public function get_payment_method_script_handles(): array {
		$handle = 'archondigital-midtrans-blocks';

		wp_register_script(
			$handle,
			ARCHONDIGITAL_PAYMENTS_URL . 'assets/js/midtrans-blocks.js',
			array(
				'wc-blocks-registry',
				'wc-settings',
				'wp-element',
				'wp-html-entities',
				'wp-i18n',
			),
			ARCHONDIGITAL_PAYMENTS_VERSION,
			true
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( $handle, 'archondigital-payments', ARCHONDIGITAL_PAYMENTS_DIR . 'languages' );
		}

		return array( $handle );
	}

	/**
	 * Public payment method configuration passed to Checkout Block JS.
	 * Never contains Server Key or sensitive credentials.
	 *
	 * @return array<string, mixed>
	 */
	public function get_payment_method_data(): array {
		$title       = $this->gateway instanceof MidtransGateway ? $this->gateway->title : __( 'Pembayaran Online (Midtrans Snap)', 'archondigital-payments' );
		$description = $this->gateway instanceof MidtransGateway ? $this->gateway->description : '';
		$supports    = $this->gateway instanceof MidtransGateway ? $this->gateway->supports : array( 'products' );
		$environment = $this->gateway instanceof MidtransGateway ? $this->gateway->environment : 'sandbox';

		return array(
			'title'       => $title,
			'description' => $description,
			'supports'    => array_values( array_filter( $supports, 'is_string' ) ),
			'sandbox'     => 'sandbox' === $environment,
			'sandboxNote' => 'sandbox' === $environment
				? __( 'Mode Pengujian (Midtrans Sandbox)', 'archondigital-payments' )
				: '',
		);
	}
}
