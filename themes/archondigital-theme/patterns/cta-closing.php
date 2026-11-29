<?php
/**
 * Title: CTA Penutup Dark Surface
 * Slug: archondigital-theme/cta-closing
 * Categories: archondigital
 * Description: Blok ajakan penutup menuju halaman Client Brief dan Kontak.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"dark-surface","textColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-color has-dark-surface-background-color has-text-color has-background">
	<!-- wp:group {"className":"ad-container-prose","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-prose">
		<!-- wp:paragraph {"align":"center","className":"ad-eyebrow","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|20"}}}} -->
		<p class="has-text-align-center ad-eyebrow" style="margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'LANGKAH SELANJUTNYA', 'archondigital-theme' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:heading {"textAlign":"center","level":2,"textColor":"white","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|30"}}}} -->
		<h2 class="wp-block-heading has-text-align-center has-white-color has-text-color" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--30)"><?php echo esc_html__( 'Siap Mendiskusikan Kebutuhan Website atau Sistem Bisnis Anda?', 'archondigital-theme' ); ?></h2>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"align":"center","textColor":"on-dark-secondary","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}}}} -->
		<p class="has-text-align-center has-on-dark-secondary-color has-text-color" style="margin-bottom:var(--wp--preset--spacing--50)"><?php echo esc_html__( 'Jelaskan ruang lingkup awal melalui rancangan Client Brief atau hubungi kami untuk diskusi teknis tanpa komitmen.', 'archondigital-theme' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"},"style":{"spacing":{"blockGap":"var:preset|spacing|25"}}} -->
		<div class="wp-block-buttons">
			<!-- wp:button {"className":"is-style-ad-accent-cyan"} -->
			<div class="wp-block-button is-style-ad-accent-cyan"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/client-brief/' ) ); ?>"><?php echo esc_html__( 'Isi Client Brief', 'archondigital-theme' ); ?></a></div>
			<!-- /wp:button -->

			<!-- wp:button {"className":"is-style-outline"} -->
			<div class="wp-block-button is-style-outline"><a class="wp-block-button__link ad-btn-outline-dark wp-element-button" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php echo esc_html__( 'Hubungi Kami', 'archondigital-theme' ); ?></a></div>
			<!-- /wp:button -->
		</div>
		<!-- /wp:buttons -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
