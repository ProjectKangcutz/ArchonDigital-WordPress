<?php
/**
 * Title: Halaman Katalog Produk Digital (WooCommerce)
 * Slug: archondigital-theme/products-catalog
 * Categories: archondigital-pages
 * Description: Katalog produk digital WooCommerce dengan hero sinematik, discovery toolbar, filter kategori, pencarian, pengurutan, pagination, dan empty state tanpa data palsu.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$wc_active = class_exists( 'WooCommerce' ) && function_exists( 'WC' );
$page_url  = get_permalink();
if ( ! is_string( $page_url ) || '' === $page_url ) {
	$page_url = home_url( '/products/' );
}

if ( function_exists( 'ArchonDigital\\Theme\\WooCommerce\\render_shop_header' ) ) {
	\ArchonDigital\Theme\WooCommerce\render_shop_header( 'page' );
}

if ( $wc_active && function_exists( 'ArchonDigital\\Theme\\WooCommerce\\render_shop_toolbar' ) ) {
	\ArchonDigital\Theme\WooCommerce\render_shop_toolbar( 'page' );
}
?>
<!-- wp:group {"align":"full","className":"ad-section ad-wc-section ad-wc-catalog-surface","backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section ad-wc-section ad-wc-catalog-surface has-surface-background-color has-background">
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
				if ( function_exists( 'wc_print_notices' ) ) {
					wc_print_notices();
				}

				$paged    = max( 1, absint( get_query_var( 'paged' ) ? get_query_var( 'paged' ) : ( get_query_var( 'page' ) ? get_query_var( 'page' ) : 1 ) ) );
				$per_page = (int) apply_filters( 'loop_shop_per_page', wc_get_default_products_per_row() * wc_get_default_product_rows_per_page() );
				if ( $per_page <= 0 ) {
					$per_page = 12;
				}

				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalog ordering query arg.
				$orderby_val   = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( (string) $_GET['orderby'] ) ) : '';
				$ordering_args = '' !== $orderby_val
					? WC()->query->get_catalog_ordering_args( $orderby_val )
					: WC()->query->get_catalog_ordering_args();
				$tax_query     = WC()->query->get_tax_query();

				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalog category filter query arg.
				$selected_cat = isset( $_GET['product_cat'] ) ? sanitize_title( wp_unslash( (string) $_GET['product_cat'] ) ) : '';
				if ( '' !== $selected_cat && 'uncategorized' !== $selected_cat ) {
					$tax_query[] = array(
						'taxonomy' => 'product_cat',
						'field'    => 'slug',
						'terms'    => $selected_cat,
					);
				}

				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalog keyword filter query arg.
				$search_query = isset( $_GET['s'] ) ? trim( sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) ) : '';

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

				if ( '' !== $search_query ) {
					$query_args['s'] = $search_query;
					if ( 'relevance' === $orderby_val ) {
						$query_args['orderby'] = 'relevance';
						$query_args['order']   = 'DESC';
					}
				}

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
						<?php
						woocommerce_result_count();
						if ( function_exists( 'ArchonDigital\\Theme\\WooCommerce\\render_loop_reset_link' ) ) {
							\ArchonDigital\Theme\WooCommerce\render_loop_reset_link( $page_url );
						}
						?>
					</div>
					<?php
					woocommerce_product_loop_start();

					while ( $products_query->have_posts() ) :
						$products_query->the_post();
						$post_slug  = (string) get_post_field( 'post_name', get_the_ID() );
						$post_title = trim( (string) get_the_title() );
						if ( '' === $post_title || 'no-title' === $post_slug ) {
							continue;
						}
						if ( function_exists( 'wc_setup_product_data' ) ) {
							wc_setup_product_data( $GLOBALS['post'] );
						}
						wc_get_template_part( 'content', 'product' );
					endwhile;

					woocommerce_product_loop_end();

					woocommerce_pagination();
				else :
					if ( function_exists( 'ArchonDigital\\Theme\\WooCommerce\\render_empty_products_state' ) ) {
						\ArchonDigital\Theme\WooCommerce\render_empty_products_state( $page_url );
					} else {
						do_action( 'woocommerce_no_products_found' );
					}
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
<?php
if ( function_exists( 'ArchonDigital\\Theme\\WooCommerce\\render_store_assurance_band' ) ) {
	\ArchonDigital\Theme\WooCommerce\render_store_assurance_band();
}
