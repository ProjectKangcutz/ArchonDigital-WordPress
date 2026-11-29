<?php
/**
 * Authenticated Client Portal Dashboard workspace views.
 * Strictly renders owner-scoped real database records with informative empty states (zero demo records).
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
	 * Render authenticated Client Portal workspace.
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
			'projects'      => sprintf( '%s (%d)', __( 'Proyek', 'archondigital-client-portal' ), $projects_count ),
			'messages'      => $unread_msgs > 0
				? sprintf( '%s (%d)', __( 'Pesan', 'archondigital-client-portal' ), $unread_msgs )
				: __( 'Pesan', 'archondigital-client-portal' ),
			'notifications' => $unread_notifs > 0
				? sprintf( '%s (%d)', __( 'Notifikasi', 'archondigital-client-portal' ), $unread_notifs )
				: __( 'Notifikasi', 'archondigital-client-portal' ),
			'profile'       => __( 'Profil & Akun', 'archondigital-client-portal' ),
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
							<span><?php echo esc_html__( 'Client Portal', 'archondigital-client-portal' ); ?></span>
						</nav>
						<div class="ad-portal-header-row">
							<div>
								<h1><?php echo esc_html__( 'Client Portal Workspace', 'archondigital-client-portal' ); ?></h1>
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
						<span class="ad-portal-mobile-bar__title"><?php echo esc_html( $nav_items[ $tab ] ?? __( 'Client Portal', 'archondigital-client-portal' ) ); ?></span>
						<button type="button" class="ad-btn ad-btn-outline-light" data-ad-portal-menu-toggle aria-expanded="false" aria-controls="ad-portal-sidebar-nav">
							<?php echo esc_html__( 'Menu Portal', 'archondigital-client-portal' ); ?>
						</button>
					</div>

					<div class="ad-portal-layout">
						<aside id="ad-portal-sidebar-nav" class="ad-portal-sidebar" data-ad-portal-sidebar aria-label="<?php echo esc_attr__( 'Navigasi Dashboard Klien', 'archondigital-client-portal' ); ?>">
							<nav class="ad-portal-nav">
								<?php foreach ( $nav_items as $slug => $label ) : ?>
									<a
										class="ad-portal-nav__item <?php echo $slug === $tab ? 'is-active' : ''; ?>"
										href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => $slug ) ) ); ?>"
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
									$this->render_overview_tab( $user, $briefs_count, $requests_count, $projects_count, $unread_msgs, $unread_notifs );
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
	 * Overview tab with 4 KPI summary cards, profile summary, recent items, and empty states.
	 */
	private function render_overview_tab(
		\WP_User $user,
		int $briefs_count,
		int $requests_count,
		int $projects_count,
		int $unread_msgs,
		int $unread_notifs
	): void {
		$user_id       = (int) $user->ID;
		$recent_briefs = array_slice( $this->briefs->get_by_user( $user_id ), 0, 3 );
		$recent_reqs   = array_slice( $this->requests->get_by_user( $user_id ), 0, 3 );
		$recent_prjs   = array_slice( $this->projects->get_by_user( $user_id ), 0, 3 );
		$recent_msgs   = array_slice( $this->messages->get_recent_for_user( $user_id, 4 ), 0, 4 );
		$recent_notifs = array_slice( $this->notifications->get_by_user( $user_id, 4 ), 0, 4 );

		$brief_statuses   = PortalHelpers::get_brief_statuses();
		$req_statuses     = PortalHelpers::get_request_statuses();
		$project_statuses = PortalHelpers::get_project_statuses();
		$services         = PortalHelpers::get_service_types();
		?>
		<div class="ad-portal-kpi-grid">
			<div class="ad-portal-card ad-portal-kpi">
				<span class="ad-portal-kpi__label"><?php echo esc_html__( 'Client Brief', 'archondigital-client-portal' ); ?></span>
				<strong class="ad-portal-kpi__value ad-tabular"><?php echo esc_html( (string) $briefs_count ); ?></strong>
				<a href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'briefs' ) ) ); ?>"><?php echo esc_html__( 'Kelola brief →', 'archondigital-client-portal' ); ?></a>
			</div>
			<div class="ad-portal-card ad-portal-kpi">
				<span class="ad-portal-kpi__label"><?php echo esc_html__( 'Permintaan Layanan', 'archondigital-client-portal' ); ?></span>
				<strong class="ad-portal-kpi__value ad-tabular"><?php echo esc_html( (string) $requests_count ); ?></strong>
				<a href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'requests' ) ) ); ?>"><?php echo esc_html__( 'Lihat permintaan →', 'archondigital-client-portal' ); ?></a>
			</div>
			<div class="ad-portal-card ad-portal-kpi">
				<span class="ad-portal-kpi__label"><?php echo esc_html__( 'Proyek Saya', 'archondigital-client-portal' ); ?></span>
				<strong class="ad-portal-kpi__value ad-tabular"><?php echo esc_html( (string) $projects_count ); ?></strong>
				<a href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'projects' ) ) ); ?>"><?php echo esc_html__( 'Pantau proyek →', 'archondigital-client-portal' ); ?></a>
			</div>
			<div class="ad-portal-card ad-portal-kpi">
				<span class="ad-portal-kpi__label"><?php echo esc_html__( 'Pesan & Notifikasi Baru', 'archondigital-client-portal' ); ?></span>
				<strong class="ad-portal-kpi__value ad-tabular"><?php echo esc_html( (string) ( $unread_msgs + $unread_notifs ) ); ?></strong>
				<a href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'notifications' ) ) ); ?>"><?php echo esc_html__( 'Buka notifikasi →', 'archondigital-client-portal' ); ?></a>
			</div>
		</div>

		<div class="ad-portal-grid-2" style="margin-top:24px;">
			<div class="ad-portal-card ad-portal-card--padded">
				<div class="ad-portal-card-head">
					<h2 class="ad-portal-h3"><?php echo esc_html__( 'Ringkasan Profil & Akun', 'archondigital-client-portal' ); ?></h2>
					<a href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'profile' ) ) ); ?>"><?php echo esc_html__( 'Pengaturan Akun', 'archondigital-client-portal' ); ?></a>
				</div>
				<dl class="ad-portal-dl">
					<div><dt><?php echo esc_html__( 'Nama', 'archondigital-client-portal' ); ?></dt><dd><?php echo esc_html( $user->display_name ); ?></dd></div>
					<div><dt><?php echo esc_html__( 'Email', 'archondigital-client-portal' ); ?></dt><dd><?php echo esc_html( $user->user_email ); ?></dd></div>
					<div><dt><?php echo esc_html__( 'Bisnis', 'archondigital-client-portal' ); ?></dt><dd><?php echo esc_html( (string) get_user_meta( $user_id, AuthModule::META_BUSINESS_NAME, true ) ?: '—' ); ?></dd></div>
					<div><dt><?php echo esc_html__( 'Kontak', 'archondigital-client-portal' ); ?></dt><dd><?php echo esc_html( (string) get_user_meta( $user_id, AuthModule::META_PHONE, true ) ?: '—' ); ?></dd></div>
				</dl>
			</div>

			<div class="ad-portal-card ad-portal-card--padded">
				<div class="ad-portal-card-head">
					<h2 class="ad-portal-h3"><?php echo esc_html__( 'Notifikasi Terbaru', 'archondigital-client-portal' ); ?></h2>
					<a href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'notifications' ) ) ); ?>"><?php echo esc_html__( 'Semua', 'archondigital-client-portal' ); ?></a>
				</div>
				<?php if ( empty( $recent_notifs ) ) : ?>
					<p class="ad-portal-empty"><?php echo esc_html__( 'Belum ada notifikasi pada akun Anda.', 'archondigital-client-portal' ); ?></p>
				<?php else : ?>
					<ul class="ad-portal-list">
						<?php foreach ( $recent_notifs as $notif ) : ?>
							<li>
								<strong><?php echo esc_html( $notif->title ); ?></strong>
								<span class="ad-portal-muted"><?php echo esc_html( PortalHelpers::format_date( $notif->created_at ) ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>

		<div class="ad-portal-grid-2" style="margin-top:24px;">
			<div class="ad-portal-card ad-portal-card--padded">
				<div class="ad-portal-card-head">
					<h2 class="ad-portal-h3"><?php echo esc_html__( 'Client Brief & Permintaan Terbaru', 'archondigital-client-portal' ); ?></h2>
					<a href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'briefs' ) ) ); ?>"><?php echo esc_html__( 'Kelola', 'archondigital-client-portal' ); ?></a>
				</div>
				<?php if ( empty( $recent_briefs ) && empty( $recent_reqs ) ) : ?>
					<p class="ad-portal-empty"><?php echo esc_html__( 'Belum ada Client Brief atau permintaan layanan yang terhubung dengan akun ini.', 'archondigital-client-portal' ); ?></p>
					<div class="ad-portal-actions">
						<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( PortalHelpers::get_brief_url() ); ?>"><?php echo esc_html__( 'Kirim Client Brief', 'archondigital-client-portal' ); ?></a>
						<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'claim' ) ) ); ?>"><?php echo esc_html__( 'Klaim Brief Tamu', 'archondigital-client-portal' ); ?></a>
					</div>
				<?php else : ?>
					<ul class="ad-portal-list">
						<?php foreach ( $recent_briefs as $brief ) : ?>
							<li>
								<span class="ad-mono-meta"><?php echo esc_html( $brief->reference_code ); ?></span> —
								<?php echo esc_html( $services[ $brief->service_type ] ?? $brief->service_type ); ?>
								<span class="ad-portal-badge <?php echo esc_attr( PortalHelpers::get_status_badge_class( $brief->status ) ); ?>"><?php echo esc_html( $brief_statuses[ $brief->status ] ?? $brief->status ); ?></span>
							</li>
						<?php endforeach; ?>
						<?php foreach ( $recent_reqs as $req ) : ?>
							<li>
								<span class="ad-mono-meta"><?php echo esc_html( $req->reference_code ); ?></span> —
								<?php echo esc_html( $req->title ); ?>
								<span class="ad-portal-badge <?php echo esc_attr( PortalHelpers::get_status_badge_class( $req->status ) ); ?>"><?php echo esc_html( $req_statuses[ $req->status ] ?? $req->status ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<div class="ad-portal-card ad-portal-card--padded">
				<div class="ad-portal-card-head">
					<h2 class="ad-portal-h3"><?php echo esc_html__( 'Proyek & Pesan Terbaru', 'archondigital-client-portal' ); ?></h2>
					<a href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'projects' ) ) ); ?>"><?php echo esc_html__( 'Proyek', 'archondigital-client-portal' ); ?></a>
				</div>
				<?php if ( empty( $recent_prjs ) && empty( $recent_msgs ) ) : ?>
					<p class="ad-portal-empty"><?php echo esc_html__( 'Belum ada proyek berjalan maupun riwayat percakapan pada akun Anda.', 'archondigital-client-portal' ); ?></p>
				<?php else : ?>
					<ul class="ad-portal-list">
						<?php foreach ( $recent_prjs as $prj ) : ?>
							<li>
								<span class="ad-mono-meta"><?php echo esc_html( $prj->project_code ); ?></span> —
								<?php echo esc_html( $prj->name ); ?> (<?php echo esc_html( (string) (int) $prj->progress ); ?>%)
								<span class="ad-portal-badge <?php echo esc_attr( PortalHelpers::get_status_badge_class( $prj->status ) ); ?>"><?php echo esc_html( $project_statuses[ $prj->status ] ?? $prj->status ); ?></span>
							</li>
						<?php endforeach; ?>
						<?php foreach ( $recent_msgs as $msg ) : ?>
							<li>
								<strong><?php echo esc_html( 'admin' === $msg->sender_role ? __( 'Admin', 'archondigital-client-portal' ) : __( 'Anda', 'archondigital-client-portal' ) ); ?>:</strong>
								<?php echo esc_html( wp_trim_words( $msg->body, 14 ) ); ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
		<?php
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
			<h2 class="ad-portal-h2"><?php echo esc_html__( 'Proyek Anda', 'archondigital-client-portal' ); ?></h2>
			<?php if ( empty( $items ) ) : ?>
				<p class="ad-portal-empty"><?php echo esc_html__( 'Belum ada proyek aktif atau selesai pada akun Anda. Proyek akan muncul setelah permintaan layanan disetujui dan dikonversi menjadi proyek oleh admin.', 'archondigital-client-portal' ); ?></p>
			<?php else : ?>
				<div style="display:flex;flex-direction:column;gap:20px;">
					<?php foreach ( $items as $prj ) : ?>
						<?php $updates = $this->projects->get_updates( (int) $prj->id ); ?>
						<article class="ad-portal-subcard">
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
									<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => $notif->target_tab ?: 'overview' ) ) ); ?>"><?php echo esc_html__( 'Lihat Detail', 'archondigital-client-portal' ); ?></a>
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
	 * Profile & Account settings tab (read-only email, display name/contact form, password change form).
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
