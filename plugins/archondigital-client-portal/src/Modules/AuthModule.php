<?php
/**
 * Authentication, Registration, Email Verification, Password Reset, and Profile Management.
 *
 * @package ArchonDigital\ClientPortal\Modules
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Modules;

use ArchonDigital\ClientPortal\Security\RateLimiter;
use ArchonDigital\ClientPortal\Security\Roles;
use ArchonDigital\ClientPortal\Support\PortalHelpers;

defined( 'ABSPATH' ) || exit;

/**
 * Class AuthModule
 */
final class AuthModule {

	public const META_EMAIL_VERIFIED      = '_ad_email_verified';
	public const META_VERIFY_TOKEN_HASH   = '_ad_email_verify_token_hash';
	public const META_VERIFY_EXPIRES      = '_ad_email_verify_expires';
	public const META_PHONE               = '_ad_client_phone';
	public const META_BUSINESS_NAME       = '_ad_client_business_name';
	public const META_CONTACT_NOTE        = '_ad_client_contact_note';

	/**
	 * Register WordPress authentication & portal form hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'prepare_extension_point' ) );
		add_action( 'init', array( $this, 'handle_email_verification_link' ) );

		add_action( 'admin_post_nopriv_ad_portal_register', array( $this, 'handle_register' ) );
		add_action( 'admin_post_ad_portal_register', array( $this, 'handle_register' ) );

		add_action( 'admin_post_nopriv_ad_portal_login', array( $this, 'handle_login' ) );
		add_action( 'admin_post_ad_portal_login', array( $this, 'handle_login' ) );

		add_action( 'admin_post_nopriv_ad_portal_resend_verification', array( $this, 'handle_resend_verification' ) );
		add_action( 'admin_post_ad_portal_resend_verification', array( $this, 'handle_resend_verification' ) );

		add_action( 'admin_post_nopriv_ad_portal_forgot_password', array( $this, 'handle_forgot_password' ) );
		add_action( 'admin_post_ad_portal_forgot_password', array( $this, 'handle_forgot_password' ) );

		add_action( 'admin_post_nopriv_ad_portal_reset_password', array( $this, 'handle_reset_password' ) );
		add_action( 'admin_post_ad_portal_reset_password', array( $this, 'handle_reset_password' ) );

		add_action( 'admin_post_ad_portal_logout', array( $this, 'handle_logout' ) );
		add_action( 'admin_post_nopriv_ad_portal_logout', array( $this, 'handle_logout' ) );
		add_action( 'admin_post_ad_portal_update_profile', array( $this, 'handle_update_profile' ) );
		add_action( 'admin_post_ad_portal_change_password', array( $this, 'handle_change_password' ) );

		add_filter( 'authenticate', array( $this, 'enforce_verified_client_login' ), 30, 3 );
	}

	/**
	 * Keep Stage 1 extension point intact.
	 */
	public function prepare_extension_point(): void {
		do_action( 'archondigital_portal_auth_init' );
	}

	/**
	 * Prevent unverified client accounts from logging in through WordPress core login as well.
	 *
	 * @param \WP_User|\WP_Error|null $user     Authenticated user or error.
	 * @param string                  $username Username/email.
	 * @param string                  $password Raw password.
	 * @return \WP_User|\WP_Error|null
	 */
	public function enforce_verified_client_login( $user, string $username, string $password ) {
		if ( ! $user instanceof \WP_User ) {
			return $user;
		}

		if ( '0' === get_user_meta( $user->ID, self::META_EMAIL_VERIFIED, true ) ) {
			return new \WP_Error(
				'ad_email_unverified',
				__( 'Email atau kata sandi tidak valid, atau akun belum diverifikasi.', 'archondigital-client-portal' )
			);
		}

		return $user;
	}

