<?php
/**
 * Title: Halaman Portfolio Showcase (Demo & Concept)
 * Slug: archondigital-theme/portfolio-showcase
 * Categories: archondigital-pages
 * Description: Etalase proyek demonstrasi dan konsep internal dengan filter kategori dan modal detail aksesibel.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$items = array(
	array(
		'id'         => 'demo-umkm-katalog',
		'title'      => __( 'Etalase Digital & Pemesanan UMKM Pangan', 'archondigital-theme' ),
		'label'      => 'Demo',
		'category'   => 'E-Commerce',
		'summary'    => __( 'Demonstrasi toko online ringan berbasis WordPress Block Theme dengan alur katalog produk cepat untuk pelaku UMKM.', 'archondigital-theme' ),
		'note'       => __( 'Dirancang untuk memisahkan lapisan tampilan FSE dan logika katalog WooCommerce agar mudah dikembangkan bertahap.', 'archondigital-theme' ),
		'stack'      => 'WordPress FSE · WooCommerce Ready · PHP 8.1',
		'image'      => get_theme_file_uri( 'assets/images/demo-storefront.jpg' ),
		'highlights' => array(
			__( 'Navigasi kategori produk satu klik untuk layar seluler', 'archondigital-theme' ),
			__( 'Halaman detail produk dengan informasi varian dan pengiriman jelas', 'archondigital-theme' ),
			__( 'Struktur heading H1–H3 bersih untuk pengindeksan katalog', 'archondigital-theme' ),
		),
	),
	array(
		'id'         => 'demo-client-portal',
		'title'      => __( 'Portal Klien & Pelacakan Proyek Terintegrasi', 'archondigital-theme' ),
		'label'      => 'Concept',
		'category'   => 'Sistem Custom',
		'summary'    => __( 'Konsep arsitektur ruang kerja klien untuk memantau brief, status pengerjaan, invoice, dan komunikasi admin.', 'archondigital-theme' ),
		'note'       => __( 'Memisahkan halaman publik marketing dengan workspace dashboard fungsional guna menjaga fokus operasional.', 'archondigital-theme' ),
		'stack'      => 'Modular Plugin · REST Endpoint · MySQL',
		'image'      => get_theme_file_uri( 'assets/images/hero-workspace.jpg' ),
		'highlights' => array(
			__( 'Pemisahan peran akses klien dan admin berbasis capability checks', 'archondigital-theme' ),
			__( 'Ringkasan tagihan dan status proyek dengan angka tabular', 'archondigital-theme' ),
			__( 'Panel pesan terstruktur per proyek tanpa perlu berpindah aplikasi', 'archondigital-theme' ),
		),
	),
	array(
		'id'         => 'concept-vps-stack',
		'title'      => __( 'Arsitektur Deployment VPS & Otomasi Backup', 'archondigital-theme' ),
		'label'      => 'Concept',
		'category'   => 'Infrastruktur',
		'summary'    => __( 'Rancangan stack server Linux terisolasi untuk WordPress berkinerja tinggi dengan pemisahan cache, database, dan backup.', 'archondigital-theme' ),
		'note'       => __( 'Disiapkan sebagai standar manajemen VPS bagi bisnis yang bertumbuh melampaui batas shared hosting.', 'archondigital-theme' ),
		'stack'      => 'Ubuntu LTS · Nginx + PHP-FPM · Automated Backup',
		'image'      => get_theme_file_uri( 'assets/images/demo-server.jpg' ),
		'highlights' => array(
			__( 'Isolasi konfigurasi sensitif di luar repository kode', 'archondigital-theme' ),
			__( 'Jadwal pencadangan database dan media ke penyimpanan terpisah', 'archondigital-theme' ),
			__( 'Pemantauan status layanan dan sertifikat SSL otomatis', 'archondigital-theme' ),
		),
	),
);

$categories = array( 'Semua', 'Website UMKM', 'E-Commerce', 'Sistem Custom', 'Infrastruktur' );
?>
<!-- wp:group {"align":"full","className":"ad-section-compact","style":{"border":{"bottom":{"color":"var:preset|color|border","width":"1px"}}},"backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section-compact has-surface-background-color has-background" style="border-bottom-color:var(--wp--preset--color--border);border-bottom-width:1px">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<nav class="ad-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-theme' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-theme' ); ?></a>
			<span aria-hidden="true">/</span>
			<span><?php echo esc_html__( 'Portfolio', 'archondigital-theme' ); ?></span>
		</nav>
		<!-- /wp:html -->

		<!-- wp:heading {"level":1,"style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
		<h1 class="wp-block-heading" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Portfolio Demonstrasi & Konsep Arsitektur', 'archondigital-theme' ); ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"textColor":"slate","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|30"}}}} -->
		<p class="has-slate-color has-text-color" style="margin-bottom:var(--wp--preset--spacing--30)"><?php echo esc_html__( 'Kumpulan rancangan solusi teknis dan demonstrasi sistem internal yang dapat disesuaikan dengan kebutuhan bisnis Anda.', 'archondigital-theme' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:group {"className":"ad-alert ad-alert-info","layout":{"type":"default"}} -->
		<div class="wp-block-group ad-alert ad-alert-info">
			<!-- wp:paragraph {"style":{"spacing":{"margin":{"bottom":"0"}}}} -->
			<p style="margin-bottom:0"><strong><?php echo esc_html__( 'Transparansi Status Proyek:', 'archondigital-theme' ); ?></strong> <?php echo esc_html__( 'Seluruh karya yang ditampilkan saat ini merupakan proyek internal dan demonstrasi teknis yang diberi label eksplisit Demo atau Concept, bukan klaim proyek klien.', 'archondigital-theme' ); ?></p>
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
		<div data-ad-portfolio>
			<div class="ad-filter-bar" style="margin-bottom:28px;" role="group" aria-label="<?php echo esc_attr__( 'Filter kategori portfolio', 'archondigital-theme' ); ?>">
				<?php foreach ( $categories as $index => $category ) : ?>
					<button
						type="button"
						class="ad-filter-btn"
						data-ad-filter="<?php echo esc_attr( $category ); ?>"
						aria-pressed="<?php echo esc_attr( 0 === $index ? 'true' : 'false' ); ?>"
					><?php echo esc_html( $category ); ?></button>
				<?php endforeach; ?>
			</div>

			<div class="ad-grid-3">
				<?php foreach ( $items as $item ) : ?>
					<article class="ad-card" data-ad-category="<?php echo esc_attr( $item['category'] ); ?>" style="display:flex;flex-direction:column;overflow:hidden;">
						<div class="ad-card-media-4x3">
							<img src="<?php echo esc_url( $item['image'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" loading="lazy" />
						</div>
						<div style="padding:24px;display:flex;flex-direction:column;flex:1;gap:12px;">
							<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
								<span class="ad-badge ad-badge-info"><?php echo esc_html( $item['label'] ); ?></span>
								<span style="font-size:0.75rem;color:var(--ad-muted);">· <?php echo esc_html( $item['category'] ); ?></span>
							</div>
							<h2 style="margin:0;font-size:1.1875rem;color:var(--ad-navy);"><?php echo esc_html( $item['title'] ); ?></h2>
							<p style="margin:0;font-size:0.9375rem;color:var(--ad-slate);flex:1;"><?php echo esc_html( $item['summary'] ); ?></p>
							<p class="ad-mono-meta" style="margin:0;color:var(--ad-muted);"><?php echo esc_html( $item['stack'] ); ?></p>
							<div style="padding-top:8px;">
								<button
									type="button"
									class="ad-btn ad-btn-outline-light"
									style="width:100%;"
									data-ad-modal-open
									data-label="<?php echo esc_attr( $item['label'] ); ?>"
									data-category="<?php echo esc_attr( $item['category'] ); ?>"
									data-title="<?php echo esc_attr( $item['title'] ); ?>"
									data-note="<?php echo esc_attr( $item['note'] ); ?>"
									data-stack="<?php echo esc_attr( $item['stack'] ); ?>"
									data-image="<?php echo esc_attr( $item['image'] ); ?>"
									data-highlights="<?php echo esc_attr( implode( '|', $item['highlights'] ) ); ?>"
								><?php echo esc_html__( 'Lihat Detail Arsitektur', 'archondigital-theme' ); ?></button>
							</div>
							<details class="wp-block-details" style="margin-top:4px;">
								<summary><?php echo esc_html__( 'Ringkasan Poin Teknis', 'archondigital-theme' ); ?></summary>
								<div>
									<p style="margin:0 0 8px;font-size:0.875rem;"><?php echo esc_html( $item['note'] ); ?></p>
									<ul style="margin:0;padding-left:18px;font-size:0.875rem;">
										<?php foreach ( $item['highlights'] as $hl ) : ?>
											<li><?php echo esc_html( $hl ); ?></li>
										<?php endforeach; ?>
									</ul>
								</div>
							</details>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<div data-ad-empty hidden class="ad-card" style="padding:32px;text-align:center;margin-top:24px;">
				<p style="margin:0 0 16px;color:var(--ad-slate);"><?php echo esc_html__( 'Belum ada contoh Demo/Concept untuk kategori ini.', 'archondigital-theme' ); ?></p>
				<button type="button" class="ad-btn ad-btn-primary" data-ad-filter-reset><?php echo esc_html__( 'Tampilkan Semua', 'archondigital-theme' ); ?></button>
			</div>

			<div id="ad-portfolio-modal" class="ad-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="ad-portfolio-modal-title" hidden>
				<div class="ad-modal-dialog">
					<div class="ad-modal-header">
						<div style="display:flex;align-items:center;gap:8px;">
							<span class="ad-badge ad-badge-info" data-ad-m-label>Demo</span>
							<span style="font-size:0.8125rem;color:var(--ad-muted);" data-ad-m-cat></span>
						</div>
						<button type="button" class="ad-modal-close" data-ad-modal-close aria-label="<?php echo esc_attr__( 'Tutup detail', 'archondigital-theme' ); ?>">&times;</button>
					</div>
					<div style="padding:24px;">
						<div class="ad-hero-media-16x9" style="margin-bottom:20px;">
							<img src="" alt="" data-ad-m-img />
						</div>
						<h2 id="ad-portfolio-modal-title" data-ad-m-title style="margin:0 0 10px;font-size:1.375rem;color:var(--ad-navy);"></h2>
						<p data-ad-m-note style="margin:0 0 14px;color:var(--ad-slate);"></p>
						<p class="ad-mono-meta" data-ad-m-stack style="margin:0 0 16px;"></p>
						<h3 style="margin:0 0 8px;font-size:1rem;color:var(--ad-navy);"><?php echo esc_html__( 'Sorotan Implementasi', 'archondigital-theme' ); ?></h3>
						<ul data-ad-m-highlights style="margin:0 0 24px;padding-left:18px;color:var(--ad-slate);"></ul>
						<a class="ad-btn ad-btn-cyan" href="<?php echo esc_url( home_url( '/client-brief/' ) ); ?>"><?php echo esc_html__( 'Ajukan Proyek Serupa', 'archondigital-theme' ); ?></a>
					</div>
				</div>
			</div>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"archondigital-theme/cta-closing"} /-->
