<?php
/**
 * Unified Customer Dashboard integration merging WooCommerce My Account
 * and ArchonDigital Client Portal into one cohesive customer workspace.
 *
 * @package ArchonDigital\ClientPortal\Integration
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Integration;

use ArchonDigital\ClientPortal\Modules\AuthModule;
use ArchonDigital\ClientPortal\Repositories\MessageRepository;
use ArchonDigital\ClientPortal\Repositories\NotificationRepository;
use ArchonDigital\ClientPortal\Security\Roles;
use ArchonDigital\ClientPortal\Support\PortalHelpers;
use ArchonDigital\ClientPortal\Views\DashboardViews;

defined( 'ABSPATH' ) || exit;

/**
 * Class WooCommerceUnifiedDashboard
 */
final class WooCommerceUnifiedDashboard {

	public const EP_PROJECTS = 'projects';
	public const EP_BRIEFS   = 'client-briefs';
	public const EP_MESSAGES = 'messages-notifications';

	private const REWRITE_VERSION_OPTION = 'ad_portal_unified_rewrite_ver';
	private const REWRITE_VERSION        = '1.0.1';

	/**
	 * Register WooCommerce compatibility, endpoints, UI integrations, and legacy redirects.
	 */
	public function register(): void {
		add_action( 'before_woocommerce_init', array( $this, 'declare_wc_compatibility' ) );
		add_action( 'init', array( __CLASS__, 'register_endpoints' ), 1 );
		add_action( 'init', array( $this, 'maybe_flush_rewrites' ), 20 );
		add_filter( 'woocommerce_get_query_vars', array( $this, 'add_wc_query_vars' ) );

		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		// Legacy /client-portal/ -> Unified My Account redirect preserving tab/query context.
		add_action( 'template_redirect', array( $this, 'redirect_legacy_portal_page' ), 5 );

		// Unified navigation structure, active states, titles, and mobile toggle bar.
		add_filter( 'woocommerce_account_menu_items', array( $this, 'filter_account_menu_items' ), 20 );
		add_filter( 'woocommerce_account_menu_item_classes', array( $this, 'filter_menu_item_classes' ), 10, 2 );
		add_action( 'woocommerce_before_account_navigation', array( $this, 'render_mobile_menu_toggle_bar' ) );

		add_filter( 'woocommerce_endpoint_orders_title', array( $this, 'title_orders' ) );
		add_filter( 'woocommerce_endpoint_view-order_title', array( $this, 'title_view_order' ) );
		add_filter( 'woocommerce_endpoint_downloads_title', array( $this, 'title_downloads' ) );
		add_filter( 'woocommerce_endpoint_edit-account_title', array( $this, 'title_profile' ) );
		add_filter( 'woocommerce_endpoint_edit-address_title', array( $this, 'title_addresses' ) );
		add_filter( 'woocommerce_endpoint_' . self::EP_PROJECTS . '_title', array( $this, 'title_projects' ) );
		add_filter( 'woocommerce_endpoint_' . self::EP_BRIEFS . '_title', array( $this, 'title_briefs' ) );
		add_filter( 'woocommerce_endpoint_' . self::EP_MESSAGES . '_title', array( $this, 'title_messages_notifications' ) );

		// Flash notice consumption + template bridges (Ringkasan & Auth tabs).
		add_action( 'woocommerce_account_content', array( $this, 'render_portal_flash_notice' ), 5 );
		add_filter( 'wc_get_template', array( $this, 'filter_wc_account_templates' ), 10, 2 );

		// Logged-out My Account login screen enhancements (single WP auth + portal flash & links).
		add_action( 'woocommerce_before_customer_login_form', array( $this, 'render_auth_flash_notice' ) );
		add_action( 'woocommerce_after_customer_login_form', array( $this, 'render_login_portal_links' ) );

		// Custom endpoint renderers (Proyek & Progress, Client Brief, Pesan & Notifikasi).
		add_action( 'woocommerce_account_' . self::EP_PROJECTS . '_endpoint', array( $this, 'render_projects_endpoint' ) );
		add_action( 'woocommerce_account_' . self::EP_BRIEFS . '_endpoint', array( $this, 'render_briefs_endpoint' ) );
		add_action( 'woocommerce_account_' . self::EP_MESSAGES . '_endpoint', array( $this, 'render_messages_endpoint' ) );

		// Midtrans payment details helper (Orders uses wc-dashboard-orders.php; Downloads uses wc-dashboard-downloads.php).
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_order_payment_meta' ), 15, 1 );

		// Profile & Pengaturan Akun validation and atomic portal metadata saving (edit-account & edit-address use unified templates).
		add_action( 'woocommerce_save_account_details_errors', array( $this, 'validate_extra_profile_fields' ), 10, 2 );
		add_action( 'woocommerce_save_account_details', array( $this, 'save_extra_profile_fields' ), 10, 1 );
	}

