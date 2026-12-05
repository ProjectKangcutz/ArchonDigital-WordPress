<?php
/**
 * Title: Halaman Pricing (Paket & Estimasi Investasi)
 * Slug: archondigital-theme/pricing-table
 * Categories: archondigital-pages
 * Description: Struktur 4 paket pembuatan website, tab Maintenance & Add-On, tabel spesifikasi fitur, dan FAQ biaya.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$client_brief_url = function_exists( 'ArchonDigital\\Theme\\resolve_page_url' )
	? \ArchonDigital\Theme\resolve_page_url( 'client-brief', '/client-brief/' )
	: home_url( '/client-brief/' );

$wa_starter = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
	? \ArchonDigital\Theme\get_whatsapp_consultation_url( __( 'Halo ArchonDigital, saya ingin konsultasi paket Starter UMKM (estimasi Rp500.000).', 'archondigital-theme' ) )
	: 'https://wa.me/6285159117451';

$wa_business = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
	? \ArchonDigital\Theme\get_whatsapp_consultation_url( __( 'Halo ArchonDigital, saya ingin konsultasi paket Business Professional (estimasi Rp1.500.000).', 'archondigital-theme' ) )
	: 'https://wa.me/6285159117451';

$wa_ecom = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
	? \ArchonDigital\Theme\get_whatsapp_consultation_url( __( 'Halo ArchonDigital, saya ingin konsultasi paket E-Commerce Growth (estimasi Rp2.500.000).', 'archondigital-theme' ) )
	: 'https://wa.me/6285159117451';

$wa_custom = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
	? \ArchonDigital\Theme\get_whatsapp_consultation_url( __( 'Halo ArchonDigital, saya ingin mendiskusikan kebutuhan paket Custom Solution.', 'archondigital-theme' ) )
	: 'https://wa.me/6285159117451';

$wa_addon_care = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
	? \ArchonDigital\Theme\get_whatsapp_consultation_url( __( 'Halo ArchonDigital, saya tertarik dengan layanan Care & Security Plan (Rp350.000/bulan).', 'archondigital-theme' ) )
	: 'https://wa.me/6285159117451';

$wa_addon_copy = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
	? \ArchonDigital\Theme\get_whatsapp_consultation_url( __( 'Halo ArchonDigital, saya tertarik dengan layanan Penulisan Konten Bisnis (Rp450.000/paket).', 'archondigital-theme' ) )
	: 'https://wa.me/6285159117451';

$wa_addon_perf = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
	? \ArchonDigital\Theme\get_whatsapp_consultation_url( __( 'Halo ArchonDigital, saya tertarik dengan layanan Optimasi Aset & Caching (Rp600.000).', 'archondigital-theme' ) )
	: 'https://wa.me/6285159117451';

$icon_verified = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'verified', 20 ) : '';
$icon_key      = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'key', 20 ) : '';
$icon_bug      = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'bug', 20 ) : '';
$icon_clock    = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'clock', 16 ) : '';
$icon_check    = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'check-circle', 18 ) : '';
$icon_minus    = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'minus', 18 ) : '';
$icon_rocket   = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'rocket', 20 ) : '';
$icon_bag      = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'shopping-bag', 20 ) : '';
$icon_layers   = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'layers', 20 ) : '';
?>
<!-- wp:group {"align":"full","className":"ad-section","style":{"border":{"bottom":{"color":"var:preset|color|border","width":"1px"}}},"backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-surface-background-color has-background" style="border-bottom-color:var(--wp--preset--color--border);border-bottom-width:1px" data-ad-pricing>
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<nav class="ad-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-theme' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-theme' ); ?></a>
			<span aria-hidden="true">/</span>
			<span><?php echo esc_html__( 'Paket Harga', 'archondigital-theme' ); ?></span>
		</nav>

		<div class="ad-section-header ad-section-header--centered" style="max-width:780px;margin-bottom:36px;">
			<div class="ad-kicker-chip ad-kicker-chip--light">
				<span><?php echo esc_html__( 'Transparansi Investasi Website', 'archondigital-theme' ); ?></span>
			</div>

			<h1 class="ad-section-title" style="font-size:clamp(2rem,3.8vw,3.25rem);margin:6px 0 0;">
				<?php echo esc_html__( 'Pilihan Paket & Estimasi Investasi Website', 'archondigital-theme' ); ?>
			</h1>

			<p class="ad-section-lead" style="max-width:660px;">
				<?php echo esc_html__( 'Struktur estimasi biaya yang dirancang jelas tanpa biaya tersembunyi. Pilih fondasi digital yang paling sesuai dengan skala bisnis Anda.', 'archondigital-theme' ); ?>
			</p>
		</div>

		<div class="ad-grid-3" style="max-width:920px;margin:0 auto 28px;">
			<div class="ad-card" style="padding:16px 20px;display:flex;align-items:center;justify-content:center;gap:10px;color:var(--ad-ink);font-weight:600;font-size:0.875rem;">
				<span style="color:var(--ad-cyan-ink);display:inline-flex;"><?php echo $icon_verified; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></span>
				<span><?php echo esc_html__( 'Tanpa Biaya Tersembunyi', 'archondigital-theme' ); ?></span>
			</div>
			<div class="ad-card" style="padding:16px 20px;display:flex;align-items:center;justify-content:center;gap:10px;color:var(--ad-ink);font-weight:600;font-size:0.875rem;">
				<span style="color:var(--ad-cyan-ink);display:inline-flex;"><?php echo $icon_key; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></span>
				<span><?php echo esc_html__( '100% Kode Milik Anda', 'archondigital-theme' ); ?></span>
			</div>
			<div class="ad-card" style="padding:16px 20px;display:flex;align-items:center;justify-content:center;gap:10px;color:var(--ad-ink);font-weight:600;font-size:0.875rem;">
				<span style="color:var(--ad-cyan-ink);display:inline-flex;"><?php echo $icon_bug; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></span>
				<span><?php echo esc_html__( '30 Hari Garansi Perbaikan Bug', 'archondigital-theme' ); ?></span>
			</div>
		</div>

		<div class="ad-alert ad-alert-warning" style="max-width:920px;margin:0 auto 36px;">
			<strong><?php echo esc_html__( 'Panduan Estimasi Awal:', 'archondigital-theme' ); ?></strong>
			<?php echo esc_html__( 'Nominal paket yang tercantum merupakan estimasi awal pembuatan website sebagai acuan perencanaan. Rincian akhir dikonfirmasi setelah diskusi ruang lingkup atau pengisian Client Brief.', 'archondigital-theme' ); ?>
		</div>

		<div style="text-align:center;margin-bottom:40px;">
			<div class="ad-tab-switcher" role="tablist" aria-label="<?php echo esc_attr__( 'Kategori paket investasi', 'archondigital-theme' ); ?>">
				<button type="button" class="ad-tab-btn" role="tab" aria-selected="true" data-ad-pricing-tab="baru">
					<?php echo esc_html__( 'Paket Pembuatan Baru', 'archondigital-theme' ); ?>
				</button>
				<button type="button" class="ad-tab-btn" role="tab" aria-selected="false" data-ad-pricing-tab="maintenance">
					<?php echo esc_html__( 'Maintenance & Add-On', 'archondigital-theme' ); ?>
				</button>
			</div>
		</div>

		<div class="ad-pricing-panel" data-ad-pricing-panel="baru" role="tabpanel">
			<div class="ad-grid-4" style="align-items:stretch;">
				<article class="ad-card ad-card--hoverable ad-pricing-card">
					<div>
						<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
							<span style="font-size:0.75rem;font-weight:700;letter-spacing:0.06em;color:var(--ad-muted);">STARTER UMKM</span>
							<span style="color:var(--ad-muted);display:inline-flex;" aria-hidden="true"><?php echo $icon_rocket; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></span>
						</div>
						<div class="ad-pricing-amount">Rp500.000</div>
						<div class="ad-pricing-duration">
							<?php echo $icon_clock; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
							<span><?php echo esc_html__( '2–4 Hari Kerja', 'archondigital-theme' ); ?></span>
						</div>
						<p class="ad-pricing-summary"><?php echo esc_html__( 'Solusi cepat untuk UMKM dan personal branding yang membutuhkan kehadiran digital profesional.', 'archondigital-theme' ); ?></p>
						<ul class="ad-check-list" style="margin-top:18px;">
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( '1 Halaman Landing Page Responsif', 'archondigital-theme' ); ?></span></li>
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Domain .my.id & Hosting 1 Tahun', 'archondigital-theme' ); ?></span></li>
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Integrasi Tombol WhatsApp Langsung', 'archondigital-theme' ); ?></span></li>
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'SSL Security & Struktur Rapi', 'archondigital-theme' ); ?></span></li>
						</ul>
					</div>
					<div style="display:flex;flex-direction:column;gap:8px;">
						<a class="ad-btn ad-btn-outline-light" style="width:100%;" href="<?php echo esc_url( $wa_starter ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Pilih Starter UMKM', 'archondigital-theme' ); ?></a>
						<a style="text-align:center;font-size:0.8125rem;color:var(--ad-cyan-ink);font-weight:600;text-decoration:none;padding:6px;" href="<?php echo esc_url( $client_brief_url ); ?>"><?php echo esc_html__( 'atau Isi Client Brief', 'archondigital-theme' ); ?></a>
					</div>
				</article>

				<article class="ad-card-recommended ad-pricing-card">
					<div class="ad-popular-ribbon"><?php echo esc_html__( 'Paling Diminati', 'archondigital-theme' ); ?></div>
					<div>
						<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
							<span style="font-size:0.75rem;font-weight:700;letter-spacing:0.06em;color:var(--ad-cyan);">BUSINESS PROFESSIONAL</span>
						</div>
						<div class="ad-pricing-amount" style="color:var(--ad-white);">Rp1.500.000</div>
						<div class="ad-pricing-duration">
							<?php echo $icon_clock; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
							<span><?php echo esc_html__( '5–7 Hari Kerja', 'archondigital-theme' ); ?></span>
						</div>
						<p class="ad-pricing-summary"><?php echo esc_html__( 'Dirancang untuk perusahaan berkembang yang mengutamakan kredibilitas korporat dan struktur konten jelas.', 'archondigital-theme' ); ?></p>
						<ul class="ad-check-list ad-check-list--dark" style="margin-top:18px;">
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Hingga 5 Halaman Kustom', 'archondigital-theme' ); ?></span></li>
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Domain .com / .id & Cloud Hosting', 'archondigital-theme' ); ?></span></li>
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( '2 Email Bisnis Resmi (@domainanda)', 'archondigital-theme' ); ?></span></li>
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Struktur Semantik & Metadata Rapi', 'archondigital-theme' ); ?></span></li>
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( '30 Hari Garansi Perbaikan Bug', 'archondigital-theme' ); ?></span></li>
						</ul>
					</div>
					<div style="display:flex;flex-direction:column;gap:8px;">
						<a class="ad-btn ad-btn-cyan" style="width:100%;" href="<?php echo esc_url( $wa_business ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Pilih Business Pro', 'archondigital-theme' ); ?></a>
						<a style="text-align:center;font-size:0.8125rem;color:var(--ad-cyan);font-weight:600;text-decoration:none;padding:6px;" href="<?php echo esc_url( $client_brief_url ); ?>"><?php echo esc_html__( 'atau Isi Client Brief', 'archondigital-theme' ); ?></a>
					</div>
				</article>

				<article class="ad-card ad-card--hoverable ad-pricing-card">
					<div>
						<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
							<span style="font-size:0.75rem;font-weight:700;letter-spacing:0.06em;color:var(--ad-muted);">E-COMMERCE GROWTH</span>
							<span style="color:var(--ad-muted);display:inline-flex;" aria-hidden="true"><?php echo $icon_bag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></span>
						</div>
						<div class="ad-pricing-amount">Rp2.500.000</div>
						<div class="ad-pricing-duration">
							<?php echo $icon_clock; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
							<span><?php echo esc_html__( '7–12 Hari Kerja', 'archondigital-theme' ); ?></span>
						</div>
						<p class="ad-pricing-summary"><?php echo esc_html__( 'Toko online siap transaksi dengan manajemen katalog, pembayaran otomatis, dan kalkulasi ongkir.', 'archondigital-theme' ); ?></p>
						<ul class="ad-check-list" style="margin-top:18px;">
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Hingga 10 Halaman + Katalog Produk', 'archondigital-theme' ); ?></span></li>
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Payment Gateway (QRIS, VA, E-Wallet)', 'archondigital-theme' ); ?></span></li>
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Integrasi Cek Ongkir Otomatis', 'archondigital-theme' ); ?></span></li>
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( '5 Email Bisnis Resmi & Hak Akses Penuh', 'archondigital-theme' ); ?></span></li>
						</ul>
					</div>
					<div style="display:flex;flex-direction:column;gap:8px;">
						<a class="ad-btn ad-btn-outline-light" style="width:100%;" href="<?php echo esc_url( $wa_ecom ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Pilih E-Commerce', 'archondigital-theme' ); ?></a>
						<a style="text-align:center;font-size:0.8125rem;color:var(--ad-cyan-ink);font-weight:600;text-decoration:none;padding:6px;" href="<?php echo esc_url( $client_brief_url ); ?>"><?php echo esc_html__( 'atau Isi Client Brief', 'archondigital-theme' ); ?></a>
					</div>
				</article>

				<article class="ad-card ad-card--hoverable ad-pricing-card">
					<div>
						<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
							<span style="font-size:0.75rem;font-weight:700;letter-spacing:0.06em;color:var(--ad-muted);">CUSTOM SOLUTION</span>
							<span style="color:var(--ad-muted);display:inline-flex;" aria-hidden="true"><?php echo $icon_layers; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></span>
						</div>
						<div class="ad-pricing-amount" style="font-size:1.375rem;line-height:1.35;"><?php echo esc_html__( 'Sesuai Ruang Lingkup', 'archondigital-theme' ); ?></div>
						<div class="ad-pricing-duration">
							<?php echo $icon_clock; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
							<span><?php echo esc_html__( 'Jadwal Terukur', 'archondigital-theme' ); ?></span>
						</div>
						<p class="ad-pricing-summary"><?php echo esc_html__( 'Arsitektur sistem web bisnis, portal klien, atau modul aplikasi khusus dengan kebutuhan teknis spesifik.', 'archondigital-theme' ); ?></p>
						<ul class="ad-check-list" style="margin-top:18px;">
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Halaman & Fitur Sesuai Kebutuhan', 'archondigital-theme' ); ?></span></li>
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Integrasi API Pihak Ketiga / Internal', 'archondigital-theme' ); ?></span></li>
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Arsitektur Database & Hak Akses Peran', 'archondigital-theme' ); ?></span></li>
							<li><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Garansi SLA & Source Code Penuh', 'archondigital-theme' ); ?></span></li>
						</ul>
					</div>
					<div style="display:flex;flex-direction:column;gap:8px;">
						<a class="ad-btn ad-btn-outline-light" style="width:100%;" href="<?php echo esc_url( $wa_custom ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Diskusikan Kebutuhan', 'archondigital-theme' ); ?></a>
						<a style="text-align:center;font-size:0.8125rem;color:var(--ad-cyan-ink);font-weight:600;text-decoration:none;padding:6px;" href="<?php echo esc_url( $client_brief_url ); ?>"><?php echo esc_html__( 'atau Isi Client Brief', 'archondigital-theme' ); ?></a>
					</div>
				</article>
			</div>
		</div>

		<div class="ad-pricing-panel" data-ad-pricing-panel="maintenance" role="tabpanel" hidden>
			<div class="ad-grid-3">
				<article class="ad-card ad-card--hoverable ad-pricing-card">
					<div>
						<span class="ad-eyebrow ad-eyebrow--light"><?php echo esc_html__( 'Maintenance Bulanan', 'archondigital-theme' ); ?></span>
						<h2 style="margin:10px 0 8px;font-size:1.25rem;color:var(--ad-ink);"><?php echo esc_html__( 'Care & Security Plan', 'archondigital-theme' ); ?></h2>
						<div class="ad-pricing-amount" style="margin-bottom:14px;">Rp350.000 <span style="font-size:0.875rem;font-weight:500;color:var(--ad-muted);">/ bulan</span></div>
						<p style="margin:0;font-size:0.9375rem;line-height:1.6;color:var(--ad-slate);"><?php echo esc_html__( 'Pembaruan sistem WordPress berkala, pencadangan database dan media mingguan, serta pemeriksaan ketersediaan situs.', 'archondigital-theme' ); ?></p>
					</div>
					<a class="ad-btn ad-btn-outline-light" style="width:100%;" href="<?php echo esc_url( $wa_addon_care ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Tambah Layanan', 'archondigital-theme' ); ?></a>
				</article>

				<article class="ad-card ad-card--hoverable ad-pricing-card">
					<div>
						<span class="ad-eyebrow ad-eyebrow--light"><?php echo esc_html__( 'Add-On Konten', 'archondigital-theme' ); ?></span>
						<h2 style="margin:10px 0 8px;font-size:1.25rem;color:var(--ad-ink);"><?php echo esc_html__( 'Penulisan Konten Bisnis', 'archondigital-theme' ); ?></h2>
						<div class="ad-pricing-amount" style="margin-bottom:14px;">Rp450.000 <span style="font-size:0.875rem;font-weight:500;color:var(--ad-muted);">/ paket</span></div>
						<p style="margin:0;font-size:0.9375rem;line-height:1.6;color:var(--ad-slate);"><?php echo esc_html__( 'Penyusunan naskah halaman yang jelas dan terstruktur hingga 5 halaman utama agar pesan bisnis mudah dipahami pengunjung.', 'archondigital-theme' ); ?></p>
					</div>
					<a class="ad-btn ad-btn-outline-light" style="width:100%;" href="<?php echo esc_url( $wa_addon_copy ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Tambah Layanan', 'archondigital-theme' ); ?></a>
				</article>

				<article class="ad-card ad-card--hoverable ad-pricing-card">
					<div>
						<span class="ad-eyebrow ad-eyebrow--light"><?php echo esc_html__( 'Add-On Performa', 'archondigital-theme' ); ?></span>
						<h2 style="margin:10px 0 8px;font-size:1.25rem;color:var(--ad-ink);"><?php echo esc_html__( 'Optimasi Aset & Caching', 'archondigital-theme' ); ?></h2>
						<div class="ad-pricing-amount" style="margin-bottom:14px;">Rp600.000 <span style="font-size:0.875rem;font-weight:500;color:var(--ad-muted);">/ sekali</span></div>
						<p style="margin:0;font-size:0.9375rem;line-height:1.6;color:var(--ad-slate);"><?php echo esc_html__( 'Kompresi gambar, perapihan script dan styling halaman, serta konfigurasi page caching agar akses website tetap ringan.', 'archondigital-theme' ); ?></p>
					</div>
					<a class="ad-btn ad-btn-outline-light" style="width:100%;" href="<?php echo esc_url( $wa_addon_perf ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Tambah Layanan', 'archondigital-theme' ); ?></a>
				</article>
			</div>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-background-color has-background">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div class="ad-section-header">
			<div>
				<span class="ad-eyebrow ad-eyebrow--light"><?php echo esc_html__( 'Komparasi Detail', 'archondigital-theme' ); ?></span>
				<h2 class="ad-section-title"><?php echo esc_html__( 'Tabel Spesifikasi Fitur', 'archondigital-theme' ); ?></h2>
			</div>
		</div>

		<div class="ad-table-wrap ad-spec-table">
			<table class="ad-tabular">
				<thead>
					<tr>
						<th style="width:24%;"><?php echo esc_html__( 'Spesifikasi Fitur', 'archondigital-theme' ); ?></th>
						<th style="text-align:center;"><?php echo esc_html__( 'Starter UMKM', 'archondigital-theme' ); ?></th>
						<th class="is-highlighted" style="text-align:center;"><?php echo esc_html__( 'Business Professional', 'archondigital-theme' ); ?></th>
						<th style="text-align:center;"><?php echo esc_html__( 'E-Commerce Growth', 'archondigital-theme' ); ?></th>
						<th style="text-align:center;"><?php echo esc_html__( 'Custom Solution', 'archondigital-theme' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td style="font-weight:600;color:var(--ad-ink);"><?php echo esc_html__( 'Jumlah Halaman', 'archondigital-theme' ); ?></td>
						<td style="text-align:center;"><?php echo esc_html__( '1 Halaman', 'archondigital-theme' ); ?></td>
						<td class="is-highlighted" style="text-align:center;"><?php echo esc_html__( 'Hingga 5 Halaman', 'archondigital-theme' ); ?></td>
						<td style="text-align:center;"><?php echo esc_html__( 'Hingga 10 Halaman + Katalog', 'archondigital-theme' ); ?></td>
						<td style="text-align:center;"><?php echo esc_html__( 'Sesuai Ruang Lingkup', 'archondigital-theme' ); ?></td>
					</tr>
					<tr>
						<td style="font-weight:600;color:var(--ad-ink);"><?php echo esc_html__( 'Domain & Hosting Tahun 1', 'archondigital-theme' ); ?></td>
						<td style="text-align:center;"><?php echo esc_html__( '.my.id (1 Tahun)', 'archondigital-theme' ); ?></td>
						<td class="is-highlighted" style="text-align:center;"><?php echo esc_html__( '.com / .id (1 Tahun)', 'archondigital-theme' ); ?></td>
						<td style="text-align:center;"><?php echo esc_html__( '.com / .id (1 Tahun)', 'archondigital-theme' ); ?></td>
						<td style="text-align:center;"><?php echo esc_html__( 'Sesuai Infrastruktur', 'archondigital-theme' ); ?></td>
					</tr>
					<tr>
						<td style="font-weight:600;color:var(--ad-ink);"><?php echo esc_html__( 'Email Bisnis Resmi', 'archondigital-theme' ); ?></td>
						<td style="text-align:center;color:var(--ad-muted);"><?php echo $icon_minus; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></td>
						<td class="is-highlighted" style="text-align:center;"><?php echo esc_html__( '2 Akun Email', 'archondigital-theme' ); ?></td>
						<td style="text-align:center;"><?php echo esc_html__( '5 Akun Email', 'archondigital-theme' ); ?></td>
						<td style="text-align:center;"><?php echo esc_html__( 'Sesuai Kebutuhan', 'archondigital-theme' ); ?></td>
					</tr>
					<tr>
						<td style="font-weight:600;color:var(--ad-ink);"><?php echo esc_html__( 'Payment Gateway & Ongkir', 'archondigital-theme' ); ?></td>
						<td style="text-align:center;color:var(--ad-muted);"><?php echo $icon_minus; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></td>
						<td class="is-highlighted" style="text-align:center;color:var(--ad-muted);"><?php echo $icon_minus; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></td>
						<td style="text-align:center;color:var(--ad-cyan-ink);"><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></td>
						<td style="text-align:center;color:var(--ad-cyan-ink);"><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></td>
					</tr>
					<tr>
						<td style="font-weight:600;color:var(--ad-ink);"><?php echo esc_html__( 'Garansi Perbaikan Bug', 'archondigital-theme' ); ?></td>
						<td style="text-align:center;"><?php echo esc_html__( '14 Hari', 'archondigital-theme' ); ?></td>
						<td class="is-highlighted" style="text-align:center;"><?php echo esc_html__( '30 Hari', 'archondigital-theme' ); ?></td>
						<td style="text-align:center;"><?php echo esc_html__( '30 Hari', 'archondigital-theme' ); ?></td>
						<td style="text-align:center;"><?php echo esc_html__( '90 Hari (SLA)', 'archondigital-theme' ); ?></td>
					</tr>
					<tr>
						<td style="font-weight:600;color:var(--ad-ink);"><?php echo esc_html__( 'Hak Akses Penuh', 'archondigital-theme' ); ?></td>
						<td style="text-align:center;color:var(--ad-cyan-ink);"><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></td>
						<td class="is-highlighted" style="text-align:center;color:var(--ad-cyan-ink);"><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></td>
						<td style="text-align:center;color:var(--ad-cyan-ink);"><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></td>
						<td style="text-align:center;color:var(--ad-cyan-ink);"><?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></td>
					</tr>
				</tbody>
			</table>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"ad-section","style":{"border":{"top":{"color":"var:preset|color|border","width":"1px"}}},"backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-surface-background-color has-background" style="border-top-color:var(--wp--preset--color--border);border-top-width:1px">
	<!-- wp:group {"className":"ad-container-narrow","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-narrow">
		<!-- wp:group {"className":"ad-section-header ad-section-header--centered","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}}},"layout":{"type":"default"}} -->
		<div class="wp-block-group ad-section-header ad-section-header--centered" style="margin-bottom:var(--wp--preset--spacing--50)">
			<!-- wp:paragraph {"className":"ad-eyebrow ad-eyebrow--light","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
			<p class="ad-eyebrow ad-eyebrow--light" style="margin-bottom:0"><?php echo esc_html__( 'Informasi Pembiayaan', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"textAlign":"center","level":2,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
			<h2 class="wp-block-heading has-text-align-center" style="margin-top:0;margin-bottom:0"><?php echo esc_html__( 'FAQ Khusus Biaya', 'archondigital-theme' ); ?></h2>
			<!-- /wp:heading -->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|25"}},"layout":{"type":"default"}} -->
		<div class="wp-block-group">
			<!-- wp:details -->
			<details class="wp-block-details" open><summary><?php echo esc_html__( 'Apakah ada biaya tambahan di luar harga paket yang tertera?', 'archondigital-theme' ); ?></summary><!-- wp:paragraph {"textColor":"slate"} -->
			<p class="has-slate-color has-text-color"><?php echo esc_html__( 'Tidak ada biaya tersembunyi. Seluruh paket mencakup pekerjaan desain, pengembangan, serta domain dan hosting tahun pertama sesuai spesifikasi paket. Biaya tambahan hanya berlaku jika Anda meminta fitur kustom di luar ruang lingkup awal yang disepakati.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->

			<!-- wp:details -->
			<details class="wp-block-details"><summary><?php echo esc_html__( 'Bagaimana skema pembayaran untuk pembuatan website baru?', 'archondigital-theme' ); ?></summary><!-- wp:paragraph {"textColor":"slate"} -->
			<p class="has-slate-color has-text-color"><?php echo esc_html__( 'Pembayaran dilakukan dalam dua tahap: 50% uang muka (DP) sebelum pengerjaan dimulai untuk persiapan domain dan infrastruktur, serta 50% pelunasan setelah website selesai diuji dan siap dipublikasikan.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->

			<!-- wp:details -->
			<details class="wp-block-details"><summary><?php echo esc_html__( 'Bagaimana biaya perpanjangan domain dan hosting di tahun berikutnya?', 'archondigital-theme' ); ?></summary><!-- wp:paragraph {"textColor":"slate"} -->
			<p class="has-slate-color has-text-color"><?php echo esc_html__( 'Biaya perpanjangan tahunan bersifat transparan sesuai tarif penyedia infrastruktur yang dipilih. Anda juga memperoleh hak akses penuh sehingga bebas mengelola perpanjangan secara mandiri.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->

			<!-- wp:details -->
			<details class="wp-block-details"><summary><?php echo esc_html__( 'Apakah saya bisa melakukan upgrade paket di kemudian hari?', 'archondigital-theme' ); ?></summary><!-- wp:paragraph {"textColor":"slate"} -->
			<p class="has-slate-color has-text-color"><?php echo esc_html__( 'Tentu saja. Arsitektur WordPress kami bersifat modular sehingga Anda dapat menambah halaman, mengaktifkan fitur WooCommerce, atau mengembangkan modul kustom kapan saja tanpa membangun ulang dari awal.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"archondigital-theme/cta-closing"} /-->
