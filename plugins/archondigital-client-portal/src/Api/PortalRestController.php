<?php
/**
 * Protected WordPress REST API endpoints for authenticated Client Portal interactions.
 * Never exposes customer data to unauthenticated callers or non-owners.
 *
 * @package ArchonDigital\ClientPortal\Api
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Api;

use ArchonDigital\ClientPortal\Integration\WooCommerceDownloadsIntegration;
use ArchonDigital\ClientPortal\Repositories\BriefRepository;
use ArchonDigital\ClientPortal\Repositories\MessageRepository;
use ArchonDigital\ClientPortal\Repositories\NotificationRepository;
use ArchonDigital\ClientPortal\Repositories\ProjectRepository;
use ArchonDigital\ClientPortal\Repositories\ServiceRequestRepository;
use ArchonDigital\ClientPortal\Security\Roles;

defined( 'ABSPATH' ) || exit;

/**
 * Class PortalRestController
 */
final class PortalRestController {

	/**
	 * REST API namespace.
	 */
	public const REST_NAMESPACE = 'archondigital-portal/v1';

	/**
	 * Register REST routes on rest_api_init.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Declare strictly protected REST API routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/summary',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_summary' ),
				'permission_callback' => array( $this, 'can_access_portal' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/notifications/(?P<id>\d+)/read',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'mark_notification_read' ),
				'permission_callback' => array( $this, 'can_access_portal' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/projects/(?P<id>\d+)',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_project' ),
				'permission_callback' => array( $this, 'can_view_projects' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/requests/(?P<id>\d+)',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_request' ),
				'permission_callback' => array( $this, 'can_manage_requests' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Permission callback: authenticated user with portal access.
	 */
	public function can_access_portal(): bool|\WP_Error {
		if ( ! is_user_logged_in() || ! current_user_can( Roles::CAP_ACCESS ) ) {
			return new \WP_Error(
				'ad_portal_unauthorized',
				__( 'Autentikasi diperlukan untuk mengakses data portal.', 'archondigital-client-portal' ),
				array( 'status' => 401 )
			);
		}

		return true;
	}

	/**
	 * Permission callback: authenticated user allowed to view projects.
	 */
	public function can_view_projects(): bool|\WP_Error {
		if ( ! is_user_logged_in() || ( ! current_user_can( Roles::CAP_VIEW_PROJECTS ) && ! current_user_can( Roles::CAP_ADMIN_MANAGE ) ) ) {
			return new \WP_Error(
				'ad_portal_forbidden',
				__( 'Anda tidak memiliki izin melihat data proyek.', 'archondigital-client-portal' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Permission callback: authenticated user allowed to access service requests.
	 */
	public function can_manage_requests(): bool|\WP_Error {
		if ( ! is_user_logged_in() || ( ! current_user_can( Roles::CAP_MANAGE_REQUESTS ) && ! current_user_can( Roles::CAP_ADMIN_MANAGE ) ) ) {
			return new \WP_Error(
				'ad_portal_forbidden',
				__( 'Anda tidak memiliki izin melihat permintaan layanan.', 'archondigital-client-portal' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Return authenticated user's own dashboard summary counters.
	 */
	public function get_summary(): \WP_REST_Response {
		$user_id = get_current_user_id();

		$briefs   = new BriefRepository();
		$requests = new ServiceRequestRepository();
		$projects = new ProjectRepository();
		$messages = new MessageRepository();
		$notifs   = new NotificationRepository();

		$orders_count    = function_exists( 'wc_get_customer_order_count' ) ? (int) wc_get_customer_order_count( $user_id ) : 0;
		$downloads       = function_exists( 'wc_get_customer_available_downloads' ) ? wc_get_customer_available_downloads( $user_id ) : array();
		$downloads       = WooCommerceDownloadsIntegration::get_verified_customer_downloads( $user_id, is_array( $downloads ) ? $downloads : array() );
		$downloads_count = count( $downloads );

		return new \WP_REST_Response(
			array(
				'orders_count'         => $orders_count,
				'downloads_count'      => $downloads_count,
				'briefs_count'         => $briefs->count_by_user( $user_id ),
				'requests_count'       => $requests->count_by_user( $user_id ),
				'projects_count'       => $projects->count_by_user( $user_id ),
				'unread_messages'      => $messages->count_unread_for_client( $user_id ),
				'unread_notifications' => $notifs->count_unread( $user_id ),
			),
			200
		);
	}

	/**
	 * Mark notification as read only if owned by caller.
	 *
	 * @param \WP_REST_Request $request REST request.
	 */
	public function mark_notification_read( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$id      = absint( $request->get_param( 'id' ) );
		$user_id = get_current_user_id();
		$notifs  = new NotificationRepository();

		if ( ! $notifs->mark_read( $id, $user_id ) ) {
			return new \WP_Error(
				'ad_portal_not_found',
				__( 'Notifikasi tidak ditemukan atau bukan milik Anda.', 'archondigital-client-portal' ),
				array( 'status' => 404 )
			);
		}

		return new \WP_REST_Response(
			array(
				'marked'               => true,
				'unread_notifications' => $notifs->count_unread( $user_id ),
			),
			200
		);
	}

	/**
	 * Return single project only to its owner or authorized admin.
	 *
	 * @param \WP_REST_Request $request REST request.
	 */
	public function get_project( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$id       = absint( $request->get_param( 'id' ) );
		$user_id  = get_current_user_id();
		$projects = new ProjectRepository();

		$project = current_user_can( Roles::CAP_ADMIN_MANAGE )
			? $projects->find( $id )
			: $projects->find_for_user( $id, $user_id );

		if ( null === $project ) {
			return new \WP_Error(
				'ad_portal_not_found',
				__( 'Proyek tidak ditemukan.', 'archondigital-client-portal' ),
				array( 'status' => 404 )
			);
		}

		return new \WP_REST_Response(
			array(
				'id'           => (int) $project->id,
				'project_code' => (string) $project->project_code,
				'name'         => (string) $project->name,
				'description'  => (string) $project->description,
				'status'       => (string) $project->status,
				'progress'     => (int) $project->progress,
				'start_date'   => $project->start_date,
				'target_date'  => $project->target_date,
			),
			200
		);
	}

	/**
	 * Return single service request only to its owner or authorized admin.
	 *
	 * @param \WP_REST_Request $request REST request.
	 */
	public function get_request( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$id       = absint( $request->get_param( 'id' ) );
		$user_id  = get_current_user_id();
		$requests = new ServiceRequestRepository();

		$item = current_user_can( Roles::CAP_ADMIN_MANAGE )
			? $requests->find( $id )
			: $requests->find_for_user( $id, $user_id );

		if ( null === $item ) {
			return new \WP_Error(
				'ad_portal_not_found',
				__( 'Permintaan layanan tidak ditemukan.', 'archondigital-client-portal' ),
				array( 'status' => 404 )
			);
		}

		return new \WP_REST_Response(
			array(
				'id'             => (int) $item->id,
				'reference_code' => (string) $item->reference_code,
				'service_type'   => (string) $item->service_type,
				'title'          => (string) $item->title,
				'status'         => (string) $item->status,
				'created_at'     => (string) $item->created_at,
			),
			200
		);
	}
}
