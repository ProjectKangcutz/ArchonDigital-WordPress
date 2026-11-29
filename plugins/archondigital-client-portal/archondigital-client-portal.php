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

define( 'ARCHONDIGITAL_PORTAL_VERSION', '0.4.0' );
define( 'ARCHONDIGITAL_PORTAL_FILE', __FILE__ );
define( 'ARCHONDIGITAL_PORTAL_DIR', plugin_dir_path( __FILE__ ) );
define( 'ARCHONDIGITAL_PORTAL_URL', plugin_dir_url( __FILE__ ) );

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
