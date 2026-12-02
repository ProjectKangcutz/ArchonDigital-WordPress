<?php
/**
 * ArchonDigital Theme functions and definitions.
 *
 * @package ArchonDigital\Theme
 */

declare( strict_types=1 );

namespace ArchonDigital\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Set up theme defaults and register support for WordPress features.
 */
function setup_theme(): void {
	load_theme_textdomain(
		'archondigital-theme',
		get_template_directory() . '/languages'
	);

	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'align-wide' );

	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 600,
			'single_image_width'    => 900,
			'product_grid'          => array(
				'default_rows'    => 3,
				'min_rows'        => 1,
				'default_columns' => 3,
				'min_columns'     => 1,
				'max_columns'     => 4,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	add_image_size( 'archondigital-card', 800, 600, true );
	add_image_size( 'archondigital-hero', 1280, 720, true );

	add_editor_style(
		array(
			'assets/css/theme.css',
			get_google_fonts_url(),
		)
	);
}
add_action( 'after_setup_theme', __NAMESPACE__ . '\\setup_theme' );

require_once get_template_directory() . '/inc/woocommerce.php';

/**
 * Load only core block styles used on the current page for better performance.
 */
add_filter( 'should_load_separate_core_block_assets', '__return_true' );

/**
 * Build Google Fonts stylesheet URL for Manrope, Inter, and JetBrains Mono.
 *
 * @return string Escaped font URL.
 */
function get_google_fonts_url(): string {
	return esc_url_raw(
		'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600;700&family=Manrope:wght@600;700;800&display=swap'
	);
}

/**
 * Enqueue frontend theme styles and progressive enhancement scripts.
 */
