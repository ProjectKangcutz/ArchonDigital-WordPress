<?php
/**
 * PSR-4 style autoloader for ArchonDigital\ClientPortal namespace.
 *
 * @package ArchonDigital\ClientPortal
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal;

defined( 'ABSPATH' ) || exit;

/**
 * Class Autoloader
 */
final class Autoloader {

	/**
	 * Namespace prefix.
	 */
	private const NAMESPACE_PREFIX = 'ArchonDigital\\ClientPortal\\';

	/**
	 * Register autoloader callback.
	 */
	public static function register(): void {
		spl_autoload_register( array( self::class, 'autoload' ) );
	}

	/**
	 * Load class file matching namespace prefix.
	 *
	 * @param string $class Fully-qualified class name.
	 */
	public static function autoload( string $class ): void {
		if ( 0 !== strpos( $class, self::NAMESPACE_PREFIX ) ) {
			return;
		}

		$relative_class = substr( $class, strlen( self::NAMESPACE_PREFIX ) );
		$file           = ARCHONDIGITAL_PORTAL_DIR . 'src/' . str_replace( '\\', '/', $relative_class ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
