<?php
/**
 * Repository for Client Projects and progress updates.
 *
 * @package ArchonDigital\ClientPortal\Repositories
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Repositories;

use ArchonDigital\ClientPortal\Database\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Class ProjectRepository
 */
final class ProjectRepository {

	/**
	 * Create a new project record.
	 *
	 * @param array<string, mixed> $data Validated project fields.
	 * @return int|false Project ID or false on failure.
	 */
	public function create( array $data ): int|false {
		global $wpdb;
		$table = Schema::table( 'projects' );
		$now   = gmdate( 'Y-m-d H:i:s' );

		$request_id  = isset( $data['request_id'] ) && (int) $data['request_id'] > 0 ? (int) $data['request_id'] : null;
		$brief_id    = isset( $data['brief_id'] ) && (int) $data['brief_id'] > 0 ? (int) $data['brief_id'] : null;
		$start_date  = isset( $data['start_date'] ) && '' !== (string) $data['start_date'] ? (string) $data['start_date'] : null;
		$target_date = isset( $data['target_date'] ) && '' !== (string) $data['target_date'] ? (string) $data['target_date'] : null;

		$inserted = $wpdb->insert(
			$table,
			array(
				'project_code' => (string) $data['project_code'],
				'request_id'   => $request_id,
				'brief_id'     => $brief_id,
				'user_id'      => (int) $data['user_id'],
				'name'         => (string) $data['name'],
				'description'  => (string) $data['description'],
				'status'       => (string) ( $data['status'] ?? 'planning' ),
				'progress'     => max( 0, min( 100, (int) ( $data['progress'] ?? 0 ) ) ),
				'start_date'   => $start_date,
				'target_date'  => $target_date,
				'staging_url'  => (string) ( $data['staging_url'] ?? '' ),
				'created_at'   => $now,
				'updated_at'   => $now,
			),
			array( '%s', '%d', '%d', '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s' )
		);

		return false === $inserted ? false : (int) $wpdb->insert_id;
	}

	/**
	 * Find project by ID (admin scope).
	 *
	 * @param int $project_id Project ID.
	 */
	public function find( int $project_id ): ?object {
		global $wpdb;
		$table = Schema::table( 'projects' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $project_id ) );

		return is_object( $row ) ? $row : null;
	}

	/**
	 * Find project strictly owned by a user ID.
	 *
	 * @param int $project_id Project ID.
	 * @param int $user_id    Owner user ID.
	 */
	public function find_for_user( int $project_id, int $user_id ): ?object {
		global $wpdb;
		$table = Schema::table( 'projects' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id = %d AND user_id = %d LIMIT 1",
				$project_id,
				$user_id
			)
		);

		return is_object( $row ) ? $row : null;
	}

	/**
	 * List all projects belonging to a user.
	 *
	 * @param int $user_id Owner user ID.
	 * @return object[]
	 */
	public function get_by_user( int $user_id ): array {
		global $wpdb;
		$table = Schema::table( 'projects' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE user_id = %d ORDER BY updated_at DESC",
				$user_id
			)
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * List all projects for admin view.
	 *
	 * @param string $status Optional status filter.
	 * @param int    $limit  Result cap.
	 * @return object[]
	 */
	public function get_all_admin( string $status = '', int $limit = 100 ): array {
		global $wpdb;
		$table = Schema::table( 'projects' );

		if ( '' !== $status ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE status = %s ORDER BY updated_at DESC LIMIT %d",
					$status,
					max( 1, min( 250, $limit ) )
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} ORDER BY updated_at DESC LIMIT %d",
					max( 1, min( 250, $limit ) )
				)
			);
		}

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Count active/all projects for user.
	 *
	 * @param int $user_id Owner user ID.
	 */
	public function count_by_user( int $user_id ): int {
		global $wpdb;
		$table = Schema::table( 'projects' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE user_id = %d", $user_id ) );
	}

	/**
	 * Count all projects.
	 */
	public function count_all(): int {
		global $wpdb;
		$table = Schema::table( 'projects' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	/**
	 * Update project metadata, status, and progress (admin only).
	 *
	 * @param int                  $project_id Project ID.
	 * @param array<string, mixed> $data       Sanitized update values.
	 */
	public function update( int $project_id, array $data ): bool {
		global $wpdb;
		$table = Schema::table( 'projects' );

		$updated = $wpdb->update(
			$table,
			array(
				'name'        => (string) $data['name'],
				'description' => (string) $data['description'],
				'status'      => (string) $data['status'],
				'progress'    => max( 0, min( 100, (int) $data['progress'] ) ),
				'start_date'  => '' !== (string) ( $data['start_date'] ?? '' ) ? (string) $data['start_date'] : null,
				'target_date' => '' !== (string) ( $data['target_date'] ?? '' ) ? (string) $data['target_date'] : null,
				'staging_url' => (string) ( $data['staging_url'] ?? '' ),
				'updated_at'  => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $project_id ),
			array( '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);

		return false !== $updated;
	}

	/**
	 * Record an immutable project status/progress update note.
	 *
	 * @param int    $project_id Project ID.
	 * @param int    $author_id  Admin author user ID.
	 * @param string $status     Status snapshot.
	 * @param int    $progress   Progress snapshot.
	 * @param string $note       Update note.
	 */
	public function add_update( int $project_id, int $author_id, string $status, int $progress, string $note ): int|false {
		global $wpdb;
		$table = Schema::table( 'project_updates' );

		$inserted = $wpdb->insert(
			$table,
			array(
				'project_id' => $project_id,
				'author_id'  => $author_id,
				'status'     => $status,
				'progress'   => max( 0, min( 100, $progress ) ),
				'note'       => $note,
				'created_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%d', '%d', '%s', '%d', '%s', '%s' )
		);

		return false === $inserted ? false : (int) $wpdb->insert_id;
	}

	/**
	 * Retrieve chronological update log for a project.
	 *
	 * @param int $project_id Project ID.
	 * @return object[]
	 */
	public function get_updates( int $project_id ): array {
		global $wpdb;
		$table = Schema::table( 'project_updates' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE project_id = %d ORDER BY created_at DESC",
				$project_id
			)
		);

		return is_array( $rows ) ? $rows : array();
	}
}
