<?php
/**
 * HPOS-safe WooCommerce Customer Download Data Store extension.
 *
 * Normalizes SQL NULL `downloads_remaining` values cleanly in memory to WooCommerce's
 * unlimited string (`''`) representation without altering database rows or treating
 * unlimited permissions as exhausted (`0`).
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
	 * Retrieve customer download permissions including rows where `downloads_remaining IS NULL`.
	 *
	 * Preserves all WooCommerce `user_id`, `order_id > 0`, and `access_expires` constraints,
	 * while excluding exhausted `'0'` rows and normalizing `NULL` rows to `''` in memory.
	 *
	 * @param int $customer_id Customer user ID.
	 * @return array<int, object>
	 */
	public function get_downloads_for_customer( $customer_id ) {
		global $wpdb;

		$customer_id = absint( $customer_id );
		if ( $customer_id <= 0 || ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return array();
		}

		$table = $wpdb->prefix . 'woocommerce_downloadable_product_permissions';
		$today = gmdate( 'Y-m-d', function_exists( 'current_time' ) ? (int) current_time( 'timestamp' ) : time() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Mirrors WC_Customer_Download_Data_Store::get_downloads_for_customer() while allowing SQL NULL downloads_remaining as unlimited.
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT *
				FROM {$table} AS permissions
				WHERE permissions.user_id = %d
					AND permissions.order_id > 0
					AND ( permissions.downloads_remaining > 0 OR permissions.downloads_remaining = '' OR permissions.downloads_remaining IS NULL )
					AND ( permissions.access_expires IS NULL OR permissions.access_expires >= %s OR permissions.access_expires = '0000-00-00 00:00:00' )
				ORDER BY permissions.order_id ASC, permissions.product_id ASC, permissions.permission_id ASC",
				$customer_id,
				$today
			)
		);

		if ( ! is_array( $results ) ) {
			return array();
		}

		foreach ( $results as $row ) {
			if ( is_object( $row ) && property_exists( $row, 'downloads_remaining' ) && null === $row->downloads_remaining ) {
				$row->downloads_remaining = '';
			}
		}

		return $results;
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
}
