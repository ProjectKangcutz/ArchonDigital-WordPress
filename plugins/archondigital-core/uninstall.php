<?php
/**
 * Uninstall routine for ArchonDigital Core.
 *
 * @package ArchonDigital\Core
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'archondigital_core_version' );
