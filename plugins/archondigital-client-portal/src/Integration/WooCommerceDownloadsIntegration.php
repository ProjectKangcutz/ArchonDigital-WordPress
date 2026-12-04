<?php
/**
 * WooCommerce Digital Downloads HPOS & Permission Consistency Integration.
 *
 * Keeps WooCommerce CRUD, HPOS order data, and `woocommerce_downloadable_product_permissions`
 * as the single source of truth across:
 * - Official WooCommerce download handler (`?download_file=&order=&uid|email=&key=`)
 * - Customer Downloads endpoint (`/my-account/downloads/`)
 * - Order Details downloads block (`/my-account/view-order/{id}/`)
 * - Client Portal REST summary counters (`/wp-json/archondigital-portal/v1/summary`)
 *
 * @package ArchonDigital\ClientPortal\Integration
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Integration;

defined( 'ABSPATH' ) || exit;

/**
 * Class WooCommerceDownloadsIntegration
 */
final class WooCommerceDownloadsIntegration {

	/**
	 * Register official WooCommerce data store, permission list, and HPOS order-key hooks.
	 */
	public function register(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		add_filter( 'woocommerce_customer-download_data_store', array( $this, 'filter_customer_download_data_store' ), 10, 1 );
		add_filter( 'woocommerce_permission_list', array( $this, 'filter_permission_list' ), 10, 2 );
		add_filter( 'woocommerce_get_order_id_by_order_key', array( $this, 'resolve_hpos_order_id_by_order_key' ), 10, 2 );
		add_filter( 'woocommerce_customer_get_downloadable_products', array( $this, 'normalize_downloadable_items' ), 20, 1 );
		add_filter( 'woocommerce_get_item_downloads', array( $this, 'normalize_order_item_downloads' ), 20, 3 );
	}

	/**
	 * Swap the default WC customer-download data store with the NULL-safe subclass.
	 *
	 * @param mixed $store Current data store class name or object.
	 * @return mixed
	 */
	public function filter_customer_download_data_store( $store ) {
		if ( 'WC_Customer_Download_Data_Store' === $store && class_exists( 'WC_Customer_Download_Data_Store' ) ) {
			return CustomerDownloadDataStore::class;
		}

		return $store;
	}

	/**
	 * Ensure `wc_get_customer_download_permissions()` includes valid customer rows
	 * whose `downloads_remaining` column is SQL `NULL` (unlimited), normalized in memory.
	 *
	 * Defense-in-depth alongside `CustomerDownloadDataStore::get_downloads_for_customer()`
	 * in case another extension alters or bypasses the data store query.
	 *
	 * @param array<int, object> $permissions Existing permissions list.
	 * @param int                $customer_id Authenticated customer ID.
	 * @return array<int, object>
	 */
	public function filter_permission_list( array $permissions, int $customer_id ): array {
		$known_ids = array();

		foreach ( $permissions as $perm ) {
			if ( ! is_object( $perm ) ) {
				continue;
			}
			if ( property_exists( $perm, 'downloads_remaining' ) && null === $perm->downloads_remaining ) {
				$perm->downloads_remaining = '';
			}
			if ( property_exists( $perm, 'permission_id' ) ) {
				$known_ids[ absint( $perm->permission_id ) ] = true;
			}
		}

		global $wpdb;
		$customer_id = absint( $customer_id );
		if ( $customer_id <= 0 || ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return $permissions;
		}

		$table = $wpdb->prefix . 'woocommerce_downloadable_product_permissions';
		$today = gmdate( 'Y-m-d', function_exists( 'current_time' ) ? (int) current_time( 'timestamp' ) : time() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only supplement for valid SQL NULL unlimited rows omitted by WC core SQL comparison.
		$null_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT *
				FROM {$table} AS permissions
				WHERE permissions.user_id = %d
					AND permissions.order_id > 0
					AND permissions.downloads_remaining IS NULL
					AND ( permissions.access_expires IS NULL OR permissions.access_expires >= %s OR permissions.access_expires = '0000-00-00 00:00:00' )
				ORDER BY permissions.order_id ASC, permissions.product_id ASC, permissions.permission_id ASC",
				$customer_id,
				$today
			)
		);

