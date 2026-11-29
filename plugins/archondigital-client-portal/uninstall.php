<?php
/**
 * Uninstall routine for ArchonDigital Client Portal.
 *
 * @package ArchonDigital\ClientPortal
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'archondigital_client_portal_version' );
