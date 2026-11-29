<?php
/**
 * Repository for two-way Client <-> Admin messages.
 *
 * @package ArchonDigital\ClientPortal\Repositories
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Repositories;

use ArchonDigital\ClientPortal\Database\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Class MessageRepository
 */
final class MessageRepository {

	/**
	 * Insert a new conversation message.
	 *
	 * @param array<string, mixed> $data Message data.
	 * @return int|false Message ID or false on failure.
	 */
	public function create( array $data ): int|false {
		global $wpdb;
		$table       = Schema::table( 'messages' );
		$sender_role = 'admin' === ( $data['sender_role'] ?? 'client' ) ? 'admin' : 'client';

		$inserted = $wpdb->insert(
			$table,
			array(
				'context_type'      => (string) $data['context_type'],
				'context_id'        => (int) $data['context_id'],
				'owner_user_id'     => (int) $data['owner_user_id'],
				'sender_user_id'    => (int) $data['sender_user_id'],
				'sender_role'       => $sender_role,
				'body'              => (string) $data['body'],
				'is_read_by_client' => 'client' === $sender_role ? 1 : 0,
				'is_read_by_admin'  => 'admin' === $sender_role ? 1 : 0,
				'read_at'           => null,
				'created_at'        => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%s', '%d', '%d', '%d', '%s', '%s', '%d', '%d', '%s', '%s' )
		);

		return false === $inserted ? false : (int) $wpdb->insert_id;
	}

	/**
	 * Fetch messages for a specific context thread, enforcing owner scope for non-admins.
	 *
	 * @param string $context_type  'request' | 'project' | 'brief'.
	 * @param int    $context_id    Entity ID.
	 * @param int    $owner_user_id Required owner ID for client scope (0 allowed only when $is_admin = true).
	 * @param bool   $is_admin      Whether caller is authorized admin.
	 * @return object[]
	 */
	public function get_thread( string $context_type, int $context_id, int $owner_user_id, bool $is_admin = false ): array {
		global $wpdb;
		$table = Schema::table( 'messages' );

		if ( $is_admin ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE context_type = %s AND context_id = %d ORDER BY created_at ASC",
					$context_type,
					$context_id
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE context_type = %s AND context_id = %d AND owner_user_id = %d ORDER BY created_at ASC",
					$context_type,
					$context_id,
					$owner_user_id
				)
			);
		}

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Get latest messages belonging to a client user across all contexts.
	 *
	 * @param int $owner_user_id Owner user ID.
	 * @param int $limit         Result cap.
	 * @return object[]
	 */
	public function get_recent_for_user( int $owner_user_id, int $limit = 10 ): array {
		global $wpdb;
		$table = Schema::table( 'messages' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE owner_user_id = %d ORDER BY created_at DESC LIMIT %d",
				$owner_user_id,
				max( 1, min( 50, $limit ) )
			)
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Get distinct conversation summaries for admin inbox.
	 *
	 * @param int $limit Result cap.
	 * @return object[]
	 */
	public function get_threads_for_admin( int $limit = 100 ): array {
		global $wpdb;
		$table = Schema::table( 'messages' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT context_type, context_id, owner_user_id,
					MAX(created_at) AS last_message_at,
					COUNT(*) AS message_count,
					SUM(CASE WHEN is_read_by_admin = 0 AND sender_role = 'client' THEN 1 ELSE 0 END) AS unread_count
				FROM {$table}
				GROUP BY context_type, context_id, owner_user_id
				ORDER BY last_message_at DESC
				LIMIT %d",
				max( 1, min( 200, $limit ) )
			)
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Count unread admin replies for a client user.
	 *
	 * @param int $owner_user_id Client user ID.
	 */
	public function count_unread_for_client( int $owner_user_id ): int {
		global $wpdb;
		$table = Schema::table( 'messages' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE owner_user_id = %d AND sender_role = 'admin' AND is_read_by_client = 0",
				$owner_user_id
			)
		);
	}

	/**
	 * Count total unread client messages across threads (admin overview).
	 */
	public function count_unread_for_admin(): int {
		global $wpdb;
		$table = Schema::table( 'messages' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$table} WHERE sender_role = 'client' AND is_read_by_admin = 0"
		);
	}

	/**
	 * Mark thread messages as read for the client owner.
	 *
	 * @param string $context_type  Context type.
	 * @param int    $context_id    Context ID.
	 * @param int    $owner_user_id Owner user ID.
	 */
	public function mark_thread_read_by_client( string $context_type, int $context_id, int $owner_user_id ): void {
		global $wpdb;
		$table = Schema::table( 'messages' );
		$now   = gmdate( 'Y-m-d H:i:s' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table}
				SET is_read_by_client = 1, read_at = COALESCE(read_at, %s)
				WHERE context_type = %s AND context_id = %d AND owner_user_id = %d AND is_read_by_client = 0",
				$now,
				$context_type,
				$context_id,
				$owner_user_id
			)
		);
	}

	/**
	 * Mark thread messages as read by admin.
	 *
	 * @param string $context_type Context type.
	 * @param int    $context_id   Context ID.
	 */
	public function mark_thread_read_by_admin( string $context_type, int $context_id ): void {
		global $wpdb;
		$table = Schema::table( 'messages' );
		$now   = gmdate( 'Y-m-d H:i:s' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table}
				SET is_read_by_admin = 1, read_at = COALESCE(read_at, %s)
				WHERE context_type = %s AND context_id = %d AND is_read_by_admin = 0",
				$now,
				$context_type,
				$context_id
			)
		);
	}
}
