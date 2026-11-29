<?php
/**
 * WooCommerce integration module for ArchonDigital Core.
 *
 * Handles WooCommerce feature compatibility (HPOS & Cart/Checkout Blocks),
 * preserves the Client Portal role alongside WooCommerce customer role,
 * provides administrator metadata fields for digital products, and renders
 * clear Stage 5 boundaries on Checkout and My Account.
 *
 * @package ArchonDigital\Core\WooCommerce
 */

declare( strict_types=1 );

namespace ArchonDigital\Core\WooCommerce;

defined( 'ABSPATH' ) || exit;

/**
 * Class WooCommerceModule
 */
final class WooCommerceModule {

	/**
	 * Product meta keys for optional administrator digital product specs.
	 */
	public const META_VERSION       = '_ad_product_version';
	public const META_COMPATIBILITY = '_ad_product_compatibility';
	public const META_FILE_FORMAT   = '_ad_product_file_format';
	public const META_LICENSE_NOTE  = '_ad_product_license_note';
	public const META_DEMO_URL      = '_ad_product_demo_url';

	/**
	 * Client Portal role slug (kept compatible without hard-coupling).
	 */
	private const PORTAL_CLIENT_ROLE = 'archondigital_client';

	/**
	 * Register WooCommerce integration hooks.
	 */
	public function register(): void {
		add_action( 'before_woocommerce_init', array( $this, 'declare_compatibility' ) );
		add_action( 'set_user_role', array( $this, 'preserve_portal_role_on_customer_update' ), 10, 3 );

		if ( ! self::is_woocommerce_active() ) {
			return;
		}

		// Administrator Digital Product Metadata fields inside WooCommerce Product Data.
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'render_admin_digital_fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_admin_digital_fields' ) );

		// Guard against publishing untitled products (/product/no-title/) and exclude them from public storefront listings.
		add_filter( 'wp_insert_post_data', array( $this, 'prevent_publishing_untitled_product' ), 10, 2 );
		add_action( 'admin_notices', array( $this, 'render_untitled_product_admin_notice' ) );
		add_filter( 'posts_where', array( $this, 'exclude_untitled_products_from_frontend' ), 10, 2 );

		// Honest Stage 5 payment boundary & gateway readiness notices on Checkout (Classic + Blocks) and WP Admin.
		add_action( 'woocommerce_review_order_before_payment', array( $this, 'render_checkout_stage5_notice' ) );
		add_filter( 'render_block_woocommerce/checkout', array( $this, 'prepend_checkout_block_stage5_notice' ), 10, 2 );
		add_action( 'admin_notices', array( $this, 'render_payment_gateway_admin_notice' ) );

		// Cross-navigation from WooCommerce My Account to Client Portal.
		add_action( 'woocommerce_account_dashboard', array( $this, 'render_account_portal_bridge' ) );
	}

	/**
	 * Prevent publishing a WooCommerce product without a title (which creates /product/no-title/).
	 * Never modifies existing database records automatically; only guards publish saves.
	 *
	 * @param array<string, mixed> $data    Slashed, sanitized post data.
	 * @param array<string, mixed> $postarr Raw post data.
	 * @return array<string, mixed>
	 */
	public function prevent_publishing_untitled_product( array $data, array $postarr ): array {
		if ( ! isset( $data['post_type'], $data['post_status'] ) || 'product' !== $data['post_type'] || 'publish' !== $data['post_status'] ) {
			return $data;
		}

		$title = isset( $data['post_title'] ) ? trim( wp_strip_all_tags( (string) $data['post_title'] ) ) : '';
		if ( '' === $title ) {
			$data['post_status'] = 'draft';
			if ( isset( $data['post_name'] ) && 'no-title' === $data['post_name'] ) {
				$data['post_name'] = '';
			}
			$user_id = get_current_user_id();
			if ( $user_id > 0 ) {
				set_transient( 'ad_wc_untitled_notice_' . $user_id, '1', 60 );
			}
		}

		return $data;
	}

	/**
	 * Show an admin notice when an untitled product publish attempt was reverted to draft.
	 */
	public function render_untitled_product_admin_notice(): void {
		$user_id = get_current_user_id();
		if ( $user_id <= 0 || ! current_user_can( 'edit_products' ) ) {
			return;
		}

		$key = 'ad_wc_untitled_notice_' . $user_id;
		if ( '1' !== get_transient( $key ) ) {
			return;
		}

		delete_transient( $key );
		?>
		<div class="notice notice-warning is-dismissible">
			<p><?php echo esc_html__( 'Produk WooCommerce tidak dapat dipublikasikan tanpa judul karena menghasilkan URL /product/no-title/. Status produk disimpan sebagai Draft sampai judul diisi.', 'archondigital-core' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Exclude untitled / no-title products from public storefront catalog, archive, and search listings
	 * while keeping them visible in WP Admin for manual review.
	 *
	 * @param string    $where Current SQL WHERE clause.
	 * @param \WP_Query $query Current query instance.
	 */
	public function exclude_untitled_products_from_frontend( string $where, \WP_Query $query ): string {
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST && current_user_can( 'edit_products' ) ) ) {
			return $where;
		}

		$post_type        = $query->get( 'post_type' );
		$is_product_query = 'product' === $post_type
			|| ( is_array( $post_type ) && in_array( 'product', $post_type, true ) )
			|| $query->is_tax( array( 'product_cat', 'product_tag' ) )
			|| $query->is_post_type_archive( 'product' );

		if ( ! $is_product_query || $query->is_singular( 'product' ) ) {
			return $where;
		}

		global $wpdb;
		$where .= " AND TRIM({$wpdb->posts}.post_title) <> '' AND {$wpdb->posts}.post_name <> 'no-title'";

		return $where;
	}

	/**
	 * Check whether WooCommerce is installed and loaded.
	 */
	public static function is_woocommerce_active(): bool {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Declare compatibility with WooCommerce HPOS and Cart/Checkout Blocks.
	 */
	public function declare_compatibility(): void {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) && defined( 'ARCHONDIGITAL_CORE_FILE' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				ARCHONDIGITAL_CORE_FILE,
				true
			);
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'cart_checkout_blocks',
				ARCHONDIGITAL_CORE_FILE,
				true
			);
		}
	}

	/**
	 * Preserve `archondigital_client` role if WordPress/WooCommerce updates a user's primary role to `customer`.
	 *
	 * @param int      $user_id   User ID.
	 * @param string   $role      New role assigned.
	 * @param string[] $old_roles Previous roles before update.
	 */
	public function preserve_portal_role_on_customer_update( int $user_id, string $role, array $old_roles ): void {
		static $restoring = array();

		if ( 'customer' !== $role || isset( $restoring[ $user_id ] ) ) {
			return;
		}

		if ( ! in_array( self::PORTAL_CLIENT_ROLE, $old_roles, true ) ) {
			return;
		}

		$user = get_userdata( $user_id );
		if ( ! $user instanceof \WP_User || ! $user->exists() ) {
			return;
		}

		if ( ! in_array( self::PORTAL_CLIENT_ROLE, (array) $user->roles, true ) && null !== get_role( self::PORTAL_CLIENT_ROLE ) ) {
			$restoring[ $user_id ] = true;
			$user->add_role( self::PORTAL_CLIENT_ROLE );
			unset( $restoring[ $user_id ] );
		}
	}

	/**
	 * Render optional digital product specification fields in WooCommerce Product Data -> General.
	 */
	public function render_admin_digital_fields(): void {
		if ( ! current_user_can( 'edit_products' ) ) {
			return;
		}

		echo '<div class="options_group show_if_simple show_if_variable">';
		echo '<p class="form-field"><strong>' . esc_html__( 'Informasi Produk Digital & Kompatibilitas (ArchonDigital)', 'archondigital-core' ) . '</strong></p>';

		woocommerce_wp_text_input(
			array(
				'id'          => self::META_VERSION,
				'label'       => __( 'Versi Produk', 'archondigital-core' ),
				'placeholder' => __( 'Contoh: v1.0.0', 'archondigital-core' ),
				'desc_tip'    => true,
				'description' => __( 'Opsional. Ditampilkan di halaman detail produk jika diisi.', 'archondigital-core' ),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => self::META_COMPATIBILITY,
				'label'       => __( 'Kompatibilitas Sistem', 'archondigital-core' ),
				'placeholder' => __( 'Contoh: WordPress 6.5+ · PHP 8.1+ · Gutenberg Native', 'archondigital-core' ),
				'desc_tip'    => true,
				'description' => __( 'Opsional. Menjelaskan syarat versi CMS, PHP, atau server.', 'archondigital-core' ),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => self::META_FILE_FORMAT,
				'label'       => __( 'Format & Isi Paket', 'archondigital-core' ),
				'placeholder' => __( 'Contoh: ZIP (Paket Source + Dokumentasi PDF)', 'archondigital-core' ),
				'desc_tip'    => true,
				'description' => __( 'Opsional. Ringkasan format file digital yang diterima pembeli.', 'archondigital-core' ),
			)
		);

		woocommerce_wp_textarea_input(
			array(
				'id'          => self::META_LICENSE_NOTE,
				'label'       => __( 'Catatan Lisensi', 'archondigital-core' ),
				'placeholder' => __( 'Contoh: Berlaku sesuai variasi lisensi yang dipilih saat pembelian.', 'archondigital-core' ),
				'desc_tip'    => true,
				'description' => __( 'Opsional. Penjelasan singkat ketentuan lisensi penggunaan.', 'archondigital-core' ),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => self::META_DEMO_URL,
				'label'       => __( 'URL Pratinjau / Dokumentasi', 'archondigital-core' ),
				'placeholder' => 'https://',
				'data_type'   => 'url',
				'desc_tip'    => true,
				'description' => __( 'Opsional. Gunakan URL http/https yang valid jika tersedia pratinjau resmi.', 'archondigital-core' ),
			)
		);

		echo '</div>';
	}

	/**
	 * Save sanitized digital product specification fields via WooCommerce product object hook.
	 *
	 * @param \WC_Product $product WooCommerce product instance being saved.
	 */
	public function save_admin_digital_fields( \WC_Product $product ): void {
		if ( ! current_user_can( 'edit_products' ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce already verified by WC_Meta_Box_Product_Data::save().
		$version       = isset( $_POST[ self::META_VERSION ] ) ? sanitize_text_field( wp_unslash( (string) $_POST[ self::META_VERSION ] ) ) : '';
		$compatibility = isset( $_POST[ self::META_COMPATIBILITY ] ) ? sanitize_text_field( wp_unslash( (string) $_POST[ self::META_COMPATIBILITY ] ) ) : '';
		$file_format   = isset( $_POST[ self::META_FILE_FORMAT ] ) ? sanitize_text_field( wp_unslash( (string) $_POST[ self::META_FILE_FORMAT ] ) ) : '';
		$license_note  = isset( $_POST[ self::META_LICENSE_NOTE ] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST[ self::META_LICENSE_NOTE ] ) ) : '';
		$demo_raw      = isset( $_POST[ self::META_DEMO_URL ] ) ? trim( (string) wp_unslash( $_POST[ self::META_DEMO_URL ] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$demo_url = '';
		if ( '' !== $demo_raw ) {
			$validated = esc_url_raw( $demo_raw, array( 'http', 'https' ) );
			if ( '' !== $validated && ( 0 === strpos( $validated, 'http://' ) || 0 === strpos( $validated, 'https://' ) ) ) {
				$demo_url = $validated;
			}
		}

		self::sync_meta_value( $product, self::META_VERSION, $version );
		self::sync_meta_value( $product, self::META_COMPATIBILITY, $compatibility );
		self::sync_meta_value( $product, self::META_FILE_FORMAT, $file_format );
		self::sync_meta_value( $product, self::META_LICENSE_NOTE, $license_note );
		self::sync_meta_value( $product, self::META_DEMO_URL, $demo_url );
	}

	/**
	 * Update or delete a product meta key cleanly.
	 *
	 * @param \WC_Product $product Product object.
	 * @param string      $key     Meta key.
	 * @param string      $value   Sanitized value.
	 */
	private static function sync_meta_value( \WC_Product $product, string $key, string $value ): void {
		if ( '' === $value ) {
			$product->delete_meta_data( $key );
		} else {
			$product->update_meta_data( $key, $value );
		}
	}

	/**
	 * Retrieve sanitized digital product specs entered by an administrator.
	 *
	 * @param \WC_Product $product Product instance.
	 * @return array<string, string>
	 */
	public static function get_digital_product_meta( \WC_Product $product ): array {
		$demo_raw = (string) $product->get_meta( self::META_DEMO_URL, true );
		$demo_url = '' !== $demo_raw ? esc_url_raw( $demo_raw, array( 'http', 'https' ) ) : '';

		return array(
			'version'       => sanitize_text_field( (string) $product->get_meta( self::META_VERSION, true ) ),
			'compatibility' => sanitize_text_field( (string) $product->get_meta( self::META_COMPATIBILITY, true ) ),
			'file_format'   => sanitize_text_field( (string) $product->get_meta( self::META_FILE_FORMAT, true ) ),
			'license_note'  => sanitize_textarea_field( (string) $product->get_meta( self::META_LICENSE_NOTE, true ) ),
			'demo_url'      => $demo_url,
		);
	}

	/**
	 * Track whether the Stage 5 Checkout notice has already been rendered in the current request.
	 */
	private bool $checkout_notice_rendered = false;

	/**
	 * Retrieve enabled WooCommerce payment gateways compatible with digital (virtual) products.
	 *
	 * Never forces or injects any gateway; strictly inspects WooCommerce's active gateway configuration.
	 *
	 * @return array<string, \WC_Payment_Gateway>
	 */
	public static function get_digital_ready_gateways(): array {
		if ( ! self::is_woocommerce_active() || ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return array();
		}

		if ( ! is_admin() && null !== WC()->cart ) {
			$available = WC()->payment_gateways()->get_available_payment_gateways();
			return is_array( $available ) ? $available : array();
		}

		$ready = array();
		foreach ( WC()->payment_gateways()->payment_gateways() as $gateway_id => $gateway ) {
			if ( ! $gateway instanceof \WC_Payment_Gateway || 'yes' !== $gateway->enabled ) {
				continue;
			}

			if ( 'cod' === $gateway_id && 'yes' !== $gateway->get_option( 'enable_for_virtual', 'no' ) ) {
				continue;
			}

			$ready[ $gateway_id ] = $gateway;
		}

		return $ready;
	}

	/**
	 * Retrieve enabled gateways that are incompatible with virtual/digital products (e.g. COD without virtual support).
	 *
	 * @return array<string, \WC_Payment_Gateway>
	 */
	public static function get_virtual_blocked_gateways(): array {
		if ( ! self::is_woocommerce_active() || ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return array();
		}

		$blocked = array();
		foreach ( WC()->payment_gateways()->payment_gateways() as $gateway_id => $gateway ) {
			if ( ! $gateway instanceof \WC_Payment_Gateway || 'yes' !== $gateway->enabled ) {
				continue;
			}

			if ( 'cod' === $gateway_id && 'yes' !== $gateway->get_option( 'enable_for_virtual', 'no' ) ) {
				$blocked[ $gateway_id ] = $gateway;
			}
		}

		return $blocked;
	}

	/**
	 * Build Stage 5 payment boundary and gateway availability notice markup for Checkout.
	 */
	private function get_checkout_stage5_notice_html(): string {
		$ready_gateways   = self::get_digital_ready_gateways();
		$blocked_gateways = self::get_virtual_blocked_gateways();
		$has_gateways     = ! empty( $ready_gateways );

		$gateway_titles = array();
		foreach ( $ready_gateways as $gateway ) {
			$gateway_titles[] = wp_strip_all_tags( (string) $gateway->get_title() );
		}

		$midtrans_active = isset( $ready_gateways['archondigital_midtrans'] );
		$midtrans_env    = 'sandbox';
		if ( $midtrans_active ) {
			$midtrans_gateway = $ready_gateways['archondigital_midtrans'];
			if ( is_object( $midtrans_gateway ) && property_exists( $midtrans_gateway, 'environment' ) ) {
				$midtrans_env = 'production' === $midtrans_gateway->environment ? 'production' : 'sandbox';
			}
		}

		if ( $midtrans_active && 'production' === $midtrans_env ) {
			return '';
		}

		ob_start();
		if ( $midtrans_active ) :
			?>
			<div class="ad-wc-stage-notice" role="status">
				<p class="ad-wc-stage-notice__title"><?php echo esc_html__( 'Mode Pengujian Pembayaran (Midtrans Sandbox)', 'archondigital-core' ); ?></p>
				<p class="ad-wc-stage-notice__body">
					<?php echo esc_html__( 'Pembayaran online Midtrans Snap berjalan dalam mode Sandbox untuk pengujian. Status pesanan dan akses unduhan produk digital diaktifkan setelah notifikasi webhook terverifikasi.', 'archondigital-core' ); ?>
				</p>
			</div>
			<?php
		elseif ( $has_gateways ) :
			?>
			<div class="ad-wc-stage-notice" role="status">
				<p class="ad-wc-stage-notice__title"><?php echo esc_html__( 'Status Pembayaran (Tahap 5)', 'archondigital-core' ); ?></p>
				<p class="ad-wc-stage-notice__body">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: comma-separated list of active WooCommerce payment gateway titles */
							__( 'Gateway Midtrans belum diaktifkan. Silakan pilih metode pembayaran WooCommerce yang aktif di bawah ini (%s).', 'archondigital-core' ),
							implode( ', ', $gateway_titles )
						)
					);
					?>
				</p>
			</div>
			<?php
		else :
			?>
			<div class="ad-wc-stage-notice ad-wc-stage-notice--warning" role="alert">
				<p class="ad-wc-stage-notice__title"><?php echo esc_html__( 'Metode Pembayaran Produk Digital Belum Aktif', 'archondigital-core' ); ?></p>
				<p class="ad-wc-stage-notice__body">
					<?php
					if ( ! empty( $blocked_gateways ) ) {
						echo esc_html__( 'Saat ini hanya metode pembayaran yang tidak mendukung produk digital/virtual yang aktif. Aktifkan Direct Bank Transfer atau Check Payments di WooCommerce → Settings → Payments agar pesanan dapat diproses.', 'archondigital-core' );
					} else {
						echo esc_html__( 'Belum ada metode pembayaran WooCommerce yang diaktifkan untuk produk digital. Administrator perlu mengaktifkan Direct Bank Transfer atau Check Payments di WooCommerce → Settings → Payments untuk pengujian lokal (Midtrans masuk Tahap 6).', 'archondigital-core' );
					}
					?>
				</p>
			</div>
			<?php
		endif;

		return (string) ob_get_clean();
	}

	/**
	 * Render Stage 5 payment notice on Classic Checkout before payment methods.
	 */
	public function render_checkout_stage5_notice(): void {
		if ( $this->checkout_notice_rendered ) {
			return;
		}

		$this->checkout_notice_rendered = true;
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output escaped inside get_checkout_stage5_notice_html().
		echo $this->get_checkout_stage5_notice_html();
	}

	/**
	 * Prepend Stage 5 payment notice outside the WooCommerce Checkout Block root so React hydration stays intact.
	 *
	 * @param string               $block_content Rendered block HTML.
	 * @param array<string, mixed> $block         Parsed block data.
	 * @return string
	 */
	public function prepend_checkout_block_stage5_notice( string $block_content, array $block ): string {
		if ( is_admin() || $this->checkout_notice_rendered || '' === trim( $block_content ) ) {
			return $block_content;
		}

		if ( function_exists( 'is_checkout' ) && ( ! is_checkout() || is_wc_endpoint_url() ) ) {
			return $block_content;
		}

		$this->checkout_notice_rendered = true;

		return $this->get_checkout_stage5_notice_html() . $block_content;
	}

	/**
	 * Warn store administrators in WP Admin when no active payment method supports digital (virtual) products.
	 */
	public function render_payment_gateway_admin_notice(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( ! empty( self::get_digital_ready_gateways() ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen instanceof \WP_Screen ) {
			$allowed = false !== strpos( $screen->id, 'woocommerce' )
				|| false !== strpos( $screen->id, 'archondigital' )
				|| 'edit-product' === $screen->id
				|| 'edit-shop_order' === $screen->id
				|| 'dashboard' === $screen->id;
			if ( ! $allowed ) {
				return;
			}
		}

		$payments_url     = admin_url( 'admin.php?page=wc-settings&tab=checkout' );
		$blocked_gateways = self::get_virtual_blocked_gateways();
		?>
		<div class="notice notice-warning">
			<p>
				<strong><?php echo esc_html__( 'ArchonDigital WooCommerce:', 'archondigital-core' ); ?></strong>
				<?php
				if ( ! empty( $blocked_gateways ) ) {
					echo esc_html__( 'Gateway COD aktif, tetapi belum mendukung pesanan produk digital (virtual), sehingga Checkout akan menampilkan error "No payment method provided.".', 'archondigital-core' );
				} else {
					echo esc_html__( 'Belum ada metode pembayaran WooCommerce yang aktif untuk produk digital, sehingga Checkout akan gagal dengan error "No payment method provided.".', 'archondigital-core' );
				}
				?>
				<?php echo esc_html__( 'Untuk pengujian lokal Tahap 5, aktifkan Direct Bank Transfer (bacs) atau Check Payments (cheque).', 'archondigital-core' ); ?>
				<a href="<?php echo esc_url( $payments_url ); ?>"><?php echo esc_html__( 'Buka Pengaturan Pembayaran WooCommerce →', 'archondigital-core' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Render a clear separation card inside WooCommerce My Account linking to Client Portal.
	 */
	public function render_account_portal_bridge(): void {
		$portal_page = get_page_by_path( 'client-portal' );
		$portal_url  = $portal_page instanceof \WP_Post && 'publish' === $portal_page->post_status
			? (string) get_permalink( $portal_page )
			: home_url( '/client-portal/' );

		$brief_page = get_page_by_path( 'client-brief' );
		$brief_url  = $brief_page instanceof \WP_Post && 'publish' === $brief_page->post_status
			? (string) get_permalink( $brief_page )
			: home_url( '/client-brief/' );
		?>
		<div class="ad-wc-account-bridge">
			<h3><?php echo esc_html__( 'Layanan Proyek & Client Portal', 'archondigital-core' ); ?></h3>
			<p>
				<?php echo esc_html__( 'Halaman Akun Toko ini mengelola pesanan produk digital dan file unduhan WooCommerce Anda. Untuk pengajuan Client Brief, pemantauan progres proyek website, atau komunikasi dengan tim ArchonDigital, gunakan Client Portal.', 'archondigital-core' ); ?>
			</p>
			<div class="ad-wc-account-bridge__actions">
				<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( $portal_url ); ?>"><?php echo esc_html__( 'Buka Client Portal', 'archondigital-core' ); ?></a>
				<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( $brief_url ); ?>"><?php echo esc_html__( 'Kirim Client Brief', 'archondigital-core' ); ?></a>
			</div>
		</div>
		<?php
	}

	/**
	 * Resolve public Shop URL safely.
	 */
	public static function get_shop_url(): string {
		if ( self::is_woocommerce_active() && function_exists( 'wc_get_page_permalink' ) ) {
			$shop_id = wc_get_page_id( 'shop' );
			if ( $shop_id > 0 && 'publish' === get_post_status( $shop_id ) ) {
				$url = wc_get_page_permalink( 'shop' );
				if ( is_string( $url ) && '' !== $url ) {
					return $url;
				}
			}
		}

		$products_page = get_page_by_path( 'products' );
		if ( $products_page instanceof \WP_Post && 'publish' === $products_page->post_status ) {
			return (string) get_permalink( $products_page );
		}

		return home_url( '/products/' );
	}
}
