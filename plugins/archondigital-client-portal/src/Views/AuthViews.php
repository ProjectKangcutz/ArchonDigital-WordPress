<?php
/**
 * Frontend authentication views for Client Portal (Login, Register, Forgot/Reset Password, Resend Verification).
 *
 * @package ArchonDigital\ClientPortal\Views
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Views;

use ArchonDigital\ClientPortal\Support\PortalHelpers;

defined( 'ABSPATH' ) || exit;

/**
 * Class AuthViews
 */
final class AuthViews {

	/**
	 * Render unauthenticated Client Portal screen (Login / Register / Forgot / Reset / Resend Verify).
	 *
	 * @param bool $show_header Whether to render the Stage 2 Page Header + H1.
	 */
	public function render( bool $show_header = true ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- View router query arg.
		$mode = isset( $_GET['auth'] ) ? sanitize_key( wp_unslash( (string) $_GET['auth'] ) ) : 'login';
		if ( ! in_array( $mode, array( 'login', 'register', 'forgot', 'reset', 'verify' ), true ) ) {
			$mode = 'login';
		}

		$flash = PortalHelpers::consume_flash( 'auth' );

		ob_start();
		?>
		<div class="ad-portal-root">
			<?php if ( $show_header ) : ?>
				<section class="ad-portal-page-header">
					<div class="ad-container-prose">
						<nav class="ad-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-client-portal' ); ?>">
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-client-portal' ); ?></a>
							<span aria-hidden="true">/</span>
							<span><?php echo esc_html__( 'Client Portal', 'archondigital-client-portal' ); ?></span>
						</nav>
						<h1><?php echo esc_html__( 'Client Portal ArchonDigital', 'archondigital-client-portal' ); ?></h1>
						<p class="ad-portal-lead"><?php echo esc_html__( 'Masuk atau buat akun pelanggan untuk memantau Client Brief, permintaan layanan, progres proyek, dan percakapan dengan tim ArchonDigital.', 'archondigital-client-portal' ); ?></p>
					</div>
				</section>
			<?php endif; ?>

			<section class="<?php echo esc_attr( $show_header ? 'ad-portal-section' : 'ad-portal-section ad-portal-section--embedded' ); ?>">
				<div class="ad-container-prose">
					<?php if ( null !== $flash ) : ?>
						<div class="ad-portal-alert ad-portal-alert--<?php echo esc_attr( $flash['type'] ); ?>" role="status">
							<?php echo esc_html( $flash['message'] ); ?>
						</div>
					<?php endif; ?>

					<div class="ad-portal-card ad-portal-card--padded">
						<nav class="ad-portal-tabs" aria-label="<?php echo esc_attr__( 'Menu Autentikasi', 'archondigital-client-portal' ); ?>">
							<a class="ad-portal-tab <?php echo 'login' === $mode ? 'is-active' : ''; ?>" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'auth' => 'login' ) ) ); ?>"><?php echo esc_html__( 'Masuk', 'archondigital-client-portal' ); ?></a>
							<a class="ad-portal-tab <?php echo 'register' === $mode ? 'is-active' : ''; ?>" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'auth' => 'register' ) ) ); ?>"><?php echo esc_html__( 'Daftar Akun', 'archondigital-client-portal' ); ?></a>
							<a class="ad-portal-tab <?php echo 'forgot' === $mode ? 'is-active' : ''; ?>" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'auth' => 'forgot' ) ) ); ?>"><?php echo esc_html__( 'Lupa Kata Sandi', 'archondigital-client-portal' ); ?></a>
							<a class="ad-portal-tab <?php echo 'verify' === $mode ? 'is-active' : ''; ?>" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'auth' => 'verify' ) ) ); ?>"><?php echo esc_html__( 'Verifikasi Email', 'archondigital-client-portal' ); ?></a>
						</nav>

						<?php
						if ( 'register' === $mode ) {
							$this->render_register_form();
						} elseif ( 'forgot' === $mode ) {
							$this->render_forgot_form();
						} elseif ( 'reset' === $mode ) {
							$this->render_reset_form();
						} elseif ( 'verify' === $mode ) {
							$this->render_resend_verify_form();
						} else {
							$this->render_login_form();
						}
						?>
					</div>
				</div>
			</section>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render login form.
	 */
	private function render_login_form(): void {
		?>
		<h2 class="ad-portal-h2"><?php echo esc_html__( 'Masuk ke Akun Pelanggan', 'archondigital-client-portal' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-form">
			<input type="hidden" name="action" value="ad_portal_login" />
			<?php wp_nonce_field( 'ad_portal_login', 'ad_login_nonce' ); ?>

			<div class="ad-portal-field">
				<label for="ad-login-email"><?php echo esc_html__( 'Alamat Email', 'archondigital-client-portal' ); ?></label>
				<input id="ad-login-email" name="email" type="email" class="ad-input" required autocomplete="email" />
			</div>

			<div class="ad-portal-field">
				<label for="ad-login-password"><?php echo esc_html__( 'Kata Sandi', 'archondigital-client-portal' ); ?></label>
				<input id="ad-login-password" name="password" type="password" class="ad-input" required autocomplete="current-password" />
			</div>

			<div class="ad-portal-checkbox">
				<input id="ad-login-remember" name="remember" type="checkbox" value="1" />
				<label for="ad-login-remember"><?php echo esc_html__( 'Ingat sesi masuk saya di perangkat ini', 'archondigital-client-portal' ); ?></label>
			</div>

			<div class="ad-portal-actions">
				<button type="submit" class="ad-btn ad-btn-primary"><?php echo esc_html__( 'Masuk ke Client Portal', 'archondigital-client-portal' ); ?></button>
				<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( PortalHelpers::get_brief_url() ); ?>"><?php echo esc_html__( 'Kirim Brief sebagai Tamu', 'archondigital-client-portal' ); ?></a>
			</div>
		</form>
		<?php
	}

	/**
	 * Render public client registration form.
	 */
	private function render_register_form(): void {
		?>
		<h2 class="ad-portal-h2"><?php echo esc_html__( 'Buat Akun Client Portal', 'archondigital-client-portal' ); ?></h2>
		<p class="ad-portal-muted"><?php echo esc_html__( 'Setelah mendaftar, Anda perlu memverifikasi alamat email sebelum dapat masuk ke dashboard.', 'archondigital-client-portal' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-form">
			<input type="hidden" name="action" value="ad_portal_register" />
			<?php wp_nonce_field( 'ad_portal_register', 'ad_register_nonce' ); ?>
			<div class="ad-portal-hp" aria-hidden="true">
				<label for="ad_reg_hp"><?php echo esc_html__( 'Website', 'archondigital-client-portal' ); ?></label>
				<input type="text" id="ad_reg_hp" name="ad_company_website_hp" tabindex="-1" autocomplete="off" value="" />
			</div>

			<div class="ad-portal-grid-2">
				<div class="ad-portal-field">
					<label for="ad-reg-name"><?php echo esc_html__( 'Nama Lengkap', 'archondigital-client-portal' ); ?> <span aria-hidden="true">*</span></label>
					<input id="ad-reg-name" name="full_name" type="text" class="ad-input" required maxlength="120" autocomplete="name" />
				</div>

				<div class="ad-portal-field">
					<label for="ad-reg-business"><?php echo esc_html__( 'Nama Bisnis / Organisasi (Opsional)', 'archondigital-client-portal' ); ?></label>
					<input id="ad-reg-business" name="business_name" type="text" class="ad-input" maxlength="190" autocomplete="organization" />
				</div>
			</div>

			<div class="ad-portal-field">
				<label for="ad-reg-email"><?php echo esc_html__( 'Alamat Email', 'archondigital-client-portal' ); ?> <span aria-hidden="true">*</span></label>
				<input id="ad-reg-email" name="email" type="email" class="ad-input" required maxlength="190" autocomplete="email" />
			</div>

			<div class="ad-portal-grid-2">
				<div class="ad-portal-field">
					<label for="ad-reg-password"><?php echo esc_html__( 'Kata Sandi', 'archondigital-client-portal' ); ?> <span aria-hidden="true">*</span></label>
					<input id="ad-reg-password" name="password" type="password" class="ad-input" required minlength="10" maxlength="128" autocomplete="new-password" />
					<small class="ad-portal-hint"><?php echo esc_html__( 'Minimal 10 karakter dengan kombinasi huruf dan angka.', 'archondigital-client-portal' ); ?></small>
				</div>

				<div class="ad-portal-field">
					<label for="ad-reg-password-confirm"><?php echo esc_html__( 'Konfirmasi Kata Sandi', 'archondigital-client-portal' ); ?> <span aria-hidden="true">*</span></label>
					<input id="ad-reg-password-confirm" name="password_confirm" type="password" class="ad-input" required minlength="10" maxlength="128" autocomplete="new-password" />
				</div>
			</div>

			<div class="ad-portal-checkbox">
				<input id="ad-reg-privacy" name="privacy_accepted" type="checkbox" value="1" required />
				<label for="ad-reg-privacy"><?php echo esc_html__( 'Saya menyetujui kebijakan privasi pengelolaan akun Client Portal ArchonDigital.', 'archondigital-client-portal' ); ?></label>
			</div>

			<div class="ad-portal-actions">
				<button type="submit" class="ad-btn ad-btn-primary"><?php echo esc_html__( 'Daftar Akun Klien', 'archondigital-client-portal' ); ?></button>
			</div>
		</form>
		<?php
	}

	/**
	 * Render forgot password form.
	 */
	private function render_forgot_form(): void {
		?>
		<h2 class="ad-portal-h2"><?php echo esc_html__( 'Atur Ulang Kata Sandi', 'archondigital-client-portal' ); ?></h2>
		<p class="ad-portal-muted"><?php echo esc_html__( 'Masukkan email akun Anda untuk menerima tautan atur ulang kata sandi melalui mekanisme resmi WordPress.', 'archondigital-client-portal' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-form">
			<input type="hidden" name="action" value="ad_portal_forgot_password" />
			<?php wp_nonce_field( 'ad_portal_forgot_password', 'ad_forgot_nonce' ); ?>

			<div class="ad-portal-field">
				<label for="ad-forgot-email"><?php echo esc_html__( 'Alamat Email Akun', 'archondigital-client-portal' ); ?></label>
				<input id="ad-forgot-email" name="email" type="email" class="ad-input" required autocomplete="email" />
			</div>

			<div class="ad-portal-actions">
				<button type="submit" class="ad-btn ad-btn-primary"><?php echo esc_html__( 'Kirim Tautan Reset', 'archondigital-client-portal' ); ?></button>
			</div>
		</form>
		<?php
	}

	/**
	 * Render password reset form after validating WP key.
	 */
	private function render_reset_form(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Key verified via check_password_reset_key().
		$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['key'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$login = isset( $_GET['login'] ) ? sanitize_user( wp_unslash( (string) $_GET['login'] ), true ) : '';

		$user = '' !== $key && '' !== $login ? check_password_reset_key( $key, $login ) : new \WP_Error( 'invalid', 'Invalid' );
		if ( is_wp_error( $user ) ) {
			?>
			<div class="ad-portal-alert ad-portal-alert--error">
				<?php echo esc_html__( 'Tautan atur ulang kata sandi tidak valid atau telah kedaluwarsa. Silakan ajukan permintaan baru.', 'archondigital-client-portal' ); ?>
			</div>
			<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( PortalHelpers::get_portal_url( array( 'auth' => 'forgot' ) ) ); ?>"><?php echo esc_html__( 'Minta Tautan Baru', 'archondigital-client-portal' ); ?></a>
			<?php
			return;
		}
		?>
		<h2 class="ad-portal-h2"><?php echo esc_html__( 'Buat Kata Sandi Baru', 'archondigital-client-portal' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-form">
			<input type="hidden" name="action" value="ad_portal_reset_password" />
			<input type="hidden" name="rp_key" value="<?php echo esc_attr( $key ); ?>" />
			<input type="hidden" name="rp_login" value="<?php echo esc_attr( $login ); ?>" />
			<?php wp_nonce_field( 'ad_portal_reset_password', 'ad_reset_nonce' ); ?>

			<div class="ad-portal-grid-2">
				<div class="ad-portal-field">
					<label for="ad-reset-pw"><?php echo esc_html__( 'Kata Sandi Baru', 'archondigital-client-portal' ); ?></label>
					<input id="ad-reset-pw" name="password" type="password" class="ad-input" required minlength="10" maxlength="128" autocomplete="new-password" />
					<small class="ad-portal-hint"><?php echo esc_html__( 'Minimal 10 karakter kombinasi huruf dan angka.', 'archondigital-client-portal' ); ?></small>
				</div>

				<div class="ad-portal-field">
					<label for="ad-reset-pw2"><?php echo esc_html__( 'Konfirmasi Kata Sandi Baru', 'archondigital-client-portal' ); ?></label>
					<input id="ad-reset-pw2" name="password_confirm" type="password" class="ad-input" required minlength="10" maxlength="128" autocomplete="new-password" />
				</div>
			</div>

			<div class="ad-portal-actions">
				<button type="submit" class="ad-btn ad-btn-primary"><?php echo esc_html__( 'Simpan Kata Sandi Baru', 'archondigital-client-portal' ); ?></button>
			</div>
		</form>
		<?php
	}

	/**
	 * Render resend email verification form.
	 */
	private function render_resend_verify_form(): void {
		?>
		<h2 class="ad-portal-h2"><?php echo esc_html__( 'Kirim Ulang Tautan Verifikasi Email', 'archondigital-client-portal' ); ?></h2>
		<p class="ad-portal-muted"><?php echo esc_html__( 'Belum menerima email verifikasi saat mendaftar? Masukkan alamat email Anda untuk memproses tautan baru.', 'archondigital-client-portal' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ad-portal-form">
			<input type="hidden" name="action" value="ad_portal_resend_verification" />
			<?php wp_nonce_field( 'ad_portal_resend_verification', 'ad_resend_nonce' ); ?>

			<div class="ad-portal-field">
				<label for="ad-verify-email"><?php echo esc_html__( 'Alamat Email Terdaftar', 'archondigital-client-portal' ); ?></label>
				<input id="ad-verify-email" name="email" type="email" class="ad-input" required autocomplete="email" />
			</div>

			<div class="ad-portal-actions">
				<button type="submit" class="ad-btn ad-btn-primary"><?php echo esc_html__( 'Kirim Ulang Verifikasi', 'archondigital-client-portal' ); ?></button>
			</div>
		</form>
		<?php
	}
}
