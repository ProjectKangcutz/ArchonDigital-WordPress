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
 * Official ArchonDigital business WhatsApp number (international format without +).
 */
const OFFICIAL_WHATSAPP_NUMBER = '6285159117451';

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
 * Build cache-busted asset version string using file modification time when available.
 *
 * @param string $relative_path Path relative to theme root.
 * @param string $base_version  Fallback theme version.
 */
function get_asset_version( string $relative_path, string $base_version ): string {
	$full_path = get_theme_file_path( $relative_path );
	if ( is_string( $full_path ) && file_exists( $full_path ) ) {
		$mtime = filemtime( $full_path );
		if ( false !== $mtime ) {
			return $base_version . '.' . (string) $mtime;
		}
	}

	return $base_version;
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
		get_asset_version( 'style.css', $theme_version )
	);

	wp_enqueue_style(
		'archondigital-theme-enhancements',
		get_theme_file_uri( 'assets/css/theme.css' ),
		array( 'archondigital-theme-style' ),
		get_asset_version( 'assets/css/theme.css', $theme_version )
	);

	wp_enqueue_script(
		'archondigital-theme-script',
		get_theme_file_uri( 'assets/js/theme.js' ),
		array(),
		get_asset_version( 'assets/js/theme.js', $theme_version ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_assets' );

/**
 * Mark document root as JS-enabled early and provide a noscript-only mobile nav fallback.
 */
function print_js_detection_class(): void {
	echo "<script>document.documentElement.classList.add('archondigital-js-ready');</script>\n";
	echo "<noscript><style>@media (max-width:1199px){.ad-nav-toggle,.ad-nav-drawer-header,.ad-nav-backdrop{display:none!important}.ad-site-header .ad-header-inner{flex-wrap:wrap;padding:8px 0}.ad-primary-nav{display:block!important;position:static!important;order:3;flex:1 0 100%;background:transparent!important;border:0!important;border-top:1px solid var(--ad-border,#e2e8f0)!important;box-shadow:none!important;max-height:none!important;padding:8px 0 2px!important;margin-top:4px}.ad-nav-list{flex-direction:row!important;flex-wrap:wrap;gap:4px 10px}.ad-nav-item{width:auto!important}.ad-nav-link{width:auto!important;color:var(--ad-slate,#44474d)!important;padding:8px 10px!important}.ad-nav-item--has-dropdown:hover>.ad-nav-submenu,.ad-nav-item--has-dropdown:focus-within>.ad-nav-submenu{display:flex!important}.ad-nav-sublink{color:var(--ad-slate,#44474d)!important}}</style></noscript>\n";
}
add_action( 'wp_head', __NAMESPACE__ . '\\print_js_detection_class', 1 );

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
 *
 * @param \WP_Customize_Manager $wp_customize Customizer instance.
 */
function register_contact_customizer( \WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'archondigital_contact_options',
		array(
			'title'       => __( 'ArchonDigital — Kontak Resmi', 'archondigital-theme' ),
			'description' => __( 'Atur saluran kontak resmi ArchonDigital. Nomor WhatsApp default mengarah ke 6285159117451.', 'archondigital-theme' ),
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
			'default'           => 'https://wa.me/' . OFFICIAL_WHATSAPP_NUMBER,
			'sanitize_callback' => 'esc_url_raw',
		)
	);

	$wp_customize->add_control(
		'archondigital_whatsapp_url',
		array(
			'label'   => __( 'URL WhatsApp Resmi (mis. https://wa.me/6285159117451)', 'archondigital-theme' ),
			'section' => 'archondigital_contact_options',
			'type'    => 'url',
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
 * Get configured official WhatsApp base URL, falling back to official 6285159117451 link.
 */
function get_official_whatsapp_url(): string {
	$url = trim( (string) get_theme_mod( 'archondigital_whatsapp_url', '' ) );
	if ( '' === $url ) {
		return 'https://wa.me/' . OFFICIAL_WHATSAPP_NUMBER;
	}

	return esc_url_raw( $url );
}

/**
 * Build contextual WhatsApp consultation link with prefilled message.
 *
 * @param string $message Optional prefilled WhatsApp message.
 * @return string Escaped WhatsApp URL.
 */
function get_whatsapp_consultation_url( string $message = '' ): string {
	$base_url = get_official_whatsapp_url();
	if ( '' === trim( $message ) ) {
		return $base_url;
	}

	return add_query_arg(
		array(
			'text' => $message,
		),
		$base_url
	);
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
 * Resolve the Pricing / Paket page URL safely (supports 'pricing' or 'paket' page slugs).
 */
function get_pricing_url(): string {
	foreach ( array( 'pricing', 'paket' ) as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page instanceof \WP_Post && 'publish' === $page->post_status ) {
			$permalink = get_permalink( $page );
			if ( is_string( $permalink ) && '' !== $permalink ) {
				return $permalink;
			}
		}
	}

	return home_url( '/pricing/' );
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
 * Resolve the header "Konsultasikan Proyek" primary CTA target using official WhatsApp number.
 *
 * @return array{label: string, url: string, is_external: bool, aria_label: string}
 */
function get_consultation_cta_data(): array {
	$whatsapp_url = get_whatsapp_consultation_url(
		__( 'Halo ArchonDigital, saya ingin konsultasi mengenai pembuatan website bisnis.', 'archondigital-theme' )
	);

	return array(
		'label'       => __( 'Konsultasikan Proyek', 'archondigital-theme' ),
		'url'         => $whatsapp_url,
		'is_external' => true,
		'aria_label'  => __( 'Konsultasikan proyek via WhatsApp resmi ArchonDigital (buka di tab baru)', 'archondigital-theme' ),
	);
}

/**
 * Render clean inline Lucide-compatible SVG icon without external icon font CDNs.
 *
 * @param string $name  Icon identifier.
 * @param int    $size  Icon width/height in pixels.
 * @param string $class Optional CSS class.
 * @return string Safe SVG markup.
 */
function get_icon_svg( string $name, int $size = 20, string $class = '' ): string {
	$paths = array(
		'brand'        => '<path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/>',
		'arrow-right'  => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
		'verified'     => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
		'cpu'          => '<rect width="16" height="16" x="4" y="4" rx="2"/><rect width="6" height="6" x="9" y="9" rx="1"/><path d="M15 2v2"/><path d="M15 20v2"/><path d="M2 15h2"/><path d="M2 9h2"/><path d="M20 15h2"/><path d="M20 9h2"/><path d="M9 2v2"/><path d="M9 20v2"/>',
		'devices'      => '<rect width="14" height="10" x="2" y="4" rx="2"/><path d="M2 14h14"/><rect width="6" height="10" x="16" y="10" rx="1"/>',
		'layers'       => '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>',
		'shield'       => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/>',
		'layout'       => '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/>',
		'sitemap'      => '<rect width="6" height="4" x="9" y="2" rx="1"/><rect width="6" height="4" x="2" y="18" rx="1"/><rect width="6" height="4" x="16" y="18" rx="1"/><path d="M12 6v6"/><path d="M5 18v-3a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v3"/>',
		'file-check'   => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="m9 15 2 2 4-4"/>',
		'headphones'   => '<path d="M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"/>',
		'store'        => '<path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/><path d="M22 7v3a2 2 0 0 1-2 2v0a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 16 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 12 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 8 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 4 12v0a2 2 0 0 1-2-2V7"/>',
		'building'     => '<rect width="16" height="20" x="4" y="2" rx="2" ry="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M12 6h.01"/><path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M16 10h.01"/><path d="M16 14h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/>',
		'shopping-bag' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
		'terminal'     => '<polyline points="4 17 10 11 4 5"/><line x1="12" x2="20" y1="19" y2="19"/>',
		'code'         => '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>',
		'target'       => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
		'message'      => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
		'trending-up'  => '<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>',
		'clock'        => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
		'rocket'       => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09Z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2Z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
		'key'          => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/>',
		'bug'          => '<path d="m8 2 1.88 1.88"/><path d="M14.12 3.88 16 2"/><path d="M9 7.13v-1a3.003 3.003 0 1 1 6 0v1"/><path d="M12 20c-3.3 0-6-2.7-6-6v-3a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v3c0 3.3-2.7 6-6 6Z"/><path d="M12 20v-9"/><path d="M6.53 9C4.6 8.8 3 7.1 3 5"/><path d="M6 13H2"/><path d="M3 21c0-2.1 1.7-3.9 3.8-4"/><path d="M20.97 5c0 2.1-1.6 3.8-3.5 4"/><path d="M22 13h-4"/><path d="M17.2 17c2.1.1 3.8 1.9 3.8 4"/>',
		'x-circle'     => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
		'minus'        => '<path d="M5 12h14"/>',
		'external'     => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
		'file-text'    => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
		'play-circle'  => '<circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/>',
		'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
		'chevron-right'=> '<path d="m9 18 6-6-6-6"/>',
		'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
		'search'       => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
		'search-off'   => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/><path d="m13.5 8.5-5 5"/><path d="m8.5 8.5 5 5"/>',
		'bolt'         => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
		'article'      => '<path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/>',
	);

	$body = $paths[ $name ] ?? $paths['check-circle'];
	$cls  = '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '';

	return sprintf(
		'<svg%1$s width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%3$s</svg>',
		$cls,
		max( 12, $size ),
		$body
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

	$is_pricing_active = is_page( array( 'pricing', 'paket' ) );

	$is_articles_active = ( is_home() && ! is_front_page() )
		|| is_page( 'articles' )
		|| is_singular( 'post' )
		|| is_category()
		|| is_tag()
		|| is_author()
		|| ( is_date() && ! is_post_type_archive() );

	$is_client_brief_active = is_page( 'client-brief' );
	$is_contact_active      = is_page( 'contact' );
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
			'label'     => is_user_logged_in()
				? __( 'Dashboard Klien', 'archondigital-theme' )
				: __( 'Login & Dashboard Klien', 'archondigital-theme' ),
			'url'       => get_my_account_url(),
			'is_active' => $is_dashboard_active,
		),
		array(
			'id'        => 'contact',
			'label'     => __( 'Kontak Resmi', 'archondigital-theme' ),
			'url'       => resolve_page_url( 'contact', '/contact/' ),
			'is_active' => $is_contact_active,
		),
	);

	$is_client_area_active = $is_client_brief_active || $is_dashboard_active || $is_contact_active;

	return array(
		array(
			'id'        => 'home',
			'label'     => __( 'Beranda', 'archondigital-theme' ),
			'url'       => home_url( '/' ),
			'is_active' => is_front_page(),
			'children'  => array(),
		),
		array(
			'id'        => 'services',
			'label'     => __( 'Layanan', 'archondigital-theme' ),
			'url'       => resolve_page_url( 'services', '/services/' ),
			'is_active' => is_page( 'services' ),
			'children'  => array(),
		),
		array(
			'id'        => 'portfolio',
			'label'     => __( 'Portfolio', 'archondigital-theme' ),
			'url'       => get_portfolio_url(),
			'is_active' => $is_portfolio_active,
			'children'  => array(),
		),
		array(
			'id'        => 'pricing',
			'label'     => __( 'Paket', 'archondigital-theme' ),
			'url'       => get_pricing_url(),
			'is_active' => $is_pricing_active,
			'children'  => array(),
		),
		array(
			'id'        => 'shop',
			'label'     => __( 'Produk', 'archondigital-theme' ),
			'url'       => $shop_url,
			'is_active' => $is_shop_active,
			'children'  => array(),
		),
		array(
			'id'        => 'articles',
			'label'     => __( 'Blog', 'archondigital-theme' ),
			'url'       => get_articles_url(),
			'is_active' => $is_articles_active,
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

/**
 * Get validated sort option for the Editorial Journal (/articles/ and post archives).
 *
 * @return string 'latest' or 'title-asc'.
 */
function get_articles_sort_param(): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public archive sorting query param.
	$raw = isset( $_GET['ad_sort'] ) ? sanitize_key( wp_unslash( (string) $_GET['ad_sort'] ) ) : 'latest';
	return 'title-asc' === $raw ? 'title-asc' : 'latest';
}

/**
 * Estimate factual reading time in minutes from real WordPress post content.
 * Returns 0 when post content has no countable text so callers omit the badge.
 *
 * @param int|\WP_Post $post_or_id Post object or ID.
 * @return int Reading time in minutes (>= 1) or 0 when unavailable.
 */
function get_reading_time_minutes( int|\WP_Post $post_or_id ): int {
	$post_id = $post_or_id instanceof \WP_Post ? $post_or_id->ID : $post_or_id;
	if ( $post_id <= 0 ) {
		return 0;
	}

	$content = (string) get_post_field( 'post_content', $post_id );
	$plain   = trim( wp_strip_all_tags( strip_shortcodes( $content ) ) );
	if ( '' === $plain ) {
		return 0;
	}

	$words = preg_split( '/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY );
	$count = is_array( $words ) ? count( $words ) : 0;
	if ( $count <= 0 ) {
		return 0;
	}

	return max( 1, (int) ceil( $count / 200 ) );
}

/**
 * Resolve the Featured Article post ID (published sticky post first, else latest published post).
 * Cached statically per request so pre_get_posts and templates always agree.
 */
function get_featured_article_id(): int {
	static $cached_id = null;
	if ( null !== $cached_id ) {
		return $cached_id;
	}

	$sticky_ids = get_option( 'sticky_posts' );
	if ( is_array( $sticky_ids ) && ! empty( $sticky_ids ) ) {
		$sticky_ids = array_values( array_filter( array_map( 'absint', $sticky_ids ) ) );
		if ( ! empty( $sticky_ids ) ) {
			$sticky_query = new \WP_Query(
				array(
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'post__in'            => $sticky_ids,
					'posts_per_page'      => 1,
					'orderby'             => 'date',
					'order'               => 'DESC',
					'ignore_sticky_posts' => true,
					'fields'              => 'ids',
					'no_found_rows'       => true,
				)
			);
			if ( ! empty( $sticky_query->posts ) ) {
				$cached_id = (int) $sticky_query->posts[0];
				return $cached_id;
			}
		}
	}

	$latest_query = new \WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 1,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			'fields'              => 'ids',
			'no_found_rows'       => true,
		)
	);

	$cached_id = ! empty( $latest_query->posts ) ? (int) $latest_query->posts[0] : 0;
	return $cached_id;
}

/**
 * Determine whether the Editorial Journal should render the Featured Article hero card.
 */
function should_show_featured_article(): bool {
	if ( is_category() || is_tag() || is_author() || is_date() || is_search() ) {
		return false;
	}

	$is_journal_root = is_home() || is_page( 'articles' );
	if ( ! $is_journal_root ) {
		return false;
	}

	$paged = max( 1, absint( get_query_var( 'paged' ) ? get_query_var( 'paged' ) : ( get_query_var( 'page' ) ? get_query_var( 'page' ) : 1 ) ) );
	if ( $paged > 1 ) {
		return false;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public archive filter inspection.
	$search_q = isset( $_GET['s'] ) ? trim( sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public archive filter inspection.
	$cat_q    = isset( $_GET['cat'] ) ? trim( sanitize_text_field( wp_unslash( (string) $_GET['cat'] ) ) ) : '';

	if ( '' !== $search_q || '' !== $cat_q || 'latest' !== get_articles_sort_param() ) {
		return false;
	}

	return get_featured_article_id() > 0;
}

/**
 * Apply real WordPress sorting and featured-post deduplication on main blog/archive queries.
 *
 * @param \WP_Query $query Main WP_Query instance.
 */
function filter_articles_archive_query( \WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() || $query->is_feed() ) {
		return;
	}

	if ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) {
		return;
	}

	if ( $query->is_post_type_archive() || ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) ) {
		return;
	}

	$post_type_arg = $query->get( 'post_type' );
	if ( 'product' === $post_type_arg || ( is_array( $post_type_arg ) && in_array( 'product', $post_type_arg, true ) ) ) {
		return;
	}

	$is_article_archive = ( $query->is_home() && ! $query->is_front_page() )
		|| $query->is_category()
		|| $query->is_tag()
		|| $query->is_author()
		|| $query->is_date()
		|| $query->is_search();

	if ( ! $is_article_archive ) {
		return;
	}

	$sort = get_articles_sort_param();
	if ( 'title-asc' === $sort ) {
		$query->set( 'orderby', 'title' );
		$query->set( 'order', 'ASC' );
		$query->set( 'ignore_sticky_posts', 1 );
	}

	// Exclude the featured post across unfiltered main journal pages so it is never duplicated.
	if (
		$query->is_home()
		&& ! $query->is_category()
		&& ! $query->is_tag()
		&& ! $query->is_author()
		&& ! $query->is_date()
		&& ! $query->is_search()
		&& 'latest' === $sort
	) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public archive filter inspection.
		$search_q = isset( $_GET['s'] ) ? trim( sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public archive filter inspection.
		$cat_q    = isset( $_GET['cat'] ) ? trim( sanitize_text_field( wp_unslash( (string) $_GET['cat'] ) ) ) : '';

		if ( '' === $search_q && '' === $cat_q ) {
			$featured_id = get_featured_article_id();
			if ( $featured_id > 0 ) {
				$existing = $query->get( 'post__not_in' );
				$excluded = is_array( $existing ) ? array_map( 'absint', $existing ) : array();
				if ( ! in_array( $featured_id, $excluded, true ) ) {
					$excluded[] = $featured_id;
				}
				$query->set( 'post__not_in', $excluded );
				$query->set( 'ignore_sticky_posts', 1 );
			}
		}
	}
}
add_action( 'pre_get_posts', __NAMESPACE__ . '\\filter_articles_archive_query' );
