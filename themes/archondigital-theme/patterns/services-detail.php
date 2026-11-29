<?php
/**
 * Title: Halaman Services Detail (7 Layanan)
 * Slug: archondigital-theme/services-detail
 * Categories: archondigital-pages
 * Description: Header halaman layanan, navigasi lompat cepat 7 kategori, rincian ruang lingkup, estimasi waktu, dan FAQ.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$services = array(
	array(
		'number'   => '01',
		'id'       => 'umkm-landing',
		'title'    => __( 'Website UMKM & Landing Page', 'archondigital-theme' ),
		'summary'  => __( 'Halaman penawaran dan profil usaha yang cepat diakses, jelas menyampaikan produk, serta mudah dihubungkan ke WhatsApp atau formulir.', 'archondigital-theme' ),
		'benefit'  => __( 'Membantu calon pembeli memahami penawaran usaha Anda dalam hitungan detik dari perangkat seluler.', 'archondigital-theme' ),
		'timeline' => __( 'Estimasi 7–14 hari kerja', 'archondigital-theme' ),
		'scope'    => array(
			__( 'Struktur halaman responsif berbasis WordPress Block Theme', 'archondigital-theme' ),
			__( 'Optimasi kecepatan muat & dasar SEO on-page', 'archondigital-theme' ),
			__( 'Integrasi tombol WhatsApp dan formulir kontak', 'archondigital-theme' ),
		),
	),
	array(
		'number'   => '02',
		'id'       => 'company-profile',
		'title'    => __( 'Company Profile', 'archondigital-theme' ),
		'summary'  => __( 'Website resmi perusahaan dengan struktur informasi kredibel, tata letak editorial rapi, dan sistem pengelolaan konten yang mudah dirawat.', 'archondigital-theme' ),
		'benefit'  => __( 'Menyajikan profil layanan, legalitas, dan alur kontak bisnis secara profesional bagi mitra maupun calon pelanggan.', 'archondigital-theme' ),
		'timeline' => __( 'Estimasi 10–18 hari kerja', 'archondigital-theme' ),
		'scope'    => array(
			__( 'Arsitektur halaman Tentang, Layanan, Portfolio & Kontak', 'archondigital-theme' ),
			__( 'Sistem editor Gutenberg native tanpa ketergantungan builder berat', 'archondigital-theme' ),
			__( 'Konfigurasi metadata SEO dan sitemap dasar', 'archondigital-theme' ),
		),
	),
	array(
		'number'   => '03',
		'id'       => 'ecommerce',
		'title'    => __( 'Website E-Commerce', 'archondigital-theme' ),
		'summary'  => __( 'Toko online berbasis WooCommerce dengan katalog terstruktur, pengelolaan stok, ongkos kirim, dan alur checkout yang ramah seluler.', 'archondigital-theme' ),
		'benefit'  => __( 'Memindahkan proses pemesanan dari chat manual ke katalog mandiri yang tercatat rapi.', 'archondigital-theme' ),
		'timeline' => __( 'Estimasi 14–28 hari kerja', 'archondigital-theme' ),
		'scope'    => array(
			__( 'Setup katalog produk, kategori, dan variasi sederhana', 'archondigital-theme' ),
			__( 'Konfigurasi alur checkout dan halaman akun pelanggan', 'archondigital-theme' ),
			__( 'Kesiapan integrasi gerbang pembayaran sesuai kebutuhan', 'archondigital-theme' ),
		),
	),
	array(
		'number'   => '04',
		'id'       => 'custom-web',
		'title'    => __( 'Sistem Web Custom', 'archondigital-theme' ),
		'summary'  => __( 'Pengembangan sistem web, portal klien, atau modul plugin WordPress khusus yang mengikuti alur kerja internal bisnis Anda.', 'archondigital-theme' ),
		'benefit'  => __( 'Menggantikan pencatatan tersebar dengan satu portal terpusat yang terstruktur dan aman.', 'archondigital-theme' ),
		'timeline' => __( 'Berdasarkan kompleksitas ruang lingkup', 'archondigital-theme' ),
		'scope'    => array(
			__( 'Perancangan skema data, hak akses pengguna, dan dashboard', 'archondigital-theme' ),
			__( 'Pengembangan modul terisolasi mengikuti standar keamanan kode', 'archondigital-theme' ),
			__( 'Dokumentasi penggunaan dan serah terima teknis', 'archondigital-theme' ),
		),
	),
	array(
		'number'   => '05',
		'id'       => 'seo-optimization',
		'title'    => __( 'SEO Optimization', 'archondigital-theme' ),
		'summary'  => __( 'Pembenahan struktur teknis website, hierarki heading H1–H6, kecepatan halaman, dan schema data agar mudah dipahami mesin pencari.', 'archondigital-theme' ),
		'benefit'  => __( 'Memastikan fondasi teknis website layak diindeks dengan benar tanpa trik manipulatif.', 'archondigital-theme' ),
		'timeline' => __( 'Estimasi 5–10 hari kerja', 'archondigital-theme' ),
		'scope'    => array(
			__( 'Audit struktur heading, breadcrumb, dan internal linking', 'archondigital-theme' ),
			__( 'Optimasi Core Web Vitals, aset gambar, dan caching', 'archondigital-theme' ),
			__( 'Konfigurasi metadata artikel dan struktur migrasi URL', 'archondigital-theme' ),
		),
	),
	array(
		'number'   => '06',
		'id'       => 'vps-server',
		'title'    => __( 'VPS & Server Management', 'archondigital-theme' ),
		'summary'  => __( 'Penyiapan, pengamanan, dan pemeliharaan VPS Linux untuk WordPress maupun aplikasi web agar stabil dan terpantau.', 'archondigital-theme' ),
		'benefit'  => __( 'Mengurangi risiko downtime dan kesalahan konfigurasi server saat trafik atau kebutuhan sistem meningkat.', 'archondigital-theme' ),
		'timeline' => __( 'Setup awal 2–5 hari kerja / berkala', 'archondigital-theme' ),
		'scope'    => array(
			__( 'Setup web server, PHP, database, dan SSL otomatis', 'archondigital-theme' ),
			__( 'Konfigurasi firewall dasar, hardening SSH, dan backup terjadwal', 'archondigital-theme' ),
			__( 'Pemantauan penggunaan resource dan pembaruan sistem', 'archondigital-theme' ),
		),
	),
	array(
		'number'   => '07',
		'id'       => 'digital-automation',
		'title'    => __( 'Digital Automation', 'archondigital-theme' ),
		'summary'  => __( 'Penghubungan alur kerja antar formulir, notifikasi email/WhatsApp, webhook, dan sinkronisasi data operasional bisnis.', 'archondigital-theme' ),
		'benefit'  => __( 'Memangkas input manual berulang sehingga tim fokus pada pekerjaan inti.', 'archondigital-theme' ),
		'timeline' => __( 'Estimasi 5–14 hari kerja', 'archondigital-theme' ),
		'scope'    => array(
			__( 'Pemetaan alur pemicu (trigger) dan aksi otomatis', 'archondigital-theme' ),
			__( 'Integrasi webhook atau API antar layanan web', 'archondigital-theme' ),
			__( 'Pengujian skenario gagal dan dokumentasi alur', 'archondigital-theme' ),
		),
	),
);
?>
<!-- wp:group {"align":"full","className":"ad-section-compact","style":{"border":{"bottom":{"color":"var:preset|color|border","width":"1px"}}},"backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section-compact has-surface-background-color has-background" style="border-bottom-color:var(--wp--preset--color--border);border-bottom-width:1px">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<nav class="ad-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-theme' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-theme' ); ?></a>
			<span aria-hidden="true">/</span>
			<span><?php echo esc_html__( 'Layanan', 'archondigital-theme' ); ?></span>
		</nav>
		<!-- /wp:html -->

		<!-- wp:heading {"level":1,"style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
		<h1 class="wp-block-heading" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Layanan Pengembangan Web & Solusi Teknologi', 'archondigital-theme' ); ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"textColor":"slate","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|40"}}}} -->
		<p class="has-slate-color has-text-color" style="margin-bottom:var(--wp--preset--spacing--40)"><?php echo esc_html__( 'Tujuh layanan terfokus untuk membangun, mengamankan, dan mengotomasi infrastruktur digital bisnis dan UMKM.', 'archondigital-theme' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:html -->
		<div class="ad-filter-bar" aria-label="<?php echo esc_attr__( 'Navigasi cepat kategori layanan', 'archondigital-theme' ); ?>">
			<?php foreach ( $services as $service ) : ?>
				<a class="ad-filter-btn" href="#<?php echo esc_attr( $service['id'] ); ?>"><?php echo esc_html( $service['number'] . ' · ' . $service['title'] ); ?></a>
			<?php endforeach; ?>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-background-color has-background">
	<!-- wp:group {"className":"ad-container-wide","style":{"spacing":{"blockGap":"var:preset|spacing|40"}},"layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div style="display:flex;flex-direction:column;gap:24px;">
			<?php foreach ( $services as $service ) : ?>
				<section id="<?php echo esc_attr( $service['id'] ); ?>" class="ad-card" style="padding:32px;scroll-margin-top:96px;">
					<div class="ad-grid-2" style="align-items:start;">
						<div>
							<p class="ad-mono-meta" style="margin:0 0 8px;"><?php echo esc_html( $service['number'] . ' · ' . $service['timeline'] ); ?></p>
							<h2 style="margin:0 0 12px;font-size:1.5rem;color:var(--ad-navy);"><?php echo esc_html( $service['title'] ); ?></h2>
							<p style="margin:0 0 14px;color:var(--ad-slate);"><?php echo esc_html( $service['summary'] ); ?></p>
							<p style="margin:0;font-size:0.9375rem;color:var(--ad-navy);"><strong><?php echo esc_html__( 'Manfaat utama:', 'archondigital-theme' ); ?></strong> <?php echo esc_html( $service['benefit'] ); ?></p>
						</div>
						<div style="background:var(--ad-surface);border:1px solid var(--ad-border);border-radius:8px;padding:20px;">
							<h3 style="margin:0 0 12px;font-size:0.9375rem;color:var(--ad-navy);"><?php echo esc_html__( 'Ruang Lingkup Pekerjaan', 'archondigital-theme' ); ?></h3>
							<ul style="margin:0 0 20px;padding-left:18px;color:var(--ad-slate);display:flex;flex-direction:column;gap:8px;">
								<?php foreach ( $service['scope'] as $item ) : ?>
									<li><?php echo esc_html( $item ); ?></li>
								<?php endforeach; ?>
							</ul>
							<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( home_url( '/client-brief/' ) ); ?>"><?php echo esc_html__( 'Konsultasikan Layanan Ini', 'archondigital-theme' ); ?></a>
						</div>
					</div>
				</section>
			<?php endforeach; ?>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"archondigital-theme/faq-accordion"} /-->
<!-- wp:pattern {"slug":"archondigital-theme/cta-closing"} /-->
