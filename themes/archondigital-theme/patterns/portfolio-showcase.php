<?php
/**
 * Title: Halaman Portfolio Showcase (Demo Konsep)
 * Slug: archondigital-theme/portfolio-showcase
 * Categories: archondigital-pages
 * Description: Etalase konsep desain dan demonstrasi internal dengan label eksplisit Demo Konsep, filter multi-kategori, dan modal detail aksesibel.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$pricing_url = function_exists( 'ArchonDigital\\Theme\\get_pricing_url' )
	? \ArchonDigital\Theme\get_pricing_url()
	: home_url( '/pricing/' );

$client_brief_url = function_exists( 'ArchonDigital\\Theme\\resolve_page_url' )
	? \ArchonDigital\Theme\resolve_page_url( 'client-brief', '/client-brief/' )
	: home_url( '/client-brief/' );

$wa_general = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
	? \ArchonDigital\Theme\get_whatsapp_consultation_url(
		__( 'Halo ArchonDigital, saya ingin konsultasi mengenai konsep website seperti pada halaman Portfolio.', 'archondigital-theme' )
	)
	: 'https://wa.me/6285159117451';

$icon_code    = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'code', 22 ) : '';
$icon_devices = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'devices', 22 ) : '';
$icon_layers  = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'layers', 22 ) : '';
$icon_play    = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'play-circle', 22 ) : '';
$icon_check   = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'check-circle', 22 ) : '';
$icon_arrow   = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'arrow-right', 18 ) : '';
$icon_doc     = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'file-text', 18 ) : '';

$items       = array();
$using_cpt   = false;

if ( post_type_exists( 'ad_portfolio' ) ) {
	$cpt_posts = get_posts(
		array(
			'post_type'      => 'ad_portfolio',
			'post_status'    => 'publish',
			'posts_per_page' => 12,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	foreach ( $cpt_posts as $post_obj ) {
		if ( ! $post_obj instanceof \WP_Post ) {
			continue;
		}
		$thumb_url = get_the_post_thumbnail_url( $post_obj->ID, 'archondigital-card' );
		if ( ! is_string( $thumb_url ) || '' === $thumb_url ) {
			$thumb_url = get_theme_file_uri( 'assets/images/demo-corporate-mockup.jpg' );
		}

		$terms    = get_the_terms( $post_obj->ID, 'ad_portfolio_category' );
		$cat_name = is_array( $terms ) && ! empty( $terms ) && $terms[0] instanceof \WP_Term
			? $terms[0]->name
			: __( 'Custom Web', 'archondigital-theme' );
		$cat_slug = sanitize_title( $cat_name );

		$items[] = array(
			'id'         => 'cpt-' . $post_obj->ID,
			'title'      => get_the_title( $post_obj ),
			'label'      => __( 'Proyek', 'archondigital-theme' ),
			'cat_label'  => $cat_name,
			'filter_key' => $cat_slug,
			'year'       => get_the_date( 'Y', $post_obj ),
			'summary'    => wp_trim_words( wp_strip_all_tags( get_the_excerpt( $post_obj ) ), 24 ),
			'note'       => wp_strip_all_tags( get_the_excerpt( $post_obj ) ),
			'stack'      => __( 'WordPress Native · ArchonDigital Theme', 'archondigital-theme' ),
			'image'      => $thumb_url,
			'hl1_title'  => __( 'WordPress FSE', 'archondigital-theme' ),
			'hl1_sub'    => __( 'Struktur Block Theme', 'archondigital-theme' ),
			'hl2_title'  => __( 'Mobile & Desktop', 'archondigital-theme' ),
			'hl2_sub'    => __( 'Tata Letak Responsif', 'archondigital-theme' ),
			'highlights' => array(
				__( 'Dibangun di atas arsitektur WordPress native', 'archondigital-theme' ),
				__( 'Mendukung tampilan desktop, tablet, dan seluler', 'archondigital-theme' ),
			),
			'permalink'  => get_permalink( $post_obj ),
		);
	}

	if ( ! empty( $items ) ) {
		$using_cpt = true;
	}
}

if ( empty( $items ) ) {
	$items = array(
		array(
			'id'         => 'demo-kopi-nusantara',
			'title'      => 'Kopi Nusantara Roastery',
			'label'      => __( 'Demo Konsep', 'archondigital-theme' ),
			'cat_label'  => __( 'E-Commerce', 'archondigital-theme' ),
			'filter_key' => 'e-commerce umkm',
			'year'       => '2025',
			'summary'    => __( 'Konsep platform e-commerce specialty coffee dengan alur katalog produk, pilihan varian kemasan, dan integrasi pembayaran online berbasis WooCommerce.', 'archondigital-theme' ),
			'note'       => __( 'Contoh desain konsep toko online kopi spesialti untuk menampilkan pemisahan katalog produk, keranjang belanja, dan checkout yang mudah digunakan di seluler.', 'archondigital-theme' ),
			'stack'      => 'WordPress Block Theme · WooCommerce · Midtrans Ready',
			'image'      => get_theme_file_uri( 'assets/images/demo-ecommerce-mockup.jpg' ),
			'hl1_title'  => __( 'WooCommerce Catalog', 'archondigital-theme' ),
			'hl1_sub'    => __( 'Varian & Manajemen Stok', 'archondigital-theme' ),
			'hl2_title'  => __( 'Alur Checkout', 'archondigital-theme' ),
			'hl2_sub'    => __( 'Siap Gateway Pembayaran', 'archondigital-theme' ),
			'highlights' => array(
				__( 'Katalog produk dengan kategori dan pilihan variasi kemasan biji kopi', 'archondigital-theme' ),
				__( 'Halaman detail produk yang jelas dengan rincian spesifikasi rasa dan stok', 'archondigital-theme' ),
				__( 'Keranjang belanja serta checkout responsif siap integrasi Midtrans', 'archondigital-theme' ),
			),
			'permalink'  => '',
		),
		array(
			'id'         => 'demo-sinar-logistik',
			'title'      => 'PT Sinar Logistik Global',
			'label'      => __( 'Demo Konsep', 'archondigital-theme' ),
			'cat_label'  => __( 'Company Profile', 'archondigital-theme' ),
			'filter_key' => 'company-profile custom-web',
			'year'       => '2025',
			'summary'    => __( 'Konsep portal korporat B2B dengan simulasi antarmuka pelacakan pengiriman, formulir permintaan penawaran armada, dan profil layanan perusahaan.', 'archondigital-theme' ),
			'note'       => __( 'Contoh desain untuk perusahaan B2B dan logistik yang membutuhkan struktur halaman formal, tabel layanan jelas, serta akses formulir permintaan penawaran.', 'archondigital-theme' ),
			'stack'      => 'WordPress Block Theme · Custom UI Concept · Gutenberg Native',
			'image'      => get_theme_file_uri( 'assets/images/demo-corporate-mockup.jpg' ),
			'hl1_title'  => __( 'Arsitektur B2B', 'archondigital-theme' ),
			'hl1_sub'    => __( 'Struktur Multi-Halaman', 'archondigital-theme' ),
			'hl2_title'  => __( 'Mobile & Desktop', 'archondigital-theme' ),
			'hl2_sub'    => __( 'Tata Letak Responsif', 'archondigital-theme' ),
			'highlights' => array(
				__( 'Hierarki halaman profil perusahaan, layanan armada, dan kontak cabang resmi', 'archondigital-theme' ),
				__( 'Simulasi antarmuka pelacakan status pengiriman berbasis komponen terstruktur', 'archondigital-theme' ),
				__( 'Mudah disunting tim internal melalui editor Gutenberg native', 'archondigital-theme' ),
			),
			'permalink'  => '',
		),
		array(
			'id'         => 'demo-warung-sambal',
			'title'      => 'Warung Sambal Makmur',
			'label'      => __( 'Demo Konsep', 'archondigital-theme' ),
			'cat_label'  => __( 'UMKM', 'archondigital-theme' ),
			'filter_key' => 'umkm',
			'year'       => '2024',
			'summary'    => __( 'Konsep website katalog menu digital & pemesanan langsung via WhatsApp untuk pelaku usaha kuliner lokal, dilengkapi daftar lokasi cabang.', 'archondigital-theme' ),
			'note'       => __( 'Contoh desain landing page UMKM kuliner yang dirancang ringkas agar pelanggan dapat melihat menu, harga, dan memesan langsung melalui WhatsApp.', 'archondigital-theme' ),
			'stack'      => 'WordPress FSE · Menu Catalog Concept · WhatsApp Direct Order',
			'image'      => get_theme_file_uri( 'assets/images/demo-umkm-mockup.jpg' ),
			'hl1_title'  => __( 'Katalog Menu Digital', 'archondigital-theme' ),
			'hl1_sub'    => __( 'Struktur Mobile-First', 'archondigital-theme' ),
			'hl2_title'  => __( 'Order WhatsApp', 'archondigital-theme' ),
			'hl2_sub'    => __( 'Integrasi CTA Langsung', 'archondigital-theme' ),
			'highlights' => array(
				__( 'Daftar menu bergambar dengan kategori makanan, minuman, dan paket', 'archondigital-theme' ),
				__( 'Tombol pemesanan langsung menuju WhatsApp resmi pemilik usaha', 'archondigital-theme' ),
				__( 'Informasi jam buka dan peta cabang yang mudah diakses di ponsel', 'archondigital-theme' ),
			),
			'permalink'  => '',
		),
		array(
			'id'         => 'demo-natura-clinic',
			'title'      => 'Natura Skin Clinic',
			'label'      => __( 'Demo Konsep', 'archondigital-theme' ),
			'cat_label'  => __( 'Custom Web', 'archondigital-theme' ),
			'filter_key' => 'custom-web umkm',
			'year'       => '2024',
			'summary'    => __( 'Konsep aplikasi web klinik perawatan kulit dengan tampilan jadwal dokter, katalog layanan perawatan interaktif, dan alur reservasi online.', 'archondigital-theme' ),
			'note'       => __( 'Contoh desain antarmuka web klinik kesehatan dan estetika untuk menata informasi jadwal praktik, jenis perawatan, dan alur pendaftaran pasien.', 'archondigital-theme' ),
			'stack'      => 'WordPress Custom Module Concept · Booking UI · Responsive Design',
			'image'      => get_theme_file_uri( 'assets/images/demo-clinic-mockup.jpg' ),
			'hl1_title'  => __( 'Jadwal & Reservasi', 'archondigital-theme' ),
			'hl1_sub'    => __( 'Alur Pendaftaran Terstruktur', 'archondigital-theme' ),
			'hl2_title'  => __( 'Katalog Layanan', 'archondigital-theme' ),
			'hl2_sub'    => __( 'Informasi Perawatan Jelas', 'archondigital-theme' ),
			'highlights' => array(
				__( 'Antarmuka pemilihan kategori perawatan dan profil dokter spesialis', 'archondigital-theme' ),
				__( 'Formulir reservasi konsultasi dengan konfirmasi via WhatsApp/email', 'archondigital-theme' ),
				__( 'Tipografi dan warna tenang yang mendukung keterbacaan pasien', 'archondigital-theme' ),
			),
			'permalink'  => '',
		),
	);
}

$filter_tabs = array(
	array(
		'key'   => 'Semua',
		'label' => __( 'Semua', 'archondigital-theme' ),
	),
	array(
		'key'   => 'umkm',
		'label' => __( 'UMKM', 'archondigital-theme' ),
	),
	array(
		'key'   => 'company-profile',
		'label' => __( 'Company Profile', 'archondigital-theme' ),
	),
	array(
		'key'   => 'e-commerce',
		'label' => __( 'E-Commerce', 'archondigital-theme' ),
	),
	array(
		'key'   => 'custom-web',
		'label' => __( 'Custom Web', 'archondigital-theme' ),
	),
);

$total_items = count( $items );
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

		<div style="max-width:780px;">
			<div class="ad-kicker-chip ad-kicker-chip--light" style="margin-bottom:18px;">
				<span><?php echo $using_cpt ? esc_html__( 'Arsip Portfolio', 'archondigital-theme' ) : esc_html__( 'Konsep & Demonstrasi', 'archondigital-theme' ); ?></span>
			</div>

			<h1 class="ad-section-title" style="font-size:clamp(2rem,3.6vw,3rem);margin-top:0;margin-bottom:16px;">
				<?php echo esc_html__( 'Eksplorasi Konsep & Demonstrasi Desain', 'archondigital-theme' ); ?>
			</h1>

			<p class="ad-section-lead" style="max-width:700px;margin-bottom:28px;">
				<?php echo esc_html__( 'Kumpulan rancangan antarmuka dan demonstrasi arsitektur website yang dapat disesuaikan dengan identitas serta alur kerja bisnis Anda.', 'archondigital-theme' ); ?>
			</p>
		</div>

		<?php if ( ! $using_cpt ) : ?>
			<div class="ad-alert ad-alert-info" style="margin-bottom:28px;">
				<strong><?php echo esc_html__( 'Transparansi Status Proyek:', 'archondigital-theme' ); ?></strong>
				<?php echo esc_html__( 'Seluruh contoh desain yang ditampilkan di bawah merupakan rancangan internal dan demonstrasi antarmuka berlabel Demo Konsep, bukan klaim proyek klien.', 'archondigital-theme' ); ?>
			</div>
		<?php endif; ?>

		<div class="ad-grid-3">
			<div class="ad-card" style="padding:20px 24px;display:flex;align-items:center;gap:16px;">
				<div class="ad-icon-well ad-icon-well--surface" aria-hidden="true">
					<?php echo $icon_code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				</div>
				<div>
					<div style="font-family:var(--wp--preset--font-family--manrope);font-size:1.125rem;font-weight:700;color:var(--ad-ink);"><?php echo esc_html__( 'WordPress Native', 'archondigital-theme' ); ?></div>
					<div style="font-size:0.8125rem;color:var(--ad-muted);"><?php echo esc_html__( 'Block Theme & FSE', 'archondigital-theme' ); ?></div>
				</div>
			</div>

			<div class="ad-card" style="padding:20px 24px;display:flex;align-items:center;gap:16px;">
				<div class="ad-icon-well ad-icon-well--surface" aria-hidden="true">
					<?php echo $icon_devices; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				</div>
				<div>
					<div style="font-family:var(--wp--preset--font-family--manrope);font-size:1.125rem;font-weight:700;color:var(--ad-ink);"><?php echo esc_html__( 'Responsif Multi-Layar', 'archondigital-theme' ); ?></div>
					<div style="font-size:0.8125rem;color:var(--ad-muted);"><?php echo esc_html__( 'Desktop, Tablet & Mobile', 'archondigital-theme' ); ?></div>
				</div>
			</div>

			<div class="ad-card" style="padding:20px 24px;display:flex;align-items:center;gap:16px;">
				<div class="ad-icon-well ad-icon-well--surface" aria-hidden="true">
					<?php echo $icon_layers; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				</div>
				<div>
					<div style="font-family:var(--wp--preset--font-family--manrope);font-size:1.125rem;font-weight:700;color:var(--ad-ink);"><?php echo $using_cpt ? esc_html__( 'Proyek Terverifikasi', 'archondigital-theme' ) : esc_html__( 'Demo Konsep', 'archondigital-theme' ); ?></div>
					<div style="font-size:0.8125rem;color:var(--ad-muted);"><?php echo esc_html__( 'Siap Diadaptasi Kustom', 'archondigital-theme' ); ?></div>
				</div>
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
		<div data-ad-portfolio>
			<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;margin-bottom:32px;">
				<div class="ad-filter-bar" role="group" aria-label="<?php echo esc_attr__( 'Filter kategori portfolio', 'archondigital-theme' ); ?>">
					<?php foreach ( $filter_tabs as $index => $tab ) : ?>
						<button
							type="button"
							class="ad-filter-btn"
							data-ad-filter="<?php echo esc_attr( $tab['key'] ); ?>"
							aria-pressed="<?php echo esc_attr( 0 === $index ? 'true' : 'false' ); ?>"
						><?php echo esc_html( $tab['label'] ); ?></button>
					<?php endforeach; ?>
				</div>

				<p
					style="margin:0;font-size:0.875rem;color:var(--ad-muted);"
					data-ad-portfolio-count
					data-label-template="<?php echo esc_attr__( 'Menampilkan %d konsep desain', 'archondigital-theme' ); ?>"
				>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: portfolio card count */
							__( 'Menampilkan %d konsep desain', 'archondigital-theme' ),
							$total_items
						)
					);
					?>
				</p>
			</div>

			<div class="ad-grid-2">
				<?php foreach ( $items as $item ) : ?>
					<?php
					$wa_item = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
						? \ArchonDigital\Theme\get_whatsapp_consultation_url(
							sprintf(
								/* translators: %s: portfolio concept title */
								__( 'Halo ArchonDigital, saya tertarik berdiskusi mengenai konsep website serupa %s.', 'archondigital-theme' ),
								$item['title']
							)
						)
						: $wa_general;
					?>
					<article class="ad-card ad-card--hoverable ad-portfolio-card" data-ad-category="<?php echo esc_attr( $item['filter_key'] ); ?>">
						<div class="ad-portfolio-card__media">
							<div class="ad-card-media-4x3">
								<img
									src="<?php echo esc_url( $item['image'] ); ?>"
									alt="<?php echo esc_attr( $item['label'] . ' — ' . $item['title'] ); ?>"
									loading="lazy"
								/>
							</div>
							<span class="ad-portfolio-card__badge-tl"><?php echo esc_html( $item['label'] . ' · ' . $item['cat_label'] ); ?></span>
							<span class="ad-portfolio-card__badge-tr ad-tabular"><?php echo esc_html( $item['year'] ); ?></span>
						</div>

						<div class="ad-portfolio-card__body">
							<div>
								<h2 style="margin:0 0 10px;font-size:1.3125rem;font-weight:700;color:var(--ad-ink);"><?php echo esc_html( $item['title'] ); ?></h2>
								<p style="margin:0 0 18px;font-size:0.9375rem;line-height:1.6;color:var(--ad-slate);"><?php echo esc_html( $item['summary'] ); ?></p>

								<div class="ad-portfolio-highlights">
									<div class="ad-portfolio-highlight-box">
										<strong><?php echo esc_html( $item['hl1_title'] ); ?></strong>
										<span><?php echo esc_html( $item['hl1_sub'] ); ?></span>
									</div>
									<div class="ad-portfolio-highlight-box">
										<strong><?php echo esc_html( $item['hl2_title'] ); ?></strong>
										<span><?php echo esc_html( $item['hl2_sub'] ); ?></span>
									</div>
								</div>
							</div>

							<div class="ad-portfolio-card__actions">
								<?php if ( ! empty( $item['permalink'] ) ) : ?>
									<a class="ad-btn ad-btn-cyan" href="<?php echo esc_url( $item['permalink'] ); ?>">
										<span><?php echo esc_html__( 'Lihat Detail Proyek', 'archondigital-theme' ); ?></span>
										<?php echo $icon_doc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
									</a>
								<?php else : ?>
									<button
										type="button"
										class="ad-btn ad-btn-cyan"
										data-ad-modal-open
										data-label="<?php echo esc_attr( $item['label'] ); ?>"
										data-category="<?php echo esc_attr( $item['cat_label'] ); ?>"
										data-title="<?php echo esc_attr( $item['title'] ); ?>"
										data-note="<?php echo esc_attr( $item['note'] ); ?>"
										data-stack="<?php echo esc_attr( $item['stack'] ); ?>"
										data-image="<?php echo esc_attr( $item['image'] ); ?>"
										data-highlights="<?php echo esc_attr( implode( '|', $item['highlights'] ) ); ?>"
									>
										<span><?php echo esc_html__( 'Lihat Detail Konsep', 'archondigital-theme' ); ?></span>
										<?php echo $icon_doc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
									</button>
								<?php endif; ?>

								<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( $wa_item ); ?>" target="_blank" rel="noopener noreferrer">
									<span><?php echo esc_html__( 'Konsultasi Konsep Serupa', 'archondigital-theme' ); ?></span>
								</a>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<div data-ad-empty hidden class="ad-card" style="padding:36px;text-align:center;margin-top:24px;">
				<p style="margin:0 0 16px;color:var(--ad-slate);"><?php echo esc_html__( 'Belum ada contoh Demo Konsep untuk kategori yang dipilih.', 'archondigital-theme' ); ?></p>
				<button type="button" class="ad-btn ad-btn-primary" data-ad-filter-reset><?php echo esc_html__( 'Tampilkan Semua', 'archondigital-theme' ); ?></button>
			</div>

			<div id="ad-portfolio-modal" class="ad-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="ad-portfolio-modal-title" hidden>
				<div class="ad-modal-dialog">
					<div class="ad-modal-header">
						<div style="display:flex;align-items:center;gap:8px;">
							<span class="ad-badge ad-badge-info" data-ad-m-label><?php echo esc_html__( 'Demo Konsep', 'archondigital-theme' ); ?></span>
							<span style="font-size:0.8125rem;color:var(--ad-muted);" data-ad-m-cat></span>
						</div>
						<button type="button" class="ad-modal-close" data-ad-modal-close aria-label="<?php echo esc_attr__( 'Tutup detail konsep', 'archondigital-theme' ); ?>">&times;</button>
					</div>
					<div style="padding:24px;">
						<div class="ad-hero-media-16x9" style="margin-bottom:20px;">
							<img src="" alt="" data-ad-m-img />
						</div>
						<h2 id="ad-portfolio-modal-title" data-ad-m-title style="margin:0 0 10px;font-size:1.375rem;color:var(--ad-navy);"></h2>
						<p data-ad-m-note style="margin:0 0 14px;color:var(--ad-slate);line-height:1.6;"></p>
						<p class="ad-mono-meta" data-ad-m-stack style="margin:0 0 18px;"></p>
						<h3 style="margin:0 0 10px;font-size:1rem;color:var(--ad-navy);"><?php echo esc_html__( 'Sorotan Arsitektur Konsep', 'archondigital-theme' ); ?></h3>
						<ul data-ad-m-highlights style="margin:0 0 24px;padding-left:20px;color:var(--ad-slate);display:flex;flex-direction:column;gap:8px;line-height:1.55;"></ul>
						<div style="display:flex;flex-wrap:wrap;gap:12px;">
							<a class="ad-btn ad-btn-cyan" href="<?php echo esc_url( $client_brief_url ); ?>"><?php echo esc_html__( 'Isi Client Brief Proyek', 'archondigital-theme' ); ?></a>
							<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( $wa_general ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Tanya via WhatsApp', 'archondigital-theme' ); ?></a>
						</div>
					</div>
				</div>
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
		<div class="ad-section-header" style="max-width:680px;">
			<div class="ad-kicker-chip ad-kicker-chip--dark" style="align-self:flex-start;">
				<span><?php echo esc_html__( 'Standar Rekayasa', 'archondigital-theme' ); ?></span>
			</div>
			<h2 class="ad-section-title ad-section-title--dark"><?php echo esc_html__( 'Komitmen Kualitas & Transparansi', 'archondigital-theme' ); ?></h2>
			<p class="ad-section-lead ad-section-lead--dark"><?php echo esc_html__( 'Setiap proyek dibangun dengan prinsip keterbukaan biaya, kejelasan ruang lingkup, serta kepemilikan aset digital sepenuhnya di tangan Anda.', 'archondigital-theme' ); ?></p>
		</div>

		<div class="ad-grid-3">
			<div class="ad-card-dark" style="padding:28px;display:flex;flex-direction:column;gap:14px;">
				<div class="ad-icon-well ad-icon-well--dark" aria-hidden="true">
					<?php echo $icon_code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				</div>
				<h3 style="margin:0;font-size:1.1875rem;color:var(--ad-white);"><?php echo esc_html__( '100% Kode Milik Anda', 'archondigital-theme' ); ?></h3>
				<p style="margin:0;font-size:0.9375rem;line-height:1.6;color:var(--ad-on-dark-secondary);"><?php echo esc_html__( 'Seluruh source code theme, konten, dan aset desain diserahkan penuh kepada Anda tanpa ketergantungan vendor.', 'archondigital-theme' ); ?></p>
			</div>

			<div class="ad-card-dark" style="padding:28px;display:flex;flex-direction:column;gap:14px;">
				<div class="ad-icon-well ad-icon-well--dark" aria-hidden="true">
					<?php echo $icon_play; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				</div>
				<h3 style="margin:0;font-size:1.1875rem;color:var(--ad-white);"><?php echo esc_html__( 'Panduan Pengelolaan Mandiri', 'archondigital-theme' ); ?></h3>
				<p style="margin:0;font-size:0.9375rem;line-height:1.6;color:var(--ad-on-dark-secondary);"><?php echo esc_html__( 'Tim Anda mendapatkan panduan langkah-demi-langkah berbahasa Indonesia untuk mengelola halaman, artikel, dan katalog produk secara mandiri.', 'archondigital-theme' ); ?></p>
			</div>

			<div class="ad-card-dark" style="padding:28px;display:flex;flex-direction:column;gap:14px;">
				<div class="ad-icon-well ad-icon-well--dark" aria-hidden="true">
					<?php echo $icon_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				</div>
				<h3 style="margin:0;font-size:1.1875rem;color:var(--ad-white);"><?php echo esc_html__( 'Pengujian Pra-Rilis Menyeluruh', 'archondigital-theme' ); ?></h3>
				<p style="margin:0;font-size:0.9375rem;line-height:1.6;color:var(--ad-on-dark-secondary);"><?php echo esc_html__( 'Setiap website diuji tata letak responsif, struktur semantik, navigasi, dan alur transaksi sebelum resmi dipublikasikan.', 'archondigital-theme' ); ?></p>
			</div>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-surface-background-color has-background">
	<!-- wp:group {"className":"ad-container-narrow","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-narrow">
		<!-- wp:html -->
		<div class="ad-card" style="padding:40px 28px;text-align:center;">
			<div class="ad-kicker-chip ad-kicker-chip--light" style="margin-bottom:18px;">
				<span><?php echo esc_html__( 'Mulai Transformasi Digital', 'archondigital-theme' ); ?></span>
			</div>
			<h2 class="ad-section-title" style="margin:0 auto 14px;max-width:620px;"><?php echo esc_html__( 'Ingin Website Seperti Ini untuk Bisnis Anda?', 'archondigital-theme' ); ?></h2>
			<p class="ad-section-lead" style="margin:0 auto 28px;max-width:580px;"><?php echo esc_html__( 'Diskusikan kebutuhan proyek Anda bersama tim ArchonDigital melalui WhatsApp atau lengkapi Client Brief untuk menerima estimasi ruang lingkup yang jelas.', 'archondigital-theme' ); ?></p>
			<div style="display:flex;flex-wrap:wrap;justify-content:center;gap:12px;">
				<a class="ad-btn ad-btn-cyan" href="<?php echo esc_url( $wa_general ); ?>" target="_blank" rel="noopener noreferrer">
					<span><?php echo esc_html__( 'Konsultasikan Proyek Gratis', 'archondigital-theme' ); ?></span>
					<?php echo $icon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				</a>
				<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( $client_brief_url ); ?>">
					<span><?php echo esc_html__( 'Isi Client Brief', 'archondigital-theme' ); ?></span>
				</a>
				<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( $pricing_url ); ?>">
					<span><?php echo esc_html__( 'Lihat Paket Harga', 'archondigital-theme' ); ?></span>
				</a>
			</div>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
