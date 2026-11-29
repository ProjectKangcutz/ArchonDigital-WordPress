<?php
/**
 * Title: Halaman Katalog Produk Digital (WooCommerce)
 * Slug: archondigital-theme/products-catalog
 * Categories: archondigital-pages
 * Description: Katalog produk digital WooCommerce dengan filter kategori, pencarian, pengurutan, pagination, dan empty state tanpa data palsu.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$wc_active = class_exists( 'WooCommerce' ) && function_exists( 'WC' );
?>
<!-- wp:group {"align":"full","className":"ad-section-compact ad-wc-page-header","style":{"border":{"bottom":{"color":"var:preset|color|border","width":"1px"}}},"backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section-compact ad-wc-page-header has-surface-background-color has-background" style="border-bottom-color:var(--wp--preset--color--border);border-bottom-width:1px">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<nav class="ad-breadcrumb" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-theme' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-theme' ); ?></a>
			<span aria-hidden="true">/</span>
			<span><?php echo esc_html__( 'Produk Digital', 'archondigital-theme' ); ?></span>
		</nav>
		<!-- /wp:html -->

		<!-- wp:heading {"level":1,"style":{"spacing":{"margin":{"top":"0","bottom":"var:preset|spacing|20"}}}} -->
		<h1 class="wp-block-heading" style="margin-top:0;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'Katalog Produk Digital', 'archondigital-theme' ); ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"textColor":"slate","style":{"spacing":{"margin":{"bottom":"0"}}}} -->
		<p class="has-slate-color has-text-color" style="margin-bottom:0"><?php echo esc_html__( 'Katalog produk digital resmi ArchonDigital yang dikelola langsung melalui WooCommerce lengkap dengan variasi lisensi, keranjang, dan akses unduhan.', 'archondigital-theme' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"ad-section ad-wc-section","backgroundColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section ad-wc-section has-white-background-color has-background">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<?php if ( ! $wc_active ) : ?>
			<div class="ad-wc-empty-state">
				<h2><?php echo esc_html__( 'Katalog Produk Belum Aktif', 'archondigital-theme' ); ?></h2>
				<p><?php echo esc_html__( 'Modul toko WooCommerce belum diaktifkan pada instalasi WordPress ini. Aktifkan WooCommerce dan publikasikan produk digital melalui dashboard administrator untuk menampilkan katalog nyata.', 'archondigital-theme' ); ?></p>
				<div class="ad-wc-empty-state__actions">
					<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( home_url( '/services/' ) ); ?>"><?php echo esc_html__( 'Lihat Layanan Pengembangan', 'archondigital-theme' ); ?></a>
					<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( home_url( '/client-brief/' ) ); ?>"><?php echo esc_html__( 'Ajukan Client Brief', 'archondigital-theme' ); ?></a>
				</div>
			</div>
		<?php else : ?>
			<div class="woocommerce ad-wc-catalog-page">
				<?php
				if ( function_exists( 'ArchonDigital\\Theme\\WooCommerce\\render_shop_toolbar' ) ) {
					\ArchonDigital\Theme\WooCommerce\render_shop_toolbar( 'page' );
				}

				if ( function_exists( 'wc_print_notices' ) ) {
					wc_print_notices();
				}

				$paged = max( 1, absint( get_query_var( 'paged' ) ? get_query_var( 'paged' ) : ( get_query_var( 'page' ) ? get_query_var( 'page' ) : 1 ) ) );
				$per_page = (int) apply_filters( 'loop_shop_per_page', wc_get_default_products_per_row() * wc_get_default_product_rows_per_page() );
				if ( $per_page <= 0 ) {
					$per_page = 12;
				}

				$ordering_args = WC()->query->get_catalog_ordering_args();
				$tax_query     = WC()->query->get_tax_query();

				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalog category filter query arg.
				$selected_cat = isset( $_GET['product_cat'] ) ? sanitize_title( wp_unslash( (string) $_GET['product_cat'] ) ) : '';
				if ( '' !== $selected_cat ) {
					$tax_query[] = array(
						'taxonomy' => 'product_cat',
						'field'    => 'slug',
						'terms'    => $selected_cat,
					);
				}

				$query_args = array(
					'post_type'           => 'product',
					'post_status'         => 'publish',
					'ignore_sticky_posts' => 1,
					'posts_per_page'      => $per_page,
					'paged'               => $paged,
					'orderby'             => $ordering_args['orderby'],
					'order'               => $ordering_args['order'],
					'meta_query'          => WC()->query->get_meta_query(),
					'tax_query'           => $tax_query,
				);

				if ( ! empty( $ordering_args['meta_key'] ) ) {
					$query_args['meta_key'] = $ordering_args['meta_key']; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				}

				$products_query = new \WP_Query( $query_args );

				wc_set_loop_prop( 'total', (int) $products_query->found_posts );
				wc_set_loop_prop( 'total_pages', (int) $products_query->max_num_pages );
				wc_set_loop_prop( 'current_page', $paged );
				wc_set_loop_prop( 'per_page', $per_page );
				wc_set_loop_prop( 'columns', 3 );
				wc_set_loop_prop( 'is_paginated', true );

				if ( $products_query->have_posts() ) :
					?>
					<div class="ad-wc-loop-controls">
						<?php woocommerce_result_count(); ?>
						<?php woocommerce_catalog_ordering(); ?>
					</div>
					<?php
					woocommerce_product_loop_start();

					while ( $products_query->have_posts() ) :
						$products_query->the_post();
						if ( function_exists( 'wc_setup_product_data' ) ) {
							wc_setup_product_data( $GLOBALS['post'] );
						}
						wc_get_template_part( 'content', 'product' );
					endwhile;

					woocommerce_product_loop_end();

					woocommerce_pagination();
				else :
					do_action( 'woocommerce_no_products_found' );
				endif;

				wc_reset_loop();
				wp_reset_postdata();
				?>
			</div>
		<?php endif; ?>
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
