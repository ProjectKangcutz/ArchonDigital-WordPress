<?php
/**
 * Plugin Name:       ArchonDigital Payments
 * Plugin URI:        https://archondigital.web.id
 * Description:       Integrasi payment gateway resmi Midtrans Snap untuk WooCommerce (Sandbox & Production), Checkout Block, HPOS, dan verifikasi webhook SHA-512.
 * Version:           0.6.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            ArchonDigital
 * Author URI:        https://archondigital.web.id
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       archondigital-payments
 * Domain Path:       /languages
 *
 * @package ArchonDigital\Payments
 */

declare(strict_types=1);

namespace ArchonDigital\Payments;

defined( 'ABSPATH' ) || exit;

define( 'ARCHONDIGITAL_PAYMENTS_VERSION', '0.6.0' );
define( 'ARCHONDIGITAL_PAYMENTS_FILE', __FILE__ );
define( 'ARCHONDIGITAL_PAYMENTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'ARCHONDIGITAL_PAYMENTS_URL', plugin_dir_url( __FILE__ ) );

require_once ARCHONDIGITAL_PAYMENTS_DIR . 'src/Autoloader.php';

Autoloader::register();

register_activation_hook(
	ARCHONDIGITAL_PAYMENTS_FILE,
	array( Lifecycle\Activator::class, 'activate' )
);

register_deactivation_hook(
	ARCHONDIGITAL_PAYMENTS_FILE,
	array( Lifecycle\Deactivator::class, 'deactivate' )
);

add_action(
	'plugins_loaded',
	static function (): void {
		Plugin::instance()->boot();
	}
);
