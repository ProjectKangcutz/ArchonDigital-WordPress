<?php
/**
 * Unified Customer Dashboard Orders & Payments template adapter
 * for WooCommerce My Account `orders` endpoint.
 *
 * Replaces WooCommerce `myaccount/orders.php` via `wc_get_template` while
 * preserving WooCommerce CRUD/HPOS data sources, order actions, and hooks.
 *
 * @package ArchonDigital\ClientPortal
 */

defined( 'ABSPATH' ) || exit;

$wc_page      = isset( $current_page ) ? max( 1, absint( $current_page ) ) : 1;
$current_user = wp_get_current_user();

if ( $current_user instanceof \WP_User && $current_user->exists() ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output escaped inside DashboardViews.
	echo ( new \ArchonDigital\ClientPortal\Views\DashboardViews() )->render_unified_orders( $current_user, $wc_page );
}
