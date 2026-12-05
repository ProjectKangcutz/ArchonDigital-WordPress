<?php
/**
 * Title: Header Arsip Artikel & Pencarian
 * Slug: archondigital-theme/articles-archive-header
 * Categories: archondigital-pages
 * Inserter: false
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
			<span><?php echo esc_html__( 'Artikel', 'archondigital-theme' ); ?></span>
		</nav>
		<!-- /wp:html -->

		<!-- wp:heading {"level":1,"style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
		<h1 class="wp-block-heading" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Artikel & Dokumentasi Teknis', 'archondigital-theme' ); ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"textColor":"slate","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|40"}}}} -->
		<p class="has-slate-color has-text-color" style="margin-bottom:var(--wp--preset--spacing--40)"><?php echo esc_html__( 'Catatan implementasi WordPress Native Block Theme, company profile, toko online WooCommerce, dan pengembangan sistem web custom.', 'archondigital-theme' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:columns {"verticalAlignment":"center","style":{"spacing":{"blockGap":{"top":"var:preset|spacing|30","left":"var:preset|spacing|40"}}}} -->
		<div class="wp-block-columns are-vertically-aligned-center">
			<!-- wp:column {"width":"60%"} -->
			<div class="wp-block-column" style="flex-basis:60%">
				<!-- wp:categories {"showHierarchy":false,"displayAsDropdown":false} /-->
			</div>
			<!-- /wp:column -->

			<!-- wp:column {"width":"40%"} -->
			<div class="wp-block-column" style="flex-basis:40%">
				<!-- wp:search {"label":"<?php echo esc_attr__( 'Cari artikel', 'archondigital-theme' ); ?>","showLabel":false,"placeholder":"<?php echo esc_attr__( 'Cari topik teknis...', 'archondigital-theme' ); ?>","buttonText":"<?php echo esc_attr__( 'Cari', 'archondigital-theme' ); ?>"} /-->
			</div>
			<!-- /wp:column -->
		</div>
		<!-- /wp:columns -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
