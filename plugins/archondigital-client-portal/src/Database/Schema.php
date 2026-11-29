<?php
/**
 * Database schema definition for ArchonDigital Client Portal.
 *
 * @package ArchonDigital\ClientPortal\Database
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Database;

defined( 'ABSPATH' ) || exit;

/**
 * Class Schema
 */
final class Schema {

	/**
	 * Current database schema version.
	 */
	public const DB_VERSION = '1.0.0';

	/**
	 * Option name storing installed database schema version.
	 */
	public const DB_VERSION_OPTION = 'archondigital_portal_db_version';

	/**
	 * Get full prefixed table name for a logical entity.
	 *
	 * @param string $table Logical suffix without prefix.
	 */
	public static function table( string $table ): string {
		global $wpdb;

		return $wpdb->prefix . 'ad_' . $table;
	}

	/**
	 * Return all plugin table names for safe lifecycle management.
	 *
	 * @return string[]
	 */
	public static function all_tables(): array {
		return array(
			self::table( 'client_briefs' ),
			self::table( 'service_requests' ),
			self::table( 'projects' ),
			self::table( 'project_updates' ),
			self::table( 'messages' ),
			self::table( 'notifications' ),
		);
	}

	/**
	 * Build SQL schema definitions compatible with WordPress dbDelta().
	 */
	public static function get_schema_sql(): string {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		$briefs_table          = self::table( 'client_briefs' );
		$requests_table        = self::table( 'service_requests' );
		$projects_table        = self::table( 'projects' );
		$project_updates_table = self::table( 'project_updates' );
		$messages_table        = self::table( 'messages' );
		$notifications_table   = self::table( 'notifications' );

		return "CREATE TABLE {$briefs_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			reference_code varchar(32) NOT NULL,
			user_id bigint(20) unsigned DEFAULT NULL,
			full_name varchar(160) NOT NULL,
			email varchar(190) NOT NULL,
			business_name varchar(190) NOT NULL DEFAULT '',
			service_type varchar(64) NOT NULL,
			project_description longtext NOT NULL,
			project_goals longtext NOT NULL,
			required_features longtext NOT NULL,
			budget_estimate varchar(100) NOT NULL,
			target_timeline varchar(100) NOT NULL,
			reference_url varchar(255) NOT NULL DEFAULT '',
			privacy_accepted tinyint(1) NOT NULL DEFAULT 1,
			privacy_accepted_at datetime NOT NULL,
			submission_type varchar(20) NOT NULL DEFAULT 'authenticated',
			status varchar(32) NOT NULL DEFAULT 'submitted',
			admin_notes longtext NOT NULL,
			claim_token_hash char(64) DEFAULT NULL,
			claim_token_expires_at datetime DEFAULT NULL,
			claimed_at datetime DEFAULT NULL,
			idempotency_key char(64) DEFAULT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY reference_code (reference_code),
			UNIQUE KEY idempotency_key (idempotency_key),
			KEY user_id (user_id),
			KEY email (email),
			KEY status (status)
		) {$charset_collate};

		CREATE TABLE {$requests_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			reference_code varchar(32) NOT NULL,
			brief_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			service_type varchar(64) NOT NULL,
			title varchar(200) NOT NULL,
			description longtext NOT NULL,
			additional_info longtext NOT NULL,
			status varchar(32) NOT NULL DEFAULT 'submitted',
			admin_summary longtext NOT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY reference_code (reference_code),
			KEY brief_id (brief_id),
			KEY user_id (user_id),
			KEY status (status)
		) {$charset_collate};

		CREATE TABLE {$projects_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			project_code varchar(32) NOT NULL,
			request_id bigint(20) unsigned DEFAULT NULL,
			brief_id bigint(20) unsigned DEFAULT NULL,
			user_id bigint(20) unsigned NOT NULL,
			name varchar(200) NOT NULL,
			description longtext NOT NULL,
			status varchar(32) NOT NULL DEFAULT 'planning',
			progress tinyint(3) unsigned NOT NULL DEFAULT 0,
			start_date date DEFAULT NULL,
			target_date date DEFAULT NULL,
			staging_url varchar(255) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY project_code (project_code),
			KEY request_id (request_id),
			KEY brief_id (brief_id),
			KEY user_id (user_id),
			KEY status (status)
		) {$charset_collate};

		CREATE TABLE {$project_updates_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			project_id bigint(20) unsigned NOT NULL,
			author_id bigint(20) unsigned NOT NULL,
			status varchar(32) NOT NULL,
			progress tinyint(3) unsigned NOT NULL DEFAULT 0,
			note text NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY project_id (project_id),
			KEY author_id (author_id)
		) {$charset_collate};

		CREATE TABLE {$messages_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			context_type varchar(24) NOT NULL,
			context_id bigint(20) unsigned NOT NULL,
			owner_user_id bigint(20) unsigned NOT NULL,
			sender_user_id bigint(20) unsigned NOT NULL,
			sender_role varchar(20) NOT NULL DEFAULT 'client',
			body longtext NOT NULL,
			is_read_by_client tinyint(1) NOT NULL DEFAULT 0,
			is_read_by_admin tinyint(1) NOT NULL DEFAULT 0,
			read_at datetime DEFAULT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY context_lookup (context_type,context_id),
			KEY owner_user_id (owner_user_id),
			KEY sender_user_id (sender_user_id)
		) {$charset_collate};

		CREATE TABLE {$notifications_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			event_type varchar(48) NOT NULL,
			title varchar(190) NOT NULL,
			message text NOT NULL,
			target_tab varchar(40) NOT NULL DEFAULT 'overview',
			context_type varchar(24) NOT NULL DEFAULT '',
			context_id bigint(20) unsigned NOT NULL DEFAULT 0,
			is_read tinyint(1) NOT NULL DEFAULT 0,
			read_at datetime DEFAULT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY user_read (user_id,is_read),
			KEY created_at (created_at)
		) {$charset_collate};";
	}
}
