<?php
/**
 * Unit & local integration tests for Midtrans webhook SHA-512 verification with
 * separated Signature Secret Key, environment isolation, Get Status API cross-checks,
 * idempotency, and log secret redaction.
 *
 * Compatible with PHPUnit when available and executable standalone via PHP CLI:
 *   php plugins/archondigital-payments/tests/Unit/MidtransSignatureVerificationTest.php
 *
 * @package ArchonDigital\Payments\Tests\Unit
 */

declare( strict_types=1 );

namespace {
	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );
	}

	$GLOBALS['ad_test_options']           = $GLOBALS['ad_test_options'] ?? array();
	$GLOBALS['ad_test_gateways']          = $GLOBALS['ad_test_gateways'] ?? array();
	$GLOBALS['ad_test_logs']              = $GLOBALS['ad_test_logs'] ?? array();
	$GLOBALS['ad_test_orders']            = $GLOBALS['ad_test_orders'] ?? array();
	$GLOBALS['ad_test_transients']        = $GLOBALS['ad_test_transients'] ?? array();
	$GLOBALS['ad_test_db_options']        = $GLOBALS['ad_test_db_options'] ?? array();
	$GLOBALS['ad_test_http_queue']        = $GLOBALS['ad_test_http_queue'] ?? array();
	$GLOBALS['ad_test_http_requests']     = $GLOBALS['ad_test_http_requests'] ?? array();
	$GLOBALS['ad_test_current_user_id']   = $GLOBALS['ad_test_current_user_id'] ?? 0;
	$GLOBALS['ad_test_current_user_caps'] = $GLOBALS['ad_test_current_user_caps'] ?? array();

	if ( ! isset( $GLOBALS['wpdb'] ) || ! is_object( $GLOBALS['wpdb'] ) ) {
		$GLOBALS['wpdb'] = new class() {
			public string $options   = 'wp_options';
			public int $rows_affected = 0;

			public function prepare( string $query, ...$args ): array {
				return array(
					'query' => $query,
					'args'  => $args,
				);
			}

			public function query( $prepared ): int|bool {
				$this->rows_affected = 0;
				if ( ! is_array( $prepared ) ) {
					return false;
				}
				$sql  = (string) ( $prepared['query'] ?? '' );
				$args = $prepared['args'] ?? array();

				if ( false !== strpos( $sql, 'INSERT IGNORE INTO' ) && count( $args ) >= 2 ) {
					$name  = (string) $args[0];
					$value = (string) $args[1];
					if ( ! array_key_exists( $name, $GLOBALS['ad_test_db_options'] ) ) {
						$GLOBALS['ad_test_db_options'][ $name ] = $value;
						$this->rows_affected                    = 1;
						return 1;
					}
					return 0;
				}

				if ( false !== strpos( $sql, 'UPDATE' ) && false !== strpos( $sql, 'SUBSTRING_INDEX' ) && count( $args ) >= 3 ) {
					$new_val = (string) $args[0];
					$name    = (string) $args[1];
					$now     = (int) $args[2];
					if ( array_key_exists( $name, $GLOBALS['ad_test_db_options'] ) ) {
						$parts      = explode( ':', (string) $GLOBALS['ad_test_db_options'][ $name ], 2 );
						$expires_at = isset( $parts[0] ) ? (int) $parts[0] : 0;
						if ( $expires_at < $now ) {
							$GLOBALS['ad_test_db_options'][ $name ] = $new_val;
							$this->rows_affected                    = 1;
							return 1;
						}
					}
					return 0;
				}

				if ( false !== strpos( $sql, 'DELETE FROM' ) && count( $args ) >= 2 ) {
					$name  = (string) $args[0];
					$token = (string) $args[1];
					if ( isset( $GLOBALS['ad_test_db_options'][ $name ] ) && $GLOBALS['ad_test_db_options'][ $name ] === $token ) {
						unset( $GLOBALS['ad_test_db_options'][ $name ] );
						$this->rows_affected = 1;
						return 1;
					}
					return 0;
				}

				return false;
			}
		};
	}

	if ( ! class_exists( 'WooCommerce' ) ) {
		class WooCommerce {}
	}

	if ( ! class_exists( 'WP_Error' ) ) {
		class WP_Error {
			private string $code;
			private string $message;
			private $data;

			public function __construct( string $code = '', string $message = '', $data = '' ) {
				$this->code    = $code;
				$this->message = $message;
				$this->data    = $data;
			}

			public function get_error_code(): string {
				return $this->code;
			}

			public function get_error_message(): string {
				return $this->message;
			}

			public function get_error_data() {
				return $this->data;
			}
		}
	}

	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		class WC_Payment_Gateway {
			public $id                 = '';
			public $icon               = '';
			public $has_fields         = false;
			public $method_title       = '';
			public $method_description = '';
			public $supports           = array();
			public $enabled            = 'no';
			public $title              = '';
			public $description        = '';
			public $form_fields        = array();
			public $settings           = array();

			public function init_form_fields() {}

			public function init_settings() {
				$option_key     = 'woocommerce_' . $this->id . '_settings';
				$stored         = get_option( $option_key, array() );
				$this->settings = is_array( $stored ) ? $stored : array();
			}

			public function get_option( $key, $empty_value = null ) {
				if ( isset( $this->settings[ $key ] ) ) {
					return $this->settings[ $key ];
				}
				return $empty_value ?? '';
			}

			public function is_available() {
				return true;
			}

			public function get_return_url( $order = null ): string {
				$id = is_object( $order ) && method_exists( $order, 'get_id' ) ? (string) $order->get_id() : '0';
				return rtrim( (string) ( $GLOBALS['ad_test_site_url'] ?? 'https://example.test' ), '/' ) . '/checkout/order-received/' . $id . '/';
			}
		}
	}

	if ( ! class_exists( 'WC_Order' ) ) {
		class WC_Order {
			private int $id;
			private string $payment_method;
			private string $currency;
			private float $total;
			private string $status                 = 'pending';
			private string $order_key              = '';
			private int $customer_id               = 0;
			private array $meta                    = array();
			private array $notes                   = array();
			public int $payment_complete_calls     = 0;
			public array $payment_complete_txn_ids = array();

			public function __construct(
				int $id,
				string $payment_method = 'archondigital_midtrans',
				string $currency = 'IDR',
				float $total = 150000.0,
				array $meta = array()
			) {
				$this->id             = $id;
				$this->payment_method = $payment_method;
				$this->currency       = $currency;
				$this->total          = $total;
				$this->order_key      = 'wc_order_test_' . $id;
				$this->meta           = $meta;
			}

			public function get_order_key(): string {
				return $this->order_key;
			}

			public function set_order_key( string $key ): void {
				$this->order_key = $key;
			}

			public function get_customer_id(): int {
				return $this->customer_id;
			}

			public function set_customer_id( int $customer_id ): void {
				$this->customer_id = $customer_id;
			}

			public function get_id(): int {
				return $this->id;
			}

			public function get_payment_method(): string {
				return $this->payment_method;
			}

			public function get_currency(): string {
				return $this->currency;
			}

			public function get_total(): float {
				return $this->total;
			}

			public function get_status(): string {
				return $this->status;
			}

			public function is_paid(): bool {
				return in_array( $this->status, array( 'processing', 'completed' ), true );
			}

			public function has_status( $status ): bool {
				if ( is_array( $status ) ) {
					return in_array( $this->status, $status, true );
				}
				return $this->status === $status;
			}

			public function set_status( string $new_status ): void {
				$this->status = $new_status;
			}

			public function update_status( string $new_status, string $note = '' ): void {
				$this->status = $new_status;
				if ( '' !== $note ) {
					$this->notes[] = $note;
				}
			}

			public function get_meta( string $key, bool $single = true ) {
				return $this->meta[ $key ] ?? '';
			}

			public function update_meta_data( string $key, $value ): void {
				$this->meta[ $key ] = $value;
			}

			public function add_order_note( string $note ): void {
				$this->notes[] = $note;
			}

			public function get_notes(): array {
				return $this->notes;
			}

			public function save(): void {}

			public function payment_complete( string $transaction_id = '' ): bool {
				++$this->payment_complete_calls;
				$this->payment_complete_txn_ids[] = $transaction_id;
				$this->status                     = 'completed';
				return true;
			}

			public function needs_payment(): bool {
				return ! $this->is_paid();
			}

			public function get_items(): array {
				return array();
			}

			public function get_fees(): array {
				return array();
			}

			public function get_shipping_total(): float {
				return 0.0;
			}

			public function get_shipping_tax(): float {
				return 0.0;
			}

			public function get_billing_first_name(): string {
				return 'Budi';
			}

			public function get_billing_last_name(): string {
				return 'Santoso';
			}

			public function get_billing_email(): string {
				return 'budi@example.com';
			}

			public function get_billing_phone(): string {
				return '081234567890';
			}

			public function get_checkout_payment_url( bool $on_checkout = false ): string {
				$base = rtrim( (string) ( $GLOBALS['ad_test_site_url'] ?? 'https://example.test' ), '/' );
				return $base . '/checkout/order-pay/' . $this->id . '/';
			}
		}
	}

	if ( ! class_exists( 'WP_REST_Request' ) ) {
		class WP_REST_Request {
			private string $body = '';

			public function set_body( string $body ): void {
				$this->body = $body;
			}

			public function get_body(): string {
				return $this->body;
			}

			public function get_json_params() {
				$decoded = json_decode( $this->body, true );
				return is_array( $decoded ) ? $decoded : array();
			}
		}
	}

	if ( ! class_exists( 'WP_REST_Response' ) ) {
		class WP_REST_Response {
			private $data;
			private int $status;
			private array $headers;

			public function __construct( $data = null, int $status = 200, array $headers = array() ) {
				$this->data    = $data;
				$this->status  = $status;
				$this->headers = $headers;
			}

			public function get_data() {
				return $this->data;
			}

			public function get_status(): int {
				return $this->status;
			}

			public function get_headers(): array {
				return $this->headers;
			}
		}
	}

	if ( ! function_exists( '__' ) ) {
		function __( string $text, string $domain = 'default' ): string {
			return $text;
		}
	}

	if ( ! function_exists( 'rest_url' ) ) {
		function rest_url( string $path = '' ): string {
			$base = (string) ( $GLOBALS['ad_test_rest_base_url'] ?? 'https://example.test/wp-json/' );
			if ( false !== strpos( $base, '?' ) ) {
				return rtrim( $base, '&' ) . '/' . ltrim( $path, '/' );
			}
			return rtrim( $base, '/' ) . '/' . ltrim( $path, '/' );
		}
	}

	if ( ! function_exists( 'esc_url' ) ) {
		function esc_url( string $url, ?array $protocols = null, string $_context = 'display' ): string {
			$cleaned = trim( $url );
			if ( '' === $cleaned ) {
				return '';
			}
			return filter_var( $cleaned, FILTER_SANITIZE_URL ) ?: '';
		}
	}

	if ( ! function_exists( 'esc_url_raw' ) ) {
		function esc_url_raw( string $url, ?array $protocols = null ): string {
			return esc_url( $url, $protocols, 'db' );
		}
	}

	if ( ! function_exists( 'sanitize_email' ) ) {
		function sanitize_email( string $email ): string {
			return filter_var( trim( $email ), FILTER_SANITIZE_EMAIL ) ?: '';
		}
	}

	if ( ! function_exists( 'wp_generate_password' ) ) {
		function wp_generate_password( int $length = 12, bool $special_chars = true, bool $extra_special_chars = false ): string {
			$chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
			$out   = '';
			for ( $i = 0; $i < $length; $i++ ) {
				$out .= $chars[ ( $i * 7 + 3 ) % strlen( $chars ) ];
			}
			return $out;
		}
	}

	if ( ! function_exists( 'wc_add_notice' ) ) {
		function wc_add_notice( string $message, string $notice_type = 'success' ): void {}
	}

	if ( ! function_exists( 'add_action' ) ) {
		function add_action( string $hook_name, $callback, int $priority = 10, int $accepted_args = 1 ): bool {
			return true;
		}
	}

	if ( ! function_exists( 'add_filter' ) ) {
		function add_filter( string $hook_name, $callback, int $priority = 10, int $accepted_args = 1 ): bool {
			return true;
		}
	}

	if ( ! function_exists( 'get_option' ) ) {
		function get_option( string $option, $default_value = false ) {
			return array_key_exists( $option, $GLOBALS['ad_test_options'] )
				? $GLOBALS['ad_test_options'][ $option ]
				: $default_value;
		}
	}

	if ( ! function_exists( 'sanitize_text_field' ) ) {
		function sanitize_text_field( string $str ): string {
			$filtered = strip_tags( $str );
			$filtered = preg_replace( '/[\r\n\t ]+/', ' ', $filtered ) ?? $filtered;
			return trim( $filtered );
		}
	}

	if ( ! function_exists( 'sanitize_key' ) ) {
		function sanitize_key( string $key ): string {
			$key = strtolower( $key );
			return preg_replace( '/[^a-z0-9_\-]/', '', $key ) ?? '';
		}
	}

	if ( ! function_exists( 'wp_strip_all_tags' ) ) {
		function wp_strip_all_tags( string $text, bool $remove_breaks = false ): string {
			$text = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $text ) ?? $text;
			$text = strip_tags( $text );
			if ( $remove_breaks ) {
				$text = preg_replace( '/[\r\n\t ]+/', ' ', $text ) ?? $text;
			}
			return trim( $text );
		}
	}

	if ( ! function_exists( 'wp_json_encode' ) ) {
		function wp_json_encode( $value, int $flags = 0, int $depth = 512 ) {
			return json_encode( $value, $flags, $depth );
		}
	}

	if ( ! function_exists( 'absint' ) ) {
		function absint( $maybeint ): int {
			return abs( (int) $maybeint );
		}
	}

	if ( ! function_exists( 'is_wp_error' ) ) {
		function is_wp_error( $thing ): bool {
			return $thing instanceof WP_Error;
		}
	}

	if ( ! function_exists( 'wp_remote_request' ) ) {
		function wp_remote_request( string $url, array $args = array() ) {
			$GLOBALS['ad_test_http_requests'][] = array(
				'url'  => $url,
				'args' => $args,
			);
			if ( ! empty( $GLOBALS['ad_test_http_queue'] ) ) {
				return array_shift( $GLOBALS['ad_test_http_queue'] );
			}
			return new WP_Error( 'http_request_failed', 'No queued mock HTTP response.' );
		}
	}

	if ( ! function_exists( 'wp_remote_retrieve_response_code' ) ) {
		function wp_remote_retrieve_response_code( $response ): int {
			return is_array( $response ) && isset( $response['response']['code'] )
				? (int) $response['response']['code']
				: 0;
		}
	}

	if ( ! function_exists( 'wp_remote_retrieve_body' ) ) {
		function wp_remote_retrieve_body( $response ): string {
			return is_array( $response ) && isset( $response['body'] )
				? (string) $response['body']
				: '';
		}
	}

	if ( ! function_exists( 'get_transient' ) ) {
		function get_transient( string $transient ) {
			return array_key_exists( $transient, $GLOBALS['ad_test_transients'] )
				? $GLOBALS['ad_test_transients'][ $transient ]
				: false;
		}
	}

	if ( ! function_exists( 'set_transient' ) ) {
		function set_transient( string $transient, $value, int $expiration = 0 ): bool {
			$GLOBALS['ad_test_transients'][ $transient ] = $value;
			return true;
		}
	}

	if ( ! function_exists( 'delete_transient' ) ) {
		function delete_transient( string $transient ): bool {
			unset( $GLOBALS['ad_test_transients'][ $transient ] );
			return true;
		}
	}

	if ( ! function_exists( 'wc_get_order' ) ) {
		function wc_get_order( $the_order = false ) {
			$id = (int) $the_order;
			return $GLOBALS['ad_test_orders'][ $id ] ?? false;
		}
	}

	if ( ! function_exists( 'wp_unslash' ) ) {
		function wp_unslash( $value ) {
			return $value;
		}
	}

	if ( ! function_exists( 'get_current_user_id' ) ) {
		function get_current_user_id(): int {
			return (int) ( $GLOBALS['ad_test_current_user_id'] ?? 0 );
		}
	}

	if ( ! function_exists( 'current_user_can' ) ) {
		function current_user_can( string $capability, ...$args ): bool {
			return ! empty( $GLOBALS['ad_test_current_user_caps'][ $capability ] );
		}
	}

	if ( ! function_exists( 'wc_get_orders' ) ) {
		function wc_get_orders( array $args = array() ): array {
			return array();
		}
	}

	if ( ! function_exists( 'wc_get_logger' ) ) {
		function wc_get_logger() {
			return new class() {
				public function log( string $level, string $message, array $context = array() ): void {
					$GLOBALS['ad_test_logs'][] = array(
						'level'   => $level,
						'message' => $message,
						'context' => $context,
					);
				}

				public function notice( string $message, array $context = array() ): void {
					$this->log( 'notice', $message, $context );
				}

				public function warning( string $message, array $context = array() ): void {
					$this->log( 'warning', $message, $context );
				}

				public function error( string $message, array $context = array() ): void {
					$this->log( 'error', $message, $context );
				}

				public function info( string $message, array $context = array() ): void {
					$this->log( 'info', $message, $context );
				}

				public function debug( string $message, array $context = array() ): void {
					$this->log( 'debug', $message, $context );
				}
			};
		}
	}

	if ( ! function_exists( 'WC' ) ) {
		function WC() {
			return new class() {
				public function payment_gateways() {
					return new class() {
						public function payment_gateways(): array {
							return $GLOBALS['ad_test_gateways'];
						}
					};
				}
			};
		}
	}
}

