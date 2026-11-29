<?php
/**
 * Server-side HTTP client for Midtrans Snap and Core v2 APIs.
 *
 * Uses WordPress HTTP API with strict TLS verification and never exposes Server Key
 * to frontend responses or diagnostic logs.
 *
 * @package ArchonDigital\Payments\Gateways
 */

declare( strict_types=1 );

namespace ArchonDigital\Payments\Gateways;

defined( 'ABSPATH' ) || exit;

/**
 * Class MidtransClient
 */
final class MidtransClient {

	/**
	 * Sandbox & Production base URLs.
	 */
	private const SANDBOX_SNAP_BASE    = 'https://app.sandbox.midtrans.com/snap/v1';
	private const PRODUCTION_SNAP_BASE = 'https://app.midtrans.com/snap/v1';

	private const SANDBOX_API_BASE    = 'https://api.sandbox.midtrans.com/v2';
	private const PRODUCTION_API_BASE = 'https://api.midtrans.com/v2';

	private const SANDBOX_SNAP_JS    = 'https://app.sandbox.midtrans.com/snap/snap.js';
	private const PRODUCTION_SNAP_JS = 'https://app.midtrans.com/snap/snap.js';

	/**
	 * Environment (`sandbox` or `production`).
	 */
	private string $environment;

	/**
	 * Midtrans Server Key (kept strictly server-side).
	 */
	private string $server_key;

	/**
	 * Optional debug logger callback.
	 *
	 * @var callable|null
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param string        $environment `sandbox` or `production`.
	 * @param string        $server_key  Midtrans Server Key.
	 * @param callable|null $logger      Optional logger callable `(string $level, string $message, array $context)`.
	 */
	public function __construct( string $environment, string $server_key, ?callable $logger = null ) {
		$this->environment = 'production' === $environment ? 'production' : 'sandbox';
		$this->server_key  = trim( $server_key );
		$this->logger      = $logger;
	}

	/**
	 * Get public Snap JS library URL matching the configured environment.
	 */
	public static function get_snap_js_url( string $environment ): string {
		return 'production' === $environment ? self::PRODUCTION_SNAP_JS : self::SANDBOX_SNAP_JS;
	}

	/**
	 * Create a Midtrans Snap transaction.
	 *
	 * @param array<string, mixed> $payload Snap transaction request payload.
	 * @return array<string, mixed>|\WP_Error Decoded response (`token`, `redirect_url`) or WP_Error.
	 */
	public function create_snap_transaction( array $payload ) {
		if ( '' === $this->server_key ) {
			return new \WP_Error( 'midtrans_missing_key', __( 'Server Key Midtrans belum dikonfigurasi.', 'archondigital-payments' ) );
		}

		$base_url = 'production' === $this->environment ? self::PRODUCTION_SNAP_BASE : self::SANDBOX_SNAP_BASE;
		$endpoint = $base_url . '/transactions';

		return $this->request( 'POST', $endpoint, $payload );
	}

	/**
	 * Query authoritative transaction status from Midtrans Core v2 API.
	 *
	 * @param string $midtrans_order_id Midtrans transaction order_id.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function get_transaction_status( string $midtrans_order_id ) {
		if ( '' === $this->server_key ) {
			return new \WP_Error( 'midtrans_missing_key', __( 'Server Key Midtrans belum dikonfigurasi.', 'archondigital-payments' ) );
		}

		$base_url = 'production' === $this->environment ? self::PRODUCTION_API_BASE : self::SANDBOX_API_BASE;
		$endpoint = $base_url . '/' . rawurlencode( $midtrans_order_id ) . '/status';

		return $this->request( 'GET', $endpoint );
	}

	/**
	 * Request a refund through Midtrans Core v2 API.
	 *
	 * @param string               $midtrans_order_id Midtrans order ID.
	 * @param array<string, mixed> $payload           Refund payload (`refund_key`, `amount`, `reason`).
	 * @return array<string, mixed>|\WP_Error
	 */
	public function refund_transaction( string $midtrans_order_id, array $payload ) {
		if ( '' === $this->server_key ) {
			return new \WP_Error( 'midtrans_missing_key', __( 'Server Key Midtrans belum dikonfigurasi.', 'archondigital-payments' ) );
		}

		$base_url = 'production' === $this->environment ? self::PRODUCTION_API_BASE : self::SANDBOX_API_BASE;
		$endpoint = $base_url . '/' . rawurlencode( $midtrans_order_id ) . '/refund';

		return $this->request( 'POST', $endpoint, $payload );
	}

