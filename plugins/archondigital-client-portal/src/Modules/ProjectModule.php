<?php
/**
 * Client Project tracking module (read-only for clients; status/progress managed exclusively by admin).
 *
 * @package ArchonDigital\ClientPortal\Modules
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Modules;

use ArchonDigital\ClientPortal\Repositories\ProjectRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Class ProjectModule
 */
final class ProjectModule {

	/**
	 * Project repository.
	 *
	 * @var ProjectRepository
	 */
	private ProjectRepository $repo;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->repo = new ProjectRepository();
	}

	/**
	 * Register project extension point.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'prepare_extension_point' ) );
	}

	/**
	 * Fire extension point for integrations.
	 */
	public function prepare_extension_point(): void {
		do_action( 'archondigital_portal_projects_init' );
	}

	/**
	 * Fetch all projects strictly owned by the given user ID.
	 *
	 * @param int $user_id Owner user ID.
	 * @return object[]
	 */
	public function get_client_projects( int $user_id ): array {
		if ( $user_id <= 0 ) {
			return array();
		}

		return $this->repo->get_by_user( $user_id );
	}

	/**
	 * Fetch a single project only if owned by the given user ID.
	 *
	 * @param int $project_id Project ID.
	 * @param int $user_id    Owner user ID.
	 */
	public function get_client_project( int $project_id, int $user_id ): ?object {
		if ( $project_id <= 0 || $user_id <= 0 ) {
			return null;
		}

		return $this->repo->find_for_user( $project_id, $user_id );
	}

	/**
	 * Fetch timeline update notes for an already-authorized project.
	 *
	 * @param int $project_id Project ID.
	 * @return object[]
	 */
	public function get_project_updates( int $project_id ): array {
		if ( $project_id <= 0 ) {
			return array();
		}

		return $this->repo->get_updates( $project_id );
	}
}
