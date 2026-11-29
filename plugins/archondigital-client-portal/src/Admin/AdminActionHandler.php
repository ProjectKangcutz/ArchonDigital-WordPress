<?php
/**
 * Admin POST action handlers for managing Client Briefs, Service Requests,
 * Projects, Two-Way Messages, Client Verification, and Data Retention Settings.
 *
 * @package ArchonDigital\ClientPortal\Admin
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Admin;

use ArchonDigital\ClientPortal\Modules\AuthModule;
use ArchonDigital\ClientPortal\Modules\CommunicationModule;
use ArchonDigital\ClientPortal\Modules\NotificationModule;
use ArchonDigital\ClientPortal\Repositories\BriefRepository;
use ArchonDigital\ClientPortal\Repositories\MessageRepository;
use ArchonDigital\ClientPortal\Repositories\ProjectRepository;
use ArchonDigital\ClientPortal\Repositories\ServiceRequestRepository;
use ArchonDigital\ClientPortal\Security\Roles;
use ArchonDigital\ClientPortal\Support\PortalHelpers;

defined( 'ABSPATH' ) || exit;

/**
 * Class AdminActionHandler
 */
final class AdminActionHandler {

	private BriefRepository $briefs;
	private ServiceRequestRepository $requests;
	private ProjectRepository $projects;
	private MessageRepository $messages;
	private NotificationModule $notifications;
	private CommunicationModule $communication;

	/**
	 * Constructor.
	 *
	 * @param NotificationModule|null  $notifications Optional notification dispatcher.
	 * @param CommunicationModule|null $communication Optional communication module.
	 */
	public function __construct(
		?NotificationModule $notifications = null,
		?CommunicationModule $communication = null
	) {
		$this->briefs        = new BriefRepository();
		$this->requests      = new ServiceRequestRepository();
		$this->projects      = new ProjectRepository();
		$this->messages      = new MessageRepository();
		$this->notifications = $notifications ?? new NotificationModule();
		$this->communication = $communication ?? new CommunicationModule( $this->notifications );
	}

	/**
	 * Register admin-only POST endpoints.
	 */
	public function register(): void {
		add_action( 'admin_post_ad_portal_admin_update_brief', array( $this, 'handle_update_brief' ) );
		add_action( 'admin_post_ad_portal_admin_update_request', array( $this, 'handle_update_request' ) );
		add_action( 'admin_post_ad_portal_admin_save_project', array( $this, 'handle_save_project' ) );
		add_action( 'admin_post_ad_portal_admin_send_message', array( $this, 'handle_send_message' ) );
		add_action( 'admin_post_ad_portal_admin_verify_client', array( $this, 'handle_verify_client' ) );
		add_action( 'admin_post_ad_portal_admin_save_settings', array( $this, 'handle_save_settings' ) );
	}

