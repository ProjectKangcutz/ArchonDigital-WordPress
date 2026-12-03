<?php
/**
 * Unified Customer Dashboard Edit Address form template adapter
 * for WooCommerce My Account `edit-address/{billing|shipping}` endpoint.
 *
 * Replaces WooCommerce `myaccount/form-edit-address.php` via `wc_get_template`
 * while preserving WooCommerce `woocommerce_form_field()`, country/state scripts, and nonces.
 *
 * @package ArchonDigital\ClientPortal
 */

defined( 'ABSPATH' ) || exit;

$current_user      = wp_get_current_user();
$wc_load_address   = isset( $load_address ) ? sanitize_key( (string) $load_address ) : '';
$wc_address_fields = ( isset( $address ) && is_array( $address ) ) ? $address : array();
$wc_page_title     = isset( $page_title ) ? (string) $page_title : '';

if ( $current_user instanceof \WP_User && $current_user->exists() ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output escaped inside DashboardViews.
	echo ( new \ArchonDigital\ClientPortal\Views\DashboardViews() )->render_unified_edit_address(
		$current_user,
		$wc_load_address,
		$wc_address_fields,
		$wc_page_title
	);
}
