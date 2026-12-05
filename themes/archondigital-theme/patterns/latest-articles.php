<?php
/**
 * Title: Artikel Teknis Terbaru (Native WordPress Query)
 * Slug: archondigital-theme/latest-articles
 * Categories: archondigital
 * Description: Menampilkan 3 artikel WordPress terbaru secara dinamis menggunakan core/query.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$articles_url = function_exists( 'ArchonDigital\\Theme\\get_articles_url' )
	? \ArchonDigital\Theme\get_articles_url()
	: home_url( '/articles/' );
?>
<!-- wp:group {"align":"full","className":"ad-section","style":{"border":{"top":{"color":"var:preset|color|border","width":"1px"}}},"backgroundColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-background-color has-background" style="border-top-color:var(--wp--preset--color--border);border-top-width:1px">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:group {"style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"bottom"}} -->
		<div class="wp-block-group" style="margin-bottom:var(--wp--preset--spacing--50)">
			<!-- wp:group {"layout":{"type":"default"}} -->
			<div class="wp-block-group">
				<!-- wp:paragraph {"className":"ad-eyebrow ad-eyebrow--light","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|10"}}}} -->
				<p class="ad-eyebrow ad-eyebrow--light" style="margin-bottom:var(--wp--preset--spacing--10)"><?php echo esc_html__( 'Artikel & Dokumentasi', 'archondigital-theme' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:heading {"level":2,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
				<h2 class="wp-block-heading" style="margin-top:0;margin-bottom:0"><?php echo esc_html__( 'Catatan Teknis & Panduan Pengelolaan Web', 'archondigital-theme' ); ?></h2>
				<!-- /wp:heading -->
			</div>
			<!-- /wp:group -->

			<!-- wp:paragraph {"style":{"spacing":{"margin":{"bottom":"0"}}}} -->
			<p style="margin-bottom:0"><a href="<?php echo esc_url( $articles_url ); ?>" style="font-weight:600;color:var(--ad-cyan-ink);text-decoration:none;"><?php echo esc_html__( 'Semua artikel →', 'archondigital-theme' ); ?></a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:query {"queryId":10,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"exclude","inherit":false},"className":"ad-post-grid"} -->
		<div class="wp-block-query ad-post-grid">
			<!-- wp:post-template -->
				<!-- wp:post-featured-image {"isLink":true,"sizeSlug":"archondigital-card"} /-->

				<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|30","right":"var:preset|spacing|30","bottom":"var:preset|spacing|40","left":"var:preset|spacing|30"},"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
				<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--30);padding-right:var(--wp--preset--spacing--30);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--30)">
					<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"flex","flexWrap":"wrap","verticalAlignment":"center"}} -->
					<div class="wp-block-group">
						<!-- wp:post-terms {"term":"category","className":"ad-mono-meta","fontSize":"caption"} /-->
						<!-- wp:post-date {"textColor":"muted","fontSize":"caption"} /-->
					</div>
					<!-- /wp:group -->

					<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"large"} /-->

					<!-- wp:post-excerpt {"excerptLength":22,"textColor":"slate","fontSize":"small"} /-->
				</div>
				<!-- /wp:group -->
			<!-- /wp:post-template -->

			<!-- wp:query-no-results -->
				<!-- wp:group {"className":"ad-alert ad-alert-info","layout":{"type":"default"}} -->
				<div class="wp-block-group ad-alert ad-alert-info">
					<!-- wp:paragraph {"style":{"spacing":{"margin":{"bottom":"0"}}}} -->
					<p style="margin-bottom:0"><?php echo esc_html__( 'Belum ada artikel yang diterbitkan pada instalasi WordPress ini. Tambahkan Post pertama Anda melalui Dasbor WordPress untuk menampilkannya di sini.', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			<!-- /wp:query-no-results -->
		</div>
		<!-- /wp:query -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
