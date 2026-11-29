<?php
/**
 * Title: Produk Terkait WooCommerce
 * Slug: archondigital-theme/wc-related-products
 * Categories: archondigital
 * Inserter: false
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

if ( is_admin() || ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) || ! function_exists( 'woocommerce_output_related_products' ) ) {
	return;
}

global $product;
$resolved_product = $product instanceof \WC_Product ? $product : wc_get_product( get_the_ID() );
if ( ! $resolved_product instanceof \WC_Product ) {
	return;
}

$previous_product = $product;
$product          = $resolved_product;

ob_start();
woocommerce_output_related_products();
$related_markup = trim( (string) ob_get_clean() );

$product = $previous_product;

if ( '' === $related_markup ) {
	return;
}
?>
<div class="woocommerce ad-wc-related-wrap">
	<?php
	// Output generated directly by WooCommerce woocommerce_output_related_products().
	echo $related_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	?>
</div>
