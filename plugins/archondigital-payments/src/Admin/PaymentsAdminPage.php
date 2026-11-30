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
	 * Nonce action for protected administrator-only logger & REST diagnostics.
	 */
	private const DIAG_NONCE_ACTION = 'archondigital_payments_run_diag';

	/**
	 * Nonce action for protected administrator-only Get Status API order reconciliation.
	 */
	private const RECONCILE_NONCE_ACTION = 'archondigital_payments_reconcile_order';

	/**
	 * Render Stage 6 Midtrans integration status overview and protected admin diagnostics.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki izin untuk mengakses halaman ini.', 'archondigital-payments' ) );
		}

		$diag_results     = null;
		$reconcile_result = null;
		$reconcile_input  = '';

		if ( isset( $_POST['archondigital_run_diag'] ) ) {
			check_admin_referer( self::DIAG_NONCE_ACTION, '_ad_diag_nonce' );
			$diag_results = $this->run_admin_diagnostics();
		} elseif ( isset( $_POST['archondigital_run_reconcile'] ) ) {
			check_admin_referer( self::RECONCILE_NONCE_ACTION, '_ad_reconcile_nonce' );
			$reconcile_order_id = isset( $_POST['ad_reconcile_order_id'] ) ? absint( wp_unslash( $_POST['ad_reconcile_order_id'] ) ) : 0;
			$reconcile_input    = $reconcile_order_id > 0 ? (string) $reconcile_order_id : '';
			$reconcile_result   = ( new MidtransWebhookHandler() )->reconcile_order( $reconcile_order_id );
		}

		$wc_active    = class_exists( 'WooCommerce' );
		$settings_url = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . MidtransGateway::GATEWAY_ID );
		$webhook_url  = rest_url( MidtransWebhookHandler::REST_NAMESPACE . MidtransWebhookHandler::REST_ROUTE );

		$enabled          = false;
		$environment      = 'sandbox';
		$has_client_key   = MidtransGateway::has_runtime_client_key();
		$has_server_key   = MidtransGateway::has_runtime_server_key();
		$has_sig_key      = false;
		$currency_is_idr  = true;
		$blocks_ready     = class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' );

		if ( $wc_active && class_exists( MidtransGateway::class ) ) {
			$raw_settings    = get_option( 'woocommerce_' . MidtransGateway::GATEWAY_ID . '_settings', array() );
			$enabled         = is_array( $raw_settings ) && isset( $raw_settings['enabled'] ) && 'yes' === $raw_settings['enabled'];
			$environment     = is_array( $raw_settings ) && isset( $raw_settings['environment'] ) && 'production' === $raw_settings['environment'] ? 'production' : 'sandbox';
			$has_client_key  = $has_client_key || ( is_array( $raw_settings ) && ! empty( $raw_settings['client_key'] ) );
			$has_server_key  = $has_server_key || ( is_array( $raw_settings ) && ! empty( $raw_settings['server_key'] ) );
			$gateway         = $this->get_gateway_instance();
			if ( $gateway instanceof MidtransGateway && method_exists( $gateway, 'get_signature_secret_key' ) ) {
				$has_sig_key = '' !== $gateway->get_signature_secret_key( $environment );
			} else {
				$sig_opt_key = 'production' === $environment ? 'production_signature_secret_key' : 'sandbox_signature_secret_key';
				$has_sig_key = MidtransGateway::has_runtime_signature_secret_key( $environment )
					|| ( is_array( $raw_settings ) && ! empty( $raw_settings[ $sig_opt_key ] ) );
			}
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
						<th scope="row"><?php echo esc_html__( 'Kredensial Client / Server / Signature Key', 'archondigital-payments' ); ?></th>
						<td>
							<?php
							echo esc_html(
								sprintf(
									'Client Key: %s · Server Key (API): %s · Signature Secret Key (%s): %s',
									$has_client_key ? __( 'Terisi', 'archondigital-payments' ) : __( 'Kosong', 'archondigital-payments' ),
									$has_server_key ? __( 'Terisi (disamarkan)', 'archondigital-payments' ) : __( 'Kosong', 'archondigital-payments' ),
									strtoupper( $environment ),
									$has_sig_key ? __( 'Terisi (disamarkan)', 'archondigital-payments' ) : __( 'Kosong — Wajib diisi untuk webhook', 'archondigital-payments' )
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

			<hr style="margin: 28px 0 20px; max-width: 780px;" />
			<h2><?php echo esc_html__( 'Diagnostik Lokal Logger & Endpoint REST (Khusus Administrator)', 'archondigital-payments' ); ?></h2>
			<p style="max-width: 780px;">
				<?php echo esc_html__( 'Pengujian aman non-transaksional untuk memverifikasi penulisan ke WooCommerce Logger (source: archondigital-midtrans), fallback PHP error_log(), serta registrasi route REST webhook tanpa membuat order atau mengubah data pelanggan.', 'archondigital-payments' ); ?>
			</p>

			<form method="post" action="" style="margin-top: 12px;">
				<?php wp_nonce_field( self::DIAG_NONCE_ACTION, '_ad_diag_nonce' ); ?>
				<input type="hidden" name="archondigital_run_diag" value="1" />
				<button type="submit" class="button button-secondary">
					<?php echo esc_html__( 'Jalankan Uji Diagnostik Logger & REST', 'archondigital-payments' ); ?>
				</button>
			</form>

			<?php if ( is_array( $diag_results ) ) : ?>
				<table class="widefat striped" style="max-width: 960px; margin-top: 16px;">
					<thead>
						<tr>
							<th scope="col"><?php echo esc_html__( 'Pemeriksaan', 'archondigital-payments' ); ?></th>
							<th scope="col"><?php echo esc_html__( 'Status', 'archondigital-payments' ); ?></th>
							<th scope="col"><?php echo esc_html__( 'Detail Teknis (Bebas Rahasia)', 'archondigital-payments' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $diag_results as $row ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $row['label'] ); ?></strong></td>
								<td>
									<strong style="color: <?php echo $row['ok'] ? '#0a7f38' : '#b32d2e'; ?>;">
										<?php echo esc_html( $row['status'] ); ?>
									</strong>
								</td>
								<td><code style="word-break: break-word; white-space: normal;"><?php echo esc_html( $row['detail'] ); ?></code></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<hr style="margin: 28px 0 20px; max-width: 780px;" />
			<h2><?php echo esc_html__( 'Rekonsiliasi Pembayaran Order via Get Status API (Khusus Administrator)', 'archondigital-payments' ); ?></h2>
			<p style="max-width: 780px;">
				<?php echo esc_html__( 'Memeriksa status transaksi aktual langsung ke Midtrans Core v2 Get Status API menggunakan Server Key aktif. Midtrans Order ID, nominal, dan mata uang diambil otomatis dari objek WooCommerce Order (bukan input bebas) dan pembayaran hanya diselesaikan melalui payment_complete() apabila valid serta order belum dibayar.', 'archondigital-payments' ); ?>
			</p>

			<form method="post" action="" style="margin-top: 12px; display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
				<?php wp_nonce_field( self::RECONCILE_NONCE_ACTION, '_ad_reconcile_nonce' ); ?>
				<input type="hidden" name="archondigital_run_reconcile" value="1" />
				<label for="ad_reconcile_order_id"><strong><?php echo esc_html__( 'WooCommerce Order ID:', 'archondigital-payments' ); ?></strong></label>
				<input
					type="number"
					id="ad_reconcile_order_id"
					name="ad_reconcile_order_id"
					min="1"
					step="1"
					required
					placeholder="50"
					value="<?php echo esc_attr( $reconcile_input ); ?>"
					style="width: 140px;"
				/>
				<button type="submit" class="button button-primary">
					<?php echo esc_html__( 'Periksa & Rekonsiliasi via Get Status API', 'archondigital-payments' ); ?>
				</button>
			</form>

			<?php if ( is_array( $reconcile_result ) ) : ?>
				<table class="widefat striped" style="max-width: 960px; margin-top: 16px;">
					<tbody>
						<tr>
							<th scope="row" style="width: 260px;"><?php echo esc_html__( 'Hasil Rekonsiliasi', 'archondigital-payments' ); ?></th>
							<td>
								<strong style="color: <?php echo ! empty( $reconcile_result['ok'] ) ? '#0a7f38' : '#b32d2e'; ?>;">
									<?php echo esc_html( strtoupper( (string) ( $reconcile_result['status'] ?? '-' ) ) ); ?>
								</strong>
								— <?php echo esc_html( (string) ( $reconcile_result['message'] ?? '' ) ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'WC Order / Status Order', 'archondigital-payments' ); ?></th>
							<td><code>#<?php echo esc_html( (string) ( $reconcile_result['wc_order_id'] ?? 0 ) ); ?></code> · <?php echo esc_html( (string) ( $reconcile_result['wc_status'] ?? '-' ) ); ?></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Midtrans Order ID (dari WC Order)', 'archondigital-payments' ); ?></th>
							<td><code><?php echo esc_html( (string) ( $reconcile_result['midtrans_order_id'] ?? '-' ) ); ?></code></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Environment & Server Key', 'archondigital-payments' ); ?></th>
							<td>
								<code><?php echo esc_html( (string) ( $reconcile_result['environment'] ?? '-' ) ); ?></code>
								· source=<code><?php echo esc_html( (string) ( $reconcile_result['server_key_source'] ?? '-' ) ); ?></code>
								· fp=<code><?php echo esc_html( (string) ( $reconcile_result['server_key_fp'] ?? '-' ) ); ?></code>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Status Midtrans API / Transaction ID', 'archondigital-payments' ); ?></th>
							<td>
								<code><?php echo esc_html( (string) ( $reconcile_result['midtrans_status'] ?? '-' ) ); ?></code>
								(fraud: <code><?php echo esc_html( (string) ( $reconcile_result['fraud_status'] ?? '-' ) ); ?></code>)
								· txn=<code><?php echo esc_html( '' !== (string) ( $reconcile_result['transaction_id'] ?? '' ) ? (string) $reconcile_result['transaction_id'] : '-' ); ?></code>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'payment_complete() Dijalankan', 'archondigital-payments' ); ?></th>
							<td><code><?php echo ! empty( $reconcile_result['payment_complete_ran'] ) ? 'yes' : 'no'; ?></code></td>
						</tr>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Execute protected administrator-only diagnostics for WooCommerce logger, PHP error_log(), and REST registration.
	 *
	 * @return array<int, array{label: string, ok: bool, status: string, detail: string}>
	 */
	private function run_admin_diagnostics(): array {
		$results   = array();
		$timestamp = gmdate( 'c' );

		// 1. WooCommerce logger test (source: archondigital-midtrans).
		$wc_logger_ok     = false;
		$wc_logger_detail = 'wc_get_logger() tidak tersedia.';
		if ( function_exists( 'wc_get_logger' ) ) {
			try {
				$log_dir       = defined( 'WC_LOG_DIR' ) ? (string) WC_LOG_DIR : '-';
				$log_file      = function_exists( 'wc_get_log_file_path' ) ? (string) wc_get_log_file_path( 'archondigital-midtrans' ) : '';
				$size_before   = ( '' !== $log_file && file_exists( $log_file ) ) ? (int) filesize( $log_file ) : -1;
				$handler_opt   = (string) get_option( 'woocommerce_log_handler', 'default' );
				$threshold_opt = defined( 'WC_LOG_THRESHOLD' ) ? (string) constant( 'WC_LOG_THRESHOLD' ) : (string) get_option( 'woocommerce_log_threshold', 'debug' );

				$logger = wc_get_logger();
				if ( is_object( $logger ) && method_exists( $logger, 'notice' ) ) {
					$logger->notice(
						sprintf( '[admin_diag_wc_logger] Diagnostic write test at %s', $timestamp ),
						array( 'source' => 'archondigital-midtrans' )
					);
				}

				$gateway = $this->get_gateway_instance();
				if ( $gateway instanceof MidtransGateway ) {
					$gateway->log( 'notice', sprintf( '[admin_diag_gateway_log] Gateway::log test at %s', $timestamp ) );
				}

				clearstatcache( true, $log_file );
				$file_exists = '' !== $log_file && file_exists( $log_file );
				$size_after  = $file_exists ? (int) filesize( $log_file ) : -1;
				$dir_writable = '-' !== $log_dir && is_dir( $log_dir ) && is_writable( $log_dir );

				$wc_logger_ok     = $file_exists && $size_after > 0 && $size_after >= $size_before;
				$wc_logger_detail = sprintf(
					'handler=%s | threshold=%s | dir_writable=%s | file=%s | size_before=%d | size_after=%d',
					$handler_opt,
					'' !== $threshold_opt ? $threshold_opt : 'debug',
					$dir_writable ? 'yes' : 'no',
					'' !== $log_file ? basename( $log_file ) : '-',
					$size_before,
					$size_after
				);
			} catch ( \Throwable $e ) {
				$wc_logger_detail = 'Exception: ' . sanitize_text_field( $e->getMessage() );
			}
		}

		$results[] = array(
			'label'  => __( 'WooCommerce Logger (archondigital-midtrans)', 'archondigital-payments' ),
			'ok'     => $wc_logger_ok,
			'status' => $wc_logger_ok ? __( 'BERHASIL', 'archondigital-payments' ) : __( 'GAGAL / TIDAK TERTULIS KE FILE', 'archondigital-payments' ),
			'detail' => $wc_logger_detail,
		);

		// 2. PHP error_log() fallback test.
		$error_log_ini  = (string) ini_get( 'error_log' );
		$log_errors_ini = (string) ini_get( 'log_errors' );
		$error_log_ok   = error_log( sprintf( '[archondigital-midtrans] [admin_diag_php_error_log] Fallback test at %s', $timestamp ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log

		$results[] = array(
			'label'  => __( 'Fallback PHP error_log()', 'archondigital-payments' ),
			'ok'     => (bool) $error_log_ok,
			'status' => $error_log_ok ? __( 'BERHASIL', 'archondigital-payments' ) : __( 'GAGAL', 'archondigital-payments' ),
			'detail' => sprintf(
				'log_errors=%s | error_log=%s | returned=%s',
				'' !== $log_errors_ini ? $log_errors_ini : 'off',
				'' !== $error_log_ini ? $error_log_ini : '(SAPI default)',
				$error_log_ok ? 'true' : 'false'
			),
		);

		// 3. WordPress REST API route & permalink check.
		$full_route      = '/' . MidtransWebhookHandler::REST_NAMESPACE . MidtransWebhookHandler::REST_ROUTE;
		$route_found     = false;
		$post_supported  = false;
		$callback_valid  = false;
		$permalink_struc = (string) get_option( 'permalink_structure', '' );

		if ( function_exists( 'rest_get_server' ) ) {
			$server = rest_get_server();
			$routes = is_object( $server ) ? $server->get_routes() : array();
			if ( isset( $routes[ $full_route ] ) && is_array( $routes[ $full_route ] ) ) {
				$route_found = true;
				foreach ( $routes[ $full_route ] as $endpoint ) {
					if ( isset( $endpoint['methods']['POST'] ) && ! empty( $endpoint['methods']['POST'] ) ) {
						$post_supported = true;
					}
					if (
						isset( $endpoint['callback'] ) &&
						is_array( $endpoint['callback'] ) &&
						isset( $endpoint['callback'][0] ) &&
						$endpoint['callback'][0] instanceof MidtransWebhookHandler &&
						'handle_notification' === ( $endpoint['callback'][1] ?? '' )
					) {
						$callback_valid = true;
					}
				}
			}
		}

		$rest_ok = $route_found && $post_supported && $callback_valid && '' !== $permalink_struc;

		$results[] = array(
			'label'  => __( 'Registrasi Route REST & Permalink', 'archondigital-payments' ),
			'ok'     => $rest_ok,
			'status' => $rest_ok ? __( 'TERDAFTAR & SIAP', 'archondigital-payments' ) : __( 'PERLU PERHATIAN', 'archondigital-payments' ),
			'detail' => sprintf(
				'route=%s | registered=%s | POST=%s | handler=%s | permalink=%s',
				$full_route,
				$route_found ? 'yes' : 'no',
				$post_supported ? 'yes' : 'no',
				$callback_valid ? 'MidtransWebhookHandler::handle_notification' : 'mismatch',
				'' !== $permalink_struc ? $permalink_struc : 'PLAIN (/wp-json/ TIDAK AKTIF!)'
			),
		);

		// 4. Server Key source & short SHA-256 fingerprint audit (computed strictly from active resolve_server_key()).
		try {
			$const_available = defined( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY' )
				&& is_scalar( constant( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY' ) )
				&& '' !== trim( (string) constant( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY' ) );

			$getenv_val       = getenv( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY' );
			$getenv_available = is_string( $getenv_val ) && '' !== trim( $getenv_val );

			$server_available = isset( $_SERVER['ARCHONDIGITAL_MIDTRANS_SERVER_KEY'] )
				&& is_scalar( $_SERVER['ARCHONDIGITAL_MIDTRANS_SERVER_KEY'] )
				&& '' !== trim( (string) wp_unslash( (string) $_SERVER['ARCHONDIGITAL_MIDTRANS_SERVER_KEY'] ) );

			$raw_wc_opts         = get_option( 'woocommerce_' . MidtransGateway::GATEWAY_ID . '_settings', array() );
			$wc_option_available = is_array( $raw_wc_opts )
				&& isset( $raw_wc_opts['server_key'] )
				&& is_scalar( $raw_wc_opts['server_key'] )
				&& '' !== trim( (string) $raw_wc_opts['server_key'] );

			$active_source   = 'none';
			$active_env      = is_array( $raw_wc_opts ) && isset( $raw_wc_opts['environment'] ) && 'production' === $raw_wc_opts['environment'] ? 'production' : 'sandbox';
			$active_fp       = 'empty';
			$env_mismatch    = false;
			$config_complete = false;

			$gateway = $this->get_gateway_instance();
			if ( $gateway instanceof MidtransGateway ) {
				// get_server_key() invokes MidtransGateway::resolve_server_key() directly.
				$resolved_key  = $gateway->get_server_key();
				$active_fp     = '' !== $resolved_key ? 'sha256:' . substr( hash( 'sha256', $resolved_key ), 0, 12 ) : 'empty';
				$active_env    = $gateway->environment;
				$active_source = method_exists( $gateway, 'get_server_key_source' )
					? $gateway->get_server_key_source()
					: ( $const_available ? 'constant' : ( $getenv_available ? 'env' : ( $wc_option_available ? 'wc_option' : 'none' ) ) );

				if ( method_exists( $gateway, 'get_server_key_diagnostics' ) ) {
					$gw_diag         = $gateway->get_server_key_diagnostics();
					$active_source   = (string) ( $gw_diag['source'] ?? $active_source );
					$active_env      = (string) ( $gw_diag['environment'] ?? $active_env );
					$env_mismatch    = ! empty( $gw_diag['env_mismatch'] );
					$config_complete = ! empty( $gw_diag['config_complete'] );
				} else {
					$prefix_env = '' === $resolved_key
						? 'empty'
						: ( 0 === strpos( $resolved_key, 'SB-Mid-server-' ) ? 'sandbox_prefix' : ( 0 === strpos( $resolved_key, 'Mid-server-' ) ? 'production_prefix' : 'other_prefix' ) );
					$env_mismatch    = ( 'sandbox' === $active_env && 'production_prefix' === $prefix_env )
						|| ( 'production' === $active_env && 'sandbox_prefix' === $prefix_env );
					$config_complete = '' !== $resolved_key && '' !== $gateway->get_client_key();
				}
			}

			$key_audit_ok = $config_complete && ! $env_mismatch && 'empty' !== $active_fp;
			$results[]    = array(
				'label'  => __( 'Audit Sumber Server Key & Fingerprint SHA-256', 'archondigital-payments' ),
				'ok'     => $key_audit_ok,
				'status' => $key_audit_ok ? __( 'TERKONFIGURASI', 'archondigital-payments' ) : __( 'PERLU PERHATIAN', 'archondigital-payments' ),
				'detail' => sprintf(
					'active_source=%s | active_env=%s | active_fp=%s | env_mismatch=%s | constant_available=%s | getenv_available=%s | server_available=%s | wc_option_available=%s',
					$active_source,
					$active_env,
					$active_fp,
					$env_mismatch ? 'YES' : 'no',
					$const_available ? 'yes' : 'no',
					$getenv_available ? 'yes' : 'no',
					$server_available ? 'yes' : 'no',
					$wc_option_available ? 'yes' : 'no'
				),
			);
		} catch ( \Throwable $e ) {
			$results[] = array(
				'label'  => __( 'Audit Sumber Server Key & Fingerprint SHA-256', 'archondigital-payments' ),
				'ok'     => false,
				'status' => __( 'ERROR DIAGNOSTIK', 'archondigital-payments' ),
				'detail' => 'Exception: ' . sanitize_text_field( $e->getMessage() ),
			);
		}

		// 4b. Signature Secret Key audit (separate from Server Key, computed strictly from resolve_signature_secret_key()).
		try {
			$gateway  = $this->get_gateway_instance();
			$sig_diag = ( $gateway instanceof MidtransGateway && method_exists( $gateway, 'get_signature_key_diagnostics' ) )
				? $gateway->get_signature_key_diagnostics()
				: array(
					'source'                => 'none',
					'environment'           => 'sandbox',
					'config_complete'       => false,
					'key_fingerprint'       => '-',
					'key_len'               => 0,
					'same_as_server_key'    => false,
					'sandbox_configured'    => false,
					'production_configured' => false,
					'other_env_only'        => false,
				);

			$sig_ok     = ! empty( $sig_diag['config_complete'] ) && empty( $sig_diag['other_env_only'] );
			$results[]  = array(
				'label'  => __( 'Audit Signature Secret Key (Webhook SHA-512)', 'archondigital-payments' ),
				'ok'     => $sig_ok,
				'status' => $sig_ok ? __( 'TERKONFIGURASI', 'archondigital-payments' ) : __( 'BELUM DIKONFIGURASI', 'archondigital-payments' ),
				'detail' => sprintf(
					'sig_source=%s | active_env=%s | sig_fp=%s | sig_len=%d | sig_configured=%s | same_as_server_key=%s | sandbox_sig_configured=%s | production_sig_configured=%s | other_env_only=%s',
					(string) $sig_diag['source'],
					(string) $sig_diag['environment'],
					(string) $sig_diag['key_fingerprint'],
					(int) $sig_diag['key_len'],
					! empty( $sig_diag['config_complete'] ) ? 'yes' : 'no',
					! empty( $sig_diag['same_as_server_key'] ) ? 'yes' : 'no',
					! empty( $sig_diag['sandbox_configured'] ) ? 'yes' : 'no',
					! empty( $sig_diag['production_configured'] ) ? 'yes' : 'no',
					! empty( $sig_diag['other_env_only'] ) ? 'YES' : 'no'
				),
			);
		} catch ( \Throwable $e ) {
			$results[] = array(
				'label'  => __( 'Audit Signature Secret Key (Webhook SHA-512)', 'archondigital-payments' ),
				'ok'     => false,
				'status' => __( 'ERROR DIAGNOSTIK', 'archondigital-payments' ),
				'detail' => 'Exception: ' . sanitize_text_field( $e->getMessage() ),
			);
		}

		// 5. Runtime PHP & active plugin code verification.
		try {
			$wh_file       = ARCHONDIGITAL_PAYMENTS_DIR . 'src/Webhooks/MidtransWebhookHandler.php';
			$has_verify_fn = class_exists( MidtransWebhookHandler::class ) && method_exists( MidtransWebhookHandler::class, 'verify_signature_fields' );
			$has_extract   = class_exists( MidtransWebhookHandler::class ) && method_exists( MidtransWebhookHandler::class, 'extract_gross_amount_string' );
			$plugin_real   = realpath( ARCHONDIGITAL_PAYMENTS_DIR );
			$wh_mtime_raw  = file_exists( $wh_file ) ? filemtime( $wh_file ) : false;
			$wh_mtime_str  = false !== $wh_mtime_raw ? gmdate( 'c', (int) $wh_mtime_raw ) : 'missing';
			$code_latest   = $has_verify_fn && $has_extract && false !== $wh_mtime_raw;

			$results[] = array(
				'label'  => __( 'Runtime PHP & Versi Kode Aktif', 'archondigital-payments' ),
				'ok'     => $code_latest,
				'status' => $code_latest ? __( 'VERSI TERBARU', 'archondigital-payments' ) : __( 'KODE LAMA / TIDAK LENGKAP', 'archondigital-payments' ),
				'detail' => sprintf(
					'PHP_VERSION=%s | PHP_SAPI=%s | realpath=%s | verify_fn=%s | extract_fn=%s | MidtransWebhookHandler.php_filemtime=%s',
					PHP_VERSION,
					PHP_SAPI,
					false !== $plugin_real ? $plugin_real : ARCHONDIGITAL_PAYMENTS_DIR,
					$has_verify_fn ? 'yes' : 'no',
					$has_extract ? 'yes' : 'no',
					$wh_mtime_str
				),
			);
		} catch ( \Throwable $e ) {
			$results[] = array(
				'label'  => __( 'Runtime PHP & Versi Kode Aktif', 'archondigital-payments' ),
				'ok'     => false,
				'status' => __( 'ERROR DIAGNOSTIK', 'archondigital-payments' ),
				'detail' => 'Exception: ' . sanitize_text_field( $e->getMessage() ),
			);
		}

		return $results;
	}

	/**
	 * Resolve the active WooCommerce MidtransGateway instance, falling back to direct instantiation only if unregistered.
	 */
	private function get_gateway_instance(): ?MidtransGateway {
		if ( ! class_exists( MidtransGateway::class ) ) {
			return null;
		}

		if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
			$gateways = WC()->payment_gateways()->payment_gateways();
			if ( isset( $gateways[ MidtransGateway::GATEWAY_ID ] ) && $gateways[ MidtransGateway::GATEWAY_ID ] instanceof MidtransGateway ) {
				return $gateways[ MidtransGateway::GATEWAY_ID ];
			}
		}

		return new MidtransGateway();
	}
}
