<?php
/**
 * Unit & integration tests for WooCommerce Digital Downloads HPOS & SQL NULL permission consistency.
 *
 * Compatible with PHPUnit when available and executable standalone via PHP CLI:
 *   php plugins/archondigital-client-portal/tests/Unit/WooCommerceDownloadsIntegrationTest.php
 *
 * @package ArchonDigital\ClientPortal\Tests\Unit
 */

declare(strict_types=1);

namespace {
	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );
	}

	$GLOBALS['ad_dl_test_filters']        = $GLOBALS['ad_dl_test_filters'] ?? array();
	$GLOBALS['ad_dl_test_actions']        = $GLOBALS['ad_dl_test_actions'] ?? array();
	$GLOBALS['ad_dl_test_orders']         = $GLOBALS['ad_dl_test_orders'] ?? array();
	$GLOBALS['ad_dl_test_orders_by_key']  = $GLOBALS['ad_dl_test_orders_by_key'] ?? array();
	$GLOBALS['ad_dl_test_core_key_map']   = $GLOBALS['ad_dl_test_core_key_map'] ?? array();
	$GLOBALS['ad_dl_test_products']       = $GLOBALS['ad_dl_test_products'] ?? array();
	$GLOBALS['ad_dl_test_permissions']    = $GLOBALS['ad_dl_test_permissions'] ?? array();
	$GLOBALS['ad_dl_test_users']          = $GLOBALS['ad_dl_test_users'] ?? array();
	$GLOBALS['ad_dl_test_caps']           = $GLOBALS['ad_dl_test_caps'] ?? array();
	$GLOBALS['ad_dl_test_tables']         = $GLOBALS['ad_dl_test_tables'] ?? array(
		'wp_wc_order_operational_data',
		'wp_woocommerce_downloadable_product_permissions',
	);
	$GLOBALS['ad_dl_test_now']            = $GLOBALS['ad_dl_test_now'] ?? 1796000000;

	if ( ! class_exists( 'WooCommerce' ) ) {
		class WooCommerce {}
	}

	if ( ! class_exists( 'WC_Order_Refund' ) ) {
		class WC_Order_Refund {}
	}

	if ( ! class_exists( 'WC_Order' ) ) {
		class WC_Order {
			private int $id;
			private string $order_key;
			private int $customer_id;
			private string $billing_email;
			private string $status;
			private string $order_number;

			public function __construct(
				int $id,
				string $order_key,
				int $customer_id,
				string $billing_email,
				string $status = 'completed',
				string $order_number = ''
			) {
				$this->id            = $id;
				$this->order_key     = $order_key;
				$this->customer_id   = $customer_id;
				$this->billing_email = $billing_email;
				$this->status        = $status;
				$this->order_number  = '' !== $order_number ? $order_number : (string) $id;
			}

			public function get_id(): int {
				return $this->id;
			}

			public function get_order_key(): string {
				return $this->order_key;
			}

			public function get_customer_id(): int {
				return $this->customer_id;
			}

			public function get_billing_email(): string {
				return $this->billing_email;
			}

			public function get_order_number(): string {
				return $this->order_number;
			}

			public function get_view_order_url(): string {
				return 'https://example.test/my-account/view-order/' . $this->id . '/';
			}

			public function is_download_permitted(): bool {
				return in_array( $this->status, array( 'completed', 'processing' ), true );
			}

			public function get_items(): array {
				return array();
			}

			public function get_downloadable_items(): array {
				if ( ! $this->is_download_permitted() ) {
					return array();
				}
				$items = array();
				foreach ( $GLOBALS['ad_dl_test_permissions'] as $perm ) {
					if ( (int) $perm->order_id !== $this->id ) {
						continue;
					}
					$product = wc_get_product( $perm->product_id );
					if ( ! $product ) {
						continue;
					}
					$uid = hash( 'sha256', $this->billing_email );
					$items[] = array(
						'download_url'        => 'https://example.test/?download_file=' . $perm->product_id . '&order=' . $this->order_key . '&uid=' . $uid . '&key=' . $perm->download_id,
						'download_id'         => $perm->download_id,
						'product_id'          => (int) $perm->product_id,
						'product_name'        => $product->get_name(),
						'download_name'       => 'wp theme',
						'order_id'            => $this->id,
						'order_key'           => $this->order_key,
						'downloads_remaining' => $perm->downloads_remaining,
						'access_expires'      => $perm->access_expires,
					);
				}
				return $items;
			}
		}
	}

	if ( ! class_exists( 'WC_Product_Download_Stub' ) ) {
		class WC_Product_Download_Stub {
			private bool $enabled;
			private string $name;
			private string $file;

			public function __construct( bool $enabled = true, string $name = 'wp theme', string $file = 'https://example.test/wp-content/uploads/woocommerce_uploads/theme.zip' ) {
				$this->enabled = $enabled;
				$this->name    = $name;
				$this->file    = $file;
			}

			public function get_enabled(): bool {
				return $this->enabled;
			}

			public function set_enabled( bool $enabled ): void {
				$this->enabled = $enabled;
			}

			public function get_name(): string {
				return $this->name;
			}

			public function get_file(): string {
				return $this->file;
			}
		}
	}

	if ( ! class_exists( 'WC_Product' ) ) {
		class WC_Product {
			private int $id;
			private string $name;
			private bool $downloadable;
			private int $download_limit;
			/** @var array<string, WC_Product_Download_Stub> */
			private array $files;

			/**
			 * @param array<string, WC_Product_Download_Stub> $files
			 */
			public function __construct(
				int $id,
				string $name,
				bool $downloadable = true,
				int $download_limit = -1,
				array $files = array()
			) {
				$this->id             = $id;
				$this->name           = $name;
				$this->downloadable   = $downloadable;
				$this->download_limit = $download_limit;
				$this->files          = $files;
			}

			public function get_id(): int {
				return $this->id;
			}

			public function get_name(): string {
				return $this->name;
			}

			public function exists(): bool {
				return true;
			}

			public function is_visible(): bool {
				return true;
			}

			public function get_permalink(): string {
				return 'https://example.test/product/' . $this->id . '/';
			}

			public function is_downloadable(): bool {
				return $this->downloadable;
			}

			public function get_download_limit(): int {
				return $this->download_limit;
			}

			public function has_file( string $download_id ): bool {
				return isset( $this->files[ $download_id ] );
			}

			public function get_file( string $download_id ) {
				return $this->files[ $download_id ] ?? false;
			}
		}
	}

	if ( ! class_exists( 'WC_Customer_Download' ) ) {
		class WC_Customer_Download {
			private int $id = 0;
			/** @var array<string, mixed> */
			private array $data = array(
				'downloads_remaining' => '',
				'download_count'      => 0,
			);
			/** @var array<string, mixed> */
			private array $changes = array();

			public function __construct( int $id = 0 ) {
				$this->id = $id;
				if ( $id > 0 && isset( $GLOBALS['ad_dl_test_permissions'][ $id ] ) ) {
					$row = $GLOBALS['ad_dl_test_permissions'][ $id ];
					$this->set_downloads_remaining( $row->downloads_remaining );
					$this->apply_changes();
				}
			}

			public function get_id(): int {
				return $this->id;
			}

			public function set_downloads_remaining( $value ): void {
				$normalized = ( '' === $value ) ? '' : absint( $value );
				$this->changes['downloads_remaining'] = $normalized;
				$this->data['downloads_remaining']    = $normalized;
			}

			public function get_downloads_remaining( string $context = 'view' ) {
				return $this->data['downloads_remaining'];
			}

			public function apply_changes(): void {
				$this->changes = array();
			}

			public function get_changes(): array {
				return $this->changes;
			}
		}
	}

	if ( ! class_exists( 'WC_Customer_Download_Data_Store' ) ) {
		class WC_Customer_Download_Data_Store {
			public function read( &$download ) {
				$id  = $download->get_id();
				$row = $GLOBALS['ad_dl_test_permissions'][ $id ] ?? null;
				if ( ! is_object( $row ) ) {
					throw new \Exception( 'Invalid download.' );
				}
				// Simulate WC core hydrating SQL NULL into WC_Customer_Download::set_downloads_remaining(null) -> 0.
				$download->set_downloads_remaining( $row->downloads_remaining );
				$download->apply_changes();
			}

			public function get_downloads( $args = array() ) {
				$ids = array();
				foreach ( $GLOBALS['ad_dl_test_permissions'] as $row ) {
					if ( isset( $args['user_email'] ) && $row->user_email !== $args['user_email'] ) {
						continue;
					}
					if ( isset( $args['order_key'] ) && $row->order_key !== $args['order_key'] ) {
						continue;
					}
					if ( isset( $args['product_id'] ) && (int) $row->product_id !== (int) $args['product_id'] ) {
						continue;
					}
					if ( isset( $args['download_id'] ) && $row->download_id !== $args['download_id'] ) {
						continue;
					}
					$ids[] = (int) $row->permission_id;
				}
				$return = $args['return'] ?? 'objects';
				if ( 'ids' === $return ) {
					return $ids;
				}
				$out = array();
				foreach ( $ids as $id ) {
					$out[] = new \WC_Customer_Download( $id );
				}
				return $out;
			}

			public function get_downloads_for_customer( $customer_id ) {
				$rows = array();
				foreach ( $GLOBALS['ad_dl_test_permissions'] as $row ) {
					if ( (int) $row->user_id !== (int) $customer_id || (int) $row->order_id <= 0 ) {
						continue;
					}
					// Simulate WC core SQL bug: NULL > 0 OR NULL = '' evaluates to UNKNOWN (false).
					$rem = $row->downloads_remaining;
					if ( null === $rem ) {
						continue;
					}
					if ( '' === $rem || ( is_numeric( $rem ) && (int) $rem > 0 ) ) {
						$rows[] = clone $row;
					}
				}
				return $rows;
			}
		}
	}

	if ( ! class_exists( 'WPDB_Download_Test_Stub' ) ) {
		class WPDB_Download_Test_Stub {
			public string $prefix = 'wp_';

			public function prepare( string $query, ...$args ): string {
				if ( 1 === count( $args ) && is_array( $args[0] ) ) {
					$args = $args[0];
				}
				$out = $query;
				foreach ( $args as $arg ) {
					$replacement = is_int( $arg ) ? (string) $arg : "'" . addslashes( (string) $arg ) . "'";
					$pos_d       = strpos( $out, '%d' );
					$pos_s       = strpos( $out, '%s' );
					if ( false !== $pos_d && ( false === $pos_s || $pos_d < $pos_s ) ) {
						$out = substr_replace( $out, (string) (int) $arg, $pos_d, 2 );
					} elseif ( false !== $pos_s ) {
						$out = substr_replace( $out, $replacement, $pos_s, 2 );
					}
				}
				return $out;
			}

			public function get_var( string $query ) {
				if ( preg_match( "/SHOW TABLES LIKE '([^']+)'/", $query, $m ) ) {
					return in_array( $m[1], $GLOBALS['ad_dl_test_tables'], true ) ? $m[1] : null;
				}
				if ( preg_match( "/FROM wp_wc_order_operational_data WHERE (?:TRIM\(order_key\)|order_key) = '([^']+)'/", $query, $m ) ) {
					return $GLOBALS['ad_dl_test_orders_by_key'][ $m[1] ] ?? null;
				}
				if ( preg_match( "/FROM wp_woocommerce_downloadable_product_permissions WHERE (?:TRIM\(order_key\)|order_key) = '([^']+)'/", $query, $m ) ) {
					foreach ( $GLOBALS['ad_dl_test_permissions'] as $perm ) {
						if ( trim( (string) $perm->order_key ) === $m[1] && (int) $perm->order_id > 0 ) {
							return (int) $perm->order_id;
						}
					}
					return null;
				}
				return null;
			}

			public function get_row( string $query ) {
				if ( preg_match( '/WHERE permission_id = (\d+)/', $query, $m ) ) {
					$pid = (int) $m[1];
					$row = $GLOBALS['ad_dl_test_permissions'][ $pid ] ?? null;
					return is_object( $row ) ? clone $row : null;
				}
				if ( false !== strpos( $query, 'FROM wp_woocommerce_downloadable_product_permissions' )
					&& preg_match( "/TRIM\(order_key\) = '([^']+)'/", $query, $ok )
					&& preg_match( '/product_id = (\d+)/', $query, $pid )
					&& preg_match( "/TRIM\(download_id\) = '([^']+)'/", $query, $did )
					&& preg_match( "/LOWER\(TRIM\(user_email\)\) = LOWER\('([^']+)'\)/", $query, $em )
				) {
					foreach ( $GLOBALS['ad_dl_test_permissions'] as $row ) {
						if (
							trim( (string) $row->order_key ) === $ok[1]
							&& (int) $row->product_id === (int) $pid[1]
							&& trim( (string) $row->download_id ) === $did[1]
							&& strtolower( trim( (string) $row->user_email ) ) === strtolower( trim( $em[1] ) )
						) {
							return clone $row;
						}
					}
				}
				return null;
			}

			public function get_col( string $query ): array {
				$rows = $this->get_results( $query );
				$ids  = array();
				foreach ( $rows as $row ) {
					if ( is_object( $row ) && isset( $row->permission_id ) ) {
						$ids[] = (int) $row->permission_id;
					}
				}
				return $ids;
			}

			public function get_results( string $query ): array {
				// Fallback parameterized get_downloads query.
				if ( false !== strpos( $query, 'FROM wp_woocommerce_downloadable_product_permissions WHERE 1=1' ) ) {
					$out = array();
					foreach ( $GLOBALS['ad_dl_test_permissions'] as $row ) {
						if ( preg_match( "/LOWER\(TRIM\(user_email\)\) = LOWER\('([^']+)'\)/", $query, $m )
							&& strtolower( trim( (string) $row->user_email ) ) !== strtolower( trim( $m[1] ) ) ) {
							continue;
						}
						if ( preg_match( "/TRIM\(order_key\) = '([^']+)'/", $query, $m )
							&& trim( (string) $row->order_key ) !== $m[1] ) {
							continue;
						}
						if ( preg_match( '/product_id = (\d+)/', $query, $m )
							&& (int) $row->product_id !== (int) $m[1] ) {
							continue;
						}
						if ( preg_match( "/TRIM\(download_id\) = '([^']+)'/", $query, $m )
							&& trim( (string) $row->download_id ) !== $m[1] ) {
							continue;
						}
						$out[] = clone $row;
					}
					return $out;
				}

				$user_id = 0;
				if ( preg_match( '/user_id = (\d+)/', $query, $m ) ) {
					$user_id = (int) $m[1];
				}
				$email_match = '';
				if ( preg_match( "/LOWER\(TRIM\(user_email\)\) = LOWER\('([^']+)'\)/", $query, $m ) ) {
					$email_match = strtolower( trim( $m[1] ) );
				}

				$out = array();
				foreach ( $GLOBALS['ad_dl_test_permissions'] as $row ) {
					if ( (int) $row->order_id <= 0 ) {
						continue;
					}
					$matches_user  = ( $user_id > 0 && (int) $row->user_id === $user_id );
					$matches_email = ( '' !== $email_match && strtolower( trim( (string) $row->user_email ) ) === $email_match );
					if ( ! $matches_user && ! $matches_email ) {
						continue;
					}
					$out[] = clone $row;
				}

				return $out;
			}
		}
	}

	if ( ! function_exists( '__' ) ) {
		function __( string $text, string $domain = 'default' ): string {
			return $text;
		}
	}

	if ( ! function_exists( 'absint' ) ) {
		function absint( $maybeint ): int {
			return abs( (int) $maybeint );
		}
	}

	if ( ! function_exists( 'wp_unslash' ) ) {
		function wp_unslash( $value ) {
			return is_string( $value ) ? stripslashes( $value ) : $value;
		}
	}

	if ( ! function_exists( 'sanitize_text_field' ) ) {
		function sanitize_text_field( string $str ): string {
			return trim( strip_tags( $str ) );
		}
	}

	if ( ! function_exists( 'sanitize_email' ) ) {
		function sanitize_email( string $email ): string {
			return filter_var( trim( $email ), FILTER_VALIDATE_EMAIL ) ? trim( $email ) : '';
		}
	}

	if ( ! function_exists( 'is_email' ) ) {
		function is_email( string $email ): bool {
			return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
		}
	}

	if ( ! function_exists( 'home_url' ) ) {
		function home_url( string $path = '/' ): string {
			return 'https://example.test' . $path;
		}
	}

	if ( ! function_exists( 'site_url' ) ) {
		function site_url( string $path = '/' ): string {
			return 'https://example.test' . $path;
		}
	}

	if ( ! function_exists( 'wp_upload_dir' ) ) {
		function wp_upload_dir( $time = null, bool $create_dir = true ): array {
			return array(
				'basedir' => $GLOBALS['ad_dl_test_upload_basedir'] ?? '',
				'baseurl' => $GLOBALS['ad_dl_test_upload_baseurl'] ?? 'https://example.test/wp-content/uploads',
			);
		}
	}

	if ( ! function_exists( 'add_query_arg' ) ) {
		function add_query_arg( array $args, string $url ): string {
			$sep = false === strpos( $url, '?' ) ? '?' : '&';
			return $url . $sep . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 );
		}
	}

	if ( ! function_exists( 'get_userdata' ) ) {
		function get_userdata( int $user_id ) {
			return $GLOBALS['ad_dl_test_users'][ $user_id ] ?? false;
		}
	}

	if ( ! function_exists( 'add_filter' ) ) {
		function add_filter( string $tag, $callback, int $priority = 10, int $accepted_args = 1 ): bool {
			$GLOBALS['ad_dl_test_filters'][ $tag ][ $priority ][] = array(
				'callback'      => $callback,
				'accepted_args' => $accepted_args,
			);
			return true;
		}
	}

	if ( ! function_exists( 'add_action' ) ) {
		function add_action( string $tag, $callback, int $priority = 10, int $accepted_args = 1 ): bool {
			$GLOBALS['ad_dl_test_actions'][ $tag ][ $priority ][] = array(
				'callback'      => $callback,
				'accepted_args' => $accepted_args,
			);
			return true;
		}
	}

	if ( ! function_exists( 'do_action' ) ) {
		function do_action( string $tag, ...$args ): void {
			if ( empty( $GLOBALS['ad_dl_test_actions'][ $tag ] ) ) {
				return;
			}
			ksort( $GLOBALS['ad_dl_test_actions'][ $tag ] );
			foreach ( $GLOBALS['ad_dl_test_actions'][ $tag ] as $callbacks ) {
				foreach ( $callbacks as $entry ) {
					call_user_func_array( $entry['callback'], array_slice( $args, 0, $entry['accepted_args'] ) );
				}
			}
		}
	}

	if ( ! function_exists( 'apply_filters' ) ) {
		function apply_filters( string $tag, $value, ...$args ) {
			if ( empty( $GLOBALS['ad_dl_test_filters'][ $tag ] ) ) {
				return $value;
			}
			ksort( $GLOBALS['ad_dl_test_filters'][ $tag ] );
			foreach ( $GLOBALS['ad_dl_test_filters'][ $tag ] as $callbacks ) {
				foreach ( $callbacks as $entry ) {
					$call_args = array_merge( array( $value ), $args );
					$value     = call_user_func_array( $entry['callback'], array_slice( $call_args, 0, $entry['accepted_args'] ) );
				}
			}
			return $value;
		}
	}

	if ( ! function_exists( 'current_time' ) ) {
		function current_time( string $type, bool $gmt = false ) {
			return ( 'timestamp' === $type ) ? (int) $GLOBALS['ad_dl_test_now'] : gmdate( 'Y-m-d H:i:s', (int) $GLOBALS['ad_dl_test_now'] );
		}
	}

	if ( ! function_exists( 'wp_date' ) ) {
		function wp_date( string $format, ?int $timestamp = null, $timezone = null ): string {
			$ts = $timestamp ?? (int) $GLOBALS['ad_dl_test_now'];
			return gmdate( $format, $ts );
		}
	}

	if ( ! function_exists( 'current_user_can' ) ) {
		function current_user_can( string $cap ): bool {
			return ! empty( $GLOBALS['ad_dl_test_caps'][ $cap ] );
		}
	}

	if ( ! function_exists( 'wc_get_order' ) ) {
		function wc_get_order( $order_id ) {
			return $GLOBALS['ad_dl_test_orders'][ absint( $order_id ) ] ?? false;
		}
	}

	if ( ! function_exists( 'wc_get_order_id_by_order_key' ) ) {
		function wc_get_order_id_by_order_key( string $order_key ): int {
			return (int) ( $GLOBALS['ad_dl_test_core_key_map'][ $order_key ] ?? 0 );
		}
	}

	if ( ! function_exists( 'wc_get_orders' ) ) {
		function wc_get_orders( array $args ): array {
			$key = (string) ( $args['order_key'] ?? '' );
			if ( '' !== $key && isset( $GLOBALS['ad_dl_test_orders_by_key'][ $key ] ) ) {
				return array( (int) $GLOBALS['ad_dl_test_orders_by_key'][ $key ] );
			}
			return array();
		}
	}

	if ( ! function_exists( 'wc_get_product' ) ) {
		function wc_get_product( $product_id ) {
			return $GLOBALS['ad_dl_test_products'][ absint( $product_id ) ] ?? false;
		}
	}

	require_once dirname( __DIR__, 2 ) . '/src/Integration/CustomerDownloadDataStore.php';
	require_once dirname( __DIR__, 2 ) . '/src/Integration/WooCommerceDownloadsIntegration.php';
}

