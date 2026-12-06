<?php
/**
 * Transient-based rate limiter and anti-spam utility.
 *
 * @package ArchonDigital\ClientPortal\Security
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Class RateLimiter
 */
final class RateLimiter {

	/**
	 * Check whether an action bucket has exceeded allowed attempts.
	 *
	 * @param string $bucket Unique bucket prefix.
	 * @param string $key    Identifier (e.g. IP or email hash).
	 * @param int    $limit  Maximum attempts allowed in window.
	 */
	public static function is_limited( string $bucket, string $key, int $limit = 5 ): bool {
		$transient_key = self::transient_key( $bucket, $key );
		$count         = (int) get_transient( $transient_key );

		return $count >= $limit;
	}

	/**
	 * Increment attempts counter for an action bucket.
	 *
	 * @param string $bucket         Unique bucket prefix.
	 * @param string $key            Identifier.
	 * @param int    $window_seconds Window duration in seconds.
	 */
	public static function hit( string $bucket, string $key, int $window_seconds = 900 ): int {
		$transient_key = self::transient_key( $bucket, $key );
		$count         = (int) get_transient( $transient_key );
		$new_count     = $count + 1;

		set_transient( $transient_key, $new_count, $window_seconds );

		return $new_count;
	}

	/**
	 * Clear attempts counter on successful operation.
	 *
	 * @param string $bucket Unique bucket prefix.
	 * @param string $key    Identifier.
	 */
	public static function clear( string $bucket, string $key ): void {
		delete_transient( self::transient_key( $bucket, $key ) );
	}

	/**
	 * Default trusted proxy header precedence when REMOTE_ADDR belongs to a configured trusted proxy.
	 */
	public const DEFAULT_TRUSTED_PROXY_HEADERS = array(
		'HTTP_CF_CONNECTING_IP',
		'HTTP_X_FORWARDED_FOR',
		'HTTP_X_REAL_IP',
	);

