<?php
/**
 * Repository for internal dashboard notifications.
 *
 * @package ArchonDigital\ClientPortal\Repositories
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Repositories;

use ArchonDigital\ClientPortal\Database\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Class NotificationRepository
 */
final class NotificationRepository {

	/**
	 * Insert a notification for a user.
	 *
	 * @param array<string, mixed> $data Notification fields.
	 * @return int|false Inserted ID or false on failure.
	 */
	public function create( array $data ): int|false {
		global $wpdb;
		$table = Schema::table( 'notifications' );

		$inserted = $wpdb->insert(
			$table,
			array(
				'user_id'      => (int) $data['user_id'],
				'event_type'   => (string) $data['event_type'],
				'title'        => (string) $data['title'],
				'message'      => (string) $data['message'],
				'target_tab'   => (string) ( $data['target_tab'] ?? 'overview' ),
				'context_type' => (string) ( $data['context_type'] ?? '' ),
				'context_id'   => (int) ( $data['context_id'] ?? 0 ),
				'is_read'      => 0,
				'read_at'      => null,
				'created_at'   => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
		);

		return false === $inserted ? false : (int) $wpdb->insert_id;
	}

	/**
	 * Get notifications strictly belonging to a user.
	 *
	 * @param int $user_id Recipient user ID.
	 * @param int $limit   Result cap.
	 * @return object[]
	 */
	public function get_by_user( int $user_id, int $limit = 40 ): array {
		global $wpdb;
		$table = Schema::table( 'notifications' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE user_id = %d ORDER BY created_at DESC LIMIT %d",
				$user_id,
				max( 1, min( 100, $limit ) )
			)
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Count unread notifications for a user.
	 *
	 * @param int $user_id Recipient user ID.
	 */
	public function count_unread( int $user_id ): int {
		global $wpdb;
		$table = Schema::table( 'notifications' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE user_id = %d AND is_read = 0",
				$user_id
			)
		);
	}

	/**
	 * Mark one notification as read, enforcing ownership.
	 *
	 * @param int $notification_id Notification ID.
	 * @param int $user_id         Owner user ID.
	 */
	public function mark_read( int $notification_id, int $user_id ): bool {
		global $wpdb;
		$table = Schema::table( 'notifications' );

		$updated = $wpdb->update(
			$table,
			array(
				'is_read' => 1,
				'read_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array(
				'id'      => $notification_id,
				'user_id' => $user_id,
			),
			array( '%d', '%s' ),
			array( '%d', '%d' )
		);

		return false !== $updated && $updated > 0;
	}

	/**
	 * Mark all notifications read for a user.
	 *
	 * @param int $user_id Owner user ID.
	 */
	public function mark_all_read( int $user_id ): void {
		global $wpdb;
		$table = Schema::table( 'notifications' );
		$now   = gmdate( 'Y-m-d H:i:s' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET is_read = 1, read_at = %s WHERE user_id = %d AND is_read = 0",
				$now,
				$user_id
			)
		);
	}

	/**
	 * Delete transient personal dashboard notifications when a WordPress user is deleted.
	 * Preserves business audit records (briefs, requests, projects, messages) untouched.
	 *
	 * @param int $user_id Deleted WordPress user ID.
	 */
	public function delete_by_user( int $user_id ): void {
		global $wpdb;
		if ( $user_id <= 0 ) {
			return;
		}

		$table = Schema::table( 'notifications' );
		$wpdb->delete( $table, array( 'user_id' => $user_id ), array( '%d' ) );
	}
}
