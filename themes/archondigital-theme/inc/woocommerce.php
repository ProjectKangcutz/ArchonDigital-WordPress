<?php
/**
 * WooCommerce native Block Theme integration and template hooks.
 *
 * Keeps WooCommerce as the single source of truth for products, pricing,
 * variations, cart, checkout, orders, and digital file downloads while aligning
 * markup and visual tokens with the ArchonDigital Design System.
 *
 * @package ArchonDigital\Theme\WooCommerce
 */

declare( strict_types=1 );

namespace ArchonDigital\Theme\WooCommerce;

defined( 'ABSPATH' ) || exit;

/**
 * Check whether WooCommerce is active.
 */
function is_active(): bool {
	return class_exists( 'WooCommerce' );
}

/**
 * Bootstrap WooCommerce hooks when WooCommerce is active.
 */
function bootstrap(): void {
	if ( ! is_active() ) {
		return;
	}

	// Replace classic WooCommerce content wrappers with FSE-compatible inner wrapper (avoids nested <main>).
	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

	add_action( 'woocommerce_before_main_content', __NAMESPACE__ . '\\render_wrapper_open', 10 );
	add_action( 'woocommerce_after_main_content', __NAMESPACE__ . '\\render_wrapper_close', 10 );

	// Single H1 and description live inside patterns/wc-shop-header.php on archive templates.
	add_filter( 'woocommerce_show_page_title', '__return_false' );
	remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
	remove_action( 'woocommerce_archive_description', 'woocommerce_product_archive_description', 10 );

	// Breadcrumb structure matching .ad-breadcrumb.
	add_filter( 'woocommerce_breadcrumb_defaults', __NAMESPACE__ . '\\filter_breadcrumb_defaults' );

	// Catalog sorting labels (price, popularity, latest, relevance).
	add_filter( 'woocommerce_catalog_orderby', __NAMESPACE__ . '\\filter_catalog_orderby' );

	// Wrap result count + active reset control in a clean responsive summary bar (ordering moved into discovery toolbar).
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
	add_action( 'woocommerce_before_shop_loop', __NAMESPACE__ . '\\render_loop_controls_open', 15 );
	add_action( 'woocommerce_before_shop_loop', __NAMESPACE__ . '\\render_loop_reset_link', 32 );
	add_action( 'woocommerce_before_shop_loop', __NAMESPACE__ . '\\render_loop_controls_close', 35 );

	// Product loop card structure (valid HTML nesting, Stitch card top/meta/excerpt, explicit Lihat Detail & Add to Cart).
	remove_action( 'woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10 );
	remove_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
	remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
	remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 );

	add_action( 'woocommerce_before_shop_loop_item', __NAMESPACE__ . '\\render_card_media_open', 10 );
	add_action( 'woocommerce_before_shop_loop_item_title', __NAMESPACE__ . '\\render_card_media_close_and_body_open', 20 );
	add_action( 'woocommerce_shop_loop_item_title', __NAMESPACE__ . '\\render_card_top_open', 4 );
	add_action( 'woocommerce_shop_loop_item_title', __NAMESPACE__ . '\\render_card_badges', 5 );
	add_action( 'woocommerce_shop_loop_item_title', __NAMESPACE__ . '\\render_card_title', 10 );
	add_action( 'woocommerce_after_shop_loop_item_title', __NAMESPACE__ . '\\render_card_top_close', 12 );
	add_action( 'woocommerce_after_shop_loop_item_title', __NAMESPACE__ . '\\render_card_short_description', 15 );
	add_action( 'woocommerce_after_shop_loop_item_title', __NAMESPACE__ . '\\render_card_factual_meta', 18 );
	add_action( 'woocommerce_after_shop_loop_item', __NAMESPACE__ . '\\render_card_actions_open', 8 );
	add_action( 'woocommerce_after_shop_loop_item', __NAMESPACE__ . '\\render_card_actions_close', 20 );

	// Empty state on catalog / search / filter with zero products.
	remove_action( 'woocommerce_no_products_found', 'wc_no_products_found', 10 );
	add_action( 'woocommerce_no_products_found', __NAMESPACE__ . '\\render_empty_products_state', 10 );

	// Single product enhancements: factual digital specs, clean tab labels, and valid related products filtering.
	add_action( 'woocommerce_single_product_summary', __NAMESPACE__ . '\\render_single_product_badges', 4 );
	add_action( 'woocommerce_single_product_summary', __NAMESPACE__ . '\\render_single_digital_specs', 25 );
	add_filter( 'woocommerce_product_tabs', __NAMESPACE__ . '\\filter_product_tabs', 20 );
	add_filter( 'woocommerce_related_products', __NAMESPACE__ . '\\filter_valid_related_products', 20, 3 );
	add_filter( 'woocommerce_output_related_products_args', __NAMESPACE__ . '\\filter_related_products_args' );
	add_filter( 'woocommerce_product_related_products_heading', __NAMESPACE__ . '\\filter_related_products_heading' );

	// Ensure WordPress Site Editor & Template Loader recognize WooCommerce FSE templates for post type `product`.
	add_filter( 'default_template_types', __NAMESPACE__ . '\\register_woocommerce_template_types' );
	add_filter( 'get_block_templates', __NAMESPACE__ . '\\normalize_woocommerce_block_templates', 20, 3 );
	add_filter( 'get_block_template', __NAMESPACE__ . '\\normalize_single_block_template', 20, 3 );

	// Ensure product images always carry descriptive alt text.
	add_filter( 'wp_get_attachment_image_attributes', __NAMESPACE__ . '\\ensure_product_image_alt', 10, 2 );

	// AJAX cart badge refresh in header.
	add_filter( 'woocommerce_add_to_cart_fragments', __NAMESPACE__ . '\\refresh_header_cart_fragment' );

	// Load WooCommerce stylesheet on frontend.
	add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_styles', 25 );
}
add_action( 'after_setup_theme', __NAMESPACE__ . '\\bootstrap', 20 );

/**
 * Enqueue WooCommerce Design System overrides stylesheet.
 */
function enqueue_styles(): void {
	$theme_version = (string) wp_get_theme()->get( 'Version' );
	if ( '' === $theme_version ) {
		$theme_version = '1.0.0';
	}

	wp_enqueue_style(
		'archondigital-theme-woocommerce',
		get_theme_file_uri( 'assets/css/woocommerce.css' ),
		array( 'archondigital-theme-enhancements' ),
		$theme_version
	);
}

/**
 * Open main WooCommerce inner container.
 */
function render_wrapper_open(): void {
	echo '<div class="ad-wc-main-inner">';
}

/**
 * Close main WooCommerce inner container.
 */
function render_wrapper_close(): void {
	echo '</div>';
}

