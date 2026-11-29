<?php
/**
 * Service Request module allowing clients to submit service requests from their own briefs
 * and reply to admin information requests.
 *
 * @package ArchonDigital\ClientPortal\Modules
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Modules;

use ArchonDigital\ClientPortal\Repositories\BriefRepository;
use ArchonDigital\ClientPortal\Repositories\ServiceRequestRepository;
use ArchonDigital\ClientPortal\Security\Roles;
use ArchonDigital\ClientPortal\Support\PortalHelpers;

defined( 'ABSPATH' ) || exit;

/**
 * Class ServiceOrderModule
 */
final class ServiceOrderModule {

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
	 * Notification module.
	 *
	 * @var NotificationModule
	 */
	private NotificationModule $notifications;

	/**
	 * Constructor.
	 *
	 * @param NotificationModule|null $notifications Notification dispatcher.
	 */
	public function __construct( ?NotificationModule $notifications = null ) {
		$this->briefs        = new BriefRepository();
		$this->requests      = new ServiceRequestRepository();
		$this->notifications = $notifications ?? new NotificationModule();
	}

	/**
	 * Register WordPress hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'prepare_extension_point' ) );
		add_action( 'admin_post_ad_portal_create_service_request', array( $this, 'handle_create_request' ) );
		add_action( 'admin_post_ad_portal_submit_request_info', array( $this, 'handle_submit_additional_info' ) );
	}

	/**
	 * Maintain Stage 1 extension point.
	 */
	public function prepare_extension_point(): void {
		do_action( 'archondigital_portal_service_order_init' );
	}

	/**
	 * Create a Service Request linked to a Client Brief strictly owned by the logged-in user.
	 */
	public function handle_create_request(): void {
		if ( ! is_user_logged_in() || ! current_user_can( Roles::CAP_MANAGE_REQUESTS ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki izin untuk membuat permintaan layanan.', 'archondigital-client-portal' ), 403 );
		}

		$user_id = get_current_user_id();
		$nonce   = isset( $_POST['ad_create_request_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_create_request_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'ad_portal_create_service_request' ) ) {
			wp_die( esc_html__( 'Sesi formulir tidak valid.', 'archondigital-client-portal' ), 403 );
		}

		$redirect_url = PortalHelpers::get_portal_url( array( 'tab' => 'requests' ) );
		$brief_id     = isset( $_POST['brief_id'] ) ? absint( wp_unslash( $_POST['brief_id'] ) ) : 0;
		$title        = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['title'] ) ) : '';
		$description  = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['description'] ) ) : '';

		// Enforce brief ownership server-side (IDOR protection).
		$brief = $brief_id > 0 ? $this->briefs->find_for_user( $brief_id, $user_id ) : null;
		if ( null === $brief ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Client Brief tidak ditemukan atau bukan milik akun Anda.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_url ) );
			exit;
		}

		if ( mb_strlen( $title ) < 4 || mb_strlen( $title ) > 200 ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Judul permintaan layanan harus 4–200 karakter.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_url ) );
			exit;
		}

		if ( mb_strlen( $description ) < 15 || mb_strlen( $description ) > 5000 ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Deskripsi permintaan layanan minimal 15 karakter.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_url ) );
			exit;
		}

		$reference_code = PortalHelpers::generate_reference( 'REQ' );
		$request_id     = $this->requests->create(
			array(
				'reference_code' => $reference_code,
				'brief_id'       => (int) $brief->id,
				'user_id'        => $user_id,
				'service_type'   => (string) $brief->service_type,
				'title'          => $title,
				'description'    => $description,
				'status'         => 'submitted',
			)
		);

		if ( false === $request_id ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Gagal menyimpan permintaan layanan. Silakan coba lagi.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_url ) );
			exit;
		}

		$saved = $this->requests->find_for_user( $request_id, $user_id );
		if ( null !== $saved ) {
			$this->notifications->notify_request_created( $saved );
		}

		$flash = PortalHelpers::set_flash(
			'portal_' . $user_id,
			'success',
			sprintf(
				/* translators: %s: request reference code */
				__( 'Permintaan layanan %s berhasil dibuat.', 'archondigital-client-portal' ),
				$reference_code
			)
		);
		wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_url ) );
		exit;
	}

	/**
	 * Allow client owner to supply additional information requested by admin.
	 */
	public function handle_submit_additional_info(): void {
		if ( ! is_user_logged_in() || ! current_user_can( Roles::CAP_MANAGE_REQUESTS ) ) {
			wp_die( esc_html__( 'Anda tidak memiliki izin untuk tindakan ini.', 'archondigital-client-portal' ), 403 );
		}

		$user_id    = get_current_user_id();
		$request_id = isset( $_POST['request_id'] ) ? absint( wp_unslash( $_POST['request_id'] ) ) : 0;
		$nonce      = isset( $_POST['ad_req_info_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_req_info_nonce'] ) ) : '';

		if ( $request_id <= 0 || ! wp_verify_nonce( $nonce, 'ad_submit_request_info_' . $request_id ) ) {
			wp_die( esc_html__( 'Sesi formulir tidak valid.', 'archondigital-client-portal' ), 403 );
		}

		$redirect_url = PortalHelpers::get_portal_url(
			array(
				'tab'        => 'requests',
				'request_id' => $request_id,
			)
		);

		$request = $this->requests->find_for_user( $request_id, $user_id );
		if ( null === $request ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Permintaan layanan tidak ditemukan atau bukan milik akun Anda.', 'archondigital-client-portal' ) );
			wp_safe_redirect( PortalHelpers::get_portal_url( array( 'tab' => 'requests', 'ad_notice' => $flash ) ) );
			exit;
		}

		$info = isset( $_POST['additional_info'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['additional_info'] ) ) : '';
		if ( mb_strlen( $info ) < 5 || mb_strlen( $info ) > 4000 ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Informasi tambahan minimal 5 karakter.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_url ) );
			exit;
		}

		$saved = $this->requests->submit_additional_info( $request_id, $user_id, $info );
		if ( $saved ) {
			$this->notifications->notify_client_provided_info( $request );
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'success', __( 'Informasi tambahan berhasil dikirimkan kepada admin.', 'archondigital-client-portal' ) );
		} else {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Gagal menyimpan informasi tambahan.', 'archondigital-client-portal' ) );
		}

		wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_url ) );
		exit;
	}
}
