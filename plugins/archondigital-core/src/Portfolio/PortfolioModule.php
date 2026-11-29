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
	 * Reserved post type slug for Stage 2.
	 */
	public const POST_TYPE = 'ad_portfolio';

	/**
	 * Register module hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'prepare_extension_point' ) );
	}

	/**
	 * Expose Stage 2 initialization hook without registering full business CPT yet.
	 */
	public function prepare_extension_point(): void {
		/**
		 * Hook point for Portfolio Custom Post Type registration in Stage 2.
		 *
		 * @param string $post_type Reserved portfolio post type slug.
		 */
		do_action( 'archondigital_core_portfolio_init', self::POST_TYPE );
	}

	/**
	 * Return human-readable stage status for admin overview.
	 */
	public static function get_stage_status(): string {
		return __( 'Kerangka siap (implementasi CPT & taksonomi dijadwalkan pada Tahap 2)', 'archondigital-core' );
	}
}
