<?php
/**
 * Internal dashboard notifications and optional wp_mail() dispatcher.
 *
 * @package ArchonDigital\ClientPortal\Modules
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Modules;

use ArchonDigital\ClientPortal\Repositories\NotificationRepository;
use ArchonDigital\ClientPortal\Security\Roles;
use ArchonDigital\ClientPortal\Support\PortalHelpers;

defined( 'ABSPATH' ) || exit;

/**
 * Class NotificationModule
 */
final class NotificationModule {

	/**
	 * Notification repository.
	 *
	 * @var NotificationRepository
	 */
	private NotificationRepository $repo;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->repo = new NotificationRepository();
	}

	/**
	 * Register hooks for notification actions.
	 */
	public function register(): void {
		add_action( 'admin_post_ad_portal_mark_notification_read', array( $this, 'handle_mark_read' ) );
		add_action( 'admin_post_ad_portal_mark_all_notifications_read', array( $this, 'handle_mark_all_read' ) );
		add_action( 'deleted_user', array( $this, 'cleanup_deleted_user_notifications' ) );
	}

	/**
	 * Purge personal notifications belonging to a deleted WordPress user.
	 *
	 * @param int $user_id Deleted user ID.
	 */
	public function cleanup_deleted_user_notifications( int $user_id ): void {
		$this->repo->delete_by_user( $user_id );
	}

	/**
	 * Notify client (if registered) and admins when a Client Brief is submitted.
	 *
	 * @param object $brief Client Brief record.
	 */
	public function notify_brief_submitted( object $brief ): void {
		if ( null !== $brief->user_id && (int) $brief->user_id > 0 ) {
			$this->create_and_optionally_email(
				(int) $brief->user_id,
				'brief_submitted',
				sprintf(
					/* translators: %s: brief reference code */
					__( 'Client Brief Diterima (%s)', 'archondigital-client-portal' ),
					$brief->reference_code
				),
				__( 'Pengajuan Client Brief Anda berhasil disimpan dan sedang menunggu peninjauan tim ArchonDigital.', 'archondigital-client-portal' ),
				'briefs',
				'brief',
				(int) $brief->id
			);
		}

		$this->notify_admins(
			'brief_submitted',
			sprintf(
				/* translators: %s: brief reference code */
				__( 'Client Brief Baru (%s)', 'archondigital-client-portal' ),
				$brief->reference_code
			),
			sprintf(
				/* translators: 1: sender name, 2: brief type */
				__( 'Pengajuan baru dari %1$s (%2$s).', 'archondigital-client-portal' ),
				(string) $brief->full_name,
				(string) $brief->submission_type
			),
			'briefs',
			'brief',
			(int) $brief->id
		);
	}

	/**
	 * Notify client when brief status changes.
	 *
	 * @param object $brief      Updated brief.
	 * @param string $new_status New status key.
	 */
	public function notify_brief_status_changed( object $brief, string $new_status ): void {
		if ( null === $brief->user_id || (int) $brief->user_id <= 0 ) {
			return;
		}

		$statuses = PortalHelpers::get_brief_statuses();
		$label    = $statuses[ $new_status ] ?? $new_status;
		$event    = 'need_more_info' === $new_status ? 'info_requested' : 'brief_status_changed';

		$this->create_and_optionally_email(
			(int) $brief->user_id,
			$event,
			sprintf(
				/* translators: 1: ref code, 2: status label */
				__( 'Status Brief %1$s: %2$s', 'archondigital-client-portal' ),
				$brief->reference_code,
				$label
			),
			'need_more_info' === $new_status
				? __( 'Admin membutuhkan informasi tambahan terkait Client Brief Anda. Silakan periksa catatan dan kirim balasan.', 'archondigital-client-portal' )
				: sprintf(
					/* translators: %s: status label */
					__( 'Status Client Brief Anda telah diperbarui menjadi %s.', 'archondigital-client-portal' ),
					$label
				),
			'briefs',
			'brief',
			(int) $brief->id
		);
	}

	/**
	 * Notify client & admins when a Service Request is created.
	 *
	 * @param object $request Service Request record.
	 */
	public function notify_request_created( object $request ): void {
		$this->create_and_optionally_email(
			(int) $request->user_id,
			'request_created',
			sprintf(
				/* translators: %s: request reference code */
				__( 'Permintaan Layanan Dibuat (%s)', 'archondigital-client-portal' ),
				$request->reference_code
			),
			__( 'Permintaan layanan Anda telah tercatat dan siap ditinjau oleh admin ArchonDigital.', 'archondigital-client-portal' ),
			'requests',
			'request',
			(int) $request->id
		);

		$this->notify_admins(
			'request_created',
			sprintf(
				/* translators: %s: request reference code */
				__( 'Permintaan Layanan Baru (%s)', 'archondigital-client-portal' ),
				$request->reference_code
			),
			(string) $request->title,
			'requests',
			'request',
			(int) $request->id
		);
	}

	/**
	 * Notify client when Service Request status changes or additional info is requested.
	 *
	 * @param object $request    Request record.
	 * @param string $new_status New status key.
	 */
	public function notify_request_status_changed( object $request, string $new_status ): void {
		$statuses = PortalHelpers::get_request_statuses();
		$label    = $statuses[ $new_status ] ?? $new_status;
		$event    = 'need_more_info' === $new_status ? 'info_requested' : 'request_status_changed';

		$this->create_and_optionally_email(
			(int) $request->user_id,
			$event,
			sprintf(
				/* translators: 1: ref code, 2: status label */
				__( 'Permintaan %1$s: %2$s', 'archondigital-client-portal' ),
				$request->reference_code,
				$label
			),
			'need_more_info' === $new_status
				? __( 'Admin meminta informasi tambahan untuk permintaan layanan Anda. Silakan lengkapi melalui tab Permintaan Layanan.', 'archondigital-client-portal' )
				: sprintf(
					/* translators: %s: status label */
					__( 'Status permintaan layanan Anda diperbarui menjadi %s.', 'archondigital-client-portal' ),
					$label
				),
			'requests',
			'request',
			(int) $request->id
		);
	}

	/**
	 * Notify admins when a client submits requested additional info.
	 *
	 * @param object $request Service request record.
	 */
	public function notify_client_provided_info( object $request ): void {
		$this->notify_admins(
			'request_status_changed',
			sprintf(
				/* translators: %s: ref code */
				__( 'Informasi Tambahan Diterima (%s)', 'archondigital-client-portal' ),
				$request->reference_code
			),
			__( 'Pelanggan telah mengirim informasi tambahan untuk permintaan layanan.', 'archondigital-client-portal' ),
			'requests',
			'request',
			(int) $request->id
		);
	}

	/**
	 * Notify client when a project is created or its status/progress changes.
	 *
	 * @param object $project Project record.
	 * @param bool   $is_new  Whether newly created.
	 */
	public function notify_project_update( object $project, bool $is_new = false ): void {
		$statuses = PortalHelpers::get_project_statuses();
		$label    = $statuses[ $project->status ] ?? $project->status;

		$title = $is_new
			? sprintf(
				/* translators: %s: project code */
				__( 'Proyek Baru Dimulai (%s)', 'archondigital-client-portal' ),
				$project->project_code
			)
			: sprintf(
				/* translators: 1: project code, 2: status label */
				__( 'Pembaruan Proyek %1$s: %2$s', 'archondigital-client-portal' ),
				$project->project_code,
				$label
			);

		$body = sprintf(
			/* translators: 1: project name, 2: status label, 3: progress pct */
			__( 'Proyek "%1$s" saat ini berstatus %2$s (%3$d%%).', 'archondigital-client-portal' ),
			(string) $project->name,
			$label,
			(int) $project->progress
		);

		$this->create_and_optionally_email(
			(int) $project->user_id,
			$is_new ? 'project_created' : 'project_status_changed',
			$title,
			$body,
			'projects',
			'project',
			(int) $project->id
		);
	}

	/**
	 * Notify recipient of a new two-way message.
	 *
	 * @param int    $recipient_user_id Recipient user ID (0 = notify admins).
	 * @param string $sender_role       'admin' | 'client'.
	 * @param string $context_type      Context type.
	 * @param int    $context_id        Context ID.
	 * @param string $reference_label   Human-readable reference label.
	 */
	public function notify_new_message(
		int $recipient_user_id,
		string $sender_role,
		string $context_type,
		int $context_id,
		string $reference_label
	): void {
		if ( 'client' === $sender_role ) {
			$this->notify_admins(
				'new_message',
				sprintf(
					/* translators: %s: reference label */
					__( 'Pesan Baru dari Klien (%s)', 'archondigital-client-portal' ),
					$reference_label
				),
				__( 'Pelanggan mengirim pesan baru pada Client Portal.', 'archondigital-client-portal' ),
				'messages',
				$context_type,
				$context_id
			);
			return;
		}

		if ( $recipient_user_id > 0 ) {
			$this->create_and_optionally_email(
				$recipient_user_id,
				'new_message',
				sprintf(
					/* translators: %s: reference label */
					__( 'Balasan Baru dari Admin (%s)', 'archondigital-client-portal' ),
					$reference_label
				),
				__( 'Tim ArchonDigital membalas percakapan Anda. Buka tab Pesan untuk membaca riwayat lengkap.', 'archondigital-client-portal' ),
				'messages',
				$context_type,
				$context_id
			);
		}
	}

	/**
	 * Create dashboard notification and attempt non-blocking email notification.
	 * Email failure never cancels or deletes the primary notification/data record.
	 *
	 * @param int    $user_id      Recipient user ID.
	 * @param string $event_type   Event key.
	 * @param string $title        Notification title.
	 * @param string $message      Notification message.
	 * @param string $target_tab   Portal dashboard tab slug.
	 * @param string $context_type Context entity type.
	 * @param int    $context_id   Context entity ID.
	 */
	private function create_and_optionally_email(
		int $user_id,
		string $event_type,
		string $title,
		string $message,
		string $target_tab,
		string $context_type,
		int $context_id
	): void {
		$this->repo->create(
			array(
				'user_id'      => $user_id,
				'event_type'   => $event_type,
				'title'        => $title,
				'message'      => $message,
				'target_tab'   => $target_tab,
				'context_type' => $context_type,
				'context_id'   => $context_id,
			)
		);

		$user = get_userdata( $user_id );
		if ( $user instanceof \WP_User && is_email( $user->user_email ) ) {
			$mail_body = $title . "\n\n" . $message . "\n\n"
				. __( 'Buka Client Portal:', 'archondigital-client-portal' ) . ' '
				. PortalHelpers::get_portal_url( array( 'tab' => $target_tab ) );
			PortalHelpers::send_mail_safe( $user->user_email, '[ArchonDigital] ' . $title, $mail_body );
		}
	}

	/**
	 * Create internal notifications for site administrators.
	 *
	 * @param string $event_type   Event key.
	 * @param string $title        Title.
	 * @param string $message      Body.
	 * @param string $target_tab   Admin tab.
	 * @param string $context_type Context type.
	 * @param int    $context_id   Context ID.
	 */
	private function notify_admins(
		string $event_type,
		string $title,
		string $message,
		string $target_tab,
		string $context_type,
		int $context_id
	): void {
		$admin_ids = get_users(
			array(
				'role'   => 'administrator',
				'fields' => 'ID',
				'number' => 10,
			)
		);

		if ( ! is_array( $admin_ids ) ) {
			return;
		}

		foreach ( $admin_ids as $admin_id ) {
			$this->repo->create(
				array(
					'user_id'      => (int) $admin_id,
					'event_type'   => $event_type,
					'title'        => $title,
					'message'      => $message,
					'target_tab'   => $target_tab,
					'context_type' => $context_type,
					'context_id'   => $context_id,
				)
			);
		}
	}

	/**
	 * Handle marking a single notification as read by its owner.
	 */
	public function handle_mark_read(): void {
		if ( ! is_user_logged_in() || ! current_user_can( Roles::CAP_ACCESS ) ) {
			wp_die( esc_html__( 'Anda harus masuk untuk melakukan tindakan ini.', 'archondigital-client-portal' ), 403 );
		}

		$notification_id = isset( $_POST['notification_id'] ) ? absint( wp_unslash( $_POST['notification_id'] ) ) : 0;
		$nonce           = isset( $_POST['ad_notif_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_notif_nonce'] ) ) : '';

		if ( $notification_id <= 0 || ! wp_verify_nonce( $nonce, 'ad_mark_notif_' . $notification_id ) ) {
			wp_die( esc_html__( 'Permintaan tidak valid.', 'archondigital-client-portal' ), 403 );
		}

		$user_id = get_current_user_id();
		$marked  = $this->repo->mark_read( $notification_id, $user_id );

		$flash = PortalHelpers::set_flash(
			'portal_' . $user_id,
			$marked ? 'success' : 'warning',
			$marked
				? __( 'Notifikasi ditandai sudah dibaca.', 'archondigital-client-portal' )
				: __( 'Notifikasi tidak ditemukan atau bukan milik akun Anda.', 'archondigital-client-portal' )
		);

		$redirect_section = isset( $_POST['redirect_section'] ) ? sanitize_key( wp_unslash( (string) $_POST['redirect_section'] ) ) : 'notifications';
		$redirect_tab     = in_array( $redirect_section, array( 'messages', 'notifications' ), true ) ? $redirect_section : 'notifications';

		wp_safe_redirect( PortalHelpers::get_portal_url( array( 'tab' => $redirect_tab, 'ad_notice' => $flash ) ) );
		exit;
	}

	/**
	 * Handle marking all notifications as read for current logged-in user.
	 */
	public function handle_mark_all_read(): void {
		if ( ! is_user_logged_in() || ! current_user_can( Roles::CAP_ACCESS ) ) {
			wp_die( esc_html__( 'Anda harus masuk untuk melakukan tindakan ini.', 'archondigital-client-portal' ), 403 );
		}

		$nonce = isset( $_POST['ad_notif_all_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_notif_all_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ad_mark_all_notifs' ) ) {
			wp_die( esc_html__( 'Permintaan tidak valid.', 'archondigital-client-portal' ), 403 );
		}

		$user_id = get_current_user_id();
		$this->repo->mark_all_read( $user_id );

		$flash = PortalHelpers::set_flash(
			'portal_' . $user_id,
			'success',
			__( 'Seluruh notifikasi telah ditandai sudah dibaca.', 'archondigital-client-portal' )
		);

		$redirect_section = isset( $_POST['redirect_section'] ) ? sanitize_key( wp_unslash( (string) $_POST['redirect_section'] ) ) : 'notifications';
		$redirect_tab     = in_array( $redirect_section, array( 'messages', 'notifications' ), true ) ? $redirect_section : 'notifications';

		wp_safe_redirect( PortalHelpers::get_portal_url( array( 'tab' => $redirect_tab, 'ad_notice' => $flash ) ) );
		exit;
	}
}
