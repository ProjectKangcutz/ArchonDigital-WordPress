<?php
/**
 * Admin menu registration for ArchonDigital Core.
 *
 * @package ArchonDigital\Core\Admin
 */

declare(strict_types=1);

namespace ArchonDigital\Core\Admin;

use ArchonDigital\Core\Portfolio\PortfolioModule;

defined( 'ABSPATH' ) || exit;

/**
 * Class AdminMenu
 */
final class AdminMenu {

	/**
	 * Top-level menu slug.
	 */
	public const MENU_SLUG = 'archondigital';

	/**
	 * Register WordPress admin hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 10 );
	}

	/**
	 * Register top-level ArchonDigital admin menu.
	 */
	public function register_menu(): void {
		add_menu_page(
			__( 'ArchonDigital', 'archondigital-core' ),
			__( 'ArchonDigital', 'archondigital-core' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_page' ),
			'dashicons-admin-site-alt3',
			58
		);
	}

	/**
	 * Render ArchonDigital Core foundation status page.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki izin untuk mengakses halaman ini.', 'archondigital-core' ) );
		}

		$theme = wp_get_theme();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'ArchonDigital — Fondasi Teknis (Tahap 1)', 'archondigital-core' ); ?></h1>
			<p><?php echo esc_html__( 'Plugin ArchonDigital Core aktif dan siap menjadi fondasi untuk modul portfolio serta layanan inti pada tahap berikutnya.', 'archondigital-core' ); ?></p>

			<table class="widefat striped" style="max-width: 720px; margin-top: 16px;">
				<tbody>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Versi Plugin Core', 'archondigital-core' ); ?></th>
						<td><?php echo esc_html( ARCHONDIGITAL_CORE_VERSION ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Theme Aktif', 'archondigital-core' ); ?></th>
						<td><?php echo esc_html( $theme->get( 'Name' ) . ' (' . $theme->get( 'Version' ) . ')' ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Modul Portfolio', 'archondigital-core' ); ?></th>
						<td><?php echo esc_html( PortfolioModule::get_stage_status() ); ?></td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}
}
