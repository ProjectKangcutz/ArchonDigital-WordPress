<?php
/**
 * Official WooCommerce Payment Gateway for Midtrans Snap.
 *
 * Keeps WooCommerce as the single source of truth for cart, checkout, orders,
 * order statuses, and digital download permissions.
 *
 * @package ArchonDigital\Payments\Gateways
 */

declare( strict_types=1 );

namespace ArchonDigital\Payments\Gateways;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
	return;
}

/**
 * Class MidtransGateway
 */
class MidtransGateway extends \WC_Payment_Gateway {

	/**
	 * Canonical WooCommerce gateway ID.
	 */
	public const GATEWAY_ID = 'archondigital_midtrans';

	/**
	 * Order metadata keys (HPOS-compatible via WC_Order meta API).
	 */
	public const META_ENV                = '_archondigital_midtrans_env';
	public const META_ORDER_ID           = '_archondigital_midtrans_order_id';
	public const META_ORDER_ID_HISTORY   = '_archondigital_midtrans_order_ids';
	public const META_SNAP_TOKEN         = '_archondigital_midtrans_snap_token';
	public const META_REDIRECT_URL       = '_archondigital_midtrans_redirect_url';
	public const META_GROSS_AMOUNT       = '_archondigital_midtrans_gross_amount';
	public const META_TRANSACTION_ID     = '_archondigital_midtrans_transaction_id';
	public const META_PAYMENT_TYPE       = '_archondigital_midtrans_payment_type';
	public const META_TRANSACTION_STATUS = '_archondigital_midtrans_transaction_status';
	public const META_FRAUD_STATUS       = '_archondigital_midtrans_fraud_status';
	public const META_SETTLED_AT         = '_archondigital_midtrans_settled_at';
	public const META_PROCESSED_EVENTS   = '_archondigital_midtrans_processed_events';

	/**
	 * Active environment (`sandbox` or `production`).
	 */
	public string $environment = 'sandbox';

	/**
	 * Midtrans Merchant ID (optional display reference).
	 */
	public string $merchant_id = '';

	/**
	 * Midtrans Client Key.
	 */
	public string $client_key = '';

	/**
	 * Midtrans Server Key (strictly server-side, used for Snap & Get Status API Basic Auth).
	 */
	protected string $server_key = '';

	/**
	 * Midtrans Signature Secret Key for active environment (strictly server-side, used for SHA-512 webhook verification).
	 */
	protected string $signature_secret_key = '';

	/**
	 * Snap presentation flow (`snap_redirect` or `snap_popup`).
	 */
	public string $payment_flow = 'snap_redirect';

	/**
	 * Debug logging toggle (`yes` or `no`).
	 */
	public string $debug_log = 'no';

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id                 = self::GATEWAY_ID;
		$this->icon               = '';
		$this->has_fields         = false;
		$this->method_title       = __( 'Midtrans Snap (ArchonDigital)', 'archondigital-payments' );
		$this->method_description = __( 'Integrasi resmi Midtrans Snap untuk pembayaran produk digital WooCommerce (Sandbox & Production). Status pesanan dibayar dan hak unduh hanya diverifikasi melalui webhook server-side.', 'archondigital-payments' );
		$this->supports           = array(
			'products',
			'refunds',
		);

		$this->init_form_fields();
		$this->init_settings();

