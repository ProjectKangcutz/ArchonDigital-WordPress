<?php
/**
 * Client Brief submission, validation, persistence, and verified guest claim workflow.
 *
 * @package ArchonDigital\ClientPortal\Modules
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Modules;

use ArchonDigital\ClientPortal\Repositories\BriefRepository;
use ArchonDigital\ClientPortal\Security\RateLimiter;
use ArchonDigital\ClientPortal\Security\Roles;
use ArchonDigital\ClientPortal\Support\PortalHelpers;

defined( 'ABSPATH' ) || exit;

/**
 * Class BriefModule
 */
final class BriefModule {

	/**
	 * Brief repository.
	 *
	 * @var BriefRepository
	 */
	private BriefRepository $repo;

	/**
	 * Notification module.
	 *
	 * @var NotificationModule
	 */
	private NotificationModule $notifications;

	/**
	 * Constructor.
	 *
	 * @param NotificationModule|null $notifications Optional notification module.
	 */
	public function __construct( ?NotificationModule $notifications = null ) {
		$this->repo          = new BriefRepository();
		$this->notifications = $notifications ?? new NotificationModule();
	}

	/**
	 * Register Client Brief hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'prepare_extension_point' ) );
		add_action( 'admin_post_nopriv_ad_portal_submit_brief', array( $this, 'handle_submit_brief' ) );
		add_action( 'admin_post_ad_portal_submit_brief', array( $this, 'handle_submit_brief' ) );

		add_action( 'admin_post_ad_portal_request_claim', array( $this, 'handle_request_claim' ) );
		add_action( 'admin_post_ad_portal_confirm_claim', array( $this, 'handle_confirm_claim' ) );
	}

	/**
	 * Maintain Stage 1 extension point.
	 */
	public function prepare_extension_point(): void {
		do_action( 'archondigital_portal_brief_init' );
	}

