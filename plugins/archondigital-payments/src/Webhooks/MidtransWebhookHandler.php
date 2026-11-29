<?php
/**
 * Secure Midtrans Webhook Notification Handler for WooCommerce Orders.
 *
 * Verifies SHA-512 signature_key, order ownership, currency, and nominal amount,
 * enforces idempotency, maps Midtrans statuses to WooCommerce order lifecycle,
 * and never exposes Server Key or grants access from browser redirects.
 *
 * @package ArchonDigital\Payments\Webhooks
 */

declare( strict_types=1 );

namespace ArchonDigital\Payments\Webhooks;

use ArchonDigital\Payments\Gateways\MidtransGateway;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Class MidtransWebhookHandler
 */
final class MidtransWebhookHandler {

	/**
	 * REST API namespace & route.
	 */
	public const REST_NAMESPACE = 'archondigital-payments/v1';
	public const REST_ROUTE     = '/midtrans/notification';

	/**
	 * Register REST API notification endpoint.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register public HTTPS webhook endpoint (authenticated via Midtrans SHA-512 signature).
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			self::REST_ROUTE,
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_notification' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Process incoming Midtrans payment notification.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 */
	public function handle_notification( WP_REST_Request $request ): WP_REST_Response {
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( MidtransGateway::class ) ) {
			return new WP_REST_Response( array( 'message' => 'WooCommerce unavailable.' ), 503 );
		}

		$gateway = $this->get_gateway_instance();
		if ( ! $gateway instanceof MidtransGateway ) {
			return new WP_REST_Response( array( 'message' => 'Midtrans gateway unavailable.' ), 503 );
		}

		$server_key = $gateway->get_server_key();
		if ( '' === $server_key ) {
			$gateway->log( 'error', 'Webhook rejected: Server Key is not configured.' );
			return new WP_REST_Response( array( 'message' => 'Gateway server key unconfigured.' ), 503 );
		}

		$payload = $request->get_json_params();
		if ( ! is_array( $payload ) || empty( $payload ) ) {
			$raw_body = (string) $request->get_body();
			if ( '' !== trim( $raw_body ) ) {
				$decoded_body = json_decode( $raw_body, true );
				if ( is_array( $decoded_body ) ) {
					$payload = $decoded_body;
				}
			}
		}

		if ( ! is_array( $payload ) || empty( $payload ) ) {
			$gateway->log( 'warning', 'Webhook rejected: invalid or empty JSON payload.' );
			return new WP_REST_Response( array( 'message' => 'Invalid JSON payload.' ), 400 );
		}

		$midtrans_order_id  = isset( $payload['order_id'] ) ? sanitize_text_field( (string) $payload['order_id'] ) : '';
		$status_code        = isset( $payload['status_code'] ) ? sanitize_text_field( (string) $payload['status_code'] ) : '';
		$gross_amount_raw   = isset( $payload['gross_amount'] ) ? trim( (string) $payload['gross_amount'] ) : '';
		$signature_key      = isset( $payload['signature_key'] ) ? sanitize_text_field( (string) $payload['signature_key'] ) : '';
		$transaction_status = isset( $payload['transaction_status'] ) ? sanitize_key( (string) $payload['transaction_status'] ) : '';
		$fraud_status       = isset( $payload['fraud_status'] ) ? sanitize_key( (string) $payload['fraud_status'] ) : '';
		$transaction_id     = isset( $payload['transaction_id'] ) ? sanitize_text_field( (string) $payload['transaction_id'] ) : '';
		$payment_type       = isset( $payload['payment_type'] ) ? sanitize_key( (string) $payload['payment_type'] ) : '';
		$currency           = isset( $payload['currency'] ) ? strtoupper( sanitize_text_field( (string) $payload['currency'] ) ) : '';
		$settled_at         = isset( $payload['settlement_time'] )
			? sanitize_text_field( (string) $payload['settlement_time'] )
			: ( isset( $payload['transaction_time'] ) ? sanitize_text_field( (string) $payload['transaction_time'] ) : '' );

