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
?>
<!-- wp:group {"align":"full","className":"ad-site-footer ad-section-compact","style":{"border":{"top":{"color":"var:preset|color|border-dark","width":"1px"}}},"backgroundColor":"dark-surface","textColor":"white","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull ad-site-footer ad-section-compact has-white-color has-dark-surface-background-color has-text-color has-background" style="border-top-color:var(--wp--preset--color--border-dark);border-top-width:1px">
	<!-- wp:group {"className":"ad-container-wide","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-container-wide">
		<!-- wp:columns {"style":{"spacing":{"blockGap":{"top":"var:preset|spacing|50","left":"var:preset|spacing|50"}}}} -->
		<div class="wp-block-columns">
			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:paragraph {"style":{"typography":{"fontFamily":"var:preset|font-family--manrope","fontWeight":"800","fontSize":"1.125rem"}},"textColor":"white"} -->
				<p class="has-white-color has-text-color" style="font-family:var(--wp--preset--font-family--manrope);font-size:1.125rem;font-weight:800"><?php echo esc_html__( 'ArchonDigital', 'archondigital-theme' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:paragraph {"fontSize":"small","textColor":"on-dark-secondary"} -->
				<p class="has-on-dark-secondary-color has-text-color has-small-font-size"><?php echo esc_html__( 'Penyedia pengembangan website dan solusi teknologi terstruktur untuk bisnis dan UMKM.', 'archondigital-theme' ); ?></p>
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
					<li><a href="<?php echo esc_url( home_url( '/services/#umkm-landing' ) ); ?>"><?php echo esc_html__( 'Website UMKM & Landing Page', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/services/#company-profile' ) ); ?>"><?php echo esc_html__( 'Company Profile & E-Commerce', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/services/#custom-web' ) ); ?>"><?php echo esc_html__( 'Sistem Web Custom & Otomasi', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/services/#vps-server' ) ); ?>"><?php echo esc_html__( 'SEO Teknis & VPS Management', 'archondigital-theme' ); ?></a></li>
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
					<li><a href="<?php echo esc_url( home_url( '/portfolio/' ) ); ?>"><?php echo esc_html__( 'Portfolio (Demo & Concept)', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/pricing/' ) ); ?>"><?php echo esc_html__( 'Estimasi Paket & Harga', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/articles/' ) ); ?>"><?php echo esc_html__( 'Artikel Teknis', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( function_exists( 'ArchonDigital\\Theme\\WooCommerce\\get_shop_url' ) ? \ArchonDigital\Theme\WooCommerce\get_shop_url() : home_url( '/products/' ) ); ?>"><?php echo esc_html__( 'Produk Digital', 'archondigital-theme' ); ?></a></li>
				</ul>
				<!-- /wp:list -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:paragraph {"style":{"typography":{"fontFamily":"var:preset|font-family--manrope","fontWeight":"700"}},"fontSize":"small","textColor":"white"} -->
				<p class="has-white-color has-text-color has-small-font-size" style="font-family:var(--wp--preset--font-family--manrope);font-weight:700"><?php echo esc_html__( 'Klien & Toko', 'archondigital-theme' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:list {"style":{"typography":{"fontSize":"0.875rem"},"spacing":{"padding":{"left":"0"}}}} -->
				<ul style="padding-left:0;font-size:0.875rem;list-style:none">
					<li><a href="<?php echo esc_url( home_url( '/client-brief/' ) ); ?>"><?php echo esc_html__( 'Client Brief', 'archondigital-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/client-portal/' ) ); ?>"><?php echo esc_html__( 'Client Portal', 'archondigital-theme' ); ?></a></li>
					<?php if ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_cart_url' ) && function_exists( 'wc_get_page_permalink' ) ) : ?>
						<li><a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php echo esc_html__( 'Keranjang Belanja', 'archondigital-theme' ); ?></a></li>
						<?php $my_account_url = wc_get_page_permalink( 'myaccount' ); ?>
						<?php if ( is_string( $my_account_url ) && '' !== $my_account_url ) : ?>
							<li><a href="<?php echo esc_url( $my_account_url ); ?>"><?php echo esc_html__( 'Akun & Unduhan Produk', 'archondigital-theme' ); ?></a></li>
						<?php endif; ?>
					<?php endif; ?>
					<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php echo esc_html__( 'Hubungi & Konsultasi', 'archondigital-theme' ); ?></a></li>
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