/**
 * Align WooCommerce breadcrumb markup with .ad-breadcrumb.
 *
 * @param array<string, mixed> $defaults Breadcrumb defaults.
 * @return array<string, mixed>
 */
function filter_breadcrumb_defaults( array $defaults ): array {
	$defaults['delimiter']   = ' <span aria-hidden="true">/</span> ';
	$defaults['wrap_before'] = '<nav class="ad-breadcrumb woocommerce-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'archondigital-theme' ) . '">';
	$defaults['wrap_after']  = '</nav>';
	$defaults['home']        = __( 'Beranda', 'archondigital-theme' );

	return $defaults;
}

/**
 * Provide clear Indonesian labels for catalog sorting including relevance on search.
 *
 * @param array<string, string> $options Default sorting options.
 * @return array<string, string>
 */
function filter_catalog_orderby( array $options ): array {
	$sorted = array();

	if ( is_search() ) {
		$sorted['relevance'] = __( 'Urutkan: Relevansi', 'archondigital-theme' );
	}

	$sorted['menu_order'] = __( 'Urutkan: Default Katalog', 'archondigital-theme' );
	$sorted['popularity'] = __( 'Urutkan: Popularitas', 'archondigital-theme' );
	$sorted['date']       = __( 'Urutkan: Terbaru', 'archondigital-theme' );
	$sorted['price']      = __( 'Harga: Rendah ke Tinggi', 'archondigital-theme' );
	$sorted['price-desc'] = __( 'Harga: Tinggi ke Rendah', 'archondigital-theme' );

	foreach ( $options as $key => $label ) {
		if ( ! isset( $sorted[ $key ] ) && 'rating' !== $key ) {
			$sorted[ $key ] = $label;
		}
	}

	return $sorted;
}

/**
 * Open loop result-count + reset summary bar.
 */
function render_loop_controls_open(): void {
	echo '<div class="ad-wc-loop-controls">';
}

/**
 * Render Reset Filter link inside loop summary bar when category, search, or sort is active.
 *
 * @param string $reset_url Optional explicit reset URL.
 */
function render_loop_reset_link( string $reset_url = '' ): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalog filter inspection.
	$has_cat = is_product_category() || is_product_tag() || ( isset( $_GET['product_cat'] ) && '' !== trim( (string) $_GET['product_cat'] ) );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalog search inspection.
	$has_search = is_search() || ( isset( $_GET['s'] ) && '' !== trim( (string) $_GET['s'] ) );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalog orderby inspection.
	$has_sort = isset( $_GET['orderby'] ) && '' !== trim( (string) $_GET['orderby'] ) && 'menu_order' !== sanitize_key( wp_unslash( (string) $_GET['orderby'] ) );

	if ( ! $has_cat && ! $has_search && ! $has_sort ) {
		return;
	}

	$target = '' !== $reset_url ? $reset_url : get_shop_url();
	echo '<a class="ad-wc-reset-link" href="' . esc_url( $target ) . '">' . esc_html__( 'Reset filter', 'archondigital-theme' ) . '</a>';
}

/**
 * Close loop result-count + reset summary bar.
 */
function render_loop_controls_close(): void {
	echo '</div>';
}

/**
 * Open product loop card media container and permalink.
 */
function render_card_media_open(): void {
	global $product;
	$link = $product instanceof \WC_Product ? $product->get_permalink() : get_permalink();
	echo '<div class="ad-wc-card-media">';
	echo '<a href="' . esc_url( (string) $link ) . '" class="woocommerce-LoopProduct-link ad-wc-card-media-link">';
}

/**
 * Close media container and open card body wrapper.
 */
function render_card_media_close_and_body_open(): void {
	echo '</a></div><div class="ad-wc-card-body">';
}

/**
 * Open card top header split (category/title left, price right).
 */
function render_card_top_open(): void {
	echo '<div class="ad-wc-card-top"><div class="ad-wc-card-head">';
}

/**
 * Render factual category label and optional admin-set version inside card header.
 */
function render_card_badges(): void {
	global $product;
	if ( ! $product instanceof \WC_Product ) {
		return;
	}

	$terms       = get_the_terms( $product->get_id(), 'product_cat' );
	$kicker_bits = array();

	if ( is_array( $terms ) && ! empty( $terms ) ) {
		foreach ( $terms as $term ) {
			if ( $term instanceof \WP_Term && 'uncategorized' !== $term->slug ) {
				$kicker_bits[] = $term->name;
				break;
			}
		}
	}

	$version = sanitize_text_field( (string) $product->get_meta( '_ad_product_version', true ) );
	if ( '' !== $version ) {
		$kicker_bits[] = $version;
	}

	if ( ! empty( $kicker_bits ) ) {
		echo '<span class="ad-wc-card-kicker ad-mono-meta">' . esc_html( implode( ' · ', $kicker_bits ) ) . '</span>';
	}
}

/**
 * Render linked product title inside card head and close .ad-wc-card-head before price.
 */
function render_card_title(): void {
	global $product;
	$link = $product instanceof \WC_Product ? $product->get_permalink() : get_permalink();
	echo '<h2 class="' . esc_attr( apply_filters( 'woocommerce_product_loop_title_classes', 'woocommerce-loop-product__title' ) ) . '">';
	echo '<a href="' . esc_url( (string) $link ) . '">' . esc_html( get_the_title() ) . '</a>';
	echo '</h2></div>';
}

/**
 * Close card top header split after WooCommerce price output.
 */
function render_card_top_close(): void {
	echo '</div>';
}

/**
 * Render concise WooCommerce product short description inside catalog cards.
 */
function render_card_short_description(): void {
	global $product;
	if ( ! $product instanceof \WC_Product ) {
		return;
	}

	$summary = trim( wp_strip_all_tags( (string) $product->get_short_description() ) );
	if ( '' === $summary ) {
		$summary = trim( wp_strip_all_tags( (string) $product->get_description() ) );
	}
	if ( '' === $summary ) {
		return;
	}

	echo '<p class="ad-wc-card-excerpt">' . esc_html( wp_trim_words( $summary, 20, '...' ) ) . '</p>';
}

/**
 * Render factual WooCommerce product metadata tags inside card body.
 */
function render_card_factual_meta(): void {
	global $product;
	if ( ! $product instanceof \WC_Product ) {
		return;
	}

	$meta_items = array();
	if ( $product->is_downloadable() ) {
		$meta_items[] = __( 'Unduhan Digital', 'archondigital-theme' );
	} elseif ( $product->is_virtual() ) {
		$meta_items[] = __( 'Produk Digital', 'archondigital-theme' );
	}

	if ( $product->is_type( 'variable' ) ) {
		$meta_items[] = __( 'Pilihan Lisensi', 'archondigital-theme' );
	}

	$compat = sanitize_text_field( (string) $product->get_meta( '_ad_product_compatibility', true ) );
	if ( '' !== $compat ) {
		$meta_items[] = $compat;
	}

	if ( empty( $meta_items ) ) {
		return;
	}

	echo '<div class="ad-wc-card-meta">';
	foreach ( $meta_items as $label ) {
		echo '<span class="ad-badge ad-badge-neutral">' . esc_html( $label ) . '</span>';
	}
	echo '</div>';
}

