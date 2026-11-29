<?php
/**
 * Client Dashboard orchestration module.
 *
 * @package ArchonDigital\ClientPortal\Modules
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Modules;

use ArchonDigital\ClientPortal\Security\Roles;
use ArchonDigital\ClientPortal\Views\AuthViews;
use ArchonDigital\ClientPortal\Views\DashboardViews;

defined( 'ABSPATH' ) || exit;

/**
 * Class DashboardModule
 */
final class DashboardModule {

	/**
	 * Register dashboard hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'prepare_extension_point' ) );
	}

	/**
	 * Maintain Stage 1 extension point.
	 */
	public function prepare_extension_point(): void {
		do_action( 'archondigital_portal_dashboard_init' );
	}

	/**
	 * Render login/registration views for guests or Client Dashboard for authenticated portal users.
	 *
	 * @param bool $show_header Whether to include Stage 2 Page Header + H1.
	 */
	public function render_portal_page( bool $show_header = true ): string {
		if ( ! is_user_logged_in() ) {
			return ( new AuthViews() )->render( $show_header );
		}

		$user = wp_get_current_user();
		if ( ! $user instanceof \WP_User || ! $user->exists() || ! current_user_can( Roles::CAP_ACCESS ) ) {
			return '<div class="ad-portal-root"><div class="ad-portal-alert ad-portal-alert--error">'
				. esc_html__( 'Akun Anda tidak memiliki akses ke Client Portal.', 'archondigital-client-portal' )
				. '</div></div>';
		}

		return ( new DashboardViews() )->render( $user, $show_header );
	}
}
