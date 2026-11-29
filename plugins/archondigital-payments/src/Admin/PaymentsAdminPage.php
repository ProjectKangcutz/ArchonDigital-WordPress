<?php
/**
 * Admin status page for ArchonDigital Payments (Stage 6 — Midtrans Snap).
 *
 * Displays non-secret gateway readiness, active environment, webhook URL,
 * and direct link to WooCommerce Payment Gateway settings.
 *
 * @package ArchonDigital\Payments\Admin
 */

declare( strict_types=1 );

namespace ArchonDigital\Payments\Admin;

use ArchonDigital\Payments\Gateways\MidtransGateway;
use ArchonDigital\Payments\Webhooks\MidtransWebhookHandler;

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
	 * Render Stage 6 Midtrans integration status overview.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki izin untuk mengakses halaman ini.', 'archondigital-payments' ) );
		}

		$wc_active    = class_exists( 'WooCommerce' );
		$settings_url = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . MidtransGateway::GATEWAY_ID );
		$webhook_url  = rest_url( MidtransWebhookHandler::REST_NAMESPACE . MidtransWebhookHandler::REST_ROUTE );

		$enabled          = false;
		$environment      = 'sandbox';
		$has_client_key   = MidtransGateway::has_runtime_client_key();
		$has_server_key   = MidtransGateway::has_runtime_server_key();
		$currency_is_idr  = true;
		$blocks_ready     = class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' );

		if ( $wc_active && class_exists( MidtransGateway::class ) ) {
			$raw_settings   = get_option( 'woocommerce_' . MidtransGateway::GATEWAY_ID . '_settings', array() );
			$enabled        = is_array( $raw_settings ) && isset( $raw_settings['enabled'] ) && 'yes' === $raw_settings['enabled'];
			$environment    = is_array( $raw_settings ) && isset( $raw_settings['environment'] ) && 'production' === $raw_settings['environment'] ? 'production' : 'sandbox';
			$has_client_key = $has_client_key || ( is_array( $raw_settings ) && ! empty( $raw_settings['client_key'] ) );
			$has_server_key = $has_server_key || ( is_array( $raw_settings ) && ! empty( $raw_settings['server_key'] ) );
			$currency_is_idr = 'IDR' === get_woocommerce_currency();
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'ArchonDigital Payments — Integrasi Midtrans Snap (Tahap 6)', 'archondigital-payments' ); ?></h1>
			<p><?php echo esc_html__( 'Gateway pembayaran resmi WooCommerce untuk Midtrans Snap dengan verifikasi webhook SHA-512, dukungan Checkout Block, dan HPOS.', 'archondigital-payments' ); ?></p>

			<table class="widefat striped" style="max-width: 780px; margin-top: 16px;">
				<tbody>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Versi Plugin Payments', 'archondigital-payments' ); ?></th>
						<td><?php echo esc_html( ARCHONDIGITAL_PAYMENTS_VERSION ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Status Gateway WooCommerce', 'archondigital-payments' ); ?></th>
						<td>
							<?php
							if ( ! $wc_active ) {
								echo esc_html__( 'WooCommerce belum aktif.', 'archondigital-payments' );
							} elseif ( $enabled ) {
								echo esc_html( sprintf( __( 'Aktif (%s)', 'archondigital-payments' ), strtoupper( $environment ) ) );
							} else {
								echo esc_html( sprintf( __( 'Nonaktif (%s)', 'archondigital-payments' ), strtoupper( $environment ) ) );
							}
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Kredensial Client Key / Server Key', 'archondigital-payments' ); ?></th>
						<td>
							<?php
							echo esc_html(
								sprintf(
									'Client Key: %s · Server Key: %s',
									$has_client_key ? __( 'Terisi', 'archondigital-payments' ) : __( 'Kosong', 'archondigital-payments' ),
									$has_server_key ? __( 'Terisi', 'archondigital-payments' ) : __( 'Kosong', 'archondigital-payments' )
								)
							);
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Mata Uang WooCommerce', 'archondigital-payments' ); ?></th>
						<td>
							<?php
							if ( ! $wc_active ) {
								echo '-';
							} else {
								echo esc_html( get_woocommerce_currency() );
								if ( ! $currency_is_idr ) {
									echo ' — <strong>' . esc_html__( 'Wajib IDR untuk Midtrans Snap', 'archondigital-payments' ) . '</strong>';
								}
							}
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Kompatibilitas Checkout Block', 'archondigital-payments' ); ?></th>
						<td><?php echo $blocks_ready ? esc_html__( 'Tersedia (MidtransBlocksSupport)', 'archondigital-payments' ) : esc_html__( 'WooCommerce Blocks tidak terdeteksi', 'archondigital-payments' ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Payment Notification URL (Webhook)', 'archondigital-payments' ); ?></th>
						<td><code><?php echo esc_html( $webhook_url ); ?></code></td>
					</tr>
				</tbody>
			</table>

			<?php if ( $wc_active ) : ?>
				<p style="margin-top: 16px;">
					<a class="button button-primary" href="<?php echo esc_url( $settings_url ); ?>">
						<?php echo esc_html__( 'Buka Pengaturan Midtrans di WooCommerce →', 'archondigital-payments' ); ?>
					</a>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}
}
