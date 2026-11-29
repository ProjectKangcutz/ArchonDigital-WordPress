<?php
/**
 * Title: Halaman Client Portal Placeholder
 * Slug: archondigital-theme/client-portal-placeholder
 * Categories: archondigital-pages
 * Description: Penanda navigasi Client Portal sebelum modul dashboard dan otentikasi plugin Tahap 4 diaktifkan.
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
			<span><?php echo esc_html__( 'Client Portal', 'archondigital-theme' ); ?></span>
		</nav>
		<!-- /wp:html -->

		<!-- wp:heading {"level":1,"style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
		<h1 class="wp-block-heading" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Client Portal ArchonDigital', 'archondigital-theme' ); ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"textColor":"slate","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
		<p class="has-slate-color has-text-color" style="margin-bottom:0"><?php echo esc_html__( 'Ruang kerja klien terpusat yang sedang disiapkan untuk integrasi plugin portal dan pembayaran pada tahap lanjutan.', 'archondigital-theme' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-background-color has-background">
	<!-- wp:group {"className":"ad-container-prose","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-prose">
		<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","right":"var:preset|spacing|50","bottom":"var:preset|spacing|50","left":"var:preset|spacing|50"}}},"layout":{"type":"default"}} -->
		<div class="wp-block-group is-style-ad-card" style="padding-top:var(--wp--preset--spacing--50);padding-right:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50);padding-left:var(--wp--preset--spacing--50)">
			<!-- wp:paragraph {"fontSize":"caption","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|20"}}}} -->
			<p class="has-caption-font-size" style="margin-bottom:var(--wp--preset--spacing--20)"><span class="ad-badge ad-badge-info"><?php echo esc_html__( 'Penanda Rute Tahap 4', 'archondigital-theme' ); ?></span></p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":2,"fontSize":"large","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
			<h2 class="wp-block-heading has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Portal Klien Belum Diaktifkan pada Lapisan Theme', 'archondigital-theme' ); ?></h2>
			<!-- /wp:heading -->

			<!-- wp:paragraph {"textColor":"slate"} -->
			<p class="has-slate-color has-text-color"><?php echo esc_html__( 'Fitur login klien, pelacakan status proyek, tagihan, dan pesan internal dikelola terpisah melalui plugin archondigital-client-portal dan archondigital-payments agar logika bisnis tidak bercampur dengan theme.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|40"},"blockGap":"var:preset|spacing|25"}}} -->
			<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--40)">
				<!-- wp:button -->
				<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/client-brief/' ) ); ?>"><?php echo esc_html__( 'Pratinjau Client Brief', 'archondigital-theme' ); ?></a></div>
				<!-- /wp:button -->

				<!-- wp:button {"className":"is-style-outline"} -->
				<div class="wp-block-button is-style-outline"><a class="wp-block-button__link ad-btn-outline-light wp-element-button" href="<?php echo esc_url( home_url( '/services/' ) ); ?>"><?php echo esc_html__( 'Lihat Layanan', 'archondigital-theme' ); ?></a></div>
				<!-- /wp:button -->

				<!-- wp:button {"className":"is-style-outline"} -->
				<div class="wp-block-button is-style-outline"><a class="wp-block-button__link ad-btn-outline-light wp-element-button" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php echo esc_html__( 'Hubungi Kami', 'archondigital-theme' ); ?></a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
