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

// ** Deteksi HTTPS & Host Reverse Proxy Lokal (ngrok / Cloudflare Tunnel) ** //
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

		$host_candidates = array();
		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_HOST'] ) ) {
			$parts             = explode( ',', (string) $_SERVER['HTTP_X_FORWARDED_HOST'] );
			$host_candidates[] = $parts[0];
		}
		if ( ! empty( $_SERVER['HTTP_X_ORIGINAL_HOST'] ) ) {
			$parts             = explode( ',', (string) $_SERVER['HTTP_X_ORIGINAL_HOST'] );
			$host_candidates[] = $parts[0];
		}
		if ( ! empty( $_SERVER['HTTP_FORWARDED'] ) && 1 === preg_match( '/(?:^|[;,]\s*)host="?([^";,\s]+)"?/i', (string) $_SERVER['HTTP_FORWARDED'], $fwd_match ) ) {
			$host_candidates[] = $fwd_match[1];
		}
		if ( ! empty( $_SERVER['HTTP_HOST'] ) ) {
			$host_candidates[] = (string) $_SERVER['HTTP_HOST'];
		}

		$tunnel_host = '';
		foreach ( $host_candidates as $candidate ) {
			$normalized = strtolower( trim( (string) $candidate ) );
			$normalized = (string) preg_replace( '/:(443|80)$/', '', $normalized );
			if ( 1 === preg_match( '/^[a-z0-9-]+(?:\.[a-z0-9-]+)*\.(?:ngrok-free\.app|ngrok-free\.dev|ngrok\.io|ngrok\.app|trycloudflare\.com)$/', $normalized ) ) {
				$tunnel_host = $normalized;
				break;
			}
		}

		if ( '' !== $tunnel_host ) {
			$tunnel_origin          = 'https://' . $tunnel_host;
			$_SERVER['HTTP_HOST']   = $tunnel_host;
			$_SERVER['SERVER_NAME'] = $tunnel_host;

			$static_hosts = array();
			foreach ( array( 'WP_HOME', 'WP_SITEURL', 'WP_CONTENT_URL', 'WP_PLUGIN_URL' ) as $url_const ) {
				if ( defined( $url_const ) ) {
					$parsed_host = parse_url( (string) constant( $url_const ), PHP_URL_HOST );
					if ( is_string( $parsed_host ) && '' !== $parsed_host ) {
						$parsed_host = strtolower( $parsed_host );
						if ( $parsed_host !== $tunnel_host ) {
							$static_hosts[] = $parsed_host;
						}
					}
				}
			}
			$static_hosts = array_values( array_unique( $static_hosts ) );

			if ( ! defined( 'WP_HOME' ) ) {
				define( 'WP_HOME', $tunnel_origin );
			}
			if ( ! defined( 'WP_SITEURL' ) ) {
				define( 'WP_SITEURL', $tunnel_origin );
			}

			// Pastikan WP_HOME/WP_SITEURL konsisten untuk request tunnel meskipun sebelumnya didefinisikan statis.
			$GLOBALS['wp_filter']['option_home'][99]['ad_local_tunnel_home'] = array(
				'function'      => static function () use ( $tunnel_origin ): string {
					return $tunnel_origin;
				},
				'accepted_args' => 1,
			);
			$GLOBALS['wp_filter']['option_siteurl'][99]['ad_local_tunnel_siteurl'] = array(
				'function'      => static function () use ( $tunnel_origin ): string {
					return $tunnel_origin;
				},
				'accepted_args' => 1,
			);

			if ( ! empty( $static_hosts ) ) {
				$rewrite_static_origin = static function ( string $url ) use ( $static_hosts, $tunnel_origin ): string {
					foreach ( $static_hosts as $old_host ) {
						$pattern = '#^https?://' . preg_quote( $old_host, '#' ) . '(?::\d+)?(?=/|$)#i';
						if ( 1 === preg_match( $pattern, $url ) ) {
							return (string) preg_replace( $pattern, $tunnel_origin, $url, 1 );
						}
					}
					return $url;
				};

				foreach ( array( 'content_url', 'plugins_url', 'includes_url', 'theme_root_uri' ) as $url_hook ) {
					$GLOBALS['wp_filter'][ $url_hook ][99][ 'ad_local_tunnel_' . $url_hook ] = array(
						'function'      => $rewrite_static_origin,
						'accepted_args' => 1,
					);
				}
			}
		}
	}
}

/* Selesai menyunting konfigurasi lokal. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
