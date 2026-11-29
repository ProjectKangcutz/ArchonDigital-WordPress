<?php
/**
 * Main plugin container for ArchonDigital Client Portal.
 *
 * @package ArchonDigital\ClientPortal
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal;

use ArchonDigital\ClientPortal\Admin\PortalAdminPage;
use ArchonDigital\ClientPortal\Modules\AuthModule;
use ArchonDigital\ClientPortal\Modules\BriefModule;
use ArchonDigital\ClientPortal\Modules\CommunicationModule;
use ArchonDigital\ClientPortal\Modules\DashboardModule;
use ArchonDigital\ClientPortal\Modules\ServiceOrderModule;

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

		( new AuthModule() )->register();
		( new DashboardModule() )->register();
		( new BriefModule() )->register();
		( new ServiceOrderModule() )->register();
		( new CommunicationModule() )->register();

		if ( is_admin() ) {
			( new PortalAdminPage() )->register();
		}

		/**
		 * Fires after ArchonDigital Client Portal modules are registered.
		 */
		do_action( 'archondigital_client_portal_booted', $this );
	}

	/**
	 * Load plugin translation files.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'archondigital-client-portal',
			false,
			dirname( plugin_basename( ARCHONDIGITAL_PORTAL_FILE ) ) . '/languages'
		);
	}
}
