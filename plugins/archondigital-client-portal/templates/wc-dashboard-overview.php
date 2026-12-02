<?php
/**
 * Unified Customer Dashboard Overview template adapter for WooCommerce My Account `dashboard` endpoint.
 *
 * @package ArchonDigital\ClientPortal
 */

defined( 'ABSPATH' ) || exit;

$current_user = wp_get_current_user();

if ( $current_user instanceof \WP_User && $current_user->exists() ) {
	if ( current_user_can( \ArchonDigital\ClientPortal\Security\Roles::CAP_ACCESS ) ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output escaped inside DashboardViews.
		echo ( new \ArchonDigital\ClientPortal\Views\DashboardViews() )->render_unified_overview( $current_user );
	} else {
		?>
		<div class="ad-portal-root">
			<div class="ad-portal-alert ad-portal-alert--warning">
				<?php echo esc_html__( 'Akun Anda berhasil masuk, namun belum memiliki kapabilitas Client Portal.', 'archondigital-client-portal' ); ?>
			</div>
		</div>
		<?php
	}
}

/**
 * Preserve WooCommerce `woocommerce_account_dashboard` extension point for compatible plugins.
 */
do_action( 'woocommerce_account_dashboard' );
