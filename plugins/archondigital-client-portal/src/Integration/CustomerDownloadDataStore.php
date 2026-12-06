<?php
/**
 * HPOS-safe WooCommerce Customer Download Data Store extension.
 *
 * Normalizes SQL NULL `downloads_remaining` values cleanly in memory to WooCommerce's
 * unlimited string (`''`) representation without altering database rows or treating
 * unlimited permissions as exhausted (`0`), and avoids MySQL 8 `NO_ZERO_DATE` SQL failures.
 *
 * @package ArchonDigital\ClientPortal\Integration
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Integration;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Customer_Download_Data_Store' ) ) {
	return;
}

/**
 * Class CustomerDownloadDataStore
 */
class CustomerDownloadDataStore extends \WC_Customer_Download_Data_Store {

	/**
	 * Read a download permission and preserve SQL NULL `downloads_remaining` as unlimited (`''`).
	 *
	 * Core `WC_Customer_Download::set_downloads_remaining( $value )` evaluates
	 * `'' === $value ? '' : absint( $value )`, which coerces SQL `NULL` into `0`.
	 * Checking the raw column distinguishes SQL `NULL` (unlimited) from `'0'` (exhausted).
	 *
	 * @param \WC_Customer_Download $download Download permission object.
	 */
	public function read( &$download ) {
		parent::read( $download );

		$permission_id = is_object( $download ) && method_exists( $download, 'get_id' )
			? absint( $download->get_id() )
			: 0;

		if ( $permission_id <= 0 ) {
			return;
		}

		if ( self::is_raw_downloads_remaining_null( $permission_id ) ) {
			if ( method_exists( $download, 'set_downloads_remaining' ) ) {
				$download->set_downloads_remaining( '' );
			}
			if ( method_exists( $download, 'apply_changes' ) ) {
				$download->apply_changes();
			}
		}
	}

	/**
	 * Query customer download permissions safely under HPOS, SQL NULL `downloads_remaining`,
	 * and case/whitespace-normalized email or order key lookups.
	 *
	 * @param array<string, mixed> $args Query arguments matching `WC_Customer_Download_Data_Store::get_downloads()`.
	 * @return array<int, mixed>
	 */
	public function get_downloads( $args = array() ) {
		$args    = is_array( $args ) ? $args : array();
		$results = parent::get_downloads( $args );
		$return  = isset( $args['return'] ) && is_string( $args['return'] ) ? $args['return'] : 'objects';

		if ( is_array( $results ) && ! empty( $results ) ) {
			if ( 'objects' === $return ) {
				foreach ( $results as $download ) {
					$this->normalize_loaded_download_object( $download );
				}
			}

			return $results;
		}

		$fallback = $this->query_downloads_fallback( $args );
		if ( ! empty( $fallback ) ) {
			return $fallback;
		}

		return is_array( $results ) ? $results : array();
	}

