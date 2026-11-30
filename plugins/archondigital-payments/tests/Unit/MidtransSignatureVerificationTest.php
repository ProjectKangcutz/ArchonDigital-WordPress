<?php
/**
 * Unit & local integration tests for Midtrans webhook SHA-512 signature verification,
 * gross_amount preservation, and the full MidtransWebhookHandler::handle_notification()
 * + MidtransGateway (wc_option) execution path.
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

	$GLOBALS['ad_test_options']  = $GLOBALS['ad_test_options'] ?? array();
	$GLOBALS['ad_test_gateways'] = $GLOBALS['ad_test_gateways'] ?? array();
	$GLOBALS['ad_test_logs']     = $GLOBALS['ad_test_logs'] ?? array();

	if ( ! class_exists( 'WooCommerce' ) ) {
		class WooCommerce {}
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
			return 'https://example.test/wp-json/' . ltrim( $path, '/' );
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

	if ( ! function_exists( 'wc_get_order' ) ) {
		function wc_get_order( $the_order = false ) {
			return false;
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

	use ArchonDigital\Payments\Gateways\MidtransGateway;
	use ArchonDigital\Payments\Webhooks\MidtransWebhookHandler;

	if ( ! class_exists( MidtransGateway::class ) ) {
		require_once dirname( __DIR__, 2 ) . '/src/Gateways/MidtransGateway.php';
	}

	if ( ! class_exists( MidtransWebhookHandler::class ) ) {
		require_once dirname( __DIR__, 2 ) . '/src/Webhooks/MidtransWebhookHandler.php';
	}

	/**
	 * Shared integration test harness for exercising the full MidtransWebhookHandler::handle_notification() path.
	 */
	final class MidtransWebhookIntegrationHarness {

		public const DUMMY_SERVER_KEY = 'SB-Mid-server-DUMMY-UNIT-TEST-KEY-99';

		/**
		 * Configure active WooCommerce wc_option & gateway registry using a dummy Sandbox key.
		 */
		public static function boot_gateway( string $raw_server_key_input = self::DUMMY_SERVER_KEY ): MidtransGateway {
			$GLOBALS['ad_test_logs'] = array();

			$temp_gateway  = new MidtransGateway();
			$validated_key = $temp_gateway->validate_password_field( 'server_key', $raw_server_key_input );

			$GLOBALS['ad_test_options'][ 'woocommerce_' . MidtransGateway::GATEWAY_ID . '_settings' ] = array(
				'enabled'     => 'yes',
				'environment' => 'sandbox',
				'client_key'  => 'SB-Mid-client-DUMMY-UNIT-TEST-KEY-99',
				'server_key'  => $validated_key,
				'debug_log'   => 'yes',
			);

			$active_gateway = new MidtransGateway();
			$GLOBALS['ad_test_gateways'] = array(
				MidtransGateway::GATEWAY_ID => $active_gateway,
			);

			return $active_gateway;
		}

		/**
		 * Dispatch a raw JSON webhook payload through the real MidtransWebhookHandler::handle_notification() entrypoint.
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
		 * PHPUnit test suite for Midtrans webhook signature verification & handler integration.
		 */
		final class MidtransSignatureVerificationTest extends \PHPUnit\Framework\TestCase {

			private const SAMPLE_SERVER_KEY = MidtransWebhookIntegrationHarness::DUMMY_SERVER_KEY;

			public function test_valid_signature_passes(): void {
				$order_id     = 'AD-105-x8k2pm';
				$status_code  = '200';
				$gross_amount = '150000.00';
				$signature    = hash( 'sha512', $order_id . $status_code . $gross_amount . self::SAMPLE_SERVER_KEY );

				$result = MidtransWebhookHandler::verify_signature_fields(
					$order_id,
					$status_code,
					$gross_amount,
					$signature,
					self::SAMPLE_SERVER_KEY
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
					self::SAMPLE_SERVER_KEY
				);

				$this->assertFalse( $result['valid'] );
				$this->assertSame( 'mismatch', $result['reason'] );
			}

			public function test_empty_order_id_fails(): void {
				$signature = hash( 'sha512', '200150000.00' . self::SAMPLE_SERVER_KEY );
				$result    = MidtransWebhookHandler::verify_signature_fields(
					'',
					'200',
					'150000.00',
					$signature,
					self::SAMPLE_SERVER_KEY
				);

				$this->assertFalse( $result['valid'] );
				$this->assertSame( 'missing_order_id', $result['reason'] );
			}

			public function test_empty_status_code_fails(): void {
				$signature = hash( 'sha512', 'AD-105-x8k2pm150000.00' . self::SAMPLE_SERVER_KEY );
				$result    = MidtransWebhookHandler::verify_signature_fields(
					'AD-105-x8k2pm',
					'',
					'150000.00',
					$signature,
					self::SAMPLE_SERVER_KEY
				);

				$this->assertFalse( $result['valid'] );
				$this->assertSame( 'missing_status_code', $result['reason'] );
			}

			public function test_mismatched_gross_amount_fails(): void {
				$signed_sig = hash( 'sha512', 'AD-105-x8k2pm200150000.00' . self::SAMPLE_SERVER_KEY );
				$result     = MidtransWebhookHandler::verify_signature_fields(
					'AD-105-x8k2pm',
					'200',
					'149000.00',
					$signed_sig,
					self::SAMPLE_SERVER_KEY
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

				$sig = hash( 'sha512', 'AD-105-x8k2pm200' . $extracted_numeric . self::SAMPLE_SERVER_KEY );
				$res = MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '200', $extracted_numeric, $sig, self::SAMPLE_SERVER_KEY );
				$this->assertTrue( $res['valid'] );
			}

			public function test_handler_integration_accepts_valid_sandbox_test_notification_via_wc_option(): void {
				$gateway = MidtransWebhookIntegrationHarness::boot_gateway();
				$this->assertSame( 'wc_option', $gateway->get_server_key_source() );

				$order_id     = 'payment_notif_test_G999999_unit';
				$status_code  = '200';
				$gross_amount = '10000.00';
				$signature    = hash( 'sha512', $order_id . $status_code . $gross_amount . self::SAMPLE_SERVER_KEY );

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

				$response = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );

				// Signature verification succeeds and reaches order lookup (404 order_not_found, not 401 invalid_signature).
				$this->assertSame( 404, $response->get_status() );
				$logs_joined = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );
				$this->assertStringContainsString( '[signature_verified]', $logs_joined );
				$this->assertStringNotContainsString( self::SAMPLE_SERVER_KEY, $logs_joined );
				$this->assertStringNotContainsString( $signature, $logs_joined );
			}

			public function test_handler_integration_preserves_unquoted_numeric_gross_amount_and_uppercase_sig(): void {
				MidtransWebhookIntegrationHarness::boot_gateway( "  " . self::SAMPLE_SERVER_KEY . " \n" );

				$order_id     = 'AD-202-abcd12';
				$status_code  = 200;
				$gross_amount = '150000.00';
				$signature    = strtoupper( hash( 'sha512', $order_id . (string) $status_code . $gross_amount . self::SAMPLE_SERVER_KEY ) );

				$raw_json = sprintf(
					'{"order_id":"%s","status_code":200,"gross_amount":150000.00,"transaction_status":"settlement","fraud_status":"accept","signature_key":"%s"}',
					$order_id,
					$signature
				);

				$response = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 404, $response->get_status() );
			}

			public function test_handler_integration_rejects_mismatched_signature_with_401_and_safe_logs(): void {
				MidtransWebhookIntegrationHarness::boot_gateway();

				$bad_sig  = hash( 'sha512', 'wrong-input' );
				$raw_json = (string) json_encode(
					array(
						'order_id'           => 'AD-202-abcd12',
						'status_code'        => '200',
						'gross_amount'       => '150000.00',
						'transaction_status' => 'settlement',
						'fraud_status'       => 'accept',
						'signature_key'      => $bad_sig,
					)
				);

				$response = MidtransWebhookIntegrationHarness::dispatch_raw_json( $raw_json );
				$this->assertSame( 401, $response->get_status() );

				$logs_joined = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );
				$this->assertStringContainsString( '[invalid_signature]', $logs_joined );
				$this->assertStringContainsString( '"signature_verification":"failed:mismatch"', $logs_joined );
				$this->assertStringContainsString( '"sig_expected_fp":"sha256:', $logs_joined );
				$this->assertStringContainsString( '"sig_received_fp":"sha256:', $logs_joined );
				$this->assertStringNotContainsString( self::SAMPLE_SERVER_KEY, $logs_joined );
				$this->assertStringNotContainsString( $bad_sig, $logs_joined );
			}
		}
	} elseif ( PHP_SAPI === 'cli' && realpath( $_SERVER['SCRIPT_FILENAME'] ?? '' ) === __FILE__ ) {
		$server_key = MidtransWebhookIntegrationHarness::DUMMY_SERVER_KEY;
		$assert     = static function ( bool $cond, string $label ): void {
			if ( ! $cond ) {
				fwrite( STDERR, "FAIL: {$label}\n" );
				exit( 1 );
			}
			fwrite( STDOUT, "PASS: {$label}\n" );
		};

		// 1-8: Existing isolated unit tests.
		$valid_sig = hash( 'sha512', 'AD-105-x8k2pm200150000.00' . $server_key );
		$assert( MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '200', '150000.00', $valid_sig, $server_key )['valid'] === true, 'unit: valid signature' );
		$assert( MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '200', '150000.00', str_repeat( 'a', 128 ), $server_key )['valid'] === false, 'unit: invalid signature' );
		$assert( MidtransWebhookHandler::verify_signature_fields( '', '200', '150000.00', $valid_sig, $server_key )['reason'] === 'missing_order_id', 'unit: empty order_id' );
		$assert( MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '', '150000.00', $valid_sig, $server_key )['reason'] === 'missing_status_code', 'unit: empty status_code' );
		$assert( MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '200', '149000.00', $valid_sig, $server_key )['reason'] === 'mismatch', 'unit: mismatched gross_amount' );
		$assert( MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '200', '150000.00', $valid_sig, '' )['reason'] === 'missing_server_key', 'unit: missing server_key' );

		$raw_body  = '{"order_id":"AD-105-x8k2pm","status_code":"200","gross_amount":150000.00}';
		$extracted = MidtransWebhookHandler::extract_gross_amount_string( json_decode( $raw_body, true ), $raw_body );
		$assert( '150000.00' === $extracted, 'unit: decimal gross_amount preserved from unquoted JSON token' );
		$assert( '249500.50' === MidtransWebhookHandler::extract_gross_amount_string( array( 'gross_amount' => '249500.50' ), '' ), 'unit: decimal gross_amount preserved from string' );

		// 9: Full handler integration — valid Sandbox Test Notification via wc_option.
		$gateway = MidtransWebhookIntegrationHarness::boot_gateway();
		$assert( 'wc_option' === $gateway->get_server_key_source(), 'integration: active server_key source is wc_option' );

		$test_sig  = hash( 'sha512', 'payment_notif_test_G999999_unit' . '200' . '10000.00' . $server_key );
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
		$assert( 404 === $res_valid->get_status(), 'integration: valid Test Notification passes signature check (HTTP 404 order_not_found, not 401)' );
		$assert( false !== strpos( $logs_ok, '[signature_verified]' ), 'integration: signature_verified logged' );
		$assert( false === strpos( $logs_ok, $server_key ) && false === strpos( $logs_ok, $test_sig ), 'integration: no raw server_key or full signature in logs' );

		// 10: Full handler integration — unquoted JSON gross_amount + numeric status_code + uppercase hex + key whitespace trimming.
		MidtransWebhookIntegrationHarness::boot_gateway( "  " . $server_key . " \n" );
		$upper_sig = strtoupper( hash( 'sha512', 'AD-202-abcd12' . '200' . '150000.00' . $server_key ) );
		$num_json  = '{"order_id":"AD-202-abcd12","status_code":200,"gross_amount":150000.00,"transaction_status":"settlement","fraud_status":"accept","signature_key":"' . $upper_sig . '"}';
		$res_num   = MidtransWebhookIntegrationHarness::dispatch_raw_json( $num_json );
		$assert( 404 === $res_num->get_status(), 'integration: unquoted numeric gross_amount & uppercase signature pass handler' );

		// 11: Full handler integration — invalid signature returns HTTP 401 with safe diagnostics.
		MidtransWebhookIntegrationHarness::boot_gateway();
		$bad_sig  = hash( 'sha512', 'wrong-input' );
		$bad_json = (string) json_encode(
			array(
				'order_id'           => 'AD-202-abcd12',
				'status_code'        => '200',
				'gross_amount'       => '150000.00',
				'transaction_status' => 'settlement',
				'fraud_status'       => 'accept',
				'signature_key'      => $bad_sig,
			)
		);
		$res_bad  = MidtransWebhookIntegrationHarness::dispatch_raw_json( $bad_json );
		$logs_bad = implode( "\n", array_column( $GLOBALS['ad_test_logs'], 'message' ) );
		$assert( 401 === $res_bad->get_status(), 'integration: invalid signature returns HTTP 401' );
		$assert( false !== strpos( $logs_bad, '"signature_verification":"failed:mismatch"' ) && false !== strpos( $logs_bad, '"sig_expected_fp":"sha256:' ), 'integration: safe mismatch diagnostics logged' );
		$assert( false === strpos( $logs_bad, $server_key ) && false === strpos( $logs_bad, $bad_sig ), 'integration: invalid path logs redact secrets' );
	}
}
