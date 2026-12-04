<?php
/**
 * Main plugin container for ArchonDigital Client Portal.
 *
 * @package ArchonDigital\ClientPortal
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal;

use ArchonDigital\ClientPortal\Admin\AdminActionHandler;
use ArchonDigital\ClientPortal\Admin\PortalAdminPage;
use ArchonDigital\ClientPortal\Api\PortalRestController;
use ArchonDigital\ClientPortal\Database\Migrator;
use ArchonDigital\ClientPortal\Integration\PageIntegration;
use ArchonDigital\ClientPortal\Integration\WooCommerceDownloadsIntegration;
use ArchonDigital\ClientPortal\Integration\WooCommerceUnifiedDashboard;
use ArchonDigital\ClientPortal\Modules\AuthModule;
use ArchonDigital\ClientPortal\Modules\BriefModule;
use ArchonDigital\ClientPortal\Modules\CommunicationModule;
use ArchonDigital\ClientPortal\Modules\DashboardModule;
use ArchonDigital\ClientPortal\Modules\NotificationModule;
use ArchonDigital\ClientPortal\Modules\ProjectModule;
use ArchonDigital\ClientPortal\Modules\ServiceOrderModule;
use ArchonDigital\ClientPortal\Security\Roles;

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
	 * Boot plugin modules, roles, schema checks, integrations, REST API, and admin handlers.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( Migrator::class, 'maybe_upgrade' ), 4 );

		( new Roles() )->register();

		$notifications = new NotificationModule();
		$notifications->register();

		$auth = new AuthModule();
		$auth->register();

		$dashboard = new DashboardModule();
		$dashboard->register();

		$brief = new BriefModule( $notifications );
		$brief->register();

		$service_orders = new ServiceOrderModule( $notifications );
		$service_orders->register();

		$projects = new ProjectModule();
		$projects->register();

		$communication = new CommunicationModule( $notifications );
		$communication->register();

		( new PageIntegration( $brief, $dashboard ) )->register();
		( new WooCommerceDownloadsIntegration() )->register();
		( new WooCommerceUnifiedDashboard() )->register();
		( new PortalRestController() )->register();

		if ( is_admin() ) {
			( new AdminActionHandler( $notifications, $communication ) )->register();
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
