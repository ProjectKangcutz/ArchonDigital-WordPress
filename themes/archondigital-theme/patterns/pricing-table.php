<?php
/**
 * Title: Halaman Pricing (Estimasi Paket & Perbandingan)
 * Slug: archondigital-theme/pricing-table
 * Categories: archondigital-pages
 * Description: Struktur paket layanan dengan penanda estimasi awal belum final, tabel perbandingan, dan transparansi biaya VPS/domain.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","className":"ad-section-compact","style":{"border":{"bottom":{"color":"var:preset|color|border","width":"1px"}}},"backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section-compact has-surface-background-color has-background" style="border-bottom-color:var(--wp--preset--color--border);border-bottom-width:1px">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<nav class="ad-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-theme' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-theme' ); ?></a>
			<span aria-hidden="true">/</span>
			<span><?php echo esc_html__( 'Estimasi Harga', 'archondigital-theme' ); ?></span>
		</nav>
		<!-- /wp:html -->

		<!-- wp:heading {"level":1,"style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
		<h1 class="wp-block-heading" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Struktur Paket & Estimasi Biaya Pengembangan', 'archondigital-theme' ); ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"textColor":"slate","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|30"}}}} -->
		<p class="has-slate-color has-text-color" style="margin-bottom:var(--wp--preset--spacing--30)"><?php echo esc_html__( 'Acuan ruang lingkup paket pengembangan website untuk membantu Anda memetakan kebutuhan sebelum mengisi Client Brief.', 'archondigital-theme' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:group {"className":"ad-alert ad-alert-warning","layout":{"type":"default"}} -->
		<div class="wp-block-group ad-alert ad-alert-warning">
			<!-- wp:paragraph {"style":{"spacing":{"margin":{"bottom":"0"}}}} -->
			<p style="margin-bottom:0"><strong><?php echo esc_html__( 'Estimasi Awal — Nilai Belum Final:', 'archondigital-theme' ); ?></strong> <?php echo esc_html__( 'Angka final pada setiap paket akan ditetapkan setelah diskusi ruang lingkup dan peninjauan Client Brief. Biaya domain serta VPS/hosting selalu dipisahkan secara transparan agar akun infrastruktur tetap menjadi milik Anda.', 'archondigital-theme' ); ?></p>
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
		<!-- wp:columns {"style":{"spacing":{"blockGap":{"top":"var:preset|spacing|40","left":"var:preset|spacing|40"},"margin":{"bottom":"var:preset|spacing|60"}}}} -->
		<div class="wp-block-columns" style="margin-bottom:var(--wp--preset--spacing--60)">
			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:heading {"level":2,"fontSize":"large","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|10"}}}} -->
					<h2 class="wp-block-heading has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--10)"><?php echo esc_html__( 'Landing Page UMKM', 'archondigital-theme' ); ?></h2>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"slate","fontSize":"small"} -->
					<p class="has-slate-color has-text-color has-small-font-size"><?php echo esc_html__( 'Usaha rintisan & penawaran fokus tunggal', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|30"}}}} -->
					<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--30)"><?php echo esc_html__( 'Estimasi mulai Rp [Nilai Belum Final]', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:list {"fontSize":"small","textColor":"slate"} -->
					<ul class="has-slate-color has-text-color has-small-font-size">
						<li><?php echo esc_html__( '1 halaman terstruktur (Hero, Layanan, FAQ, CTA)', 'archondigital-theme' ); ?></li>
						<li><?php echo esc_html__( 'Desain responsif Desktop, Tablet & Mobile', 'archondigital-theme' ); ?></li>
						<li><?php echo esc_html__( 'Integrasi WhatsApp & formulir konsultasi', 'archondigital-theme' ); ?></li>
						<li><?php echo esc_html__( 'Optimasi dasar kecepatan & struktur SEO', 'archondigital-theme' ); ?></li>
					</ul>
					<!-- /wp:list -->

					<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}}} -->
					<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--40)">
						<!-- wp:button {"width":100,"className":"is-style-outline"} -->
						<div class="wp-block-button has-custom-width wp-block-button__width-100 is-style-outline"><a class="wp-block-button__link ad-btn-outline-light wp-element-button" href="<?php echo esc_url( home_url( '/client-brief/' ) ); ?>"><?php echo esc_html__( 'Ajukan Estimasi Paket', 'archondigital-theme' ); ?></a></div>
						<!-- /wp:button -->
					</div>
					<!-- /wp:buttons -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card-recommended","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card-recommended" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:paragraph {"fontSize":"caption","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|10"}}}} -->
					<p class="has-caption-font-size" style="margin-bottom:var(--wp--preset--spacing--10)"><span class="ad-badge ad-badge-info"><?php echo esc_html__( 'Rekomendasi Bisnis', 'archondigital-theme' ); ?></span></p>
					<!-- /wp:paragraph -->

					<!-- wp:heading {"level":2,"fontSize":"large","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|10"}}}} -->
					<h2 class="wp-block-heading has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--10)"><?php echo esc_html__( 'Company Profile Bisnis', 'archondigital-theme' ); ?></h2>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"slate","fontSize":"small"} -->
					<p class="has-slate-color has-text-color has-small-font-size"><?php echo esc_html__( 'Perusahaan & UMKM yang butuh kredibilitas resmi', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|30"}}}} -->
					<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--30)"><?php echo esc_html__( 'Estimasi mulai Rp [Nilai Belum Final]', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:list {"fontSize":"small","textColor":"slate"} -->
					<ul class="has-slate-color has-text-color has-small-font-size">
						<li><?php echo esc_html__( '5–7 halaman utama (Beranda, Layanan, Portfolio, Artikel, Kontak)', 'archondigital-theme' ); ?></li>
						<li><?php echo esc_html__( 'WordPress Native Block Theme (mudah disunting via Gutenberg)', 'archondigital-theme' ); ?></li>
						<li><?php echo esc_html__( 'Setup dasar SEO on-page & sitemap XML', 'archondigital-theme' ); ?></li>
						<li><?php echo esc_html__( 'Panduan penggunaan editor untuk tim internal', 'archondigital-theme' ); ?></li>
					</ul>
					<!-- /wp:list -->

					<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}}} -->
					<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--40)">
						<!-- wp:button {"width":100} -->
						<div class="wp-block-button has-custom-width wp-block-button__width-100"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/client-brief/' ) ); ?>"><?php echo esc_html__( 'Isi Client Brief', 'archondigital-theme' ); ?></a></div>
						<!-- /wp:button -->
					</div>
					<!-- /wp:buttons -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:heading {"level":2,"fontSize":"large","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|10"}}}} -->
					<h2 class="wp-block-heading has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--10)"><?php echo esc_html__( 'E-Commerce / Sistem Custom', 'archondigital-theme' ); ?></h2>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"slate","fontSize":"small"} -->
					<p class="has-slate-color has-text-color has-small-font-size"><?php echo esc_html__( 'Toko online terstruktur atau alur kerja portal khusus', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|30"}}}} -->
					<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--30)"><?php echo esc_html__( 'Penawaran sesuai ruang lingkup', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:list {"fontSize":"small","textColor":"slate"} -->
					<ul class="has-slate-color has-text-color has-small-font-size">
						<li><?php echo esc_html__( 'Katalog produk WooCommerce atau modul plugin custom', 'archondigital-theme' ); ?></li>
						<li><?php echo esc_html__( 'Arsitektur database dan hak akses pengguna', 'archondigital-theme' ); ?></li>
						<li><?php echo esc_html__( 'Kesiapan integrasi pembayaran & otomasi webhook', 'archondigital-theme' ); ?></li>
						<li><?php echo esc_html__( 'Opsi penyiapan VPS & pemeliharaan berkala', 'archondigital-theme' ); ?></li>
					</ul>
					<!-- /wp:list -->

					<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}}} -->
					<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--40)">
						<!-- wp:button {"width":100,"className":"is-style-outline"} -->
						<div class="wp-block-button has-custom-width wp-block-button__width-100 is-style-outline"><a class="wp-block-button__link ad-btn-outline-light wp-element-button" href="<?php echo esc_url( home_url( '/client-brief/' ) ); ?>"><?php echo esc_html__( 'Diskusikan Kebutuhan Sistem', 'archondigital-theme' ); ?></a></div>
						<!-- /wp:button -->
					</div>
					<!-- /wp:buttons -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->
		</div>
		<!-- /wp:columns -->

		<!-- wp:heading {"level":2,"style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|30"}}}} -->
		<h2 class="wp-block-heading" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--30)"><?php echo esc_html__( 'Perbandingan Fitur & Pemisahan Infrastruktur', 'archondigital-theme' ); ?></h2>
		<!-- /wp:heading -->

		<!-- wp:group {"className":"ad-table-wrap","layout":{"type":"default"}} -->
		<div class="wp-block-group ad-table-wrap">
			<!-- wp:table {"className":"ad-tabular"} -->
			<figure class="wp-block-table ad-tabular"><table><thead><tr><th><?php echo esc_html__( 'Komponen', 'archondigital-theme' ); ?></th><th><?php echo esc_html__( 'Landing Page UMKM', 'archondigital-theme' ); ?></th><th><?php echo esc_html__( 'Company Profile Bisnis', 'archondigital-theme' ); ?></th><th><?php echo esc_html__( 'E-Commerce / Custom', 'archondigital-theme' ); ?></th></tr></thead><tbody><tr><td><?php echo esc_html__( 'Basis Teknologi', 'archondigital-theme' ); ?></td><td><?php echo esc_html__( 'WordPress Block Theme', 'archondigital-theme' ); ?></td><td><?php echo esc_html__( 'WordPress Block Theme', 'archondigital-theme' ); ?></td><td><?php echo esc_html__( 'WP Block Theme + Plugin Modular', 'archondigital-theme' ); ?></td></tr><tr><td><?php echo esc_html__( 'Jumlah Halaman Awal', 'archondigital-theme' ); ?></td><td><?php echo esc_html__( '1 Halaman Utama', 'archondigital-theme' ); ?></td><td><?php echo esc_html__( '5–7 Halaman Terstruktur', 'archondigital-theme' ); ?></td><td><?php echo esc_html__( 'Sesuai Spesifikasi Sistem', 'archondigital-theme' ); ?></td></tr><tr><td><?php echo esc_html__( 'Panel Editor Konten', 'archondigital-theme' ); ?></td><td><?php echo esc_html__( 'Gutenberg Native', 'archondigital-theme' ); ?></td><td><?php echo esc_html__( 'Gutenberg Native', 'archondigital-theme' ); ?></td><td><?php echo esc_html__( 'Gutenberg + Admin Modul', 'archondigital-theme' ); ?></td></tr><tr><td><?php echo esc_html__( 'Struktur SEO Teknis', 'archondigital-theme' ); ?></td><td><?php echo esc_html__( 'Dasar (H1–H6, Meta)', 'archondigital-theme' ); ?></td><td><?php echo esc_html__( 'Menyeluruh + Arsip Artikel', 'archondigital-theme' ); ?></td><td><?php echo esc_html__( 'Menyeluruh + Schema Katalog', 'archondigital-theme' ); ?></td></tr><tr><td><?php echo esc_html__( 'Domain & VPS/Hosting', 'archondigital-theme' ); ?></td><td><?php echo esc_html__( 'Biaya terpisah (opsional)', 'archondigital-theme' ); ?></td><td><?php echo esc_html__( 'Biaya terpisah (opsional)', 'archondigital-theme' ); ?></td><td><?php echo esc_html__( 'Rekomendasi VPS Terkelola', 'archondigital-theme' ); ?></td></tr></tbody></table></figure>
			<!-- /wp:table -->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"className":"ad-alert ad-alert-info","style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
		<div class="wp-block-group ad-alert ad-alert-info" style="margin-top:var(--wp--preset--spacing--40)">
			<!-- wp:paragraph {"style":{"spacing":{"margin":{"bottom":"0"}}}} -->
			<p style="margin-bottom:0"><strong><?php echo esc_html__( 'Catatan Transparansi Biaya:', 'archondigital-theme' ); ?></strong> <?php echo esc_html__( 'Layanan tambahan seperti pengelolaan VPS berkala, integrasi gateway pembayaran, atau otomasi webhook dihitung terpisah berdasarkan dokumen ruang lingkup yang disetujui.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"archondigital-theme/faq-accordion"} /-->
<!-- wp:pattern {"slug":"archondigital-theme/cta-closing"} /-->
