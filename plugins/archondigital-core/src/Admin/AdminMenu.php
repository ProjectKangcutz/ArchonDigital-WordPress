<?php
/**
 * Admin menu registration for ArchonDigital Core.
 *
 * @package ArchonDigital\Core\Admin
 */

declare(strict_types=1);

namespace ArchonDigital\Core\Admin;

use ArchonDigital\Core\Portfolio\PortfolioModule;
use ArchonDigital\Core\WooCommerce\WooCommerceModule;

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
	 * Render ArchonDigital Core status page.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki izin untuk mengakses halaman ini.', 'archondigital-core' ) );
		}

		$theme     = wp_get_theme();
		$wc_active = WooCommerceModule::is_woocommerce_active();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'ArchonDigital — Status Platform & Integrasi', 'archondigital-core' ); ?></h1>
			<p><?php echo esc_html__( 'Ringkasan status theme, plugin inti, dan kesiapan integrasi WooCommerce Produk Digital (Tahap 5).', 'archondigital-core' ); ?></p>

			<table class="widefat striped" style="max-width: 780px; margin-top: 16px;">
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
					<tr>
						<th scope="row"><?php echo esc_html__( 'WooCommerce (Tahap 5)', 'archondigital-core' ); ?></th>
						<td>
							<?php if ( $wc_active && defined( 'WC_VERSION' ) ) : ?>
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: WooCommerce version */
										__( 'Aktif (WooCommerce %s)', 'archondigital-core' ),
										WC_VERSION
									)
								);
								?>
							<?php else : ?>
								<?php echo esc_html__( 'Belum aktif — instal dan aktifkan plugin WooCommerce resmi untuk menjalankan katalog produk digital, keranjang, checkout, dan unduhan.', 'archondigital-core' ); ?>
							<?php endif; ?>
						</td>
					</tr>
					<?php if ( $wc_active ) : ?>
						<?php
						$shop_id       = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'shop' ) : 0;
						$cart_id       = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'cart' ) : 0;
						$checkout_id   = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'checkout' ) : 0;
						$account_id    = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'myaccount' ) : 0;
						$product_count = wp_count_posts( 'product' );
						$published     = isset( $product_count->publish ) ? (int) $product_count->publish : 0;
						$gateways         = array();
						$blocked_gateways = array();
						foreach ( WooCommerceModule::get_digital_ready_gateways() as $gateway ) {
							$gateways[] = $gateway->get_title();
						}
						foreach ( WooCommerceModule::get_virtual_blocked_gateways() as $gateway ) {
							$blocked_gateways[] = $gateway->get_title();
						}
						?>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Halaman Shop / Katalog', 'archondigital-core' ); ?></th>
							<td>
								<?php if ( $shop_id > 0 && 'publish' === get_post_status( $shop_id ) ) : ?>
									<?php
									$shop_post = get_post( $shop_id );
									$shop_slug = $shop_post instanceof \WP_Post ? $shop_post->post_name : '';
									echo esc_html( get_permalink( $shop_id ) );
									if ( 'products' !== $shop_slug ) {
										echo ' — <em>' . esc_html__( 'Disarankan mengatur Shop page ke halaman berslug /products/ di WooCommerce -> Settings -> Products.', 'archondigital-core' ) . '</em>';
									}
									?>
								<?php else : ?>
									<?php echo esc_html__( 'Belum diatur atau belum dipublikasikan (disarankan memakai halaman /products/).', 'archondigital-core' ); ?>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Halaman Cart / Checkout / My Account', 'archondigital-core' ); ?></th>
							<td>
								<?php
								echo esc_html(
									sprintf(
										'Cart: %s · Checkout: %s · My Account: %s',
										$cart_id > 0 ? get_post_status( $cart_id ) : 'unset',
										$checkout_id > 0 ? get_post_status( $checkout_id ) : 'unset',
										$account_id > 0 ? get_post_status( $account_id ) : 'unset'
									)
								);
								?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Produk Digital Terpublikasi', 'archondigital-core' ); ?></th>
							<td><?php echo esc_html( (string) $published ); ?></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Metode Pembayaran Produk Digital Aktif', 'archondigital-core' ); ?></th>
							<td>
								<?php if ( ! empty( $gateways ) ) : ?>
									<?php echo esc_html( implode( ', ', $gateways ) ); ?>
								<?php else : ?>
									<?php echo esc_html__( 'Belum ada metode pembayaran aktif yang mendukung produk digital (untuk uji lokal aktifkan Direct Bank Transfer / Check Payments di WooCommerce → Settings → Payments; Midtrans masuk Tahap 6).', 'archondigital-core' ); ?>
								<?php endif; ?>
								<?php if ( ! empty( $blocked_gateways ) ) : ?>
									<br /><em>
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: comma-separated list of enabled gateways not supporting virtual orders */
											__( 'Catatan: Gateway berikut aktif tetapi belum mendukung produk virtual/digital: %s.', 'archondigital-core' ),
											implode( ', ', $blocked_gateways )
										)
									);
									?>
									</em>
								<?php endif; ?>
							</td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
