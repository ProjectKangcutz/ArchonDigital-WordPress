<?php
/**
 * Unified Customer Dashboard Billing & Shipping Addresses overview template adapter
 * for WooCommerce My Account `edit-address` endpoint.
 *
 * Replaces WooCommerce `myaccount/my-address.php` via `wc_get_template`
 * while preserving WooCommerce customer address getters and endpoints.
 *
 * @package ArchonDigital\ClientPortal
 */

defined( 'ABSPATH' ) || exit;

$current_user = wp_get_current_user();
$wc_addresses = ( isset( $get_addresses ) && is_array( $get_addresses ) ) ? $get_addresses : null;

if ( $current_user instanceof \WP_User && $current_user->exists() ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output escaped inside DashboardViews.
	echo ( new \ArchonDigital\ClientPortal\Views\DashboardViews() )->render_unified_addresses( $current_user, $wc_addresses );
}
