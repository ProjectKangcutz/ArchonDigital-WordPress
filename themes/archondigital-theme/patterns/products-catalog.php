<?php
/**
 * Title: Halaman Katalog Produk Digital (WooCommerce Ready)
 * Slug: archondigital-theme/products-catalog
 * Categories: archondigital-pages
 * Description: Pratinjau katalog produk digital dengan filter kategori, pencarian, pemilih lisensi visual, tanpa checkout palsu.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$products = array(
	array(
		'slug'          => 'archon-fse-business-starter',
		'title'         => __( 'Archon FSE Business Starter Theme', 'archondigital-theme' ),
		'category'      => 'Template WordPress',
		'licenseSingle' => __( 'Rp [Harga Acuan Single]', 'archondigital-theme' ),
		'licenseMulti'  => __( 'Rp [Harga Acuan Multi]', 'archondigital-theme' ),
		'summary'       => __( 'Paket block patterns dan tema WordPress ringan yang dirancang khusus untuk profil usaha UMKM dengan struktur Gutenberg native.', 'archondigital-theme' ),
		'compatibility' => 'WordPress 6.5+ · PHP 8.1+ · Gutenberg Native',
		'image'         => get_theme_file_uri( 'assets/images/demo-storefront.jpg' ),
		'specs'         => array(
			__( '12 pola blok siap pakai (Hero, Layanan, FAQ, Kontak)', 'archondigital-theme' ),
			__( 'Konfigurasi warna & tipografi terpusat di theme.json', 'archondigital-theme' ),
			__( 'Bebas dependensi page builder tambahan', 'archondigital-theme' ),
		),
	),
	array(
		'slug'          => 'wp-vps-hardening-blueprint',
		'title'         => __( 'Panduan & Skrip Setup VPS WordPress', 'archondigital-theme' ),
		'category'      => 'Panduan Teknis',
		'licenseSingle' => __( 'Rp [Harga Acuan Personal]', 'archondigital-theme' ),
		'licenseMulti'  => __( 'Rp [Harga Acuan Tim]', 'archondigital-theme' ),
		'summary'       => __( 'Dokumentasi terstruktur dan skrip konfigurasi awal Nginx, PHP-FPM, firewall, dan backup otomatis untuk deployment WordPress.', 'archondigital-theme' ),
		'compatibility' => 'Ubuntu 22.04 / 24.04 LTS · Nginx · MySQL 8',
		'image'         => get_theme_file_uri( 'assets/images/demo-server.jpg' ),
		'specs'         => array(
			__( 'Template konfigurasi server siap audit', 'archondigital-theme' ),
			__( 'Skrip rotasi backup database terenkripsi', 'archondigital-theme' ),
			__( 'Checklist verifikasi pasca-instalasi', 'archondigital-theme' ),
		),
	),
	array(
		'slug'          => 'lead-webhook-bridge',
		'title'         => __( 'Formulir ke Notifikasi Webhook Kit', 'archondigital-theme' ),
		'category'      => 'Otomasi',
		'licenseSingle' => __( 'Rp [Harga Acuan Single]', 'archondigital-theme' ),
		'licenseMulti'  => __( 'Rp [Harga Acuan Multi]', 'archondigital-theme' ),
		'summary'       => __( 'Pola integrasi ringan untuk meneruskan data formulir website ke endpoint notifikasi tim maupun pencatatan spreadsheet.', 'archondigital-theme' ),
		'compatibility' => 'WordPress 6.5+ · REST API · PHP 8.1+',
		'image'         => get_theme_file_uri( 'assets/images/hero-workspace.jpg' ),
		'specs'         => array(
			__( 'Validasi tanda tangan payload webhook', 'archondigital-theme' ),
			__( 'Antrean ulang otomatis saat endpoint tujuan sibuk', 'archondigital-theme' ),
			__( 'Log pengiriman ringkas di panel admin', 'archondigital-theme' ),
		),
	),
);

$categories = array( 'Semua', 'Template WordPress', 'Panduan Teknis', 'Otomasi' );
?>
<!-- wp:group {"align":"full","className":"ad-section-compact","style":{"border":{"bottom":{"color":"var:preset|color|border","width":"1px"}}},"backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section-compact has-surface-background-color has-background" style="border-bottom-color:var(--wp--preset--color--border);border-bottom-width:1px">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<nav class="ad-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-theme' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-theme' ); ?></a>
			<span aria-hidden="true">/</span>
			<span><?php echo esc_html__( 'Produk Digital', 'archondigital-theme' ); ?></span>
		</nav>
		<!-- /wp:html -->

		<!-- wp:heading {"level":1,"style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
		<h1 class="wp-block-heading" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Katalog Produk Digital & Utilitas Teknis', 'archondigital-theme' ); ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"textColor":"slate","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|30"}}}} -->
		<p class="has-slate-color has-text-color" style="margin-bottom:var(--wp--preset--spacing--30)"><?php echo esc_html__( 'Pratinjau katalog produk digital ArchonDigital yang disiapkan untuk integrasi penuh dengan WooCommerce pada tahap berikutnya.', 'archondigital-theme' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:group {"className":"ad-alert ad-alert-info","layout":{"type":"default"}} -->
		<div class="wp-block-group ad-alert ad-alert-info">
			<!-- wp:paragraph {"style":{"spacing":{"margin":{"bottom":"0"}}}} -->
			<p style="margin-bottom:0"><strong><?php echo esc_html__( 'Kesiapan WooCommerce (Konten Demo/Acuan):', 'archondigital-theme' ); ?></strong> <?php echo esc_html__( 'Halaman ini menampilkan struktur katalog dan harga acuan. Fitur keranjang belanja, checkout, dan unduhan otomatis akan diaktifkan melalui modul WooCommerce dan pembayaran pada tahap lanjutan.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-background-color has-background">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div data-ad-products>
			<div style="display:flex;flex-wrap:wrap;gap:16px;align-items:center;justify-content:space-between;margin-bottom:28px;">
				<div class="ad-filter-bar" role="group" aria-label="<?php echo esc_attr__( 'Filter kategori produk', 'archondigital-theme' ); ?>">
					<?php foreach ( $categories as $index => $cat ) : ?>
						<button
							type="button"
							class="ad-filter-btn"
							data-ad-prod-filter="<?php echo esc_attr( $cat ); ?>"
							aria-pressed="<?php echo esc_attr( 0 === $index ? 'true' : 'false' ); ?>"
						><?php echo esc_html( $cat ); ?></button>
					<?php endforeach; ?>
				</div>

				<div style="min-width:240px;flex:0 1 320px;">
					<label for="ad-prod-search-input" class="screen-reader-text"><?php echo esc_html__( 'Cari produk digital', 'archondigital-theme' ); ?></label>
					<input
						id="ad-prod-search-input"
						type="search"
						class="ad-input"
						style="width:100%;"
						placeholder="<?php echo esc_attr__( 'Cari template atau utilitas...', 'archondigital-theme' ); ?>"
						data-ad-prod-search
					/>
				</div>
			</div>

			<div class="ad-grid-3">
				<?php foreach ( $products as $product ) : ?>
					<article class="ad-card" data-ad-prod-cat="<?php echo esc_attr( $product['category'] ); ?>" style="display:flex;flex-direction:column;overflow:hidden;">
						<div class="ad-card-media-4x3">
							<img src="<?php echo esc_url( $product['image'] ); ?>" alt="<?php echo esc_attr( $product['title'] ); ?>" loading="lazy" />
						</div>
						<div style="padding:24px;display:flex;flex-direction:column;flex:1;gap:12px;">
							<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
								<span class="ad-badge ad-badge-neutral"><?php echo esc_html( $product['category'] ); ?></span>
								<span class="ad-badge ad-badge-warning"><?php echo esc_html__( 'Acuan', 'archondigital-theme' ); ?></span>
							</div>

							<h2 style="margin:0;font-size:1.1875rem;color:var(--ad-navy);"><?php echo esc_html( $product['title'] ); ?></h2>
							<p style="margin:0;font-size:0.9375rem;color:var(--ad-slate);"><?php echo esc_html( $product['summary'] ); ?></p>

							<div style="padding:14px;background:var(--ad-surface);border:1px solid var(--ad-border);border-radius:8px;">
								<div style="display:flex;gap:8px;margin-bottom:10px;" role="group" aria-label="<?php echo esc_attr__( 'Pilih jenis lisensi visual', 'archondigital-theme' ); ?>">
									<button type="button" class="ad-filter-btn" style="flex:1;" data-ad-license-btn data-price="<?php echo esc_attr( $product['licenseSingle'] ); ?>" aria-pressed="true"><?php echo esc_html__( 'Single Site', 'archondigital-theme' ); ?></button>
									<button type="button" class="ad-filter-btn" style="flex:1;" data-ad-license-btn data-price="<?php echo esc_attr( $product['licenseMulti'] ); ?>" aria-pressed="false"><?php echo esc_html__( 'Multi Site', 'archondigital-theme' ); ?></button>
								</div>
								<p class="ad-mono-meta" style="margin:0;font-size:0.875rem;" data-ad-price-display><?php echo esc_html( $product['licenseSingle'] ); ?></p>
								<p style="margin:4px 0 0;font-size:0.75rem;color:var(--ad-muted);"><?php echo esc_html__( 'Harga acuan katalog (menunggu aktivasi WooCommerce)', 'archondigital-theme' ); ?></p>
							</div>

							<details class="wp-block-details">
								<summary><?php echo esc_html__( 'Spesifikasi & Kompatibilitas', 'archondigital-theme' ); ?></summary>
								<div>
									<p class="ad-mono-meta" style="margin:0 0 8px;"><?php echo esc_html( $product['compatibility'] ); ?></p>
									<ul style="margin:0;padding-left:18px;font-size:0.875rem;">
										<?php foreach ( $product['specs'] as $spec ) : ?>
											<li><?php echo esc_html( $spec ); ?></li>
										<?php endforeach; ?>
									</ul>
								</div>
							</details>

							<div style="margin-top:auto;padding-top:8px;">
								<a class="ad-btn ad-btn-outline-light" style="width:100%;" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php echo esc_html__( 'Tanyakan Ketersediaan Rilis', 'archondigital-theme' ); ?></a>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
