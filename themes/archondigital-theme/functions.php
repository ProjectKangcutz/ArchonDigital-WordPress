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
