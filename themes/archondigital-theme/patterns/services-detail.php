<?php
/**
 * Title: Halaman Services Detail (4 Layanan Utama)
 * Slug: archondigital-theme/services-detail
 * Categories: archondigital-pages
 * Description: Katalog 4 layanan utama ArchonDigital dengan filter kategori, perbandingan arsitektur, standar pra-rilis, dan CTA WhatsApp resmi.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$portfolio_url = function_exists( 'ArchonDigital\\Theme\\get_portfolio_url' )
	? \ArchonDigital\Theme\get_portfolio_url()
	: home_url( '/portfolio/' );

$client_brief_url = function_exists( 'ArchonDigital\\Theme\\resolve_page_url' )
	? \ArchonDigital\Theme\resolve_page_url( 'client-brief', '/client-brief/' )
	: home_url( '/client-brief/' );

$wa_general = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
	? \ArchonDigital\Theme\get_whatsapp_consultation_url(
		__( 'Halo ArchonDigital, saya ingin konsultasi mengenai layanan pengembangan website.', 'archondigital-theme' )
	)
	: 'https://wa.me/6285159117451';

$icon_code     = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'code', 22 ) : '';
$icon_devices  = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'devices', 22 ) : '';
$icon_verified = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'verified', 22 ) : '';
$icon_check    = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'check-circle', 18 ) : '';
$icon_x        = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'x-circle', 18 ) : '';
$icon_arrow    = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'arrow-right', 18 ) : '';
$icon_layers   = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'layers', 24 ) : '';
$icon_shield   = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'shield', 24 ) : '';

$services = array(
	array(
		'id'       => 'umkm-landing',
		'cat'      => 'bisnis',
		'icon'     => 'rocket',
		'timeline' => __( '2–4 Hari Kerja', 'archondigital-theme' ),
		'title'    => __( 'Website UMKM & Landing Page', 'archondigital-theme' ),
		'desc'     => __( 'Solusi cepat dan profesional untuk validasi produk, kampanye promosi, atau profil usaha lokal yang fokus pada interaksi WhatsApp & leads.', 'archondigital-theme' ),
		'price'    => __( 'Mulai Rp500.000', 'archondigital-theme' ),
		'featured' => false,
		'cta_text' => __( 'Pilih Layanan', 'archondigital-theme' ),
		'wa_msg'   => __( 'Halo ArchonDigital, saya ingin konsultasi layanan Website UMKM & Landing Page.', 'archondigital-theme' ),
		'scope'    => array(
			__( 'Desain responsif mobile-first & terstruktur', 'archondigital-theme' ),
			__( 'Integrasi tombol CTA WhatsApp & formulir kontak', 'archondigital-theme' ),
			__( 'Konfigurasi SSL & struktur halaman rapi', 'archondigital-theme' ),
		),
	),
	array(
		'id'       => 'company-profile',
		'cat'      => 'bisnis',
		'icon'     => 'building',
		'timeline' => __( '5–10 Hari Kerja', 'archondigital-theme' ),
		'title'    => __( 'Company Profile Korporat & Bisnis', 'archondigital-theme' ),
		'desc'     => __( 'Bangun kredibilitas perusahaan dengan arsitektur multi-halaman, pengelolaan konten WordPress Gutenberg native, dan struktur informasi yang profesional.', 'archondigital-theme' ),
		'price'    => __( 'Mulai Rp1.500.000', 'archondigital-theme' ),
		'featured' => true,
		'badge'    => __( 'Paling Populer', 'archondigital-theme' ),
		'cta_text' => __( 'Konsultasi Paket Ini', 'archondigital-theme' ),
		'wa_msg'   => __( 'Halo ArchonDigital, saya ingin konsultasi layanan Company Profile Korporat & Bisnis.', 'archondigital-theme' ),
		'scope'    => array(
			__( 'Hingga 5–8 halaman terstruktur & editor Gutenberg mudah', 'archondigital-theme' ),
			__( 'Struktur heading semantik H1–H6 & sitemap XML', 'archondigital-theme' ),
			__( 'Halaman profil, layanan, portfolio & kontak resmi', 'archondigital-theme' ),
		),
	),
	array(
		'id'       => 'ecommerce',
		'cat'      => 'ecommerce',
		'icon'     => 'shopping-bag',
		'timeline' => __( '7–14 Hari Kerja', 'archondigital-theme' ),
		'title'    => __( 'Toko Online / E-Commerce', 'archondigital-theme' ),
		'desc'     => __( 'Platform toko online berbasis WooCommerce lengkap dengan manajemen katalog, stok produk, keranjang belanja, serta kesiapan gateway pembayaran.', 'archondigital-theme' ),
		'price'    => __( 'Mulai Rp2.500.000', 'archondigital-theme' ),
		'featured' => false,
		'cta_text' => __( 'Pilih Layanan', 'archondigital-theme' ),
		'wa_msg'   => __( 'Halo ArchonDigital, saya ingin konsultasi layanan Toko Online / E-Commerce WooCommerce.', 'archondigital-theme' ),
		'scope'    => array(
			__( 'Katalog WooCommerce, variasi produk & manajemen stok', 'archondigital-theme' ),
			__( 'Integrasi pembayaran online (QRIS, VA, E-Wallet) & ongkir', 'archondigital-theme' ),
			__( 'Dashboard manajemen pesanan & halaman akun pelanggan', 'archondigital-theme' ),
		),
	),
	array(
		'id'       => 'custom-web',
		'cat'      => 'custom',
		'icon'     => 'terminal',
		'timeline' => __( '14–30 Hari Kerja', 'archondigital-theme' ),
		'title'    => __( 'Custom Web Development', 'archondigital-theme' ),
		'desc'     => __( 'Pengembangan sistem web khusus seperti portal klien, sistem reservasi, atau modul plugin WordPress dan integrasi API sesuai alur kerja bisnis Anda.', 'archondigital-theme' ),
		'price'    => __( 'Sesuai Scope Project', 'archondigital-theme' ),
		'featured' => false,
		'cta_text' => __( 'Diskusikan Scope', 'archondigital-theme' ),
		'wa_msg'   => __( 'Halo ArchonDigital, saya ingin berdiskusi mengenai layanan Custom Web Development.', 'archondigital-theme' ),
		'scope'    => array(
			__( 'Arsitektur database & REST API sesuai alur kerja bisnis', 'archondigital-theme' ),
			__( 'Kontrol akses berbasis peran & validasi keamanan input', 'archondigital-theme' ),
			__( 'Dokumentasi teknis & serah terima source code penuh', 'archondigital-theme' ),
		),
	),
);
?>
<!-- wp:group {"align":"full","className":"ad-hero-cinematic ad-section","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-hero-cinematic ad-section">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<nav class="ad-breadcrumb ad-breadcrumb--dark" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-theme' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-theme' ); ?></a>
			<span aria-hidden="true">/</span>
			<span><?php echo esc_html__( 'Layanan', 'archondigital-theme' ); ?></span>
		</nav>

		<div class="ad-kicker-chip ad-kicker-chip--dark" style="margin-bottom:20px;">
			<span><?php echo esc_html__( 'Katalog Layanan Digital', 'archondigital-theme' ); ?></span>
		</div>

		<div style="max-width:780px;margin-bottom:36px;">
			<h1 class="ad-hero-title" style="margin-top:0;margin-bottom:18px;">
				<?php echo esc_html__( 'Solusi Pengembangan Web yang Terukur & Terstruktur', 'archondigital-theme' ); ?>
			</h1>
			<p class="ad-hero-subtitle" style="margin-bottom:0;">
				<?php echo esc_html__( 'Setiap baris kode dirancang dengan standar arsitektur WordPress modern untuk memastikan kemudahan pengelolaan, keamanan dasar yang rapi, dan kesiapan bertumbuh bagi bisnis Anda.', 'archondigital-theme' ); ?>
			</p>
		</div>

		<div class="ad-trust-grid-3" style="max-width:960px;">
			<div class="ad-trust-item-dark">
				<?php echo $icon_code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				<div>
					<strong><?php echo esc_html__( 'Arsitektur Kode Bersih', 'archondigital-theme' ); ?></strong>
					<span><?php echo esc_html__( 'Standar WordPress native & modular', 'archondigital-theme' ); ?></span>
				</div>
			</div>
			<div class="ad-trust-item-dark">
				<?php echo $icon_devices; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				<div>
					<strong><?php echo esc_html__( 'Struktur Ringan & Responsif', 'archondigital-theme' ); ?></strong>
					<span><?php echo esc_html__( 'Optimal di layar desktop & seluler', 'archondigital-theme' ); ?></span>
				</div>
			</div>
			<div class="ad-trust-item-dark">
				<?php echo $icon_verified; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				<div>
					<strong><?php echo esc_html__( 'Dukungan Teknis Penuh', 'archondigital-theme' ); ?></strong>
					<span><?php echo esc_html__( 'Pendampingan & panduan pasca-rilis', 'archondigital-theme' ); ?></span>
				</div>
			</div>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-surface-background-color has-background">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div data-ad-services>
			<div class="ad-section-header ad-section-header--split">
				<div>
					<h2 class="ad-section-title" style="margin-top:0;"><?php echo esc_html__( 'Pilih Layanan Sesuai Kebutuhan Bisnis', 'archondigital-theme' ); ?></h2>
					<p class="ad-section-lead" style="margin-top:8px;"><?php echo esc_html__( 'Transparansi estimasi investasi, jadwal pengerjaan yang jelas, dan arsitektur yang siap dirawat.', 'archondigital-theme' ); ?></p>
				</div>

				<div class="ad-tab-switcher" role="group" aria-label="<?php echo esc_attr__( 'Filter kategori layanan', 'archondigital-theme' ); ?>">
					<button type="button" class="ad-filter-btn" data-ad-service-filter="all" aria-pressed="true"><?php echo esc_html__( 'Semua Layanan', 'archondigital-theme' ); ?></button>
					<button type="button" class="ad-filter-btn" data-ad-service-filter="bisnis" aria-pressed="false"><?php echo esc_html__( 'Website Bisnis', 'archondigital-theme' ); ?></button>
					<button type="button" class="ad-filter-btn" data-ad-service-filter="ecommerce" aria-pressed="false"><?php echo esc_html__( 'E-Commerce', 'archondigital-theme' ); ?></button>
					<button type="button" class="ad-filter-btn" data-ad-service-filter="custom" aria-pressed="false"><?php echo esc_html__( 'Sistem Custom', 'archondigital-theme' ); ?></button>
				</div>
			</div>

			<div class="ad-grid-2">
				<?php foreach ( $services as $service ) : ?>
					<?php
					$is_featured = ! empty( $service['featured'] );
					$card_class  = $is_featured ? 'ad-card ad-service-card ad-service-card--featured' : 'ad-card ad-card--hoverable ad-service-card';
					$icon_well   = $is_featured ? 'ad-icon-well ad-icon-well--dark' : 'ad-icon-well ad-icon-well--surface';
					$list_class  = $is_featured ? 'ad-check-list ad-check-list--dark' : 'ad-check-list';
					$btn_class   = $is_featured ? 'ad-btn ad-btn-cyan' : 'ad-btn ad-btn-outline-light';
					$wa_link     = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
						? \ArchonDigital\Theme\get_whatsapp_consultation_url( $service['wa_msg'] )
						: $wa_general;
					$icon_svg    = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' )
						? \ArchonDigital\Theme\get_icon_svg( $service['icon'], 22 )
						: '';
					?>
					<article id="<?php echo esc_attr( $service['id'] ); ?>" class="<?php echo esc_attr( $card_class ); ?>" data-ad-service-cat="<?php echo esc_attr( $service['cat'] ); ?>" style="scroll-margin-top:96px;">
						<?php if ( $is_featured && ! empty( $service['badge'] ) ) : ?>
							<div class="ad-popular-ribbon"><?php echo esc_html( $service['badge'] ); ?></div>
						<?php endif; ?>

						<div>
							<div class="ad-service-card__top">
								<div class="<?php echo esc_attr( $icon_well ); ?>" aria-hidden="true">
									<?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
								</div>
								<span class="ad-badge <?php echo $is_featured ? 'ad-badge-dark' : 'ad-badge-neutral'; ?>"><?php echo esc_html( $service['timeline'] ); ?></span>
							</div>

							<h3 style="margin:0 0 10px;font-size:1.25rem;font-weight:700;color:<?php echo $is_featured ? 'var(--ad-white)' : 'var(--ad-ink)'; ?>;">
								<?php echo esc_html( $service['title'] ); ?>
							</h3>

							<p style="margin:0 0 20px;font-size:0.9375rem;line-height:1.6;color:<?php echo $is_featured ? 'var(--ad-on-dark-secondary)' : 'var(--ad-slate)'; ?>;">
								<?php echo esc_html( $service['desc'] ); ?>
							</p>

							<div class="ad-service-price-box">
								<span class="ad-service-price-box__label"><?php echo esc_html__( 'ESTIMASI INVESTASI AWAL', 'archondigital-theme' ); ?></span>
								<div class="ad-service-price-box__val"><?php echo esc_html( $service['price'] ); ?></div>
							</div>

							<ul class="<?php echo esc_attr( $list_class ); ?>">
								<?php foreach ( $service['scope'] as $item ) : ?>
									<li>
										<?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
										<span><?php echo esc_html( $item ); ?></span>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>

						<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
							<a class="<?php echo esc_attr( $btn_class ); ?>" style="flex:1 1 200px;" href="<?php echo esc_url( $wa_link ); ?>" target="_blank" rel="noopener noreferrer">
								<span><?php echo esc_html( $service['cta_text'] ); ?></span>
								<?php echo $icon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
							</a>
							<a
								class="ad-btn <?php echo $is_featured ? 'ad-btn-outline-dark' : 'ad-btn-outline-light'; ?>"
								href="<?php echo esc_url( $client_brief_url ); ?>"
							><?php echo esc_html__( 'Client Brief', 'archondigital-theme' ); ?></a>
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

<!-- wp:group {"align":"full","className":"ad-section","style":{"border":{"top":{"color":"var:preset|color|border","width":"1px"},"bottom":{"color":"var:preset|color|border","width":"1px"}}},"backgroundColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-background-color has-background" style="border-top-color:var(--wp--preset--color--border);border-top-width:1px;border-bottom-color:var(--wp--preset--color--border);border-bottom-width:1px">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div class="ad-section-header ad-section-header--centered">
			<span class="ad-eyebrow ad-eyebrow--light"><?php echo esc_html__( 'Keunggulan Teknis', 'archondigital-theme' ); ?></span>
			<h2 class="ad-section-title"><?php echo esc_html__( 'Mengapa Arsitektur ArchonDigital Lebih Unggul?', 'archondigital-theme' ); ?></h2>
			<p class="ad-section-lead"><?php echo esc_html__( 'Perbedaan mendasar antara pendekatan rekayasa WordPress native dibandingkan penggunaan template page builder massal.', 'archondigital-theme' ); ?></p>
		</div>

		<div class="ad-grid-2">
			<div class="ad-card-recommended" style="padding:32px;">
				<div style="display:flex;align-items:center;gap:14px;padding-bottom:20px;margin-bottom:20px;border-bottom:1px solid var(--ad-border-dark);">
					<div class="ad-icon-well ad-icon-well--dark" aria-hidden="true">
						<?php echo $icon_code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
					</div>
					<div>
						<h3 style="margin:0;font-size:1.1875rem;color:var(--ad-white);"><?php echo esc_html__( 'Metode ArchonDigital', 'archondigital-theme' ); ?></h3>
						<p style="margin:2px 0 0;font-size:0.875rem;color:var(--ad-cyan);"><?php echo esc_html__( 'Clean Code & WordPress Block Theme', 'archondigital-theme' ); ?></p>
					</div>
				</div>

				<ul class="ad-check-list ad-check-list--dark" style="gap:16px;">
					<li>
						<?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						<div>
							<strong style="display:block;color:var(--ad-white);margin-bottom:2px;"><?php echo esc_html__( 'Rendering Ringan Tanpa Bloat Script', 'archondigital-theme' ); ?></strong>
							<span><?php echo esc_html__( 'Memuat aset per blok secara terpisah tanpa tumpukan script page builder yang membebani browser.', 'archondigital-theme' ); ?></span>
						</div>
					</li>
					<li>
						<?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						<div>
							<strong style="display:block;color:var(--ad-white);margin-bottom:2px;"><?php echo esc_html__( 'Keamanan Dasar Terstandar', 'archondigital-theme' ); ?></strong>
							<span><?php echo esc_html__( 'Minim ketergantungan pada plugin pihak ketiga yang rentan serta menerapkan validasi input dan escaping output.', 'archondigital-theme' ); ?></span>
						</div>
					</li>
					<li>
						<?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						<div>
							<strong style="display:block;color:var(--ad-white);margin-bottom:2px;"><?php echo esc_html__( 'Skalabilitas Jangka Panjang', 'archondigital-theme' ); ?></strong>
							<span><?php echo esc_html__( 'Mudah dikembangkan menjadi katalog WooCommerce, portal klien, atau sistem web custom di masa depan.', 'archondigital-theme' ); ?></span>
						</div>
					</li>
				</ul>
			</div>

			<div class="ad-card" style="padding:32px;background-color:var(--ad-surface);">
				<div style="display:flex;align-items:center;gap:14px;padding-bottom:20px;margin-bottom:20px;border-bottom:1px solid var(--ad-border);">
					<div class="ad-icon-well" style="background-color:var(--ad-white);border:1px solid var(--ad-border);color:var(--ad-muted);" aria-hidden="true">
						<?php echo $icon_layers; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
					</div>
					<div>
						<h3 style="margin:0;font-size:1.1875rem;color:var(--ad-ink);"><?php echo esc_html__( 'Page Builder Konvensional', 'archondigital-theme' ); ?></h3>
						<p style="margin:2px 0 0;font-size:0.875rem;color:var(--ad-muted);"><?php echo esc_html__( 'Template Drag-and-Drop Massal', 'archondigital-theme' ); ?></p>
					</div>
				</div>

				<ul class="ad-check-list ad-check-list--error" style="gap:16px;">
					<li>
						<?php echo $icon_x; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						<div>
							<strong style="display:block;color:var(--ad-ink);margin-bottom:2px;"><?php echo esc_html__( 'Struktur DOM Berat & Aset Berlebih', 'archondigital-theme' ); ?></strong>
							<span><?php echo esc_html__( 'Menghasilkan ratusan wrapper HTML dan CSS berlebih yang memperlambat akses pada perangkat seluler.', 'archondigital-theme' ); ?></span>
						</div>
					</li>
					<li>
						<?php echo $icon_x; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						<div>
							<strong style="display:block;color:var(--ad-ink);margin-bottom:2px;"><?php echo esc_html__( 'Ketergantungan Update Plugin', 'archondigital-theme' ); ?></strong>
							<span><?php echo esc_html__( 'Risiko konflik tampilan atau celah keamanan saat salah satu add-on builder tertinggal pembaruannya.', 'archondigital-theme' ); ?></span>
						</div>
					</li>
					<li>
						<?php echo $icon_x; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						<div>
							<strong style="display:block;color:var(--ad-ink);margin-bottom:2px;"><?php echo esc_html__( 'Keterbatasan Kustomisasi Logika', 'archondigital-theme' ); ?></strong>
							<span><?php echo esc_html__( 'Sulit diadaptasi ketika bisnis membutuhkan integrasi transaksi atau alur kerja sistem yang spesifik.', 'archondigital-theme' ); ?></span>
						</div>
					</li>
				</ul>
			</div>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"ad-hero-cinematic ad-section","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-hero-cinematic ad-section">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div class="ad-section-header ad-section-header--split">
			<div style="max-width:640px;">
				<span class="ad-eyebrow"><?php echo esc_html__( 'Standar Pra-Rilis', 'archondigital-theme' ); ?></span>
				<h2 class="ad-section-title ad-section-title--dark"><?php echo esc_html__( 'Standar Pengujian Sebelum Peluncuran', 'archondigital-theme' ); ?></h2>
				<p class="ad-section-lead ad-section-lead--dark" style="margin-top:8px;"><?php echo esc_html__( 'Setiap website melalui daftar pemeriksaan teknis internal sebelum diserahterimakan kepada klien.', 'archondigital-theme' ); ?></p>
			</div>

			<div class="ad-badge ad-badge-dark" style="padding:8px 14px;">
				<?php echo esc_html__( 'Checklist QA ArchonDigital', 'archondigital-theme' ); ?>
			</div>
		</div>

		<div class="ad-grid-3">
			<div class="ad-card-dark" style="padding:28px;display:flex;flex-direction:column;gap:14px;">
				<div class="ad-icon-well ad-icon-well--dark" aria-hidden="true">
					<?php echo $icon_layers; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				</div>
				<h3 style="margin:0;font-size:1.125rem;color:var(--ad-white);"><?php echo esc_html__( 'Efisiensi Aset & Layout', 'archondigital-theme' ); ?></h3>
				<p style="margin:0;font-size:0.875rem;line-height:1.65;color:var(--ad-on-dark-secondary);"><?php echo esc_html__( 'Pemuatan aset CSS/JS secara terstruktur, gambar dengan dimensi terkendali, dan konsistensi tampilan di desktop hingga smartphone.', 'archondigital-theme' ); ?></p>
			</div>

			<div class="ad-card-dark" style="padding:28px;display:flex;flex-direction:column;gap:14px;">
				<div class="ad-icon-well ad-icon-well--dark" aria-hidden="true">
					<?php echo $icon_devices; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				</div>
				<h3 style="margin:0;font-size:1.125rem;color:var(--ad-white);"><?php echo esc_html__( 'Aksesibilitas & Navigasi', 'archondigital-theme' ); ?></h3>
				<p style="margin:0;font-size:0.875rem;line-height:1.65;color:var(--ad-on-dark-secondary);"><?php echo esc_html__( 'Kontras warna terukur, struktur semantik HTML5, target sentuh ramah mobile, dan dukungan navigasi keyboard.', 'archondigital-theme' ); ?></p>
			</div>

			<div class="ad-card-dark" style="padding:28px;display:flex;flex-direction:column;gap:14px;">
				<div class="ad-icon-well ad-icon-well--dark" aria-hidden="true">
					<?php echo $icon_shield; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				</div>
				<h3 style="margin:0;font-size:1.125rem;color:var(--ad-white);"><?php echo esc_html__( 'Struktur Semantik & Keamanan', 'archondigital-theme' ); ?></h3>
				<p style="margin:0;font-size:0.875rem;line-height:1.65;color:var(--ad-on-dark-secondary);"><?php echo esc_html__( 'Satu H1 per halaman, breadcrumb rapi, pembersihan input formulir, serta validasi hak akses sebelum situs dirilis.', 'archondigital-theme' ); ?></p>
			</div>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-surface-background-color has-background">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div class="ad-card" style="padding:36px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:28px;">
			<div style="max-width:620px;">
				<span class="ad-eyebrow ad-eyebrow--light"><?php echo esc_html__( 'Konsultasi Gratis', 'archondigital-theme' ); ?></span>
				<h2 class="ad-section-title" style="margin-top:8px;"><?php echo esc_html__( 'Punya Kebutuhan Spesifik atau Anggaran Tertentu?', 'archondigital-theme' ); ?></h2>
				<p style="margin:10px 0 0;color:var(--ad-slate);line-height:1.6;"><?php echo esc_html__( 'Ceritakan target bisnis Anda kepada tim kami melalui WhatsApp atau isi Client Brief untuk mendapatkan rekomendasi arsitektur dan estimasi yang paling efisien.', 'archondigital-theme' ); ?></p>
			</div>

			<div style="display:flex;flex-wrap:wrap;gap:12px;">
				<a class="ad-btn ad-btn-cyan" href="<?php echo esc_url( $wa_general ); ?>" target="_blank" rel="noopener noreferrer">
					<span><?php echo esc_html__( 'Konsultasikan Proyek', 'archondigital-theme' ); ?></span>
					<?php echo $icon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				</a>
				<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( $portfolio_url ); ?>">
					<span><?php echo esc_html__( 'Lihat Portfolio', 'archondigital-theme' ); ?></span>
				</a>
			</div>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
