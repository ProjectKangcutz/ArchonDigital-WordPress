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

// ** Deteksi HTTPS Reverse Proxy Lokal (ngrok / Cloudflare Tunnel) ** //
// Hanya aktif pada environment 'local' dari alamat proxy lokal tepercaya (127.0.0.1 / ::1).
// Tidak mengubah URL database dan tidak memengaruhi akses HTTP lokal biasa maupun produksi.
if ( defined( 'WP_ENVIRONMENT_TYPE' ) && 'local' === WP_ENVIRONMENT_TYPE ) {
	$trusted_proxies = defined( 'ARCHONDIGITAL_TRUSTED_PROXY_IPS' ) && is_array( ARCHONDIGITAL_TRUSTED_PROXY_IPS )
		? ARCHONDIGITAL_TRUSTED_PROXY_IPS
		: array( '127.0.0.1', '::1' );
	$remote_addr     = isset( $_SERVER['REMOTE_ADDR'] ) ? trim( (string) $_SERVER['REMOTE_ADDR'] ) : '';
	$forwarded_proto = isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ? strtolower( trim( (string) $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ) : '';

	if ( in_array( $remote_addr, $trusted_proxies, true ) && 'https' === $forwarded_proto ) {
		$_SERVER['HTTPS']       = 'on';
		$_SERVER['SERVER_PORT'] = '443';

		$forwarded_host = '';
		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_HOST'] ) ) {
			$hosts          = explode( ',', (string) $_SERVER['HTTP_X_FORWARDED_HOST'] );
			$forwarded_host = strtolower( trim( $hosts[0] ) );
		} elseif ( ! empty( $_SERVER['HTTP_HOST'] ) ) {
			$forwarded_host = strtolower( trim( (string) $_SERVER['HTTP_HOST'] ) );
		}
		$forwarded_host = (string) preg_replace( '/:(443|80)$/', '', $forwarded_host );

		if ( 1 === preg_match( '/^[a-z0-9-]+(?:\.[a-z0-9-]+)*\.(?:ngrok-free\.app|ngrok-free\.dev|ngrok\.io|ngrok\.app|trycloudflare\.com)$/', $forwarded_host ) ) {
			$_SERVER['HTTP_HOST'] = $forwarded_host;
			if ( ! defined( 'WP_HOME' ) ) {
				define( 'WP_HOME', 'https://' . $forwarded_host );
			}
			if ( ! defined( 'WP_SITEURL' ) ) {
				define( 'WP_SITEURL', 'https://' . $forwarded_host );
			}
		}
	}
}

/* Selesai menyunting konfigurasi lokal. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
