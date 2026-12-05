<?php
/**
 * Title: Keunggulan Teknis (Why ArchonDigital)
 * Slug: archondigital-theme/technical-approach
 * Categories: archondigital
 * Description: Empat keunggulan teknis pengembangan website di ArchonDigital.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$pillars = array(
	array(
		'icon'  => 'code',
		'title' => __( 'Native Block Development', 'archondigital-theme' ),
		'desc'  => __( 'Dibangun tanpa bloatware page builder berlebih sehingga website lebih ringan, rapi, dan mudah dirawat jangka panjang.', 'archondigital-theme' ),
	),
	array(
		'icon'  => 'target',
		'title' => __( 'Solusi Praktis & Tepat Sasaran', 'archondigital-theme' ),
		'desc'  => __( 'Setiap fitur dirancang berdasarkan kebutuhan bisnis nyata, bukan sekadar hiasan visual yang membebani halaman.', 'archondigital-theme' ),
	),
	array(
		'icon'  => 'message',
		'title' => __( 'Komunikasi Responsif WhatsApp', 'archondigital-theme' ),
		'desc'  => __( 'Diskusi progres proyek secara langsung dan cepat tanpa birokrasi yang rumit dari tahap brief hingga peluncuran.', 'archondigital-theme' ),
	),
	array(
		'icon'  => 'trending-up',
		'title' => __( 'Arsitektur Scalable', 'archondigital-theme' ),
		'desc'  => __( 'Siap dikembangkan lebih lanjut seiring bertambahnya katalog produk, artikel, maupun kebutuhan sistem custom bisnis Anda.', 'archondigital-theme' ),
	),
);
?>
<!-- wp:group {"align":"full","className":"ad-section","style":{"border":{"top":{"color":"var:preset|color|border","width":"1px"},"bottom":{"color":"var:preset|color|border","width":"1px"}}},"backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-surface-background-color has-background" style="border-top-color:var(--wp--preset--color--border);border-top-width:1px;border-bottom-color:var(--wp--preset--color--border);border-bottom-width:1px">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div class="ad-section-header ad-section-header--centered">
			<span class="ad-eyebrow ad-eyebrow--light"><?php echo esc_html__( 'Keunggulan Kami', 'archondigital-theme' ); ?></span>
			<h2 class="ad-section-title"><?php echo esc_html__( 'Mengapa Pelaku Bisnis Memilih Kami?', 'archondigital-theme' ); ?></h2>
		</div>

		<div class="ad-grid-4">
			<?php foreach ( $pillars as $pillar ) : ?>
				<?php
				$icon_svg = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' )
					? \ArchonDigital\Theme\get_icon_svg( $pillar['icon'], 24 )
					: '';
				?>
				<div class="ad-card ad-card--hoverable" style="padding:24px;display:flex;flex-direction:column;gap:12px;">
					<div style="color:var(--ad-cyan-ink);" aria-hidden="true">
						<?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
					</div>
					<h3 style="margin:2px 0 0;font-size:1.125rem;font-weight:700;color:var(--ad-ink);"><?php echo esc_html( $pillar['title'] ); ?></h3>
					<p style="margin:0;font-size:0.875rem;line-height:1.6;color:var(--ad-slate);"><?php echo esc_html( $pillar['desc'] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
