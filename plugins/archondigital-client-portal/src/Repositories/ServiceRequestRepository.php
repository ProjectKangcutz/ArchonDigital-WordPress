<?php
/**
 * Repository for Service Requests using prepared SQL statements.
 *
 * @package ArchonDigital\ClientPortal\Repositories
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Repositories;

use ArchonDigital\ClientPortal\Database\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Class ServiceRequestRepository
 */
final class ServiceRequestRepository {

	/**
	 * Create a new service request record.
	 *
	 * @param array<string, mixed> $data Validated request data.
	 * @return int|false Inserted ID or false on failure.
	 */
	public function create( array $data ): int|false {
		global $wpdb;
		$table = Schema::table( 'service_requests' );
		$now   = gmdate( 'Y-m-d H:i:s' );

		$inserted = $wpdb->insert(
			$table,
			array(
				'reference_code'  => (string) $data['reference_code'],
				'brief_id'        => (int) $data['brief_id'],
				'user_id'         => (int) $data['user_id'],
				'service_type'    => (string) $data['service_type'],
				'title'           => (string) $data['title'],
				'description'     => (string) $data['description'],
				'additional_info' => (string) ( $data['additional_info'] ?? '' ),
				'status'          => (string) ( $data['status'] ?? 'submitted' ),
				'admin_summary'   => (string) ( $data['admin_summary'] ?? '' ),
				'created_at'      => $now,
				'updated_at'      => $now,
			),
			array( '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return false === $inserted ? false : (int) $wpdb->insert_id;
	}

	/**
	 * Find request by ID (admin scope).
	 *
	 * @param int $request_id Request ID.
	 */
	public function find( int $request_id ): ?object {
		global $wpdb;
		$table = Schema::table( 'service_requests' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $request_id ) );

		return is_object( $row ) ? $row : null;
	}

	/**
	 * Find request strictly owned by user ID.
	 *
	 * @param int $request_id Request ID.
	 * @param int $user_id    Owner user ID.
	 */
	public function find_for_user( int $request_id, int $user_id ): ?object {
		global $wpdb;
		$table = Schema::table( 'service_requests' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id = %d AND user_id = %d LIMIT 1",
				$request_id,
				$user_id
			)
		);

		return is_object( $row ) ? $row : null;
	}

	/**
	 * List all service requests owned by a user.
	 *
	 * @param int $user_id Owner user ID.
	 * @return object[]
	 */
	public function get_by_user( int $user_id ): array {
		global $wpdb;
		$table = Schema::table( 'service_requests' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE user_id = %d ORDER BY created_at DESC",
				$user_id
			)
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * List all service requests for admin management.
	 *
	 * @param string $status Optional status filter.
	 * @param int    $limit  Result cap.
	 * @return object[]
	 */
	public function get_all_admin( string $status = '', int $limit = 100 ): array {
		global $wpdb;
		$table = Schema::table( 'service_requests' );

		if ( '' !== $status ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE status = %s ORDER BY created_at DESC LIMIT %d",
					$status,
					max( 1, min( 250, $limit ) )
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d",
					max( 1, min( 250, $limit ) )
				)
			);
		}

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Count requests owned by a user.
	 *
	 * @param int $user_id Owner user ID.
	 */
	public function count_by_user( int $user_id ): int {
		global $wpdb;
		$table = Schema::table( 'service_requests' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE user_id = %d", $user_id ) );
	}

	/**
	 * Count all service requests.
	 */
	public function count_all(): int {
		global $wpdb;
		$table = Schema::table( 'service_requests' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	/**
	 * Append client additional info when requested by admin.
	 *
	 * @param int    $request_id      Request ID.
	 * @param int    $user_id         Owner user ID.
	 * @param string $additional_info Client-supplied additional information.
	 */
	public function submit_additional_info( int $request_id, int $user_id, string $additional_info ): bool {
		global $wpdb;
		$table   = Schema::table( 'service_requests' );
		$current = $this->find_for_user( $request_id, $user_id );
		if ( null === $current ) {
			return false;
		}

		$timestamp = wp_date( 'd M Y H:i' );
		$entry     = '[' . $timestamp . '] ' . $additional_info;
		$combined  = '' !== trim( (string) $current->additional_info )
			? $current->additional_info . "\n\n" . $entry
			: $entry;

		$updated = $wpdb->update(
			$table,
			array(
				'additional_info' => $combined,
				'status'          => 'under_review',
				'updated_at'      => gmdate( 'Y-m-d H:i:s' ),
			),
			array(
				'id'      => $request_id,
				'user_id' => $user_id,
			),
			array( '%s', '%s', '%s' ),
			array( '%d', '%d' )
		);

		return false !== $updated && $updated > 0;
	}

	/**
	 * Update status and admin summary (admin only).
	 *
	 * @param int    $request_id    Request ID.
	 * @param string $status        New validated status.
	 * @param string $admin_summary Admin summary/notes.
	 */
	public function update_status( int $request_id, string $status, string $admin_summary ): bool {
		global $wpdb;
		$table = Schema::table( 'service_requests' );

		$updated = $wpdb->update(
			$table,
			array(
				'status'        => $status,
				'admin_summary' => $admin_summary,
				'updated_at'    => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $request_id ),
			array( '%s', '%s', '%s' ),
			array( '%d' )
		);

		return false !== $updated;
	}
}
