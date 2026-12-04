<?php
/**
 * Authenticated Unified Customer Dashboard views.
 * Strictly renders owner-scoped real WooCommerce CRUD & Client Portal database records with honest empty states.
 *
 * @package ArchonDigital\ClientPortal\Views
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Views;

use ArchonDigital\ClientPortal\Modules\AuthModule;
use ArchonDigital\ClientPortal\Modules\BriefModule;
use ArchonDigital\ClientPortal\Modules\CommunicationModule;
use ArchonDigital\ClientPortal\Repositories\BriefRepository;
use ArchonDigital\ClientPortal\Repositories\MessageRepository;
use ArchonDigital\ClientPortal\Repositories\NotificationRepository;
use ArchonDigital\ClientPortal\Repositories\ProjectRepository;
use ArchonDigital\ClientPortal\Repositories\ServiceRequestRepository;
use ArchonDigital\ClientPortal\Security\Roles;
use ArchonDigital\ClientPortal\Support\PortalHelpers;

defined( 'ABSPATH' ) || exit;

/**
 * Class DashboardViews
 */
final class DashboardViews {

	/**
	 * Repositories & helpers.
	 */
	private BriefRepository $briefs;
	private ServiceRequestRepository $requests;
	private ProjectRepository $projects;
	private MessageRepository $messages;
	private NotificationRepository $notifications;
	private CommunicationModule $communication;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->briefs        = new BriefRepository();
		$this->requests      = new ServiceRequestRepository();
		$this->projects      = new ProjectRepository();
		$this->messages      = new MessageRepository();
		$this->notifications = new NotificationRepository();
		$this->communication = new CommunicationModule();
	}

	/**
	 * Render standalone fallback portal workspace (used when WooCommerce is inactive).
	 *
	 * @param \WP_User $user        Authenticated WP user.
	 * @param bool     $show_header Whether to include Stage 2 Page Header + H1.
	 */
	public function render( \WP_User $user, bool $show_header = true ): string {
		$user_id = (int) $user->ID;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Navigation tab routing.
		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'overview';
		$allowed = array( 'overview', 'briefs', 'claim', 'requests', 'projects', 'messages', 'notifications', 'profile' );
		if ( ! in_array( $tab, $allowed, true ) ) {
			$tab = 'overview';
		}

		$briefs_count   = $this->briefs->count_by_user( $user_id );
		$requests_count = $this->requests->count_by_user( $user_id );
		$projects_count = $this->projects->count_by_user( $user_id );
		$unread_msgs    = $this->messages->count_unread_for_client( $user_id );
		$unread_notifs  = $this->notifications->count_unread( $user_id );
		$flash          = PortalHelpers::consume_flash( 'portal_' . $user_id );

		$nav_items = array(
			'overview'      => __( 'Ringkasan', 'archondigital-client-portal' ),
			'briefs'        => sprintf( '%s (%d)', __( 'Client Brief', 'archondigital-client-portal' ), $briefs_count ),
			'claim'         => __( 'Klaim Brief Tamu', 'archondigital-client-portal' ),
			'requests'      => sprintf( '%s (%d)', __( 'Permintaan Layanan', 'archondigital-client-portal' ), $requests_count ),
			'projects'      => sprintf( '%s (%d)', __( 'Proyek & Progress', 'archondigital-client-portal' ), $projects_count ),
			'messages'      => $unread_msgs > 0
				? sprintf( '%s (%d)', __( 'Pesan', 'archondigital-client-portal' ), $unread_msgs )
				: __( 'Pesan', 'archondigital-client-portal' ),
			'notifications' => $unread_notifs > 0
				? sprintf( '%s (%d)', __( 'Notifikasi', 'archondigital-client-portal' ), $unread_notifs )
				: __( 'Notifikasi', 'archondigital-client-portal' ),
			'profile'       => __( 'Profil & Pengaturan Akun', 'archondigital-client-portal' ),
		);

		ob_start();
		?>
		<div class="ad-portal-root">
			<?php if ( $show_header ) : ?>
				<section class="ad-portal-page-header">
					<div class="ad-container-wide">
						<nav class="ad-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-client-portal' ); ?>">
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-client-portal' ); ?></a>
							<span aria-hidden="true">/</span>
							<span><?php echo esc_html__( 'Dashboard Pelanggan', 'archondigital-client-portal' ); ?></span>
						</nav>
						<div class="ad-portal-header-row">
							<div>
								<h1><?php echo esc_html__( 'Dashboard Pelanggan ArchonDigital', 'archondigital-client-portal' ); ?></h1>
								<p class="ad-portal-lead">
									<?php
									echo esc_html(
										sprintf(
											/* translators: 1: display name, 2: email */
											__( 'Masuk sebagai %1$s (%2$s)', 'archondigital-client-portal' ),
											$user->display_name,
											$user->user_email
										)
									);
									?>
								</p>
							</div>
							<div class="ad-portal-actions">
								<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'briefs', 'section' => 'new' ) ) ); ?>"><?php echo esc_html__( '+ Kirim Brief Baru', 'archondigital-client-portal' ); ?></a>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-logout-form">
									<input type="hidden" name="action" value="ad_portal_logout" />
									<?php wp_nonce_field( 'ad_portal_logout', 'ad_logout_nonce' ); ?>
									<button type="submit" class="ad-btn ad-btn-outline-light"><?php echo esc_html__( 'Keluar', 'archondigital-client-portal' ); ?></button>
								</form>
							</div>
						</div>
					</div>
				</section>
			<?php endif; ?>

			<section class="ad-portal-section ad-portal-workspace-bg">
				<div class="ad-container-wide">
					<div class="ad-portal-mobile-bar">
						<span class="ad-portal-mobile-bar__title"><?php echo esc_html( $nav_items[ $tab ] ?? __( 'Dashboard Pelanggan', 'archondigital-client-portal' ) ); ?></span>
						<button type="button" class="ad-btn ad-btn-outline-light" data-ad-portal-menu-toggle aria-expanded="false" aria-controls="ad-portal-sidebar-nav">
							<?php echo esc_html__( 'Menu Dashboard', 'archondigital-client-portal' ); ?>
						</button>
					</div>

					<div class="ad-portal-layout">
						<aside id="ad-portal-sidebar-nav" class="ad-portal-sidebar" data-ad-portal-sidebar aria-label="<?php echo esc_attr__( 'Navigasi Dashboard Pelanggan', 'archondigital-client-portal' ); ?>">
							<nav class="ad-portal-nav">
								<?php foreach ( $nav_items as $slug => $label ) : ?>
									<a
										class="ad-portal-nav__item <?php echo $slug === $tab ? 'is-active' : ''; ?>"
										href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => $slug ) ) ); ?>"
										<?php echo $slug === $tab ? 'aria-current="page"' : ''; ?>
									><?php echo esc_html( $label ); ?></a>
								<?php endforeach; ?>
							</nav>
							<div class="ad-portal-sidebar__footer">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-logout-form">
									<input type="hidden" name="action" value="ad_portal_logout" />
									<?php wp_nonce_field( 'ad_portal_logout', 'ad_logout_nonce' ); ?>
									<button type="submit" class="ad-portal-nav__item ad-portal-nav__item--button"><?php echo esc_html__( 'Keluar dari Akun', 'archondigital-client-portal' ); ?></button>
								</form>
							</div>
						</aside>

						<div class="ad-portal-main">
							<?php if ( null !== $flash ) : ?>
								<div class="ad-portal-alert ad-portal-alert--<?php echo esc_attr( $flash['type'] ); ?>" role="status">
									<?php echo esc_html( $flash['message'] ); ?>
								</div>
							<?php endif; ?>

							<?php
							switch ( $tab ) {
								case 'briefs':
									$this->render_briefs_tab( $user_id );
									break;
								case 'claim':
									$this->render_claim_tab( $user );
									break;
								case 'requests':
									$this->render_requests_tab( $user_id );
									break;
								case 'projects':
									$this->render_projects_tab( $user_id );
									break;
								case 'messages':
									$this->render_messages_tab( $user_id );
									break;
								case 'notifications':
									$this->render_notifications_tab( $user_id );
									break;
								case 'profile':
									$this->render_profile_tab( $user );
									break;
								default:
									$this->render_unified_overview_body( $user );
									break;
							}
							?>
						</div>
					</div>
				</div>
			</section>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render Unified Overview (Ringkasan) inside WooCommerce My Account Dashboard.
	 */
	public function render_unified_overview( \WP_User $user ): string {
		$user_id       = (int) $user->ID;
		$unread_msgs   = $this->messages->count_unread_for_client( $user_id );
		$unread_notifs = $this->notifications->count_unread( $user_id );
		$unread_total  = $unread_msgs + $unread_notifs;
		$initials      = $this->build_user_initials( $user->display_name );
		$notifs_url    = PortalHelpers::get_portal_url( array( 'tab' => 'notifications' ) );

		ob_start();
		?>
		<div class="ad-portal-root ad-unified-section ad-overview-shell">
			<!-- Compact Top Bar -->
			<header class="ad-overview-topbar">
				<nav class="ad-overview-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-client-portal' ); ?>">
					<span class="ad-overview-breadcrumb__root"><?php echo esc_html__( 'Portal Pelanggan', 'archondigital-client-portal' ); ?></span>
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<polyline points="9 18 15 12 9 6"></polyline>
					</svg>
					<span class="ad-overview-breadcrumb__current"><?php echo esc_html__( 'Ringkasan', 'archondigital-client-portal' ); ?></span>
				</nav>

				<div class="ad-overview-topbar__right">
					<a
						class="ad-overview-bell"
						href="<?php echo esc_url( $notifs_url ); ?>"
						aria-label="<?php echo esc_attr( sprintf( __( 'Notifikasi belum dibaca: %d', 'archondigital-client-portal' ), $unread_total ) ); ?>"
					>
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
							<path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
						</svg>
						<?php if ( $unread_total > 0 ) : ?>
							<span class="ad-overview-bell__dot" aria-hidden="true"></span>
						<?php endif; ?>
					</a>

					<div class="ad-overview-topbar__divider" aria-hidden="true"></div>

					<div class="ad-overview-topbar__user">
						<div class="ad-overview-topbar__avatar" aria-hidden="true"><?php echo esc_html( $initials ); ?></div>
						<span class="ad-overview-topbar__email"><?php echo esc_html( $user->user_email ); ?></span>
					</div>
				</div>
			</header>

			<div class="ad-overview-workspace">
				<?php $this->render_unified_overview_body( $user ); ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Build 1-2 character uppercase initials from a display name.
	 */
	private function build_user_initials( string $name ): string {
		$trimmed = trim( $name );
		if ( '' === $trimmed ) {
			return 'AD';
		}

		$parts = preg_split( '/\s+/', $trimmed );
		if ( ! is_array( $parts ) || empty( $parts ) ) {
			return 'AD';
		}

		$first  = mb_substr( (string) $parts[0], 0, 1 );
		$second = count( $parts ) > 1 ? mb_substr( (string) end( $parts ), 0, 1 ) : '';

		return strtoupper( $first . $second );
	}

	/**
	 * Format timestamp as concise relative Indonesian string for Overview cards.
	 */
	private function format_overview_time( ?string $datetime, bool $with_clock = false ): string {
		if ( null === $datetime || '' === trim( $datetime ) || '0000-00-00' === substr( $datetime, 0, 10 ) ) {
			return '—';
		}

		$timestamp = strtotime( $datetime . ' UTC' );
		if ( false === $timestamp ) {
			return PortalHelpers::format_date( $datetime, false );
		}

		$now       = time();
		$diff      = $now - $timestamp;
		$day_start = strtotime( wp_date( 'Y-m-d 00:00:00', $now ) );
		$msg_day   = strtotime( wp_date( 'Y-m-d 00:00:00', $timestamp ) );

		if ( false !== $day_start && false !== $msg_day ) {
			if ( $msg_day === $day_start ) {
				if ( $with_clock ) {
					return wp_date( 'H:i', $timestamp );
				}
				if ( $diff >= 0 && $diff < 3600 ) {
					$mins = max( 1, (int) floor( $diff / 60 ) );
					return sprintf( __( '%d menit lalu', 'archondigital-client-portal' ), $mins );
				}
				if ( $diff >= 3600 ) {
					$hours = max( 1, (int) floor( $diff / 3600 ) );
					return sprintf( __( '%d jam lalu', 'archondigital-client-portal' ), $hours );
				}
			} elseif ( $day_start - $msg_day === DAY_IN_SECONDS ) {
				return __( 'Kemarin', 'archondigital-client-portal' );
			}
		}

		return wp_date( 'd M Y', $timestamp );
	}

	/**
	 * Map WooCommerce order status slug to Overview pill dot + label style.
	 *
	 * @return array{class: string, label: string}
	 */
	private function get_overview_order_status_badge( string $status_slug ): array {
		$clean = str_replace( 'wc-', '', strtolower( $status_slug ) );
		$label = function_exists( 'wc_get_order_status_name' ) ? (string) wc_get_order_status_name( $status_slug ) : $status_slug;

		if ( 'completed' === $clean ) {
			return array(
				'class' => 'ad-ov-badge--success',
				'label' => '' !== $label ? $label : __( 'Selesai', 'archondigital-client-portal' ),
			);
		}

		if ( 'processing' === $clean ) {
			return array(
				'class' => 'ad-ov-badge--info',
				'label' => '' !== $label ? $label : __( 'Diproses', 'archondigital-client-portal' ),
			);
		}

		if ( in_array( $clean, array( 'pending', 'on-hold' ), true ) ) {
			return array(
				'class' => 'ad-ov-badge--warning',
				'label' => 'pending' === $clean
					? __( 'Menunggu Pembayaran', 'archondigital-client-portal' )
					: ( '' !== $label ? $label : __( 'Ditahan', 'archondigital-client-portal' ) ),
			);
		}

		if ( in_array( $clean, array( 'cancelled', 'failed', 'refunded' ), true ) ) {
			return array(
				'class' => 'ad-ov-badge--danger',
				'label' => $label,
			);
		}

		return array(
			'class' => 'ad-ov-badge--neutral',
			'label' => $label,
		);
	}

	/**
	 * Map project status key to Indonesian Overview badge class and label.
	 *
	 * @return array{class: string, label: string, bar: string}
	 */
	private function get_overview_project_style( string $status ): array {
		$labels = PortalHelpers::get_project_statuses();

		if ( 'completed' === $status ) {
			return array(
				'class' => 'ad-ov-badge--success',
				'label' => $labels[ $status ] ?? __( 'Selesai', 'archondigital-client-portal' ),
				'bar'   => 'is-completed',
			);
		}

		if ( in_array( $status, array( 'review', 'revision', 'on_hold' ), true ) ) {
			return array(
				'class' => 'ad-ov-badge--warning',
				'label' => $labels[ $status ] ?? __( 'Review', 'archondigital-client-portal' ),
				'bar'   => 'is-review',
			);
		}

		return array(
			'class' => 'ad-ov-badge--info',
			'label' => 'in_progress' === $status
				? __( 'Sedang Dikerjakan', 'archondigital-client-portal' )
				: ( $labels[ $status ] ?? $status ),
			'bar'   => 'is-active',
		);
	}

	/**
	 * Render unified overview welcome banner, 4 KPI cards, and 2-column summary panels (HPOS + Portal safe).
	 */
	private function render_unified_overview_body( \WP_User $user ): void {
		$user_id       = (int) $user->ID;
		$business_name = (string) get_user_meta( $user_id, AuthModule::META_BUSINESS_NAME, true );
		$user_initials = $this->build_user_initials( $user->display_name );
		$identity_line = '' !== trim( $business_name )
			? sprintf( '%s • %s', $user->display_name, $business_name )
			: $user->display_name;

		$unread_msgs   = $this->messages->count_unread_for_client( $user_id );
		$unread_notifs = $this->notifications->count_unread( $user_id );

		$wc_active    = PortalHelpers::is_unified_my_account_active();
		$orders_count = ( $wc_active && function_exists( 'wc_get_customer_order_count' ) )
			? (int) wc_get_customer_order_count( $user_id )
			: 0;

		$recent_orders        = array();
		$pending_orders_count = 0;
		if ( $wc_active && function_exists( 'wc_get_orders' ) ) {
			$queried_orders = wc_get_orders(
				array(
					'customer_id' => $user_id,
					'limit'       => 3,
					'orderby'     => 'date',
					'order'       => 'DESC',
				)
			);
			if ( is_array( $queried_orders ) ) {
				foreach ( $queried_orders as $order ) {
					if ( $order instanceof \WC_Order && (int) $order->get_customer_id() === $user_id ) {
						$recent_orders[] = $order;
					}
				}
			}

			$pending_order_ids = wc_get_orders(
				array(
					'customer_id' => $user_id,
					'status'      => array( 'wc-pending', 'wc-on-hold' ),
					'return'      => 'ids',
					'limit'       => -1,
				)
			);
			$pending_orders_count = is_array( $pending_order_ids ) ? count( $pending_order_ids ) : 0;
		}

		$all_projects          = $this->projects->get_by_user( $user_id );
		$active_projects       = array();
		$review_projects_count = 0;

		foreach ( $all_projects as $prj ) {
			if ( 'completed' !== $prj->status ) {
				$active_projects[] = $prj;
				if ( in_array( $prj->status, array( 'review', 'revision' ), true ) ) {
					++$review_projects_count;
				}
			}
		}

		$active_projects_count = count( $active_projects );
		$featured_projects     = array_slice( ! empty( $active_projects ) ? $active_projects : $all_projects, 0, 2 );

		$all_briefs          = $this->briefs->get_by_user( $user_id );
		$all_requests        = $this->requests->get_by_user( $user_id );
		$brief_service_total = count( $all_briefs ) + count( $all_requests );

		$pending_review_statuses = array( 'submitted', 'under_review', 'need_more_info' );
		$pending_brief_count     = 0;
		$services                = PortalHelpers::get_service_types();
		$brief_statuses          = PortalHelpers::get_brief_statuses();
		$request_statuses        = PortalHelpers::get_request_statuses();
		$combined_brief_items    = array();

		foreach ( $all_briefs as $brief ) {
			if ( in_array( (string) $brief->status, $pending_review_statuses, true ) ) {
				++$pending_brief_count;
			}
			$service_label = $services[ $brief->service_type ] ?? $brief->service_type;
			$desc_excerpt  = trim( (string) $brief->project_description );
			$title         = '' !== $desc_excerpt
				? sprintf( '%s — %s', $service_label, wp_trim_words( $desc_excerpt, 5 ) )
				: sprintf( '%s (%s)', $service_label, $brief->reference_code );
			$ts = strtotime( (string) $brief->created_at . ' UTC' );

			$combined_brief_items[] = array(
				'timestamp'  => false !== $ts ? $ts : 0,
				'title'      => $title,
				'date_label' => sprintf( __( 'Dikirim %s', 'archondigital-client-portal' ), PortalHelpers::format_date( (string) $brief->created_at, false ) ),
				'status'     => (string) $brief->status,
				'label'      => $brief_statuses[ $brief->status ] ?? (string) $brief->status,
				'url'        => PortalHelpers::get_portal_url(
					array(
						'tab'      => 'briefs',
						'brief_id' => (int) $brief->id,
					)
				),
			);
		}

		foreach ( $all_requests as $req ) {
			if ( in_array( (string) $req->status, $pending_review_statuses, true ) ) {
				++$pending_brief_count;
			}
			$ts = strtotime( (string) $req->created_at . ' UTC' );

			$combined_brief_items[] = array(
				'timestamp'  => false !== $ts ? $ts : 0,
				'title'      => (string) $req->title,
				'date_label' => sprintf( __( 'Dikirim %s', 'archondigital-client-portal' ), PortalHelpers::format_date( (string) $req->created_at, false ) ),
				'status'     => (string) $req->status,
				'label'      => $request_statuses[ $req->status ] ?? (string) $req->status,
				'url'        => PortalHelpers::get_portal_url(
					array(
						'tab'        => 'requests',
						'request_id' => (int) $req->id,
					)
				) . '#request-' . (int) $req->id,
			);
		}

		usort(
			$combined_brief_items,
			static function ( array $a, array $b ): int {
				return (int) $b['timestamp'] <=> (int) $a['timestamp'];
			}
		);
		$recent_brief_items = array_slice( $combined_brief_items, 0, 2 );

		$recent_msgs   = array_slice( $this->messages->get_recent_for_user( $user_id, 2 ), 0, 2 );
		$recent_notifs = array_slice( $this->notifications->get_by_user( $user_id, 2 ), 0, 2 );

		$shop_url     = PortalHelpers::get_shop_url();
		$orders_url   = PortalHelpers::get_portal_url( array( 'tab' => 'orders' ) );
		$projects_url = PortalHelpers::get_portal_url( array( 'tab' => 'projects' ) );
		$briefs_url   = PortalHelpers::get_portal_url( array( 'tab' => 'briefs' ) );
		$messages_url = PortalHelpers::get_portal_url( array( 'tab' => 'messages' ) );
		$notifs_url   = PortalHelpers::get_portal_url( array( 'tab' => 'notifications' ) );
		?>
		<!-- Section A: Polished Welcome Card -->
		<section class="ad-overview-welcome" aria-label="<?php echo esc_attr__( 'Sambutan Dashboard Pelanggan', 'archondigital-client-portal' ); ?>">
			<div class="ad-overview-welcome__left">
				<div class="ad-overview-welcome__avatar" aria-hidden="true"><?php echo esc_html( $user_initials ); ?></div>
				<div class="ad-overview-welcome__text">
					<p class="ad-overview-welcome__identity"><?php echo esc_html( $identity_line ); ?></p>
					<h2 class="ad-overview-welcome__title"><?php echo esc_html__( 'Selamat datang kembali!', 'archondigital-client-portal' ); ?></h2>
					<p class="ad-overview-welcome__desc">
						<?php echo esc_html__( 'Kelola pesanan, proyek, dan komunikasi Anda bersama ArchonDigital dalam satu tempat.', 'archondigital-client-portal' ); ?>
					</p>
				</div>
			</div>
			<div class="ad-overview-welcome__actions">
				<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $orders_url ); ?>">
					<?php echo esc_html__( 'Lihat Pesanan', 'archondigital-client-portal' ); ?>
				</a>
				<a class="ad-overview-btn-primary" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'briefs', 'section' => 'new' ) ) ); ?>">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<line x1="12" y1="5" x2="12" y2="19"></line>
						<line x1="5" y1="12" x2="19" y2="12"></line>
					</svg>
					<span><?php echo esc_html__( 'Ajukan Brief Baru', 'archondigital-client-portal' ); ?></span>
				</a>
			</div>
		</section>

		<!-- Section B: 4 Equal-Height KPI Summary Cards -->
		<section class="ad-portal-kpi-grid" aria-label="<?php echo esc_attr__( 'Ringkasan Metrik', 'archondigital-client-portal' ); ?>">
			<article class="ad-portal-card ad-portal-kpi">
				<div class="ad-portal-kpi__head">
					<span class="ad-portal-kpi__label"><?php echo esc_html__( 'Pesanan', 'archondigital-client-portal' ); ?></span>
					<span class="ad-portal-kpi__icon ad-portal-kpi__icon--navy" aria-hidden="true">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path><path d="M8 8h8"></path><path d="M8 12h8"></path><path d="M8 16h5"></path></svg>
					</span>
				</div>
				<div class="ad-portal-kpi__bottom">
					<strong class="ad-portal-kpi__value ad-tabular"><?php echo esc_html( (string) $orders_count ); ?></strong>
					<div class="ad-portal-kpi__foot">
						<span class="ad-portal-kpi__hint">
							<?php
							echo esc_html(
								$pending_orders_count > 0
									? sprintf( __( '%d menunggu pembayaran', 'archondigital-client-portal' ), $pending_orders_count )
									: __( 'Seluruh pesanan akun', 'archondigital-client-portal' )
							);
							?>
						</span>
						<a href="<?php echo esc_url( $orders_url ); ?>"><?php echo esc_html__( 'Lihat', 'archondigital-client-portal' ); ?></a>
					</div>
				</div>
			</article>

			<article class="ad-portal-card ad-portal-kpi">
				<div class="ad-portal-kpi__head">
					<span class="ad-portal-kpi__label"><?php echo esc_html__( 'Proyek Aktif', 'archondigital-client-portal' ); ?></span>
					<span class="ad-portal-kpi__icon ad-portal-kpi__icon--cyan" aria-hidden="true">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
					</span>
				</div>
				<div class="ad-portal-kpi__bottom">
					<strong class="ad-portal-kpi__value ad-tabular"><?php echo esc_html( (string) $active_projects_count ); ?></strong>
					<div class="ad-portal-kpi__foot">
						<span class="ad-portal-kpi__hint">
							<?php
							if ( $review_projects_count > 0 ) {
								echo esc_html( sprintf( __( '%d dalam tahap review', 'archondigital-client-portal' ), $review_projects_count ) );
							} elseif ( $active_projects_count > 0 ) {
								echo esc_html__( 'Sedang dikerjakan', 'archondigital-client-portal' );
							} else {
								echo esc_html__( 'Belum ada proyek aktif', 'archondigital-client-portal' );
							}
							?>
						</span>
						<a href="<?php echo esc_url( $projects_url ); ?>"><?php echo esc_html__( 'Pantau', 'archondigital-client-portal' ); ?></a>
					</div>
				</div>
			</article>

			<article class="ad-portal-card ad-portal-kpi">
				<div class="ad-portal-kpi__head">
					<span class="ad-portal-kpi__label"><?php echo esc_html__( 'Brief & Layanan', 'archondigital-client-portal' ); ?></span>
					<span class="ad-portal-kpi__icon ad-portal-kpi__icon--navy" aria-hidden="true">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
					</span>
				</div>
				<div class="ad-portal-kpi__bottom">
					<strong class="ad-portal-kpi__value ad-tabular"><?php echo esc_html( (string) $brief_service_total ); ?></strong>
					<div class="ad-portal-kpi__foot">
						<span class="ad-portal-kpi__hint">
							<?php
							echo esc_html(
								$pending_brief_count > 0
									? sprintf( __( '%d menunggu peninjauan', 'archondigital-client-portal' ), $pending_brief_count )
									: __( 'Riwayat brief & layanan', 'archondigital-client-portal' )
							);
							?>
						</span>
						<a href="<?php echo esc_url( $briefs_url ); ?>"><?php echo esc_html__( 'Detail', 'archondigital-client-portal' ); ?></a>
					</div>
				</div>
			</article>

			<article class="ad-portal-card ad-portal-kpi">
				<div class="ad-portal-kpi__head">
					<span class="ad-portal-kpi__label"><?php echo esc_html__( 'Pesan Belum Dibaca', 'archondigital-client-portal' ); ?></span>
					<span class="ad-portal-kpi__icon ad-portal-kpi__icon--cyan" aria-hidden="true">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
					</span>
				</div>
				<div class="ad-portal-kpi__bottom">
					<strong class="ad-portal-kpi__value ad-tabular"><?php echo esc_html( (string) $unread_msgs ); ?></strong>
					<div class="ad-portal-kpi__foot">
						<span class="ad-portal-kpi__hint">
							<?php
							if ( $unread_msgs > 0 ) {
								echo esc_html__( 'Dari tim project manager', 'archondigital-client-portal' );
							} elseif ( $unread_notifs > 0 ) {
								echo esc_html( sprintf( __( '+ %d notifikasi baru', 'archondigital-client-portal' ), $unread_notifs ) );
							} else {
								echo esc_html__( 'Semua pesan terbaca', 'archondigital-client-portal' );
							}
							?>
						</span>
						<a href="<?php echo esc_url( $messages_url ); ?>"><?php echo esc_html__( 'Buka', 'archondigital-client-portal' ); ?></a>
					</div>
				</div>
			</article>
		</section>

		<!-- Section C: Two-Column Overview Content Grid (7 : 5) -->
		<div class="ad-overview-columns">
			<!-- Left Column (7/12): Recent Orders Table + Active Projects -->
			<div class="ad-overview-col ad-overview-col--primary">
				<?php if ( $wc_active ) : ?>
					<section class="ad-portal-card ad-overview-panel" aria-labelledby="ad-overview-orders-heading">
						<div class="ad-overview-panel__head">
							<h3 id="ad-overview-orders-heading" class="ad-overview-panel__title"><?php echo esc_html__( 'Pesanan Terbaru', 'archondigital-client-portal' ); ?></h3>
							<a class="ad-overview-link" href="<?php echo esc_url( $orders_url ); ?>"><?php echo esc_html__( 'Semua Pesanan', 'archondigital-client-portal' ); ?></a>
						</div>

						<?php if ( empty( $recent_orders ) ) : ?>
							<div class="ad-overview-panel__body">
								<p class="ad-portal-empty" style="margin-bottom:14px;"><?php echo esc_html__( 'Belum ada transaksi atau pesanan produk digital pada akun Anda.', 'archondigital-client-portal' ); ?></p>
								<div class="ad-portal-actions">
									<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html__( 'Jelajahi Toko Produk', 'archondigital-client-portal' ); ?></a>
								</div>
							</div>
						<?php else : ?>
							<div class="ad-overview-table-wrap">
								<table class="ad-overview-table">
									<thead>
										<tr>
											<th scope="col"><?php echo esc_html__( 'No. Pesanan', 'archondigital-client-portal' ); ?></th>
											<th scope="col"><?php echo esc_html__( 'Tanggal', 'archondigital-client-portal' ); ?></th>
											<th scope="col"><?php echo esc_html__( 'Produk / Layanan', 'archondigital-client-portal' ); ?></th>
											<th scope="col"><?php echo esc_html__( 'Total', 'archondigital-client-portal' ); ?></th>
											<th scope="col"><?php echo esc_html__( 'Status', 'archondigital-client-portal' ); ?></th>
											<th scope="col" class="ad-text-right"><?php echo esc_html__( 'Aksi', 'archondigital-client-portal' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( array_slice( $recent_orders, 0, 3 ) as $order ) : ?>
											<?php
											$badge_data   = $this->get_overview_order_status_badge( (string) $order->get_status() );
											$date_created = $order->get_date_created();
											?>
											<tr>
												<td class="ad-overview-table__num ad-tabular">#<?php echo esc_html( $order->get_order_number() ); ?></td>
												<td class="ad-overview-table__date ad-tabular"><?php echo esc_html( $date_created instanceof \WC_DateTime ? $date_created->date_i18n( 'd M Y' ) : '—' ); ?></td>
												<td class="ad-overview-table__product"><?php echo esc_html( $this->summarize_order_items( $order ) ); ?></td>
												<td class="ad-overview-table__total ad-tabular"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></td>
												<td>
													<span class="ad-ov-badge <?php echo esc_attr( $badge_data['class'] ); ?>">
														<span class="ad-ov-badge__dot" aria-hidden="true"></span>
														<span><?php echo esc_html( $badge_data['label'] ); ?></span>
													</span>
												</td>
												<td class="ad-text-right">
													<a class="ad-overview-link" href="<?php echo esc_url( $order->get_view_order_url() ); ?>"><?php echo esc_html__( 'Lihat Detail', 'archondigital-client-portal' ); ?></a>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endif; ?>
					</section>
				<?php endif; ?>

				<!-- Active Projects (2 equal-height cards matching screenshot) -->
				<section class="ad-overview-block" aria-labelledby="ad-overview-projects-heading">
					<div class="ad-overview-block__head">
						<h3 id="ad-overview-projects-heading" class="ad-overview-block__title"><?php echo esc_html__( 'Proyek Aktif', 'archondigital-client-portal' ); ?></h3>
						<a class="ad-overview-link" href="<?php echo esc_url( $projects_url ); ?>"><?php echo esc_html__( 'Lihat Semua Proyek', 'archondigital-client-portal' ); ?></a>
					</div>

					<?php if ( empty( $featured_projects ) ) : ?>
						<div class="ad-portal-card ad-portal-card--padded">
							<p class="ad-portal-empty" style="margin:0;"><?php echo esc_html__( 'Belum ada proyek berjalan pada akun Anda. Proyek muncul setelah permintaan layanan disetujui admin.', 'archondigital-client-portal' ); ?></p>
						</div>
					<?php else : ?>
						<div class="ad-overview-projects-grid">
							<?php foreach ( $featured_projects as $prj ) : ?>
								<?php
								$pct         = max( 0, min( 100, (int) $prj->progress ) );
								$prj_style   = $this->get_overview_project_style( (string) $prj->status );
								$updates     = $this->projects->get_updates( (int) $prj->id );
								$latest_note = '';
								if ( ! empty( $updates ) && '' !== trim( (string) $updates[0]->note ) ) {
									$latest_note = (string) $updates[0]->note;
								} elseif ( '' !== trim( (string) $prj->description ) ) {
									$latest_note = (string) $prj->description;
								}
								?>
								<article class="ad-portal-card ad-overview-project-card">
									<div class="ad-overview-project-card__top">
										<header class="ad-overview-project-card__head">
											<span class="ad-ov-badge <?php echo esc_attr( $prj_style['class'] ); ?>">
												<?php echo esc_html( $prj_style['label'] ); ?>
											</span>
											<h4 class="ad-overview-project-card__title"><?php echo esc_html( $prj->name ); ?></h4>
										</header>

										<div class="ad-overview-project-card__progress">
											<div class="ad-overview-project-card__progress-row">
												<span class="ad-overview-project-card__progress-label"><?php echo esc_html__( 'Progress Pengerjaan', 'archondigital-client-portal' ); ?></span>
												<strong class="ad-overview-project-card__progress-val ad-tabular"><?php echo esc_html( (string) $pct ); ?>%</strong>
											</div>
											<div class="ad-overview-progress" role="progressbar" aria-valuenow="<?php echo esc_attr( (string) $pct ); ?>" aria-valuemin="0" aria-valuemax="100">
												<div class="ad-overview-progress__bar <?php echo esc_attr( $prj_style['bar'] ); ?>" style="width:<?php echo esc_attr( (string) $pct ); ?>%;"></div>
											</div>
										</div>

										<?php if ( '' !== $latest_note ) : ?>
											<p class="ad-overview-project-card__summary">
												<?php echo esc_html( sprintf( __( 'Update terbaru: %s', 'archondigital-client-portal' ), wp_trim_words( $latest_note, 14 ) ) ); ?>
											</p>
										<?php endif; ?>
									</div>

									<footer class="ad-overview-project-card__foot">
										<span class="ad-overview-project-card__updated ad-tabular">
											<?php echo esc_html( sprintf( __( 'Diperbarui %s', 'archondigital-client-portal' ), $this->format_overview_time( (string) $prj->updated_at ) ) ); ?>
										</span>
										<a class="ad-overview-project-card__cta" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'projects', 'project_id' => (int) $prj->id ) ) ); ?>">
											<span><?php echo esc_html__( 'Lihat Proyek', 'archondigital-client-portal' ); ?></span>
											<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
												<line x1="5" y1="12" x2="19" y2="12"></line>
												<polyline points="12 5 19 12 12 19"></polyline>
											</svg>
										</a>
									</footer>
								</article>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</section>
			</div>

			<!-- Right Column (5/12): Recent Client Briefs, Recent Messages, Recent Notifications -->
			<div class="ad-overview-col ad-overview-col--secondary">
				<!-- C. Client Brief Terbaru -->
				<section class="ad-portal-card ad-overview-panel" aria-labelledby="ad-overview-briefs-heading">
					<div class="ad-overview-panel__head ad-overview-panel__head--compact">
						<h3 id="ad-overview-briefs-heading" class="ad-overview-panel__title--sm"><?php echo esc_html__( 'Client Brief Terbaru', 'archondigital-client-portal' ); ?></h3>
						<a class="ad-overview-link" href="<?php echo esc_url( $briefs_url ); ?>"><?php echo esc_html__( 'Semua Brief', 'archondigital-client-portal' ); ?></a>
					</div>

					<?php if ( empty( $recent_brief_items ) ) : ?>
						<div class="ad-overview-panel__body">
							<p class="ad-portal-empty" style="margin:0;"><?php echo esc_html__( 'Belum ada Client Brief atau permintaan layanan yang diajukan.', 'archondigital-client-portal' ); ?></p>
						</div>
					<?php else : ?>
						<ul class="ad-overview-brief-list">
							<?php foreach ( $recent_brief_items as $item ) : ?>
								<?php
								$st = (string) $item['status'];
								if ( in_array( $st, array( 'approved', 'converted', 'converted_to_project' ), true ) ) {
									$brief_badge_class = 'ad-ov-badge--success';
									$brief_badge_label = __( 'Disetujui', 'archondigital-client-portal' );
								} elseif ( 'rejected' === $st ) {
									$brief_badge_class = 'ad-ov-badge--danger';
									$brief_badge_label = __( 'Ditolak', 'archondigital-client-portal' );
								} elseif ( 'quoted' === $st ) {
									$brief_badge_class = 'ad-ov-badge--info';
									$brief_badge_label = __( 'Penawaran', 'archondigital-client-portal' );
								} else {
									$brief_badge_class = 'ad-ov-badge--warning';
									$brief_badge_label = __( 'Menunggu Review', 'archondigital-client-portal' );
								}
								?>
								<li class="ad-overview-brief-item">
									<div class="ad-overview-brief-item__meta">
										<p class="ad-overview-brief-item__title"><?php echo esc_html( $item['title'] ); ?></p>
										<p class="ad-overview-brief-item__date ad-tabular"><?php echo esc_html( $item['date_label'] ); ?></p>
									</div>
									<div class="ad-overview-brief-item__right">
										<span class="ad-ov-badge <?php echo esc_attr( $brief_badge_class ); ?>"><?php echo esc_html( $brief_badge_label ); ?></span>
										<a class="ad-overview-link" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html__( 'Detail', 'archondigital-client-portal' ); ?></a>
									</div>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>

				<!-- D. Pesan Terbaru -->
				<section class="ad-portal-card ad-overview-panel" aria-labelledby="ad-overview-messages-heading">
					<div class="ad-overview-panel__head ad-overview-panel__head--compact">
						<h3 id="ad-overview-messages-heading" class="ad-overview-panel__title--sm"><?php echo esc_html__( 'Pesan Terbaru', 'archondigital-client-portal' ); ?></h3>
						<a class="ad-overview-link" href="<?php echo esc_url( $messages_url ); ?>"><?php echo esc_html__( 'Buka Kotak Masuk', 'archondigital-client-portal' ); ?></a>
					</div>

					<?php if ( empty( $recent_msgs ) ) : ?>
						<div class="ad-overview-panel__body">
							<p class="ad-portal-empty" style="margin:0;"><?php echo esc_html__( 'Belum ada riwayat pesan pada akun Anda.', 'archondigital-client-portal' ); ?></p>
						</div>
					<?php else : ?>
						<ul class="ad-overview-msg-list">
							<?php foreach ( $recent_msgs as $msg ) : ?>
								<?php
								$is_admin_sender = 'admin' === $msg->sender_role;
								$is_unread       = $is_admin_sender && 0 === (int) $msg->is_read_by_client;
								$sender_user     = (int) $msg->sender_user_id > 0 ? get_userdata( (int) $msg->sender_user_id ) : false;
								if ( $is_admin_sender ) {
									$sender_label    = ( $sender_user instanceof \WP_User && '' !== trim( $sender_user->display_name ) )
										? $sender_user->display_name
										: __( 'Tim ArchonDigital', 'archondigital-client-portal' );
									$sender_initials = ( $sender_user instanceof \WP_User && '' !== trim( $sender_user->display_name ) )
										? $this->build_user_initials( $sender_user->display_name )
										: 'AD';
								} else {
									$sender_label    = __( 'Anda', 'archondigital-client-portal' );
									$sender_initials = $user_initials;
								}
								$thread_url = PortalHelpers::get_portal_url(
									array(
										'tab'          => 'messages',
										'context_type' => (string) $msg->context_type,
										'context_id'   => (int) $msg->context_id,
									)
								);
								?>
								<li class="ad-overview-msg-item">
									<div class="ad-overview-msg-item__avatar <?php echo $is_admin_sender ? 'is-team' : ''; ?>" aria-hidden="true">
										<?php echo esc_html( $sender_initials ); ?>
									</div>
									<div class="ad-overview-msg-item__body">
										<div class="ad-overview-msg-item__top">
											<a class="ad-overview-msg-item__sender" href="<?php echo esc_url( $thread_url ); ?>"><?php echo esc_html( $sender_label ); ?></a>
											<span class="ad-overview-msg-item__time ad-tabular"><?php echo esc_html( $this->format_overview_time( (string) $msg->created_at, true ) ); ?></span>
										</div>
										<p class="ad-overview-msg-item__preview"><?php echo esc_html( wp_trim_words( (string) $msg->body, 12 ) ); ?></p>
									</div>
									<?php if ( $is_unread ) : ?>
										<span class="ad-overview-msg-item__dot" aria-label="<?php echo esc_attr__( 'Belum dibaca', 'archondigital-client-portal' ); ?>" title="<?php echo esc_attr__( 'Belum dibaca', 'archondigital-client-portal' ); ?>"></span>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>

				<!-- E. Notifikasi Terbaru -->
				<section class="ad-portal-card ad-overview-panel" aria-labelledby="ad-overview-notifications-heading">
					<div class="ad-overview-panel__head ad-overview-panel__head--compact">
						<h3 id="ad-overview-notifications-heading" class="ad-overview-panel__title--sm"><?php echo esc_html__( 'Notifikasi Terbaru', 'archondigital-client-portal' ); ?></h3>
						<a class="ad-overview-link" href="<?php echo esc_url( $notifs_url ); ?>"><?php echo esc_html__( 'Lihat Semua', 'archondigital-client-portal' ); ?></a>
					</div>

					<?php if ( empty( $recent_notifs ) ) : ?>
						<div class="ad-overview-panel__body">
							<p class="ad-portal-empty" style="margin:0;"><?php echo esc_html__( 'Belum ada notifikasi baru pada akun Anda.', 'archondigital-client-portal' ); ?></p>
						</div>
					<?php else : ?>
						<ul class="ad-overview-notif-list">
							<?php foreach ( $recent_notifs as $notif ) : ?>
								<?php
								$is_unread  = 0 === (int) $notif->is_read;
								$event_type = (string) ( $notif->event_type ?? '' );
								$notif_meta = $this->resolve_notification_presentation( $notif, $user_id );
								$notif_link = $notif_meta['detail_url'];

								if ( false !== strpos( $event_type, 'project' ) ) {
									$cat_label  = __( 'Update Proyek', 'archondigital-client-portal' );
									$icon_kind  = 'campaign';
								} elseif ( false !== strpos( $event_type, 'message' ) ) {
									$cat_label  = __( 'Pesan Baru', 'archondigital-client-portal' );
									$icon_kind  = 'forum';
								} elseif ( false !== strpos( $event_type, 'brief' ) || false !== strpos( $event_type, 'request' ) || false !== strpos( $event_type, 'info' ) ) {
									$cat_label  = __( 'Client Brief', 'archondigital-client-portal' );
									$icon_kind  = 'doc';
								} else {
									$cat_label  = __( 'Notifikasi', 'archondigital-client-portal' );
									$icon_kind  = 'check';
								}
								?>
								<li class="ad-overview-notif-item <?php echo $is_unread ? 'is-unread' : ''; ?>">
									<span class="ad-overview-notif-item__icon <?php echo 'check' === $icon_kind ? 'is-success' : 'is-primary'; ?>" aria-hidden="true">
										<?php if ( 'campaign' === $icon_kind ) : ?>
											<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m3 11 18-5v12L3 14v-3z"></path><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"></path></svg>
										<?php elseif ( 'forum' === $icon_kind ) : ?>
											<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
										<?php elseif ( 'doc' === $icon_kind ) : ?>
											<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
										<?php else : ?>
											<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
										<?php endif; ?>
									</span>
									<div class="ad-overview-notif-item__content">
										<div class="ad-overview-notif-item__top">
											<a class="ad-overview-notif-item__cat" href="<?php echo esc_url( $notif_link ); ?>"><?php echo esc_html( $cat_label ); ?></a>
											<span class="ad-overview-notif-item__time ad-tabular"><?php echo esc_html( $this->format_overview_time( (string) $notif->created_at ) ); ?></span>
										</div>
										<p class="ad-overview-notif-item__desc">
											<?php echo esc_html( wp_trim_words( '' !== trim( (string) $notif->message ) ? (string) $notif->message : (string) $notif->title, 16 ) ); ?>
										</p>
									</div>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>
			</div>
		</div>
		<?php
	}

	/**
	 * Summarize WooCommerce order items into a compact human-readable label.
	 */
	private function summarize_order_items( \WC_Order $order ): string {
		$names = array();
		foreach ( $order->get_items() as $item ) {
			$name = trim( (string) $item->get_name() );
			if ( '' !== $name ) {
				$names[] = $name;
			}
		}

		if ( empty( $names ) ) {
			return sprintf( __( 'Pesanan #%s', 'archondigital-client-portal' ), $order->get_order_number() );
		}

		$primary = $names[0];
		$extra   = count( $names ) - 1;

		return $extra > 0
			? sprintf( __( '%1$s (+%2$d lainnya)', 'archondigital-client-portal' ), $primary, $extra )
			: $primary;
	}

	/**
	 * Map WooCommerce order status slug to Orders & Payments badge style, dot flag, and label.
	 *
	 * @return array{class: string, label: string, has_dot: bool}
	 */
	private function get_unified_order_status_badge( string $status_slug ): array {
		$clean = str_replace( 'wc-', '', strtolower( $status_slug ) );
		$label = function_exists( 'wc_get_order_status_name' ) ? (string) wc_get_order_status_name( $status_slug ) : $status_slug;

		if ( 'completed' === $clean ) {
			return array(
				'class'   => 'ad-ov-badge--success',
				'label'   => __( 'Selesai', 'archondigital-client-portal' ),
				'has_dot' => true,
			);
		}

		if ( 'processing' === $clean ) {
			return array(
				'class'   => 'ad-ov-badge--info',
				'label'   => __( 'Diproses', 'archondigital-client-portal' ),
				'has_dot' => true,
			);
		}

		if ( 'pending' === $clean ) {
			return array(
				'class'   => 'ad-ov-badge--warning',
				'label'   => __( 'Menunggu Pembayaran', 'archondigital-client-portal' ),
				'has_dot' => true,
			);
		}

		if ( 'on-hold' === $clean ) {
			return array(
				'class'   => 'ad-ov-badge--warning',
				'label'   => __( 'Ditahan', 'archondigital-client-portal' ),
				'has_dot' => true,
			);
		}

		if ( 'cancelled' === $clean ) {
			return array(
				'class'   => 'ad-ov-badge--danger',
				'label'   => __( 'Dibatalkan', 'archondigital-client-portal' ),
				'has_dot' => true,
			);
		}

		if ( 'failed' === $clean ) {
			return array(
				'class'   => 'ad-ov-badge--danger',
				'label'   => __( 'Gagal', 'archondigital-client-portal' ),
				'has_dot' => true,
			);
		}

		if ( 'refunded' === $clean ) {
			return array(
				'class'   => 'ad-ov-badge--refunded',
				'label'   => __( 'Dikembalikan', 'archondigital-client-portal' ),
				'has_dot' => false,
			);
		}

		return array(
			'class'   => 'ad-ov-badge--neutral',
			'label'   => '' !== $label ? $label : $clean,
			'has_dot' => true,
		);
	}

	/**
	 * Resolve readable payment method label including Midtrans channel metadata when available.
	 */
	private function format_order_payment_method( \WC_Order $order ): string {
		$method_slug  = (string) $order->get_payment_method();
		$method_title = trim( (string) $order->get_payment_method_title() );

		if ( 'archondigital_midtrans' === $method_slug ) {
			$payment_type = sanitize_text_field( (string) $order->get_meta( '_archondigital_midtrans_payment_type', true ) );
			if ( '' !== $payment_type ) {
				$channel = ucwords( str_replace( '_', ' ', $payment_type ) );
				return '' !== $method_title
					? sprintf( '%s (%s)', $method_title, $channel )
					: sprintf( 'Midtrans (%s)', $channel );
			}
		}

		return '' !== $method_title ? $method_title : '—';
	}

	/**
	 * Build filtered & paginated URL for Orders & Payments endpoint preserving active controls.
	 *
	 * @param string $base_url Orders endpoint base URL.
	 * @param array<string, string|int> $params Filter/page params.
	 */
	private function build_orders_filter_url( string $base_url, array $params ): string {
		$query_args = array();

		if ( isset( $params['ad_q'] ) && '' !== (string) $params['ad_q'] ) {
			$query_args['ad_q'] = (string) $params['ad_q'];
		}
		if ( isset( $params['ad_status'] ) && '' !== (string) $params['ad_status'] && 'all' !== (string) $params['ad_status'] ) {
			$query_args['ad_status'] = (string) $params['ad_status'];
		}
		if ( isset( $params['ad_period'] ) && '' !== (string) $params['ad_period'] && 'all' !== (string) $params['ad_period'] ) {
			$query_args['ad_period'] = (string) $params['ad_period'];
		}
		if ( isset( $params['ad_paged'] ) && (int) $params['ad_paged'] > 1 ) {
			$query_args['ad_paged'] = (int) $params['ad_paged'];
		}

		return empty( $query_args ) ? $base_url : add_query_arg( $query_args, $base_url );
	}

	/**
	 * Render Unified Orders & Payments workspace inside WooCommerce My Account (`orders` endpoint).
	 * Uses WooCommerce CRUD APIs (`wc_get_orders`, `WC_Order`, `wc_get_account_orders_actions`)
	 * with HPOS compatibility and strict customer ownership verification.
	 */
	public function render_unified_orders( \WP_User $user, int $current_page = 1 ): string {
		$user_id       = (int) $user->ID;
		$unread_msgs   = $this->messages->count_unread_for_client( $user_id );
		$unread_notifs = $this->notifications->count_unread( $user_id );
		$unread_total  = $unread_msgs + $unread_notifs;
		$initials      = $this->build_user_initials( $user->display_name );
		$notifs_url    = PortalHelpers::get_portal_url( array( 'tab' => 'notifications' ) );
		$orders_base   = PortalHelpers::get_portal_url( array( 'tab' => 'orders' ) );
		$shop_url      = PortalHelpers::get_shop_url();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only GET filter & pagination state.
		$search_query  = isset( $_GET['ad_q'] ) ? mb_substr( sanitize_text_field( wp_unslash( (string) $_GET['ad_q'] ) ), 0, 100 ) : '';
		$active_status = isset( $_GET['ad_status'] ) ? sanitize_key( wp_unslash( (string) $_GET['ad_status'] ) ) : 'all';
		$active_period = isset( $_GET['ad_period'] ) ? sanitize_key( wp_unslash( (string) $_GET['ad_period'] ) ) : 'all';
		$get_paged     = isset( $_GET['ad_paged'] ) ? absint( wp_unslash( (string) $_GET['ad_paged'] ) ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$allowed_statuses = array( 'all', 'pending', 'on-hold', 'processing', 'completed', 'cancelled', 'refunded', 'failed' );
		if ( ! in_array( $active_status, $allowed_statuses, true ) ) {
			$active_status = 'all';
		}

		$allowed_periods = array( 'all', '30d', '90d', 'year' );
		if ( ! in_array( $active_period, $allowed_periods, true ) ) {
			$active_period = 'all';
		}

		$requested_page = max( 1, $get_paged > 0 ? $get_paged : $current_page );

		// Fetch strictly customer-owned WooCommerce orders via HPOS-compatible CRUD API.
		$owned_orders          = array();
		$pending_payment_count = 0;
		$completed_total_sum   = 0.0;

		if ( $user_id > 0 && function_exists( 'wc_get_orders' ) ) {
			$raw_orders = wc_get_orders(
				array(
					'customer_id' => $user_id,
					'type'        => 'shop_order',
					'limit'       => -1,
					'orderby'     => 'date',
					'order'       => 'DESC',
				)
			);

			if ( is_array( $raw_orders ) ) {
				foreach ( $raw_orders as $order ) {
					if ( ! $order instanceof \WC_Order || $order instanceof \WC_Order_Refund ) {
						continue;
					}
					if ( (int) $order->get_customer_id() !== $user_id ) {
						continue;
					}
					$owned_orders[] = $order;

					$st = str_replace( 'wc-', '', strtolower( (string) $order->get_status() ) );
					if ( in_array( $st, array( 'pending', 'on-hold' ), true ) ) {
						++$pending_payment_count;
					}
					if ( 'completed' === $st ) {
						$completed_total_sum += (float) $order->get_total();
					}
				}
			}
		}

		$total_orders_count = count( $owned_orders );
		$completed_price    = function_exists( 'wc_price' ) ? wc_price( $completed_total_sum ) : number_format_i18n( $completed_total_sum, 0 );

		// Apply search, status, and date period filters.
		$now_ts          = time();
		$current_year    = wp_date( 'Y', $now_ts );
		$normalized_term = strtolower( ltrim( trim( $search_query ), '#' ) );
		$filtered_orders = array();

		foreach ( $owned_orders as $order ) {
			$status_slug = str_replace( 'wc-', '', strtolower( (string) $order->get_status() ) );

			if ( 'all' !== $active_status ) {
				if ( 'pending' === $active_status ) {
					if ( ! in_array( $status_slug, array( 'pending', 'on-hold' ), true ) ) {
						continue;
					}
				} elseif ( $status_slug !== $active_status ) {
					continue;
				}
			}

			if ( 'all' !== $active_period ) {
				$created_dt = $order->get_date_created();
				if ( ! $created_dt instanceof \WC_DateTime ) {
					continue;
				}
				$created_ts = $created_dt->getTimestamp();
				if ( '30d' === $active_period && $created_ts < ( $now_ts - ( 30 * DAY_IN_SECONDS ) ) ) {
					continue;
				}
				if ( '90d' === $active_period && $created_ts < ( $now_ts - ( 90 * DAY_IN_SECONDS ) ) ) {
					continue;
				}
				if ( 'year' === $active_period && wp_date( 'Y', $created_ts ) !== $current_year ) {
					continue;
				}
			}

			if ( '' !== $normalized_term ) {
				$haystack_parts = array(
					strtolower( (string) $order->get_order_number() ),
					strtolower( (string) $order->get_id() ),
					strtolower( $this->format_order_payment_method( $order ) ),
				);
				foreach ( $order->get_items() as $item ) {
					$haystack_parts[] = strtolower( (string) $item->get_name() );
				}
				$haystack = implode( ' ', $haystack_parts );
				if ( false === strpos( $haystack, $normalized_term ) ) {
					continue;
				}
			}

			$filtered_orders[] = $order;
		}

		$per_page       = 10;
		$total_filtered = count( $filtered_orders );
		$total_pages    = max( 1, (int) ceil( $total_filtered / $per_page ) );
		$safe_page      = min( max( 1, $requested_page ), $total_pages );
		$offset         = ( $safe_page - 1 ) * $per_page;
		$paged_orders   = array_slice( $filtered_orders, $offset, $per_page );
		$range_start    = $total_filtered > 0 ? $offset + 1 : 0;
		$range_end      = $total_filtered > 0 ? min( $total_filtered, $offset + count( $paged_orders ) ) : 0;

		$has_active_filters = '' !== $search_query || 'all' !== $active_status || 'all' !== $active_period;

		$status_pills = array(
			'all'        => sprintf( __( 'Semua (%d)', 'archondigital-client-portal' ), $total_orders_count ),
			'pending'    => __( 'Menunggu Pembayaran', 'archondigital-client-portal' ),
			'processing' => __( 'Diproses', 'archondigital-client-portal' ),
			'completed'  => __( 'Selesai', 'archondigital-client-portal' ),
			'cancelled'  => __( 'Dibatalkan', 'archondigital-client-portal' ),
		);

		ob_start();
		?>
		<div class="ad-portal-root ad-unified-section ad-orders-shell">
			<!-- Compact Top Bar -->
			<header class="ad-overview-topbar">
				<nav class="ad-overview-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-client-portal' ); ?>">
					<span class="ad-overview-breadcrumb__root"><?php echo esc_html__( 'Portal Pelanggan', 'archondigital-client-portal' ); ?></span>
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<polyline points="9 18 15 12 9 6"></polyline>
					</svg>
					<span class="ad-overview-breadcrumb__current"><?php echo esc_html__( 'Pesanan & Pembayaran', 'archondigital-client-portal' ); ?></span>
				</nav>

				<div class="ad-overview-topbar__right">
					<a
						class="ad-overview-bell"
						href="<?php echo esc_url( $notifs_url ); ?>"
						aria-label="<?php echo esc_attr( sprintf( __( 'Notifikasi belum dibaca: %d', 'archondigital-client-portal' ), $unread_total ) ); ?>"
					>
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
							<path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
						</svg>
						<?php if ( $unread_total > 0 ) : ?>
							<span class="ad-overview-bell__dot" aria-hidden="true"></span>
						<?php endif; ?>
					</a>

					<div class="ad-overview-topbar__divider" aria-hidden="true"></div>

					<div class="ad-overview-topbar__user">
						<div class="ad-overview-topbar__avatar" aria-hidden="true"><?php echo esc_html( $initials ); ?></div>
						<span class="ad-overview-topbar__email"><?php echo esc_html( $user->user_email ); ?></span>
					</div>
				</div>
			</header>

			<div class="ad-orders-workspace">
				<!-- Page Title & Short Explanation -->
				<header class="ad-orders-header">
					<h2 class="ad-orders-header__title"><?php echo esc_html__( 'Pesanan & Pembayaran', 'archondigital-client-portal' ); ?></h2>
					<p class="ad-orders-header__desc">
						<?php echo esc_html__( 'Pantau riwayat transaksi WooCommerce, status pembayaran Midtrans, dan detail faktur layanan Anda.', 'archondigital-client-portal' ); ?>
					</p>
				</header>

				<!-- Order Summary Strip -->
				<section class="ad-orders-summary-grid" aria-label="<?php echo esc_attr__( 'Ringkasan Pesanan', 'archondigital-client-portal' ); ?>">
					<article class="ad-orders-summary-card">
						<div class="ad-orders-summary-card__meta">
							<p class="ad-orders-summary-card__label"><?php echo esc_html__( 'Total Pesanan', 'archondigital-client-portal' ); ?></p>
							<p class="ad-orders-summary-card__value ad-tabular">
								<?php echo esc_html( sprintf( __( '%d Pesanan', 'archondigital-client-portal' ), $total_orders_count ) ); ?>
							</p>
						</div>
						<span class="ad-orders-summary-card__icon ad-orders-summary-card__icon--navy" aria-hidden="true">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
						</span>
					</article>

					<article class="ad-orders-summary-card">
						<div class="ad-orders-summary-card__meta">
							<p class="ad-orders-summary-card__label"><?php echo esc_html__( 'Menunggu Pembayaran', 'archondigital-client-portal' ); ?></p>
							<p class="ad-orders-summary-card__value ad-tabular">
								<?php echo esc_html( sprintf( __( '%d Pesanan', 'archondigital-client-portal' ), $pending_payment_count ) ); ?>
							</p>
						</div>
						<span class="ad-orders-summary-card__icon ad-orders-summary-card__icon--warning" aria-hidden="true">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
						</span>
					</article>

					<article class="ad-orders-summary-card">
						<div class="ad-orders-summary-card__meta">
							<p class="ad-orders-summary-card__label"><?php echo esc_html__( 'Total Pembelian Selesai', 'archondigital-client-portal' ); ?></p>
							<p class="ad-orders-summary-card__value ad-tabular"><?php echo wp_kses_post( $completed_price ); ?></p>
						</div>
						<span class="ad-orders-summary-card__icon ad-orders-summary-card__icon--success" aria-hidden="true">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
						</span>
					</article>
				</section>

				<!-- Search & Status Filter Toolbar -->
				<?php
				$orders_base_query_args = array();
				$raw_orders_base_query  = wp_parse_url( $orders_base, PHP_URL_QUERY );
				if ( is_string( $raw_orders_base_query ) && '' !== $raw_orders_base_query ) {
					wp_parse_str( $raw_orders_base_query, $orders_base_query_args );
				}
				unset( $orders_base_query_args['ad_q'], $orders_base_query_args['ad_period'], $orders_base_query_args['ad_paged'], $orders_base_query_args['ad_status'] );
				?>
				<section class="ad-orders-toolbar" aria-label="<?php echo esc_attr__( 'Pencarian dan Filter Pesanan', 'archondigital-client-portal' ); ?>">
					<form method="get" action="<?php echo esc_url( strtok( $orders_base, '?' ) ?: $orders_base ); ?>" class="ad-orders-toolbar__form">
						<?php foreach ( $orders_base_query_args as $qk => $qv ) : ?>
							<?php if ( is_scalar( $qv ) ) : ?>
								<input type="hidden" name="<?php echo esc_attr( (string) $qk ); ?>" value="<?php echo esc_attr( (string) $qv ); ?>" />
							<?php endif; ?>
						<?php endforeach; ?>
						<?php if ( 'all' !== $active_status ) : ?>
							<input type="hidden" name="ad_status" value="<?php echo esc_attr( $active_status ); ?>" />
						<?php endif; ?>

						<div class="ad-orders-search-wrap">
							<svg class="ad-orders-search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
								<circle cx="11" cy="11" r="8"></circle>
								<line x1="21" y1="21" x2="16.65" y2="16.65"></line>
							</svg>
							<input
								type="search"
								name="ad_q"
								value="<?php echo esc_attr( $search_query ); ?>"
								placeholder="<?php echo esc_attr__( 'Cari nomor pesanan atau nama produk...', 'archondigital-client-portal' ); ?>"
								aria-label="<?php echo esc_attr__( 'Cari pesanan', 'archondigital-client-portal' ); ?>"
								class="ad-orders-search-input"
							/>
						</div>

						<select
							name="ad_period"
							aria-label="<?php echo esc_attr__( 'Filter periode tanggal', 'archondigital-client-portal' ); ?>"
							class="ad-orders-period-select"
							onchange="this.form.submit()"
						>
							<option value="all" <?php selected( $active_period, 'all' ); ?>><?php echo esc_html__( 'Semua Tanggal', 'archondigital-client-portal' ); ?></option>
							<option value="30d" <?php selected( $active_period, '30d' ); ?>><?php echo esc_html__( '30 Hari Terakhir', 'archondigital-client-portal' ); ?></option>
							<option value="90d" <?php selected( $active_period, '90d' ); ?>><?php echo esc_html__( '90 Hari Terakhir', 'archondigital-client-portal' ); ?></option>
							<option value="year" <?php selected( $active_period, 'year' ); ?>><?php echo esc_html__( 'Tahun Ini', 'archondigital-client-portal' ); ?></option>
						</select>

						<button type="submit" class="ad-orders-search-btn">
							<?php echo esc_html__( 'Cari', 'archondigital-client-portal' ); ?>
						</button>

						<?php if ( $has_active_filters ) : ?>
							<a class="ad-orders-reset-link" href="<?php echo esc_url( $orders_base ); ?>">
								<?php echo esc_html__( 'Reset Filter', 'archondigital-client-portal' ); ?>
							</a>
						<?php endif; ?>
					</form>

					<nav class="ad-orders-filter-pills" aria-label="<?php echo esc_attr__( 'Filter status pesanan', 'archondigital-client-portal' ); ?>">
						<?php foreach ( $status_pills as $status_key => $pill_label ) : ?>
							<?php
							$is_pill_active = ( $active_status === $status_key );
							$pill_url       = $this->build_orders_filter_url(
								$orders_base,
								array(
									'ad_q'      => $search_query,
									'ad_status' => $status_key,
									'ad_period' => $active_period,
								)
							);
							?>
							<a
								href="<?php echo esc_url( $pill_url ); ?>"
								class="ad-orders-filter-pill <?php echo $is_pill_active ? 'is-active' : ''; ?>"
								<?php echo $is_pill_active ? 'aria-current="true"' : ''; ?>
							>
								<?php echo esc_html( $pill_label ); ?>
							</a>
						<?php endforeach; ?>
					</nav>
				</section>

				<?php do_action( 'woocommerce_before_account_orders', $total_orders_count > 0 ); ?>

				<!-- Complete WooCommerce Order History Panel -->
				<section class="ad-orders-panel" aria-label="<?php echo esc_attr__( 'Daftar Riwayat Pesanan', 'archondigital-client-portal' ); ?>">
					<?php if ( 0 === $total_orders_count ) : ?>
						<div class="ad-orders-empty">
							<div class="ad-orders-empty__icon" aria-hidden="true">
								<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
							</div>
							<h3 class="ad-orders-empty__title"><?php echo esc_html__( 'Belum Ada Pesanan', 'archondigital-client-portal' ); ?></h3>
							<p class="ad-orders-empty__desc">
								<?php echo esc_html__( 'Riwayat pesanan produk digital dan status pembayaran Anda akan tampil di sini setelah Anda melakukan transaksi.', 'archondigital-client-portal' ); ?>
							</p>
							<a class="ad-overview-btn-primary" href="<?php echo esc_url( $shop_url ); ?>">
								<?php echo esc_html__( 'Jelajahi Toko Produk', 'archondigital-client-portal' ); ?>
							</a>
						</div>
					<?php elseif ( 0 === $total_filtered ) : ?>
						<div class="ad-orders-empty">
							<h3 class="ad-orders-empty__title"><?php echo esc_html__( 'Pesanan Tidak Ditemukan', 'archondigital-client-portal' ); ?></h3>
							<p class="ad-orders-empty__desc">
								<?php echo esc_html__( 'Tidak ada pesanan yang cocok dengan kata kunci pencarian, status, atau periode tanggal yang dipilih.', 'archondigital-client-portal' ); ?>
							</p>
							<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $orders_base ); ?>">
								<?php echo esc_html__( 'Reset Semua Filter', 'archondigital-client-portal' ); ?>
							</a>
						</div>
					<?php else : ?>
						<!-- Desktop & Tablet Table -->
						<div class="ad-orders-table-wrap">
							<table class="ad-orders-table">
								<thead>
									<tr>
										<th scope="col"><?php echo esc_html__( 'No. Pesanan', 'archondigital-client-portal' ); ?></th>
										<th scope="col"><?php echo esc_html__( 'Tanggal', 'archondigital-client-portal' ); ?></th>
										<th scope="col"><?php echo esc_html__( 'Produk', 'archondigital-client-portal' ); ?></th>
										<th scope="col"><?php echo esc_html__( 'Total', 'archondigital-client-portal' ); ?></th>
										<th scope="col"><?php echo esc_html__( 'Metode Pembayaran', 'archondigital-client-portal' ); ?></th>
										<th scope="col"><?php echo esc_html__( 'Status', 'archondigital-client-portal' ); ?></th>
										<th scope="col" class="ad-text-right"><?php echo esc_html__( 'Aksi', 'archondigital-client-portal' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $paged_orders as $order ) : ?>
										<?php
										$badge_data   = $this->get_unified_order_status_badge( (string) $order->get_status() );
										$date_created = $order->get_date_created();
										$wc_actions   = function_exists( 'wc_get_account_orders_actions' ) ? wc_get_account_orders_actions( $order ) : array();
										?>
										<tr>
											<td class="ad-orders-table__num ad-tabular">
												<a href="<?php echo esc_url( $order->get_view_order_url() ); ?>">#<?php echo esc_html( $order->get_order_number() ); ?></a>
											</td>
											<td class="ad-orders-table__date ad-tabular">
												<?php echo esc_html( $date_created instanceof \WC_DateTime ? $date_created->date_i18n( 'd M Y' ) : '—' ); ?>
											</td>
											<td class="ad-orders-table__product">
												<?php echo esc_html( $this->summarize_order_items( $order ) ); ?>
											</td>
											<td class="ad-orders-table__total ad-tabular">
												<?php echo wp_kses_post( $order->get_formatted_order_total() ); ?>
											</td>
											<td class="ad-orders-table__method">
												<?php echo esc_html( $this->format_order_payment_method( $order ) ); ?>
											</td>
											<td>
												<span class="ad-ov-badge <?php echo esc_attr( $badge_data['class'] ); ?>">
													<?php if ( $badge_data['has_dot'] ) : ?>
														<span class="ad-ov-badge__dot" aria-hidden="true"></span>
													<?php endif; ?>
													<span><?php echo esc_html( $badge_data['label'] ); ?></span>
												</span>
											</td>
											<td class="ad-text-right">
												<div class="ad-orders-actions">
													<?php if ( isset( $wc_actions['pay'] ) ) : ?>
														<a class="ad-orders-action-pay" href="<?php echo esc_url( (string) $wc_actions['pay']['url'] ); ?>">
															<?php echo esc_html__( 'Bayar', 'archondigital-client-portal' ); ?>
														</a>
													<?php endif; ?>

													<a class="ad-orders-action-view" href="<?php echo esc_url( $order->get_view_order_url() ); ?>">
														<?php echo esc_html__( 'Lihat Detail', 'archondigital-client-portal' ); ?>
													</a>

													<?php if ( isset( $wc_actions['cancel'] ) ) : ?>
														<a class="ad-orders-action-cancel" href="<?php echo esc_url( (string) $wc_actions['cancel']['url'] ); ?>">
															<?php echo esc_html__( 'Batalkan', 'archondigital-client-portal' ); ?>
														</a>
													<?php endif; ?>
												</div>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>

						<!-- Mobile Stacked Card List (< 768px) -->
						<div class="ad-orders-mobile-list">
							<?php foreach ( $paged_orders as $order ) : ?>
								<?php
								$badge_data   = $this->get_unified_order_status_badge( (string) $order->get_status() );
								$date_created = $order->get_date_created();
								$wc_actions   = function_exists( 'wc_get_account_orders_actions' ) ? wc_get_account_orders_actions( $order ) : array();
								?>
								<article class="ad-orders-mobile-card">
									<div class="ad-orders-mobile-card__top">
										<div>
											<a class="ad-orders-mobile-card__num ad-tabular" href="<?php echo esc_url( $order->get_view_order_url() ); ?>">
												#<?php echo esc_html( $order->get_order_number() ); ?>
											</a>
											<p class="ad-orders-mobile-card__date ad-tabular">
												<?php echo esc_html( $date_created instanceof \WC_DateTime ? $date_created->date_i18n( 'd M Y' ) : '—' ); ?>
											</p>
										</div>
										<span class="ad-ov-badge <?php echo esc_attr( $badge_data['class'] ); ?>">
											<?php if ( $badge_data['has_dot'] ) : ?>
												<span class="ad-ov-badge__dot" aria-hidden="true"></span>
											<?php endif; ?>
											<span><?php echo esc_html( $badge_data['label'] ); ?></span>
										</span>
									</div>

									<p class="ad-orders-mobile-card__product"><?php echo esc_html( $this->summarize_order_items( $order ) ); ?></p>
									<p class="ad-orders-mobile-card__method"><?php echo esc_html( $this->format_order_payment_method( $order ) ); ?></p>

									<div class="ad-orders-mobile-card__foot">
										<span class="ad-orders-mobile-card__total ad-tabular">
											<?php echo wp_kses_post( $order->get_formatted_order_total() ); ?>
										</span>
										<div class="ad-orders-actions">
											<?php if ( isset( $wc_actions['pay'] ) ) : ?>
												<a class="ad-orders-action-pay" href="<?php echo esc_url( (string) $wc_actions['pay']['url'] ); ?>">
													<?php echo esc_html__( 'Bayar', 'archondigital-client-portal' ); ?>
												</a>
											<?php endif; ?>
											<a class="ad-orders-action-view" href="<?php echo esc_url( $order->get_view_order_url() ); ?>">
												<?php echo esc_html__( 'Lihat Detail', 'archondigital-client-portal' ); ?>
											</a>
											<?php if ( isset( $wc_actions['cancel'] ) ) : ?>
												<a class="ad-orders-action-cancel" href="<?php echo esc_url( (string) $wc_actions['cancel']['url'] ); ?>">
													<?php echo esc_html__( 'Batalkan', 'archondigital-client-portal' ); ?>
												</a>
											<?php endif; ?>
										</div>
									</div>
								</article>
							<?php endforeach; ?>
						</div>

						<!-- Pagination Footer -->
						<div class="ad-orders-pagination">
							<p class="ad-orders-pagination__info ad-tabular">
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: first item index, 2: last item index, 3: total filtered orders */
										__( 'Menampilkan %1$d–%2$d dari %3$d pesanan', 'archondigital-client-portal' ),
										$range_start,
										$range_end,
										$total_filtered
									)
								);
								?>
							</p>
							<nav class="ad-orders-pagination__controls" aria-label="<?php echo esc_attr__( 'Navigasi halaman pesanan', 'archondigital-client-portal' ); ?>">
								<?php if ( $safe_page > 1 ) : ?>
									<a
										class="ad-orders-page-btn"
										href="<?php echo esc_url( $this->build_orders_filter_url( $orders_base, array( 'ad_q' => $search_query, 'ad_status' => $active_status, 'ad_period' => $active_period, 'ad_paged' => $safe_page - 1 ) ) ); ?>"
									>
										<?php echo esc_html__( 'Sebelumnya', 'archondigital-client-portal' ); ?>
									</a>
								<?php else : ?>
									<span class="ad-orders-page-btn is-disabled" aria-disabled="true"><?php echo esc_html__( 'Sebelumnya', 'archondigital-client-portal' ); ?></span>
								<?php endif; ?>

								<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
									<?php if ( $p === $safe_page ) : ?>
										<span class="ad-orders-page-num is-active ad-tabular" aria-current="page"><?php echo esc_html( (string) $p ); ?></span>
									<?php else : ?>
										<a
											class="ad-orders-page-num ad-tabular"
											href="<?php echo esc_url( $this->build_orders_filter_url( $orders_base, array( 'ad_q' => $search_query, 'ad_status' => $active_status, 'ad_period' => $active_period, 'ad_paged' => $p ) ) ); ?>"
										>
											<?php echo esc_html( (string) $p ); ?>
										</a>
									<?php endif; ?>
								<?php endfor; ?>

								<?php if ( $safe_page < $total_pages ) : ?>
									<a
										class="ad-orders-page-btn"
										href="<?php echo esc_url( $this->build_orders_filter_url( $orders_base, array( 'ad_q' => $search_query, 'ad_status' => $active_status, 'ad_period' => $active_period, 'ad_paged' => $safe_page + 1 ) ) ); ?>"
									>
										<?php echo esc_html__( 'Berikutnya', 'archondigital-client-portal' ); ?>
									</a>
								<?php else : ?>
									<span class="ad-orders-page-btn is-disabled" aria-disabled="true"><?php echo esc_html__( 'Berikutnya', 'archondigital-client-portal' ); ?></span>
								<?php endif; ?>
							</nav>
						</div>
					<?php endif; ?>
				</section>

				<?php do_action( 'woocommerce_after_account_orders', $total_orders_count > 0 ); ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render Unified Customer Dashboard Order Details view (`view-order` endpoint).
	 * Uses WooCommerce CRUD APIs, maintains HPOS compatibility, enforces strict customer
	 * ownership, and renders only verified real WooCommerce order/payment/download data.
	 *
	 * @param \WP_User       $user           Authenticated WordPress user.
	 * @param int            $order_id       Requested WooCommerce order ID.
	 * @param \WC_Order|null $provided_order Optional pre-loaded order from WC template scope.
	 */
	public function render_unified_order_details( \WP_User $user, int $order_id, ?\WC_Order $provided_order = null ): string {
		$user_id      = (int) $user->ID;
		$unread_total = $this->messages->count_unread_for_client( $user_id ) + $this->notifications->count_unread( $user_id );
		$notifs_url   = PortalHelpers::get_portal_url( array( 'tab' => 'notifications' ) );
		$orders_url   = PortalHelpers::get_portal_url( array( 'tab' => 'orders' ) );

		$order = $provided_order instanceof \WC_Order
			? $provided_order
			: ( $order_id > 0 && function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null );

		$is_authorized = (
			$user_id > 0
			&& $order instanceof \WC_Order
			&& ! ( $order instanceof \WC_Order_Refund )
			&& (
				(int) $order->get_customer_id() === $user_id
				|| current_user_can( 'manage_woocommerce' )
			)
		);

		ob_start();
		?>
		<div class="ad-portal-root ad-unified-section ad-order-detail-shell">
			<!-- Compact Top Bar -->
			<header class="ad-overview-topbar">
				<div class="ad-order-topbar-left">
					<a class="ad-order-back-link" href="<?php echo esc_url( $orders_url ); ?>">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<line x1="19" y1="12" x2="5" y2="12"></line>
							<polyline points="12 19 5 12 12 5"></polyline>
						</svg>
						<span><?php echo esc_html__( 'Kembali ke Pesanan & Pembayaran', 'archondigital-client-portal' ); ?></span>
					</a>

					<span class="ad-order-topbar-sep" aria-hidden="true"></span>

					<nav class="ad-overview-breadcrumb ad-order-detail-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-client-portal' ); ?>">
						<a class="ad-overview-breadcrumb__link" href="<?php echo esc_url( $orders_url ); ?>">
							<?php echo esc_html__( 'Pesanan & Pembayaran', 'archondigital-client-portal' ); ?>
						</a>
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<polyline points="9 18 15 12 9 6"></polyline>
						</svg>
						<span class="ad-overview-breadcrumb__current"><?php echo esc_html__( 'Detail Pesanan', 'archondigital-client-portal' ); ?></span>
					</nav>
				</div>

				<div class="ad-overview-topbar__right">
					<a
						class="ad-overview-bell"
						href="<?php echo esc_url( $notifs_url ); ?>"
						aria-label="<?php echo esc_attr( sprintf( __( 'Notifikasi belum dibaca: %d', 'archondigital-client-portal' ), $unread_total ) ); ?>"
					>
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
							<path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
						</svg>
						<?php if ( $unread_total > 0 ) : ?>
							<span class="ad-overview-bell__dot" aria-hidden="true"></span>
						<?php endif; ?>
					</a>
				</div>
			</header>

			<div class="ad-order-detail-workspace">
				<?php if ( ! $is_authorized ) : ?>
					<section class="ad-order-card ad-orders-empty" aria-label="<?php echo esc_attr__( 'Pesanan Tidak Tersedia', 'archondigital-client-portal' ); ?>">
						<div class="ad-orders-empty__icon" aria-hidden="true">
							<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
						</div>
						<h1 class="ad-orders-empty__title"><?php echo esc_html__( 'Pesanan Tidak Ditemukan', 'archondigital-client-portal' ); ?></h1>
						<p class="ad-orders-empty__desc">
							<?php echo esc_html__( 'Pesanan yang Anda minta tidak tersedia atau tidak termasuk dalam akun pelanggan Anda.', 'archondigital-client-portal' ); ?>
						</p>
						<a class="ad-overview-btn-primary" href="<?php echo esc_url( $orders_url ); ?>">
							<?php echo esc_html__( 'Kembali ke Pesanan & Pembayaran', 'archondigital-client-portal' ); ?>
						</a>
					</section>
				<?php else : ?>
					<?php
					$order_number      = (string) $order->get_order_number();
					$status_slug       = str_replace( 'wc-', '', strtolower( (string) $order->get_status() ) );
					$badge_data        = $this->get_unified_order_status_badge( $status_slug );
					$official_status   = function_exists( 'wc_get_order_status_name' ) ? (string) wc_get_order_status_name( $status_slug ) : $badge_data['label'];
					$date_created      = $order->get_date_created();
					$date_created_str  = $date_created instanceof \WC_DateTime ? $date_created->date_i18n( 'd M Y, H:i' ) : '—';
					$payment_label     = $this->format_order_payment_method( $order );
					$payment_state     = $this->resolve_order_payment_state( $order );
					$currency          = (string) $order->get_currency();
					$tax_display       = (string) get_option( 'woocommerce_tax_display_cart', 'excl' );
					$include_tax       = ( 'incl' === $tax_display );
					$wc_actions        = function_exists( 'wc_get_account_orders_actions' ) ? wc_get_account_orders_actions( $order ) : array();
					$downloads         = ( $order->has_downloadable_item() && $order->is_download_permitted() ) ? $order->get_downloadable_items() : array();
					$has_downloads     = ! empty( $downloads );
					$order_items       = $order->get_items( apply_filters( 'woocommerce_purchase_order_item_types', 'line_item' ) );
					$shipping_methods  = $order->get_shipping_methods();
					$show_shipping_row = ! empty( $shipping_methods ) || (float) $order->get_shipping_total() > 0;
					$fees              = $order->get_fees();
					$tax_totals        = ( function_exists( 'wc_tax_enabled' ) && wc_tax_enabled() ) ? $order->get_tax_totals() : array();
					$total_discount    = (float) $order->get_total_discount( ! $include_tax );
					$total_refunded    = (float) $order->get_total_refunded();
					$customer_note     = trim( (string) $order->get_customer_note() );
					$billing_html      = trim( (string) $order->get_formatted_billing_address() );
					$billing_email     = trim( (string) $order->get_billing_email() );
					$billing_phone     = trim( (string) $order->get_billing_phone() );
					$has_billing       = '' !== $billing_html || '' !== $billing_email || '' !== $billing_phone;
					$ship_only_billing = function_exists( 'wc_ship_to_billing_address_only' ) && wc_ship_to_billing_address_only();
					$shipping_html     = trim( (string) $order->get_formatted_shipping_address() );
					$shipping_phone    = method_exists( $order, 'get_shipping_phone' ) ? trim( (string) $order->get_shipping_phone() ) : '';
					$has_shipping      = ! $ship_only_billing && $order->needs_shipping_address() && $order->has_shipping_address() && '' !== $shipping_html;
					$timeline_events   = $this->build_order_timeline_events( $order );
					?>

					<!-- Order Header Banner -->
					<section class="ad-order-card ad-order-header" aria-labelledby="ad-order-detail-heading">
						<div class="ad-order-header__main">
							<p class="ad-order-header__eyebrow"><?php echo esc_html__( 'Detail Pesanan', 'archondigital-client-portal' ); ?></p>
							<div class="ad-order-header__title-row">
								<h1 id="ad-order-detail-heading" class="ad-order-header__title ad-tabular">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: WooCommerce order number */
											__( 'Pesanan #%s', 'archondigital-client-portal' ),
											$order_number
										)
									);
									?>
								</h1>
								<span class="ad-ov-badge <?php echo esc_attr( $badge_data['class'] ); ?>">
									<?php if ( $badge_data['has_dot'] ) : ?>
										<span class="ad-ov-badge__dot" aria-hidden="true"></span>
									<?php endif; ?>
									<span><?php echo esc_html( $badge_data['label'] ); ?></span>
								</span>
							</div>
							<p class="ad-order-header__meta ad-tabular">
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: order date, 2: payment method */
										__( 'Tanggal Pesanan: %1$s • Metode: %2$s', 'archondigital-client-portal' ),
										$date_created_str,
										$payment_label
									)
								);
								?>
							</p>
						</div>

						<div class="ad-order-header__actions">
							<?php if ( $order->needs_payment() && isset( $wc_actions['pay']['url'] ) ) : ?>
								<a class="ad-overview-btn-primary" href="<?php echo esc_url( (string) $wc_actions['pay']['url'] ); ?>">
									<?php echo esc_html__( 'Bayar Sekarang', 'archondigital-client-portal' ); ?>
								</a>
							<?php endif; ?>

							<?php if ( $has_downloads ) : ?>
								<a class="ad-overview-btn-secondary" href="#ad-order-downloads">
									<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
									<span><?php echo esc_html__( 'Unduh Produk Digital', 'archondigital-client-portal' ); ?></span>
								</a>
							<?php endif; ?>

							<?php foreach ( $wc_actions as $action_key => $action_data ) : ?>
								<?php
								if ( in_array( $action_key, array( 'view', 'pay', 'cancel' ), true ) || empty( $action_data['url'] ) || empty( $action_data['name'] ) ) {
									continue;
								}
								?>
								<a class="ad-overview-btn-secondary" href="<?php echo esc_url( (string) $action_data['url'] ); ?>">
									<?php echo esc_html( (string) $action_data['name'] ); ?>
								</a>
							<?php endforeach; ?>

							<?php if ( isset( $wc_actions['cancel']['url'] ) ) : ?>
								<a class="ad-order-action-cancel-btn" href="<?php echo esc_url( (string) $wc_actions['cancel']['url'] ); ?>">
									<?php echo esc_html__( 'Batalkan Pesanan', 'archondigital-client-portal' ); ?>
								</a>
							<?php endif; ?>
						</div>
					</section>

					<!-- Main Two-Column Grid -->
					<div class="ad-order-detail-grid">
						<!-- Left Column: Order Summary, Items & Totals, Downloads, Timeline -->
						<div class="ad-order-detail-col ad-order-detail-col--primary">
							<!-- Order Summary -->
							<section class="ad-order-card ad-order-summary-card" aria-labelledby="ad-order-summary-heading">
								<div class="ad-order-card__head">
									<h2 id="ad-order-summary-heading" class="ad-order-card__title"><?php echo esc_html__( 'Ringkasan Pesanan', 'archondigital-client-portal' ); ?></h2>
								</div>
								<dl class="ad-order-summary-grid">
									<div class="ad-order-summary-item">
										<dt><?php echo esc_html__( 'No. Pesanan', 'archondigital-client-portal' ); ?></dt>
										<dd class="ad-tabular">#<?php echo esc_html( $order_number ); ?></dd>
									</div>
									<div class="ad-order-summary-item">
										<dt><?php echo esc_html__( 'Tanggal Pesanan', 'archondigital-client-portal' ); ?></dt>
										<dd class="ad-tabular"><?php echo esc_html( $date_created_str ); ?></dd>
									</div>
									<div class="ad-order-summary-item">
										<dt><?php echo esc_html__( 'Status Pesanan', 'archondigital-client-portal' ); ?></dt>
										<dd>
											<span class="ad-ov-badge <?php echo esc_attr( $badge_data['class'] ); ?>">
												<?php if ( $badge_data['has_dot'] ) : ?>
													<span class="ad-ov-badge__dot" aria-hidden="true"></span>
												<?php endif; ?>
												<span><?php echo esc_html( $official_status ); ?></span>
											</span>
										</dd>
									</div>
									<div class="ad-order-summary-item">
										<dt><?php echo esc_html__( 'Metode Pembayaran', 'archondigital-client-portal' ); ?></dt>
										<dd><?php echo esc_html( $payment_label ); ?></dd>
									</div>
									<div class="ad-order-summary-item">
										<dt><?php echo esc_html__( 'Status Pembayaran', 'archondigital-client-portal' ); ?></dt>
										<dd><?php echo esc_html( $payment_state['label'] ); ?></dd>
									</div>
									<div class="ad-order-summary-item">
										<dt><?php echo esc_html__( 'Total Pesanan', 'archondigital-client-portal' ); ?></dt>
										<dd class="ad-order-summary-item__total ad-tabular"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></dd>
									</div>
								</dl>
							</section>

							<!-- Order Items & Totals -->
							<section class="ad-order-card ad-order-items-card" aria-labelledby="ad-order-items-heading">
								<div class="ad-order-card__head">
									<h2 id="ad-order-items-heading" class="ad-order-card__title"><?php echo esc_html__( 'Rincian Produk & Layanan', 'archondigital-client-portal' ); ?></h2>
								</div>

								<div class="ad-order-items-list">
									<?php if ( empty( $order_items ) ) : ?>
										<div class="ad-order-item">
											<p class="ad-portal-muted" style="margin:0;"><?php echo esc_html__( 'Tidak ada item produk pada pesanan ini.', 'archondigital-client-portal' ); ?></p>
										</div>
									<?php else : ?>
										<?php foreach ( $order_items as $item_id => $item ) : ?>
											<?php
											if ( ! $item instanceof \WC_Order_Item_Product ) {
												continue;
											}
											$product           = $item->get_product();
											$is_visible        = $product instanceof \WC_Product && $product->is_visible();
											$product_permalink = $is_visible ? (string) apply_filters( 'woocommerce_order_item_permalink', $product->get_permalink( $item ), $item, $order ) : '';
											$has_thumb         = $product instanceof \WC_Product && (int) $product->get_image_id() > 0;
											$thumb_html        = $has_thumb ? $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'ad-order-item__thumb-img', 'loading' => 'lazy' ) ) : '';
											$qty               = (int) $item->get_quantity();
											$refunded_qty      = absint( $order->get_qty_refunded_for_item( (int) $item_id ) );
											$unit_price_val    = (float) $order->get_item_subtotal( $item, $include_tax, true );
											$unit_price_html   = function_exists( 'wc_price' ) ? wc_price( $unit_price_val, array( 'currency' => $currency ) ) : number_format_i18n( $unit_price_val, 0 );
											$line_sub_html     = $order->get_formatted_line_subtotal( $item );
											$public_meta       = $this->extract_public_order_item_meta( $item );
											?>
											<article class="ad-order-item">
												<div class="ad-order-item__left">
													<?php if ( '' !== $thumb_html ) : ?>
														<div class="ad-order-item__thumb">
															<?php echo wp_kses_post( $thumb_html ); ?>
														</div>
													<?php endif; ?>

													<div class="ad-order-item__info">
														<h3 class="ad-order-item__name">
															<?php if ( '' !== $product_permalink && '#' !== $product_permalink ) : ?>
																<a href="<?php echo esc_url( $product_permalink ); ?>"><?php echo esc_html( (string) $item->get_name() ); ?></a>
															<?php else : ?>
																<?php echo esc_html( (string) $item->get_name() ); ?>
															<?php endif; ?>
														</h3>

														<?php if ( ! empty( $public_meta ) ) : ?>
															<div class="ad-order-item__meta">
																<?php foreach ( $public_meta as $meta_row ) : ?>
																	<span class="ad-order-item__meta-entry">
																		<strong><?php echo esc_html( $meta_row['label'] ); ?>:</strong>
																		<span><?php echo esc_html( $meta_row['value'] ); ?></span>
																	</span>
																<?php endforeach; ?>
															</div>
														<?php endif; ?>

														<p class="ad-order-item__qty ad-tabular">
															<?php
															echo wp_kses_post(
																sprintf(
																	/* translators: 1: quantity, 2: formatted unit price */
																	__( 'Jumlah: %1$d × %2$s', 'archondigital-client-portal' ),
																	$qty,
																	$unit_price_html
																)
															);
															if ( $refunded_qty > 0 ) {
																echo ' · ' . esc_html(
																	sprintf(
																		/* translators: %d: refunded quantity */
																		__( 'Dikembalikan: %d', 'archondigital-client-portal' ),
																		$refunded_qty
																	)
																);
															}
															?>
														</p>
													</div>
												</div>

												<div class="ad-order-item__subtotal ad-tabular">
													<?php echo wp_kses_post( $line_sub_html ); ?>
												</div>
											</article>
										<?php endforeach; ?>
									<?php endif; ?>
								</div>

								<!-- Structured Order Totals -->
								<div class="ad-order-totals">
									<div class="ad-order-totals__row">
										<span class="ad-order-totals__label"><?php echo esc_html__( 'Subtotal', 'archondigital-client-portal' ); ?></span>
										<span class="ad-order-totals__value ad-tabular"><?php echo wp_kses_post( $order->get_subtotal_to_display( false, $tax_display ) ); ?></span>
									</div>

									<?php if ( $total_discount > 0 ) : ?>
										<div class="ad-order-totals__row">
											<span class="ad-order-totals__label"><?php echo esc_html__( 'Diskon', 'archondigital-client-portal' ); ?></span>
											<span class="ad-order-totals__value ad-tabular">
												-<?php echo wp_kses_post( function_exists( 'wc_price' ) ? wc_price( $total_discount, array( 'currency' => $currency ) ) : (string) $total_discount ); ?>
											</span>
										</div>
									<?php endif; ?>

									<?php if ( $show_shipping_row ) : ?>
										<div class="ad-order-totals__row">
											<span class="ad-order-totals__label"><?php echo esc_html__( 'Pengiriman', 'archondigital-client-portal' ); ?></span>
											<span class="ad-order-totals__value ad-tabular"><?php echo wp_kses_post( $order->get_shipping_to_display( $tax_display ) ); ?></span>
										</div>
									<?php endif; ?>

									<?php foreach ( $fees as $fee ) : ?>
										<?php if ( $fee instanceof \WC_Order_Item_Fee ) : ?>
											<div class="ad-order-totals__row">
												<span class="ad-order-totals__label"><?php echo esc_html( (string) $fee->get_name() ); ?></span>
												<span class="ad-order-totals__value ad-tabular"><?php echo wp_kses_post( $order->get_formatted_line_subtotal( $fee ) ); ?></span>
											</div>
										<?php endif; ?>
									<?php endforeach; ?>

									<?php if ( ! $include_tax && ! empty( $tax_totals ) ) : ?>
										<?php foreach ( $tax_totals as $tax ) : ?>
											<div class="ad-order-totals__row">
												<span class="ad-order-totals__label"><?php echo esc_html( (string) $tax->label ); ?></span>
												<span class="ad-order-totals__value ad-tabular"><?php echo wp_kses_post( (string) $tax->formatted_amount ); ?></span>
											</div>
										<?php endforeach; ?>
									<?php elseif ( $include_tax && (float) $order->get_total_tax() > 0 ) : ?>
										<div class="ad-order-totals__row">
											<span class="ad-order-totals__label"><?php echo esc_html__( 'Termasuk Pajak', 'archondigital-client-portal' ); ?></span>
											<span class="ad-order-totals__value ad-tabular">
												<?php echo wp_kses_post( function_exists( 'wc_price' ) ? wc_price( (float) $order->get_total_tax(), array( 'currency' => $currency ) ) : (string) $order->get_total_tax() ); ?>
											</span>
										</div>
									<?php endif; ?>

									<?php if ( $total_refunded > 0 ) : ?>
										<div class="ad-order-totals__row">
											<span class="ad-order-totals__label"><?php echo esc_html__( 'Dana Dikembalikan', 'archondigital-client-portal' ); ?></span>
											<span class="ad-order-totals__value ad-tabular">
												-<?php echo wp_kses_post( function_exists( 'wc_price' ) ? wc_price( $total_refunded, array( 'currency' => $currency ) ) : (string) $total_refunded ); ?>
											</span>
										</div>
									<?php endif; ?>

									<div class="ad-order-totals__final">
										<span class="ad-order-totals__final-label"><?php echo esc_html__( 'Total Pembayaran', 'archondigital-client-portal' ); ?></span>
										<span class="ad-order-totals__final-value ad-tabular"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></span>
									</div>

									<?php if ( '' !== $customer_note ) : ?>
										<div class="ad-order-customer-note">
											<span class="ad-order-customer-note__label"><?php echo esc_html__( 'Catatan Pelanggan:', 'archondigital-client-portal' ); ?></span>
											<p class="ad-order-customer-note__text"><?php echo nl2br( esc_html( $customer_note ) ); ?></p>
										</div>
									<?php endif; ?>
								</div>
							</section>

							<!-- Authorized Digital Downloads (only when permitted & available) -->
							<?php if ( $has_downloads ) : ?>
								<section id="ad-order-downloads" class="ad-order-card ad-order-downloads-card" aria-labelledby="ad-order-downloads-heading">
									<div class="ad-order-card__head">
										<h2 id="ad-order-downloads-heading" class="ad-order-card__title"><?php echo esc_html__( 'File Produk Digital Tersedia', 'archondigital-client-portal' ); ?></h2>
									</div>
									<div class="ad-order-downloads-list">
										<?php foreach ( $downloads as $download ) : ?>
											<?php
											$dl_url        = isset( $download['download_url'] ) ? (string) $download['download_url'] : '';
											$dl_name       = isset( $download['download_name'] ) && '' !== $download['download_name'] ? (string) $download['download_name'] : (string) ( $download['product_name'] ?? __( 'File Produk', 'archondigital-client-portal' ) );
											$product_name  = isset( $download['product_name'] ) ? (string) $download['product_name'] : '';
											$remaining_raw = isset( $download['downloads_remaining'] ) ? trim( (string) $download['downloads_remaining'] ) : '';
											$is_unlimited  = ( '' === $remaining_raw );
											$remaining_num = $is_unlimited ? null : max( 0, (int) $remaining_raw );
											$remaining     = $is_unlimited ? __( 'Tak terbatas', 'archondigital-client-portal' ) : (string) $remaining_num;
											$expires_raw   = isset( $download['access_expires'] ) ? trim( (string) $download['access_expires'] ) : '';
											$expires_ts    = ( '' !== $expires_raw && '0000-00-00' !== substr( $expires_raw, 0, 10 ) ) ? strtotime( $expires_raw ) : false;
											$now_ts        = function_exists( 'current_time' ) ? (int) current_time( 'timestamp' ) : time();
											$is_expired    = ( false !== $expires_ts && (int) $expires_ts < $now_ts );
											$is_exhausted  = ( ! $is_unlimited && null !== $remaining_num && $remaining_num <= 0 );
											$is_permitted  = ( '' !== $dl_url && ! $is_expired && ! $is_exhausted );
											?>
											<div class="ad-order-download-row">
												<div class="ad-order-download-row__meta">
													<p class="ad-order-download-row__name"><?php echo esc_html( $dl_name ); ?></p>
													<p class="ad-order-download-row__sub ad-tabular">
														<?php
														$meta_parts = array();
														if ( '' !== $product_name && $product_name !== $dl_name ) {
															$meta_parts[] = $product_name;
														}
														$meta_parts[] = sprintf( __( 'Sisa unduhan: %s', 'archondigital-client-portal' ), $remaining );
														if ( false !== $expires_ts ) {
															$meta_parts[] = sprintf(
																__( 'Berlaku hingga: %s', 'archondigital-client-portal' ),
																wp_date( 'd M Y', (int) $expires_ts, new \DateTimeZone( 'UTC' ) )
															);
														}
														echo esc_html( implode( ' • ', $meta_parts ) );
														?>
													</p>
												</div>
												<?php if ( $is_permitted ) : ?>
													<a class="ad-overview-btn-primary ad-order-download-btn" href="<?php echo esc_url( $dl_url ); ?>">
														<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
														<span><?php echo esc_html__( 'Unduh', 'archondigital-client-portal' ); ?></span>
													</a>
												<?php else : ?>
													<span class="ad-downloads-disabled-text">
														<?php
														if ( $is_expired ) {
															echo esc_html__( 'Izin Kedaluwarsa', 'archondigital-client-portal' );
														} elseif ( $is_exhausted ) {
															echo esc_html__( 'Kuota Unduhan Habis', 'archondigital-client-portal' );
														} else {
															echo esc_html__( 'Izin Unduhan Tidak Aktif', 'archondigital-client-portal' );
														}
														?>
													</span>
												<?php endif; ?>
											</div>
										<?php endforeach; ?>
									</div>
								</section>
							<?php endif; ?>

							<!-- Chronological Order Status & Customer Notes Timeline (only if verified events exist) -->
							<?php if ( ! empty( $timeline_events ) ) : ?>
								<section class="ad-order-card ad-order-timeline-card" aria-labelledby="ad-order-timeline-heading">
									<div class="ad-order-card__head">
										<h2 id="ad-order-timeline-heading" class="ad-order-card__title"><?php echo esc_html__( 'Riwayat Status & Catatan Pesanan', 'archondigital-client-portal' ); ?></h2>
									</div>
									<ol class="ad-order-timeline">
										<?php foreach ( $timeline_events as $event ) : ?>
											<li class="ad-order-timeline__item">
												<span class="ad-order-timeline__dot ad-order-timeline__dot--<?php echo esc_attr( $event['tone'] ); ?>" aria-hidden="true"></span>
												<div class="ad-order-timeline__content">
													<div class="ad-order-timeline__top">
														<p class="ad-order-timeline__title"><?php echo esc_html( $event['title'] ); ?></p>
														<time class="ad-order-timeline__time ad-tabular" datetime="<?php echo esc_attr( $event['iso'] ); ?>">
															<?php echo esc_html( $event['date_label'] ); ?>
														</time>
													</div>
													<?php if ( '' !== $event['description'] ) : ?>
														<p class="ad-order-timeline__desc"><?php echo wp_kses_post( $event['description'] ); ?></p>
													<?php endif; ?>
												</div>
											</li>
										<?php endforeach; ?>
									</ol>
								</section>
							<?php endif; ?>
						</div>

						<!-- Right Column: Billing, Shipping (when applicable), Payment & Gateway Info -->
						<aside class="ad-order-detail-col ad-order-detail-col--secondary" aria-label="<?php echo esc_attr__( 'Informasi Penagihan dan Pembayaran', 'archondigital-client-portal' ); ?>">
							<?php if ( $has_billing ) : ?>
								<section class="ad-order-card ad-order-side-card" aria-labelledby="ad-order-billing-heading">
									<h2 id="ad-order-billing-heading" class="ad-order-side-card__title"><?php echo esc_html__( 'Informasi Penagihan', 'archondigital-client-portal' ); ?></h2>
									<div class="ad-order-address-body">
										<?php if ( '' !== $billing_html ) : ?>
											<address class="ad-order-address-lines"><?php echo wp_kses_post( $billing_html ); ?></address>
										<?php endif; ?>
										<?php if ( '' !== $billing_email || '' !== $billing_phone ) : ?>
											<div class="ad-order-address-contact">
												<?php if ( '' !== $billing_email ) : ?>
													<p><?php echo esc_html( $billing_email ); ?></p>
												<?php endif; ?>
												<?php if ( '' !== $billing_phone ) : ?>
													<p class="ad-tabular"><?php echo esc_html( $billing_phone ); ?></p>
												<?php endif; ?>
											</div>
										<?php endif; ?>
									</div>
								</section>
							<?php endif; ?>

							<?php if ( $has_shipping ) : ?>
								<section class="ad-order-card ad-order-side-card" aria-labelledby="ad-order-shipping-heading">
									<h2 id="ad-order-shipping-heading" class="ad-order-side-card__title"><?php echo esc_html__( 'Informasi Pengiriman', 'archondigital-client-portal' ); ?></h2>
									<div class="ad-order-address-body">
										<address class="ad-order-address-lines"><?php echo wp_kses_post( $shipping_html ); ?></address>
										<?php if ( '' !== $shipping_phone ) : ?>
											<div class="ad-order-address-contact">
												<p class="ad-tabular"><?php echo esc_html( $shipping_phone ); ?></p>
											</div>
										<?php endif; ?>
									</div>
								</section>
							<?php endif; ?>

							<?php $this->render_order_payment_side_card( $order, $payment_state, $wc_actions ); ?>
						</aside>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Determine customer-safe payment state label and badge class from WooCommerce order data.
	 *
	 * @return array{label: string, badge_class: string, is_paid: bool}
	 */
	private function resolve_order_payment_state( \WC_Order $order ): array {
		$status_slug    = str_replace( 'wc-', '', strtolower( (string) $order->get_status() ) );
		$total          = (float) $order->get_total();
		$total_refunded = (float) $order->get_total_refunded();

		if ( 'refunded' === $status_slug || ( $total > 0 && $total_refunded >= $total ) ) {
			return array(
				'label'       => __( 'Dikembalikan', 'archondigital-client-portal' ),
				'badge_class' => 'ad-ov-badge--refunded',
				'is_paid'     => false,
			);
		}

		if ( $order->is_paid() ) {
			return array(
				'label'       => __( 'Lunas', 'archondigital-client-portal' ),
				'badge_class' => 'ad-ov-badge--success',
				'is_paid'     => true,
			);
		}

		if ( 'failed' === $status_slug ) {
			return array(
				'label'       => __( 'Pembayaran Gagal', 'archondigital-client-portal' ),
				'badge_class' => 'ad-ov-badge--danger',
				'is_paid'     => false,
			);
		}

		if ( 'cancelled' === $status_slug ) {
			return array(
				'label'       => __( 'Dibatalkan', 'archondigital-client-portal' ),
				'badge_class' => 'ad-ov-badge--danger',
				'is_paid'     => false,
			);
		}

		return array(
			'label'       => __( 'Menunggu Pembayaran', 'archondigital-client-portal' ),
			'badge_class' => 'ad-ov-badge--warning',
			'is_paid'     => false,
		);
	}

	/**
	 * Extract non-internal, customer-readable item metadata (variations & attributes).
	 * Excludes private/technical meta keys and internal product/variation IDs.
	 *
	 * @return array<int, array{label: string, value: string}>
	 */
	private function extract_public_order_item_meta( \WC_Order_Item_Product $item ): array {
		$rows           = array();
		$formatted_meta = $item->get_formatted_meta_data( '_', true );

		if ( ! is_array( $formatted_meta ) ) {
			return $rows;
		}

		foreach ( $formatted_meta as $meta ) {
			if ( ! is_object( $meta ) ) {
				continue;
			}
			$raw_key = isset( $meta->key ) ? (string) $meta->key : '';
			if ( '' === $raw_key || 0 === strpos( $raw_key, '_' ) || in_array( strtolower( $raw_key ), array( 'product_id', 'variation_id', 'sku' ), true ) ) {
				continue;
			}
			$label = trim( wp_strip_all_tags( (string) ( $meta->display_key ?? $raw_key ) ) );
			$value = trim( wp_strip_all_tags( (string) ( $meta->display_value ?? '' ) ) );
			if ( '' === $label || '' === $value ) {
				continue;
			}
			$rows[] = array(
				'label' => $label,
				'value' => $value,
			);
		}

		return $rows;
	}

	/**
	 * Build chronological timeline exclusively from verified WooCommerce timestamps and customer order notes.
	 *
	 * @return array<int, array{ts: int, iso: string, date_label: string, title: string, description: string, tone: string}>
	 */
	private function build_order_timeline_events( \WC_Order $order ): array {
		$events = array();

		$created_dt = $order->get_date_created();
		if ( $created_dt instanceof \WC_DateTime ) {
			$events[] = array(
				'ts'          => $created_dt->getTimestamp(),
				'iso'         => $created_dt->date( DATE_ATOM ),
				'date_label'  => $created_dt->date_i18n( 'd M Y, H:i' ),
				'title'       => __( 'Pesanan Dibuat', 'archondigital-client-portal' ),
				'description' => sprintf(
					/* translators: %s: payment method title */
					__( 'Pesanan tercatat melalui metode pembayaran %s.', 'archondigital-client-portal' ),
					esc_html( $this->format_order_payment_method( $order ) )
				),
				'tone'        => 'neutral',
			);
		}

		$paid_dt = $order->get_date_paid();
		if ( $paid_dt instanceof \WC_DateTime ) {
			$events[] = array(
				'ts'          => $paid_dt->getTimestamp(),
				'iso'         => $paid_dt->date( DATE_ATOM ),
				'date_label'  => $paid_dt->date_i18n( 'd M Y, H:i' ),
				'title'       => __( 'Pembayaran Diterima', 'archondigital-client-portal' ),
				'description' => __( 'Pembayaran Anda telah diverifikasi oleh sistem WooCommerce.', 'archondigital-client-portal' ),
				'tone'        => 'success',
			);
		}

		$customer_notes = $order->get_customer_order_notes();
		if ( is_array( $customer_notes ) ) {
			foreach ( $customer_notes as $note ) {
				if ( ! $note instanceof \WP_Comment ) {
					continue;
				}
				$content = trim( (string) $note->comment_content );
				if ( '' === $content ) {
					continue;
				}
				$gmt_str = trim( (string) $note->comment_date_gmt );
				$note_ts = '' !== $gmt_str ? strtotime( $gmt_str . ' UTC' ) : strtotime( (string) $note->comment_date );
				if ( false === $note_ts ) {
					continue;
				}
				$events[] = array(
					'ts'          => (int) $note_ts,
					'iso'         => gmdate( 'c', (int) $note_ts ),
					'date_label'  => wp_date( 'd M Y, H:i', (int) $note_ts ),
					'title'       => __( 'Pembaruan Pesanan', 'archondigital-client-portal' ),
					'description' => wpautop( wptexturize( wp_kses_post( $content ) ) ),
					'tone'        => 'info',
				);
			}
		}

		$completed_dt = $order->get_date_completed();
		if ( $order->has_status( 'completed' ) && $completed_dt instanceof \WC_DateTime ) {
			$events[] = array(
				'ts'          => $completed_dt->getTimestamp(),
				'iso'         => $completed_dt->date( DATE_ATOM ),
				'date_label'  => $completed_dt->date_i18n( 'd M Y, H:i' ),
				'title'       => __( 'Pesanan Selesai', 'archondigital-client-portal' ),
				'description' => __( 'Seluruh layanan atau akses produk digital pada pesanan ini telah aktif.', 'archondigital-client-portal' ),
				'tone'        => 'success',
			);
		}

		usort(
			$events,
			static function ( array $a, array $b ): int {
				return $a['ts'] <=> $b['ts'];
			}
		);

		return $events;
	}

	/**
	 * Render right-column Payment / Midtrans metadata & gateway instructions card for Order Details.
	 *
	 * @param \WC_Order                    $order         Verified customer order.
	 * @param array{label:string,badge_class:string,is_paid:bool} $payment_state Resolved payment state.
	 * @param array<string, mixed>         $wc_actions    Available WC order actions.
	 */
	private function render_order_payment_side_card( \WC_Order $order, array $payment_state, array $wc_actions ): void {
		$method_slug  = (string) $order->get_payment_method();
		$method_title = trim( (string) $order->get_payment_method_title() );
		$is_midtrans  = ( 'archondigital_midtrans' === $method_slug );
		$date_paid    = $order->get_date_paid();

		$midtrans_tx_id      = '';
		$midtrans_order_id   = '';
		$midtrans_type       = '';
		$midtrans_tx_status  = '';
		$midtrans_fraud      = '';
		$midtrans_settled_at = '';

		if ( $is_midtrans ) {
			$midtrans_order_id   = sanitize_text_field( (string) $order->get_meta( '_archondigital_midtrans_order_id', true ) );
			$midtrans_tx_id      = sanitize_text_field( (string) $order->get_meta( '_archondigital_midtrans_transaction_id', true ) );
			$midtrans_type       = sanitize_text_field( (string) $order->get_meta( '_archondigital_midtrans_payment_type', true ) );
			$midtrans_tx_status  = sanitize_text_field( (string) $order->get_meta( '_archondigital_midtrans_transaction_status', true ) );
			$midtrans_fraud      = sanitize_text_field( (string) $order->get_meta( '_archondigital_midtrans_fraud_status', true ) );
			$midtrans_settled_at = sanitize_text_field( (string) $order->get_meta( '_archondigital_midtrans_settled_at', true ) );
		}

		// Resolve official gateway instructions (only when awaiting payment/confirmation).
		$gateway_instructions = '';
		$bacs_accounts        = array();
		if ( ( $order->needs_payment() || $order->has_status( array( 'pending', 'on-hold' ) ) ) && '' !== $method_slug && function_exists( 'WC' ) && WC()->payment_gateways() ) {
			$gateways = WC()->payment_gateways()->payment_gateways();
			if ( isset( $gateways[ $method_slug ] ) && is_object( $gateways[ $method_slug ] ) ) {
				$gateway = $gateways[ $method_slug ];
				if ( ! empty( $gateway->instructions ) && is_string( $gateway->instructions ) ) {
					$gateway_instructions = trim( $gateway->instructions );
				}
				if ( 'bacs' === $method_slug && ! empty( $gateway->account_details ) && is_array( $gateway->account_details ) ) {
					$bacs_accounts = $gateway->account_details;
				}
			}
		}

		$card_title = $is_midtrans
			? __( 'Transaksi Midtrans', 'archondigital-client-portal' )
			: __( 'Informasi Pembayaran', 'archondigital-client-portal' );
		?>
		<section class="ad-order-card ad-order-side-card" aria-labelledby="ad-order-payment-heading">
			<div class="ad-order-side-card__head">
				<h2 id="ad-order-payment-heading" class="ad-order-side-card__title"><?php echo esc_html( $card_title ); ?></h2>
				<span class="ad-ov-badge <?php echo esc_attr( $payment_state['badge_class'] ); ?>">
					<?php echo esc_html( $payment_state['label'] ); ?>
				</span>
			</div>

			<dl class="ad-order-meta-dl">
				<?php if ( $is_midtrans && '' !== $midtrans_tx_id ) : ?>
					<div class="ad-order-meta-dl__row">
						<dt><?php echo esc_html__( 'ID Transaksi', 'archondigital-client-portal' ); ?></dt>
						<dd class="ad-order-meta-dl__val--strong ad-tabular"><?php echo esc_html( $midtrans_tx_id ); ?></dd>
					</div>
				<?php elseif ( $is_midtrans && '' !== $midtrans_order_id ) : ?>
					<div class="ad-order-meta-dl__row">
						<dt><?php echo esc_html__( 'Referensi Gateway', 'archondigital-client-portal' ); ?></dt>
						<dd class="ad-order-meta-dl__val--strong ad-tabular"><?php echo esc_html( $midtrans_order_id ); ?></dd>
					</div>
				<?php endif; ?>

				<div class="ad-order-meta-dl__row">
					<dt><?php echo esc_html( $is_midtrans ? __( 'Kanal Pembayaran', 'archondigital-client-portal' ) : __( 'Metode Pembayaran', 'archondigital-client-portal' ) ); ?></dt>
					<dd>
						<?php
						if ( $is_midtrans && '' !== $midtrans_type ) {
							echo esc_html( ucwords( str_replace( '_', ' ', $midtrans_type ) ) . ' (Midtrans)' );
						} else {
							echo esc_html( '' !== $method_title ? $method_title : '—' );
						}
						?>
					</dd>
				</div>

				<?php if ( $is_midtrans && '' !== $midtrans_settled_at ) : ?>
					<div class="ad-order-meta-dl__row">
						<dt><?php echo esc_html__( 'Waktu Settlement', 'archondigital-client-portal' ); ?></dt>
						<dd class="ad-tabular"><?php echo esc_html( $midtrans_settled_at ); ?></dd>
					</div>
				<?php elseif ( $date_paid instanceof \WC_DateTime ) : ?>
					<div class="ad-order-meta-dl__row">
						<dt><?php echo esc_html__( 'Waktu Pembayaran', 'archondigital-client-portal' ); ?></dt>
						<dd class="ad-tabular"><?php echo esc_html( $date_paid->date_i18n( 'd M Y, H:i' ) ); ?></dd>
					</div>
				<?php endif; ?>

				<?php if ( $is_midtrans && '' !== $midtrans_tx_status ) : ?>
					<div class="ad-order-meta-dl__row">
						<dt><?php echo esc_html__( 'Status Gateway', 'archondigital-client-portal' ); ?></dt>
						<dd class="ad-order-meta-dl__val--status <?php echo $payment_state['is_paid'] ? 'is-paid' : ''; ?>">
							<?php
							$gateway_status_text = ucwords( str_replace( '_', ' ', $midtrans_tx_status ) );
							if ( '' !== $midtrans_fraud ) {
								$gateway_status_text .= ' (' . ucwords( str_replace( '_', ' ', $midtrans_fraud ) ) . ')';
							}
							echo esc_html( $gateway_status_text );
							?>
						</dd>
					</div>
				<?php endif; ?>
			</dl>

			<?php if ( '' !== $gateway_instructions || ! empty( $bacs_accounts ) ) : ?>
				<div class="ad-order-payment-instructions">
					<?php if ( '' !== $gateway_instructions ) : ?>
						<div class="ad-order-payment-instructions__text">
							<?php echo wp_kses_post( wpautop( wptexturize( $gateway_instructions ) ) ); ?>
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $bacs_accounts ) ) : ?>
						<div class="ad-order-bacs-list">
							<?php foreach ( $bacs_accounts as $account ) : ?>
								<?php
								$bank_name = isset( $account['bank_name'] ) ? trim( (string) $account['bank_name'] ) : '';
								$acc_num   = isset( $account['account_number'] ) ? trim( (string) $account['account_number'] ) : '';
								$acc_name  = isset( $account['account_name'] ) ? trim( (string) $account['account_name'] ) : '';
								if ( '' === $bank_name && '' === $acc_num && '' === $acc_name ) {
									continue;
								}
								?>
								<div class="ad-order-bacs-item">
									<?php if ( '' !== $bank_name ) : ?>
										<p class="ad-order-bacs-item__bank"><?php echo esc_html( $bank_name ); ?></p>
									<?php endif; ?>
									<?php if ( '' !== $acc_num ) : ?>
										<p class="ad-order-bacs-item__num ad-tabular"><?php echo esc_html( $acc_num ); ?></p>
									<?php endif; ?>
									<?php if ( '' !== $acc_name ) : ?>
										<p class="ad-order-bacs-item__holder"><?php echo esc_html( sprintf( __( 'a.n. %s', 'archondigital-client-portal' ), $acc_name ) ); ?></p>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $order->needs_payment() && isset( $wc_actions['pay']['url'] ) ) : ?>
				<div class="ad-order-side-card__cta">
					<a class="ad-overview-btn-primary ad-order-pay-full-btn" href="<?php echo esc_url( (string) $wc_actions['pay']['url'] ); ?>">
						<?php echo esc_html__( 'Bayar Sekarang', 'archondigital-client-portal' ); ?>
					</a>
				</div>
			<?php endif; ?>

			<p class="ad-order-side-card__footnote">
				<?php
				echo esc_html(
					$is_midtrans
						? __( 'Data transaksi ini bersifat informasional dan tercatat otomatis dari sistem pembayaran WooCommerce & Midtrans.', 'archondigital-client-portal' )
						: __( 'Data pembayaran ini bersifat informasional dan tercatat otomatis dari sistem pembayaran WooCommerce.', 'archondigital-client-portal' )
				);
				?>
			</p>
		</section>
		<?php
	}

	/**
	 * Render unified Client Brief workspace inside My Account (`client-briefs` endpoint)
	 * with Stitch topbar, Client Brief list, Create Brief form, Brief Detail, Requests, and Claim views.
	 */
	public function render_brief_workspace( \WP_User $user ): string {
		$user_id      = (int) $user->ID;
		$unread_total = $this->messages->count_unread_for_client( $user_id ) + $this->notifications->count_unread( $user_id );
		$initials     = $this->build_user_initials( $user->display_name );
		$notifs_url   = PortalHelpers::get_portal_url( array( 'tab' => 'notifications' ) );
		$briefs_base  = PortalHelpers::get_portal_url( array( 'tab' => 'briefs' ) );

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only view routing.
		$brief_id = isset( $_GET['brief_id'] ) ? absint( wp_unslash( (string) $_GET['brief_id'] ) ) : 0;
		$section  = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( (string) $_GET['section'] ) ) : '';
		if ( '' === $section ) {
			if ( isset( $_GET['from_brief'] ) || isset( $_GET['request_id'] ) ) {
				$section = 'requests';
			} elseif ( isset( $_GET['ref'] ) || isset( $_GET['claim_token'] ) ) {
				$section = 'claim';
			} else {
				$section = 'briefs';
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! in_array( $section, array( 'briefs', 'new', 'requests', 'claim' ), true ) ) {
			$section = 'briefs';
		}

		$is_subview = $brief_id > 0 || in_array( $section, array( 'new', 'requests', 'claim' ), true );
		if ( $brief_id > 0 ) {
			$subview_label = __( 'Detail Client Brief', 'archondigital-client-portal' );
		} elseif ( 'new' === $section ) {
			$subview_label = __( 'Ajukan Brief Baru', 'archondigital-client-portal' );
		} elseif ( 'requests' === $section ) {
			$subview_label = __( 'Permintaan Layanan', 'archondigital-client-portal' );
		} else {
			$subview_label = __( 'Klaim Brief Tamu', 'archondigital-client-portal' );
		}

		ob_start();
		?>
		<div class="ad-portal-root ad-unified-section ad-briefs-shell">
			<header class="ad-overview-topbar">
				<?php if ( $is_subview ) : ?>
					<div class="ad-order-topbar-left">
						<a class="ad-order-back-link" href="<?php echo esc_url( $briefs_base ); ?>">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
								<line x1="19" y1="12" x2="5" y2="12"></line>
								<polyline points="12 19 5 12 12 5"></polyline>
							</svg>
							<span><?php echo esc_html__( 'Kembali ke Client Brief', 'archondigital-client-portal' ); ?></span>
						</a>

						<span class="ad-order-topbar-sep" aria-hidden="true"></span>

						<nav class="ad-overview-breadcrumb ad-order-detail-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-client-portal' ); ?>">
							<a class="ad-overview-breadcrumb__link" href="<?php echo esc_url( $briefs_base ); ?>">
								<?php echo esc_html__( 'Client Brief', 'archondigital-client-portal' ); ?>
							</a>
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
								<polyline points="9 18 15 12 9 6"></polyline>
							</svg>
							<span class="ad-overview-breadcrumb__current"><?php echo esc_html( $subview_label ); ?></span>
						</nav>
					</div>
				<?php else : ?>
					<nav class="ad-overview-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-client-portal' ); ?>">
						<span class="ad-overview-breadcrumb__root"><?php echo esc_html__( 'Portal Pelanggan', 'archondigital-client-portal' ); ?></span>
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<polyline points="9 18 15 12 9 6"></polyline>
						</svg>
						<span class="ad-overview-breadcrumb__current"><?php echo esc_html__( 'Client Brief', 'archondigital-client-portal' ); ?></span>
					</nav>
				<?php endif; ?>

				<div class="ad-overview-topbar__right">
					<a
						class="ad-overview-bell"
						href="<?php echo esc_url( $notifs_url ); ?>"
						aria-label="<?php echo esc_attr( sprintf( __( 'Notifikasi belum dibaca: %d', 'archondigital-client-portal' ), $unread_total ) ); ?>"
					>
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
							<path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
						</svg>
						<?php if ( $unread_total > 0 ) : ?>
							<span class="ad-overview-bell__dot" aria-hidden="true"></span>
						<?php endif; ?>
					</a>

					<div class="ad-overview-topbar__divider" aria-hidden="true"></div>

					<div class="ad-overview-topbar__user">
						<div class="ad-overview-topbar__avatar" aria-hidden="true"><?php echo esc_html( $initials ); ?></div>
						<span class="ad-overview-topbar__email"><?php echo esc_html( $user->user_email ); ?></span>
					</div>
				</div>
			</header>

			<div class="ad-briefs-workspace">
				<?php
				if ( $brief_id > 0 ) {
					$this->render_single_brief_detail( $user_id, $brief_id, $briefs_base );
				} elseif ( 'new' === $section ) {
					$this->render_brief_new_view( $briefs_base );
				} elseif ( 'requests' === $section ) {
					$this->render_requests_tab( $user_id );
				} elseif ( 'claim' === $section ) {
					$this->render_claim_tab( $user );
				} else {
					$this->render_briefs_tab( $user_id );
				}
				?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render Unified Customer Dashboard Proyek & Progress section (`projects` endpoint).
	 */
	public function render_projects_section( \WP_User $user ): string {
		$user_id       = (int) $user->ID;
		$unread_total  = $this->messages->count_unread_for_client( $user_id ) + $this->notifications->count_unread( $user_id );
		$initials      = $this->build_user_initials( $user->display_name );
		$notifs_url    = PortalHelpers::get_portal_url( array( 'tab' => 'notifications' ) );
		$projects_base = PortalHelpers::get_portal_url( array( 'tab' => 'projects' ) );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only GET project detail selection.
		$selected_project_id = isset( $_GET['project_id'] ) ? absint( wp_unslash( (string) $_GET['project_id'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preserves filter tab when returning from detail.
		$raw_status          = isset( $_GET['ad_prj_status'] ) ? sanitize_key( wp_unslash( (string) $_GET['ad_prj_status'] ) ) : 'all';
		$back_url            = $this->build_projects_filter_url( $projects_base, array( 'ad_prj_status' => $raw_status ) );

		ob_start();
		?>
		<div class="ad-portal-root ad-unified-section ad-projects-shell">
			<header class="ad-overview-topbar">
				<?php if ( $selected_project_id > 0 ) : ?>
					<div class="ad-order-topbar-left">
						<a class="ad-order-back-link" href="<?php echo esc_url( $back_url ); ?>">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
								<line x1="19" y1="12" x2="5" y2="12"></line>
								<polyline points="12 19 5 12 12 5"></polyline>
							</svg>
							<span><?php echo esc_html__( 'Kembali ke Proyek & Progress', 'archondigital-client-portal' ); ?></span>
						</a>

						<span class="ad-order-topbar-sep" aria-hidden="true"></span>

						<nav class="ad-overview-breadcrumb ad-order-detail-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-client-portal' ); ?>">
							<a class="ad-overview-breadcrumb__link" href="<?php echo esc_url( $projects_base ); ?>">
								<?php echo esc_html__( 'Proyek & Progress', 'archondigital-client-portal' ); ?>
							</a>
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
								<polyline points="9 18 15 12 9 6"></polyline>
							</svg>
							<span class="ad-overview-breadcrumb__current"><?php echo esc_html__( 'Detail Proyek', 'archondigital-client-portal' ); ?></span>
						</nav>
					</div>
				<?php else : ?>
					<nav class="ad-overview-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-client-portal' ); ?>">
						<span class="ad-overview-breadcrumb__root"><?php echo esc_html__( 'Portal Pelanggan', 'archondigital-client-portal' ); ?></span>
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<polyline points="9 18 15 12 9 6"></polyline>
						</svg>
						<span class="ad-overview-breadcrumb__current"><?php echo esc_html__( 'Proyek & Progress', 'archondigital-client-portal' ); ?></span>
					</nav>
				<?php endif; ?>

				<div class="ad-overview-topbar__right">
					<a
						class="ad-overview-bell"
						href="<?php echo esc_url( $notifs_url ); ?>"
						aria-label="<?php echo esc_attr( sprintf( __( 'Notifikasi belum dibaca: %d', 'archondigital-client-portal' ), $unread_total ) ); ?>"
					>
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
							<path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
						</svg>
						<?php if ( $unread_total > 0 ) : ?>
							<span class="ad-overview-bell__dot" aria-hidden="true"></span>
						<?php endif; ?>
					</a>

					<div class="ad-overview-topbar__divider" aria-hidden="true"></div>

					<div class="ad-overview-topbar__user">
						<div class="ad-overview-topbar__avatar" aria-hidden="true"><?php echo esc_html( $initials ); ?></div>
						<span class="ad-overview-topbar__email"><?php echo esc_html( $user->user_email ); ?></span>
					</div>
				</div>
			</header>

			<div class="ad-projects-workspace">
				<?php $this->render_projects_tab( $user_id ); ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render unified Pesan & Notifikasi workspace inside My Account (`messages-notifications` endpoint).
	 */
	public function render_messages_notifications_workspace( \WP_User $user ): string {
		$user_id       = (int) $user->ID;
		$unread_msgs   = $this->messages->count_unread_for_client( $user_id );
		$unread_notifs = $this->notifications->count_unread( $user_id );
		$unread_total  = $unread_msgs + $unread_notifs;
		$initials      = $this->build_user_initials( $user->display_name );
		$msgs_url      = PortalHelpers::get_portal_url( array( 'tab' => 'messages' ) );
		$notifs_url    = PortalHelpers::get_portal_url( array( 'tab' => 'notifications' ) );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Section routing.
		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( (string) $_GET['section'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['context_type'] ) || isset( $_GET['context_id'] ) || isset( $_GET['ad_msg_q'] ) ) {
			$section = 'messages';
		} elseif ( '' === $section ) {
			$section = 'messages';
		}

		if ( ! in_array( $section, array( 'messages', 'notifications' ), true ) ) {
			$section = 'messages';
		}

		ob_start();
		?>
		<div class="ad-portal-root ad-unified-section ad-messages-shell">
			<header class="ad-overview-topbar">
				<nav class="ad-overview-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-client-portal' ); ?>">
					<span class="ad-overview-breadcrumb__root"><?php echo esc_html__( 'Portal Pelanggan', 'archondigital-client-portal' ); ?></span>
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<polyline points="9 18 15 12 9 6"></polyline>
					</svg>
					<span class="ad-overview-breadcrumb__current"><?php echo esc_html__( 'Pesan & Notifikasi', 'archondigital-client-portal' ); ?></span>
				</nav>

				<div class="ad-overview-topbar__right">
					<a
						class="ad-overview-bell"
						href="<?php echo esc_url( $notifs_url ); ?>"
						aria-label="<?php echo esc_attr( sprintf( __( 'Notifikasi belum dibaca: %d', 'archondigital-client-portal' ), $unread_total ) ); ?>"
					>
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
							<path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
						</svg>
						<?php if ( $unread_total > 0 ) : ?>
							<span class="ad-overview-bell__dot" aria-hidden="true"></span>
						<?php endif; ?>
					</a>

					<div class="ad-overview-topbar__divider" aria-hidden="true"></div>

					<div class="ad-overview-topbar__user">
						<div class="ad-overview-topbar__avatar" aria-hidden="true"><?php echo esc_html( $initials ); ?></div>
						<span class="ad-overview-topbar__email"><?php echo esc_html( $user->user_email ); ?></span>
					</div>
				</div>
			</header>

			<div class="ad-messages-workspace">
				<header class="ad-msgs-header-row">
					<div class="ad-msgs-header__text">
						<h1 class="ad-msgs-header__title"><?php echo esc_html__( 'Pesan & Notifikasi', 'archondigital-client-portal' ); ?></h1>
						<p class="ad-msgs-header__desc">
							<?php echo esc_html__( 'Komunikasi langsung bersama tim Project Manager dan pembaruan sistem portal.', 'archondigital-client-portal' ); ?>
							<?php if ( $unread_total > 0 ) : ?>
								<span class="ad-msgs-header__unread ad-tabular">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %d: unread count */
											__( '(%d belum dibaca)', 'archondigital-client-portal' ),
											$unread_total
										)
									);
									?>
								</span>
							<?php endif; ?>
						</p>
					</div>

					<nav class="ad-msgs-switcher" aria-label="<?php echo esc_attr__( 'Sub-menu Pesan & Notifikasi', 'archondigital-client-portal' ); ?>">
						<a
							class="ad-msgs-switcher__tab ad-tabular <?php echo 'messages' === $section ? 'is-active' : ''; ?>"
							href="<?php echo esc_url( $msgs_url ); ?>"
							<?php echo 'messages' === $section ? 'aria-current="page"' : ''; ?>
						>
							<?php
							echo esc_html(
								$unread_msgs > 0
									? sprintf( '%s (%d)', __( 'Pesan', 'archondigital-client-portal' ), $unread_msgs )
									: __( 'Pesan', 'archondigital-client-portal' )
							);
							?>
						</a>
						<a
							class="ad-msgs-switcher__tab ad-tabular <?php echo 'notifications' === $section ? 'is-active' : ''; ?>"
							href="<?php echo esc_url( $notifs_url ); ?>"
							<?php echo 'notifications' === $section ? 'aria-current="page"' : ''; ?>
						>
							<?php
							echo esc_html(
								$unread_notifs > 0
									? sprintf( '%s (%d)', __( 'Notifikasi', 'archondigital-client-portal' ), $unread_notifs )
									: __( 'Notifikasi', 'archondigital-client-portal' )
							);
							?>
						</a>
					</nav>
				</header>

				<?php
				if ( 'notifications' === $section ) {
					$this->render_notifications_tab( $user_id, true );
				} else {
					$this->render_messages_tab( $user_id, true );
				}
				?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render Unified Customer Dashboard Downloads section (`downloads` endpoint).
	 * Uses WooCommerce download permissions exclusively as single source of truth.
	 *
	 * @param \WP_User        $user         Authenticated WordPress user.
	 * @param array<int,mixed>|null $wc_downloads Optional preloaded WooCommerce available downloads array.
	 */
	public function render_unified_downloads( \WP_User $user, ?array $wc_downloads = null ): string {
		$user_id = (int) $user->ID;
		if ( $user_id <= 0 || get_current_user_id() !== $user_id ) {
			return '';
		}

		$unread_total = $this->messages->count_unread_for_client( $user_id ) + $this->notifications->count_unread( $user_id );
		$initials     = $this->build_user_initials( $user->display_name );
		$notifs_url   = PortalHelpers::get_portal_url( array( 'tab' => 'notifications' ) );
		$orders_url   = PortalHelpers::get_portal_url( array( 'tab' => 'orders' ) );
		$shop_url     = PortalHelpers::get_shop_url();

		$wc_customer_synced = function_exists( 'WC' )
			&& WC()->customer instanceof \WC_Customer
			&& (int) WC()->customer->get_id() === $user_id;

		if ( is_array( $wc_downloads ) && ( ! empty( $wc_downloads ) || $wc_customer_synced || ! function_exists( 'wc_get_customer_available_downloads' ) ) ) {
			$raw_downloads = $wc_downloads;
		} elseif ( function_exists( 'wc_get_customer_available_downloads' ) ) {
			$raw_downloads = (array) apply_filters(
				'woocommerce_customer_get_downloadable_products',
				wc_get_customer_available_downloads( $user_id )
			);
		} else {
			$raw_downloads = array();
		}

		if ( ! is_array( $raw_downloads ) ) {
			$raw_downloads = array();
		}

		$order_cache               = array();
		$product_cache             = array();
		$normalized_items          = array();
		$available_downloads_count = 0;
		$product_keys              = array();

		foreach ( $raw_downloads as $dl ) {
			if ( ! is_array( $dl ) ) {
				continue;
			}

			$order_id = isset( $dl['order_id'] ) ? absint( $dl['order_id'] ) : 0;
			$order    = null;
			if ( $order_id > 0 && function_exists( 'wc_get_order' ) ) {
				if ( ! array_key_exists( $order_id, $order_cache ) ) {
					$fetched                  = wc_get_order( $order_id );
					$order_cache[ $order_id ] = ( $fetched instanceof \WC_Order && ! ( $fetched instanceof \WC_Order_Refund ) ) ? $fetched : null;
				}
				$order = $order_cache[ $order_id ];

				if ( $order instanceof \WC_Order ) {
					if ( (int) $order->get_customer_id() !== $user_id && ! current_user_can( 'manage_woocommerce' ) ) {
						continue;
					}
				}
			}

			$product_id = isset( $dl['product_id'] ) ? absint( $dl['product_id'] ) : 0;
			$product    = null;
			if ( $product_id > 0 && function_exists( 'wc_get_product' ) ) {
				if ( ! array_key_exists( $product_id, $product_cache ) ) {
					$fetched_prod                 = wc_get_product( $product_id );
					$product_cache[ $product_id ] = $fetched_prod instanceof \WC_Product ? $fetched_prod : null;
				}
				$product = $product_cache[ $product_id ];
			}

			$download_url  = isset( $dl['download_url'] ) ? (string) $dl['download_url'] : '';
			$product_name  = isset( $dl['product_name'] ) ? trim( (string) $dl['product_name'] ) : '';
			if ( '' === $product_name && $product instanceof \WC_Product ) {
				$product_name = trim( $product->get_name() );
			}

			$file_name = isset( $dl['download_name'] ) && '' !== trim( (string) $dl['download_name'] )
				? trim( (string) $dl['download_name'] )
				: ( '' !== $product_name ? $product_name : __( 'File Produk Digital', 'archondigital-client-portal' ) );

			$remaining_raw = isset( $dl['downloads_remaining'] ) ? trim( (string) $dl['downloads_remaining'] ) : '';
			$is_unlimited  = ( '' === $remaining_raw );
			$remaining_num = $is_unlimited ? null : max( 0, (int) $remaining_raw );

			$expires_raw = isset( $dl['access_expires'] ) ? trim( (string) $dl['access_expires'] ) : '';
			$expires_ts  = ( '' !== $expires_raw && '0000-00-00' !== substr( $expires_raw, 0, 10 ) ) ? strtotime( $expires_raw ) : false;
			$now_ts      = function_exists( 'current_time' ) ? (int) current_time( 'timestamp' ) : time();
			$is_expired  = ( false !== $expires_ts && (int) $expires_ts < $now_ts );
			$is_exhausted = ( ! $is_unlimited && null !== $remaining_num && $remaining_num <= 0 );
			$order_perm   = ( ! $order instanceof \WC_Order ) || $order->is_download_permitted();
			$is_permitted = ( '' !== $download_url && $order_perm && ! $is_expired && ! $is_exhausted );

			if ( $is_unlimited ) {
				$quota_label = __( 'Tidak Terbatas', 'archondigital-client-portal' );
			} elseif ( $product instanceof \WC_Product && $product->get_download_limit() > 0 && null !== $remaining_num && $remaining_num > 0 && $remaining_num <= (int) $product->get_download_limit() ) {
				$quota_label = sprintf(
					/* translators: 1: remaining downloads, 2: total download limit */
					__( '%1$d dari %2$d tersisa', 'archondigital-client-portal' ),
					$remaining_num,
					(int) $product->get_download_limit()
				);
			} else {
				$quota_label = sprintf(
					/* translators: %d: remaining downloads */
					__( '%d tersisa', 'archondigital-client-portal' ),
					(int) $remaining_num
				);
			}

			$expiry_label = false !== $expires_ts
				? wp_date( 'd M Y', (int) $expires_ts, new \DateTimeZone( 'UTC' ) )
				: __( 'Tidak Ada', 'archondigital-client-portal' );

			$order_ref = $order instanceof \WC_Order
				? '#' . $order->get_order_number()
				: ( $order_id > 0 ? '#' . $order_id : '—' );
			$order_url = $order instanceof \WC_Order ? $order->get_view_order_url() : '';

			if ( '' !== $product_name && $product_name !== $file_name ) {
				$sub_label = $product_name;
			} elseif ( ! $is_permitted ) {
				$sub_label = __( 'Akses unduhan tidak aktif', 'archondigital-client-portal' );
			} else {
				$sub_label = __( 'Produk Digital WooCommerce', 'archondigital-client-portal' );
			}

			if ( $is_permitted ) {
				++$available_downloads_count;
			}

			if ( $product_id > 0 ) {
				$product_keys[ 'p_' . $product_id ] = true;
			} elseif ( '' !== $product_name ) {
				$product_keys[ 'n_' . strtolower( $product_name ) ] = true;
			}

			$normalized_items[] = array(
				'file_name'    => $file_name,
				'sub_label'    => $sub_label,
				'order_ref'    => $order_ref,
				'order_url'    => $order_url,
				'quota_label'  => $quota_label,
				'expiry_label' => $expiry_label,
				'is_permitted' => $is_permitted,
				'download_url' => $download_url,
			);
		}

		$has_downloads        = ! empty( $normalized_items );
		$total_products_count = count( $product_keys );

		ob_start();
		?>
		<div class="ad-portal-root ad-unified-section ad-downloads-shell">
			<header class="ad-overview-topbar">
				<nav class="ad-overview-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-client-portal' ); ?>">
					<span class="ad-overview-breadcrumb__root"><?php echo esc_html__( 'Portal Pelanggan', 'archondigital-client-portal' ); ?></span>
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<polyline points="9 18 15 12 9 6"></polyline>
					</svg>
					<span class="ad-overview-breadcrumb__current"><?php echo esc_html__( 'Download', 'archondigital-client-portal' ); ?></span>
				</nav>

				<div class="ad-overview-topbar__right">
					<a
						class="ad-overview-bell"
						href="<?php echo esc_url( $notifs_url ); ?>"
						aria-label="<?php echo esc_attr( sprintf( __( 'Notifikasi belum dibaca: %d', 'archondigital-client-portal' ), $unread_total ) ); ?>"
					>
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
							<path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
						</svg>
						<?php if ( $unread_total > 0 ) : ?>
							<span class="ad-overview-bell__dot" aria-hidden="true"></span>
						<?php endif; ?>
					</a>

					<div class="ad-overview-topbar__divider" aria-hidden="true"></div>

					<div class="ad-overview-topbar__user">
						<div class="ad-overview-topbar__avatar" aria-hidden="true"><?php echo esc_html( $initials ); ?></div>
						<span class="ad-overview-topbar__email"><?php echo esc_html( $user->user_email ); ?></span>
					</div>
				</div>
			</header>

			<div class="ad-downloads-workspace">
				<!-- 1. Page Header -->
				<header class="ad-downloads-header">
					<h1 class="ad-downloads-header__title"><?php echo esc_html__( 'Download Produk Digital', 'archondigital-client-portal' ); ?></h1>
					<p class="ad-downloads-header__desc">
						<?php echo esc_html__( 'Aset digital, panduan pengguna, dan berkas lisensi yang terhubung langsung dengan izin unduhan WooCommerce Anda.', 'archondigital-client-portal' ); ?>
					</p>
				</header>

				<?php if ( $has_downloads ) : ?>
					<!-- 2. Download Summary (strictly backed by WooCommerce customer downloads) -->
					<section class="ad-downloads-summary-grid" aria-label="<?php echo esc_attr__( 'Ringkasan Unduhan', 'archondigital-client-portal' ); ?>">
						<article class="ad-orders-summary-card">
							<div class="ad-orders-summary-card__meta">
								<p class="ad-orders-summary-card__label"><?php echo esc_html__( 'Unduhan Tersedia', 'archondigital-client-portal' ); ?></p>
								<p class="ad-orders-summary-card__value ad-tabular">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %d: available downloadable file count */
											__( '%d File', 'archondigital-client-portal' ),
											$available_downloads_count
										)
									);
									?>
								</p>
							</div>
							<span class="ad-orders-summary-card__icon ad-orders-summary-card__icon--success" aria-hidden="true">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
									<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
									<polyline points="7 10 12 15 17 10"></polyline>
									<line x1="12" y1="15" x2="12" y2="3"></line>
								</svg>
							</span>
						</article>

						<article class="ad-orders-summary-card">
							<div class="ad-orders-summary-card__meta">
								<p class="ad-orders-summary-card__label"><?php echo esc_html__( 'Total Produk Digital', 'archondigital-client-portal' ); ?></p>
								<p class="ad-orders-summary-card__value ad-tabular">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %d: unique downloadable products count */
											__( '%d Produk', 'archondigital-client-portal' ),
											$total_products_count
										)
									);
									?>
								</p>
							</div>
							<span class="ad-orders-summary-card__icon ad-orders-summary-card__icon--navy" aria-hidden="true">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
									<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
									<polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
									<line x1="12" y1="22.08" x2="12" y2="12"></line>
								</svg>
							</span>
						</article>
					</section>
				<?php endif; ?>

				<?php do_action( 'woocommerce_before_account_downloads', $has_downloads ); ?>

				<?php if ( ! $has_downloads ) : ?>
					<!-- 4. Empty State -->
					<section class="ad-downloads-card ad-downloads-empty-card" aria-label="<?php echo esc_attr__( 'Daftar Unduhan Kosong', 'archondigital-client-portal' ); ?>">
						<div class="ad-downloads-empty">
							<span class="ad-downloads-empty__icon" aria-hidden="true">
								<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
									<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
									<polyline points="7 10 12 15 17 10"></polyline>
									<line x1="12" y1="15" x2="12" y2="3"></line>
								</svg>
							</span>
							<h2 class="ad-downloads-empty__title"><?php echo esc_html__( 'Belum ada file unduhan tersedia', 'archondigital-client-portal' ); ?></h2>
							<p class="ad-downloads-empty__desc">
								<?php echo esc_html__( 'File produk digital dan panduan akan otomatis muncul di sini setelah pesanan WooCommerce Anda berstatus selesai dan izin unduhan aktif.', 'archondigital-client-portal' ); ?>
							</p>
							<div class="ad-downloads-empty__actions">
								<a class="ad-overview-btn-primary" href="<?php echo esc_url( $shop_url ); ?>">
									<?php echo esc_html__( 'Jelajahi Produk Digital', 'archondigital-client-portal' ); ?>
								</a>
								<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $orders_url ); ?>">
									<?php echo esc_html__( 'Lihat Pesanan', 'archondigital-client-portal' ); ?>
								</a>
							</div>
						</div>
					</section>
				<?php else : ?>
					<!-- 3. Download List -->
					<section class="ad-downloads-card" aria-label="<?php echo esc_attr__( 'Daftar File Unduhan Pelanggan', 'archondigital-client-portal' ); ?>">
						<!-- Desktop & Tablet Table -->
						<div class="ad-downloads-table-wrap">
							<table class="ad-downloads-table">
								<thead>
									<tr>
										<th scope="col"><?php echo esc_html__( 'Produk / Nama File', 'archondigital-client-portal' ); ?></th>
										<th scope="col"><?php echo esc_html__( 'Referensi Pesanan', 'archondigital-client-portal' ); ?></th>
										<th scope="col"><?php echo esc_html__( 'Sisa Kuota Unduhan', 'archondigital-client-portal' ); ?></th>
										<th scope="col"><?php echo esc_html__( 'Kedaluwarsa', 'archondigital-client-portal' ); ?></th>
										<th scope="col"><?php echo esc_html__( 'Status Akses', 'archondigital-client-portal' ); ?></th>
										<th scope="col" class="ad-text-right"><?php echo esc_html__( 'Aksi', 'archondigital-client-portal' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $normalized_items as $item ) : ?>
										<tr class="<?php echo $item['is_permitted'] ? '' : 'is-disabled'; ?>">
											<td>
												<p class="ad-downloads-table__filename <?php echo $item['is_permitted'] ? '' : 'is-muted'; ?>">
													<?php echo esc_html( $item['file_name'] ); ?>
												</p>
												<p class="ad-downloads-table__sub"><?php echo esc_html( $item['sub_label'] ); ?></p>
											</td>
											<td class="ad-downloads-table__order ad-tabular">
												<?php if ( '' !== $item['order_url'] ) : ?>
													<a href="<?php echo esc_url( $item['order_url'] ); ?>" class="ad-downloads-order-link <?php echo $item['is_permitted'] ? '' : 'is-muted'; ?>">
														<?php echo esc_html( $item['order_ref'] ); ?>
													</a>
												<?php else : ?>
													<span><?php echo esc_html( $item['order_ref'] ); ?></span>
												<?php endif; ?>
											</td>
											<td class="ad-downloads-table__cell ad-tabular <?php echo $item['is_permitted'] ? '' : 'is-muted'; ?>">
												<?php echo esc_html( $item['quota_label'] ); ?>
											</td>
											<td class="ad-downloads-table__cell ad-downloads-table__cell--muted ad-tabular">
												<?php echo esc_html( $item['expiry_label'] ); ?>
											</td>
											<td>
												<?php if ( $item['is_permitted'] ) : ?>
													<span class="ad-downloads-badge ad-downloads-badge--available">
														<?php echo esc_html__( 'Tersedia', 'archondigital-client-portal' ); ?>
													</span>
												<?php else : ?>
													<span class="ad-downloads-badge ad-downloads-badge--unavailable">
														<?php echo esc_html__( 'Tidak Tersedia', 'archondigital-client-portal' ); ?>
													</span>
												<?php endif; ?>
											</td>
											<td class="ad-text-right">
												<?php if ( $item['is_permitted'] ) : ?>
													<a class="ad-downloads-btn" href="<?php echo esc_url( $item['download_url'] ); ?>">
														<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
															<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
															<polyline points="7 10 12 15 17 10"></polyline>
															<line x1="12" y1="15" x2="12" y2="3"></line>
														</svg>
														<span><?php echo esc_html__( 'Unduh File', 'archondigital-client-portal' ); ?></span>
													</a>
												<?php else : ?>
													<span class="ad-downloads-disabled-text">
														<?php echo esc_html__( 'Izin Unduhan Tidak Aktif', 'archondigital-client-portal' ); ?>
													</span>
												<?php endif; ?>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>

						<!-- Mobile Stacked Cards (< 768px) -->
						<div class="ad-downloads-mobile-list">
							<?php foreach ( $normalized_items as $item ) : ?>
								<article class="ad-downloads-mobile-card <?php echo $item['is_permitted'] ? '' : 'is-disabled'; ?>">
									<div class="ad-downloads-mobile-card__top">
										<div class="ad-downloads-mobile-card__heading">
											<p class="ad-downloads-table__filename <?php echo $item['is_permitted'] ? '' : 'is-muted'; ?>">
												<?php echo esc_html( $item['file_name'] ); ?>
											</p>
											<p class="ad-downloads-table__sub"><?php echo esc_html( $item['sub_label'] ); ?></p>
										</div>
										<?php if ( $item['is_permitted'] ) : ?>
											<span class="ad-downloads-badge ad-downloads-badge--available">
												<?php echo esc_html__( 'Tersedia', 'archondigital-client-portal' ); ?>
											</span>
										<?php else : ?>
											<span class="ad-downloads-badge ad-downloads-badge--unavailable">
												<?php echo esc_html__( 'Tidak Tersedia', 'archondigital-client-portal' ); ?>
											</span>
										<?php endif; ?>
									</div>

									<dl class="ad-downloads-mobile-meta">
										<div class="ad-downloads-mobile-meta__row">
											<dt><?php echo esc_html__( 'Referensi Pesanan', 'archondigital-client-portal' ); ?></dt>
											<dd class="ad-tabular">
												<?php if ( '' !== $item['order_url'] ) : ?>
													<a href="<?php echo esc_url( $item['order_url'] ); ?>" class="ad-downloads-order-link">
														<?php echo esc_html( $item['order_ref'] ); ?>
													</a>
												<?php else : ?>
													<span><?php echo esc_html( $item['order_ref'] ); ?></span>
												<?php endif; ?>
											</dd>
										</div>
										<div class="ad-downloads-mobile-meta__row">
											<dt><?php echo esc_html__( 'Sisa Kuota', 'archondigital-client-portal' ); ?></dt>
											<dd class="ad-tabular"><?php echo esc_html( $item['quota_label'] ); ?></dd>
										</div>
										<div class="ad-downloads-mobile-meta__row">
											<dt><?php echo esc_html__( 'Kedaluwarsa', 'archondigital-client-portal' ); ?></dt>
											<dd class="ad-tabular"><?php echo esc_html( $item['expiry_label'] ); ?></dd>
										</div>
									</dl>

									<div class="ad-downloads-mobile-card__foot">
										<?php if ( $item['is_permitted'] ) : ?>
											<a class="ad-downloads-btn ad-downloads-btn--block" href="<?php echo esc_url( $item['download_url'] ); ?>">
												<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
													<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
													<polyline points="7 10 12 15 17 10"></polyline>
													<line x1="12" y1="15" x2="12" y2="3"></line>
												</svg>
												<span><?php echo esc_html__( 'Unduh File', 'archondigital-client-portal' ); ?></span>
											</a>
										<?php else : ?>
											<span class="ad-downloads-disabled-text">
												<?php echo esc_html__( 'Izin Unduhan Tidak Aktif', 'archondigital-client-portal' ); ?>
											</span>
										<?php endif; ?>
									</div>
								</article>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>

				<?php do_action( 'woocommerce_after_account_downloads', $has_downloads ); ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render payment & Midtrans transaction details inside WooCommerce view-order screen (HPOS safe).
	 */
	public function render_order_payment_details( \WC_Order $order ): string {
		$user_id = get_current_user_id();
		if ( $user_id <= 0 || ( (int) $order->get_customer_id() !== $user_id && ! current_user_can( 'manage_woocommerce' ) ) ) {
			return '';
		}

		$payment_method = (string) $order->get_payment_method();
		$method_title   = (string) $order->get_payment_method_title();
		$status_slug    = (string) $order->get_status();
		$status_label   = function_exists( 'wc_get_order_status_name' ) ? wc_get_order_status_name( $status_slug ) : $status_slug;
		$date_paid      = $order->get_date_paid();

		$midtrans_order_id   = '';
		$midtrans_type       = '';
		$midtrans_tx_status  = '';
		$midtrans_fraud      = '';
		$midtrans_tx_id      = '';
		$midtrans_settled_at = '';

		if ( 'archondigital_midtrans' === $payment_method ) {
			$midtrans_order_id   = sanitize_text_field( (string) $order->get_meta( '_archondigital_midtrans_order_id', true ) );
			$midtrans_type       = sanitize_text_field( (string) $order->get_meta( '_archondigital_midtrans_payment_type', true ) );
			$midtrans_tx_status  = sanitize_text_field( (string) $order->get_meta( '_archondigital_midtrans_transaction_status', true ) );
			$midtrans_fraud      = sanitize_text_field( (string) $order->get_meta( '_archondigital_midtrans_fraud_status', true ) );
			$midtrans_tx_id      = sanitize_text_field( (string) $order->get_meta( '_archondigital_midtrans_transaction_id', true ) );
			$midtrans_settled_at = sanitize_text_field( (string) $order->get_meta( '_archondigital_midtrans_settled_at', true ) );
		}

		ob_start();
		?>
		<section class="ad-portal-root ad-wc-payment-meta-card" aria-label="<?php echo esc_attr__( 'Detail Pembayaran & Transaksi', 'archondigital-client-portal' ); ?>">
			<div class="ad-portal-card ad-portal-card--padded" style="margin-top:24px;">
				<div class="ad-portal-card-head">
					<h2 class="ad-portal-h3" style="margin:0;"><?php echo esc_html__( 'Detail Pembayaran & Status Transaksi', 'archondigital-client-portal' ); ?></h2>
					<span class="ad-portal-badge <?php echo esc_attr( self::get_wc_order_badge_class( $status_slug ) ); ?>">
						<?php echo esc_html( $status_label ); ?>
					</span>
				</div>

				<dl class="ad-portal-dl">
					<div>
						<dt><?php echo esc_html__( 'Metode Pembayaran', 'archondigital-client-portal' ); ?></dt>
						<dd><?php echo esc_html( '' !== $method_title ? $method_title : '—' ); ?></dd>
					</div>
					<div>
						<dt><?php echo esc_html__( 'Status Pembayaran', 'archondigital-client-portal' ); ?></dt>
						<dd>
							<?php
							echo esc_html(
								$order->is_paid()
									? __( 'Terbayar / Terverifikasi', 'archondigital-client-portal' )
									: __( 'Menunggu Pembayaran / Konfirmasi', 'archondigital-client-portal' )
							);
							?>
						</dd>
					</div>
					<?php if ( $date_paid instanceof \WC_DateTime ) : ?>
						<div>
							<dt><?php echo esc_html__( 'Waktu Pembayaran Tercatat', 'archondigital-client-portal' ); ?></dt>
							<dd><?php echo esc_html( $date_paid->date_i18n( 'd M Y, H:i' ) ); ?></dd>
						</div>
					<?php endif; ?>

					<?php if ( 'archondigital_midtrans' === $payment_method ) : ?>
						<?php if ( '' !== $midtrans_order_id ) : ?>
							<div>
								<dt><?php echo esc_html__( 'Referensi Midtrans Order ID', 'archondigital-client-portal' ); ?></dt>
								<dd class="ad-mono-meta"><?php echo esc_html( $midtrans_order_id ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( '' !== $midtrans_type ) : ?>
							<div>
								<dt><?php echo esc_html__( 'Kanal Pembayaran Midtrans', 'archondigital-client-portal' ); ?></dt>
								<dd><?php echo esc_html( ucwords( str_replace( '_', ' ', $midtrans_type ) ) ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( '' !== $midtrans_tx_status ) : ?>
							<div>
								<dt><?php echo esc_html__( 'Status Transaksi Gateway', 'archondigital-client-portal' ); ?></dt>
								<dd><?php echo esc_html( $midtrans_tx_status . ( '' !== $midtrans_fraud ? ' (' . $midtrans_fraud . ')' : '' ) ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( '' !== $midtrans_tx_id ) : ?>
							<div>
								<dt><?php echo esc_html__( 'ID Transaksi Midtrans', 'archondigital-client-portal' ); ?></dt>
								<dd class="ad-mono-meta"><?php echo esc_html( $midtrans_tx_id ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( '' !== $midtrans_settled_at ) : ?>
							<div>
								<dt><?php echo esc_html__( 'Waktu Settlement', 'archondigital-client-portal' ); ?></dt>
								<dd><?php echo esc_html( $midtrans_settled_at ); ?></dd>
							</div>
						<?php endif; ?>
					<?php endif; ?>
				</dl>

				<?php if ( $order->needs_payment() ) : ?>
					<div class="ad-portal-actions" style="margin-top:16px;">
						<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>">
							<?php echo esc_html__( 'Lanjutkan Pembayaran Pesanan', 'archondigital-client-portal' ); ?>
						</a>
					</div>
				<?php endif; ?>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render unified sub-navigation tabs inside Profil & Pengaturan Akun (`edit-account` & `edit-address`).
	 *
	 * @param string $active 'profile' | 'addresses'.
	 */
	public function render_account_subnav( string $active ): string {
		$profile_url = PortalHelpers::get_portal_url( array( 'tab' => 'profile' ) );
		$address_url = PortalHelpers::get_portal_url( array( 'tab' => 'addresses' ) );

		ob_start();
		?>
		<div class="ad-portal-root ad-unified-subnav-wrap">
			<nav class="ad-portal-tabs" aria-label="<?php echo esc_attr__( 'Sub-menu Pengaturan Akun', 'archondigital-client-portal' ); ?>">
				<a class="ad-portal-tab <?php echo 'profile' === $active ? 'is-active' : ''; ?>" href="<?php echo esc_url( $profile_url ); ?>" <?php echo 'profile' === $active ? 'aria-current="page"' : ''; ?>>
					<?php echo esc_html__( 'Profil, Kontak & Kata Sandi', 'archondigital-client-portal' ); ?>
				</a>
				<a class="ad-portal-tab <?php echo 'addresses' === $active ? 'is-active' : ''; ?>" href="<?php echo esc_url( $address_url ); ?>" <?php echo 'addresses' === $active ? 'aria-current="page"' : ''; ?>>
					<?php echo esc_html__( 'Alamat Penagihan & Pengiriman', 'archondigital-client-portal' ); ?>
				</a>
			</nav>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render Client Portal profile metadata fields seamlessly inside WooCommerce Edit Account form.
	 */
	public function render_profile_extra_fields( \WP_User $user ): string {
		$user_id       = (int) $user->ID;
		$business_name = (string) get_user_meta( $user_id, AuthModule::META_BUSINESS_NAME, true );
		$phone         = (string) get_user_meta( $user_id, AuthModule::META_PHONE, true );
		$contact_note  = (string) get_user_meta( $user_id, AuthModule::META_CONTACT_NOTE, true );
		$verified      = '0' !== get_user_meta( $user_id, AuthModule::META_EMAIL_VERIFIED, true );

		ob_start();
		?>
		<fieldset class="ad-wc-extra-profile-fieldset">
			<legend><?php echo esc_html__( 'Informasi Bisnis & Kontak Layanan', 'archondigital-client-portal' ); ?></legend>
			<p class="woocommerce-form-row woocommerce-form-row--first form-row form-row-first">
				<label for="ad_business_name"><?php echo esc_html__( 'Nama Bisnis / Organisasi', 'archondigital-client-portal' ); ?></label>
				<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="ad_business_name" id="ad_business_name" maxlength="190" value="<?php echo esc_attr( $business_name ); ?>" />
			</p>
			<p class="woocommerce-form-row woocommerce-form-row--last form-row form-row-last">
				<label for="ad_phone"><?php echo esc_html__( 'Nomor WhatsApp / Telepon', 'archondigital-client-portal' ); ?></label>
				<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="ad_phone" id="ad_phone" maxlength="25" placeholder="+62..." value="<?php echo esc_attr( $phone ); ?>" />
			</p>
			<div class="clear"></div>
			<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
				<label for="ad_contact_note"><?php echo esc_html__( 'Catatan Kontak Tambahan', 'archondigital-client-portal' ); ?></label>
				<textarea class="woocommerce-Input input-text" name="ad_contact_note" id="ad_contact_note" rows="3" maxlength="500"><?php echo esc_textarea( $contact_note ); ?></textarea>
			</p>
			<p class="ad-portal-muted" style="margin:4px 0 0;">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: verification status, 2: registration date */
						__( 'Status Email: %1$s · Terdaftar sejak: %2$s', 'archondigital-client-portal' ),
						$verified ? __( 'Terverifikasi', 'archondigital-client-portal' ) : __( 'Menunggu Verifikasi', 'archondigital-client-portal' ),
						PortalHelpers::format_date( $user->user_registered )
					)
				);
				?>
			</p>
		</fieldset>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render Page 9: Unified Profil & Pengaturan Akun (`edit-account` endpoint) aligned with Stitch reference.
	 * Preserves WooCommerce `save_account_details` form contract, validation hooks, nonces, and password rules.
	 */
	public function render_unified_edit_account( \WP_User $user ): string {
		$user_id = (int) $user->ID;
		if ( $user_id <= 0 || get_current_user_id() !== $user_id ) {
			return '';
		}

		$business_name = (string) get_user_meta( $user_id, AuthModule::META_BUSINESS_NAME, true );
		$phone         = (string) get_user_meta( $user_id, AuthModule::META_PHONE, true );
		$contact_note  = (string) get_user_meta( $user_id, AuthModule::META_CONTACT_NOTE, true );
		$registered    = PortalHelpers::format_date( $user->user_registered, false );

		$billing_address_html  = function_exists( 'wc_get_account_formatted_address' ) ? (string) wc_get_account_formatted_address( 'billing' ) : '';
		$shipping_enabled      = function_exists( 'wc_ship_to_billing_address_only' ) && function_exists( 'wc_shipping_enabled' )
			&& ! wc_ship_to_billing_address_only()
			&& wc_shipping_enabled();
		$shipping_address_html = ( $shipping_enabled && function_exists( 'wc_get_account_formatted_address' ) )
			? (string) wc_get_account_formatted_address( 'shipping' )
			: '';

		$account_base      = PortalHelpers::get_my_account_base_url();
		$edit_billing_url  = function_exists( 'wc_get_endpoint_url' )
			? (string) wc_get_endpoint_url( 'edit-address', 'billing', $account_base )
			: PortalHelpers::get_portal_url( array( 'tab' => 'addresses' ) );
		$edit_shipping_url = function_exists( 'wc_get_endpoint_url' )
			? (string) wc_get_endpoint_url( 'edit-address', 'shipping', $account_base )
			: PortalHelpers::get_portal_url( array( 'tab' => 'addresses' ) );

		$billing_phone = '';
		$billing_email = '';
		if ( class_exists( 'WC_Customer' ) ) {
			try {
				$customer      = new \WC_Customer( $user_id );
				$billing_phone = trim( (string) $customer->get_billing_phone() );
				$billing_email = trim( (string) $customer->get_billing_email() );
			} catch ( \Throwable $e ) {
				$billing_phone = '';
				$billing_email = '';
			}
		}

		ob_start();
		?>
		<div class="ad-portal-root ad-unified-section ad-account-shell">
			<?php $this->render_account_topbar( $user, 'profile' ); ?>

			<div class="ad-account-workspace">
				<?php $this->render_account_page_header( 'profile' ); ?>

				<!-- Read-Only Account Summary (Strictly safe account identifiers, zero internal IDs or roles) -->
				<section class="ad-account-card ad-account-card--padded" aria-labelledby="ad-account-info-heading">
					<div class="ad-account-card__head">
						<div>
							<h2 id="ad-account-info-heading" class="ad-account-card__title"><?php echo esc_html__( 'Informasi Akun', 'archondigital-client-portal' ); ?></h2>
							<p class="ad-account-card__sub"><?php echo esc_html__( 'Ringkasan identitas akun terdaftar pada Client Portal ArchonDigital.', 'archondigital-client-portal' ); ?></p>
						</div>
					</div>
					<dl class="ad-account-readonly-grid">
						<div class="ad-account-readonly-item">
							<dt><?php echo esc_html__( 'Username', 'archondigital-client-portal' ); ?></dt>
							<dd><?php echo esc_html( $user->user_login ); ?></dd>
						</div>
						<div class="ad-account-readonly-item">
							<dt><?php echo esc_html__( 'Email Akun', 'archondigital-client-portal' ); ?></dt>
							<dd><?php echo esc_html( $user->user_email ); ?></dd>
						</div>
						<div class="ad-account-readonly-item">
							<dt><?php echo esc_html__( 'Tanggal Registrasi Akun', 'archondigital-client-portal' ); ?></dt>
							<dd class="ad-tabular"><?php echo esc_html( $registered ); ?></dd>
						</div>
					</dl>
				</section>

				<?php do_action( 'woocommerce_before_edit_account_form' ); ?>

				<form class="woocommerce-EditAccountForm edit-account ad-account-form" action="" method="post" <?php do_action( 'woocommerce_edit_account_form_tag' ); ?>>
					<?php do_action( 'woocommerce_edit_account_form_start' ); ?>

					<!-- Card 1: Personal & Business Information -->
					<section class="ad-account-card ad-account-card--padded" aria-labelledby="ad-account-personal-heading">
						<div class="ad-account-card__head">
							<div>
								<h2 id="ad-account-personal-heading" class="ad-account-card__title"><?php echo esc_html__( 'Informasi Pribadi & Bisnis', 'archondigital-client-portal' ); ?></h2>
								<p class="ad-account-card__sub"><?php echo esc_html__( 'Data ini digunakan untuk profil akun, komunikasi proyek, dan catatan layanan Anda.', 'archondigital-client-portal' ); ?></p>
							</div>
						</div>

						<div class="ad-account-field-grid">
							<div class="ad-account-field">
								<label for="account_first_name" class="ad-account-label">
									<?php echo esc_html__( 'Nama Depan', 'archondigital-client-portal' ); ?>
									<span class="ad-account-required" aria-hidden="true">*</span>
								</label>
								<input
									type="text"
									class="woocommerce-Input woocommerce-Input--text input-text ad-account-input"
									name="account_first_name"
									id="account_first_name"
									autocomplete="given-name"
									required
									value="<?php echo esc_attr( $user->first_name ); ?>"
								/>
							</div>

							<div class="ad-account-field">
								<label for="account_last_name" class="ad-account-label">
									<?php echo esc_html__( 'Nama Belakang', 'archondigital-client-portal' ); ?>
									<span class="ad-account-required" aria-hidden="true">*</span>
								</label>
								<input
									type="text"
									class="woocommerce-Input woocommerce-Input--text input-text ad-account-input"
									name="account_last_name"
									id="account_last_name"
									autocomplete="family-name"
									required
									value="<?php echo esc_attr( $user->last_name ); ?>"
								/>
							</div>

							<div class="ad-account-field">
								<label for="account_display_name" class="ad-account-label">
									<?php echo esc_html__( 'Nama Tampilan', 'archondigital-client-portal' ); ?>
									<span class="ad-account-required" aria-hidden="true">*</span>
								</label>
								<input
									type="text"
									class="woocommerce-Input woocommerce-Input--text input-text ad-account-input"
									name="account_display_name"
									id="account_display_name"
									required
									value="<?php echo esc_attr( $user->display_name ); ?>"
								/>
								<span class="ad-account-hint"><?php echo esc_html__( 'Nama yang tampil pada dashboard dan korespondensi proyek.', 'archondigital-client-portal' ); ?></span>
							</div>

							<div class="ad-account-field">
								<label for="account_email" class="ad-account-label">
									<?php echo esc_html__( 'Email Akun', 'archondigital-client-portal' ); ?>
									<span class="ad-account-required" aria-hidden="true">*</span>
								</label>
								<input
									type="email"
									class="woocommerce-Input woocommerce-Input--email input-text ad-account-input"
									name="account_email"
									id="account_email"
									autocomplete="email"
									required
									value="<?php echo esc_attr( $user->user_email ); ?>"
								/>
							</div>

							<div class="ad-account-field">
								<label for="ad_phone" class="ad-account-label"><?php echo esc_html__( 'Nomor WhatsApp', 'archondigital-client-portal' ); ?></label>
								<input
									type="tel"
									class="woocommerce-Input woocommerce-Input--text input-text ad-account-input ad-tabular"
									name="ad_phone"
									id="ad_phone"
									maxlength="25"
									autocomplete="tel"
									placeholder="<?php echo esc_attr__( '+62 812-...', 'archondigital-client-portal' ); ?>"
									value="<?php echo esc_attr( $phone ); ?>"
								/>
							</div>

							<div class="ad-account-field">
								<label for="ad_business_name" class="ad-account-label"><?php echo esc_html__( 'Nama Perusahaan / Bisnis', 'archondigital-client-portal' ); ?></label>
								<input
									type="text"
									class="woocommerce-Input woocommerce-Input--text input-text ad-account-input"
									name="ad_business_name"
									id="ad_business_name"
									maxlength="190"
									autocomplete="organization"
									placeholder="<?php echo esc_attr__( 'Nama perusahaan atau brand Anda', 'archondigital-client-portal' ); ?>"
									value="<?php echo esc_attr( $business_name ); ?>"
								/>
							</div>
						</div>
					</section>

					<!-- Card 2: Password Change (WooCommerce Native Fields & Validation) -->
					<section class="ad-account-card ad-account-card--padded" aria-labelledby="ad-account-password-heading">
						<div class="ad-account-card__head">
							<div>
								<h2 id="ad-account-password-heading" class="ad-account-card__title"><?php echo esc_html__( 'Ubah Kata Sandi', 'archondigital-client-portal' ); ?></h2>
								<p class="ad-account-card__sub"><?php echo esc_html__( 'Kosongkan ketiga kolom di bawah ini jika Anda tidak ingin mengubah kata sandi saat ini.', 'archondigital-client-portal' ); ?></p>
							</div>
						</div>

						<div class="ad-account-field-grid ad-account-field-grid--3">
							<div class="ad-account-field">
								<label for="password_current" class="ad-account-label"><?php echo esc_html__( 'Kata Sandi Saat Ini', 'archondigital-client-portal' ); ?></label>
								<input
									type="password"
									class="woocommerce-Input woocommerce-Input--password input-text ad-account-input"
									name="password_current"
									id="password_current"
									autocomplete="current-password"
									placeholder="••••••••"
								/>
							</div>

							<div class="ad-account-field">
								<label for="password_1" class="ad-account-label"><?php echo esc_html__( 'Kata Sandi Baru', 'archondigital-client-portal' ); ?></label>
								<input
									type="password"
									class="woocommerce-Input woocommerce-Input--password input-text ad-account-input"
									name="password_1"
									id="password_1"
									autocomplete="new-password"
									placeholder="<?php echo esc_attr__( 'Masukkan kata sandi baru', 'archondigital-client-portal' ); ?>"
								/>
							</div>

							<div class="ad-account-field">
								<label for="password_2" class="ad-account-label"><?php echo esc_html__( 'Konfirmasi Kata Sandi', 'archondigital-client-portal' ); ?></label>
								<input
									type="password"
									class="woocommerce-Input woocommerce-Input--password input-text ad-account-input"
									name="password_2"
									id="password_2"
									autocomplete="new-password"
									placeholder="<?php echo esc_attr__( 'Ulangi kata sandi baru', 'archondigital-client-portal' ); ?>"
								/>
							</div>
						</div>
					</section>

					<!-- Card 3: Additional Customer Notes -->
					<section class="ad-account-card ad-account-card--padded" aria-labelledby="ad-account-notes-heading">
						<div class="ad-account-card__head">
							<div>
								<h2 id="ad-account-notes-heading" class="ad-account-card__title"><?php echo esc_html__( 'Catatan Tambahan Pelanggan', 'archondigital-client-portal' ); ?></h2>
								<p class="ad-account-card__sub"><?php echo esc_html__( 'Preferensi komunikasi, email finance untuk faktur, atau instruksi khusus proyek.', 'archondigital-client-portal' ); ?></p>
							</div>
						</div>

						<div class="ad-account-field">
							<label for="ad_contact_note" class="screen-reader-text"><?php echo esc_html__( 'Catatan Tambahan Pelanggan', 'archondigital-client-portal' ); ?></label>
							<textarea
								id="ad_contact_note"
								name="ad_contact_note"
								rows="3"
								maxlength="500"
								class="woocommerce-Input input-text ad-account-textarea"
								placeholder="<?php echo esc_attr__( 'Preferensi komunikasi atau catatan faktur...', 'archondigital-client-portal' ); ?>"
							><?php echo esc_textarea( $contact_note ); ?></textarea>
						</div>
					</section>

					<?php do_action( 'woocommerce_edit_account_form' ); ?>

					<div class="ad-account-form-actions">
						<?php wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?>
						<input type="hidden" name="action" value="save_account_details" />
						<button
							type="submit"
							class="ad-overview-btn-primary ad-account-submit-btn"
							name="save_account_details"
							value="<?php echo esc_attr__( 'Simpan Perubahan', 'archondigital-client-portal' ); ?>"
						>
							<?php echo esc_html__( 'Simpan Perubahan', 'archondigital-client-portal' ); ?>
						</button>
					</div>

					<?php do_action( 'woocommerce_edit_account_form_end' ); ?>
				</form>

				<?php do_action( 'woocommerce_after_edit_account_form' ); ?>

				<!-- Card 4: WooCommerce Billing & Shipping Addresses Summary & Direct Edit Links -->
				<section class="ad-account-card ad-account-card--padded" aria-labelledby="ad-account-address-preview-heading">
					<div class="ad-account-card__head ad-account-card__head--split">
						<div>
							<h2 id="ad-account-address-preview-heading" class="ad-account-card__title"><?php echo esc_html__( 'Alamat Penagihan & Pengiriman', 'archondigital-client-portal' ); ?></h2>
							<p class="ad-account-card__sub"><?php echo esc_html__( 'Alamat resmi WooCommerce Anda untuk penagihan, faktur pajak, dan pengiriman layanan.', 'archondigital-client-portal' ); ?></p>
						</div>
						<a class="ad-overview-btn-secondary" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'addresses' ) ) ); ?>">
							<?php echo esc_html__( 'Kelola Alamat', 'archondigital-client-portal' ); ?>
						</a>
					</div>

					<div class="ad-account-address-grid">
						<article class="ad-account-address-box">
							<div class="ad-account-address-box__head">
								<h3 class="ad-account-address-box__title"><?php echo esc_html__( 'Alamat Penagihan', 'archondigital-client-portal' ); ?></h3>
								<a class="ad-account-address-edit-link" href="<?php echo esc_url( $edit_billing_url ); ?>">
									<?php echo esc_html( '' !== trim( $billing_address_html ) ? __( 'Edit Alamat Penagihan', 'archondigital-client-portal' ) : __( 'Tambah Alamat Penagihan', 'archondigital-client-portal' ) ); ?>
								</a>
							</div>
							<div class="ad-account-address-box__body">
								<?php if ( '' !== trim( $billing_address_html ) ) : ?>
									<address class="ad-account-address-lines"><?php echo wp_kses_post( $billing_address_html ); ?></address>
									<?php if ( '' !== $billing_email || '' !== $billing_phone ) : ?>
										<div class="ad-account-address-meta">
											<?php if ( '' !== $billing_email ) : ?>
												<span><?php echo esc_html( $billing_email ); ?></span>
											<?php endif; ?>
											<?php if ( '' !== $billing_phone ) : ?>
												<span class="ad-tabular"><?php echo esc_html( $billing_phone ); ?></span>
											<?php endif; ?>
										</div>
									<?php endif; ?>
								<?php else : ?>
									<p class="ad-account-address-empty"><?php echo esc_html__( 'Anda belum mengatur alamat penagihan WooCommerce.', 'archondigital-client-portal' ); ?></p>
								<?php endif; ?>
							</div>
						</article>

						<article class="ad-account-address-box">
							<div class="ad-account-address-box__head">
								<h3 class="ad-account-address-box__title"><?php echo esc_html__( 'Alamat Pengiriman', 'archondigital-client-portal' ); ?></h3>
								<?php if ( $shipping_enabled ) : ?>
									<a class="ad-account-address-edit-link" href="<?php echo esc_url( $edit_shipping_url ); ?>">
										<?php echo esc_html( '' !== trim( $shipping_address_html ) ? __( 'Edit Alamat Pengiriman', 'archondigital-client-portal' ) : __( 'Tambah Alamat Pengiriman', 'archondigital-client-portal' ) ); ?>
									</a>
								<?php endif; ?>
							</div>
							<div class="ad-account-address-box__body">
								<?php if ( ! $shipping_enabled ) : ?>
									<p class="ad-account-address-empty"><?php echo esc_html__( 'Sama dengan alamat penagihan.', 'archondigital-client-portal' ); ?></p>
								<?php elseif ( '' !== trim( $shipping_address_html ) ) : ?>
									<address class="ad-account-address-lines"><?php echo wp_kses_post( $shipping_address_html ); ?></address>
								<?php else : ?>
									<p class="ad-account-address-empty"><?php echo esc_html__( 'Belum diatur secara terpisah (mengikuti alamat penagihan saat checkout).', 'archondigital-client-portal' ); ?></p>
								<?php endif; ?>
							</div>
						</article>
					</div>
				</section>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render Page 9 sub-view: WooCommerce Billing & Shipping Addresses overview (`edit-address` endpoint).
	 *
	 * @param array<string, string>|null $wc_addresses Addresses array passed by WooCommerce `myaccount/my-address.php`.
	 */
	public function render_unified_addresses( \WP_User $user, ?array $wc_addresses = null ): string {
		$user_id = (int) $user->ID;
		if ( $user_id <= 0 || get_current_user_id() !== $user_id ) {
			return '';
		}

		$shipping_enabled = function_exists( 'wc_ship_to_billing_address_only' ) && function_exists( 'wc_shipping_enabled' )
			&& ! wc_ship_to_billing_address_only()
			&& wc_shipping_enabled();

		if ( is_array( $wc_addresses ) && ! empty( $wc_addresses ) ) {
			$addresses = $wc_addresses;
		} elseif ( $shipping_enabled ) {
			$addresses = apply_filters(
				'woocommerce_my_account_get_addresses',
				array(
					'billing'  => __( 'Alamat Penagihan', 'archondigital-client-portal' ),
					'shipping' => __( 'Alamat Pengiriman', 'archondigital-client-portal' ),
				),
				$user_id
			);
		} else {
			$addresses = apply_filters(
				'woocommerce_my_account_get_addresses',
				array(
					'billing' => __( 'Alamat Penagihan', 'archondigital-client-portal' ),
				),
				$user_id
			);
		}

		$billing_phone = '';
		$billing_email = '';
		if ( class_exists( 'WC_Customer' ) ) {
			try {
				$customer      = new \WC_Customer( $user_id );
				$billing_phone = trim( (string) $customer->get_billing_phone() );
				$billing_email = trim( (string) $customer->get_billing_email() );
			} catch ( \Throwable $e ) {
				$billing_phone = '';
				$billing_email = '';
			}
		}

		ob_start();
		?>
		<div class="ad-portal-root ad-unified-section ad-account-shell">
			<?php $this->render_account_topbar( $user, 'addresses' ); ?>

			<div class="ad-account-workspace">
				<?php $this->render_account_page_header( 'addresses' ); ?>

				<?php do_action( 'woocommerce_before_edit_account_address_form' ); ?>

				<div class="ad-account-address-grid">
					<?php foreach ( $addresses as $name => $address_title ) : ?>
						<?php
						$address_key    = sanitize_key( (string) $name );
						$formatted_addr = function_exists( 'wc_get_account_formatted_address' ) ? (string) wc_get_account_formatted_address( $address_key ) : '';
						$account_base   = PortalHelpers::get_my_account_base_url();
						$edit_url       = function_exists( 'wc_get_endpoint_url' )
							? (string) wc_get_endpoint_url( 'edit-address', $address_key, $account_base )
							: PortalHelpers::get_portal_url( array( 'tab' => 'addresses' ) );
						$has_address    = '' !== trim( $formatted_addr );
						$card_heading   = 'billing' === $address_key
							? __( 'Alamat Penagihan', 'archondigital-client-portal' )
							: ( 'shipping' === $address_key ? __( 'Alamat Pengiriman', 'archondigital-client-portal' ) : (string) $address_title );
						?>
						<section class="ad-account-card ad-account-card--padded woocommerce-Address" aria-labelledby="ad-addr-title-<?php echo esc_attr( $address_key ); ?>">
							<header class="ad-account-card__head ad-account-card__head--split woocommerce-Address-title title">
								<div>
									<h2 id="ad-addr-title-<?php echo esc_attr( $address_key ); ?>" class="ad-account-card__title">
										<?php echo esc_html( $card_heading ); ?>
									</h2>
									<p class="ad-account-card__sub">
										<?php
										echo esc_html(
											'billing' === $address_key
												? __( 'Digunakan pada faktur pesanan dan pembayaran checkout.', 'archondigital-client-portal' )
												: __( 'Digunakan apabila pesanan memerlukan tujuan pengiriman terpisah.', 'archondigital-client-portal' )
										);
										?>
									</p>
								</div>
								<a class="ad-overview-btn-secondary edit" href="<?php echo esc_url( $edit_url ); ?>">
									<?php echo esc_html( $has_address ? __( 'Edit Alamat', 'archondigital-client-portal' ) : __( 'Tambah Alamat', 'archondigital-client-portal' ) ); ?>
								</a>
							</header>

							<div class="ad-account-address-box__body">
								<?php if ( $has_address ) : ?>
									<address class="ad-account-address-lines"><?php echo wp_kses_post( $formatted_addr ); ?></address>
									<?php if ( 'billing' === $address_key && ( '' !== $billing_email || '' !== $billing_phone ) ) : ?>
										<div class="ad-account-address-meta">
											<?php if ( '' !== $billing_email ) : ?>
												<span><?php echo esc_html( $billing_email ); ?></span>
											<?php endif; ?>
											<?php if ( '' !== $billing_phone ) : ?>
												<span class="ad-tabular"><?php echo esc_html( $billing_phone ); ?></span>
											<?php endif; ?>
										</div>
									<?php endif; ?>
								<?php else : ?>
									<p class="ad-account-address-empty">
										<?php echo esc_html__( 'Anda belum menyimpan alamat ini.', 'archondigital-client-portal' ); ?>
									</p>
								<?php endif; ?>
							</div>
							<?php do_action( 'woocommerce_my_account_after_my_address', $address_key ); ?>
						</section>
					<?php endforeach; ?>
				</div>

				<?php do_action( 'woocommerce_after_edit_account_address_form' ); ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render Page 9 sub-view: WooCommerce Edit Address form (`edit-address/{billing|shipping}` endpoint).
	 * Preserves WooCommerce `woocommerce_form_field()`, country/state JS hooks, and `edit_address` nonce.
	 *
	 * @param string               $load_address   'billing' | 'shipping'.
	 * @param array<string, mixed> $address_fields Address fields prepared by WooCommerce.
	 * @param string               $page_title     Optional page title from WooCommerce.
	 */
	public function render_unified_edit_address(
		\WP_User $user,
		string $load_address,
		array $address_fields,
		string $page_title = ''
	): string {
		$user_id = (int) $user->ID;
		if ( $user_id <= 0 || get_current_user_id() !== $user_id ) {
			return '';
		}

		$clean_type = sanitize_key( $load_address );
		if ( ! in_array( $clean_type, array( 'billing', 'shipping' ), true ) || empty( $address_fields ) ) {
			return $this->render_unified_addresses( $user );
		}

		$addresses_url = PortalHelpers::get_portal_url( array( 'tab' => 'addresses' ) );
		$heading_label = 'billing' === $clean_type
			? __( 'Edit Alamat Penagihan', 'archondigital-client-portal' )
			: __( 'Edit Alamat Pengiriman', 'archondigital-client-portal' );
		$sub_label     = 'billing' === $clean_type
			? __( 'Lengkapi data penagihan WooCommerce Anda. Perubahan ini akan langsung digunakan pada checkout berikutnya.', 'archondigital-client-portal' )
			: __( 'Lengkapi data alamat pengiriman WooCommerce Anda.', 'archondigital-client-portal' );

		ob_start();
		?>
		<div class="ad-portal-root ad-unified-section ad-account-shell">
			<?php $this->render_account_topbar( $user, 'edit-address', $heading_label ); ?>

			<div class="ad-account-workspace">
				<?php $this->render_account_page_header( 'addresses' ); ?>

				<?php do_action( 'woocommerce_before_edit_account_address_form' ); ?>

				<section class="ad-account-card ad-account-card--padded" aria-labelledby="ad-edit-address-heading">
					<div class="ad-account-card__head ad-account-card__head--split">
						<div>
							<h2 id="ad-edit-address-heading" class="ad-account-card__title"><?php echo esc_html( '' !== trim( $page_title ) ? $page_title : $heading_label ); ?></h2>
							<p class="ad-account-card__sub"><?php echo esc_html( $sub_label ); ?></p>
						</div>
						<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $addresses_url ); ?>">
							<?php echo esc_html__( '← Kembali ke Daftar Alamat', 'archondigital-client-portal' ); ?>
						</a>
					</div>

					<form method="post" class="ad-account-wc-address-form" novalidate>
						<div class="woocommerce-address-fields">
							<?php do_action( "woocommerce_before_edit_address_form_{$clean_type}" ); ?>

							<div class="woocommerce-address-fields__field-wrapper">
								<?php
								foreach ( $address_fields as $key => $field ) {
									if ( function_exists( 'woocommerce_form_field' ) ) {
										$default_val = is_array( $field ) && isset( $field['value'] ) ? $field['value'] : '';
										$current_val = function_exists( 'wc_get_post_data_by_key' )
											? wc_get_post_data_by_key( $key, $default_val )
											: $default_val;
										woocommerce_form_field( $key, $field, $current_val );
									}
								}
								?>
							</div>

							<?php do_action( "woocommerce_after_edit_address_form_{$clean_type}" ); ?>

							<div class="ad-account-form-actions ad-account-form-actions--between">
								<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $addresses_url ); ?>">
									<?php echo esc_html__( 'Batal', 'archondigital-client-portal' ); ?>
								</a>
								<button
									type="submit"
									class="button ad-overview-btn-primary ad-account-submit-btn"
									name="save_address"
									value="<?php echo esc_attr__( 'Simpan Alamat', 'archondigital-client-portal' ); ?>"
								>
									<?php echo esc_html__( 'Simpan Alamat', 'archondigital-client-portal' ); ?>
								</button>
								<?php wp_nonce_field( 'woocommerce-edit_address', 'woocommerce-edit-address-nonce' ); ?>
								<input type="hidden" name="action" value="edit_address" />
							</div>
						</div>
					</form>
				</section>

				<?php do_action( 'woocommerce_after_edit_account_address_form' ); ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render shared Stitch topbar for Page 9 (`edit-account` & `edit-address`).
	 */
	private function render_account_topbar( \WP_User $user, string $mode, string $sub_label = '' ): void {
		$user_id      = (int) $user->ID;
		$unread_total = $this->messages->count_unread_for_client( $user_id ) + $this->notifications->count_unread( $user_id );
		$initials     = $this->build_user_initials( $user->display_name );
		$notifs_url   = PortalHelpers::get_portal_url( array( 'tab' => 'notifications' ) );
		$profile_url  = PortalHelpers::get_portal_url( array( 'tab' => 'profile' ) );
		$address_url  = PortalHelpers::get_portal_url( array( 'tab' => 'addresses' ) );
		?>
		<header class="ad-overview-topbar">
			<div class="ad-order-topbar-left">
				<?php if ( 'edit-address' === $mode ) : ?>
					<a class="ad-order-back-link" href="<?php echo esc_url( $address_url ); ?>">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<line x1="19" y1="12" x2="5" y2="12"></line>
							<polyline points="12 19 5 12 12 5"></polyline>
						</svg>
						<span><?php echo esc_html__( 'Kembali ke Daftar Alamat', 'archondigital-client-portal' ); ?></span>
					</a>
					<span class="ad-order-topbar-sep" aria-hidden="true"></span>
				<?php endif; ?>

				<nav class="ad-overview-breadcrumb <?php echo 'edit-address' === $mode ? 'ad-order-detail-breadcrumb' : ''; ?>" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-client-portal' ); ?>">
					<span class="ad-overview-breadcrumb__root"><?php echo esc_html__( 'Portal Pelanggan', 'archondigital-client-portal' ); ?></span>
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<polyline points="9 18 15 12 9 6"></polyline>
					</svg>
					<?php if ( 'profile' === $mode ) : ?>
						<span class="ad-overview-breadcrumb__current"><?php echo esc_html__( 'Profil & Pengaturan Akun', 'archondigital-client-portal' ); ?></span>
					<?php elseif ( 'addresses' === $mode ) : ?>
						<a class="ad-overview-breadcrumb__link" href="<?php echo esc_url( $profile_url ); ?>"><?php echo esc_html__( 'Profil & Pengaturan Akun', 'archondigital-client-portal' ); ?></a>
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<polyline points="9 18 15 12 9 6"></polyline>
						</svg>
						<span class="ad-overview-breadcrumb__current"><?php echo esc_html__( 'Alamat', 'archondigital-client-portal' ); ?></span>
					<?php else : ?>
						<a class="ad-overview-breadcrumb__link" href="<?php echo esc_url( $profile_url ); ?>"><?php echo esc_html__( 'Profil & Pengaturan Akun', 'archondigital-client-portal' ); ?></a>
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<polyline points="9 18 15 12 9 6"></polyline>
						</svg>
						<span class="ad-overview-breadcrumb__current"><?php echo esc_html( '' !== $sub_label ? $sub_label : __( 'Edit Alamat', 'archondigital-client-portal' ) ); ?></span>
					<?php endif; ?>
				</nav>
			</div>

			<div class="ad-overview-topbar__right">
				<a
					class="ad-overview-bell"
					href="<?php echo esc_url( $notifs_url ); ?>"
					aria-label="<?php echo esc_attr( sprintf( __( 'Notifikasi belum dibaca: %d', 'archondigital-client-portal' ), $unread_total ) ); ?>"
				>
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
						<path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
					</svg>
					<?php if ( $unread_total > 0 ) : ?>
						<span class="ad-overview-bell__dot" aria-hidden="true"></span>
					<?php endif; ?>
				</a>

				<div class="ad-overview-topbar__divider" aria-hidden="true"></div>

				<div class="ad-overview-topbar__user">
					<div class="ad-overview-topbar__avatar" aria-hidden="true"><?php echo esc_html( $initials ); ?></div>
					<span class="ad-overview-topbar__email"><?php echo esc_html( $user->user_email ); ?></span>
				</div>
			</div>
		</header>
		<?php
	}

	/**
	 * Render Page 9 page header + segmented sub-navigation (`Profil & Kata Sandi` | `Alamat Penagihan & Pengiriman`).
	 */
	private function render_account_page_header( string $active ): void {
		$profile_url = PortalHelpers::get_portal_url( array( 'tab' => 'profile' ) );
		$address_url = PortalHelpers::get_portal_url( array( 'tab' => 'addresses' ) );
		?>
		<header class="ad-account-header-row">
			<div class="ad-account-header__text">
				<h1 class="ad-account-header__title"><?php echo esc_html__( 'Profil & Pengaturan Akun', 'archondigital-client-portal' ); ?></h1>
				<p class="ad-account-header__desc">
					<?php echo esc_html__( 'Kelola informasi pribadi, kata sandi, alamat penagihan WooCommerce, dan data bisnis Anda dalam satu tempat.', 'archondigital-client-portal' ); ?>
				</p>
			</div>

			<nav class="ad-projects-filters" aria-label="<?php echo esc_attr__( 'Sub-menu Pengaturan Akun', 'archondigital-client-portal' ); ?>">
				<a
					class="ad-projects-filter-tab <?php echo 'profile' === $active ? 'is-active' : ''; ?>"
					href="<?php echo esc_url( $profile_url ); ?>"
					<?php echo 'profile' === $active ? 'aria-current="page"' : ''; ?>
				>
					<?php echo esc_html__( 'Profil & Kata Sandi', 'archondigital-client-portal' ); ?>
				</a>
				<a
					class="ad-projects-filter-tab <?php echo 'addresses' === $active ? 'is-active' : ''; ?>"
					href="<?php echo esc_url( $address_url ); ?>"
					<?php echo 'addresses' === $active ? 'aria-current="page"' : ''; ?>
				>
					<?php echo esc_html__( 'Alamat Penagihan & Pengiriman', 'archondigital-client-portal' ); ?>
				</a>
			</nav>
		</header>
		<?php
	}

	/**
	 * Map WooCommerce order status slug to Portal status badge modifier.
	 */
	public static function get_wc_order_badge_class( string $status_slug ): string {
		$clean = str_replace( 'wc-', '', strtolower( $status_slug ) );
		if ( in_array( $clean, array( 'completed' ), true ) ) {
			return 'ad-portal-badge--success';
		}
		if ( in_array( $clean, array( 'processing', 'pending' ), true ) ) {
			return 'ad-portal-badge--info';
		}
		if ( in_array( $clean, array( 'on-hold' ), true ) ) {
			return 'ad-portal-badge--warning';
		}
		if ( in_array( $clean, array( 'cancelled', 'failed', 'refunded' ), true ) ) {
			return 'ad-portal-badge--danger';
		}

		return 'ad-portal-badge--neutral';
	}

	/**
	 * Map Client Brief status key to Stitch-aligned badge modifier, dot flag, and label.
	 * Uses strictly existing PortalHelpers::get_brief_statuses() keys.
	 *
	 * @return array{class: string, label: string, has_dot: bool}
	 */
	private function get_brief_display_style( string $status ): array {
		$labels = PortalHelpers::get_brief_statuses();

		if ( 'submitted' === $status ) {
			return array(
				'class'   => 'ad-ov-badge--warning',
				'label'   => __( 'Menunggu Review', 'archondigital-client-portal' ),
				'has_dot' => false,
			);
		}

		if ( 'under_review' === $status ) {
			return array(
				'class'   => 'ad-ov-badge--warning',
				'label'   => __( 'Dalam Peninjauan', 'archondigital-client-portal' ),
				'has_dot' => false,
			);
		}

		if ( 'need_more_info' === $status ) {
			return array(
				'class'   => 'ad-ov-badge--warning',
				'label'   => __( 'Dalam Diskusi', 'archondigital-client-portal' ),
				'has_dot' => false,
			);
		}

		if ( 'approved' === $status ) {
			return array(
				'class'   => 'ad-ov-badge--success',
				'label'   => __( 'Disetujui', 'archondigital-client-portal' ),
				'has_dot' => false,
			);
		}

		if ( 'converted' === $status ) {
			return array(
				'class'   => 'ad-ov-badge--info',
				'label'   => __( 'Dikonversi ke Proyek', 'archondigital-client-portal' ),
				'has_dot' => false,
			);
		}

		if ( 'rejected' === $status ) {
			return array(
				'class'   => 'ad-ov-badge--danger',
				'label'   => __( 'Ditolak', 'archondigital-client-portal' ),
				'has_dot' => false,
			);
		}

		return array(
			'class'   => 'ad-ov-badge--neutral',
			'label'   => $labels[ $status ] ?? $status,
			'has_dot' => false,
		);
	}

	/**
	 * Map Service Request status key to Stitch-aligned badge modifier and label.
	 * Uses strictly existing PortalHelpers::get_request_statuses() keys.
	 *
	 * @return array{class: string, label: string}
	 */
	private function get_request_display_style( string $status ): array {
		$labels = PortalHelpers::get_request_statuses();

		if ( in_array( $status, array( 'submitted', 'under_review', 'need_more_info' ), true ) ) {
			if ( 'need_more_info' === $status ) {
				return array(
					'class' => 'ad-ov-badge--warning',
					'label' => __( 'Dalam Diskusi', 'archondigital-client-portal' ),
				);
			}
			return array(
				'class' => 'ad-ov-badge--warning',
				'label' => 'under_review' === $status
					? __( 'Dalam Peninjauan', 'archondigital-client-portal' )
					: __( 'Menunggu Review', 'archondigital-client-portal' ),
			);
		}

		if ( 'quoted' === $status ) {
			return array(
				'class' => 'ad-ov-badge--info',
				'label' => __( 'Penawaran Dikirim', 'archondigital-client-portal' ),
			);
		}

		if ( 'converted_to_project' === $status ) {
			return array(
				'class' => 'ad-ov-badge--info',
				'label' => __( 'Sedang Diproses', 'archondigital-client-portal' ),
			);
		}

		if ( 'approved' === $status ) {
			return array(
				'class' => 'ad-ov-badge--success',
				'label' => __( 'Disetujui', 'archondigital-client-portal' ),
			);
		}

		if ( 'rejected' === $status ) {
			return array(
				'class' => 'ad-ov-badge--danger',
				'label' => __( 'Ditolak', 'archondigital-client-portal' ),
			);
		}

		return array(
			'class' => 'ad-ov-badge--neutral',
			'label' => $labels[ $status ] ?? $status,
		);
	}

	/**
	 * Build a clean customer-facing brief display title from existing brief columns.
	 */
	private function build_brief_display_title( object $brief, array $services ): string {
		$service_label = (string) ( $services[ $brief->service_type ] ?? $brief->service_type );
		$business      = trim( (string) ( $brief->business_name ?? '' ) );

		if ( '' !== $business ) {
			return $business . ' — ' . $service_label;
		}

		return $service_label;
	}

	/**
	 * Client Brief main list view: Page Header, 4 KPI Summary Cards, Brief Table/Mobile Cards,
	 * and Additional Service Requests section. Never exposes internal admin notes.
	 */
	private function render_briefs_tab( int $user_id ): void {
		$briefs_base = PortalHelpers::get_portal_url( array( 'tab' => 'briefs' ) );

		// Support direct fallback routing when rendered outside WooCommerce unified endpoint.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only sub-view dispatch.
		$fallback_brief_id = isset( $_GET['brief_id'] ) ? absint( wp_unslash( (string) $_GET['brief_id'] ) ) : 0;
		$fallback_section  = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( (string) $_GET['section'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( $fallback_brief_id > 0 ) {
			$this->render_single_brief_detail( $user_id, $fallback_brief_id, $briefs_base );
			return;
		}
		if ( 'new' === $fallback_section ) {
			$this->render_brief_new_view( $briefs_base );
			return;
		}

		$items    = $this->briefs->get_by_user( $user_id );
		$requests = $this->requests->get_by_user( $user_id );
		$services = PortalHelpers::get_service_types();

		$new_brief_url   = add_query_arg( 'section', 'new', $briefs_base );
		$claim_brief_url = PortalHelpers::get_portal_url( array( 'tab' => 'claim' ) );
		$requests_url    = PortalHelpers::get_portal_url( array( 'tab' => 'requests' ) );

		$total_briefs         = count( $items );
		$pending_review_count = 0;
		$in_discussion_count  = 0;
		$approved_count       = 0;
		$converted_count      = 0;
		$brief_map            = array();

		foreach ( $items as $brf ) {
			$brief_map[ (int) $brf->id ] = $brf;
			$st                          = (string) $brf->status;
			if ( in_array( $st, array( 'submitted', 'under_review' ), true ) ) {
				++$pending_review_count;
			} elseif ( 'need_more_info' === $st ) {
				++$in_discussion_count;
			} elseif ( 'approved' === $st ) {
				++$approved_count;
			} elseif ( 'converted' === $st ) {
				++$converted_count;
			}
		}

		$total_requests = count( $requests );
		?>
		<!-- 1. Page Header -->
		<header class="ad-briefs-header-row">
			<div class="ad-briefs-header__text">
				<h1 class="ad-briefs-header__title"><?php echo esc_html__( 'Client Brief', 'archondigital-client-portal' ); ?></h1>
				<p class="ad-briefs-header__desc">
					<?php echo esc_html__( 'Kelola dokumen kebutuhan website dan pengajuan permintaan layanan baru Anda.', 'archondigital-client-portal' ); ?>
				</p>
			</div>

			<div class="ad-briefs-header__actions">
				<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $claim_brief_url ); ?>">
					<?php echo esc_html__( 'Klaim Brief Tamu', 'archondigital-client-portal' ); ?>
				</a>
				<a class="ad-overview-btn-primary" href="<?php echo esc_url( $new_brief_url ); ?>">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<line x1="12" y1="5" x2="12" y2="19"></line>
						<line x1="5" y1="12" x2="19" y2="12"></line>
					</svg>
					<span><?php echo esc_html__( 'Ajukan Brief Baru', 'archondigital-client-portal' ); ?></span>
				</a>
			</div>
		</header>

		<!-- 2. Brief Summary Cards (strictly from actual brief statuses) -->
		<section class="ad-briefs-summary-grid" aria-label="<?php echo esc_attr__( 'Ringkasan Status Client Brief', 'archondigital-client-portal' ); ?>">
			<article class="ad-orders-summary-card">
				<div class="ad-orders-summary-card__meta">
					<p class="ad-orders-summary-card__label"><?php echo esc_html__( 'Total Brief', 'archondigital-client-portal' ); ?></p>
					<p class="ad-orders-summary-card__value ad-tabular">
						<?php echo esc_html( (string) $total_briefs ); ?>
					</p>
				</div>
				<span class="ad-orders-summary-card__icon ad-orders-summary-card__icon--navy" aria-hidden="true">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
				</span>
			</article>

			<article class="ad-orders-summary-card">
				<div class="ad-orders-summary-card__meta">
					<p class="ad-orders-summary-card__label"><?php echo esc_html__( 'Menunggu Review', 'archondigital-client-portal' ); ?></p>
					<p class="ad-orders-summary-card__value ad-tabular">
						<?php echo esc_html( (string) $pending_review_count ); ?>
					</p>
				</div>
				<span class="ad-orders-summary-card__icon ad-orders-summary-card__icon--warning" aria-hidden="true">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
				</span>
			</article>

			<article class="ad-orders-summary-card">
				<div class="ad-orders-summary-card__meta">
					<p class="ad-orders-summary-card__label"><?php echo esc_html__( 'Dalam Diskusi', 'archondigital-client-portal' ); ?></p>
					<p class="ad-orders-summary-card__value ad-tabular">
						<?php echo esc_html( (string) $in_discussion_count ); ?>
					</p>
				</div>
				<span class="ad-orders-summary-card__icon ad-orders-summary-card__icon--cyan" aria-hidden="true">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
				</span>
			</article>

			<article class="ad-orders-summary-card">
				<div class="ad-orders-summary-card__meta">
					<p class="ad-orders-summary-card__label"><?php echo esc_html__( 'Disetujui', 'archondigital-client-portal' ); ?></p>
					<p class="ad-orders-summary-card__value ad-tabular">
						<?php echo esc_html( (string) $approved_count ); ?>
					</p>
					<?php if ( $converted_count > 0 ) : ?>
						<p class="ad-briefs-summary-hint ad-tabular">
							<?php echo esc_html( sprintf( __( '+%d dikonversi ke proyek', 'archondigital-client-portal' ), $converted_count ) ); ?>
						</p>
					<?php endif; ?>
				</div>
				<span class="ad-orders-summary-card__icon ad-orders-summary-card__icon--success" aria-hidden="true">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
				</span>
			</article>
		</section>

		<!-- 3. Daftar Client Brief -->
		<section class="ad-order-card" aria-labelledby="ad-briefs-list-heading">
			<div class="ad-order-card__head ad-briefs-card__head">
				<h2 id="ad-briefs-list-heading" class="ad-order-card__title"><?php echo esc_html__( 'Daftar Client Brief', 'archondigital-client-portal' ); ?></h2>
				<span class="ad-briefs-card__count ad-tabular">
					<?php echo esc_html( sprintf( __( '%d Brief Terkirim', 'archondigital-client-portal' ), $total_briefs ) ); ?>
				</span>
			</div>

			<?php if ( empty( $items ) ) : ?>
				<div class="ad-orders-empty">
					<div class="ad-orders-empty__icon" aria-hidden="true">
						<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="12" y1="18" x2="12" y2="12"></line><line x1="9" y1="15" x2="15" y2="15"></line></svg>
					</div>
					<h3 class="ad-orders-empty__title"><?php echo esc_html__( 'Belum Ada Client Brief', 'archondigital-client-portal' ); ?></h3>
					<p class="ad-orders-empty__desc">
						<?php echo esc_html__( 'Anda belum memiliki pengajuan Client Brief pada akun ini. Ajukan brief baru atau klaim brief yang sebelumnya dikirim sebagai tamu.', 'archondigital-client-portal' ); ?>
					</p>
					<div class="ad-briefs-empty__actions">
						<a class="ad-overview-btn-primary" href="<?php echo esc_url( $new_brief_url ); ?>">
							<?php echo esc_html__( '+ Ajukan Brief Baru', 'archondigital-client-portal' ); ?>
						</a>
						<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $claim_brief_url ); ?>">
							<?php echo esc_html__( 'Klaim Brief Tamu', 'archondigital-client-portal' ); ?>
						</a>
					</div>
				</div>
			<?php else : ?>
				<!-- Desktop & Tablet Table -->
				<div class="ad-orders-table-wrap">
					<table class="ad-orders-table ad-briefs-table">
						<thead>
							<tr>
								<th scope="col"><?php echo esc_html__( 'Judul Brief', 'archondigital-client-portal' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Kategori Layanan', 'archondigital-client-portal' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Tanggal Pengajuan', 'archondigital-client-portal' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Terakhir Diperbarui', 'archondigital-client-portal' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Status', 'archondigital-client-portal' ); ?></th>
								<th scope="col" class="ad-text-right"><?php echo esc_html__( 'Aksi', 'archondigital-client-portal' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $items as $brief ) : ?>
								<?php
								$brief_id      = (int) $brief->id;
								$title         = $this->build_brief_display_title( $brief, $services );
								$service_label = (string) ( $services[ $brief->service_type ] ?? $brief->service_type );
								$submitted_lbl = PortalHelpers::format_date( $brief->created_at ?? null, false );
								$updated_lbl   = PortalHelpers::format_date( $brief->updated_at ?? null, false );
								$badge         = $this->get_brief_display_style( (string) $brief->status );
								$detail_url    = add_query_arg( 'brief_id', $brief_id, $briefs_base );
								?>
								<tr>
									<td class="ad-briefs-table__title-cell">
										<a class="ad-briefs-table__title" href="<?php echo esc_url( $detail_url ); ?>">
											<?php echo esc_html( $title ); ?>
										</a>
										<span class="ad-briefs-table__ref ad-tabular"><?php echo esc_html( (string) $brief->reference_code ); ?></span>
									</td>
									<td class="ad-briefs-table__service"><?php echo esc_html( $service_label ); ?></td>
									<td class="ad-orders-table__date ad-tabular"><?php echo esc_html( $submitted_lbl ); ?></td>
									<td class="ad-orders-table__date ad-tabular"><?php echo esc_html( $updated_lbl ); ?></td>
									<td>
										<span class="ad-ov-badge <?php echo esc_attr( $badge['class'] ); ?>">
											<span><?php echo esc_html( $badge['label'] ); ?></span>
										</span>
									</td>
									<td class="ad-text-right">
										<a class="ad-orders-action-view" href="<?php echo esc_url( $detail_url ); ?>">
											<?php echo esc_html__( 'Lihat Detail', 'archondigital-client-portal' ); ?>
										</a>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<!-- Mobile Stacked List (< 768px) -->
				<div class="ad-orders-mobile-list">
					<?php foreach ( $items as $brief ) : ?>
						<?php
						$brief_id      = (int) $brief->id;
						$title         = $this->build_brief_display_title( $brief, $services );
						$service_label = (string) ( $services[ $brief->service_type ] ?? $brief->service_type );
						$submitted_lbl = PortalHelpers::format_date( $brief->created_at ?? null, false );
						$updated_lbl   = PortalHelpers::format_date( $brief->updated_at ?? null, false );
						$badge         = $this->get_brief_display_style( (string) $brief->status );
						$detail_url    = add_query_arg( 'brief_id', $brief_id, $briefs_base );
						?>
						<article class="ad-orders-mobile-card">
							<div class="ad-orders-mobile-card__top">
								<div>
									<span class="ad-briefs-table__ref ad-tabular"><?php echo esc_html( (string) $brief->reference_code ); ?></span>
									<a class="ad-orders-mobile-card__num" href="<?php echo esc_url( $detail_url ); ?>">
										<?php echo esc_html( $title ); ?>
									</a>
								</div>
								<span class="ad-ov-badge <?php echo esc_attr( $badge['class'] ); ?>">
									<span><?php echo esc_html( $badge['label'] ); ?></span>
								</span>
							</div>

							<p class="ad-orders-mobile-card__product"><?php echo esc_html( $service_label ); ?></p>
							<p class="ad-orders-mobile-card__method ad-tabular">
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: submitted date, 2: updated date */
										__( 'Dikirim: %1$s • Diperbarui: %2$s', 'archondigital-client-portal' ),
										$submitted_lbl,
										$updated_lbl
									)
								);
								?>
							</p>

							<div class="ad-orders-mobile-card__foot">
								<span></span>
								<div class="ad-orders-actions">
									<a class="ad-orders-action-view" href="<?php echo esc_url( $detail_url ); ?>">
										<?php echo esc_html__( 'Lihat Detail', 'archondigital-client-portal' ); ?>
									</a>
								</div>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>

		<!-- 4. Permintaan Layanan Tambahan -->
		<section class="ad-order-card" aria-labelledby="ad-briefs-requests-heading">
			<div class="ad-order-card__head ad-briefs-card__head">
				<h2 id="ad-briefs-requests-heading" class="ad-order-card__title"><?php echo esc_html__( 'Permintaan Layanan Tambahan', 'archondigital-client-portal' ); ?></h2>
				<div class="ad-briefs-card__head-right">
					<span class="ad-briefs-card__count ad-tabular">
						<?php echo esc_html( sprintf( __( '%d Permintaan', 'archondigital-client-portal' ), $total_requests ) ); ?>
					</span>
					<a class="ad-overview-link" href="<?php echo esc_url( $requests_url ); ?>">
						<?php echo esc_html__( 'Kelola Permintaan', 'archondigital-client-portal' ); ?>
					</a>
				</div>
			</div>

			<?php if ( empty( $requests ) ) : ?>
				<div class="ad-briefs-req-empty">
					<p class="ad-portal-muted" style="margin:0;">
						<?php echo esc_html__( 'Belum ada permintaan layanan tambahan yang diajukan pada akun Anda.', 'archondigital-client-portal' ); ?>
					</p>
					<?php if ( ! empty( $items ) ) : ?>
						<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $requests_url ); ?>">
							<?php echo esc_html__( 'Ajukan Permintaan Layanan', 'archondigital-client-portal' ); ?>
						</a>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<ul class="ad-briefs-req-list">
					<?php foreach ( $requests as $req ) : ?>
						<?php
						$req_id        = (int) $req->id;
						$req_badge     = $this->get_request_display_style( (string) $req->status );
						$req_date      = PortalHelpers::format_date( $req->created_at ?? null, false );
						$req_service   = (string) ( $services[ $req->service_type ] ?? $req->service_type );
						$linked_bid    = isset( $req->brief_id ) ? (int) $req->brief_id : 0;
						$context_label = ( $linked_bid > 0 && isset( $brief_map[ $linked_bid ] ) )
							? sprintf(
								__( 'Terkait: %s', 'archondigital-client-portal' ),
								$this->build_brief_display_title( $brief_map[ $linked_bid ], $services )
							)
							: $req_service;
						$req_detail_url = add_query_arg(
							array(
								'section'    => 'requests',
								'request_id' => $req_id,
							),
							$briefs_base
						) . '#request-' . $req_id;
						?>
						<li class="ad-briefs-req-item">
							<div class="ad-briefs-req-item__info">
								<p class="ad-briefs-req-item__title"><?php echo esc_html( (string) $req->title ); ?></p>
								<p class="ad-briefs-req-item__meta ad-tabular">
									<?php
									echo esc_html(
										sprintf(
											/* translators: 1: submitted date, 2: context label */
											__( 'Diajukan %1$s • %2$s', 'archondigital-client-portal' ),
											$req_date,
											$context_label
										)
									);
									?>
								</p>
							</div>
							<div class="ad-briefs-req-item__right">
								<span class="ad-ov-badge <?php echo esc_attr( $req_badge['class'] ); ?>">
									<span><?php echo esc_html( $req_badge['label'] ); ?></span>
								</span>
								<a class="ad-orders-action-view" href="<?php echo esc_url( $req_detail_url ); ?>">
									<?php echo esc_html__( 'Lihat Detail', 'archondigital-client-portal' ); ?>
								</a>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * Render embedded Create New Brief view (`?section=new`) reusing BriefModule's
	 * form, nonces, validation, idempotency, and submission workflow without duplication.
	 */
	private function render_brief_new_view( string $briefs_base ): void {
		$claim_url    = PortalHelpers::get_portal_url( array( 'tab' => 'claim' ) );
		$brief_module = new BriefModule();
		?>
		<header class="ad-briefs-header-row">
			<div class="ad-briefs-header__text">
				<h1 class="ad-briefs-header__title"><?php echo esc_html__( 'Ajukan Client Brief Baru', 'archondigital-client-portal' ); ?></h1>
				<p class="ad-briefs-header__desc">
					<?php echo esc_html__( 'Sampaikan kebutuhan website atau sistem digital Anda secara terstruktur untuk penilaian ruang lingkup dari tim ArchonDigital.', 'archondigital-client-portal' ); ?>
				</p>
			</div>

			<div class="ad-briefs-header__actions">
				<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $claim_url ); ?>">
					<?php echo esc_html__( 'Klaim Brief Tamu', 'archondigital-client-portal' ); ?>
				</a>
			</div>
		</header>

		<section class="ad-order-card ad-briefs-form-card" aria-label="<?php echo esc_attr__( 'Formulir Pengajuan Client Brief Baru', 'archondigital-client-portal' ); ?>">
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside BriefModule::render_brief_form_markup().
			echo $brief_module->render_brief_form_markup( 'dashboard' );
			?>
		</section>
		<?php
	}

	/**
	 * Render ownership-verified Brief Details view (`?brief_id=<id>`).
	 * Strictly omits internal admin_notes and private token fields.
	 */
	private function render_single_brief_detail( int $user_id, int $brief_id, string $briefs_base ): void {
		$brief = $this->briefs->find_for_user( $brief_id, $user_id );

		if ( null === $brief ) {
			?>
			<section class="ad-projects-empty-card" aria-label="<?php echo esc_attr__( 'Client Brief Tidak Ditemukan', 'archondigital-client-portal' ); ?>">
				<div class="ad-orders-empty__icon" aria-hidden="true">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
				</div>
				<h1 class="ad-orders-empty__title"><?php echo esc_html__( 'Client Brief Tidak Ditemukan', 'archondigital-client-portal' ); ?></h1>
				<p class="ad-orders-empty__desc">
					<?php echo esc_html__( 'Dokumen Client Brief yang Anda minta tidak tersedia atau tidak termasuk dalam akun pelanggan Anda.', 'archondigital-client-portal' ); ?>
				</p>
				<a class="ad-overview-btn-primary" href="<?php echo esc_url( $briefs_base ); ?>">
					<?php echo esc_html__( 'Kembali ke Client Brief', 'archondigital-client-portal' ); ?>
				</a>
			</section>
			<?php
			return;
		}

		$services       = PortalHelpers::get_service_types();
		$budgets        = PortalHelpers::get_budget_options();
		$timelines      = PortalHelpers::get_timeline_options();
		$badge          = $this->get_brief_display_style( (string) $brief->status );
		$brief_title    = $this->build_brief_display_title( $brief, $services );
		$service_label  = (string) ( $services[ $brief->service_type ] ?? $brief->service_type );
		$budget_label   = '' !== (string) ( $brief->budget_estimate ?? '' )
			? (string) ( $budgets[ $brief->budget_estimate ] ?? $brief->budget_estimate )
			: '—';
		$timeline_label = '' !== (string) ( $brief->target_timeline ?? '' )
			? (string) ( $timelines[ $brief->target_timeline ] ?? $brief->target_timeline )
			: '—';
		$submitted_lbl  = PortalHelpers::format_date( $brief->created_at ?? null, true );
		$updated_lbl    = PortalHelpers::format_date( $brief->updated_at ?? null, true );
		$ref_url        = PortalHelpers::sanitize_http_url( (string) ( $brief->reference_url ?? '' ) );

		$request_from_url = PortalHelpers::get_portal_url(
			array(
				'tab'        => 'requests',
				'from_brief' => (int) $brief->id,
			)
		);
		$discuss_url = PortalHelpers::get_portal_url(
			array(
				'tab'          => 'messages',
				'context_type' => 'brief',
				'context_id'   => (int) $brief->id,
			)
		);

		$thread_messages = $this->messages->get_thread( 'brief', (int) $brief->id, $user_id, false );
		$preview_msgs    = ! empty( $thread_messages ) ? array_slice( $thread_messages, -3 ) : array();

		$all_requests    = $this->requests->get_by_user( $user_id );
		$linked_requests = array_values(
			array_filter(
				$all_requests,
				static fn ( object $req ): bool => (int) ( $req->brief_id ?? 0 ) === (int) $brief->id
			)
		);

		$author_cache      = array();
		$resolve_user_name = static function ( int $uid ) use ( &$author_cache ): string {
			if ( $uid <= 0 ) {
				return '';
			}
			if ( ! array_key_exists( $uid, $author_cache ) ) {
				$wp_user             = get_userdata( $uid );
				$author_cache[ $uid ] = ( $wp_user instanceof \WP_User && '' !== trim( (string) $wp_user->display_name ) )
					? trim( (string) $wp_user->display_name )
					: '';
			}
			return $author_cache[ $uid ];
		};
		?>
		<!-- 1. Brief Detail Header Banner -->
		<section class="ad-order-card ad-order-header" aria-labelledby="ad-brief-detail-heading">
			<div class="ad-order-header__main">
				<p class="ad-order-header__eyebrow ad-tabular"><?php echo esc_html( (string) $brief->reference_code ); ?></p>
				<div class="ad-order-header__title-row">
					<h1 id="ad-brief-detail-heading" class="ad-order-header__title"><?php echo esc_html( $brief_title ); ?></h1>
					<span class="ad-ov-badge <?php echo esc_attr( $badge['class'] ); ?>">
						<span><?php echo esc_html( $badge['label'] ); ?></span>
					</span>
				</div>
				<p class="ad-order-header__meta ad-tabular">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: submitted date, 2: updated date */
							__( 'Dikirim: %1$s • Diperbarui: %2$s', 'archondigital-client-portal' ),
							$submitted_lbl,
							$updated_lbl
						)
					);
					?>
				</p>
			</div>

			<div class="ad-order-header__actions">
				<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $request_from_url ); ?>">
					<?php echo esc_html__( 'Ajukan Permintaan Layanan', 'archondigital-client-portal' ); ?>
				</a>
				<a class="ad-overview-btn-primary" href="<?php echo esc_url( $discuss_url ); ?>">
					<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
					<span><?php echo esc_html__( 'Buka Pesan', 'archondigital-client-portal' ); ?></span>
				</a>
			</div>
		</section>

		<!-- 2. Two-Column Detail Layout -->
		<div class="ad-pdetail-grid">
			<!-- Left Column: Customer-Submitted Brief Details -->
			<div class="ad-pdetail-col ad-pdetail-col--primary">
				<section class="ad-order-card" aria-labelledby="ad-bdetail-desc-heading">
					<div class="ad-order-card__head">
						<h2 id="ad-bdetail-desc-heading" class="ad-order-card__title"><?php echo esc_html__( 'Rincian Kebutuhan Proyek', 'archondigital-client-portal' ); ?></h2>
					</div>

					<div class="ad-bdetail-body">
						<div class="ad-bdetail-section">
							<h3 class="ad-bdetail-section__label"><?php echo esc_html__( 'Deskripsi Kebutuhan Proyek', 'archondigital-client-portal' ); ?></h3>
							<div class="ad-bdetail-section__text">
								<?php echo wp_kses_post( wpautop( esc_html( (string) $brief->project_description ) ) ); ?>
							</div>
						</div>

						<div class="ad-bdetail-section">
							<h3 class="ad-bdetail-section__label"><?php echo esc_html__( 'Tujuan Proyek', 'archondigital-client-portal' ); ?></h3>
							<div class="ad-bdetail-section__text">
								<?php echo wp_kses_post( wpautop( esc_html( (string) $brief->project_goals ) ) ); ?>
							</div>
						</div>

						<div class="ad-bdetail-section">
							<h3 class="ad-bdetail-section__label"><?php echo esc_html__( 'Fitur yang Dibutuhkan', 'archondigital-client-portal' ); ?></h3>
							<div class="ad-bdetail-section__text">
								<?php echo wp_kses_post( wpautop( esc_html( (string) $brief->required_features ) ) ); ?>
							</div>
						</div>

						<?php if ( '' !== $ref_url ) : ?>
							<div class="ad-bdetail-section">
								<h3 class="ad-bdetail-section__label"><?php echo esc_html__( 'Referensi Website / Contoh', 'archondigital-client-portal' ); ?></h3>
								<p class="ad-bdetail-section__text">
									<a class="ad-pdetail-staging-link" href="<?php echo esc_url( $ref_url ); ?>" target="_blank" rel="noopener noreferrer">
										<?php echo esc_html( $ref_url ); ?>
									</a>
								</p>
							</div>
						<?php endif; ?>
					</div>
				</section>

				<?php if ( ! empty( $linked_requests ) ) : ?>
					<section class="ad-order-card" aria-labelledby="ad-bdetail-reqs-heading">
						<div class="ad-order-card__head ad-briefs-card__head">
							<h2 id="ad-bdetail-reqs-heading" class="ad-order-card__title"><?php echo esc_html__( 'Permintaan Layanan Terkait', 'archondigital-client-portal' ); ?></h2>
							<a class="ad-overview-link" href="<?php echo esc_url( $request_from_url ); ?>">
								<?php echo esc_html__( '+ Buat Permintaan', 'archondigital-client-portal' ); ?>
							</a>
						</div>
						<ul class="ad-briefs-req-list">
							<?php foreach ( $linked_requests as $req ) : ?>
								<?php
								$req_badge = $this->get_request_display_style( (string) $req->status );
								$req_url   = add_query_arg(
									array(
										'section'    => 'requests',
										'request_id' => (int) $req->id,
									),
									$briefs_base
								) . '#request-' . (int) $req->id;
								?>
								<li class="ad-briefs-req-item">
									<div class="ad-briefs-req-item__info">
										<p class="ad-briefs-req-item__title"><?php echo esc_html( (string) $req->title ); ?></p>
										<p class="ad-briefs-req-item__meta ad-tabular">
											<?php echo esc_html( (string) $req->reference_code . ' • ' . PortalHelpers::format_date( $req->created_at ?? null, false ) ); ?>
										</p>
									</div>
									<div class="ad-briefs-req-item__right">
										<span class="ad-ov-badge <?php echo esc_attr( $req_badge['class'] ); ?>">
											<span><?php echo esc_html( $req_badge['label'] ); ?></span>
										</span>
										<a class="ad-orders-action-view" href="<?php echo esc_url( $req_url ); ?>">
											<?php echo esc_html__( 'Lihat Detail', 'archondigital-client-portal' ); ?>
										</a>
									</div>
								</li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>
			</div>

			<!-- Right Column: Metadata & Brief Messages -->
			<aside class="ad-pdetail-col ad-pdetail-col--secondary" aria-label="<?php echo esc_attr__( 'Ringkasan Pengajuan Brief', 'archondigital-client-portal' ); ?>">
				<section class="ad-order-card ad-order-side-card" aria-labelledby="ad-bdetail-meta-heading">
					<h2 id="ad-bdetail-meta-heading" class="ad-order-side-card__title"><?php echo esc_html__( 'Informasi Pengajuan', 'archondigital-client-portal' ); ?></h2>
					<dl class="ad-order-meta-dl">
						<div class="ad-order-meta-dl__row">
							<dt><?php echo esc_html__( 'Kode Referensi', 'archondigital-client-portal' ); ?></dt>
							<dd class="ad-order-meta-dl__val--strong ad-tabular"><?php echo esc_html( (string) $brief->reference_code ); ?></dd>
						</div>
						<div class="ad-order-meta-dl__row">
							<dt><?php echo esc_html__( 'Kategori Layanan', 'archondigital-client-portal' ); ?></dt>
							<dd><?php echo esc_html( $service_label ); ?></dd>
						</div>
						<div class="ad-order-meta-dl__row">
							<dt><?php echo esc_html__( 'Status', 'archondigital-client-portal' ); ?></dt>
							<dd><?php echo esc_html( $badge['label'] ); ?></dd>
						</div>
						<div class="ad-order-meta-dl__row">
							<dt><?php echo esc_html__( 'Nama Pengaju', 'archondigital-client-portal' ); ?></dt>
							<dd><?php echo esc_html( (string) $brief->full_name ); ?></dd>
						</div>
						<?php if ( '' !== trim( (string) ( $brief->business_name ?? '' ) ) ) : ?>
							<div class="ad-order-meta-dl__row">
								<dt><?php echo esc_html__( 'Bisnis / Organisasi', 'archondigital-client-portal' ); ?></dt>
								<dd><?php echo esc_html( (string) $brief->business_name ); ?></dd>
							</div>
						<?php endif; ?>
						<div class="ad-order-meta-dl__row">
							<dt><?php echo esc_html__( 'Estimasi Anggaran', 'archondigital-client-portal' ); ?></dt>
							<dd><?php echo esc_html( $budget_label ); ?></dd>
						</div>
						<div class="ad-order-meta-dl__row">
							<dt><?php echo esc_html__( 'Target Waktu', 'archondigital-client-portal' ); ?></dt>
							<dd><?php echo esc_html( $timeline_label ); ?></dd>
						</div>
						<div class="ad-order-meta-dl__row">
							<dt><?php echo esc_html__( 'Tanggal Pengajuan', 'archondigital-client-portal' ); ?></dt>
							<dd class="ad-tabular"><?php echo esc_html( $submitted_lbl ); ?></dd>
						</div>
						<div class="ad-order-meta-dl__row">
							<dt><?php echo esc_html__( 'Terakhir Diperbarui', 'archondigital-client-portal' ); ?></dt>
							<dd class="ad-tabular"><?php echo esc_html( $updated_lbl ); ?></dd>
						</div>
					</dl>
				</section>

				<section class="ad-order-card ad-pdetail-messages-card" aria-labelledby="ad-bdetail-messages-heading">
					<div class="ad-pdetail-messages-card__head">
						<h2 id="ad-bdetail-messages-heading" class="ad-order-side-card__title"><?php echo esc_html__( 'Pesan Terkait Brief', 'archondigital-client-portal' ); ?></h2>
						<a class="ad-overview-link" href="<?php echo esc_url( $discuss_url ); ?>">
							<?php echo esc_html__( 'Buka Percakapan', 'archondigital-client-portal' ); ?>
						</a>
					</div>

					<?php if ( empty( $preview_msgs ) ) : ?>
						<div class="ad-pdetail-messages-empty">
							<p class="ad-portal-muted" style="margin:0;">
								<?php echo esc_html__( 'Belum ada percakapan untuk brief ini. Anda dapat menghubungi tim ArchonDigital jika ada detail tambahan.', 'archondigital-client-portal' ); ?>
							</p>
							<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $discuss_url ); ?>">
								<?php echo esc_html__( 'Mulai Percakapan', 'archondigital-client-portal' ); ?>
							</a>
						</div>
					<?php else : ?>
						<ul class="ad-pdetail-msg-list">
							<?php foreach ( $preview_msgs as $msg ) : ?>
								<?php
								$is_admin     = ( 'admin' === (string) $msg->sender_role );
								$sender_uid   = isset( $msg->sender_user_id ) ? (int) $msg->sender_user_id : 0;
								$sender_real  = $is_admin ? $resolve_user_name( $sender_uid ) : '';
								$sender_name  = $is_admin
									? ( '' !== $sender_real ? $sender_real : __( 'Tim ArchonDigital', 'archondigital-client-portal' ) )
									: __( 'Anda', 'archondigital-client-portal' );
								$msg_initials = $this->build_user_initials( $sender_name );
								?>
								<li class="ad-pdetail-msg-item">
									<div class="ad-pdetail-msg-item__avatar <?php echo $is_admin ? 'is-admin' : 'is-client'; ?>" aria-hidden="true">
										<?php echo esc_html( $msg_initials ); ?>
									</div>
									<div class="ad-pdetail-msg-item__body">
										<div class="ad-pdetail-msg-item__meta">
											<span class="ad-pdetail-msg-item__name"><?php echo esc_html( $sender_name ); ?></span>
											<span class="ad-pdetail-msg-item__time ad-tabular"><?php echo esc_html( PortalHelpers::format_date( (string) $msg->created_at ) ); ?></span>
										</div>
										<p class="ad-pdetail-msg-item__text"><?php echo esc_html( wp_trim_words( (string) $msg->body, 28 ) ); ?></p>
									</div>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>
			</aside>
		</div>
		<?php
	}

	/**
	 * Secure Guest Brief Claim view requiring email ownership proof.
	 */
	private function render_claim_tab( \WP_User $user ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Pre-fill convenience only.
		$prefill_ref   = isset( $_GET['ref'] ) ? strtoupper( sanitize_text_field( wp_unslash( (string) $_GET['ref'] ) ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$prefill_token = isset( $_GET['claim_token'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['claim_token'] ) ) : '';
		?>
		<header class="ad-briefs-header-row">
			<div class="ad-briefs-header__text">
				<h1 class="ad-briefs-header__title"><?php echo esc_html__( 'Klaim Client Brief Tamu', 'archondigital-client-portal' ); ?></h1>
				<p class="ad-briefs-header__desc">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: logged in email */
							__( 'Tautkan pengajuan brief tamu ke akun %s dengan verifikasi nomor referensi dan kode klaim email.', 'archondigital-client-portal' ),
							$user->user_email
						)
					);
					?>
				</p>
			</div>
		</header>

		<div class="ad-order-card ad-briefs-form-card">
			<div class="ad-portal-grid-2">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-subcard ad-portal-form">
					<h2 class="ad-portal-h3"><?php echo esc_html__( 'Langkah 1: Minta Kode Verifikasi Klaim', 'archondigital-client-portal' ); ?></h2>
					<input type="hidden" name="action" value="ad_portal_request_claim" />
					<?php wp_nonce_field( 'ad_portal_request_claim', 'ad_claim_req_nonce' ); ?>
					<div class="ad-portal-field">
						<label for="ad-claim-req-ref"><?php echo esc_html__( 'Nomor Referensi Brief', 'archondigital-client-portal' ); ?></label>
						<input id="ad-claim-req-ref" name="reference_code" type="text" class="ad-input" required placeholder="BRF-YYYYMMDD-XXXXXX" value="<?php echo esc_attr( $prefill_ref ); ?>" />
					</div>
					<button type="submit" class="ad-overview-btn-secondary"><?php echo esc_html__( 'Kirim Kode Klaim ke Email', 'archondigital-client-portal' ); ?></button>
				</form>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-subcard ad-portal-form">
					<h2 class="ad-portal-h3"><?php echo esc_html__( 'Langkah 2: Konfirmasi Kode Klaim', 'archondigital-client-portal' ); ?></h2>
					<input type="hidden" name="action" value="ad_portal_confirm_claim" />
					<?php wp_nonce_field( 'ad_portal_confirm_claim', 'ad_claim_confirm_nonce' ); ?>
					<div class="ad-portal-field">
						<label for="ad-claim-confirm-ref"><?php echo esc_html__( 'Nomor Referensi Brief', 'archondigital-client-portal' ); ?></label>
						<input id="ad-claim-confirm-ref" name="reference_code" type="text" class="ad-input" required placeholder="BRF-YYYYMMDD-XXXXXX" value="<?php echo esc_attr( $prefill_ref ); ?>" />
					</div>
					<div class="ad-portal-field">
						<label for="ad-claim-confirm-token"><?php echo esc_html__( 'Kode Verifikasi Klaim dari Email', 'archondigital-client-portal' ); ?></label>
						<input id="ad-claim-confirm-token" name="claim_token" type="text" class="ad-input" required value="<?php echo esc_attr( $prefill_token ); ?>" />
					</div>
					<button type="submit" class="ad-overview-btn-primary"><?php echo esc_html__( 'Verifikasi & Klaim Brief', 'archondigital-client-portal' ); ?></button>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Service Requests tab: list, create from own brief, and submit additional info when requested.
	 */
	private function render_requests_tab( int $user_id ): void {
		$my_briefs  = $this->briefs->get_by_user( $user_id );
		$items      = $this->requests->get_by_user( $user_id );
		$statuses   = PortalHelpers::get_request_statuses();
		$services   = PortalHelpers::get_service_types();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only request prefill/highlight.
		$from_brief     = isset( $_GET['from_brief'] ) ? absint( wp_unslash( (string) $_GET['from_brief'] ) ) : 0;
		$highlight_req  = isset( $_GET['request_id'] ) ? absint( wp_unslash( (string) $_GET['request_id'] ) ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$briefs_base    = PortalHelpers::get_portal_url( array( 'tab' => 'briefs' ) );
		$new_brief_url  = add_query_arg( 'section', 'new', $briefs_base );
		?>
		<header class="ad-briefs-header-row">
			<div class="ad-briefs-header__text">
				<h1 class="ad-briefs-header__title"><?php echo esc_html__( 'Permintaan Layanan', 'archondigital-client-portal' ); ?></h1>
				<p class="ad-briefs-header__desc">
					<?php echo esc_html__( 'Ajukan permintaan layanan tambahan dari Client Brief yang sudah ada dan pantau status penanganannya.', 'archondigital-client-portal' ); ?>
				</p>
			</div>
		</header>

		<div class="ad-order-card ad-briefs-form-card">
			<h2 class="ad-order-card__title" style="margin-bottom:16px;"><?php echo esc_html__( 'Ajukan Permintaan Layanan dari Client Brief', 'archondigital-client-portal' ); ?></h2>
			<?php if ( empty( $my_briefs ) ) : ?>
				<p class="ad-portal-empty"><?php echo esc_html__( 'Anda memerlukan minimal satu Client Brief pada akun ini sebelum membuat permintaan layanan.', 'archondigital-client-portal' ); ?></p>
				<a class="ad-overview-btn-primary" href="<?php echo esc_url( $new_brief_url ); ?>"><?php echo esc_html__( 'Buat Client Brief Sekarang', 'archondigital-client-portal' ); ?></a>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-form">
					<input type="hidden" name="action" value="ad_portal_create_service_request" />
					<?php wp_nonce_field( 'ad_portal_create_service_request', 'ad_create_request_nonce' ); ?>
					<div class="ad-portal-grid-2">
						<div class="ad-portal-field">
							<label for="ad-req-brief"><?php echo esc_html__( 'Pilih Referensi Client Brief', 'archondigital-client-portal' ); ?></label>
							<select id="ad-req-brief" name="brief_id" class="ad-select" required>
								<?php foreach ( $my_briefs as $b ) : ?>
									<option value="<?php echo esc_attr( (string) $b->id ); ?>" <?php selected( $from_brief, (int) $b->id ); ?>>
										<?php echo esc_html( $b->reference_code . ' — ' . ( $services[ $b->service_type ] ?? $b->service_type ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="ad-portal-field">
							<label for="ad-req-title"><?php echo esc_html__( 'Judul Permintaan Layanan', 'archondigital-client-portal' ); ?></label>
							<input id="ad-req-title" name="title" type="text" class="ad-input" required minlength="4" maxlength="200" placeholder="<?php echo esc_attr__( 'Contoh: Implementasi Tahap 1 Website Toko', 'archondigital-client-portal' ); ?>" />
						</div>
					</div>
					<div class="ad-portal-field">
						<label for="ad-req-desc"><?php echo esc_html__( 'Ringkasan Kebutuhan Permintaan', 'archondigital-client-portal' ); ?></label>
						<textarea id="ad-req-desc" name="description" rows="3" class="ad-textarea" required minlength="15" maxlength="5000"></textarea>
					</div>
					<button type="submit" class="ad-overview-btn-primary"><?php echo esc_html__( 'Kirim Permintaan Layanan', 'archondigital-client-portal' ); ?></button>
				</form>
			<?php endif; ?>
		</div>

		<section class="ad-order-card" aria-labelledby="ad-req-list-heading">
			<div class="ad-order-card__head ad-briefs-card__head">
				<h2 id="ad-req-list-heading" class="ad-order-card__title"><?php echo esc_html__( 'Daftar Permintaan Layanan Anda', 'archondigital-client-portal' ); ?></h2>
				<span class="ad-briefs-card__count ad-tabular">
					<?php echo esc_html( sprintf( __( '%d Permintaan', 'archondigital-client-portal' ), count( $items ) ) ); ?>
				</span>
			</div>

			<div class="ad-briefs-req-detail-wrap">
				<?php if ( empty( $items ) ) : ?>
					<p class="ad-portal-empty" style="margin:0;"><?php echo esc_html__( 'Belum ada permintaan layanan pada akun Anda.', 'archondigital-client-portal' ); ?></p>
				<?php else : ?>
					<div class="ad-briefs-req-cards">
						<?php foreach ( $items as $req ) : ?>
							<?php
							$req_id         = (int) $req->id;
							$is_highlighted = ( $highlight_req > 0 && $highlight_req === $req_id );
							$req_badge      = $this->get_request_display_style( (string) $req->status );
							?>
							<article id="request-<?php echo esc_attr( (string) $req_id ); ?>" class="ad-portal-subcard <?php echo $is_highlighted ? 'ad-briefs-req-card--highlight' : ''; ?>">
								<div class="ad-portal-card-head">
									<div>
										<span class="ad-mono-meta"><?php echo esc_html( $req->reference_code ); ?></span>
										<h3 class="ad-portal-h3" style="margin-top:4px;"><?php echo esc_html( $req->title ); ?></h3>
									</div>
									<span class="ad-ov-badge <?php echo esc_attr( $req_badge['class'] ); ?>">
										<?php echo esc_html( $statuses[ $req->status ] ?? $req_badge['label'] ); ?>
									</span>
								</div>
								<p class="ad-portal-muted">
									<?php
									echo esc_html(
										sprintf(
											/* translators: 1: service label, 2: date */
											__( 'Layanan: %1$s · Tanggal: %2$s', 'archondigital-client-portal' ),
											$services[ $req->service_type ] ?? $req->service_type,
											PortalHelpers::format_date( $req->created_at )
										)
									);
									?>
								</p>
								<p><?php echo esc_html( $req->description ); ?></p>

								<?php if ( '' !== trim( (string) $req->additional_info ) ) : ?>
									<div class="ad-portal-alert ad-portal-alert--neutral" style="margin-top:10px;">
										<strong><?php echo esc_html__( 'Informasi Tambahan Terkirim:', 'archondigital-client-portal' ); ?></strong>
										<div style="white-space:pre-line;margin-top:4px;"><?php echo esc_html( $req->additional_info ); ?></div>
									</div>
								<?php endif; ?>

								<?php if ( 'need_more_info' === $req->status ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-form" style="margin-top:14px;">
										<input type="hidden" name="action" value="ad_portal_submit_request_info" />
										<input type="hidden" name="request_id" value="<?php echo esc_attr( (string) $req_id ); ?>" />
										<?php wp_nonce_field( 'ad_submit_request_info_' . $req_id, 'ad_req_info_nonce' ); ?>
										<div class="ad-portal-field">
											<label for="ad-add-info-<?php echo esc_attr( (string) $req_id ); ?>"><?php echo esc_html__( 'Diperlukan Informasi Tambahan — Kirim Balasan Anda:', 'archondigital-client-portal' ); ?></label>
											<textarea id="ad-add-info-<?php echo esc_attr( (string) $req_id ); ?>" name="additional_info" rows="3" class="ad-textarea" required minlength="5" maxlength="4000"></textarea>
										</div>
										<button type="submit" class="ad-overview-btn-primary"><?php echo esc_html__( 'Kirim Informasi Tambahan', 'archondigital-client-portal' ); ?></button>
									</form>
								<?php endif; ?>

								<div class="ad-portal-actions" style="margin-top:12px;">
									<a class="ad-overview-btn-secondary" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'messages', 'context_type' => 'request', 'context_id' => $req_id ) ) ); ?>"><?php echo esc_html__( 'Buka Percakapan', 'archondigital-client-portal' ); ?></a>
								</div>
							</article>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</section>
		<?php
	}

	/**
	 * Build filtered & paginated URL for Projects & Progress endpoint.
	 *
	 * @param string                    $base_url Projects endpoint base URL.
	 * @param array<string, string|int> $params   Filter/page/detail query params.
	 */
	private function build_projects_filter_url( string $base_url, array $params ): string {
		$query_args = array();

		if ( isset( $params['ad_prj_status'] ) && '' !== (string) $params['ad_prj_status'] && 'all' !== (string) $params['ad_prj_status'] ) {
			$query_args['ad_prj_status'] = sanitize_key( (string) $params['ad_prj_status'] );
		}
		if ( isset( $params['ad_prj_paged'] ) && (int) $params['ad_prj_paged'] > 1 ) {
			$query_args['ad_prj_paged'] = (int) $params['ad_prj_paged'];
		}
		if ( isset( $params['project_id'] ) && (int) $params['project_id'] > 0 ) {
			$query_args['project_id'] = (int) $params['project_id'];
		}

		return empty( $query_args ) ? $base_url : add_query_arg( $query_args, $base_url );
	}

	/**
	 * Map Client Portal project status slug to Stitch-aligned badge, label, progress bar class, and bucket.
	 *
	 * @return array{class: string, label: string, bar: string, bucket: string}
	 */
	private function get_project_display_style( string $status ): array {
		$labels = PortalHelpers::get_project_statuses();

		if ( 'completed' === $status ) {
			return array(
				'class'  => 'ad-ov-badge--success',
				'label'  => __( 'Selesai', 'archondigital-client-portal' ),
				'bar'    => 'is-completed',
				'bucket' => 'completed',
			);
		}

		if ( 'on_hold' === $status ) {
			return array(
				'class'  => 'ad-ov-badge--warning',
				'label'  => __( 'Ditunda', 'archondigital-client-portal' ),
				'bar'    => 'is-review',
				'bucket' => 'on_hold',
			);
		}

		if ( 'review' === $status || 'revision' === $status ) {
			return array(
				'class'  => 'ad-ov-badge--warning',
				'label'  => 'revision' === $status
					? __( 'Revisi', 'archondigital-client-portal' )
					: __( 'Review', 'archondigital-client-portal' ),
				'bar'    => 'is-review',
				'bucket' => 'in_progress',
			);
		}

		if ( 'planning' === $status ) {
			return array(
				'class'  => 'ad-ov-badge--info',
				'label'  => __( 'Perencanaan', 'archondigital-client-portal' ),
				'bar'    => 'is-active',
				'bucket' => 'in_progress',
			);
		}

		if ( 'in_progress' === $status ) {
			return array(
				'class'  => 'ad-ov-badge--info',
				'label'  => __( 'Sedang Dikerjakan', 'archondigital-client-portal' ),
				'bar'    => 'is-active',
				'bucket' => 'in_progress',
			);
		}

		return array(
			'class'  => 'ad-ov-badge--neutral',
			'label'  => $labels[ $status ] ?? $status,
			'bar'    => 'is-active',
			'bucket' => 'in_progress',
		);
	}

	/**
	 * Projects tab: Stitch-aligned Projects & Progress grid, status filters, optional pagination,
	 * empty state, and ownership-verified detail view (`?project_id=`).
	 */
	private function render_projects_tab( int $user_id ): void {
		$projects_base = PortalHelpers::get_portal_url( array( 'tab' => 'projects' ) );

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filter, pagination, and detail state.
		$selected_project_id = isset( $_GET['project_id'] ) ? absint( wp_unslash( (string) $_GET['project_id'] ) ) : 0;
		$active_filter       = isset( $_GET['ad_prj_status'] ) ? sanitize_key( wp_unslash( (string) $_GET['ad_prj_status'] ) ) : 'all';
		$requested_page      = isset( $_GET['ad_prj_paged'] ) ? max( 1, absint( wp_unslash( (string) $_GET['ad_prj_paged'] ) ) ) : 1;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$allowed_filters = array( 'all', 'in_progress', 'completed', 'on_hold' );
		if ( ! in_array( $active_filter, $allowed_filters, true ) ) {
			$active_filter = 'all';
		}

		if ( $selected_project_id > 0 ) {
			$this->render_single_project_detail( $user_id, $selected_project_id, $projects_base, $active_filter );
			return;
		}

		$all_projects = $this->projects->get_by_user( $user_id );
		$total_count  = count( $all_projects );

		$in_progress_items = array();
		$on_hold_items     = array();
		$completed_items   = array();

		foreach ( $all_projects as $prj ) {
			$style = $this->get_project_display_style( (string) $prj->status );
			if ( 'completed' === $style['bucket'] ) {
				$completed_items[] = $prj;
			} elseif ( 'on_hold' === $style['bucket'] ) {
				$on_hold_items[] = $prj;
			} else {
				$in_progress_items[] = $prj;
			}
		}

		$counts = array(
			'all'         => $total_count,
			'in_progress' => count( $in_progress_items ),
			'completed'   => count( $completed_items ),
			'on_hold'     => count( $on_hold_items ),
		);

		if ( 'in_progress' === $active_filter ) {
			$filtered_projects = $in_progress_items;
		} elseif ( 'completed' === $active_filter ) {
			$filtered_projects = $completed_items;
		} elseif ( 'on_hold' === $active_filter ) {
			$filtered_projects = $on_hold_items;
		} else {
			$filtered_projects = $all_projects;
		}

		$per_page       = 12;
		$total_filtered = count( $filtered_projects );
		$needs_paging   = $total_filtered > $per_page;
		$total_pages    = $needs_paging ? (int) ceil( $total_filtered / $per_page ) : 1;
		$safe_page      = min( $requested_page, $total_pages );
		$offset         = ( $safe_page - 1 ) * $per_page;
		$paged_projects = $needs_paging ? array_slice( $filtered_projects, $offset, $per_page ) : $filtered_projects;
		$range_start    = $total_filtered > 0 ? $offset + 1 : 0;
		$range_end      = $total_filtered > 0 ? min( $total_filtered, $offset + count( $paged_projects ) ) : 0;

		$filter_tabs = array(
			'all'         => sprintf( __( 'Semua (%d)', 'archondigital-client-portal' ), $counts['all'] ),
			'in_progress' => sprintf( __( 'Sedang Berjalan (%d)', 'archondigital-client-portal' ), $counts['in_progress'] ),
			'completed'   => sprintf( __( 'Selesai (%d)', 'archondigital-client-portal' ), $counts['completed'] ),
			'on_hold'     => sprintf( __( 'Ditunda (%d)', 'archondigital-client-portal' ), $counts['on_hold'] ),
		);
		?>
		<header class="ad-projects-header-row">
			<div class="ad-projects-header__text">
				<h1 class="ad-projects-header__title"><?php echo esc_html__( 'Proyek & Progress', 'archondigital-client-portal' ); ?></h1>
				<p class="ad-projects-header__desc">
					<?php echo esc_html__( 'Pantau tahapan pengerjaan website, milestone, dan aktivitas terbaru dari tim ArchonDigital.', 'archondigital-client-portal' ); ?>
				</p>
			</div>

			<?php if ( $total_count > 0 ) : ?>
				<nav class="ad-projects-filters" aria-label="<?php echo esc_attr__( 'Filter status proyek', 'archondigital-client-portal' ); ?>">
					<?php foreach ( $filter_tabs as $filter_key => $filter_label ) : ?>
						<?php
						$is_active  = ( $active_filter === $filter_key );
						$filter_url = $this->build_projects_filter_url(
							$projects_base,
							array( 'ad_prj_status' => $filter_key )
						);
						?>
						<a
							class="ad-projects-filter-tab <?php echo $is_active ? 'is-active' : ''; ?>"
							href="<?php echo esc_url( $filter_url ); ?>"
							<?php echo $is_active ? 'aria-current="true"' : ''; ?>
						>
							<?php echo esc_html( $filter_label ); ?>
						</a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
		</header>

		<?php if ( 0 === $total_count ) : ?>
			<section class="ad-projects-empty-card" aria-label="<?php echo esc_attr__( 'Belum Ada Proyek', 'archondigital-client-portal' ); ?>">
				<div class="ad-orders-empty__icon" aria-hidden="true">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
				</div>
				<h2 class="ad-orders-empty__title"><?php echo esc_html__( 'Belum Ada Proyek', 'archondigital-client-portal' ); ?></h2>
				<p class="ad-orders-empty__desc">
					<?php echo esc_html__( 'Belum ada proyek aktif atau selesai pada akun Anda. Proyek akan tampil di sini setelah Client Brief atau permintaan layanan Anda disetujui dan dimulai oleh tim ArchonDigital.', 'archondigital-client-portal' ); ?>
				</p>
				<a class="ad-overview-btn-primary" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'briefs', 'section' => 'new' ) ) ); ?>">
					<?php echo esc_html__( '+ Ajukan Brief Baru', 'archondigital-client-portal' ); ?>
				</a>
			</section>
		<?php elseif ( empty( $paged_projects ) ) : ?>
			<section class="ad-projects-empty-card" aria-label="<?php echo esc_attr__( 'Tidak Ada Proyek yang Cocok', 'archondigital-client-portal' ); ?>">
				<div class="ad-orders-empty__icon" aria-hidden="true">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
				</div>
				<h2 class="ad-orders-empty__title"><?php echo esc_html__( 'Tidak Ada Proyek pada Status Ini', 'archondigital-client-portal' ); ?></h2>
				<p class="ad-orders-empty__desc">
					<?php echo esc_html__( 'Tidak ditemukan proyek yang sesuai dengan filter status yang sedang dipilih.', 'archondigital-client-portal' ); ?>
				</p>
				<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $projects_base ); ?>">
					<?php echo esc_html__( 'Tampilkan Semua Proyek', 'archondigital-client-portal' ); ?>
				</a>
			</section>
		<?php elseif ( 'all' === $active_filter && ! $needs_paging ) : ?>
			<?php if ( ! empty( $in_progress_items ) ) : ?>
				<section class="ad-projects-section-group" aria-labelledby="ad-projects-active-heading">
					<h2 id="ad-projects-active-heading" class="ad-projects-section-title"><?php echo esc_html__( 'Proyek Aktif', 'archondigital-client-portal' ); ?></h2>
					<div class="ad-projects-grid">
						<?php foreach ( $in_progress_items as $prj ) : ?>
							<?php $this->render_project_card( $prj, $projects_base, $active_filter ); ?>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<?php if ( ! empty( $on_hold_items ) ) : ?>
				<section class="ad-projects-section-group" aria-labelledby="ad-projects-hold-heading">
					<h2 id="ad-projects-hold-heading" class="ad-projects-section-title"><?php echo esc_html__( 'Proyek Ditunda', 'archondigital-client-portal' ); ?></h2>
					<div class="ad-projects-grid">
						<?php foreach ( $on_hold_items as $prj ) : ?>
							<?php $this->render_project_card( $prj, $projects_base, $active_filter ); ?>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<?php if ( ! empty( $completed_items ) ) : ?>
				<section class="ad-projects-section-group" aria-labelledby="ad-projects-completed-heading">
					<h2 id="ad-projects-completed-heading" class="ad-projects-section-title"><?php echo esc_html__( 'Proyek Selesai', 'archondigital-client-portal' ); ?></h2>
					<div class="ad-projects-grid">
						<?php foreach ( $completed_items as $prj ) : ?>
							<?php $this->render_project_card( $prj, $projects_base, $active_filter ); ?>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>
		<?php else : ?>
			<section class="ad-projects-section-group" aria-label="<?php echo esc_attr__( 'Daftar Proyek', 'archondigital-client-portal' ); ?>">
				<div class="ad-projects-grid">
					<?php foreach ( $paged_projects as $prj ) : ?>
						<?php $this->render_project_card( $prj, $projects_base, $active_filter ); ?>
					<?php endforeach; ?>
				</div>
			</section>

			<?php if ( $needs_paging ) : ?>
				<footer class="ad-projects-pagination-card" aria-label="<?php echo esc_attr__( 'Navigasi halaman proyek', 'archondigital-client-portal' ); ?>">
					<p class="ad-orders-pagination__info ad-tabular">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: first item, 2: last item, 3: total items */
								__( 'Menampilkan %1$d–%2$d dari %3$d proyek', 'archondigital-client-portal' ),
								$range_start,
								$range_end,
								$total_filtered
							)
						);
						?>
					</p>
					<div class="ad-orders-pagination__controls">
						<?php if ( $safe_page > 1 ) : ?>
							<a
								class="ad-orders-page-btn"
								href="<?php echo esc_url( $this->build_projects_filter_url( $projects_base, array( 'ad_prj_status' => $active_filter, 'ad_prj_paged' => $safe_page - 1 ) ) ); ?>"
							>
								<?php echo esc_html__( 'Sebelumnya', 'archondigital-client-portal' ); ?>
							</a>
						<?php else : ?>
							<span class="ad-orders-page-btn is-disabled" aria-disabled="true"><?php echo esc_html__( 'Sebelumnya', 'archondigital-client-portal' ); ?></span>
						<?php endif; ?>

						<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
							<?php if ( $p === $safe_page ) : ?>
								<span class="ad-orders-page-num is-active ad-tabular" aria-current="page"><?php echo esc_html( (string) $p ); ?></span>
							<?php else : ?>
								<a
									class="ad-orders-page-num ad-tabular"
									href="<?php echo esc_url( $this->build_projects_filter_url( $projects_base, array( 'ad_prj_status' => $active_filter, 'ad_prj_paged' => $p ) ) ); ?>"
								>
									<?php echo esc_html( (string) $p ); ?>
								</a>
							<?php endif; ?>
						<?php endfor; ?>

						<?php if ( $safe_page < $total_pages ) : ?>
							<a
								class="ad-orders-page-btn"
								href="<?php echo esc_url( $this->build_projects_filter_url( $projects_base, array( 'ad_prj_status' => $active_filter, 'ad_prj_paged' => $safe_page + 1 ) ) ); ?>"
							>
								<?php echo esc_html__( 'Berikutnya', 'archondigital-client-portal' ); ?>
							</a>
						<?php else : ?>
							<span class="ad-orders-page-btn is-disabled" aria-disabled="true"><?php echo esc_html__( 'Berikutnya', 'archondigital-client-portal' ); ?></span>
						<?php endif; ?>
					</div>
				</footer>
			<?php endif; ?>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render a single Stitch-aligned project card from actual Client Portal project data.
	 */
	private function render_project_card( object $prj, string $projects_base, string $active_filter ): void {
		$project_id   = (int) $prj->id;
		$project_code = trim( (string) ( $prj->project_code ?? '' ) );
		$status_slug  = (string) ( $prj->status ?? 'planning' );
		$style        = $this->get_project_display_style( $status_slug );
		$pct          = max( 0, min( 100, (int) $prj->progress ) );
		$start_label  = PortalHelpers::format_date( $prj->start_date ?? null, false );
		$target_label = PortalHelpers::format_date( $prj->target_date ?? null, false );
		$updated_lbl  = PortalHelpers::format_date( $prj->updated_at ?? null, false );
		$desc_raw     = trim( (string) ( $prj->description ?? '' ) );
		$updates      = $this->projects->get_updates( $project_id );
		$latest_note  = ( ! empty( $updates ) && '' !== trim( (string) $updates[0]->note ) )
			? trim( (string) $updates[0]->note )
			: '';
		$detail_url   = $this->build_projects_filter_url(
			$projects_base,
			array(
				'ad_prj_status' => $active_filter,
				'project_id'    => $project_id,
			)
		);
		$is_completed = ( 'completed' === $style['bucket'] );
		?>
		<article id="project-<?php echo esc_attr( (string) $project_id ); ?>" class="ad-project-card">
			<div class="ad-project-card__top">
				<header class="ad-project-card__head">
					<div class="ad-project-card__titles">
						<?php if ( '' !== $project_code ) : ?>
							<span class="ad-project-card__code ad-tabular"><?php echo esc_html( $project_code ); ?></span>
						<?php endif; ?>
						<h3 class="ad-project-card__title"><?php echo esc_html( (string) $prj->name ); ?></h3>
					</div>
					<span class="ad-ov-badge <?php echo esc_attr( $style['class'] ); ?> ad-project-card__badge">
						<?php echo esc_html( $style['label'] ); ?>
					</span>
				</header>

				<?php if ( '—' !== $start_label || '—' !== $target_label ) : ?>
					<div class="ad-project-card__dates ad-tabular">
						<?php if ( '—' !== $start_label ) : ?>
							<span class="ad-project-card__date-item">
								<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
								<span><?php echo esc_html( sprintf( __( 'Mulai: %s', 'archondigital-client-portal' ), $start_label ) ); ?></span>
							</span>
						<?php endif; ?>
						<?php if ( '—' !== $target_label ) : ?>
							<span class="ad-project-card__date-item">
								<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
								<span><?php echo esc_html( sprintf( __( 'Target: %s', 'archondigital-client-portal' ), $target_label ) ); ?></span>
							</span>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<div class="ad-project-card__progress">
					<div class="ad-project-card__progress-row">
						<span class="ad-project-card__progress-label"><?php echo esc_html__( 'Progress Pengerjaan', 'archondigital-client-portal' ); ?></span>
						<strong class="ad-project-card__progress-val ad-tabular <?php echo $is_completed ? 'is-completed' : ''; ?>">
							<?php echo esc_html( (string) $pct ); ?>%
						</strong>
					</div>
					<div
						class="ad-overview-progress"
						role="progressbar"
						aria-label="<?php echo esc_attr( sprintf( __( 'Progress %s', 'archondigital-client-portal' ), (string) $prj->name ) ); ?>"
						aria-valuenow="<?php echo esc_attr( (string) $pct ); ?>"
						aria-valuemin="0"
						aria-valuemax="100"
					>
						<div class="ad-overview-progress__bar <?php echo esc_attr( $style['bar'] ); ?>" style="width:<?php echo esc_attr( (string) $pct ); ?>%;"></div>
					</div>
				</div>

				<?php if ( '' !== $desc_raw ) : ?>
					<p class="ad-project-card__summary">
						<?php echo esc_html( wp_trim_words( $desc_raw, 22 ) ); ?>
					</p>
				<?php endif; ?>

				<?php if ( '' !== $latest_note ) : ?>
					<p class="ad-project-card__activity">
						<?php echo esc_html( sprintf( __( 'Aktivitas terbaru: %s', 'archondigital-client-portal' ), wp_trim_words( $latest_note, 16 ) ) ); ?>
					</p>
				<?php endif; ?>
			</div>

			<footer class="ad-project-card__foot">
				<span class="ad-project-card__updated ad-tabular">
					<?php
					if ( $is_completed && '—' !== $updated_lbl ) {
						echo esc_html( sprintf( __( 'Selesai: %s', 'archondigital-client-portal' ), $updated_lbl ) );
					} elseif ( '—' !== $updated_lbl ) {
						echo esc_html( sprintf( __( 'Diperbarui: %s', 'archondigital-client-portal' ), $updated_lbl ) );
					} else {
						echo esc_html__( 'Menunggu pembaruan', 'archondigital-client-portal' );
					}
					?>
				</span>
				<a
					class="<?php echo $is_completed ? 'ad-project-card__cta-secondary' : 'ad-project-card__cta-primary'; ?>"
					href="<?php echo esc_url( $detail_url ); ?>"
				>
					<span><?php echo esc_html__( 'Lihat Detail', 'archondigital-client-portal' ); ?></span>
					<?php if ( ! $is_completed ) : ?>
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<line x1="5" y1="12" x2="19" y2="12"></line>
							<polyline points="12 5 19 12 12 19"></polyline>
						</svg>
					<?php endif; ?>
				</a>
			</footer>
		</article>
		<?php
	}

	/**
	 * Render ownership-verified Project Details view (`?project_id=<id>`) on the `projects` endpoint.
	 * Uses strictly owner-scoped Client Portal records (ad_projects, ad_project_updates, ad_messages,
	 * and linked brief/request metadata when owned by the authenticated customer).
	 */
	private function render_single_project_detail( int $user_id, int $project_id, string $projects_base, string $active_filter ): void {
		$prj      = $this->projects->find_for_user( $project_id, $user_id );
		$back_url = $this->build_projects_filter_url( $projects_base, array( 'ad_prj_status' => $active_filter ) );

		if ( null === $prj ) {
			?>
			<section class="ad-projects-empty-card" aria-label="<?php echo esc_attr__( 'Proyek Tidak Ditemukan', 'archondigital-client-portal' ); ?>">
				<div class="ad-orders-empty__icon" aria-hidden="true">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
				</div>
				<h1 class="ad-orders-empty__title"><?php echo esc_html__( 'Proyek Tidak Ditemukan', 'archondigital-client-portal' ); ?></h1>
				<p class="ad-orders-empty__desc">
					<?php echo esc_html__( 'Proyek yang Anda minta tidak tersedia atau tidak termasuk dalam akun pelanggan Anda.', 'archondigital-client-portal' ); ?>
				</p>
				<a class="ad-overview-btn-primary" href="<?php echo esc_url( $back_url ); ?>">
					<?php echo esc_html__( 'Kembali ke Proyek & Progress', 'archondigital-client-portal' ); ?>
				</a>
			</section>
			<?php
			return;
		}

		$status_slug  = (string) ( $prj->status ?? 'planning' );
		$style        = $this->get_project_display_style( $status_slug );
		$pct          = max( 0, min( 100, (int) $prj->progress ) );
		$project_code = trim( (string) ( $prj->project_code ?? '' ) );
		$desc_raw     = trim( (string) ( $prj->description ?? '' ) );
		$start_label  = PortalHelpers::format_date( $prj->start_date ?? null, false );
		$target_label = PortalHelpers::format_date( $prj->target_date ?? null, false );
		$updated_lbl  = PortalHelpers::format_date( $prj->updated_at ?? null, true );
		$staging_url  = PortalHelpers::sanitize_http_url( (string) ( $prj->staging_url ?? '' ) );
		$updates      = $this->projects->get_updates( (int) $prj->id );
		$statuses     = PortalHelpers::get_project_statuses();
		$services     = PortalHelpers::get_service_types();
		$discuss_url  = PortalHelpers::get_portal_url(
			array(
				'tab'          => 'messages',
				'context_type' => 'project',
				'context_id'   => (int) $prj->id,
			)
		);

		// Resolve optional linked service request / brief owned by this customer (strict owner scope).
		$linked_request_ref = '';
		$service_label      = '';
		$request_id         = isset( $prj->request_id ) ? (int) $prj->request_id : 0;
		$brief_id           = isset( $prj->brief_id ) ? (int) $prj->brief_id : 0;

		if ( $request_id > 0 ) {
			$req = $this->requests->find_for_user( $request_id, $user_id );
			if ( null !== $req ) {
				$linked_request_ref = trim( (string) ( $req->reference_code ?? '' ) );
				$stype              = (string) ( $req->service_type ?? '' );
				if ( '' !== $stype ) {
					$service_label = $services[ $stype ] ?? $stype;
				}
			}
		}

		if ( ( '' === $service_label || '' === $linked_request_ref ) && $brief_id > 0 ) {
			$brf = $this->briefs->find_for_user( $brief_id, $user_id );
			if ( null !== $brf ) {
				if ( '' === $linked_request_ref ) {
					$linked_request_ref = trim( (string) ( $brf->reference_code ?? '' ) );
				}
				if ( '' === $service_label ) {
					$stype = (string) ( $brf->service_type ?? '' );
					if ( '' !== $stype ) {
						$service_label = $services[ $stype ] ?? $stype;
					}
				}
			}
		}

		// Resolve project update authors safely using cached WP_User lookups.
		$author_cache = array();
		$resolve_user_name = static function ( int $uid ) use ( &$author_cache ): string {
			if ( $uid <= 0 ) {
				return '';
			}
			if ( ! array_key_exists( $uid, $author_cache ) ) {
				$wp_user             = get_userdata( $uid );
				$author_cache[ $uid ] = ( $wp_user instanceof \WP_User && '' !== trim( (string) $wp_user->display_name ) )
					? trim( (string) $wp_user->display_name )
					: '';
			}
			return $author_cache[ $uid ];
		};

		// Real workflow stages from PortalHelpers::get_project_statuses().
		$workflow_stages = array(
			array( 'key' => 'planning', 'label' => __( 'Perencanaan', 'archondigital-client-portal' ) ),
			array( 'key' => 'in_progress', 'label' => __( 'Sedang Dikerjakan', 'archondigital-client-portal' ) ),
			array( 'key' => 'review', 'label' => __( 'Review', 'archondigital-client-portal' ) ),
			array( 'key' => 'revision', 'label' => __( 'Revisi', 'archondigital-client-portal' ) ),
			array( 'key' => 'completed', 'label' => __( 'Selesai', 'archondigital-client-portal' ) ),
		);
		$stage_keys         = array_column( $workflow_stages, 'key' );
		$current_stage_idx  = array_search( $status_slug, $stage_keys, true );
		$is_on_hold         = ( 'on_hold' === $status_slug );
		$is_completed       = ( 'completed' === $status_slug );

		// Chronological progress stage updates (oldest -> newest) for Milestone / Stages section.
		$stage_updates_chron = ! empty( $updates ) ? array_reverse( $updates ) : array();

		// Project-related messages strictly scoped to project & owner.
		$thread_messages = $this->messages->get_thread( 'project', (int) $prj->id, $user_id, false );
		$preview_msgs    = ! empty( $thread_messages ) ? array_slice( $thread_messages, -3 ) : array();

		// Header metadata segments using strictly verified values.
		$header_meta_parts = array();
		if ( '' !== $service_label ) {
			$header_meta_parts[] = $service_label;
		} elseif ( '' !== $project_code ) {
			$header_meta_parts[] = $project_code;
		}
		if ( '—' !== $start_label ) {
			$header_meta_parts[] = sprintf( __( 'Mulai: %s', 'archondigital-client-portal' ), $start_label );
		}
		if ( '—' !== $target_label ) {
			$header_meta_parts[] = sprintf( __( 'Target Selesai: %s', 'archondigital-client-portal' ), $target_label );
		}
		if ( '—' !== $updated_lbl ) {
			$header_meta_parts[] = sprintf( __( 'Diperbarui: %s', 'archondigital-client-portal' ), $updated_lbl );
		}
		?>
		<!-- 1. Project Overview Header Banner -->
		<section class="ad-order-card ad-pdetail-header" aria-labelledby="ad-project-detail-heading">
			<div class="ad-pdetail-header__main">
				<?php if ( '' !== $project_code ) : ?>
					<p class="ad-order-header__eyebrow ad-tabular"><?php echo esc_html( $project_code ); ?></p>
				<?php endif; ?>
				<div class="ad-order-header__title-row">
					<h1 id="ad-project-detail-heading" class="ad-order-header__title"><?php echo esc_html( (string) $prj->name ); ?></h1>
					<span class="ad-ov-badge <?php echo esc_attr( $style['class'] ); ?>">
						<?php echo esc_html( $style['label'] ); ?>
					</span>
				</div>
				<?php if ( ! empty( $header_meta_parts ) ) : ?>
					<p class="ad-order-header__meta ad-tabular">
						<?php echo esc_html( implode( ' • ', $header_meta_parts ) ); ?>
					</p>
				<?php endif; ?>
			</div>

			<div class="ad-pdetail-header__aside">
				<div class="ad-pdetail-header__metric">
					<span class="ad-pdetail-header__metric-label"><?php echo esc_html__( 'Progress Keseluruhan', 'archondigital-client-portal' ); ?></span>
					<strong class="ad-pdetail-header__metric-val ad-tabular <?php echo $is_completed ? 'is-completed' : ''; ?>">
						<?php echo esc_html( (string) $pct ); ?>%
					</strong>
				</div>

				<div class="ad-pdetail-header__actions">
					<?php if ( '' !== $staging_url ) : ?>
						<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $staging_url ); ?>" target="_blank" rel="noopener noreferrer">
							<span><?php echo esc_html__( 'Buka Staging', 'archondigital-client-portal' ); ?></span>
							<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
						</a>
					<?php endif; ?>
					<a class="ad-overview-btn-primary" href="<?php echo esc_url( $discuss_url ); ?>">
						<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
						<span><?php echo esc_html__( 'Kirim Pesan', 'archondigital-client-portal' ); ?></span>
					</a>
				</div>
			</div>
		</section>

		<!-- 2. Visual Workflow Stages Stepper -->
		<section class="ad-order-card ad-pdetail-stages-card" aria-labelledby="ad-project-stages-heading">
			<div class="ad-pdetail-stages-head">
				<h2 id="ad-project-stages-heading" class="ad-order-card__title"><?php echo esc_html__( 'Tahapan Pengerjaan', 'archondigital-client-portal' ); ?></h2>
				<?php if ( $is_on_hold ) : ?>
					<span class="ad-ov-badge ad-ov-badge--warning">
						<?php echo esc_html__( 'Status Saat Ini: Ditunda', 'archondigital-client-portal' ); ?>
					</span>
				<?php endif; ?>
			</div>

			<ol class="ad-pdetail-stepper">
				<?php
				$total_stages = count( $workflow_stages );
				foreach ( $workflow_stages as $idx => $stage ) :
					$step_num     = $idx + 1;
					$is_last      = ( $idx === $total_stages - 1 );
					$step_state   = 'upcoming';
					$line_done    = false;

					if ( ! $is_on_hold && false !== $current_stage_idx ) {
						if ( $is_completed || $idx < $current_stage_idx ) {
							$step_state = 'done';
							$line_done  = ( $idx < $current_stage_idx ) || $is_completed;
						} elseif ( $idx === $current_stage_idx ) {
							$step_state = 'current';
						}
					}
					?>
					<li class="ad-pdetail-step is-<?php echo esc_attr( $step_state ); ?>">
						<div class="ad-pdetail-step__track">
							<span class="ad-pdetail-step__dot ad-tabular" aria-hidden="true">
								<?php if ( 'done' === $step_state ) : ?>
									<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.75" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
								<?php else : ?>
									<?php echo esc_html( (string) $step_num ); ?>
								<?php endif; ?>
							</span>
							<?php if ( ! $is_last ) : ?>
								<span class="ad-pdetail-step__line <?php echo $line_done ? 'is-done' : ''; ?>" aria-hidden="true"></span>
							<?php endif; ?>
						</div>
						<span class="ad-pdetail-step__label">
							<?php echo esc_html( $stage['label'] ); ?>
						</span>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>

		<!-- 3. Main Two-Column Grid (7fr Left / 5fr Right on Desktop) -->
		<div class="ad-pdetail-grid">
			<!-- Left Column: Overview, Stage Updates / Progress, Activity -->
			<div class="ad-pdetail-col ad-pdetail-col--primary">
				<!-- Project Overview & Description -->
				<section class="ad-order-card ad-project-detail-overview" aria-labelledby="ad-project-progress-heading">
					<div class="ad-order-card__head">
						<h2 id="ad-project-progress-heading" class="ad-order-card__title"><?php echo esc_html__( 'Ringkasan & Deskripsi Proyek', 'archondigital-client-portal' ); ?></h2>
					</div>
					<div class="ad-project-detail-overview__body">
						<div class="ad-project-card__progress">
							<div class="ad-project-card__progress-row">
								<span class="ad-project-card__progress-label"><?php echo esc_html__( 'Progress Pengerjaan', 'archondigital-client-portal' ); ?></span>
								<strong class="ad-project-card__progress-val ad-tabular <?php echo $is_completed ? 'is-completed' : ''; ?>">
									<?php echo esc_html( (string) $pct ); ?>%
								</strong>
							</div>
							<div
								class="ad-overview-progress"
								role="progressbar"
								aria-valuenow="<?php echo esc_attr( (string) $pct ); ?>"
								aria-valuemin="0"
								aria-valuemax="100"
							>
								<div class="ad-overview-progress__bar <?php echo esc_attr( $style['bar'] ); ?>" style="width:<?php echo esc_attr( (string) $pct ); ?>%;"></div>
							</div>
						</div>

						<?php if ( '' !== $desc_raw ) : ?>
							<div class="ad-project-detail-desc">
								<?php echo wp_kses_post( wpautop( esc_html( $desc_raw ) ) ); ?>
							</div>
						<?php else : ?>
							<p class="ad-portal-muted" style="margin:0;"><?php echo esc_html__( 'Belum ada deskripsi tambahan yang dicantumkan untuk proyek ini.', 'archondigital-client-portal' ); ?></p>
						<?php endif; ?>
					</div>
				</section>

				<!-- Project Progress Stages (from actual ad_project_updates records) -->
				<section class="ad-order-card" aria-labelledby="ad-project-milestones-heading">
					<div class="ad-order-card__head">
						<h2 id="ad-project-milestones-heading" class="ad-order-card__title"><?php echo esc_html__( 'Riwayat Tahapan & Progres', 'archondigital-client-portal' ); ?></h2>
					</div>
					<?php if ( empty( $stage_updates_chron ) ) : ?>
						<div class="ad-project-detail-overview__body">
							<p class="ad-portal-muted" style="margin:0;">
								<?php echo esc_html__( 'Belum ada pembaruan tahapan atau milestone yang tercatat untuk proyek ini.', 'archondigital-client-portal' ); ?>
							</p>
						</div>
					<?php else : ?>
						<ul class="ad-pdetail-stage-list">
							<?php foreach ( $stage_updates_chron as $stage_idx => $upd ) : ?>
								<?php
								$upd_status    = (string) $upd->status;
								$upd_pct       = max( 0, min( 100, (int) $upd->progress ) );
								$upd_style     = $this->get_project_display_style( $upd_status );
								$upd_label     = $statuses[ $upd_status ] ?? $upd_style['label'];
								$upd_note      = trim( (string) ( $upd->note ?? '' ) );
								$upd_date      = PortalHelpers::format_date( (string) $upd->created_at, false );
								$is_stage_done = ( 'completed' === $upd_status || 100 === $upd_pct );
								?>
								<li class="ad-pdetail-stage-row <?php echo ! $is_stage_done && $stage_idx === count( $stage_updates_chron ) - 1 ? 'is-highlighted' : ''; ?>">
									<div class="ad-pdetail-stage-row__left">
										<span class="ad-pdetail-stage-row__icon <?php echo $is_stage_done ? 'is-done' : 'is-active'; ?>" aria-hidden="true">
											<?php if ( $is_stage_done ) : ?>
												<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
											<?php else : ?>
												<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
											<?php endif; ?>
										</span>
										<div class="ad-pdetail-stage-row__info">
											<p class="ad-pdetail-stage-row__title ad-tabular">
												<?php echo esc_html( sprintf( '%d. %s (%d%%)', $stage_idx + 1, $upd_label, $upd_pct ) ); ?>
											</p>
											<?php if ( '—' !== $upd_date ) : ?>
												<p class="ad-pdetail-stage-row__date ad-tabular">
													<?php
													echo esc_html(
														$is_stage_done
															? sprintf( __( 'Selesai: %s', 'archondigital-client-portal' ), $upd_date )
															: sprintf( __( 'Diperbarui: %s', 'archondigital-client-portal' ), $upd_date )
													);
													?>
												</p>
											<?php endif; ?>
											<?php if ( '' !== $upd_note ) : ?>
												<p class="ad-pdetail-stage-row__note"><?php echo esc_html( $upd_note ); ?></p>
											<?php endif; ?>
										</div>
									</div>
									<span class="ad-ov-badge <?php echo esc_attr( $upd_style['class'] ); ?> ad-pdetail-stage-row__badge">
										<?php echo esc_html( $upd_style['label'] ); ?>
									</span>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>

				<!-- Project Activity (Chronological Actual Updates with Author & Timestamp) -->
				<section class="ad-order-card" aria-labelledby="ad-project-updates-heading">
					<div class="ad-order-card__head">
						<h2 id="ad-project-updates-heading" class="ad-order-card__title"><?php echo esc_html__( 'Update Pengerjaan Terbaru', 'archondigital-client-portal' ); ?></h2>
					</div>
					<?php if ( empty( $updates ) ) : ?>
						<div class="ad-project-detail-overview__body">
							<p class="ad-portal-muted" style="margin:0;"><?php echo esc_html__( 'Belum ada aktivitas pembaruan proyek yang tercatat.', 'archondigital-client-portal' ); ?></p>
						</div>
					<?php else : ?>
						<ul class="ad-pdetail-activity-list">
							<?php foreach ( $updates as $upd ) : ?>
								<?php
								$upd_status  = (string) $upd->status;
								$upd_style   = $this->get_project_display_style( $upd_status );
								$upd_label   = $statuses[ $upd_status ] ?? $upd_style['label'];
								$upd_pct     = max( 0, min( 100, (int) $upd->progress ) );
								$upd_note    = trim( (string) ( $upd->note ?? '' ) );
								$author_name = $resolve_user_name( isset( $upd->author_id ) ? (int) $upd->author_id : 0 );
								?>
								<li class="ad-pdetail-activity-item">
									<div class="ad-pdetail-activity-item__top">
										<p class="ad-pdetail-activity-item__title ad-tabular">
											<?php echo esc_html( sprintf( __( 'Status: %1$s (%2$d%%)', 'archondigital-client-portal' ), $upd_label, $upd_pct ) ); ?>
										</p>
										<span class="ad-pdetail-activity-item__time ad-tabular">
											<?php echo esc_html( PortalHelpers::format_date( (string) $upd->created_at ) ); ?>
										</span>
									</div>
									<?php if ( '' !== $upd_note ) : ?>
										<p class="ad-pdetail-activity-item__desc"><?php echo esc_html( $upd_note ); ?></p>
									<?php endif; ?>
									<?php if ( '' !== $author_name ) : ?>
										<p class="ad-pdetail-activity-item__author">
											<?php echo esc_html( sprintf( __( 'Diperbarui oleh: %s', 'archondigital-client-portal' ), $author_name ) ); ?>
										</p>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>
			</div>

			<!-- Right Column: Project Info & Related Project Messages -->
			<aside class="ad-pdetail-col ad-pdetail-col--secondary" aria-label="<?php echo esc_attr__( 'Informasi dan Percakapan Proyek', 'archondigital-client-portal' ); ?>">
				<section class="ad-order-card ad-order-side-card" aria-labelledby="ad-project-info-heading">
					<h2 id="ad-project-info-heading" class="ad-order-side-card__title"><?php echo esc_html__( 'Informasi Proyek', 'archondigital-client-portal' ); ?></h2>
					<dl class="ad-order-meta-dl">
						<?php if ( '' !== $project_code ) : ?>
							<div class="ad-order-meta-dl__row">
								<dt><?php echo esc_html__( 'Kode Proyek', 'archondigital-client-portal' ); ?></dt>
								<dd class="ad-order-meta-dl__val--strong ad-tabular"><?php echo esc_html( $project_code ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( '' !== $linked_request_ref ) : ?>
							<div class="ad-order-meta-dl__row">
								<dt><?php echo esc_html__( 'Referensi Brief / Layanan', 'archondigital-client-portal' ); ?></dt>
								<dd class="ad-order-meta-dl__val--strong ad-tabular"><?php echo esc_html( $linked_request_ref ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( '' !== $service_label ) : ?>
							<div class="ad-order-meta-dl__row">
								<dt><?php echo esc_html__( 'Kategori Layanan', 'archondigital-client-portal' ); ?></dt>
								<dd><?php echo esc_html( $service_label ); ?></dd>
							</div>
						<?php endif; ?>
						<div class="ad-order-meta-dl__row">
							<dt><?php echo esc_html__( 'Status', 'archondigital-client-portal' ); ?></dt>
							<dd><?php echo esc_html( $style['label'] ); ?></dd>
						</div>
						<div class="ad-order-meta-dl__row">
							<dt><?php echo esc_html__( 'Progress', 'archondigital-client-portal' ); ?></dt>
							<dd class="ad-order-meta-dl__val--strong ad-tabular"><?php echo esc_html( (string) $pct ); ?>%</dd>
						</div>
						<div class="ad-order-meta-dl__row">
							<dt><?php echo esc_html__( 'Tanggal Mulai', 'archondigital-client-portal' ); ?></dt>
							<dd class="ad-tabular"><?php echo esc_html( $start_label ); ?></dd>
						</div>
						<?php if ( '—' !== $target_label ) : ?>
							<div class="ad-order-meta-dl__row">
								<dt><?php echo esc_html__( 'Target Selesai', 'archondigital-client-portal' ); ?></dt>
								<dd class="ad-tabular"><?php echo esc_html( $target_label ); ?></dd>
							</div>
						<?php endif; ?>
						<div class="ad-order-meta-dl__row">
							<dt><?php echo esc_html__( 'Terakhir Diperbarui', 'archondigital-client-portal' ); ?></dt>
							<dd class="ad-tabular"><?php echo esc_html( $updated_lbl ); ?></dd>
						</div>
						<?php if ( '' !== $staging_url ) : ?>
							<div class="ad-order-meta-dl__row">
								<dt><?php echo esc_html__( 'URL Staging', 'archondigital-client-portal' ); ?></dt>
								<dd>
									<a class="ad-pdetail-staging-link" href="<?php echo esc_url( $staging_url ); ?>" target="_blank" rel="noopener noreferrer">
										<?php echo esc_html( (string) ( wp_parse_url( $staging_url, PHP_URL_HOST ) ?: $staging_url ) ); ?>
									</a>
								</dd>
							</div>
						<?php endif; ?>
					</dl>
				</section>

				<!-- Project-Related Messages Preview (links to existing Messages workspace) -->
				<section class="ad-order-card ad-pdetail-messages-card" aria-labelledby="ad-project-messages-heading">
					<div class="ad-pdetail-messages-card__head">
						<h2 id="ad-project-messages-heading" class="ad-order-side-card__title"><?php echo esc_html__( 'Pesan Terkait Proyek', 'archondigital-client-portal' ); ?></h2>
						<a class="ad-overview-link" href="<?php echo esc_url( $discuss_url ); ?>">
							<?php echo esc_html__( 'Buka Percakapan', 'archondigital-client-portal' ); ?>
						</a>
					</div>

					<?php if ( empty( $preview_msgs ) ) : ?>
						<div class="ad-pdetail-messages-empty">
							<p class="ad-portal-muted" style="margin:0;">
								<?php echo esc_html__( 'Belum ada percakapan untuk proyek ini. Anda dapat mengirim pertanyaan atau masukan melalui halaman Pesan & Notifikasi.', 'archondigital-client-portal' ); ?>
							</p>
							<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $discuss_url ); ?>">
								<?php echo esc_html__( 'Mulai Percakapan', 'archondigital-client-portal' ); ?>
							</a>
						</div>
					<?php else : ?>
						<ul class="ad-pdetail-msg-list">
							<?php foreach ( $preview_msgs as $msg ) : ?>
								<?php
								$is_admin    = ( 'admin' === (string) $msg->sender_role );
								$sender_uid  = isset( $msg->sender_user_id ) ? (int) $msg->sender_user_id : 0;
								$sender_real = $is_admin ? $resolve_user_name( $sender_uid ) : '';
								$sender_name = $is_admin
									? ( '' !== $sender_real ? $sender_real : __( 'Tim ArchonDigital', 'archondigital-client-portal' ) )
									: __( 'Anda', 'archondigital-client-portal' );
								$msg_initials = $this->build_user_initials( $sender_name );
								?>
								<li class="ad-pdetail-msg-item">
									<div class="ad-pdetail-msg-item__avatar <?php echo $is_admin ? 'is-admin' : 'is-client'; ?>" aria-hidden="true">
										<?php echo esc_html( $msg_initials ); ?>
									</div>
									<div class="ad-pdetail-msg-item__body">
										<div class="ad-pdetail-msg-item__meta">
											<span class="ad-pdetail-msg-item__name"><?php echo esc_html( $sender_name ); ?></span>
											<span class="ad-pdetail-msg-item__time ad-tabular"><?php echo esc_html( PortalHelpers::format_date( (string) $msg->created_at ) ); ?></span>
										</div>
										<p class="ad-pdetail-msg-item__text"><?php echo esc_html( wp_trim_words( (string) $msg->body, 28 ) ); ?></p>
									</div>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>
			</aside>
		</div>
		<?php
	}

	/**
	 * Two-way messaging tab strictly isolated to user's own briefs, requests, and projects.
	 */
	private function render_messages_tab( int $user_id, bool $in_workspace = false ): void {
		$my_projects = $this->projects->get_by_user( $user_id );
		$my_requests = $this->requests->get_by_user( $user_id );
		$my_briefs   = $this->briefs->get_by_user( $user_id );
		$services    = PortalHelpers::get_service_types();
		$messages_url = PortalHelpers::get_portal_url( array( 'tab' => 'messages' ) );

		$current_user       = get_userdata( $user_id );
		$client_name        = $current_user instanceof \WP_User && '' !== trim( (string) $current_user->display_name )
			? (string) $current_user->display_name
			: __( 'Anda', 'archondigital-client-portal' );
		$client_initials    = $this->build_user_initials( $client_name );

		$user_name_cache    = array();
		$resolve_user_name  = static function ( int $uid ) use ( &$user_name_cache ): string {
			if ( $uid <= 0 ) {
				return '';
			}
			if ( array_key_exists( $uid, $user_name_cache ) ) {
				return $user_name_cache[ $uid ];
			}
			$wp_user                 = get_userdata( $uid );
			$resolved                = $wp_user instanceof \WP_User ? trim( (string) $wp_user->display_name ) : '';
			$user_name_cache[ $uid ] = $resolved;
			return $resolved;
		};

		$build_thread = function (
			string $type,
			int $id,
			string $code,
			string $entity_title,
			string $context_badge,
			string $detail_url,
			string $detail_cta,
			string $fallback_date
		) use ( $user_id, $resolve_user_name ): array {
			$thread_msgs  = $this->messages->get_thread( $type, $id, $user_id, false );
			$unread_count = 0;
			$contact_name = '';
			$last_msg     = null;

			foreach ( $thread_msgs as $msg ) {
				$last_msg = $msg;
				if ( 'admin' === (string) $msg->sender_role ) {
					if ( 0 === (int) $msg->is_read_by_client ) {
						++$unread_count;
					}
					$admin_name = $resolve_user_name( isset( $msg->sender_user_id ) ? (int) $msg->sender_user_id : 0 );
					if ( '' !== $admin_name ) {
						$contact_name = $admin_name;
					}
				}
			}

			if ( '' === $contact_name ) {
				$contact_name = __( 'Tim ArchonDigital', 'archondigital-client-portal' );
			}

			$has_messages = null !== $last_msg;
			if ( $has_messages ) {
				$clean_body = trim( wp_strip_all_tags( (string) $last_msg->body ) );
				$excerpt    = wp_trim_words( $clean_body, 10, '...' );
				$preview    = 'client' === (string) $last_msg->sender_role
					? sprintf( '%s: %s', __( 'Anda', 'archondigital-client-portal' ), $excerpt )
					: $excerpt;
				$time_label = $this->format_overview_time( (string) $last_msg->created_at, true );
				$ts         = strtotime( (string) $last_msg->created_at . ' UTC' );
				$sort_ts    = false !== $ts ? (int) $ts : 0;
			} else {
				$preview    = __( 'Belum ada pesan pada percakapan ini.', 'archondigital-client-portal' );
				$time_label = $this->format_overview_time( $fallback_date, false );
				$ts         = strtotime( $fallback_date . ' UTC' );
				$sort_ts    = false !== $ts ? (int) $ts : 0;
			}

			return array(
				'type'          => $type,
				'id'            => $id,
				'code'          => $code,
				'entity_title'  => $entity_title,
				'context_badge' => $context_badge,
				'detail_url'    => $detail_url,
				'detail_cta'    => $detail_cta,
				'contact_name'  => $contact_name,
				'initials'      => $this->build_user_initials( $contact_name ),
				'preview'       => $preview,
				'time_label'    => $time_label,
				'unread_count'  => $unread_count,
				'has_messages'  => $has_messages,
				'sort_ts'       => $sort_ts,
				'messages'      => $thread_msgs,
			);
		};

		$all_threads = array();

		foreach ( $my_projects as $prj ) {
			$pid           = (int) $prj->id;
			$all_threads[] = $build_thread(
				'project',
				$pid,
				(string) $prj->project_code,
				(string) $prj->name,
				__( 'Proyek', 'archondigital-client-portal' ),
				PortalHelpers::get_portal_url( array( 'tab' => 'projects', 'project_id' => $pid ) ),
				__( 'Lihat Proyek', 'archondigital-client-portal' ),
				(string) ( $prj->updated_at ?? $prj->created_at ?? '' )
			);
		}

		foreach ( $my_requests as $req ) {
			$rid           = (int) $req->id;
			$all_threads[] = $build_thread(
				'request',
				$rid,
				(string) $req->reference_code,
				(string) $req->title,
				__( 'Permintaan Layanan', 'archondigital-client-portal' ),
				PortalHelpers::get_portal_url( array( 'tab' => 'requests', 'request_id' => $rid ) ),
				__( 'Lihat Permintaan', 'archondigital-client-portal' ),
				(string) ( $req->updated_at ?? $req->created_at ?? '' )
			);
		}

		foreach ( $my_briefs as $brf ) {
			$bid           = (int) $brf->id;
			$service_label = $services[ (string) $brf->service_type ] ?? (string) $brf->service_type;
			$brief_title   = ! empty( $brf->business_name )
				? sprintf( '%s — %s', (string) $brf->business_name, $service_label )
				: $service_label;
			$all_threads[] = $build_thread(
				'brief',
				$bid,
				(string) $brf->reference_code,
				$brief_title,
				__( 'Client Brief', 'archondigital-client-portal' ),
				PortalHelpers::get_portal_url( array( 'tab' => 'briefs', 'brief_id' => $bid ) ),
				__( 'Lihat Detail Brief', 'archondigital-client-portal' ),
				(string) ( $brf->updated_at ?? $brf->created_at ?? '' )
			);
		}

		usort(
			$all_threads,
			static function ( array $a, array $b ): int {
				if ( $a['unread_count'] > 0 && 0 === $b['unread_count'] ) {
					return -1;
				}
				if ( 0 === $a['unread_count'] && $b['unread_count'] > 0 ) {
					return 1;
				}
				if ( $a['has_messages'] !== $b['has_messages'] ) {
					return $a['has_messages'] ? -1 : 1;
				}
				return $b['sort_ts'] <=> $a['sort_ts'];
			}
		);

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only thread selection & search filter.
		$req_type = isset( $_GET['context_type'] ) ? sanitize_key( wp_unslash( (string) $_GET['context_type'] ) ) : '';
		$req_id   = isset( $_GET['context_id'] ) ? absint( wp_unslash( (string) $_GET['context_id'] ) ) : 0;
		$search_q = isset( $_GET['ad_msg_q'] ) ? trim( sanitize_text_field( wp_unslash( (string) $_GET['ad_msg_q'] ) ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$filtered_threads = $all_threads;
		if ( '' !== $search_q ) {
			$needle           = function_exists( 'mb_strtolower' ) ? mb_strtolower( $search_q ) : strtolower( $search_q );
			$filtered_threads = array_values(
				array_filter(
					$all_threads,
					static function ( array $th ) use ( $needle ): bool {
						$haystack = implode(
							' ',
							array(
								$th['contact_name'],
								$th['code'],
								$th['entity_title'],
								$th['context_badge'],
								$th['preview'],
							)
						);
						$lower    = function_exists( 'mb_strtolower' ) ? mb_strtolower( $haystack ) : strtolower( $haystack );
						return false !== strpos( $lower, $needle );
					}
				)
			);
		}

		$active_thread = null;
		if ( '' !== $req_type && $req_id > 0 ) {
			$owned = $this->communication->resolve_owned_context( $req_type, $req_id, $user_id );
			if ( null !== $owned ) {
				foreach ( $all_threads as $th ) {
					if ( $th['type'] === $req_type && $th['id'] === $req_id ) {
						$active_thread = $th;
						break;
					}
				}
			}
		}

		if ( null === $active_thread && ! empty( $filtered_threads ) ) {
			$active_thread = $filtered_threads[0];
		}

		// Preserve query args from $messages_url inside GET search form so plain/non-pretty permalinks keep working.
		$base_query_args = array();
		$raw_base_query  = wp_parse_url( $messages_url, PHP_URL_QUERY );
		if ( is_string( $raw_base_query ) && '' !== $raw_base_query ) {
			wp_parse_str( $raw_base_query, $base_query_args );
		}
		unset( $base_query_args['ad_msg_q'] );
		?>
		<?php if ( ! $in_workspace ) : ?>
			<header class="ad-msgs-header-row" style="margin-bottom:20px;">
				<div class="ad-msgs-header__text">
					<h2 class="ad-msgs-header__title" style="font-size:1.375rem;"><?php echo esc_html__( 'Pesan & Notifikasi', 'archondigital-client-portal' ); ?></h2>
					<p class="ad-msgs-header__desc"><?php echo esc_html__( 'Komunikasi langsung bersama tim Project Manager dan pembaruan sistem portal.', 'archondigital-client-portal' ); ?></p>
				</div>
			</header>
		<?php endif; ?>

		<!-- SaaS Two-Pane Split Inbox -->
		<section class="ad-msgs-split" aria-label="<?php echo esc_attr__( 'Kotak Masuk Percakapan', 'archondigital-client-portal' ); ?>">
			<!-- Left Pane: Conversation List -->
			<div class="ad-msgs-list-pane">
				<div class="ad-msgs-search-box">
					<form method="get" action="<?php echo esc_url( strtok( $messages_url, '?' ) ?: $messages_url ); ?>" class="ad-msgs-search-form">
						<?php foreach ( $base_query_args as $qk => $qv ) : ?>
							<?php if ( is_scalar( $qv ) ) : ?>
								<input type="hidden" name="<?php echo esc_attr( (string) $qk ); ?>" value="<?php echo esc_attr( (string) $qv ); ?>" />
							<?php endif; ?>
						<?php endforeach; ?>
						<?php if ( null !== $active_thread && '' !== $req_type && $req_id > 0 ) : ?>
							<input type="hidden" name="context_type" value="<?php echo esc_attr( $active_thread['type'] ); ?>" />
							<input type="hidden" name="context_id" value="<?php echo esc_attr( (string) $active_thread['id'] ); ?>" />
						<?php endif; ?>
						<div class="ad-msgs-search-input-wrap">
							<svg class="ad-msgs-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
								<circle cx="11" cy="11" r="8"></circle>
								<line x1="21" y1="21" x2="16.65" y2="16.65"></line>
							</svg>
							<input
								type="search"
								name="ad_msg_q"
								value="<?php echo esc_attr( $search_q ); ?>"
								placeholder="<?php echo esc_attr__( 'Cari percakapan...', 'archondigital-client-portal' ); ?>"
								aria-label="<?php echo esc_attr__( 'Cari percakapan', 'archondigital-client-portal' ); ?>"
								class="ad-msgs-search-input"
							/>
						</div>
						<?php if ( '' !== $search_q ) : ?>
							<a class="ad-msgs-search-reset" href="<?php echo esc_url( $messages_url ); ?>">
								<?php echo esc_html__( 'Reset', 'archondigital-client-portal' ); ?>
							</a>
						<?php endif; ?>
					</form>
				</div>

				<?php if ( empty( $all_threads ) ) : ?>
					<div class="ad-msgs-list-empty">
						<p class="ad-msgs-list-empty__title"><?php echo esc_html__( 'Belum ada percakapan', 'archondigital-client-portal' ); ?></p>
						<p class="ad-msgs-list-empty__desc">
							<?php echo esc_html__( 'Belum ada Proyek, Permintaan Layanan, atau Client Brief untuk diajak berdiskusi.', 'archondigital-client-portal' ); ?>
						</p>
						<a class="ad-overview-btn-primary" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'briefs', 'section' => 'new' ) ) ); ?>">
							<?php echo esc_html__( 'Ajukan Brief Baru', 'archondigital-client-portal' ); ?>
						</a>
					</div>
				<?php elseif ( empty( $filtered_threads ) ) : ?>
					<div class="ad-msgs-list-empty">
						<p class="ad-msgs-list-empty__title"><?php echo esc_html__( 'Percakapan tidak ditemukan', 'archondigital-client-portal' ); ?></p>
						<p class="ad-msgs-list-empty__desc">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: search query */
									__( 'Tidak ada percakapan yang cocok dengan "%s".', 'archondigital-client-portal' ),
									$search_q
								)
							);
							?>
						</p>
						<a class="ad-overview-btn-secondary" href="<?php echo esc_url( $messages_url ); ?>">
							<?php echo esc_html__( 'Tampilkan Semua Percakapan', 'archondigital-client-portal' ); ?>
						</a>
					</div>
				<?php else : ?>
					<ul class="ad-msgs-thread-list">
						<?php foreach ( $filtered_threads as $th ) : ?>
							<?php
							$is_active  = null !== $active_thread && $active_thread['type'] === $th['type'] && $active_thread['id'] === $th['id'];
							$is_unread  = $th['unread_count'] > 0;
							$thread_args = array(
								'tab'          => 'messages',
								'context_type' => $th['type'],
								'context_id'   => $th['id'],
							);
							if ( '' !== $search_q ) {
								$thread_args['ad_msg_q'] = $search_q;
							}
							$thread_url = PortalHelpers::get_portal_url( $thread_args );
							?>
							<li class="ad-msgs-thread-item <?php echo $is_active ? 'is-active' : ''; ?> <?php echo $is_unread ? 'is-unread' : ''; ?>">
								<a class="ad-msgs-thread-link" href="<?php echo esc_url( $thread_url ); ?>" <?php echo $is_active ? 'aria-current="true"' : ''; ?>>
									<div class="ad-msgs-avatar <?php echo ( $is_active || $is_unread ) ? 'is-navy' : 'is-subtle'; ?>" aria-hidden="true">
										<?php echo esc_html( $th['initials'] ); ?>
									</div>
									<div class="ad-msgs-thread-link__body">
										<div class="ad-msgs-thread-link__top">
											<span class="ad-msgs-thread-link__name"><?php echo esc_html( $th['contact_name'] ); ?></span>
											<span class="ad-msgs-thread-link__time ad-tabular"><?php echo esc_html( $th['time_label'] ); ?></span>
										</div>
										<p class="ad-msgs-thread-link__context">
											<?php echo esc_html( sprintf( '%s • %s', $th['context_badge'], $th['entity_title'] ) ); ?>
										</p>
										<p class="ad-msgs-thread-link__preview"><?php echo esc_html( $th['preview'] ); ?></p>
									</div>
									<?php if ( $is_unread ) : ?>
										<span
											class="ad-msgs-unread-dot"
											title="<?php echo esc_attr( sprintf( __( '%d pesan belum dibaca', 'archondigital-client-portal' ), $th['unread_count'] ) ); ?>"
											aria-label="<?php echo esc_attr( sprintf( __( '%d pesan belum dibaca', 'archondigital-client-portal' ), $th['unread_count'] ) ); ?>"
										></span>
									<?php endif; ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<!-- Right Pane: Conversation Thread & Reply Composer -->
			<div class="ad-msgs-detail-pane">
				<?php if ( null === $active_thread ) : ?>
					<div class="ad-msgs-detail-empty">
						<div class="ad-msgs-detail-empty__icon" aria-hidden="true">
							<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
								<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
							</svg>
						</div>
						<p class="ad-msgs-detail-empty__title">
							<?php
							echo esc_html(
								empty( $all_threads )
									? __( 'Belum ada percakapan aktif', 'archondigital-client-portal' )
									: __( 'Pilih percakapan untuk memulai', 'archondigital-client-portal' )
							);
							?>
						</p>
						<p class="ad-msgs-detail-empty__desc">
							<?php
							echo esc_html(
								empty( $all_threads )
									? __( 'Setelah Anda mengajukan Client Brief atau memiliki proyek aktif, riwayat komunikasi bersama tim ArchonDigital akan tersedia di sini.', 'archondigital-client-portal' )
									: __( 'Pilih salah satu percakapan dari daftar di sebelah kiri untuk membaca balasan dan mengirim pesan.', 'archondigital-client-portal' )
							);
							?>
						</p>
					</div>
				<?php else : ?>
					<?php $thread_messages = $active_thread['messages']; ?>
					<div class="ad-msgs-detail-head">
						<div class="ad-msgs-detail-head__identity">
							<div class="ad-msgs-avatar is-navy" aria-hidden="true"><?php echo esc_html( $active_thread['initials'] ); ?></div>
							<div class="ad-msgs-detail-head__meta">
								<h2 class="ad-msgs-detail-head__name"><?php echo esc_html( $active_thread['contact_name'] ); ?></h2>
								<p class="ad-msgs-detail-head__sub">
									<?php
									echo esc_html(
										sprintf(
											'%s • %s (%s)',
											$active_thread['context_badge'],
											$active_thread['entity_title'],
											$active_thread['code']
										)
									);
									?>
								</p>
							</div>
						</div>

						<div class="ad-msgs-detail-head__actions">
							<?php if ( $active_thread['unread_count'] > 0 ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="ad_portal_mark_thread_read" />
									<input type="hidden" name="context_type" value="<?php echo esc_attr( $active_thread['type'] ); ?>" />
									<input type="hidden" name="context_id" value="<?php echo esc_attr( (string) $active_thread['id'] ); ?>" />
									<?php wp_nonce_field( 'ad_mark_thread_read_' . $active_thread['type'] . '_' . $active_thread['id'], 'ad_thread_read_nonce' ); ?>
									<button type="submit" class="ad-msgs-mark-btn">
										<?php echo esc_html__( 'Tandai Sudah Dibaca', 'archondigital-client-portal' ); ?>
									</button>
								</form>
							<?php endif; ?>
							<a class="ad-msgs-context-link" href="<?php echo esc_url( $active_thread['detail_url'] ); ?>">
								<?php echo esc_html( $active_thread['detail_cta'] ); ?>
							</a>
						</div>
					</div>

					<div class="ad-msgs-transcript">
						<?php if ( empty( $thread_messages ) ) : ?>
							<div class="ad-msgs-transcript-empty">
								<p class="ad-msgs-transcript-empty__text">
									<?php echo esc_html__( 'Belum ada pesan dalam percakapan ini. Tulis pertanyaan atau pembaruan pertama Anda di bawah.', 'archondigital-client-portal' ); ?>
								</p>
							</div>
						<?php else : ?>
							<?php foreach ( $thread_messages as $msg ) : ?>
								<?php
								$is_admin    = ( 'admin' === (string) $msg->sender_role );
								$sender_uid  = isset( $msg->sender_user_id ) ? (int) $msg->sender_user_id : 0;
								$admin_real  = $is_admin ? $resolve_user_name( $sender_uid ) : '';
								$sender_name = $is_admin
									? ( '' !== $admin_real ? $admin_real : __( 'Tim ArchonDigital', 'archondigital-client-portal' ) )
									: $client_name;
								$bubble_init = $is_admin ? $this->build_user_initials( $sender_name ) : $client_initials;
								?>
								<div class="ad-msgs-bubble-row <?php echo $is_admin ? 'is-admin' : 'is-client'; ?>">
									<div class="ad-msgs-bubble-avatar <?php echo $is_admin ? 'is-navy' : 'is-client-tint'; ?>" aria-hidden="true">
										<?php echo esc_html( $bubble_init ); ?>
									</div>
									<div class="ad-msgs-bubble <?php echo $is_admin ? 'is-admin' : 'is-client'; ?>">
										<div class="ad-msgs-bubble__sender">
											<?php echo esc_html( $is_admin ? $sender_name : __( 'Anda', 'archondigital-client-portal' ) ); ?>
										</div>
										<div class="ad-msgs-bubble__body"><?php echo nl2br( esc_html( (string) $msg->body ) ); ?></div>
										<span class="ad-msgs-bubble__time ad-tabular">
											<?php echo esc_html( PortalHelpers::format_date( (string) $msg->created_at ) ); ?>
										</span>
									</div>
								</div>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-msgs-composer">
						<input type="hidden" name="action" value="ad_portal_send_client_message" />
						<input type="hidden" name="context_type" value="<?php echo esc_attr( $active_thread['type'] ); ?>" />
						<input type="hidden" name="context_id" value="<?php echo esc_attr( (string) $active_thread['id'] ); ?>" />
						<?php wp_nonce_field( 'ad_send_message_' . $active_thread['type'] . '_' . $active_thread['id'], 'ad_message_nonce' ); ?>
						<label class="ad-sr-only" for="ad-msg-body"><?php echo esc_html__( 'Tulis pesan', 'archondigital-client-portal' ); ?></label>
						<textarea
							id="ad-msg-body"
							name="message_body"
							rows="1"
							required
							minlength="2"
							maxlength="3000"
							class="ad-msgs-composer__input"
							placeholder="<?php echo esc_attr( sprintf( __( 'Tulis balasan untuk %s...', 'archondigital-client-portal' ), $active_thread['contact_name'] ) ); ?>"
						></textarea>
						<button type="submit" class="ad-msgs-composer__submit">
							<span><?php echo esc_html__( 'Kirim', 'archondigital-client-portal' ); ?></span>
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
								<line x1="22" y1="2" x2="11" y2="13"></line>
								<polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
							</svg>
						</button>
					</form>
				<?php endif; ?>
			</div>
		</section>

		<?php if ( $in_workspace ) : ?>
			<!-- Recent System Notifications Strip Below Split Inbox -->
			<?php $this->render_notifications_list_card( $user_id, 5, true ); ?>
		<?php endif; ?>
		<?php
	}

	/**
	 * Notifications tab with chronological history, mark read, and mark all read controls.
	 */
	private function render_notifications_tab( int $user_id, bool $in_workspace = false ): void {
		?>
		<?php if ( ! $in_workspace ) : ?>
			<header class="ad-msgs-header-row" style="margin-bottom:20px;">
				<div class="ad-msgs-header__text">
					<h2 class="ad-msgs-header__title" style="font-size:1.375rem;"><?php echo esc_html__( 'Notifikasi Portal', 'archondigital-client-portal' ); ?></h2>
					<p class="ad-msgs-header__desc"><?php echo esc_html__( 'Pembaruan status proyek, pesan masuk, dan aktivitas akun portal Anda.', 'archondigital-client-portal' ); ?></p>
				</div>
			</header>
		<?php endif; ?>

		<?php $this->render_notifications_list_card( $user_id, 50, false ); ?>
		<?php
	}

	/**
	 * Shared card renderer for System Notifications (used both in full Notifications tab and Messages strip).
	 */
	private function render_notifications_list_card( int $user_id, int $limit, bool $is_preview_strip ): void {
		$items      = $this->notifications->get_by_user( $user_id, $limit );
		$unread     = $this->notifications->count_unread( $user_id );
		$notifs_url = PortalHelpers::get_portal_url( array( 'tab' => 'notifications' ) );
		$heading    = $is_preview_strip
			? __( 'Notifikasi Sistem', 'archondigital-client-portal' )
			: __( 'Riwayat Notifikasi', 'archondigital-client-portal' );
		?>
		<section class="ad-notifs-card" aria-label="<?php echo esc_attr( $heading ); ?>">
			<header class="ad-notifs-card__head">
				<div class="ad-notifs-card__title-wrap">
					<h2 class="ad-notifs-card__title"><?php echo esc_html( $heading ); ?></h2>
					<?php if ( ! $is_preview_strip ) : ?>
						<span class="ad-notifs-card__count ad-tabular">
							<?php
							echo esc_html(
								$unread > 0
									? sprintf( __( '%d belum dibaca', 'archondigital-client-portal' ), $unread )
									: __( 'Semua sudah dibaca', 'archondigital-client-portal' )
							);
							?>
						</span>
					<?php endif; ?>
				</div>

				<div class="ad-notifs-card__head-actions">
					<?php if ( $unread > 0 ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="ad_portal_mark_all_notifications_read" />
							<input type="hidden" name="redirect_section" value="<?php echo esc_attr( $is_preview_strip ? 'messages' : 'notifications' ); ?>" />
							<?php wp_nonce_field( 'ad_mark_all_notifs', 'ad_notif_all_nonce' ); ?>
							<button type="submit" class="ad-notifs-mark-all-btn">
								<?php echo esc_html__( 'Tandai semua dibaca', 'archondigital-client-portal' ); ?>
							</button>
						</form>
					<?php endif; ?>
					<?php if ( $is_preview_strip && ! empty( $items ) ) : ?>
						<a class="ad-overview-card-link" href="<?php echo esc_url( $notifs_url ); ?>">
							<?php echo esc_html__( 'Lihat Semua', 'archondigital-client-portal' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</header>

			<?php if ( empty( $items ) ) : ?>
				<div class="ad-notifs-empty">
					<p class="ad-notifs-empty__title"><?php echo esc_html__( 'Belum ada notifikasi baru', 'archondigital-client-portal' ); ?></p>
					<p class="ad-notifs-empty__desc">
						<?php echo esc_html__( 'Pembaruan milestone proyek, status Client Brief, dan balasan tim ArchonDigital akan muncul di sini.', 'archondigital-client-portal' ); ?>
					</p>
				</div>
			<?php else : ?>
				<ul class="ad-notifs-list">
					<?php foreach ( $items as $notif ) : ?>
						<?php
						$is_unread = 0 === (int) $notif->is_read;
						$meta      = $this->resolve_notification_presentation( $notif, $user_id );
						?>
						<li class="ad-notifs-item <?php echo $is_unread ? 'is-unread' : 'is-read'; ?>">
							<div class="ad-notifs-item__main">
								<span class="ad-notifs-item__icon ad-notifs-item__icon--<?php echo esc_attr( $meta['tone'] ); ?>" aria-hidden="true">
									<?php if ( 'message' === $meta['icon'] ) : ?>
										<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
											<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
										</svg>
									<?php elseif ( 'brief' === $meta['icon'] ) : ?>
										<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
											<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
											<polyline points="14 2 14 8 20 8"></polyline>
										</svg>
									<?php elseif ( 'success' === $meta['icon'] ) : ?>
										<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
											<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
											<polyline points="22 4 12 14.01 9 11.01"></polyline>
										</svg>
									<?php else : ?>
										<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
											<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
											<path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
										</svg>
									<?php endif; ?>
								</span>

								<div class="ad-notifs-item__content">
									<div class="ad-notifs-item__top">
										<span class="ad-notifs-item__cat <?php echo $is_unread ? 'is-unread' : ''; ?>">
											<?php echo esc_html( $meta['category'] ); ?>
										</span>
										<?php if ( ! $is_preview_strip ) : ?>
											<span class="ad-portal-badge <?php echo $is_unread ? 'ad-portal-badge--info' : 'ad-portal-badge--neutral'; ?>">
												<?php echo esc_html( $is_unread ? __( 'Belum Dibaca', 'archondigital-client-portal' ) : __( 'Dibaca', 'archondigital-client-portal' ) ); ?>
											</span>
										<?php endif; ?>
									</div>
									<p class="ad-notifs-item__title"><?php echo esc_html( (string) $notif->title ); ?></p>
									<p class="ad-notifs-item__desc"><?php echo esc_html( (string) $notif->message ); ?></p>
									<span class="ad-notifs-item__time ad-tabular">
										<?php echo esc_html( PortalHelpers::format_date( (string) $notif->created_at ) ); ?>
									</span>
								</div>
							</div>

							<div class="ad-notifs-item__actions">
								<a class="ad-notifs-detail-link" href="<?php echo esc_url( $meta['detail_url'] ); ?>">
									<?php echo esc_html__( 'Lihat Detail', 'archondigital-client-portal' ); ?>
								</a>
								<?php if ( $is_unread ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="ad_portal_mark_notification_read" />
										<input type="hidden" name="notification_id" value="<?php echo esc_attr( (string) $notif->id ); ?>" />
										<input type="hidden" name="redirect_section" value="<?php echo esc_attr( $is_preview_strip ? 'messages' : 'notifications' ); ?>" />
										<?php wp_nonce_field( 'ad_mark_notif_' . (int) $notif->id, 'ad_notif_nonce' ); ?>
										<button type="submit" class="ad-notifs-read-btn">
											<?php echo esc_html__( 'Tandai dibaca', 'archondigital-client-portal' ); ?>
										</button>
									</form>
								<?php else : ?>
									<span class="ad-notifs-read-label"><?php echo esc_html__( 'Dibaca', 'archondigital-client-portal' ); ?></span>
								<?php endif; ?>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * Map a notification row to safe category metadata and an ownership-checked destination URL.
	 *
	 * @return array{category:string,icon:string,tone:string,detail_url:string}
	 */
	private function resolve_notification_presentation( object $notif, int $user_id ): array {
		$event_type   = sanitize_key( (string) ( $notif->event_type ?? '' ) );
		$target_tab   = sanitize_key( (string) ( $notif->target_tab ?? 'overview' ) );
		$context_type = sanitize_key( (string) ( $notif->context_type ?? '' ) );
		$context_id   = isset( $notif->context_id ) ? (int) $notif->context_id : 0;

		$category = __( 'Pembaruan Portal', 'archondigital-client-portal' );
		$icon     = 'bell';
		$tone     = 'navy';

		if ( 'new_message' === $event_type ) {
			$category = __( 'Pesan Baru', 'archondigital-client-portal' );
			$icon     = 'message';
			$tone     = 'cyan';
		} elseif ( in_array( $event_type, array( 'project_created', 'project_status_changed' ), true ) ) {
			$category = __( 'Update Proyek', 'archondigital-client-portal' );
			$icon     = 'project_created' === $event_type ? 'success' : 'bell';
			$tone     = 'navy';
		} elseif ( in_array( $event_type, array( 'brief_submitted', 'brief_status_changed' ), true ) ) {
			$category = __( 'Client Brief', 'archondigital-client-portal' );
			$icon     = 'brief';
			$tone     = 'navy';
		} elseif ( in_array( $event_type, array( 'request_created', 'request_status_changed', 'info_requested' ), true ) ) {
			$category = __( 'Permintaan Layanan', 'archondigital-client-portal' );
			$icon     = 'brief';
			$tone     = 'warning';
		}

		$detail_args = array( 'tab' => '' !== $target_tab ? $target_tab : 'overview' );
		if ( $context_id > 0 ) {
			if ( 'messages' === $detail_args['tab'] && in_array( $context_type, array( 'brief', 'request', 'project' ), true ) ) {
				if ( null !== $this->communication->resolve_owned_context( $context_type, $context_id, $user_id ) ) {
					$detail_args['context_type'] = $context_type;
					$detail_args['context_id']   = $context_id;
				}
			} elseif ( 'projects' === $detail_args['tab'] && 'project' === $context_type ) {
				if ( null !== $this->projects->find_for_user( $context_id, $user_id ) ) {
					$detail_args['project_id'] = $context_id;
				}
			} elseif ( 'briefs' === $detail_args['tab'] && 'brief' === $context_type ) {
				if ( null !== $this->briefs->find_for_user( $context_id, $user_id ) ) {
					$detail_args['brief_id'] = $context_id;
				}
			} elseif ( 'requests' === $detail_args['tab'] && 'request' === $context_type ) {
				if ( null !== $this->requests->find_for_user( $context_id, $user_id ) ) {
					$detail_args['request_id'] = $context_id;
				}
			}
		}

		return array(
			'category'   => $category,
			'icon'       => $icon,
			'tone'       => $tone,
			'detail_url' => PortalHelpers::get_portal_url( $detail_args ),
		);
	}

	/**
	 * Standalone fallback Profile & Account settings tab (used when WooCommerce is inactive).
	 */
	private function render_profile_tab( \WP_User $user ): void {
		$user_id       = (int) $user->ID;
		$business_name = (string) get_user_meta( $user_id, AuthModule::META_BUSINESS_NAME, true );
		$phone         = (string) get_user_meta( $user_id, AuthModule::META_PHONE, true );
		$contact_note  = (string) get_user_meta( $user_id, AuthModule::META_CONTACT_NOTE, true );
		$verified      = '0' !== get_user_meta( $user_id, AuthModule::META_EMAIL_VERIFIED, true );
		?>
		<div class="ad-portal-grid-2">
			<div class="ad-portal-card ad-portal-card--padded">
				<h2 class="ad-portal-h2"><?php echo esc_html__( 'Profil & Informasi Kontak', 'archondigital-client-portal' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-form">
					<input type="hidden" name="action" value="ad_portal_update_profile" />
					<?php wp_nonce_field( 'ad_portal_update_profile', 'ad_profile_nonce' ); ?>

					<div class="ad-portal-field">
						<label for="ad-prof-email"><?php echo esc_html__( 'Email Akun (Terproteksi)', 'archondigital-client-portal' ); ?></label>
						<input id="ad-prof-email" type="email" class="ad-input" value="<?php echo esc_attr( $user->user_email ); ?>" readonly disabled />
						<small class="ad-portal-hint">
							<?php echo esc_html( $verified ? __( 'Email terverifikasi. Perubahan email memerlukan verifikasi ulang resmi.', 'archondigital-client-portal' ) : __( 'Email belum diverifikasi.', 'archondigital-client-portal' ) ); ?>
						</small>
					</div>

					<div class="ad-portal-field">
						<label for="ad-prof-name"><?php echo esc_html__( 'Nama Tampilan', 'archondigital-client-portal' ); ?></label>
						<input id="ad-prof-name" name="display_name" type="text" class="ad-input" required minlength="2" maxlength="120" value="<?php echo esc_attr( $user->display_name ); ?>" />
					</div>

					<div class="ad-portal-field">
						<label for="ad-prof-business"><?php echo esc_html__( 'Nama Bisnis / Organisasi', 'archondigital-client-portal' ); ?></label>
						<input id="ad-prof-business" name="business_name" type="text" class="ad-input" maxlength="190" value="<?php echo esc_attr( $business_name ); ?>" />
					</div>

					<div class="ad-portal-field">
						<label for="ad-prof-phone"><?php echo esc_html__( 'Nomor WhatsApp / Telepon', 'archondigital-client-portal' ); ?></label>
						<input id="ad-prof-phone" name="phone" type="text" class="ad-input" maxlength="25" placeholder="+62..." value="<?php echo esc_attr( $phone ); ?>" />
					</div>

					<div class="ad-portal-field">
						<label for="ad-prof-note"><?php echo esc_html__( 'Catatan Kontak Tambahan', 'archondigital-client-portal' ); ?></label>
						<textarea id="ad-prof-note" name="contact_note" rows="3" class="ad-textarea" maxlength="500"><?php echo esc_textarea( $contact_note ); ?></textarea>
					</div>

					<button type="submit" class="ad-btn ad-btn-primary"><?php echo esc_html__( 'Simpan Perubahan Profil', 'archondigital-client-portal' ); ?></button>
				</form>
			</div>

			<div class="ad-portal-card ad-portal-card--padded">
				<h2 class="ad-portal-h2"><?php echo esc_html__( 'Informasi Akun & Kata Sandi', 'archondigital-client-portal' ); ?></h2>
				<dl class="ad-portal-dl" style="margin-bottom:24px;">
					<div><dt><?php echo esc_html__( 'Username', 'archondigital-client-portal' ); ?></dt><dd><?php echo esc_html( $user->user_login ); ?></dd></div>
					<div><dt><?php echo esc_html__( 'Email Akun', 'archondigital-client-portal' ); ?></dt><dd><?php echo esc_html( $user->user_email ); ?></dd></div>
					<div><dt><?php echo esc_html__( 'Terdaftar Sejak', 'archondigital-client-portal' ); ?></dt><dd><?php echo esc_html( PortalHelpers::format_date( $user->user_registered ) ); ?></dd></div>
				</dl>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-form">
					<input type="hidden" name="action" value="ad_portal_change_password" />
					<?php wp_nonce_field( 'ad_portal_change_password', 'ad_pw_nonce' ); ?>

					<div class="ad-portal-field">
						<label for="ad-pw-cur"><?php echo esc_html__( 'Kata Sandi Saat Ini', 'archondigital-client-portal' ); ?></label>
						<input id="ad-pw-cur" name="current_password" type="password" class="ad-input" required autocomplete="current-password" />
					</div>

					<div class="ad-portal-field">
						<label for="ad-pw-new"><?php echo esc_html__( 'Kata Sandi Baru', 'archondigital-client-portal' ); ?></label>
						<input id="ad-pw-new" name="new_password" type="password" class="ad-input" required minlength="10" maxlength="128" autocomplete="new-password" />
					</div>

					<div class="ad-portal-field">
						<label for="ad-pw-conf"><?php echo esc_html__( 'Konfirmasi Kata Sandi Baru', 'archondigital-client-portal' ); ?></label>
						<input id="ad-pw-conf" name="confirm_password" type="password" class="ad-input" required minlength="10" maxlength="128" autocomplete="new-password" />
					</div>

					<button type="submit" class="ad-btn ad-btn-primary"><?php echo esc_html__( 'Perbarui Kata Sandi', 'archondigital-client-portal' ); ?></button>
				</form>
			</div>
		</div>
		<?php
	}
}
