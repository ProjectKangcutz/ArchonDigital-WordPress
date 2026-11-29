<?php
/**
 * Title: Portfolio Preview (Demo & Concept)
 * Slug: archondigital-theme/portfolio-preview
 * Categories: archondigital
 * Description: Pratinjau 3 proyek internal dan demonstrasi dengan label eksplisit Demo / Concept.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$img_storefront = get_theme_file_uri( 'assets/images/demo-storefront.jpg' );
$img_workspace  = get_theme_file_uri( 'assets/images/hero-workspace.jpg' );
$img_server     = get_theme_file_uri( 'assets/images/demo-server.jpg' );
?>
<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-background-color has-background">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:group {"style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"bottom"}} -->
		<div class="wp-block-group" style="margin-bottom:var(--wp--preset--spacing--50)">
			<!-- wp:group {"layout":{"type":"default"}} -->
			<div class="wp-block-group">
				<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|10"}}}} -->
				<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--10)"><?php echo esc_html__( 'DEMONSTRASI & KONSEP INTERNAL', 'archondigital-theme' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:heading {"level":2,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
				<h2 class="wp-block-heading" style="margin-top:0;margin-bottom:0"><?php echo esc_html__( 'Rancangan Solusi yang Siap Diadaptasi', 'archondigital-theme' ); ?></h2>
				<!-- /wp:heading -->
			</div>
			<!-- /wp:group -->

			<!-- wp:paragraph {"style":{"spacing":{"margin":{"bottom":"0"}}}} -->
			<p style="margin-bottom:0"><a href="<?php echo esc_url( home_url( '/portfolio/' ) ); ?>"><?php echo esc_html__( 'Buka halaman Portfolio →', 'archondigital-theme' ); ?></a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:columns {"style":{"spacing":{"blockGap":{"top":"var:preset|spacing|40","left":"var:preset|spacing|40"}}}} -->
		<div class="wp-block-columns">
			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"0","right":"0","bottom":"0","left":"0"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card">
					<!-- wp:group {"className":"ad-card-media-4x3","layout":{"type":"default"}} -->
					<div class="wp-block-group ad-card-media-4x3">
						<!-- wp:image {"sizeSlug":"archondigital-card","linkDestination":"none"} -->
						<figure class="wp-block-image size-archondigital-card"><img src="<?php echo esc_url( $img_storefront ); ?>" alt="<?php echo esc_attr__( 'Demo etalase digital UMKM pangan', 'archondigital-theme' ); ?>" /></figure>
						<!-- /wp:image -->
					</div>
					<!-- /wp:group -->

					<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
					<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
						<!-- wp:paragraph {"fontSize":"caption","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|20"}}}} -->
						<p class="has-caption-font-size" style="margin-bottom:var(--wp--preset--spacing--20)"><span class="ad-badge ad-badge-info"><?php echo esc_html__( 'Demo', 'archondigital-theme' ); ?></span> <span class="has-muted-color">· <?php echo esc_html__( 'E-Commerce', 'archondigital-theme' ); ?></span></p>
						<!-- /wp:paragraph -->

						<!-- wp:heading {"level":3,"fontSize":"large","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
						<h3 class="wp-block-heading has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Etalase Digital & Pemesanan UMKM Pangan', 'archondigital-theme' ); ?></h3>
						<!-- /wp:heading -->

						<!-- wp:paragraph {"textColor":"slate","fontSize":"small"} -->
						<p class="has-slate-color has-text-color has-small-font-size"><?php echo esc_html__( 'Demonstrasi toko online ringan berbasis WordPress Block Theme dengan alur katalog produk cepat untuk pelaku UMKM.', 'archondigital-theme' ); ?></p>
						<!-- /wp:paragraph -->

						<!-- wp:paragraph {"fontSize":"caption","textColor":"muted","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
						<p class="has-muted-color has-text-color has-caption-font-size" style="margin-bottom:0">WordPress FSE · WooCommerce Ready · PHP 8.1</p>
						<!-- /wp:paragraph -->
					</div>
					<!-- /wp:group -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"0","right":"0","bottom":"0","left":"0"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card">
					<!-- wp:group {"className":"ad-card-media-4x3","layout":{"type":"default"}} -->
					<div class="wp-block-group ad-card-media-4x3">
						<!-- wp:image {"sizeSlug":"archondigital-card","linkDestination":"none"} -->
						<figure class="wp-block-image size-archondigital-card"><img src="<?php echo esc_url( $img_workspace ); ?>" alt="<?php echo esc_attr__( 'Konsep portal klien dan pelacakan proyek terintegrasi', 'archondigital-theme' ); ?>" /></figure>
						<!-- /wp:image -->
					</div>
					<!-- /wp:group -->

					<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
					<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
						<!-- wp:paragraph {"fontSize":"caption","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|20"}}}} -->
						<p class="has-caption-font-size" style="margin-bottom:var(--wp--preset--spacing--20)"><span class="ad-badge ad-badge-info"><?php echo esc_html__( 'Concept', 'archondigital-theme' ); ?></span> <span class="has-muted-color">· <?php echo esc_html__( 'Sistem Custom', 'archondigital-theme' ); ?></span></p>
						<!-- /wp:paragraph -->

						<!-- wp:heading {"level":3,"fontSize":"large","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
						<h3 class="wp-block-heading has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Portal Klien & Pelacakan Proyek Terintegrasi', 'archondigital-theme' ); ?></h3>
						<!-- /wp:heading -->

						<!-- wp:paragraph {"textColor":"slate","fontSize":"small"} -->
						<p class="has-slate-color has-text-color has-small-font-size"><?php echo esc_html__( 'Konsep arsitektur ruang kerja klien untuk memantau brief, status pengerjaan, invoice, dan komunikasi admin.', 'archondigital-theme' ); ?></p>
						<!-- /wp:paragraph -->

						<!-- wp:paragraph {"fontSize":"caption","textColor":"muted","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
						<p class="has-muted-color has-text-color has-caption-font-size" style="margin-bottom:0">Modular Plugin · REST Endpoint · MySQL</p>
						<!-- /wp:paragraph -->
					</div>
					<!-- /wp:group -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"0","right":"0","bottom":"0","left":"0"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group is-style-ad-card">
					<!-- wp:group {"className":"ad-card-media-4x3","layout":{"type":"default"}} -->
					<div class="wp-block-group ad-card-media-4x3">
						<!-- wp:image {"sizeSlug":"archondigital-card","linkDestination":"none"} -->
						<figure class="wp-block-image size-archondigital-card"><img src="<?php echo esc_url( $img_server ); ?>" alt="<?php echo esc_attr__( 'Konsep arsitektur deployment VPS dan otomasi backup', 'archondigital-theme' ); ?>" /></figure>
						<!-- /wp:image -->
					</div>
					<!-- /wp:group -->

					<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
					<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
						<!-- wp:paragraph {"fontSize":"caption","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|20"}}}} -->
						<p class="has-caption-font-size" style="margin-bottom:var(--wp--preset--spacing--20)"><span class="ad-badge ad-badge-info"><?php echo esc_html__( 'Concept', 'archondigital-theme' ); ?></span> <span class="has-muted-color">· <?php echo esc_html__( 'Infrastruktur', 'archondigital-theme' ); ?></span></p>
						<!-- /wp:paragraph -->

						<!-- wp:heading {"level":3,"fontSize":"large","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
						<h3 class="wp-block-heading has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Arsitektur Deployment VPS & Otomasi Backup', 'archondigital-theme' ); ?></h3>
						<!-- /wp:heading -->

						<!-- wp:paragraph {"textColor":"slate","fontSize":"small"} -->
						<p class="has-slate-color has-text-color has-small-font-size"><?php echo esc_html__( 'Rancangan stack server Linux terisolasi untuk WordPress berkinerja tinggi dengan pemisahan cache, database, dan backup.', 'archondigital-theme' ); ?></p>
						<!-- /wp:paragraph -->

						<!-- wp:paragraph {"fontSize":"caption","textColor":"muted","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
						<p class="has-muted-color has-text-color has-caption-font-size" style="margin-bottom:0">Ubuntu LTS · Nginx + PHP-FPM · Automated Backup</p>
						<!-- /wp:paragraph -->
					</div>
					<!-- /wp:group -->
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
