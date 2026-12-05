<?php
/**
 * Title: Footer Default ArchonDigital
 * Slug: archondigital-theme/footer-default
 * Categories: archondigital
 * Block Types: core/template-part/footer
 * Inserter: false
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$official_email = function_exists( 'ArchonDigital\\Theme\\get_official_email' )
	? \ArchonDigital\Theme\get_official_email()
	: '';

$whatsapp_url = function_exists( 'ArchonDigital\\Theme\\get_whatsapp_consultation_url' )
	? \ArchonDigital\Theme\get_whatsapp_consultation_url(
		__( 'Halo ArchonDigital, saya ingin berdiskusi mengenai pembuatan website.', 'archondigital-theme' )
	)
	: 'https://wa.me/6285159117451';

$services_url = function_exists( 'ArchonDigital\\Theme\\resolve_page_url' )
	? \ArchonDigital\Theme\resolve_page_url( 'services', '/services/' )
	: home_url( '/services/' );

$portfolio_url = function_exists( 'ArchonDigital\\Theme\\get_portfolio_url' )
	? \ArchonDigital\Theme\get_portfolio_url()
	: home_url( '/portfolio/' );

$pricing_url = function_exists( 'ArchonDigital\\Theme\\get_pricing_url' )
	? \ArchonDigital\Theme\get_pricing_url()
	: home_url( '/pricing/' );

$articles_url = function_exists( 'ArchonDigital\\Theme\\get_articles_url' )
	? \ArchonDigital\Theme\get_articles_url()
	: home_url( '/articles/' );

$shop_url = function_exists( 'ArchonDigital\\Theme\\WooCommerce\\get_shop_url' )
	? \ArchonDigital\Theme\WooCommerce\get_shop_url()
	: home_url( '/products/' );

$client_brief_url = function_exists( 'ArchonDigital\\Theme\\resolve_page_url' )
	? \ArchonDigital\Theme\resolve_page_url( 'client-brief', '/client-brief/' )
	: home_url( '/client-brief/' );

$contact_url = function_exists( 'ArchonDigital\\Theme\\resolve_page_url' )
	? \ArchonDigital\Theme\resolve_page_url( 'contact', '/contact/' )
	: home_url( '/contact/' );

$dashboard_url = function_exists( 'ArchonDigital\\Theme\\get_my_account_url' )
	? \ArchonDigital\Theme\get_my_account_url()
	: ( ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_page_permalink' ) ) ? (string) wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' ) );
?>
<!-- wp:group {"align":"full","className":"ad-site-footer ad-section-compact","style":{"border":{"top":{"color":"var:preset|color|border-dark","width":"1px"}}},"backgroundColor":"dark-surface","textColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-site-footer ad-section-compact has-white-color has-dark-surface-background-color has-text-color has-background" style="border-top-color:var(--wp--preset--color--border-dark);border-top-width:1px">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:columns {"style":{"spacing":{"blockGap":{"top":"var:preset|spacing|50","left":"var:preset|spacing|50"}}}} -->
		<div class="wp-block-columns">
			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:paragraph {"style":{"typography":{"fontFamily":"var:preset|font-family--manrope","fontWeight":"800","fontSize":"1.1875rem"},"spacing":{"margin":{"bottom":"var:preset|spacing|20"}}},"textColor":"white"} -->
				<p class="has-white-color has-text-color" style="font-family:var(--wp--preset--font-family--manrope);font-size:1.1875rem;font-weight:800;margin-bottom:var(--wp--preset--spacing--20)"><?php echo esc_html__( 'ArchonDigital', 'archondigital-theme' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:paragraph {"fontSize":"small","textColor":"on-dark-secondary"} -->
				<p class="has-on-dark-secondary-color has-text-color has-small-font-size"><?php echo esc_html__( 'Pengembangan website UMKM, company profile bisnis, toko online WooCommerce, dan sistem web custom dengan arsitektur WordPress native yang bersih.', 'archondigital-theme' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:paragraph {"fontSize":"caption","textColor":"on-dark-muted"} -->
				<p class="has-on-dark-muted-color has-text-color has-caption-font-size">archondigital.web.id<?php echo '' !== $official_email ? ' · ' . esc_html( $official_email ) : ''; ?></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:paragraph {"style":{"typography":{"fontFamily":"var:preset|font-family--manrope","fontWeight":"700"}},"fontSize":"small","textColor":"white"} -->
				<p class="has-white-color has-text-color has-small-font-size" style="font-family:var(--wp--preset--font-family--manrope);font-weight:700"><?php echo esc_html__( 'Layanan', 'archondigital-theme' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:list {"style":{"typography":{"fontSize":"0.875rem"},"spacing":{"padding":{"left":"0"}}},"className":"is-style-default"} -->
				<ul style="padding-left:0;font-size:0.875rem;list-style:none">
					<li><a href="<?php echo esc_url( $services_url . '#umkm-landing' ); ?>"><?php echo esc_html__( 'Website UMKM & Landing Page', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( $services_url . '#company-profile' ); ?>"><?php echo esc_html__( 'Company Profile', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( $services_url . '#ecommerce' ); ?>"><?php echo esc_html__( 'Website E-Commerce', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( $services_url . '#custom-web' ); ?>"><?php echo esc_html__( 'Sistem Web Custom', 'archondigital-theme' ); ?></a></li>
				</ul>
				<!-- /wp:list -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:paragraph {"style":{"typography":{"fontFamily":"var:preset|font-family--manrope","fontWeight":"700"}},"fontSize":"small","textColor":"white"} -->
				<p class="has-white-color has-text-color has-small-font-size" style="font-family:var(--wp--preset--font-family--manrope);font-weight:700"><?php echo esc_html__( 'Eksplorasi', 'archondigital-theme' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:list {"style":{"typography":{"fontSize":"0.875rem"},"spacing":{"padding":{"left":"0"}}}} -->
				<ul style="padding-left:0;font-size:0.875rem;list-style:none">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( $portfolio_url ); ?>"><?php echo esc_html__( 'Portfolio (Demo Konsep)', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( $pricing_url ); ?>"><?php echo esc_html__( 'Paket & Estimasi Harga', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html__( 'Produk Digital', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( $articles_url ); ?>"><?php echo esc_html__( 'Blog & Artikel', 'archondigital-theme' ); ?></a></li>
				</ul>
				<!-- /wp:list -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:paragraph {"style":{"typography":{"fontFamily":"var:preset|font-family--manrope","fontWeight":"700"}},"fontSize":"small","textColor":"white"} -->
				<p class="has-white-color has-text-color has-small-font-size" style="font-family:var(--wp--preset--font-family--manrope);font-weight:700"><?php echo esc_html__( 'Klien & Kontak', 'archondigital-theme' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:list {"style":{"typography":{"fontSize":"0.875rem"},"spacing":{"padding":{"left":"0"}}}} -->
				<ul style="padding-left:0;font-size:0.875rem;list-style:none">
					<li><a href="<?php echo esc_url( $client_brief_url ); ?>"><?php echo esc_html__( 'Client Brief', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( $dashboard_url ); ?>"><?php echo esc_html__( 'Dashboard Klien & Akun', 'archondigital-theme' ); ?></a></li>
					<?php if ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_cart_url' ) ) : ?>
						<li><a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php echo esc_html__( 'Keranjang Belanja', 'archondigital-theme' ); ?></a></li>
					<?php endif; ?>
					<li><a href="<?php echo esc_url( $contact_url ); ?>"><?php echo esc_html__( 'Kontak Resmi', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( $whatsapp_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'WhatsApp Resmi (+62 851-5911-7451)', 'archondigital-theme' ); ?></a></li>
				</ul>
				<!-- /wp:list -->
			</div>
			<!-- /wp:column -->
		</div>
		<!-- /wp:columns -->

		<!-- wp:group {"style":{"spacing":{"margin":{"top":"var:preset|spacing|60"},"padding":{"top":"var:preset|spacing|40"}},"border":{"top":{"color":"var:preset|color|border-dark","width":"1px"}}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
		<div class="wp-block-group" style="border-top-color:var(--wp--preset--color--border-dark);border-top-width:1px;margin-top:var(--wp--preset--spacing--60);padding-top:var(--wp--preset--spacing--40)">
			<!-- wp:paragraph {"fontSize":"caption","textColor":"on-dark-muted"} -->
			<p class="has-on-dark-muted-color has-text-color has-caption-font-size">&copy; <?php echo esc_html( date_i18n( 'Y' ) ); ?> <?php echo esc_html__( 'ArchonDigital. Seluruh hak cipta dilindungi.', 'archondigital-theme' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:paragraph {"fontSize":"caption","textColor":"on-dark-muted"} -->
			<p class="has-on-dark-muted-color has-text-color has-caption-font-size">archondigital.web.id</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
