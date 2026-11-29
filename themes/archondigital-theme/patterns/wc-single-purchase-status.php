<?php
/**
 * Title: Status Ringkas Pembelian Produk WooCommerce
 * Slug: archondigital-theme/wc-single-purchase-status
 * Categories: archondigital
 * Inserter: false
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
	return;
}

if ( ! function_exists( 'ArchonDigital\\Theme\\WooCommerce\\render_single_purchase_status' ) ) {
	return;
}

global $product;
$resolved_product = $product instanceof \WC_Product ? $product : wc_get_product( get_the_ID() );
if ( ! $resolved_product instanceof \WC_Product ) {
	return;
}

$previous_product = $product;
$product          = $resolved_product;

\ArchonDigital\Theme\WooCommerce\render_single_purchase_status();

$product = $previous_product;
