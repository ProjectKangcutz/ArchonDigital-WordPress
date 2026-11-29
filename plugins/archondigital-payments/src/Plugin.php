<?php
/**
 * Main plugin container for ArchonDigital Payments.
 *
 * Registers WooCommerce HPOS & Cart/Checkout Blocks compatibility,
 * official Midtrans Snap Payment Gateway, Checkout Block integration,
 * secure REST webhook handler, and HPOS order payment metadata panel.
 *
 * @package ArchonDigital\Payments
 */

declare( strict_types=1 );

namespace ArchonDigital\Payments;

use ArchonDigital\Payments\Admin\OrderPaymentMeta;
use ArchonDigital\Payments\Admin\PaymentsAdminPage;
use ArchonDigital\Payments\Gateways\MidtransBlocksSupport;
use ArchonDigital\Payments\Gateways\MidtransGateway;
use ArchonDigital\Payments\Gateways\MidtransGatewayStub;
use ArchonDigital\Payments\Modules\CheckoutModule;
use ArchonDigital\Payments\Modules\InvoiceModule;
use ArchonDigital\Payments\Webhooks\MidtransWebhookHandler;
use ArchonDigital\Payments\Webhooks\WebhookEndpointStub;

defined( 'ABSPATH' ) || exit;

/**
 * Class Plugin
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Boot state guard.
	 */
	private bool $booted = false;

	/**
	 * Get singleton instance.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Private constructor to enforce singleton pattern.
	 */
	private function __construct() {}

	/**
	 * Boot plugin modules and WooCommerce Midtrans hooks.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'before_woocommerce_init', array( $this, 'declare_woocommerce_compatibility' ) );
		add_filter( 'woocommerce_payment_gateways', array( $this, 'register_payment_gateways' ) );
		add_action( 'woocommerce_blocks_payment_method_type_registration', array( $this, 'register_blocks_payment_method' ) );

		( new InvoiceModule() )->register();
		( new CheckoutModule() )->register();
		( new MidtransGatewayStub() )->register();
		( new WebhookEndpointStub() )->register();
		( new MidtransWebhookHandler() )->register();

		if ( is_admin() ) {
			( new PaymentsAdminPage() )->register();
			( new OrderPaymentMeta() )->register();
		}

		/**
		 * Fires after ArchonDigital Payments modules are registered.
		 */
		do_action( 'archondigital_payments_booted', $this );
	}

	/**
	 * Declare compatibility with WooCommerce HPOS and Cart/Checkout Blocks.
	 */
	public function declare_woocommerce_compatibility(): void {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) && defined( 'ARCHONDIGITAL_PAYMENTS_FILE' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				ARCHONDIGITAL_PAYMENTS_FILE,
				true
			);
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'cart_checkout_blocks',
				ARCHONDIGITAL_PAYMENTS_FILE,
				true
			);
		}
	}

	/**
	 * Register Midtrans Snap gateway with WooCommerce without overriding existing gateways.
	 *
	 * @param string[] $gateways Registered WooCommerce payment gateway class names.
	 * @return string[]
	 */
	public function register_payment_gateways( array $gateways ): array {
		if ( class_exists( MidtransGateway::class ) ) {
			$gateways[] = MidtransGateway::class;
		}

		return $gateways;
	}

	/**
	 * Register Midtrans Snap payment method support for WooCommerce Checkout Block.
	 *
	 * @param \Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $registry Blocks payment registry.
	 */
	public function register_blocks_payment_method( $registry ): void {
		if (
			class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) &&
			class_exists( MidtransBlocksSupport::class ) &&
			is_object( $registry ) &&
			method_exists( $registry, 'register' )
		) {
			$registry->register( new MidtransBlocksSupport() );
		}
	}

	/**
	 * Load plugin translation files.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'archondigital-payments',
			false,
			dirname( plugin_basename( ARCHONDIGITAL_PAYMENTS_FILE ) ) . '/languages'
		);
	}
}
