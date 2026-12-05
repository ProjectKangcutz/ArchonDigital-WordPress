<?php
/**
 * Unit tests for PORTAL-01 Client Brief service types, pricing-aligned budget options,
 * server-side validation, and backward-compatible rendering of legacy Client Brief records.
 *
 * Compatible with PHPUnit when available and executable standalone via PHP CLI:
 *   php plugins/archondigital-client-portal/tests/Unit/ClientBriefAlignmentTest.php
 *
 * @package ArchonDigital\ClientPortal\Tests\Unit
 */

declare(strict_types=1);

namespace {
	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );
	}
	if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
		define( 'HOUR_IN_SECONDS', 3600 );
	}
	if ( ! defined( 'DAY_IN_SECONDS' ) ) {
		define( 'DAY_IN_SECONDS', 86400 );
	}

	if ( ! class_exists( 'WP_User' ) ) {
		class WP_User {
			public int $ID = 0;
			public string $display_name = '';
			public string $user_email = '';
		}
	}

	if ( ! class_exists( 'WP_Post' ) ) {
		class WP_Post {
			public string $post_status = 'publish';
			public string $post_content = '';
		}
	}

	if ( ! function_exists( '__' ) ) {
		function __( string $text, string $domain = 'default' ): string {
			return $text;
		}
	}
	if ( ! function_exists( 'esc_html' ) ) {
		function esc_html( string $text ): string {
			return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
		}
	}
	if ( ! function_exists( 'esc_html__' ) ) {
		function esc_html__( string $text, string $domain = 'default' ): string {
			return esc_html( $text );
		}
	}
	if ( ! function_exists( 'esc_attr' ) ) {
		function esc_attr( string $text ): string {
			return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
		}
	}
	if ( ! function_exists( 'esc_attr__' ) ) {
		function esc_attr__( string $text, string $domain = 'default' ): string {
			return esc_attr( $text );
		}
	}
	if ( ! function_exists( 'esc_textarea' ) ) {
		function esc_textarea( string $text ): string {
			return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
		}
	}
	if ( ! function_exists( 'esc_url' ) ) {
		function esc_url( string $url ): string {
			return $url;
		}
	}
	if ( ! function_exists( 'esc_url_raw' ) ) {
		function esc_url_raw( string $url, array $protocols = array() ): string {
			return filter_var( $url, FILTER_VALIDATE_URL ) ? $url : '';
		}
	}
	if ( ! function_exists( 'sanitize_key' ) ) {
		function sanitize_key( string $key ): string {
			return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) );
		}
	}
	if ( ! function_exists( 'sanitize_text_field' ) ) {
		function sanitize_text_field( string $str ): string {
			return trim( strip_tags( $str ) );
		}
	}
	if ( ! function_exists( 'sanitize_textarea_field' ) ) {
		function sanitize_textarea_field( string $str ): string {
			return trim( strip_tags( $str ) );
		}
	}
	if ( ! function_exists( 'sanitize_email' ) ) {
		function sanitize_email( string $email ): string {
			return (string) filter_var( trim( $email ), FILTER_SANITIZE_EMAIL );
		}
	}
	if ( ! function_exists( 'is_email' ) ) {
		function is_email( string $email ): bool|string {
			return filter_var( $email, FILTER_VALIDATE_EMAIL );
		}
	}
	if ( ! function_exists( 'wp_unslash' ) ) {
		function wp_unslash( mixed $value ): mixed {
			return $value;
		}
	}
	if ( ! function_exists( 'wp_parse_url' ) ) {
		function wp_parse_url( string $url, int $component = -1 ): mixed {
			return parse_url( $url, $component );
		}
	}
	if ( ! function_exists( 'selected' ) ) {
		function selected( mixed $selected, mixed $current = true, bool $display = true ): string {
			$result = ( (string) $selected === (string) $current ) ? ' selected="selected"' : '';
			if ( $display ) {
				echo $result;
			}
			return $result;
		}
	}
	if ( ! function_exists( 'is_user_logged_in' ) ) {
		function is_user_logged_in(): bool {
			return false;
		}
	}
	if ( ! function_exists( 'wp_get_current_user' ) ) {
		function wp_get_current_user(): WP_User {
			return new WP_User();
		}
	}
	if ( ! function_exists( 'get_transient' ) ) {
		function get_transient( string $transient ): mixed {
			return $GLOBALS['ad_brief_test_transients'][ $transient ] ?? false;
		}
	}
	if ( ! function_exists( 'set_transient' ) ) {
		function set_transient( string $transient, mixed $value, int $expiration = 0 ): bool {
			$GLOBALS['ad_brief_test_transients'][ $transient ] = $value;
			return true;
		}
	}
	if ( ! function_exists( 'delete_transient' ) ) {
		function delete_transient( string $transient ): bool {
			unset( $GLOBALS['ad_brief_test_transients'][ $transient ] );
			return true;
		}
	}
	if ( ! function_exists( 'admin_url' ) ) {
		function admin_url( string $path = '' ): string {
			return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
		}
	}
	if ( ! function_exists( 'home_url' ) ) {
		function home_url( string $path = '' ): string {
			return 'https://example.test/' . ltrim( $path, '/' );
		}
	}
	if ( ! function_exists( 'get_page_by_path' ) ) {
		function get_page_by_path( string $path ): ?WP_Post {
			return null;
		}
	}
	if ( ! function_exists( 'get_pages' ) ) {
		function get_pages( array $args = array() ): array {
			return array();
		}
	}
	if ( ! function_exists( 'wp_nonce_field' ) ) {
		function wp_nonce_field( string $action = '', string $name = '_wpnonce', bool $referer = true, bool $display = true ): string {
			$field = '<input type="hidden" name="' . esc_attr( $name ) . '" value="test_nonce" />';
			if ( $display ) {
				echo $field;
			}
			return $field;
		}
	}
	if ( ! function_exists( 'add_query_arg' ) ) {
		function add_query_arg( mixed $key, mixed $val = '', string $url = '' ): string {
			if ( is_array( $key ) ) {
				$base = (string) $val;
				return $base . '?' . http_build_query( $key );
			}
			return $url . '?' . $key . '=' . $val;
		}
	}
	if ( ! function_exists( 'wp_date' ) ) {
		function wp_date( string $format, int $timestamp ): string {
			return gmdate( $format, $timestamp );
		}
	}

	require_once dirname( __DIR__, 2 ) . '/src/Database/Schema.php';
	require_once dirname( __DIR__, 2 ) . '/src/Security/Roles.php';
	require_once dirname( __DIR__, 2 ) . '/src/Security/RateLimiter.php';
	require_once dirname( __DIR__, 2 ) . '/src/Support/PortalHelpers.php';
	require_once dirname( __DIR__, 2 ) . '/src/Repositories/BriefRepository.php';
	require_once dirname( __DIR__, 2 ) . '/src/Repositories/NotificationRepository.php';
	require_once dirname( __DIR__, 2 ) . '/src/Modules/AuthModule.php';
	require_once dirname( __DIR__, 2 ) . '/src/Modules/NotificationModule.php';
	require_once dirname( __DIR__, 2 ) . '/src/Modules/BriefModule.php';
}

