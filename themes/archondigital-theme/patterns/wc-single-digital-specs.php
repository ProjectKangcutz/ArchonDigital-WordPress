<?php
/**
 * Title: Spesifikasi Produk Digital WooCommerce
 * Slug: archondigital-theme/wc-single-digital-specs
 * Categories: archondigital
 * Inserter: false
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
	return;
}

if ( ! function_exists( 'ArchonDigital\\Theme\\WooCommerce\\render_single_digital_specs' ) ) {
	return;
}

global $product;
$resolved_product = $product instanceof \WC_Product ? $product : wc_get_product( get_the_ID() );
if ( ! $resolved_product instanceof \WC_Product ) {
	return;
}

$previous_product = $product;
$product          = $resolved_product;

\ArchonDigital\Theme\WooCommerce\render_single_digital_specs();

$product = $previous_product;
