<?php
/**
 * Public Contact Form AJAX handler & wp_mail() dispatcher (FluentSMTP-compatible).
 *
 * @package ArchonDigital\Core\Contact
 */

declare(strict_types=1);

namespace ArchonDigital\Core\Contact;

use ArchonDigital\Core\Security\RateLimiter;

defined( 'ABSPATH' ) || exit;

/**
 * Class ContactModule
 */
final class ContactModule {

	/**
	 * WordPress AJAX action slug.
	 */
	public const AJAX_ACTION = 'archondigital_submit_contact';

	/**
	 * WordPress nonce action and field name.
	 */
	public const NONCE_ACTION = 'ad_contact_submit';
	public const NONCE_FIELD  = 'ad_contact_nonce';

	/**
	 * Hidden anti-spam honeypot field name.
	 */
	public const HONEYPOT_FIELD = 'ad_company_website';

	/**
	 * Official recipient email address for public contact inquiries.
	 */
	public const RECIPIENT_EMAIL = 'admin@archondigital.web.id';

	/**
	 * Rate limit thresholds (15-minute sliding window).
	 */
	private const RATE_LIMIT_BURST_IP  = 15;
	private const RATE_LIMIT_MAX_IP    = 5;
	private const RATE_LIMIT_MAX_EMAIL = 3;
	private const RATE_LIMIT_WINDOW    = 900;

