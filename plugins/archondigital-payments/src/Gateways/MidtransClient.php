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
	 * Canonical REST notification route relative path.
	 */
	private const NOTIFICATION_REST_ROUTE = '/archondigital-payments/v1/midtrans/notification';

	/**
	 * Create a Midtrans Snap transaction.
	 *
	 * @param array<string, mixed> $payload                   Snap transaction request payload.
	 * @param string|null          $notification_override_url Optional WordPress REST webhook URL for `X-Override-Notification`.
	 * @return array<string, mixed>|\WP_Error Decoded response (`token`, `redirect_url`) or WP_Error.
	 */
	public function create_snap_transaction( array $payload, ?string $notification_override_url = null ) {
		if ( '' === $this->server_key ) {
			return new \WP_Error( 'midtrans_missing_key', __( 'Server Key Midtrans belum dikonfigurasi.', 'archondigital-payments' ) );
		}

		$base_url      = 'production' === $this->environment ? self::PRODUCTION_SNAP_BASE : self::SANDBOX_SNAP_BASE;
		$endpoint      = $base_url . '/transactions';
		$extra_headers = array();

		if ( null !== $notification_override_url ) {
			$validation = self::validate_notification_override_url( $notification_override_url );
			if ( $validation['valid'] ) {
				$extra_headers['X-Override-Notification'] = $validation['url'];
				$this->log(
					'notice',
					sprintf(
						'Snap session notification_override=enabled | notification_host=%s | notification_path=%s',
						$validation['host'],
						$validation['path']
					)
				);
			} else {
				$this->log(
					'warning',
					sprintf(
						'Snap session notification_override=disabled | notification_host=%s | notification_path=%s | reason=%s',
						$validation['host'],
						$validation['path'],
						$validation['reason']
					)
				);
			}
		} else {
			$this->log(
				'notice',
				'Snap session notification_override=disabled | notification_host=- | notification_path=- | reason=not_provided'
			);
		}

		return $this->request( 'POST', $endpoint, $payload, $extra_headers );
	}

	/**
	 * Validate a candidate Midtrans notification override URL strictly before sending `X-Override-Notification`.
	 *
	 * Requires HTTPS, a reachable public hostname (rejecting localhost, loopback, `.test`, `.local`, and private/reserved IPs),
	 * no userinfo or fragment, and the exact ArchonDigital Midtrans REST notification endpoint path.
	 *
	 * @param string $raw_url Candidate webhook URL from `rest_url()`.
	 * @return array{valid: bool, url: string, host: string, path: string, reason: string}
	 */
	public static function validate_notification_override_url( string $raw_url ): array {
		$url = trim( $raw_url );
		if ( '' === $url ) {
			return array(
				'valid'  => false,
				'url'    => '',
				'host'   => '-',
				'path'   => '-',
				'reason' => 'empty_url',
			);
		}

		if ( 1 === preg_match( '/[\x00-\x20\x7f]/', $url ) ) {
			return array(
				'valid'  => false,
				'url'    => '',
				'host'   => '-',
				'path'   => '-',
				'reason' => 'invalid_characters',
			);
		}

		$parts = function_exists( 'wp_parse_url' ) ? wp_parse_url( $url ) : parse_url( $url );
		if ( ! is_array( $parts ) ) {
			return array(
				'valid'  => false,
				'url'    => '',
				'host'   => '-',
				'path'   => '-',
				'reason' => 'unparseable_url',
			);
		}

		$raw_host   = isset( $parts['host'] ) ? strtolower( trim( (string) $parts['host'], " \t\n\r\0\x0B[]" ) ) : '';
		$safe_host  = '' !== $raw_host ? $raw_host : '-';
		$raw_path   = isset( $parts['path'] ) ? (string) $parts['path'] : '/';
		$safe_path  = '' !== $raw_path ? $raw_path : '/';
		$scheme     = isset( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : '';

		// Check raw authority for `@` as well as parsed user/pass so malformed `https://@host` is also rejected.
		$scheme_sep    = strpos( $url, '://' );
		$after_scheme  = false !== $scheme_sep ? substr( $url, $scheme_sep + 3 ) : $url;
		$authority_end = strcspn( $after_scheme, '/?#' );
		$authority     = substr( $after_scheme, 0, $authority_end );

		if ( isset( $parts['user'] ) || isset( $parts['pass'] ) || false !== strpos( $authority, '@' ) ) {
			return array(
				'valid'  => false,
				'url'    => '',
				'host'   => $safe_host,
				'path'   => $safe_path,
				'reason' => 'has_userinfo',
			);
		}

		if ( isset( $parts['fragment'] ) || false !== strpos( $url, '#' ) ) {
			return array(
				'valid'  => false,
				'url'    => '',
				'host'   => $safe_host,
				'path'   => $safe_path,
				'reason' => 'has_fragment',
			);
		}

		if ( 'https' !== $scheme ) {
			return array(
				'valid'  => false,
				'url'    => '',
				'host'   => $safe_host,
				'path'   => $safe_path,
				'reason' => 'non_https_scheme',
			);
		}

		$normalized_host = rtrim( $raw_host, '.' );
		if ( '' === $normalized_host ) {
			return array(
				'valid'  => false,
				'url'    => '',
				'host'   => '-',
				'path'   => $safe_path,
				'reason' => 'missing_host',
			);
		}

		if ( self::is_local_or_private_host( $normalized_host ) ) {
			return array(
				'valid'  => false,
				'url'    => '',
				'host'   => $normalized_host,
				'path'   => $safe_path,
				'reason' => 'local_or_private_host',
			);
		}

		if ( false === filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return array(
				'valid'  => false,
				'url'    => '',
				'host'   => $normalized_host,
				'path'   => $safe_path,
				'reason' => 'invalid_url_format',
			);
		}

		$query = isset( $parts['query'] ) ? (string) $parts['query'] : '';
		if ( ! self::is_valid_notification_rest_path( $raw_path, $query ) ) {
			return array(
				'valid'  => false,
				'url'    => '',
				'host'   => $normalized_host,
				'path'   => '' !== $query ? $safe_path . '?' . $query : $safe_path,
				'reason' => 'invalid_rest_path',
			);
		}

		return array(
			'valid'  => true,
			'url'    => $url,
			'host'   => $normalized_host,
			'path'   => '' !== $query ? $safe_path . '?' . $query : $safe_path,
			'reason' => 'valid',
		);
	}

	/**
	 * Determine whether host is localhost, reserved local TLD (`.test`, `.local`, etc.),
	 * single-label hostname, or private/loopback/reserved IP address.
	 */
	private static function is_local_or_private_host( string $host ): bool {
		if ( '' === $host || 'localhost' === $host ) {
			return true;
		}

		foreach ( array( '.localhost', '.test', '.local', '.internal', '.lan', '.home', '.arpa' ) as $blocked_suffix ) {
			$suffix_len = strlen( $blocked_suffix );
			if ( strlen( $host ) >= $suffix_len && substr( $host, -$suffix_len ) === $blocked_suffix ) {
				return true;
			}
		}

		if ( 'test' === $host || 'local' === $host || 'internal' === $host ) {
			return true;
		}

		// Handle IPv4-mapped IPv6 addresses (e.g. ::ffff:127.0.0.1).
		if ( 0 === strpos( $host, '::ffff:' ) ) {
			$mapped_v4 = substr( $host, 7 );
			if ( false !== filter_var( $mapped_v4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
				$host = $mapped_v4;
			}
		}

		if ( false !== filter_var( $host, FILTER_VALIDATE_IP ) ) {
			if ( false === filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				return true;
			}

			// Reject RFC 6598 CGNAT range (100.64.0.0/10) as non-publicly-routable.
			if ( false !== filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
				$ip_long = ip2long( $host );
				if ( false !== $ip_long && $ip_long >= 1681915904 && $ip_long <= 1686110207 ) {
					return true;
				}
			}

			return false;
		}

		// Require multi-label valid DNS hostname with alphabetic/punycode TLD >= 2 chars.
		if ( 1 !== preg_match( '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]{2,59})$/', $host ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Verify that the URL path (or Plain permalink `?rest_route=` query) points strictly
	 * to the ArchonDigital Midtrans webhook endpoint.
	 */
	private static function is_valid_notification_rest_path( string $path, string $query ): bool {
		$rest_prefix = function_exists( 'rest_get_url_prefix' ) ? trim( (string) rest_get_url_prefix(), '/' ) : 'wp-json';
		if ( '' === $rest_prefix ) {
			$rest_prefix = 'wp-json';
		}

		$prefixes = array_values( array_unique( array( $rest_prefix, 'wp-json' ) ) );

		if ( '' === $query ) {
			$home_prefix = '';
			if ( function_exists( 'home_url' ) ) {
				$parsed_home = function_exists( 'wp_parse_url' )
					? wp_parse_url( (string) home_url( '/' ), PHP_URL_PATH )
					: parse_url( (string) home_url( '/' ), PHP_URL_PATH );
				if ( is_string( $parsed_home ) ) {
					$home_prefix = rtrim( $parsed_home, '/' );
				}
			}

			foreach ( $prefixes as $prefix ) {
				$expected = '/' . $prefix . self::NOTIFICATION_REST_ROUTE;
				if ( $path === $expected || $path === '/index.php' . $expected ) {
					return true;
				}
				if ( '' !== $home_prefix && ( $path === $home_prefix . $expected || $path === $home_prefix . '/index.php' . $expected ) ) {
					return true;
				}
			}

			return false;
		}

		parse_str( $query, $query_params );
		if ( ! is_array( $query_params ) || 1 !== count( $query_params ) || ! isset( $query_params['rest_route'] ) || ! is_string( $query_params['rest_route'] ) ) {
			return false;
		}

		if ( rtrim( $query_params['rest_route'], '/' ) !== self::NOTIFICATION_REST_ROUTE ) {
			return false;
		}

		return '' === $path || '/' === $path || '/index.php' === $path;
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
	 * @param string                    $method        HTTP method.
	 * @param string                    $endpoint      Full HTTPS endpoint URL.
	 * @param array<string, mixed>|null $payload       Optional JSON body payload.
	 * @param array<string, string>     $extra_headers Optional extra headers (e.g. `X-Override-Notification` for Snap).
	 * @return array<string, mixed>|\WP_Error
	 */
	private function request( string $method, string $endpoint, ?array $payload = null, array $extra_headers = array() ) {
		$headers = array(
			'Accept'        => 'application/json',
			'Content-Type'  => 'application/json',
			'Authorization' => 'Basic ' . base64_encode( $this->server_key . ':' ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Standard Midtrans HTTP Basic Auth header.
		);

		foreach ( $extra_headers as $header_name => $header_value ) {
			$clean_name = trim( (string) $header_name );
			if ( '' === $clean_name ) {
				continue;
			}
			if ( in_array( strtolower( $clean_name ), array( 'accept', 'content-type', 'authorization' ), true ) ) {
				continue;
			}
			$headers[ $clean_name ] = (string) $header_value;
		}

		$args = array(
			'method'      => $method,
			'timeout'     => 30,
			'redirection' => 0,
			'sslverify'   => true,
			'headers'     => $headers,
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
