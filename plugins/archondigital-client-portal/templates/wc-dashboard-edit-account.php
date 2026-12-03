<?php
/**
 * Unified Customer Dashboard Profile & Account Settings template adapter
 * for WooCommerce My Account `edit-account` endpoint.
 *
 * Replaces WooCommerce `myaccount/form-edit-account.php` via `wc_get_template`
 * while preserving WooCommerce form fields, validation hooks, nonces, and password rules.
 *
 * @package ArchonDigital\ClientPortal
 */

defined( 'ABSPATH' ) || exit;

$account_user = ( isset( $user ) && $user instanceof \WP_User && $user->exists() )
	? $user
	: wp_get_current_user();

if ( $account_user instanceof \WP_User && $account_user->exists() ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output escaped inside DashboardViews.
	echo ( new \ArchonDigital\ClientPortal\Views\DashboardViews() )->render_unified_edit_account( $account_user );
}