	/**
	 * Execute a signed server-side HTTP request against Midtrans.
	 *
	 * @param string                    $method   HTTP method.
	 * @param string                    $endpoint Full HTTPS endpoint URL.
	 * @param array<string, mixed>|null $payload  Optional JSON body payload.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function request( string $method, string $endpoint, ?array $payload = null ) {
		$args = array(
			'method'      => $method,
			'timeout'     => 30,
			'redirection' => 0,
			'sslverify'   => true,
			'headers'     => array(
				'Accept'        => 'application/json',
				'Content-Type'  => 'application/json',
				'Authorization' => 'Basic ' . base64_encode( $this->server_key . ':' ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Standard Midtrans HTTP Basic Auth header.
			),
		);

		if ( null !== $payload ) {
			$encoded = wp_json_encode( $payload );
			if ( false === $encoded ) {
				return new \WP_Error( 'midtrans_encode_error', __( 'Gagal menyusun payload transaksi Midtrans.', 'archondigital-payments' ) );
			}
			$args['body'] = $encoded;
		}

		$this->log(
			'debug',
			sprintf( 'Midtrans API request %s %s (%s)', $method, $endpoint, $this->environment )
		);

		$response = wp_remote_request( $endpoint, $args );
		if ( is_wp_error( $response ) ) {
			$this->log( 'error', 'Midtrans HTTP error: ' . $response->get_error_message() );
			return $response;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$raw_body    = (string) wp_remote_retrieve_body( $response );
		$decoded     = json_decode( $raw_body, true );

		if ( ! is_array( $decoded ) ) {
			$this->log( 'error', sprintf( 'Midtrans non-JSON response (HTTP %d)', $status_code ) );
			return new \WP_Error(
				'midtrans_invalid_response',
				__( 'Respons tidak valid dari server Midtrans.', 'archondigital-payments' ),
				array( 'status' => $status_code )
			);
		}

		if ( $status_code < 200 || $status_code >= 300 ) {
			$error_messages = array();
			if ( isset( $decoded['error_messages'] ) && is_array( $decoded['error_messages'] ) ) {
				$error_messages = array_map( 'sanitize_text_field', array_map( 'strval', $decoded['error_messages'] ) );
			} elseif ( isset( $decoded['status_message'] ) ) {
				$error_messages[] = sanitize_text_field( (string) $decoded['status_message'] );
			}

			$message = ! empty( $error_messages )
				? implode( ' | ', $error_messages )
				: sprintf( 'HTTP %d', $status_code );

			$this->log( 'error', sprintf( 'Midtrans API rejected request (HTTP %d): %s', $status_code, $message ) );

			return new \WP_Error(
				'midtrans_api_error',
				$message,
				array(
					'status' => $status_code,
					'body'   => $decoded,
				)
			);
		}

		return $decoded;
	}

	/**
	 * Emit safe redacted log message when logger callback is supplied.
	 *
	 * @param string $level   PSR-3 / WC log level.
	 * @param string $message Safe log message without secrets.
	 */
	private function log( string $level, string $message ): void {
		if ( is_callable( $this->logger ) ) {
			$sanitized = '' !== $this->server_key
				? str_replace( $this->server_key, '[REDACTED]', $message )
				: $message;
			call_user_func( $this->logger, $level, $sanitized );
		}
	}
}
