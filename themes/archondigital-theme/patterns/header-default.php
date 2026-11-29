<?php
/**
 * Title: Header Default ArchonDigital
 * Slug: archondigital-theme/header-default
 * Categories: archondigital
 * Block Types: core/template-part/header
 * Inserter: false
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"ad-site-header","layout":{"type":"default"}} -->
<div class="wp-block-group ad-site-header">
	<!-- wp:group {"className":"ad-header-inner","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-header-inner">
		<!-- wp:site-title {"level":0,"isLink":true} /-->

		<!-- wp:navigation {"overlayMenu":"mobile","layout":{"type":"flex","justifyContent":"center","flexWrap":"nowrap"}} /-->

		<!-- wp:group {"className":"ad-header-actions","layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"center"}} -->
		<div class="wp-block-group ad-header-actions">
			<?php
			if ( function_exists( 'ArchonDigital\\Theme\\WooCommerce\\render_header_cart_link' ) ) {
				echo \ArchonDigital\Theme\WooCommerce\render_header_cart_link(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside helper.
			}
			?>

			<!-- wp:paragraph {"className":"ad-header-portal-link"} -->
			<p class="ad-header-portal-link"><a href="<?php echo esc_url( home_url( '/client-portal/' ) ); ?>"><?php echo esc_html__( 'Portal', 'archondigital-theme' ); ?></a></p>
			<!-- /wp:paragraph -->

			<!-- wp:buttons {"className":"ad-header-cta"} -->
			<div class="wp-block-buttons ad-header-cta">
				<!-- wp:button -->
				<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/client-brief/' ) ); ?>"><?php echo esc_html__( 'Mulai Brief', 'archondigital-theme' ); ?></a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
