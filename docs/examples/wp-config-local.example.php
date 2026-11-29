<?php
/**
 * Contoh konfigurasi lokal wp-config.php untuk Laragon (TANPA SECRET).
 *
 * Salin bagian yang relevan ke file C:\laragon\www\archondigital\wp-config.php
 * (di luar repository Git). Jangan pernah memasukkan wp-config.php asli ke Git.
 *
 * @package ArchonDigital
 */

// ** Pengaturan Database MySQL Lokal (Laragon) ** //
define( 'DB_NAME', 'archondigital' );
define( 'DB_USER', 'root' );
define( 'DB_PASSWORD', '' ); // Isi sesuai konfigurasi MySQL lokal Anda jika ada.
define( 'DB_HOST', '127.0.0.1' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

// ** Authentication Unique Keys and Salts ** //
// Hasilkan nilai unik dari: https://api.wordpress.org/secret-key/1.1/salt/
define( 'AUTH_KEY',         'CHANGE_ME_UNIQUE_AUTH_KEY' );
define( 'SECURE_AUTH_KEY',  'CHANGE_ME_UNIQUE_SECURE_AUTH_KEY' );
define( 'LOGGED_IN_KEY',    'CHANGE_ME_UNIQUE_LOGGED_IN_KEY' );
define( 'NONCE_KEY',        'CHANGE_ME_UNIQUE_NONCE_KEY' );
define( 'AUTH_SALT',        'CHANGE_ME_UNIQUE_AUTH_SALT' );
define( 'SECURE_AUTH_SALT', 'CHANGE_ME_UNIQUE_SECURE_AUTH_SALT' );
define( 'LOGGED_IN_SALT',   'CHANGE_ME_UNIQUE_LOGGED_IN_SALT' );
define( 'NONCE_SALT',       'CHANGE_ME_UNIQUE_NONCE_SALT' );

// ** Prefix Tabel Database ** //
$table_prefix = 'adwp_';

// ** Lingkungan & Debugging Lokal ** //
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'SCRIPT_DEBUG', true );

// ** Keamanan Editor Tema/Plugin di Admin ** //
define( 'DISALLOW_FILE_EDIT', true );

/* Selesai menyunting konfigurasi lokal. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
