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
$whatsapp_url   = function_exists( 'ArchonDigital\\Theme\\get_official_whatsapp_url' )
	? \ArchonDigital\Theme\get_official_whatsapp_url()
	: '';
?>
<!-- wp:group {"align":"full","className":"ad-section-compact","style":{"border":{"bottom":{"color":"var:preset|color|border","width":"1px"}}},"backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section-compact has-surface-background-color has-background" style="border-bottom-color:var(--wp--preset--color--border);border-bottom-width:1px">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<nav class="ad-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-theme' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-theme' ); ?></a>
			<span aria-hidden="true">/</span>
			<span><?php echo esc_html__( 'Kontak', 'archondigital-theme' ); ?></span>
		</nav>
		<!-- /wp:html -->

		<!-- wp:heading {"level":1,"style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
		<h1 class="wp-block-heading" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Kontak & Diskusi Teknis', 'archondigital-theme' ); ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"textColor":"slate","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
		<p class="has-slate-color has-text-color" style="margin-bottom:0"><?php echo esc_html__( 'Saluran komunikasi resmi ArchonDigital dan pratinjau formulir konsultasi awal.', 'archondigital-theme' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-background-color has-background">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div class="ad-grid-2" style="align-items:start;">
			<div class="ad-card" style="padding:32px;">
				<p class="ad-mono-meta" style="margin:0 0 8px;"><?php echo esc_html__( 'INFORMASI SALURAN RESMI', 'archondigital-theme' ); ?></p>
				<h2 style="margin:0 0 16px;font-size:1.375rem;color:var(--ad-navy);"><?php echo esc_html__( 'Terhubung dengan ArchonDigital', 'archondigital-theme' ); ?></h2>
				<p style="margin:0 0 24px;color:var(--ad-slate);"><?php echo esc_html__( 'Kami melayani konsultasi website UMKM, company profile, WooCommerce, sistem web custom, SEO teknis, manajemen VPS, dan otomasi alur kerja.', 'archondigital-theme' ); ?></p>

				<dl style="margin:0;display:flex;flex-direction:column;gap:16px;">
					<div style="padding-bottom:14px;border-bottom:1px solid var(--ad-border);">
						<dt style="font-size:0.75rem;font-weight:600;color:var(--ad-muted);text-transform:uppercase;letter-spacing:0.06em;"><?php echo esc_html__( 'Website Utama', 'archondigital-theme' ); ?></dt>
						<dd style="margin:4px 0 0;font-weight:600;color:var(--ad-navy);">archondigital.web.id</dd>
					</div>

					<div style="padding-bottom:14px;border-bottom:1px solid var(--ad-border);">
						<dt style="font-size:0.75rem;font-weight:600;color:var(--ad-muted);text-transform:uppercase;letter-spacing:0.06em;"><?php echo esc_html__( 'Email Resmi', 'archondigital-theme' ); ?></dt>
						<dd style="margin:4px 0 0;">
							<?php if ( '' !== $official_email ) : ?>
								<a href="mailto:<?php echo esc_attr( $official_email ); ?>" style="color:var(--ad-cyan-ink);font-weight:600;"><?php echo esc_html( $official_email ); ?></a>
							<?php else : ?>
								<span style="font-size:0.875rem;color:var(--ad-slate);"><?php echo esc_html__( 'Belum dikonfigurasi pada pengaturan Tampilan > Sesuaikan.', 'archondigital-theme' ); ?></span>
							<?php endif; ?>
						</dd>
					</div>

					<div>
						<dt style="font-size:0.75rem;font-weight:600;color:var(--ad-muted);text-transform:uppercase;letter-spacing:0.06em;"><?php echo esc_html__( 'WhatsApp Bisnis', 'archondigital-theme' ); ?></dt>
						<dd style="margin:6px 0 0;">
							<?php if ( '' !== $whatsapp_url ) : ?>
								<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( $whatsapp_url ); ?>" rel="noopener noreferrer"><?php echo esc_html__( 'Buka Tautan WhatsApp Resmi', 'archondigital-theme' ); ?></a>
							<?php else : ?>
								<span style="font-size:0.875rem;color:var(--ad-slate);"><?php echo esc_html__( 'Tautan WhatsApp resmi dapat diaktifkan melalui Tampilan > Sesuaikan > ArchonDigital — Kontak Resmi.', 'archondigital-theme' ); ?></span>
							<?php endif; ?>
						</dd>
					</div>
				</dl>

				<div style="margin-top:24px;padding-top:20px;border-top:1px solid var(--ad-border);">
					<p style="margin:0 0 12px;font-size:0.875rem;color:var(--ad-slate);"><?php echo esc_html__( 'Ingin meninjau struktur kebutuhan proyek secara bertahap?', 'archondigital-theme' ); ?></p>
					<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( home_url( '/client-brief/' ) ); ?>"><?php echo esc_html__( 'Lihat Rancangan Client Brief', 'archondigital-theme' ); ?></a>
				</div>
			</div>

			<div class="ad-card" style="padding:32px;">
				<p class="ad-mono-meta" style="margin:0 0 8px;"><?php echo esc_html__( 'PRATINJAU ANTARMUKA FORMULIR', 'archondigital-theme' ); ?></p>
				<h2 style="margin:0 0 12px;font-size:1.375rem;color:var(--ad-navy);"><?php echo esc_html__( 'Formulir Konsultasi Awal', 'archondigital-theme' ); ?></h2>
				<div class="ad-alert ad-alert-info" style="margin-bottom:20px;">
					<strong><?php echo esc_html__( 'Catatan Teknis Tahap 3:', 'archondigital-theme' ); ?></strong>
					<?php echo esc_html__( 'Formulir ini menampilkan struktur antarmuka visual dan belum terhubung ke layanan pengiriman email atau penyimpanan basis data.', 'archondigital-theme' ); ?>
				</div>

				<form data-ad-preview-form novalidate style="display:flex;flex-direction:column;gap:16px;">
					<div>
						<label for="ad-contact-name" style="display:block;font-size:0.875rem;font-weight:600;color:var(--ad-navy);margin-bottom:6px;"><?php echo esc_html__( 'Nama Lengkap', 'archondigital-theme' ); ?></label>
						<input id="ad-contact-name" name="name" type="text" class="ad-input" style="width:100%;" placeholder="<?php echo esc_attr__( 'Nama Anda', 'archondigital-theme' ); ?>" />
					</div>

					<div>
						<label for="ad-contact-email" style="display:block;font-size:0.875rem;font-weight:600;color:var(--ad-navy);margin-bottom:6px;"><?php echo esc_html__( 'Alamat Email', 'archondigital-theme' ); ?></label>
						<input id="ad-contact-email" name="email" type="email" class="ad-input" style="width:100%;" placeholder="nama@perusahaan.co.id" />
					</div>

					<div>
						<label for="ad-contact-service" style="display:block;font-size:0.875rem;font-weight:600;color:var(--ad-navy);margin-bottom:6px;"><?php echo esc_html__( 'Topik Layanan', 'archondigital-theme' ); ?></label>
						<select id="ad-contact-service" name="service" class="ad-select" style="width:100%;">
							<option value="umkm-landing"><?php echo esc_html__( 'Website UMKM & Landing Page', 'archondigital-theme' ); ?></option>
							<option value="company-profile"><?php echo esc_html__( 'Company Profile', 'archondigital-theme' ); ?></option>
							<option value="ecommerce"><?php echo esc_html__( 'Website E-Commerce', 'archondigital-theme' ); ?></option>
							<option value="custom-web"><?php echo esc_html__( 'Sistem Web Custom', 'archondigital-theme' ); ?></option>
							<option value="seo-optimization"><?php echo esc_html__( 'SEO Optimization', 'archondigital-theme' ); ?></option>
							<option value="vps-server"><?php echo esc_html__( 'VPS & Server Management', 'archondigital-theme' ); ?></option>
							<option value="digital-automation"><?php echo esc_html__( 'Digital Automation', 'archondigital-theme' ); ?></option>
						</select>
					</div>

					<div>
						<label for="ad-contact-message" style="display:block;font-size:0.875rem;font-weight:600;color:var(--ad-navy);margin-bottom:6px;"><?php echo esc_html__( 'Ringkasan Kebutuhan', 'archondigital-theme' ); ?></label>
						<textarea id="ad-contact-message" name="message" rows="4" class="ad-textarea" placeholder="<?php echo esc_attr__( 'Ceritakan tujuan website atau kendala teknis yang ingin didiskusikan...', 'archondigital-theme' ); ?>"></textarea>
					</div>

					<button type="submit" class="ad-btn ad-btn-primary"><?php echo esc_html__( 'Pratinjau Pengiriman (Belum Aktif)', 'archondigital-theme' ); ?></button>

					<div data-ad-form-status class="ad-alert ad-alert-warning" tabindex="-1" hidden>
						<?php echo esc_html__( 'Pengiriman belum aktif pada Tahap 3 karena endpoint backend/plugin belum dipasang. Tidak ada data yang dikirim atau disimpan.', 'archondigital-theme' ); ?>
					</div>
				</form>
			</div>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"archondigital-theme/faq-accordion"} /-->