	/**
	 * Render complete interactive Client Brief form page (public `/client-brief/`).
	 *
	 * @param bool $show_header Whether to include Stage 2 Page Header + H1.
	 */
	public function render_brief_page( bool $show_header = true ): string {
		$flash = PortalHelpers::consume_flash( 'brief' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display reference code.
		$submitted_ref   = isset( $_GET['brief_ref'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['brief_ref'] ) ) : '';
		$current_user    = wp_get_current_user();
		$is_logged_in    = is_user_logged_in();
		$submitted_brief = '' !== $submitted_ref ? $this->repo->find_by_reference( $submitted_ref ) : null;
		if ( null !== $submitted_brief && null !== $submitted_brief->user_id && (int) $submitted_brief->user_id !== (int) $current_user->ID ) {
			$submitted_brief = null;
		}

		ob_start();
		?>
		<div class="ad-portal-root">
			<?php if ( $show_header ) : ?>
				<section class="ad-portal-page-header">
					<div class="ad-container-prose">
						<nav class="ad-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-client-portal' ); ?>">
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-client-portal' ); ?></a>
							<span aria-hidden="true">/</span>
							<span><?php echo esc_html__( 'Client Brief', 'archondigital-client-portal' ); ?></span>
						</nav>
						<h1><?php echo esc_html__( 'Formulir Client Brief ArchonDigital', 'archondigital-client-portal' ); ?></h1>
						<p class="ad-portal-lead"><?php echo esc_html__( 'Sampaikan kebutuhan proyek Anda secara terstruktur untuk mendapatkan penilaian ruang lingkup dan tindak lanjut dari tim ArchonDigital.', 'archondigital-client-portal' ); ?></p>
					</div>
				</section>
			<?php endif; ?>

			<section class="ad-portal-section">
				<div class="ad-container-prose">
					<?php if ( null !== $flash ) : ?>
						<div class="ad-portal-alert ad-portal-alert--<?php echo esc_attr( $flash['type'] ); ?>" role="status">
							<?php echo esc_html( $flash['message'] ); ?>
						</div>
					<?php endif; ?>

					<?php if ( null !== $submitted_brief ) : ?>
						<div class="ad-portal-card ad-portal-card--padded" style="margin-bottom:24px;">
							<span class="ad-portal-badge ad-portal-badge--success"><?php echo esc_html__( 'Pengajuan Tersimpan', 'archondigital-client-portal' ); ?></span>
							<h2 class="ad-portal-h2" style="margin-top:12px;"><?php echo esc_html__( 'Client Brief Berhasil Dikirim', 'archondigital-client-portal' ); ?></h2>
							<p><?php echo esc_html__( 'Nomor referensi pengajuan Anda:', 'archondigital-client-portal' ); ?> <strong class="ad-mono-meta"><?php echo esc_html( $submitted_brief->reference_code ); ?></strong></p>
							<p class="ad-portal-muted">
								<?php
								$statuses = PortalHelpers::get_brief_statuses();
								echo esc_html(
									sprintf(
										/* translators: 1: status label, 2: formatted date */
										__( 'Status saat ini: %1$s · Waktu simpan: %2$s', 'archondigital-client-portal' ),
										$statuses[ $submitted_brief->status ] ?? $submitted_brief->status,
										PortalHelpers::format_date( $submitted_brief->created_at )
									)
								);
								?>
							</p>
							<?php if ( 'guest' === $submitted_brief->submission_type ) : ?>
								<div class="ad-portal-alert ad-portal-alert--info" style="margin-top:16px;">
									<?php echo esc_html__( 'Anda mengirim brief ini sebagai tamu. Catat nomor referensi di atas; setelah membuat akun dan memverifikasi email yang sama di Client Portal, Anda dapat mengklaim pengajuan ini melalui proses verifikasi kepemilikan email.', 'archondigital-client-portal' ); ?>
								</div>
							<?php endif; ?>
							<div class="ad-portal-actions" style="margin-top:20px;">
								<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'tab' => 'guest' === $submitted_brief->submission_type ? 'claim' : 'briefs' ) ) ); ?>">
									<?php echo esc_html( $is_logged_in ? __( 'Lihat di Dashboard Portal', 'archondigital-client-portal' ) : __( 'Masuk / Daftar Client Portal', 'archondigital-client-portal' ) ); ?>
								</a>
							</div>
						</div>
					<?php endif; ?>

					<div class="ad-portal-card ad-portal-card--padded">
						<?php
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside render_brief_form_markup().
						echo $this->render_brief_form_markup( 'page' );
						?>
					</div>
				</div>
			</section>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render reusable Client Brief form markup preserving all validation, nonces, idempotency,
	 * and draft-recovery fields across both public `/client-brief/` and Unified Dashboard (`client-briefs`).
	 *
	 * @param string $source 'page' | 'dashboard'.
	 */
	public function render_brief_form_markup( string $source = 'page' ): string {
		$source       = 'dashboard' === $source && is_user_logged_in() ? 'dashboard' : 'page';
		$is_logged_in = is_user_logged_in();
		$current_user = wp_get_current_user();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Transient draft recovery token.
		$form_state_key = isset( $_GET['ad_form_state'] ) ? sanitize_key( wp_unslash( (string) $_GET['ad_form_state'] ) ) : '';
		$saved_draft    = '' !== $form_state_key ? get_transient( 'ad_brief_draft_' . $form_state_key ) : false;
		if ( is_array( $saved_draft ) ) {
			delete_transient( 'ad_brief_draft_' . $form_state_key );
		} else {
			$saved_draft = array();
		}

		// Issue server-backed one-time idempotency token preventing accidental double POST.
		$idem_token = bin2hex( random_bytes( 16 ) );
		set_transient( 'ad_brief_idem_' . $idem_token, 'pending', HOUR_IN_SECONDS );

		$service_types    = PortalHelpers::get_service_types();
		$budget_options   = PortalHelpers::get_budget_options();
		$default_name     = $saved_draft['full_name'] ?? ( $is_logged_in ? $current_user->display_name : '' );
		$default_email    = $saved_draft['email'] ?? ( $is_logged_in ? $current_user->user_email : '' );
		$default_business = $saved_draft['business_name'] ?? ( $is_logged_in ? (string) get_user_meta( $current_user->ID, AuthModule::META_BUSINESS_NAME, true ) : '' );
		$draft_service    = isset( $saved_draft['service_type'] ) ? (string) $saved_draft['service_type'] : '';
		$default_service  = array_key_exists( $draft_service, $service_types ) ? $draft_service : 'website_umkm';
		$default_desc     = $saved_draft['project_description'] ?? '';
		$default_goals    = $saved_draft['project_goals'] ?? '';
		$default_features = $saved_draft['required_features'] ?? '';
		$draft_budget     = isset( $saved_draft['budget_estimate'] ) ? (string) $saved_draft['budget_estimate'] : '';
		$default_budget   = array_key_exists( $draft_budget, $budget_options ) ? $draft_budget : 'custom_solution';
		$default_timeline = $saved_draft['target_timeline'] ?? '2_4_weeks';
		$default_ref_url  = $saved_draft['reference_url'] ?? '';

		ob_start();
		?>
		<div class="ad-portal-alert ad-portal-alert--info" style="margin-bottom:24px;">
			<?php if ( $is_logged_in ) : ?>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: logged in email */
						__( 'Anda masuk sebagai %s. Pengajuan Client Brief akan otomatis terhubung ke akun Client Portal Anda.', 'archondigital-client-portal' ),
						$current_user->user_email
					)
				);
				?>
			<?php else : ?>
				<?php echo esc_html__( 'Anda dapat mengirim Client Brief sebagai tamu tanpa membuat akun terlebih dahulu, atau masuk ke Client Portal untuk melacak status secara langsung.', 'archondigital-client-portal' ); ?>
				<a href="<?php echo esc_url( PortalHelpers::get_portal_url() ); ?>"><?php echo esc_html__( 'Masuk / Daftar di sini', 'archondigital-client-portal' ); ?></a>
			<?php endif; ?>
		</div>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-form" data-ad-brief-form>
			<input type="hidden" name="action" value="ad_portal_submit_brief" />
			<input type="hidden" name="ad_brief_source" value="<?php echo esc_attr( $source ); ?>" />
			<input type="hidden" name="idempotency_token" value="<?php echo esc_attr( $idem_token ); ?>" />
			<?php wp_nonce_field( 'ad_submit_brief', 'ad_brief_nonce' ); ?>
			<div class="ad-portal-hp" aria-hidden="true">
				<label for="ad_company_website_hp"><?php echo esc_html__( 'Website', 'archondigital-client-portal' ); ?></label>
				<input type="text" id="ad_company_website_hp" name="ad_company_website_hp" tabindex="-1" autocomplete="off" value="" />
			</div>

			<fieldset class="ad-portal-fieldset">
				<legend><?php echo esc_html__( '1. Informasi Kontak & Layanan', 'archondigital-client-portal' ); ?></legend>
				<div class="ad-portal-grid-2">
					<div class="ad-portal-field">
						<label for="ad-brief-full-name"><?php echo esc_html__( 'Nama Lengkap', 'archondigital-client-portal' ); ?> <span aria-hidden="true">*</span></label>
						<input id="ad-brief-full-name" name="full_name" type="text" class="ad-input" required maxlength="160" value="<?php echo esc_attr( $default_name ); ?>" />
					</div>

					<div class="ad-portal-field">
						<label for="ad-brief-email"><?php echo esc_html__( 'Email Aktif', 'archondigital-client-portal' ); ?> <span aria-hidden="true">*</span></label>
						<input id="ad-brief-email" name="email" type="email" class="ad-input" required maxlength="190" value="<?php echo esc_attr( $default_email ); ?>" <?php echo $is_logged_in ? 'readonly' : ''; ?> />
					</div>
				</div>

				<div class="ad-portal-grid-2">
					<div class="ad-portal-field">
						<label for="ad-brief-business"><?php echo esc_html__( 'Nama Bisnis / Organisasi (Opsional)', 'archondigital-client-portal' ); ?></label>
						<input id="ad-brief-business" name="business_name" type="text" class="ad-input" maxlength="190" value="<?php echo esc_attr( $default_business ); ?>" />
					</div>

					<div class="ad-portal-field">
						<label for="ad-brief-service"><?php echo esc_html__( 'Jenis Layanan yang Dibutuhkan', 'archondigital-client-portal' ); ?> <span aria-hidden="true">*</span></label>
						<select id="ad-brief-service" name="service_type" class="ad-select" required>
							<?php foreach ( PortalHelpers::get_service_types() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $default_service, $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
			</fieldset>

			<fieldset class="ad-portal-fieldset">
				<legend><?php echo esc_html__( '2. Detail Kebutuhan, Tujuan & Fitur', 'archondigital-client-portal' ); ?></legend>
				<div class="ad-portal-field">
					<label for="ad-brief-desc"><?php echo esc_html__( 'Deskripsi Kebutuhan Proyek', 'archondigital-client-portal' ); ?> <span aria-hidden="true">*</span></label>
					<textarea id="ad-brief-desc" name="project_description" rows="4" class="ad-textarea" required minlength="20" maxlength="5000" placeholder="<?php echo esc_attr__( 'Jelaskan latar belakang bisnis dan sistem/website yang ingin dibangun (minimal 20 karakter)...', 'archondigital-client-portal' ); ?>"><?php echo esc_textarea( $default_desc ); ?></textarea>
				</div>

				<div class="ad-portal-field">
					<label for="ad-brief-goals"><?php echo esc_html__( 'Tujuan Proyek', 'archondigital-client-portal' ); ?> <span aria-hidden="true">*</span></label>
					<textarea id="ad-brief-goals" name="project_goals" rows="3" class="ad-textarea" required minlength="10" maxlength="3000" placeholder="<?php echo esc_attr__( 'Target bisnis atau masalah operasional yang ingin diselesaikan...', 'archondigital-client-portal' ); ?>"><?php echo esc_textarea( $default_goals ); ?></textarea>
				</div>

				<div class="ad-portal-field">
					<label for="ad-brief-features"><?php echo esc_html__( 'Fitur yang Dibutuhkan', 'archondigital-client-portal' ); ?> <span aria-hidden="true">*</span></label>
					<textarea id="ad-brief-features" name="required_features" rows="3" class="ad-textarea" required minlength="5" maxlength="4000" placeholder="<?php echo esc_attr__( 'Daftar halaman, formulir, integrasi, atau fitur khusus yang diinginkan...', 'archondigital-client-portal' ); ?>"><?php echo esc_textarea( $default_features ); ?></textarea>
				</div>
			</fieldset>

			<fieldset class="ad-portal-fieldset">
				<legend><?php echo esc_html__( '3. Estimasi Anggaran, Waktu & Persetujuan', 'archondigital-client-portal' ); ?></legend>
				<div class="ad-portal-grid-2">
					<div class="ad-portal-field">
						<label for="ad-brief-budget"><?php echo esc_html__( 'Estimasi Anggaran', 'archondigital-client-portal' ); ?> <span aria-hidden="true">*</span></label>
						<select id="ad-brief-budget" name="budget_estimate" class="ad-select" required>
							<?php foreach ( PortalHelpers::get_budget_options() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $default_budget, $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="ad-portal-field">
						<label for="ad-brief-timeline"><?php echo esc_html__( 'Target Waktu Pengerjaan', 'archondigital-client-portal' ); ?> <span aria-hidden="true">*</span></label>
						<select id="ad-brief-timeline" name="target_timeline" class="ad-select" required>
							<?php foreach ( PortalHelpers::get_timeline_options() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $default_timeline, $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>

				<div class="ad-portal-field">
					<label for="ad-brief-ref-url"><?php echo esc_html__( 'Referensi Website (Opsional)', 'archondigital-client-portal' ); ?></label>
					<input id="ad-brief-ref-url" name="reference_url" type="url" class="ad-input" maxlength="255" placeholder="https://" value="<?php echo esc_attr( $default_ref_url ); ?>" />
				</div>

				<div class="ad-portal-checkbox">
					<input id="ad-brief-privacy" name="privacy_accepted" type="checkbox" value="1" required />
					<label for="ad-brief-privacy"><?php echo esc_html__( 'Saya menyetujui kebijakan privasi dan mengizinkan ArchonDigital menyimpan data pengajuan ini untuk keperluan konsultasi proyek.', 'archondigital-client-portal' ); ?></label>
				</div>
			</fieldset>

			<div class="ad-portal-actions">
				<button type="submit" class="ad-btn ad-btn-primary" data-ad-submit-once><?php echo esc_html__( 'Kirim Client Brief', 'archondigital-client-portal' ); ?></button>
			</div>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Handle Client Brief submission (authenticated or guest) with strict validation and duplicate protection.
	 */
	public function handle_submit_brief(): void {
		$is_logged_in = is_user_logged_in();
		$current_user = wp_get_current_user();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked immediately below before any action.
		$posted_source = isset( $_POST['ad_brief_source'] ) ? sanitize_key( wp_unslash( (string) $_POST['ad_brief_source'] ) ) : 'page';
		$from_portal   = ( 'dashboard' === $posted_source && $is_logged_in );
		$flash_scope   = $from_portal ? 'portal_' . (int) $current_user->ID : 'brief';
		$redirect_base = $from_portal ? PortalHelpers::get_portal_url( array( 'tab' => 'briefs', 'section' => 'new' ) ) : PortalHelpers::get_brief_url();

		$nonce = isset( $_POST['ad_brief_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_brief_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ad_submit_brief' ) ) {
			$flash = PortalHelpers::set_flash( $flash_scope, 'error', __( 'Sesi formulir kedaluwarsa. Muat ulang halaman dan coba lagi.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_base ) );
			exit;
		}

		if ( RateLimiter::is_honeypot_triggered() ) {
			$flash = PortalHelpers::set_flash( $flash_scope, 'error', __( 'Pengajuan tidak dapat diproses.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_base ) );
			exit;
		}

		$ip = RateLimiter::get_client_ip();
		if ( RateLimiter::is_limited( 'brief_ip', $ip, 6 ) ) {
			$flash = PortalHelpers::set_flash( $flash_scope, 'error', __( 'Terlalu banyak pengajuan dalam waktu singkat. Silakan tunggu 15 menit sebelum mengirim kembali.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_base ) );
			exit;
		}

		$raw_idem  = isset( $_POST['idempotency_token'] ) ? sanitize_key( wp_unslash( (string) $_POST['idempotency_token'] ) ) : '';
		$idem_hash = '' !== $raw_idem ? hash( 'sha256', $raw_idem ) : '';

		if ( '' !== $idem_hash ) {
			$existing = $this->repo->find_by_idempotency_key( $idem_hash );
			if ( null !== $existing ) {
				$flash = PortalHelpers::set_flash( $flash_scope, 'info', __( 'Pengajuan ini sudah tercatat sebelumnya (duplikasi dicegah).', 'archondigital-client-portal' ) );
				if ( $from_portal ) {
					wp_safe_redirect(
						PortalHelpers::get_portal_url(
							array(
								'tab'       => 'briefs',
								'brief_id'  => (int) $existing->id,
								'ad_notice' => $flash,
							)
						)
					);
				} else {
					wp_safe_redirect(
						add_query_arg(
							array(
								'brief_ref' => $existing->reference_code,
								'ad_notice' => $flash,
							),
							$redirect_base
						)
					);
				}
				exit;
			}
		}

		$full_name     = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['full_name'] ) ) : '';
		$posted_email  = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		$email         = $is_logged_in ? sanitize_email( $current_user->user_email ) : $posted_email;
		$business_name = isset( $_POST['business_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['business_name'] ) ) : '';
		$service_type  = isset( $_POST['service_type'] ) ? sanitize_key( wp_unslash( (string) $_POST['service_type'] ) ) : '';
		$description   = isset( $_POST['project_description'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['project_description'] ) ) : '';
		$goals         = isset( $_POST['project_goals'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['project_goals'] ) ) : '';
		$features      = isset( $_POST['required_features'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['required_features'] ) ) : '';
		$budget        = isset( $_POST['budget_estimate'] ) ? sanitize_key( wp_unslash( (string) $_POST['budget_estimate'] ) ) : '';
		$timeline      = isset( $_POST['target_timeline'] ) ? sanitize_key( wp_unslash( (string) $_POST['target_timeline'] ) ) : '';
		$ref_url_raw   = isset( $_POST['reference_url'] ) ? trim( (string) wp_unslash( $_POST['reference_url'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$ref_url       = PortalHelpers::sanitize_http_url( $ref_url_raw );
		$privacy       = isset( $_POST['privacy_accepted'] ) && '1' === (string) wp_unslash( $_POST['privacy_accepted'] );

		$draft_data = array(
			'full_name'           => $full_name,
			'email'               => $email,
			'business_name'       => $business_name,
			'service_type'        => $service_type,
			'project_description' => $description,
			'project_goals'       => $goals,
			'required_features'   => $features,
			'budget_estimate'     => $budget,
			'target_timeline'     => $timeline,
			'reference_url'       => $ref_url_raw,
		);

		$validation_error = $this->validate_brief_fields(
			$full_name,
			$email,
			$service_type,
			$description,
			$goals,
			$features,
			$budget,
			$timeline,
			$ref_url_raw,
			$ref_url,
			$privacy
		);

		if ( '' !== $validation_error ) {
			$draft_token = bin2hex( random_bytes( 8 ) );
			set_transient( 'ad_brief_draft_' . $draft_token, $draft_data, 300 );
			$flash = PortalHelpers::set_flash( $flash_scope, 'error', $validation_error );
			wp_safe_redirect(
				add_query_arg(
					array(
						'ad_notice'     => $flash,
						'ad_form_state' => $draft_token,
					),
					$redirect_base
				)
			);
			exit;
		}

		// Consume transient one-time token if present.
		if ( '' !== $raw_idem ) {
			$idem_status = get_transient( 'ad_brief_idem_' . $raw_idem );
			if ( 'used' === $idem_status ) {
				$flash = PortalHelpers::set_flash( $flash_scope, 'info', __( 'Pengajuan duplikat dicegah.', 'archondigital-client-portal' ) );
				wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_base ) );
				exit;
			}
			set_transient( 'ad_brief_idem_' . $raw_idem, 'used', HOUR_IN_SECONDS );
		}

		$reference_code    = PortalHelpers::generate_reference( 'BRF' );
		$guest_claim_token = null;
		$claim_hash        = null;
		$claim_expires     = null;

		if ( ! $is_logged_in ) {
			$guest_claim_token = bin2hex( random_bytes( 24 ) );
			$claim_hash        = hash( 'sha256', $guest_claim_token );
			$claim_expires     = gmdate( 'Y-m-d H:i:s', time() + ( 7 * DAY_IN_SECONDS ) );
		}

		$brief_id = $this->repo->create(
			array(
				'reference_code'         => $reference_code,
				'user_id'                => $is_logged_in ? (int) $current_user->ID : null,
				'full_name'              => $full_name,
				'email'                  => $email,
				'business_name'          => $business_name,
				'service_type'           => $service_type,
				'project_description'    => $description,
				'project_goals'          => $goals,
				'required_features'      => $features,
				'budget_estimate'        => $budget,
				'target_timeline'        => $timeline,
				'reference_url'          => $ref_url,
				'claim_token_hash'       => $claim_hash,
				'claim_token_expires_at' => $claim_expires,
				'idempotency_key'        => '' !== $idem_hash ? $idem_hash : null,
			)
		);

		if ( false === $brief_id ) {
			$draft_token = bin2hex( random_bytes( 8 ) );
			set_transient( 'ad_brief_draft_' . $draft_token, $draft_data, 300 );
			$flash = PortalHelpers::set_flash( $flash_scope, 'error', __( 'Terjadi kegagalan saat menyimpan Client Brief ke basis data. Data Anda tidak tersimpan; silakan coba kembali.', 'archondigital-client-portal' ) );
			wp_safe_redirect(
				add_query_arg(
					array(
						'ad_notice'     => $flash,
						'ad_form_state' => $draft_token,
					),
					$redirect_base
				)
			);
			exit;
		}

		RateLimiter::hit( 'brief_ip', $ip, 900 );
		$saved_brief = $this->repo->find( $brief_id );

		if ( null !== $saved_brief ) {
			$this->notifications->notify_brief_submitted( $saved_brief );

			if ( ! $is_logged_in && null !== $guest_claim_token ) {
				$claim_url = PortalHelpers::get_portal_url(
					array(
						'tab'         => 'claim',
						'ref'         => $reference_code,
						'claim_token' => $guest_claim_token,
					)
				);
				$mail_body = sprintf(
					/* translators: 1: full name, 2: ref code, 3: claim token, 4: claim url */
					__( "Halo %1\$s,\n\nClient Brief Anda telah berhasil kami terima.\nNomor Referensi: %2\$s\n\nJika Anda membuat akun Client Portal menggunakan alamat email ini (%5\$s), gunakan kode verifikasi klaim berikut untuk menautkan pengajuan tamu ke akun Anda (berlaku 7 hari):\nKode Klaim: %3\$s\nTautan Klaim: %4\$s", 'archondigital-client-portal' ),
					$full_name,
					$reference_code,
					$guest_claim_token,
					$claim_url,
					$email
				);
				PortalHelpers::send_mail_safe(
					$email,
					sprintf(
						/* translators: %s: reference code */
						__( '[ArchonDigital] Konfirmasi Client Brief %s', 'archondigital-client-portal' ),
						$reference_code
					),
					$mail_body
				);
			}
		}

		$flash = PortalHelpers::set_flash(
			$flash_scope,
			'success',
			sprintf(
				/* translators: %s: reference code */
				__( 'Client Brief Anda berhasil disimpan dengan nomor referensi %s.', 'archondigital-client-portal' ),
				$reference_code
			)
		);

		if ( $from_portal ) {
			wp_safe_redirect(
				PortalHelpers::get_portal_url(
					array(
						'tab'       => 'briefs',
						'brief_id'  => $brief_id,
						'ad_notice' => $flash,
					)
				)
			);
		} else {
			wp_safe_redirect(
				add_query_arg(
					array(
						'brief_ref' => $reference_code,
						'ad_notice' => $flash,
					),
					$redirect_base
				)
			);
		}
		exit;
	}

	/**
	 * Step 1 of Guest Brief Claim: send fresh email verification token to the brief's email ONLY if
	 * the logged-in user has a verified email matching the guest brief's email.
	 */
	public function handle_request_claim(): void {
		if ( ! is_user_logged_in() || ! current_user_can( Roles::CAP_SUBMIT_BRIEF ) ) {
			wp_die( esc_html__( 'Anda harus masuk untuk mengklaim pengajuan brief.', 'archondigital-client-portal' ), 403 );
		}

		$user    = wp_get_current_user();
		$user_id = (int) $user->ID;
		$nonce   = isset( $_POST['ad_claim_req_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_claim_req_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'ad_portal_request_claim' ) ) {
			wp_die( esc_html__( 'Permintaan tidak valid.', 'archondigital-client-portal' ), 403 );
		}

		$redirect_url = PortalHelpers::get_portal_url( array( 'tab' => 'claim' ) );

		if ( '0' === get_user_meta( $user_id, AuthModule::META_EMAIL_VERIFIED, true ) ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Verifikasi email akun Anda terlebih dahulu sebelum mengklaim pengajuan tamu.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_url ) );
			exit;
		}

		$ref_code = isset( $_POST['reference_code'] ) ? strtoupper( sanitize_text_field( wp_unslash( (string) $_POST['reference_code'] ) ) ) : '';
		if ( '' === $ref_code ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Masukkan nomor referensi Client Brief.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_url ) );
			exit;
		}

		$ip = RateLimiter::get_client_ip();
		if ( RateLimiter::is_limited( 'claim_req_' . $user_id, $ip, 5 ) ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Terlalu banyak permintaan kode klaim. Silakan tunggu 15 menit.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_url ) );
			exit;
		}
		RateLimiter::hit( 'claim_req_' . $user_id, $ip, 900 );

		$brief = $this->repo->find_by_reference( $ref_code );
		if ( null === $brief || null !== $brief->user_id || 0 !== strcasecmp( (string) $brief->email, (string) $user->user_email ) ) {
			// Neutral response preventing reference probing across other customers' briefs.
			$flash = PortalHelpers::set_flash(
				'portal_' . $user_id,
				'info',
				__( 'Jika nomor referensi tersebut valid sebagai pengajuan tamu untuk alamat email terverifikasi Anda, kode verifikasi klaim telah dikirimkan ke email tersebut.', 'archondigital-client-portal' )
			);
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_url ) );
			exit;
		}

		$token      = bin2hex( random_bytes( 24 ) );
		$expires_at = gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS );
		$this->repo->set_claim_token( (int) $brief->id, hash( 'sha256', $token ), $expires_at );

		$claim_link = PortalHelpers::get_portal_url(
			array(
				'tab'         => 'claim',
				'ref'         => $brief->reference_code,
				'claim_token' => $token,
			)
		);

		$sent = PortalHelpers::send_mail_safe(
			(string) $brief->email,
			sprintf(
				/* translators: %s: ref code */
				__( '[ArchonDigital] Kode Verifikasi Klaim Brief %s', 'archondigital-client-portal' ),
				$brief->reference_code
			),
			sprintf(
				/* translators: 1: ref code, 2: token, 3: url */
				__( "Gunakan kode verifikasi berikut untuk menautkan pengajuan Client Brief %1\$s ke akun Client Portal Anda (berlaku 24 jam):\n\nKode Klaim: %2\$s\nAtau buka tautan: %3\$s", 'archondigital-client-portal' ),
				$brief->reference_code,
				$token,
				$claim_link
			)
		);

		if ( ! $sent ) {
			$flash = PortalHelpers::set_flash(
				'portal_' . $user_id,
				'warning',
				__( 'Kode verifikasi klaim telah dibuat, tetapi server gagal mengirim email. Pastikan layanan email server aktif atau gunakan kode klaim dari email konfirmasi awal Anda.', 'archondigital-client-portal' )
			);
		} else {
			$flash = PortalHelpers::set_flash(
				'portal_' . $user_id,
				'success',
				__( 'Kode verifikasi klaim telah dikirimkan ke email terverifikasi Anda.', 'archondigital-client-portal' )
			);
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'ref'       => $brief->reference_code,
					'ad_notice' => $flash,
				),
				$redirect_url
			)
		);
		exit;
	}

	/**
	 * Step 2 of Guest Brief Claim: verify cryptographic token via hash_equals() and email match before linking.
	 */
	public function handle_confirm_claim(): void {
		if ( ! is_user_logged_in() || ! current_user_can( Roles::CAP_SUBMIT_BRIEF ) ) {
			wp_die( esc_html__( 'Anda harus masuk untuk mengklaim pengajuan brief.', 'archondigital-client-portal' ), 403 );
		}

		$user    = wp_get_current_user();
		$user_id = (int) $user->ID;
		$nonce   = isset( $_POST['ad_claim_confirm_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_claim_confirm_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'ad_portal_confirm_claim' ) ) {
			wp_die( esc_html__( 'Permintaan tidak valid.', 'archondigital-client-portal' ), 403 );
		}

		$redirect_claim = PortalHelpers::get_portal_url( array( 'tab' => 'claim' ) );

		if ( '0' === get_user_meta( $user_id, AuthModule::META_EMAIL_VERIFIED, true ) ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Akun Anda harus terverifikasi email terlebih dahulu.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_claim ) );
			exit;
		}

		$ref_code    = isset( $_POST['reference_code'] ) ? strtoupper( sanitize_text_field( wp_unslash( (string) $_POST['reference_code'] ) ) ) : '';
		$claim_token = isset( $_POST['claim_token'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['claim_token'] ) ) : '';

		if ( '' === $ref_code || '' === $claim_token ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Nomor referensi dan kode verifikasi klaim wajib diisi.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_claim ) );
			exit;
		}

		$brief = $this->repo->find_by_reference( $ref_code );
		if (
			null === $brief ||
			null !== $brief->user_id ||
			0 !== strcasecmp( (string) $brief->email, (string) $user->user_email ) ||
			empty( $brief->claim_token_hash ) ||
			empty( $brief->claim_token_expires_at ) ||
			strtotime( (string) $brief->claim_token_expires_at . ' UTC' ) < time() ||
			! hash_equals( (string) $brief->claim_token_hash, hash( 'sha256', $claim_token ) )
		) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Klaim gagal: nomor referensi tidak ditemukan, sudah diklaim, email tidak cocok, atau kode klaim tidak valid/kedaluwarsa.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_claim ) );
			exit;
		}

		$claimed = $this->repo->mark_claimed( (int) $brief->id, $user_id );
		if ( ! $claimed ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Pengajuan gagal diklaim. Silakan coba kembali.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_claim ) );
			exit;
		}

		$flash = PortalHelpers::set_flash(
			'portal_' . $user_id,
			'success',
			sprintf(
				/* translators: %s: brief reference code */
				__( 'Client Brief %s berhasil ditautkan ke akun Anda setelah verifikasi email.', 'archondigital-client-portal' ),
				$brief->reference_code
			)
		);
		wp_safe_redirect( PortalHelpers::get_portal_url( array( 'tab' => 'briefs', 'ad_notice' => $flash ) ) );
		exit;
	}

	/**
	 * Server-side validation of all Client Brief fields.
	 */
	private function validate_brief_fields(
		string $full_name,
		string $email,
		string $service_type,
		string $description,
		string $goals,
		string $features,
		string $budget,
		string $timeline,
		string $ref_url_raw,
		string $ref_url_clean,
		bool $privacy
	): string {
		if ( mb_strlen( $full_name ) < 2 || mb_strlen( $full_name ) > 160 ) {
			return __( 'Nama lengkap wajib diisi (2–160 karakter).', 'archondigital-client-portal' );
		}

		if ( ! is_email( $email ) ) {
			return __( 'Alamat email wajib diisi dengan format yang valid.', 'archondigital-client-portal' );
		}

		if ( ! array_key_exists( $service_type, PortalHelpers::get_service_types() ) ) {
			return __( 'Pilih jenis layanan yang valid.', 'archondigital-client-portal' );
		}

		if ( mb_strlen( $description ) < 20 || mb_strlen( $description ) > 5000 ) {
			return __( 'Deskripsi kebutuhan proyek wajib diisi (minimal 20 karakter).', 'archondigital-client-portal' );
		}

		if ( mb_strlen( $goals ) < 10 || mb_strlen( $goals ) > 3000 ) {
			return __( 'Tujuan proyek wajib diisi (minimal 10 karakter).', 'archondigital-client-portal' );
		}

		if ( mb_strlen( $features ) < 5 || mb_strlen( $features ) > 4000 ) {
			return __( 'Fitur yang dibutuhkan wajib diisi (minimal 5 karakter).', 'archondigital-client-portal' );
		}

		if ( ! array_key_exists( $budget, PortalHelpers::get_budget_options() ) ) {
			return __( 'Pilih estimasi anggaran yang valid.', 'archondigital-client-portal' );
		}

		if ( ! array_key_exists( $timeline, PortalHelpers::get_timeline_options() ) ) {
			return __( 'Pilih target waktu pengerjaan yang valid.', 'archondigital-client-portal' );
		}

		if ( '' !== $ref_url_raw && '' === $ref_url_clean ) {
			return __( 'URL referensi website harus diawali http:// atau https:// yang valid.', 'archondigital-client-portal' );
		}

		if ( ! $privacy ) {
			return __( 'Anda wajib menyetujui kebijakan privasi sebelum mengirim Client Brief.', 'archondigital-client-portal' );
		}

		return '';
	}
}
