<?php
/**
 * Title: FAQ Accordion
 * Slug: archondigital-theme/faq-accordion
 * Categories: archondigital
 * Description: Daftar pertanyaan umum menggunakan native block wp:details tanpa JS tambahan.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","className":"ad-section","style":{"border":{"top":{"color":"var:preset|color|border","width":"1px"}}},"backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-surface-background-color has-background" style="border-top-color:var(--wp--preset--color--border);border-top-width:1px">
	<!-- wp:group {"className":"ad-container-narrow","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-narrow">
		<!-- wp:group {"className":"ad-section-header ad-section-header--centered","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}}},"layout":{"type":"default"}} -->
		<div class="wp-block-group ad-section-header ad-section-header--centered" style="margin-bottom:var(--wp--preset--spacing--50)">
			<!-- wp:paragraph {"className":"ad-eyebrow ad-eyebrow--light","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
			<p class="ad-eyebrow ad-eyebrow--light" style="margin-bottom:0"><?php echo esc_html__( 'Informasi Tambahan', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"textAlign":"center","level":2,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
			<h2 class="wp-block-heading has-text-align-center" style="margin-top:0;margin-bottom:0"><?php echo esc_html__( 'Pertanyaan Umum (FAQ)', 'archondigital-theme' ); ?></h2>
			<!-- /wp:heading -->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|25"}},"layout":{"type":"default"}} -->
		<div class="wp-block-group">
			<!-- wp:details -->
			<details class="wp-block-details"><summary><?php echo esc_html__( 'Layanan pengembangan apa saja yang tersedia di ArchonDigital?', 'archondigital-theme' ); ?></summary><!-- wp:paragraph {"textColor":"slate"} -->
			<p class="has-slate-color has-text-color"><?php echo esc_html__( 'Layanan kami berfokus pada empat kategori utama: Website UMKM & Landing Page, Company Profile Bisnis, Website E-Commerce berbasis WooCommerce, serta Custom Web Development sesuai alur kerja bisnis Anda.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->

			<!-- wp:details -->
			<details class="wp-block-details"><summary><?php echo esc_html__( 'Apakah saya harus menyiapkan desain sendiri sebelum mengisi Client Brief?', 'archondigital-theme' ); ?></summary><!-- wp:paragraph {"textColor":"slate"} -->
			<p class="has-slate-color has-text-color"><?php echo esc_html__( 'Tidak wajib. Anda cukup menjelaskan tujuan bisnis, daftar layanan atau produk, serta referensi tampilan yang disukai melalui formulir Client Brief atau konsultasi WhatsApp.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->

			<!-- wp:details -->
			<details class="wp-block-details"><summary><?php echo esc_html__( 'Apakah saya bisa meminta revisi desain sebelum website diluncurkan?', 'archondigital-theme' ); ?></summary><!-- wp:paragraph {"textColor":"slate"} -->
			<p class="has-slate-color has-text-color"><?php echo esc_html__( 'Ya. Setiap paket dilengkapi tahapan peninjauan wireframe dan pratinjau staging sehingga Anda dapat memberikan masukan terstruktur sebelum situs diluncurkan ke domain resmi.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->

			<!-- wp:details -->
			<details class="wp-block-details"><summary><?php echo esc_html__( 'Apakah proyek yang ditampilkan di halaman Portfolio merupakan proyek klien?', 'archondigital-theme' ); ?></summary><!-- wp:paragraph {"textColor":"slate"} -->
			<p class="has-slate-color has-text-color"><?php echo esc_html__( 'Seluruh contoh desain bawaan pada halaman Portfolio merupakan proyek demonstrasi dan rancangan internal yang diberi label eksplisit Demo Konsep atau Contoh Desain.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
