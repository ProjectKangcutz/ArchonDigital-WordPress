<?php
/**
 * Title: Hero Split Cinematic
 * Slug: archondigital-theme/hero-cinematic
 * Categories: archondigital
 * Description: Hero dark navy Stitch Cinematic Tech Precision dengan CTA WhatsApp resmi, Demo Portfolio, dan panel Archon Core Engine.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$whatsapp_url = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
	? \ArchonDigital\Theme\get_whatsapp_consultation_url(
		__( 'Halo ArchonDigital, saya ingin konsultasi mengenai pembuatan website untuk bisnis saya.', 'archondigital-theme' )
	)
	: 'https://wa.me/6285159117451';

$portfolio_url = function_exists( 'ArchonDigital\\Theme\\get_portfolio_url' )
	? \ArchonDigital\Theme\get_portfolio_url()
	: home_url( '/portfolio/' );

$arrow_icon    = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'arrow-right', 18 ) : '';
$verified_icon = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'verified', 18 ) : '';
$cpu_icon      = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'cpu', 22 ) : '';
$code_icon     = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'code', 24, 'ad-engine-item__icon' ) : '';
$devices_icon  = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'devices', 24, 'ad-engine-item__icon' ) : '';
$layers_icon   = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'layers', 24, 'ad-engine-item__icon' ) : '';
?>
<!-- wp:group {"align":"full","className":"ad-hero-cinematic ad-section","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-hero-cinematic ad-section" id="beranda">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div class="ad-hero-grid">
			<div>
				<div class="ad-kicker-chip ad-kicker-chip--dark">
					<span><?php echo esc_html__( 'Solusi Digital & Web Berkualitas', 'archondigital-theme' ); ?></span>
				</div>

				<h1 class="ad-hero-title">
					<?php echo esc_html__( 'Build Your Digital Presence.', 'archondigital-theme' ); ?>
					<span class="ad-text-cyan"><?php echo esc_html__( 'Grow Your Business.', 'archondigital-theme' ); ?></span>
				</h1>

				<p class="ad-hero-subtitle">
					<?php echo esc_html__( 'Kami merancang dan membangun website UMKM, company profile, toko online WooCommerce, dan sistem web custom dengan arsitektur kode bersih serta tampilan modern untuk memperkuat kredibilitas bisnis Anda.', 'archondigital-theme' ); ?>
				</p>

				<div class="ad-hero-actions">
					<a
						class="ad-btn ad-btn-cyan"
						href="<?php echo esc_url( $whatsapp_url ); ?>"
						target="_blank"
						rel="noopener noreferrer"
					>
						<span><?php echo esc_html__( 'Konsultasikan Proyek', 'archondigital-theme' ); ?></span>
						<?php echo $arrow_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
					</a>

					<a class="ad-btn ad-btn-outline-dark" href="<?php echo esc_url( $portfolio_url ); ?>">
						<span><?php echo esc_html__( 'Lihat Demo Portfolio', 'archondigital-theme' ); ?></span>
					</a>
				</div>

				<p class="ad-hero-note">
					<?php echo $verified_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
					<span>
						<?php echo esc_html__( 'Website profesional mulai', 'archondigital-theme' ); ?>
						<strong>Rp500.000</strong>
						<?php echo esc_html__( '— Transparan, terstruktur, dan siap pakai.', 'archondigital-theme' ); ?>
					</span>
				</p>
			</div>

			<div>
				<aside class="ad-engine-panel" aria-label="<?php echo esc_attr__( 'Standar Arsitektur ArchonDigital', 'archondigital-theme' ); ?>">
					<div class="ad-engine-panel__head">
						<div class="ad-engine-panel__brand">
							<div class="ad-engine-panel__icon" aria-hidden="true">
								<?php echo $cpu_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
							</div>
							<div>
								<h2 class="ad-engine-panel__title"><?php echo esc_html__( 'Archon Core Engine', 'archondigital-theme' ); ?></h2>
								<p class="ad-engine-panel__sub"><?php echo esc_html__( 'Standar Arsitektur & Rekayasa', 'archondigital-theme' ); ?></p>
							</div>
						</div>
						<span class="ad-badge ad-badge-dark"><?php echo esc_html__( 'FSE NATIVE', 'archondigital-theme' ); ?></span>
					</div>

					<div class="ad-engine-list">
						<div class="ad-engine-item">
							<div>
								<p class="ad-engine-item__kicker"><?php echo esc_html__( 'Arsitektur Theme', 'archondigital-theme' ); ?></p>
								<p class="ad-engine-item__value ad-engine-item__value--cyan"><?php echo esc_html__( 'WordPress Block Theme', 'archondigital-theme' ); ?></p>
							</div>
							<?php echo $code_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						</div>

						<div class="ad-engine-item">
							<div>
								<p class="ad-engine-item__kicker"><?php echo esc_html__( 'Dukungan Perangkat', 'archondigital-theme' ); ?></p>
								<p class="ad-engine-item__value"><?php echo esc_html__( 'Desktop, Tablet & Mobile', 'archondigital-theme' ); ?></p>
							</div>
							<?php echo $devices_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						</div>

						<div class="ad-engine-item">
							<div>
								<p class="ad-engine-item__kicker"><?php echo esc_html__( 'Kesiapan Integrasi', 'archondigital-theme' ); ?></p>
								<p class="ad-engine-item__value"><?php echo esc_html__( 'WooCommerce & Midtrans', 'archondigital-theme' ); ?></p>
							</div>
							<?php echo $layers_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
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