function enqueue_assets(): void {
	$theme_version = (string) wp_get_theme()->get( 'Version' );
	if ( '' === $theme_version ) {
		$theme_version = '1.0.0';
	}

	wp_enqueue_style(
		'archondigital-google-fonts',
		get_google_fonts_url(),
		array(),
		null
	);

	wp_enqueue_style(
		'archondigital-theme-style',
		get_stylesheet_uri(),
		array( 'archondigital-google-fonts' ),
		$theme_version
	);

	wp_enqueue_style(
		'archondigital-theme-enhancements',
		get_theme_file_uri( 'assets/css/theme.css' ),
		array( 'archondigital-theme-style' ),
		$theme_version
	);

	wp_enqueue_script(
		'archondigital-theme-script',
		get_theme_file_uri( 'assets/js/theme.js' ),
		array(),
		$theme_version,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_assets' );

/**
 * Register custom block pattern categories for ArchonDigital.
 */
function register_pattern_categories(): void {
	register_block_pattern_category(
		'archondigital',
		array(
			'label' => __( 'ArchonDigital — Sections', 'archondigital-theme' ),
		)
	);

	register_block_pattern_category(
		'archondigital-pages',
		array(
			'label' => __( 'ArchonDigital — Pages', 'archondigital-theme' ),
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\\register_pattern_categories' );

/**
 * Register custom block style variations aligned with the Design System.
 */
function register_block_styles(): void {
	register_block_style(
		'core/group',
		array(
			'name'  => 'ad-card',
			'label' => __( 'Archon Card', 'archondigital-theme' ),
		)
	);

	register_block_style(
		'core/group',
		array(
			'name'  => 'ad-card-recommended',
			'label' => __( 'Archon Recommended Card', 'archondigital-theme' ),
		)
	);

	register_block_style(
		'core/button',
		array(
			'name'  => 'ad-accent-cyan',
			'label' => __( 'Archon Cyan CTA', 'archondigital-theme' ),
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\\register_block_styles' );

/**
 * Register optional appearance settings for official contact details.
 * No phone numbers or emails are fabricated by default.
 *
 * @param \WP_Customize_Manager $wp_customize Customizer instance.
 */
function register_contact_customizer( \WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'archondigital_contact_options',
		array(
			'title'       => __( 'ArchonDigital — Kontak Resmi', 'archondigital-theme' ),
			'description' => __( 'Opsional: isi hanya jika saluran kontak resmi sudah aktif.', 'archondigital-theme' ),
			'priority'    => 160,
		)
	);

	$wp_customize->add_setting(
		'archondigital_official_email',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_email',
		)
	);

	$wp_customize->add_control(
		'archondigital_official_email',
		array(
			'label'   => __( 'Email Resmi', 'archondigital-theme' ),
			'section' => 'archondigital_contact_options',
			'type'    => 'email',
		)
	);

	$wp_customize->add_setting(
		'archondigital_whatsapp_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);

	$wp_customize->add_control(
		'archondigital_whatsapp_url',
		array(
			'label'       => __( 'URL WhatsApp Resmi (mis. https://wa.me/62...)', 'archondigital-theme' ),
			'section'     => 'archondigital_contact_options',
			'type'        => 'url',
		)
	);
}
add_action( 'customize_register', __NAMESPACE__ . '\\register_contact_customizer' );

/**
 * Get configured official contact email or empty string if unconfigured.
 */
function get_official_email(): string {
	$email = (string) get_theme_mod( 'archondigital_official_email', '' );
	return is_email( $email ) ? $email : '';
}

/**
 * Get configured official WhatsApp URL or empty string if unconfigured.
 */
function get_official_whatsapp_url(): string {
	$url = (string) get_theme_mod( 'archondigital_whatsapp_url', '' );
	return '' !== $url ? esc_url_raw( $url ) : '';
}

/**
 * Resolve a published WordPress page URL by slug, falling back to home_url().
 *
 * @param string $slug          Page slug to look up.
 * @param string $fallback_path Optional fallback path when page is absent.
 * @return string Resolved URL.
 */
function resolve_page_url( string $slug, string $fallback_path = '' ): string {
	$page = get_page_by_path( $slug );
	if ( $page instanceof \WP_Post && 'publish' === $page->post_status ) {
		$permalink = get_permalink( $page );
		if ( is_string( $permalink ) && '' !== $permalink ) {
			return $permalink;
		}
	}

	$path = '' !== $fallback_path ? $fallback_path : '/' . trim( $slug, '/' ) . '/';
	return home_url( $path );
}

/**
 * Resolve the Articles / Blog archive URL safely.
 */
function get_articles_url(): string {
	$posts_page_id = (int) get_option( 'page_for_posts', 0 );
	if ( $posts_page_id > 0 && 'publish' === get_post_status( $posts_page_id ) ) {
		$permalink = get_permalink( $posts_page_id );
		if ( is_string( $permalink ) && '' !== $permalink ) {
			return $permalink;
		}
	}

	return resolve_page_url( 'articles', '/articles/' );
}

/**
 * Resolve the Portfolio page or CPT archive URL safely.
 */
function get_portfolio_url(): string {
	$portfolio_page = get_page_by_path( 'portfolio' );
	if ( $portfolio_page instanceof \WP_Post && 'publish' === $portfolio_page->post_status ) {
		$permalink = get_permalink( $portfolio_page );
		if ( is_string( $permalink ) && '' !== $permalink ) {
			return $permalink;
		}
	}

	if ( post_type_exists( 'ad_portfolio' ) ) {
		$archive_link = get_post_type_archive_link( 'ad_portfolio' );
		if ( is_string( $archive_link ) && '' !== $archive_link ) {
			return $archive_link;
		}
	}

	return home_url( '/portfolio/' );
}

/**
 * Resolve the WooCommerce My Account URL safely.
 */
function get_my_account_url(): string {
	if ( function_exists( 'wc_get_page_id' ) && function_exists( 'wc_get_page_permalink' ) ) {
		$account_id = wc_get_page_id( 'myaccount' );
		if ( $account_id > 0 && 'publish' === get_post_status( $account_id ) ) {
			$permalink = wc_get_page_permalink( 'myaccount' );
			if ( is_string( $permalink ) && '' !== $permalink ) {
				return $permalink;
			}
		}
	}

	return resolve_page_url( 'my-account', '/my-account/' );
}

/**
 * Resolve the header "Konsultasi" primary CTA target (WhatsApp when configured, Contact fallback otherwise).
 *
 * @return array{label: string, url: string, is_external: bool, aria_label: string}
 */
function get_consultation_cta_data(): array {
	$whatsapp_url = get_official_whatsapp_url();
	$is_external  = '' !== $whatsapp_url;

	return array(
		'label'       => __( 'Konsultasi', 'archondigital-theme' ),
		'url'         => $is_external ? $whatsapp_url : resolve_page_url( 'contact', '/contact/' ),
		'is_external' => $is_external,
		'aria_label'  => $is_external
			? __( 'Konsultasi via WhatsApp ArchonDigital (buka di tab baru)', 'archondigital-theme' )
			: __( 'Konsultasi dengan tim ArchonDigital', 'archondigital-theme' ),
	);
}

/**
 * Return structured primary header navigation items and active states.
 *
 * @return array<int, array<string, mixed>>
 */
function get_header_navigation_items(): array {
	$shop_url = function_exists( 'ArchonDigital\\Theme\\WooCommerce\\get_shop_url' )
		? \ArchonDigital\Theme\WooCommerce\get_shop_url()
		: resolve_page_url( 'products', '/products/' );

	$is_shop_active = (
		( function_exists( 'is_shop' ) && is_shop() )
		|| ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() )
		|| ( function_exists( 'is_product' ) && is_product() )
		|| is_post_type_archive( 'product' )
		|| is_page( array( 'products', 'shop', 'toko' ) )
	);

	$is_portfolio_active = is_page( 'portfolio' )
		|| is_post_type_archive( 'ad_portfolio' )
		|| is_singular( 'ad_portfolio' );

	$is_articles_active = ( is_home() && ! is_front_page() )
		|| is_page( 'articles' )
		|| is_singular( 'post' )
		|| is_category()
		|| is_tag()
		|| is_author()
		|| ( is_date() && ! is_post_type_archive() );

	$is_client_brief_active = is_page( 'client-brief' );
	$is_dashboard_active    = ( function_exists( 'is_account_page' ) && is_account_page() )
		|| is_page( array( 'my-account', 'client-portal' ) );

	$client_area_children = array(
		array(
			'id'        => 'client-brief',
			'label'     => __( 'Client Brief', 'archondigital-theme' ),
			'url'       => resolve_page_url( 'client-brief', '/client-brief/' ),
			'is_active' => $is_client_brief_active,
		),
		array(
			'id'        => 'client-dashboard',
			'label'     => __( 'Dashboard Klien', 'archondigital-theme' ),
			'url'       => get_my_account_url(),
			'is_active' => $is_dashboard_active,
		),
	);

	$is_client_area_active = $is_client_brief_active || $is_dashboard_active;

	return array(
		array(
			'id'        => 'services',
			'label'     => __( 'Layanan', 'archondigital-theme' ),
			'url'       => resolve_page_url( 'services', '/services/' ),
			'is_active' => is_page( 'services' ),
			'children'  => array(),
		),
		array(
			'id'        => 'portfolio',
			'label'     => __( 'Portofolio', 'archondigital-theme' ),
			'url'       => get_portfolio_url(),
			'is_active' => $is_portfolio_active,
			'children'  => array(),
		),
		array(
			'id'        => 'articles',
			'label'     => __( 'Artikel', 'archondigital-theme' ),
			'url'       => get_articles_url(),
			'is_active' => $is_articles_active,
			'children'  => array(),
		),
		array(
			'id'        => 'shop',
			'label'     => __( 'Toko', 'archondigital-theme' ),
			'url'       => $shop_url,
			'is_active' => $is_shop_active,
			'children'  => array(),
		),
		array(
			'id'        => 'contact',
			'label'     => __( 'Kontak', 'archondigital-theme' ),
			'url'       => resolve_page_url( 'contact', '/contact/' ),
			'is_active' => is_page( 'contact' ),
			'children'  => array(),
		),
		array(
			'id'        => 'client-area',
			'label'     => __( 'Area Klien', 'archondigital-theme' ),
			'url'       => '',
			'is_active' => $is_client_area_active,
			'children'  => $client_area_children,
		),
	);
}

/**
 * Determine whether the current frontend request is an authenticated customer/client dashboard page.
 *
 * Applies to all WooCommerce My Account / Unified Customer Dashboard endpoints as well as
 * standalone Client Portal views when WooCommerce is inactive, while leaving logged-out login
 * screens and all public pages untouched.
 */
function is_client_dashboard_view(): bool {
	if ( is_admin() || ! is_user_logged_in() ) {
		return false;
	}

	if ( ( function_exists( 'is_checkout' ) && is_checkout() ) || ( function_exists( 'is_cart' ) && is_cart() ) ) {
		return false;
	}

	if ( function_exists( 'is_account_page' ) && is_account_page() ) {
		return true;
	}

	if ( is_page( 'client-portal' ) || 'page-client-portal' === get_page_template_slug() ) {
		return true;
	}

	$post = get_post();
	if ( $post instanceof \WP_Post ) {
		if ( has_shortcode( $post->post_content, 'archondigital_client_portal' ) ) {
			return true;
		}
		if ( function_exists( 'has_block' ) && has_block( 'archondigital/client-portal', $post ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Omit the public website header template part on authenticated client dashboard pages.
 *
 * @param string               $block_content Rendered block HTML.
 * @param array<string, mixed> $block         Parsed block data.
 * @return string
 */
function filter_dashboard_header_template_part( string $block_content, array $block ): string {
	if (
		isset( $block['blockName'] )
		&& 'core/template-part' === $block['blockName']
		&& isset( $block['attrs']['slug'] )
		&& 'header' === $block['attrs']['slug']
		&& is_client_dashboard_view()
	) {
		return '';
	}

	return $block_content;
}
add_filter( 'render_block', __NAMESPACE__ . '\\filter_dashboard_header_template_part', 10, 2 );

/**
 * Add the ad-client-dashboard body class on authenticated client dashboard pages.
 *
 * @param array<int, string> $classes Existing body classes.
 * @return array<int, string>
 */
function add_dashboard_body_class( array $classes ): array {
	if ( is_client_dashboard_view() ) {
		$classes[] = 'ad-client-dashboard';
	}

	return $classes;
}
add_filter( 'body_class', __NAMESPACE__ . '\\add_dashboard_body_class' );
