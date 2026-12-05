<?php
/**
 * Title: Alur Kerja 4 Langkah
 * Slug: archondigital-theme/workflow-steps
 * Categories: archondigital
 * Description: Proses kerja terstruktur 4 tahap dari Konsultasi & Client Brief hingga peluncuran resmi.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$steps = array(
	array(
		'num'   => '01',
		'title' => __( 'Konsultasi & Brief Proyek', 'archondigital-theme' ),
		'desc'  => __( 'Memahami target bisnis, audiens, serta fitur utama yang dibutuhkan website Anda.', 'archondigital-theme' ),
	),
	array(
		'num'   => '02',
		'title' => __( 'Arsitektur & Wireframe', 'archondigital-theme' ),
		'desc'  => __( 'Merancang struktur navigasi, tata letak konten, dan alur pengguna yang intuitif di desktop maupun mobile.', 'archondigital-theme' ),
	),
	array(
		'num'   => '03',
		'title' => __( 'Coding & Native Styling', 'archondigital-theme' ),
		'desc'  => __( 'Implementasi theme dan modul WordPress bersih dengan tampilan responsif di seluruh perangkat.', 'archondigital-theme' ),
	),
	array(
		'num'   => '04',
		'title' => __( 'Quality Check & Launch', 'archondigital-theme' ),
		'desc'  => __( 'Pengujian fungsionalitas, struktur semantik, keamanan dasar, dan peluncuran resmi ke domain Anda.', 'archondigital-theme' ),
	),
);
?>
<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-background-color has-background">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div class="ad-section-header">
			<div>
				<span class="ad-eyebrow ad-eyebrow--light"><?php echo esc_html__( 'Alur Kerja', 'archondigital-theme' ); ?></span>
				<h2 class="ad-section-title"><?php echo esc_html__( 'Proses Jelas, Tuntas & Terarah', 'archondigital-theme' ); ?></h2>
			</div>
		</div>

		<div class="ad-grid-4">
			<?php foreach ( $steps as $step ) : ?>
				<div style="background-color:var(--ad-surface);border:1px solid var(--ad-border);border-radius:16px;padding:24px;display:flex;flex-direction:column;gap:10px;">
					<span class="ad-step-num" style="font-family:var(--wp--preset--font-family--manrope);font-size:2.25rem;font-weight:800;line-height:1;color:rgba(0, 105, 115, 0.28);"><?php echo esc_html( $step['num'] ); ?></span>
					<h3 style="margin:6px 0 0;font-size:1.125rem;font-weight:700;color:var(--ad-ink);"><?php echo esc_html( $step['title'] ); ?></h3>
					<p style="margin:0;font-size:0.875rem;line-height:1.6;color:var(--ad-slate);"><?php echo esc_html( $step['desc'] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