namespace ArchonDigital\ClientPortal\Tests\Unit {
	use ArchonDigital\ClientPortal\Modules\BriefModule;
	use ArchonDigital\ClientPortal\Support\PortalHelpers;

	final class ClientBriefAlignmentRunner {

		public static function run( callable $assert ): void {
			$services = PortalHelpers::get_service_types();
			$assert(
				array(
					'website_umkm'    => 'Website UMKM & Landing Page',
					'company_profile' => 'Company Profile',
					'ecommerce'       => 'Website E-Commerce',
					'custom_web_app'  => 'Custom Web Development',
				) === $services,
				'get_service_types() exposes strictly the 4 official ArchonDigital services'
			);

			foreach ( array( 'seo_optimization', 'vps_server_management', 'digital_automation', 'other', 'landing_page' ) as $deprecated_service ) {
				$assert( ! array_key_exists( $deprecated_service, $services ), "Deprecated service {$deprecated_service} is removed from active options" );
			}

			$budgets = PortalHelpers::get_budget_options();
			$assert(
				array(
					'starter_umkm'          => 'Starter UMKM — Rp500.000',
					'business_professional' => 'Business Professional — Rp1.500.000',
					'ecommerce_growth'      => 'E-Commerce Growth — Rp2.500.000',
					'custom_solution'       => 'Custom Solution — berdasarkan ruang lingkup kebutuhan',
				) === $budgets,
				'get_budget_options() aligns strictly with the 4 public pricing packages'
			);

			foreach ( array( 'under_3m', '3m_to_7m', '7m_to_15m', 'above_15m', 'to_discuss' ) as $deprecated_budget ) {
				$assert( ! array_key_exists( $deprecated_budget, $budgets ), "Deprecated budget {$deprecated_budget} is removed from active options" );
			}

			// Legacy records remain human-readable when displayed.
			$assert( false !== strpos( PortalHelpers::get_service_type_label( 'seo_optimization' ), 'SEO Optimization' ), 'Legacy service seo_optimization resolves readable label' );
			$assert( false !== strpos( PortalHelpers::get_service_type_label( 'vps_server_management' ), 'VPS dan Server Management' ), 'Legacy service vps_server_management resolves readable label' );
			$assert( false !== strpos( PortalHelpers::get_service_type_label( 'digital_automation' ), 'Digital Automation' ), 'Legacy service digital_automation resolves readable label' );
			$assert( false !== strpos( PortalHelpers::get_budget_label( 'under_3m' ), 'Rp 3.000.000' ), 'Legacy budget under_3m resolves readable label' );
			$assert( '—' === PortalHelpers::get_budget_label( '' ), 'Empty budget displays em-dash' );

			// Form markup renders aligned options and omits deprecated options.
			$GLOBALS['ad_brief_test_transients'] = array();
			$module                              = new BriefModule();
			$html                                = $module->render_brief_form_markup( 'page' );

			$assert( false !== strpos( $html, 'Website UMKM &amp; Landing Page' ), 'Form renders Website UMKM & Landing Page' );
			$assert( false !== strpos( $html, 'Company Profile' ), 'Form renders Company Profile' );
			$assert( false !== strpos( $html, 'Website E-Commerce' ), 'Form renders Website E-Commerce' );
			$assert( false !== strpos( $html, 'Custom Web Development' ), 'Form renders Custom Web Development' );
			$assert( false !== strpos( $html, 'Starter UMKM — Rp500.000' ), 'Form renders Starter UMKM budget' );
			$assert( false !== strpos( $html, 'Business Professional — Rp1.500.000' ), 'Form renders Business Professional budget' );
			$assert( false !== strpos( $html, 'E-Commerce Growth — Rp2.500.000' ), 'Form renders E-Commerce Growth budget' );
			$assert( false !== strpos( $html, 'Custom Solution — berdasarkan ruang lingkup kebutuhan' ), 'Form renders Custom Solution budget' );
			$assert( false === strpos( $html, 'seo_optimization' ) && false === strpos( $html, 'SEO Optimization' ), 'Form excludes SEO Optimization' );
			$assert( false === strpos( $html, 'vps_server_management' ) && false === strpos( $html, 'VPS dan Server Management' ), 'Form excludes VPS & Server Management' );
			$assert( false === strpos( $html, 'digital_automation' ) && false === strpos( $html, 'Digital Automation' ), 'Form excludes Digital Automation' );
			$assert( false === strpos( $html, 'under_3m' ) && false === strpos( $html, '3m_to_7m' ), 'Form excludes deprecated budget ranges' );

			// Server-side validation checks.
			$ref_method = new \ReflectionMethod( BriefModule::class, 'validate_brief_fields' );
			$ref_method->setAccessible( true );

			$valid_err = $ref_method->invoke(
				$module,
				'Budi Santoso',
				'budi@example.com',
				'ecommerce',
				'Membutuhkan toko online WooCommerce dengan katalog produk dan pembayaran otomatis.',
				'Meningkatkan penjualan online produk UMKM secara terstruktur.',
				'Katalog produk, checkout Midtrans, dashboard pesanan.',
				'ecommerce_growth',
				'2_4_weeks',
				'',
				'',
				true
			);
			$assert( '' === $valid_err, 'Server-side validation accepts official service and package budget' );

			$rejected_service_err = $ref_method->invoke(
				$module,
				'Budi Santoso',
				'budi@example.com',
				'seo_optimization',
				'Membutuhkan optimasi kecepatan dan SEO website perusahaan.',
				'Meningkatkan trafik organik mesin pencari dalam 3 bulan.',
				'Audit SEO teknikal dan perbaikan metadata.',
				'starter_umkm',
				'2_4_weeks',
				'',
				'',
				true
			);
			$assert( '' !== $rejected_service_err, 'Server-side validation rejects deprecated service seo_optimization' );

			$rejected_budget_err = $ref_method->invoke(
				$module,
				'Budi Santoso',
				'budi@example.com',
				'company_profile',
				'Membutuhkan company profile korporat multi-halaman dengan editor Gutenberg.',
				'Membangun kredibilitas perusahaan di mata mitra bisnis.',
				'Halaman beranda, layanan, portfolio, dan kontak.',
				'under_3m',
				'2_4_weeks',
				'',
				'',
				true
			);
			$assert( '' !== $rejected_budget_err, 'Server-side validation rejects deprecated budget under_3m' );
		}
	}

	if ( class_exists( '\\PHPUnit\\Framework\\TestCase' ) ) {
		final class ClientBriefAlignmentTest extends \PHPUnit\Framework\TestCase {
			public function test_client_brief_alignment(): void {
				ClientBriefAlignmentRunner::run(
					function ( bool $cond, string $message ): void {
						$this->assertTrue( $cond, $message );
					}
				);
			}
		}
	} elseif ( PHP_SAPI === 'cli' && realpath( $_SERVER['SCRIPT_FILENAME'] ?? '' ) === __FILE__ ) {
		ClientBriefAlignmentRunner::run(
			static function ( bool $cond, string $message ): void {
				if ( ! $cond ) {
					fwrite( STDERR, "FAIL: {$message}\n" );
					exit( 1 );
				}
				fwrite( STDOUT, "PASS: {$message}\n" );
			}
		);
		fwrite( STDOUT, "All ClientBriefAlignment tests passed.\n" );
	}
}
