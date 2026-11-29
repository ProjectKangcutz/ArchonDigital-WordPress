<?php
/**
 * Two-way Client <-> Admin messaging module with strict ownership and capability checks.
 *
 * @package ArchonDigital\ClientPortal\Modules
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Modules;

use ArchonDigital\ClientPortal\Repositories\BriefRepository;
use ArchonDigital\ClientPortal\Repositories\MessageRepository;
use ArchonDigital\ClientPortal\Repositories\ProjectRepository;
use ArchonDigital\ClientPortal\Repositories\ServiceRequestRepository;
use ArchonDigital\ClientPortal\Security\RateLimiter;
use ArchonDigital\ClientPortal\Security\Roles;
use ArchonDigital\ClientPortal\Support\PortalHelpers;

defined( 'ABSPATH' ) || exit;

/**
 * Class CommunicationModule
 */
final class CommunicationModule {

	/**
	 * Message repository.
	 *
	 * @var MessageRepository
	 */
	private MessageRepository $messages;

	/**
	 * Brief repository.
	 *
	 * @var BriefRepository
	 */
	private BriefRepository $briefs;

	/**
	 * Service request repository.
	 *
	 * @var ServiceRequestRepository
	 */
	private ServiceRequestRepository $requests;

	/**
	 * Project repository.
	 *
	 * @var ProjectRepository
	 */
	private ProjectRepository $projects;

	/**
	 * Notification module.
	 *
	 * @var NotificationModule
	 */
	private NotificationModule $notifications;

	/**
	 * Constructor.
	 *
	 * @param NotificationModule|null $notifications Optional notification dispatcher.
	 */
	public function __construct( ?NotificationModule $notifications = null ) {
		$this->messages      = new MessageRepository();
		$this->briefs        = new BriefRepository();
		$this->requests      = new ServiceRequestRepository();
		$this->projects      = new ProjectRepository();
		$this->notifications = $notifications ?? new NotificationModule();
	}

	/**
	 * Register messaging action hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'prepare_extension_point' ) );
		add_action( 'admin_post_ad_portal_send_client_message', array( $this, 'handle_client_send_message' ) );
		add_action( 'admin_post_ad_portal_mark_thread_read', array( $this, 'handle_client_mark_read' ) );
	}

	/**
	 * Maintain Stage 1 extension point.
	 */
	public function prepare_extension_point(): void {
		do_action( 'archondigital_portal_communication_init' );
	}

	/**
	 * Handle client message submission on an owned brief, service request, or project.
	 */
	public function handle_client_send_message(): void {
		if ( ! is_user_logged_in() || ! current_user_can( Roles::CAP_SEND_MESSAGES ) ) {
			wp_die( esc_html__( 'Anda harus masuk untuk mengirim pesan.', 'archondigital-client-portal' ), 403 );
		}

		$user_id      = get_current_user_id();
		$context_type = isset( $_POST['context_type'] ) ? sanitize_key( wp_unslash( (string) $_POST['context_type'] ) ) : '';
		$context_id   = isset( $_POST['context_id'] ) ? absint( wp_unslash( $_POST['context_id'] ) ) : 0;
		$nonce        = isset( $_POST['ad_message_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_message_nonce'] ) ) : '';

		if ( ! in_array( $context_type, array( 'brief', 'request', 'project' ), true ) || $context_id <= 0 ) {
			wp_die( esc_html__( 'Konteks percakapan tidak valid.', 'archondigital-client-portal' ), 400 );
		}

		if ( ! wp_verify_nonce( $nonce, 'ad_send_message_' . $context_type . '_' . $context_id ) ) {
			wp_die( esc_html__( 'Sesi formulir tidak valid.', 'archondigital-client-portal' ), 403 );
		}

		$ip = RateLimiter::get_client_ip();
		if ( RateLimiter::is_limited( 'msg_client_' . $user_id, $ip, 20 ) ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Terlalu banyak pesan dikirim dalam waktu singkat. Tunggu beberapa menit.', 'archondigital-client-portal' ) );
			wp_safe_redirect(
				PortalHelpers::get_portal_url(
					array(
						'tab'          => 'messages',
						'context_type' => $context_type,
						'context_id'   => $context_id,
						'ad_notice'    => $flash,
					)
				)
			);
			exit;
		}

		$owned_context = $this->resolve_owned_context( $context_type, $context_id, $user_id );
		if ( null === $owned_context ) {
			wp_die( esc_html__( 'Anda tidak memiliki akses ke percakapan ini.', 'archondigital-client-portal' ), 403 );
		}

		$body = isset( $_POST['message_body'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['message_body'] ) ) : '';
		if ( mb_strlen( $body ) < 2 || mb_strlen( $body ) > 3000 ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Pesan wajib diisi (2–3000 karakter).', 'archondigital-client-portal' ) );
			wp_safe_redirect(
				PortalHelpers::get_portal_url(
					array(
						'tab'          => 'messages',
						'context_type' => $context_type,
						'context_id'   => $context_id,
						'ad_notice'    => $flash,
					)
				)
			);
			exit;
		}

		$message_id = $this->messages->create(
			array(
				'context_type'   => $context_type,
				'context_id'     => $context_id,
				'owner_user_id'  => $user_id,
				'sender_user_id' => $user_id,
				'sender_role'    => 'client',
				'body'           => $body,
			)
		);

