<?php
/**
 * Plugin Name:       ArchonDigital Core
 * Plugin URI:        https://archondigital.web.id
 * Description:       Plugin inti untuk fondasi fitur portfolio, utilitas keamanan, dan orkestrasi modul ArchonDigital.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            ArchonDigital
 * Author URI:        https://archondigital.web.id
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       archondigital-core
 * Domain Path:       /languages
 *
 * @package ArchonDigital\Core
 */

declare(strict_types=1);

namespace ArchonDigital\Core;

defined( 'ABSPATH' ) || exit;

define( 'ARCHONDIGITAL_CORE_VERSION', '0.1.0' );
define( 'ARCHONDIGITAL_CORE_FILE', __FILE__ );
define( 'ARCHONDIGITAL_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'ARCHONDIGITAL_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once ARCHONDIGITAL_CORE_DIR . 'src/Autoloader.php';

Autoloader::register();

register_activation_hook(
	ARCHONDIGITAL_CORE_FILE,
	array( Lifecycle\Activator::class, 'activate' )
);

register_deactivation_hook(
	ARCHONDIGITAL_CORE_FILE,
	array( Lifecycle\Deactivator::class, 'deactivate' )
);

add_action(
	'plugins_loaded',
	static function (): void {
		Plugin::instance()->boot();
	}
);
