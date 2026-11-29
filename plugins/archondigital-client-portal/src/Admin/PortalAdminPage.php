<?php
/**
 * WordPress Admin Console for ArchonDigital Client Portal management.
 *
 * @package ArchonDigital\ClientPortal\Admin
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Admin;

use ArchonDigital\ClientPortal\Database\Schema;
use ArchonDigital\ClientPortal\Modules\AuthModule;
use ArchonDigital\ClientPortal\Modules\CommunicationModule;
use ArchonDigital\ClientPortal\Repositories\BriefRepository;
use ArchonDigital\ClientPortal\Repositories\MessageRepository;
use ArchonDigital\ClientPortal\Repositories\ProjectRepository;
use ArchonDigital\ClientPortal\Repositories\ServiceRequestRepository;
use ArchonDigital\ClientPortal\Security\Roles;
use ArchonDigital\ClientPortal\Support\PortalHelpers;

defined( 'ABSPATH' ) || exit;

/**
 * Class PortalAdminPage
 */
final class PortalAdminPage {

	private string $hook_suffix = '';
	private BriefRepository $briefs;
	private ServiceRequestRepository $requests;
	private ProjectRepository $projects;
	private MessageRepository $messages;
	private CommunicationModule $communication;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->briefs        = new BriefRepository();
		$this->requests      = new ServiceRequestRepository();
		$this->projects      = new ProjectRepository();
		$this->messages      = new MessageRepository();
		$this->communication = new CommunicationModule();
	}

	/**
	 * Register admin menu and admin asset enqueue hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Attach submenu under ArchonDigital Core if active, or Settings otherwise.
	 */
	public function register_menu(): void {
		$parent_slug = '' !== menu_page_url( 'archondigital', false )
			? 'archondigital'
			: 'options-general.php';

		$this->hook_suffix = (string) add_submenu_page(
			$parent_slug,
			__( 'Client Portal', 'archondigital-client-portal' ),
			__( 'Client Portal', 'archondigital-client-portal' ),
			Roles::CAP_ADMIN_MANAGE,
			'archondigital-client-portal',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue admin CSS strictly on this plugin's screen.
	 *
	 * @param string $hook Current WP Admin screen hook.
	 */
	public function enqueue_admin_assets( string $hook ): void {
		if ( '' === $this->hook_suffix || $hook !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'archondigital-portal-admin',
			ARCHONDIGITAL_PORTAL_URL . 'assets/css/admin.css',
			array(),
			ARCHONDIGITAL_PORTAL_VERSION
		);
	}

	/**
	 * Render Client Portal management workspace.
	 */
	public function render_page(): void {
		if ( ! current_user_can( Roles::CAP_ADMIN_MANAGE ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki izin untuk mengakses halaman ini.', 'archondigital-client-portal' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin screen tab routing.
		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'overview';
		$allowed = array( 'overview', 'briefs', 'requests', 'projects', 'messages', 'clients' );
		if ( ! in_array( $tab, $allowed, true ) ) {
			$tab = 'overview';
		}

		$flash = PortalHelpers::consume_flash( 'admin_' . get_current_user_id() );

		$tabs = array(
			'overview' => __( 'Ringkasan', 'archondigital-client-portal' ),
			'briefs'   => sprintf( '%s (%d)', __( 'Client Brief', 'archondigital-client-portal' ), $this->briefs->count_all() ),
			'requests' => sprintf( '%s (%d)', __( 'Permintaan Layanan', 'archondigital-client-portal' ), $this->requests->count_all() ),
			'projects' => sprintf( '%s (%d)', __( 'Proyek', 'archondigital-client-portal' ), $this->projects->count_all() ),
			'messages' => sprintf( '%s (%d)', __( 'Pesan', 'archondigital-client-portal' ), $this->messages->count_unread_for_admin() ),
			'clients'  => __( 'Klien & Pengaturan', 'archondigital-client-portal' ),
		);
		?>
		<div class="wrap ad-admin-wrap">
			<h1><?php echo esc_html__( 'ArchonDigital Client Portal — Konsol Manajemen', 'archondigital-client-portal' ); ?></h1>
			<p class="description">
				<?php echo esc_html__( 'Kelola pengajuan Client Brief, permintaan layanan, progres proyek klien, percakapan dua arah, serta verifikasi akun pelanggan.', 'archondigital-client-portal' ); ?>
			</p>

			<?php if ( null !== $flash ) : ?>
				<?php
				$notice_class = 'error' === $flash['type'] ? 'notice-error' : ( 'warning' === $flash['type'] ? 'notice-warning' : 'notice-success' );
				?>
				<div class="notice <?php echo esc_attr( $notice_class ); ?> is-dismissible">
					<p><?php echo esc_html( $flash['message'] ); ?></p>
				</div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper ad-admin-tabs" aria-label="<?php echo esc_attr__( 'Navigasi Client Portal Admin', 'archondigital-client-portal' ); ?>">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a
						class="nav-tab <?php echo $slug === $tab ? 'nav-tab-active' : ''; ?>"
						href="<?php echo esc_url( add_query_arg( array( 'page' => 'archondigital-client-portal', 'tab' => $slug ), admin_url( 'admin.php' ) ) ); ?>"
					><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="ad-admin-panel">
				<?php
				switch ( $tab ) {
					case 'briefs':
						$this->render_briefs_tab();
						break;
					case 'requests':
						$this->render_requests_tab();
						break;
					case 'projects':
						$this->render_projects_tab();
						break;
					case 'messages':
						$this->render_messages_tab();
						break;
					case 'clients':
						$this->render_clients_tab();
						break;
					default:
						$this->render_overview_tab();
						break;
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Overview tab with real DB counts and environment URLs.
	 */
	private function render_overview_tab(): void {
		$clients = get_users(
			array(
				'role'   => Roles::CLIENT_ROLE,
				'fields' => 'ID',
			)
		);
		$client_count = is_array( $clients ) ? count( $clients ) : 0;
		?>
		<div class="ad-admin-kpi-grid">
			<div class="ad-admin-card">
				<span class="ad-admin-kpi-label"><?php echo esc_html__( 'Total Client Brief', 'archondigital-client-portal' ); ?></span>
				<strong class="ad-admin-kpi-value"><?php echo esc_html( (string) $this->briefs->count_all() ); ?></strong>
			</div>
			<div class="ad-admin-card">
				<span class="ad-admin-kpi-label"><?php echo esc_html__( 'Total Permintaan Layanan', 'archondigital-client-portal' ); ?></span>
				<strong class="ad-admin-kpi-value"><?php echo esc_html( (string) $this->requests->count_all() ); ?></strong>
			</div>
			<div class="ad-admin-card">
				<span class="ad-admin-kpi-label"><?php echo esc_html__( 'Total Proyek', 'archondigital-client-portal' ); ?></span>
				<strong class="ad-admin-kpi-value"><?php echo esc_html( (string) $this->projects->count_all() ); ?></strong>
			</div>
			<div class="ad-admin-card">
				<span class="ad-admin-kpi-label"><?php echo esc_html__( 'Akun Klien / Pesan Belum Dibaca', 'archondigital-client-portal' ); ?></span>
				<strong class="ad-admin-kpi-value"><?php echo esc_html( $client_count . ' / ' . $this->messages->count_unread_for_admin() ); ?></strong>
			</div>
		</div>

		<div class="ad-admin-card" style="margin-top:20px;">
			<h2><?php echo esc_html__( 'Integrasi Halaman & REST API', 'archondigital-client-portal' ); ?></h2>
			<table class="widefat striped">
				<tbody>
					<tr>
						<td><strong><?php echo esc_html__( 'Halaman Client Brief', 'archondigital-client-portal' ); ?></strong></td>
						<td><a href="<?php echo esc_url( PortalHelpers::get_brief_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( PortalHelpers::get_brief_url() ); ?></a></td>
						<td><code>[archondigital_client_brief]</code> / <code>archondigital/client-brief</code></td>
					</tr>
					<tr>
						<td><strong><?php echo esc_html__( 'Halaman Client Portal', 'archondigital-client-portal' ); ?></strong></td>
						<td><a href="<?php echo esc_url( PortalHelpers::get_portal_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( PortalHelpers::get_portal_url() ); ?></a></td>
						<td><code>[archondigital_client_portal]</code> / <code>archondigital/client-portal</code></td>
					</tr>
					<tr>
						<td><strong><?php echo esc_html__( 'Versi Skema Basis Data', 'archondigital-client-portal' ); ?></strong></td>
						<td><?php echo esc_html( (string) get_option( Schema::DB_VERSION_OPTION, Schema::DB_VERSION ) ); ?></td>
						<td><code><?php echo esc_html( ARCHONDIGITAL_PORTAL_VERSION ); ?></code></td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Client Briefs admin management tab.
	 */
	private function render_briefs_tab(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status_filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( (string) $_GET['status'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search        = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$selected_id   = isset( $_GET['brief_id'] ) ? absint( wp_unslash( (string) $_GET['brief_id'] ) ) : 0;

		$brief_statuses = PortalHelpers::get_brief_statuses();
		if ( '' !== $status_filter && ! array_key_exists( $status_filter, $brief_statuses ) ) {
			$status_filter = '';
		}

		$items    = $this->briefs->get_all_admin( $status_filter, $search, 100 );
		$services = PortalHelpers::get_service_types();
		$budgets  = PortalHelpers::get_budget_options();
		$times    = PortalHelpers::get_timeline_options();
		$selected = $selected_id > 0 ? $this->briefs->find( $selected_id ) : ( ! empty( $items ) ? $items[0] : null );
		?>
		<form method="get" class="ad-admin-filter-bar">
			<input type="hidden" name="page" value="archondigital-client-portal" />
			<input type="hidden" name="tab" value="briefs" />
			<select name="status">
				<option value=""><?php echo esc_html__( 'Semua Status', 'archondigital-client-portal' ); ?></option>
				<?php foreach ( $brief_statuses as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status_filter, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php echo esc_attr__( 'Cari referensi, nama, email...', 'archondigital-client-portal' ); ?>" />
			<button type="submit" class="button"><?php echo esc_html__( 'Filter', 'archondigital-client-portal' ); ?></button>
		</form>

		<div class="ad-admin-split">
			<div class="ad-admin-card">
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php echo esc_html__( 'Referensi', 'archondigital-client-portal' ); ?></th>
							<th><?php echo esc_html__( 'Pengirim', 'archondigital-client-portal' ); ?></th>
							<th><?php echo esc_html__( 'Layanan', 'archondigital-client-portal' ); ?></th>
							<th><?php echo esc_html__( 'Status', 'archondigital-client-portal' ); ?></th>
							<th><?php echo esc_html__( 'Aksi', 'archondigital-client-portal' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $items ) ) : ?>
							<tr><td colspan="5"><?php echo esc_html__( 'Belum ada pengajuan Client Brief.', 'archondigital-client-portal' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $items as $item ) : ?>
								<tr>
									<td><code><?php echo esc_html( $item->reference_code ); ?></code></td>
									<td>
										<strong><?php echo esc_html( $item->full_name ); ?></strong><br />
										<small><?php echo esc_html( $item->email ); ?> (<?php echo esc_html( null !== $item->user_id ? __( 'Akun', 'archondigital-client-portal' ) : __( 'Tamu', 'archondigital-client-portal' ) ); ?>)</small>
									</td>
									<td><?php echo esc_html( $services[ $item->service_type ] ?? $item->service_type ); ?></td>
									<td><?php echo esc_html( $brief_statuses[ $item->status ] ?? $item->status ); ?></td>
									<td>
										<a class="button button-small" href="<?php echo esc_url( add_query_arg( array( 'page' => 'archondigital-client-portal', 'tab' => 'briefs', 'brief_id' => (int) $item->id ), admin_url( 'admin.php' ) ) ); ?>">
											<?php echo esc_html__( 'Detail', 'archondigital-client-portal' ); ?>
										</a>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<?php if ( null !== $selected ) : ?>
				<div class="ad-admin-card">
					<h2><?php echo esc_html( $selected->reference_code . ' — ' . $selected->full_name ); ?></h2>
					<p>
						<strong><?php echo esc_html__( 'Email:', 'archondigital-client-portal' ); ?></strong> <?php echo esc_html( $selected->email ); ?><br />
						<strong><?php echo esc_html__( 'Bisnis:', 'archondigital-client-portal' ); ?></strong> <?php echo esc_html( '' !== $selected->business_name ? $selected->business_name : '—' ); ?><br />
						<strong><?php echo esc_html__( 'Layanan:', 'archondigital-client-portal' ); ?></strong> <?php echo esc_html( $services[ $selected->service_type ] ?? $selected->service_type ); ?><br />
						<strong><?php echo esc_html__( 'Anggaran:', 'archondigital-client-portal' ); ?></strong> <?php echo esc_html( $budgets[ $selected->budget_estimate ] ?? $selected->budget_estimate ); ?><br />
						<strong><?php echo esc_html__( 'Target Waktu:', 'archondigital-client-portal' ); ?></strong> <?php echo esc_html( $times[ $selected->target_timeline ] ?? $selected->target_timeline ); ?><br />
						<?php if ( '' !== $selected->reference_url ) : ?>
							<strong><?php echo esc_html__( 'Referensi URL:', 'archondigital-client-portal' ); ?></strong>
							<a href="<?php echo esc_url( $selected->reference_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $selected->reference_url ); ?></a>
						<?php endif; ?>
					</p>
					<p><strong><?php echo esc_html__( 'Deskripsi Kebutuhan:', 'archondigital-client-portal' ); ?></strong><br /><?php echo nl2br( esc_html( $selected->project_description ) ); ?></p>
					<p><strong><?php echo esc_html__( 'Tujuan Proyek:', 'archondigital-client-portal' ); ?></strong><br /><?php echo nl2br( esc_html( $selected->project_goals ) ); ?></p>
					<p><strong><?php echo esc_html__( 'Fitur Dibutuhkan:', 'archondigital-client-portal' ); ?></strong><br /><?php echo nl2br( esc_html( $selected->required_features ) ); ?></p>

					<hr />
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="ad_portal_admin_update_brief" />
						<input type="hidden" name="brief_id" value="<?php echo esc_attr( (string) $selected->id ); ?>" />
						<?php wp_nonce_field( 'ad_admin_update_brief_' . (int) $selected->id, 'ad_admin_brief_nonce' ); ?>

						<p>
							<label for="ad-adm-brief-status"><strong><?php echo esc_html__( 'Status Brief', 'archondigital-client-portal' ); ?></strong></label><br />
							<select id="ad-adm-brief-status" name="status" class="regular-text">
								<?php foreach ( $brief_statuses as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $selected->status, $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<p>
							<label for="ad-adm-brief-notes"><strong><?php echo esc_html__( 'Catatan Admin untuk Klien', 'archondigital-client-portal' ); ?></strong></label><br />
							<textarea id="ad-adm-brief-notes" name="admin_notes" rows="4" class="large-text"><?php echo esc_textarea( $selected->admin_notes ); ?></textarea>
						</p>
						<?php if ( null !== $selected->user_id && 'converted' !== $selected->status ) : ?>
							<p>
								<label>
									<input type="checkbox" name="convert_to_request" value="1" />
									<?php echo esc_html__( 'Konversi sekaligus menjadi Permintaan Layanan resmi untuk akun klien ini', 'archondigital-client-portal' ); ?>
								</label>
							</p>
						<?php endif; ?>
						<button type="submit" class="button button-primary"><?php echo esc_html__( 'Simpan Pembaruan Brief', 'archondigital-client-portal' ); ?></button>
					</form>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Service Requests admin tab.
	 */
	private function render_requests_tab(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status_filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( (string) $_GET['status'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$selected_id   = isset( $_GET['request_id'] ) ? absint( wp_unslash( (string) $_GET['request_id'] ) ) : 0;

		$req_statuses = PortalHelpers::get_request_statuses();
		if ( '' !== $status_filter && ! array_key_exists( $status_filter, $req_statuses ) ) {
			$status_filter = '';
		}

		$items    = $this->requests->get_all_admin( $status_filter, 100 );
		$selected = $selected_id > 0 ? $this->requests->find( $selected_id ) : ( ! empty( $items ) ? $items[0] : null );
		?>
		<form method="get" class="ad-admin-filter-bar">
			<input type="hidden" name="page" value="archondigital-client-portal" />
			<input type="hidden" name="tab" value="requests" />
			<select name="status">
				<option value=""><?php echo esc_html__( 'Semua Status', 'archondigital-client-portal' ); ?></option>
				<?php foreach ( $req_statuses as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status_filter, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php echo esc_html__( 'Filter', 'archondigital-client-portal' ); ?></button>
		</form>

		<div class="ad-admin-split">
			<div class="ad-admin-card">
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php echo esc_html__( 'Referensi', 'archondigital-client-portal' ); ?></th>
							<th><?php echo esc_html__( 'Judul', 'archondigital-client-portal' ); ?></th>
							<th><?php echo esc_html__( 'Klien', 'archondigital-client-portal' ); ?></th>
							<th><?php echo esc_html__( 'Status', 'archondigital-client-portal' ); ?></th>
							<th><?php echo esc_html__( 'Aksi', 'archondigital-client-portal' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $items ) ) : ?>
							<tr><td colspan="5"><?php echo esc_html__( 'Belum ada permintaan layanan.', 'archondigital-client-portal' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $items as $item ) : ?>
								<?php $owner = get_userdata( (int) $item->user_id ); ?>
								<tr>
									<td><code><?php echo esc_html( $item->reference_code ); ?></code></td>
									<td><?php echo esc_html( $item->title ); ?></td>
									<td><?php echo esc_html( $owner instanceof \WP_User ? $owner->user_email : '#' . (int) $item->user_id ); ?></td>
									<td><?php echo esc_html( $req_statuses[ $item->status ] ?? $item->status ); ?></td>
									<td>
										<a class="button button-small" href="<?php echo esc_url( add_query_arg( array( 'page' => 'archondigital-client-portal', 'tab' => 'requests', 'request_id' => (int) $item->id ), admin_url( 'admin.php' ) ) ); ?>">
											<?php echo esc_html__( 'Kelola', 'archondigital-client-portal' ); ?>
										</a>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<?php if ( null !== $selected ) : ?>
				<div class="ad-admin-card">
					<h2><?php echo esc_html( $selected->reference_code . ' — ' . $selected->title ); ?></h2>
					<p><?php echo nl2br( esc_html( $selected->description ) ); ?></p>
					<?php if ( '' !== trim( (string) $selected->additional_info ) ) : ?>
						<div class="notice notice-info inline">
							<p><strong><?php echo esc_html__( 'Informasi Tambahan dari Klien:', 'archondigital-client-portal' ); ?></strong><br /><?php echo nl2br( esc_html( $selected->additional_info ) ); ?></p>
						</div>
					<?php endif; ?>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="ad_portal_admin_update_request" />
						<input type="hidden" name="request_id" value="<?php echo esc_attr( (string) $selected->id ); ?>" />
						<?php wp_nonce_field( 'ad_admin_update_request_' . (int) $selected->id, 'ad_admin_request_nonce' ); ?>

						<p>
							<label for="ad-adm-req-status"><strong><?php echo esc_html__( 'Status Permintaan', 'archondigital-client-portal' ); ?></strong></label><br />
							<select id="ad-adm-req-status" name="status" class="regular-text">
								<?php foreach ( $req_statuses as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $selected->status, $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<p>
							<label for="ad-adm-req-summary"><strong><?php echo esc_html__( 'Catatan / Pertanyaan Tambahan untuk Klien', 'archondigital-client-portal' ); ?></strong></label><br />
							<textarea id="ad-adm-req-summary" name="admin_summary" rows="4" class="large-text"><?php echo esc_textarea( $selected->admin_summary ); ?></textarea>
						</p>
						<?php if ( 'converted_to_project' !== $selected->status ) : ?>
							<hr />
							<p>
								<label>
									<input type="checkbox" name="convert_to_project" value="1" />
									<strong><?php echo esc_html__( 'Konversi permintaan ini menjadi Proyek aktif', 'archondigital-client-portal' ); ?></strong>
								</label>
							</p>
							<p>
								<label for="ad-adm-prj-name"><?php echo esc_html__( 'Nama Proyek', 'archondigital-client-portal' ); ?></label><br />
								<input id="ad-adm-prj-name" type="text" name="project_name" class="regular-text" value="<?php echo esc_attr( $selected->title ); ?>" />
							</p>
							<p class="ad-admin-row-2">
								<span>
									<label for="ad-adm-prj-start"><?php echo esc_html__( 'Tanggal Mulai', 'archondigital-client-portal' ); ?></label><br />
									<input id="ad-adm-prj-start" type="date" name="start_date" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>" />
								</span>
								<span>
									<label for="ad-adm-prj-target"><?php echo esc_html__( 'Target Selesai', 'archondigital-client-portal' ); ?></label><br />
									<input id="ad-adm-prj-target" type="date" name="target_date" value="" />
								</span>
							</p>
						<?php endif; ?>
						<button type="submit" class="button button-primary"><?php echo esc_html__( 'Simpan Pembaruan Permintaan', 'archondigital-client-portal' ); ?></button>
					</form>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Projects management tab (create + update status/progress + note).
	 */
	private function render_projects_tab(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$selected_id = isset( $_GET['project_id'] ) ? absint( wp_unslash( (string) $_GET['project_id'] ) ) : 0;
		$is_new      = isset( $_GET['new'] ) && '1' === (string) wp_unslash( $_GET['new'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$items            = $this->projects->get_all_admin( '', 100 );
		$project_statuses = PortalHelpers::get_project_statuses();
		$selected         = ! $is_new && $selected_id > 0
			? $this->projects->find( $selected_id )
			: ( ! $is_new && ! empty( $items ) ? $items[0] : null );

		$client_users = get_users(
			array(
				'role__in' => array( Roles::CLIENT_ROLE, 'administrator' ),
				'orderby'  => 'display_name',
			)
		);
		?>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( add_query_arg( array( 'page' => 'archondigital-client-portal', 'tab' => 'projects', 'new' => '1' ), admin_url( 'admin.php' ) ) ); ?>">
				<?php echo esc_html__( '+ Buat Proyek Baru', 'archondigital-client-portal' ); ?>
			</a>
		</p>

		<div class="ad-admin-split">
			<div class="ad-admin-card">
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php echo esc_html__( 'Kode', 'archondigital-client-portal' ); ?></th>
							<th><?php echo esc_html__( 'Proyek', 'archondigital-client-portal' ); ?></th>
							<th><?php echo esc_html__( 'Status', 'archondigital-client-portal' ); ?></th>
							<th><?php echo esc_html__( 'Progres', 'archondigital-client-portal' ); ?></th>
							<th><?php echo esc_html__( 'Aksi', 'archondigital-client-portal' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $items ) ) : ?>
							<tr><td colspan="5"><?php echo esc_html__( 'Belum ada proyek.', 'archondigital-client-portal' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $items as $item ) : ?>
								<tr>
									<td><code><?php echo esc_html( $item->project_code ); ?></code></td>
									<td><?php echo esc_html( $item->name ); ?></td>
									<td><?php echo esc_html( $project_statuses[ $item->status ] ?? $item->status ); ?></td>
									<td><?php echo esc_html( (string) (int) $item->progress ); ?>%</td>
									<td>
										<a class="button button-small" href="<?php echo esc_url( add_query_arg( array( 'page' => 'archondigital-client-portal', 'tab' => 'projects', 'project_id' => (int) $item->id ), admin_url( 'admin.php' ) ) ); ?>">
											<?php echo esc_html__( 'Edit', 'archondigital-client-portal' ); ?>
										</a>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<div class="ad-admin-card">
				<?php
				$edit_id = null !== $selected ? (int) $selected->id : 0;
				?>
				<h2><?php echo esc_html( $edit_id > 0 ? $selected->project_code . ' — ' . $selected->name : __( 'Buat Proyek Klien Baru', 'archondigital-client-portal' ) ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="ad_portal_admin_save_project" />
					<input type="hidden" name="project_id" value="<?php echo esc_attr( (string) $edit_id ); ?>" />
					<?php wp_nonce_field( 'ad_admin_save_project_' . $edit_id, 'ad_admin_project_nonce' ); ?>

					<?php if ( 0 === $edit_id ) : ?>
						<p>
							<label for="ad-adm-prj-owner"><strong><?php echo esc_html__( 'Klien Pemilik Proyek', 'archondigital-client-portal' ); ?></strong></label><br />
							<select id="ad-adm-prj-owner" name="user_id" class="regular-text" required>
								<?php foreach ( $client_users as $cu ) : ?>
									<option value="<?php echo esc_attr( (string) $cu->ID ); ?>"><?php echo esc_html( $cu->display_name . ' (' . $cu->user_email . ')' ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
					<?php endif; ?>

					<p>
						<label for="ad-adm-prj-title"><strong><?php echo esc_html__( 'Nama Proyek', 'archondigital-client-portal' ); ?></strong></label><br />
						<input id="ad-adm-prj-title" type="text" name="name" class="regular-text" required value="<?php echo esc_attr( null !== $selected ? $selected->name : '' ); ?>" />
					</p>
					<p>
						<label for="ad-adm-prj-desc"><strong><?php echo esc_html__( 'Deskripsi Ruang Lingkup', 'archondigital-client-portal' ); ?></strong></label><br />
						<textarea id="ad-adm-prj-desc" name="description" rows="3" class="large-text"><?php echo esc_textarea( null !== $selected ? $selected->description : '' ); ?></textarea>
					</p>
					<p class="ad-admin-row-2">
						<span>
							<label for="ad-adm-prj-status"><strong><?php echo esc_html__( 'Status Proyek', 'archondigital-client-portal' ); ?></strong></label><br />
							<select id="ad-adm-prj-status" name="status">
								<?php foreach ( $project_statuses as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( null !== $selected ? $selected->status : 'planning', $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</span>
						<span>
							<label for="ad-adm-prj-progress"><strong><?php echo esc_html__( 'Progres (%)', 'archondigital-client-portal' ); ?></strong></label><br />
							<input id="ad-adm-prj-progress" type="number" name="progress" min="0" max="100" value="<?php echo esc_attr( (string) ( null !== $selected ? (int) $selected->progress : 0 ) ); ?>" />
						</span>
					</p>
					<p class="ad-admin-row-2">
						<span>
							<label for="ad-adm-prj-sdate"><strong><?php echo esc_html__( 'Tanggal Mulai', 'archondigital-client-portal' ); ?></strong></label><br />
							<input id="ad-adm-prj-sdate" type="date" name="start_date" value="<?php echo esc_attr( null !== $selected && null !== $selected->start_date ? (string) $selected->start_date : '' ); ?>" />
						</span>
						<span>
							<label for="ad-adm-prj-tdate"><strong><?php echo esc_html__( 'Target Selesai', 'archondigital-client-portal' ); ?></strong></label><br />
							<input id="ad-adm-prj-tdate" type="date" name="target_date" value="<?php echo esc_attr( null !== $selected && null !== $selected->target_date ? (string) $selected->target_date : '' ); ?>" />
						</span>
					</p>
					<p>
						<label for="ad-adm-prj-staging"><strong><?php echo esc_html__( 'URL Staging / Pratinjau (Opsional)', 'archondigital-client-portal' ); ?></strong></label><br />
						<input id="ad-adm-prj-staging" type="url" name="staging_url" class="regular-text" placeholder="https://" value="<?php echo esc_attr( null !== $selected ? (string) $selected->staging_url : '' ); ?>" />
					</p>
					<p>
						<label for="ad-adm-prj-note"><strong><?php echo esc_html__( 'Catatan Pembaruan Log (Ditampilkan ke Klien)', 'archondigital-client-portal' ); ?></strong></label><br />
						<textarea id="ad-adm-prj-note" name="update_note" rows="3" class="large-text" placeholder="<?php echo esc_attr__( 'Contoh: Integrasi struktur halaman utama selesai dan siap ditinjau...', 'archondigital-client-portal' ); ?>"></textarea>
					</p>
					<button type="submit" class="button button-primary"><?php echo esc_html( $edit_id > 0 ? __( 'Simpan Pembaruan Proyek', 'archondigital-client-portal' ) : __( 'Buat Proyek', 'archondigital-client-portal' ) ); ?></button>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Admin messaging inbox & reply interface.
	 */
	private function render_messages_tab(): void {
		$threads = $this->messages->get_threads_for_admin( 100 );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$sel_type = isset( $_GET['context_type'] ) ? sanitize_key( wp_unslash( (string) $_GET['context_type'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$sel_id   = isset( $_GET['context_id'] ) ? absint( wp_unslash( (string) $_GET['context_id'] ) ) : 0;

		if ( ( '' === $sel_type || $sel_id <= 0 ) && ! empty( $threads ) ) {
			$sel_type = (string) $threads[0]->context_type;
			$sel_id   = (int) $threads[0]->context_id;
		}

		$active_ctx = ( '' !== $sel_type && $sel_id > 0 ) ? $this->communication->resolve_admin_context( $sel_type, $sel_id ) : null;
		if ( null !== $active_ctx ) {
			$this->messages->mark_thread_read_by_admin( $sel_type, $sel_id );
		}
		?>
		<div class="ad-admin-split">
			<div class="ad-admin-card">
				<h2><?php echo esc_html__( 'Daftar Percakapan', 'archondigital-client-portal' ); ?></h2>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php echo esc_html__( 'Konteks', 'archondigital-client-portal' ); ?></th>
							<th><?php echo esc_html__( 'Pesan', 'archondigital-client-portal' ); ?></th>
							<th><?php echo esc_html__( 'Belum Dibaca', 'archondigital-client-portal' ); ?></th>
							<th><?php echo esc_html__( 'Buka', 'archondigital-client-portal' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $threads ) ) : ?>
							<tr><td colspan="4"><?php echo esc_html__( 'Belum ada pesan klien.', 'archondigital-client-portal' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $threads as $th ) : ?>
								<?php $ctx = $this->communication->resolve_admin_context( (string) $th->context_type, (int) $th->context_id ); ?>
								<tr>
									<td>
										<strong><?php echo esc_html( null !== $ctx ? $ctx['label'] : $th->context_type . ' #' . $th->context_id ); ?></strong><br />
										<small><?php echo esc_html( PortalHelpers::format_date( $th->last_message_at ) ); ?></small>
									</td>
									<td><?php echo esc_html( (string) (int) $th->message_count ); ?></td>
									<td><?php echo esc_html( (string) (int) $th->unread_count ); ?></td>
									<td>
										<a class="button button-small" href="<?php echo esc_url( add_query_arg( array( 'page' => 'archondigital-client-portal', 'tab' => 'messages', 'context_type' => $th->context_type, 'context_id' => (int) $th->context_id ), admin_url( 'admin.php' ) ) ); ?>">
											<?php echo esc_html__( 'Lihat', 'archondigital-client-portal' ); ?>
										</a>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<div class="ad-admin-card">
				<?php if ( null === $active_ctx ) : ?>
					<p><?php echo esc_html__( 'Pilih percakapan untuk membaca dan membalas pesan klien.', 'archondigital-client-portal' ); ?></p>
				<?php else : ?>
					<?php $thread_msgs = $this->messages->get_thread( $sel_type, $sel_id, 0, true ); ?>
					<h2><?php echo esc_html( $active_ctx['label'] ); ?></h2>
					<div class="ad-admin-thread">
						<?php foreach ( $thread_msgs as $msg ) : ?>
							<div class="ad-admin-msg ad-admin-msg--<?php echo 'admin' === $msg->sender_role ? 'admin' : 'client'; ?>">
								<div class="ad-admin-msg-meta">
									<strong><?php echo esc_html( 'admin' === $msg->sender_role ? __( 'Admin', 'archondigital-client-portal' ) : __( 'Klien', 'archondigital-client-portal' ) ); ?></strong>
									<span><?php echo esc_html( PortalHelpers::format_date( $msg->created_at ) ); ?></span>
								</div>
								<div><?php echo nl2br( esc_html( $msg->body ) ); ?></div>
							</div>
						<?php endforeach; ?>
					</div>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px;">
						<input type="hidden" name="action" value="ad_portal_admin_send_message" />
						<input type="hidden" name="context_type" value="<?php echo esc_attr( $sel_type ); ?>" />
						<input type="hidden" name="context_id" value="<?php echo esc_attr( (string) $sel_id ); ?>" />
						<?php wp_nonce_field( 'ad_admin_send_msg_' . $sel_type . '_' . $sel_id, 'ad_admin_msg_nonce' ); ?>
						<p>
							<label for="ad-adm-msg-body"><strong><?php echo esc_html__( 'Kirim Balasan Admin', 'archondigital-client-portal' ); ?></strong></label><br />
							<textarea id="ad-adm-msg-body" name="message_body" rows="4" class="large-text" required minlength="2" maxlength="3000"></textarea>
						</p>
						<button type="submit" class="button button-primary"><?php echo esc_html__( 'Kirim Balasan', 'archondigital-client-portal' ); ?></button>
					</form>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Clients directory (with manual email verification button for SMTP-less local testing) + Data Retention setting.
	 */
	private function render_clients_tab(): void {
		$clients = get_users(
			array(
				'role'    => Roles::CLIENT_ROLE,
				'orderby' => 'registered',
				'order'   => 'DESC',
			)
		);
		$delete_opt = (string) get_option( 'archondigital_portal_delete_data_on_uninstall', 'no' );
		?>
		<div class="ad-admin-card">
			<h2><?php echo esc_html__( 'Daftar Akun Pelanggan (archondigital_client)', 'archondigital-client-portal' ); ?></h2>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php echo esc_html__( 'Nama', 'archondigital-client-portal' ); ?></th>
						<th><?php echo esc_html__( 'Email', 'archondigital-client-portal' ); ?></th>
						<th><?php echo esc_html__( 'Bisnis', 'archondigital-client-portal' ); ?></th>
						<th><?php echo esc_html__( 'Verifikasi Email', 'archondigital-client-portal' ); ?></th>
						<th><?php echo esc_html__( 'Aksi', 'archondigital-client-portal' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $clients ) ) : ?>
						<tr><td colspan="5"><?php echo esc_html__( 'Belum ada akun pelanggan terdaftar.', 'archondigital-client-portal' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $clients as $client ) : ?>
							<?php $verified = '0' !== get_user_meta( $client->ID, AuthModule::META_EMAIL_VERIFIED, true ); ?>
							<tr>
								<td><?php echo esc_html( $client->display_name ); ?></td>
								<td><?php echo esc_html( $client->user_email ); ?></td>
								<td><?php echo esc_html( (string) get_user_meta( $client->ID, AuthModule::META_BUSINESS_NAME, true ) ?: '—' ); ?></td>
								<td><?php echo esc_html( $verified ? __( 'Terverifikasi', 'archondigital-client-portal' ) : __( 'Menunggu Verifikasi', 'archondigital-client-portal' ) ); ?></td>
								<td>
									<?php if ( ! $verified ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
											<input type="hidden" name="action" value="ad_portal_admin_verify_client" />
											<input type="hidden" name="client_user_id" value="<?php echo esc_attr( (string) $client->ID ); ?>" />
											<?php wp_nonce_field( 'ad_admin_verify_client_' . (int) $client->ID, 'ad_admin_verify_nonce' ); ?>
											<button type="submit" class="button button-small"><?php echo esc_html__( 'Verifikasi Manual', 'archondigital-client-portal' ); ?></button>
										</form>
									<?php else : ?>
										<span>—</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		<div class="ad-admin-card" style="margin-top:20px;">
			<h2><?php echo esc_html__( 'Kebijakan Retensi Data Saat Uninstall', 'archondigital-client-portal' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ad_portal_admin_save_settings" />
				<?php wp_nonce_field( 'ad_admin_save_settings', 'ad_admin_settings_nonce' ); ?>
				<p>
					<label>
						<input type="checkbox" name="delete_data_on_uninstall" value="yes" <?php checked( $delete_opt, 'yes' ); ?> />
						<?php echo esc_html__( 'Hapus tabel dan data bisnis Client Portal secara permanen saat plugin di-uninstall (tidak disarankan di produksi).', 'archondigital-client-portal' ); ?>
					</label>
				</p>
				<button type="submit" class="button button-primary"><?php echo esc_html__( 'Simpan Kebijakan Retensi', 'archondigital-client-portal' ); ?></button>
			</form>
		</div>
		<?php
	}
}
