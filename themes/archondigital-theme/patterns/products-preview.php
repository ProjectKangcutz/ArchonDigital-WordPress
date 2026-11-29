<?php
/**
 * Title: Preview Produk Digital (WooCommerce)
 * Slug: archondigital-theme/products-preview
 * Categories: archondigital
 * Description: Pratinjau hingga 3 produk digital nyata dari WooCommerce atau empty state informatif jika belum ada produk.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$wc_active = class_exists( 'WooCommerce' ) && function_exists( 'wc_get_products' );
$raw_products = $wc_active
	? wc_get_products(
		array(
			'status'  => 'publish',
			'limit'   => 6,
			'orderby' => 'date',
			'order'   => 'DESC',
		)
	)
	: array();

$products = array();
foreach ( $raw_products as $candidate ) {
	if ( ! $candidate instanceof \WC_Product ) {
		continue;
	}
	if ( '' === trim( $candidate->get_name() ) || 'no-title' === $candidate->get_slug() ) {
		continue;
	}
	$products[] = $candidate;
	if ( count( $products ) >= 3 ) {
		break;
	}
}

$shop_url = function_exists( 'ArchonDigital\\Theme\\WooCommerce\\get_shop_url' )
	? \ArchonDigital\Theme\WooCommerce\get_shop_url()
	: home_url( '/products/' );
?>
<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"surface","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-surface-background-color has-background">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:group {"style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"bottom"}} -->
		<div class="wp-block-group" style="margin-bottom:var(--wp--preset--spacing--50)">
			<!-- wp:group {"layout":{"type":"default"}} -->
			<div class="wp-block-group">
				<!-- wp:paragraph {"className":"ad-mono-meta","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|10"}}}} -->
				<p class="ad-mono-meta" style="margin-bottom:var(--wp--preset--spacing--10)"><?php echo esc_html__( 'PRODUK DIGITAL ARCHONDIGITAL', 'archondigital-theme' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:heading {"level":2,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
				<h2 class="wp-block-heading" style="margin-top:0;margin-bottom:0"><?php echo esc_html__( 'Katalog Template, Utilitas & Panduan Teknis', 'archondigital-theme' ); ?></h2>
				<!-- /wp:heading -->
			</div>
			<!-- /wp:group -->

			<!-- wp:paragraph {"style":{"spacing":{"margin":{"bottom":"0"}}}} -->
			<p style="margin-bottom:0"><a href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html__( 'Lihat katalog produk →', 'archondigital-theme' ); ?></a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<?php if ( ! empty( $products ) ) : ?>
			<div class="ad-grid-3">
				<?php foreach ( $products as $product ) : ?>
					<?php
					$terms      = get_the_terms( $product->get_id(), 'product_cat' );
					$cat_name   = is_array( $terms ) && ! empty( $terms ) && $terms[0] instanceof \WP_Term ? $terms[0]->name : '';
					$summary    = wp_trim_words( wp_strip_all_tags( $product->get_short_description() ? $product->get_short_description() : $product->get_description() ), 22 );
					$price_html = $product->get_price_html();
					?>
					<article class="ad-card ad-wc-preview-card">
						<a class="ad-card-media-4x3" href="<?php echo esc_url( $product->get_permalink() ); ?>">
							<?php echo wp_kses_post( $product->get_image( 'archondigital-card', array( 'alt' => $product->get_name(), 'loading' => 'lazy' ) ) ); ?>
						</a>
						<div class="ad-wc-card-body">
							<div class="ad-wc-card-meta">
								<?php if ( '' !== $cat_name ) : ?>
									<span class="ad-badge ad-badge-neutral"><?php echo esc_html( $cat_name ); ?></span>
								<?php endif; ?>
								<?php if ( $product->is_downloadable() || $product->is_virtual() ) : ?>
									<span class="ad-badge ad-badge-info"><?php echo esc_html__( 'Produk Digital', 'archondigital-theme' ); ?></span>
								<?php endif; ?>
							</div>

							<h3 class="ad-wc-preview-card__title">
								<a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
							</h3>

							<?php if ( '' !== $summary ) : ?>
								<p class="ad-wc-preview-card__summary"><?php echo esc_html( $summary ); ?></p>
							<?php endif; ?>

							<?php if ( '' !== $price_html ) : ?>
								<div class="ad-wc-preview-card__price"><?php echo wp_kses_post( $price_html ); ?></div>
							<?php endif; ?>

							<div class="ad-wc-card-actions">
								<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html__( 'Lihat Detail Produk', 'archondigital-theme' ); ?></a>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<div class="ad-wc-empty-state">
				<h3><?php echo esc_html__( 'Katalog Produk Digital Siap Diterbitkan', 'archondigital-theme' ); ?></h3>
				<p><?php echo esc_html__( 'Belum ada produk digital yang dipublikasikan di WooCommerce saat ini. Produk yang ditambahkan administrator akan muncul otomatis di halaman ini dan halaman Produk.', 'archondigital-theme' ); ?></p>
				<div class="ad-wc-empty-state__actions">
					<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html__( 'Buka Halaman Produk', 'archondigital-theme' ); ?></a>
					<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( home_url( '/client-brief/' ) ); ?>"><?php echo esc_html__( 'Ajukan Kebutuhan Proyek', 'archondigital-theme' ); ?></a>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