	/**
	 * Declare WooCommerce HPOS and Cart/Checkout Blocks compatibility.
	 */
	public function declare_wc_compatibility(): void {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) && defined( 'ARCHONDIGITAL_PORTAL_FILE' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				ARCHONDIGITAL_PORTAL_FILE,
				true
			);
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'cart_checkout_blocks',
				ARCHONDIGITAL_PORTAL_FILE,
				true
			);
		}
	}

	/**
	 * Register custom WordPress rewrite endpoints for Unified My Account.
	 */
	public static function register_endpoints(): void {
		add_rewrite_endpoint( self::EP_PROJECTS, EP_ROOT | EP_PAGES );
		add_rewrite_endpoint( self::EP_BRIEFS, EP_ROOT | EP_PAGES );
		add_rewrite_endpoint( self::EP_MESSAGES, EP_ROOT | EP_PAGES );
	}

	/**
	 * Register custom endpoints inside WooCommerce WC_Query vars.
	 *
	 * @param array<string, string> $vars Existing WC query vars.
	 * @return array<string, string>
	 */
	public function add_wc_query_vars( array $vars ): array {
		$vars[ self::EP_PROJECTS ] = self::EP_PROJECTS;
		$vars[ self::EP_BRIEFS ]   = self::EP_BRIEFS;
		$vars[ self::EP_MESSAGES ] = self::EP_MESSAGES;

		return $vars;
	}

	/**
	 * Flush rewrite rules once per rewrite version so custom endpoints never 404.
	 */
	public function maybe_flush_rewrites(): void {
		if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		if ( self::REWRITE_VERSION === (string) get_option( self::REWRITE_VERSION_OPTION, '' ) ) {
			return;
		}

		self::register_endpoints();
		flush_rewrite_rules( false );
		update_option( self::REWRITE_VERSION_OPTION, self::REWRITE_VERSION, false );
	}

	/**
	 * Redirect legacy /client-portal/ page requests safely to the Unified My Account dashboard.
	 */
	public function redirect_legacy_portal_page(): void {
		if (
			is_admin()
			|| wp_doing_ajax()
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			|| is_preview()
			|| ! PortalHelpers::is_unified_my_account_active()
		) {
			return;
		}

		if ( function_exists( 'is_account_page' ) && is_account_page() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verification token runs on init.
		if ( isset( $_GET['ad_portal_action'] ) ) {
			return;
		}

		if ( ! $this->is_legacy_portal_page_request() ) {
			return;
		}

		$mapped = array();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Safe read-only redirect parameter forwarding.
		if ( isset( $_GET['auth'] ) ) {
			$auth = sanitize_key( wp_unslash( (string) $_GET['auth'] ) );
			if ( in_array( $auth, array( 'login', 'register', 'forgot', 'reset', 'verify' ), true ) ) {
				$mapped['auth'] = $auth;
			}
		}
		if ( isset( $_GET['tab'] ) ) {
			$tab = sanitize_key( wp_unslash( (string) $_GET['tab'] ) );
			if ( in_array( $tab, array( 'overview', 'orders', 'downloads', 'projects', 'briefs', 'requests', 'claim', 'messages', 'notifications', 'profile', 'addresses' ), true ) ) {
				$mapped['tab'] = $tab;
			}
		}
		if ( isset( $_GET['context_type'] ) ) {
			$ctype = sanitize_key( wp_unslash( (string) $_GET['context_type'] ) );
			if ( in_array( $ctype, array( 'brief', 'request', 'project' ), true ) ) {
				$mapped['context_type'] = $ctype;
			}
		}
		if ( isset( $_GET['context_id'] ) ) {
			$cid = absint( wp_unslash( (string) $_GET['context_id'] ) );
			if ( $cid > 0 ) {
				$mapped['context_id'] = $cid;
			}
		}
		if ( isset( $_GET['from_brief'] ) ) {
			$fb = absint( wp_unslash( (string) $_GET['from_brief'] ) );
			if ( $fb > 0 ) {
				$mapped['from_brief'] = $fb;
			}
		}
		if ( isset( $_GET['request_id'] ) ) {
			$rid = absint( wp_unslash( (string) $_GET['request_id'] ) );
			if ( $rid > 0 ) {
				$mapped['request_id'] = $rid;
			}
		}
		if ( isset( $_GET['project_id'] ) ) {
			$pid = absint( wp_unslash( (string) $_GET['project_id'] ) );
			if ( $pid > 0 ) {
				$mapped['project_id'] = $pid;
			}
		}
		if ( isset( $_GET['brief_id'] ) ) {
			$bid = absint( wp_unslash( (string) $_GET['brief_id'] ) );
			if ( $bid > 0 ) {
				$mapped['brief_id'] = $bid;
			}
		}
		if ( isset( $_GET['section'] ) ) {
			$sec = sanitize_key( wp_unslash( (string) $_GET['section'] ) );
			if ( in_array( $sec, array( 'briefs', 'new', 'requests', 'claim', 'messages', 'notifications' ), true ) ) {
				$mapped['section'] = $sec;
			}
		}
		if ( isset( $_GET['ad_prj_status'] ) ) {
			$prj_st = sanitize_key( wp_unslash( (string) $_GET['ad_prj_status'] ) );
			if ( in_array( $prj_st, array( 'all', 'in_progress', 'completed', 'on_hold' ), true ) ) {
				$mapped['ad_prj_status'] = $prj_st;
			}
		}
		if ( isset( $_GET['ad_prj_paged'] ) ) {
			$prj_pg = absint( wp_unslash( (string) $_GET['ad_prj_paged'] ) );
			if ( $prj_pg > 0 ) {
				$mapped['ad_prj_paged'] = $prj_pg;
			}
		}
		if ( isset( $_GET['ad_status'] ) ) {
			$ord_st = sanitize_key( wp_unslash( (string) $_GET['ad_status'] ) );
			if ( in_array( $ord_st, array( 'all', 'pending', 'on-hold', 'processing', 'completed', 'cancelled', 'refunded', 'failed' ), true ) ) {
				$mapped['ad_status'] = $ord_st;
			}
		}
		if ( isset( $_GET['ad_period'] ) ) {
			$ord_pd = sanitize_key( wp_unslash( (string) $_GET['ad_period'] ) );
			if ( in_array( $ord_pd, array( 'all', '30d', '90d', 'year' ), true ) ) {
				$mapped['ad_period'] = $ord_pd;
			}
		}
		if ( isset( $_GET['ad_q'] ) ) {
			$ord_q = mb_substr( sanitize_text_field( wp_unslash( (string) $_GET['ad_q'] ) ), 0, 100 );
			if ( '' !== $ord_q ) {
				$mapped['ad_q'] = $ord_q;
			}
		}
		if ( isset( $_GET['ad_paged'] ) ) {
			$ord_pg = absint( wp_unslash( (string) $_GET['ad_paged'] ) );
			if ( $ord_pg > 0 ) {
				$mapped['ad_paged'] = $ord_pg;
			}
		}
		if ( isset( $_GET['ad_msg_q'] ) ) {
			$msg_q = mb_substr( sanitize_text_field( wp_unslash( (string) $_GET['ad_msg_q'] ) ), 0, 100 );
			if ( '' !== $msg_q ) {
				$mapped['ad_msg_q'] = $msg_q;
			}
		}
		if ( isset( $_GET['ad_form_state'] ) ) {
			$fstate = sanitize_key( wp_unslash( (string) $_GET['ad_form_state'] ) );
			if ( in_array( $fstate, array( 'submitted', 'error' ), true ) ) {
				$mapped['ad_form_state'] = $fstate;
			}
		}
		if ( isset( $_GET['brief_ref'] ) ) {
			$mapped['brief_ref'] = sanitize_text_field( wp_unslash( (string) $_GET['brief_ref'] ) );
		}
		if ( isset( $_GET['ref'] ) ) {
			$mapped['ref'] = sanitize_text_field( wp_unslash( (string) $_GET['ref'] ) );
		}
		if ( isset( $_GET['claim_token'] ) ) {
			$mapped['claim_token'] = sanitize_text_field( wp_unslash( (string) $_GET['claim_token'] ) );
		}
		if ( isset( $_GET['ad_notice'] ) ) {
			$mapped['ad_notice'] = sanitize_key( wp_unslash( (string) $_GET['ad_notice'] ) );
		}
		if ( isset( $_GET['key'] ) ) {
			$mapped['key'] = sanitize_text_field( wp_unslash( (string) $_GET['key'] ) );
		}
		if ( isset( $_GET['login'] ) ) {
			$mapped['login'] = sanitize_user( wp_unslash( (string) $_GET['login'] ), true );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$target_url = PortalHelpers::get_portal_url( $mapped );
		wp_safe_redirect( $target_url, 302 );
		exit;
	}

	/**
	 * Detect legacy /client-portal/ page requests safely.
	 */
	private function is_legacy_portal_page_request(): bool {
		if ( is_page( 'client-portal' ) ) {
			return true;
		}

		$post = get_post();
		if ( $post instanceof \WP_Post ) {
			if ( has_shortcode( $post->post_content, 'archondigital_client_portal' ) ) {
				return true;
			}
			if ( function_exists( 'has_block' ) && has_block( 'archondigital/client-portal', $post ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Structure WooCommerce My Account menu items into the 7 unified sections + Logout.
	 *
	 * @param array<string, string> $items Existing menu items.
	 * @return array<string, string>
	 */
	public function filter_account_menu_items( array $items ): array {
		$unified = array(
			'dashboard'        => __( 'Ringkasan', 'archondigital-client-portal' ),
			'orders'           => __( 'Pesanan & Pembayaran', 'archondigital-client-portal' ),
			self::EP_PROJECTS  => __( 'Proyek & Progress', 'archondigital-client-portal' ),
			self::EP_BRIEFS    => __( 'Client Brief', 'archondigital-client-portal' ),
			self::EP_MESSAGES  => __( 'Pesan & Notifikasi', 'archondigital-client-portal' ),
			'downloads'        => __( 'Download', 'archondigital-client-portal' ),
			'edit-account'     => __( 'Profil & Pengaturan Akun', 'archondigital-client-portal' ),
		);

		if ( isset( $items['customer-logout'] ) ) {
			$unified['customer-logout'] = __( 'Keluar', 'archondigital-client-portal' );
		}

		return $unified;
	}

	/**
	 * Keep "Profil & Pengaturan Akun" active in sidebar while editing Billing/Shipping addresses.
	 *
	 * @param string[] $classes  Existing CSS classes.
	 * @param string   $endpoint Navigation endpoint slug.
	 * @return string[]
	 */
	public function filter_menu_item_classes( array $classes, string $endpoint ): array {
		if ( ! function_exists( 'is_wc_endpoint_url' ) ) {
			return $classes;
		}

		if (
			'orders' === $endpoint
			&& is_wc_endpoint_url( 'view-order' )
			&& ! in_array( 'is-active', $classes, true )
		) {
			$classes[] = 'is-active';
		}

		if (
			'edit-account' === $endpoint
			&& is_wc_endpoint_url( 'edit-address' )
			&& ! in_array( 'is-active', $classes, true )
		) {
			$classes[] = 'is-active';
		}

		return $classes;
	}

	/**
	 * Render responsive mobile navigation toggle bar above My Account navigation.
	 */
	public function render_mobile_menu_toggle_bar(): void {
		$current_label = $this->get_current_section_label();
		?>
		<div class="ad-wc-account-mobile-bar">
			<span class="ad-wc-account-mobile-bar__title"><?php echo esc_html( $current_label ); ?></span>
			<button
				type="button"
				class="ad-btn ad-btn-outline-light ad-wc-account-menu-toggle"
				data-ad-wc-menu-toggle
				aria-expanded="false"
				aria-label="<?php echo esc_attr__( 'Buka menu dashboard pelanggan', 'archondigital-client-portal' ); ?>"
			>
				<?php echo esc_html__( 'Menu Dashboard', 'archondigital-client-portal' ); ?>
			</button>
		</div>
		<?php
	}

	/**
	 * Resolve active section label for mobile toggle bar.
	 */
	private function get_current_section_label(): string {
		if ( function_exists( 'is_wc_endpoint_url' ) ) {
			if ( is_wc_endpoint_url( 'orders' ) || is_wc_endpoint_url( 'view-order' ) ) {
				return __( 'Pesanan & Pembayaran', 'archondigital-client-portal' );
			}
			if ( is_wc_endpoint_url( self::EP_PROJECTS ) ) {
				return __( 'Proyek & Progress', 'archondigital-client-portal' );
			}
			if ( is_wc_endpoint_url( self::EP_BRIEFS ) ) {
				return __( 'Client Brief', 'archondigital-client-portal' );
			}
			if ( is_wc_endpoint_url( self::EP_MESSAGES ) ) {
				return __( 'Pesan & Notifikasi', 'archondigital-client-portal' );
			}
			if ( is_wc_endpoint_url( 'downloads' ) ) {
				return __( 'Download', 'archondigital-client-portal' );
			}
			if ( is_wc_endpoint_url( 'edit-account' ) || is_wc_endpoint_url( 'edit-address' ) ) {
				return __( 'Profil & Pengaturan Akun', 'archondigital-client-portal' );
			}
		}

		return __( 'Ringkasan', 'archondigital-client-portal' );
	}

	public function title_orders( string $title ): string {
		return __( 'Pesanan & Pembayaran', 'archondigital-client-portal' );
	}

	public function title_view_order( string $title ): string {
		$order_id = absint( get_query_var( 'view-order' ) );
		if ( $order_id > 0 && function_exists( 'wc_get_order' ) && is_user_logged_in() ) {
			$order = wc_get_order( $order_id );
			if (
				$order instanceof \WC_Order
				&& ! ( $order instanceof \WC_Order_Refund )
				&& ( (int) $order->get_customer_id() === get_current_user_id() || current_user_can( 'manage_woocommerce' ) )
			) {
				return sprintf(
					/* translators: %s: WooCommerce order number */
					__( 'Detail Pesanan #%s', 'archondigital-client-portal' ),
					$order->get_order_number()
				);
			}
		}

		return __( 'Detail Pesanan', 'archondigital-client-portal' );
	}

	public function title_downloads( string $title ): string {
		return __( 'Download Produk Digital', 'archondigital-client-portal' );
	}

	public function title_profile( string $title ): string {
		return __( 'Profil & Pengaturan Akun', 'archondigital-client-portal' );
	}

	public function title_addresses( string $title ): string {
		return __( 'Alamat Penagihan & Pengiriman', 'archondigital-client-portal' );
	}

	public function title_projects( string $title ): string {
		return __( 'Proyek & Progress', 'archondigital-client-portal' );
	}

	public function title_briefs( string $title ): string {
		return __( 'Client Brief', 'archondigital-client-portal' );
	}

	public function title_messages_notifications( string $title ): string {
		return __( 'Pesan & Notifikasi', 'archondigital-client-portal' );
	}

	/**
	 * Render one-time flash notices generated by portal POST actions inside My Account content area.
	 */
	public function render_portal_flash_notice(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$flash = PortalHelpers::consume_flash( 'portal_' . get_current_user_id() );
		if ( null === $flash ) {
			return;
		}
		?>
		<div class="ad-portal-root">
			<div class="ad-portal-alert ad-portal-alert--<?php echo esc_attr( $flash['type'] ); ?>" role="status">
				<?php echo esc_html( $flash['message'] ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Route WooCommerce `myaccount/dashboard.php` and `?auth=...` login templates safely to unified views.
	 *
	 * @param string $template      Resolved template path.
	 * @param string $template_name Template relative name.
	 */
	public function filter_wc_account_templates( string $template, string $template_name ): string {
		if ( 'myaccount/navigation.php' === $template_name && is_user_logged_in() ) {
			$override = ARCHONDIGITAL_PORTAL_DIR . 'templates/wc-dashboard-navigation.php';
			if ( file_exists( $override ) ) {
				return $override;
			}
		}

		if ( 'myaccount/dashboard.php' === $template_name && is_user_logged_in() ) {
			$override = ARCHONDIGITAL_PORTAL_DIR . 'templates/wc-dashboard-overview.php';
			if ( file_exists( $override ) ) {
				return $override;
			}
		}

		if ( 'myaccount/orders.php' === $template_name && is_user_logged_in() ) {
			$override = ARCHONDIGITAL_PORTAL_DIR . 'templates/wc-dashboard-orders.php';
			if ( file_exists( $override ) ) {
				return $override;
			}
		}

		if ( 'myaccount/view-order.php' === $template_name && is_user_logged_in() ) {
			$override = ARCHONDIGITAL_PORTAL_DIR . 'templates/wc-dashboard-order-details.php';
			if ( file_exists( $override ) ) {
				return $override;
			}
		}

		if ( 'myaccount/downloads.php' === $template_name && is_user_logged_in() ) {
			$override = ARCHONDIGITAL_PORTAL_DIR . 'templates/wc-dashboard-downloads.php';
			if ( file_exists( $override ) ) {
				return $override;
			}
		}

		if ( 'myaccount/form-edit-account.php' === $template_name && is_user_logged_in() ) {
			$override = ARCHONDIGITAL_PORTAL_DIR . 'templates/wc-dashboard-edit-account.php';
			if ( file_exists( $override ) ) {
				return $override;
			}
		}

		if ( 'myaccount/my-address.php' === $template_name && is_user_logged_in() ) {
			$override = ARCHONDIGITAL_PORTAL_DIR . 'templates/wc-dashboard-my-address.php';
			if ( file_exists( $override ) ) {
				return $override;
			}
		}

		if ( 'myaccount/form-edit-address.php' === $template_name && is_user_logged_in() ) {
			$override = ARCHONDIGITAL_PORTAL_DIR . 'templates/wc-dashboard-edit-address.php';
			if ( file_exists( $override ) ) {
				return $override;
			}
		}

		if ( 'myaccount/form-login.php' === $template_name && ! is_user_logged_in() ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- View mode routing only.
			$auth = isset( $_GET['auth'] ) ? sanitize_key( wp_unslash( (string) $_GET['auth'] ) ) : '';
			if ( in_array( $auth, array( 'register', 'forgot', 'reset', 'verify' ), true ) ) {
				$override = ARCHONDIGITAL_PORTAL_DIR . 'templates/wc-auth-bridge.php';
				if ( file_exists( $override ) ) {
					return $override;
				}
			}
		}

		return $template;
	}

	/**
	 * Display portal auth flash messages (verification success, reset confirmation, logout) above WC login form.
	 */
	public function render_auth_flash_notice(): void {
		$flash = PortalHelpers::consume_flash( 'auth' );
		if ( null === $flash ) {
			return;
		}
		?>
		<div class="ad-portal-root">
			<div class="ad-portal-alert ad-portal-alert--<?php echo esc_attr( $flash['type'] ); ?>" role="status">
				<?php echo esc_html( $flash['message'] ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Provide single-auth portal links (Register, Resend Verification, Guest Brief) beneath WC login form.
	 */
	public function render_login_portal_links(): void {
		$wc_reg_enabled = 'yes' === get_option( 'woocommerce_enable_myaccount_registration', 'no' );
		?>
		<div class="ad-portal-root ad-wc-auth-links">
			<?php if ( ! $wc_reg_enabled ) : ?>
				<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'auth' => 'register' ) ) ); ?>">
					<?php echo esc_html__( 'Daftar Akun Pelanggan', 'archondigital-client-portal' ); ?>
				</a>
			<?php endif; ?>
			<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'auth' => 'verify' ) ) ); ?>">
				<?php echo esc_html__( 'Kirim Ulang Verifikasi Email', 'archondigital-client-portal' ); ?>
			</a>
			<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_brief_url() ); ?>">
				<?php echo esc_html__( 'Kirim Client Brief sebagai Tamu', 'archondigital-client-portal' ); ?>
			</a>
		</div>
		<?php
	}

	/**
	 * Render Proyek & Progress endpoint with strict auth & capability verification.
	 */
	public function render_projects_endpoint(): void {
		if ( ! $this->assert_portal_access() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output escaped inside DashboardViews.
		echo ( new DashboardViews() )->render_projects_section( wp_get_current_user() );
	}

	/**
	 * Render Client Brief endpoint with strict auth & capability verification.
	 */
	public function render_briefs_endpoint(): void {
		if ( ! $this->assert_portal_access() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output escaped inside DashboardViews.
		echo ( new DashboardViews() )->render_brief_workspace( wp_get_current_user() );
	}

	/**
	 * Render Pesan & Notifikasi endpoint with strict auth & capability verification.
	 */
	public function render_messages_endpoint(): void {
		if ( ! $this->assert_portal_access() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output escaped inside DashboardViews.
		echo ( new DashboardViews() )->render_messages_notifications_workspace( wp_get_current_user() );
	}

	/**
	 * Verify logged-in user and portal client capability before rendering custom endpoint content.
	 */
	private function assert_portal_access(): bool {
		if ( ! is_user_logged_in() ) {
			echo '<div class="ad-portal-root"><div class="ad-portal-alert ad-portal-alert--error">'
				. esc_html__( 'Silakan masuk terlebih dahulu untuk mengakses dashboard ini.', 'archondigital-client-portal' )
				. '</div></div>';
			return false;
		}

		if ( ! current_user_can( Roles::CAP_ACCESS ) ) {
			echo '<div class="ad-portal-root"><div class="ad-portal-alert ad-portal-alert--error">'
				. esc_html__( 'Akun Anda tidak memiliki akses ke fitur Client Portal.', 'archondigital-client-portal' )
				. '</div></div>';
			return false;
		}

		return true;
	}

	/**
	 * Clarify Payment/Order Status boundary above WooCommerce Orders list.
	 *
	 * @param mixed $has_orders Whether customer has orders.
	 */
	public function render_orders_intro( $has_orders = false ): void {
		$has_orders_flag = (bool) $has_orders;
		?>
		<div class="ad-portal-root" style="margin-bottom:20px;">
			<div class="ad-portal-card ad-portal-card--padded">
				<div class="ad-portal-card-head" style="margin-bottom:6px;">
					<h2 class="ad-portal-h2" style="margin:0;"><?php echo esc_html__( 'Pesanan & Status Pembayaran', 'archondigital-client-portal' ); ?></h2>
					<?php if ( $has_orders_flag ) : ?>
						<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'downloads' ) ) ); ?>">
							<?php echo esc_html__( 'Lihat File Download →', 'archondigital-client-portal' ); ?>
						</a>
					<?php endif; ?>
				</div>
				<p class="ad-portal-muted" style="margin:0;">
					<?php echo esc_html__( 'Daftar berikut menampilkan seluruh transaksi toko, status verifikasi pembayaran (Midtrans / Transfer Bank / Check), serta akses faktur detail pesanan.', 'archondigital-client-portal' ); ?>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render HPOS-safe payment and Midtrans transaction metadata inside view-order.
	 *
	 * @param mixed $order WooCommerce order instance.
	 */
	public function render_order_payment_meta( $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'view-order' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Ownership check and escaping inside DashboardViews.
		echo ( new DashboardViews() )->render_order_payment_details( $order );
	}

	/**
	 * Display digital download access explanation above WooCommerce downloads table.
	 */
	public function render_downloads_intro(): void {
		?>
		<div class="ad-portal-root" style="margin-bottom:20px;">
			<div class="ad-portal-card ad-portal-card--padded">
				<h2 class="ad-portal-h2" style="margin-bottom:6px;"><?php echo esc_html__( 'Unduhan Produk Digital Terotorisasi', 'archondigital-client-portal' ); ?></h2>
				<p class="ad-portal-muted" style="margin:0;">
					<?php echo esc_html__( 'File produk digital tersedia di sini setelah pesanan WooCommerce Anda berstatus terbayar / selesai dan hak akses unduhan aktif.', 'archondigital-client-portal' ); ?>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Profile & Addresses sub-nav on edit-account.
	 */
	public function render_profile_subnav(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside DashboardViews.
		echo ( new DashboardViews() )->render_account_subnav( 'profile' );
	}

	/**
	 * Render Profile & Addresses sub-nav on edit-address.
	 */
	public function render_addresses_subnav(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside DashboardViews.
		echo ( new DashboardViews() )->render_account_subnav( 'addresses' );
	}

	/**
	 * Inject Client Portal contact metadata inside WooCommerce Edit Account form.
	 */
	public function render_extra_profile_fields(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$user = wp_get_current_user();
		if ( ! $user instanceof \WP_User || ! $user->exists() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside DashboardViews.
		echo ( new DashboardViews() )->render_profile_extra_fields( $user );
	}

	/**
	 * Show direct Billing & Shipping Address shortcut card below Edit Account form.
	 */
	public function render_addresses_shortcut_card(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}
		?>
		<div class="ad-portal-root" style="margin-top:24px;">
			<div class="ad-portal-card ad-portal-card--padded">
				<div class="ad-portal-card-head" style="margin-bottom:6px;">
					<h3 class="ad-portal-h3" style="margin:0;"><?php echo esc_html__( 'Alamat Penagihan & Pengiriman', 'archondigital-client-portal' ); ?></h3>
					<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'addresses' ) ) ); ?>">
						<?php echo esc_html__( 'Kelola Alamat →', 'archondigital-client-portal' ); ?>
					</a>
				</div>
				<p class="ad-portal-muted" style="margin:0;">
					<?php echo esc_html__( 'Perbarui alamat penagihan atau pengiriman WooCommerce Anda untuk proses checkout yang lebih cepat.', 'archondigital-client-portal' ); ?>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Validate optional Client Portal phone field during WooCommerce Edit Account submit.
	 *
	 * @param \WP_Error $errors Validation errors object.
	 * @param mixed     $user   Updated user object prepared by WooCommerce.
	 */
	public function validate_extra_profile_fields( \WP_Error $errors, $user = null ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce already verified by WC_Form_Handler::save_account_details().
		$phone = isset( $_POST['ad_phone'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_phone'] ) ) : '';
		if ( '' !== $phone && ! preg_match( '/^[0-9+\-\s()]{6,25}$/', $phone ) ) {
			$errors->add( 'ad_phone_invalid', __( 'Format nomor WhatsApp / telepon tidak valid.', 'archondigital-client-portal' ) );
		}
	}

	/**
	 * Save Client Portal metadata fields atomically when WooCommerce Edit Account succeeds.
	 *
	 * @param int $user_id Saved user ID.
	 */
	public function save_extra_profile_fields( int $user_id ): void {
		if ( $user_id <= 0 || $user_id !== get_current_user_id() ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce already verified by WC_Form_Handler::save_account_details().
		$business_name = isset( $_POST['ad_business_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_business_name'] ) ) : '';
		$phone         = isset( $_POST['ad_phone'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_phone'] ) ) : '';
		$contact_note  = isset( $_POST['ad_contact_note'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['ad_contact_note'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		update_user_meta( $user_id, AuthModule::META_BUSINESS_NAME, mb_substr( $business_name, 0, 190 ) );
		update_user_meta( $user_id, AuthModule::META_PHONE, $phone );
		update_user_meta( $user_id, AuthModule::META_CONTACT_NOTE, mb_substr( $contact_note, 0, 500 ) );
	}
}
