<?php
/**
 * Unified Customer Dashboard Order Details template adapter
 * for WooCommerce My Account `view-order` endpoint.
 *
 * Replaces WooCommerce `myaccount/view-order.php` via `wc_get_template` while
 * preserving WooCommerce CRUD/HPOS data sources, customer ownership checks,
 * and standard order actions.
 *
 * @package ArchonDigital\ClientPortal
 */

defined( 'ABSPATH' ) || exit;

$resolved_order_id = 0;
if ( isset( $order ) && $order instanceof \WC_Order ) {
	$resolved_order_id = $order->get_id();
} elseif ( isset( $order_id ) ) {
	$resolved_order_id = absint( $order_id );
} else {
	$resolved_order_id = absint( get_query_var( 'view-order' ) );
}

$current_user = wp_get_current_user();

if ( $current_user instanceof \WP_User && $current_user->exists() ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped and ownership-verified inside DashboardViews.
	echo ( new \ArchonDigital\ClientPortal\Views\DashboardViews() )->render_unified_order_details(
		$current_user,
		$resolved_order_id,
		( isset( $order ) && $order instanceof \WC_Order ) ? $order : null
	);
}
