<?php
/**
 * Main plugin container for ArchonDigital Payments.
 *
 * @package ArchonDigital\Payments
 */

declare(strict_types=1);

namespace ArchonDigital\Payments;

use ArchonDigital\Payments\Admin\PaymentsAdminPage;
use ArchonDigital\Payments\Gateways\MidtransGatewayStub;
use ArchonDigital\Payments\Modules\CheckoutModule;
use ArchonDigital\Payments\Modules\InvoiceModule;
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
	 *
	 * @var bool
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
	 * Private constructor.
	 */
	private function __construct() {}

	/**
	 * Boot plugin modules and hooks.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;

		add_action( 'init', array( $this, 'load_textdomain' ) );

		( new InvoiceModule() )->register();
		( new CheckoutModule() )->register();
		( new MidtransGatewayStub() )->register();
		( new WebhookEndpointStub() )->register();

		if ( is_admin() ) {
			( new PaymentsAdminPage() )->register();
		}

		/**
		 * Fires after ArchonDigital Payments modules are registered.
		 */
		do_action( 'archondigital_payments_booted', $this );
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
