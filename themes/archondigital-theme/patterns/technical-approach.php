<?php
/**
 * Title: Pendekatan Teknis (2x2 Navy Grid)
 * Slug: archondigital-theme/technical-approach
 * Categories: archondigital
 * Description: Empat prinsip rekayasa dan keamanan teknis ArchonDigital pada latar Primary Navy.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"navy","textColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-color has-navy-background-color has-text-color has-background">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:group {"style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}}},"layout":{"type":"default"}} -->
		<div class="wp-block-group" style="margin-bottom:var(--wp--preset--spacing--50)">
			<!-- wp:paragraph {"className":"ad-eyebrow","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|10"}}}} -->
			<p class="ad-eyebrow" style="margin-bottom:var(--wp--preset--spacing--10)"><?php echo esc_html__( 'STANDAR REKAYASA', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":2,"textColor":"white","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
			<h2 class="wp-block-heading has-white-color has-text-color" style="margin-top:0;margin-bottom:0"><?php echo esc_html__( 'Dibangun Agar Mudah Dikelola, Aman, dan Siap Bertumbuh', 'archondigital-theme' ); ?></h2>
			<!-- /wp:heading -->
		</div>
		<!-- /wp:group -->

		<!-- wp:columns {"style":{"spacing":{"blockGap":{"top":"var:preset|spacing|40","left":"var:preset|spacing|40"},"margin":{"bottom":"var:preset|spacing|40"}}}} -->
		<div class="wp-block-columns" style="margin-bottom:var(--wp--preset--spacing--40)">
			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"ad-card-dark","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group ad-card-dark" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:heading {"level":3,"fontSize":"large","textColor":"white","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
					<h3 class="wp-block-heading has-white-color has-text-color has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'WordPress Native Block Theme', 'archondigital-theme' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"on-dark-secondary","fontSize":"small"} -->
					<p class="has-on-dark-secondary-color has-text-color has-small-font-size"><?php echo esc_html__( 'Tanpa Elementor atau page builder berat. Seluruh tata letak mengikuti Full Site Editing dan theme.json standar WordPress.', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"ad-card-dark","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group ad-card-dark" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:heading {"level":3,"fontSize":"large","textColor":"white","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
					<h3 class="wp-block-heading has-white-color has-text-color has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Keamanan & Validasi Terstandar', 'archondigital-theme' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"on-dark-secondary","fontSize":"small"} -->
					<p class="has-on-dark-secondary-color has-text-color has-small-font-size"><?php echo esc_html__( 'Pemisahan plugin inti, sanitasi input, escaping output, dan kontrol akses peran sejak tahap fondasi.', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->
		</div>
		<!-- /wp:columns -->

		<!-- wp:columns {"style":{"spacing":{"blockGap":{"top":"var:preset|spacing|40","left":"var:preset|spacing|40"}}}} -->
		<div class="wp-block-columns">
			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"ad-card-dark","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group ad-card-dark" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:heading {"level":3,"fontSize":"large","textColor":"white","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
					<h3 class="wp-block-heading has-white-color has-text-color has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Struktur Konten Ramah SEO', 'archondigital-theme' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"on-dark-secondary","fontSize":"small"} -->
					<p class="has-on-dark-secondary-color has-text-color has-small-font-size"><?php echo esc_html__( 'Satu H1 per halaman, breadcrumb terstruktur, metadata bersih, dan arsitektur artikel siap migrasi.', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"ad-card-dark","style":{"spacing":{"padding":{"top":"var:preset|spacing|40","right":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40"}}},"layout":{"type":"default"}} -->
				<div class="wp-block-group ad-card-dark" style="padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
					<!-- wp:heading {"level":3,"fontSize":"large","textColor":"white","style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
					<h3 class="wp-block-heading has-white-color has-text-color has-large-font-size" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Transparansi Ruang Lingkup', 'archondigital-theme' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"on-dark-secondary","fontSize":"small"} -->
					<p class="has-on-dark-secondary-color has-text-color has-small-font-size"><?php echo esc_html__( 'Tanpa klaim fiktif. Seluruh konsep awal diberi label Demo atau Concept dan kepemilikan infrastruktur tetap di tangan Anda.', 'archondigital-theme' ); ?></p>
					<!-- /wp:paragraph -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->
		</div>
		<!-- /wp:columns -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