	/**
	 * Handle email verification token link.
	 */
	public function handle_email_verification_link(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Token-based one-time cryptographic verification.
		if ( ! isset( $_GET['ad_portal_action'] ) || 'verify_email' !== sanitize_key( wp_unslash( (string) $_GET['ad_portal_action'] ) ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$user_id = isset( $_GET['uid'] ) ? absint( wp_unslash( $_GET['uid'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token   = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['token'] ) ) : '';

		$redirect_base = PortalHelpers::get_portal_url( array( 'auth' => 'login' ) );

		if ( $user_id <= 0 || '' === $token ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Tautan verifikasi email tidak valid atau sudah kedaluwarsa.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_base ) );
			exit;
		}

		$stored_hash = (string) get_user_meta( $user_id, self::META_VERIFY_TOKEN_HASH, true );
		$expires     = (int) get_user_meta( $user_id, self::META_VERIFY_EXPIRES, true );
		$token_hash  = hash( 'sha256', $token );

		if ( '' === $stored_hash || $expires < time() || ! hash_equals( $stored_hash, $token_hash ) ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Tautan verifikasi email tidak valid atau sudah kedaluwarsa.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_base ) );
			exit;
		}

		update_user_meta( $user_id, self::META_EMAIL_VERIFIED, '1' );
		delete_user_meta( $user_id, self::META_VERIFY_TOKEN_HASH );
		delete_user_meta( $user_id, self::META_VERIFY_EXPIRES );

