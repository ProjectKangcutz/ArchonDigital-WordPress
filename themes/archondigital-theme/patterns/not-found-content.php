<?php
/**
 * Title: Konten Halaman 404
 * Slug: archondigital-theme/not-found-content
 * Categories: archondigital
 * Inserter: false
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-surface-background-color has-background">
	<!-- wp:group {"className":"ad-container-prose","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-prose">
		<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","right":"var:preset|spacing|50","bottom":"var:preset|spacing|50","left":"var:preset|spacing|50"}}},"layout":{"type":"default"}} -->
		<div class="wp-block-group is-style-ad-card" style="padding-top:var(--wp--preset--spacing--50);padding-right:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50);padding-left:var(--wp--preset--spacing--50)">
			<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|10"}}}} -->
			<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--10)">HTTP 404</p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":1,"style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
			<h1 class="wp-block-heading" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Halaman Tidak Ditemukan', 'archondigital-theme' ); ?></h1>
			<!-- /wp:heading -->

			<!-- wp:paragraph {"textColor":"slate","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|40"}}}} -->
			<p class="has-slate-color has-text-color" style="margin-bottom:var(--wp--preset--spacing--40)"><?php echo esc_html__( 'Tautan yang Anda buka tidak tersedia atau telah dipindahkan. Gunakan pencarian di bawah atau kembali ke halaman utama.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:search {"label":"<?php echo esc_attr__( 'Cari di situs ini', 'archondigital-theme' ); ?>","showLabel":false,"placeholder":"<?php echo esc_attr__( 'Cari artikel atau halaman...', 'archondigital-theme' ); ?>","buttonText":"<?php echo esc_attr__( 'Cari', 'archondigital-theme' ); ?>"} /-->

			<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|40"},"blockGap":"var:preset|spacing|25"}}} -->
			<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--40)">
				<!-- wp:button -->
				<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Kembali ke Beranda', 'archondigital-theme' ); ?></a></div>
				<!-- /wp:button -->

				<!-- wp:button {"className":"is-style-outline"} -->
				<div class="wp-block-button is-style-outline"><a class="wp-block-button__link ad-btn-outline-light wp-element-button" href="<?php echo esc_url( home_url( '/services/' ) ); ?>"><?php echo esc_html__( 'Lihat Layanan', 'archondigital-theme' ); ?></a></div>
				<!-- /wp:button -->

				<!-- wp:button {"className":"is-style-outline"} -->
				<div class="wp-block-button is-style-outline"><a class="wp-block-button__link ad-btn-outline-light wp-element-button" href="<?php echo esc_url( home_url( '/articles/' ) ); ?>"><?php echo esc_html__( 'Baca Artikel', 'archondigital-theme' ); ?></a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
