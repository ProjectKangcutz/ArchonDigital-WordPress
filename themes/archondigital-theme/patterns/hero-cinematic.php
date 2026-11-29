<?php
/**
 * Title: Hero Split Cinematic
 * Slug: archondigital-theme/hero-cinematic
 * Categories: archondigital
 * Description: Hero split dark navy/surface dengan H1 tunggal, CTA brief, dan visual workspace 16:9.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$hero_image_url = get_theme_file_uri( 'assets/images/hero-workspace.jpg' );
?>
<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"dark-surface","textColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-color has-dark-surface-background-color has-text-color has-background">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:columns {"verticalAlignment":"center","style":{"spacing":{"blockGap":{"top":"var:preset|spacing|50","left":"var:preset|spacing|60"}}}} -->
		<div class="wp-block-columns are-vertically-aligned-center">
			<!-- wp:column {"verticalAlignment":"center","width":"54%"} -->
			<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:54%">
				<!-- wp:paragraph {"className":"ad-eyebrow","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|20"}}}} -->
				<p class="ad-eyebrow" style="margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Web Engineering & Solusi Teknologi Bisnis', 'archondigital-theme' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:heading {"level":1,"fontSize":"display","textColor":"white","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|30"}}}} -->
				<h1 class="wp-block-heading has-white-color has-text-color has-display-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--30)"><?php echo esc_html__( 'Website Terstruktur & Solusi Teknologi untuk Bisnis Berkembang.', 'archondigital-theme' ); ?></h1>
				<!-- /wp:heading -->

				<!-- wp:paragraph {"textColor":"on-dark-secondary","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}},"typography":{"fontSize":"1.0625rem","lineHeight":"1.65"}}} -->
				<p class="has-on-dark-secondary-color has-text-color" style="margin-bottom:var(--wp--preset--spacing--50);font-size:1.0625rem;line-height:1.65"><?php echo esc_html__( 'ArchonDigital merancang dan membangun website UMKM, company profile, e-commerce, sistem web custom, optimasi SEO teknis, pengelolaan VPS, hingga otomasi alur kerja dengan fondasi kode yang rapi dan mudah dirawat.', 'archondigital-theme' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:buttons {"className":"ad-hero-actions","style":{"spacing":{"blockGap":"var:preset|spacing|25"}}} -->
				<div class="wp-block-buttons ad-hero-actions">
					<!-- wp:button {"className":"is-style-ad-accent-cyan"} -->
					<div class="wp-block-button is-style-ad-accent-cyan"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/client-brief/' ) ); ?>"><?php echo esc_html__( 'Mulai Konsultasi & Brief', 'archondigital-theme' ); ?></a></div>
					<!-- /wp:button -->

					<!-- wp:button {"className":"is-style-outline"} -->
					<div class="wp-block-button is-style-outline"><a class="wp-block-button__link ad-btn-outline-dark wp-element-button" href="<?php echo esc_url( home_url( '/services/' ) ); ?>"><?php echo esc_html__( 'Pelajari 7 Layanan', 'archondigital-theme' ); ?></a></div>
					<!-- /wp:button -->
				</div>
				<!-- /wp:buttons -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column {"verticalAlignment":"center","width":"46%"} -->
			<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:46%">
				<!-- wp:group {"className":"ad-hero-media-16x9","layout":{"type":"default"}} -->
				<div class="wp-block-group ad-hero-media-16x9">
					<!-- wp:image {"sizeSlug":"archondigital-hero","linkDestination":"none"} -->
					<figure class="wp-block-image size-archondigital-hero"><img src="<?php echo esc_url( $hero_image_url ); ?>" alt="<?php echo esc_attr__( 'Ilustrasi arsitektur pengembangan web dan ruang kerja digital ArchonDigital', 'archondigital-theme' ); ?>" /></figure>
					<!-- /wp:image -->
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
