<?php
/**
 * Repository for Client Brief persistence using prepared queries.
 *
 * @package ArchonDigital\ClientPortal\Repositories
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Repositories;

use ArchonDigital\ClientPortal\Database\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Class BriefRepository
 */
final class BriefRepository {

	/**
	 * Insert a new Client Brief record.
	 *
	 * @param array<string, mixed> $data Validated brief data.
	 * @return int|false Inserted ID or false on failure.
	 */
	public function create( array $data ): int|false {
		global $wpdb;

		$table = Schema::table( 'client_briefs' );
		$now   = gmdate( 'Y-m-d H:i:s' );

		$user_id                = isset( $data['user_id'] ) && (int) $data['user_id'] > 0 ? (int) $data['user_id'] : null;
		$claim_token_hash       = isset( $data['claim_token_hash'] ) && '' !== (string) $data['claim_token_hash'] ? (string) $data['claim_token_hash'] : null;
		$claim_token_expires_at = isset( $data['claim_token_expires_at'] ) && '' !== (string) $data['claim_token_expires_at'] ? (string) $data['claim_token_expires_at'] : null;
		$idempotency_key        = isset( $data['idempotency_key'] ) && '' !== (string) $data['idempotency_key'] ? (string) $data['idempotency_key'] : null;

		$inserted = $wpdb->insert(
			$table,
			array(
				'reference_code'         => (string) $data['reference_code'],
				'user_id'                => $user_id,
				'full_name'              => (string) $data['full_name'],
				'email'                  => (string) $data['email'],
				'business_name'          => (string) ( $data['business_name'] ?? '' ),
				'service_type'           => (string) $data['service_type'],
				'project_description'    => (string) $data['project_description'],
				'project_goals'          => (string) $data['project_goals'],
				'required_features'      => (string) $data['required_features'],
				'budget_estimate'        => (string) $data['budget_estimate'],
				'target_timeline'        => (string) $data['target_timeline'],
				'reference_url'          => (string) ( $data['reference_url'] ?? '' ),
				'privacy_accepted'       => 1,
				'privacy_accepted_at'    => $now,
				'submission_type'        => null === $user_id ? 'guest' : 'authenticated',
				'status'                 => 'submitted',
				'admin_notes'            => '',
				'claim_token_hash'       => $claim_token_hash,
				'claim_token_expires_at' => $claim_token_expires_at,
				'claimed_at'             => null,
				'idempotency_key'        => $idempotency_key,
				'created_at'             => $now,
				'updated_at'             => $now,
			),
			array(
				'%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s',
				'%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s',
			)
		);

		if ( false === $inserted ) {
			return false;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Find brief by idempotency key to prevent duplicate submissions.
	 *
	 * @param string $key SHA-256 idempotency token.
	 */
	public function find_by_idempotency_key( string $key ): ?object {
		global $wpdb;
		$table = Schema::table( 'client_briefs' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE idempotency_key = %s LIMIT 1", $key ) );

		return is_object( $row ) ? $row : null;
	}

	/**
	 * Find brief by unique reference code.
	 *
	 * @param string $reference_code Reference code.
	 */
	public function find_by_reference( string $reference_code ): ?object {
		global $wpdb;
		$table = Schema::table( 'client_briefs' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE reference_code = %s LIMIT 1", $reference_code ) );

		return is_object( $row ) ? $row : null;
	}

	/**
	 * Find brief by ID (admin scope).
	 *
	 * @param int $brief_id Brief ID.
	 */
	public function find( int $brief_id ): ?object {
		global $wpdb;
		$table = Schema::table( 'client_briefs' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $brief_id ) );

		return is_object( $row ) ? $row : null;
	}

	/**
	 * Find brief strictly owned by a given user ID.
	 *
	 * @param int $brief_id Brief ID.
	 * @param int $user_id  Owner user ID.
	 */
	public function find_for_user( int $brief_id, int $user_id ): ?object {
		global $wpdb;
		$table = Schema::table( 'client_briefs' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id = %d AND user_id = %d LIMIT 1",
				$brief_id,
				$user_id
			)
		);

		return is_object( $row ) ? $row : null;
	}

	/**
	 * List all briefs owned by a user.
	 *
	 * @param int $user_id Owner user ID.
	 * @return object[]
	 */
	public function get_by_user( int $user_id ): array {
		global $wpdb;
		$table = Schema::table( 'client_briefs' );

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
	 * List briefs for admin management with optional status and search filters.
	 *
	 * @param string $status Optional status filter.
	 * @param string $search Optional search term.
	 * @param int    $limit  Result cap.
	 * @return object[]
	 */
	public function get_all_admin( string $status = '', string $search = '', int $limit = 100 ): array {
		global $wpdb;
		$table  = Schema::table( 'client_briefs' );
		$where  = array( '1=1' );
		$params = array();

		if ( '' !== $status ) {
			$where[]  = 'status = %s';
			$params[] = $status;
		}

		if ( '' !== $search ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = '(reference_code LIKE %s OR full_name LIKE %s OR email LIKE %s OR business_name LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$where_sql = implode( ' AND ', $where );
		$params[]  = max( 1, min( 250, $limit ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql  = $wpdb->prepare( "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY created_at DESC LIMIT %d", $params );
		$rows = $wpdb->get_results( $sql );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Count briefs belonging to a user.
	 *
	 * @param int $user_id User ID.
	 */
	public function count_by_user( int $user_id ): int {
		global $wpdb;
		$table = Schema::table( 'client_briefs' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE user_id = %d", $user_id ) );
	}

	/**
	 * Count all briefs (admin overview).
	 */
	public function count_all(): int {
		global $wpdb;
		$table = Schema::table( 'client_briefs' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	/**
	 * Refresh claim verification token hash on an unclaimed guest brief.
	 *
	 * @param int    $brief_id   Brief ID.
	 * @param string $token_hash SHA-256 token hash.
	 * @param string $expires_at MySQL UTC expiration datetime.
	 */
	public function set_claim_token( int $brief_id, string $token_hash, string $expires_at ): bool {
		global $wpdb;
		$table = Schema::table( 'client_briefs' );
		$now   = gmdate( 'Y-m-d H:i:s' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table}
				SET claim_token_hash = %s,
					claim_token_expires_at = %s,
					updated_at = %s
				WHERE id = %d AND user_id IS NULL",
				$token_hash,
				$expires_at,
				$now,
				$brief_id
			)
		);

		return is_int( $updated ) && $updated > 0;
	}

	/**
	 * Atomically assign an unclaimed guest brief to a verified owner user.
	 *
	 * @param int $brief_id Brief ID.
	 * @param int $user_id  Verified owner user ID.
	 */
	public function mark_claimed( int $brief_id, int $user_id ): bool {
		global $wpdb;
		$table = Schema::table( 'client_briefs' );
		$now   = gmdate( 'Y-m-d H:i:s' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table}
				SET user_id = %d,
					claim_token_hash = NULL,
					claim_token_expires_at = NULL,
					claimed_at = %s,
					updated_at = %s
				WHERE id = %d AND user_id IS NULL",
				$user_id,
				$now,
				$now,
				$brief_id
			)
		);

		return is_int( $updated ) && $updated > 0;
	}

	/**
	 * Update brief status and admin notes (admin only).
	 *
	 * @param int    $brief_id    Brief ID.
	 * @param string $status      New validated status.
	 * @param string $admin_notes Admin notes.
	 */
	public function update_status( int $brief_id, string $status, string $admin_notes ): bool {
		global $wpdb;
		$table = Schema::table( 'client_briefs' );

		$updated = $wpdb->update(
			$table,
			array(
				'status'      => $status,
				'admin_notes' => $admin_notes,
				'updated_at'  => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $brief_id ),
			array( '%s', '%s', '%s' ),
			array( '%d' )
		);

		return false !== $updated;
	}
}
