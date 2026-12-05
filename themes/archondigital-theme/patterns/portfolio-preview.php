<?php
/**
 * Title: Portfolio Preview (Demo Konsep)
 * Slug: archondigital-theme/portfolio-preview
 * Categories: archondigital
 * Description: Pratinjau 3 konsep desain / CPT ad_portfolio dengan label eksplisit Demo Konsep tanpa klaim metrik fiktif.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$portfolio_url = function_exists( 'ArchonDigital\\Theme\\get_portfolio_url' )
	? \ArchonDigital\Theme\get_portfolio_url()
	: home_url( '/portfolio/' );

$external_icon = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' )
	? \ArchonDigital\Theme\get_icon_svg( 'external', 16 )
	: '';

$cards = array();

if ( post_type_exists( 'ad_portfolio' ) ) {
	$cpt_posts = get_posts(
		array(
			'post_type'      => 'ad_portfolio',
			'post_status'    => 'publish',
			'posts_per_page' => 3,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	foreach ( $cpt_posts as $post_obj ) {
		if ( ! $post_obj instanceof \WP_Post ) {
			continue;
		}
		$thumb_url = get_the_post_thumbnail_url( $post_obj->ID, 'archondigital-card' );
		if ( ! is_string( $thumb_url ) || '' === $thumb_url ) {
			$thumb_url = get_theme_file_uri( 'assets/images/demo-corporate-mockup.jpg' );
		}

		$terms    = get_the_terms( $post_obj->ID, 'ad_portfolio_category' );
		$cat_name = is_array( $terms ) && ! empty( $terms ) && $terms[0] instanceof \WP_Term
			? $terms[0]->name
			: __( 'Portfolio', 'archondigital-theme' );

		$cards[] = array(
			'badge'    => __( 'Proyek', 'archondigital-theme' ),
			'category' => $cat_name,
			'title'    => get_the_title( $post_obj ),
			'summary'  => wp_trim_words( wp_strip_all_tags( get_the_excerpt( $post_obj ) ), 20 ),
			'image'    => $thumb_url,
			'meta_l'   => __( 'Arsitektur Native', 'archondigital-theme' ),
			'meta_r'   => get_the_date( 'Y', $post_obj ),
			'url'      => get_permalink( $post_obj ),
		);
	}
}

if ( empty( $cards ) ) {
	$cards = array(
		array(
			'badge'    => __( 'Demo Konsep', 'archondigital-theme' ),
			'category' => __( 'E-Commerce', 'archondigital-theme' ),
			'title'    => 'Kopi Nusantara Roastery',
			'summary'  => __( 'Konsep etalase katalog kopi spesialti dengan alur pemesanan grosir, eceran, dan keranjang belanja berbasis WooCommerce.', 'archondigital-theme' ),
			'image'    => get_theme_file_uri( 'assets/images/demo-ecommerce-mockup.jpg' ),
			'meta_l'   => __( 'WooCommerce Catalog', 'archondigital-theme' ),
			'meta_r'   => __( 'Konsep Desain', 'archondigital-theme' ),
			'url'      => $portfolio_url,
		),
		array(
			'badge'    => __( 'Demo Konsep', 'archondigital-theme' ),
			'category' => __( 'Company Profile', 'archondigital-theme' ),
			'title'    => 'PT Sinar Logistik Global',
			'summary'  => __( 'Konsep portal korporat B2B dengan simulasi antarmuka pelacakan rute pengiriman dan formulir penawaran armada.', 'archondigital-theme' ),
			'image'    => get_theme_file_uri( 'assets/images/demo-corporate-mockup.jpg' ),
			'meta_l'   => __( 'Portal B2B', 'archondigital-theme' ),
			'meta_r'   => __( 'Block Theme', 'archondigital-theme' ),
			'url'      => $portfolio_url,
		),
		array(
			'badge'    => __( 'Demo Konsep', 'archondigital-theme' ),
			'category' => __( 'Custom Web', 'archondigital-theme' ),
			'title'    => 'Natura Skin Clinic',
			'summary'  => __( 'Konsep aplikasi web klinik untuk jadwal konsultasi dokter, katalog perawatan, dan alur reservasi melalui WhatsApp.', 'archondigital-theme' ),
			'image'    => get_theme_file_uri( 'assets/images/demo-clinic-mockup.jpg' ),
			'meta_l'   => __( 'Sistem Reservasi', 'archondigital-theme' ),
			'meta_r'   => __( 'Mobile-First UI', 'archondigital-theme' ),
			'url'      => $portfolio_url,
		),
	);
}
?>
<!-- wp:group {"align":"full","className":"ad-section","backgroundColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-section has-white-background-color has-background" id="portfolio">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:html -->
		<div class="ad-section-header ad-section-header--split">
			<div>
				<span class="ad-eyebrow ad-eyebrow--light"><?php echo esc_html__( 'Contoh Desain & Konsep', 'archondigital-theme' ); ?></span>
				<h2 class="ad-section-title"><?php echo esc_html__( 'Eksplorasi Konsep Website', 'archondigital-theme' ); ?></h2>
			</div>

			<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( $portfolio_url ); ?>">
				<span><?php echo esc_html__( 'Buka Semua Demo Konsep', 'archondigital-theme' ); ?></span>
				<?php echo $external_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
			</a>
		</div>

		<div class="ad-grid-3">
			<?php foreach ( $cards as $card ) : ?>
				<article class="ad-card ad-card--hoverable" style="display:flex;flex-direction:column;overflow:hidden;">
					<a class="ad-card-media-4x3" href="<?php echo esc_url( $card['url'] ); ?>">
						<img
							src="<?php echo esc_url( $card['image'] ); ?>"
							alt="<?php echo esc_attr( $card['badge'] . ' — ' . $card['title'] ); ?>"
							loading="lazy"
						/>
					</a>

					<div style="padding:24px;flex:1;display:flex;flex-direction:column;justify-content:space-between;gap:16px;">
						<div>
							<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
								<span class="ad-badge ad-badge-info"><?php echo esc_html( $card['badge'] ); ?></span>
								<span class="ad-badge ad-badge-neutral"><?php echo esc_html( $card['category'] ); ?></span>
							</div>

							<h3 style="margin:0 0 8px;font-size:1.1875rem;font-weight:700;color:var(--ad-ink);">
								<a href="<?php echo esc_url( $card['url'] ); ?>" style="color:inherit;text-decoration:none;"><?php echo esc_html( $card['title'] ); ?></a>
							</h3>

							<p style="margin:0;font-size:0.875rem;line-height:1.6;color:var(--ad-slate);"><?php echo esc_html( $card['summary'] ); ?></p>
						</div>

						<div style="padding-top:14px;border-top:1px solid var(--ad-border);display:flex;align-items:center;justify-content:space-between;gap:12px;font-size:0.8125rem;">
							<span style="color:var(--ad-slate);font-weight:500;"><?php echo esc_html( $card['meta_l'] ); ?></span>
							<span style="color:var(--ad-cyan-ink);font-weight:600;"><?php echo esc_html( $card['meta_r'] ); ?></span>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
