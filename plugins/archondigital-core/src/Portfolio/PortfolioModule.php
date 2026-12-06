<?php
/**
 * Portfolio module scaffold for ArchonDigital Core.
 *
 * @package ArchonDigital\Core\Portfolio
 */

declare(strict_types=1);

namespace ArchonDigital\Core\Portfolio;

defined( 'ABSPATH' ) || exit;

/**
 * Class PortfolioModule
 *
 * Kerangka modul portfolio untuk Tahap 2 (Custom Post Type & Taksonomi Portfolio).
 */
final class PortfolioModule {

	/**
	 * Portfolio Custom Post Type slug.
	 */
	public const POST_TYPE = 'ad_portfolio';

	/**
	 * Portfolio category taxonomy slug.
	 */
	public const TAXONOMY_CATEGORY = 'ad_portfolio_category';

	/**
	 * Option tracking rewrite flush version for portfolio routes.
	 */
	private const OPTION_REWRITE_VER = 'archondigital_core_portfolio_rewrite_ver';
	private const REWRITE_VER        = '1';

	/**
	 * Register module hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_type_and_taxonomy' ) );
		add_action( 'init', array( $this, 'maybe_flush_rewrites' ), 99 );
	}

	/**
	 * Register `ad_portfolio` CPT and `ad_portfolio_category` taxonomy using non-colliding slugs
	 * so the WordPress `/portfolio/` page remains authoritative.
	 */
	public function register_post_type_and_taxonomy(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'             => array(
					'name'               => __( 'Portfolio', 'archondigital-core' ),
					'singular_name'      => __( 'Item Portfolio', 'archondigital-core' ),
					'menu_name'          => __( 'Portfolio', 'archondigital-core' ),
					'add_new'            => __( 'Tambah Portfolio', 'archondigital-core' ),
					'add_new_item'       => __( 'Tambah Item Portfolio Baru', 'archondigital-core' ),
					'edit_item'          => __( 'Edit Item Portfolio', 'archondigital-core' ),
					'new_item'           => __( 'Item Portfolio Baru', 'archondigital-core' ),
					'view_item'          => __( 'Lihat Portfolio', 'archondigital-core' ),
					'search_items'       => __( 'Cari Portfolio', 'archondigital-core' ),
					'not_found'          => __( 'Belum ada item portfolio.', 'archondigital-core' ),
					'not_found_in_trash' => __( 'Tidak ada item portfolio di tempat sampah.', 'archondigital-core' ),
				),
				'public'             => true,
				'publicly_queryable' => true,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'menu_icon'          => 'dashicons-portfolio',
				'menu_position'      => 58,
				'show_in_rest'       => true,
				'has_archive'        => 'portfolio-archive',
				'rewrite'            => array(
					'slug'       => 'portfolio-item',
					'with_front' => false,
				),
				'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ),
				'capability_type'    => 'post',
				'map_meta_cap'       => true,
			)
		);

		register_taxonomy(
			self::TAXONOMY_CATEGORY,
			self::POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Kategori Portfolio', 'archondigital-core' ),
					'singular_name' => __( 'Kategori Portfolio', 'archondigital-core' ),
					'search_items'  => __( 'Cari Kategori', 'archondigital-core' ),
					'all_items'     => __( 'Semua Kategori', 'archondigital-core' ),
					'edit_item'     => __( 'Edit Kategori', 'archondigital-core' ),
					'add_new_item'  => __( 'Tambah Kategori Portfolio', 'archondigital-core' ),
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array(
					'slug'       => 'portfolio-category',
					'with_front' => false,
				),
			)
		);

		/**
		 * Hook point fired after Portfolio Custom Post Type & taxonomy registration.
		 *
		 * @param string $post_type Portfolio post type slug (`ad_portfolio`).
		 */
		do_action( 'archondigital_core_portfolio_init', self::POST_TYPE );
	}

	/**
	 * Flush rewrite rules once when portfolio rewrite version changes (skipping AJAX/REST requests).
	 */
	public function maybe_flush_rewrites(): void {
		if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		if ( self::REWRITE_VER === get_option( self::OPTION_REWRITE_VER, '' ) ) {
			return;
		}

		flush_rewrite_rules( false );
		update_option( self::OPTION_REWRITE_VER, self::REWRITE_VER, false );
	}

	/**
	 * Return human-readable stage status for admin overview.
	 */
	public static function get_stage_status(): string {
		return __( 'Aktif — CPT ad_portfolio & taksonomi ad_portfolio_category terdaftar (slug /portfolio-item & /portfolio-archive)', 'archondigital-core' );
	}
}
