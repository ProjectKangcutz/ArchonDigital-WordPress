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

	$GLOBALS['ad_dl_test_filters']       = $GLOBALS['ad_dl_test_filters'] ?? array();
	$GLOBALS['ad_dl_test_orders']        = $GLOBALS['ad_dl_test_orders'] ?? array();
	$GLOBALS['ad_dl_test_orders_by_key'] = $GLOBALS['ad_dl_test_orders_by_key'] ?? array();
	$GLOBALS['ad_dl_test_products']      = $GLOBALS['ad_dl_test_products'] ?? array();
	$GLOBALS['ad_dl_test_permissions']   = $GLOBALS['ad_dl_test_permissions'] ?? array();
	$GLOBALS['ad_dl_test_caps']          = $GLOBALS['ad_dl_test_caps'] ?? array();
	$GLOBALS['ad_dl_test_tables']        = $GLOBALS['ad_dl_test_tables'] ?? array(
		'wp_wc_order_operational_data',
		'wp_woocommerce_downloadable_product_permissions',
	);
	$GLOBALS['ad_dl_test_now']           = $GLOBALS['ad_dl_test_now'] ?? 1796000000;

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
		}
	}

	if ( ! class_exists( 'WC_Product_Download_Stub' ) ) {
		class WC_Product_Download_Stub {
			private bool $enabled;

			public function __construct( bool $enabled = true ) {
				$this->enabled = $enabled;
			}

			public function get_enabled(): bool {
				return $this->enabled;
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
				if ( preg_match( "/FROM wp_wc_order_operational_data WHERE order_key = '([^']+)'/", $query, $m ) ) {
					return $GLOBALS['ad_dl_test_orders_by_key'][ $m[1] ] ?? null;
				}
				if ( preg_match( "/FROM wp_woocommerce_downloadable_product_permissions WHERE order_key = '([^']+)'/", $query, $m ) ) {
					foreach ( $GLOBALS['ad_dl_test_permissions'] as $perm ) {
						if ( $perm->order_key === $m[1] && (int) $perm->order_id > 0 ) {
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
				return null;
			}

			public function get_results( string $query ): array {
				$today = gmdate( 'Y-m-d', (int) $GLOBALS['ad_dl_test_now'] );
				$user_id = 0;
				if ( preg_match( '/permissions\.user_id = (\d+)/', $query, $m ) ) {
					$user_id = (int) $m[1];
				}
				$null_only = false !== strpos( $query, 'AND permissions.downloads_remaining IS NULL' );
				$out       = array();

				foreach ( $GLOBALS['ad_dl_test_permissions'] as $row ) {
					if ( (int) $row->user_id !== $user_id || (int) $row->order_id <= 0 ) {
						continue;
					}
					$rem = $row->downloads_remaining;
					if ( $null_only ) {
						if ( null !== $rem ) {
							continue;
						}
					} else {
						$valid_rem = ( null === $rem ) || ( '' === $rem ) || ( is_numeric( $rem ) && (int) $rem > 0 );
						if ( ! $valid_rem ) {
							continue;
						}
					}

					$exp = $row->access_expires;
					if ( null !== $exp && '' !== $exp && '0000-00-00 00:00:00' !== $exp && substr( (string) $exp, 0, 10 ) < $today ) {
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

	if ( ! function_exists( 'add_filter' ) ) {
		function add_filter( string $tag, $callback, int $priority = 10, int $accepted_args = 1 ): bool {
			$GLOBALS['ad_dl_test_filters'][ $tag ][ $priority ][] = array(
				'callback'      => $callback,
				'accepted_args' => $accepted_args,
			);
			return true;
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
		function current_time( string $type ) {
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
			$GLOBALS['ad_dl_test_orders']        = array();
			$GLOBALS['ad_dl_test_orders_by_key'] = array();
			$GLOBALS['ad_dl_test_products']      = array();
			$GLOBALS['ad_dl_test_permissions']   = array();
			$GLOBALS['ad_dl_test_caps']          = array();
			$GLOBALS['ad_dl_test_now']           = 1796000000;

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
					'83f09ce5-bb41-4299-8ed1-ee1202e6943f' => new \WC_Product_Download_Stub( true ),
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
			}

			public function test_hpos_order_key_resolution_recovers_placeholder_order_and_rejects_spoofed_keys(): void {
				$resolved = apply_filters( 'woocommerce_get_order_id_by_order_key', 0, 'wc_order_WDy5nzjKSEqVF' );
				$this->assertSame( 58, $resolved );

				$GLOBALS['ad_dl_test_orders_by_key']['wc_order_spoofed'] = 58;
				$spoofed = apply_filters( 'woocommerce_get_order_id_by_order_key', 0, 'wc_order_spoofed' );
				$this->assertSame( 0, $spoofed );
			}

			public function test_official_download_url_and_hook_normalizers_handle_null_remaining(): void {
				$uid = hash( 'sha256', 'kangcutz46@gmail.com' );
				$url = WooCommerceDownloadsTestHarness::order58_url();
				$this->assertStringContainsString( 'download_file=39', $url );
				$this->assertStringContainsString( 'order=wc_order_WDy5nzjKSEqVF', $url );
				$this->assertStringContainsString( 'uid=' . $uid, $url );

				$wc_items   = apply_filters( 'woocommerce_customer_get_downloadable_products', array( WooCommerceDownloadsTestHarness::order58_entry( null, null ) ) );
				$item_items = apply_filters( 'woocommerce_get_item_downloads', array( 'k' => WooCommerceDownloadsTestHarness::order58_entry( null, null ) ), null, $GLOBALS['ad_dl_test_orders'][58] );

				$this->assertSame( '', $wc_items[0]['downloads_remaining'] );
				$this->assertSame( '', $item_items['k']['downloads_remaining'] );
			}

			public function test_expired_permission_is_rejected(): void {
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

				$store = new CustomerDownloadDataStore();
				$rows  = $store->get_downloads_for_customer( 2 );
				$this->assertCount( 1, $rows );
				$this->assertSame( 4, (int) $rows[0]->permission_id );

				$evaluated = WooCommerceDownloadsIntegration::evaluate_download_entry(
					WooCommerceDownloadsTestHarness::order58_entry( null, '2025-01-10 00:00:00' ),
					2,
					$GLOBALS['ad_dl_test_orders'][58],
					$GLOBALS['ad_dl_test_products'][39],
					1796000000
				);
				$this->assertFalse( $evaluated['is_permitted'] );
				$this->assertTrue( $evaluated['is_expired'] );
				$this->assertSame( 'expired', $evaluated['status_reason'] );
				$this->assertSame( '', $evaluated['download_url'] );
			}

			public function test_exhausted_zero_quota_is_rejected_and_not_coerced_to_unlimited(): void {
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

				$store    = new CustomerDownloadDataStore();
				$download = new \WC_Customer_Download( 6 );
				$store->read( $download );
				$this->assertSame( 0, $download->get_downloads_remaining( 'edit' ) );

				$rows = $store->get_downloads_for_customer( 2 );
				$this->assertCount( 1, $rows );
				$this->assertSame( 4, (int) $rows[0]->permission_id );

				$evaluated = WooCommerceDownloadsIntegration::evaluate_download_entry(
					WooCommerceDownloadsTestHarness::order58_entry( '0', null ),
					2,
					$GLOBALS['ad_dl_test_orders'][58],
					$GLOBALS['ad_dl_test_products'][39]
				);
				$this->assertFalse( $evaluated['is_unlimited'] );
				$this->assertTrue( $evaluated['is_exhausted'] );
				$this->assertFalse( $evaluated['is_permitted'] );
				$this->assertSame( 'exhausted', $evaluated['status_reason'] );
			}

			public function test_unauthorized_user_and_unpermitted_order_status_are_rejected(): void {
				$other_user_eval = WooCommerceDownloadsIntegration::evaluate_download_entry(
					WooCommerceDownloadsTestHarness::order58_entry( null, null ),
					999,
					$GLOBALS['ad_dl_test_orders'][58],
					$GLOBALS['ad_dl_test_products'][39]
				);
				$this->assertFalse( $other_user_eval['is_owner'] );
				$this->assertFalse( $other_user_eval['is_permitted'] );
				$this->assertSame( 'unauthorized', $other_user_eval['status_reason'] );

				$cancelled_order = new \WC_Order( 59, 'wc_order_cancelled', 2, 'kangcutz46@gmail.com', 'cancelled', '59' );
				$cancelled_eval  = WooCommerceDownloadsIntegration::evaluate_download_entry(
					WooCommerceDownloadsTestHarness::order58_entry( null, null ),
					2,
					$cancelled_order,
					$GLOBALS['ad_dl_test_products'][39]
				);
				$this->assertFalse( $cancelled_eval['order_permitted'] );
				$this->assertFalse( $cancelled_eval['is_permitted'] );
				$this->assertSame( 'order_not_permitted', $cancelled_eval['status_reason'] );
			}

			public function test_parity_between_downloads_list_and_order_details(): void {
				$perm_list = apply_filters( 'woocommerce_permission_list', array(), 2 );
				$this->assertCount( 1, $perm_list );
				$this->assertSame( '', $perm_list[0]->downloads_remaining );

				$downloads_eval = WooCommerceDownloadsIntegration::evaluate_download_entry(
					WooCommerceDownloadsTestHarness::order58_entry( $perm_list[0]->downloads_remaining, $perm_list[0]->access_expires ),
					2,
					$GLOBALS['ad_dl_test_orders'][58],
					$GLOBALS['ad_dl_test_products'][39]
				);
				$order_detail_eval = WooCommerceDownloadsIntegration::evaluate_download_entry(
					WooCommerceDownloadsTestHarness::order58_entry( null, null ),
					2,
					$GLOBALS['ad_dl_test_orders'][58],
					$GLOBALS['ad_dl_test_products'][39]
				);

				$this->assertTrue( $downloads_eval['is_permitted'] );
				$this->assertTrue( $order_detail_eval['is_permitted'] );
				$this->assertSame( $downloads_eval['download_url'], $order_detail_eval['download_url'] );
				$this->assertSame( $downloads_eval['is_unlimited'], $order_detail_eval['is_unlimited'] );
				$this->assertSame( $downloads_eval['quota_label'], $order_detail_eval['quota_label'] );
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

		// 1. Active SQL NULL permission preserved as unlimited ('') in CustomerDownloadDataStore::read & get_downloads_for_customer.
		WooCommerceDownloadsTestHarness::reset();
		$store    = new CustomerDownloadDataStore();
		$download = new \WC_Customer_Download( 4 );
		$store->read( $download );
		$assert( '' === $download->get_downloads_remaining( 'edit' ) && empty( $download->get_changes() ), 'store: SQL NULL downloads_remaining normalized to unlimited empty string cleanly' );
		$rows = $store->get_downloads_for_customer( 2 );
		$assert( 1 === count( $rows ) && 4 === (int) $rows[0]->permission_id && '' === $rows[0]->downloads_remaining, 'store: get_downloads_for_customer includes NULL permission #4' );

		// 2. HPOS order_key fallback resolves shop_order_placehold #58 and rejects spoofed key.
		$resolved_id = apply_filters( 'woocommerce_get_order_id_by_order_key', 0, 'wc_order_WDy5nzjKSEqVF' );
		$assert( 58 === $resolved_id, 'hpos: order_key wc_order_WDy5nzjKSEqVF resolves to order #58' );
		$GLOBALS['ad_dl_test_orders_by_key']['wc_order_spoofed'] = 58;
		$assert( 0 === apply_filters( 'woocommerce_get_order_id_by_order_key', 0, 'wc_order_spoofed' ), 'hpos: spoofed order_key rejected by strict hash_equals check' );

		// 3. Official download URL & hook normalizers preserve valid URL and unlimited quota.
		$wc_items   = apply_filters( 'woocommerce_customer_get_downloadable_products', array( WooCommerceDownloadsTestHarness::order58_entry( null, null ) ) );
		$item_items = apply_filters( 'woocommerce_get_item_downloads', array( 'k' => WooCommerceDownloadsTestHarness::order58_entry( null, null ) ), null, $GLOBALS['ad_dl_test_orders'][58] );
		$assert( '' === $wc_items[0]['downloads_remaining'] && '' === $item_items['k']['downloads_remaining'], 'hooks: null downloads_remaining normalized across WC product & order item download filters' );

		// 4. Expired permission rejected.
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
		$expired_eval = WooCommerceDownloadsIntegration::evaluate_download_entry(
			WooCommerceDownloadsTestHarness::order58_entry( null, '2025-01-10 00:00:00' ),
			2,
			$GLOBALS['ad_dl_test_orders'][58],
			$GLOBALS['ad_dl_test_products'][39],
			1796000000
		);
		$assert( false === $expired_eval['is_permitted'] && true === $expired_eval['is_expired'] && 'expired' === $expired_eval['status_reason'], 'security: expired permission rejected' );

		// 5. Exhausted quota ('0') rejected and not treated as unlimited.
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
		$zero_dl = new \WC_Customer_Download( 6 );
		$store->read( $zero_dl );
		$assert( 0 === $zero_dl->get_downloads_remaining( 'edit' ), 'store: exhausted 0 downloads_remaining stays 0' );
		$exhausted_eval = WooCommerceDownloadsIntegration::evaluate_download_entry(
			WooCommerceDownloadsTestHarness::order58_entry( '0', null ),
			2,
			$GLOBALS['ad_dl_test_orders'][58],
			$GLOBALS['ad_dl_test_products'][39]
		);
		$assert( false === $exhausted_eval['is_unlimited'] && true === $exhausted_eval['is_exhausted'] && false === $exhausted_eval['is_permitted'], 'security: exhausted quota rejected' );

		// 6. Unauthorized user & unpermitted order status rejected.
		$unauth_eval = WooCommerceDownloadsIntegration::evaluate_download_entry(
			WooCommerceDownloadsTestHarness::order58_entry( null, null ),
			999,
			$GLOBALS['ad_dl_test_orders'][58],
			$GLOBALS['ad_dl_test_products'][39]
		);
		$assert( false === $unauth_eval['is_owner'] && false === $unauth_eval['is_permitted'] && 'unauthorized' === $unauth_eval['status_reason'], 'security: unauthorized customer rejected' );

		$cancelled_order = new \WC_Order( 59, 'wc_order_cancelled', 2, 'kangcutz46@gmail.com', 'cancelled', '59' );
		$cancelled_eval  = WooCommerceDownloadsIntegration::evaluate_download_entry(
			WooCommerceDownloadsTestHarness::order58_entry( null, null ),
			2,
			$cancelled_order,
			$GLOBALS['ad_dl_test_products'][39]
		);
		$assert( false === $cancelled_eval['order_permitted'] && false === $cancelled_eval['is_permitted'] && 'order_not_permitted' === $cancelled_eval['status_reason'], 'security: cancelled order rejected' );

		// 7. Parity across Downloads page, Order Details page, and permission list filter.
		$perm_list = apply_filters( 'woocommerce_permission_list', array(), 2 );
		$assert( 1 === count( $perm_list ) && '' === $perm_list[0]->downloads_remaining, 'permission_list: supplements missing NULL permission #4 cleanly' );
		$dl_eval  = WooCommerceDownloadsIntegration::evaluate_download_entry( WooCommerceDownloadsTestHarness::order58_entry( $perm_list[0]->downloads_remaining, null ), 2, $GLOBALS['ad_dl_test_orders'][58], $GLOBALS['ad_dl_test_products'][39] );
		$ord_eval = WooCommerceDownloadsIntegration::evaluate_download_entry( WooCommerceDownloadsTestHarness::order58_entry( null, null ), 2, $GLOBALS['ad_dl_test_orders'][58], $GLOBALS['ad_dl_test_products'][39] );
		$assert( $dl_eval['is_permitted'] && $ord_eval['is_permitted'] && $dl_eval['download_url'] === $ord_eval['download_url'] && $dl_eval['quota_label'] === $ord_eval['quota_label'], 'parity: Downloads page and Order Details page produce identical validation and download URL' );

		fwrite( STDOUT, "All WooCommerceDownloadsIntegration tests passed.\n" );
	}
}
