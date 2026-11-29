<?php
/**
 * Title: Services Overview Bento (7 Layanan)
 * Slug: archondigital-theme/services-overview
 * Categories: archondigital
 * Description: Ringkasan 7 kategori layanan ArchonDigital dalam tata letak bento asimetris.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-background-color has-background">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:group {"style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"bottom"}} -->
		<div class="wp-block-group" style="margin-bottom:var(--wp--preset--spacing--50)">
			<!-- wp:group {"style":{"layout":{"selfStretch":"fit"}},"layout":{"type":"default"}} -->
			<div class="wp-block-group">
				<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|10"}}}} -->
				<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--10)"><?php echo esc_html__( 'LAYANAN UTAMA', 'archondigital-theme' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:heading {"level":2,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
				<h2 class="wp-block-heading" style="margin-top:0;margin-bottom:0"><?php echo esc_html__( 'Tujuh Solusi Pengembangan & Infrastruktur Web', 'archondigital-theme' ); ?></h2>
				<!-- /wp:heading -->
			</div>
			<!-- /wp:group -->

			<!-- wp:paragraph {"style":{"spacing":{"margin":{"bottom":"0"}}}} -->
			<p style="margin-bottom:0"><a href="<?php echo esc_url( home_url( '/services/' ) ); ?>"><?php echo esc_html__( 'Lihat detail 7 layanan →', 'archondigital-theme' ); ?></a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:columns {"style":{"spacing":{"blockGap":{"top":"var:preset|spacing|40","left":"var:preset|spacing|40"},"margin":{"bottom":"var:preset|spacing|40"}}}} -->
		<div class="wp-block-columns" style="margin-bottom:var(--wp--preset--spacing--40)">
			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","right":"var:preset|spacing|40","bottom":"var:preset|spacing|50","left":"var:preset|spacing|40"}}},"backgroundColor":"surface","layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card has-surface-background-color has-background" style="padding-top:var(--wp--preset--spacing--50);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--50);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|20"}}}} -->
					<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--20)">01 · <?php echo esc_html__( 'Fokus UMKM', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:heading {"level":3,"style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
					<h3 class="wp-block-heading" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Website UMKM & Landing Page', 'archondigital-theme' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"slate","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|30"}}}} -->
					<p class="has-slate-color has-text-color" style="margin-bottom:var(--wp--preset--spacing--30)"><?php echo esc_html__( 'Halaman penawaran dan profil usaha yang cepat diakses, jelas menyampaikan produk, serta mudah dihubungkan ke WhatsApp atau formulir.', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:paragraph {"fontSize":"small","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
					<p class="has-small-font-size" style="margin-bottom:0"><a href="<?php echo esc_url( home_url( '/services/#umkm-landing' ) ); ?>"><?php echo esc_html__( 'Ruang lingkup & estimasi →', 'archondigital-theme' ); ?></a></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","right":"var:preset|spacing|40","bottom":"var:preset|spacing|50","left":"var:preset|spacing|40"}}},"backgroundColor":"surface","layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card has-surface-background-color has-background" style="padding-top:var(--wp--preset--spacing--50);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--50);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|20"}}}} -->
					<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--20)">04 · <?php echo esc_html__( 'Rekayasa Khusus', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:heading {"level":3,"style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
					<h3 class="wp-block-heading" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Sistem Web Custom', 'archondigital-theme' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"slate","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|30"}}}} -->
					<p class="has-slate-color has-text-color" style="margin-bottom:var(--wp--preset--spacing--30)"><?php echo esc_html__( 'Pengembangan sistem web, portal klien, atau modul plugin WordPress khusus yang mengikuti alur kerja internal bisnis Anda.', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:paragraph {"fontSize":"small","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
					<p class="has-small-font-size" style="margin-bottom:0"><a href="<?php echo esc_url( home_url( '/services/#custom-web' ) ); ?>"><?php echo esc_html__( 'Ruang lingkup & estimasi →', 'archondigital-theme' ); ?></a></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->
		</div>
		<!-- /wp:columns -->

		<!-- wp:columns {"style":{"spacing":{"blockGap":{"top":"var:preset|spacing|30","left":"var:preset|spacing|30"},"margin":{"bottom":"var:preset|spacing|30"}}}} -->
		<div class="wp-block-columns" style="margin-bottom:var(--wp--preset--spacing--30)">
			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|10"}}}} -->
					<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--10)">02</p>
					<!-- /wp:paragraph -->

					<!-- wp:heading {"level":3,"fontSize":"large","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
					<h3 class="wp-block-heading has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Company Profile', 'archondigital-theme' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"slate","fontSize":"small"} -->
					<p class="has-slate-color has-text-color has-small-font-size"><?php echo esc_html__( 'Website resmi perusahaan dengan tata letak editorial rapi dan panel editor Gutenberg yang mudah dirawat.', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:paragraph {"fontSize":"small","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
					<p class="has-small-font-size" style="margin-bottom:0"><a href="<?php echo esc_url( home_url( '/services/#company-profile' ) ); ?>"><?php echo esc_html__( 'Detail →', 'archondigital-theme' ); ?></a></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|10"}}}} -->
					<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--10)">03</p>
					<!-- /wp:paragraph -->

					<!-- wp:heading {"level":3,"fontSize":"large","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
					<h3 class="wp-block-heading has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Website E-Commerce', 'archondigital-theme' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"slate","fontSize":"small"} -->
					<p class="has-slate-color has-text-color has-small-font-size"><?php echo esc_html__( 'Toko online berbasis WooCommerce dengan katalog terstruktur, stok, ongkos kirim, dan checkout mobile-friendly.', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:paragraph {"fontSize":"small","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
					<p class="has-small-font-size" style="margin-bottom:0"><a href="<?php echo esc_url( home_url( '/services/#ecommerce' ) ); ?>"><?php echo esc_html__( 'Detail →', 'archondigital-theme' ); ?></a></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|10"}}}} -->
					<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--10)">05</p>
					<!-- /wp:paragraph -->

					<!-- wp:heading {"level":3,"fontSize":"large","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
					<h3 class="wp-block-heading has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'SEO Optimization', 'archondigital-theme' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"slate","fontSize":"small"} -->
					<p class="has-slate-color has-text-color has-small-font-size"><?php echo esc_html__( 'Pembenahan struktur teknis website, hierarki heading H1–H6, kecepatan halaman, dan schema data.', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:paragraph {"fontSize":"small","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
					<p class="has-small-font-size" style="margin-bottom:0"><a href="<?php echo esc_url( home_url( '/services/#seo-optimization' ) ); ?>"><?php echo esc_html__( 'Detail →', 'archondigital-theme' ); ?></a></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->
		</div>
		<!-- /wp:columns -->

		<!-- wp:columns {"style":{"spacing":{"blockGap":{"top":"var:preset|spacing|30","left":"var:preset|spacing|30"}}}} -->
		<div class="wp-block-columns">
			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|10"}}}} -->
					<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--10)">06</p>
					<!-- /wp:paragraph -->

					<!-- wp:heading {"level":3,"fontSize":"large","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
					<h3 class="wp-block-heading has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'VPS & Server Management', 'archondigital-theme' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"slate","fontSize":"small"} -->
					<p class="has-slate-color has-text-color has-small-font-size"><?php echo esc_html__( 'Penyiapan, pengamanan SSH/firewall, SSL otomatis, dan backup terjadwal pada VPS Linux.', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:paragraph {"fontSize":"small","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
					<p class="has-small-font-size" style="margin-bottom:0"><a href="<?php echo esc_url( home_url( '/services/#vps-server' ) ); ?>"><?php echo esc_html__( 'Detail →', 'archondigital-theme' ); ?></a></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|10"}}}} -->
					<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--10)">07</p>
					<!-- /wp:paragraph -->

					<!-- wp:heading {"level":3,"fontSize":"large","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
					<h3 class="wp-block-heading has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Digital Automation', 'archondigital-theme' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"slate","fontSize":"small"} -->
					<p class="has-slate-color has-text-color has-small-font-size"><?php echo esc_html__( 'Penghubungan alur kerja formulir, notifikasi email/WhatsApp, webhook, dan sinkronisasi data operasional.', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:paragraph {"fontSize":"small","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
					<p class="has-small-font-size" style="margin-bottom:0"><a href="<?php echo esc_url( home_url( '/services/#digital-automation' ) ); ?>"><?php echo esc_html__( 'Detail →', 'archondigital-theme' ); ?></a></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->
		</div>
		<!-- /wp:columns -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
