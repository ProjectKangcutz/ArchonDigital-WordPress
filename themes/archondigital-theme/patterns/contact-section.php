<?php
/**
 * Title: Halaman Kontak & Konsultasi
 * Slug: archondigital-theme/contact-section
 * Categories: archondigital-pages
 * Description: Informasi saluran resmi ArchonDigital tanpa kontak fiktif, disertai pratinjau formulir konsultasi.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$official_email = function_exists( 'ArchonDigital\\Theme\\get_official_email' )
	? \ArchonDigital\Theme\get_official_email()
	: '';

$whatsapp_url = function_exists( 'ArchonDigital\\Theme\\get_official_whatsapp_url' )
	? \ArchonDigital\Theme\get_official_whatsapp_url()
	: 'https://wa.me/6285159117451';

$client_brief_url = function_exists( 'ArchonDigital\\Theme\\resolve_page_url' )
	? \ArchonDigital\Theme\resolve_page_url( 'client-brief', '/client-brief/' )
	: home_url( '/client-brief/' );

$icon_arrow     = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'arrow-right', 18 ) : '';
$icon_message   = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'message', 20 ) : '';
$icon_verified  = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'verified', 20 ) : '';
$icon_layers    = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'layers', 20 ) : '';
$icon_file_text = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'file-text', 20 ) : '';
?>
<!-- wp:group {"align":"full","className":"ad-hero-cinematic ad-contact-hero","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-hero-cinematic ad-contact-hero">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<nav class="ad-breadcrumb ad-breadcrumb--dark" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-theme' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-theme' ); ?></a>
			<span aria-hidden="true">/</span>
			<span><?php echo esc_html__( 'Kontak', 'archondigital-theme' ); ?></span>
		</nav>

		<div class="ad-contact-hero__grid">
			<div>
				<div class="ad-kicker-chip ad-kicker-chip--dark">
					<span><?php echo esc_html__( 'Saluran Resmi ArchonDigital', 'archondigital-theme' ); ?></span>
				</div>

				<h1 class="ad-hero-title ad-contact-hero__title"><?php echo esc_html__( 'Kontak & Diskusi Teknis', 'archondigital-theme' ); ?></h1>

				<p class="ad-hero-subtitle ad-contact-hero__subtitle"><?php echo esc_html__( 'Saluran komunikasi resmi ArchonDigital dan pratinjau formulir konsultasi awal.', 'archondigital-theme' ); ?></p>

				<div class="ad-hero-actions">
					<?php if ( '' !== $whatsapp_url ) : ?>
						<a
							class="ad-btn ad-btn-cyan"
							href="<?php echo esc_url( $whatsapp_url ); ?>"
							target="_blank"
							rel="noopener noreferrer"
						>
							<span><?php echo esc_html__( 'Buka Tautan WhatsApp Resmi', 'archondigital-theme' ); ?></span>
							<?php echo $icon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						</a>
					<?php else : ?>
						<a class="ad-btn ad-btn-cyan" href="#saluran-resmi">
							<span><?php echo esc_html__( 'Lihat Saluran Resmi', 'archondigital-theme' ); ?></span>
							<?php echo $icon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						</a>
					<?php endif; ?>

					<a class="ad-btn ad-btn-outline-dark" href="#formulir-kontak">
						<span><?php echo esc_html__( 'Formulir Konsultasi Awal', 'archondigital-theme' ); ?></span>
					</a>
				</div>
			</div>

			<div>
				<aside class="ad-engine-panel" aria-label="<?php echo esc_attr__( 'Ringkasan Saluran Resmi ArchonDigital', 'archondigital-theme' ); ?>">
					<div class="ad-engine-panel__head">
						<div class="ad-engine-panel__brand">
							<div class="ad-engine-panel__icon" aria-hidden="true">
								<?php echo $icon_message; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
							</div>
							<div>
								<h2 class="ad-engine-panel__title"><?php echo esc_html__( 'Saluran Komunikasi Resmi', 'archondigital-theme' ); ?></h2>
								<p class="ad-engine-panel__sub">archondigital.web.id</p>
							</div>
						</div>
						<span class="ad-badge ad-badge-dark"><?php echo esc_html__( 'RESMI', 'archondigital-theme' ); ?></span>
					</div>

					<div class="ad-engine-list">
						<div class="ad-engine-item">
							<div class="ad-contact-panel__item-main">
								<p class="ad-engine-item__kicker"><?php echo esc_html__( 'Website Utama', 'archondigital-theme' ); ?></p>
								<p class="ad-engine-item__value ad-engine-item__value--cyan ad-contact-panel__value">archondigital.web.id</p>
							</div>
							<?php echo $icon_verified; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						</div>

						<div class="ad-engine-item">
							<div class="ad-contact-panel__item-main">
								<p class="ad-engine-item__kicker"><?php echo esc_html__( 'Cakupan Layanan', 'archondigital-theme' ); ?></p>
								<p class="ad-engine-item__value ad-contact-panel__value"><?php echo esc_html__( 'UMKM, Company Profile, WooCommerce & Custom Web', 'archondigital-theme' ); ?></p>
							</div>
							<?php echo $icon_layers; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						</div>

						<div class="ad-engine-item">
							<div class="ad-contact-panel__item-main">
								<p class="ad-engine-item__kicker"><?php echo esc_html__( 'Persiapan Kebutuhan', 'archondigital-theme' ); ?></p>
								<p class="ad-engine-item__value ad-contact-panel__value"><?php echo esc_html__( 'Client Brief Terstruktur', 'archondigital-theme' ); ?></p>
							</div>
							<?php echo $icon_file_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						</div>
					</div>
				</aside>
			</div>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"ad-section ad-contact-main","backgroundColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section ad-contact-main has-white-background-color has-background">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div class="ad-contact-grid">
			<section id="saluran-resmi" class="ad-card ad-contact-card" aria-labelledby="ad-contact-channels-heading">
				<p class="ad-mono-meta ad-contact-eyebrow"><?php echo esc_html__( 'INFORMASI SALURAN RESMI', 'archondigital-theme' ); ?></p>
				<h2 id="ad-contact-channels-heading" class="ad-contact-card__title"><?php echo esc_html__( 'Terhubung dengan ArchonDigital', 'archondigital-theme' ); ?></h2>
				<p class="ad-contact-card__desc"><?php echo esc_html__( 'Kami melayani konsultasi website UMKM & landing page, company profile, WooCommerce, dan custom web development.', 'archondigital-theme' ); ?></p>

				<dl class="ad-contact-dl">
					<div class="ad-contact-dl__item">
						<div class="ad-contact-dl__row">
							<div class="ad-icon-well ad-icon-well--surface" aria-hidden="true">
								<?php echo $icon_verified; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
							</div>
							<div class="ad-contact-dl__content">
								<dt class="ad-contact-dl__dt"><?php echo esc_html__( 'Website Utama', 'archondigital-theme' ); ?></dt>
								<dd class="ad-contact-dl__dd">archondigital.web.id</dd>
							</div>
						</div>
					</div>

					<div class="ad-contact-dl__item">
						<div class="ad-contact-dl__row">
							<div class="ad-icon-well ad-icon-well--surface" aria-hidden="true">
								<?php echo $icon_file_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
							</div>
							<div class="ad-contact-dl__content">
								<dt class="ad-contact-dl__dt"><?php echo esc_html__( 'Email Resmi', 'archondigital-theme' ); ?></dt>
								<dd class="ad-contact-dl__dd">
									<?php if ( '' !== $official_email ) : ?>
										<a class="ad-contact-link" href="mailto:<?php echo esc_attr( $official_email ); ?>"><?php echo esc_html( $official_email ); ?></a>
									<?php else : ?>
										<span class="ad-contact-fallback"><?php echo esc_html__( 'Belum dikonfigurasi pada pengaturan Tampilan > Sesuaikan.', 'archondigital-theme' ); ?></span>
									<?php endif; ?>
								</dd>
							</div>
						</div>
					</div>

					<div class="ad-contact-dl__item ad-contact-dl__item--last">
						<div class="ad-contact-dl__row">
							<div class="ad-icon-well ad-icon-well--navy" aria-hidden="true">
								<?php echo $icon_message; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
							</div>
							<div class="ad-contact-dl__content">
								<dt class="ad-contact-dl__dt"><?php echo esc_html__( 'WhatsApp Bisnis', 'archondigital-theme' ); ?></dt>
								<dd class="ad-contact-dl__dd">
									<?php if ( '' !== $whatsapp_url ) : ?>
										<a class="ad-btn ad-btn-primary ad-contact-wa-btn" href="<?php echo esc_url( $whatsapp_url ); ?>" target="_blank" rel="noopener noreferrer">
											<span><?php echo esc_html__( 'Buka Tautan WhatsApp Resmi', 'archondigital-theme' ); ?></span>
											<?php echo $icon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
										</a>
									<?php else : ?>
										<span class="ad-contact-fallback"><?php echo esc_html__( 'Tautan WhatsApp resmi dapat diaktifkan melalui Tampilan > Sesuaikan > ArchonDigital — Kontak Resmi.', 'archondigital-theme' ); ?></span>
									<?php endif; ?>
								</dd>
							</div>
						</div>
					</div>
				</dl>

				<div class="ad-contact-brief-box">
					<p class="ad-contact-brief-box__text"><?php echo esc_html__( 'Ingin meninjau struktur kebutuhan proyek secara bertahap?', 'archondigital-theme' ); ?></p>
					<a class="ad-btn ad-btn-outline-light ad-contact-brief-box__btn" href="<?php echo esc_url( $client_brief_url ); ?>">
						<span><?php echo esc_html__( 'Lihat Rancangan Client Brief', 'archondigital-theme' ); ?></span>
						<?php echo $icon_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
					</a>
				</div>
			</section>

			<section id="formulir-kontak" class="ad-card ad-contact-card" aria-labelledby="ad-contact-form-heading">
				<p class="ad-mono-meta ad-contact-eyebrow"><?php echo esc_html__( 'PRATINJAU ANTARMUKA FORMULIR', 'archondigital-theme' ); ?></p>
				<h2 id="ad-contact-form-heading" class="ad-contact-card__title"><?php echo esc_html__( 'Formulir Konsultasi Awal', 'archondigital-theme' ); ?></h2>
				<div class="ad-alert ad-alert-info ad-contact-notice">
					<strong><?php echo esc_html__( 'Catatan Teknis Tahap 3:', 'archondigital-theme' ); ?></strong>
					<?php echo esc_html__( 'Formulir ini menampilkan struktur antarmuka visual dan belum terhubung ke layanan pengiriman email atau penyimpanan basis data.', 'archondigital-theme' ); ?>
				</div>

				<form data-ad-preview-form novalidate class="ad-contact-form">
					<div class="ad-contact-form__row">
						<div class="ad-form-field">
							<label for="ad-contact-name" class="ad-form-label"><?php echo esc_html__( 'Nama Lengkap', 'archondigital-theme' ); ?></label>
							<input id="ad-contact-name" name="name" type="text" class="ad-input" placeholder="<?php echo esc_attr__( 'Nama Anda', 'archondigital-theme' ); ?>" />
						</div>

						<div class="ad-form-field">
							<label for="ad-contact-email" class="ad-form-label"><?php echo esc_html__( 'Alamat Email', 'archondigital-theme' ); ?></label>
							<input id="ad-contact-email" name="email" type="email" class="ad-input" placeholder="nama@perusahaan.co.id" />
						</div>
					</div>

					<div class="ad-form-field">
						<label for="ad-contact-service" class="ad-form-label"><?php echo esc_html__( 'Topik Layanan', 'archondigital-theme' ); ?></label>
						<select id="ad-contact-service" name="service" class="ad-select">
							<option value="umkm-landing"><?php echo esc_html__( 'Website UMKM & Landing Page', 'archondigital-theme' ); ?></option>
							<option value="company-profile"><?php echo esc_html__( 'Company Profile', 'archondigital-theme' ); ?></option>
							<option value="ecommerce"><?php echo esc_html__( 'Website E-Commerce', 'archondigital-theme' ); ?></option>
							<option value="custom-web"><?php echo esc_html__( 'Custom Web Development', 'archondigital-theme' ); ?></option>
						</select>
					</div>

					<div class="ad-form-field">
						<label for="ad-contact-message" class="ad-form-label"><?php echo esc_html__( 'Ringkasan Kebutuhan', 'archondigital-theme' ); ?></label>
						<textarea id="ad-contact-message" name="message" rows="4" class="ad-textarea" placeholder="<?php echo esc_attr__( 'Ceritakan tujuan website atau kendala teknis yang ingin didiskusikan...', 'archondigital-theme' ); ?>"></textarea>
					</div>

					<button type="submit" class="ad-btn ad-btn-primary ad-contact-submit"><?php echo esc_html__( 'Pratinjau Pengiriman (Belum Aktif)', 'archondigital-theme' ); ?></button>

					<div data-ad-form-status class="ad-alert ad-alert-warning" tabindex="-1" hidden>
						<?php echo esc_html__( 'Pengiriman belum aktif pada Tahap 3 karena endpoint backend/plugin belum dipasang. Tidak ada data yang dikirim atau disimpan.', 'archondigital-theme' ); ?>
					</div>
				</form>
			</section>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"archondigital-theme/faq-accordion"} /-->
