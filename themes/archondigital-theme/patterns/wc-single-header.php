<?php
/**
 * Title: Breadcrumb Detail Produk WooCommerce
 * Slug: archondigital-theme/wc-single-header
 * Categories: archondigital
 * Inserter: false
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

if ( function_exists( 'woocommerce_breadcrumb' ) ) :
	?>
	<div class="wp-block-group alignfull ad-section-compact has-surface-background-color has-background ad-wc-single-breadcrumb-bar" style="border-bottom-color:var(--wp--preset--color--border);border-bottom-width:1px;padding-top:20px;padding-bottom:20px;">
		<div class="wp-block-group ad-container-wide">
			<?php woocommerce_breadcrumb(); ?>
		</div>
	</div>
	<?php
endif;
