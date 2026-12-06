<?php
/**
 * Unit tests for SEC-01 RateLimiter trusted proxy & CIDR client IP resolution.
 *
 * Compatible with PHPUnit when available and executable standalone via PHP CLI:
 *   php plugins/archondigital-client-portal/tests/Unit/RateLimiterProxyTest.php
 *
 * @package ArchonDigital\ClientPortal\Tests\Unit
 */

declare(strict_types=1);

namespace {
	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );
	}

	require_once dirname( __DIR__, 2 ) . '/src/Security/RateLimiter.php';
}

namespace ArchonDigital\ClientPortal\Tests\Unit {

	use ArchonDigital\ClientPortal\Security\RateLimiter;

	final class RateLimiterProxyRunner {

		public static function run( callable $assert ): void {
			// 1. No trusted proxies configured: ignore spoofed headers strictly.
			$ip_direct = RateLimiter::resolve_client_ip(
				array(
					'REMOTE_ADDR'          => '203.0.113.10',
					'HTTP_CF_CONNECTING_IP' => '198.51.100.77',
					'HTTP_X_FORWARDED_FOR'  => '198.51.100.88',
					'HTTP_X_REAL_IP'        => '198.51.100.99',
				),
				array()
			);
			$assert( '203.0.113.10' === $ip_direct, 'Ignores forwarded headers when no trusted proxies configured' );

			// 2. Untrusted REMOTE_ADDR cannot spoof CF-Connecting-IP or X-Forwarded-For even when proxies configured.
			$ip_untrusted = RateLimiter::resolve_client_ip(
				array(
					'REMOTE_ADDR'           => '192.0.2.50',
					'HTTP_CF_CONNECTING_IP' => '198.51.100.5',
					'HTTP_X_FORWARDED_FOR'  => '198.51.100.6',
				),
				array( '10.0.0.0/8', '173.245.48.0/20' )
			);
			$assert( '192.0.2.50' === $ip_untrusted, 'Untrusted REMOTE_ADDR falls back strictly to REMOTE_ADDR' );

			// 3. Trusted proxy exact IP resolves CF-Connecting-IP first.
			$ip_cf = RateLimiter::resolve_client_ip(
				array(
					'REMOTE_ADDR'           => '173.245.48.10',
					'HTTP_CF_CONNECTING_IP' => '180.244.10.25',
					'HTTP_X_FORWARDED_FOR'  => '1.2.3.4, 180.244.10.25',
				),
				array( '173.245.48.10' )
			);
			$assert( '180.244.10.25' === $ip_cf, 'Trusted Cloudflare proxy resolves valid CF-Connecting-IP' );

			// 4. Trusted CIDR proxy resolves right-most untrusted X-Forwarded-For hop, blocking client-prepended spoofed IP.
			$ip_xff = RateLimiter::resolve_client_ip(
				array(
					'REMOTE_ADDR'          => '10.20.30.40',
					'HTTP_X_FORWARDED_FOR' => '8.8.8.8, 114.79.10.20, 10.20.30.5',
				),
				array( '10.0.0.0/8' )
			);
			$assert( '114.79.10.20' === $ip_xff, 'X-Forwarded-For walks right-to-left skipping trusted proxies and resisting client spoof' );

			// 5. IPv6 CIDR matching works cleanly.
			$ip_v6 = RateLimiter::resolve_client_ip(
				array(
					'REMOTE_ADDR'           => '2400:cb00:1::10',
					'HTTP_CF_CONNECTING_IP' => '2001:db8:abcd::1',
				),
				array( '2400:cb00::/32' )
			);
			$assert( '2001:db8:abcd::1' === $ip_v6, 'Trusted IPv6 CIDR proxy resolves client IPv6' );

			// 6. Invalid forwarded header payload falls back safely to REMOTE_ADDR.
			$ip_invalid_hdr = RateLimiter::resolve_client_ip(
				array(
					'REMOTE_ADDR'           => '10.1.1.5',
					'HTTP_CF_CONNECTING_IP' => 'not-an-ip; DROP TABLE',
					'HTTP_X_FORWARDED_FOR'  => 'garbage, <script>',
				),
				array( '10.0.0.0/8' )
			);
			$assert( '10.1.1.5' === $ip_invalid_hdr, 'Invalid forwarded headers fall back safely to trusted REMOTE_ADDR' );

			// 7. Missing/invalid REMOTE_ADDR defaults to 0.0.0.0 safely.
			$ip_missing = RateLimiter::resolve_client_ip( array(), array( '10.0.0.0/8' ) );
			$assert( '0.0.0.0' === $ip_missing, 'Invalid or missing REMOTE_ADDR returns 0.0.0.0' );
		}
	}

	if ( class_exists( '\PHPUnit\Framework\TestCase' ) ) {
		final class RateLimiterProxyTest extends \PHPUnit\Framework\TestCase {
			public function test_trusted_proxy_and_cidr_resolution(): void {
				RateLimiterProxyRunner::run(
					function ( bool $cond, string $message ): void {
						$this->assertTrue( $cond, $message );
					}
				);
			}
		}
	} elseif ( PHP_SAPI === 'cli' && realpath( $_SERVER['SCRIPT_FILENAME'] ?? '' ) === __FILE__ ) {
		RateLimiterProxyRunner::run(
			static function ( bool $cond, string $message ): void {
				if ( ! $cond ) {
					fwrite( STDERR, "FAIL: {$message}\n" );
					exit( 1 );
				}
				fwrite( STDOUT, "PASS: {$message}\n" );
			}
		);
		fwrite( STDOUT, "All RateLimiterProxy tests passed.\n" );
	}
}
