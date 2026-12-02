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
								<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( PortalHelpers::get_brief_url() ); ?>"><?php echo esc_html__( '+ Kirim Brief Baru', 'archondigital-client-portal' ); ?></a>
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
		$business_name = (string) get_user_meta( $user_id, AuthModule::META_BUSINESS_NAME, true );
		$unread_msgs   = $this->messages->count_unread_for_client( $user_id );
		$unread_notifs = $this->notifications->count_unread( $user_id );
		$unread_total  = $unread_msgs + $unread_notifs;
		$initials      = $this->build_user_initials( $user->display_name );
		$sub_identity  = '' !== trim( $business_name ) ? $business_name : $user->user_email;

		ob_start();
		?>
		<div class="ad-portal-root ad-unified-section">
			<header class="ad-overview-header">
				<div class="ad-overview-header__main">
					<span class="ad-unified-welcome__eyebrow"><?php echo esc_html__( 'Portal Pelanggan Terpadu', 'archondigital-client-portal' ); ?></span>
					<h2 class="ad-overview-header__title"><?php echo esc_html__( 'Ringkasan', 'archondigital-client-portal' ); ?></h2>
					<p class="ad-overview-header__subtitle">
						<?php echo esc_html__( 'Selamat datang kembali. Berikut ringkasan akun, pesanan, proyek, dan pesan terbaru Anda.', 'archondigital-client-portal' ); ?>
					</p>
				</div>

				<div class="ad-overview-header__right">
					<div class="ad-overview-user">
						<div class="ad-overview-user__avatar" aria-hidden="true"><?php echo esc_html( $initials ); ?></div>
						<div class="ad-overview-user__meta">
							<span class="ad-overview-user__name"><?php echo esc_html( $user->display_name ); ?></span>
							<span class="ad-overview-user__sub"><?php echo esc_html( $sub_identity ); ?></span>
						</div>
					</div>

					<a
						class="ad-overview-notif-btn"
						href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'notifications' ) ) ); ?>"
						aria-label="<?php echo esc_attr( sprintf( __( 'Pesan dan notifikasi belum dibaca: %d', 'archondigital-client-portal' ), $unread_total ) ); ?>"
					>
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
							<path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
						</svg>
						<?php if ( $unread_total > 0 ) : ?>
							<span class="ad-overview-notif-btn__count ad-tabular"><?php echo esc_html( (string) $unread_total ); ?></span>
						<?php endif; ?>
					</a>

					<div class="ad-portal-actions">
						<?php if ( PortalHelpers::is_unified_my_account_active() ) : ?>
							<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'orders' ) ) ); ?>"><?php echo esc_html__( 'Lihat Pesanan', 'archondigital-client-portal' ); ?></a>
						<?php endif; ?>
						<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( PortalHelpers::get_brief_url() ); ?>"><?php echo esc_html__( '+ Ajukan Brief Baru', 'archondigital-client-portal' ); ?></a>
					</div>
				</div>
			</header>

			<?php $this->render_unified_overview_body( $user ); ?>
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
	 * Render unified overview KPI cards and real-data SaaS summary widgets (HPOS + Portal safe).
	 */
	private function render_unified_overview_body( \WP_User $user ): void {
		$user_id       = (int) $user->ID;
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
					'limit'       => 5,
					'orderby'     => 'date',
					'order'       => 'DESC',
				)
			);
			if ( is_array( $queried_orders ) ) {
				foreach ( $queried_orders as $order ) {
					if ( $order instanceof \WC_Order && (int) $order->get_customer_id() === $user_id ) {
						$recent_orders[] = $order;
						if ( in_array( $order->get_status(), array( 'pending', 'on-hold' ), true ) ) {
							++$pending_orders_count;
						}
					}
				}
			}
		}

		$all_projects             = $this->projects->get_by_user( $user_id );
		$active_projects          = array();
		$completed_projects_count = 0;
		$review_projects_count    = 0;

		foreach ( $all_projects as $prj ) {
			if ( 'completed' === $prj->status ) {
				++$completed_projects_count;
			} else {
				$active_projects[] = $prj;
				if ( 'review' === $prj->status ) {
					++$review_projects_count;
				}
			}
		}

		$active_projects_count = count( $active_projects );
		$featured_projects     = array_slice( ! empty( $active_projects ) ? $active_projects : $all_projects, 0, 3 );

		$recent_briefs = array_slice( $this->briefs->get_by_user( $user_id ), 0, 2 );
		$recent_reqs   = array_slice( $this->requests->get_by_user( $user_id ), 0, 2 );
		$recent_msgs   = array_slice( $this->messages->get_recent_for_user( $user_id, 3 ), 0, 3 );
		$recent_notifs = array_slice( $this->notifications->get_by_user( $user_id, 4 ), 0, 4 );

		$brief_statuses   = PortalHelpers::get_brief_statuses();
		$req_statuses     = PortalHelpers::get_request_statuses();
		$project_statuses = PortalHelpers::get_project_statuses();
		$services         = PortalHelpers::get_service_types();

		$shop_url    = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/products/' );
		$orders_url  = PortalHelpers::get_portal_url( array( 'tab' => 'orders' ) );
		$projects_url = PortalHelpers::get_portal_url( array( 'tab' => 'projects' ) );
		$messages_url = PortalHelpers::get_portal_url( array( 'tab' => 'messages' ) );
		$briefs_url   = PortalHelpers::get_portal_url( array( 'tab' => 'briefs' ) );

		// Build compact chronological activity feed from notifications, recent orders, and project updates.
		$activities = array();

		foreach ( $recent_notifs as $notif ) {
			$ts     = strtotime( (string) $notif->created_at . ' UTC' );
			$target = array( 'tab' => (string) ( $notif->target_tab ?: 'overview' ) );
			if ( 'messages' === $target['tab'] && ! empty( $notif->context_type ) && (int) $notif->context_id > 0 ) {
				$target['context_type'] = (string) $notif->context_type;
				$target['context_id']   = (int) $notif->context_id;
			}
			$activities[] = array(
				'timestamp'  => false !== $ts ? $ts : 0,
				'date_label' => PortalHelpers::format_date( (string) $notif->created_at ),
				'category'   => __( 'Notifikasi', 'archondigital-client-portal' ),
				'tone'       => 0 === (int) $notif->is_read ? 'info' : 'neutral',
				'title'      => (string) $notif->title,
				'detail'     => wp_trim_words( (string) $notif->message, 14 ),
				'url'        => PortalHelpers::get_portal_url( $target ),
			);
		}

		foreach ( array_slice( $recent_orders, 0, 2 ) as $order ) {
			$date_obj     = $order->get_date_paid() ?: $order->get_date_created();
			$ts           = $date_obj instanceof \WC_DateTime ? $date_obj->getTimestamp() : 0;
			$status_slug  = $order->get_status();
			$status_label = function_exists( 'wc_get_order_status_name' ) ? wc_get_order_status_name( $status_slug ) : $status_slug;
			$is_paid      = $order->is_paid();

			$activities[] = array(
				'timestamp'  => $ts,
				'date_label' => $date_obj instanceof \WC_DateTime ? $date_obj->date_i18n( 'd M Y, H:i' ) : '—',
				'category'   => $is_paid ? __( 'Pembayaran', 'archondigital-client-portal' ) : __( 'Pesanan', 'archondigital-client-portal' ),
				'tone'       => $is_paid ? 'success' : 'warning',
				'title'      => sprintf( __( 'Pesanan #%s — %s', 'archondigital-client-portal' ), $order->get_order_number(), $status_label ),
				'detail'     => wp_strip_all_tags( $order->get_formatted_order_total() ),
				'url'        => $order->get_view_order_url(),
			);
		}

		foreach ( array_slice( $all_projects, 0, 2 ) as $prj ) {
			$updates = $this->projects->get_updates( (int) $prj->id );
			if ( empty( $updates ) ) {
				continue;
			}
			$latest_upd = $updates[0];
			$ts         = strtotime( (string) $latest_upd->created_at . ' UTC' );
			$activities[] = array(
				'timestamp'  => false !== $ts ? $ts : 0,
				'date_label' => PortalHelpers::format_date( (string) $latest_upd->created_at ),
				'category'   => __( 'Proyek', 'archondigital-client-portal' ),
				'tone'       => 'completed' === $latest_upd->status ? 'success' : 'info',
				'title'      => sprintf( __( '%1$s (%2$d%%)', 'archondigital-client-portal' ), $prj->name, (int) $latest_upd->progress ),
				'detail'     => wp_trim_words( (string) $latest_upd->note, 14 ),
				'url'        => $projects_url . '#project-' . (int) $prj->id,
			);
		}

		usort(
			$activities,
			static function ( array $a, array $b ): int {
				return (int) $b['timestamp'] <=> (int) $a['timestamp'];
			}
		);
		$activities = array_slice( $activities, 0, 4 );

		$user_initials = $this->build_user_initials( $user->display_name );
		?>
		<!-- 4 Compact Summary KPI Cards -->
		<section class="ad-portal-kpi-grid" aria-label="<?php echo esc_attr__( 'Ringkasan Statistik Akun', 'archondigital-client-portal' ); ?>">
			<article class="ad-portal-card ad-portal-kpi">
				<div class="ad-portal-kpi__head">
					<span class="ad-portal-kpi__label"><?php echo esc_html__( 'Total Pesanan', 'archondigital-client-portal' ); ?></span>
					<span class="ad-portal-kpi__icon ad-portal-kpi__icon--navy" aria-hidden="true">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
					</span>
				</div>
				<strong class="ad-portal-kpi__value ad-tabular"><?php echo esc_html( (string) $orders_count ); ?></strong>
				<div class="ad-portal-kpi__foot">
					<span class="ad-portal-kpi__hint">
						<?php
						echo esc_html(
							$pending_orders_count > 0
								? sprintf( __( '%d menunggu pembayaran', 'archondigital-client-portal' ), $pending_orders_count )
								: __( 'Seluruh transaksi toko', 'archondigital-client-portal' )
						);
						?>
					</span>
					<a href="<?php echo esc_url( $orders_url ); ?>"><?php echo esc_html__( 'Lihat', 'archondigital-client-portal' ); ?></a>
				</div>
			</article>

			<article class="ad-portal-card ad-portal-kpi">
				<div class="ad-portal-kpi__head">
					<span class="ad-portal-kpi__label"><?php echo esc_html__( 'Proyek Aktif', 'archondigital-client-portal' ); ?></span>
					<span class="ad-portal-kpi__icon ad-portal-kpi__icon--cyan" aria-hidden="true">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
					</span>
				</div>
				<strong class="ad-portal-kpi__value ad-tabular"><?php echo esc_html( (string) $active_projects_count ); ?></strong>
				<div class="ad-portal-kpi__foot">
					<span class="ad-portal-kpi__hint">
						<?php
						echo esc_html(
							$review_projects_count > 0
								? sprintf( __( '%d dalam tahap review', 'archondigital-client-portal' ), $review_projects_count )
								: __( 'Sedang dikerjakan', 'archondigital-client-portal' )
						);
						?>
					</span>
					<a href="<?php echo esc_url( $projects_url ); ?>"><?php echo esc_html__( 'Pantau', 'archondigital-client-portal' ); ?></a>
				</div>
			</article>

			<article class="ad-portal-card ad-portal-kpi">
				<div class="ad-portal-kpi__head">
					<span class="ad-portal-kpi__label"><?php echo esc_html__( 'Pesan Belum Dibaca', 'archondigital-client-portal' ); ?></span>
					<span class="ad-portal-kpi__icon ad-portal-kpi__icon--cyan" aria-hidden="true">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
					</span>
				</div>
				<strong class="ad-portal-kpi__value ad-tabular"><?php echo esc_html( (string) $unread_msgs ); ?></strong>
				<div class="ad-portal-kpi__foot">
					<span class="ad-portal-kpi__hint">
						<?php
						echo esc_html(
							$unread_notifs > 0
								? sprintf( __( '+ %d notifikasi baru', 'archondigital-client-portal' ), $unread_notifs )
								: __( 'Kotak masuk tim', 'archondigital-client-portal' )
						);
						?>
					</span>
					<a href="<?php echo esc_url( $messages_url ); ?>"><?php echo esc_html__( 'Buka', 'archondigital-client-portal' ); ?></a>
				</div>
			</article>

			<article class="ad-portal-card ad-portal-kpi">
				<div class="ad-portal-kpi__head">
					<span class="ad-portal-kpi__label"><?php echo esc_html__( 'Proyek Selesai', 'archondigital-client-portal' ); ?></span>
					<span class="ad-portal-kpi__icon ad-portal-kpi__icon--success" aria-hidden="true">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
					</span>
				</div>
				<strong class="ad-portal-kpi__value ad-tabular"><?php echo esc_html( (string) $completed_projects_count ); ?></strong>
				<div class="ad-portal-kpi__foot">
					<span class="ad-portal-kpi__hint"><?php echo esc_html__( 'Riwayat selesai', 'archondigital-client-portal' ); ?></span>
					<a href="<?php echo esc_url( $projects_url ); ?>"><?php echo esc_html__( 'Riwayat', 'archondigital-client-portal' ); ?></a>
				</div>
			</article>
		</section>

		<!-- Balanced Two-Column Overview Grid -->
		<div class="ad-overview-columns">
			<!-- Left Column (7/12): Recent Order + Active Projects -->
			<div class="ad-overview-col ad-overview-col--primary">
				<?php if ( $wc_active ) : ?>
					<section class="ad-portal-card ad-overview-panel" aria-labelledby="ad-overview-orders-heading">
						<div class="ad-overview-panel__head">
							<h3 id="ad-overview-orders-heading" class="ad-portal-h3" style="margin:0;"><?php echo esc_html__( 'Pesanan Terbaru', 'archondigital-client-portal' ); ?></h3>
							<a class="ad-overview-link" href="<?php echo esc_url( $orders_url ); ?>"><?php echo esc_html__( 'Semua Pesanan', 'archondigital-client-portal' ); ?></a>
						</div>

						<?php if ( empty( $recent_orders ) ) : ?>
							<div class="ad-overview-panel__body">
								<p class="ad-portal-empty" style="margin-bottom:14px;"><?php echo esc_html__( 'Belum ada transaksi atau pesanan produk digital pada akun Anda.', 'archondigital-client-portal' ); ?></p>
								<div class="ad-portal-actions">
									<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html__( 'Jelajahi Toko Produk', 'archondigital-client-portal' ); ?></a>
								</div>
							</div>
						<?php else : ?>
							<?php
							$latest_order      = $recent_orders[0];
							$latest_status     = $latest_order->get_status();
							$latest_label      = function_exists( 'wc_get_order_status_name' ) ? wc_get_order_status_name( $latest_status ) : $latest_status;
							$latest_badge      = self::get_wc_order_badge_class( $latest_status );
							$latest_date       = $latest_order->get_date_created();
							$latest_item_title = $this->summarize_order_items( $latest_order );
							$other_orders      = array_slice( $recent_orders, 1, 2 );
							?>
							<!-- Featured Latest Order -->
							<div class="ad-overview-featured-order">
								<div class="ad-overview-featured-order__meta">
									<div class="ad-overview-featured-order__top">
										<span class="ad-mono-meta ad-tabular">#<?php echo esc_html( $latest_order->get_order_number() ); ?></span>
										<span class="ad-portal-badge <?php echo esc_attr( $latest_badge ); ?>"><?php echo esc_html( $latest_label ); ?></span>
									</div>
									<p class="ad-overview-featured-order__product"><?php echo esc_html( $latest_item_title ); ?></p>
									<p class="ad-portal-muted ad-tabular" style="margin:0;">
										<?php if ( $latest_date instanceof \WC_DateTime ) : ?>
											<?php echo esc_html( $latest_date->date_i18n( 'd M Y' ) ); ?> ·
										<?php endif; ?>
										<strong class="ad-overview-featured-order__total"><?php echo wp_kses_post( $latest_order->get_formatted_order_total() ); ?></strong>
										<?php if ( '' !== trim( (string) $latest_order->get_payment_method_title() ) ) : ?>
											· <?php echo esc_html( $latest_order->get_payment_method_title() ); ?>
										<?php endif; ?>
									</p>
								</div>
								<div class="ad-portal-actions">
									<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( $latest_order->get_view_order_url() ); ?>"><?php echo esc_html__( 'Lihat Pesanan', 'archondigital-client-portal' ); ?></a>
								</div>
							</div>

							<?php if ( ! empty( $other_orders ) ) : ?>
								<div class="ad-overview-table-wrap">
									<table class="ad-overview-table">
										<thead>
											<tr>
												<th scope="col"><?php echo esc_html__( 'No. Pesanan', 'archondigital-client-portal' ); ?></th>
												<th scope="col"><?php echo esc_html__( 'Tanggal', 'archondigital-client-portal' ); ?></th>
												<th scope="col"><?php echo esc_html__( 'Layanan / Produk', 'archondigital-client-portal' ); ?></th>
												<th scope="col"><?php echo esc_html__( 'Total', 'archondigital-client-portal' ); ?></th>
												<th scope="col"><?php echo esc_html__( 'Status', 'archondigital-client-portal' ); ?></th>
												<th scope="col" class="ad-text-right"><?php echo esc_html__( 'Aksi', 'archondigital-client-portal' ); ?></th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ( $other_orders as $order ) : ?>
												<?php
												$status_slug  = $order->get_status();
												$status_label = function_exists( 'wc_get_order_status_name' ) ? wc_get_order_status_name( $status_slug ) : $status_slug;
												$badge_class  = self::get_wc_order_badge_class( $status_slug );
												$date_created = $order->get_date_created();
												?>
												<tr>
													<td class="ad-mono-meta ad-tabular">#<?php echo esc_html( $order->get_order_number() ); ?></td>
													<td class="ad-portal-muted ad-tabular"><?php echo esc_html( $date_created instanceof \WC_DateTime ? $date_created->date_i18n( 'd M Y' ) : '—' ); ?></td>
													<td><?php echo esc_html( $this->summarize_order_items( $order ) ); ?></td>
													<td class="ad-tabular"><strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong></td>
													<td><span class="ad-portal-badge <?php echo esc_attr( $badge_class ); ?>"><?php echo esc_html( $status_label ); ?></span></td>
													<td class="ad-text-right">
														<a class="ad-overview-link" href="<?php echo esc_url( $order->get_view_order_url() ); ?>"><?php echo esc_html__( 'Lihat Pesanan', 'archondigital-client-portal' ); ?></a>
													</td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
							<?php endif; ?>
						<?php endif; ?>
					</section>
				<?php endif; ?>

				<!-- Active Projects (up to 3 cards) -->
				<section class="ad-overview-block" aria-labelledby="ad-overview-projects-heading">
					<div class="ad-overview-block__head">
						<h3 id="ad-overview-projects-heading" class="ad-portal-h3" style="margin:0;"><?php echo esc_html__( 'Proyek Aktif', 'archondigital-client-portal' ); ?></h3>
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
								$pct       = max( 0, min( 100, (int) $prj->progress ) );
								$bar_class = 'completed' === $prj->status ? 'is-completed' : ( 'review' === $prj->status ? 'is-review' : '' );
								?>
								<article class="ad-portal-card ad-overview-project-card">
									<div class="ad-overview-project-card__top">
										<div class="ad-overview-project-card__badges">
											<span class="ad-portal-badge <?php echo esc_attr( PortalHelpers::get_status_badge_class( $prj->status ) ); ?>">
												<?php echo esc_html( $project_statuses[ $prj->status ] ?? $prj->status ); ?>
											</span>
											<span class="ad-mono-meta"><?php echo esc_html( $prj->project_code ); ?></span>
										</div>
										<h4 class="ad-overview-project-card__title"><?php echo esc_html( $prj->name ); ?></h4>
									</div>

									<div class="ad-overview-project-card__progress">
										<div class="ad-overview-project-card__progress-row">
											<span class="ad-portal-muted"><?php echo esc_html__( 'Progress pengerjaan', 'archondigital-client-portal' ); ?></span>
											<strong class="ad-tabular"><?php echo esc_html( (string) $pct ); ?>%</strong>
										</div>
										<div class="ad-portal-progress" role="progressbar" aria-valuenow="<?php echo esc_attr( (string) $pct ); ?>" aria-valuemin="0" aria-valuemax="100">
											<div class="ad-portal-progress__bar <?php echo esc_attr( $bar_class ); ?>" style="width:<?php echo esc_attr( (string) $pct ); ?>%;"></div>
										</div>
									</div>

									<footer class="ad-overview-project-card__foot">
										<span class="ad-portal-muted ad-tabular"><?php echo esc_html( sprintf( __( 'Diperbarui %s', 'archondigital-client-portal' ), PortalHelpers::format_date( $prj->updated_at, false ) ) ); ?></span>
										<a class="ad-overview-link" href="<?php echo esc_url( $projects_url . '#project-' . (int) $prj->id ); ?>"><?php echo esc_html__( 'Lihat Proyek →', 'archondigital-client-portal' ); ?></a>
									</footer>
								</article>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</section>
			</div>

			<!-- Right Column (5/12): Recent Activity + Recent Messages + Recent Client Briefs -->
			<div class="ad-overview-col ad-overview-col--secondary">
				<!-- Chronological Recent Activity -->
				<section class="ad-portal-card ad-overview-panel" aria-labelledby="ad-overview-activity-heading">
					<div class="ad-overview-panel__head">
						<h3 id="ad-overview-activity-heading" class="ad-portal-h3" style="margin:0;"><?php echo esc_html__( 'Aktivitas Terbaru', 'archondigital-client-portal' ); ?></h3>
						<a class="ad-overview-link" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'notifications' ) ) ); ?>"><?php echo esc_html__( 'Semua Notifikasi', 'archondigital-client-portal' ); ?></a>
					</div>

					<?php if ( empty( $activities ) ) : ?>
						<div class="ad-overview-panel__body">
							<p class="ad-portal-empty" style="margin:0;"><?php echo esc_html__( 'Belum ada aktivitas pesanan, pembayaran, atau pembaruan proyek.', 'archondigital-client-portal' ); ?></p>
						</div>
					<?php else : ?>
						<ul class="ad-overview-feed">
							<?php foreach ( $activities as $act ) : ?>
								<li class="ad-overview-feed__item">
									<div class="ad-overview-feed__top">
										<span class="ad-overview-feed__cat ad-overview-feed__cat--<?php echo esc_attr( $act['tone'] ); ?>"><?php echo esc_html( $act['category'] ); ?></span>
										<span class="ad-portal-muted ad-tabular"><?php echo esc_html( $act['date_label'] ); ?></span>
									</div>
									<a class="ad-overview-feed__title" href="<?php echo esc_url( $act['url'] ); ?>"><?php echo esc_html( $act['title'] ); ?></a>
									<?php if ( '' !== trim( (string) $act['detail'] ) ) : ?>
										<p class="ad-overview-feed__desc"><?php echo esc_html( $act['detail'] ); ?></p>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>

				<!-- Recent Messages -->
				<section class="ad-portal-card ad-overview-panel" aria-labelledby="ad-overview-messages-heading">
					<div class="ad-overview-panel__head">
						<h3 id="ad-overview-messages-heading" class="ad-portal-h3" style="margin:0;"><?php echo esc_html__( 'Pesan Terbaru', 'archondigital-client-portal' ); ?></h3>
						<a class="ad-overview-link" href="<?php echo esc_url( $messages_url ); ?>"><?php echo esc_html__( 'Lihat Semua Pesan', 'archondigital-client-portal' ); ?></a>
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
								$sender_label    = $is_admin_sender ? __( 'Tim ArchonDigital', 'archondigital-client-portal' ) : __( 'Anda', 'archondigital-client-portal' );
								$sender_initials = $is_admin_sender ? 'AD' : $user_initials;
								$thread_url      = PortalHelpers::get_portal_url(
									array(
										'tab'          => 'messages',
										'context_type' => (string) $msg->context_type,
										'context_id'   => (int) $msg->context_id,
									)
								);
								?>
								<li class="ad-overview-msg-item <?php echo $is_unread ? 'is-unread' : ''; ?>">
									<div class="ad-overview-msg-item__avatar <?php echo $is_admin_sender ? 'is-team' : ''; ?>" aria-hidden="true">
										<?php echo esc_html( $sender_initials ); ?>
									</div>
									<div class="ad-overview-msg-item__body">
										<div class="ad-overview-msg-item__top">
											<a class="ad-overview-msg-item__sender" href="<?php echo esc_url( $thread_url ); ?>"><?php echo esc_html( $sender_label ); ?></a>
											<span class="ad-portal-muted ad-tabular"><?php echo esc_html( PortalHelpers::format_date( (string) $msg->created_at ) ); ?></span>
										</div>
										<p class="ad-overview-msg-item__preview"><?php echo esc_html( wp_trim_words( (string) $msg->body, 14 ) ); ?></p>
									</div>
									<?php if ( $is_unread ) : ?>
										<span class="ad-overview-msg-item__unread" title="<?php echo esc_attr__( 'Belum dibaca', 'archondigital-client-portal' ); ?>">
											<?php echo esc_html__( 'Baru', 'archondigital-client-portal' ); ?>
										</span>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>

				<!-- Recent Client Briefs -->
				<section class="ad-portal-card ad-overview-panel" aria-labelledby="ad-overview-briefs-heading">
					<div class="ad-overview-panel__head">
						<h3 id="ad-overview-briefs-heading" class="ad-portal-h3" style="margin:0;"><?php echo esc_html__( 'Client Brief Terbaru', 'archondigital-client-portal' ); ?></h3>
						<a class="ad-overview-link" href="<?php echo esc_url( $briefs_url ); ?>"><?php echo esc_html__( 'Semua Brief', 'archondigital-client-portal' ); ?></a>
					</div>

					<?php if ( empty( $recent_briefs ) && empty( $recent_reqs ) ) : ?>
						<div class="ad-overview-panel__body">
							<p class="ad-portal-empty" style="margin-bottom:14px;"><?php echo esc_html__( 'Belum ada Client Brief atau permintaan layanan yang terhubung dengan akun ini.', 'archondigital-client-portal' ); ?></p>
							<div class="ad-portal-actions">
								<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_brief_url() ); ?>"><?php echo esc_html__( 'Kirim Client Brief', 'archondigital-client-portal' ); ?></a>
								<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'claim' ) ) ); ?>"><?php echo esc_html__( 'Klaim Brief Tamu', 'archondigital-client-portal' ); ?></a>
							</div>
						</div>
					<?php else : ?>
						<ul class="ad-overview-feed">
							<?php foreach ( $recent_briefs as $brief ) : ?>
								<li class="ad-overview-feed__item">
									<div class="ad-overview-feed__top">
										<span class="ad-mono-meta"><?php echo esc_html( $brief->reference_code ); ?></span>
										<span class="ad-portal-badge <?php echo esc_attr( PortalHelpers::get_status_badge_class( $brief->status ) ); ?>">
											<?php echo esc_html( $brief_statuses[ $brief->status ] ?? $brief->status ); ?>
										</span>
									</div>
									<a class="ad-overview-feed__title" href="<?php echo esc_url( $briefs_url ); ?>"><?php echo esc_html( $services[ $brief->service_type ] ?? $brief->service_type ); ?></a>
									<p class="ad-portal-muted ad-tabular" style="margin:2px 0 0;"><?php echo esc_html( sprintf( __( 'Dikirim %s', 'archondigital-client-portal' ), PortalHelpers::format_date( (string) $brief->created_at, false ) ) ); ?></p>
								</li>
							<?php endforeach; ?>
							<?php foreach ( $recent_reqs as $req ) : ?>
								<li class="ad-overview-feed__item">
									<div class="ad-overview-feed__top">
										<span class="ad-mono-meta"><?php echo esc_html( $req->reference_code ); ?></span>
										<span class="ad-portal-badge <?php echo esc_attr( PortalHelpers::get_status_badge_class( $req->status ) ); ?>">
											<?php echo esc_html( $req_statuses[ $req->status ] ?? $req->status ); ?>
										</span>
									</div>
									<a class="ad-overview-feed__title" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'requests' ) ) ); ?>"><?php echo esc_html( $req->title ); ?></a>
									<p class="ad-portal-muted ad-tabular" style="margin:2px 0 0;"><?php echo esc_html( sprintf( __( 'Dikirim %s', 'archondigital-client-portal' ), PortalHelpers::format_date( (string) $req->created_at, false ) ) ); ?></p>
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
	 * Render unified Client Brief workspace inside My Account (`client-briefs` endpoint)
	 * combining Daftar Client Brief, Permintaan Layanan, and Klaim Brief Tamu.
	 */
	public function render_brief_workspace( \WP_User $user ): string {
		$user_id        = (int) $user->ID;
		$briefs_count   = $this->briefs->count_by_user( $user_id );
		$requests_count = $this->requests->count_by_user( $user_id );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Section routing.
		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( (string) $_GET['section'] ) ) : '';
		if ( '' === $section ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_GET['from_brief'] ) || isset( $_GET['request_id'] ) ) {
				$section = 'requests';
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			} elseif ( isset( $_GET['ref'] ) || isset( $_GET['claim_token'] ) ) {
				$section = 'claim';
			} else {
				$section = 'briefs';
			}
		}

		if ( ! in_array( $section, array( 'briefs', 'requests', 'claim' ), true ) ) {
			$section = 'briefs';
		}

		ob_start();
		?>
		<div class="ad-portal-root ad-unified-section">
			<nav class="ad-portal-tabs" aria-label="<?php echo esc_attr__( 'Sub-menu Client Brief', 'archondigital-client-portal' ); ?>">
				<a class="ad-portal-tab <?php echo 'briefs' === $section ? 'is-active' : ''; ?>" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'briefs' ) ) ); ?>" <?php echo 'briefs' === $section ? 'aria-current="page"' : ''; ?>>
					<?php echo esc_html( sprintf( '%s (%d)', __( 'Daftar Brief', 'archondigital-client-portal' ), $briefs_count ) ); ?>
				</a>
				<a class="ad-portal-tab <?php echo 'requests' === $section ? 'is-active' : ''; ?>" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'requests' ) ) ); ?>" <?php echo 'requests' === $section ? 'aria-current="page"' : ''; ?>>
					<?php echo esc_html( sprintf( '%s (%d)', __( 'Permintaan Layanan', 'archondigital-client-portal' ), $requests_count ) ); ?>
				</a>
				<a class="ad-portal-tab <?php echo 'claim' === $section ? 'is-active' : ''; ?>" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'claim' ) ) ); ?>" <?php echo 'claim' === $section ? 'aria-current="page"' : ''; ?>>
					<?php echo esc_html__( 'Klaim Brief Tamu', 'archondigital-client-portal' ); ?>
				</a>
			</nav>

			<?php
			if ( 'requests' === $section ) {
				$this->render_requests_tab( $user_id );
			} elseif ( 'claim' === $section ) {
				$this->render_claim_tab( $user );
			} else {
				$this->render_briefs_tab( $user_id );
			}
			?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render Proyek & Progress section inside My Account (`projects` endpoint).
	 */
	public function render_projects_section( \WP_User $user ): string {
		ob_start();
		?>
		<div class="ad-portal-root ad-unified-section">
			<?php $this->render_projects_tab( (int) $user->ID ); ?>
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

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Section routing.
		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( (string) $_GET['section'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['context_type'] ) || isset( $_GET['context_id'] ) ) {
			$section = 'messages';
		} elseif ( '' === $section ) {
			$section = $unread_notifs > 0 && 0 === $unread_msgs ? 'notifications' : 'messages';
		}

		if ( ! in_array( $section, array( 'messages', 'notifications' ), true ) ) {
			$section = 'messages';
		}

		ob_start();
		?>
		<div class="ad-portal-root ad-unified-section">
			<nav class="ad-portal-tabs" aria-label="<?php echo esc_attr__( 'Sub-menu Pesan & Notifikasi', 'archondigital-client-portal' ); ?>">
				<a class="ad-portal-tab <?php echo 'messages' === $section ? 'is-active' : ''; ?>" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'messages' ) ) ); ?>" <?php echo 'messages' === $section ? 'aria-current="page"' : ''; ?>>
					<?php
					echo esc_html(
						$unread_msgs > 0
							? sprintf( '%s (%d)', __( 'Pesan Dua Arah', 'archondigital-client-portal' ), $unread_msgs )
							: __( 'Pesan Dua Arah', 'archondigital-client-portal' )
					);
					?>
				</a>
				<a class="ad-portal-tab <?php echo 'notifications' === $section ? 'is-active' : ''; ?>" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'notifications' ) ) ); ?>" <?php echo 'notifications' === $section ? 'aria-current="page"' : ''; ?>>
					<?php
					echo esc_html(
						$unread_notifs > 0
							? sprintf( '%s (%d)', __( 'Notifikasi Portal', 'archondigital-client-portal' ), $unread_notifs )
							: __( 'Notifikasi Portal', 'archondigital-client-portal' )
					);
					?>
				</a>
			</nav>

			<?php
			if ( 'notifications' === $section ) {
				$this->render_notifications_tab( $user_id );
			} else {
				$this->render_messages_tab( $user_id );
			}
			?>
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
	 * Client Briefs list + create Service Request trigger.
	 */
	private function render_briefs_tab( int $user_id ): void {
		$items    = $this->briefs->get_by_user( $user_id );
		$statuses = PortalHelpers::get_brief_statuses();
		$services = PortalHelpers::get_service_types();
		?>
		<div class="ad-portal-card ad-portal-card--padded">
			<div class="ad-portal-card-head">
				<h2 class="ad-portal-h2"><?php echo esc_html__( 'Daftar Client Brief Anda', 'archondigital-client-portal' ); ?></h2>
				<div class="ad-portal-actions">
					<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'claim' ) ) ); ?>"><?php echo esc_html__( 'Klaim Brief Tamu', 'archondigital-client-portal' ); ?></a>
					<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( PortalHelpers::get_brief_url() ); ?>"><?php echo esc_html__( '+ Brief Baru', 'archondigital-client-portal' ); ?></a>
				</div>
			</div>

			<?php if ( empty( $items ) ) : ?>
				<p class="ad-portal-empty"><?php echo esc_html__( 'Anda belum memiliki pengajuan Client Brief. Mulai kirim brief baru atau klaim brief yang sebelumnya dikirim sebagai tamu.', 'archondigital-client-portal' ); ?></p>
			<?php else : ?>
				<div style="display:flex;flex-direction:column;gap:16px;">
					<?php foreach ( $items as $brief ) : ?>
						<article class="ad-portal-subcard">
							<div class="ad-portal-card-head">
								<div>
									<span class="ad-mono-meta"><?php echo esc_html( $brief->reference_code ); ?></span>
									<h3 class="ad-portal-h3" style="margin-top:4px;"><?php echo esc_html( $services[ $brief->service_type ] ?? $brief->service_type ); ?></h3>
								</div>
								<span class="ad-portal-badge <?php echo esc_attr( PortalHelpers::get_status_badge_class( $brief->status ) ); ?>">
									<?php echo esc_html( $statuses[ $brief->status ] ?? $brief->status ); ?>
								</span>
							</div>
							<p class="ad-portal-muted"><?php echo esc_html( sprintf( __( 'Dikirim: %s', 'archondigital-client-portal' ), PortalHelpers::format_date( $brief->created_at ) ) ); ?></p>
							<p><?php echo esc_html( $brief->project_description ); ?></p>
							<?php if ( '' !== trim( (string) $brief->admin_notes ) ) : ?>
								<div class="ad-portal-alert ad-portal-alert--info">
									<strong><?php echo esc_html__( 'Catatan Admin:', 'archondigital-client-portal' ); ?></strong>
									<?php echo esc_html( $brief->admin_notes ); ?>
								</div>
							<?php endif; ?>
							<div class="ad-portal-actions" style="margin-top:12px;">
								<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'requests', 'from_brief' => (int) $brief->id ) ) ); ?>"><?php echo esc_html__( 'Ajukan Permintaan Layanan dari Brief Ini', 'archondigital-client-portal' ); ?></a>
								<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'messages', 'context_type' => 'brief', 'context_id' => (int) $brief->id ) ) ); ?>"><?php echo esc_html__( 'Buka Pesan', 'archondigital-client-portal' ); ?></a>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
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
		<div class="ad-portal-card ad-portal-card--padded">
			<h2 class="ad-portal-h2"><?php echo esc_html__( 'Klaim Pengajuan Client Brief Tamu', 'archondigital-client-portal' ); ?></h2>
			<p class="ad-portal-muted">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: logged in email */
						__( 'Demi keamanan, pengajuan tamu tidak ditautkan otomatis hanya berdasarkan kecocokan alamat email. Pengajuan hanya dapat diklaim ke akun %s setelah Anda memasukkan nomor referensi beserta kode verifikasi yang dikirimkan ke email tersebut.', 'archondigital-client-portal' ),
						$user->user_email
					)
				);
				?>
			</p>

			<div class="ad-portal-grid-2" style="margin-top:20px;">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-subcard ad-portal-form">
					<h3 class="ad-portal-h3"><?php echo esc_html__( 'Langkah 1: Minta Kode Verifikasi Klaim', 'archondigital-client-portal' ); ?></h3>
					<input type="hidden" name="action" value="ad_portal_request_claim" />
					<?php wp_nonce_field( 'ad_portal_request_claim', 'ad_claim_req_nonce' ); ?>
					<div class="ad-portal-field">
						<label for="ad-claim-req-ref"><?php echo esc_html__( 'Nomor Referensi Brief', 'archondigital-client-portal' ); ?></label>
						<input id="ad-claim-req-ref" name="reference_code" type="text" class="ad-input" required placeholder="BRF-YYYYMMDD-XXXXXX" value="<?php echo esc_attr( $prefill_ref ); ?>" />
					</div>
					<button type="submit" class="ad-btn ad-btn-outline-light"><?php echo esc_html__( 'Kirim Kode Klaim ke Email', 'archondigital-client-portal' ); ?></button>
				</form>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-subcard ad-portal-form">
					<h3 class="ad-portal-h3"><?php echo esc_html__( 'Langkah 2: Konfirmasi Kode Klaim', 'archondigital-client-portal' ); ?></h3>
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
					<button type="submit" class="ad-btn ad-btn-primary"><?php echo esc_html__( 'Verifikasi & Klaim Brief', 'archondigital-client-portal' ); ?></button>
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
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$from_brief = isset( $_GET['from_brief'] ) ? absint( wp_unslash( (string) $_GET['from_brief'] ) ) : 0;
		?>
		<div class="ad-portal-card ad-portal-card--padded" style="margin-bottom:24px;">
			<h2 class="ad-portal-h2"><?php echo esc_html__( 'Ajukan Permintaan Layanan dari Client Brief', 'archondigital-client-portal' ); ?></h2>
			<?php if ( empty( $my_briefs ) ) : ?>
				<p class="ad-portal-empty"><?php echo esc_html__( 'Anda memerlukan minimal satu Client Brief pada akun ini sebelum membuat permintaan layanan.', 'archondigital-client-portal' ); ?></p>
				<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( PortalHelpers::get_brief_url() ); ?>"><?php echo esc_html__( 'Buat Client Brief Sekarang', 'archondigital-client-portal' ); ?></a>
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
					<button type="submit" class="ad-btn ad-btn-primary"><?php echo esc_html__( 'Kirim Permintaan Layanan', 'archondigital-client-portal' ); ?></button>
				</form>
			<?php endif; ?>
		</div>

		<div class="ad-portal-card ad-portal-card--padded">
			<h2 class="ad-portal-h2"><?php echo esc_html__( 'Daftar Permintaan Layanan Anda', 'archondigital-client-portal' ); ?></h2>
			<?php if ( empty( $items ) ) : ?>
				<p class="ad-portal-empty"><?php echo esc_html__( 'Belum ada permintaan layanan pada akun Anda.', 'archondigital-client-portal' ); ?></p>
			<?php else : ?>
				<div style="display:flex;flex-direction:column;gap:16px;">
					<?php foreach ( $items as $req ) : ?>
						<article class="ad-portal-subcard">
							<div class="ad-portal-card-head">
								<div>
									<span class="ad-mono-meta"><?php echo esc_html( $req->reference_code ); ?></span>
									<h3 class="ad-portal-h3" style="margin-top:4px;"><?php echo esc_html( $req->title ); ?></h3>
								</div>
								<span class="ad-portal-badge <?php echo esc_attr( PortalHelpers::get_status_badge_class( $req->status ) ); ?>">
									<?php echo esc_html( $statuses[ $req->status ] ?? $req->status ); ?>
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

							<?php if ( '' !== trim( (string) $req->admin_summary ) ) : ?>
								<div class="ad-portal-alert ad-portal-alert--info">
									<strong><?php echo esc_html__( 'Catatan Admin:', 'archondigital-client-portal' ); ?></strong>
									<?php echo esc_html( $req->admin_summary ); ?>
								</div>
							<?php endif; ?>

							<?php if ( '' !== trim( (string) $req->additional_info ) ) : ?>
								<div class="ad-portal-alert ad-portal-alert--neutral" style="margin-top:10px;">
									<strong><?php echo esc_html__( 'Informasi Tambahan Terkirim:', 'archondigital-client-portal' ); ?></strong>
									<div style="white-space:pre-line;margin-top:4px;"><?php echo esc_html( $req->additional_info ); ?></div>
								</div>
							<?php endif; ?>

							<?php if ( 'need_more_info' === $req->status ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-form" style="margin-top:14px;">
									<input type="hidden" name="action" value="ad_portal_submit_request_info" />
									<input type="hidden" name="request_id" value="<?php echo esc_attr( (string) $req->id ); ?>" />
									<?php wp_nonce_field( 'ad_submit_request_info_' . (int) $req->id, 'ad_req_info_nonce' ); ?>
									<div class="ad-portal-field">
										<label for="ad-add-info-<?php echo esc_attr( (string) $req->id ); ?>"><?php echo esc_html__( 'Admin Meminta Informasi Tambahan — Kirim Balasan Anda:', 'archondigital-client-portal' ); ?></label>
										<textarea id="ad-add-info-<?php echo esc_attr( (string) $req->id ); ?>" name="additional_info" rows="3" class="ad-textarea" required minlength="5" maxlength="4000"></textarea>
									</div>
									<button type="submit" class="ad-btn ad-btn-primary"><?php echo esc_html__( 'Kirim Informasi Tambahan', 'archondigital-client-portal' ); ?></button>
								</form>
							<?php endif; ?>

							<div class="ad-portal-actions" style="margin-top:12px;">
								<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'messages', 'context_type' => 'request', 'context_id' => (int) $req->id ) ) ); ?>"><?php echo esc_html__( 'Buka Percakapan', 'archondigital-client-portal' ); ?></a>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Projects tab: read-only progress, dates, status, update log.
	 */
	private function render_projects_tab( int $user_id ): void {
		$items    = $this->projects->get_by_user( $user_id );
		$statuses = PortalHelpers::get_project_statuses();
		?>
		<div class="ad-portal-card ad-portal-card--padded">
			<h2 class="ad-portal-h2"><?php echo esc_html__( 'Proyek & Progress Anda', 'archondigital-client-portal' ); ?></h2>
			<?php if ( empty( $items ) ) : ?>
				<p class="ad-portal-empty"><?php echo esc_html__( 'Belum ada proyek aktif atau selesai pada akun Anda. Proyek akan muncul setelah permintaan layanan disetujui dan dikonversi menjadi proyek oleh admin.', 'archondigital-client-portal' ); ?></p>
			<?php else : ?>
				<div style="display:flex;flex-direction:column;gap:20px;">
					<?php foreach ( $items as $prj ) : ?>
						<?php $updates = $this->projects->get_updates( (int) $prj->id ); ?>
						<article id="project-<?php echo esc_attr( (string) (int) $prj->id ); ?>" class="ad-portal-subcard">
							<div class="ad-portal-card-head">
								<div>
									<span class="ad-mono-meta"><?php echo esc_html( $prj->project_code ); ?></span>
									<h3 class="ad-portal-h3" style="margin-top:4px;"><?php echo esc_html( $prj->name ); ?></h3>
								</div>
								<span class="ad-portal-badge <?php echo esc_attr( PortalHelpers::get_status_badge_class( $prj->status ) ); ?>">
									<?php echo esc_html( $statuses[ $prj->status ] ?? $prj->status ); ?>
								</span>
							</div>

							<p><?php echo esc_html( $prj->description ); ?></p>

							<div class="ad-portal-meta-row">
								<span><strong><?php echo esc_html__( 'Mulai:', 'archondigital-client-portal' ); ?></strong> <?php echo esc_html( PortalHelpers::format_date( $prj->start_date, false ) ); ?></span>
								<span><strong><?php echo esc_html__( 'Target Selesai:', 'archondigital-client-portal' ); ?></strong> <?php echo esc_html( PortalHelpers::format_date( $prj->target_date, false ) ); ?></span>
								<span class="ad-tabular"><strong><?php echo esc_html__( 'Progres:', 'archondigital-client-portal' ); ?></strong> <?php echo esc_html( (string) (int) $prj->progress ); ?>%</span>
							</div>

							<div class="ad-portal-progress" role="progressbar" aria-valuenow="<?php echo esc_attr( (string) (int) $prj->progress ); ?>" aria-valuemin="0" aria-valuemax="100">
								<div class="ad-portal-progress__bar" style="width:<?php echo esc_attr( (string) max( 0, min( 100, (int) $prj->progress ) ) ); ?>%;"></div>
							</div>

							<?php if ( '' !== trim( (string) $prj->staging_url ) ) : ?>
								<p style="margin-top:10px;"><a href="<?php echo esc_url( $prj->staging_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Buka Tautan Staging / Pratinjau ↗', 'archondigital-client-portal' ); ?></a></p>
							<?php endif; ?>

							<?php if ( ! empty( $updates ) ) : ?>
								<div style="margin-top:16px;">
									<h4 class="ad-portal-h4"><?php echo esc_html__( 'Catatan Pembaruan Proyek', 'archondigital-client-portal' ); ?></h4>
									<ul class="ad-portal-list">
										<?php foreach ( $updates as $upd ) : ?>
											<li>
												<span class="ad-portal-muted"><?php echo esc_html( PortalHelpers::format_date( $upd->created_at ) ); ?> · <?php echo esc_html( ( $statuses[ $upd->status ] ?? $upd->status ) . ' (' . (int) $upd->progress . '%)' ); ?></span>
												<div><?php echo esc_html( $upd->note ); ?></div>
											</li>
										<?php endforeach; ?>
									</ul>
								</div>
							<?php endif; ?>

							<div class="ad-portal-actions" style="margin-top:14px;">
								<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'messages', 'context_type' => 'project', 'context_id' => (int) $prj->id ) ) ); ?>"><?php echo esc_html__( 'Diskusikan Proyek', 'archondigital-client-portal' ); ?></a>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Two-way messaging tab strictly isolated to user's own briefs, requests, and projects.
	 */
	private function render_messages_tab( int $user_id ): void {
		$my_briefs   = $this->briefs->get_by_user( $user_id );
		$my_requests = $this->requests->get_by_user( $user_id );
		$my_projects = $this->projects->get_by_user( $user_id );

		$threads = array();
		foreach ( $my_projects as $prj ) {
			$threads[] = array( 'type' => 'project', 'id' => (int) $prj->id, 'label' => $prj->project_code . ' — ' . $prj->name );
		}
		foreach ( $my_requests as $req ) {
			$threads[] = array( 'type' => 'request', 'id' => (int) $req->id, 'label' => $req->reference_code . ' — ' . $req->title );
		}
		foreach ( $my_briefs as $brf ) {
			$threads[] = array( 'type' => 'brief', 'id' => (int) $brf->id, 'label' => $brf->reference_code . ' — Brief' );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$req_type = isset( $_GET['context_type'] ) ? sanitize_key( wp_unslash( (string) $_GET['context_type'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$req_id   = isset( $_GET['context_id'] ) ? absint( wp_unslash( (string) $_GET['context_id'] ) ) : 0;

		$active_context = null;
		if ( '' !== $req_type && $req_id > 0 ) {
			$owned = $this->communication->resolve_owned_context( $req_type, $req_id, $user_id );
			if ( null !== $owned ) {
				$active_context = array( 'type' => $req_type, 'id' => $req_id, 'label' => $owned['label'] );
			}
		} elseif ( ! empty( $threads ) ) {
			$active_context = $threads[0];
		}
		?>
		<div class="ad-portal-card ad-portal-card--padded">
			<h2 class="ad-portal-h2"><?php echo esc_html__( 'Pesan & Komunikasi Admin', 'archondigital-client-portal' ); ?></h2>
			<?php if ( empty( $threads ) ) : ?>
				<p class="ad-portal-empty"><?php echo esc_html__( 'Belum ada Client Brief, Permintaan Layanan, atau Proyek untuk diajak berdiskusi.', 'archondigital-client-portal' ); ?></p>
			<?php else : ?>
				<div class="ad-portal-filter-row" style="margin-bottom:20px;">
					<?php foreach ( $threads as $th ) : ?>
						<?php $is_cur = null !== $active_context && $active_context['type'] === $th['type'] && $active_context['id'] === $th['id']; ?>
						<a
							class="ad-filter-btn <?php echo $is_cur ? 'is-active' : ''; ?>"
							href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'messages', 'context_type' => $th['type'], 'context_id' => $th['id'] ) ) ); ?>"
						><?php echo esc_html( $th['label'] ); ?></a>
					<?php endforeach; ?>
				</div>

				<?php if ( null !== $active_context ) : ?>
					<?php $thread_messages = $this->messages->get_thread( $active_context['type'], $active_context['id'], $user_id, false ); ?>
					<div class="ad-portal-subcard">
						<div class="ad-portal-card-head">
							<h3 class="ad-portal-h3"><?php echo esc_html( $active_context['label'] ); ?></h3>
							<?php if ( ! empty( $thread_messages ) ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="ad_portal_mark_thread_read" />
									<input type="hidden" name="context_type" value="<?php echo esc_attr( $active_context['type'] ); ?>" />
									<input type="hidden" name="context_id" value="<?php echo esc_attr( (string) $active_context['id'] ); ?>" />
									<?php wp_nonce_field( 'ad_mark_thread_read_' . $active_context['type'] . '_' . $active_context['id'], 'ad_thread_read_nonce' ); ?>
									<button type="submit" class="ad-btn ad-btn-outline-light"><?php echo esc_html__( 'Tandai Sudah Dibaca', 'archondigital-client-portal' ); ?></button>
								</form>
							<?php endif; ?>
						</div>

						<div class="ad-portal-thread">
							<?php if ( empty( $thread_messages ) ) : ?>
								<p class="ad-portal-empty"><?php echo esc_html__( 'Belum ada pesan dalam percakapan ini. Kirim pesan pertama Anda di bawah.', 'archondigital-client-portal' ); ?></p>
							<?php else : ?>
								<?php foreach ( $thread_messages as $msg ) : ?>
									<div class="ad-portal-msg ad-portal-msg--<?php echo 'admin' === $msg->sender_role ? 'admin' : 'client'; ?>">
										<div class="ad-portal-msg__meta">
											<strong><?php echo esc_html( 'admin' === $msg->sender_role ? __( 'Admin ArchonDigital', 'archondigital-client-portal' ) : __( 'Anda', 'archondigital-client-portal' ) ); ?></strong>
											<span><?php echo esc_html( PortalHelpers::format_date( $msg->created_at ) ); ?></span>
										</div>
										<div class="ad-portal-msg__body"><?php echo nl2br( esc_html( $msg->body ) ); ?></div>
									</div>
								<?php endforeach; ?>
							<?php endif; ?>
						</div>

						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-form" style="margin-top:20px;">
							<input type="hidden" name="action" value="ad_portal_send_client_message" />
							<input type="hidden" name="context_type" value="<?php echo esc_attr( $active_context['type'] ); ?>" />
							<input type="hidden" name="context_id" value="<?php echo esc_attr( (string) $active_context['id'] ); ?>" />
							<?php wp_nonce_field( 'ad_send_message_' . $active_context['type'] . '_' . $active_context['id'], 'ad_message_nonce' ); ?>
							<div class="ad-portal-field">
								<label for="ad-msg-body"><?php echo esc_html__( 'Tulis Pesan', 'archondigital-client-portal' ); ?></label>
								<textarea id="ad-msg-body" name="message_body" rows="3" class="ad-textarea" required minlength="2" maxlength="3000" placeholder="<?php echo esc_attr__( 'Tulis pertanyaan atau pembaruan untuk tim ArchonDigital...', 'archondigital-client-portal' ); ?>"></textarea>
							</div>
							<button type="submit" class="ad-btn ad-btn-primary"><?php echo esc_html__( 'Kirim Pesan', 'archondigital-client-portal' ); ?></button>
						</form>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Notifications tab with mark read & mark all read controls.
	 */
	private function render_notifications_tab( int $user_id ): void {
		$items  = $this->notifications->get_by_user( $user_id, 50 );
		$unread = $this->notifications->count_unread( $user_id );
		?>
		<div class="ad-portal-card ad-portal-card--padded">
			<div class="ad-portal-card-head">
				<h2 class="ad-portal-h2"><?php echo esc_html__( 'Notifikasi Portal', 'archondigital-client-portal' ); ?></h2>
				<?php if ( $unread > 0 ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="ad_portal_mark_all_notifications_read" />
						<?php wp_nonce_field( 'ad_mark_all_notifs', 'ad_notif_all_nonce' ); ?>
						<button type="submit" class="ad-btn ad-btn-outline-light"><?php echo esc_html__( 'Tandai Semua Dibaca', 'archondigital-client-portal' ); ?></button>
					</form>
				<?php endif; ?>
			</div>

			<?php if ( empty( $items ) ) : ?>
				<p class="ad-portal-empty"><?php echo esc_html__( 'Belum ada notifikasi baru.', 'archondigital-client-portal' ); ?></p>
			<?php else : ?>
				<div style="display:flex;flex-direction:column;gap:12px;">
					<?php foreach ( $items as $notif ) : ?>
						<?php
						$detail_args = array( 'tab' => $notif->target_tab ?: 'overview' );
						if ( 'messages' === $detail_args['tab'] && ! empty( $notif->context_type ) && (int) $notif->context_id > 0 ) {
							$detail_args['context_type'] = (string) $notif->context_type;
							$detail_args['context_id']   = (int) $notif->context_id;
						}
						?>
						<div class="ad-portal-subcard <?php echo 0 === (int) $notif->is_read ? 'is-unread' : ''; ?>">
							<div class="ad-portal-card-head">
								<strong><?php echo esc_html( $notif->title ); ?></strong>
								<span class="ad-portal-badge <?php echo 0 === (int) $notif->is_read ? 'ad-portal-badge--info' : 'ad-portal-badge--neutral'; ?>">
									<?php echo esc_html( 0 === (int) $notif->is_read ? __( 'Belum Dibaca', 'archondigital-client-portal' ) : __( 'Dibaca', 'archondigital-client-portal' ) ); ?>
								</span>
							</div>
							<p style="margin:6px 0;"><?php echo esc_html( $notif->message ); ?></p>
							<div class="ad-portal-card-head" style="margin-top:8px;">
								<span class="ad-portal-muted"><?php echo esc_html( PortalHelpers::format_date( $notif->created_at ) ); ?></span>
								<div class="ad-portal-actions">
									<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_portal_url( $detail_args ) ); ?>"><?php echo esc_html__( 'Lihat Detail', 'archondigital-client-portal' ); ?></a>
									<?php if ( 0 === (int) $notif->is_read ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
											<input type="hidden" name="action" value="ad_portal_mark_notification_read" />
											<input type="hidden" name="notification_id" value="<?php echo esc_attr( (string) $notif->id ); ?>" />
											<?php wp_nonce_field( 'ad_mark_notif_' . (int) $notif->id, 'ad_notif_nonce' ); ?>
											<button type="submit" class="ad-btn ad-btn-outline-light"><?php echo esc_html__( 'Tandai Dibaca', 'archondigital-client-portal' ); ?></button>
										</form>
									<?php endif; ?>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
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
					<div><dt><?php echo esc_html__( 'Peran Portal', 'archondigital-client-portal' ); ?></dt><dd><?php echo esc_html( current_user_can( Roles::CAP_ADMIN_MANAGE ) ? __( 'Administrator', 'archondigital-client-portal' ) : __( 'ArchonDigital Client', 'archondigital-client-portal' ) ); ?></dd></div>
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