		$gateway->log(
			'info',
			sprintf(
				'Webhook HTTP received: order_id=%s status=%s code=%s fraud=%s.',
				'' !== $midtrans_order_id ? $midtrans_order_id : '-',
				'' !== $transaction_status ? $transaction_status : '-',
				'' !== $status_code ? $status_code : '-',
				'' !== $fraud_status ? $fraud_status : '-'
			)
		);

		if ( '' === $midtrans_order_id || '' === $status_code || '' === $gross_amount_raw || '' === $signature_key || '' === $transaction_status ) {
			$gateway->log( 'warning', 'Webhook rejected: missing required notification fields.' );
			return new WP_REST_Response( array( 'message' => 'Missing required fields.' ), 400 );
		}

		// 1. Cryptographic SHA-512 signature verification using Server Key (never logged).
		$expected_signature = hash( 'sha512', $midtrans_order_id . $status_code . $gross_amount_raw . $server_key );
		if ( ! hash_equals( strtolower( $expected_signature ), strtolower( $signature_key ) ) ) {
			$gateway->log(
				'warning',
				sprintf( 'Webhook rejected: invalid SHA-512 signature for Midtrans order_id %s.', $midtrans_order_id )
			);
			return new WP_REST_Response( array( 'message' => 'Invalid signature.' ), 401 );
		}

		// 2. Match exact WooCommerce order via HPOS-compatible API.
		$order = $this->find_order_by_midtrans_id( $midtrans_order_id );
		if ( ! $order instanceof \WC_Order ) {
			$gateway->log(
				'warning',
				sprintf( 'Webhook rejected: matching WooCommerce order not found for %s.', $midtrans_order_id )
			);
			return new WP_REST_Response( array( 'message' => 'Order not found.' ), 404 );
		}

		if ( MidtransGateway::GATEWAY_ID !== $order->get_payment_method() ) {
			$gateway->log(
				'warning',
				sprintf( 'Webhook rejected: WC Order #%d payment method (%s) is not Midtrans.', $order->get_id(), $order->get_payment_method() )
			);
			return new WP_REST_Response( array( 'message' => 'Order payment method mismatch.' ), 400 );
		}

		// 3. Validate currency and gross amount against authoritative WooCommerce order total.
		if ( '' !== $currency && strtoupper( $order->get_currency() ) !== $currency ) {
			$gateway->log(
				'warning',
				sprintf(
					'Webhook rejected: currency mismatch for WC Order #%d (expected %s, received %s).',
					$order->get_id(),
					strtoupper( $order->get_currency() ),
					$currency
				)
			);
			$order->add_order_note(
				sprintf(
					/* translators: 1: received currency, 2: expected currency */
					__( 'Notifikasi Midtrans ditolak: mata uang tidak cocok (%1$s vs %2$s).', 'archondigital-payments' ),
					$currency,
					$order->get_currency()
				)
			);
			$order->save();
			return new WP_REST_Response( array( 'message' => 'Currency mismatch.' ), 400 );
		}

		$expected_amount = (int) round( (float) $order->get_total() );
		$received_amount = (int) round( (float) $gross_amount_raw );
		if ( $expected_amount !== $received_amount ) {
			$gateway->log(
				'error',
				sprintf(
					'Webhook rejected: amount mismatch for WC Order #%d (expected %d, received %d).',
					$order->get_id(),
					$expected_amount,
					$received_amount
				)
			);
			$order->add_order_note(
				sprintf(
					/* translators: 1: received amount, 2: expected amount */
					__( 'Notifikasi Midtrans ditolak: nominal transaksi tidak cocok (diterima %1$d, seharusnya %2$d).', 'archondigital-payments' ),
					$received_amount,
					$expected_amount
				)
			);
			$order->save();
			return new WP_REST_Response( array( 'message' => 'Amount mismatch.' ), 400 );
		}

