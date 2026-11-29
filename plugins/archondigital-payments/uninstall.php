<?php
/**
 * Uninstall routine for ArchonDigital Payments.
 *
 * @package ArchonDigital\Payments
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'archondigital_payments_version' );