namespace ArchonDigital\Payments\Tests\Unit {

	use ArchonDigital\Payments\Gateways\MidtransClient;
	use ArchonDigital\Payments\Gateways\MidtransGateway;
	use ArchonDigital\Payments\Webhooks\MidtransWebhookHandler;

	if ( ! class_exists( MidtransClient::class ) ) {
		require_once dirname( __DIR__, 2 ) . '/src/Gateways/MidtransClient.php';
	}

	if ( ! class_exists( MidtransGateway::class ) ) {
		require_once dirname( __DIR__, 2 ) . '/src/Gateways/MidtransGateway.php';
	}

	if ( ! class_exists( MidtransWebhookHandler::class ) ) {
		require_once dirname( __DIR__, 2 ) . '/src/Webhooks/MidtransWebhookHandler.php';
	}

	/**
	 * Shared integration test harness exercising MidtransWebhookHandler::handle_notification(),
	 * MidtransGateway separated Server/Signature Secret Keys, and MidtransClient Get Status API.
	 */
	final class MidtransWebhookIntegrationHarness {

		public const DUMMY_SANDBOX_SERVER_KEY     = 'SB-Mid-server-DUMMY-API-KEY-ONLY-01';
		public const DUMMY_SANDBOX_SIG_SECRET     = 'SB-Mid-sigsecret-DUMMY-WEBHOOK-KEY-02';
		public const DUMMY_PRODUCTION_SERVER_KEY  = 'Mid-server-DUMMY-PROD-API-KEY-03';
		public const DUMMY_PRODUCTION_SIG_SECRET  = 'Mid-sigsecret-DUMMY-PROD-WEBHOOK-04';

		/**
		 * Boot gateway with separated Server Key and environment-scoped Signature Secret Key(s).
		 *
		 * @param array<string, mixed> $overrides Optional gateway settings overrides.
		 */
		public static function boot_gateway( array $overrides = array() ): MidtransGateway {
			$GLOBALS['ad_test_options']           = array();
			$GLOBALS['ad_test_logs']              = array();
			$GLOBALS['ad_test_orders']            = array();
			$GLOBALS['ad_test_transients']        = array();
			$GLOBALS['ad_test_db_options']        = array();
			$GLOBALS['ad_test_http_queue']        = array();
			$GLOBALS['ad_test_http_requests']     = array();
			$GLOBALS['ad_test_current_user_id']   = 0;
			$GLOBALS['ad_test_current_user_caps'] = array();
			$GLOBALS['ad_test_rest_base_url']     = 'https://example.test/wp-json/';
			$GLOBALS['ad_test_site_url']          = 'https://example.test';

			$temp_gateway = new MidtransGateway();

			$defaults = array(
				'enabled'                         => 'yes',
				'environment'                     => 'sandbox',
				'client_key'                      => 'SB-Mid-client-DUMMY-UNIT-TEST-KEY-99',
				'server_key'                      => self::DUMMY_SANDBOX_SERVER_KEY,
				'sandbox_signature_secret_key'    => self::DUMMY_SANDBOX_SIG_SECRET,
				'production_signature_secret_key' => '',
				'debug_log'                       => 'yes',
			);

			$merged = array_merge( $defaults, $overrides );
			foreach ( array( 'server_key', 'sandbox_signature_secret_key', 'production_signature_secret_key' ) as $secret_field ) {
				if ( isset( $merged[ $secret_field ] ) ) {
					$merged[ $secret_field ] = $temp_gateway->validate_password_field(
						$secret_field,
						(string) $merged[ $secret_field ]
					);
				}
			}

			$GLOBALS['ad_test_options'][ 'woocommerce_' . MidtransGateway::GATEWAY_ID . '_settings' ] = $merged;

			$active_gateway              = new MidtransGateway();
			$GLOBALS['ad_test_gateways'] = array(
				MidtransGateway::GATEWAY_ID => $active_gateway,
			);

			return $active_gateway;
		}

		/**
		 * Register an in-memory pending WC_Order for webhook tests.
		 */
		public static function seed_order( int $order_id, string $midtrans_order_id, float $total = 150000.0, string $currency = 'IDR' ): \WC_Order {
			$order = new \WC_Order(
				$order_id,
				MidtransGateway::GATEWAY_ID,
				$currency,
				$total,
				array(
					MidtransGateway::META_ORDER_ID         => $midtrans_order_id,
					MidtransGateway::META_ORDER_ID_HISTORY => array( $midtrans_order_id ),
				)
			);
			$GLOBALS['ad_test_orders'][ $order_id ] = $order;
			return $order;
		}

		/**
		 * Queue a mock Midtrans Core v2 Get Status API HTTP response.
		 *
		 * @param int                  $http_code HTTP response code.
		 * @param array<string, mixed> $body      JSON response payload.
		 */
		public static function queue_status_api_json( int $http_code, array $body ): void {
			$GLOBALS['ad_test_http_queue'][] = array(
				'response' => array( 'code' => $http_code ),
				'body'     => (string) json_encode( $body ),
			);
		}

		/**
		 * Dispatch a raw JSON webhook payload through MidtransWebhookHandler::handle_notification().
		 */
		public static function dispatch_raw_json( string $raw_json ): \WP_REST_Response {
			$request = new \WP_REST_Request();
			$request->set_body( $raw_json );

			$handler = new MidtransWebhookHandler();
			return $handler->handle_notification( $request );
		}
	}