/**
 * Close .ad-wc-card-body and open Stitch-style card footer actions bar with "Lihat Detail" + Add to Cart.
 */
function render_card_actions_open(): void {
	global $product;
	$link = $product instanceof \WC_Product ? $product->get_permalink() : get_permalink();
	echo '</div><div class="ad-wc-card-actions">';
	echo '<a class="ad-btn ad-btn-outline-light ad-wc-detail-btn" href="' . esc_url( (string) $link ) . '">' . esc_html__( 'Lihat Detail', 'archondigital-theme' ) . '</a>';
}

/**
 * Close card actions footer container.
 */
function render_card_actions_close(): void {
	echo '</div>';
}

/**
 * Render clean empty state when no WooCommerce products match or exist yet.
 *
 * @param string $reset_url Optional explicit reset URL.
 */
function render_empty_products_state( string $reset_url = '' ): void {
	$shop_url = '' !== $reset_url ? $reset_url : get_shop_url();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalog empty-state check.
	$is_filtered = is_product_category() || is_product_tag() || is_search() || ( isset( $_GET['product_cat'] ) && '' !== trim( (string) $_GET['product_cat'] ) ) || ( isset( $_GET['s'] ) && '' !== trim( (string) $_GET['s'] ) );
	$icon_svg    = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' )
		? \ArchonDigital\Theme\get_icon_svg( 'search-off', 36 )
		: '';
	?>
	<div class="ad-wc-empty-state">
		<?php if ( '' !== $icon_svg ) : ?>
			<div class="ad-wc-empty-state__icon" aria-hidden="true"><?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></div>
		<?php endif; ?>
		<h2>
			<?php
			echo $is_filtered
				? esc_html__( 'Tidak Ada Produk yang Cocok', 'archondigital-theme' )
				: esc_html__( 'Belum Ada Produk Digital Tersedia', 'archondigital-theme' );
			?>
		</h2>
		<p>
			<?php
			echo $is_filtered
				? esc_html__( 'Coba ubah kata kunci pencarian atau pilih kategori produk lainnya untuk melihat katalog yang tersedia.', 'archondigital-theme' )
				: esc_html__( 'Saat ini belum ada produk digital yang dipublikasikan di katalog WooCommerce. Anda dapat melihat layanan pengembangan kami atau mengajukan Client Brief untuk solusi khusus.', 'archondigital-theme' );
			?>
		</p>
		<div class="ad-wc-empty-state__actions">
			<?php if ( $is_filtered ) : ?>
				<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html__( 'Tampilkan Semua Produk', 'archondigital-theme' ); ?></a>
			<?php else : ?>
				<a class="ad-btn ad-btn-primary" href="<?php echo esc_url( home_url( '/services/' ) ); ?>"><?php echo esc_html__( 'Jelajahi Layanan', 'archondigital-theme' ); ?></a>
				<a class="ad-btn ad-btn-outline-light" href="<?php echo esc_url( home_url( '/client-brief/' ) ); ?>"><?php echo esc_html__( 'Kirim Client Brief', 'archondigital-theme' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Render factual category & digital badges above Single Product H1 title.
 */
function render_single_product_badges(): void {
	global $product;
	if ( ! $product instanceof \WC_Product ) {
		return;
	}

	echo '<div class="ad-wc-single-badges">';

	$terms = get_the_terms( $product->get_id(), 'product_cat' );
	if ( is_array( $terms ) ) {
		foreach ( $terms as $term ) {
			if ( ! $term instanceof \WP_Term ) {
				continue;
			}
			$term_link = get_term_link( $term );
			if ( ! is_wp_error( $term_link ) ) {
				echo '<a class="ad-badge ad-badge-neutral" href="' . esc_url( $term_link ) . '">' . esc_html( $term->name ) . '</a>';
			}
		}
	}

	if ( $product->is_downloadable() ) {
		echo '<span class="ad-badge ad-badge-info">' . esc_html__( 'Unduhan Digital', 'archondigital-theme' ) . '</span>';
	} elseif ( $product->is_virtual() ) {
		echo '<span class="ad-badge ad-badge-info">' . esc_html__( 'Produk Digital', 'archondigital-theme' ) . '</span>';
	}

	if ( $product->is_type( 'variable' ) ) {
		echo '<span class="ad-badge ad-badge-neutral">' . esc_html__( 'Tersedia Pilihan Variasi / Lisensi', 'archondigital-theme' ) . '</span>';
	}

	echo '</div>';
}

/**
 * Render concise factual availability and digital delivery metadata inside the Purchase Card.
 */
function render_single_purchase_status(): void {
	global $product;
	$target_product = $product instanceof \WC_Product ? $product : ( function_exists( 'wc_get_product' ) ? wc_get_product( get_the_ID() ) : null );
	if ( ! $target_product instanceof \WC_Product ) {
		return;
	}

	$parts = array();

	if ( $target_product->is_on_backorder() ) {
		$parts[] = __( 'Tersedia (Backorder)', 'archondigital-theme' );
	} elseif ( $target_product->is_in_stock() ) {
		$parts[] = __( 'Tersedia', 'archondigital-theme' );
	} else {
		$parts[] = __( 'Stok Habis', 'archondigital-theme' );
	}

	if ( $target_product->is_downloadable() ) {
		$parts[] = __( 'Unduhan Digital', 'archondigital-theme' );
	} elseif ( $target_product->is_virtual() ) {
		$parts[] = __( 'Produk Digital', 'archondigital-theme' );
	}

	if ( $target_product->is_type( 'variable' ) ) {
		$parts[] = __( 'Pilihan Variasi / Lisensi', 'archondigital-theme' );
	}

	$version = sanitize_text_field( (string) $target_product->get_meta( '_ad_product_version', true ) );
	if ( '' !== $version ) {
		/* translators: %s: product version string */
		$parts[] = sprintf( __( 'Versi %s', 'archondigital-theme' ), $version );
	}

	if ( empty( $parts ) ) {
		return;
	}

	echo '<div class="ad-wc-purchase-status">';
	foreach ( $parts as $index => $label ) {
		if ( $index > 0 ) {
			echo '<span class="ad-wc-sep" aria-hidden="true">·</span>';
		}
		echo '<span>' . esc_html( $label ) . '</span>';
	}
	echo '</div>';
}

/**
 * Render administrator-entered Digital Product & Compatibility information on Single Product.
 * Never exposes private downloadable file URLs before authorized WooCommerce purchase.
 */
function render_single_digital_specs(): void {
	static $rendered_for_ids = array();

	global $product;
	$target_product = $product instanceof \WC_Product ? $product : ( function_exists( 'wc_get_product' ) ? wc_get_product( get_the_ID() ) : null );
	if ( ! $target_product instanceof \WC_Product ) {
		return;
	}

	$product_id = $target_product->get_id();
	if ( isset( $rendered_for_ids[ $product_id ] ) ) {
		return;
	}

	$meta = array(
		'version'       => sanitize_text_field( (string) $target_product->get_meta( '_ad_product_version', true ) ),
		'compatibility' => sanitize_text_field( (string) $target_product->get_meta( '_ad_product_compatibility', true ) ),
		'file_format'   => sanitize_text_field( (string) $target_product->get_meta( '_ad_product_file_format', true ) ),
		'license_note'  => sanitize_textarea_field( (string) $target_product->get_meta( '_ad_product_license_note', true ) ),
		'demo_url'      => esc_url_raw( (string) $target_product->get_meta( '_ad_product_demo_url', true ), array( 'http', 'https' ) ),
	);

	$variation_summary = '';
	if ( $target_product->is_type( 'variable' ) ) {
		$variation_attrs = $target_product->get_variation_attributes();
		if ( is_array( $variation_attrs ) && ! empty( $variation_attrs ) ) {
			$attr_parts = array();
			foreach ( $variation_attrs as $attr_name => $options ) {
				if ( is_array( $options ) && ! empty( $options ) ) {
					$label        = wc_attribute_label( (string) $attr_name, $target_product );
					$attr_parts[] = $label . ': ' . implode( ', ', array_map( 'strval', $options ) );
				}
			}
			$variation_summary = implode( ' · ', $attr_parts );
		}
	}

	$is_digital = $target_product->is_downloadable() || $target_product->is_virtual();
	$has_meta   = '' !== implode( '', $meta ) || '' !== $variation_summary;

	if ( ! $is_digital && ! $has_meta ) {
		return;
	}

	$download_policy = '';
	if ( $target_product->is_downloadable() ) {
		$limit  = (int) $target_product->get_download_limit();
		$expiry = (int) $target_product->get_download_expiry();
		$policy = array();
		if ( $limit > 0 ) {
			/* translators: %d: maximum download count */
			$policy[] = sprintf( __( 'Maks. %d unduhan', 'archondigital-theme' ), $limit );
		}
		if ( $expiry > 0 ) {
			/* translators: %d: download expiry in days */
			$policy[] = sprintf( __( 'Berlaku %d hari', 'archondigital-theme' ), $expiry );
		}
		$download_policy = implode( ' · ', $policy );
	}

	$rendered_for_ids[ $product_id ] = true;
	?>
	<aside class="ad-wc-digital-specs" aria-label="<?php echo esc_attr__( 'Spesifikasi & Lisensi Produk', 'archondigital-theme' ); ?>">
		<h2 class="ad-wc-digital-specs__title"><?php echo esc_html__( 'Spesifikasi & Lisensi', 'archondigital-theme' ); ?></h2>
		<dl class="ad-wc-digital-specs__list">
			<?php if ( $is_digital ) : ?>
				<div class="ad-wc-digital-specs__row">
					<dt><?php echo esc_html__( 'Pengiriman', 'archondigital-theme' ); ?></dt>
					<dd>
						<?php
						echo $target_product->is_downloadable()
							? esc_html__( 'File digital tersedia di menu Akun -> Downloads setelah pesanan selesai.', 'archondigital-theme' )
							: esc_html__( 'Produk digital (tanpa pengiriman fisik).', 'archondigital-theme' );
						?>
					</dd>
				</div>
			<?php endif; ?>

			<?php if ( '' !== $download_policy ) : ?>
				<div class="ad-wc-digital-specs__row">
					<dt><?php echo esc_html__( 'Akses Unduhan', 'archondigital-theme' ); ?></dt>
					<dd><?php echo esc_html( $download_policy ); ?></dd>
				</div>
			<?php endif; ?>

			<?php if ( '' !== $variation_summary ) : ?>
				<div class="ad-wc-digital-specs__row">
					<dt><?php echo esc_html__( 'Pilihan Variasi', 'archondigital-theme' ); ?></dt>
					<dd><?php echo esc_html( $variation_summary ); ?></dd>
				</div>
			<?php endif; ?>

			<?php if ( '' !== $meta['version'] ) : ?>
				<div class="ad-wc-digital-specs__row">
					<dt><?php echo esc_html__( 'Versi', 'archondigital-theme' ); ?></dt>
					<dd class="ad-mono-meta"><?php echo esc_html( $meta['version'] ); ?></dd>
				</div>
			<?php endif; ?>

			<?php if ( '' !== $meta['compatibility'] ) : ?>
				<div class="ad-wc-digital-specs__row">
					<dt><?php echo esc_html__( 'Kompatibilitas', 'archondigital-theme' ); ?></dt>
					<dd><?php echo esc_html( $meta['compatibility'] ); ?></dd>
				</div>
			<?php endif; ?>

			<?php if ( '' !== $meta['file_format'] ) : ?>
				<div class="ad-wc-digital-specs__row">
					<dt><?php echo esc_html__( 'Format Paket', 'archondigital-theme' ); ?></dt>
					<dd><?php echo esc_html( $meta['file_format'] ); ?></dd>
				</div>
			<?php endif; ?>

			<?php if ( '' !== $meta['license_note'] ) : ?>
				<div class="ad-wc-digital-specs__row">
					<dt><?php echo esc_html__( 'Ketentuan Lisensi', 'archondigital-theme' ); ?></dt>
					<dd><?php echo esc_html( $meta['license_note'] ); ?></dd>
				</div>
			<?php endif; ?>

			<?php if ( '' !== $meta['demo_url'] ) : ?>
				<div class="ad-wc-digital-specs__row">
					<dt><?php echo esc_html__( 'Pratinjau / Dokumen', 'archondigital-theme' ); ?></dt>
					<dd><a href="<?php echo esc_url( $meta['demo_url'] ); ?>" rel="noopener noreferrer"><?php echo esc_html__( 'Lihat Pratinjau Resmi', 'archondigital-theme' ); ?></a></dd>
				</div>
			<?php endif; ?>
		</dl>
	</aside>
	<?php
}

/**
 * Polish Single Product tab titles and conditionally display FAQ tab only when FAQ metadata exists.
 *
 * @param array<string, array<string, mixed>> $tabs Product tabs configuration.
 * @return array<string, array<string, mixed>>
 */
function filter_product_tabs( array $tabs ): array {
	if ( isset( $tabs['description']['title'] ) ) {
		$tabs['description']['title'] = __( 'Deskripsi', 'archondigital-theme' );
	}

	if ( isset( $tabs['additional_information']['title'] ) ) {
		$tabs['additional_information']['title'] = __( 'Spesifikasi', 'archondigital-theme' );
	}

	global $product;
	$target_product = $product instanceof \WC_Product ? $product : ( function_exists( 'wc_get_product' ) ? wc_get_product( get_the_ID() ) : null );
	if ( $target_product instanceof \WC_Product ) {
		$faq_content = trim( (string) $target_product->get_meta( '_ad_product_faq', true ) );
		if ( '' !== $faq_content ) {
			$tabs['ad_faq'] = array(
				'title'    => __( 'FAQ', 'archondigital-theme' ),
				'priority' => 25,
				'callback' => static function () use ( $faq_content ): void {
					echo '<div class="ad-wc-faq-content">' . wp_kses_post( wpautop( $faq_content ) ) . '</div>';
				},
			);
		}
	}

	return $tabs;
}

/**
 * Exclude unpublished or untitled (/product/no-title/) products from Related Products.
 *
 * @param int[]                $related_ids Candidate related product IDs.
 * @param int                  $product_id  Current product ID.
 * @param array<string, mixed> $args        Query args.
 * @return int[]
 */
function filter_valid_related_products( array $related_ids, int $product_id, array $args ): array {
	return array_values(
		array_filter(
			$related_ids,
			static function ( $candidate_id ): bool {
				$id = absint( $candidate_id );
				if ( $id <= 0 || 'publish' !== get_post_status( $id ) ) {
					return false;
				}
				$title = trim( (string) get_post_field( 'post_title', $id ) );
				$slug  = (string) get_post_field( 'post_name', $id );
				return '' !== $title && 'no-title' !== $slug;
			}
		)
	);
}

/**
 * Align related products section heading with ArchonDigital copy.
 */
function filter_related_products_heading(): string {
	return __( 'Produk Digital Terkait', 'archondigital-theme' );
}

/**
 * Align related products grid to 3 columns matching Design System.
 *
 * @param array<string, mixed> $args Related products args.
 * @return array<string, mixed>
 */
function filter_related_products_args( array $args ): array {
	$args['posts_per_page'] = 3;
	$args['columns']        = 3;

	return $args;
}

/**
 * Ensure product thumbnail images always have meaningful alt text.
 *
 * @param array<string, string> $attr       Image attributes.
 * @param \WP_Post              $attachment Attachment post.
 * @return array<string, string>
 */
function ensure_product_image_alt( array $attr, \WP_Post $attachment ): array {
	if ( isset( $attr['alt'] ) && '' !== trim( $attr['alt'] ) ) {
		return $attr;
	}

	if ( 'product' === get_post_type() || ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) ) {
		$title = get_the_title();
		$attr['alt'] = '' !== $title ? $title : $attachment->post_title;
	}

	return $attr;
}

/**
 * Resolve public Shop / Products URL safely.
 */
function get_shop_url(): string {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$shop_id = wc_get_page_id( 'shop' );
		if ( $shop_id > 0 && 'publish' === get_post_status( $shop_id ) ) {
			$permalink = wc_get_page_permalink( 'shop' );
			if ( is_string( $permalink ) && '' !== $permalink ) {
				return $permalink;
			}
		}
	}

	$products_page = get_page_by_path( 'products' );
	if ( $products_page instanceof \WP_Post && 'publish' === $products_page->post_status ) {
		return (string) get_permalink( $products_page );
	}

	return home_url( '/products/' );
}

