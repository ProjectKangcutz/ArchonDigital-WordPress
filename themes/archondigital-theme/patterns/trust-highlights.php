<?php
/**
 * Title: Trust Highlights (Standar Kualitas)
 * Slug: archondigital-theme/trust-highlights
 * Categories: archondigital
 * Description: Empat pilar standar kualitas arsitektur pengembangan website ArchonDigital.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$highlights = array(
	array(
		'icon'  => 'devices',
		'title' => __( 'Responsif Total', 'archondigital-theme' ),
		'desc'  => __( 'Tampilan presisi dan optimal di seluruh ukuran layar, mulai dari smartphone hingga monitor desktop.', 'archondigital-theme' ),
	),
	array(
		'icon'  => 'sitemap',
		'title' => __( 'Struktur Rapi', 'archondigital-theme' ),
		'desc'  => __( 'Kode bersih, semantik, dan terstruktur dengan baik untuk memudahkan pemeliharaan serta skalabilitas.', 'archondigital-theme' ),
	),
	array(
		'icon'  => 'file-check',
		'title' => __( 'Scope Terbuka', 'archondigital-theme' ),
		'desc'  => __( 'Rincian pekerjaan, jadwal pengerjaan, dan estimasi biaya dijelaskan secara transparan sejak awal proyek.', 'archondigital-theme' ),
	),
	array(
		'icon'  => 'headphones',
		'title' => __( 'Pendampingan', 'archondigital-theme' ),
		'desc'  => __( 'Dukungan teknis pasca-rilis dan panduan penggunaan agar tim Anda dapat mengelola website dengan mudah.', 'archondigital-theme' ),
	),
);
?>
<!-- wp:group {"align":"full","className":"ad-section","style":{"border":{"bottom":{"color":"var:preset|color|border","width":"1px"}}},"backgroundColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-background-color has-background" style="border-bottom-color:var(--wp--preset--color--border);border-bottom-width:1px">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div class="ad-section-header">
			<div>
				<span class="ad-eyebrow ad-eyebrow--light"><?php echo esc_html__( 'Standar Kualitas', 'archondigital-theme' ); ?></span>
				<h2 class="ad-section-title"><?php echo esc_html__( 'Kualitas Arsitektur Tanpa Kompromi', 'archondigital-theme' ); ?></h2>
			</div>
		</div>

		<div class="ad-grid-4">
			<?php foreach ( $highlights as $item ) : ?>
				<?php
				$icon_svg = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' )
					? \ArchonDigital\Theme\get_icon_svg( $item['icon'], 22 )
					: '';
				?>
				<div class="ad-card" style="padding:24px;display:flex;flex-direction:column;gap:12px;">
					<div class="ad-icon-well ad-icon-well--surface" aria-hidden="true">
						<?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
					</div>
					<h3 style="margin:4px 0 0;font-size:1.125rem;font-weight:700;color:var(--ad-ink);"><?php echo esc_html( $item['title'] ); ?></h3>
					<p style="margin:0;font-size:0.875rem;line-height:1.6;color:var(--ad-slate);"><?php echo esc_html( $item['desc'] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