	if ( class_exists( '\PHPUnit\Framework\TestCase' ) ) {
		/**
		 * PHPUnit test suite for Midtrans webhook signature verification & full handler integration.
		 */
		final class MidtransSignatureVerificationTest extends \PHPUnit\Framework\TestCase {

			private const SAMPLE_SIG_SECRET = MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET;

			// 1–8: Existing unit tests (preserved).
			public function test_valid_signature_passes(): void {
				$order_id     = 'AD-105-x8k2pm';
				$status_code  = '200';
				$gross_amount = '150000.00';
				$signature    = hash( 'sha512', $order_id . $status_code . $gross_amount . self::SAMPLE_SIG_SECRET );

				$result = MidtransWebhookHandler::verify_signature_fields(
					$order_id,
					$status_code,
					$gross_amount,
					$signature,
					self::SAMPLE_SIG_SECRET
				);

				$this->assertTrue( $result['valid'] );
				$this->assertSame( 'valid', $result['reason'] );
			}

			public function test_invalid_signature_fails(): void {
				$result = MidtransWebhookHandler::verify_signature_fields(
					'AD-105-x8k2pm',
					'200',
					'150000.00',
					str_repeat( 'a', 128 ),
					self::SAMPLE_SIG_SECRET
				);

				$this->assertFalse( $result['valid'] );
				$this->assertSame( 'mismatch', $result['reason'] );
			}

			public function test_empty_order_id_fails(): void {
				$signature = hash( 'sha512', '200150000.00' . self::SAMPLE_SIG_SECRET );
				$result    = MidtransWebhookHandler::verify_signature_fields(
					'',
					'200',
					'150000.00',
					$signature,
					self::SAMPLE_SIG_SECRET
				);

				$this->assertFalse( $result['valid'] );
				$this->assertSame( 'missing_order_id', $result['reason'] );
			}

			public function test_empty_status_code_fails(): void {
				$signature = hash( 'sha512', 'AD-105-x8k2pm150000.00' . self::SAMPLE_SIG_SECRET );
				$result    = MidtransWebhookHandler::verify_signature_fields(
					'AD-105-x8k2pm',
					'',
					'150000.00',
					$signature,
					self::SAMPLE_SIG_SECRET
				);

				$this->assertFalse( $result['valid'] );
				$this->assertSame( 'missing_status_code', $result['reason'] );
			}

			public function test_mismatched_gross_amount_fails(): void {
				$signed_sig = hash( 'sha512', 'AD-105-x8k2pm200150000.00' . self::SAMPLE_SIG_SECRET );
				$result     = MidtransWebhookHandler::verify_signature_fields(
					'AD-105-x8k2pm',
					'200',
					'149000.00',
					$signed_sig,
					self::SAMPLE_SIG_SECRET
				);

				$this->assertFalse( $result['valid'] );
				$this->assertSame( 'mismatch', $result['reason'] );
			}

			public function test_missing_server_key_fails(): void {
				$result = MidtransWebhookHandler::verify_signature_fields(
					'AD-105-x8k2pm',
					'200',
					'150000.00',
					str_repeat( '0', 128 ),
					''
				);

				$this->assertFalse( $result['valid'] );
				$this->assertSame( 'missing_server_key', $result['reason'] );
			}

			public function test_decimal_gross_amount_format_is_preserved(): void {
				$raw_body = '{"order_id":"AD-105-x8k2pm","status_code":"200","gross_amount":150000.00}';
				$decoded  = json_decode( $raw_body, true );

				$extracted_numeric = MidtransWebhookHandler::extract_gross_amount_string( is_array( $decoded ) ? $decoded : array(), $raw_body );
				$this->assertSame( '150000.00', $extracted_numeric );

				$extracted_string = MidtransWebhookHandler::extract_gross_amount_string(
					array( 'gross_amount' => '249500.50' ),
					''
				);
				$this->assertSame( '249500.50', $extracted_string );

				$sig = hash( 'sha512', 'AD-105-x8k2pm200' . $extracted_numeric . self::SAMPLE_SIG_SECRET );
				$res = MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '200', $extracted_numeric, $sig, self::SAMPLE_SIG_SECRET );
				$this->assertTrue( $res['valid'] );
			}

			// 9+: Integration & regression tests covering separated keys, Get Status API, environment isolation, and idempotency.
			public function test_handler_accepts_valid_signature_using_separated_signature_secret_key(): void {
				$gateway = MidtransWebhookIntegrationHarness::boot_gateway();
				$this->assertNotSame( $gateway->get_server_key(), $gateway->get_signature_secret_key() );
				$this->assertSame( 'wc_option', $gateway->get_signature_key_source() );

				$order_id     = 'payment_notif_test_G999999_unit';
				$status_code  = '200';
				$gross_amount = '10000.00';
				$signature    = hash( 'sha512', $order_id . $status_code . $gross_amount . MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET );

				$raw_json = (string) json_encode(
					array(
						'order_id'           => $order_id,
						'status_code'        => $status_code,
						'gross_amount'       => $gross_amount,
						'transaction_status' => 'settlement',
						'fraud_status'       => 'accept',
						'signature_key'      => $signature,
						'currency'           => 'IDR',
					)
				);

				$response    = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$logs_joined = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );

				$this->assertSame( 404, $response->get_status() );
				$this->assertStringContainsString( '[signature_verified]', $logs_joined );
				$this->assertStringNotContainsString( MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SERVER_KEY, $logs_joined );
				$this->assertStringNotContainsString( MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET, $logs_joined );
				$this->assertStringNotContainsString( $signature, $logs_joined );
			}

			public function test_handler_rejects_signature_signed_with_server_key_only_when_keys_are_separated(): void {
				MidtransWebhookIntegrationHarness::boot_gateway();

				$order_id       = 'AD-301-sepkey';
				$status_code    = '200';
				$gross_amount   = '150000.00';
				$server_only_sig = hash( 'sha512', $order_id . $status_code . $gross_amount . MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SERVER_KEY );

				$raw_json = (string) json_encode(
					array(
						'order_id'           => $order_id,
						'status_code'        => $status_code,
						'gross_amount'       => $gross_amount,
						'transaction_status' => 'settlement',
						'fraud_status'       => 'accept',
						'signature_key'      => $server_only_sig,
					)
				);

				$response    = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$logs_joined = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );

				$this->assertSame( 401, $response->get_status() );
				$this->assertStringContainsString( '[invalid_signature]', $logs_joined );
				$this->assertStringContainsString( '"sig_matched_server_only":"yes"', $logs_joined );
				$this->assertStringNotContainsString( MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET, $logs_joined );
				$this->assertStringNotContainsString( MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SERVER_KEY, $logs_joined );
			}

			public function test_handler_does_not_silently_fallback_to_server_key_when_signature_secret_key_missing(): void {
				MidtransWebhookIntegrationHarness::boot_gateway(
					array(
						'sandbox_signature_secret_key'    => '',
						'production_signature_secret_key' => '',
					)
				);

				$order_id     = 'AD-302-nosigkey';
				$status_code  = '200';
				$gross_amount = '150000.00';
				$server_sig   = hash( 'sha512', $order_id . $status_code . $gross_amount . MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SERVER_KEY );

				$raw_json = (string) json_encode(
					array(
						'order_id'           => $order_id,
						'status_code'        => $status_code,
						'gross_amount'       => $gross_amount,
						'transaction_status' => 'settlement',
						'signature_key'      => $server_sig,
					)
				);

				$response    = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$logs_joined = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );

				$this->assertSame( 503, $response->get_status() );
				$this->assertStringContainsString( '[signature_secret_key_unconfigured]', $logs_joined );
			}

			public function test_sandbox_and_production_signature_secret_keys_are_isolated(): void {
				// 1) Production rejects Sandbox signature -> 401.
				MidtransWebhookIntegrationHarness::boot_gateway(
					array(
						'environment'                     => 'production',
						'server_key'                      => MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SERVER_KEY,
						'sandbox_signature_secret_key'    => MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET,
						'production_signature_secret_key' => MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SIG_SECRET,
					)
				);

				$order_id     = 'AD-303-envsep';
				$status_code  = '200';
				$gross_amount = '150000.00';
				$sandbox_sig  = hash( 'sha512', $order_id . $status_code . $gross_amount . MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET );
				$prod_sig     = hash( 'sha512', $order_id . $status_code . $gross_amount . MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SIG_SECRET );

				$sandbox_payload = (string) json_encode(
					array(
						'order_id'           => $order_id,
						'status_code'        => $status_code,
						'gross_amount'       => $gross_amount,
						'transaction_status' => 'settlement',
						'signature_key'      => $sandbox_sig,
					)
				);

				$prod_payload = (string) json_encode(
					array(
						'order_id'           => $order_id,
						'status_code'        => $status_code,
						'gross_amount'       => $gross_amount,
						'transaction_status' => 'settlement',
						'signature_key'      => $prod_sig,
					)
				);

				$response = MidtransWebhookIntegrationHarness::dispatch_raw_json( $sandbox_payload );
				$this->assertSame( 401, $response->get_status() );
				$logs_prod_reject = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );
				$this->assertStringNotContainsString( MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SERVER_KEY, $logs_prod_reject );
				$this->assertStringNotContainsString( MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SIG_SECRET, $logs_prod_reject );
				$this->assertStringNotContainsString( $sandbox_sig, $logs_prod_reject );

				// 2) Production with only Sandbox Signature Secret Key set -> 503 (never cross-uses Sandbox key).
				MidtransWebhookIntegrationHarness::boot_gateway(
					array(
						'environment'                     => 'production',
						'server_key'                      => MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SERVER_KEY,
						'sandbox_signature_secret_key'    => MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET,
						'production_signature_secret_key' => '',
					)
				);

				$response_missing_prod = MidtransWebhookIntegrationHarness::dispatch_raw_json( $sandbox_payload );
				$this->assertSame( 503, $response_missing_prod->get_status() );

				// 3) Sandbox rejects Production signature -> 401.
				MidtransWebhookIntegrationHarness::boot_gateway(
					array(
						'environment'                     => 'sandbox',
						'server_key'                      => MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SERVER_KEY,
						'sandbox_signature_secret_key'    => MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET,
						'production_signature_secret_key' => MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SIG_SECRET,
					)
				);

				$response_sandbox_reject = MidtransWebhookIntegrationHarness::dispatch_raw_json( $prod_payload );
				$this->assertSame( 401, $response_sandbox_reject->get_status() );

				// 4) Sandbox with only Production Signature Secret Key set -> 503 (never cross-uses Production key).
				MidtransWebhookIntegrationHarness::boot_gateway(
					array(
						'environment'                     => 'sandbox',
						'server_key'                      => MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SERVER_KEY,
						'sandbox_signature_secret_key'    => '',
						'production_signature_secret_key' => MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SIG_SECRET,
					)
				);

				$response_missing_sandbox = MidtransWebhookIntegrationHarness::dispatch_raw_json( $prod_payload );
				$this->assertSame( 503, $response_missing_sandbox->get_status() );
			}

			public function test_handler_preserves_unquoted_decimal_gross_amount_with_signature_secret_key(): void {
				MidtransWebhookIntegrationHarness::boot_gateway(
					array(
						'sandbox_signature_secret_key' => "  " . MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET . " \n",
					)
				);

				$order_id     = 'AD-202-abcd12';
				$gross_amount = '150000.00';
				$signature    = strtoupper( hash( 'sha512', $order_id . '200' . $gross_amount . MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET ) );

				$raw_json = sprintf(
					'{"order_id":"%s","status_code":200,"gross_amount":150000.00,"transaction_status":"settlement","fraud_status":"accept","signature_key":"%s"}',
					$order_id,
					$signature
				);

				$response = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 404, $response->get_status() );
			}

			public function test_handler_rejects_payment_when_get_status_api_fails_or_mismatches_and_remains_idempotent(): void {
				$gateway = MidtransWebhookIntegrationHarness::boot_gateway();
				$order   = MidtransWebhookIntegrationHarness::seed_order( 50, 'AD-50-abc123', 150000.0, 'IDR' );

				$sig      = hash( 'sha512', 'AD-50-abc123' . '200' . '150000.00' . MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET );
				$raw_json = (string) json_encode(
					array(
						'order_id'           => 'AD-50-abc123',
						'status_code'        => '200',
						'gross_amount'       => '150000.00',
						'transaction_status' => 'settlement',
						'fraud_status'       => 'accept',
						'transaction_id'     => 'txn-midtrans-50',
						'payment_type'       => 'qris',
						'currency'           => 'IDR',
						'signature_key'      => $sig,
					)
				);

				// 1) Get Status API HTTP 500 -> 502, order NOT paid.
				MidtransWebhookIntegrationHarness::queue_status_api_json( 500, array( 'status_message' => 'Internal error' ) );
				$res_api_fail = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 502, $res_api_fail->get_status() );
				$this->assertSame( 0, $order->payment_complete_calls );
				$this->assertSame( 'pending', $order->get_status() );

				// Confirm Get Status API used Server Key (Basic Auth) and Sandbox URL.
				$this->assertCount( 1, $GLOBALS['ad_test_http_requests'] );
				$this->assertStringStartsWith( 'https://api.sandbox.midtrans.com/v2/AD-50-abc123/status', $GLOBALS['ad_test_http_requests'][0]['url'] );
				$this->assertSame(
					'Basic ' . base64_encode( MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SERVER_KEY . ':' ),
					$GLOBALS['ad_test_http_requests'][0]['args']['headers']['Authorization'] ?? ''
				);

				// 2) Get Status API HTTP 404 -> 404, order NOT paid.
				MidtransWebhookIntegrationHarness::queue_status_api_json( 404, array( 'status_message' => 'Transaction does not exist.' ) );
				$res_api_404 = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 404, $res_api_404->get_status() );
				$this->assertSame( 0, $order->payment_complete_calls );

				// 3) Get Status API transport WP_Error -> 502, order NOT paid.
				$GLOBALS['ad_test_http_queue'][] = new \WP_Error( 'http_request_failed', 'cURL timeout connecting to Midtrans.' );
				$res_api_transport               = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 502, $res_api_transport->get_status() );
				$this->assertSame( 0, $order->payment_complete_calls );

				// 4) Get Status API invalid non-JSON body -> 502, order NOT paid.
				$GLOBALS['ad_test_http_queue'][] = array(
					'response' => array( 'code' => 200 ),
					'body'     => 'not-json-payload',
				);
				$res_api_non_json                = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 502, $res_api_non_json->get_status() );
				$this->assertSame( 0, $order->payment_complete_calls );

				// 5) Get Status API returns different order_id -> 409, order NOT paid.
				MidtransWebhookIntegrationHarness::queue_status_api_json(
					200,
					array(
						'order_id'           => 'AD-999-other',
						'gross_amount'       => '150000.00',
						'currency'           => 'IDR',
						'transaction_status' => 'settlement',
						'fraud_status'       => 'accept',
					)
				);
				$res_order_mismatch = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 409, $res_order_mismatch->get_status() );
				$this->assertSame( 0, $order->payment_complete_calls );

				// 6) Get Status API returns different gross_amount -> 400, order NOT paid.
				MidtransWebhookIntegrationHarness::queue_status_api_json(
					200,
					array(
						'order_id'           => 'AD-50-abc123',
						'gross_amount'       => '99000.00',
						'currency'           => 'IDR',
						'transaction_status' => 'settlement',
						'fraud_status'       => 'accept',
					)
				);
				$res_amount_mismatch = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 400, $res_amount_mismatch->get_status() );
				$this->assertSame( 0, $order->payment_complete_calls );

				// 7) Get Status API returns different currency -> 400, order NOT paid.
				MidtransWebhookIntegrationHarness::queue_status_api_json(
					200,
					array(
						'order_id'           => 'AD-50-abc123',
						'gross_amount'       => '150000.00',
						'currency'           => 'USD',
						'transaction_status' => 'settlement',
						'fraud_status'       => 'accept',
					)
				);
				$res_currency_mismatch = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 400, $res_currency_mismatch->get_status() );
				$this->assertSame( 0, $order->payment_complete_calls );

				// 8) Get Status API returns different transaction_status -> 409, order NOT paid.
				MidtransWebhookIntegrationHarness::queue_status_api_json(
					200,
					array(
						'order_id'           => 'AD-50-abc123',
						'gross_amount'       => '150000.00',
						'currency'           => 'IDR',
						'transaction_status' => 'pending',
						'fraud_status'       => 'accept',
					)
				);
				$res_status_mismatch = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 409, $res_status_mismatch->get_status() );
				$this->assertSame( 0, $order->payment_complete_calls );

				// 9) Get Status API returns different fraud_status on capture -> 409, order NOT paid; then matching capture+accept -> 200.
				$capture_order = MidtransWebhookIntegrationHarness::seed_order( 51, 'AD-51-cap123', 200000.0, 'IDR' );
				$cap_sig       = hash( 'sha512', 'AD-51-cap123' . '200' . '200000.00' . MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET );
				$cap_json      = (string) json_encode(
					array(
						'order_id'           => 'AD-51-cap123',
						'status_code'        => '200',
						'gross_amount'       => '200000.00',
						'transaction_status' => 'capture',
						'fraud_status'       => 'accept',
						'transaction_id'     => 'txn-midtrans-51',
						'payment_type'       => 'credit_card',
						'currency'           => 'IDR',
						'signature_key'      => $cap_sig,
					)
				);

				MidtransWebhookIntegrationHarness::queue_status_api_json(
					200,
					array(
						'order_id'           => 'AD-51-cap123',
						'gross_amount'       => '200000.00',
						'currency'           => 'IDR',
						'transaction_status' => 'capture',
						'fraud_status'       => 'deny',
					)
				);
				$res_fraud_mismatch = MidtransWebhookIntegrationHarness::dispatch_raw_json( $cap_json );
				$this->assertSame( 409, $res_fraud_mismatch->get_status() );
				$this->assertSame( 0, $capture_order->payment_complete_calls );

				MidtransWebhookIntegrationHarness::queue_status_api_json(
					200,
					array(
						'order_id'           => 'AD-51-cap123',
						'gross_amount'       => '200000.00',
						'currency'           => 'IDR',
						'transaction_status' => 'capture',
						'fraud_status'       => 'accept',
					)
				);
				$res_capture_ok = MidtransWebhookIntegrationHarness::dispatch_raw_json( $cap_json );
				$this->assertSame( 200, $res_capture_ok->get_status() );
				$this->assertSame( 1, $capture_order->payment_complete_calls );

				// 10) Get Status API matches settlement Order #50 -> 200 webhook_processed, payment_complete runs once.
				MidtransWebhookIntegrationHarness::queue_status_api_json(
					200,
					array(
						'order_id'           => 'AD-50-abc123',
						'gross_amount'       => '150000.00',
						'currency'           => 'IDR',
						'transaction_status' => 'settlement',
						'fraud_status'       => 'accept',
					)
				);
				$res_ok = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 200, $res_ok->get_status() );
				$this->assertSame( 1, $order->payment_complete_calls );
				$this->assertSame( array( 'txn-midtrans-50' ), $order->payment_complete_txn_ids );
				$this->assertSame( 'completed', $order->get_status() );

				// 11) Duplicate retry notification -> 200 already_processed, payment_complete NOT called again, no extra Status API request.
				$api_calls_before_retry = count( $GLOBALS['ad_test_http_requests'] );
				$res_dup                = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 200, $res_dup->get_status() );
				$this->assertSame( array( 'status' => 'already_processed' ), $res_dup->get_data() );
				$this->assertSame( 1, $order->payment_complete_calls );
				$this->assertCount( $api_calls_before_retry, $GLOBALS['ad_test_http_requests'] );

				// 12) Gateway::log() and webhook logs never expose Server Key, Signature Secret Key, or full signatures.
				$gateway->log(
					'notice',
					'Audit leak guard server=' . MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SERVER_KEY . ' sig=' . MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET
				);
				$logs_joined = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );
				$this->assertStringNotContainsString( MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SERVER_KEY, $logs_joined );
				$this->assertStringNotContainsString( MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET, $logs_joined );
				$this->assertStringNotContainsString( $sig, $logs_joined );
				$this->assertStringNotContainsString( $cap_sig, $logs_joined );
			}

			public function test_reconcile_order_covers_settlement_pending_amount_currency_api_failure_and_already_paid(): void {
				MidtransWebhookIntegrationHarness::boot_gateway();
				$handler = new MidtransWebhookHandler();

				// 1) Status pending -> must NOT mark paid or mutate order.
				$order_pending = MidtransWebhookIntegrationHarness::seed_order( 50, 'AD-50-whi11q', 150000.0, 'IDR' );
				MidtransWebhookIntegrationHarness::queue_status_api_json(
					200,
					array(
						'order_id'           => 'AD-50-whi11q',
						'gross_amount'       => '150000.00',
						'currency'           => 'IDR',
						'transaction_status' => 'pending',
					)
				);
				$res_pending = $handler->reconcile_order( 50 );
				$this->assertFalse( $res_pending['ok'] );
				$this->assertSame( 'not_settled', $res_pending['status'] );
				$this->assertSame( 0, $order_pending->payment_complete_calls );
				$this->assertSame( 'pending', $order_pending->get_status() );
				$this->assertSame( array(), $order_pending->get_notes() );

				// 2) Nominal (gross_amount) berbeda -> rejected, order unchanged.
				MidtransWebhookIntegrationHarness::queue_status_api_json(
					200,
					array(
						'order_id'           => 'AD-50-whi11q',
						'gross_amount'       => '100000.00',
						'currency'           => 'IDR',
						'transaction_status' => 'settlement',
					)
				);
				$res_amount = $handler->reconcile_order( 50 );
				$this->assertFalse( $res_amount['ok'] );
				$this->assertSame( 'amount_mismatch', $res_amount['status'] );
				$this->assertSame( 0, $order_pending->payment_complete_calls );
				$this->assertSame( 'pending', $order_pending->get_status() );

				// 3) Currency berbeda -> rejected, order unchanged.
				MidtransWebhookIntegrationHarness::queue_status_api_json(
					200,
					array(
						'order_id'           => 'AD-50-whi11q',
						'gross_amount'       => '150000.00',
						'currency'           => 'USD',
						'transaction_status' => 'settlement',
					)
				);
				$res_currency = $handler->reconcile_order( 50 );
				$this->assertFalse( $res_currency['ok'] );
				$this->assertSame( 'currency_mismatch', $res_currency['status'] );
				$this->assertSame( 0, $order_pending->payment_complete_calls );
				$this->assertSame( 'pending', $order_pending->get_status() );

				// 4) API gagal (HTTP 500 & transport WP_Error) -> rejected, order unchanged.
				MidtransWebhookIntegrationHarness::queue_status_api_json( 500, array( 'status_message' => 'Internal error' ) );
				$res_api_500 = $handler->reconcile_order( 50 );
				$this->assertFalse( $res_api_500['ok'] );
				$this->assertSame( 'status_api_error', $res_api_500['status'] );
				$this->assertSame( 0, $order_pending->payment_complete_calls );

				$GLOBALS['ad_test_http_queue'][] = new \WP_Error( 'http_request_failed', 'Timeout' );
				$res_api_err                     = $handler->reconcile_order( 50 );
				$this->assertFalse( $res_api_err['ok'] );
				$this->assertSame( 'status_api_error', $res_api_err['status'] );
				$this->assertSame( 0, $order_pending->payment_complete_calls );
				$this->assertSame( 'pending', $order_pending->get_status() );

				// 5) Settlement valid -> calls payment_complete($transaction_id) once and records META_PROCESSED_EVENTS.
				MidtransWebhookIntegrationHarness::queue_status_api_json(
					200,
					array(
						'order_id'           => 'AD-50-whi11q',
						'gross_amount'       => '150000.00',
						'currency'           => 'IDR',
						'transaction_status' => 'settlement',
						'fraud_status'       => 'accept',
						'transaction_id'     => 'txn-reconcile-50',
						'payment_type'       => 'qris',
					)
				);
				$res_paid = $handler->reconcile_order( 50 );
				$this->assertTrue( $res_paid['ok'] );
				$this->assertSame( 'paid', $res_paid['status'] );
				$this->assertTrue( $res_paid['payment_complete_ran'] );
				$this->assertSame( 1, $order_pending->payment_complete_calls );
				$this->assertSame( array( 'txn-reconcile-50' ), $order_pending->payment_complete_txn_ids );
				$this->assertSame( 'completed', $order_pending->get_status() );

				// 6) Order sudah dibayar -> already_paid without calling payment_complete() or Get Status API again.
				$http_calls_before_paid = count( $GLOBALS['ad_test_http_requests'] );
				$res_already_paid       = $handler->reconcile_order( 50 );
				$this->assertTrue( $res_already_paid['ok'] );
				$this->assertSame( 'already_paid', $res_already_paid['status'] );
				$this->assertFalse( $res_already_paid['payment_complete_ran'] );
				$this->assertSame( 1, $order_pending->payment_complete_calls );
				$this->assertCount( $http_calls_before_paid, $GLOBALS['ad_test_http_requests'] );
			}

			public function test_snap_notification_override_validation_headers_logging_and_api_isolation(): void {
				$gateway = MidtransWebhookIntegrationHarness::boot_gateway();
				$order   = MidtransWebhookIntegrationHarness::seed_order( 56, 'AD-56-as2k5b', 150000.0, 'IDR' );

				// 1) Valid HTTPS ngrok URL via WordPress rest_url() sends X-Override-Notification and logs non-secret metadata.
				$GLOBALS['ad_test_rest_base_url'] = 'https://53e1-114-8-197-44.ngrok-free.app/wp-json/';
				$GLOBALS['ad_test_site_url']      = 'https://53e1-114-8-197-44.ngrok-free.app';
				MidtransWebhookIntegrationHarness::queue_status_api_json(
					201,
					array(
						'token'        => 'snap-token-ngrok-56',
						'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-ngrok-56',
					)
				);
				$pay_ngrok = $gateway->process_payment( 56 );
				$this->assertSame( 'success', $pay_ngrok['result'] );
				$this->assertSame( 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-ngrok-56', $pay_ngrok['redirect'] );

				$this->assertCount( 1, $GLOBALS['ad_test_http_requests'] );
				$ngrok_req     = $GLOBALS['ad_test_http_requests'][0];
				$ngrok_headers = $ngrok_req['args']['headers'] ?? array();
				$ngrok_body    = json_decode( (string) ( $ngrok_req['args']['body'] ?? '{}' ), true );
				$this->assertSame( 'https://app.sandbox.midtrans.com/snap/v1/transactions', $ngrok_req['url'] );
				$this->assertSame( 'application/json', $ngrok_headers['Accept'] ?? '' );
				$this->assertSame( 'application/json', $ngrok_headers['Content-Type'] ?? '' );
				$this->assertSame(
					'Basic ' . base64_encode( MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SERVER_KEY . ':' ),
					$ngrok_headers['Authorization'] ?? ''
				);
				$this->assertSame(
					'https://53e1-114-8-197-44.ngrok-free.app/wp-json/archondigital-payments/v1/midtrans/notification',
					$ngrok_headers['X-Override-Notification'] ?? ''
				);
				$this->assertSame( 150000, $ngrok_body['transaction_details']['gross_amount'] ?? 0 );
				$this->assertSame( 'budi@example.com', $ngrok_body['customer_details']['email'] ?? '' );
				$this->assertSame(
					'https://53e1-114-8-197-44.ngrok-free.app/checkout/order-received/56/',
					$ngrok_body['callbacks']['finish'] ?? ''
				);
				$this->assertSame(
					'https://53e1-114-8-197-44.ngrok-free.app/checkout/order-pay/56/',
					$ngrok_body['callbacks']['unfinish'] ?? ''
				);

				$logs_ngrok = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );
				$this->assertStringContainsString( 'notification_override=enabled', $logs_ngrok );
				$this->assertStringContainsString( 'notification_host=53e1-114-8-197-44.ngrok-free.app', $logs_ngrok );
				$this->assertStringContainsString( 'notification_path=/wp-json/archondigital-payments/v1/midtrans/notification', $logs_ngrok );
				$this->assertStringNotContainsString( MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SERVER_KEY, $logs_ngrok );
				$this->assertStringNotContainsString( 'Basic ', $logs_ngrok );
				$this->assertStringNotContainsString( 'budi@example.com', $logs_ngrok );

				// 2) Valid HTTPS production domain sends X-Override-Notification.
				$prod_client = new MidtransClient( 'production', MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SERVER_KEY );
				MidtransWebhookIntegrationHarness::queue_status_api_json(
					201,
					array(
						'token'        => 'snap-token-prod-1',
						'redirect_url' => 'https://app.midtrans.com/snap/v2/vtweb/snap-token-prod-1',
					)
				);
				$prod_res = $prod_client->create_snap_transaction(
					array(
						'transaction_details' => array(
							'order_id'     => 'AD-99-prod01',
							'gross_amount' => 250000,
						),
					),
					'https://archondigital.web.id/wp-json/archondigital-payments/v1/midtrans/notification'
				);
				$this->assertIsArray( $prod_res );
				$prod_req = end( $GLOBALS['ad_test_http_requests'] );
				$this->assertSame(
					'https://archondigital.web.id/wp-json/archondigital-payments/v1/midtrans/notification',
					$prod_req['args']['headers']['X-Override-Notification'] ?? ''
				);

				// 3) Invalid URLs are rejected without failing Snap transaction creation.
				$invalid_urls = array(
					'http://53e1-114-8-197-44.ngrok-free.app/wp-json/archondigital-payments/v1/midtrans/notification',
					'https://localhost/wp-json/archondigital-payments/v1/midtrans/notification',
					'https://127.0.0.1/wp-json/archondigital-payments/v1/midtrans/notification',
					'https://[::1]/wp-json/archondigital-payments/v1/midtrans/notification',
					'https://archondigital.test/wp-json/archondigital-payments/v1/midtrans/notification',
					'https://archondigital.local/wp-json/archondigital-payments/v1/midtrans/notification',
					'https://10.0.0.5/wp-json/archondigital-payments/v1/midtrans/notification',
					'https://172.16.0.10/wp-json/archondigital-payments/v1/midtrans/notification',
					'https://192.168.1.20/wp-json/archondigital-payments/v1/midtrans/notification',
					'https://169.254.169.254/wp-json/archondigital-payments/v1/midtrans/notification',
					'https://53e1-114-8-197-44.ngrok-free.app/',
					'https://53e1-114-8-197-44.ngrok-free.app/wp-json/other/route',
					'https://53e1-114-8-197-44.ngrok-free.app/wp-json/archondigital-payments/v1/midtrans/notification/extra',
					'https://user:pass@archondigital.web.id/wp-json/archondigital-payments/v1/midtrans/notification',
					'https://archondigital.web.id/wp-json/archondigital-payments/v1/midtrans/notification#frag',
				);

				foreach ( $invalid_urls as $bad_url ) {
					$GLOBALS['ad_test_logs'] = array();
					$before_count            = count( $GLOBALS['ad_test_http_requests'] );
					MidtransWebhookIntegrationHarness::queue_status_api_json(
						201,
						array(
							'token'        => 'snap-fallback-ok',
							'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-fallback-ok',
						)
					);

					$fallback_client = new MidtransClient(
						'sandbox',
						MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SERVER_KEY,
						static function ( string $level, string $message ) use ( $gateway ): void {
							$gateway->log( $level, $message );
						}
					);
					$fallback_res = $fallback_client->create_snap_transaction(
						array(
							'transaction_details' => array(
								'order_id'     => 'AD-57-fallbk',
								'gross_amount' => 100000,
							),
						),
						$bad_url
					);
					$this->assertIsArray( $fallback_res );
					$this->assertCount( $before_count + 1, $GLOBALS['ad_test_http_requests'] );
					$sent_headers = end( $GLOBALS['ad_test_http_requests'] )['args']['headers'] ?? array();
					$this->assertArrayNotHasKey( 'X-Override-Notification', $sent_headers );
					$this->assertSame(
						'Basic ' . base64_encode( MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SERVER_KEY . ':' ),
						$sent_headers['Authorization'] ?? ''
					);
					$bad_logs = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );
					$this->assertStringContainsString( 'notification_override=disabled', $bad_logs );
				}

				// 4) Equivalent Plain permalink REST URL is accepted, and Get Status API / Refund API never receive X-Override-Notification.
				$plain_check = MidtransClient::validate_notification_override_url(
					'https://archondigital.web.id/index.php?rest_route=/archondigital-payments/v1/midtrans/notification'
				);
				$this->assertTrue( $plain_check['valid'] );

				MidtransWebhookIntegrationHarness::queue_status_api_json( 200, array( 'order_id' => 'AD-56-as2k5b', 'transaction_status' => 'settlement' ) );
				$prod_client->get_transaction_status( 'AD-56-as2k5b' );
				$status_headers = end( $GLOBALS['ad_test_http_requests'] )['args']['headers'] ?? array();
				$this->assertArrayNotHasKey( 'X-Override-Notification', $status_headers );

				MidtransWebhookIntegrationHarness::queue_status_api_json( 200, array( 'status_code' => '200' ) );
				$prod_client->refund_transaction( 'AD-56-as2k5b', array( 'refund_key' => 'rk-1', 'amount' => 150000 ) );
				$refund_headers = end( $GLOBALS['ad_test_http_requests'] )['args']['headers'] ?? array();
				$assert_no_override = ! array_key_exists( 'X-Override-Notification', $refund_headers );
				$this->assertTrue( $assert_no_override );
			}

			public function test_atomic_order_lock_blocks_concurrency_reclaims_expired_and_releases_cleanly(): void {
				MidtransWebhookIntegrationHarness::boot_gateway();
				$order    = MidtransWebhookIntegrationHarness::seed_order( 70, 'AD-70-lock01', 150000.0, 'IDR' );
				$sig      = hash( 'sha512', 'AD-70-lock01200150000.00' . MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET );
				$raw_json = (string) json_encode(
					array(
						'order_id'           => 'AD-70-lock01',
						'status_code'        => '200',
						'gross_amount'       => '150000.00',
						'transaction_status' => 'settlement',
						'fraud_status'       => 'accept',
						'transaction_id'     => 'txn-lock-70',
						'currency'           => 'IDR',
						'signature_key'      => $sig,
					)
				);

				// 1) Active lock in $wpdb->options returns 409 Retry-After: 2 for webhook and concurrent_lock_active for reconcile.
				$GLOBALS['ad_test_db_options']['_ad_midtrans_lock_70'] = ( time() + 15 ) . ':worker-other-token';
				$http_before = count( $GLOBALS['ad_test_http_requests'] );
				$res_locked  = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 409, $res_locked->get_status() );
				$this->assertSame( '2', $res_locked->get_headers()['Retry-After'] ?? '' );
				$this->assertCount( $http_before, $GLOBALS['ad_test_http_requests'] );

				$handler       = new MidtransWebhookHandler();
				$rec_locked    = $handler->reconcile_order( 70 );
				$this->assertFalse( $rec_locked['ok'] );
				$this->assertSame( 'concurrent_lock_active', $rec_locked['status'] );

				// 2) Failed Get Status API releases lock cleanly so retry can proceed.
				$GLOBALS['ad_test_db_options'] = array();
				MidtransWebhookIntegrationHarness::queue_status_api_json( 500, array( 'status_message' => 'Temp error' ) );
				$res_fail = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 502, $res_fail->get_status() );
				$this->assertArrayNotHasKey( '_ad_midtrans_lock_70', $GLOBALS['ad_test_db_options'] );

				// 3) Expired lock is atomically reclaimed and processed cleanly.
				$GLOBALS['ad_test_db_options']['_ad_midtrans_lock_70'] = ( time() - 5 ) . ':stale-token';
				MidtransWebhookIntegrationHarness::queue_status_api_json(
					200,
					array(
						'order_id'           => 'AD-70-lock01',
						'gross_amount'       => '150000.00',
						'currency'           => 'IDR',
						'transaction_status' => 'settlement',
						'fraud_status'       => 'accept',
					)
				);
				$res_reclaimed = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 200, $res_reclaimed->get_status() );
				$this->assertSame( 1, $order->payment_complete_calls );
				$this->assertArrayNotHasKey( '_ad_midtrans_lock_70', $GLOBALS['ad_test_db_options'] );

				// 4) Already-paid order with a new transaction_id short-circuits cleanly without Get Status API call.
				$sig_alt  = hash( 'sha512', 'AD-70-lock01200150000.00' . MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET );
				$alt_json = (string) json_encode(
					array(
						'order_id'           => 'AD-70-lock01',
						'status_code'        => '200',
						'gross_amount'       => '150000.00',
						'transaction_status' => 'settlement',
						'fraud_status'       => 'accept',
						'transaction_id'     => 'txn-lock-70-alt',
						'currency'           => 'IDR',
						'signature_key'      => $sig_alt,
					)
				);
				$http_before_paid = count( $GLOBALS['ad_test_http_requests'] );
				$res_already_paid = MidtransWebhookIntegrationHarness::dispatch_raw_json( $alt_json );
				$this->assertSame( 200, $res_already_paid->get_status() );
				$this->assertSame( 'already_paid', $res_already_paid->get_data()['status'] ?? '' );
				$this->assertCount( $http_before_paid, $GLOBALS['ad_test_http_requests'] );
			}

			public function test_receipt_authorization_enforces_order_key_payment_state_and_customer_ownership(): void {
				$gateway = MidtransWebhookIntegrationHarness::boot_gateway();
				$order   = MidtransWebhookIntegrationHarness::seed_order( 75, 'AD-75-rcpt01', 150000.0, 'IDR' );
				$order->set_order_key( 'wc_order_secret_75' );
				$order->set_customer_id( 42 );

				$this->assertTrue( $gateway->can_access_receipt_order( $order, 'wc_order_secret_75', 42 ) );
				$this->assertFalse( $gateway->can_access_receipt_order( $order, 'wc_order_wrong', 42 ) );
				$this->assertFalse( $gateway->can_access_receipt_order( $order, '', 42 ) );
				$this->assertFalse( $gateway->can_access_receipt_order( $order, 'wc_order_secret_75', 99 ) );
				$this->assertFalse( $gateway->can_access_receipt_order( null, 'wc_order_secret_75', 42 ) );

				$guest_order = MidtransWebhookIntegrationHarness::seed_order( 76, 'AD-76-guest', 150000.0, 'IDR' );
				$guest_order->set_order_key( 'wc_order_guest_76' );
				$this->assertTrue( $gateway->can_access_receipt_order( $guest_order, 'wc_order_guest_76', 0 ) );
				$this->assertFalse( $gateway->can_access_receipt_order( $guest_order, 'wrong', 0 ) );

				$order->payment_complete( 'txn-paid-75' );
				$this->assertFalse( $gateway->can_access_receipt_order( $order, 'wc_order_secret_75', 42 ) );
			}
		}
	} elseif ( PHP_SAPI === 'cli' && realpath( $_SERVER['SCRIPT_FILENAME'] ?? '' ) === __FILE__ ) {
		$sig_secret = MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SIG_SECRET;
		$server_key = MidtransWebhookIntegrationHarness::DUMMY_SANDBOX_SERVER_KEY;
		$assert     = static function ( bool $cond, string $label ): void {
			if ( ! $cond ) {
				fwrite( STDERR, "FAIL: {$label}\n" );
				exit( 1 );
			}
			fwrite( STDOUT, "PASS: {$label}\n" );
		};

		// 1-8: Existing isolated unit tests.
		$valid_sig = hash( 'sha512', 'AD-105-x8k2pm200150000.00' . $sig_secret );
		$assert( MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '200', '150000.00', $valid_sig, $sig_secret )['valid'] === true, 'unit: valid signature' );
		$assert( MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '200', '150000.00', str_repeat( 'a', 128 ), $sig_secret )['valid'] === false, 'unit: invalid signature' );
		$assert( MidtransWebhookHandler::verify_signature_fields( '', '200', '150000.00', $valid_sig, $sig_secret )['reason'] === 'missing_order_id', 'unit: empty order_id' );
		$assert( MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '', '150000.00', $valid_sig, $sig_secret )['reason'] === 'missing_status_code', 'unit: empty status_code' );
		$assert( MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '200', '149000.00', $valid_sig, $sig_secret )['reason'] === 'mismatch', 'unit: mismatched gross_amount' );
		$assert( MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '200', '150000.00', $valid_sig, '' )['reason'] === 'missing_server_key', 'unit: missing key' );

		$raw_body  = '{"order_id":"AD-105-x8k2pm","status_code":"200","gross_amount":150000.00}';
		$extracted = MidtransWebhookHandler::extract_gross_amount_string( json_decode( $raw_body, true ), $raw_body );
		$assert( '150000.00' === $extracted, 'unit: decimal gross_amount preserved from unquoted JSON token' );
		$assert( '249500.50' === MidtransWebhookHandler::extract_gross_amount_string( array( 'gross_amount' => '249500.50' ), '' ), 'unit: decimal gross_amount preserved from string' );

		// 9: Separated Server Key vs Signature Secret Key — valid signature using Signature Secret Key passes.
		$gateway = MidtransWebhookIntegrationHarness::boot_gateway();
		$assert( $gateway->get_server_key() !== $gateway->get_signature_secret_key(), 'integration: server_key and signature_secret_key are distinct' );
		$assert( 'wc_option' === $gateway->get_signature_key_source(), 'integration: active signature_secret_key source is wc_option' );

		$test_sig  = hash( 'sha512', 'payment_notif_test_G999999_unit' . '200' . '10000.00' . $sig_secret );
		$test_json = (string) json_encode(
			array(
				'order_id'           => 'payment_notif_test_G999999_unit',
				'status_code'        => '200',
				'gross_amount'       => '10000.00',
				'transaction_status' => 'settlement',
				'fraud_status'       => 'accept',
				'signature_key'      => $test_sig,
				'currency'           => 'IDR',
			)
		);
		$res_valid = MidtransWebhookIntegrationHarness::dispatch_raw_json( $test_json );
		$logs_ok   = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );
		$assert( 404 === $res_valid->get_status(), 'integration: valid signature with Signature Secret Key passes check (HTTP 404 order_not_found)' );
		$assert( false !== strpos( $logs_ok, '[signature_verified]' ), 'integration: signature_verified logged' );
		$assert( false === strpos( $logs_ok, $sig_secret ) && false === strpos( $logs_ok, $server_key ) && false === strpos( $logs_ok, $test_sig ), 'integration: no raw keys or full signature in logs' );

		// 10: Signature valid only with Server Key is rejected (HTTP 401) when keys are separated.
		MidtransWebhookIntegrationHarness::boot_gateway();
		$srv_only_sig  = hash( 'sha512', 'AD-301-sepkey' . '200' . '150000.00' . $server_key );
		$srv_only_json = (string) json_encode(
			array(
				'order_id'           => 'AD-301-sepkey',
				'status_code'        => '200',
				'gross_amount'       => '150000.00',
				'transaction_status' => 'settlement',
				'signature_key'      => $srv_only_sig,
			)
		);
		$res_srv_only  = MidtransWebhookIntegrationHarness::dispatch_raw_json( $srv_only_json );
		$logs_srv_only = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );
		$assert( 401 === $res_srv_only->get_status(), 'integration: signature signed with Server Key only is rejected (HTTP 401)' );
		$assert( false !== strpos( $logs_srv_only, '"sig_matched_server_only":"yes"' ), 'integration: diagnostic flags signature matched Server Key instead of Signature Secret Key' );

		// 11: Missing Signature Secret Key does NOT silently fall back to Server Key (HTTP 503).
		MidtransWebhookIntegrationHarness::boot_gateway(
			array(
				'sandbox_signature_secret_key'    => '',
				'production_signature_secret_key' => '',
			)
		);
		$res_no_sig_key = MidtransWebhookIntegrationHarness::dispatch_raw_json( $srv_only_json );
		$assert( 503 === $res_no_sig_key->get_status(), 'integration: missing Signature Secret Key returns HTTP 503 without falling back to Server Key' );

		// 12: Sandbox vs Production isolation (bidirectional 401 & 503).
		MidtransWebhookIntegrationHarness::boot_gateway(
			array(
				'environment'                     => 'production',
				'server_key'                      => MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SERVER_KEY,
				'sandbox_signature_secret_key'    => $sig_secret,
				'production_signature_secret_key' => MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SIG_SECRET,
			)
		);
		$sandbox_env_sig  = hash( 'sha512', 'AD-303-envsep200150000.00' . $sig_secret );
		$prod_env_sig     = hash( 'sha512', 'AD-303-envsep200150000.00' . MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SIG_SECRET );
		$sandbox_env_json = (string) json_encode(
			array(
				'order_id'           => 'AD-303-envsep',
				'status_code'        => '200',
				'gross_amount'       => '150000.00',
				'transaction_status' => 'settlement',
				'signature_key'      => $sandbox_env_sig,
			)
		);
		$prod_env_json    = (string) json_encode(
			array(
				'order_id'           => 'AD-303-envsep',
				'status_code'        => '200',
				'gross_amount'       => '150000.00',
				'transaction_status' => 'settlement',
				'signature_key'      => $prod_env_sig,
			)
		);
		$assert( 401 === MidtransWebhookIntegrationHarness::dispatch_raw_json( $sandbox_env_json )->get_status(), 'integration: sandbox signature rejected when environment is production (HTTP 401)' );

		MidtransWebhookIntegrationHarness::boot_gateway(
			array(
				'environment'                     => 'production',
				'server_key'                      => MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SERVER_KEY,
				'sandbox_signature_secret_key'    => $sig_secret,
				'production_signature_secret_key' => '',
			)
		);
		$assert( 503 === MidtransWebhookIntegrationHarness::dispatch_raw_json( $sandbox_env_json )->get_status(), 'integration: production missing own Signature Secret Key returns HTTP 503 despite sandbox key present' );

		MidtransWebhookIntegrationHarness::boot_gateway(
			array(
				'environment'                     => 'sandbox',
				'server_key'                      => $server_key,
				'sandbox_signature_secret_key'    => $sig_secret,
				'production_signature_secret_key' => MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SIG_SECRET,
			)
		);
		$assert( 401 === MidtransWebhookIntegrationHarness::dispatch_raw_json( $prod_env_json )->get_status(), 'integration: production signature rejected when environment is sandbox (HTTP 401)' );

		MidtransWebhookIntegrationHarness::boot_gateway(
			array(
				'environment'                     => 'sandbox',
				'server_key'                      => $server_key,
				'sandbox_signature_secret_key'    => '',
				'production_signature_secret_key' => MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SIG_SECRET,
			)
		);
		$assert( 503 === MidtransWebhookIntegrationHarness::dispatch_raw_json( $prod_env_json )->get_status(), 'integration: sandbox missing own Signature Secret Key returns HTTP 503 despite production key present' );

		// 13: Unquoted decimal gross_amount + uppercase hex + key whitespace trimming.
		MidtransWebhookIntegrationHarness::boot_gateway(
			array(
				'sandbox_signature_secret_key' => "  " . $sig_secret . " \n",
			)
		);
		$upper_sig = strtoupper( hash( 'sha512', 'AD-202-abcd12' . '200' . '150000.00' . $sig_secret ) );
		$num_json  = '{"order_id":"AD-202-abcd12","status_code":200,"gross_amount":150000.00,"transaction_status":"settlement","fraud_status":"accept","signature_key":"' . $upper_sig . '"}';
		$res_num   = MidtransWebhookIntegrationHarness::dispatch_raw_json( $num_json );
		$assert( 404 === $res_num->get_status(), 'integration: unquoted numeric gross_amount & uppercase signature pass handler' );

		// 14: Get Status API failures & complete field checks (order_id, gross_amount, currency, transaction_status, fraud_status) + payment_complete + idempotency.
		$active_gw   = MidtransWebhookIntegrationHarness::boot_gateway();
		$order       = MidtransWebhookIntegrationHarness::seed_order( 50, 'AD-50-abc123', 150000.0, 'IDR' );
		$order_sig   = hash( 'sha512', 'AD-50-abc123' . '200' . '150000.00' . $sig_secret );
		$order_json  = (string) json_encode(
			array(
				'order_id'           => 'AD-50-abc123',
				'status_code'        => '200',
				'gross_amount'       => '150000.00',
				'transaction_status' => 'settlement',
				'fraud_status'       => 'accept',
				'transaction_id'     => 'txn-midtrans-50',
				'payment_type'       => 'qris',
				'currency'           => 'IDR',
				'signature_key'      => $order_sig,
			)
		);

		MidtransWebhookIntegrationHarness::queue_status_api_json( 500, array( 'status_message' => 'API error' ) );
		$assert( 502 === MidtransWebhookIntegrationHarness::dispatch_raw_json( $order_json )->get_status() && 0 === $order->payment_complete_calls, 'integration: Get Status API HTTP 500 rejects payment (HTTP 502)' );

		MidtransWebhookIntegrationHarness::queue_status_api_json( 404, array( 'status_message' => 'Not found' ) );
		$assert( 404 === MidtransWebhookIntegrationHarness::dispatch_raw_json( $order_json )->get_status() && 0 === $order->payment_complete_calls, 'integration: Get Status API HTTP 404 rejects payment (HTTP 404)' );

		$GLOBALS['ad_test_http_queue'][] = new \WP_Error( 'http_request_failed', 'Connection timed out' );
		$assert( 502 === MidtransWebhookIntegrationHarness::dispatch_raw_json( $order_json )->get_status() && 0 === $order->payment_complete_calls, 'integration: Get Status API transport WP_Error rejects payment (HTTP 502)' );

		$GLOBALS['ad_test_http_queue'][] = array(
			'response' => array( 'code' => 200 ),
			'body'     => 'invalid-non-json',
		);
		$assert( 502 === MidtransWebhookIntegrationHarness::dispatch_raw_json( $order_json )->get_status() && 0 === $order->payment_complete_calls, 'integration: Get Status API invalid non-JSON rejects payment (HTTP 502)' );

		MidtransWebhookIntegrationHarness::queue_status_api_json(
			200,
			array(
				'order_id'           => 'AD-999-other',
				'gross_amount'       => '150000.00',
				'currency'           => 'IDR',
				'transaction_status' => 'settlement',
				'fraud_status'       => 'accept',
			)
		);
		$assert( 409 === MidtransWebhookIntegrationHarness::dispatch_raw_json( $order_json )->get_status() && 0 === $order->payment_complete_calls, 'integration: Get Status API order_id mismatch rejects payment (HTTP 409)' );

		MidtransWebhookIntegrationHarness::queue_status_api_json(
			200,
			array(
				'order_id'           => 'AD-50-abc123',
				'gross_amount'       => '99000.00',
				'currency'           => 'IDR',
				'transaction_status' => 'settlement',
				'fraud_status'       => 'accept',
			)
		);
		$assert( 400 === MidtransWebhookIntegrationHarness::dispatch_raw_json( $order_json )->get_status() && 0 === $order->payment_complete_calls, 'integration: Get Status API gross_amount mismatch rejects payment (HTTP 400)' );

		MidtransWebhookIntegrationHarness::queue_status_api_json(
			200,
			array(
				'order_id'           => 'AD-50-abc123',
				'gross_amount'       => '150000.00',
				'currency'           => 'USD',
				'transaction_status' => 'settlement',
				'fraud_status'       => 'accept',
			)
		);
		$assert( 400 === MidtransWebhookIntegrationHarness::dispatch_raw_json( $order_json )->get_status() && 0 === $order->payment_complete_calls, 'integration: Get Status API currency mismatch rejects payment (HTTP 400)' );

		MidtransWebhookIntegrationHarness::queue_status_api_json(
			200,
			array(
				'order_id'           => 'AD-50-abc123',
				'gross_amount'       => '150000.00',
				'currency'           => 'IDR',
				'transaction_status' => 'pending',
				'fraud_status'       => 'accept',
			)
		);
		$assert( 409 === MidtransWebhookIntegrationHarness::dispatch_raw_json( $order_json )->get_status() && 0 === $order->payment_complete_calls, 'integration: Get Status API transaction_status mismatch rejects payment (HTTP 409)' );

		$capture_order = MidtransWebhookIntegrationHarness::seed_order( 51, 'AD-51-cap123', 200000.0, 'IDR' );
		$capture_sig   = hash( 'sha512', 'AD-51-cap123' . '200' . '200000.00' . $sig_secret );
		$capture_json  = (string) json_encode(
			array(
				'order_id'           => 'AD-51-cap123',
				'status_code'        => '200',
				'gross_amount'       => '200000.00',
				'transaction_status' => 'capture',
				'fraud_status'       => 'accept',
				'transaction_id'     => 'txn-midtrans-51',
				'payment_type'       => 'credit_card',
				'currency'           => 'IDR',
				'signature_key'      => $capture_sig,
			)
		);
		MidtransWebhookIntegrationHarness::queue_status_api_json(
			200,
			array(
				'order_id'           => 'AD-51-cap123',
				'gross_amount'       => '200000.00',
				'currency'           => 'IDR',
				'transaction_status' => 'capture',
				'fraud_status'       => 'deny',
			)
		);
		$assert( 409 === MidtransWebhookIntegrationHarness::dispatch_raw_json( $capture_json )->get_status() && 0 === $capture_order->payment_complete_calls, 'integration: Get Status API fraud_status mismatch on capture rejects payment (HTTP 409)' );

		MidtransWebhookIntegrationHarness::queue_status_api_json(
			200,
			array(
				'order_id'           => 'AD-51-cap123',
				'gross_amount'       => '200000.00',
				'currency'           => 'IDR',
				'transaction_status' => 'capture',
				'fraud_status'       => 'accept',
			)
		);
		$assert( 200 === MidtransWebhookIntegrationHarness::dispatch_raw_json( $capture_json )->get_status() && 1 === $capture_order->payment_complete_calls, 'integration: Get Status API verified capture+accept completes order once' );

		MidtransWebhookIntegrationHarness::queue_status_api_json(
			200,
			array(
				'order_id'           => 'AD-50-abc123',
				'gross_amount'       => '150000.00',
				'currency'           => 'IDR',
				'transaction_status' => 'settlement',
				'fraud_status'       => 'accept',
			)
		);
		$assert(
			200 === MidtransWebhookIntegrationHarness::dispatch_raw_json( $order_json )->get_status()
			&& 1 === $order->payment_complete_calls
			&& array( 'txn-midtrans-50' ) === $order->payment_complete_txn_ids,
			'integration: verified Signature Secret Key + Get Status API completes order once'
		);

		$http_count_before_dup = count( $GLOBALS['ad_test_http_requests'] );
		$dup_res               = MidtransWebhookIntegrationHarness::dispatch_raw_json( $order_json );
		$assert(
			200 === $dup_res->get_status()
			&& 1 === $order->payment_complete_calls
			&& count( $GLOBALS['ad_test_http_requests'] ) === $http_count_before_dup,
			'integration: duplicate webhook stays idempotent without re-calling payment_complete or Status API'
		);

		$active_gw->log( 'notice', 'Redaction check server=' . $server_key . ' sig=' . $sig_secret );
		$all_logs = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );
		$assert(
			false === strpos( $all_logs, $sig_secret )
			&& false === strpos( $all_logs, $server_key )
			&& false === strpos( $all_logs, MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SIG_SECRET )
			&& false === strpos( $all_logs, MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SERVER_KEY )
			&& false === strpos( $all_logs, $order_sig )
			&& false === strpos( $all_logs, $capture_sig )
			&& false === strpos( $all_logs, $srv_only_sig ),
			'integration: logs never expose Server Key, Signature Secret Key, or full signature'
		);

		// 15: Admin reconciliation via Get Status API (settlement valid, pending, amount mismatch, currency mismatch, API failure, already paid).
		MidtransWebhookIntegrationHarness::boot_gateway();
		$reconcile_handler = new MidtransWebhookHandler();
		$rec_order         = MidtransWebhookIntegrationHarness::seed_order( 50, 'AD-50-whi11q', 150000.0, 'IDR' );

		MidtransWebhookIntegrationHarness::queue_status_api_json(
			200,
			array(
				'order_id'           => 'AD-50-whi11q',
				'gross_amount'       => '150000.00',
				'currency'           => 'IDR',
				'transaction_status' => 'pending',
			)
		);
		$rec_pending = $reconcile_handler->reconcile_order( 50 );
		$assert( false === $rec_pending['ok'] && 'not_settled' === $rec_pending['status'] && 0 === $rec_order->payment_complete_calls && 'pending' === $rec_order->get_status(), 'reconcile: pending status does not alter order or call payment_complete' );

		MidtransWebhookIntegrationHarness::queue_status_api_json(
			200,
			array(
				'order_id'           => 'AD-50-whi11q',
				'gross_amount'       => '125000.00',
				'currency'           => 'IDR',
				'transaction_status' => 'settlement',
			)
		);
		$rec_amount = $reconcile_handler->reconcile_order( 50 );
		$assert( false === $rec_amount['ok'] && 'amount_mismatch' === $rec_amount['status'] && 0 === $rec_order->payment_complete_calls, 'reconcile: gross_amount mismatch rejected without altering order' );

		MidtransWebhookIntegrationHarness::queue_status_api_json(
			200,
			array(
				'order_id'           => 'AD-50-whi11q',
				'gross_amount'       => '150000.00',
				'currency'           => 'USD',
				'transaction_status' => 'settlement',
			)
		);
		$rec_curr = $reconcile_handler->reconcile_order( 50 );
		$assert( false === $rec_curr['ok'] && 'currency_mismatch' === $rec_curr['status'] && 0 === $rec_order->payment_complete_calls, 'reconcile: currency mismatch rejected without altering order' );

		$GLOBALS['ad_test_http_queue'][] = new \WP_Error( 'http_request_failed', 'Timeout' );
		$rec_api_fail                    = $reconcile_handler->reconcile_order( 50 );
		$assert( false === $rec_api_fail['ok'] && 'status_api_error' === $rec_api_fail['status'] && 0 === $rec_order->payment_complete_calls, 'reconcile: API failure rejected without altering order' );

		MidtransWebhookIntegrationHarness::queue_status_api_json(
			200,
			array(
				'order_id'           => 'AD-50-whi11q',
				'gross_amount'       => '150000.00',
				'currency'           => 'IDR',
				'transaction_status' => 'settlement',
				'fraud_status'       => 'accept',
				'transaction_id'     => 'txn-reconcile-50',
				'payment_type'       => 'qris',
			)
		);
		$rec_ok = $reconcile_handler->reconcile_order( 50 );
		$assert(
			true === $rec_ok['ok']
			&& 'paid' === $rec_ok['status']
			&& true === $rec_ok['payment_complete_ran']
			&& 1 === $rec_order->payment_complete_calls
			&& array( 'txn-reconcile-50' ) === $rec_order->payment_complete_txn_ids
			&& 'completed' === $rec_order->get_status(),
			'reconcile: valid settlement completes order via payment_complete once'
		);

		$rec_http_before = count( $GLOBALS['ad_test_http_requests'] );
		$rec_already     = $reconcile_handler->reconcile_order( 50 );
		$assert(
			true === $rec_already['ok']
			&& 'already_paid' === $rec_already['status']
			&& false === $rec_already['payment_complete_ran']
			&& 1 === $rec_order->payment_complete_calls
			&& count( $GLOBALS['ad_test_http_requests'] ) === $rec_http_before,
			'reconcile: already-paid order is idempotent without calling payment_complete or Status API'
		);

		$rec_logs = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );
		$assert(
			false === strpos( $rec_logs, $server_key ) && false === strpos( $rec_logs, $sig_secret ),
			'reconcile: logs never expose Server Key or Signature Secret Key'
		);

		// 16: Snap X-Override-Notification URL validation, header injection, fallback & API isolation.
		$snap_gw    = MidtransWebhookIntegrationHarness::boot_gateway();
		$snap_order = MidtransWebhookIntegrationHarness::seed_order( 56, 'AD-56-as2k5b', 150000.0, 'IDR' );
		$GLOBALS['ad_test_rest_base_url'] = 'https://53e1-114-8-197-44.ngrok-free.app/wp-json/';
		$GLOBALS['ad_test_site_url']      = 'https://53e1-114-8-197-44.ngrok-free.app';
		MidtransWebhookIntegrationHarness::queue_status_api_json(
			201,
			array(
				'token'        => 'snap-token-ngrok-56',
				'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-ngrok-56',
			)
		);
		$snap_pay_res = $snap_gw->process_payment( 56 );
		$snap_req     = $GLOBALS['ad_test_http_requests'][0] ?? array();
		$snap_headers = $snap_req['args']['headers'] ?? array();
		$snap_body    = json_decode( (string) ( $snap_req['args']['body'] ?? '{}' ), true );
		$snap_logs    = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );
		$assert(
			'success' === ( $snap_pay_res['result'] ?? '' )
			&& 'https://53e1-114-8-197-44.ngrok-free.app/wp-json/archondigital-payments/v1/midtrans/notification' === ( $snap_headers['X-Override-Notification'] ?? '' )
			&& 'application/json' === ( $snap_headers['Accept'] ?? '' )
			&& 'application/json' === ( $snap_headers['Content-Type'] ?? '' )
			&& ( 'Basic ' . base64_encode( $server_key . ':' ) ) === ( $snap_headers['Authorization'] ?? '' ),
			'snap: valid HTTPS ngrok rest_url sends X-Override-Notification and preserves standard/Authorization headers'
		);
		$assert(
			150000 === ( $snap_body['transaction_details']['gross_amount'] ?? 0 )
			&& 'https://53e1-114-8-197-44.ngrok-free.app/checkout/order-received/56/' === ( $snap_body['callbacks']['finish'] ?? '' ),
			'snap: payload and customer callbacks remain unchanged'
		);
		$assert(
			false !== strpos( $snap_logs, 'notification_override=enabled' )
			&& false !== strpos( $snap_logs, 'notification_host=53e1-114-8-197-44.ngrok-free.app' )
			&& false !== strpos( $snap_logs, 'notification_path=/wp-json/archondigital-payments/v1/midtrans/notification' )
			&& false === strpos( $snap_logs, $server_key )
			&& false === strpos( $snap_logs, 'Basic ' )
			&& false === strpos( $snap_logs, 'budi@example.com' ),
			'snap: logs non-secret notification_override diagnostics without secrets or customer PII'
		);

		$prod_client = new MidtransClient( 'production', MidtransWebhookIntegrationHarness::DUMMY_PRODUCTION_SERVER_KEY );
		MidtransWebhookIntegrationHarness::queue_status_api_json(
			201,
			array(
				'token'        => 'snap-token-prod',
				'redirect_url' => 'https://app.midtrans.com/snap/v2/vtweb/snap-token-prod',
			)
		);
		$prod_client->create_snap_transaction(
			array( 'transaction_details' => array( 'order_id' => 'AD-99-prod01', 'gross_amount' => 250000 ) ),
			'https://archondigital.web.id/wp-json/archondigital-payments/v1/midtrans/notification'
		);
		$prod_headers = end( $GLOBALS['ad_test_http_requests'] )['args']['headers'] ?? array();
		$assert(
			'https://archondigital.web.id/wp-json/archondigital-payments/v1/midtrans/notification' === ( $prod_headers['X-Override-Notification'] ?? '' ),
			'snap: valid HTTPS production URL sends X-Override-Notification'
		);

		$rejected_cases = array(
			'http'        => 'http://53e1-114-8-197-44.ngrok-free.app/wp-json/archondigital-payments/v1/midtrans/notification',
			'localhost'   => 'https://localhost/wp-json/archondigital-payments/v1/midtrans/notification',
			'127.0.0.1'   => 'https://127.0.0.1/wp-json/archondigital-payments/v1/midtrans/notification',
			'ipv6_loop'   => 'https://[::1]/wp-json/archondigital-payments/v1/midtrans/notification',
			'dot_test'    => 'https://archondigital.test/wp-json/archondigital-payments/v1/midtrans/notification',
			'dot_local'   => 'https://archondigital.local/wp-json/archondigital-payments/v1/midtrans/notification',
			'private_10'  => 'https://10.0.0.5/wp-json/archondigital-payments/v1/midtrans/notification',
			'private_172' => 'https://172.16.0.10/wp-json/archondigital-payments/v1/midtrans/notification',
			'private_192' => 'https://192.168.1.20/wp-json/archondigital-payments/v1/midtrans/notification',
			'root_path'   => 'https://53e1-114-8-197-44.ngrok-free.app/',
			'wrong_path'  => 'https://53e1-114-8-197-44.ngrok-free.app/wp-json/other/route',
			'userinfo'    => 'https://user:pass@archondigital.web.id/wp-json/archondigital-payments/v1/midtrans/notification',
			'fragment'    => 'https://archondigital.web.id/wp-json/archondigital-payments/v1/midtrans/notification#frag',
		);

		foreach ( $rejected_cases as $case_label => $bad_url ) {
			$GLOBALS['ad_test_logs'] = array();
			MidtransWebhookIntegrationHarness::queue_status_api_json(
				201,
				array(
					'token'        => 'snap-token-fallback',
					'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-fallback',
				)
			);
			$fb_client = new MidtransClient(
				'sandbox',
				$server_key,
				static function ( string $level, string $message ) use ( $snap_gw ): void {
					$snap_gw->log( $level, $message );
				}
			);
			$fb_res     = $fb_client->create_snap_transaction(
				array( 'transaction_details' => array( 'order_id' => 'AD-57-fallbk', 'gross_amount' => 100000 ) ),
				$bad_url
			);
			$fb_headers = end( $GLOBALS['ad_test_http_requests'] )['args']['headers'] ?? array();
			$fb_logs    = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );
			$assert(
				is_array( $fb_res )
				&& ! array_key_exists( 'X-Override-Notification', $fb_headers )
				&& ( 'Basic ' . base64_encode( $server_key . ':' ) ) === ( $fb_headers['Authorization'] ?? '' )
				&& false !== strpos( $fb_logs, 'notification_override=disabled' ),
				'snap: invalid URL (' . $case_label . ') omits X-Override-Notification, logs disabled warning, and does not fail request'
			);
		}

		$assert(
			true === MidtransClient::validate_notification_override_url( 'https://archondigital.web.id/index.php?rest_route=/archondigital-payments/v1/midtrans/notification' )['valid'],
			'snap: equivalent Plain permalink ?rest_route= REST URL is accepted'
		);

		MidtransWebhookIntegrationHarness::queue_status_api_json( 200, array( 'order_id' => 'AD-56-as2k5b', 'transaction_status' => 'settlement' ) );
		$prod_client->get_transaction_status( 'AD-56-as2k5b' );
		$status_req_headers = end( $GLOBALS['ad_test_http_requests'] )['args']['headers'] ?? array();
		$assert(
			! array_key_exists( 'X-Override-Notification', $status_req_headers ),
			'snap: Get Status API never includes X-Override-Notification header'
		);

		MidtransWebhookIntegrationHarness::queue_status_api_json( 200, array( 'status_code' => '200' ) );
		$prod_client->refund_transaction( 'AD-56-as2k5b', array( 'refund_key' => 'rk-1', 'amount' => 150000 ) );
		$refund_req_headers = end( $GLOBALS['ad_test_http_requests'] )['args']['headers'] ?? array();
		$assert(
			! array_key_exists( 'X-Override-Notification', $refund_req_headers ),
			'snap: Refund API never includes X-Override-Notification header'
		);

		// 17 (PAY-01): Atomic DB lock contention (409 + Retry-After), lock release on failure, expired lock takeover, and already-paid skip.
		MidtransWebhookIntegrationHarness::boot_gateway();
		$lock_order = MidtransWebhookIntegrationHarness::seed_order( 70, 'AD-70-lock01', 150000.0, 'IDR' );
		$lock_sig   = hash( 'sha512', 'AD-70-lock01200150000.00' . $sig_secret );
		$lock_json  = (string) json_encode(
			array(
				'order_id'           => 'AD-70-lock01',
				'status_code'        => '200',
				'gross_amount'       => '150000.00',
				'transaction_status' => 'settlement',
				'fraud_status'       => 'accept',
				'transaction_id'     => 'txn-lock-70',
				'currency'           => 'IDR',
				'signature_key'      => $lock_sig,
			)
		);

		$GLOBALS['ad_test_db_options']['_ad_midtrans_lock_70'] = ( time() + 15 ) . ':worker-other-token';
		$lock_http_before = count( $GLOBALS['ad_test_http_requests'] );
		$res_lock_409     = MidtransWebhookIntegrationHarness::dispatch_raw_json( $lock_json );
		$assert(
			409 === $res_lock_409->get_status()
			&& '2' === ( $res_lock_409->get_headers()['Retry-After'] ?? '' )
			&& count( $GLOBALS['ad_test_http_requests'] ) === $lock_http_before,
			'pay-01: active atomic lock rejects concurrent webhook with HTTP 409 and Retry-After: 2'
		);

		$rec_lock_handler = new MidtransWebhookHandler();
		$rec_lock_res     = $rec_lock_handler->reconcile_order( 70 );
		$assert(
			false === $rec_lock_res['ok'] && 'concurrent_lock_active' === $rec_lock_res['status'],
			'pay-01: active atomic lock blocks concurrent reconcile_order cleanly'
		);

		$GLOBALS['ad_test_db_options'] = array();
		MidtransWebhookIntegrationHarness::queue_status_api_json( 500, array( 'status_message' => 'Temp error' ) );
		$res_lock_fail = MidtransWebhookIntegrationHarness::dispatch_raw_json( $lock_json );
		$assert(
			502 === $res_lock_fail->get_status() && ! array_key_exists( '_ad_midtrans_lock_70', $GLOBALS['ad_test_db_options'] ),
			'pay-01: failed Status API check releases atomic lock cleanly'
		);

		$GLOBALS['ad_test_db_options']['_ad_midtrans_lock_70'] = ( time() - 5 ) . ':stale-token';
		MidtransWebhookIntegrationHarness::queue_status_api_json(
			200,
			array(
				'order_id'           => 'AD-70-lock01',
				'gross_amount'       => '150000.00',
				'currency'           => 'IDR',
				'transaction_status' => 'settlement',
				'fraud_status'       => 'accept',
			)
		);
		$res_lock_reclaim = MidtransWebhookIntegrationHarness::dispatch_raw_json( $lock_json );
		$assert(
			200 === $res_lock_reclaim->get_status()
			&& 1 === $lock_order->payment_complete_calls
			&& ! array_key_exists( '_ad_midtrans_lock_70', $GLOBALS['ad_test_db_options'] ),
			'pay-01: expired atomic lock is reclaimed safely and released after completion'
		);

		$lock_alt_json = (string) json_encode(
			array(
				'order_id'           => 'AD-70-lock01',
				'status_code'        => '200',
				'gross_amount'       => '150000.00',
				'transaction_status' => 'settlement',
				'fraud_status'       => 'accept',
				'transaction_id'     => 'txn-lock-70-alt',
				'currency'           => 'IDR',
				'signature_key'      => $lock_sig,
			)
		);
		$paid_http_before = count( $GLOBALS['ad_test_http_requests'] );
		$res_already_paid = MidtransWebhookIntegrationHarness::dispatch_raw_json( $lock_alt_json );
		$assert(
			200 === $res_already_paid->get_status()
			&& 'already_paid' === ( $res_already_paid->get_data()['status'] ?? '' )
			&& count( $GLOBALS['ad_test_http_requests'] ) === $paid_http_before,
			'pay-01: already-paid order skips Status API & payment_complete cleanly'
		);

		// 18 (PAY-02): Receipt order authorization checks order_key, needs_payment, and customer ownership.
		$rcpt_gw    = MidtransWebhookIntegrationHarness::boot_gateway();
		$rcpt_order = MidtransWebhookIntegrationHarness::seed_order( 75, 'AD-75-rcpt01', 150000.0, 'IDR' );
		$rcpt_order->set_order_key( 'wc_order_secret_75' );
		$rcpt_order->set_customer_id( 42 );
		$guest_order = MidtransWebhookIntegrationHarness::seed_order( 76, 'AD-76-guest', 150000.0, 'IDR' );
		$guest_order->set_order_key( 'wc_order_guest_76' );

		$assert(
			true === $rcpt_gw->can_access_receipt_order( $rcpt_order, 'wc_order_secret_75', 42 )
			&& false === $rcpt_gw->can_access_receipt_order( $rcpt_order, 'wrong_key', 42 )
			&& false === $rcpt_gw->can_access_receipt_order( $rcpt_order, '', 42 )
			&& false === $rcpt_gw->can_access_receipt_order( $rcpt_order, 'wc_order_secret_75', 99 )
			&& false === $rcpt_gw->can_access_receipt_order( null, 'wc_order_secret_75', 42 )
			&& true === $rcpt_gw->can_access_receipt_order( $guest_order, 'wc_order_guest_76', 0 )
			&& false === $rcpt_gw->can_access_receipt_order( $guest_order, 'wrong', 0 ),
			'pay-02: receipt access validates order_key and customer ownership'
		);
		$rcpt_order->payment_complete( 'txn-paid-75' );
		$assert(
			false === $rcpt_gw->can_access_receipt_order( $rcpt_order, 'wc_order_secret_75', 42 ),
			'pay-02: receipt access denied after order is already paid'
		);
	}
}