namespace ArchonDigital\ClientPortal\Tests\Unit {

	use ArchonDigital\ClientPortal\Integration\CustomerDownloadDataStore;
	use ArchonDigital\ClientPortal\Integration\WooCommerceDownloadsIntegration;

	final class WooCommerceDownloadsTestHarness {
		public static function reset(): void {
			$GLOBALS['wpdb']                     = new \WPDB_Download_Test_Stub();
			$GLOBALS['ad_dl_test_filters']       = array();
			$GLOBALS['ad_dl_test_actions']       = array();
			$GLOBALS['ad_dl_test_orders']        = array();
			$GLOBALS['ad_dl_test_orders_by_key'] = array();
			$GLOBALS['ad_dl_test_core_key_map']  = array();
			$GLOBALS['ad_dl_test_products']      = array();
			$GLOBALS['ad_dl_test_permissions']   = array();
			$GLOBALS['ad_dl_test_users']         = array();
			$GLOBALS['ad_dl_test_caps']          = array();
			$GLOBALS['ad_dl_test_now']           = 1796000000;
			$_GET                                = array();
			$_REQUEST                            = array();

			$GLOBALS['ad_dl_test_users'][2] = (object) array(
				'ID'         => 2,
				'user_email' => 'kangcutz46@gmail.com',
			);

			// Seed Order #58 matching confirmed HPOS + NULL downloads_remaining scenario.
			$GLOBALS['ad_dl_test_orders'][58] = new \WC_Order(
				58,
				'wc_order_WDy5nzjKSEqVF',
				2,
				'kangcutz46@gmail.com',
				'completed',
				'58'
			);
			$GLOBALS['ad_dl_test_orders_by_key']['wc_order_WDy5nzjKSEqVF'] = 58;

			$GLOBALS['ad_dl_test_products'][39] = new \WC_Product(
				39,
				'Wordpress Theme',
				true,
				-1,
				array(
					'83f09ce5-bb41-4299-8ed1-ee1202e6943f' => new \WC_Product_Download_Stub( true, 'wp theme' ),
				)
			);

			$GLOBALS['ad_dl_test_permissions'][4] = (object) array(
				'permission_id'       => 4,
				'download_id'         => '83f09ce5-bb41-4299-8ed1-ee1202e6943f',
				'product_id'          => 39,
				'order_id'            => 58,
				'order_key'           => 'wc_order_WDy5nzjKSEqVF',
				'user_email'          => 'kangcutz46@gmail.com',
				'user_id'             => 2,
				'downloads_remaining' => null,
				'access_granted'      => '2026-12-01 00:00:00',
				'access_expires'      => null,
				'download_count'      => 0,
			);

			( new WooCommerceDownloadsIntegration() )->register();
		}

