<?php
/**
 * Title: Preview Produk Digital (WooCommerce Ready)
 * Slug: archondigital-theme/products-preview
 * Categories: archondigital
 * Description: Pratinjau 3 produk digital katalog acuan yang disiapkan untuk integrasi WooCommerce.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-surface-background-color has-background">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:group {"style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"bottom"}} -->
		<div class="wp-block-group" style="margin-bottom:var(--wp--preset--spacing--50)">
			<!-- wp:group {"layout":{"type":"default"}} -->
			<div class="wp-block-group">
				<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|10"}}}} -->
				<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--10)"><?php echo esc_html__( 'PRODUK DIGITAL (WOOCOMMERCE READY)', 'archondigital-theme' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:heading {"level":2,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
				<h2 class="wp-block-heading" style="margin-top:0;margin-bottom:0"><?php echo esc_html__( 'Katalog Template, Utilitas & Panduan Teknis', 'archondigital-theme' ); ?></h2>
				<!-- /wp:heading -->
			</div>
			<!-- /wp:group -->

			<!-- wp:paragraph {"style":{"spacing":{"margin":{"bottom":"0"}}}} -->
			<p style="margin-bottom:0"><a href="<?php echo esc_url( home_url( '/products/' ) ); ?>"><?php echo esc_html__( 'Lihat katalog produk →', 'archondigital-theme' ); ?></a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:columns {"style":{"spacing":{"blockGap":{"top":"var:preset|spacing|40","left":"var:preset|spacing|40"}}}} -->
		<div class="wp-block-columns">
			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:paragraph {"fontSize":"caption","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|20"}}}} -->
					<p class="has-caption-font-size" style="margin-bottom:var(--wp--preset--spacing--20)"><span class="ad-badge ad-badge-neutral"><?php echo esc_html__( 'Template WordPress', 'archondigital-theme' ); ?></span></p>
					<!-- /wp:paragraph -->

					<!-- wp:heading {"level":3,"fontSize":"large","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
					<h3 class="wp-block-heading has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Archon FSE Business Starter Theme', 'archondigital-theme' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"slate","fontSize":"small"} -->
					<p class="has-slate-color has-text-color has-small-font-size"><?php echo esc_html__( 'Paket block patterns dan tema WordPress ringan yang dirancang khusus untuk profil usaha UMKM dengan struktur Gutenberg native.', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
					<p class="ad-mono-meta" style="margin-bottom:0"><?php echo esc_html__( 'Rp [Harga Acuan Single]', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:paragraph {"fontSize":"caption","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|20"}}}} -->
					<p class="has-caption-font-size" style="margin-bottom:var(--wp--preset--spacing--20)"><span class="ad-badge ad-badge-neutral"><?php echo esc_html__( 'Panduan Teknis', 'archondigital-theme' ); ?></span></p>
					<!-- /wp:paragraph -->

					<!-- wp:heading {"level":3,"fontSize":"large","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
					<h3 class="wp-block-heading has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Panduan & Skrip Setup VPS WordPress', 'archondigital-theme' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"slate","fontSize":"small"} -->
					<p class="has-slate-color has-text-color has-small-font-size"><?php echo esc_html__( 'Dokumentasi terstruktur dan skrip konfigurasi awal Nginx, PHP-FPM, firewall, dan backup otomatis untuk deployment WordPress.', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
					<p class="ad-mono-meta" style="margin-bottom:0"><?php echo esc_html__( 'Rp [Harga Acuan Personal]', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:paragraph {"fontSize":"caption","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|20"}}}} -->
					<p class="has-caption-font-size" style="margin-bottom:var(--wp--preset--spacing--20)"><span class="ad-badge ad-badge-neutral"><?php echo esc_html__( 'Otomasi', 'archondigital-theme' ); ?></span></p>
					<!-- /wp:paragraph -->

					<!-- wp:heading {"level":3,"fontSize":"large","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
					<h3 class="wp-block-heading has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Formulir ke Notifikasi Webhook Kit', 'archondigital-theme' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"slate","fontSize":"small"} -->
					<p class="has-slate-color has-text-color has-small-font-size"><?php echo esc_html__( 'Pola integrasi ringan untuk meneruskan data formulir website ke endpoint notifikasi tim maupun pencatatan spreadsheet.', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
					<p class="ad-mono-meta" style="margin-bottom:0"><?php echo esc_html__( 'Rp [Harga Acuan Single]', 'archondigital-theme' ); ?></p>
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
