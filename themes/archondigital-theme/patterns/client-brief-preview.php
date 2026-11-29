<?php
/**
 * Title: Halaman Client Brief (Pratinjau 3 Langkah Tahap 4)
 * Slug: archondigital-theme/client-brief-preview
 * Categories: archondigital-pages
 * Description: Pratinjau UI 3 langkah formulir Client Brief untuk persiapan modul plugin Tahap 4 tanpa penyimpanan atau pembuatan akun.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","className":"ad-section-compact","style":{"border":{"bottom":{"color":"var:preset|color|border","width":"1px"}}},"backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section-compact has-surface-background-color has-background" style="border-bottom-color:var(--wp--preset--color--border);border-bottom-width:1px">
	<!-- wp:group {"className":"ad-container-prose","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-prose">
		<!-- wp:html -->
		<nav class="ad-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-theme' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-theme' ); ?></a>
			<span aria-hidden="true">/</span>
			<span><?php echo esc_html__( 'Client Brief', 'archondigital-theme' ); ?></span>
		</nav>
		<!-- /wp:html -->

		<!-- wp:heading {"level":1,"style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
		<h1 class="wp-block-heading" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Rancangan Alur Client Brief', 'archondigital-theme' ); ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"textColor":"slate","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|30"}}}} -->
		<p class="has-slate-color has-text-color" style="margin-bottom:var(--wp--preset--spacing--30)"><?php echo esc_html__( 'Struktur pengumpulan kebutuhan proyek 3 tahap yang disiapkan untuk modul portal klien pada pengembangan tahap berikutnya.', 'archondigital-theme' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:group {"className":"ad-alert ad-alert-warning","layout":{"type":"default"}} -->
		<div class="wp-block-group ad-alert ad-alert-warning">
			<!-- wp:paragraph {"style":{"spacing":{"margin":{"bottom":"0"}}}} -->
			<p style="margin-bottom:0"><strong><?php echo esc_html__( 'Persiapan Tahap 4 (Pratinjau Antarmuka):', 'archondigital-theme' ); ?></strong> <?php echo esc_html__( 'Tampilan 3 langkah ini hanya berupa pratinjau antarmuka. Belum ada proses penyimpanan data, pembuatan akun klien, atau pengiriman ke server pada theme ini.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-background-color has-background">
	<!-- wp:group {"className":"ad-container-prose","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-prose">
		<!-- wp:html -->
		<div class="ad-card" style="padding:32px;" data-ad-brief-preview>
			<div class="ad-filter-bar" role="tablist" aria-label="<?php echo esc_attr__( 'Tahapan Client Brief', 'archondigital-theme' ); ?>" style="margin-bottom:24px;">
				<button type="button" role="tab" class="ad-filter-btn" data-ad-brief-step-btn="1" aria-selected="true" aria-pressed="true"><?php echo esc_html__( '1. Kontak & Layanan', 'archondigital-theme' ); ?></button>
				<button type="button" role="tab" class="ad-filter-btn" data-ad-brief-step-btn="2" aria-selected="false" aria-pressed="false"><?php echo esc_html__( '2. Kebutuhan & Waktu', 'archondigital-theme' ); ?></button>
				<button type="button" role="tab" class="ad-filter-btn" data-ad-brief-step-btn="3" aria-selected="false" aria-pressed="false"><?php echo esc_html__( '3. Referensi & Konfirmasi', 'archondigital-theme' ); ?></button>
			</div>

			<div data-ad-brief-panel="1" role="tabpanel">
				<h2 style="margin:0 0 16px;font-size:1.25rem;color:var(--ad-navy);"><?php echo esc_html__( 'Langkah 1 — Informasi Kontak & Layanan Utama', 'archondigital-theme' ); ?></h2>
				<div style="display:flex;flex-direction:column;gap:16px;">
					<div>
						<label for="ad-brief-name" style="display:block;font-size:0.875rem;font-weight:600;color:var(--ad-navy);margin-bottom:6px;"><?php echo esc_html__( 'Nama Penanggung Jawab / Bisnis', 'archondigital-theme' ); ?></label>
						<input id="ad-brief-name" type="text" class="ad-input" style="width:100%;" placeholder="<?php echo esc_attr__( 'Contoh: CV Maju Bersama', 'archondigital-theme' ); ?>" />
					</div>
					<div>
						<label for="ad-brief-email" style="display:block;font-size:0.875rem;font-weight:600;color:var(--ad-navy);margin-bottom:6px;"><?php echo esc_html__( 'Email Aktif', 'archondigital-theme' ); ?></label>
						<input id="ad-brief-email" type="email" class="ad-input" style="width:100%;" placeholder="kontak@bisnisanda.id" />
					</div>
					<div>
						<label for="ad-brief-service" style="display:block;font-size:0.875rem;font-weight:600;color:var(--ad-navy);margin-bottom:6px;"><?php echo esc_html__( 'Kategori Layanan', 'archondigital-theme' ); ?></label>
						<select id="ad-brief-service" class="ad-select" style="width:100%;">
							<option><?php echo esc_html__( 'Website UMKM & Landing Page', 'archondigital-theme' ); ?></option>
							<option><?php echo esc_html__( 'Company Profile', 'archondigital-theme' ); ?></option>
							<option><?php echo esc_html__( 'Website E-Commerce', 'archondigital-theme' ); ?></option>
							<option><?php echo esc_html__( 'Sistem Web Custom', 'archondigital-theme' ); ?></option>
							<option><?php echo esc_html__( 'SEO Optimization', 'archondigital-theme' ); ?></option>
							<option><?php echo esc_html__( 'VPS & Server Management', 'archondigital-theme' ); ?></option>
							<option><?php echo esc_html__( 'Digital Automation', 'archondigital-theme' ); ?></option>
						</select>
					</div>
					<div style="display:flex;justify-content:flex-end;padding-top:8px;">
						<button type="button" class="ad-btn ad-btn-primary" data-ad-brief-goto="2"><?php echo esc_html__( 'Lanjut ke Langkah 2 →', 'archondigital-theme' ); ?></button>
					</div>
				</div>
			</div>

			<div data-ad-brief-panel="2" role="tabpanel" hidden>
				<h2 style="margin:0 0 16px;font-size:1.25rem;color:var(--ad-navy);"><?php echo esc_html__( 'Langkah 2 — Ruang Lingkup & Target Waktu', 'archondigital-theme' ); ?></h2>
				<div style="display:flex;flex-direction:column;gap:16px;">
					<div>
						<label for="ad-brief-goal" style="display:block;font-size:0.875rem;font-weight:600;color:var(--ad-navy);margin-bottom:6px;"><?php echo esc_html__( 'Tujuan Utama Website / Sistem', 'archondigital-theme' ); ?></label>
						<textarea id="ad-brief-goal" rows="4" class="ad-textarea" placeholder="<?php echo esc_attr__( 'Jelaskan fitur inti atau masalah operasional yang ingin diselesaikan...', 'archondigital-theme' ); ?>"></textarea>
					</div>
					<div>
						<label for="ad-brief-timeline" style="display:block;font-size:0.875rem;font-weight:600;color:var(--ad-navy);margin-bottom:6px;"><?php echo esc_html__( 'Perkiraan Target Waktu Peluncuran', 'archondigital-theme' ); ?></label>
						<select id="ad-brief-timeline" class="ad-select" style="width:100%;">
							<option><?php echo esc_html__( 'Fleksibel (2–4 minggu)', 'archondigital-theme' ); ?></option>
							<option><?php echo esc_html__( 'Terjadwal (1–2 bulan)', 'archondigital-theme' ); ?></option>
							<option><?php echo esc_html__( 'Bertahap untuk sistem custom', 'archondigital-theme' ); ?></option>
						</select>
					</div>
					<div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;padding-top:8px;">
						<button type="button" class="ad-btn ad-btn-outline-light" data-ad-brief-goto="1"><?php echo esc_html__( '← Kembali', 'archondigital-theme' ); ?></button>
						<button type="button" class="ad-btn ad-btn-primary" data-ad-brief-goto="3"><?php echo esc_html__( 'Lanjut ke Langkah 3 →', 'archondigital-theme' ); ?></button>
					</div>
				</div>
			</div>

			<div data-ad-brief-panel="3" role="tabpanel" hidden>
				<h2 style="margin:0 0 16px;font-size:1.25rem;color:var(--ad-navy);"><?php echo esc_html__( 'Langkah 3 — Referensi Tampilan & Kesiapan Integrasi', 'archondigital-theme' ); ?></h2>
				<div style="display:flex;flex-direction:column;gap:16px;">
					<div>
						<label for="ad-brief-ref" style="display:block;font-size:0.875rem;font-weight:600;color:var(--ad-navy);margin-bottom:6px;"><?php echo esc_html__( 'Tautan Referensi atau Domain Saat Ini (Opsional)', 'archondigital-theme' ); ?></label>
						<input id="ad-brief-ref" type="url" class="ad-input" style="width:100%;" placeholder="https://" />
					</div>
					<div class="ad-alert ad-alert-info">
						<?php echo esc_html__( 'Integrasi pengiriman Client Brief dan pelacakan status akan diaktifkan melalui plugin archondigital-client-portal pada Tahap 4. Saat ini Anda dapat menggunakan halaman Kontak untuk diskusi awal.', 'archondigital-theme' ); ?>
					</div>
					<div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;padding-top:8px;">
						<button type="button" class="ad-btn ad-btn-outline-light" data-ad-brief-goto="2"><?php echo esc_html__( '← Kembali', 'archondigital-theme' ); ?></button>
						<a class="ad-btn ad-btn-cyan" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php echo esc_html__( 'Lanjutkan via Halaman Kontak', 'archondigital-theme' ); ?></a>
					</div>
				</div>
			</div>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