		$flash = PortalHelpers::set_flash( 'auth', 'success', __( 'Alamat email berhasil diverifikasi. Silakan masuk ke Client Portal.', 'archondigital-client-portal' ) );
		wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_base ) );
		exit;
	}

	/**
	 * Handle public client account registration.
	 */
	public function handle_register(): void {
		if ( is_user_logged_in() ) {
			wp_safe_redirect( PortalHelpers::get_portal_url() );
			exit;
		}

		$redirect_back = PortalHelpers::get_portal_url( array( 'auth' => 'register' ) );

		$nonce = isset( $_POST['ad_register_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_register_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ad_portal_register' ) ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Sesi formulir kedaluwarsa. Muat ulang halaman dan coba kembali.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		if ( RateLimiter::is_honeypot_triggered() ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Permintaan pendaftaran tidak dapat diproses.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		$ip = RateLimiter::get_client_ip();
		if ( RateLimiter::is_limited( 'register_ip', $ip, 5 ) ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Terlalu banyak percobaan pendaftaran. Silakan tunggu beberapa menit.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}
		RateLimiter::hit( 'register_ip', $ip, 900 );

		$full_name        = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['full_name'] ) ) : '';
		$email            = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		$business_name    = isset( $_POST['business_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['business_name'] ) ) : '';
		$password         = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$password_confirm = isset( $_POST['password_confirm'] ) ? (string) wp_unslash( $_POST['password_confirm'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$privacy_accepted = isset( $_POST['privacy_accepted'] ) && '1' === (string) wp_unslash( $_POST['privacy_accepted'] );

		if ( mb_strlen( $full_name ) < 2 || mb_strlen( $full_name ) > 120 ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Nama lengkap wajib diisi (2–120 karakter).', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		if ( ! is_email( $email ) ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Masukkan alamat email yang valid.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		$pw_error = self::validate_password_strength( $password, $password_confirm );
		if ( '' !== $pw_error ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', $pw_error );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		if ( ! $privacy_accepted ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Anda harus menyetujui kebijakan privasi untuk membuat akun.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		// Prevent duplicate email without leaking account existence.
		if ( false !== email_exists( $email ) ) {
			$flash = PortalHelpers::set_flash(
				'auth',
				'warning',
				__( 'Pendaftaran tidak dapat dilanjutkan dengan alamat email tersebut. Jika Anda sudah memiliki akun, silakan masuk atau gunakan fitur lupa kata sandi.', 'archondigital-client-portal' )
			);
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		Roles::ensure_roles();
		$username = $this->generate_unique_username( $email );

		$user_id = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_pass'    => $password,
				'user_email'   => $email,
				'display_name' => $full_name,
				'first_name'   => $full_name,
				'role'         => Roles::CLIENT_ROLE,
			)
		);

		if ( is_wp_error( $user_id ) ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Gagal membuat akun saat ini. Silakan periksa data Anda dan coba lagi.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		if ( class_exists( 'WooCommerce' ) && null !== get_role( 'customer' ) ) {
			$created_user = get_userdata( (int) $user_id );
			if ( $created_user instanceof \WP_User ) {
				$created_user->add_role( 'customer' );
			}
		}

		if ( '' !== $business_name ) {
			update_user_meta( $user_id, self::META_BUSINESS_NAME, $business_name );
		}

		$mail_sent = $this->issue_and_send_verification( $user_id, $email, $full_name );

		$login_redirect = PortalHelpers::get_portal_url( array( 'auth' => 'login' ) );
		if ( $mail_sent ) {
			$flash = PortalHelpers::set_flash(
				'auth',
				'success',
				__( 'Akun Anda berhasil dibuat. Tautan verifikasi email telah dikirimkan; silakan verifikasi sebelum masuk.', 'archondigital-client-portal' )
			);
		} else {
			$flash = PortalHelpers::set_flash(
				'auth',
				'warning',
				__( 'Akun Anda telah dibuat dengan status menunggu verifikasi, namun pengiriman email pada server ini belum tersedia. Anda dapat meminta kirim ulang atau menghubungi admin untuk verifikasi.', 'archondigital-client-portal' )
			);
		}

		wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $login_redirect ) );
		exit;
	}

	/**
	 * Handle portal login via WordPress native authentication + brute-force protection.
	 */
	public function handle_login(): void {
		if ( is_user_logged_in() ) {
			wp_safe_redirect( PortalHelpers::get_portal_url() );
			exit;
		}

		$redirect_back = PortalHelpers::get_portal_url( array( 'auth' => 'login' ) );
		$nonce         = isset( $_POST['ad_login_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_login_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'ad_portal_login' ) ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Sesi formulir kedaluwarsa. Muat ulang halaman dan coba lagi.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$remember = isset( $_POST['remember'] ) && '1' === (string) wp_unslash( $_POST['remember'] );

		$ip         = RateLimiter::get_client_ip();
		$email_key  = strtolower( $email );

		if ( RateLimiter::is_limited( 'login_ip', $ip, 8 ) || ( '' !== $email_key && RateLimiter::is_limited( 'login_email', $email_key, 5 ) ) ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Terlalu banyak percobaan masuk yang gagal. Silakan tunggu 15 menit sebelum mencoba lagi.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		$generic_error = __( 'Email atau kata sandi tidak valid, atau akun belum diverifikasi.', 'archondigital-client-portal' );

		if ( ! is_email( $email ) || '' === $password ) {
			RateLimiter::hit( 'login_ip', $ip, 900 );
			$flash = PortalHelpers::set_flash( 'auth', 'error', $generic_error );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		$user_obj = get_user_by( 'email', $email );
		if ( ! $user_obj instanceof \WP_User ) {
			RateLimiter::hit( 'login_ip', $ip, 900 );
			RateLimiter::hit( 'login_email', $email_key, 900 );
			$flash = PortalHelpers::set_flash( 'auth', 'error', $generic_error );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		if ( '0' === get_user_meta( $user_obj->ID, self::META_EMAIL_VERIFIED, true ) ) {
			RateLimiter::hit( 'login_ip', $ip, 900 );
			RateLimiter::hit( 'login_email', $email_key, 900 );
			$flash = PortalHelpers::set_flash( 'auth', 'error', $generic_error );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		$signed_user = wp_signon(
			array(
				'user_login'    => $user_obj->user_login,
				'user_password' => $password,
				'remember'      => $remember,
			),
			is_ssl()
		);

		if ( is_wp_error( $signed_user ) ) {
			RateLimiter::hit( 'login_ip', $ip, 900 );
			RateLimiter::hit( 'login_email', $email_key, 900 );
			$flash = PortalHelpers::set_flash( 'auth', 'error', $generic_error );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		RateLimiter::clear( 'login_ip', $ip );
		RateLimiter::clear( 'login_email', $email_key );

		wp_safe_redirect( PortalHelpers::get_portal_url() );
		exit;
	}

	/**
	 * Handle resend email verification request with neutral non-enumerating feedback.
	 */
	public function handle_resend_verification(): void {
		$redirect_back = PortalHelpers::get_portal_url( array( 'auth' => 'verify' ) );
		$nonce         = isset( $_POST['ad_resend_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_resend_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'ad_portal_resend_verification' ) ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Sesi formulir tidak valid.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		$ip = RateLimiter::get_client_ip();
		if ( RateLimiter::is_limited( 'resend_ip', $ip, 5 ) ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Terlalu banyak permintaan. Coba lagi beberapa menit lagi.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}
		RateLimiter::hit( 'resend_ip', $ip, 900 );

		$email     = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		$email_key = strtolower( $email );

		if ( '' !== $email_key ) {
			if ( RateLimiter::is_limited( 'resend_email', $email_key, 5 ) ) {
				$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Terlalu banyak permintaan. Coba lagi beberapa menit lagi.', 'archondigital-client-portal' ) );
				wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
				exit;
			}
			RateLimiter::hit( 'resend_email', $email_key, 900 );
		}

		if ( is_email( $email ) ) {
			$user = get_user_by( 'email', $email );
			if ( $user instanceof \WP_User && '0' === get_user_meta( $user->ID, self::META_EMAIL_VERIFIED, true ) ) {
				$sent = $this->issue_and_send_verification( $user->ID, $user->user_email, $user->display_name );
				if ( ! $sent ) {
					$flash = PortalHelpers::set_flash( 'auth', 'warning', __( 'Permintaan diproses, tetapi pengiriman email pada server ini belum berhasil. Hubungi admin apabila memerlukan verifikasi manual.', 'archondigital-client-portal' ) );
					wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
					exit;
				}
			}
		}

		$flash = PortalHelpers::set_flash(
			'auth',
			'info',
			__( 'Jika alamat email tersebut terdaftar dan belum terverifikasi, tautan verifikasi baru telah diproses untuk dikirimkan.', 'archondigital-client-portal' )
		);
		wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
		exit;
	}

	/**
	 * Handle forgot password using WordPress native retrieve_password() without email enumeration.
	 */
	public function handle_forgot_password(): void {
		$redirect_back = PortalHelpers::get_portal_url( array( 'auth' => 'forgot' ) );
		$nonce         = isset( $_POST['ad_forgot_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_forgot_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'ad_portal_forgot_password' ) ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Sesi formulir tidak valid.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}

		$ip = RateLimiter::get_client_ip();
		if ( RateLimiter::is_limited( 'forgot_ip', $ip, 5 ) ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Terlalu banyak permintaan reset kata sandi. Silakan tunggu beberapa menit.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
			exit;
		}
		RateLimiter::hit( 'forgot_ip', $ip, 900 );

		$email     = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		$email_key = strtolower( $email );

		if ( '' !== $email_key ) {
			if ( RateLimiter::is_limited( 'forgot_email', $email_key, 5 ) ) {
				$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Terlalu banyak permintaan reset kata sandi. Silakan tunggu beberapa menit.', 'archondigital-client-portal' ) );
				wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
				exit;
			}
			RateLimiter::hit( 'forgot_email', $email_key, 900 );
		}

		if ( is_email( $email ) ) {
			add_filter( 'retrieve_password_message', array( $this, 'customize_reset_email_link' ), 10, 4 );
			$result = retrieve_password( $email );
			remove_filter( 'retrieve_password_message', array( $this, 'customize_reset_email_link' ), 10 );

			if ( is_wp_error( $result ) && 'retrieve_password_email_failure' === $result->get_error_code() ) {
				$flash = PortalHelpers::set_flash( 'auth', 'warning', __( 'Server email gagal mengirimkan pesan reset kata sandi. Pastikan konfigurasi email server aktif atau hubungi admin.', 'archondigital-client-portal' ) );
				wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
				exit;
			}
		}

		$flash = PortalHelpers::set_flash(
			'auth',
			'info',
			__( 'Jika alamat email terdaftar pada sistem kami, instruksi atur ulang kata sandi telah dikirimkan.', 'archondigital-client-portal' )
		);
		wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_back ) );
		exit;
	}

	/**
	 * Point WordPress password reset link inside emails to our Client Portal reset view.
	 *
	 * @param string   $message    Default WP reset message.
	 * @param string   $key        Reset key.
	 * @param string   $user_login Username.
	 * @param \WP_User $user_data  User object.
	 */
	public function customize_reset_email_link( string $message, string $key, string $user_login, \WP_User $user_data ): string {
		$reset_url = PortalHelpers::get_portal_url(
			array(
				'auth'  => 'reset',
				'key'   => rawurlencode( $key ),
				'login' => rawurlencode( $user_login ),
			)
		);

		return sprintf(
			/* translators: 1: user display name, 2: reset url */
			__( "Halo %1\$s,\n\nKami menerima permintaan untuk mengatur ulang kata sandi akun Client Portal ArchonDigital Anda.\n\nSilakan buka tautan berikut untuk membuat kata sandi baru:\n%2\$s\n\nJika Anda tidak merasa meminta perubahan ini, abaikan email ini.", 'archondigital-client-portal' ),
			$user_data->display_name,
			$reset_url
		);
	}

	/**
	 * Handle password reset using WordPress check_password_reset_key() + reset_password().
	 */
	public function handle_reset_password(): void {
		$login = isset( $_POST['rp_login'] ) ? sanitize_user( wp_unslash( (string) $_POST['rp_login'] ), true ) : '';
		$key   = isset( $_POST['rp_key'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['rp_key'] ) ) : '';

		$redirect_reset = PortalHelpers::get_portal_url(
			array(
				'auth'  => 'reset',
				'login' => rawurlencode( $login ),
				'key'   => rawurlencode( $key ),
			)
		);

		$nonce = isset( $_POST['ad_reset_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_reset_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ad_portal_reset_password' ) ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Sesi formulir tidak valid.', 'archondigital-client-portal' ) );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_reset ) );
			exit;
		}

		$user = check_password_reset_key( $key, $login );
		if ( is_wp_error( $user ) ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', __( 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa.', 'archondigital-client-portal' ) );
			wp_safe_redirect( PortalHelpers::get_portal_url( array( 'auth' => 'forgot', 'ad_notice' => $flash ) ) );
			exit;
		}

		$password         = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$password_confirm = isset( $_POST['password_confirm'] ) ? (string) wp_unslash( $_POST['password_confirm'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$pw_error         = self::validate_password_strength( $password, $password_confirm );

		if ( '' !== $pw_error ) {
			$flash = PortalHelpers::set_flash( 'auth', 'error', $pw_error );
			wp_safe_redirect( add_query_arg( 'ad_notice', $flash, $redirect_reset ) );
			exit;
		}

		reset_password( $user, $password );

		$flash = PortalHelpers::set_flash( 'auth', 'success', __( 'Kata sandi Anda berhasil diperbarui. Silakan masuk menggunakan kata sandi baru.', 'archondigital-client-portal' ) );
		wp_safe_redirect( PortalHelpers::get_portal_url( array( 'auth' => 'login', 'ad_notice' => $flash ) ) );
		exit;
	}

	/**
	 * Handle portal logout securely with POST + nonce verification and WordPress session termination.
	 */
	public function handle_logout(): void {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( PortalHelpers::get_portal_url( array( 'auth' => 'login' ) ) );
			exit;
		}

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_METHOD'] ) ) ) : '';
		$nonce  = isset( $_POST['ad_logout_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_logout_nonce'] ) ) : '';

		if ( 'POST' !== $method || ! wp_verify_nonce( $nonce, 'ad_portal_logout' ) ) {
			wp_die( esc_html__( 'Permintaan logout tidak valid.', 'archondigital-client-portal' ), 403 );
		}

		wp_logout();
		wp_set_current_user( 0 );
		nocache_headers();

		$flash = PortalHelpers::set_flash( 'auth', 'info', __( 'Anda telah keluar dari Client Portal.', 'archondigital-client-portal' ) );
		wp_safe_redirect( PortalHelpers::get_portal_url( array( 'auth' => 'login', 'ad_notice' => $flash ) ) );
		exit;
	}

	/**
	 * Handle client profile update (display name & contact metadata; email cannot be silently swapped).
	 */
	public function handle_update_profile(): void {
		if ( ! is_user_logged_in() || ! current_user_can( Roles::CAP_ACCESS ) ) {
			wp_die( esc_html__( 'Anda harus masuk untuk mengubah profil.', 'archondigital-client-portal' ), 403 );
		}

		$nonce = isset( $_POST['ad_profile_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_profile_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ad_portal_update_profile' ) ) {
			wp_die( esc_html__( 'Sesi formulir tidak valid.', 'archondigital-client-portal' ), 403 );
		}

		$user_id       = get_current_user_id();
		$display_name  = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['display_name'] ) ) : '';
		$business_name = isset( $_POST['business_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['business_name'] ) ) : '';
		$phone         = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['phone'] ) ) : '';
		$contact_note  = isset( $_POST['contact_note'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['contact_note'] ) ) : '';

		if ( mb_strlen( $display_name ) < 2 || mb_strlen( $display_name ) > 120 ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Nama tampilan harus antara 2 hingga 120 karakter.', 'archondigital-client-portal' ) );
			wp_safe_redirect( PortalHelpers::get_portal_url( array( 'tab' => 'profile', 'ad_notice' => $flash ) ) );
			exit;
		}

		if ( '' !== $phone && ! preg_match( '/^[0-9+\-\s()]{6,25}$/', $phone ) ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Format nomor kontak tidak valid.', 'archondigital-client-portal' ) );
			wp_safe_redirect( PortalHelpers::get_portal_url( array( 'tab' => 'profile', 'ad_notice' => $flash ) ) );
			exit;
		}

		wp_update_user(
			array(
				'ID'           => $user_id,
				'display_name' => $display_name,
				'first_name'   => $display_name,
			)
		);

		update_user_meta( $user_id, self::META_BUSINESS_NAME, mb_substr( $business_name, 0, 190 ) );
		update_user_meta( $user_id, self::META_PHONE, $phone );
		update_user_meta( $user_id, self::META_CONTACT_NOTE, mb_substr( $contact_note, 0, 500 ) );

		$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'success', __( 'Profil akun berhasil diperbarui.', 'archondigital-client-portal' ) );
		wp_safe_redirect( PortalHelpers::get_portal_url( array( 'tab' => 'profile', 'ad_notice' => $flash ) ) );
		exit;
	}

	/**
	 * Handle authenticated password change via WordPress native wp_set_password().
	 */
	public function handle_change_password(): void {
		if ( ! is_user_logged_in() || ! current_user_can( Roles::CAP_ACCESS ) ) {
			wp_die( esc_html__( 'Anda harus masuk untuk mengubah kata sandi.', 'archondigital-client-portal' ), 403 );
		}

		$nonce = isset( $_POST['ad_pw_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ad_pw_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ad_portal_change_password' ) ) {
			wp_die( esc_html__( 'Sesi formulir tidak valid.', 'archondigital-client-portal' ), 403 );
		}

		$user    = wp_get_current_user();
		$user_id = (int) $user->ID;

		$current_pw = isset( $_POST['current_password'] ) ? (string) wp_unslash( $_POST['current_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$new_pw     = isset( $_POST['new_password'] ) ? (string) wp_unslash( $_POST['new_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$confirm_pw = isset( $_POST['confirm_password'] ) ? (string) wp_unslash( $_POST['confirm_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( '' === $current_pw || ! wp_check_password( $current_pw, $user->user_pass, $user_id ) ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', __( 'Kata sandi saat ini tidak sesuai.', 'archondigital-client-portal' ) );
			wp_safe_redirect( PortalHelpers::get_portal_url( array( 'tab' => 'profile', 'ad_notice' => $flash ) ) );
			exit;
		}

		$pw_error = self::validate_password_strength( $new_pw, $confirm_pw );
		if ( '' !== $pw_error ) {
			$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'error', $pw_error );
			wp_safe_redirect( PortalHelpers::get_portal_url( array( 'tab' => 'profile', 'ad_notice' => $flash ) ) );
			exit;
		}

		wp_set_password( $new_pw, $user_id );
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true, is_ssl() );

		$flash = PortalHelpers::set_flash( 'portal_' . $user_id, 'success', __( 'Kata sandi akun berhasil diperbarui.', 'archondigital-client-portal' ) );
		wp_safe_redirect( PortalHelpers::get_portal_url( array( 'tab' => 'profile', 'ad_notice' => $flash ) ) );
		exit;
	}

	/**
	 * Issue verification token, save SHA-256 hash, and dispatch verification email.
	 *
	 * @param int    $user_id   User ID.
	 * @param string $email     User email.
	 * @param string $full_name User display name.
	 */
	private function issue_and_send_verification( int $user_id, string $email, string $full_name ): bool {
		$token = bin2hex( random_bytes( 32 ) );

		update_user_meta( $user_id, self::META_EMAIL_VERIFIED, '0' );
		update_user_meta( $user_id, self::META_VERIFY_TOKEN_HASH, hash( 'sha256', $token ) );
		update_user_meta( $user_id, self::META_VERIFY_EXPIRES, (string) ( time() + DAY_IN_SECONDS ) );

		$verify_url = PortalHelpers::get_portal_url(
			array(
				'ad_portal_action' => 'verify_email',
				'uid'              => $user_id,
				'token'            => $token,
			)
		);

		$subject = __( '[ArchonDigital] Verifikasi Alamat Email Client Portal', 'archondigital-client-portal' );
		$body    = sprintf(
			/* translators: 1: user name, 2: verify link */
			__( "Halo %1\$s,\n\nTerima kasih telah mendaftar di Client Portal ArchonDigital.\n\nSilakan verifikasi alamat email Anda melalui tautan berikut (berlaku 24 jam):\n%2\$s\n\nJika Anda tidak merasa mendaftar, abaikan email ini.", 'archondigital-client-portal' ),
			$full_name,
			$verify_url
		);

		return PortalHelpers::send_mail_safe( $email, $subject, $body );
	}

	/**
	 * Enforce password policy (>=10 chars, includes letter and digit).
	 *
	 * @param string $password         Password.
	 * @param string $password_confirm Confirmation.
	 * @return string Empty if valid, localized error message otherwise.
	 */
	public static function validate_password_strength( string $password, string $password_confirm ): string {
		if ( strlen( $password ) < 10 || strlen( $password ) > 128 ) {
			return __( 'Kata sandi harus terdiri dari 10 hingga 128 karakter.', 'archondigital-client-portal' );
		}

		if ( ! preg_match( '/[A-Za-z]/', $password ) || ! preg_match( '/[0-9]/', $password ) ) {
			return __( 'Kata sandi wajib mengandung kombinasi huruf dan angka.', 'archondigital-client-portal' );
		}

		if ( ! hash_equals( $password, $password_confirm ) ) {
			return __( 'Konfirmasi kata sandi tidak cocok.', 'archondigital-client-portal' );
		}

		return '';
	}

	/**
	 * Build a safe unique WordPress username derived from email.
	 *
	 * @param string $email Valid email.
	 */
	private function generate_unique_username( string $email ): string {
		$local = sanitize_user( (string) strstr( $email, '@', true ), true );
		if ( '' === $local ) {
			$local = 'client';
		}

		$candidate = substr( $local, 0, 40 );
		$suffix    = 1;

		while ( username_exists( $candidate ) ) {
			$candidate = substr( $local, 0, 32 ) . '_' . $suffix;
			++$suffix;
		}

		return $candidate;
	}
}