		// 4. Short-lived lock + idempotency guard against duplicate or concurrent retries.
		// Return non-2xx (409) on lock contention so Midtrans retries instead of treating HTTP 202 as delivered.
		$lock_key = 'ad_midtrans_lock_' . $order->get_id();
		if ( false !== get_transient( $lock_key ) ) {
			$gateway->log(
				'warning',
				sprintf( 'Webhook lock active for WC Order #%d (%s %s); returning 409 for retry.', $order->get_id(), $midtrans_order_id, $transaction_status )
			);
			return new WP_REST_Response(
				array( 'message' => 'Concurrent notification in progress; please retry.' ),
				409,
				array( 'Retry-After' => '2' )
			);
		}
		set_transient( $lock_key, '1', 15 );

		try {
			$event_key        = $this->build_event_key( $transaction_id, $transaction_status, $fraud_status, $midtrans_order_id, $payload );
			$processed_events = $order->get_meta( MidtransGateway::META_PROCESSED_EVENTS, true );
			if ( ! is_array( $processed_events ) ) {
				$processed_events = array();
			}

			if ( in_array( $event_key, $processed_events, true ) ) {
				$gateway->log(
					'info',
					sprintf( 'Idempotent webhook skip for WC Order #%d (%s).', $order->get_id(), $event_key )
				);
				return new WP_REST_Response( array( 'status' => 'already_processed' ), 200 );
			}

			// Re-fetch fresh order inside lock to ensure latest HPOS state.
			$fresh_order = wc_get_order( $order->get_id() );
			if ( $fresh_order instanceof \WC_Order ) {
				$order = $fresh_order;
			}

			$result_status = $this->apply_midtrans_status(
				$order,
				$gateway,
				$midtrans_order_id,
				$transaction_id,
				$transaction_status,
				$fraud_status,
				$payment_type,
				$settled_at,
				$payload
			);

			if ( 'payment_failed' === $result_status ) {
				return new WP_REST_Response(
					array(
						'status'   => 'payment_completion_failed',
						'order_id' => $order->get_id(),
					),
					500
				);
			}

			$processed_events[] = $event_key;
			$order->update_meta_data( MidtransGateway::META_PROCESSED_EVENTS, array_values( array_unique( $processed_events ) ) );
			$order->save();

			return new WP_REST_Response(
				array(
					'status'   => $result_status,
					'order_id' => $order->get_id(),
				),
				200
			);
		} catch ( \Throwable $exception ) {
			$gateway->log(
				'error',
				sprintf(
					'Webhook exception while processing WC Order #%d (%s %s): %s',
					$order->get_id(),
					$midtrans_order_id,
					$transaction_status,
					$exception->getMessage()
				)
			);
			$order->add_order_note(
				sprintf(
					/* translators: 1: Midtrans status, 2: error message */
					__( 'Gagal memproses notifikasi Midtrans (%1$s): %2$s', 'archondigital-payments' ),
					$transaction_status,
					sanitize_text_field( $exception->getMessage() )
				)
			);
			$order->save();

			return new WP_REST_Response( array( 'message' => 'Internal error processing notification.' ), 500 );
		} finally {
			delete_transient( $lock_key );
		}
	}

	/**
	 * Apply verified Midtrans status onto the WooCommerce Order lifecycle.
	 *
	 * @param \WC_Order            $order              WooCommerce order.
	 * @param MidtransGateway      $gateway            Gateway instance.
	 * @param string               $midtrans_order_id  Midtrans order reference.
	 * @param string               $transaction_id     Midtrans transaction ID.
	 * @param string               $transaction_status Midtrans transaction_status.
	 * @param string               $fraud_status       Midtrans fraud_status.
	 * @param string               $payment_type       Midtrans payment_type.
	 * @param string               $settled_at         Settlement/transaction time string.
	 * @param array<string, mixed> $payload            Full verified notification payload.
	 */
	private function apply_midtrans_status(
		\WC_Order $order,
		MidtransGateway $gateway,
		string $midtrans_order_id,
		string $transaction_id,
		string $transaction_status,
		string $fraud_status,
		string $payment_type,
		string $settled_at,
		array $payload
	): string {
		$active_attempt_id = (string) $order->get_meta( MidtransGateway::META_ORDER_ID, true );
		$is_latest_attempt = '' === $active_attempt_id || $active_attempt_id === $midtrans_order_id;
		$already_paid      = $order->is_paid();

		if ( '' !== $transaction_id ) {
			$order->update_meta_data( MidtransGateway::META_TRANSACTION_ID, $transaction_id );
		}
		if ( '' !== $payment_type ) {
			$order->update_meta_data( MidtransGateway::META_PAYMENT_TYPE, $payment_type );
		}
		$order->update_meta_data( MidtransGateway::META_TRANSACTION_STATUS, $transaction_status );
		if ( '' !== $fraud_status ) {
			$order->update_meta_data( MidtransGateway::META_FRAUD_STATUS, $fraud_status );
		}

		// Handle refund / partial_refund notifications on already-paid orders.
		if ( in_array( $transaction_status, array( 'refund', 'partial_refund' ), true ) ) {
			return $this->process_midtrans_refund( $order, $gateway, $transaction_id, $transaction_status, $payload );
		}

		// Never downgrade an already paid order from stale attempt notifications.
		if ( $already_paid ) {
			$gateway->log(
				'info',
				sprintf( 'WC Order #%d already paid; skipping transition "%s" from %s.', $order->get_id(), $transaction_status, $midtrans_order_id )
			);
			return 'already_paid';
		}

		if ( 'capture' === $transaction_status ) {
			if ( 'accept' === $fraud_status ) {
				return $this->mark_order_paid( $order, $gateway, $midtrans_order_id, $transaction_id, $payment_type, $settled_at, 'capture' );
			}

			if ( 'deny' === $fraud_status ) {
				$order->update_status(
					'failed',
					sprintf(
						/* translators: %s: transaction ID */
						__( 'Pembayaran Midtrans ditolak oleh Fraud Detection System. Transaction ID: %s.', 'archondigital-payments' ),
						$transaction_id
					)
				);
				return 'denied';
			}

			$order->update_status(
				'on-hold',
				sprintf(
					/* translators: 1: fraud status, 2: transaction ID, 3: payment type */
					__( 'Pembayaran Midtrans capture ditahan (fraud_status: %1$s). Transaction ID: %2$s · Metode: %3$s.', 'archondigital-payments' ),
					'' !== $fraud_status ? $fraud_status : '-',
					$transaction_id,
					'' !== $payment_type ? $payment_type : '-'
				)
			);
			$gateway->log(
				'warning',
				sprintf( 'WC Order #%d placed on-hold for capture fraud_status="%s" (txn %s).', $order->get_id(), $fraud_status, $transaction_id )
			);
			return 'challenged';
		}

		if ( 'settlement' === $transaction_status ) {
			return $this->mark_order_paid( $order, $gateway, $midtrans_order_id, $transaction_id, $payment_type, $settled_at, 'settlement' );
		}

		if ( 'pending' === $transaction_status ) {
			if ( ! $order->has_status( 'pending' ) ) {
				$order->set_status( 'pending' );
			}
			$order->add_order_note(
				sprintf(
					/* translators: 1: Midtrans order ID, 2: payment type */
					__( 'Pembayaran Midtrans berstatus pending (menunggu pembayaran). Referensi: %1$s · Kanal: %2$s.', 'archondigital-payments' ),
					$midtrans_order_id,
					'' !== $payment_type ? $payment_type : '-'
				)
			);
			return 'pending';
		}

		if ( in_array( $transaction_status, array( 'deny', 'failure' ), true ) ) {
			if ( $is_latest_attempt ) {
				$order->update_status(
					'failed',
					sprintf(
						/* translators: 1: status, 2: transaction ID */
						__( 'Pembayaran Midtrans gagal (%1$s). Transaction ID: %2$s.', 'archondigital-payments' ),
						$transaction_status,
						$transaction_id
					)
				);
			}
			return 'failed';
		}

		if ( in_array( $transaction_status, array( 'cancel', 'expire' ), true ) ) {
			if ( $is_latest_attempt ) {
				$order->update_status(
					'cancelled',
					sprintf(
						/* translators: 1: status, 2: Midtrans order ID */
						__( 'Pembayaran Midtrans dibatalkan/kedaluwarsa (%1$s). Referensi: %2$s.', 'archondigital-payments' ),
						$transaction_status,
						$midtrans_order_id
					)
				);
			}
			return 'cancelled';
		}

		$gateway->log(
			'warning',
			sprintf( 'Webhook status "%s" ignored for WC Order #%d (%s).', $transaction_status, $order->get_id(), $midtrans_order_id )
		);

		return 'ignored';
	}

	/**
	 * Mark WooCommerce order as paid via official `payment_complete()` so WooCommerce
	 * handles digital/virtual order status and downloadable file permissions natively.
	 */
	private function mark_order_paid(
		\WC_Order $order,
		MidtransGateway $gateway,
		string $midtrans_order_id,
		string $transaction_id,
		string $payment_type,
		string $settled_at,
		string $source_status
	): string {
		if ( '' !== $settled_at ) {
			$order->update_meta_data( MidtransGateway::META_SETTLED_AT, $settled_at );
		}
		$order->update_meta_data( MidtransGateway::META_ORDER_ID, $midtrans_order_id );
		$order->save();

		$completed = $order->payment_complete( $transaction_id );
		if ( ! $completed && ! $order->is_paid() ) {
			$gateway->log(
				'error',
				sprintf(
					'WC Order #%d payment_complete() returned false for Midtrans %s (txn %s, current status %s).',
					$order->get_id(),
					$source_status,
					$transaction_id,
					$order->get_status()
				)
			);
			$order->add_order_note(
				sprintf(
					/* translators: 1: Midtrans status, 2: transaction ID, 3: WooCommerce status */
					__( 'Pembayaran Midtrans (%1$s, txn %2$s) terverifikasi, tetapi WooCommerce gagal menyelesaikan order dari status "%3$s".', 'archondigital-payments' ),
					$source_status,
					$transaction_id,
					$order->get_status()
				)
			);
			$order->save();
			return 'payment_failed';
		}

		$order->add_order_note(
			sprintf(
				/* translators: 1: Midtrans status, 2: transaction ID, 3: payment type */
				__( 'Pembayaran Midtrans terverifikasi (%1$s). Transaction ID: %2$s · Metode: %3$s.', 'archondigital-payments' ),
				$source_status,
				$transaction_id,
				'' !== $payment_type ? $payment_type : '-'
			)
		);

		$gateway->log(
			'info',
			sprintf(
				'WC Order #%d marked paid via %s (txn %s, wc_status=%s).',
				$order->get_id(),
				$source_status,
				$transaction_id,
				$order->get_status()
			)
		);

		return 'paid';
	}

	/**
	 * Synchronize Midtrans refund / partial_refund webhook notifications into WooCommerce refunds.
	 *
	 * @param \WC_Order            $order              WooCommerce order.
	 * @param MidtransGateway      $gateway            Gateway instance.
	 * @param string               $transaction_id     Midtrans transaction ID.
	 * @param string               $transaction_status `refund` or `partial_refund`.
	 * @param array<string, mixed> $payload            Notification payload.
	 */
	private function process_midtrans_refund(
		\WC_Order $order,
		MidtransGateway $gateway,
		string $transaction_id,
		string $transaction_status,
		array $payload
	): string {
		if ( $order->has_status( 'refunded' ) ) {
			return 'already_refunded';
		}

		$remaining = (float) $order->get_remaining_refund_amount();
		if ( $remaining <= 0.0 ) {
			return 'already_refunded';
		}

		$refund_amount = 0.0;
		if ( isset( $payload['refund_amount'] ) && is_numeric( $payload['refund_amount'] ) ) {
			$refund_amount = (float) $payload['refund_amount'];
		} elseif ( 'refund' === $transaction_status ) {
			$refund_amount = $remaining;
		}

		if ( $refund_amount <= 0.0 ) {
			return 'refund_noted';
		}

		// Midtrans sends cumulative refund_amount; compute delta against already refunded total in WooCommerce.
		$already_refunded = (float) $order->get_total_refunded();
		$delta_amount     = 'partial_refund' === $transaction_status
			? max( 0.0, min( $remaining, $refund_amount - $already_refunded ) )
			: min( $remaining, $refund_amount );

		if ( $delta_amount <= 0.0 ) {
			return 'already_refunded';
		}

		$wc_refund = wc_create_refund(
			array(
				'amount'         => $delta_amount,
				'reason'         => sprintf( 'Midtrans %s (%s)', $transaction_status, $transaction_id ),
				'order_id'       => $order->get_id(),
				'refund_payment' => false,
			)
		);

		if ( is_wp_error( $wc_refund ) ) {
			$gateway->log(
				'error',
				sprintf( 'Failed creating WC refund for Order #%d: %s', $order->get_id(), $wc_refund->get_error_message() )
			);
			return 'refund_error';
		}

		$order->add_order_note(
			sprintf(
				/* translators: 1: status, 2: formatted amount, 3: transaction ID */
				__( 'Sinkronisasi refund Midtrans (%1$s) sebesar Rp %2$s berhasil dicatat. Transaction ID: %3$s.', 'archondigital-payments' ),
				$transaction_status,
				number_format_i18n( $delta_amount ),
				$transaction_id
			)
		);

		return 'refunded';
	}

	/**
	 * Locate the matching WooCommerce Order safely (HPOS-compatible).
	 */
	private function find_order_by_midtrans_id( string $midtrans_order_id ): ?\WC_Order {
		if ( preg_match( '/^AD-(\d+)-/', $midtrans_order_id, $matches ) ) {
			$candidate_id = absint( $matches[1] );
			if ( $candidate_id > 0 ) {
				$order = wc_get_order( $candidate_id );
				if ( $order instanceof \WC_Order ) {
					$current = (string) $order->get_meta( MidtransGateway::META_ORDER_ID, true );
					$history = $order->get_meta( MidtransGateway::META_ORDER_ID_HISTORY, true );
					if ( $current === $midtrans_order_id || ( is_array( $history ) && in_array( $midtrans_order_id, $history, true ) ) ) {
						return $order;
					}
				}
			}
		}

		$orders = wc_get_orders(
			array(
				'limit'      => 1,
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- HPOS fallback lookup.
					array(
						'key'   => MidtransGateway::META_ORDER_ID,
						'value' => $midtrans_order_id,
					),
				),
			)
		);

		if ( is_array( $orders ) && ! empty( $orders ) && $orders[0] instanceof \WC_Order ) {
			return $orders[0];
		}

		return null;
	}

	/**
	 * Build deterministic idempotency key per Midtrans notification event.
	 *
	 * @param string               $transaction_id     Transaction ID.
	 * @param string               $transaction_status Transaction status.
	 * @param string               $fraud_status       Fraud status.
	 * @param string               $midtrans_order_id  Midtrans order ID.
	 * @param array<string, mixed> $payload            Full payload.
	 */
	private function build_event_key(
		string $transaction_id,
		string $transaction_status,
		string $fraud_status,
		string $midtrans_order_id,
		array $payload
	): string {
		$refund_suffix = '';
		if ( isset( $payload['refund_amount'] ) ) {
			$refund_suffix = ':' . sanitize_text_field( (string) $payload['refund_amount'] );
		}

		return implode(
			'|',
			array(
				$transaction_id,
				$transaction_status,
				$fraud_status,
				$midtrans_order_id . $refund_suffix,
			)
		);
	}

	/**
	 * Resolve registered MidtransGateway instance from WooCommerce.
	 */
	private function get_gateway_instance(): ?MidtransGateway {
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return null;
		}

		$gateways = WC()->payment_gateways()->payment_gateways();
		if ( isset( $gateways[ MidtransGateway::GATEWAY_ID ] ) && $gateways[ MidtransGateway::GATEWAY_ID ] instanceof MidtransGateway ) {
			return $gateways[ MidtransGateway::GATEWAY_ID ];
		}

		return new MidtransGateway();
	}
}
