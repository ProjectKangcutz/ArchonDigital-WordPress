<?php
/**
 * Shared helpers, status catalogs, permalink lookup, and safe mail/notice utilities.
 *
 * @package ArchonDigital\ClientPortal\Support
 */

declare(strict_types=1);

namespace ArchonDigital\ClientPortal\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Class PortalHelpers
 */
final class PortalHelpers {

	/**
	 * Determine whether the Unified WooCommerce My Account dashboard is available.
	 */
	public static function is_unified_my_account_active(): bool {
		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_page_id' ) || ! function_exists( 'wc_get_page_permalink' ) || ! function_exists( 'wc_get_endpoint_url' ) ) {
			return false;
		}

		$account_page_id = (int) wc_get_page_id( 'myaccount' );
		if ( $account_page_id <= 0 || 'publish' !== get_post_status( $account_page_id ) ) {
			return false;
		}

		$permalink = wc_get_page_permalink( 'myaccount' );
		return is_string( $permalink ) && '' !== $permalink;
	}

	/**
	 * Resolve the base WooCommerce My Account URL without hardcoding hostnames.
	 */
	public static function get_my_account_base_url(): string {
		if ( self::is_unified_my_account_active() ) {
			return (string) wc_get_page_permalink( 'myaccount' );
		}

		return self::get_legacy_portal_url();
	}

	/**
	 * Resolve the legacy /client-portal/ page URL (used as fallback if WooCommerce is inactive).
	 *
	 * @param array<string, string|int> $args Optional query arguments.
	 */
	public static function get_legacy_portal_url( array $args = array() ): string {
		$base = self::find_page_url(
			'client-portal',
			array( 'archondigital_client_portal' ),
			array( 'archondigital/client-portal' ),
			'page-client-portal'
		);

		return ! empty( $args ) ? add_query_arg( $args, $base ) : $base;
	}

	/**
	 * Resolve the Unified Customer Dashboard URL (WooCommerce My Account when active, /client-portal/ fallback otherwise).
	 * Maps legacy `tab` and `auth` parameters into unified My Account endpoints seamlessly.
	 *
	 * @param array<string, string|int> $args Optional query/tab arguments.
	 */
	public static function get_portal_url( array $args = array() ): string {
		if ( ! self::is_unified_my_account_active() ) {
			return self::get_legacy_portal_url( $args );
		}

		$base      = (string) wc_get_page_permalink( 'myaccount' );
		$target    = $base;
		$remaining = $args;

		if ( isset( $remaining['auth'] ) ) {
			$auth = sanitize_key( (string) $remaining['auth'] );
			if ( 'login' === $auth ) {
				unset( $remaining['auth'] );
			}
			return ! empty( $remaining ) ? add_query_arg( $remaining, $target ) : $target;
		}

		$tab = '';
		if ( isset( $remaining['tab'] ) ) {
			$tab = sanitize_key( (string) $remaining['tab'] );
			unset( $remaining['tab'] );
		}

		switch ( $tab ) {
			case 'orders':
				$target = wc_get_endpoint_url( 'orders', '', $base );
				break;
			case 'downloads':
				$target = wc_get_endpoint_url( 'downloads', '', $base );
				break;
			case 'projects':
				$target = wc_get_endpoint_url( 'projects', '', $base );
				break;
			case 'briefs':
				$target = wc_get_endpoint_url( 'client-briefs', '', $base );
				break;
			case 'requests':
				$target               = wc_get_endpoint_url( 'client-briefs', '', $base );
				$remaining['section'] = 'requests';
				break;
			case 'claim':
				$target               = wc_get_endpoint_url( 'client-briefs', '', $base );
				$remaining['section'] = 'claim';
				break;
			case 'messages':
				$target               = wc_get_endpoint_url( 'messages-notifications', '', $base );
				$remaining['section'] = 'messages';
				break;
			case 'notifications':
				$target               = wc_get_endpoint_url( 'messages-notifications', '', $base );
				$remaining['section'] = 'notifications';
				break;
			case 'profile':
				$target = wc_get_endpoint_url( 'edit-account', '', $base );
				break;
			case 'addresses':
				$target = wc_get_endpoint_url( 'edit-address', '', $base );
				break;
			case 'overview':
			case '':
			default:
				$target = $base;
				break;
		}

		return ! empty( $remaining ) ? add_query_arg( $remaining, $target ) : $target;
	}

	/**
	 * Resolve the Client Brief page URL without hardcoding hostnames.
	 *
	 * @param array<string, string|int> $args Optional query arguments.
	 */
	public static function get_brief_url( array $args = array() ): string {
		$base = self::find_page_url(
			'client-brief',
			array( 'archondigital_client_brief' ),
			array( 'archondigital/client-brief' ),
			'page-client-brief'
		);

		return ! empty( $args ) ? add_query_arg( $args, $base ) : $base;
	}

	/**
	 * Resolve public Shop / Products catalog URL safely without empty or '#' fallbacks.
	 */
	public static function get_shop_url(): string {
		if ( function_exists( 'wc_get_page_id' ) && function_exists( 'wc_get_page_permalink' ) ) {
			$shop_id = (int) wc_get_page_id( 'shop' );
			if ( $shop_id > 0 && 'publish' === get_post_status( $shop_id ) ) {
				$permalink = wc_get_page_permalink( 'shop' );
				if ( is_string( $permalink ) && '' !== $permalink && '#' !== $permalink ) {
					return $permalink;
				}
			}
		}

		$products_page = get_page_by_path( 'products' );
		if ( $products_page instanceof \WP_Post && 'publish' === $products_page->post_status ) {
			$permalink = get_permalink( $products_page );
			if ( is_string( $permalink ) && '' !== $permalink ) {
				return $permalink;
			}
		}

		$shop_page = get_page_by_path( 'shop' );
		if ( $shop_page instanceof \WP_Post && 'publish' === $shop_page->post_status ) {
			$permalink = get_permalink( $shop_page );
			if ( is_string( $permalink ) && '' !== $permalink ) {
				return $permalink;
			}
		}

		if ( function_exists( 'get_post_type_archive_link' ) ) {
			$archive_link = get_post_type_archive_link( 'product' );
			if ( is_string( $archive_link ) && '' !== $archive_link && '#' !== $archive_link ) {
				return $archive_link;
			}
		}

		return home_url( '/products/' );
	}

	/**
	 * Locate published page URL by template, shortcode/block, or fallback slug.
	 *
	 * @param string   $fallback_slug   Expected slug.
	 * @param string[] $shortcodes      Shortcode tags to look for.
	 * @param string[] $blocks          Block names to look for.
	 * @param string   $template_slug   Theme custom template slug.
	 */
	private static function find_page_url(
		string $fallback_slug,
		array $shortcodes,
		array $blocks,
		string $template_slug
	): string {
		$page = get_page_by_path( $fallback_slug );
		if ( $page instanceof \WP_Post && 'publish' === $page->post_status ) {
			$permalink = get_permalink( $page );
			if ( is_string( $permalink ) && '' !== $permalink ) {
				return $permalink;
			}
		}

		$template_pages = get_pages(
			array(
				'meta_key'    => '_wp_page_template',
				'meta_value'  => $template_slug,
				'post_status' => 'publish',
				'number'      => 1,
			)
		);
		if ( ! empty( $template_pages ) && $template_pages[0] instanceof \WP_Post ) {
			$permalink = get_permalink( $template_pages[0] );
			if ( is_string( $permalink ) && '' !== $permalink ) {
				return $permalink;
			}
		}

		$all_pages = get_pages(
			array(
				'post_status' => 'publish',
				'number'      => 50,
			)
		);
		if ( is_array( $all_pages ) ) {
			foreach ( $all_pages as $candidate ) {
				if ( ! $candidate instanceof \WP_Post ) {
					continue;
				}
				foreach ( $shortcodes as $tag ) {
					if ( has_shortcode( $candidate->post_content, $tag ) ) {
						$permalink = get_permalink( $candidate );
						if ( is_string( $permalink ) && '' !== $permalink ) {
							return $permalink;
						}
					}
				}
				foreach ( $blocks as $block_name ) {
					if ( function_exists( 'has_block' ) && has_block( $block_name, $candidate ) ) {
						$permalink = get_permalink( $candidate );
						if ( is_string( $permalink ) && '' !== $permalink ) {
							return $permalink;
						}
					}
				}
			}
		}

		return home_url( '/' . trim( $fallback_slug, '/' ) . '/' );
	}

	/**
	 * Supported active service types for Client Brief and Service Requests.
	 *
	 * @return array<string, string>
	 */
	public static function get_service_types(): array {
		return array(
			'website_umkm'    => __( 'Website UMKM & Landing Page', 'archondigital-client-portal' ),
			'company_profile' => __( 'Company Profile', 'archondigital-client-portal' ),
			'ecommerce'       => __( 'Website E-Commerce', 'archondigital-client-portal' ),
			'custom_web_app'  => __( 'Custom Web Development', 'archondigital-client-portal' ),
		);
	}

	/**
	 * Resolve display label for any stored service_type (active or legacy).
	 * Preserves readability for historical Client Brief and Service Request records.
	 *
	 * @param string $service_type Stored service type key.
	 */
	public static function get_service_type_label( string $service_type ): string {
		$active = self::get_service_types();
		if ( isset( $active[ $service_type ] ) ) {
			return $active[ $service_type ];
		}

		$legacy = array(
			'landing_page'          => __( 'Landing Page (Arsip)', 'archondigital-client-portal' ),
			'umkm-landing'          => __( 'Website UMKM & Landing Page', 'archondigital-client-portal' ),
			'company-profile'       => __( 'Company Profile', 'archondigital-client-portal' ),
			'custom-web'            => __( 'Custom Web Development', 'archondigital-client-portal' ),
			'seo_optimization'      => __( 'SEO Optimization (Layanan Lama)', 'archondigital-client-portal' ),
			'vps_server_management' => __( 'VPS dan Server Management (Layanan Lama)', 'archondigital-client-portal' ),
			'digital_automation'    => __( 'Digital Automation (Layanan Lama)', 'archondigital-client-portal' ),
			'other'                 => __( 'Lainnya (Arsip)', 'archondigital-client-portal' ),
		);

		return $legacy[ $service_type ] ?? $service_type;
	}

	/**
	 * Budget estimate options for Client Brief aligned with public pricing packages.
	 *
	 * @return array<string, string>
	 */
	public static function get_budget_options(): array {
		return array(
			'starter_umkm'          => __( 'Starter UMKM — Rp500.000', 'archondigital-client-portal' ),
			'business_professional' => __( 'Business Professional — Rp1.500.000', 'archondigital-client-portal' ),
			'ecommerce_growth'      => __( 'E-Commerce Growth — Rp2.500.000', 'archondigital-client-portal' ),
			'custom_solution'       => __( 'Custom Solution — berdasarkan ruang lingkup kebutuhan', 'archondigital-client-portal' ),
		);
	}

	/**
	 * Resolve display label for any stored budget_estimate (active or legacy).
	 * Preserves readability for historical Client Brief records without re-exposing deprecated options.
	 *
	 * @param string $budget Stored budget key.
	 */
	public static function get_budget_label( string $budget ): string {
		$trimmed = trim( $budget );
		if ( '' === $trimmed ) {
			return '—';
		}

		$active = self::get_budget_options();
		if ( isset( $active[ $trimmed ] ) ) {
			return $active[ $trimmed ];
		}

		$legacy = array(
			'under_3m'   => __( 'Di bawah Rp 3.000.000 (Estimasi lama)', 'archondigital-client-portal' ),
			'3m_to_7m'   => __( 'Rp 3.000.000 – Rp 7.500.000 (Estimasi lama)', 'archondigital-client-portal' ),
			'7m_to_15m'  => __( 'Rp 7.500.000 – Rp 15.000.000 (Estimasi lama)', 'archondigital-client-portal' ),
			'above_15m'  => __( 'Di atas Rp 15.000.000 (Estimasi lama)', 'archondigital-client-portal' ),
			'to_discuss' => __( 'Perlu diskusi ruang lingkup terlebih dahulu (Estimasi lama)', 'archondigital-client-portal' ),
		);

		return $legacy[ $trimmed ] ?? $trimmed;
	}

	/**
	 * Target timeline options for Client Brief.
	 *
	 * @return array<string, string>
	 */
	public static function get_timeline_options(): array {
		return array(
			'1_2_weeks'   => __( '1–2 minggu kerja', 'archondigital-client-portal' ),
			'2_4_weeks'   => __( '2–4 minggu kerja', 'archondigital-client-portal' ),
			'1_2_months'  => __( '1–2 bulan', 'archondigital-client-portal' ),
			'phased'      => __( 'Bertahap sesuai kompleksitas sistem', 'archondigital-client-portal' ),
			'flexible'    => __( 'Fleksibel / belum ditentukan', 'archondigital-client-portal' ),
		);
	}

	/**
	 * Client Brief statuses.
	 *
	 * @return array<string, string>
	 */
	public static function get_brief_statuses(): array {
		return array(
			'submitted'      => __( 'Submitted', 'archondigital-client-portal' ),
			'under_review'   => __( 'Under Review', 'archondigital-client-portal' ),
			'need_more_info' => __( 'Need More Information', 'archondigital-client-portal' ),
			'approved'       => __( 'Approved', 'archondigital-client-portal' ),
			'rejected'       => __( 'Rejected', 'archondigital-client-portal' ),
			'converted'      => __( 'Converted', 'archondigital-client-portal' ),
		);
	}

	/**
	 * Service Request statuses.
	 *
	 * @return array<string, string>
	 */
	public static function get_request_statuses(): array {
		return array(
			'submitted'            => __( 'Submitted', 'archondigital-client-portal' ),
			'under_review'         => __( 'Under Review', 'archondigital-client-portal' ),
			'need_more_info'       => __( 'Need More Information', 'archondigital-client-portal' ),
			'quoted'               => __( 'Quoted', 'archondigital-client-portal' ),
			'approved'             => __( 'Approved', 'archondigital-client-portal' ),
			'rejected'             => __( 'Rejected', 'archondigital-client-portal' ),
			'converted_to_project' => __( 'Converted to Project', 'archondigital-client-portal' ),
		);
	}

	/**
	 * Project statuses.
	 *
	 * @return array<string, string>
	 */
	public static function get_project_statuses(): array {
		return array(
			'planning'    => __( 'Planning', 'archondigital-client-portal' ),
			'in_progress' => __( 'In Progress', 'archondigital-client-portal' ),
			'review'      => __( 'Review', 'archondigital-client-portal' ),
			'revision'    => __( 'Revision', 'archondigital-client-portal' ),
			'completed'   => __( 'Completed', 'archondigital-client-portal' ),
			'on_hold'     => __( 'On Hold', 'archondigital-client-portal' ),
		);
	}

	/**
	 * Map status key to CSS badge modifier class.
	 *
	 * @param string $status Status key.
	 */
	public static function get_status_badge_class( string $status ): string {
		$info    = array( 'submitted', 'under_review', 'planning', 'in_progress', 'quoted' );
		$warning = array( 'need_more_info', 'review', 'revision', 'on_hold' );
		$success = array( 'approved', 'completed', 'converted', 'converted_to_project' );
		$danger  = array( 'rejected' );

		if ( in_array( $status, $success, true ) ) {
			return 'ad-portal-badge--success';
		}
		if ( in_array( $status, $warning, true ) ) {
			return 'ad-portal-badge--warning';
		}
		if ( in_array( $status, $danger, true ) ) {
			return 'ad-portal-badge--danger';
		}
		if ( in_array( $status, $info, true ) ) {
			return 'ad-portal-badge--info';
		}

		return 'ad-portal-badge--neutral';
	}

	/**
	 * Generate a collision-resistant unique reference code.
	 *
	 * @param string $prefix Prefix like BRF, REQ, PRJ.
	 */
	public static function generate_reference( string $prefix ): string {
		$date   = gmdate( 'Ymd' );
		$random = strtoupper( substr( bin2hex( random_bytes( 4 ) ), 0, 6 ) );

		return strtoupper( $prefix ) . '-' . $date . '-' . $random;
	}

	/**
	 * Validate optional HTTP/HTTPS URL safely.
	 *
	 * @param string $raw_url Raw URL string.
	 */
	public static function sanitize_http_url( string $raw_url ): string {
		$trimmed = trim( $raw_url );
		if ( '' === $trimmed ) {
			return '';
		}

		$clean = esc_url_raw( $trimmed, array( 'http', 'https' ) );
		if ( '' === $clean ) {
			return '';
		}

		$scheme = wp_parse_url( $clean, PHP_URL_SCHEME );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return '';
		}

		return $clean;
	}

	/**
	 * Format MySQL DATETIME/DATE string cleanly using site timezone/format.
	 *
	 * @param string|null $datetime MySQL date/datetime string.
	 * @param bool        $with_time Include time portion.
	 */
	public static function format_date( ?string $datetime, bool $with_time = true ): string {
		if ( null === $datetime || '' === trim( $datetime ) || '0000-00-00' === substr( $datetime, 0, 10 ) ) {
			return '—';
		}

		$timestamp = strtotime( $datetime . ' UTC' );
		if ( false === $timestamp ) {
			return esc_html( $datetime );
		}

		$format = $with_time ? 'd M Y, H:i' : 'd M Y';

		return wp_date( $format, $timestamp );
	}

	/**
	 * Send email safely via wp_mail(), returning exact boolean status without throwing or faking delivery.
	 *
	 * @param string $to      Recipient email.
	 * @param string $subject Email subject.
	 * @param string $message Plain text email body.
	 */
	public static function send_mail_safe( string $to, string $subject, string $message ): bool {
		if ( ! is_email( $to ) ) {
			return false;
		}

		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		$sent    = wp_mail( $to, $subject, $message, $headers );

		return true === $sent;
	}

	/**
	 * Store transient flash notice scoped to a visitor token or user ID.
	 *
	 * @param string $scope   Unique scope key (e.g. 'auth', 'brief', 'portal_' . $user_id).
	 * @param string $type    Notice type: 'success' | 'warning' | 'error' | 'info'.
	 * @param string $message Notice text.
	 * @return string Flash key to pass via query arg.
	 */
	public static function set_flash( string $scope, string $type, string $message ): string {
		$token = bin2hex( random_bytes( 8 ) );
		set_transient(
			'ad_flash_' . $token,
			array(
				'scope'   => $scope,
				'type'    => $type,
				'message' => $message,
			),
			120
		);

		return $token;
	}

	/**
	 * Retrieve and delete flash notice once.
	 *
	 * @param string $expected_scope Expected scope name.
	 * @return array{type:string,message:string}|null
	 */
	public static function consume_flash( string $expected_scope ): ?array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only one-time flash token.
		if ( ! isset( $_GET['ad_notice'] ) ) {
			return null;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token = sanitize_key( wp_unslash( (string) $_GET['ad_notice'] ) );
		if ( '' === $token ) {
			return null;
		}

		$data = get_transient( 'ad_flash_' . $token );
		if ( ! is_array( $data ) || ( $data['scope'] ?? '' ) !== $expected_scope ) {
			return null;
		}

		delete_transient( 'ad_flash_' . $token );

		return array(
			'type'    => (string) ( $data['type'] ?? 'info' ),
			'message' => (string) ( $data['message'] ?? '' ),
		);
	}
}
