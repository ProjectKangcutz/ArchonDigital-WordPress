<?php
/**
 * Integration layer connecting Client Brief and Client Portal modules to WordPress pages
 * via shortcodes, dynamic Gutenberg blocks, and non-invasive theme pattern replacement.
 *
 * @package ArchonDigital\ClientPortal\Integration
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Integration;

use ArchonDigital\ClientPortal\Modules\BriefModule;
use ArchonDigital\ClientPortal\Modules\DashboardModule;

defined( 'ABSPATH' ) || exit;

/**
 * Class PageIntegration
 */
final class PageIntegration {

	/**
	 * Brief module.
	 *
	 * @var BriefModule
	 */
	private BriefModule $brief_module;

	/**
	 * Dashboard module.
	 *
	 * @var DashboardModule
	 */
	private DashboardModule $dashboard_module;

	/**
	 * Track whether portal assets should be loaded on current request.
	 *
	 * @var bool
	 */
	private bool $assets_needed = false;

	/**
	 * Constructor.
	 *
	 * @param BriefModule     $brief_module     Brief module instance.
	 * @param DashboardModule $dashboard_module Dashboard module instance.
	 */
	public function __construct( BriefModule $brief_module, DashboardModule $dashboard_module ) {
		$this->brief_module     = $brief_module;
		$this->dashboard_module = $dashboard_module;
	}

	/**
	 * Register shortcodes, dynamic blocks, asset loading, and theme pattern bridge.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_shortcodes_and_blocks' ) );
		add_action( 'template_redirect', array( $this, 'prevent_portal_caching' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ), 30 );
		add_filter( 'render_block', array( $this, 'bridge_theme_patterns' ), 10, 2 );
	}

	/**
	 * Send strict no-cache headers on Client Portal routes so logged-out users
	 * cannot view authenticated dashboard snapshots via browser history or page cache.
	 */
	public function prevent_portal_caching(): void {
		if ( ! $this->is_portal_page_request() ) {
			return;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
		}

		nocache_headers();
		if ( ! headers_sent() ) {
			header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
			header( 'Pragma: no-cache' );
		}
	}

	/**
	 * Register WordPress shortcodes and server-rendered dynamic Gutenberg blocks.
	 */
	public function register_shortcodes_and_blocks(): void {
		add_shortcode( 'archondigital_client_brief', array( $this, 'render_brief_shortcode' ) );
		add_shortcode( 'archondigital_client_portal', array( $this, 'render_portal_shortcode' ) );

		if ( function_exists( 'register_block_type' ) ) {
			register_block_type(
				'archondigital/client-brief',
				array(
					'api_version'     => 2,
					'render_callback' => array( $this, 'render_brief_block' ),
				)
			);

			register_block_type(
				'archondigital/client-portal',
				array(
					'api_version'     => 2,
					'render_callback' => array( $this, 'render_portal_block' ),
				)
			);
		}
	}

	/**
	 * Render [archondigital_client_brief] shortcode.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_brief_shortcode( array|string $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'show_header' => '0',
			),
			is_array( $atts ) ? $atts : array(),
			'archondigital_client_brief'
		);

		$this->mark_assets_needed();

		return $this->brief_module->render_brief_page( '1' === (string) $atts['show_header'] );
	}

	/**
	 * Render [archondigital_client_portal] shortcode.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 */
	public function render_portal_shortcode( array|string $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'show_header' => '0',
			),
			is_array( $atts ) ? $atts : array(),
			'archondigital_client_portal'
		);

		$this->mark_assets_needed();

		return $this->dashboard_module->render_portal_page( '1' === (string) $atts['show_header'] );
	}

	/**
	 * Render dynamic block archondigital/client-brief.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	public function render_brief_block( array $attributes = array() ): string {
		$this->mark_assets_needed();
		$show_header = isset( $attributes['showHeader'] ) && true === $attributes['showHeader'];

		return $this->brief_module->render_brief_page( $show_header );
	}

	/**
	 * Render dynamic block archondigital/client-portal.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	public function render_portal_block( array $attributes = array() ): string {
		$this->mark_assets_needed();
		$show_header = isset( $attributes['showHeader'] ) && true === $attributes['showHeader'];

		return $this->dashboard_module->render_portal_page( $show_header );
	}

	/**
	 * Seamlessly replace Stage 3 theme preview/placeholder patterns on /client-brief/ and /client-portal/
	 * with real backend-connected views without modifying theme files.
	 *
	 * @param string               $block_content Rendered block HTML.
	 * @param array<string, mixed> $block         Parsed block array.
	 */
	public function bridge_theme_patterns( string $block_content, array $block ): string {
		if ( is_admin() || ! isset( $block['blockName'] ) || 'core/pattern' !== $block['blockName'] ) {
			return $block_content;
		}

		$slug = $block['attrs']['slug'] ?? '';
		if ( 'archondigital-theme/client-brief-preview' === $slug ) {
			$this->mark_assets_needed();
			return $this->brief_module->render_brief_page( true );
		}

		if ( 'archondigital-theme/client-portal-placeholder' === $slug ) {
			$this->mark_assets_needed();
			return $this->dashboard_module->render_portal_page( true );
		}

		return $block_content;
	}

	/**
	 * Register and conditionally enqueue portal CSS/JS on portal/brief pages.
	 */
	public function enqueue_frontend_assets(): void {
		wp_register_style(
			'archondigital-portal-style',
			ARCHONDIGITAL_PORTAL_URL . 'assets/css/portal.css',
			array(),
			ARCHONDIGITAL_PORTAL_VERSION
		);

		wp_register_script(
			'archondigital-portal-script',
			ARCHONDIGITAL_PORTAL_URL . 'assets/js/portal.js',
			array(),
			ARCHONDIGITAL_PORTAL_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		if ( $this->should_enqueue_now() ) {
			wp_enqueue_style( 'archondigital-portal-style' );
			wp_enqueue_script( 'archondigital-portal-script' );
		}
	}

	/**
	 * Mark and enqueue portal assets immediately if called during late block rendering.
	 */
	private function mark_assets_needed(): void {
		$this->assets_needed = true;
		wp_enqueue_style( 'archondigital-portal-style' );
		wp_enqueue_script( 'archondigital-portal-script' );
	}

	/**
	 * Detect whether current request is the Unified Customer Dashboard or Client Portal page.
	 */
	private function is_portal_page_request(): bool {
		if ( function_exists( 'is_account_page' ) && is_account_page() ) {
			return true;
		}

		if ( is_page( 'client-portal' ) ) {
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
	 * Detect whether current request renders Unified Dashboard, Client Brief, or Client Portal pages.
	 */
	private function should_enqueue_now(): bool {
		if ( $this->assets_needed ) {
			return true;
		}

		if ( function_exists( 'is_account_page' ) && is_account_page() ) {
			return true;
		}

		if ( is_page( array( 'client-brief', 'client-portal' ) ) ) {
			return true;
		}

		$post = get_post();
		if ( $post instanceof \WP_Post ) {
			if (
				has_shortcode( $post->post_content, 'archondigital_client_brief' ) ||
				has_shortcode( $post->post_content, 'archondigital_client_portal' )
			) {
				return true;
			}
			if (
				function_exists( 'has_block' ) &&
				( has_block( 'archondigital/client-brief', $post ) || has_block( 'archondigital/client-portal', $post ) )
			) {
				return true;
			}
		}

		return false;
	}
}
