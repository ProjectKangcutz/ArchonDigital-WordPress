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
<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-surface-background-color has-background">
	<!-- wp:group {"className":"ad-container-prose","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-prose">
		<!-- wp:group {"style":{"spacing":{"margin":{"bottom":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
		<div class="wp-block-group" style="margin-bottom:var(--wp--preset--spacing--40)">
			<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|10"}}}} -->
			<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--10)"><?php echo esc_html__( 'PERTANYAAN UMUM', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":2,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
			<h2 class="wp-block-heading" style="margin-top:0;margin-bottom:0"><?php echo esc_html__( 'Hal yang Sering Ditanyakan Sebelum Memulai', 'archondigital-theme' ); ?></h2>
			<!-- /wp:heading -->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|25"}},"layout":{"type":"default"}} -->
		<div class="wp-block-group">
			<!-- wp:details -->
			<details class="wp-block-details"><summary><?php echo esc_html__( 'Apakah ArchonDigital menerima jasa pengembangan selain WordPress?', 'archondigital-theme' ); ?></summary><!-- wp:paragraph {"textColor":"slate"} -->
			<p class="has-slate-color has-text-color"><?php echo esc_html__( 'Fokus utama kami pada website bisnis berbasis WordPress Block Theme, WooCommerce, sistem web custom PHP/JavaScript, pengelolaan VPS, SEO teknis, dan otomasi alur kerja.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->

			<!-- wp:details -->
			<details class="wp-block-details"><summary><?php echo esc_html__( 'Apakah saya harus menyiapkan desain sendiri sebelum mengisi Client Brief?', 'archondigital-theme' ); ?></summary><!-- wp:paragraph {"textColor":"slate"} -->
			<p class="has-slate-color has-text-color"><?php echo esc_html__( 'Tidak wajib. Anda cukup menjelaskan tujuan bisnis, daftar layanan atau produk, serta referensi tampilan yang disukai melalui formulir Client Brief.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->

			<!-- wp:details -->
			<details class="wp-block-details"><summary><?php echo esc_html__( 'Apakah harga paket sudah termasuk biaya domain dan VPS?', 'archondigital-theme' ); ?></summary><!-- wp:paragraph {"textColor":"slate"} -->
			<p class="has-slate-color has-text-color"><?php echo esc_html__( 'Biaya domain dan server/VPS dipisahkan secara transparan agar akun infrastruktur tetap menjadi milik penuh Anda. Kami dapat membantu proses penyiapannya.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->

			<!-- wp:details -->
			<details class="wp-block-details"><summary><?php echo esc_html__( 'Apakah proyek yang ditampilkan di Portfolio merupakan proyek klien?', 'archondigital-theme' ); ?></summary><!-- wp:paragraph {"textColor":"slate"} -->
			<p class="has-slate-color has-text-color"><?php echo esc_html__( 'Saat ini seluruh item pada halaman Portfolio adalah proyek internal dan demonstrasi yang diberi label eksplisit Demo atau Concept.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph --></details>
			<!-- /wp:details -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
