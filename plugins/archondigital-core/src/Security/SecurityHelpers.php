<?php
/**
 * Shared security helper methods for ArchonDigital plugins.
 *
 * @package ArchonDigital\Core\Security
 */

declare(strict_types=1);

namespace ArchonDigital\Core\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Class SecurityHelpers
 */
final class SecurityHelpers {

	/**
	 * Verify admin capability and nonce for POST requests.
	 *
	 * @param string $action     Nonce action name.
	 * @param string $nonce_key  Request nonce field key.
	 * @param string $capability Required WordPress capability.
	 */
	public static function verify_admin_request(
		string $action,
		string $nonce_key = '_wpnonce',
		string $capability = 'manage_options'
	): bool {
		if ( ! current_user_can( $capability ) ) {
			return false;
		}

		$nonce = isset( $_POST[ $nonce_key ] ) ? sanitize_text_field( wp_unslash( (string) $_POST[ $nonce_key ] ) ) : '';

		return '' !== $nonce && false !== wp_verify_nonce( $nonce, $action );
	}

	/**
	 * Sanitize plain text value safely.
	 *
	 * @param mixed $value Raw input value.
	 */
	public static function sanitize_text( mixed $value ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return sanitize_text_field( wp_unslash( (string) $value ) );
	}
}
