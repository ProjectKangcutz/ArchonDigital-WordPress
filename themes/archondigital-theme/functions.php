<?php
/**
 * ArchonDigital Theme functions and definitions.
 *
 * @package ArchonDigital\Theme
 */

declare(strict_types=1);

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

	add_editor_style(
		array(
			'assets/css/theme.css',
			get_google_fonts_url(),
		)
	);
}
add_action( 'after_setup_theme', __NAMESPACE__ . '\\setup_theme' );

/**
 * Build Google Fonts stylesheet URL for Manrope and Inter.
 *
 * @return string Escaped font URL.
 */
function get_google_fonts_url(): string {
	return esc_url_raw(
		'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap'
	);
}

/**
 * Enqueue frontend theme styles and scripts.
 */
function enqueue_assets(): void {
	$theme_version = (string) wp_get_theme()->get( 'Version' );
	if ( '' === $theme_version ) {
		$theme_version = '0.1.0';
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
 * Register custom block pattern category for ArchonDigital.
 */
function register_pattern_categories(): void {
	register_block_pattern_category(
		'archondigital',
		array(
			'label' => __( 'ArchonDigital', 'archondigital-theme' ),
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\\register_pattern_categories' );