		if ( false !== $message_id ) {
			RateLimiter::hit( 'msg_client_' . $user_id, $ip, 300 );
			$this->notifications->notify_new_message(
				0,
				'client',
				$context_type,
				$context_id,
				$owned_context['ref']
			);
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'success', __( 'Pesan berhasil dikirim.', 'archondigital-client-portal' ) );
		} else {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Gagal mengirim pesan. Silakan coba lagi.', 'archondigital-client-portal' ) );
		}

		wp_safe_redirect(
			PortalHelpers::get_portal_url(
				array(
					'tab'          => 'messages',
					'context_type' => $context_type,
					'context_id'   => $context_id,
					'ad_notice'    => $flash,
				)
			)
		);
		exit;
	}

	/**
	 * Handle marking thread messages as read by the client owner.
	 */
	public function handle_client_mark_read(): void {
		if ( ! is_user_logged_in() || ! current_user_can( Roles::CAP_SEND_MESSAGES ) ) {
			wp_die( esc_html__( 'Anda harus masuk untuk tindakan ini.', 'archondigital-client-portal' ), 403 );
		}

		$user_id      = get_current_user_id();
		$context_type = isset( $_POST['context_type'] ) ? sanitize_key( wp_unslash( (string) $_POST['context_type'] ) ) : '';
		$context_id   = isset( $_POST['context_id'] ) ? absint( wp_unslash( $_POST['context_id'] ) ) : 0;
		$nonce        = isset( $_POST['ad_thread_read_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_thread_read_nonce'] ) ) : '';

		if ( ! in_array( $context_type, array( 'brief', 'request', 'project' ), true ) || $context_id <= 0 ) {
			wp_die( esc_html__( 'Konteks tidak valid.', 'archondigital-client-portal' ), 400 );
		}

		if ( ! wp_verify_nonce( $nonce, 'ad_mark_thread_read_' . $context_type . '_' . $context_id ) ) {
			wp_die( esc_html__( 'Permintaan tidak valid.', 'archondigital-client-portal' ), 403 );
		}

		if ( null === $this->resolve_owned_context( $context_type, $context_id, $user_id ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki akses ke percakapan ini.', 'archondigital-client-portal' ), 403 );
		}

		$this->messages->mark_thread_read_by_client( $context_type, $context_id, $user_id );

		$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'success', __( 'Percakapan ditandai sudah dibaca.', 'archondigital-client-portal' ) );
		wp_safe_redirect(
			PortalHelpers::get_portal_url(
				array(
					'tab'          => 'messages',
					'context_type' => $context_type,
					'context_id'   => $context_id,
					'ad_notice'    => $flash,
				)
			)
		);
		exit;
	}

	/**
	 * Verify that a brief, request, or project exists and belongs to the given user ID.
	 *
	 * @param string $context_type Context entity type.
	 * @param int    $context_id   Context entity ID.
	 * @param int    $user_id      Owner user ID.
	 * @return array{ref:string,label:string,record:object}|null
	 */
	public function resolve_owned_context( string $context_type, int $context_id, int $user_id ): ?array {
		if ( $user_id <= 0 || $context_id <= 0 ) {
			return null;
		}

		if ( 'brief' === $context_type ) {
			$brief = $this->briefs->find_for_user( $context_id, $user_id );
			if ( null === $brief ) {
				return null;
			}
			$services = PortalHelpers::get_service_types();
			return array(
				'ref'    => (string) $brief->reference_code,
				'label'  => $brief->reference_code . ' — ' . ( $services[ $brief->service_type ] ?? $brief->service_type ),
				'record' => $brief,
			);
		}

		if ( 'request' === $context_type ) {
			$req = $this->requests->find_for_user( $context_id, $user_id );
			if ( null === $req ) {
				return null;
			}
			return array(
				'ref'    => (string) $req->reference_code,
				'label'  => $req->reference_code . ' — ' . $req->title,
				'record' => $req,
			);
		}

		if ( 'project' === $context_type ) {
			$prj = $this->projects->find_for_user( $context_id, $user_id );
			if ( null === $prj ) {
				return null;
			}
			return array(
				'ref'    => (string) $prj->project_code,
				'label'  => $prj->project_code . ' — ' . $prj->name,
				'record' => $prj,
			);
		}

		return null;
	}

	/**
	 * Resolve context label for admin view without owner restriction (caller must already have CAP_ADMIN_MANAGE).
	 *
	 * @param string $context_type Context type.
	 * @param int    $context_id   Context ID.
	 * @return array{ref:string,label:string,owner_user_id:int}|null
	 */
	public function resolve_admin_context( string $context_type, int $context_id ): ?array {
		if ( $context_id <= 0 ) {
			return null;
		}

		if ( 'brief' === $context_type ) {
			$brief = $this->briefs->find( $context_id );
			if ( null === $brief || null === $brief->user_id ) {
				return null;
			}
			return array(
				'ref'           => (string) $brief->reference_code,
				'label'         => $brief->reference_code . ' — ' . $brief->full_name,
				'owner_user_id' => (int) $brief->user_id,
			);
		}

		if ( 'request' === $context_type ) {
			$req = $this->requests->find( $context_id );
			if ( null === $req ) {
				return null;
			}
			return array(
				'ref'           => (string) $req->reference_code,
				'label'         => $req->reference_code . ' — ' . $req->title,
				'owner_user_id' => (int) $req->user_id,
			);
		}

		if ( 'project' === $context_type ) {
			$prj = $this->projects->find( $context_id );
			if ( null === $prj ) {
				return null;
			}
			return array(
				'ref'           => (string) $prj->project_code,
				'label'         => $prj->project_code . ' — ' . $prj->name,
				'owner_user_id' => (int) $prj->user_id,
			);
		}

		return null;
	}
}