	/**
	 * Register WordPress AJAX hooks for both guest and authenticated visitors.
	 */
	public function register(): void {
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'handle_ajax_submit' ) );
		add_action( 'wp_ajax_nopriv_' . self::AJAX_ACTION, array( $this, 'handle_ajax_submit' ) );
	}

	/**
	 * Return allowed optional service topics matching the public ArchonDigital services.
	 *
	 * @return array<string, string>
	 */
	public static function get_allowed_services(): array {
		return array(
			'umkm-landing'    => __( 'Website UMKM & Landing Page', 'archondigital-core' ),
			'company-profile' => __( 'Company Profile', 'archondigital-core' ),
			'ecommerce'       => __( 'Website E-Commerce', 'archondigital-core' ),
			'custom-web'      => __( 'Custom Web Development', 'archondigital-core' ),
		);
	}

	/**
	 * Handle public AJAX contact form submission with strict validation, nonce, honeypot, and rate limiting.
	 */
	public function handle_ajax_submit(): void {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_METHOD'] ) ) ) : '';
		if ( 'POST' !== $method ) {
			wp_send_json_error(
				array(
					'message' => __( 'Metode permintaan tidak diizinkan.', 'archondigital-core' ),
				),
				405
			);
		}

		if ( ! $this->is_allowed_origin() ) {
			wp_send_json_error(
				array(
					'message' => __( 'Permintaan tidak berasal dari domain situs yang sah.', 'archondigital-core' ),
				),
				403
			);
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is verified immediately on the next line.
		$raw_nonce = isset( $_POST[ self::NONCE_FIELD ] ) && is_scalar( $_POST[ self::NONCE_FIELD ] )
			? sanitize_text_field( wp_unslash( (string) $_POST[ self::NONCE_FIELD ] ) )
			: '';

		if ( '' === $raw_nonce || false === wp_verify_nonce( $raw_nonce, self::NONCE_ACTION ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Sesi formulir telah kedaluwarsa atau tidak valid. Silakan muat ulang halaman dan coba lagi.', 'archondigital-core' ),
				),
				403
			);
		}

		if ( RateLimiter::is_honeypot_triggered( self::HONEYPOT_FIELD ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Permintaan tidak dapat diproses. Silakan muat ulang halaman dan coba lagi.', 'archondigital-core' ),
				),
				400
			);
		}

		$client_ip = RateLimiter::get_client_ip();
		if (
			RateLimiter::is_limited( 'contact_burst', $client_ip, self::RATE_LIMIT_BURST_IP )
			|| RateLimiter::is_limited( 'contact_ip', $client_ip, self::RATE_LIMIT_MAX_IP )
		) {
			wp_send_json_error(
				array(
					'message' => __( 'Terlalu banyak percobaan pengiriman. Silakan tunggu beberapa menit sebelum mencoba lagi.', 'archondigital-core' ),
				),
				429
			);
		}

		RateLimiter::hit( 'contact_burst', $client_ip, self::RATE_LIMIT_WINDOW );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		$validation = self::validate_and_sanitize( wp_unslash( $_POST ) );
		if ( ! $validation['valid'] ) {
			wp_send_json_error(
				array(
					'message' => __( 'Mohon periksa kembali kolom formulir yang masih perlu dilengkapi atau diperbaiki.', 'archondigital-core' ),
					'errors'  => $validation['errors'],
				),
				422
			);
		}

		$clean_data = $validation['data'];

		if ( RateLimiter::is_limited( 'contact_email', strtolower( $clean_data['email'] ), self::RATE_LIMIT_MAX_EMAIL ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Batas pengiriman untuk alamat email ini sementara tercapai. Silakan tunggu beberapa menit atau hubungi kami melalui WhatsApp resmi.', 'archondigital-core' ),
				),
				429
			);
		}

		RateLimiter::hit( 'contact_ip', $client_ip, self::RATE_LIMIT_WINDOW );
		RateLimiter::hit( 'contact_email', strtolower( $clean_data['email'] ), self::RATE_LIMIT_WINDOW );

		$sent = $this->dispatch_email( $clean_data );
		if ( ! $sent ) {
			wp_send_json_error(
				array(
					'message' => __( 'Maaf, pesan Anda belum dapat dikirim saat ini. Silakan coba beberapa saat lagi atau hubungi kami melalui WhatsApp resmi.', 'archondigital-core' ),
				),
				500
			);
		}

		wp_send_json_success(
			array(
				'message' => __( 'Terima kasih, pesan Anda telah berhasil dikirim. Tim ArchonDigital akan meninjau pesan Anda dan merespons melalui email.', 'archondigital-core' ),
			),
			200
		);
	}

	/**
	 * Validate and sanitize unslashed form submission payload.
	 *
	 * @param array<string, mixed> $input Unslashed form input array.
	 * @return array{valid: bool, data: array<string, string>, errors: array<string, string>}
	 */
	public static function validate_and_sanitize( array $input ): array {
		$errors = array();

		$raw_name    = isset( $input['name'] ) && is_scalar( $input['name'] ) ? (string) $input['name'] : '';
		$raw_email   = isset( $input['email'] ) && is_scalar( $input['email'] ) ? (string) $input['email'] : '';
		$raw_subject = isset( $input['subject'] ) && is_scalar( $input['subject'] ) ? (string) $input['subject'] : '';
		$raw_service = isset( $input['service'] ) && is_scalar( $input['service'] ) ? (string) $input['service'] : '';
		$raw_message = isset( $input['message'] ) && is_scalar( $input['message'] ) ? (string) $input['message'] : '';

		$name    = self::sanitize_single_line( $raw_name );
		$subject = self::sanitize_single_line( $raw_subject );

		// Reject raw control/header-breaking characters before email sanitization.
		$has_bad_email_chars = 1 === preg_match( '/[\r\n\x00-\x1F\x7F<>]/', trim( $raw_email ) );
		$email               = $has_bad_email_chars ? '' : sanitize_email( trim( $raw_email ) );

		$service_key      = sanitize_key( $raw_service );
		$allowed_services = self::get_allowed_services();
		$service_label    = '';
		if ( '' !== $service_key ) {
			if ( ! isset( $allowed_services[ $service_key ] ) ) {
				$errors['service'] = __( 'Topik layanan yang dipilih tidak valid.', 'archondigital-core' );
			} else {
				$service_label = $allowed_services[ $service_key ];
			}
		}

		$message = trim( sanitize_textarea_field( str_replace( array( "\r\n", "\r" ), "\n", $raw_message ) ) );

		$name_len    = self::text_length( $name );
		$email_len   = self::text_length( $email );
		$subject_len = self::text_length( $subject );
		$message_len = self::text_length( $message );

		if ( '' === $name || $name_len < 2 ) {
			$errors['name'] = __( 'Nama lengkap wajib diisi (minimal 2 karakter).', 'archondigital-core' );
		} elseif ( $name_len > 100 ) {
			$errors['name'] = __( 'Nama lengkap maksimal 100 karakter.', 'archondigital-core' );
		}

		if ( '' === $email || false === is_email( $email ) ) {
			$errors['email'] = __( 'Masukkan alamat email yang valid.', 'archondigital-core' );
		} elseif ( $email_len > 150 ) {
			$errors['email'] = __( 'Alamat email maksimal 150 karakter.', 'archondigital-core' );
		}

		if ( '' === $subject || $subject_len < 3 ) {
			$errors['subject'] = __( 'Subjek pesan wajib diisi (minimal 3 karakter).', 'archondigital-core' );
		} elseif ( $subject_len > 150 ) {
			$errors['subject'] = __( 'Subjek pesan maksimal 150 karakter.', 'archondigital-core' );
		}

		if ( '' === $message || $message_len < 10 ) {
			$errors['message'] = __( 'Pesan wajib diisi (minimal 10 karakter).', 'archondigital-core' );
		} elseif ( $message_len > 3000 ) {
			$errors['message'] = __( 'Pesan maksimal 3000 karakter.', 'archondigital-core' );
		}

		return array(
			'valid'  => empty( $errors ),
			'data'   => array(
				'name'          => $name,
				'email'         => $email,
				'subject'       => $subject,
				'service'       => $service_key,
				'service_label' => $service_label,
				'message'       => $message,
			),
			'errors' => $errors,
		);
	}

	/**
	 * Build sanitized email subject, plain-text body, and headers (Reply-To visitor email, never From).
	 *
	 * @param array<string, string> $data Validated and sanitized form data.
	 * @return array{to: string, subject: string, body: string, headers: string[]}
	 */
	public static function build_email_payload( array $data ): array {
		$safe_subject = self::sanitize_single_line( $data['subject'] ?? '' );
		$safe_name    = self::sanitize_single_line( $data['name'] ?? '' );
		$safe_email   = sanitize_email( $data['email'] ?? '' );
		$safe_service = self::sanitize_single_line( $data['service_label'] ?? '' );
		$safe_message = trim( sanitize_textarea_field( $data['message'] ?? '' ) );

		$mail_subject = '[ArchonDigital Contact] ' . $safe_subject;

		$lines = array(
			__( 'Pesan Baru dari Formulir Kontak ArchonDigital', 'archondigital-core' ),
			'==================================================',
			sprintf( '%s: %s', __( 'Nama Lengkap', 'archondigital-core' ), $safe_name ),
			sprintf( '%s: %s', __( 'Alamat Email', 'archondigital-core' ), $safe_email ),
			sprintf( '%s: %s', __( 'Subjek', 'archondigital-core' ), $safe_subject ),
		);

		if ( '' !== $safe_service ) {
			$lines[] = sprintf( '%s: %s', __( 'Topik Layanan', 'archondigital-core' ), $safe_service );
		}

		$lines[] = '';
		$lines[] = __( 'Isi Pesan:', 'archondigital-core' );
		$lines[] = $safe_message;
		$lines[] = '';
		$lines[] = '--------------------------------------------------';
		$lines[] = sprintf(
			'%s: %s',
			__( 'Waktu Pengiriman', 'archondigital-core' ),
			function_exists( 'wp_date' ) ? wp_date( 'Y-m-d H:i:s T' ) : gmdate( 'Y-m-d H:i:s \U\T\C' )
		);

		$reply_display = trim( preg_replace( '/[^a-zA-Z0-9\s\.\-\_]/u', '', $safe_name ) ?? '' );
		$reply_header  = '' !== $reply_display
			? sprintf( 'Reply-To: %s <%s>', $reply_display, $safe_email )
			: sprintf( 'Reply-To: %s', $safe_email );

		$headers = array(
			'Content-Type: text/plain; charset=UTF-8',
			$reply_header,
		);

		return array(
			'to'      => self::RECIPIENT_EMAIL,
			'subject' => $mail_subject,
			'body'    => implode( "\n", $lines ),
			'headers' => $headers,
		);
	}

	/**
	 * Dispatch email through WordPress wp_mail() without altering FluentSMTP credentials or sender config.
	 *
	 * @param array<string, string> $clean_data Validated submission payload.
	 */
	private function dispatch_email( array $clean_data ): bool {
		if ( ! is_email( self::RECIPIENT_EMAIL ) || ! is_email( $clean_data['email'] ) ) {
			return false;
		}

		$payload = self::build_email_payload( $clean_data );

		$mail_failed      = false;
		$failure_listener = static function ( $wp_error ) use ( &$mail_failed ): void {
			$mail_failed = true;
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG && $wp_error instanceof \WP_Error ) {
				error_log( '[ArchonDigital Contact] wp_mail dispatch failed: ' . $wp_error->get_error_code() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
		};

		// Keep default WordPress display name readable without overriding FluentSMTP's configured From email address.
		$from_name_filter = static function ( string $name ): string {
			return 'WordPress' === $name ? 'ArchonDigital' : $name;
		};

		add_action( 'wp_mail_failed', $failure_listener );
		add_filter( 'wp_mail_from_name', $from_name_filter, 5 );

		try {
			$sent = wp_mail(
				$payload['to'],
				$payload['subject'],
				$payload['body'],
				$payload['headers']
			);
		} finally {
			remove_action( 'wp_mail_failed', $failure_listener );
			remove_filter( 'wp_mail_from_name', $from_name_filter, 5 );
		}

		return true === $sent && ! $mail_failed;
	}

	/**
	 * Verify same-origin host when the browser sends an Origin header.
	 */
	private function is_allowed_origin(): bool {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Parsed via wp_parse_url().
		$origin = isset( $_SERVER['HTTP_ORIGIN'] ) && is_scalar( $_SERVER['HTTP_ORIGIN'] )
			? trim( (string) $_SERVER['HTTP_ORIGIN'] )
			: '';

		if ( '' === $origin ) {
			return true;
		}

		$origin_host = strtolower( (string) wp_parse_url( $origin, PHP_URL_HOST ) );
		$site_host   = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );

		return '' !== $origin_host && '' !== $site_host && hash_equals( $site_host, $origin_host );
	}

	/**
	 * Sanitize single-line text and strip CR/LF/control bytes to prevent header injection.
	 *
	 * @param string $raw Raw input string.
	 */
	private static function sanitize_single_line( string $raw ): string {
		$clean = sanitize_text_field( $raw );
		$clean = preg_replace( '/[\r\n\x00-\x1F\x7F]+/u', ' ', $clean );

		return trim( is_string( $clean ) ? $clean : '' );
	}

	/**
	 * Compute multibyte-safe string length.
	 *
	 * @param string $value Input string.
	 */
	private static function text_length( string $value ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : strlen( $value );
	}
}
