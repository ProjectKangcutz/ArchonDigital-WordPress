<?php
/**
 * Webhook REST endpoint stub for future payment gateway notifications.
 *
 * @package ArchonDigital\Payments\Webhooks
 */

declare(strict_types=1);

namespace ArchonDigital\Payments\Webhooks;

use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Class WebhookEndpointStub
 */
final class WebhookEndpointStub {

	/**
	 * REST namespace.
	 */
	public const REST_NAMESPACE = 'archondigital-payments/v1';

	/**
	 * Register REST API initialization hook.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register read-only admin status route as Stage 1 scaffold.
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
	 * Return Stage 1 payments foundation status.
	 */
	public function get_status(): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'plugin'  => 'archondigital-payments',
				'version' => ARCHONDIGITAL_PAYMENTS_VERSION,
				'stage'   => 'foundation',
				'active'  => false,
			),
			200
		);
	}
}
