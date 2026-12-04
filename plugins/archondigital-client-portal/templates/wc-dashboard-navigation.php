<?php
/**
 * Unified Customer Dashboard Sidebar Navigation template for WooCommerce My Account.
 * Preserves all WooCommerce account endpoints, hooks, and active endpoint detection
 * while rendering the ArchonDigital Client Portal grouped navigation and footer structure.
 *
 * @package ArchonDigital\ClientPortal
 */

use ArchonDigital\ClientPortal\Modules\AuthModule;
use ArchonDigital\ClientPortal\Repositories\MessageRepository;
use ArchonDigital\ClientPortal\Repositories\NotificationRepository;

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_navigation' );

$current_user  = wp_get_current_user();
$display_name  = ( $current_user instanceof \WP_User && $current_user->exists() ) ? $current_user->display_name : '';
$business_name = ( $current_user instanceof \WP_User && $current_user->exists() )
	? (string) get_user_meta( (int) $current_user->ID, AuthModule::META_BUSINESS_NAME, true )
	: '';

$initials = 'AD';
if ( '' !== trim( $display_name ) ) {
	$parts = preg_split( '/\s+/', trim( $display_name ) );
	if ( is_array( $parts ) && ! empty( $parts ) ) {
		$first    = mb_substr( (string) $parts[0], 0, 1 );
		$second   = count( $parts ) > 1 ? mb_substr( (string) end( $parts ), 0, 1 ) : '';
		$initials = strtoupper( $first . $second );
	}
}

$unread_total = 0;
if ( $current_user instanceof \WP_User && $current_user->exists() ) {
	$uid          = (int) $current_user->ID;
	$unread_total = ( new MessageRepository() )->count_unread_for_client( $uid )
		+ ( new NotificationRepository() )->count_unread( $uid );
}

$menu_items = wc_get_account_menu_items();

$main_keys = array( 'dashboard', 'orders', 'projects', 'client-briefs' );
$comm_keys = array( 'messages-notifications', 'downloads' );
$acct_keys = array( 'edit-account' );

$groups = array(
	array(
		'label' => __( 'Menu Utama', 'archondigital-client-portal' ),
		'items' => array(),
	),
	array(
		'label' => __( 'Komunikasi & Aset', 'archondigital-client-portal' ),
		'items' => array(),
	),
	array(
		'label' => __( 'Akun', 'archondigital-client-portal' ),
		'items' => array(),
	),
);

$logout_label = null;
foreach ( $menu_items as $endpoint => $label ) {
	if ( 'customer-logout' === $endpoint ) {
		$logout_label = $label;
		continue;
	}
	if ( in_array( $endpoint, $main_keys, true ) ) {
		$groups[0]['items'][ $endpoint ] = $label;
	} elseif ( in_array( $endpoint, $comm_keys, true ) ) {
		$groups[1]['items'][ $endpoint ] = $label;
	} elseif ( in_array( $endpoint, $acct_keys, true ) ) {
		$groups[2]['items'][ $endpoint ] = $label;
	} else {
		$groups[2]['items'][ $endpoint ] = $label;
	}
}
?>

<nav class="woocommerce-MyAccount-navigation" aria-label="<?php esc_attr_e( 'Navigasi Akun & Portal Pelanggan', 'archondigital-client-portal' ); ?>">
	<div class="ad-wc-sidebar-top">
		<div class="ad-wc-sidebar-brand">
			<a class="ad-wc-sidebar-brand__link" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<svg width="28" height="28" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
					<rect width="28" height="28" rx="7" fill="#10243B"></rect>
					<path d="M14 6L21 20H17.6L16.2 17H11.8L10.4 20H7L14 6ZM14 10.6L12.7 14H15.3L14 10.6Z" fill="#FFFFFF"></path>
					<rect x="11" y="21.5" width="6" height="2" rx="1" fill="#29D5E8"></rect>
				</svg>
				<span>
					<span class="ad-wc-sidebar-brand__title"><?php echo esc_html__( 'ArchonDigital', 'archondigital-client-portal' ); ?></span>
					<span class="ad-wc-sidebar-brand__sub"><?php echo esc_html__( 'Client Portal', 'archondigital-client-portal' ); ?></span>
				</span>
			</a>
		</div>

		<div class="ad-wc-nav-groups">
			<?php foreach ( $groups as $group ) : ?>
				<?php if ( empty( $group['items'] ) ) : ?>
					<?php continue; ?>
				<?php endif; ?>
				<div class="ad-wc-nav-group">
					<p class="ad-wc-nav-group__label"><?php echo esc_html( $group['label'] ); ?></p>
					<ul>
						<?php foreach ( $group['items'] as $endpoint => $label ) : ?>
							<?php $is_current = function_exists( 'wc_is_current_account_menu_item' ) && wc_is_current_account_menu_item( $endpoint ); ?>
							<li class="<?php echo esc_attr( wc_get_account_menu_item_classes( $endpoint ) ); ?>">
								<a href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>" <?php echo $is_current ? 'aria-current="page"' : ''; ?>>
									<span class="ad-wc-nav-label"><?php echo esc_html( $label ); ?></span>
									<?php if ( 'messages-notifications' === $endpoint && $unread_total > 0 ) : ?>
										<span class="ad-wc-nav-badge ad-tabular" aria-label="<?php echo esc_attr( sprintf( __( '%d belum dibaca', 'archondigital-client-portal' ), $unread_total ) ); ?>">
											<?php echo esc_html( (string) $unread_total ); ?>
										</span>
									<?php endif; ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="ad-wc-sidebar-footer">
		<?php if ( '' !== trim( $display_name ) ) : ?>
			<div class="ad-wc-sidebar-user">
				<div class="ad-wc-sidebar-user__avatar" aria-hidden="true"><?php echo esc_html( $initials ); ?></div>
				<div class="ad-wc-sidebar-user__meta">
					<span class="ad-wc-sidebar-user__name"><?php echo esc_html( $display_name ); ?></span>
					<span class="ad-wc-sidebar-user__sub"><?php echo esc_html( '' !== trim( $business_name ) ? $business_name : $current_user->user_email ); ?></span>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( null !== $logout_label ) : ?>
			<?php
			$logout_url = function_exists( 'wc_logout_url' )
				? wc_logout_url()
				: wp_nonce_url( wc_get_account_endpoint_url( 'customer-logout' ), 'customer-logout' );
			?>
			<div class="ad-wc-sidebar-logout">
				<ul>
					<li class="<?php echo esc_attr( wc_get_account_menu_item_classes( 'customer-logout' ) ); ?>">
						<a href="<?php echo esc_url( $logout_url ); ?>">
							<span class="ad-wc-nav-label"><?php echo esc_html( $logout_label ); ?></span>
						</a>
					</li>
				</ul>
			</div>
		<?php endif; ?>
	</div>
</nav>

<?php do_action( 'woocommerce_after_account_navigation' ); ?>
