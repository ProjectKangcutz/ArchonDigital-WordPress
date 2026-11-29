<?php
/**
 * Admin status page for ArchonDigital Client Portal.
 *
 * @package ArchonDigital\ClientPortal\Admin
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Class PortalAdminPage
 */
final class PortalAdminPage {

	/**
	 * Register admin menu hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 20 );
	}

	/**
	 * Attach submenu under ArchonDigital Core if active, or Settings otherwise.
	 */
	public function register_menu(): void {
		$parent_slug = '' !== menu_page_url( 'archondigital', false )
			? 'archondigital'
			: 'options-general.php';

		add_submenu_page(
			$parent_slug,
			__( 'Client Portal', 'archondigital-client-portal' ),
			__( 'Client Portal', 'archondigital-client-portal' ),
			'manage_options',
			'archondigital-client-portal',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Render Client Portal Stage 1 status overview.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki izin untuk mengakses halaman ini.', 'archondigital-client-portal' ) );
		}

		$modules = array(
			__( 'Registrasi & Login (AuthModule)', 'archondigital-client-portal' ),
			__( 'Dashboard Klien (DashboardModule)', 'archondigital-client-portal' ),
			__( 'Client Brief (BriefModule)', 'archondigital-client-portal' ),
			__( 'Pemesanan Jasa (ServiceOrderModule)', 'archondigital-client-portal' ),
			__( 'Komunikasi Admin (CommunicationModule)', 'archondigital-client-portal' ),
		);
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'ArchonDigital Client Portal — Kerangka Tahap 1', 'archondigital-client-portal' ); ?></h1>
			<p><?php echo esc_html__( 'Plugin kerangka Client Portal aktif. Fitur bisnis lengkap akan diimplementasikan pada tahap berikutnya.', 'archondigital-client-portal' ); ?></p>

			<table class="widefat striped" style="max-width: 720px; margin-top: 16px;">
				<thead>
					<tr>
						<th><?php echo esc_html__( 'Modul Kerangka', 'archondigital-client-portal' ); ?></th>
						<th><?php echo esc_html__( 'Status Tahap 1', 'archondigital-client-portal' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $modules as $module_label ) : ?>
						<tr>
							<td><?php echo esc_html( $module_label ); ?></td>
							<td><?php echo esc_html__( 'Kerangka terdaftar', 'archondigital-client-portal' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