	/**
	 * Retrieve active customer download permissions including rows where `downloads_remaining IS NULL`.
	 *
	 * Avoids `'0000-00-00 00:00:00'` literal comparisons in SQL (which fail under MySQL 8
	 * `NO_ZERO_DATE` / strict mode on Laragon) and enforces all expiry and quota checks safely in PHP.
	 *
	 * @param mixed $customer_id Customer user ID.
	 * @return array<int, object>
	 */
	public function get_downloads_for_customer( $customer_id ) {
		global $wpdb;

		$customer_id = absint( $customer_id );
		if ( $customer_id <= 0 || ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return array();
		}

		$table = $wpdb->prefix . 'woocommerce_downloadable_product_permissions';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Mirrors WC_Customer_Download_Data_Store::get_downloads_for_customer() cleanly without NO_ZERO_DATE SQL failures.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT *
				FROM {$table} AS permissions
				WHERE permissions.user_id = %d
					AND permissions.order_id > 0
				ORDER BY permissions.order_id ASC, permissions.product_id ASC, permissions.permission_id ASC",
				$customer_id
			)
		);

		if ( ! is_array( $rows ) || empty( $rows ) ) {
			return array();
		}

		$now      = function_exists( 'current_time' ) ? (int) current_time( 'timestamp', true ) : time();
		$filtered = array();

		foreach ( $rows as $row ) {
			if ( ! self::is_permission_row_active( $row, $now ) ) {
				continue;
			}
			$filtered[] = self::normalize_permission_row( $row );
		}

		return $filtered;
	}

	/**
	 * Normalize a raw permission row object (`downloads_remaining === null` -> `''`).
	 *
	 * @param object $row Raw permission row from DB.
	 */
	public static function normalize_permission_row( object $row ): object {
		if ( property_exists( $row, 'downloads_remaining' ) && null === $row->downloads_remaining ) {
			$row->downloads_remaining = '';
		}

		return $row;
	}

	/**
	 * Check whether a permission row has remaining quota and has not expired.
	 *
	 * @param mixed    $row    Database permission row object.
	 * @param int|null $now_ts Optional timestamp override.
	 */
	public static function is_permission_row_active( $row, ?int $now_ts = null ): bool {
		if ( ! is_object( $row ) ) {
			return false;
		}

		$order_id = property_exists( $row, 'order_id' ) ? absint( $row->order_id ) : 0;
		if ( $order_id <= 0 ) {
			return false;
		}

		if ( property_exists( $row, 'downloads_remaining' ) && null !== $row->downloads_remaining ) {
			$trimmed = trim( (string) $row->downloads_remaining );
			if ( '' !== $trimmed && (int) $trimmed <= 0 ) {
				return false;
			}
		}

		if ( property_exists( $row, 'access_expires' ) ) {
			$expires_ts = self::parse_expiry_timestamp( $row->access_expires );
			if ( false !== $expires_ts ) {
				$now = $now_ts ?? ( function_exists( 'current_time' ) ? (int) current_time( 'timestamp', true ) : time() );
				if ( self::is_expiry_timestamp_expired( $expires_ts, $now ) ) {
					return false;
				}
			}
		}

		return true;
	}

	/**
	 * Determine whether a parsed expiry UTC timestamp is expired at the given UTC timestamp.
	 * Date-only / UTC-midnight permissions remain valid throughout that UTC calendar day,
	 * matching WooCommerce's `midnight` comparison without depending on PHP's default timezone.
	 *
	 * @param int $expires_ts Parsed Unix expiry timestamp.
	 * @param int $now_ts     Current Unix UTC timestamp.
	 */
	public static function is_expiry_timestamp_expired( int $expires_ts, int $now_ts ): bool {
		$is_date_only = ( '00:00:00' === gmdate( 'H:i:s', $expires_ts ) );
		if ( $is_date_only ) {
			$cutoff_ts = ( new \DateTimeImmutable( '@' . $now_ts ) )
				->setTimezone( new \DateTimeZone( 'UTC' ) )
				->setTime( 0, 0, 0 )
				->getTimestamp();
		} else {
			$cutoff_ts = $now_ts;
		}

		return $expires_ts < $cutoff_ts;
	}

	/**
	 * Parse WooCommerce `access_expires` value (null, empty string, DateTimeInterface, timestamp, or date string).
	 *
	 * Strings without an explicit timezone or offset are interpreted as UTC (matching WooCommerce DB storage),
	 * whereas strings with an explicit timezone/offset (e.g. `Z` or `+07:00`) preserve their declared offset.
	 *
	 * @param mixed $raw_expires Raw expiration value.
	 * @return int|false
	 */
	public static function parse_expiry_timestamp( $raw_expires ) {
		if ( null === $raw_expires || '' === $raw_expires || is_bool( $raw_expires ) ) {
			return false;
		}

		if ( $raw_expires instanceof \DateTimeInterface ) {
			$ts = $raw_expires->getTimestamp();
			return $ts > 0 ? $ts : false;
		}

		if ( is_int( $raw_expires ) ) {
			return $raw_expires > 0 ? $raw_expires : false;
		}

		if ( ! is_string( $raw_expires ) && ! ( is_object( $raw_expires ) && method_exists( $raw_expires, '__toString' ) ) ) {
			return false;
		}

		$trimmed = trim( (string) $raw_expires );
		if ( '' === $trimmed || 0 === strpos( $trimmed, '0000-00-00' ) ) {
			return false;
		}

		if ( ctype_digit( $trimmed ) ) {
			$ts = (int) $trimmed;
			return $ts > 0 ? $ts : false;
		}

		try {
			$dt     = new \DateTimeImmutable( $trimmed, new \DateTimeZone( 'UTC' ) );
			$errors = \DateTimeImmutable::getLastErrors();
			if ( is_array( $errors ) && ( ( $errors['warning_count'] ?? 0 ) > 0 || ( $errors['error_count'] ?? 0 ) > 0 ) ) {
				return false;
			}
			$ts = $dt->getTimestamp();
			return $ts > 0 ? $ts : false;
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * Determine whether a permission row stores SQL NULL for `downloads_remaining`.
	 *
	 * @param int $permission_id Permission ID.
	 */
	public static function is_raw_downloads_remaining_null( int $permission_id ): bool {
		global $wpdb;

		if ( $permission_id <= 0 || ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return false;
		}

		$table = $wpdb->prefix . 'woocommerce_downloadable_product_permissions';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only check distinguishing SQL NULL from '0'.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT permission_id, downloads_remaining FROM {$table} WHERE permission_id = %d LIMIT 1",
				$permission_id
			)
		);

		if ( ! is_object( $row ) || ! property_exists( $row, 'downloads_remaining' ) ) {
			return false;
		}

		return null === $row->downloads_remaining;
	}

	/**
	 * Normalize a loaded `WC_Customer_Download` object if its underlying SQL column is NULL.
	 *
	 * @param mixed $download Candidate download object.
	 */
	private function normalize_loaded_download_object( $download ): void {
		if ( ! is_object( $download ) || ! method_exists( $download, 'get_id' ) ) {
			return;
		}

		$permission_id = absint( $download->get_id() );
		if ( $permission_id > 0 && self::is_raw_downloads_remaining_null( $permission_id ) ) {
			if ( method_exists( $download, 'set_downloads_remaining' ) ) {
				$download->set_downloads_remaining( '' );
			}
			if ( method_exists( $download, 'apply_changes' ) ) {
				$download->apply_changes();
			}
		}
	}

	/**
	 * Exact parameterized fallback for `get_downloads( $args )` handling whitespace-trimmed
	 * `order_key`/`download_id` and case-insensitive `user_email` matching while enforcing
	 * every provided filter strictly.
	 *
	 * @param array<string, mixed> $args Query arguments.
	 * @return array<int, mixed>
	 */
	private function query_downloads_fallback( array $args ): array {
		global $wpdb;

		if ( ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return array();
		}

		$where  = array( '1=1' );
		$params = array();
		$has_filter = false;

		if ( isset( $args['user_email'] ) && '' !== trim( (string) $args['user_email'] ) ) {
			$where[]    = 'LOWER(TRIM(user_email)) = LOWER(%s)';
			$params[]   = trim( (string) $args['user_email'] );
			$has_filter = true;
		}

		if ( isset( $args['user_id'] ) && '' !== (string) $args['user_id'] ) {
			$where[]    = 'user_id = %d';
			$params[]   = absint( $args['user_id'] );
			$has_filter = true;
		}

		if ( isset( $args['order_id'] ) && '' !== (string) $args['order_id'] ) {
			$where[]    = 'order_id = %d';
			$params[]   = absint( $args['order_id'] );
			$has_filter = true;
		}

		if ( isset( $args['order_key'] ) && '' !== trim( (string) $args['order_key'] ) ) {
			$where[]    = 'TRIM(order_key) = %s';
			$params[]   = trim( (string) $args['order_key'] );
			$has_filter = true;
		}

		if ( isset( $args['product_id'] ) && '' !== (string) $args['product_id'] ) {
			$where[]    = 'product_id = %d';
			$params[]   = absint( $args['product_id'] );
			$has_filter = true;
		}

		if ( isset( $args['download_id'] ) && '' !== trim( (string) $args['download_id'] ) ) {
			$where[]    = 'TRIM(download_id) = %s';
			$params[]   = trim( (string) $args['download_id'] );
			$has_filter = true;
		}

		if ( ! $has_filter ) {
			return array();
		}

		$allowed_columns = array(
			'permission_id',
			'download_id',
			'product_id',
			'order_id',
			'order_key',
			'user_email',
			'user_id',
			'downloads_remaining',
			'access_granted',
			'access_expires',
			'download_count',
		);

		$orderby = isset( $args['orderby'] ) && in_array( $args['orderby'], $allowed_columns, true )
			? (string) $args['orderby']
			: 'permission_id';
		$order   = isset( $args['order'] ) && 'DESC' === strtoupper( (string) $args['order'] ) ? 'DESC' : 'ASC';
		$limit   = isset( $args['limit'] ) ? (int) $args['limit'] : -1;
		$page    = isset( $args['page'] ) ? max( 1, (int) $args['page'] ) : 1;
		$return  = isset( $args['return'] ) && is_string( $args['return'] ) ? trim( $args['return'] ) : 'objects';

		$select_fields = 'permission_id';
		if ( ! in_array( $return, array( 'objects', 'ids' ), true ) ) {
			$requested = array_map( 'trim', explode( ',', $return ) );
			$valid     = array_values( array_intersect( $requested, $allowed_columns ) );
			$select_fields = ! empty( $valid ) ? implode( ', ', $valid ) : 'permission_id';
		}

		$table = $wpdb->prefix . 'woocommerce_downloadable_product_permissions';
		$sql   = "SELECT {$select_fields} FROM {$table} WHERE " . implode( ' AND ', $where ) . " ORDER BY {$orderby} {$order}";

		if ( $limit > 0 ) {
			$offset   = ( $page - 1 ) * $limit;
			$sql     .= ' LIMIT %d, %d';
			$params[] = $offset;
			$params[] = $limit;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Dynamic WHERE/LIMIT clauses use strict column allowlists and $wpdb->prepare placeholders.
		$prepared = $wpdb->prepare( $sql, $params );

		if ( 'ids' === $return ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$ids = $wpdb->get_col( $prepared );
			return is_array( $ids ) ? array_map( 'absint', $ids ) : array();
		}

		if ( 'objects' === $return ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$ids = $wpdb->get_col( $prepared );
			if ( ! is_array( $ids ) || empty( $ids ) || ! class_exists( 'WC_Customer_Download' ) ) {
				return array();
			}
			$objects = array();
			foreach ( $ids as $id ) {
				$download = new \WC_Customer_Download( absint( $id ) );
				$this->normalize_loaded_download_object( $download );
				$objects[] = $download;
			}
			return $objects;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $prepared );
		if ( ! is_array( $rows ) ) {
			return array();
		}

		foreach ( $rows as $row ) {
			if ( is_object( $row ) ) {
				self::normalize_permission_row( $row );
			}
		}

		return $rows;
	}
}
