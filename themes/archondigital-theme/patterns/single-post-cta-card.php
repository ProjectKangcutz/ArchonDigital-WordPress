<?php
/**
 * Title: Contextual Services CTA Sidebar Card
 * Slug: archondigital-theme/single-post-cta-card
 * Categories: archondigital
 * Inserter: false
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"is-style-ad-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"},"margin":{"top":"var:preset|spacing|30"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-ad-card" style="margin-top:var(--wp--preset--spacing--30);padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
	<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|10"}}}} -->
	<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--10)"><?php echo esc_html__( 'BUTUH BANTUAN TEKNIS?', 'archondigital-theme' ); ?></p>
	<!-- /wp:paragraph -->

	<!-- wp:heading {"level":3,"fontSize":"medium","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
	<h3 class="wp-block-heading has-medium-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Konsultasikan Arsitektur Web Bisnis Anda', 'archondigital-theme' ); ?></h3>
	<!-- /wp:heading -->

	<!-- wp:paragraph {"textColor":"slate","fontSize":"small","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|30"}}}} -->
	<p class="has-slate-color has-text-color has-small-font-size" style="margin-bottom:var(--wp--preset--spacing--30)"><?php echo esc_html__( 'Mulai dari website bisnis, toko online WooCommerce, hingga custom web development yang terstruktur.', 'archondigital-theme' ); ?></p>
	<!-- /wp:paragraph -->

	<!-- wp:buttons -->
	<div class="wp-block-buttons">
		<!-- wp:button {"width":100} -->
		<div class="wp-block-button has-custom-width wp-block-button__width-100"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/client-brief/' ) ); ?>"><?php echo esc_html__( 'Mulai Brief', 'archondigital-theme' ); ?></a></div>
		<!-- /wp:button -->
	</div>
	<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