		$this->enabled              = (string) $this->get_option( 'enabled', 'no' );
		$this->environment          = 'production' === $this->get_option( 'environment', 'sandbox' ) ? 'production' : 'sandbox';
		$this->title                = (string) $this->get_option( 'title', __( 'Pembayaran Online (Midtrans Snap)', 'archondigital-payments' ) );
		$this->description          = (string) $this->get_option( 'description', __( 'Bayar menggunakan QRIS, Virtual Account, e-Wallet, atau Kartu Kredit/Debit melalui halaman aman Midtrans.', 'archondigital-payments' ) );
		$this->merchant_id          = (string) $this->get_option( 'merchant_id', '' );
		$this->client_key           = $this->resolve_client_key();
		$this->server_key           = $this->resolve_server_key();
		$this->signature_secret_key = $this->resolve_signature_secret_key();
		$this->payment_flow         = 'snap_popup' === $this->get_option( 'payment_flow', 'snap_redirect' ) ? 'snap_popup' : 'snap_redirect';
		$this->debug_log            = 'yes' === $this->get_option( 'debug_log', 'no' ) ? 'yes' : 'no';

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'render_snap_receipt_page' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_receipt_assets' ) );
		add_filter( 'script_loader_tag', array( $this, 'add_snap_script_client_key_attr' ), 10, 2 );
	}

	/**
	 * Define WooCommerce Settings -> Payments fields.
	 */
	public function init_form_fields(): void {
		$webhook_url      = rest_url( 'archondigital-payments/v1/midtrans/notification' );
		$env_server       = self::has_runtime_server_key();
		$env_client       = self::has_runtime_client_key();
		$env_sig_sandbox  = self::has_runtime_signature_secret_key( 'sandbox' );
		$env_sig_prod     = self::has_runtime_signature_secret_key( 'production' );

		$this->form_fields = array(
			'enabled'                          => array(
				'title'   => __( 'Aktifkan / Nonaktifkan', 'archondigital-payments' ),
				'type'    => 'checkbox',
				'label'   => __( 'Aktifkan Midtrans Snap pada WooCommerce Checkout', 'archondigital-payments' ),
				'default' => 'no',
			),
			'environment'                      => array(
				'title'       => __( 'Environment Midtrans', 'archondigital-payments' ),
				'type'        => 'select',
				'description' => __( 'Gunakan Sandbox untuk seluruh pengujian transaksi. Jangan mengaktifkan Production sebelum kredensial live dan HTTPS webhook siap.', 'archondigital-payments' ),
				'default'     => 'sandbox',
				'desc_tip'    => true,
				'options'     => array(
					'sandbox'    => __( 'Sandbox (Pengujian)', 'archondigital-payments' ),
					'production' => __( 'Production (Live)', 'archondigital-payments' ),
				),
			),
			'title'                            => array(
				'title'       => __( 'Judul Metode Pembayaran', 'archondigital-payments' ),
				'type'        => 'text',
				'description' => __( 'Ditampilkan kepada pelanggan saat memilih metode pembayaran di Checkout.', 'archondigital-payments' ),
				'default'     => __( 'Pembayaran Online (Midtrans Snap)', 'archondigital-payments' ),
				'desc_tip'    => true,
			),
			'description'                      => array(
				'title'       => __( 'Deskripsi Checkout', 'archondigital-payments' ),
				'type'        => 'textarea',
				'description' => __( 'Penjelasan singkat metode pembayaran yang tampil pada Checkout.', 'archondigital-payments' ),
				'default'     => __( 'Bayar menggunakan QRIS, Virtual Account, e-Wallet, atau Kartu Kredit/Debit melalui halaman aman Midtrans.', 'archondigital-payments' ),
				'desc_tip'    => true,
			),
			'payment_flow'                     => array(
				'title'       => __( 'Mode Tampilan Snap', 'archondigital-payments' ),
				'type'        => 'select',
				'description' => __( 'Snap Redirect mengarahkan pelanggan ke halaman aman Midtrans tanpa risiko popup blocker. Snap Popup membuka modal Snap di halaman pembayaran order.', 'archondigital-payments' ),
				'default'     => 'snap_redirect',
				'desc_tip'    => true,
				'options'     => array(
					'snap_redirect' => __( 'Snap Redirect Page (Direkomendasikan untuk Checkout Block)', 'archondigital-payments' ),
					'snap_popup'    => __( 'Snap Popup Modal (Halaman Pembayaran Order)', 'archondigital-payments' ),
				),
			),
			'merchant_id'                      => array(
				'title'       => __( 'Merchant ID', 'archondigital-payments' ),
				'type'        => 'text',
				'description' => __( 'Opsional. Referensi Merchant ID dari Midtrans Dashboard.', 'archondigital-payments' ),
				'default'     => '',
				'desc_tip'    => true,
			),
			'client_key'                       => array(
				'title'       => __( 'Client Key', 'archondigital-payments' ),
				'type'        => 'text',
				'description' => $env_client
					? __( 'Konstanta runtime ARCHONDIGITAL_MIDTRANS_CLIENT_KEY terdeteksi dan diprioritaskan di atas nilai form ini.', 'archondigital-payments' )
					: __( 'Masukkan Client Key sesuai environment Sandbox atau Production dari Midtrans Dashboard (atau definisikan ARCHONDIGITAL_MIDTRANS_CLIENT_KEY di wp-config.php).', 'archondigital-payments' ),
				'default'     => '',
			),
			'server_key'                       => array(
				'title'       => __( 'Server Key (API)', 'archondigital-payments' ),
				'type'        => 'password',
				'description' => $env_server
					? __( 'Konstanta runtime ARCHONDIGITAL_MIDTRANS_SERVER_KEY terdeteksi dan diprioritaskan. Digunakan hanya untuk autentikasi Snap API & Get Status API (tidak pernah dikirim ke browser).', 'archondigital-payments' )
					: __( 'Rahasia server-side untuk autentikasi Snap API & Get Status API (atau definisikan ARCHONDIGITAL_MIDTRANS_SERVER_KEY di wp-config.php). Sejak 28 Okt 2026, verifikasi webhook menggunakan Signature Secret Key terpisah di bawah.', 'archondigital-payments' ),
				'default'     => '',
			),
			'sandbox_signature_secret_key'     => array(
				'title'       => __( 'Signature Secret Key (Sandbox)', 'archondigital-payments' ),
				'type'        => 'password',
				'description' => $env_sig_sandbox
					? __( 'Konstanta/env runtime Signature Secret Key Sandbox terdeteksi dan diprioritaskan. Digunakan untuk verifikasi SHA-512 webhook Sandbox.', 'archondigital-payments' )
					: __( 'Ambil dari Midtrans Sandbox Dashboard → Settings → Access Keys → Signature Secret Key (atau definisikan ARCHONDIGITAL_MIDTRANS_SANDBOX_SIGNATURE_SECRET_KEY di wp-config.php). Disimpan terpisah dari Server Key.', 'archondigital-payments' ),
				'default'     => '',
			),
			'production_signature_secret_key'  => array(
				'title'       => __( 'Signature Secret Key (Production)', 'archondigital-payments' ),
				'type'        => 'password',
				'description' => $env_sig_prod
					? __( 'Konstanta/env runtime Signature Secret Key Production terdeteksi dan diprioritaskan. Digunakan untuk verifikasi SHA-512 webhook Production.', 'archondigital-payments' )
					: __( 'Ambil dari Midtrans Production Dashboard → Settings → Access Keys → Signature Secret Key (atau definisikan ARCHONDIGITAL_MIDTRANS_PRODUCTION_SIGNATURE_SECRET_KEY di wp-config.php). Disimpan terpisah dari Server Key.', 'archondigital-payments' ),
				'default'     => '',
			),
			'debug_log'                        => array(
				'title'   => __( 'Debug Logging', 'archondigital-payments' ),
				'type'    => 'checkbox',
				'label'   => __( 'Catat log diagnostik ke WooCommerce -> Status -> Logs (Server Key & Signature Secret Key otomatis disensor)', 'archondigital-payments' ),
				'default' => 'no',
			),
			'webhook_info'                     => array(
				'title'       => __( 'Endpoint Webhook Midtrans', 'archondigital-payments' ),
				'type'        => 'title',
				'description' => sprintf(
					/* translators: %s: Midtrans notification REST endpoint URL */
					__( 'Daftarkan URL berikut pada Midtrans Dashboard → Settings → Configuration → Payment Notification URL (wajib HTTPS publik saat live/uji webhook):<br /><code>%s</code>', 'archondigital-payments' ),
					esc_url( $webhook_url )
				),
			),
		);
	}

	/**
	 * Render password fields with strict masking: never emit stored secret values into HTML `value` attributes.
	 *
	 * @param string               $key  Field key.
	 * @param array<string, mixed> $data Field definition.
	 */
	public function generate_password_html( $key, $data ): string {
		$field_key = $this->get_field_key( $key );
		$defaults  = array(
			'title'             => '',
			'disabled'          => false,
			'class'             => '',
			'css'               => '',
			'placeholder'       => '',
			'type'              => 'password',
			'desc_tip'          => false,
			'description'       => '',
			'custom_attributes' => array(),
		);
		$data      = wp_parse_args( $data, $defaults );
		$stored    = trim( (string) $this->get_option( $key, '' ) );
		$is_stored = '' !== $stored;

		$placeholder = $is_stored
			? __( 'Tersimpan & disamarkan — kosongkan untuk mempertahankan, atau tempel kunci baru', 'archondigital-payments' )
			: (string) $data['placeholder'];

		$masked_status = $is_stored
			? sprintf(
				/* translators: 1: short SHA-256 fingerprint, 2: character length */
				__( 'Status tersimpan di DB: Terisi & disamarkan (fp=sha256:%1$s, len=%2$d).', 'archondigital-payments' ),
				substr( hash( 'sha256', $stored ), 0, 12 ),
				strlen( $stored )
			)
			: __( 'Status tersimpan di DB: Kosong.', 'archondigital-payments' );

		ob_start();
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr( $field_key ); ?>"><?php echo wp_kses_post( (string) $data['title'] ); ?> <?php echo $this->get_tooltip_html( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
			</th>
			<td class="forminp">
				<fieldset>
					<legend class="screen-reader-text"><span><?php echo wp_kses_post( (string) $data['title'] ); ?></span></legend>
					<input
						class="input-text regular-input <?php echo esc_attr( (string) $data['class'] ); ?>"
						type="password"
						name="<?php echo esc_attr( $field_key ); ?>"
						id="<?php echo esc_attr( $field_key ); ?>"
						style="<?php echo esc_attr( (string) $data['css'] ); ?>"
						value=""
						autocomplete="new-password"
						placeholder="<?php echo esc_attr( $placeholder ); ?>"
						<?php disabled( (bool) $data['disabled'], true ); ?>
						<?php echo $this->get_custom_attribute_html( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					/>
					<p class="description"><strong><?php echo esc_html( $masked_status ); ?></strong></p>
					<?php echo $this->get_description_html( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</fieldset>
			</td>
		</tr>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Display admin notices inside Gateway Settings when currency, Server Key, or Signature Secret Key needs attention.
	 */
	public function admin_options(): void {
		if ( 'IDR' !== get_woocommerce_currency() ) {
			echo '<div class="notice notice-warning inline"><p>';
			echo esc_html__( 'Peringatan: Mata uang toko WooCommerce saat ini bukan IDR. Midtrans Snap membutuhkan mata uang Rupiah (IDR), sehingga gateway Midtrans tidak akan tampil di Checkout sampai mata uang diubah ke IDR.', 'archondigital-payments' );
			echo '</p></div>';
		}

		if ( 'yes' === $this->enabled && ( '' === $this->get_client_key() || '' === $this->get_server_key() ) ) {
			echo '<div class="notice notice-warning inline"><p>';
			echo esc_html__( 'Peringatan: Gateway Midtrans sedang diaktifkan, namun Client Key atau Server Key belum diisi. Gateway tidak akan tampil pada halaman Checkout hingga kedua kunci Midtrans terkonfigurasi.', 'archondigital-payments' );
			echo '</p></div>';
		}

		$key_diag = $this->get_server_key_diagnostics();
		if ( ! empty( $key_diag['env_mismatch'] ) ) {
			echo '<div class="notice notice-error inline"><p>';
			echo esc_html__( 'Peringatan Konfigurasi Kunci: Prefix Server Key tidak sesuai dengan Environment Midtrans yang dipilih (Sandbox harus menggunakan kunci berawalan SB-Mid-server-, sedangkan Production menggunakan Mid-server-). Ketidaksesuaian ini menyebabkan API Snap dan Get Status API gagal.', 'archondigital-payments' );
			echo '</p></div>';
		}

		$sig_diag = $this->get_signature_key_diagnostics();
		if ( 'yes' === $this->enabled && empty( $sig_diag['config_complete'] ) ) {
			echo '<div class="notice notice-error inline"><p>';
			echo esc_html(
				sprintf(
					/* translators: %s: active environment name */
					__( 'Peringatan Webhook: Signature Secret Key untuk environment %s belum diisi. Sejak pembaruan Access Keys Midtrans (28 Okt 2026), webhook tidak menganggap Server Key sama dengan Signature Secret Key. Notifikasi webhook akan mengembalikan HTTP 503 sampai Signature Secret Key dari Midtrans Dashboard → Settings → Access Keys diisi.', 'archondigital-payments' ),
					strtoupper( $this->environment )
				)
			);
			echo '</p></div>';
		} elseif ( ! empty( $sig_diag['other_env_only'] ) ) {
			echo '<div class="notice notice-warning inline"><p>';
			echo esc_html__( 'Peringatan: Signature Secret Key hanya terisi pada environment yang tidak sedang aktif. Pastikan Signature Secret Key Sandbox dan Production tidak tertukar.', 'archondigital-payments' );
			echo '</p></div>';
		} elseif ( ! empty( $sig_diag['same_as_server_key'] ) ) {
			echo '<div class="notice notice-warning inline"><p>';
			echo esc_html__( 'Catatan Audit Kunci: Nilai Signature Secret Key saat ini identik dengan Server Key. Jika akun/kunci Anda dibuat atau dirotasi sejak 28 Okt 2026, pastikan Anda menyalin Signature Secret Key terpisah dari Midtrans Dashboard → Settings → Access Keys.', 'archondigital-payments' );
			echo '</p></div>';
		}

		parent::admin_options();
	}

	/**
	 * Sanitize and save gateway settings safely.
	 *
	 * @return bool
	 */
	public function process_admin_options(): bool {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		$saved = parent::process_admin_options();

		// Re-sync properties after save.
		$this->enabled              = (string) $this->get_option( 'enabled', 'no' );
		$this->environment          = 'production' === $this->get_option( 'environment', 'sandbox' ) ? 'production' : 'sandbox';
		$this->payment_flow         = 'snap_popup' === $this->get_option( 'payment_flow', 'snap_redirect' ) ? 'snap_popup' : 'snap_redirect';
		$this->debug_log            = 'yes' === $this->get_option( 'debug_log', 'no' ) ? 'yes' : 'no';
		$this->client_key           = $this->resolve_client_key();
		$this->server_key           = $this->resolve_server_key();
		$this->signature_secret_key = $this->resolve_signature_secret_key();

		return $saved;
	}

	/**
	 * Validate text / password / select settings cleanly.
	 *
	 * @param string $key   Field key.
	 * @param string $value Submitted value.
	 */
	public function validate_text_field( $key, $value ): string {
		return sanitize_text_field( trim( (string) $value ) );
	}

	/**
	 * Validate secret password input without stripping valid key characters.
	 * Preserves the previously saved secret when the masked admin input is left blank.
	 *
	 * @param string $key   Field key.
	 * @param string $value Submitted value.
	 */
	public function validate_password_field( $key, $value ): string {
		$cleaned = trim( wp_strip_all_tags( (string) $value ) );
		$cleaned = preg_replace( '/\s+/', '', $cleaned ) ?? '';

		if ( '' === $cleaned ) {
			$existing = trim( (string) $this->get_option( $key, '' ) );
			if ( '' !== $existing ) {
				return $existing;
			}
		}

		return $cleaned;
	}

	/**
	 * Check whether Midtrans gateway should appear on Checkout.
	 */
	public function is_available(): bool {
		if ( 'yes' !== $this->enabled ) {
			return false;
		}

		if ( '' === $this->get_server_key() || '' === $this->get_client_key() ) {
			return false;
		}

		if ( 'IDR' !== get_woocommerce_currency() ) {
			return false;
		}

		return parent::is_available();
	}

	/**
	 * Process WooCommerce Checkout payment via server-side Midtrans Snap API.
	 *
	 * @param int $order_id WooCommerce Order ID.
	 * @return array<string, string>
	 */
	public function process_payment( $order_id ): array {
		$order = wc_get_order( absint( $order_id ) );
		if ( ! $order instanceof \WC_Order ) {
			wc_add_notice( __( 'Pesanan WooCommerce tidak ditemukan.', 'archondigital-payments' ), 'error' );
			return array( 'result' => 'failure' );
		}

		if ( ! $order->needs_payment() ) {
			return array(
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			);
		}

		$gross_amount = (int) round( (float) $order->get_total() );
		if ( $gross_amount <= 0 ) {
			wc_add_notice( __( 'Nominal pesanan tidak valid untuk transaksi Midtrans.', 'archondigital-payments' ), 'error' );
			return array( 'result' => 'failure' );
		}

		$midtrans_order_id = $this->generate_midtrans_order_id( $order );
		$payload           = $this->build_snap_payload( $order, $midtrans_order_id, $gross_amount );

		$client = new MidtransClient(
			$this->environment,
			$this->get_server_key(),
			function ( string $level, string $message ): void {
				$this->log( $level, $message );
			}
		);

		$notification_url = function_exists( 'rest_url' )
			? (string) rest_url( 'archondigital-payments/v1/midtrans/notification' )
			: '';

		$response = $client->create_snap_transaction( $payload, $notification_url );
		if ( is_wp_error( $response ) ) {
			$this->log(
				'error',
				sprintf( 'Snap transaction failed for WC Order #%d: %s', $order->get_id(), $response->get_error_message() )
			);
			wc_add_notice(
				__( 'Tidak dapat terhubung ke layanan pembayaran Midtrans saat ini. Silakan periksa kembali atau hubungi administrator.', 'archondigital-payments' ),
				'error'
			);
			return array( 'result' => 'failure' );
		}

		$snap_token   = isset( $response['token'] ) ? sanitize_text_field( (string) $response['token'] ) : '';
		$redirect_url = isset( $response['redirect_url'] ) ? esc_url_raw( (string) $response['redirect_url'], array( 'https' ) ) : '';

		if ( '' === $snap_token || '' === $redirect_url ) {
			$this->log( 'error', sprintf( 'Snap response missing token/redirect_url for WC Order #%d', $order->get_id() ) );
			wc_add_notice( __( 'Respons pembayaran Midtrans tidak lengkap.', 'archondigital-payments' ), 'error' );
			return array( 'result' => 'failure' );
		}

		$history = $order->get_meta( self::META_ORDER_ID_HISTORY, true );
		if ( ! is_array( $history ) ) {
			$history = array();
		}
		if ( ! in_array( $midtrans_order_id, $history, true ) ) {
			$history[] = $midtrans_order_id;
		}

		$order->update_meta_data( self::META_ENV, $this->environment );
		$order->update_meta_data( self::META_ORDER_ID, $midtrans_order_id );
		$order->update_meta_data( self::META_ORDER_ID_HISTORY, $history );
		$order->update_meta_data( self::META_SNAP_TOKEN, $snap_token );
		$order->update_meta_data( self::META_REDIRECT_URL, $redirect_url );
		$order->update_meta_data( self::META_GROSS_AMOUNT, (string) $gross_amount );
		$order->update_meta_data( self::META_TRANSACTION_STATUS, 'initiated' );

		if ( $order->has_status( 'pending' ) ) {
			$order->add_order_note(
				sprintf(
					/* translators: 1: environment label, 2: Midtrans order ID */
					__( 'Sesi pembayaran Midtrans Snap (%1$s) dibuat. Referensi transaksi: %2$s. Menunggu konfirmasi webhook.', 'archondigital-payments' ),
					strtoupper( $this->environment ),
					$midtrans_order_id
				)
			);
		} else {
			$order->update_status(
				'pending',
				sprintf(
					/* translators: 1: environment label, 2: Midtrans order ID */
					__( 'Menunggu pembayaran Midtrans Snap (%1$s). Referensi transaksi: %2$s.', 'archondigital-payments' ),
					strtoupper( $this->environment ),
					$midtrans_order_id
				)
			);
		}

		$order->save();

		$this->log(
			'info',
			sprintf( 'Snap session created for WC Order #%d -> %s (%s)', $order->get_id(), $midtrans_order_id, $this->environment )
		);

		$target_redirect = 'snap_popup' === $this->payment_flow
			? $order->get_checkout_payment_url( true )
			: $redirect_url;

		return array(
			'result'   => 'success',
			'redirect' => $target_redirect,
		);
	}

	/**
	 * Verify order state, payment method, order_key, and customer ownership before exposing Snap receipt data.
	 *
	 * @param \WC_Order|null $order              WooCommerce Order instance if resolved.
	 * @param string         $provided_key       Order key provided in request (`key` query parameter).
	 * @param int            $current_user_id    Current authenticated WordPress user ID.
	 * @param bool|null      $has_pay_capability Optional pre-evaluated pay capability override for isolated testing.
	 */
	public function can_access_receipt_order(
		?\WC_Order $order,
		string $provided_key,
		int $current_user_id,
		?bool $has_pay_capability = null
	): bool {
		if ( ! $order instanceof \WC_Order ) {
			return false;
		}

		if ( $this->id !== $order->get_payment_method() ) {
			return false;
		}

		if ( ! $order->needs_payment() ) {
			return false;
		}

		$expected_key = method_exists( $order, 'get_order_key' ) ? (string) $order->get_order_key() : '';
		if ( '' === $expected_key || '' === $provided_key || ! hash_equals( $expected_key, $provided_key ) ) {
			return false;
		}

		$customer_id = method_exists( $order, 'get_customer_id' ) ? (int) $order->get_customer_id() : 0;
		if ( $customer_id > 0 ) {
			if ( $current_user_id === $customer_id ) {
				return true;
			}

			if ( null !== $has_pay_capability ) {
				return true === $has_pay_capability;
			}

			if (
				function_exists( 'get_current_user_id' )
				&& (int) get_current_user_id() === $current_user_id
				&& function_exists( 'current_user_can' )
			) {
				return current_user_can( 'pay_for_order', $order->get_id() ) || current_user_can( 'manage_woocommerce' );
			}

			return false;
		}

		return true;
	}

	/**
	 * Enqueue Midtrans Snap JS only on the order-pay receipt page when using Snap Popup flow.
	 */
	public function enqueue_receipt_assets(): void {
		if ( ! function_exists( 'is_checkout_pay_page' ) || ! is_checkout_pay_page() ) {
			return;
		}

		if ( 'yes' !== $this->enabled || 'snap_popup' !== $this->payment_flow ) {
			return;
		}

		$order_id     = absint( get_query_var( 'order-pay' ) );
		$order        = $order_id > 0 ? wc_get_order( $order_id ) : null;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Validated cryptographically against WC order_key in can_access_receipt_order().
		$provided_key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['key'] ) ) : '';
		$current_uid  = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;

		if ( ! $this->can_access_receipt_order( $order instanceof \WC_Order ? $order : null, $provided_key, $current_uid ) ) {
			return;
		}

		$snap_token = (string) $order->get_meta( self::META_SNAP_TOKEN, true );
		$client_key = $this->get_client_key();
		if ( '' === $snap_token || '' === $client_key ) {
			return;
		}

		wp_enqueue_script(
			'archondigital-midtrans-snap-js',
			MidtransClient::get_snap_js_url( $this->environment ),
			array(),
			null,
			true
		);

		wp_enqueue_script(
			'archondigital-midtrans-snap-pay',
			ARCHONDIGITAL_PAYMENTS_URL . 'assets/js/midtrans-snap-pay.js',
			array( 'archondigital-midtrans-snap-js' ),
			ARCHONDIGITAL_PAYMENTS_VERSION,
			true
		);

		wp_localize_script(
			'archondigital-midtrans-snap-pay',
			'archondigitalMidtransPay',
			array(
				'snapToken'   => $snap_token,
				'returnUrl'   => $this->get_return_url( $order ),
				'redirectUrl' => esc_url_raw( (string) $order->get_meta( self::META_REDIRECT_URL, true ) ),
			)
		);
	}

	/**
	 * Add `data-client-key` attribute required by Midtrans Snap JS script tag.
	 *
	 * @param string $tag    HTML script tag.
	 * @param string $handle Script handle.
	 * @return string
	 */
	public function add_snap_script_client_key_attr( string $tag, string $handle ): string {
		if ( 'archondigital-midtrans-snap-js' !== $handle ) {
			return $tag;
		}

		$client_key = $this->get_client_key();
		if ( '' === $client_key ) {
			return $tag;
		}

		return str_replace( ' src=', ' data-client-key="' . esc_attr( $client_key ) . '" src=', $tag );
	}

	/**
	 * Render Snap Popup launcher & fallback redirect card on the WooCommerce order-pay page.
	 *
	 * Never marks the order paid on browser callbacks; redirects to order-received while waiting for webhook.
	 *
	 * @param int $order_id WooCommerce Order ID.
	 */
	public function render_snap_receipt_page( int $order_id ): void {
		$order        = wc_get_order( absint( $order_id ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Validated cryptographically against WC order_key in can_access_receipt_order().
		$provided_key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['key'] ) ) : '';
		$current_uid  = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;

		if ( ! $this->can_access_receipt_order( $order instanceof \WC_Order ? $order : null, $provided_key, $current_uid ) ) {
			return;
		}

		$redirect_url = esc_url_raw( (string) $order->get_meta( self::META_REDIRECT_URL, true ) );
		?>
		<div class="ad-wc-stage-notice" role="region" aria-label="<?php echo esc_attr__( 'Pembayaran Midtrans Snap', 'archondigital-payments' ); ?>">
			<p class="ad-wc-stage-notice__title"><?php echo esc_html__( 'Selesaikan Pembayaran via Midtrans Snap', 'archondigital-payments' ); ?></p>
			<p class="ad-wc-stage-notice__body">
				<?php echo esc_html__( 'Jendela pembayaran Midtrans akan terbuka otomatis. Status pesanan dan akses unduhan produk digital akan aktif setelah notifikasi pembayaran terverifikasi dari Midtrans.', 'archondigital-payments' ); ?>
			</p>
			<p style="margin-top: 14px; display: flex; flex-wrap: wrap; gap: 10px;">
				<button type="button" id="ad-midtrans-pay-button" class="button alt">
					<?php echo esc_html__( 'Buka Pembayaran Midtrans', 'archondigital-payments' ); ?>
				</button>
				<?php if ( '' !== $redirect_url ) : ?>
					<a class="button" href="<?php echo esc_url( $redirect_url ); ?>">
						<?php echo esc_html__( 'Buka Halaman Pembayaran Midtrans', 'archondigital-payments' ); ?>
					</a>
				<?php endif; ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Process WooCommerce-initiated refund through Midtrans Core v2 API.
	 *
	 * @param int        $order_id Order ID.
	 * @param float|null $amount   Refund amount.
	 * @param string     $reason   Refund reason.
	 * @return bool|\WP_Error
	 */
	public function process_refund( $order_id, $amount = null, $reason = '' ) {
		$order = wc_get_order( absint( $order_id ) );
		if ( ! $order instanceof \WC_Order ) {
			return new \WP_Error( 'midtrans_refund_invalid_order', __( 'Order tidak ditemukan.', 'archondigital-payments' ) );
		}

		$midtrans_order_id = (string) $order->get_meta( self::META_ORDER_ID, true );
		if ( '' === $midtrans_order_id ) {
			return new \WP_Error( 'midtrans_refund_missing_ref', __( 'Referensi transaksi Midtrans tidak tersedia pada order ini.', 'archondigital-payments' ) );
		}

		$refund_amount = null !== $amount ? (int) round( (float) $amount ) : (int) round( (float) $order->get_total() );
		if ( $refund_amount <= 0 ) {
			return new \WP_Error( 'midtrans_refund_invalid_amount', __( 'Nominal refund harus lebih besar dari 0.', 'archondigital-payments' ) );
		}

		$refund_key = 'wc-refund-' . $order->get_id() . '-' . time();
		$client     = new MidtransClient(
			$this->environment,
			$this->get_server_key(),
			function ( string $level, string $message ): void {
				$this->log( $level, $message );
			}
		);

		$result = $client->refund_transaction(
			$midtrans_order_id,
			array(
				'refund_key' => $refund_key,
				'amount'     => $refund_amount,
				'reason'     => '' !== trim( (string) $reason ) ? sanitize_text_field( (string) $reason ) : 'WooCommerce order refund',
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$order->add_order_note(
			sprintf(
				/* translators: 1: refund amount, 2: refund key */
				__( 'Refund Midtrans sebesar Rp %1$s diproses (Referensi: %2$s).', 'archondigital-payments' ),
				number_format_i18n( $refund_amount ),
				$refund_key
			)
		);
		$order->save();

		return true;
	}

	/**
	 * Build Midtrans Snap request payload exclusively from authoritative WooCommerce Order data.
	 *
	 * @param \WC_Order $order             WooCommerce Order.
	 * @param string    $midtrans_order_id Unique Midtrans order reference.
	 * @param int       $gross_amount      Integer IDR gross amount.
	 * @return array<string, mixed>
	 */
	private function build_snap_payload( \WC_Order $order, string $midtrans_order_id, int $gross_amount ): array {
		$items     = array();
		$items_sum = 0;

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}
			$qty = max( 1, (int) $item->get_quantity() );
			// Line total after discounts + taxes divided evenly or treated as single line qty to avoid Midtrans rounding mismatch.
			$line_total = (int) round( (float) $item->get_total() + (float) $item->get_total_tax() );
			if ( $line_total < 0 ) {
				$line_total = 0;
			}

			if ( 0 === $line_total % $qty ) {
				$unit_price = (int) ( $line_total / $qty );
				$item_qty   = $qty;
			} else {
				$unit_price = $line_total;
				$item_qty   = 1;
			}

			$items[]    = array(
				'id'       => 'PROD-' . (string) $item->get_product_id(),
				'price'    => $unit_price,
				'quantity' => $item_qty,
				'name'     => mb_substr( wp_strip_all_tags( $item->get_name() ), 0, 50 ),
			);
			$items_sum += $unit_price * $item_qty;
		}

		foreach ( $order->get_fees() as $fee ) {
			$fee_total = (int) round( (float) $fee->get_total() + (float) $fee->get_total_tax() );
			if ( 0 === $fee_total ) {
				continue;
			}
			$items[]    = array(
				'id'       => 'FEE-' . sanitize_key( $fee->get_name() ),
				'price'    => $fee_total,
				'quantity' => 1,
				'name'     => mb_substr( wp_strip_all_tags( $fee->get_name() ), 0, 50 ),
			);
			$items_sum += $fee_total;
		}

		$shipping_total = (int) round( (float) $order->get_shipping_total() + (float) $order->get_shipping_tax() );
		if ( $shipping_total > 0 ) {
			$items[]    = array(
				'id'       => 'SHIPPING',
				'price'    => $shipping_total,
				'quantity' => 1,
				'name'     => __( 'Biaya Pengiriman', 'archondigital-payments' ),
			);
			$items_sum += $shipping_total;
		}

		$diff = $gross_amount - $items_sum;
		if ( 0 !== $diff ) {
			$items[] = array(
				'id'       => 'ADJUSTMENT',
				'price'    => $diff,
				'quantity' => 1,
				'name'     => $diff < 0 ? __( 'Diskon / Penyesuaian', 'archondigital-payments' ) : __( 'Penyesuaian Pembulatan', 'archondigital-payments' ),
			);
		}

		$payload = array(
			'transaction_details' => array(
				'order_id'     => $midtrans_order_id,
				'gross_amount' => $gross_amount,
			),
			'customer_details'    => array(
				'first_name' => sanitize_text_field( $order->get_billing_first_name() ),
				'last_name'  => sanitize_text_field( $order->get_billing_last_name() ),
				'email'      => sanitize_email( $order->get_billing_email() ),
				'phone'      => sanitize_text_field( $order->get_billing_phone() ),
			),
			'callbacks'           => array(
				'finish'   => $this->get_return_url( $order ),
				'unfinish' => $order->get_checkout_payment_url(),
				'error'    => $order->get_checkout_payment_url(),
			),
		);

		if ( ! empty( $items ) ) {
			$payload['item_details'] = $items;
		}

		return $payload;
	}

	/**
	 * Generate a deterministic-prefix, retry-safe Midtrans order_id mapped to the WooCommerce Order ID.
	 */
	private function generate_midtrans_order_id( \WC_Order $order ): string {
		$suffix = strtolower( wp_generate_password( 6, false, false ) );
		return sprintf( 'AD-%d-%s', $order->get_id(), $suffix );
	}

	/**
	 * Resolve Server Key (prefers runtime constant or env var, then WooCommerce settings).
	 * Used exclusively for Midtrans Snap API & Get Status API Basic Auth.
	 */
	public function get_server_key(): string {
		return $this->resolve_server_key();
	}

	/**
	 * Resolve Signature Secret Key for the active (or specified) environment.
	 * Never falls back silently to Server Key.
	 *
	 * @param string|null $environment Optional `sandbox` or `production` override.
	 */
	public function get_signature_secret_key( ?string $environment = null ): string {
		return $this->resolve_signature_secret_key( $environment );
	}

	/**
	 * Resolve Client Key (prefers runtime constant or env var, then WooCommerce settings).
	 */
	public function get_client_key(): string {
		return $this->resolve_client_key();
	}

	/**
	 * Check whether runtime constant / env defines Server Key.
	 */
	public static function has_runtime_server_key(): bool {
		if ( defined( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY' ) && '' !== trim( (string) constant( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY' ) ) ) {
			return true;
		}
		$env = getenv( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY' );
		return is_string( $env ) && '' !== trim( $env );
	}

	/**
	 * Check whether runtime constant / env defines Signature Secret Key for the given environment.
	 */
	public static function has_runtime_signature_secret_key( string $environment = 'sandbox' ): bool {
		$env_const = 'production' === $environment
			? 'ARCHONDIGITAL_MIDTRANS_PRODUCTION_SIGNATURE_SECRET_KEY'
			: 'ARCHONDIGITAL_MIDTRANS_SANDBOX_SIGNATURE_SECRET_KEY';

		foreach ( array( $env_const, 'ARCHONDIGITAL_MIDTRANS_SIGNATURE_SECRET_KEY' ) as $name ) {
			if ( defined( $name ) && '' !== trim( (string) constant( $name ) ) ) {
				return true;
			}
			$env = getenv( $name );
			if ( is_string( $env ) && '' !== trim( $env ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check whether runtime constant / env defines Client Key.
	 */
	public static function has_runtime_client_key(): bool {
		if ( defined( 'ARCHONDIGITAL_MIDTRANS_CLIENT_KEY' ) && '' !== trim( (string) constant( 'ARCHONDIGITAL_MIDTRANS_CLIENT_KEY' ) ) ) {
			return true;
		}
		$env = getenv( 'ARCHONDIGITAL_MIDTRANS_CLIENT_KEY' );
		return is_string( $env ) && '' !== trim( $env );
	}

	/**
	 * Resolve Server Key securely.
	 */
	private function resolve_server_key(): string {
		if ( defined( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY' ) ) {
			$const_val = trim( (string) constant( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY' ) );
			if ( '' !== $const_val ) {
				return $const_val;
			}
		}

		$env_val = getenv( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY' );
		if ( is_string( $env_val ) && '' !== trim( $env_val ) ) {
			return trim( $env_val );
		}

		return trim( (string) $this->get_option( 'server_key', '' ) );
	}

	/**
	 * Resolve Signature Secret Key for the active (or specified) environment.
	 * Never falls back silently to Server Key.
	 *
	 * @param string|null $environment Optional `sandbox` or `production` override.
	 */
	private function resolve_signature_secret_key( ?string $environment = null ): string {
		$target_env = null !== $environment
			? ( 'production' === $environment ? 'production' : 'sandbox' )
			: $this->environment;

		$env_const  = 'production' === $target_env
			? 'ARCHONDIGITAL_MIDTRANS_PRODUCTION_SIGNATURE_SECRET_KEY'
			: 'ARCHONDIGITAL_MIDTRANS_SANDBOX_SIGNATURE_SECRET_KEY';
		$option_key = 'production' === $target_env
			? 'production_signature_secret_key'
			: 'sandbox_signature_secret_key';

		if ( defined( $env_const ) ) {
			$const_val = trim( (string) constant( $env_const ) );
			if ( '' !== $const_val ) {
				return $const_val;
			}
		}

		$env_val = getenv( $env_const );
		if ( is_string( $env_val ) && '' !== trim( $env_val ) ) {
			return trim( $env_val );
		}

		$option_val = trim( (string) $this->get_option( $option_key, '' ) );
		if ( '' !== $option_val ) {
			return $option_val;
		}

		if ( defined( 'ARCHONDIGITAL_MIDTRANS_SIGNATURE_SECRET_KEY' ) ) {
			$shared_const = trim( (string) constant( 'ARCHONDIGITAL_MIDTRANS_SIGNATURE_SECRET_KEY' ) );
			if ( '' !== $shared_const ) {
				return $shared_const;
			}
		}

		$shared_env = getenv( 'ARCHONDIGITAL_MIDTRANS_SIGNATURE_SECRET_KEY' );
		if ( is_string( $shared_env ) && '' !== trim( $shared_env ) ) {
			return trim( $shared_env );
		}

		$legacy_option = trim( (string) $this->get_option( 'signature_secret_key', '' ) );
		if ( '' !== $legacy_option ) {
			return $legacy_option;
		}

		return '';
	}

	/**
	 * Resolve Client Key securely.
	 */
	private function resolve_client_key(): string {
		if ( defined( 'ARCHONDIGITAL_MIDTRANS_CLIENT_KEY' ) ) {
			$const_val = trim( (string) constant( 'ARCHONDIGITAL_MIDTRANS_CLIENT_KEY' ) );
			if ( '' !== $const_val ) {
				return $const_val;
			}
		}

		$env_val = getenv( 'ARCHONDIGITAL_MIDTRANS_CLIENT_KEY' );
		if ( is_string( $env_val ) && '' !== trim( $env_val ) ) {
			return trim( $env_val );
		}

		return trim( (string) $this->get_option( 'client_key', '' ) );
	}

	/**
	 * Determine active Server Key configuration source without exposing the secret value.
	 */
	public function get_server_key_source(): string {
		if ( defined( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY' ) && '' !== trim( (string) constant( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY' ) ) ) {
			return 'constant';
		}

		$env_val = getenv( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY' );
		if ( is_string( $env_val ) && '' !== trim( $env_val ) ) {
			return 'env';
		}

		if ( '' !== trim( (string) $this->get_option( 'server_key', '' ) ) ) {
			return 'wc_option';
		}

		return 'none';
	}

	/**
	 * Determine active Signature Secret Key source for the active (or specified) environment without exposing secrets.
	 *
	 * @param string|null $environment Optional `sandbox` or `production` override.
	 */
	public function get_signature_key_source( ?string $environment = null ): string {
		$target_env = null !== $environment
			? ( 'production' === $environment ? 'production' : 'sandbox' )
			: $this->environment;

		$env_const  = 'production' === $target_env
			? 'ARCHONDIGITAL_MIDTRANS_PRODUCTION_SIGNATURE_SECRET_KEY'
			: 'ARCHONDIGITAL_MIDTRANS_SANDBOX_SIGNATURE_SECRET_KEY';
		$option_key = 'production' === $target_env
			? 'production_signature_secret_key'
			: 'sandbox_signature_secret_key';

		if ( defined( $env_const ) && '' !== trim( (string) constant( $env_const ) ) ) {
			return 'constant';
		}

		$env_val = getenv( $env_const );
		if ( is_string( $env_val ) && '' !== trim( $env_val ) ) {
			return 'env';
		}

		if ( '' !== trim( (string) $this->get_option( $option_key, '' ) ) ) {
			return 'wc_option';
		}

		if ( defined( 'ARCHONDIGITAL_MIDTRANS_SIGNATURE_SECRET_KEY' ) && '' !== trim( (string) constant( 'ARCHONDIGITAL_MIDTRANS_SIGNATURE_SECRET_KEY' ) ) ) {
			return 'constant';
		}

		$shared_env = getenv( 'ARCHONDIGITAL_MIDTRANS_SIGNATURE_SECRET_KEY' );
		if ( is_string( $shared_env ) && '' !== trim( $shared_env ) ) {
			return 'env';
		}

		if ( '' !== trim( (string) $this->get_option( 'signature_secret_key', '' ) ) ) {
			return 'wc_option';
		}

		return 'none';
	}

	/**
	 * Return safe, non-secret Server Key configuration diagnostics (short SHA-256 fingerprint only).
	 *
	 * @return array{source: string, environment: string, config_complete: bool, key_prefix_env: string, key_fingerprint: string, env_mismatch: bool}
	 */
	public function get_server_key_diagnostics(): array {
		$server_key = $this->get_server_key();
		$client_key = $this->get_client_key();
		$source     = $this->get_server_key_source();

		$prefix_env = 'empty';
		if ( '' !== $server_key ) {
			if ( 0 === strpos( $server_key, 'SB-Mid-server-' ) ) {
				$prefix_env = 'sandbox_prefix';
			} elseif ( 0 === strpos( $server_key, 'Mid-server-' ) ) {
				$prefix_env = 'production_prefix';
			} else {
				$prefix_env = 'other_prefix';
			}
		}

		$env_mismatch = ( 'sandbox' === $this->environment && 'production_prefix' === $prefix_env )
			|| ( 'production' === $this->environment && 'sandbox_prefix' === $prefix_env );

		return array(
			'source'          => $source,
			'environment'     => $this->environment,
			'config_complete' => '' !== $server_key && '' !== $client_key,
			'key_prefix_env'  => $prefix_env,
			'key_fingerprint' => '' !== $server_key ? 'sha256:' . substr( hash( 'sha256', $server_key ), 0, 12 ) : '-',
			'env_mismatch'    => $env_mismatch,
		);
	}

	/**
	 * Return safe, non-secret Signature Secret Key configuration diagnostics (short SHA-256 fingerprint only).
	 *
	 * @return array{source: string, environment: string, config_complete: bool, key_fingerprint: string, key_len: int, same_as_server_key: bool, sandbox_configured: bool, production_configured: bool, other_env_only: bool}
	 */
	public function get_signature_key_diagnostics(): array {
		$sig_key     = $this->get_signature_secret_key();
		$server_key  = $this->get_server_key();
		$source      = $this->get_signature_key_source();
		$sandbox_set = '' !== $this->resolve_signature_secret_key( 'sandbox' );
		$prod_set    = '' !== $this->resolve_signature_secret_key( 'production' );
		$other_only  = '' === $sig_key && ( 'sandbox' === $this->environment ? $prod_set : $sandbox_set );

		return array(
			'source'                => $source,
			'environment'           => $this->environment,
			'config_complete'       => '' !== $sig_key,
			'key_fingerprint'       => '' !== $sig_key ? 'sha256:' . substr( hash( 'sha256', $sig_key ), 0, 12 ) : '-',
			'key_len'               => strlen( $sig_key ),
			'same_as_server_key'    => '' !== $sig_key && '' !== $server_key && hash_equals( $server_key, $sig_key ),
			'sandbox_configured'    => $sandbox_set,
			'production_configured' => $prod_set,
			'other_env_only'        => $other_only,
		);
	}

	/**
	 * Write diagnostic log to WooCommerce logger (`source => archondigital-midtrans`).
	 * Critical/error/warning/notice entries are always logged safely; info/debug require debug_log=yes.
	 */
	public function log( string $level, string $message ): void {
		$always_log = in_array( $level, array( 'emergency', 'alert', 'critical', 'error', 'warning', 'notice' ), true );
		if ( ! $always_log && 'yes' !== $this->debug_log ) {
			return;
		}

		$secrets_to_redact = array(
			'[REDACTED_SERVER_KEY]'           => $this->get_server_key(),
			'[REDACTED_CLIENT_KEY]'           => $this->get_client_key(),
			'[REDACTED_SIGNATURE_SECRET_KEY]' => $this->get_signature_secret_key(),
			'[REDACTED_SANDBOX_SIG_KEY]'      => $this->resolve_signature_secret_key( 'sandbox' ),
			'[REDACTED_PROD_SIG_KEY]'         => $this->resolve_signature_secret_key( 'production' ),
		);

		foreach ( $secrets_to_redact as $placeholder => $secret ) {
			if ( '' !== $secret ) {
				$message = str_replace( $secret, $placeholder, $message );
			}
		}

		if ( function_exists( 'wc_get_logger' ) ) {
			try {
				$logger = wc_get_logger();
				if ( is_object( $logger ) ) {
					$context = array( 'source' => 'archondigital-midtrans' );
					if ( method_exists( $logger, $level ) ) {
						$logger->{$level}( $message, $context );
						return;
					}
					if ( method_exists( $logger, 'log' ) ) {
						$logger->log( $level, $message, $context );
						return;
					}
				}
			} catch ( \Throwable $e ) {
				// Fall through to PHP error_log when WooCommerce logger fails.
				error_log( '[archondigital-midtrans] [logger_error] ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
		}

		error_log( sprintf( '[archondigital-midtrans] [%s] %s', $level, $message ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}
}