	/**
	 * Get normalized client IP address safely without trusting spoofable forwarded headers blindly.
	 */
	public static function get_client_ip(): string {
		$trusted_proxies = self::get_configured_list(
			defined( 'ARCHONDIGITAL_TRUSTED_PROXY_IPS' ) ? ARCHONDIGITAL_TRUSTED_PROXY_IPS : array(),
			'archondigital_portal_trusted_proxies'
		);

		$trusted_headers = self::get_configured_list(
			defined( 'ARCHONDIGITAL_TRUSTED_PROXY_HEADERS' ) ? ARCHONDIGITAL_TRUSTED_PROXY_HEADERS : self::DEFAULT_TRUSTED_PROXY_HEADERS,
			'archondigital_portal_trusted_proxy_headers'
		);

		if ( empty( $trusted_headers ) ) {
			$trusted_headers = self::DEFAULT_TRUSTED_PROXY_HEADERS;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Normalized & FILTER_VALIDATE_IP validated inside resolve_client_ip().
		$server = is_array( $_SERVER ) ? $_SERVER : array();

		return self::resolve_client_ip( $server, $trusted_proxies, $trusted_headers );
	}

	/**
	 * Resolve client IP from server variables using strict REMOTE_ADDR default and optional trusted proxy list.
	 *
	 * @param array<string, mixed> $server          Server variables (e.g. `$_SERVER`).
	 * @param string[]             $trusted_proxies Allowed proxy IPs or CIDR ranges.
	 * @param string[]             $trusted_headers Header priority list to inspect only when REMOTE_ADDR is trusted.
	 */
	public static function resolve_client_ip(
		array $server,
		array $trusted_proxies = array(),
		array $trusted_headers = self::DEFAULT_TRUSTED_PROXY_HEADERS
	): string {
		$raw_remote  = isset( $server['REMOTE_ADDR'] ) && is_scalar( $server['REMOTE_ADDR'] )
			? trim( strip_tags( (string) $server['REMOTE_ADDR'] ) )
			: '';
		$remote_ip   = filter_var( $raw_remote, FILTER_VALIDATE_IP );
		if ( false === $remote_ip ) {
			return '0.0.0.0';
		}

		$normalized_proxies = array_values(
			array_filter(
				array_map(
					static fn( $entry ): string => is_scalar( $entry ) ? trim( (string) $entry ) : '',
					$trusted_proxies
				),
				static fn( string $entry ): bool => '' !== $entry
			)
		);

		if ( empty( $normalized_proxies ) || ! self::ip_matches_list( $remote_ip, $normalized_proxies ) ) {
			return $remote_ip;
		}

		foreach ( $trusted_headers as $header_name ) {
			$header_key = strtoupper( trim( (string) $header_name ) );
			if ( '' === $header_key ) {
				continue;
			}
			if ( 0 !== strpos( $header_key, 'HTTP_' ) && 'REMOTE_ADDR' !== $header_key ) {
				$header_key = 'HTTP_' . str_replace( '-', '_', $header_key );
			}

			if ( empty( $server[ $header_key ] ) || ! is_scalar( $server[ $header_key ] ) ) {
				continue;
			}

			$raw_header = trim( strip_tags( (string) $server[ $header_key ] ) );
			if ( '' === $raw_header ) {
				continue;
			}

			if ( 'HTTP_X_FORWARDED_FOR' === $header_key ) {
				// Walk right-to-left so client-prepended spoofed entries cannot override the untrusted edge hop.
				$hops = array_reverse( explode( ',', $raw_header ) );
				foreach ( $hops as $hop ) {
					$candidate = filter_var( trim( $hop ), FILTER_VALIDATE_IP );
					if ( false === $candidate ) {
						continue;
					}
					if ( ! self::ip_matches_list( $candidate, $normalized_proxies ) ) {
						return $candidate;
					}
				}
				continue;
			}

			$candidate = filter_var( $raw_header, FILTER_VALIDATE_IP );
			if ( false !== $candidate ) {
				return $candidate;
			}
		}

		return $remote_ip;
	}

	/**
	 * Check whether an IP matches any IP or CIDR entry in `$allowlist`.
	 *
	 * @param string   $ip        Validated IPv4/IPv6 address.
	 * @param string[] $allowlist Exact IPs or CIDR ranges.
	 */
	public static function ip_matches_list( string $ip, array $allowlist ): bool {
		foreach ( $allowlist as $entry ) {
			if ( self::ip_in_cidr( $ip, (string) $entry ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Check whether an IPv4/IPv6 address matches an exact IP or CIDR subnet using binary `inet_pton()`.
	 *
	 * @param string $ip           Candidate IP address.
	 * @param string $cidr_or_ip   Exact IP or CIDR notation (e.g. `10.0.0.0/8`, `2400:cb00::/32`).
	 */
	public static function ip_in_cidr( string $ip, string $cidr_or_ip ): bool {
		$ip         = trim( $ip );
		$cidr_or_ip = trim( $cidr_or_ip );

		if ( '' === $ip || '' === $cidr_or_ip ) {
			return false;
		}

		$ip_bin = @inet_pton( $ip );
		if ( false === $ip_bin ) {
			return false;
		}

		if ( false === strpos( $cidr_or_ip, '/' ) ) {
			$target_bin = @inet_pton( $cidr_or_ip );
			return false !== $target_bin && hash_equals( $target_bin, $ip_bin );
		}

		list( $subnet, $prefix_str ) = explode( '/', $cidr_or_ip, 2 );
		if ( '' === trim( $prefix_str ) || ! ctype_digit( trim( $prefix_str ) ) ) {
			return false;
		}

		$subnet_bin = @inet_pton( trim( $subnet ) );
		if ( false === $subnet_bin || strlen( $subnet_bin ) !== strlen( $ip_bin ) ) {
			return false;
		}

		$max_bits   = strlen( $ip_bin ) * 8;
		$prefix_len = (int) trim( $prefix_str );
		if ( $prefix_len < 0 || $prefix_len > $max_bits ) {
			return false;
		}

		$full_bytes     = intdiv( $prefix_len, 8 );
		$remaining_bits = $prefix_len % 8;

		if ( $full_bytes > 0 && substr( $ip_bin, 0, $full_bytes ) !== substr( $subnet_bin, 0, $full_bytes ) ) {
			return false;
		}

		if ( $remaining_bits > 0 ) {
			$mask = ( 0xFF << ( 8 - $remaining_bits ) ) & 0xFF;
			if ( ( ord( $ip_bin[ $full_bytes ] ) & $mask ) !== ( ord( $subnet_bin[ $full_bytes ] ) & $mask ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Normalize comma-separated string or array configuration with optional WordPress filter.
	 *
	 * @param mixed  $raw_value   Constant/default array or CSV string.
	 * @param string $filter_name WordPress filter hook name.
	 * @return string[]
	 */
	private static function get_configured_list( mixed $raw_value, string $filter_name ): array {
		if ( function_exists( 'apply_filters' ) ) {
			$raw_value = apply_filters( $filter_name, $raw_value );
		}

		if ( is_string( $raw_value ) ) {
			$raw_value = '' !== trim( $raw_value ) ? explode( ',', $raw_value ) : array();
		}

		if ( ! is_array( $raw_value ) ) {
			return array();
		}

		$items = array();
		foreach ( $raw_value as $item ) {
			if ( is_scalar( $item ) ) {
				$clean = trim( (string) $item );
				if ( '' !== $clean ) {
					$items[] = $clean;
				}
			}
		}

		return array_values( array_unique( $items ) );
	}

	/**
	 * Check standard honeypot field. Returns true when spam bot filled the hidden field.
	 *
	 * @param string $field_name Form honeypot input name.
	 */
	public static function is_honeypot_triggered( string $field_name = 'ad_company_website_hp' ): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Called after/alongside nonce verification.
		if ( ! isset( $_POST[ $field_name ] ) ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$value = trim( sanitize_text_field( wp_unslash( (string) $_POST[ $field_name ] ) ) );

		return '' !== $value;
	}

	/**
	 * Build bounded transient key (<= 172 chars).
	 *
	 * @param string $bucket Bucket name.
	 * @param string $key    Subject identifier.
	 */
	private static function transient_key( string $bucket, string $key ): string {
		return 'ad_rl_' . substr( hash( 'sha256', $bucket . '|' . $key ), 0, 32 );
	}
}
