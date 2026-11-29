<?php
/**
 * Admin-only REST status route for ArchonDigital Payments.
 *
 * @package ArchonDigital\Payments\Webhooks
 */

declare( strict_types=1 );

namespace ArchonDigital\Payments\Webhooks;

use ArchonDigital\Payments\Gateways\MidtransGateway;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Class WebhookEndpointStub
 */
final class WebhookEndpointStub {

	/**
	 * REST namespace.
	 */
	public const REST_NAMESPACE = MidtransWebhookHandler::REST_NAMESPACE;

	/**
	 * Register REST API initialization hook.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register read-only admin status route.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/status',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_status' ),
				'permission_callback' => static function (): bool {
					return current_user_can( 'manage_options' );
				},
			)
		);
	}

	/**
	 * Return Stage 6 payments status without exposing secrets.
	 */
	public function get_status(): WP_REST_Response {
		$settings = get_option( 'woocommerce_' . MidtransGateway::GATEWAY_ID . '_settings', array() );
		$enabled  = is_array( $settings ) && isset( $settings['enabled'] ) && 'yes' === $settings['enabled'];
		$env      = is_array( $settings ) && isset( $settings['environment'] ) && 'production' === $settings['environment'] ? 'production' : 'sandbox';

		return new WP_REST_Response(
			array(
				'plugin'      => 'archondigital-payments',
				'version'     => ARCHONDIGITAL_PAYMENTS_VERSION,
				'stage'       => 'midtrans-snap',
				'active'      => $enabled,
				'environment' => $env,
			),
			200
		);
	}
}
