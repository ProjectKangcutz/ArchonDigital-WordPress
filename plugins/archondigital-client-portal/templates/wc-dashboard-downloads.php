<?php
/**
 * Unified Customer Dashboard Downloads template adapter
 * for WooCommerce My Account `downloads` endpoint.
 *
 * Replaces WooCommerce `myaccount/downloads.php` via `wc_get_template` while
 * preserving WooCommerce download permissions, authorization URLs, and hooks.
 *
 * @package ArchonDigital\ClientPortal
 */

defined( 'ABSPATH' ) || exit;

$current_user  = wp_get_current_user();
$wc_downloads  = ( isset( $downloads ) && is_array( $downloads ) ) ? $downloads : null;

if ( $current_user instanceof \WP_User && $current_user->exists() ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output escaped inside DashboardViews.
	echo ( new \ArchonDigital\ClientPortal\Views\DashboardViews() )->render_unified_downloads( $current_user, $wc_downloads );
}
