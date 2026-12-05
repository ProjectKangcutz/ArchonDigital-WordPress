<?php
/**
 * Title: CTA Penutup Dark Navy
 * Slug: archondigital-theme/cta-closing
 * Categories: archondigital
 * Description: Blok ajakan penutup dark navy dengan tombol konsultasi WhatsApp resmi dan Client Brief.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$whatsapp_url = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
	? \ArchonDigital\Theme\get_whatsapp_consultation_url(
		__( 'Halo ArchonDigital, saya ingin konsultasi gratis mengenai pembuatan website bisnis.', 'archondigital-theme' )
	)
	: 'https://wa.me/6285159117451';

$client_brief_url = function_exists( 'ArchonDigital\\Theme\\resolve_page_url' )
	? \ArchonDigital\Theme\resolve_page_url( 'client-brief', '/client-brief/' )
	: home_url( '/client-brief/' );

$chat_icon = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' )
	? \ArchonDigital\Theme\get_icon_svg( 'message', 18 )
	: '';
?>
<!-- wp:group {"align":"full","className":"ad-hero-cinematic ad-section","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-hero-cinematic ad-section" id="konsultasi">
	<!-- wp:group {"className":"ad-container-narrow","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-narrow">
		<!-- wp:html -->
		<div style="text-align:center;max-width:720px;margin:0 auto;display:flex;flex-direction:column;align-items:center;gap:18px;">
			<span class="ad-eyebrow"><?php echo esc_html__( 'Langkah Selanjutnya', 'archondigital-theme' ); ?></span>
			<h2 class="ad-section-title ad-section-title--dark" style="margin:0;">
				<?php echo esc_html__( 'Siap Membangun Website Profesional Bisnis Anda?', 'archondigital-theme' ); ?>
			</h2>
			<p class="ad-section-lead ad-section-lead--dark" style="max-width:620px;">
				<?php echo esc_html__( 'Diskusikan kebutuhan digital Anda bersama tim ArchonDigital melalui WhatsApp resmi atau isi Client Brief proyek untuk mendapatkan rekomendasi arsitektur terbaik.', 'archondigital-theme' ); ?>
			</p>
			<div class="ad-hero-actions" style="justify-content:center;padding-top:8px;">
				<a
					class="ad-btn ad-btn-cyan"
					href="<?php echo esc_url( $whatsapp_url ); ?>"
					target="_blank"
					rel="noopener noreferrer"
				>
					<?php echo $chat_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
					<span><?php echo esc_html__( 'Konsultasi Gratis via WhatsApp', 'archondigital-theme' ); ?></span>
				</a>

				<a class="ad-btn ad-btn-outline-dark" href="<?php echo esc_url( $client_brief_url ); ?>">
					<span><?php echo esc_html__( 'Isi Client Brief Proyek', 'archondigital-theme' ); ?></span>
				</a>
			</div>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
