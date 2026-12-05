<?php
/**
 * Title: Services Overview (4 Layanan Utama)
 * Slug: archondigital-theme/services-overview
 * Categories: archondigital
 * Description: Ringkasan 4 layanan utama ArchonDigital yang disetujui (UMKM & Landing Page, Company Profile, E-Commerce, Custom Web Development).
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$services_url = function_exists( 'ArchonDigital\\Theme\\resolve_page_url' )
	? \ArchonDigital\Theme\resolve_page_url( 'services', '/services/' )
	: home_url( '/services/' );

$arrow_icon = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' )
	? \ArchonDigital\Theme\get_icon_svg( 'arrow-right', 18 )
	: '';

$services = array(
	array(
		'icon'  => 'store',
		'title' => __( 'Website UMKM & Usaha Lokal', 'archondigital-theme' ),
		'desc'  => __( 'Landing page profesional untuk memperkenalkan produk, lokasi usaha, dan integrasi langsung ke WhatsApp maupun formulir pemesanan.', 'archondigital-theme' ),
		'price' => __( 'Mulai Rp500rb', 'archondigital-theme' ),
		'url'   => $services_url . '#umkm-landing',
	),
	array(
		'icon'  => 'building',
		'title' => __( 'Company Profile Bisnis', 'archondigital-theme' ),
		'desc'  => __( 'Website multi-halaman dengan struktur informasi rapi dan panel editor Gutenberg native untuk membangun kredibilitas mitra bisnis.', 'archondigital-theme' ),
		'price' => __( 'Mulai Rp1,5jt', 'archondigital-theme' ),
		'url'   => $services_url . '#company-profile',
	),
	array(
		'icon'  => 'shopping-bag',
		'title' => __( 'Website E-Commerce / Toko Online', 'archondigital-theme' ),
		'desc'  => __( 'Toko online berbasis WooCommerce lengkap dengan manajemen katalog produk, keranjang belanja, stok, dan alur checkout otomatis.', 'archondigital-theme' ),
		'price' => __( 'Mulai Rp2,5jt', 'archondigital-theme' ),
		'url'   => $services_url . '#ecommerce',
	),
	array(
		'icon'  => 'terminal',
		'title' => __( 'Custom Web Development', 'archondigital-theme' ),
		'desc'  => __( 'Sistem informasi internal, portal klien, atau modul aplikasi berbasis web yang dirancang khusus mengikuti alur kerja unik bisnis Anda.', 'archondigital-theme' ),
		'price' => __( 'Sesuai Ruang Lingkup', 'archondigital-theme' ),
		'url'   => $services_url . '#custom-web',
	),
);
?>
<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-surface-background-color has-background" id="layanan">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div class="ad-section-header ad-section-header--split">
			<div>
				<span class="ad-eyebrow ad-eyebrow--light"><?php echo esc_html__( 'Layanan Kami', 'archondigital-theme' ); ?></span>
				<h2 class="ad-section-title"><?php echo esc_html__( 'Layanan Terstruktur & Solutif', 'archondigital-theme' ); ?></h2>
			</div>
			<div style="display:flex;flex-direction:column;gap:8px;align-items:flex-start;">
				<p class="ad-section-lead"><?php echo esc_html__( 'Solusi pengembangan web yang disesuaikan dengan fase pertumbuhan bisnis Anda, dari UMKM hingga korporasi.', 'archondigital-theme' ); ?></p>
				<a href="<?php echo esc_url( $services_url ); ?>" style="display:inline-flex;align-items:center;gap:6px;font-weight:600;font-size:0.875rem;color:var(--ad-cyan-ink);text-decoration:none;min-height:44px;">
					<span><?php echo esc_html__( 'Lihat detail semua layanan', 'archondigital-theme' ); ?></span>
					<?php echo $arrow_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				</a>
			</div>
		</div>

		<div class="ad-grid-2">
			<?php foreach ( $services as $service ) : ?>
				<?php
				$icon_svg = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' )
					? \ArchonDigital\Theme\get_icon_svg( $service['icon'], 22 )
					: '';
				?>
				<article class="ad-card ad-card--hoverable" style="padding:28px;display:flex;flex-direction:column;justify-content:space-between;gap:24px;">
					<div style="display:flex;flex-direction:column;gap:14px;">
						<div class="ad-icon-well ad-icon-well--navy" aria-hidden="true">
							<?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						</div>
						<h3 style="margin:4px 0 0;font-size:1.25rem;font-weight:700;color:var(--ad-ink);"><?php echo esc_html( $service['title'] ); ?></h3>
						<p style="margin:0;font-size:0.9375rem;line-height:1.6;color:var(--ad-slate);"><?php echo esc_html( $service['desc'] ); ?></p>
					</div>

					<div style="padding-top:16px;border-top:1px solid var(--ad-border);display:flex;align-items:center;justify-content:space-between;gap:12px;">
						<span style="font-size:0.875rem;font-weight:700;color:var(--ad-cyan-ink);"><?php echo esc_html( $service['price'] ); ?></span>
						<a
							href="<?php echo esc_url( $service['url'] ); ?>"
							aria-label="<?php echo esc_attr( sprintf( /* translators: %s: service name */ __( 'Lihat detail layanan %s', 'archondigital-theme' ), $service['title'] ) ); ?>"
							style="display:inline-flex;align-items:center;gap:6px;min-height:44px;font-size:0.875rem;font-weight:600;color:var(--ad-navy);text-decoration:none;"
						>
							<span><?php echo esc_html__( 'Detail Layanan', 'archondigital-theme' ); ?></span>
							<?php echo $arrow_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						</a>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
