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
	 * Get normalized client IP address safely without trusting spoofable forwarded headers blindly.
	 */
	public static function get_client_ip(): string {
		$remote_addr = isset( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) )
			: '0.0.0.0';

		$validated = filter_var( $remote_addr, FILTER_VALIDATE_IP );

		return false !== $validated ? $validated : '0.0.0.0';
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
