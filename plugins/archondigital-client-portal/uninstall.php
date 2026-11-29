<?php
/**
 * Uninstall routine for ArchonDigital Client Portal.
 * Preserves customer business data by default unless explicit opt-in deletion is enabled.
 *
 * @package ArchonDigital\ClientPortal
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$archondigital_delete_data = get_option( 'archondigital_portal_delete_data_on_uninstall', 'no' );

if ( 'yes' === $archondigital_delete_data ) {
	global $wpdb;

	$tables = array(
		$wpdb->prefix . 'ad_notifications',
		$wpdb->prefix . 'ad_messages',
		$wpdb->prefix . 'ad_project_updates',
		$wpdb->prefix . 'ad_projects',
		$wpdb->prefix . 'ad_service_requests',
		$wpdb->prefix . 'ad_client_briefs',
	);

	foreach ( $tables as $table ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
	}

	$meta_keys = array(
		'_ad_email_verified',
		'_ad_email_verify_token_hash',
		'_ad_email_verify_expires',
		'_ad_client_phone',
		'_ad_client_business_name',
		'_ad_client_contact_note',
	);
	foreach ( $meta_keys as $meta_key ) {
		delete_metadata( 'user', 0, $meta_key, '', true );
	}

	delete_option( 'archondigital_portal_db_version' );
}

delete_option( 'archondigital_client_portal_version' );
delete_option( 'archondigital_portal_delete_data_on_uninstall' );
