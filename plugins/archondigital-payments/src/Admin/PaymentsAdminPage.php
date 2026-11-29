<?php
/**
 * Admin status page for ArchonDigital Payments.
 *
 * @package ArchonDigital\Payments\Admin
 */

declare(strict_types=1);

namespace ArchonDigital\Payments\Admin;

use ArchonDigital\Payments\Gateways\MidtransGatewayStub;

defined( 'ABSPATH' ) || exit;

/**
 * Class PaymentsAdminPage
 */
final class PaymentsAdminPage {

	/**
	 * Register admin menu hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 30 );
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
			__( 'Payments', 'archondigital-payments' ),
			__( 'Payments', 'archondigital-payments' ),
			'manage_options',
			'archondigital-payments',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Render Payments Stage 1 status overview.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki izin untuk mengakses halaman ini.', 'archondigital-payments' ) );
		}

		$gateway_status = MidtransGatewayStub::is_configured()
			? __( 'Konstanta runtime terdeteksi (stub belum memproses transaksi pada Tahap 1)', 'archondigital-payments' )
			: __( 'Nonaktif — tidak ada kredensial tersimpan (Tahap 1)', 'archondigital-payments' );
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'ArchonDigital Payments — Kerangka Tahap 1', 'archondigital-payments' ); ?></h1>
			<p><?php echo esc_html__( 'Plugin kerangka pembayaran aktif tanpa kredensial dan tanpa pemrosesan transaksi live. Integrasi invoice serta Midtrans akan dibangun pada tahap berikutnya.', 'archondigital-payments' ); ?></p>

			<table class="widefat striped" style="max-width: 720px; margin-top: 16px;">
				<tbody>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Versi Plugin Payments', 'archondigital-payments' ); ?></th>
						<td><?php echo esc_html( ARCHONDIGITAL_PAYMENTS_VERSION ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Status Gateway Midtrans', 'archondigital-payments' ); ?></th>
						<td><?php echo esc_html( $gateway_status ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Modul Terdaftar', 'archondigital-payments' ); ?></th>
						<td><?php echo esc_html__( 'InvoiceModule, CheckoutModule, MidtransGatewayStub, WebhookEndpointStub', 'archondigital-payments' ); ?></td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}
}