	/**
	 * Enforce admin portal capability.
	 */
	private function authorize_admin(): void {
		if ( ! is_user_logged_in() || ! current_user_can( Roles::CAP_ADMIN_MANAGE ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki izin untuk mengelola Client Portal.', 'archondigital-client-portal' ), 403 );
		}
	}

	/**
	 * Build admin portal tab redirect URL with optional flash notice.
	 *
	 * @param string              $tab   Admin tab slug.
	 * @param string              $type  Flash type.
	 * @param string              $msg   Flash message.
	 * @param array<string,mixed> $extra Additional query args.
	 */
	private function redirect_with_flash( string $tab, string $type, string $msg, array $extra = array() ): void {
		$flash = PortalHelpers::set_flash( 'admin_' . get_current_user_id(), $type, $msg );
		$args  = array_merge(
			array(
				'page'      => 'archondigital-client-portal',
				'tab'       => $tab,
				'ad_notice' => $flash,
			),
			$extra
		);

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Validate optional YYYY-MM-DD date string.
	 *
	 * @param string $raw Raw input.
	 */
	private function sanitize_date_ymd( string $raw ): string {
		$trimmed = trim( $raw );
		if ( '' === $trimmed || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $trimmed ) ) {
			return '';
		}

		$parts = explode( '-', $trimmed );
		if ( ! checkdate( (int) $parts[1], (int) $parts[2], (int) $parts[0] ) ) {
			return '';
		}

		return $trimmed;
	}

	/**
	 * Update Client Brief status, notes, and optionally convert to a Service Request.
	 */
	public function handle_update_brief(): void {
		$this->authorize_admin();

		$brief_id = isset( $_POST['brief_id'] ) ? absint( wp_unslash( $_POST['brief_id'] ) ) : 0;
		check_admin_referer( 'ad_admin_update_brief_' . $brief_id, 'ad_admin_brief_nonce' );

		$brief = $brief_id > 0 ? $this->briefs->find( $brief_id ) : null;
		if ( null === $brief ) {
			$this->redirect_with_flash( 'briefs', 'error', __( 'Client Brief tidak ditemukan.', 'archondigital-client-portal' ) );
		}

		$status      = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( (string) $_POST['status'] ) ) : '';
		$admin_notes = isset( $_POST['admin_notes'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['admin_notes'] ) ) : '';
		$convert_req = isset( $_POST['convert_to_request'] ) && '1' === (string) wp_unslash( $_POST['convert_to_request'] );

		if ( ! array_key_exists( $status, PortalHelpers::get_brief_statuses() ) ) {
			$this->redirect_with_flash( 'briefs', 'error', __( 'Status Client Brief tidak valid.', 'archondigital-client-portal' ), array( 'brief_id' => $brief_id ) );
		}

		if ( $convert_req ) {
			if ( null === $brief->user_id || (int) $brief->user_id <= 0 ) {
				$this->briefs->update_status( $brief_id, $status, $admin_notes );
				$this->redirect_with_flash(
					'briefs',
					'warning',
					__( 'Status brief diperbarui, namun brief tamu belum diklaim ke akun klien sehingga belum dapat dikonversi menjadi Permintaan Layanan.', 'archondigital-client-portal' ),
					array( 'brief_id' => $brief_id )
				);
			}

			$services   = PortalHelpers::get_service_types();
			$req_ref    = PortalHelpers::generate_reference( 'REQ' );
			$request_id = $this->requests->create(
				array(
					'reference_code' => $req_ref,
					'brief_id'       => (int) $brief->id,
					'user_id'        => (int) $brief->user_id,
					'service_type'   => (string) $brief->service_type,
					'title'          => ( $services[ $brief->service_type ] ?? $brief->service_type ) . ' — ' . ( '' !== $brief->business_name ? $brief->business_name : $brief->full_name ),
					'description'    => (string) $brief->project_description,
					'status'         => 'under_review',
					'admin_summary'  => $admin_notes,
				)
			);

			if ( false === $request_id ) {
				$this->redirect_with_flash( 'briefs', 'error', __( 'Gagal mengonversi brief menjadi Permintaan Layanan.', 'archondigital-client-portal' ), array( 'brief_id' => $brief_id ) );
			}

			$this->briefs->update_status( $brief_id, 'converted', $admin_notes );
			$updated_brief = $this->briefs->find( $brief_id );
			$created_req   = $this->requests->find( $request_id );
			if ( null !== $updated_brief ) {
				$this->notifications->notify_brief_status_changed( $updated_brief, 'converted' );
			}
			if ( null !== $created_req ) {
				$this->notifications->notify_request_created( $created_req );
			}

			$this->redirect_with_flash(
				'requests',
				'success',
				sprintf(
					/* translators: 1: brief ref, 2: request ref */
					__( 'Brief %1$s berhasil dikonversi menjadi Permintaan Layanan %2$s.', 'archondigital-client-portal' ),
					$brief->reference_code,
					$req_ref
				),
				array( 'request_id' => $request_id )
			);
		}

		$previous_status = (string) $brief->status;
		$updated         = $this->briefs->update_status( $brief_id, $status, $admin_notes );
		if ( ! $updated ) {
			$this->redirect_with_flash( 'briefs', 'error', __( 'Gagal menyimpan pembaruan Client Brief.', 'archondigital-client-portal' ), array( 'brief_id' => $brief_id ) );
		}

		$updated_brief = $this->briefs->find( $brief_id );
		if ( null !== $updated_brief && $previous_status !== $status ) {
			$this->notifications->notify_brief_status_changed( $updated_brief, $status );
		}

		$this->redirect_with_flash( 'briefs', 'success', __( 'Status dan catatan Client Brief berhasil diperbarui.', 'archondigital-client-portal' ), array( 'brief_id' => $brief_id ) );
	}

