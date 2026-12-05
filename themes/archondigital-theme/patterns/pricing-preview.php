<?php
/**
 * Title: Preview Paket Harga (Beranda)
 * Slug: archondigital-theme/pricing-preview
 * Categories: archondigital
 * Description: Pratinjau 3 pilihan paket investasi website transparan (Starter UMKM, Business Pro, E-Commerce Growth).
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$pricing_url = function_exists( 'ArchonDigital\\Theme\\get_pricing_url' )
	? \ArchonDigital\Theme\get_pricing_url()
	: home_url( '/pricing/' );

$wa_starter = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
	? \ArchonDigital\Theme\get_whatsapp_consultation_url( __( 'Halo ArchonDigital, saya tertarik dengan estimasi paket Starter UMKM (Rp500.000).', 'archondigital-theme' ) )
	: 'https://wa.me/6285159117451';

$wa_business = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
	? \ArchonDigital\Theme\get_whatsapp_consultation_url( __( 'Halo ArchonDigital, saya tertarik dengan estimasi paket Business Pro (Rp1.500.000).', 'archondigital-theme' ) )
	: 'https://wa.me/6285159117451';

$wa_ecom = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
	? \ArchonDigital\Theme\get_whatsapp_consultation_url( __( 'Halo ArchonDigital, saya tertarik dengan estimasi paket E-Commerce Growth (Rp2.500.000).', 'archondigital-theme' ) )
	: 'https://wa.me/6285159117451';

$check_icon = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' )
	? \ArchonDigital\Theme\get_icon_svg( 'check-circle', 18 )
	: '';

$arrow_icon = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' )
	? \ArchonDigital\Theme\get_icon_svg( 'arrow-right', 18 )
	: '';
?>
<!-- wp:group {"align":"full","className":"ad-section","style":{"border":{"top":{"color":"var:preset|color|border","width":"1px"}}},"backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-surface-background-color has-background" id="paket" style="border-top-color:var(--wp--preset--color--border);border-top-width:1px">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div class="ad-section-header ad-section-header--centered">
			<span class="ad-eyebrow ad-eyebrow--light"><?php echo esc_html__( 'Investasi Digital', 'archondigital-theme' ); ?></span>
			<h2 class="ad-section-title"><?php echo esc_html__( 'Pilihan Paket Transparan', 'archondigital-theme' ); ?></h2>
			<p class="ad-section-lead"><?php echo esc_html__( 'Nominal di bawah merupakan estimasi awal investasi pembuatan website. Rincian akhir disesuaikan dengan ruang lingkup pada Client Brief.', 'archondigital-theme' ); ?></p>
		</div>

		<div class="ad-grid-3" style="align-items:stretch;">
			<article class="ad-card ad-pricing-card">
				<div>
					<h3 style="margin:0 0 10px;font-size:1.25rem;font-weight:700;color:var(--ad-ink);"><?php echo esc_html__( 'Starter UMKM', 'archondigital-theme' ); ?></h3>
					<div class="ad-pricing-amount">Rp500.000</div>
					<p class="ad-pricing-summary"><?php echo esc_html__( 'Ideal untuk usaha lokal dan personal branding yang ingin segera hadir secara profesional.', 'archondigital-theme' ); ?></p>
					<ul class="ad-check-list" style="margin-top:18px;">
						<li><?php echo $check_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( '1 Halaman Landing Page Responsif', 'archondigital-theme' ); ?></span></li>
						<li><?php echo $check_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Integrasi Tombol WhatsApp', 'archondigital-theme' ); ?></span></li>
						<li><?php echo $check_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Konfigurasi SSL & Struktur Rapi', 'archondigital-theme' ); ?></span></li>
						<li><?php echo $check_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Estimasi Pengerjaan 3–5 Hari Kerja', 'archondigital-theme' ); ?></span></li>
					</ul>
				</div>
				<a class="ad-btn ad-btn-outline-light" style="width:100%;" href="<?php echo esc_url( $wa_starter ); ?>" target="_blank" rel="noopener noreferrer">
					<?php echo esc_html__( 'Pilih Starter UMKM', 'archondigital-theme' ); ?>
				</a>
			</article>

			<article class="ad-card-recommended ad-pricing-card">
				<div class="ad-popular-ribbon"><?php echo esc_html__( 'Paling Populer', 'archondigital-theme' ); ?></div>
				<div>
					<h3 style="margin:0 0 10px;font-size:1.25rem;font-weight:700;color:var(--ad-white);"><?php echo esc_html__( 'Business Pro', 'archondigital-theme' ); ?></h3>
					<div class="ad-pricing-amount">Rp1.500.000</div>
					<p class="ad-pricing-summary"><?php echo esc_html__( 'Untuk perusahaan dan bisnis berkembang yang membutuhkan kredibilitas maksimal.', 'archondigital-theme' ); ?></p>
					<ul class="ad-check-list ad-check-list--dark" style="margin-top:18px;">
						<li><?php echo $check_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Hingga 5 Halaman Profesional', 'archondigital-theme' ); ?></span></li>
						<li><?php echo $check_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Desain Custom & Archon Core Engine', 'archondigital-theme' ); ?></span></li>
						<li><?php echo $check_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Struktur Semantik & Metadata Rapi', 'archondigital-theme' ); ?></span></li>
						<li><?php echo $check_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Pendampingan & Garansi Bug 30 Hari', 'archondigital-theme' ); ?></span></li>
					</ul>
				</div>
				<a class="ad-btn ad-btn-cyan" style="width:100%;" href="<?php echo esc_url( $wa_business ); ?>" target="_blank" rel="noopener noreferrer">
					<?php echo esc_html__( 'Pilih Business Pro', 'archondigital-theme' ); ?>
				</a>
			</article>

			<article class="ad-card ad-pricing-card">
				<div>
					<h3 style="margin:0 0 10px;font-size:1.25rem;font-weight:700;color:var(--ad-ink);"><?php echo esc_html__( 'E-Commerce Growth', 'archondigital-theme' ); ?></h3>
					<div class="ad-pricing-amount">Rp2.500.000</div>
					<p class="ad-pricing-summary"><?php echo esc_html__( 'Solusi toko online berbasis WooCommerce untuk mengelola katalog dan pemesanan mandiri.', 'archondigital-theme' ); ?></p>
					<ul class="ad-check-list" style="margin-top:18px;">
						<li><?php echo $check_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Katalog Produk & Manajemen Stok', 'archondigital-theme' ); ?></span></li>
						<li><?php echo $check_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Keranjang Belanja & Checkout', 'archondigital-theme' ); ?></span></li>
						<li><?php echo $check_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Kesiapan Payment Gateway & Ongkir', 'archondigital-theme' ); ?></span></li>
						<li><?php echo $check_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?><span><?php echo esc_html__( 'Panduan Admin Panel Lengkap', 'archondigital-theme' ); ?></span></li>
					</ul>
				</div>
				<a class="ad-btn ad-btn-outline-light" style="width:100%;" href="<?php echo esc_url( $wa_ecom ); ?>" target="_blank" rel="noopener noreferrer">
					<?php echo esc_html__( 'Pilih E-Commerce Growth', 'archondigital-theme' ); ?>
				</a>
			</article>
		</div>

		<div style="text-align:center;margin-top:32px;">
			<a href="<?php echo esc_url( $pricing_url ); ?>" style="display:inline-flex;align-items:center;gap:6px;min-height:44px;font-size:0.9375rem;font-weight:600;color:var(--ad-cyan-ink);text-decoration:none;">
				<span><?php echo esc_html__( 'Bandingkan tabel spesifikasi lengkap & add-on', 'archondigital-theme' ); ?></span>
				<?php echo $arrow_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
			</a>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