/**
 * Render Store Header / Cinematic Dark Hero matching Stitch code(8).html with single H1 and hero search.
 *
 * @param string $mode 'archive' (WooCommerce archive/search) or 'page' (/products/ page template).
 */
function render_shop_header( string $mode = 'archive' ): void {
	$is_wc_active = is_active();

	$eyebrow = __( 'DIGITAL PRODUCTS / ARCHONDIGITAL STORE', 'archondigital-theme' );
	$title   = __( 'Digital Products Built for Better Websites.', 'archondigital-theme' );
	$desc    = __( 'Temukan WordPress theme, plugin, template, dan solusi digital yang dirancang untuk membantu membangun website secara lebih profesional.', 'archondigital-theme' );

	if ( $is_wc_active && 'archive' === $mode ) {
		if ( is_product_category() ) {
			$eyebrow = __( 'KATEGORI PRODUK / ARCHONDIGITAL STORE', 'archondigital-theme' );
			$wc_t    = trim( (string) woocommerce_page_title( false ) );
			if ( '' !== $wc_t ) {
				$title = $wc_t;
			}
		} elseif ( is_product_tag() ) {
			$eyebrow = __( 'TAG PRODUK / ARCHONDIGITAL STORE', 'archondigital-theme' );
			$wc_t    = trim( (string) woocommerce_page_title( false ) );
			if ( '' !== $wc_t ) {
				$title = $wc_t;
			}
		} elseif ( is_search() ) {
			$eyebrow = __( 'PENCARIAN KATALOG / ARCHONDIGITAL STORE', 'archondigital-theme' );
			$wc_t    = trim( (string) woocommerce_page_title( false ) );
			if ( '' !== $wc_t ) {
				$title = $wc_t;
			}
		}

		if ( is_product_category() || is_product_tag() ) {
			ob_start();
			woocommerce_taxonomy_archive_description();
			$wc_desc = trim( (string) ob_get_clean() );
			if ( '' !== $wc_desc ) {
				$desc = wp_strip_all_tags( $wc_desc );
			}
		}
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalog filter inspection.
	$active_cat_slug = isset( $_GET['product_cat'] ) ? sanitize_title( wp_unslash( (string) $_GET['product_cat'] ) ) : '';
	if ( '' === $active_cat_slug && $is_wc_active && is_tax( 'product_cat' ) ) {
		$queried = get_queried_object();
		if ( $queried instanceof \WP_Term ) {
			$active_cat_slug = $queried->slug;
		}
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalog search inspection.
	$search_query = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalog sort inspection.
	$orderby_val  = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( (string) $_GET['orderby'] ) ) : '';

	$search_action = 'page' === $mode ? get_permalink() : home_url( '/' );
	if ( ! is_string( $search_action ) || '' === $search_action ) {
		$search_action = home_url( '/' );
	}

	$published_count = 0;
	if ( $is_wc_active ) {
		$counts          = wp_count_posts( 'product' );
		$published_count = isset( $counts->publish ) ? (int) $counts->publish : 0;
	}

	$search_icon = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' )
		? \ArchonDigital\Theme\get_icon_svg( 'search', 20 )
		: '';
	?>
	<section class="ad-cinematic-band ad-tech-grid-bg ad-wc-store-hero">
		<div class="ad-container-wide">
			<?php if ( $is_wc_active && 'archive' === $mode && ( is_product_category() || is_product_tag() || is_search() ) ) : ?>
				<div class="ad-breadcrumb ad-breadcrumb--dark">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-theme' ); ?></a>
					<span aria-hidden="true">/</span>
					<a href="<?php echo esc_url( get_shop_url() ); ?>"><?php echo esc_html__( 'Produk Digital', 'archondigital-theme' ); ?></a>
					<span aria-hidden="true">/</span>
					<span><?php echo esc_html( $title ); ?></span>
				</div>
			<?php endif; ?>

			<div class="ad-wc-store-hero__grid">
				<div class="ad-wc-store-hero__main">
					<div class="ad-hero-eyebrow-row">
						<span class="ad-status-dot" aria-hidden="true"></span>
						<span class="ad-mono-eyebrow"><?php echo esc_html( $eyebrow ); ?></span>
					</div>

					<h1 class="ad-wc-store-hero__title"><?php echo esc_html( $title ); ?></h1>

					<p class="ad-wc-store-hero__desc"><?php echo esc_html( $desc ); ?></p>

					<form role="search" method="get" class="ad-hero-search-form" action="<?php echo esc_url( $search_action ); ?>">
						<?php if ( 'archive' === $mode ) : ?>
							<input type="hidden" name="post_type" value="product" />
						<?php endif; ?>
						<?php if ( '' !== $active_cat_slug && 'uncategorized' !== $active_cat_slug ) : ?>
							<input type="hidden" name="product_cat" value="<?php echo esc_attr( $active_cat_slug ); ?>" />
						<?php endif; ?>
						<?php if ( '' !== $orderby_val ) : ?>
							<input type="hidden" name="orderby" value="<?php echo esc_attr( $orderby_val ); ?>" />
						<?php endif; ?>

						<label for="ad-wc-hero-search" class="screen-reader-text"><?php echo esc_html__( 'Cari tema, plugin, template, dan produk digital WordPress', 'archondigital-theme' ); ?></label>
						<div class="ad-hero-search-box">
							<span class="ad-hero-search-box__icon" aria-hidden="true"><?php echo $search_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></span>
							<input
								id="ad-wc-hero-search"
								type="search"
								class="ad-hero-search-box__input"
								name="s"
								value="<?php echo esc_attr( $search_query ); ?>"
								placeholder="<?php echo esc_attr__( 'Cari WordPress theme, plugin, template...', 'archondigital-theme' ); ?>"
							/>
							<button type="submit" class="ad-hero-search-box__submit"><?php echo esc_html__( 'Cari Katalog', 'archondigital-theme' ); ?></button>
						</div>
					</form>
				</div>

				<div class="ad-wc-store-hero__aside">
					<div class="ad-catalog-status-card">
						<div class="ad-catalog-status-card__head">
							<span class="ad-mono-meta-dark">ARCHON // CATALOG</span>
							<span class="ad-catalog-status-card__badge">
								<span class="ad-status-dot ad-status-dot--sm" aria-hidden="true"></span>
								<?php
								echo $published_count > 0
									/* translators: %d: count of published digital products */
									? esc_html( sprintf( __( '%d TERSEDIA', 'archondigital-theme' ), $published_count ) )
									: esc_html__( 'KATALOG RESMI', 'archondigital-theme' );
								?>
							</span>
						</div>
						<div class="ad-catalog-status-card__body">
							<strong class="ad-catalog-status-card__title"><?php echo esc_html__( 'Pengiriman Digital Otomatis', 'archondigital-theme' ); ?></strong>
							<p class="ad-catalog-status-card__copy"><?php echo esc_html__( 'Produk WordPress dan WooCommerce terverifikasi dengan akses unduhan resmi melalui Client Portal.', 'archondigital-theme' ); ?></p>
						</div>
						<div class="ad-catalog-status-card__tags">
							<span class="ad-dark-tag">WordPress</span>
							<span class="ad-dark-tag">WooCommerce</span>
							<span class="ad-dark-tag"><?php echo esc_html__( 'Unduhan Instan', 'archondigital-theme' ); ?></span>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>
	<?php
}

/**
 * Render real WooCommerce category filter chips, keyword filter, and sort selector inside a white discovery bar.
 *
 * @param string $mode 'archive' (links to product_cat archives) or 'page' (filters ?product_cat= on /products/).
 */
function render_shop_toolbar( string $mode = 'archive' ): void {
	if ( ! is_active() ) {
		return;
	}

	$shop_url = 'page' === $mode ? get_permalink() : get_shop_url();
	if ( ! is_string( $shop_url ) || '' === $shop_url ) {
		$shop_url = get_shop_url();
	}

	$categories = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
		)
	);

	$active_cat_slug = '';
	if ( is_tax( 'product_cat' ) ) {
		$queried = get_queried_object();
		if ( $queried instanceof \WP_Term ) {
			$active_cat_slug = $queried->slug;
		}
	} elseif ( isset( $_GET['product_cat'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_cat_slug = sanitize_title( wp_unslash( (string) $_GET['product_cat'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalog search inspection.
	$search_query = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalog ordering inspection.
	$current_orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( (string) $_GET['orderby'] ) ) : 'menu_order';

	$all_products_url = $shop_url;
	if ( '' !== $current_orderby && 'menu_order' !== $current_orderby ) {
		$all_products_url = add_query_arg( 'orderby', $current_orderby, $all_products_url );
	}

	$search_action = 'page' === $mode ? $shop_url : home_url( '/' );
	$sort_action   = 'page' === $mode
		? $shop_url
		: ( '' !== $search_query
			? home_url( '/' )
			: ( is_tax( 'product_cat' ) && '' !== $active_cat_slug ? (string) get_term_link( $active_cat_slug, 'product_cat' ) : $shop_url ) );
	if ( ! is_string( $sort_action ) || '' === $sort_action ) {
		$sort_action = $shop_url;
	}

	$sort_options = filter_catalog_orderby( array() );
	if ( '' !== $search_query && ! isset( $sort_options['relevance'] ) ) {
		$sort_options = array_merge(
			array( 'relevance' => __( 'Urutkan: Relevansi', 'archondigital-theme' ) ),
			$sort_options
		);
	}
	if ( ! isset( $sort_options[ $current_orderby ] ) ) {
		$current_orderby = 'menu_order';
	}

	$search_icon = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' )
		? \ArchonDigital\Theme\get_icon_svg( 'search', 18 )
		: '';
	?>
	<section class="ad-discovery-bar" aria-label="<?php echo esc_attr__( 'Kontrol filter dan pengurutan katalog produk', 'archondigital-theme' ); ?>">
		<div class="ad-container-wide">
			<div class="ad-wc-toolbar">
				<nav class="ad-filter-bar" aria-label="<?php echo esc_attr__( 'Filter kategori produk', 'archondigital-theme' ); ?>">
					<a
						class="ad-filter-btn"
						href="<?php echo esc_url( $all_products_url ); ?>"
						aria-current="<?php echo esc_attr( '' === $active_cat_slug ? 'true' : 'false' ); ?>"
						<?php echo '' === $active_cat_slug ? 'aria-pressed="true"' : 'aria-pressed="false"'; ?>
					><?php echo esc_html__( 'Semua Produk', 'archondigital-theme' ); ?></a>

					<?php
					if ( is_array( $categories ) ) :
						foreach ( $categories as $term ) :
							if ( ! $term instanceof \WP_Term || 'uncategorized' === $term->slug ) {
								continue;
							}
							$term_url = 'page' === $mode
								? add_query_arg( 'product_cat', $term->slug, $shop_url )
								: get_term_link( $term );
							if ( is_wp_error( $term_url ) ) {
								continue;
							}
							if ( '' !== $current_orderby && 'menu_order' !== $current_orderby ) {
								$term_url = add_query_arg( 'orderby', $current_orderby, (string) $term_url );
							}
							if ( '' !== $search_query && 'page' === $mode ) {
								$term_url = add_query_arg( 's', $search_query, (string) $term_url );
							}
							$is_current = $active_cat_slug === $term->slug;
							?>
							<a
								class="ad-filter-btn"
								href="<?php echo esc_url( (string) $term_url ); ?>"
								aria-current="<?php echo esc_attr( $is_current ? 'true' : 'false' ); ?>"
								<?php echo $is_current ? 'aria-pressed="true"' : 'aria-pressed="false"'; ?>
							><?php echo esc_html( $term->name ); ?></a>
							<?php
						endforeach;
					endif;
					?>
				</nav>

				<div class="ad-wc-toolbar__controls">
					<form role="search" method="get" class="ad-wc-search-form" action="<?php echo esc_url( $search_action ); ?>">
						<?php if ( 'archive' === $mode ) : ?>
							<input type="hidden" name="post_type" value="product" />
						<?php endif; ?>
						<?php if ( '' !== $active_cat_slug && 'uncategorized' !== $active_cat_slug ) : ?>
							<input type="hidden" name="product_cat" value="<?php echo esc_attr( $active_cat_slug ); ?>" />
						<?php endif; ?>
						<?php if ( '' !== $current_orderby && 'menu_order' !== $current_orderby ) : ?>
							<input type="hidden" name="orderby" value="<?php echo esc_attr( $current_orderby ); ?>" />
						<?php endif; ?>
						<label for="ad-wc-product-search" class="screen-reader-text"><?php echo esc_html__( 'Filter produk berdasarkan kata kunci', 'archondigital-theme' ); ?></label>
						<div class="ad-toolbar-search-input-wrap">
							<span class="ad-toolbar-search-input-wrap__icon" aria-hidden="true"><?php echo $search_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></span>
							<input
								id="ad-wc-product-search"
								type="search"
								class="ad-toolbar-search-input"
								name="s"
								value="<?php echo esc_attr( $search_query ); ?>"
								placeholder="<?php echo esc_attr__( 'Filter katalog...', 'archondigital-theme' ); ?>"
							/>
						</div>
					</form>

					<form method="get" class="woocommerce-ordering ad-toolbar-sort-form" action="<?php echo esc_url( $sort_action ); ?>">
						<?php if ( 'archive' === $mode && '' !== $search_query ) : ?>
							<input type="hidden" name="post_type" value="product" />
						<?php endif; ?>
						<?php if ( '' !== $search_query ) : ?>
							<input type="hidden" name="s" value="<?php echo esc_attr( $search_query ); ?>" />
						<?php endif; ?>
						<?php if ( 'page' === $mode && '' !== $active_cat_slug && 'uncategorized' !== $active_cat_slug ) : ?>
							<input type="hidden" name="product_cat" value="<?php echo esc_attr( $active_cat_slug ); ?>" />
						<?php endif; ?>
						<label for="ad-wc-orderby" class="ad-toolbar-sort-label">
							<span class="ad-toolbar-sort-label__text"><?php echo esc_html__( 'Urutkan', 'archondigital-theme' ); ?></span>
							<select
								id="ad-wc-orderby"
								name="orderby"
								class="orderby ad-select ad-toolbar-sort-select"
								data-ad-auto-submit="true"
								aria-label="<?php echo esc_attr__( 'Urutkan produk', 'archondigital-theme' ); ?>"
							>
								<?php foreach ( $sort_options as $id => $label ) : ?>
									<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $current_orderby, $id ); ?>>
										<?php echo esc_html( $label ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</label>
						<noscript>
							<button type="submit" class="ad-btn ad-btn-outline-light"><?php echo esc_html__( 'Terapkan', 'archondigital-theme' ); ?></button>
						</noscript>
					</form>
				</div>
			</div>
		</div>
	</section>
	<?php
}

/**
 * Render Technical Assurance 3-column dark band above the global site footer on catalog pages.
 */
function render_store_assurance_band(): void {
	$bolt_icon     = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'bolt', 22 ) : '';
	$code_icon     = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'code', 22 ) : '';
	$verified_icon = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'verified', 22 ) : '';
	?>
	<section class="ad-store-assurance-band" aria-label="<?php echo esc_attr__( 'Jaminan teknis produk digital', 'archondigital-theme' ); ?>">
		<div class="ad-container-wide">
			<div class="ad-store-assurance-grid">
				<div class="ad-store-assurance-item">
					<span class="ad-store-assurance-item__icon" aria-hidden="true"><?php echo $bolt_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></span>
					<div>
						<h2 class="ad-store-assurance-item__title"><?php echo esc_html__( 'Pengiriman Digital Instan', 'archondigital-theme' ); ?></h2>
						<p class="ad-store-assurance-item__desc"><?php echo esc_html__( 'Akses langsung ke arsip produk, riwayat pesanan, dan halaman unduhan setelah pembayaran terkonfirmasi.', 'archondigital-theme' ); ?></p>
					</div>
				</div>
				<div class="ad-store-assurance-item">
					<span class="ad-store-assurance-item__icon" aria-hidden="true"><?php echo $code_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></span>
					<div>
						<h2 class="ad-store-assurance-item__title"><?php echo esc_html__( 'Standar Rekayasa Bersih', 'archondigital-theme' ); ?></h2>
						<p class="ad-store-assurance-item__desc"><?php echo esc_html__( 'Dikembangkan mengikuti standar arsitektur WordPress dan WooCommerce yang modular, ringan, dan siap produksi.', 'archondigital-theme' ); ?></p>
					</div>
				</div>
				<div class="ad-store-assurance-item">
					<span class="ad-store-assurance-item__icon" aria-hidden="true"><?php echo $verified_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></span>
					<div>
						<h2 class="ad-store-assurance-item__title"><?php echo esc_html__( 'Dokumentasi & Dukungan Teknis', 'archondigital-theme' ); ?></h2>
						<p class="ad-store-assurance-item__desc"><?php echo esc_html__( 'Panduan penggunaan yang jelas, transparansi pembaruan, serta dukungan melalui Client Portal resmi.', 'archondigital-theme' ); ?></p>
					</div>
				</div>
			</div>
		</div>
	</section>
	<?php
}

/**
 * Render compact Cart icon + live item count badge for the theme header utility area.
 */
function render_header_cart_link(): string {
	if ( ! is_active() || ! function_exists( 'wc_get_cart_url' ) ) {
		return '';
	}

	$count     = function_exists( 'WC' ) && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
	$cart_url  = wc_get_cart_url();
	$is_cart   = function_exists( 'is_cart' ) && is_cart();
	$classes   = array( 'ad-header-cart' );
	if ( $is_cart ) {
		$classes[] = 'is-active';
	}
	if ( 0 === $count ) {
		$classes[] = 'is-empty';
	}

	ob_start();
	?>
	<a
		class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
		href="<?php echo esc_url( $cart_url ); ?>"
		aria-label="<?php echo esc_attr( sprintf( /* translators: %d: cart item count */ __( 'Keranjang belanja (%d item)', 'archondigital-theme' ), $count ) ); ?>"
		<?php echo $is_cart ? ' aria-current="page"' : ''; ?>
	>
		<svg class="ad-header-cart__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
			<circle cx="9" cy="21" r="1"></circle>
			<circle cx="20" cy="21" r="1"></circle>
			<path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
		</svg>
		<span class="ad-header-cart__label screen-reader-text"><?php echo esc_html__( 'Keranjang', 'archondigital-theme' ); ?></span>
		<span class="ad-header-cart__count ad-tabular" aria-hidden="true"><?php echo esc_html( (string) $count ); ?></span>
	</a>
	<?php
	return (string) ob_get_clean();
}

/**
 * Refresh header cart link via WooCommerce AJAX cart fragments.
 *
 * @param array<string, string> $fragments Cart fragments.
 * @return array<string, string>
 */
function refresh_header_cart_fragment( array $fragments ): array {
	$markup = render_header_cart_link();
	if ( '' !== $markup ) {
		$fragments['a.ad-header-cart'] = $markup;
	}

	return $fragments;
}

/**
 * Register WooCommerce hierarchy template slugs in WordPress default template types
 * so Site Editor recognizes them with proper labels instead of generic fallback names.
 *
 * @param array<string, array<string, string>> $types Default template types.
 * @return array<string, array<string, string>>
 */
function register_woocommerce_template_types( array $types ): array {
	$types['single-product'] = array(
		'title'       => _x( 'Single Product', 'Template name', 'archondigital-theme' ),
		'description' => __( 'Menampilkan halaman detail satu produk digital WooCommerce.', 'archondigital-theme' ),
	);
	$types['archive-product'] = array(
		'title'       => _x( 'Product Catalog', 'Template name', 'archondigital-theme' ),
		'description' => __( 'Menampilkan halaman arsip katalog produk WooCommerce.', 'archondigital-theme' ),
	);
	$types['taxonomy-product_cat'] = array(
		'title'       => _x( 'Products by Category', 'Template name', 'archondigital-theme' ),
		'description' => __( 'Menampilkan produk berdasarkan kategori WooCommerce.', 'archondigital-theme' ),
	);
	$types['taxonomy-product_tag'] = array(
		'title'       => _x( 'Products by Tag', 'Template name', 'archondigital-theme' ),
		'description' => __( 'Menampilkan produk berdasarkan tag WooCommerce.', 'archondigital-theme' ),
	);
	$types['product-search-results'] = array(
		'title'       => _x( 'Product Search Results', 'Template name', 'archondigital-theme' ),
		'description' => __( 'Menampilkan hasil pencarian produk WooCommerce.', 'archondigital-theme' ),
	);

	return $types;
}

/**
 * Ensure WooCommerce block templates exposed by the theme carry post_types = ['product']
 * and proper Site Editor metadata so WordPress treats `single-product` as a product template.
 *
 * @param \WP_Block_Template[] $query_result Array of block template objects.
 * @param array<string, mixed> $query        Template query arguments.
 * @param string               $template_type Template type ('wp_template' or 'wp_template_part').
 * @return \WP_Block_Template[]
 */
function normalize_woocommerce_block_templates( array $query_result, array $query, string $template_type ): array {
	if ( 'wp_template' !== $template_type ) {
		return $query_result;
	}

	foreach ( $query_result as $template ) {
		if ( $template instanceof \WP_Block_Template ) {
			apply_woocommerce_template_metadata( $template );
		}
	}

	return $query_result;
}

/**
 * Normalize a single resolved block template object for WooCommerce templates.
 *
 * @param \WP_Block_Template|null $block_template Resolved block template.
 * @param string                  $id             Template ID.
 * @param string                  $template_type  Template type.
 * @return \WP_Block_Template|null
 */
function normalize_single_block_template( ?\WP_Block_Template $block_template, string $id, string $template_type ): ?\WP_Block_Template {
	if ( 'wp_template' !== $template_type || ! $block_template instanceof \WP_Block_Template ) {
		return $block_template;
	}

	apply_woocommerce_template_metadata( $block_template );

	return $block_template;
}

/**
 * Apply canonical WooCommerce template metadata (title, description, post_types, is_custom).
 *
 * @param \WP_Block_Template $template Block template instance.
 */
function apply_woocommerce_template_metadata( \WP_Block_Template $template ): void {
	if ( 'single-product' === $template->slug ) {
		$template->title       = __( 'Single Product', 'archondigital-theme' );
		$template->description = __( 'Menampilkan detail produk digital WooCommerce.', 'archondigital-theme' );
		$template->post_types  = array( 'product' );
		$template->is_custom   = false;
	} elseif ( in_array( $template->slug, array( 'archive-product', 'taxonomy-product_cat', 'taxonomy-product_tag', 'product-search-results' ), true ) ) {
		$template->post_types = array( 'product' );
		$template->is_custom  = false;
	}
}