		public static function order58_url(): string {
			$uid = hash( 'sha256', 'kangcutz46@gmail.com' );
			return 'https://example.test/?download_file=39&order=wc_order_WDy5nzjKSEqVF&uid=' . $uid . '&key=83f09ce5-bb41-4299-8ed1-ee1202e6943f';
		}

		public static function order58_entry( ?string $downloads_remaining = null, $access_expires = null ): array {
			return array(
				'download_url'        => self::order58_url(),
				'download_id'         => '83f09ce5-bb41-4299-8ed1-ee1202e6943f',
				'product_id'          => 39,
				'product_name'        => 'Wordpress Theme',
				'download_name'       => 'wp theme',
				'order_id'            => 58,
				'order_key'           => 'wc_order_WDy5nzjKSEqVF',
				'downloads_remaining' => $downloads_remaining,
				'access_expires'      => $access_expires,
			);
		}
	}

	if ( class_exists( '\PHPUnit\Framework\TestCase' ) ) {
		final class WooCommerceDownloadsIntegrationTest extends \PHPUnit\Framework\TestCase {

			protected function setUp(): void {
				WooCommerceDownloadsTestHarness::reset();
			}

			public function test_data_store_filters_swap_customer_download_store(): void {
				$stores = apply_filters( 'woocommerce_data_stores', array( 'customer-download' => 'WC_Customer_Download_Data_Store' ) );
				$this->assertSame( CustomerDownloadDataStore::class, $stores['customer-download'] );

				$single = apply_filters( 'woocommerce_customer-download_data_store', 'WC_Customer_Download_Data_Store' );
				$this->assertSame( CustomerDownloadDataStore::class, $single );
			}

			public function test_active_null_remaining_permission_is_preserved_as_unlimited(): void {
				$store    = new CustomerDownloadDataStore();
				$download = new \WC_Customer_Download( 4 );
				$store->read( $download );

				$this->assertSame( '', $download->get_downloads_remaining( 'edit' ) );
				$this->assertSame( array(), $download->get_changes() );

				$rows = $store->get_downloads_for_customer( 2 );
				$this->assertCount( 1, $rows );
				$this->assertSame( 4, (int) $rows[0]->permission_id );
				$this->assertSame( '', $rows[0]->downloads_remaining );

				$ids = $store->get_downloads(
					array(
						'user_email'  => 'KANGCUTZ46@gmail.com',
						'order_key'   => 'wc_order_WDy5nzjKSEqVF',
						'product_id'  => 39,
						'download_id' => '83f09ce5-bb41-4299-8ed1-ee1202e6943f',
						'limit'       => 1,
						'return'      => 'ids',
					)
				);
				$this->assertSame( array( 4 ), $ids );
			}

			public function test_hpos_download_request_preparation_recovers_missing_core_order_key_and_rejects_bad_uid(): void {
				$_GET = array(
					'download_file' => '39',
					'order'         => 'wc_order_WDy5nzjKSEqVF',
					'uid'           => hash( 'sha256', 'kangcutz46@gmail.com' ),
					'key'           => '83f09ce5-bb41-4299-8ed1-ee1202e6943f',
				);
				$_REQUEST = $_GET;

				do_action( 'init' );

				$this->assertArrayNotHasKey( 'uid', $_GET );
				$this->assertSame( 'kangcutz46@gmail.com', $_GET['email'] );

				// Invalid uid must never be rewritten.
				WooCommerceDownloadsTestHarness::reset();
				$_GET = array(
					'download_file' => '39',
					'order'         => 'wc_order_WDy5nzjKSEqVF',
					'uid'           => str_repeat( '0', 64 ),
					'key'           => '83f09ce5-bb41-4299-8ed1-ee1202e6943f',
				);
				$_REQUEST = $_GET;
				do_action( 'init' );
				$this->assertArrayHasKey( 'uid', $_GET );
				$this->assertArrayNotHasKey( 'email', $_GET );
			}

			public function test_customer_available_downloads_reconciliation_and_string_customer_id_safety(): void {
				$perm_list = apply_filters( 'woocommerce_permission_list', array(), '2' );
				$this->assertCount( 1, $perm_list );
				$this->assertSame( '', $perm_list[0]->downloads_remaining );

				$available = apply_filters( 'woocommerce_customer_available_downloads', array(), '2' );
				$this->assertCount( 1, $available );
				$this->assertSame( 58, $available[0]['order_id'] );
				$this->assertSame( 39, $available[0]['product_id'] );
				$this->assertSame( '', $available[0]['downloads_remaining'] );
				$this->assertSame( WooCommerceDownloadsTestHarness::order58_url(), $available[0]['download_url'] );
			}

			public function test_expired_and_zero_quota_and_unauthorized_are_rejected(): void {
				$GLOBALS['ad_dl_test_permissions'][5] = (object) array(
					'permission_id'       => 5,
					'download_id'         => '83f09ce5-bb41-4299-8ed1-ee1202e6943f',
					'product_id'          => 39,
					'order_id'            => 58,
					'order_key'           => 'wc_order_WDy5nzjKSEqVF',
					'user_email'          => 'kangcutz46@gmail.com',
					'user_id'             => 2,
					'downloads_remaining' => null,
					'access_granted'      => '2025-01-01 00:00:00',
					'access_expires'      => '2025-01-10 00:00:00',
					'download_count'      => 0,
				);
				$GLOBALS['ad_dl_test_permissions'][6] = (object) array(
					'permission_id'       => 6,
					'download_id'         => '83f09ce5-bb41-4299-8ed1-ee1202e6943f',
					'product_id'          => 39,
					'order_id'            => 58,
					'order_key'           => 'wc_order_WDy5nzjKSEqVF',
					'user_email'          => 'kangcutz46@gmail.com',
					'user_id'             => 2,
					'downloads_remaining' => '0',
					'access_granted'      => '2026-12-01 00:00:00',
					'access_expires'      => null,
					'download_count'      => 3,
				);

				$store = new CustomerDownloadDataStore();
				$rows  = $store->get_downloads_for_customer( 2 );
				$this->assertCount( 1, $rows );
				$this->assertSame( 4, (int) $rows[0]->permission_id );

				$zero_dl = new \WC_Customer_Download( 6 );
				$store->read( $zero_dl );
				$this->assertSame( 0, $zero_dl->get_downloads_remaining( 'edit' ) );

				$unauth_eval = WooCommerceDownloadsIntegration::evaluate_download_entry(
					WooCommerceDownloadsTestHarness::order58_entry( null, null ),
					999,
					$GLOBALS['ad_dl_test_orders'][58],
					$GLOBALS['ad_dl_test_products'][39]
				);
				$this->assertFalse( $unauth_eval['is_owner'] );
				$this->assertFalse( $unauth_eval['is_permitted'] );

				$cancelled_order = new \WC_Order( 59, 'wc_order_cancelled', 2, 'kangcutz46@gmail.com', 'cancelled', '59' );
				$cancelled_eval  = WooCommerceDownloadsIntegration::evaluate_download_entry(
					WooCommerceDownloadsTestHarness::order58_entry( null, null ),
					2,
					$cancelled_order,
					$GLOBALS['ad_dl_test_products'][39]
				);
				$this->assertFalse( $cancelled_eval['order_permitted'] );
				$this->assertFalse( $cancelled_eval['is_permitted'] );
			}

			public function test_disabled_verified_upload_is_recovered_while_unsafe_paths_stay_blocked(): void {
				$disabled_valid_file = new \WC_Product_Download_Stub(
					false,
					'wp theme',
					'https://example.test/wp-content/uploads/woocommerce_uploads/2026/12/wp-theme.zip'
				);
				$GLOBALS['ad_dl_test_products'][40] = new \WC_Product(
					40,
					'Wordpress Theme Disabled Meta',
					true,
					-1,
					array( 'dl-valid' => $disabled_valid_file )
				);
				$GLOBALS['ad_dl_test_permissions'][7] = (object) array(
					'permission_id'       => 7,
					'download_id'         => 'dl-valid',
					'product_id'          => 40,
					'order_id'            => 58,
					'order_key'           => 'wc_order_WDy5nzjKSEqVF',
					'user_email'          => 'kangcutz46@gmail.com',
					'user_id'             => 2,
					'downloads_remaining' => null,
					'access_granted'      => '2026-12-01 00:00:00',
					'access_expires'      => null,
					'download_count'      => 0,
				);

				$entry = array(
					'download_url'        => 'https://example.test/?download_file=40&order=wc_order_WDy5nzjKSEqVF&key=dl-valid',
					'download_id'         => 'dl-valid',
					'product_id'          => 40,
					'product_name'        => 'Wordpress Theme Disabled Meta',
					'download_name'       => 'wp theme',
					'order_id'            => 58,
					'order_key'           => 'wc_order_WDy5nzjKSEqVF',
					'downloads_remaining' => null,
					'access_expires'      => null,
				);

				$eval_valid = WooCommerceDownloadsIntegration::evaluate_download_entry(
					$entry,
					2,
					$GLOBALS['ad_dl_test_orders'][58],
					$GLOBALS['ad_dl_test_products'][40]
				);
				$this->assertTrue( $eval_valid['file_enabled'] );
				$this->assertTrue( $eval_valid['is_permitted'] );
				$this->assertTrue( $disabled_valid_file->get_enabled() );

				// Path traversal, PHP scripts, and untrusted external URLs must stay strictly disabled.
				$unsafe_cases = array(
					'https://example.test/wp-content/uploads/../../../wp-config.php',
					'https://example.test/wp-content/uploads/%2e%2e/secret.zip',
					'https://example.test/wp-content/uploads/shell.php',
					'https://evil.example/downloads/theme.zip',
				);
				foreach ( $unsafe_cases as $unsafe_url ) {
					$stub = new \WC_Product_Download_Stub( false, 'unsafe', $unsafe_url );
					$this->assertFalse( WooCommerceDownloadsIntegration::is_download_file_enabled( $stub ) );
					$this->assertFalse( $stub->get_enabled() );
				}
			}

			public function test_expiry_timezone_parsing_and_boundary_behavior(): void {
				$prev_tz = date_default_timezone_get();

				try {
					// Fixed deterministic reference timestamps (UTC):
					// 2026-12-10 00:00:00 UTC => 1796860800
					// 2026-12-10 14:30:00 UTC => 1796913000
					$utc_midnight_expected = ( new \DateTimeImmutable( '2026-12-10 00:00:00', new \DateTimeZone( 'UTC' ) ) )->getTimestamp();
					$utc_datetime_expected = ( new \DateTimeImmutable( '2026-12-10 14:30:00', new \DateTimeZone( 'UTC' ) ) )->getTimestamp();

					foreach ( array( 'UTC', 'Asia/Jakarta' ) as $runtime_tz ) {
						date_default_timezone_set( $runtime_tz );

						// 1. Timezone-less strings follow WooCommerce UTC storage contract.
						$this->assertSame( $utc_midnight_expected, CustomerDownloadDataStore::parse_expiry_timestamp( '2026-12-10 00:00:00' ) );
						$this->assertSame( $utc_midnight_expected, CustomerDownloadDataStore::parse_expiry_timestamp( '2026-12-10' ) );
						$this->assertSame( $utc_datetime_expected, CustomerDownloadDataStore::parse_expiry_timestamp( '2026-12-10 14:30:00' ) );

						// 2. Explicit 'Z' suffix parses accurately in UTC.
						$this->assertSame( $utc_datetime_expected, CustomerDownloadDataStore::parse_expiry_timestamp( '2026-12-10T14:30:00Z' ) );

						// 3. Explicit offsets (+07:00, -05:00) preserve their declared offset rather than being forced to UTC.
						$this->assertSame( $utc_datetime_expected, CustomerDownloadDataStore::parse_expiry_timestamp( '2026-12-10T21:30:00+07:00' ) );
						$this->assertSame( $utc_datetime_expected, CustomerDownloadDataStore::parse_expiry_timestamp( '2026-12-10 09:30:00-05:00' ) );
						$this->assertSame(
							( new \DateTimeImmutable( '2026-12-09 17:00:00', new \DateTimeZone( 'UTC' ) ) )->getTimestamp(),
							CustomerDownloadDataStore::parse_expiry_timestamp( '2026-12-10T00:00:00+07:00' )
						);

						// 4. Empty, zero-date, and invalid inputs return false safely.
						foreach ( array( null, '', '   ', false, array(), '0000-00-00', '0000-00-00 00:00:00', 'invalid-date', '2026-02-30 00:00:00', '2026-13-45', 0, -5 ) as $invalid ) {
							$this->assertFalse( CustomerDownloadDataStore::parse_expiry_timestamp( $invalid ) );
						}

						// 5. Boundary checks for explicit datetime expiry (2026-12-10 14:30:00 UTC) under Asia/Jakarta & UTC:
						//    before (-1s), exact (0s), and after (+1s).
						$row_dt = (object) array(
							'order_id'            => 58,
							'downloads_remaining' => null,
							'access_expires'      => '2026-12-10 14:30:00',
						);
						$this->assertTrue( CustomerDownloadDataStore::is_permission_row_active( $row_dt, $utc_datetime_expected - 1 ) );
						$this->assertTrue( CustomerDownloadDataStore::is_permission_row_active( $row_dt, $utc_datetime_expected ) );
						$this->assertFalse( CustomerDownloadDataStore::is_permission_row_active( $row_dt, $utc_datetime_expected + 1 ) );

						$eval_before = WooCommerceDownloadsIntegration::evaluate_download_entry(
							WooCommerceDownloadsTestHarness::order58_entry( null, '2026-12-10 14:30:00' ),
							2,
							$GLOBALS['ad_dl_test_orders'][58],
							$GLOBALS['ad_dl_test_products'][39],
							$utc_datetime_expected - 1
						);
						$eval_exact = WooCommerceDownloadsIntegration::evaluate_download_entry(
							WooCommerceDownloadsTestHarness::order58_entry( null, '2026-12-10 14:30:00' ),
							2,
							$GLOBALS['ad_dl_test_orders'][58],
							$GLOBALS['ad_dl_test_products'][39],
							$utc_datetime_expected
						);
						$eval_after = WooCommerceDownloadsIntegration::evaluate_download_entry(
							WooCommerceDownloadsTestHarness::order58_entry( null, '2026-12-10 14:30:00' ),
							2,
							$GLOBALS['ad_dl_test_orders'][58],
							$GLOBALS['ad_dl_test_products'][39],
							$utc_datetime_expected + 1
						);
						$this->assertTrue( $eval_before['is_permitted'] );
						$this->assertFalse( $eval_before['is_expired'] );
						$this->assertTrue( $eval_exact['is_permitted'] );
						$this->assertFalse( $eval_exact['is_expired'] );
						$this->assertFalse( $eval_after['is_permitted'] );
						$this->assertTrue( $eval_after['is_expired'] );

						// 6. Boundary checks for date-only expiry (2026-12-10 00:00:00 UTC):
						//    valid throughout 2026-12-10 UTC (even at 18:00 UTC / 01:00+07 next WIB day), expired at 2026-12-11 00:00:00 UTC.
						$utc_end_of_day = ( new \DateTimeImmutable( '2026-12-10 23:59:59', new \DateTimeZone( 'UTC' ) ) )->getTimestamp();
						$utc_next_day   = ( new \DateTimeImmutable( '2026-12-11 00:00:00', new \DateTimeZone( 'UTC' ) ) )->getTimestamp();
						$row_date       = (object) array(
							'order_id'            => 58,
							'downloads_remaining' => null,
							'access_expires'      => '2026-12-10 00:00:00',
						);
						$this->assertTrue( CustomerDownloadDataStore::is_permission_row_active( $row_date, $utc_midnight_expected ) );
						$this->assertTrue( CustomerDownloadDataStore::is_permission_row_active( $row_date, $utc_end_of_day ) );
						$this->assertFalse( CustomerDownloadDataStore::is_permission_row_active( $row_date, $utc_next_day ) );

						// 7. Quota NULL (unlimited) remains allowed and '0' remains rejected alongside valid expiry.
						$eval_null_quota = WooCommerceDownloadsIntegration::evaluate_download_entry(
							WooCommerceDownloadsTestHarness::order58_entry( null, '2026-12-10 14:30:00' ),
							2,
							$GLOBALS['ad_dl_test_orders'][58],
							$GLOBALS['ad_dl_test_products'][39],
							$utc_datetime_expected - 60
						);
						$eval_zero_quota = WooCommerceDownloadsIntegration::evaluate_download_entry(
							WooCommerceDownloadsTestHarness::order58_entry( '0', '2026-12-10 14:30:00' ),
							2,
							$GLOBALS['ad_dl_test_orders'][58],
							$GLOBALS['ad_dl_test_products'][39],
							$utc_datetime_expected - 60
						);
						$this->assertTrue( $eval_null_quota['is_unlimited'] );
						$this->assertTrue( $eval_null_quota['is_permitted'] );
						$this->assertTrue( $eval_zero_quota['is_exhausted'] );
						$this->assertFalse( $eval_zero_quota['is_permitted'] );
					}
				} finally {
					date_default_timezone_set( $prev_tz );
				}
			}
		}
	} elseif ( PHP_SAPI === 'cli' && realpath( $_SERVER['SCRIPT_FILENAME'] ?? '' ) === __FILE__ ) {
		$assert = static function ( bool $cond, string $label ): void {
			if ( ! $cond ) {
				fwrite( STDERR, "FAIL: {$label}\n" );
				exit( 1 );
			}
			fwrite( STDOUT, "PASS: {$label}\n" );
		};

		WooCommerceDownloadsTestHarness::reset();
		$stores = apply_filters( 'woocommerce_data_stores', array( 'customer-download' => 'WC_Customer_Download_Data_Store' ) );
		$assert( CustomerDownloadDataStore::class === ( $stores['customer-download'] ?? '' ), 'stores: woocommerce_data_stores swaps customer-download' );

		$store    = new CustomerDownloadDataStore();
		$download = new \WC_Customer_Download( 4 );
		$store->read( $download );
		$assert( '' === $download->get_downloads_remaining( 'edit' ) && empty( $download->get_changes() ), 'store: SQL NULL normalized cleanly' );

		$ids = $store->get_downloads(
			array(
				'user_email'  => 'KANGCUTZ46@gmail.com',
				'order_key'   => 'wc_order_WDy5nzjKSEqVF',
				'product_id'  => 39,
				'download_id' => '83f09ce5-bb41-4299-8ed1-ee1202e6943f',
				'limit'       => 1,
				'return'      => 'ids',
			)
		);
		$assert( array( 4 ) === $ids, 'store: get_downloads fallback matches case-insensitive user_email' );

		$_GET = array(
			'download_file' => '39',
			'order'         => 'wc_order_WDy5nzjKSEqVF',
			'uid'           => hash( 'sha256', 'kangcutz46@gmail.com' ),
			'key'           => '83f09ce5-bb41-4299-8ed1-ee1202e6943f',
		);
		$_REQUEST = $_GET;
		do_action( 'init' );
		$assert( ! isset( $_GET['uid'] ) && 'kangcutz46@gmail.com' === ( $_GET['email'] ?? '' ), 'init: HPOS uid request prepared cleanly for WC_Download_Handler' );

		$available = apply_filters( 'woocommerce_customer_available_downloads', array(), '2' );
		$assert( 1 === count( $available ) && 58 === $available[0]['order_id'] && WooCommerceDownloadsTestHarness::order58_url() === $available[0]['download_url'], 'downloads: reconciles empty WC available downloads cleanly' );

		$disabled_valid = new \WC_Product_Download_Stub( false, 'wp theme', 'https://example.test/wp-content/uploads/woocommerce_uploads/theme.zip' );
		$assert( WooCommerceDownloadsIntegration::is_download_file_enabled( $disabled_valid ) && $disabled_valid->get_enabled(), 'uploads: safely recovers disabled local WP upload zip' );

		$traversal_stub = new \WC_Product_Download_Stub( false, 'bad', 'https://example.test/wp-content/uploads/%2e%2e/wp-config.php' );
		$assert( ! WooCommerceDownloadsIntegration::is_download_file_enabled( $traversal_stub ) && ! $traversal_stub->get_enabled(), 'security: blocks path traversal in disabled download' );

		$external_stub = new \WC_Product_Download_Stub( false, 'ext', 'https://evil.example/theme.zip' );
		$assert( ! WooCommerceDownloadsIntegration::is_download_file_enabled( $external_stub ) && ! $external_stub->get_enabled(), 'security: keeps unapproved external URL disabled' );

		// PORTAL-02 timezone & boundary checks across UTC and Asia/Jakarta.
		$prev_tz = date_default_timezone_get();
		try {
			$expected_midnight = ( new \DateTimeImmutable( '2026-12-10 00:00:00', new \DateTimeZone( 'UTC' ) ) )->getTimestamp();
			$expected_datetime = ( new \DateTimeImmutable( '2026-12-10 14:30:00', new \DateTimeZone( 'UTC' ) ) )->getTimestamp();

			foreach ( array( 'UTC', 'Asia/Jakarta' ) as $tz ) {
				date_default_timezone_set( $tz );
				$assert( $expected_midnight === CustomerDownloadDataStore::parse_expiry_timestamp( '2026-12-10 00:00:00' ), "expiry({$tz}): timezone-less datetime uses UTC" );
				$assert( $expected_midnight === CustomerDownloadDataStore::parse_expiry_timestamp( '2026-12-10' ), "expiry({$tz}): date-only string uses UTC" );
				$assert( $expected_datetime === CustomerDownloadDataStore::parse_expiry_timestamp( '2026-12-10T14:30:00Z' ), "expiry({$tz}): Z suffix parses UTC" );
				$assert( $expected_datetime === CustomerDownloadDataStore::parse_expiry_timestamp( '2026-12-10T21:30:00+07:00' ), "expiry({$tz}): +07:00 offset preserved" );
				$assert( $expected_datetime === CustomerDownloadDataStore::parse_expiry_timestamp( '2026-12-10 09:30:00-05:00' ), "expiry({$tz}): -05:00 offset preserved" );
				$assert( false === CustomerDownloadDataStore::parse_expiry_timestamp( null ), "expiry({$tz}): null returns false" );
				$assert( false === CustomerDownloadDataStore::parse_expiry_timestamp( '' ), "expiry({$tz}): empty string returns false" );
				$assert( false === CustomerDownloadDataStore::parse_expiry_timestamp( '0000-00-00 00:00:00' ), "expiry({$tz}): zero date returns false" );
				$assert( false === CustomerDownloadDataStore::parse_expiry_timestamp( '2026-02-30 00:00:00' ), "expiry({$tz}): invalid calendar date returns false" );
				$assert( false === CustomerDownloadDataStore::parse_expiry_timestamp( 'not-a-date' ), "expiry({$tz}): non-date string returns false" );

				$row_dt = (object) array( 'order_id' => 58, 'downloads_remaining' => null, 'access_expires' => '2026-12-10 14:30:00' );
				$assert( CustomerDownloadDataStore::is_permission_row_active( $row_dt, $expected_datetime - 1 ), "expiry({$tz}): before datetime expiry is active" );
				$assert( CustomerDownloadDataStore::is_permission_row_active( $row_dt, $expected_datetime ), "expiry({$tz}): exact datetime expiry is active" );
				$assert( ! CustomerDownloadDataStore::is_permission_row_active( $row_dt, $expected_datetime + 1 ), "expiry({$tz}): after datetime expiry is rejected" );

				$row_date = (object) array( 'order_id' => 58, 'downloads_remaining' => null, 'access_expires' => '2026-12-10 00:00:00' );
				$end_day  = ( new \DateTimeImmutable( '2026-12-10 23:59:59', new \DateTimeZone( 'UTC' ) ) )->getTimestamp();
				$next_day = ( new \DateTimeImmutable( '2026-12-11 00:00:00', new \DateTimeZone( 'UTC' ) ) )->getTimestamp();
				$assert( CustomerDownloadDataStore::is_permission_row_active( $row_date, $end_day ), "expiry({$tz}): date-only valid until 23:59:59 UTC" );
				$assert( ! CustomerDownloadDataStore::is_permission_row_active( $row_date, $next_day ), "expiry({$tz}): date-only rejected at 00:00:00 next UTC day" );

				$eval_null = WooCommerceDownloadsIntegration::evaluate_download_entry(
					WooCommerceDownloadsTestHarness::order58_entry( null, '2026-12-10 14:30:00' ),
					2,
					$GLOBALS['ad_dl_test_orders'][58],
					$GLOBALS['ad_dl_test_products'][39],
					$expected_datetime - 1
				);
				$eval_zero = WooCommerceDownloadsIntegration::evaluate_download_entry(
					WooCommerceDownloadsTestHarness::order58_entry( '0', '2026-12-10 14:30:00' ),
					2,
					$GLOBALS['ad_dl_test_orders'][58],
					$GLOBALS['ad_dl_test_products'][39],
					$expected_datetime - 1
				);
				$assert( $eval_null['is_unlimited'] && $eval_null['is_permitted'], "quota({$tz}): NULL remains unlimited" );
				$assert( $eval_zero['is_exhausted'] && ! $eval_zero['is_permitted'], "quota({$tz}): 0 remains rejected" );
			}
		} finally {
			date_default_timezone_set( $prev_tz );
		}

		fwrite( STDOUT, "All WooCommerceDownloadsIntegration tests passed.\n" );
	}
}