		if ( ! is_array( $null_rows ) || empty( $null_rows ) ) {
			return $permissions;
		}

		foreach ( $null_rows as $row ) {
			if ( ! is_object( $row ) ) {
				continue;
			}

			$perm_id = property_exists( $row, 'permission_id' ) ? absint( $row->permission_id ) : 0;
			if ( $perm_id > 0 && isset( $known_ids[ $perm_id ] ) ) {
				continue;
			}

			if ( property_exists( $row, 'downloads_remaining' ) && null === $row->downloads_remaining ) {
				$row->downloads_remaining = '';
			}

			if ( $perm_id > 0 ) {
				$known_ids[ $perm_id ] = true;
			}
			$permissions[] = $row;
		}

		return $permissions;
	}

	/**
	 * Re-entrancy guard for order key lookup fallback.
	 *
	 * @var bool
	 */
	private bool $resolving_order_key = false;

	/**
	 * Ensure `wc_get_order_id_by_order_key()` resolves HPOS orders (`shop_order_placehold`)
	 * even if a CPT meta lookup or operational data cache misses the key.
	 *
	 * @param mixed  $order_id  Resolved order ID from WooCommerce core.
	 * @param string $order_key Order key string.
	 */
	public function resolve_hpos_order_id_by_order_key( $order_id, string $order_key ): int {
		$resolved_id = absint( $order_id );
		$clean_key   = trim( $order_key );

		if ( '' === $clean_key || $this->resolving_order_key ) {
			return $resolved_id;
		}

		$this->resolving_order_key = true;
		try {
			if ( $resolved_id > 0 && $this->verify_order_matches_key( $resolved_id, $clean_key ) ) {
				return $resolved_id;
			}

			if ( function_exists( 'wc_get_orders' ) ) {
				$matched_ids = wc_get_orders(
					array(
						'order_key' => $clean_key,
						'type'      => 'shop_order',
						'limit'     => 1,
						'return'    => 'ids',
					)
				);
				if ( is_array( $matched_ids ) && ! empty( $matched_ids ) ) {
					$candidate_id = absint( reset( $matched_ids ) );
					if ( $candidate_id > 0 && $this->verify_order_matches_key( $candidate_id, $clean_key ) ) {
						return $candidate_id;
					}
				}
			}

			global $wpdb;
			if ( isset( $wpdb ) && is_object( $wpdb ) ) {
				$op_table = $wpdb->prefix . 'wc_order_operational_data';
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verifies HPOS operational table existence safely.
				$op_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $op_table ) );
				if ( is_string( $op_exists ) && $op_table === $op_exists ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only HPOS order_key fallback lookup.
					$op_order_id = absint(
						$wpdb->get_var(
							$wpdb->prepare(
								"SELECT order_id FROM {$op_table} WHERE order_key = %s LIMIT 1",
								$clean_key
							)
						)
					);
					if ( $op_order_id > 0 && $this->verify_order_matches_key( $op_order_id, $clean_key ) ) {
						return $op_order_id;
					}
				}

				$perm_table = $wpdb->prefix . 'woocommerce_downloadable_product_permissions';
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verifies permission table existence safely.
				$perm_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $perm_table ) );
				if ( is_string( $perm_exists ) && $perm_table === $perm_exists ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only fallback lookup validated strictly against wc_get_order()->get_order_key().
					$perm_order_id = absint(
						$wpdb->get_var(
							$wpdb->prepare(
								"SELECT order_id FROM {$perm_table} WHERE order_key = %s AND order_id > 0 ORDER BY permission_id DESC LIMIT 1",
								$clean_key
							)
						)
					);
					if ( $perm_order_id > 0 && $this->verify_order_matches_key( $perm_order_id, $clean_key ) ) {
						return $perm_order_id;
					}
				}
			}

			return $resolved_id;
		} finally {
			$this->resolving_order_key = false;
		}
	}

	/**
	 * Verify candidate order ID via official `wc_get_order()` and strict order key equality.
	 *
	 * @param int    $order_id  Candidate order ID.
	 * @param string $order_key Expected order key.
	 */
	private function verify_order_matches_key( int $order_id, string $order_key ): bool {
		if ( $order_id <= 0 || '' === $order_key || ! function_exists( 'wc_get_order' ) ) {
			return false;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order || $order instanceof \WC_Order_Refund ) {
			return false;
		}

		$actual_key = (string) $order->get_order_key();
		if ( '' === $actual_key ) {
			return false;
		}

		return hash_equals( $actual_key, $order_key );
	}

	/**
	 * Normalize `downloads_remaining` on WooCommerce `woocommerce_customer_get_downloadable_products`.
	 *
	 * @param array<int, mixed> $downloads Available customer downloads array.
	 * @return array<int, mixed>
	 */
	public function normalize_downloadable_items( array $downloads ): array {
		foreach ( $downloads as $index => $item ) {
			if ( is_array( $item ) && array_key_exists( 'downloads_remaining', $item ) && null === $item['downloads_remaining'] ) {
				$downloads[ $index ]['downloads_remaining'] = '';
			}
		}

		return $downloads;
	}

	/**
	 * Normalize `downloads_remaining` on WooCommerce `woocommerce_get_item_downloads`.
	 *
	 * @param array<string, mixed> $files Order item downloadable files.
	 * @param mixed                $item  Order item instance.
	 * @param mixed                $order Order instance.
	 * @return array<string, mixed>
	 */
	public function normalize_order_item_downloads( array $files, $item = null, $order = null ): array {
		foreach ( $files as $key => $file ) {
			if ( is_array( $file ) && array_key_exists( 'downloads_remaining', $file ) && null === $file['downloads_remaining'] ) {
				$files[ $key ]['downloads_remaining'] = '';
			}
		}

		return $files;
	}

	/**
	 * Shared evaluator used by both `/my-account/downloads/` and `/my-account/view-order/{id}/`
	 * so both pages enforce the exact same WooCommerce ownership, order status, file availability,
	 * quota, and expiration rules.
	 *
	 * @param array<string, mixed> $download Download entry from WC CRUD (`wc_get_customer_available_downloads` or `$order->get_downloadable_items`).
	 * @param int                  $user_id  Current authenticated user ID.
	 * @param \WC_Order|null       $order    Optional preloaded order object.
	 * @param \WC_Product|null     $product  Optional preloaded product object.
	 * @param int|null             $now_ts   Optional timestamp override for deterministic tests.
	 * @return array<string, mixed>
	 */
	public static function evaluate_download_entry(
		array $download,
		int $user_id,
		?\WC_Order $order = null,
		?\WC_Product $product = null,
		?int $now_ts = null
	): array {
		$order_id = isset( $download['order_id'] )
			? absint( $download['order_id'] )
			: ( $order instanceof \WC_Order ? $order->get_id() : 0 );

		if ( ! $order instanceof \WC_Order && $order_id > 0 && function_exists( 'wc_get_order' ) ) {
			$fetched = wc_get_order( $order_id );
			if ( $fetched instanceof \WC_Order && ! ( $fetched instanceof \WC_Order_Refund ) ) {
				$order = $fetched;
			}
		}

		$is_owner        = true;
		$order_permitted = true;
		if ( $order instanceof \WC_Order ) {
			$can_manage      = function_exists( 'current_user_can' ) && current_user_can( 'manage_woocommerce' );
			$is_owner        = ( (int) $order->get_customer_id() === $user_id ) || $can_manage;
			$order_permitted = (bool) $order->is_download_permitted();
		} elseif ( $order_id > 0 && function_exists( 'wc_get_order' ) ) {
			$is_owner        = false;
			$order_permitted = false;
		}

		$product_id = isset( $download['product_id'] )
			? absint( $download['product_id'] )
			: ( $product instanceof \WC_Product ? $product->get_id() : 0 );

		if ( ! $product instanceof \WC_Product && $product_id > 0 && function_exists( 'wc_get_product' ) ) {
			$fetched_product = wc_get_product( $product_id );
			if ( $fetched_product instanceof \WC_Product ) {
				$product = $fetched_product;
			}
		}

		$download_id  = isset( $download['download_id'] ) ? trim( (string) $download['download_id'] ) : '';
		$file_enabled = true;
		if ( $product instanceof \WC_Product ) {
			if ( method_exists( $product, 'exists' ) && ! $product->exists() ) {
				$file_enabled = false;
			} elseif ( method_exists( $product, 'is_downloadable' ) && ! $product->is_downloadable() ) {
				$file_enabled = false;
			} elseif ( '' !== $download_id && method_exists( $product, 'has_file' ) ) {
				if ( ! $product->has_file( $download_id ) ) {
					$file_enabled = false;
				} elseif ( method_exists( $product, 'get_file' ) ) {
					$file_obj = $product->get_file( $download_id );
					if ( is_object( $file_obj ) && method_exists( $file_obj, 'get_enabled' ) && ! $file_obj->get_enabled() ) {
						$file_enabled = false;
					}
				}
			}
		}

		$download_url = isset( $download['download_url'] ) ? trim( (string) $download['download_url'] ) : '';
		$product_name = isset( $download['product_name'] ) ? trim( (string) $download['product_name'] ) : '';
		if ( '' === $product_name && $product instanceof \WC_Product ) {
			$product_name = trim( (string) $product->get_name() );
		}

		$file_name = isset( $download['download_name'] ) && '' !== trim( (string) $download['download_name'] )
			? trim( (string) $download['download_name'] )
			: ( '' !== $product_name ? $product_name : __( 'File Produk Digital', 'archondigital-client-portal' ) );

		$raw_remaining = $download['downloads_remaining'] ?? null;
		if ( null === $raw_remaining ) {
			$remaining_norm = '';
		} else {
			$remaining_norm = trim( (string) $raw_remaining );
		}

		$is_unlimited  = ( '' === $remaining_norm );
		$remaining_num = $is_unlimited ? null : max( 0, (int) $remaining_norm );
		$is_exhausted  = ( ! $is_unlimited && null !== $remaining_num && $remaining_num <= 0 );

		$now          = $now_ts ?? ( function_exists( 'current_time' ) ? (int) current_time( 'timestamp' ) : time() );
		$raw_expires  = $download['access_expires'] ?? null;
		$expires_ts   = self::parse_expiry_timestamp( $raw_expires );
		$is_expired   = false;
		if ( false !== $expires_ts ) {
			$is_date_only = ( '00:00:00' === gmdate( 'H:i:s', $expires_ts ) );
			$cutoff_ts    = $is_date_only ? strtotime( 'midnight', $now ) : $now;
			if ( false === $cutoff_ts ) {
				$cutoff_ts = $now;
			}
			$is_expired = ( $expires_ts < $cutoff_ts );
		}

		$is_permitted = (
			'' !== $download_url
			&& $is_owner
			&& $order_permitted
			&& $file_enabled
			&& ! $is_expired
			&& ! $is_exhausted
		);

		if ( $is_unlimited ) {
			$quota_label = __( 'Tidak Terbatas', 'archondigital-client-portal' );
		} elseif (
			$product instanceof \WC_Product
			&& method_exists( $product, 'get_download_limit' )
			&& (int) $product->get_download_limit() > 0
			&& null !== $remaining_num
			&& $remaining_num > 0
			&& $remaining_num <= (int) $product->get_download_limit()
		) {
			$quota_label = sprintf(
				/* translators: 1: remaining downloads, 2: total download limit */
				__( '%1$d dari %2$d tersisa', 'archondigital-client-portal' ),
				$remaining_num,
				(int) $product->get_download_limit()
			);
		} else {
			$quota_label = sprintf(
				/* translators: %d: remaining downloads */
				__( '%d tersisa', 'archondigital-client-portal' ),
				(int) $remaining_num
			);
		}

		$expiry_label = false !== $expires_ts
			? wp_date( 'd M Y', $expires_ts, new \DateTimeZone( 'UTC' ) )
			: __( 'Tidak Ada', 'archondigital-client-portal' );

		$order_ref = $order instanceof \WC_Order
			? '#' . $order->get_order_number()
			: ( $order_id > 0 ? '#' . $order_id : '—' );
		$order_url = $order instanceof \WC_Order ? (string) $order->get_view_order_url() : '';

		if ( '' !== $product_name && $product_name !== $file_name ) {
			$sub_label = $product_name;
		} elseif ( ! $is_permitted ) {
			$sub_label = __( 'Akses unduhan tidak aktif', 'archondigital-client-portal' );
		} else {
			$sub_label = __( 'Produk Digital WooCommerce', 'archondigital-client-portal' );
		}

		$status_reason = 'permitted';
		if ( ! $is_owner ) {
			$status_reason = 'unauthorized';
		} elseif ( ! $order_permitted ) {
			$status_reason = 'order_not_permitted';
		} elseif ( ! $file_enabled ) {
			$status_reason = 'file_unavailable';
		} elseif ( $is_expired ) {
			$status_reason = 'expired';
		} elseif ( $is_exhausted ) {
			$status_reason = 'exhausted';
		} elseif ( '' === $download_url ) {
			$status_reason = 'missing_url';
		}

		return array(
			'order_id'        => $order_id,
			'product_id'      => $product_id,
			'download_id'     => $download_id,
			'product_name'    => $product_name,
			'file_name'       => $file_name,
			'sub_label'       => $sub_label,
			'order_ref'       => $order_ref,
			'order_url'       => $order_url,
			'is_owner'        => $is_owner,
			'order_permitted' => $order_permitted,
			'file_enabled'    => $file_enabled,
			'is_unlimited'    => $is_unlimited,
			'remaining_num'   => $remaining_num,
			'is_exhausted'    => $is_exhausted,
			'expires_ts'      => $expires_ts,
			'is_expired'      => $is_expired,
			'is_permitted'    => $is_permitted,
			'status_reason'   => $status_reason,
			'quota_label'     => $quota_label,
			'expiry_label'    => $expiry_label,
			'download_url'    => $is_permitted ? $download_url : '',
		);
	}

	/**
	 * Parse WooCommerce `access_expires` value (null, empty string, DateTimeInterface, timestamp, or date string).
	 *
	 * @param mixed $raw_expires Raw expiration value.
	 * @return int|false
	 */
	private static function parse_expiry_timestamp( $raw_expires ) {
		if ( null === $raw_expires || '' === $raw_expires ) {
			return false;
		}

		if ( $raw_expires instanceof \DateTimeInterface ) {
			return $raw_expires->getTimestamp();
		}

		if ( is_int( $raw_expires ) || ( is_string( $raw_expires ) && ctype_digit( trim( $raw_expires ) ) ) ) {
			$ts = (int) $raw_expires;
			return $ts > 0 ? $ts : false;
		}

		$trimmed = trim( (string) $raw_expires );
		if ( '' === $trimmed || '0000-00-00' === substr( $trimmed, 0, 10 ) ) {
			return false;
		}

		$parsed = strtotime( $trimmed );
		return false !== $parsed ? (int) $parsed : false;
	}
}
