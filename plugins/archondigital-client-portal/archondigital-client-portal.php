<?php
/**
 * Plugin Name:       ArchonDigital Client Portal
 * Plugin URI:        https://archondigital.web.id
 * Description:       Sistem Client Portal dan Client Brief ArchonDigital: autentikasi klien, dashboard terproteksi, formulir Client Brief, permintaan layanan, tracking proyek, notifikasi, dan komunikasi dua arah.
 * Version:           0.4.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            ArchonDigital
 * Author URI:        https://archondigital.web.id
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       archondigital-client-portal
 * Domain Path:       /languages
 *
 * @package ArchonDigital\ClientPortal
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal;

defined( 'ABSPATH' ) || exit;

/**
 * Resolve canonical plugin base URL safely across Windows directory junctions,
 * symlinks, and standard Linux WordPress installations.
 *
 * @param string $plugin_file Main plugin file path.
 */
function resolve_plugin_url( string $plugin_file ): string {
	$plugin_slug = basename( dirname( $plugin_file ) );
	$entry_file  = basename( $plugin_file );

	if ( defined( 'WPMU_PLUGIN_DIR' ) ) {
		$mu_candidate = wp_normalize_path( WPMU_PLUGIN_DIR ) . '/' . $plugin_slug . '/' . $entry_file;
		if ( file_exists( $mu_candidate ) ) {
			return trailingslashit( plugin_dir_url( $mu_candidate ) );
		}
	}

	if ( defined( 'WP_PLUGIN_DIR' ) ) {
		$plugin_candidate = wp_normalize_path( WP_PLUGIN_DIR ) . '/' . $plugin_slug . '/' . $entry_file;
		if ( file_exists( $plugin_candidate ) ) {
			return trailingslashit( plugin_dir_url( $plugin_candidate ) );
		}
	}

	$url         = trailingslashit( plugin_dir_url( $plugin_file ) );
	$parsed_path = (string) wp_parse_url( $url, PHP_URL_PATH );
	$parent_dir  = wp_normalize_path( dirname( dirname( $plugin_file ) ) );

	$has_drive_or_fs = 1 === preg_match( '#/(?:[a-zA-Z]:|%5[cC]|%3[aA])#', $parsed_path )
		|| ( defined( 'WP_PLUGIN_DIR' ) && '' !== WP_PLUGIN_DIR && false !== stripos( $parsed_path, wp_normalize_path( WP_PLUGIN_DIR ) ) )
		|| ( strlen( trim( $parent_dir, '/' ) ) > 3 && false !== stripos( $parsed_path, $parent_dir ) );

	if ( $has_drive_or_fs ) {
		return trailingslashit( plugins_url( $plugin_slug ) );
	}

	return $url;
}

define( 'ARCHONDIGITAL_PORTAL_VERSION', '0.4.0' );
define( 'ARCHONDIGITAL_PORTAL_FILE', __FILE__ );
define( 'ARCHONDIGITAL_PORTAL_DIR', plugin_dir_path( __FILE__ ) );
define( 'ARCHONDIGITAL_PORTAL_URL', resolve_plugin_url( ARCHONDIGITAL_PORTAL_FILE ) );

require_once ARCHONDIGITAL_PORTAL_DIR . 'src/Autoloader.php';

Autoloader::register();

register_activation_hook(
	ARCHONDIGITAL_PORTAL_FILE,
	array( Lifecycle\Activator::class, 'activate' )
);

register_deactivation_hook(
	ARCHONDIGITAL_PORTAL_FILE,
	array( Lifecycle\Deactivator::class, 'deactivate' )
);

add_action(
	'plugins_loaded',
	static function (): void {
		Plugin::instance()->boot();
	}
);