	/**
	 * Update Service Request status/summary or convert an approved request to a Project.
	 */
	public function handle_update_request(): void {
		$this->authorize_admin();

		$request_id = isset( $_POST['request_id'] ) ? absint( wp_unslash( $_POST['request_id'] ) ) : 0;
		check_admin_referer( 'ad_admin_update_request_' . $request_id, 'ad_admin_request_nonce' );

		$req = $request_id > 0 ? $this->requests->find( $request_id ) : null;
		if ( null === $req ) {
			$this->redirect_with_flash( 'requests', 'error', __( 'Permintaan layanan tidak ditemukan.', 'archondigital-client-portal' ) );
		}

		$status          = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( (string) $_POST['status'] ) ) : '';
		$admin_summary   = isset( $_POST['admin_summary'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['admin_summary'] ) ) : '';
		$convert_project = isset( $_POST['convert_to_project'] ) && '1' === (string) wp_unslash( $_POST['convert_to_project'] );

		if ( ! array_key_exists( $status, PortalHelpers::get_request_statuses() ) ) {
			$this->redirect_with_flash( 'requests', 'error', __( 'Status permintaan layanan tidak valid.', 'archondigital-client-portal' ), array( 'request_id' => $request_id ) );
		}

		if ( $convert_project ) {
			$project_name = isset( $_POST['project_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['project_name'] ) ) : (string) $req->title;
			if ( mb_strlen( $project_name ) < 3 ) {
				$project_name = (string) $req->title;
			}
			$start_date  = $this->sanitize_date_ymd( isset( $_POST['start_date'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['start_date'] ) ) : '' );
			$target_date = $this->sanitize_date_ymd( isset( $_POST['target_date'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['target_date'] ) ) : '' );

			$project_code = PortalHelpers::generate_reference( 'PRJ' );
			$project_id   = $this->projects->create(
				array(
					'project_code' => $project_code,
					'request_id'   => (int) $req->id,
					'brief_id'     => (int) $req->brief_id,
					'user_id'      => (int) $req->user_id,
					'name'         => mb_substr( $project_name, 0, 200 ),
					'description'  => (string) $req->description,
					'status'       => 'planning',
					'progress'     => 0,
					'start_date'   => '' !== $start_date ? $start_date : gmdate( 'Y-m-d' ),
					'target_date'  => '' !== $target_date ? $target_date : null,
				)
			);

			if ( false === $project_id ) {
				$this->redirect_with_flash( 'requests', 'error', __( 'Gagal membuat proyek dari permintaan layanan.', 'archondigital-client-portal' ), array( 'request_id' => $request_id ) );
			}

			$this->projects->add_update(
				$project_id,
				get_current_user_id(),
				'planning',
				0,
				__( 'Proyek dibuat dari Permintaan Layanan yang disetujui.', 'archondigital-client-portal' )
			);

			$this->requests->update_status( $request_id, 'converted_to_project', $admin_summary );
			$updated_req = $this->requests->find( $request_id );
			$new_project = $this->projects->find( $project_id );

			if ( null !== $updated_req ) {
				$this->notifications->notify_request_status_changed( $updated_req, 'converted_to_project' );
			}
			if ( null !== $new_project ) {
				$this->notifications->notify_project_update( $new_project, true );
			}

			$this->redirect_with_flash(
				'projects',
				'success',
				sprintf(
					/* translators: 1: request ref, 2: project code */
					__( 'Permintaan %1$s berhasil dikonversi menjadi Proyek %2$s.', 'archondigital-client-portal' ),
					$req->reference_code,
					$project_code
				),
				array( 'project_id' => $project_id )
			);
		}

		$previous_status = (string) $req->status;
		if ( ! $this->requests->update_status( $request_id, $status, $admin_summary ) ) {
			$this->redirect_with_flash( 'requests', 'error', __( 'Gagal menyimpan pembaruan permintaan layanan.', 'archondigital-client-portal' ), array( 'request_id' => $request_id ) );
		}

		$updated_req = $this->requests->find( $request_id );
		if ( null !== $updated_req && $previous_status !== $status ) {
			$this->notifications->notify_request_status_changed( $updated_req, $status );
		}

		$this->redirect_with_flash( 'requests', 'success', __( 'Status dan ringkasan permintaan layanan berhasil diperbarui.', 'archondigital-client-portal' ), array( 'request_id' => $request_id ) );
	}

	/**
	 * Create or update a Client Project with progress percentage, dates, and timeline update log.
	 */
	public function handle_save_project(): void {
		$this->authorize_admin();

		$project_id = isset( $_POST['project_id'] ) ? absint( wp_unslash( $_POST['project_id'] ) ) : 0;
		check_admin_referer( 'ad_admin_save_project_' . $project_id, 'ad_admin_project_nonce' );

		$name        = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name'] ) ) : '';
		$description = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['description'] ) ) : '';
		$status      = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( (string) $_POST['status'] ) ) : 'planning';
		$progress    = isset( $_POST['progress'] ) ? max( 0, min( 100, (int) wp_unslash( $_POST['progress'] ) ) ) : 0;
		$start_date  = $this->sanitize_date_ymd( isset( $_POST['start_date'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['start_date'] ) ) : '' );
		$target_date = $this->sanitize_date_ymd( isset( $_POST['target_date'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['target_date'] ) ) : '' );
		$staging_raw = isset( $_POST['staging_url'] ) ? trim( (string) wp_unslash( $_POST['staging_url'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$staging_url = PortalHelpers::sanitize_http_url( $staging_raw );
		$update_note = isset( $_POST['update_note'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['update_note'] ) ) : '';

		if ( mb_strlen( $name ) < 3 || mb_strlen( $name ) > 200 ) {
			$this->redirect_with_flash( 'projects', 'error', __( 'Nama proyek wajib diisi (3–200 karakter).', 'archondigital-client-portal' ), array( 'project_id' => $project_id ) );
		}

		if ( ! array_key_exists( $status, PortalHelpers::get_project_statuses() ) ) {
			$this->redirect_with_flash( 'projects', 'error', __( 'Status proyek tidak valid.', 'archondigital-client-portal' ), array( 'project_id' => $project_id ) );
		}

		if ( '' !== $staging_raw && '' === $staging_url ) {
			$this->redirect_with_flash( 'projects', 'error', __( 'URL staging harus berupa URL http:// atau https:// yang valid.', 'archondigital-client-portal' ), array( 'project_id' => $project_id ) );
		}

		if ( 0 === $project_id ) {
			$user_id = isset( $_POST['user_id'] ) ? absint( wp_unslash( $_POST['user_id'] ) ) : 0;
			$owner   = $user_id > 0 ? get_userdata( $user_id ) : false;
			if ( ! $owner instanceof \WP_User ) {
				$this->redirect_with_flash( 'projects', 'error', __( 'Pilih akun klien pemilik proyek yang valid.', 'archondigital-client-portal' ) );
			}

			$project_code = PortalHelpers::generate_reference( 'PRJ' );
			$created_id   = $this->projects->create(
				array(
					'project_code' => $project_code,
					'user_id'      => $user_id,
					'name'         => $name,
					'description'  => $description,
					'status'       => $status,
					'progress'     => $progress,
					'start_date'   => '' !== $start_date ? $start_date : null,
					'target_date'  => '' !== $target_date ? $target_date : null,
					'staging_url'  => $staging_url,
				)
			);

			if ( false === $created_id ) {
				$this->redirect_with_flash( 'projects', 'error', __( 'Gagal membuat proyek baru.', 'archondigital-client-portal' ) );
			}

			$note_text = '' !== $update_note ? $update_note : __( 'Proyek dibuat oleh admin ArchonDigital.', 'archondigital-client-portal' );
			$this->projects->add_update( $created_id, get_current_user_id(), $status, $progress, $note_text );

			$created = $this->projects->find( $created_id );
			if ( null !== $created ) {
				$this->notifications->notify_project_update( $created, true );
			}

			$this->redirect_with_flash( 'projects', 'success', __( 'Proyek baru berhasil dibuat.', 'archondigital-client-portal' ), array( 'project_id' => $created_id ) );
		}

		$existing = $this->projects->find( $project_id );
		if ( null === $existing ) {
			$this->redirect_with_flash( 'projects', 'error', __( 'Proyek tidak ditemukan.', 'archondigital-client-portal' ) );
		}

		$saved = $this->projects->update(
			$project_id,
			array(
				'name'        => $name,
				'description' => $description,
				'status'      => $status,
				'progress'    => $progress,
				'start_date'  => $start_date,
				'target_date' => $target_date,
				'staging_url' => $staging_url,
			)
		);

		if ( ! $saved ) {
			$this->redirect_with_flash( 'projects', 'error', __( 'Gagal memperbarui proyek.', 'archondigital-client-portal' ), array( 'project_id' => $project_id ) );
		}

		$changed = (string) $existing->status !== $status || (int) $existing->progress !== $progress;
		if ( '' !== $update_note || $changed ) {
			$log_note = '' !== $update_note
				? $update_note
				: sprintf(
					/* translators: 1: status, 2: progress pct */
					__( 'Status proyek diperbarui ke %1$s (%2$d%%).', 'archondigital-client-portal' ),
					PortalHelpers::get_project_statuses()[ $status ] ?? $status,
					$progress
				);
			$this->projects->add_update( $project_id, get_current_user_id(), $status, $progress, $log_note );
		}

		$updated = $this->projects->find( $project_id );
		if ( null !== $updated && ( $changed || '' !== $update_note ) ) {
			$this->notifications->notify_project_update( $updated, false );
		}

		$this->redirect_with_flash( 'projects', 'success', __( 'Proyek dan log pembaruan berhasil disimpan.', 'archondigital-client-portal' ), array( 'project_id' => $project_id ) );
	}

	/**
	 * Send an admin reply inside a client's brief/request/project thread.
	 */
	public function handle_send_message(): void {
		$this->authorize_admin();

		$context_type = isset( $_POST['context_type'] ) ? sanitize_key( wp_unslash( (string) $_POST['context_type'] ) ) : '';
		$context_id   = isset( $_POST['context_id'] ) ? absint( wp_unslash( $_POST['context_id'] ) ) : 0;

		if ( ! in_array( $context_type, array( 'brief', 'request', 'project' ), true ) || $context_id <= 0 ) {
			$this->redirect_with_flash( 'messages', 'error', __( 'Konteks percakapan tidak valid.', 'archondigital-client-portal' ) );
		}

		check_admin_referer( 'ad_admin_send_msg_' . $context_type . '_' . $context_id, 'ad_admin_msg_nonce' );

		$ctx = $this->communication->resolve_admin_context( $context_type, $context_id );
		if ( null === $ctx || $ctx['owner_user_id'] <= 0 ) {
			$this->redirect_with_flash( 'messages', 'error', __( 'Entitas atau pemilik akun klien untuk percakapan ini tidak ditemukan.', 'archondigital-client-portal' ) );
		}

		$body = isset( $_POST['message_body'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['message_body'] ) ) : '';
		if ( mb_strlen( $body ) < 2 || mb_strlen( $body ) > 3000 ) {
			$this->redirect_with_flash(
				'messages',
				'error',
				__( 'Isi balasan wajib 2–3000 karakter.', 'archondigital-client-portal' ),
				array( 'context_type' => $context_type, 'context_id' => $context_id )
			);
		}

		$msg_id = $this->messages->create(
			array(
				'context_type'   => $context_type,
				'context_id'     => $context_id,
				'owner_user_id'  => $ctx['owner_user_id'],
				'sender_user_id' => get_current_user_id(),
				'sender_role'    => 'admin',
				'body'           => $body,
			)
		);

		if ( false === $msg_id ) {
			$this->redirect_with_flash(
				'messages',
				'error',
				__( 'Gagal menyimpan pesan balasan.', 'archondigital-client-portal' ),
				array( 'context_type' => $context_type, 'context_id' => $context_id )
			);
		}

		$this->messages->mark_thread_read_by_admin( $context_type, $context_id );
		$this->notifications->notify_new_message(
			$ctx['owner_user_id'],
			'admin',
			$context_type,
			$context_id,
			$ctx['ref']
		);

		$this->redirect_with_flash(
			'messages',
			'success',
			__( 'Balasan berhasil dikirim kepada klien.', 'archondigital-client-portal' ),
			array( 'context_type' => $context_type, 'context_id' => $context_id )
		);
	}

	/**
	 * Manually mark a client user's email as verified (useful for SMTP-less local testing).
	 */
	public function handle_verify_client(): void {
		$this->authorize_admin();

		$client_id = isset( $_POST['client_user_id'] ) ? absint( wp_unslash( $_POST['client_user_id'] ) ) : 0;
		check_admin_referer( 'ad_admin_verify_client_' . $client_id, 'ad_admin_verify_nonce' );

		$user = $client_id > 0 ? get_userdata( $client_id ) : false;
		if ( ! $user instanceof \WP_User ) {
			$this->redirect_with_flash( 'clients', 'error', __( 'Akun klien tidak ditemukan.', 'archondigital-client-portal' ) );
		}

		update_user_meta( $client_id, AuthModule::META_EMAIL_VERIFIED, '1' );
		delete_user_meta( $client_id, AuthModule::META_VERIFY_TOKEN_HASH );
		delete_user_meta( $client_id, AuthModule::META_VERIFY_EXPIRES );

		$this->redirect_with_flash(
			'clients',
			'success',
			sprintf(
				/* translators: %s: user email */
				__( 'Email akun %s telah ditandai terverifikasi.', 'archondigital-client-portal' ),
				$user->user_email
			)
		);
	}

	/**
	 * Save plugin uninstall data retention option.
	 */
	public function handle_save_settings(): void {
		$this->authorize_admin();
		check_admin_referer( 'ad_admin_save_settings', 'ad_admin_settings_nonce' );

		$delete_on_uninstall = isset( $_POST['delete_data_on_uninstall'] ) && 'yes' === sanitize_key( wp_unslash( (string) $_POST['delete_data_on_uninstall'] ) )
			? 'yes'
			: 'no';

		update_option( 'archondigital_portal_delete_data_on_uninstall', $delete_on_uninstall, false );

		$this->redirect_with_flash( 'clients', 'success', __( 'Pengaturan retensi data Client Portal berhasil disimpan.', 'archondigital-client-portal' ) );
	}
}
