<?php
/**
 * Unit tests for Midtrans webhook SHA-512 signature verification and gross_amount extraction.
 *
 * Compatible with PHPUnit when available and executable standalone via PHP CLI:
 *   php plugins/archondigital-payments/tests/Unit/MidtransSignatureVerificationTest.php
 *
 * @package ArchonDigital\Payments\Tests\Unit
 */

declare( strict_types=1 );

namespace ArchonDigital\Payments\Tests\Unit;

use ArchonDigital\Payments\Webhooks\MidtransWebhookHandler;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

if ( ! class_exists( MidtransWebhookHandler::class ) ) {
	require_once dirname( __DIR__, 2 ) . '/src/Webhooks/MidtransWebhookHandler.php';
}

if ( class_exists( '\PHPUnit\Framework\TestCase' ) ) {
	/**
	 * PHPUnit test suite for Midtrans webhook signature verification.
	 */
	final class MidtransSignatureVerificationTest extends \PHPUnit\Framework\TestCase {

		private const SAMPLE_SERVER_KEY = 'SB-Mid-server-TEST-UNIT-KEY-ONLY';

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
	}
} elseif ( PHP_SAPI === 'cli' && realpath( $_SERVER['SCRIPT_FILENAME'] ?? '' ) === __FILE__ ) {
	$server_key = 'SB-Mid-server-TEST-UNIT-KEY-ONLY';
	$assert     = static function ( bool $cond, string $label ): void {
		if ( ! $cond ) {
			fwrite( STDERR, "FAIL: {$label}\n" );
			exit( 1 );
		}
		fwrite( STDOUT, "PASS: {$label}\n" );
	};

	$valid_sig = hash( 'sha512', 'AD-105-x8k2pm200150000.00' . $server_key );
	$assert( MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '200', '150000.00', $valid_sig, $server_key )['valid'] === true, 'valid signature' );
	$assert( MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '200', '150000.00', str_repeat( 'a', 128 ), $server_key )['valid'] === false, 'invalid signature' );
	$assert( MidtransWebhookHandler::verify_signature_fields( '', '200', '150000.00', $valid_sig, $server_key )['reason'] === 'missing_order_id', 'empty order_id' );
	$assert( MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '', '150000.00', $valid_sig, $server_key )['reason'] === 'missing_status_code', 'empty status_code' );
	$assert( MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '200', '149000.00', $valid_sig, $server_key )['reason'] === 'mismatch', 'mismatched gross_amount' );
	$assert( MidtransWebhookHandler::verify_signature_fields( 'AD-105-x8k2pm', '200', '150000.00', $valid_sig, '' )['reason'] === 'missing_server_key', 'missing server_key' );

	$raw_body  = '{"order_id":"AD-105-x8k2pm","status_code":"200","gross_amount":150000.00}';
	$extracted = MidtransWebhookHandler::extract_gross_amount_string( json_decode( $raw_body, true ), $raw_body );
	$assert( '150000.00' === $extracted, 'decimal gross_amount preserved from unquoted JSON token' );
	$assert( '249500.50' === MidtransWebhookHandler::extract_gross_amount_string( array( 'gross_amount' => '249500.50' ), '' ), 'decimal gross_amount preserved from string' );
}
