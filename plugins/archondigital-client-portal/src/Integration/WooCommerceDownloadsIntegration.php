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
	 * Register official WooCommerce data store, permission list, customer downloads,
	 * and HPOS download handler hooks.
	 *
	 * Registered unconditionally on plugin boot so alphabetical plugin load order
	 * (`archondigital-client-portal` before `woocommerce`) never skips hook wiring.
	 */
	public function register(): void {
		add_filter( 'woocommerce_data_stores', array( $this, 'filter_data_stores' ), 20, 1 );
		add_filter( 'woocommerce_customer-download_data_store', array( $this, 'filter_customer_download_data_store' ), 20, 1 );
		add_filter( 'woocommerce_permission_list', array( $this, 'filter_permission_list' ), 20, 2 );
		add_filter( 'woocommerce_customer_available_downloads', array( $this, 'filter_customer_available_downloads' ), 20, 2 );
		add_filter( 'woocommerce_customer_get_downloadable_products', array( $this, 'normalize_downloadable_items' ), 20, 1 );
		add_filter( 'woocommerce_get_item_downloads', array( $this, 'normalize_order_item_downloads' ), 20, 3 );
		add_filter( 'woocommerce_product_get_downloads', array( $this, 'filter_product_downloads' ), 20, 2 );
		add_filter( 'woocommerce_product_variation_get_downloads', array( $this, 'filter_product_downloads' ), 20, 2 );
		add_filter( 'woocommerce_get_order_id_by_order_key', array( $this, 'resolve_hpos_order_id_by_order_key' ), 10, 2 );
		add_action( 'init', array( $this, 'prepare_hpos_download_request' ), 9 );
	}

	/**
	 * Register `CustomerDownloadDataStore` inside `woocommerce_data_stores` registry.
	 *
	 * @param mixed $stores Registered WooCommerce data stores map.
	 * @return mixed
	 */
	public function filter_data_stores( $stores ) {
		if ( ! is_array( $stores ) || ! class_exists( 'WC_Customer_Download_Data_Store' ) ) {
			return $stores;
		}

		if ( ! isset( $stores['customer-download'] ) || 'WC_Customer_Download_Data_Store' === $stores['customer-download'] ) {
			$stores['customer-download'] = CustomerDownloadDataStore::class;
		}

		return $stores;
	}

	/**
	 * Swap the default WC customer-download data store with the NULL-safe & HPOS-safe subclass.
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
	 * Ensure `wc_get_customer_download_permissions()` includes active customer rows
	 * whose `downloads_remaining` column is SQL `NULL` (unlimited), normalized in memory,
	 * without triggering MySQL 8 `NO_ZERO_DATE` errors.
	 *
	 * @param mixed $permissions Existing permissions list.
	 * @param mixed $customer_id Authenticated customer ID.
	 * @return array<int, object>
	 */
	public function filter_permission_list( $permissions, $customer_id = 0 ): array {
		$list      = is_array( $permissions ) ? $permissions : array();
		$known_ids = array();

		foreach ( $list as $perm ) {
			if ( ! is_object( $perm ) ) {
				continue;
			}
			CustomerDownloadDataStore::normalize_permission_row( $perm );
			if ( property_exists( $perm, 'permission_id' ) ) {
				$known_ids[ absint( $perm->permission_id ) ] = true;
			}
		}

		global $wpdb;
		$uid = absint( $customer_id );
		if ( $uid <= 0 || ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return $list;
		}

		$table = $wpdb->prefix . 'woocommerce_downloadable_product_permissions';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only supplement avoiding MySQL 8 NO_ZERO_DATE and SQL NULL exclusion.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT *
				FROM {$table} AS permissions
				WHERE permissions.user_id = %d
					AND permissions.order_id > 0
				ORDER BY permissions.order_id ASC, permissions.product_id ASC, permissions.permission_id ASC",
				$uid
			)
		);

		if ( ! is_array( $rows ) || empty( $rows ) ) {
			return $list;
		}

		$now = function_exists( 'current_time' ) ? (int) current_time( 'timestamp' ) : time();

		foreach ( $rows as $row ) {
			if ( ! is_object( $row ) ) {
				continue;
			}

			$perm_id = property_exists( $row, 'permission_id' ) ? absint( $row->permission_id ) : 0;
			if ( $perm_id > 0 && isset( $known_ids[ $perm_id ] ) ) {
				continue;
			}

			if ( ! CustomerDownloadDataStore::is_permission_row_active( $row, $now ) ) {
				continue;
			}

			CustomerDownloadDataStore::normalize_permission_row( $row );

			if ( $perm_id > 0 ) {
				$known_ids[ $perm_id ] = true;
			}
			$list[] = $row;
		}

		return $list;
	}

	/**
	 * Reconcile `wc_get_customer_available_downloads()` directly against WooCommerce
	 * HPOS orders, products, and `wp_woocommerce_downloadable_product_permissions`.
	 *
	 * @param mixed $downloads   Available downloads computed by WC core.
	 * @param mixed $customer_id Authenticated customer ID.
	 * @return array<int, array<string, mixed>>
	 */
	public function filter_customer_available_downloads( $downloads, $customer_id = 0 ): array {
		$existing = is_array( $downloads ) ? $downloads : array();
		$uid      = absint( $customer_id );

		if ( $uid <= 0 && function_exists( 'get_current_user_id' ) ) {
			$uid = absint( get_current_user_id() );
		}

		return self::get_verified_customer_downloads( $uid, $existing );
	}

	/**
	 * Before `WC_Download_Handler::download_product()` runs on `init` priority 10,
	 * handle two verified HPOS/encoding edge cases without bypassing any WC validation:
	 * 1) If `uid` is present and `wc_get_order_id_by_order_key( $order_key )` fails under HPOS
	 *    (`shop_order_placehold`), verify `uid` against the HPOS order's billing email hash via
	 *    `hash_equals()`, confirm active permission + permitted order + product file, and populate
	 *    `$_GET['email']` for `WC_Download_Handler` to execute its full native validation & delivery.
	 * 2) If `email` was double-URL-encoded (`%2540` -> `%40`), decode once cleanly when valid.
	 */
	public function prepare_hpos_download_request(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Official WooCommerce download bearer token request validated strictly below.
		if ( ! isset( $_GET['download_file'], $_GET['order'], $_GET['key'] ) ) {
			return;
		}

		if ( ! isset( $_GET['uid'] ) && ! isset( $_GET['email'] ) ) {
			return;
		}

		if ( isset( $_GET['email'] ) && ! isset( $_GET['uid'] ) ) {
			$raw_email = trim( (string) wp_unslash( (string) $_GET['email'] ) );
			if ( '' !== $raw_email && false !== strpos( $raw_email, '%' ) ) {
				$decoded = trim( rawurldecode( $raw_email ) );
				if ( '' !== $decoded && function_exists( 'is_email' ) && is_email( sanitize_email( $decoded ) ) ) {
					$clean_email       = sanitize_email( $decoded );
					$_GET['email']     = $clean_email;
					$_REQUEST['email'] = $clean_email;
				}
			}
			return;
		}

		if ( ! isset( $_GET['uid'] ) ) {
			return;
		}

		$product_id  = absint( wp_unslash( (string) $_GET['download_file'] ) );
		$order_key   = trim( sanitize_text_field( wp_unslash( (string) $_GET['order'] ) ) );
		$download_id = trim( sanitize_text_field( wp_unslash( (string) $_GET['key'] ) ) );
		$raw_uid     = trim( sanitize_text_field( wp_unslash( (string) $_GET['uid'] ) ) );

		if ( $product_id <= 0 || '' === $order_key || '' === $download_id || '' === $raw_uid ) {
			return;
		}

		if ( ! function_exists( 'wc_get_order' ) || ! function_exists( 'wc_get_product' ) ) {
			return;
		}

		// If core `wc_get_order_id_by_order_key()` already resolves a valid matching order, let WC proceed directly.
		$core_order_id = function_exists( 'wc_get_order_id_by_order_key' )
			? absint( wc_get_order_id_by_order_key( $order_key ) )
			: 0;
		if ( $core_order_id > 0 && $this->verify_order_matches_key( $core_order_id, $order_key ) ) {
			return;
		}

		$resolved_id = $this->resolve_hpos_order_id_by_order_key( 0, $order_key );
		if ( $resolved_id <= 0 ) {
			return;
		}

		$order = wc_get_order( $resolved_id );
		if ( ! $order instanceof \WC_Order || $order instanceof \WC_Order_Refund ) {
			return;
		}

		if ( ! $order->is_download_permitted() ) {
			return;
		}

		$billing_email = trim( (string) $order->get_billing_email() );
		if ( '' === $billing_email ) {
			return;
		}

		$expected_hash = function_exists( 'hash' ) ? hash( 'sha256', $billing_email ) : sha1( $billing_email );
		if ( ! is_string( $expected_hash ) || '' === $expected_hash || ! hash_equals( $expected_hash, $raw_uid ) ) {
			return;
		}

		$product = wc_get_product( $product_id );
		if (
			! $product instanceof \WC_Product
			|| ( method_exists( $product, 'exists' ) && ! $product->exists() )
			|| ( method_exists( $product, 'is_downloadable' ) && ! $product->is_downloadable() )
			|| ! $product->has_file( $download_id )
		) {
			return;
		}

		$file_obj = $product->get_file( $download_id );
		if ( ! self::is_download_file_enabled( $file_obj ) ) {
			return;
		}

		global $wpdb;
		if ( ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return;
		}

		$table = $wpdb->prefix . 'woocommerce_downloadable_product_permissions';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verified permission lookup matching billing email & order_key before delegating to WC_Download_Handler.
		$perm_row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT *
				FROM {$table}
				WHERE TRIM(order_key) = %s
					AND product_id = %d
					AND TRIM(download_id) = %s
					AND LOWER(TRIM(user_email)) = LOWER(%s)
				ORDER BY downloads_remaining DESC, permission_id ASC
				LIMIT 1",
				$order_key,
				$product_id,
				$download_id,
				$billing_email
			)
		);

		if ( ! is_object( $perm_row ) || ! CustomerDownloadDataStore::is_permission_row_active( $perm_row ) ) {
			return;
		}

		$perm_email = property_exists( $perm_row, 'user_email' )
			? sanitize_email( trim( (string) $perm_row->user_email ) )
			: sanitize_email( $billing_email );

		if ( '' === $perm_email ) {
			return;
		}

		unset( $_GET['uid'], $_REQUEST['uid'] );
		$_GET['email']     = $perm_email;
		$_REQUEST['email'] = $perm_email;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Re-entrancy guard for order key lookup fallback.
	 *
	 * @var bool
	 */
	private bool $resolving_order_key = false;

	/**
	 * Resolve HPOS order ID (`shop_order_placehold`) for an `order_key` via WC CRUD,
	 * `wc_order_operational_data`, or `woocommerce_downloadable_product_permissions`,
	 * strictly verified with `wc_get_order()` and `hash_equals()`.
	 *
	 * @param mixed $order_id  Resolved order ID from WooCommerce core.
	 * @param mixed $order_key Order key string.
	 */
	public function resolve_hpos_order_id_by_order_key( $order_id, $order_key = '' ): int {
		$resolved_id = absint( $order_id );
		$clean_key   = trim( (string) $order_key );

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
								"SELECT order_id FROM {$op_table} WHERE TRIM(order_key) = %s LIMIT 1",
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
								"SELECT order_id FROM {$perm_table} WHERE TRIM(order_key) = %s AND order_id > 0 ORDER BY permission_id DESC LIMIT 1",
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
	 * @param mixed $downloads Available customer downloads array.
	 * @return array<int, mixed>
	 */
	public function normalize_downloadable_items( $downloads ): array {
		if ( ! is_array( $downloads ) ) {
			return array();
		}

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
	 * @param mixed $files Order item downloadable files.
	 * @param mixed $item  Order item instance.
	 * @param mixed $order Order instance.
	 * @return array<string|int, mixed>
	 */
	public function normalize_order_item_downloads( $files, $item = null, $order = null ): array {
		if ( ! is_array( $files ) ) {
			return array();
		}

		foreach ( $files as $key => $file ) {
			if ( is_array( $file ) && array_key_exists( 'downloads_remaining', $file ) && null === $file['downloads_remaining'] ) {
				$files[ $key ]['downloads_remaining'] = '';
			}
		}

		return $files;
	}

	/**
	 * Ensure `WC_Product_Download` items belonging to verified local WordPress upload paths
	 * (or explicitly approved WooCommerce download directories) are enabled when read for
	 * customer display or `WC_Download_Handler` delivery, without permitting unsafe external
	 * URLs, executables, or path-traversal targets.
	 *
	 * @param mixed $downloads Product download objects keyed by download ID.
	 * @param mixed $product   Product object.
	 * @return mixed
	 */
	public function filter_product_downloads( $downloads, $product = null ) {
		if ( ! is_array( $downloads ) ) {
			return $downloads;
		}

		foreach ( $downloads as $download ) {
			if ( is_object( $download ) ) {
				self::is_download_file_enabled( $download );
			}
		}

		return $downloads;
	}

	/**
	 * Check whether a `WC_Product_Download` object is enabled, safely re-enabling it in memory
	 * ONLY if it passes strict path-traversal, filetype, and site upload/ApprovedDirectories checks.
	 *
	 * @param mixed $download `WC_Product_Download` instance or stub object.
	 */
	public static function is_download_file_enabled( $download ): bool {
		if ( ! is_object( $download ) ) {
			return false;
		}

		if ( ! method_exists( $download, 'get_enabled' ) || $download->get_enabled() ) {
			return true;
		}

		if ( ! self::can_safely_enable_download( $download ) ) {
			return false;
		}

		if ( method_exists( $download, 'set_enabled' ) ) {
			$download->set_enabled( true );
		}

		return true;
	}

	/**
	 * Strictly validate a disabled `WC_Product_Download` before allowing in-memory activation.
	 *
	 * Blocks control chars, path traversal (`..`), disallowed schemes, dangerous/executable
	 * filetypes, and arbitrary local paths outside `wp_upload_dir()['basedir']`.
	 *
	 * @param object $download `WC_Product_Download` instance or stub object.
	 */
	public static function can_safely_enable_download( object $download ): bool {
		if ( ! method_exists( $download, 'get_file' ) ) {
			return false;
		}

		$raw_file = trim( (string) $download->get_file() );
		if ( '' === $raw_file || 1 === preg_match( '/[\x00-\x1F\x7F]/', $raw_file ) ) {
			return false;
		}

		// Decode percent-encoding repeatedly (up to 3 passes) to catch obfuscated `..` segments or schemes.
		$decoded = $raw_file;
		for ( $i = 0; $i < 3; $i++ ) {
			$next = rawurldecode( $decoded );
			if ( $next === $decoded ) {
				break;
			}
			$decoded = $next;
			if ( 1 === preg_match( '/[\x00-\x1F\x7F]/', $decoded ) ) {
				return false;
			}
		}

		$normalized_check = str_replace( '\\', '/', $decoded );
		if ( 1 === preg_match( '/(?:^|\/)\.\.(?:\/|$)/', $normalized_check ) ) {
			return false;
		}

		// Reject disallowed URI schemes (allow only http/https URLs, relative paths, or Windows drive paths).
		$scheme = '';
		if ( 1 === preg_match( '/^([a-z][a-z0-9+.-]*):/i', $raw_file, $scheme_match ) ) {
			$candidate_scheme = strtolower( $scheme_match[1] );
			$is_windows_drive = ( 1 === strlen( $candidate_scheme ) && 1 === preg_match( '/^[a-z]:[\/\\\\]/i', $raw_file ) );
			if ( ! $is_windows_drive ) {
				if ( ! in_array( $candidate_scheme, array( 'http', 'https' ), true ) ) {
					return false;
				}
				$scheme = $candidate_scheme;
			}
		}

		$parse_url_fn = function_exists( 'wp_parse_url' ) ? 'wp_parse_url' : 'parse_url';
		$parsed_url   = ( '' !== $scheme || 0 === strpos( $raw_file, '//' ) ) ? $parse_url_fn( $raw_file ) : false;
		$path_for_ext = is_array( $parsed_url ) && isset( $parsed_url['path'] )
			? (string) $parsed_url['path']
			: (string) strtok( $raw_file, '?#' );

		$ext = strtolower( (string) pathinfo( $path_for_ext, PATHINFO_EXTENSION ) );
		$blocked_extensions = array(
			'php',
			'phtml',
			'php3',
			'php4',
			'php5',
			'php7',
			'php8',
			'phar',
			'pht',
			'pgif',
			'shtml',
			'inc',
			'htaccess',
			'htpasswd',
			'ini',
			'env',
			'sql',
			'sh',
			'bash',
			'bat',
			'cmd',
			'com',
			'exe',
			'msi',
			'ps1',
			'vbs',
			'cgi',
			'pl',
			'py',
			'rb',
			'jsp',
			'asp',
			'aspx',
		);

		if ( '' === $ext || in_array( $ext, $blocked_extensions, true ) ) {
			return false;
		}

		if ( method_exists( $download, 'is_allowed_filetype' ) && ! $download->is_allowed_filetype() ) {
			return false;
		}

		// 1) Respect WooCommerce's Approved Download Directories registry when it explicitly permits the path.
		if (
			class_exists( '\Automattic\WooCommerce\Internal\ProductDownloads\ApprovedDirectories\Register' )
			&& function_exists( 'wc_get_container' )
		) {
			try {
				$register = wc_get_container()->get( \Automattic\WooCommerce\Internal\ProductDownloads\ApprovedDirectories\Register::class );
				if ( is_object( $register ) ) {
					if ( method_exists( $register, 'get_mode' ) && 'disabled' === (string) $register->get_mode() ) {
						return true;
					}
					if ( method_exists( $register, 'is_valid_path' ) && $register->is_valid_path( $raw_file ) ) {
						return true;
					}
				}
			} catch ( \Throwable $e ) {
				// Fall through to strict WordPress uploads confinement check below.
			}
		}

		// 2) Verify strict confinement inside the active WordPress site's uploads directory.
		$uploads = function_exists( 'wp_upload_dir' ) ? wp_upload_dir( null, false ) : array();
		if ( ! is_array( $uploads ) ) {
			return false;
		}

		$basedir = self::normalize_fs_path( (string) ( $uploads['basedir'] ?? '' ) );
		$baseurl = trim( (string) ( $uploads['baseurl'] ?? '' ) );

		// Local filesystem path (non-URL): must resolve strictly inside `wp_upload_dir()['basedir']`.
		if ( '' === $scheme && 0 !== strpos( $raw_file, '//' ) && 0 !== strpos( $raw_file, '/' ) ) {
			return self::is_existing_file_inside_basedir( $raw_file, $basedir );
		}

		// Root-relative `/...` could be either a Linux filesystem path or a site-relative URL path.
		if ( '' === $scheme && 0 === strpos( $raw_file, '/' ) && 0 !== strpos( $raw_file, '//' ) ) {
			if ( self::is_existing_file_inside_basedir( $raw_file, $basedir ) ) {
				return true;
			}
		}

		if ( '' === $baseurl ) {
			return false;
		}

		$base_parts = $parse_url_fn( $baseurl );
		if ( ! is_array( $base_parts ) || empty( $base_parts['path'] ) ) {
			return false;
		}

		$file_parts = is_array( $parsed_url ) ? $parsed_url : $parse_url_fn( $raw_file );
		if ( ! is_array( $file_parts ) || empty( $file_parts['path'] ) ) {
			return false;
		}

		if ( ! empty( $file_parts['host'] ) ) {
			$allowed_hosts = array();
			foreach (
				array(
					$baseurl,
					function_exists( 'home_url' ) ? (string) home_url( '/' ) : '',
					function_exists( 'site_url' ) ? (string) site_url( '/' ) : '',
				) as $candidate_url
			) {
				$host = '' !== $candidate_url ? (string) $parse_url_fn( $candidate_url, PHP_URL_HOST ) : '';
				if ( '' !== $host ) {
					$allowed_hosts[] = strtolower( $host );
				}
			}

			$file_host = strtolower( (string) $file_parts['host'] );
			if ( empty( $allowed_hosts ) || ! in_array( $file_host, $allowed_hosts, true ) ) {
				return false;
			}
		}

		$base_url_path = rtrim( self::normalize_fs_path( (string) $base_parts['path'] ), '/' );
		$file_url_path = self::normalize_fs_path( rawurldecode( (string) $file_parts['path'] ) );

		if ( '' === $base_url_path || 0 !== strpos( $file_url_path, $base_url_path . '/' ) ) {
			return false;
		}

		$relative = ltrim( substr( $file_url_path, strlen( $base_url_path ) ), '/' );
		if ( '' === $relative || 1 === preg_match( '/(?:^|\/)\.\.(?:\/|$)/', $relative ) ) {
			return false;
		}

		// When `wp_upload_dir()['basedir']` exists on disk, confirm realpath confinement & readable file.
		if ( '' !== $basedir && is_dir( $basedir ) ) {
			return self::is_existing_file_inside_basedir( $basedir . '/' . $relative, $basedir );
		}

		return true;
	}

	/**
	 * Normalize path separators and trim trailing slashes for directory boundary checks.
	 *
	 * @param string $path Raw filesystem or URL path.
	 */
	private static function normalize_fs_path( string $path ): string {
		$normalized = str_replace( '\\', '/', trim( $path ) );
		$normalized = (string) preg_replace( '#/+#', '/', $normalized );
		return rtrim( $normalized, '/' );
	}

	/**
	 * Verify via `realpath()` that `$candidate_path` is an existing readable regular file
	 * strictly inside `$basedir` (with directory separator boundary check).
	 *
	 * @param string $candidate_path Target file path.
	 * @param string $basedir        Normalized base directory path.
	 */
	private static function is_existing_file_inside_basedir( string $candidate_path, string $basedir ): bool {
		if ( '' === $candidate_path || '' === $basedir || ! is_dir( $basedir ) ) {
			return false;
		}

		$real_base_raw = realpath( $basedir );
		$real_file_raw = realpath( $candidate_path );
		if ( false === $real_base_raw || false === $real_file_raw ) {
			return false;
		}

		$real_base = self::normalize_fs_path( $real_base_raw );
		$real_file = self::normalize_fs_path( $real_file_raw );

		if ( '' === $real_base || '' === $real_file ) {
			return false;
		}

		$prefix = $real_base . '/';
		$inside = ( '\\' === DIRECTORY_SEPARATOR )
			? ( 0 === stripos( $real_file, $prefix ) )
			: ( 0 === strpos( $real_file, $prefix ) );

		return $inside && is_file( $real_file_raw ) && is_readable( $real_file_raw );
	}

	/**
	 * Return all verified WooCommerce downloadable items for `$customer_id`,
	 * reconciling `existing_downloads` with active rows in `wp_woocommerce_downloadable_product_permissions`
	 * strictly validated through `wc_get_order()`, `wc_get_product()`, ownership, quota, and expiry rules.
	 *
	 * @param int                   $customer_id        Authenticated WordPress customer ID.
	 * @param array<int, mixed>     $existing_downloads Existing array from `wc_get_customer_available_downloads()`.
	 * @param int|null              $now_ts             Optional timestamp override for deterministic tests.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_verified_customer_downloads(
		int $customer_id,
		array $existing_downloads = array(),
		?int $now_ts = null
	): array {
		$resolved = array();
		$seen     = array();

		foreach ( $existing_downloads as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			if ( array_key_exists( 'downloads_remaining', $entry ) && null === $entry['downloads_remaining'] ) {
				$entry['downloads_remaining'] = '';
			}

			$oid = isset( $entry['order_id'] ) ? absint( $entry['order_id'] ) : 0;
			$pid = isset( $entry['product_id'] ) ? absint( $entry['product_id'] ) : 0;
			$did = isset( $entry['download_id'] ) ? trim( (string) $entry['download_id'] ) : '';
			if ( $oid > 0 && $pid > 0 && '' !== $did ) {
				$seen[ $oid . '|' . $pid . '|' . $did ] = true;
			}

			$resolved[] = $entry;
		}

		global $wpdb;
		if ( $customer_id <= 0 || ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return $resolved;
		}

		$user_email = '';
		if ( function_exists( 'get_userdata' ) ) {
			$user_obj = get_userdata( $customer_id );
			if ( is_object( $user_obj ) && isset( $user_obj->user_email ) ) {
				$user_email = trim( sanitize_email( (string) $user_obj->user_email ) );
			}
		}

		$table = $wpdb->prefix . 'woocommerce_downloadable_product_permissions';

		if ( '' !== $user_email ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verified ownership & order permission check enforced via wc_get_order() below.
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT *
					FROM {$table}
					WHERE order_id > 0
						AND ( user_id = %d OR LOWER(TRIM(user_email)) = LOWER(%s) )
					ORDER BY order_id ASC, product_id ASC, permission_id ASC",
					$customer_id,
					$user_email
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT *
					FROM {$table}
					WHERE order_id > 0
						AND user_id = %d
					ORDER BY order_id ASC, product_id ASC, permission_id ASC",
					$customer_id
				)
			);
		}

		if ( ! is_array( $rows ) || empty( $rows ) ) {
			return $resolved;
		}

		$now          = $now_ts ?? ( function_exists( 'current_time' ) ? (int) current_time( 'timestamp' ) : time() );
		$order_cache  = array();
		$order_dl_map = array();
		$prod_cache   = array();

		foreach ( $rows as $row ) {
			if ( ! CustomerDownloadDataStore::is_permission_row_active( $row, $now ) ) {
				continue;
			}

			$order_id    = absint( $row->order_id );
			$product_id  = property_exists( $row, 'product_id' ) ? absint( $row->product_id ) : 0;
			$download_id = property_exists( $row, 'download_id' ) ? trim( (string) $row->download_id ) : '';

			if ( $order_id <= 0 || $product_id <= 0 || '' === $download_id ) {
				continue;
			}

			$seen_key = $order_id . '|' . $product_id . '|' . $download_id;
			if ( isset( $seen[ $seen_key ] ) ) {
				continue;
			}

			if ( ! array_key_exists( $order_id, $order_cache ) ) {
				$fetched                  = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
				$order_cache[ $order_id ] = ( $fetched instanceof \WC_Order && ! ( $fetched instanceof \WC_Order_Refund ) ) ? $fetched : null;
			}

			$order = $order_cache[ $order_id ];
			if ( ! $order instanceof \WC_Order ) {
				continue;
			}

			// Enforce strict customer ownership and WooCommerce order download permission.
			if ( (int) $order->get_customer_id() !== $customer_id || ! $order->is_download_permitted() ) {
				continue;
			}

			if ( self::is_product_fully_refunded_in_order( $order, $product_id ) ) {
				continue;
			}

			if ( ! array_key_exists( $product_id, $prod_cache ) ) {
				$fetched_prod              = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
				$prod_cache[ $product_id ] = $fetched_prod instanceof \WC_Product ? $fetched_prod : null;
			}

			$product = $prod_cache[ $product_id ];
			if (
				! $product instanceof \WC_Product
				|| ( method_exists( $product, 'exists' ) && ! $product->exists() )
				|| ( method_exists( $product, 'is_downloadable' ) && ! $product->is_downloadable() )
				|| ! $product->has_file( $download_id )
			) {
				continue;
			}

			$download_file = $product->get_file( $download_id );
			if ( ! self::is_download_file_enabled( $download_file ) ) {
				continue;
			}

			// Prefer official download_url generated by `$order->get_downloadable_items()` for exact parity.
			if ( ! array_key_exists( $order_id, $order_dl_map ) ) {
				$map = array();
				if ( method_exists( $order, 'get_downloadable_items' ) ) {
					foreach ( (array) $order->get_downloadable_items() as $item_dl ) {
						if ( ! is_array( $item_dl ) ) {
							continue;
						}
						$i_pid = isset( $item_dl['product_id'] ) ? absint( $item_dl['product_id'] ) : 0;
						$i_did = isset( $item_dl['download_id'] ) ? trim( (string) $item_dl['download_id'] ) : '';
						if ( $i_pid > 0 && '' !== $i_did && ! empty( $item_dl['download_url'] ) ) {
							$map[ $i_pid . '|' . $i_did ] = (string) $item_dl['download_url'];
						}
					}
				}
				$order_dl_map[ $order_id ] = $map;
			}

			$order_key = property_exists( $row, 'order_key' ) && '' !== trim( (string) $row->order_key )
				? trim( (string) $row->order_key )
				: (string) $order->get_order_key();

			$perm_email = property_exists( $row, 'user_email' ) && '' !== trim( (string) $row->user_email )
				? sanitize_email( trim( (string) $row->user_email ) )
				: sanitize_email( (string) $order->get_billing_email() );

			$official_url = $order_dl_map[ $order_id ][ $product_id . '|' . $download_id ] ?? '';
			if ( '' === $official_url && '' !== $order_key && '' !== $perm_email ) {
				$base_url     = function_exists( 'home_url' ) ? home_url( '/' ) : '/';
				$official_url = add_query_arg(
					array(
						'download_file' => $product->get_id(),
						'order'         => $order_key,
						'email'         => $perm_email,
						'key'           => $download_id,
					),
					$base_url
				);
			}

			if ( '' === $official_url ) {
				continue;
			}

			CustomerDownloadDataStore::normalize_permission_row( $row );

			$raw_file_name = method_exists( $download_file, 'get_name' )
				? (string) $download_file->get_name()
				: ( isset( $download_file['name'] ) ? (string) $download_file['name'] : '' );
			$raw_file_path = method_exists( $download_file, 'get_file' )
				? (string) $download_file->get_file()
				: ( isset( $download_file['file'] ) ? (string) $download_file['file'] : '' );

			$download_name = function_exists( 'apply_filters' )
				? (string) apply_filters( 'woocommerce_downloadable_product_name', $raw_file_name, $product, $download_id, 0 )
				: $raw_file_name;

			$seen[ $seen_key ] = true;
			$resolved[]        = array(
				'download_url'        => $official_url,
				'product_id'          => $product->get_id(),
				'product_name'        => $product->get_name(),
				'product_url'         => $product->is_visible() ? $product->get_permalink() : '',
				'download_id'         => $download_id,
				'download_name'       => $download_name,
				'order_id'            => $order->get_id(),
				'order_key'           => $order_key,
				'downloads_remaining' => property_exists( $row, 'downloads_remaining' ) ? (string) $row->downloads_remaining : '',
				'access_expires'      => property_exists( $row, 'access_expires' ) ? $row->access_expires : null,
				'file'                => array(
					'name' => $raw_file_name,
					'file' => $raw_file_path,
				),
			);
		}

		return $resolved;
	}

	/**
	 * Determine whether all order items matching `$product_id` have been completely refunded.
	 *
	 * @param \WC_Order $order      Order object.
	 * @param int       $product_id Product or variation ID.
	 */
	private static function is_product_fully_refunded_in_order( \WC_Order $order, int $product_id ): bool {
		if ( ! method_exists( $order, 'get_items' ) ) {
			return false;
		}

		$items = $order->get_items();
		if ( empty( $items ) ) {
			return false;
		}

		$found_matching = false;
		$has_unrefunded = false;

		foreach ( $items as $item ) {
			if ( ! is_object( $item ) ) {
				continue;
			}
			$item_pid = method_exists( $item, 'get_product_id' ) ? (int) $item->get_product_id() : 0;
			$item_vid = method_exists( $item, 'get_variation_id' ) ? (int) $item->get_variation_id() : 0;
			if ( $product_id !== $item_pid && $product_id !== $item_vid ) {
				continue;
			}

			$found_matching = true;
			$qty            = method_exists( $item, 'get_quantity' ) ? (int) $item->get_quantity() : 1;
			$refunded       = method_exists( $order, 'get_qty_refunded_for_item' ) && method_exists( $item, 'get_id' )
				? abs( (int) $order->get_qty_refunded_for_item( $item->get_id() ) )
				: 0;

			if ( $qty > $refunded ) {
				$has_unrefunded = true;
				break;
			}
		}

		return $found_matching && ! $has_unrefunded;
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
					if ( ! self::is_download_file_enabled( $file_obj ) ) {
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

		$now         = $now_ts ?? ( function_exists( 'current_time' ) ? (int) current_time( 'timestamp' ) : time() );
		$raw_expires = $download['access_expires'] ?? null;
		$expires_ts  = CustomerDownloadDataStore::parse_expiry_timestamp( $raw_expires );
		$is_expired  = false;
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
}
