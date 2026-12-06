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

use ArchonDigital\Payments\Gateways\MidtransClient;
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
		$received_at = gmdate( 'c' );
		$diag        = array(
			'received_at'               => $received_at,
			'wc_order_id'               => '-',
			'midtrans_order_id'         => '-',
			'transaction_status'        => '-',
			'environment'               => '-',
			'server_key_source'         => '-',
			'server_key_fp'             => '-',
			'signature_key_source'      => '-',
			'signature_key_fp'          => '-',
			'signature_key_configured'  => 'no',
			'signature_same_as_server'  => 'no',
			'config_complete'           => 'no',
			'stage_fields'              => 'pending',
			'signature_verification'    => 'pending',
			'stage_order_match'         => 'pending',
			'currency_validation'       => 'pending',
			'amount_validation'         => 'pending',
			'status_api_verification'   => 'pending',
			'payment_complete'          => 'not_run',
		);

		$this->write_diagnostic_log( null, 'notice', 'webhook_entry', $diag );

		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( MidtransGateway::class ) ) {
			return $this->respond_with_log(
				null,
				'error',
				'woocommerce_unavailable',
				$diag,
				array( 'message' => 'WooCommerce unavailable.' ),
				503
			);
		}

		$gateway = $this->get_gateway_instance();
		if ( ! $gateway instanceof MidtransGateway ) {
			return $this->respond_with_log(
				null,
				'error',
				'gateway_unavailable',
				$diag,
				array( 'message' => 'Midtrans gateway unavailable.' ),
				503
			);
		}

		$key_diag                 = $gateway->get_server_key_diagnostics();
		$sig_diag                 = $gateway->get_signature_key_diagnostics();
		$diag['environment']      = $key_diag['environment'];
		$diag['server_key_source'] = $key_diag['source'];
		$diag['server_key_prefix'] = $key_diag['key_prefix_env'];
		$diag['server_key_fp']     = $key_diag['key_fingerprint'];
		$diag['config_complete']   = $key_diag['config_complete'] ? 'yes' : 'no';
		$diag['key_env_mismatch']  = $key_diag['env_mismatch'] ? 'yes' : 'no';

		$diag['signature_key_source']     = $sig_diag['source'];
		$diag['signature_key_fp']         = $sig_diag['key_fingerprint'];
		$diag['signature_key_len']        = (string) $sig_diag['key_len'];
		$diag['signature_key_configured'] = $sig_diag['config_complete'] ? 'yes' : 'no';
		$diag['signature_same_as_server'] = $sig_diag['same_as_server_key'] ? 'yes' : 'no';
		$diag['signature_other_env_only'] = $sig_diag['other_env_only'] ? 'yes' : 'no';

		$server_key = $gateway->get_server_key();
		if ( '' === $server_key ) {
			return $this->respond_with_log(
				$gateway,
				'error',
				'server_key_unconfigured',
				$diag,
				array( 'message' => 'Gateway server key unconfigured.' ),
				503
			);
		}

		$signature_secret_key = $gateway->get_signature_secret_key();
		if ( '' === $signature_secret_key ) {
			return $this->respond_with_log(
				$gateway,
				'error',
				'signature_secret_key_unconfigured',
				$diag,
				array( 'message' => 'Signature Secret Key unconfigured.' ),
				503
			);
		}

		$raw_body       = (string) $request->get_body();
		$payload_source = 'rest_json';
		$payload        = $request->get_json_params();
		if ( ! is_array( $payload ) || empty( $payload ) ) {
			if ( '' !== trim( $raw_body ) ) {
				$decoded_body = json_decode( $raw_body, true );
				if ( is_array( $decoded_body ) ) {
					$payload        = $decoded_body;
					$payload_source = 'raw_decode';
				}
			}
		}

		if ( ! is_array( $payload ) || empty( $payload ) ) {
			return $this->respond_with_log(
				$gateway,
				'warning',
				'invalid_json_payload',
				$diag,
				array( 'message' => 'Invalid JSON payload.' ),
				400
			);
		}

		// Preserve raw string representations from JSON payload for cryptographic SHA-512 verification
		// so sanitize_text_field() or numeric casting never alters octets or decimal formatting.
		$sig_order_id     = isset( $payload['order_id'] ) && is_scalar( $payload['order_id'] ) ? trim( (string) $payload['order_id'] ) : '';
		$sig_status_code  = isset( $payload['status_code'] ) && is_scalar( $payload['status_code'] ) ? trim( (string) $payload['status_code'] ) : '';
		$sig_gross_amount = self::extract_gross_amount_string( $payload, $raw_body );
		$sig_received     = isset( $payload['signature_key'] ) && is_scalar( $payload['signature_key'] ) ? trim( (string) $payload['signature_key'] ) : '';

		$midtrans_order_id  = sanitize_text_field( $sig_order_id );
		$status_code        = sanitize_text_field( $sig_status_code );
		$gross_amount_raw   = $sig_gross_amount;
		$transaction_status = isset( $payload['transaction_status'] ) ? sanitize_key( (string) $payload['transaction_status'] ) : '';
		$fraud_status       = isset( $payload['fraud_status'] ) ? sanitize_key( (string) $payload['fraud_status'] ) : '';
		$transaction_id     = isset( $payload['transaction_id'] ) ? sanitize_text_field( (string) $payload['transaction_id'] ) : '';
		$payment_type       = isset( $payload['payment_type'] ) ? sanitize_key( (string) $payload['payment_type'] ) : '';
		$currency           = isset( $payload['currency'] ) ? strtoupper( sanitize_text_field( (string) $payload['currency'] ) ) : '';
		$settled_at         = isset( $payload['settlement_time'] )
			? sanitize_text_field( (string) $payload['settlement_time'] )
			: ( isset( $payload['transaction_time'] ) ? sanitize_text_field( (string) $payload['transaction_time'] ) : '' );

		$dot_pos                    = strpos( $gross_amount_raw, '.' );
		$dec_places                 = false !== $dot_pos ? strlen( substr( $gross_amount_raw, $dot_pos + 1 ) ) : 0;
		$diag['midtrans_order_id']  = self::mask_order_id( $midtrans_order_id );
		$diag['order_id_len']       = (string) strlen( $sig_order_id );
		$diag['transaction_status'] = '' !== $transaction_status ? $transaction_status : '-';
		$diag['status_code']        = '' !== $status_code ? $status_code : '-';
		$diag['status_code_type']   = isset( $payload['status_code'] ) ? gettype( $payload['status_code'] ) : 'missing';
		$diag['status_code_len']    = (string) strlen( $sig_status_code );
		$diag['fraud_status']       = '' !== $fraud_status ? $fraud_status : '-';
		$diag['gross_amount_fmt']   = ( isset( $payload['gross_amount'] ) ? gettype( $payload['gross_amount'] ) : 'missing' )
			. ( false !== $dot_pos ? ':decimal' : ':integer' );
		$diag['gross_amount_len']   = (string) strlen( $sig_gross_amount );
		$diag['gross_amount_dec']   = (string) $dec_places;
		$diag['raw_body_len']       = (string) strlen( $raw_body );
		$diag['payload_source']     = $payload_source;
		$diag['server_key_len']     = (string) strlen( trim( $server_key ) );
		$diag['sig_received_len']   = (string) strlen( $sig_received );
		$diag['sig_received_hex']   = 1 === preg_match( '/^[0-9a-fA-F]{128}$/', $sig_received ) ? 'yes' : 'no';
		$diag['sig_received_fp']    = '' !== $sig_received ? 'sha256:' . substr( hash( 'sha256', strtolower( $sig_received ) ), 0, 8 ) : '-';

		$this->write_diagnostic_log( $gateway, 'notice', 'webhook_received', $diag );

		if ( '' === $sig_order_id || '' === $sig_status_code || '' === $sig_gross_amount || '' === $sig_received || '' === $transaction_status ) {
			$diag['stage_fields'] = 'failed';
			return $this->respond_with_log(
				$gateway,
				'warning',
				'missing_required_fields',
				$diag,
				array( 'message' => 'Missing required fields.' ),
				400
			);
		}
		$diag['stage_fields'] = 'valid';

		// 1. Cryptographic SHA-512 signature verification using dedicated Signature Secret Key (never Server Key fallback, never logged).
		$sig_check = self::verify_signature_fields(
			$sig_order_id,
			$sig_status_code,
			$sig_gross_amount,
			$sig_received,
			$signature_secret_key
		);

		if ( ! $sig_check['valid'] ) {
			$expected_sig_for_fp              = hash( 'sha512', trim( $sig_order_id ) . trim( $sig_status_code ) . trim( $sig_gross_amount ) . trim( $signature_secret_key ) );
			$server_key_sig                   = hash( 'sha512', trim( $sig_order_id ) . trim( $sig_status_code ) . trim( $sig_gross_amount ) . trim( $server_key ) );
			$diag['signature_verification']   = 'failed:' . $sig_check['reason'];
			$diag['sig_expected_fp']          = 'sha256:' . substr( hash( 'sha256', $expected_sig_for_fp ), 0, 8 );
			$diag['sig_matched_server_only']  = hash_equals( strtolower( $server_key_sig ), strtolower( trim( $sig_received ) ) ) ? 'yes' : 'no';
			return $this->respond_with_log(
				$gateway,
				'warning',
				'invalid_signature',
				$diag,
				array( 'message' => 'Invalid signature.' ),
				401
			);
		}

		$diag['signature_verification'] = 'valid';
		$this->write_diagnostic_log( $gateway, 'notice', 'signature_verified', $diag );

		// 2. Match exact WooCommerce order via HPOS-compatible API.
		$order = $this->find_order_by_midtrans_id( $midtrans_order_id );
		if ( ! $order instanceof \WC_Order ) {
			$diag['stage_order_match'] = 'not_found';
			return $this->respond_with_log(
				$gateway,
				'warning',
				'order_not_found',
				$diag,
				array( 'message' => 'Order not found.' ),
				404
			);
		}

		$diag['stage_order_match'] = 'matched';
		$diag['wc_order_id']       = '#' . (string) $order->get_id();

		if ( MidtransGateway::GATEWAY_ID !== $order->get_payment_method() ) {
			$diag['payment_method'] = $order->get_payment_method();
			return $this->respond_with_log(
				$gateway,
				'warning',
				'payment_method_mismatch',
				$diag,
				array( 'message' => 'Order payment method mismatch.' ),
				400
			);
		}

		// 3. Validate currency and gross amount against authoritative WooCommerce order total.
		if ( '' !== $currency && strtoupper( $order->get_currency() ) !== $currency ) {
			$diag['currency_validation'] = sprintf( 'mismatch(%s!=%s)', $currency, strtoupper( $order->get_currency() ) );
			$order->add_order_note(
				sprintf(
					/* translators: 1: received currency, 2: expected currency */
					__( 'Notifikasi Midtrans ditolak: mata uang tidak cocok (%1$s vs %2$s).', 'archondigital-payments' ),
					$currency,
					$order->get_currency()
				)
			);
			$order->save();
			return $this->respond_with_log(
				$gateway,
				'warning',
				'currency_mismatch',
				$diag,
				array( 'message' => 'Currency mismatch.' ),
				400
			);
		}

		$diag['currency_validation'] = '' !== $currency ? 'valid' : 'omitted_ok';

		$expected_amount = (int) round( (float) $order->get_total() );
		$received_amount = (int) round( (float) $gross_amount_raw );
		if ( $expected_amount !== $received_amount ) {
			$diag['amount_validation'] = sprintf( 'mismatch(%d!=%d)', $received_amount, $expected_amount );
			$order->add_order_note(
				sprintf(
					/* translators: 1: received amount, 2: expected amount */
					__( 'Notifikasi Midtrans ditolak: nominal transaksi tidak cocok (diterima %1$d, seharusnya %2$d).', 'archondigital-payments' ),
					$received_amount,
					$expected_amount
				)
			);
			$order->save();
			return $this->respond_with_log(
				$gateway,
				'error',
				'amount_mismatch',
				$diag,
				array( 'message' => 'Amount mismatch.' ),
				400
			);
		}

		$diag['amount_validation'] = 'valid';
		$this->write_diagnostic_log( $gateway, 'notice', 'amount_currency_validated', $diag );

		// 4. Atomic lock + idempotency guard against duplicate or concurrent retries.
		// Return non-2xx (409) on lock contention so Midtrans retries instead of treating HTTP 202 as delivered.
		$locked_order_id = $order->get_id();
		$lock_token      = $this->acquire_order_lock( $locked_order_id, 15 );
		if ( null === $lock_token ) {
			return $this->respond_with_log(
				$gateway,
				'warning',
				'concurrent_lock_active',
				$diag,
				array( 'message' => 'Concurrent notification in progress; please retry.' ),
				409,
				array( 'Retry-After' => '2' )
			);
		}

		try {
			// Re-fetch fresh order inside lock to ensure latest HPOS state before idempotency checks.
			$fresh_order = wc_get_order( $locked_order_id );
			if ( $fresh_order instanceof \WC_Order ) {
				$order = $fresh_order;
			}

			$event_key        = $this->build_event_key( $transaction_id, $transaction_status, $fraud_status, $midtrans_order_id, $payload );
			$processed_events = $order->get_meta( MidtransGateway::META_PROCESSED_EVENTS, true );
			if ( ! is_array( $processed_events ) ) {
				$processed_events = array();
			}

			if ( in_array( $event_key, $processed_events, true ) ) {
				$diag['payment_complete'] = 'skipped_idempotent';
				$diag['wc_status']        = $order->get_status();
				return $this->respond_with_log(
					$gateway,
					'notice',
					'idempotent_skip',
					$diag,
					array( 'status' => 'already_processed' ),
					200
				);
			}

			if ( ! in_array( $transaction_status, array( 'refund', 'partial_refund' ), true ) && $order->is_paid() ) {
				$diag['payment_complete'] = 'skipped_already_paid';
				$diag['wc_status']        = $order->get_status();
				return $this->respond_with_log(
					$gateway,
					'notice',
					'already_paid_skip',
					$diag,
					array(
						'status'   => 'already_paid',
						'order_id' => $order->get_id(),
					),
					200
				);
			}

			// 5. Server-to-server cross-check against Midtrans Core v2 Get Status API using Server Key.
			$status_api_error = $this->verify_transaction_via_status_api(
				$gateway,
				$server_key,
				$order,
				$midtrans_order_id,
				$expected_amount,
				$transaction_status,
				$fraud_status,
				$diag
			);

			if ( $status_api_error instanceof WP_REST_Response ) {
				return $status_api_error;
			}

			$diag['status_api_verification'] = 'verified';
			$this->write_diagnostic_log( $gateway, 'notice', 'status_api_verified', $diag );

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
				$diag['payment_complete'] = 'returned_false';
				$diag['wc_status']        = $order->get_status();
				return $this->respond_with_log(
					$gateway,
					'error',
					'payment_completion_failed',
					$diag,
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

			$diag['payment_complete'] = 'paid' === $result_status ? 'success' : 'not_applicable_' . $result_status;
			$diag['wc_status']        = $order->get_status();

			return $this->respond_with_log(
				$gateway,
				'notice',
				'webhook_processed',
				$diag,
				array(
					'status'   => $result_status,
					'order_id' => $order->get_id(),
				),
				200
			);
		} catch ( \Throwable $exception ) {
			$diag['payment_complete'] = 'exception';
			$diag['error']            = sanitize_text_field( $exception->getMessage() );
			$order->add_order_note(
				sprintf(
					/* translators: 1: Midtrans status, 2: error message */
					__( 'Gagal memproses notifikasi Midtrans (%1$s): %2$s', 'archondigital-payments' ),
					$transaction_status,
					sanitize_text_field( $exception->getMessage() )
				)
			);
			$order->save();

			return $this->respond_with_log(
				$gateway,
				'error',
				'webhook_exception',
				$diag,
				array( 'message' => 'Internal error processing notification.' ),
				500
			);
		} finally {
			$this->release_order_lock( $locked_order_id, $lock_token );
		}
	}

	/**
	 * Reconcile a single WooCommerce order against Midtrans Core v2 Get Status API using active Server Key.
	 *
	 * Reads Midtrans Order ID, expected amount, and currency strictly from the WooCommerce Order object,
	 * enforces locking and idempotency, never assumes settlement, never modifies order data on unverified/non-paid
	 * statuses, and completes payment exclusively via `$order->payment_complete()`.
	 *
	 * @param int $wc_order_id WooCommerce Order ID.
	 * @return array<string, mixed> Non-secret reconciliation result summary.
	 */
	public function reconcile_order( int $wc_order_id ): array {
		$order_id = absint( $wc_order_id );
		$diag     = array(
			'reconciled_at'           => gmdate( 'c' ),
			'wc_order_id'             => $order_id > 0 ? '#' . (string) $order_id : '-',
			'midtrans_order_id'       => '-',
			'environment'             => '-',
			'server_key_source'       => '-',
			'server_key_fp'           => '-',
			'status_api_verification' => 'pending',
			'payment_complete'        => 'not_run',
		);

		if ( $order_id <= 0 ) {
			return array(
				'ok'                   => false,
				'status'               => 'invalid_order_id',
				'wc_order_id'          => 0,
				'midtrans_order_id'    => '-',
				'environment'          => '-',
				'server_key_source'    => '-',
				'server_key_fp'        => '-',
				'midtrans_status'      => '-',
				'fraud_status'         => '-',
				'transaction_id'       => '',
				'wc_status'            => '-',
				'payment_complete_ran' => false,
				'message'              => __( 'ID Order WooCommerce tidak valid.', 'archondigital-payments' ),
			);
		}

		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( MidtransGateway::class ) ) {
			return array(
				'ok'                   => false,
				'status'               => 'woocommerce_unavailable',
				'wc_order_id'          => $order_id,
				'midtrans_order_id'    => '-',
				'environment'          => '-',
				'server_key_source'    => '-',
				'server_key_fp'        => '-',
				'midtrans_status'      => '-',
				'fraud_status'         => '-',
				'transaction_id'       => '',
				'wc_status'            => '-',
				'payment_complete_ran' => false,
				'message'              => __( 'WooCommerce atau gateway Midtrans belum aktif.', 'archondigital-payments' ),
			);
		}

		$gateway = $this->get_gateway_instance();
		if ( ! $gateway instanceof MidtransGateway ) {
			return array(
				'ok'                   => false,
				'status'               => 'gateway_unavailable',
				'wc_order_id'          => $order_id,
				'midtrans_order_id'    => '-',
				'environment'          => '-',
				'server_key_source'    => '-',
				'server_key_fp'        => '-',
				'midtrans_status'      => '-',
				'fraud_status'         => '-',
				'transaction_id'       => '',
				'wc_status'            => '-',
				'payment_complete_ran' => false,
				'message'              => __( 'Instance MidtransGateway tidak tersedia.', 'archondigital-payments' ),
			);
		}

		$key_diag                  = $gateway->get_server_key_diagnostics();
		$diag['environment']       = $key_diag['environment'];
		$diag['server_key_source'] = $key_diag['source'];
		$diag['server_key_fp']     = $key_diag['key_fingerprint'];

		$server_key = $gateway->get_server_key();
		if ( '' === $server_key ) {
			$this->write_diagnostic_log( $gateway, 'error', 'reconcile_server_key_unconfigured', $diag );
			return array(
				'ok'                   => false,
				'status'               => 'server_key_unconfigured',
				'wc_order_id'          => $order_id,
				'midtrans_order_id'    => '-',
				'environment'          => $key_diag['environment'],
				'server_key_source'    => $key_diag['source'],
				'server_key_fp'        => $key_diag['key_fingerprint'],
				'midtrans_status'      => '-',
				'fraud_status'         => '-',
				'transaction_id'       => '',
				'wc_status'            => '-',
				'payment_complete_ran' => false,
				'message'              => __( 'Server Key Midtrans aktif belum dikonfigurasi.', 'archondigital-payments' ),
			);
		}

		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order ) {
			$this->write_diagnostic_log( $gateway, 'warning', 'reconcile_order_not_found', $diag );
			return array(
				'ok'                   => false,
				'status'               => 'order_not_found',
				'wc_order_id'          => $order_id,
				'midtrans_order_id'    => '-',
				'environment'          => $key_diag['environment'],
				'server_key_source'    => $key_diag['source'],
				'server_key_fp'        => $key_diag['key_fingerprint'],
				'midtrans_status'      => '-',
				'fraud_status'         => '-',
				'transaction_id'       => '',
				'wc_status'            => '-',
				'payment_complete_ran' => false,
				'message'              => __( 'Order WooCommerce tidak ditemukan.', 'archondigital-payments' ),
			);
		}

		if ( MidtransGateway::GATEWAY_ID !== $order->get_payment_method() ) {
			$this->write_diagnostic_log( $gateway, 'warning', 'reconcile_payment_method_mismatch', $diag );
			return array(
				'ok'                   => false,
				'status'               => 'payment_method_mismatch',
				'wc_order_id'          => $order->get_id(),
				'midtrans_order_id'    => '-',
				'environment'          => $key_diag['environment'],
				'server_key_source'    => $key_diag['source'],
				'server_key_fp'        => $key_diag['key_fingerprint'],
				'midtrans_status'      => '-',
				'fraud_status'         => '-',
				'transaction_id'       => '',
				'wc_status'            => $order->get_status(),
				'payment_complete_ran' => false,
				'message'              => __( 'Metode pembayaran order bukan Midtrans Snap (ArchonDigital).', 'archondigital-payments' ),
			);
		}

		$midtrans_order_id         = trim( (string) $order->get_meta( MidtransGateway::META_ORDER_ID, true ) );
		$diag['midtrans_order_id'] = self::mask_order_id( $midtrans_order_id );

		if ( $order->is_paid() ) {
			$diag['payment_complete'] = 'skipped_already_paid';
			$this->write_diagnostic_log( $gateway, 'notice', 'reconcile_already_paid', $diag );
			return array(
				'ok'                   => true,
				'status'               => 'already_paid',
				'wc_order_id'          => $order->get_id(),
				'midtrans_order_id'    => $midtrans_order_id,
				'environment'          => $key_diag['environment'],
				'server_key_source'    => $key_diag['source'],
				'server_key_fp'        => $key_diag['key_fingerprint'],
				'midtrans_status'      => (string) $order->get_meta( MidtransGateway::META_TRANSACTION_STATUS, true ),
				'fraud_status'         => (string) $order->get_meta( MidtransGateway::META_FRAUD_STATUS, true ),
				'transaction_id'       => (string) $order->get_meta( MidtransGateway::META_TRANSACTION_ID, true ),
				'wc_status'            => $order->get_status(),
				'payment_complete_ran' => false,
				'message'              => __( 'Order WooCommerce sudah berstatus dibayar; tidak ada perubahan.', 'archondigital-payments' ),
			);
		}

		$order_env = trim( (string) $order->get_meta( MidtransGateway::META_ENV, true ) );
		if ( '' !== $order_env && $order_env !== $gateway->environment ) {
			$this->write_diagnostic_log( $gateway, 'warning', 'reconcile_environment_mismatch', $diag );
			return array(
				'ok'                   => false,
				'status'               => 'environment_mismatch',
				'wc_order_id'          => $order->get_id(),
				'midtrans_order_id'    => $midtrans_order_id,
				'environment'          => $key_diag['environment'],
				'server_key_source'    => $key_diag['source'],
				'server_key_fp'        => $key_diag['key_fingerprint'],
				'midtrans_status'      => '-',
				'fraud_status'         => '-',
				'transaction_id'       => '',
				'wc_status'            => $order->get_status(),
				'payment_complete_ran' => false,
				'message'              => sprintf(
					/* translators: 1: order environment, 2: active gateway environment */
					__( 'Environment order (%1$s) tidak cocok dengan environment gateway aktif (%2$s).', 'archondigital-payments' ),
					strtoupper( $order_env ),
					strtoupper( $gateway->environment )
				),
			);
		}

		if ( '' === $midtrans_order_id ) {
			$this->write_diagnostic_log( $gateway, 'warning', 'reconcile_missing_midtrans_order_id', $diag );
			return array(
				'ok'                   => false,
				'status'               => 'missing_midtrans_order_id',
				'wc_order_id'          => $order->get_id(),
				'midtrans_order_id'    => '-',
				'environment'          => $key_diag['environment'],
				'server_key_source'    => $key_diag['source'],
				'server_key_fp'        => $key_diag['key_fingerprint'],
				'midtrans_status'      => '-',
				'fraud_status'         => '-',
				'transaction_id'       => '',
				'wc_status'            => $order->get_status(),
				'payment_complete_ran' => false,
				'message'              => __( 'Metadata _archondigital_midtrans_order_id tidak tersedia pada order ini.', 'archondigital-payments' ),
			);
		}

		$expected_amount = (int) round( (float) $order->get_total() );
		if ( $expected_amount <= 0 ) {
			return array(
				'ok'                   => false,
				'status'               => 'invalid_order_amount',
				'wc_order_id'          => $order->get_id(),
				'midtrans_order_id'    => $midtrans_order_id,
				'environment'          => $key_diag['environment'],
				'server_key_source'    => $key_diag['source'],
				'server_key_fp'        => $key_diag['key_fingerprint'],
				'midtrans_status'      => '-',
				'fraud_status'         => '-',
				'transaction_id'       => '',
				'wc_status'            => $order->get_status(),
				'payment_complete_ran' => false,
				'message'              => __( 'Nominal order WooCommerce tidak valid untuk rekonsiliasi.', 'archondigital-payments' ),
			);
		}

		$locked_order_id = $order->get_id();
		$lock_token      = $this->acquire_order_lock( $locked_order_id, 15 );
		if ( null === $lock_token ) {
			return array(
				'ok'                   => false,
				'status'               => 'concurrent_lock_active',
				'wc_order_id'          => $order->get_id(),
				'midtrans_order_id'    => $midtrans_order_id,
				'environment'          => $key_diag['environment'],
				'server_key_source'    => $key_diag['source'],
				'server_key_fp'        => $key_diag['key_fingerprint'],
				'midtrans_status'      => '-',
				'fraud_status'         => '-',
				'transaction_id'       => '',
				'wc_status'            => $order->get_status(),
				'payment_complete_ran' => false,
				'message'              => __( 'Proses sinkronisasi lain sedang berjalan untuk order ini. Coba beberapa detik lagi.', 'archondigital-payments' ),
			);
		}

		try {
			$fresh_order = wc_get_order( $order->get_id() );
			if ( $fresh_order instanceof \WC_Order ) {
				$order = $fresh_order;
			}

			if ( $order->is_paid() ) {
				$diag['payment_complete'] = 'skipped_already_paid';
				$this->write_diagnostic_log( $gateway, 'notice', 'reconcile_already_paid', $diag );
				return array(
					'ok'                   => true,
					'status'               => 'already_paid',
					'wc_order_id'          => $order->get_id(),
					'midtrans_order_id'    => $midtrans_order_id,
					'environment'          => $key_diag['environment'],
					'server_key_source'    => $key_diag['source'],
					'server_key_fp'        => $key_diag['key_fingerprint'],
					'midtrans_status'      => (string) $order->get_meta( MidtransGateway::META_TRANSACTION_STATUS, true ),
					'fraud_status'         => (string) $order->get_meta( MidtransGateway::META_FRAUD_STATUS, true ),
					'transaction_id'       => (string) $order->get_meta( MidtransGateway::META_TRANSACTION_ID, true ),
					'wc_status'            => $order->get_status(),
					'payment_complete_ran' => false,
					'message'              => __( 'Order WooCommerce sudah berstatus dibayar; tidak ada perubahan.', 'archondigital-payments' ),
				);
			}

			$validation = $this->fetch_and_validate_status_api(
				$gateway,
				$server_key,
				$order,
				$midtrans_order_id,
				$expected_amount,
				null,
				null,
				$diag,
				false
			);

			if ( empty( $validation['valid'] ) ) {
				$this->write_diagnostic_log( $gateway, 'warning', 'reconcile_' . (string) $validation['event'], $diag );
				return array(
					'ok'                   => false,
					'status'               => (string) $validation['reason'],
					'http_status'          => (int) $validation['http_status'],
					'wc_order_id'          => $order->get_id(),
					'midtrans_order_id'    => $midtrans_order_id,
					'environment'          => $key_diag['environment'],
					'server_key_source'    => $key_diag['source'],
					'server_key_fp'        => $key_diag['key_fingerprint'],
					'midtrans_status'      => '-',
					'fraud_status'         => '-',
					'transaction_id'       => '',
					'wc_status'            => $order->get_status(),
					'payment_complete_ran' => false,
					'message'              => (string) $validation['message'],
				);
			}

			$remote             = is_array( $validation['payload'] ) ? $validation['payload'] : array();
			$remote_txn_status  = (string) ( $validation['transaction_status'] ?? '' );
			$remote_fraud       = (string) ( $validation['fraud_status'] ?? '' );
			$remote_txn_id      = isset( $remote['transaction_id'] ) ? sanitize_text_field( (string) $remote['transaction_id'] ) : '';
			$remote_pay_type    = isset( $remote['payment_type'] ) ? sanitize_key( (string) $remote['payment_type'] ) : '';
			$remote_settled_at  = isset( $remote['settlement_time'] )
				? sanitize_text_field( (string) $remote['settlement_time'] )
				: ( isset( $remote['transaction_time'] ) ? sanitize_text_field( (string) $remote['transaction_time'] ) : '' );

			$diag['status_api_verification'] = 'verified';
			$diag['transaction_status']      = '' !== $remote_txn_status ? $remote_txn_status : '-';
			$diag['fraud_status']            = '' !== $remote_fraud ? $remote_fraud : '-';

			$is_settled_paid = 'settlement' === $remote_txn_status
				|| ( 'capture' === $remote_txn_status && 'accept' === $remote_fraud );

			if ( ! $is_settled_paid ) {
				$this->write_diagnostic_log( $gateway, 'notice', 'reconcile_not_settled', $diag );
				return array(
					'ok'                   => false,
					'status'               => 'not_settled',
					'wc_order_id'          => $order->get_id(),
					'midtrans_order_id'    => $midtrans_order_id,
					'environment'          => $key_diag['environment'],
					'server_key_source'    => $key_diag['source'],
					'server_key_fp'        => $key_diag['key_fingerprint'],
					'midtrans_status'      => '' !== $remote_txn_status ? $remote_txn_status : '-',
					'fraud_status'         => '' !== $remote_fraud ? $remote_fraud : '-',
					'transaction_id'       => $remote_txn_id,
					'wc_status'            => $order->get_status(),
					'payment_complete_ran' => false,
					'message'              => sprintf(
						/* translators: %s: Midtrans transaction_status */
						__( 'Transaksi Midtrans belum berstatus dibayar yang sah (status API: %s). Order tidak diubah.', 'archondigital-payments' ),
						'' !== $remote_txn_status ? $remote_txn_status : '-'
					),
				);
			}

			$event_key        = $this->build_event_key( $remote_txn_id, $remote_txn_status, $remote_fraud, $midtrans_order_id, $remote );
			$processed_events = $order->get_meta( MidtransGateway::META_PROCESSED_EVENTS, true );
			if ( ! is_array( $processed_events ) ) {
				$processed_events = array();
			}

			if ( in_array( $event_key, $processed_events, true ) ) {
				$diag['payment_complete'] = 'skipped_idempotent';
				$this->write_diagnostic_log( $gateway, 'notice', 'reconcile_idempotent_skip', $diag );
				return array(
					'ok'                   => true,
					'status'               => 'already_processed',
					'wc_order_id'          => $order->get_id(),
					'midtrans_order_id'    => $midtrans_order_id,
					'environment'          => $key_diag['environment'],
					'server_key_source'    => $key_diag['source'],
					'server_key_fp'        => $key_diag['key_fingerprint'],
					'midtrans_status'      => $remote_txn_status,
					'fraud_status'         => $remote_fraud,
					'transaction_id'       => $remote_txn_id,
					'wc_status'            => $order->get_status(),
					'payment_complete_ran' => false,
					'message'              => __( 'Event pembayaran ini sudah pernah diproses sebelumnya (idempoten).', 'archondigital-payments' ),
				);
			}

			$result_status = $this->apply_midtrans_status(
				$order,
				$gateway,
				$midtrans_order_id,
				$remote_txn_id,
				$remote_txn_status,
				$remote_fraud,
				$remote_pay_type,
				$remote_settled_at,
				$remote
			);

			if ( 'payment_failed' === $result_status ) {
				$diag['payment_complete'] = 'returned_false';
				$diag['wc_status']        = $order->get_status();
				$this->write_diagnostic_log( $gateway, 'error', 'reconcile_payment_completion_failed', $diag );
				return array(
					'ok'                   => false,
					'status'               => 'payment_completion_failed',
					'wc_order_id'          => $order->get_id(),
					'midtrans_order_id'    => $midtrans_order_id,
					'environment'          => $key_diag['environment'],
					'server_key_source'    => $key_diag['source'],
					'server_key_fp'        => $key_diag['key_fingerprint'],
					'midtrans_status'      => $remote_txn_status,
					'fraud_status'         => $remote_fraud,
					'transaction_id'       => $remote_txn_id,
					'wc_status'            => $order->get_status(),
					'payment_complete_ran' => false,
					'message'              => __( 'WooCommerce payment_complete() gagal menyelesaikan order.', 'archondigital-payments' ),
				);
			}

			$processed_events[] = $event_key;
			$order->update_meta_data( MidtransGateway::META_PROCESSED_EVENTS, array_values( array_unique( $processed_events ) ) );
			$order->add_order_note(
				sprintf(
					/* translators: 1: Midtrans order ID, 2: Midtrans status */
					__( 'Rekonsiliasi administrator via Midtrans Get Status API berhasil untuk %1$s (status: %2$s).', 'archondigital-payments' ),
					$midtrans_order_id,
					$remote_txn_status
				)
			);
			$order->save();

			$diag['payment_complete'] = 'paid' === $result_status ? 'success' : 'not_applicable_' . $result_status;
			$diag['wc_status']        = $order->get_status();
			$this->write_diagnostic_log( $gateway, 'notice', 'reconcile_completed', $diag );

			return array(
				'ok'                   => true,
				'status'               => $result_status,
				'wc_order_id'          => $order->get_id(),
				'midtrans_order_id'    => $midtrans_order_id,
				'environment'          => $key_diag['environment'],
				'server_key_source'    => $key_diag['source'],
				'server_key_fp'        => $key_diag['key_fingerprint'],
				'midtrans_status'      => $remote_txn_status,
				'fraud_status'         => $remote_fraud,
				'transaction_id'       => $remote_txn_id,
				'wc_status'            => $order->get_status(),
				'payment_complete_ran' => 'paid' === $result_status,
				'message'              => __( 'Pembayaran terverifikasi via Get Status API dan order diselesaikan melalui payment_complete().', 'archondigital-payments' ),
			);
		} catch ( \Throwable $exception ) {
			$diag['payment_complete'] = 'exception';
			$diag['error']            = sanitize_text_field( $exception->getMessage() );
			$this->write_diagnostic_log( $gateway, 'error', 'reconcile_exception', $diag );
			return array(
				'ok'                   => false,
				'status'               => 'reconcile_exception',
				'wc_order_id'          => $order->get_id(),
				'midtrans_order_id'    => $midtrans_order_id,
				'environment'          => $key_diag['environment'],
				'server_key_source'    => $key_diag['source'],
				'server_key_fp'        => $key_diag['key_fingerprint'],
				'midtrans_status'      => '-',
				'fraud_status'         => '-',
				'transaction_id'       => '',
				'wc_status'            => $order->get_status(),
				'payment_complete_ran' => false,
				'message'              => __( 'Terjadi kesalahan internal saat melakukan rekonsiliasi.', 'archondigital-payments' ),
			);
		} finally {
			$this->release_order_lock( $locked_order_id, $lock_token );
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

	/**
	 * Mask Midtrans order_id suffix for safe diagnostic logging.
	 */
	private static function mask_order_id( string $midtrans_order_id ): string {
		$clean = trim( $midtrans_order_id );
		if ( '' === $clean ) {
			return '-';
		}

		if ( preg_match( '/^(AD-\d+-)(.+)$/', $clean, $matches ) ) {
			$prefix = $matches[1];
			$suffix = $matches[2];
			$head   = substr( $suffix, 0, 2 );
			return $prefix . $head . str_repeat( '*', max( 2, strlen( $suffix ) - 2 ) );
		}

		if ( strlen( $clean ) <= 6 ) {
			return substr( $clean, 0, 2 ) . '***';
		}

		return substr( $clean, 0, 4 ) . '***' . substr( $clean, -2 );
	}

	/**
	 * Emit structured diagnostic log safely via gateway logger or direct wc_get_logger fallback.
	 * Never logs Server Key, Client Key, signature_key, or customer PII.
	 *
	 * @param MidtransGateway|null $gateway Gateway instance if available.
	 * @param string               $level   Log severity (`notice`, `warning`, `error`, `info`).
	 * @param string               $event   Machine-readable event slug.
	 * @param array<string, mixed> $context Sanitized non-secret fields.
	 */
	private function write_diagnostic_log( ?MidtransGateway $gateway, string $level, string $event, array $context ): void {
		$safe_context = array();
		foreach ( $context as $key => $value ) {
			$key_str = sanitize_key( (string) $key );
			if ( in_array( $key_str, array( 'server_key', 'client_key', 'signature_secret_key', 'sandbox_signature_secret_key', 'production_signature_secret_key', 'signature_secret', 'signature_key', 'expected_signature', 'email', 'phone', 'first_name', 'last_name', 'customer_details' ), true ) ) {
				continue;
			}
			$safe_context[ $key_str ] = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '-';
		}

		$encoded = wp_json_encode( $safe_context );
		$message = sprintf( '[%s] %s', sanitize_key( $event ), false !== $encoded ? $encoded : '{}' );

		if ( $gateway instanceof MidtransGateway ) {
			$gateway->log( $level, $message );
			return;
		}

		if ( function_exists( 'wc_get_logger' ) ) {
			try {
				$logger = wc_get_logger();
				if ( is_object( $logger ) ) {
					$wc_context = array( 'source' => 'archondigital-midtrans' );
					if ( method_exists( $logger, $level ) ) {
						$logger->{$level}( $message, $wc_context );
						return;
					}
					if ( method_exists( $logger, 'log' ) ) {
						$logger->log( $level, $message, $wc_context );
						return;
					}
				}
			} catch ( \Throwable $e ) {
				error_log( '[archondigital-midtrans] [logger_error] ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
		}

		error_log( sprintf( '[archondigital-midtrans] [%s] %s', $level, $message ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}

	/**
	 * Log final HTTP response status and return WP_REST_Response consistently.
	 *
	 * @param MidtransGateway|null  $gateway Gateway instance if available.
	 * @param string                $level   Log level.
	 * @param string                $event   Event slug.
	 * @param array<string, mixed>  $diag    Diagnostic context.
	 * @param array<string, mixed>  $body    JSON response body.
	 * @param int                   $status  HTTP response status code.
	 * @param array<string, string> $headers Optional response headers.
	 */
	private function respond_with_log(
		?MidtransGateway $gateway,
		string $level,
		string $event,
		array $diag,
		array $body,
		int $status,
		array $headers = array()
	): WP_REST_Response {
		$diag['http_status'] = $status;
		$this->write_diagnostic_log( $gateway, $level, $event, $diag );

		return new WP_REST_Response( $body, $status, $headers );
	}

	/**
	 * Extract `gross_amount` string verbatim from JSON payload (or raw JSON token if unquoted number),
	 * never reformatting decimals so SHA-512 verification matches Midtrans's exact input.
	 *
	 * @param array<string, mixed> $payload  Decoded JSON payload.
	 * @param string               $raw_body Raw HTTP request body.
	 */
	public static function extract_gross_amount_string( array $payload, string $raw_body = '' ): string {
		if ( ! isset( $payload['gross_amount'] ) ) {
			return '';
		}

		if ( is_string( $payload['gross_amount'] ) ) {
			return trim( $payload['gross_amount'] );
		}

		if ( '' !== $raw_body && preg_match( '/"gross_amount"\s*:\s*([0-9]+(?:\.[0-9]+)?)/', $raw_body, $matches ) ) {
			return $matches[1];
		}

		if ( is_int( $payload['gross_amount'] ) || is_float( $payload['gross_amount'] ) ) {
			return trim( (string) $payload['gross_amount'] );
		}

		return '';
	}

	/**
	 * Verify incoming notification against Midtrans Core v2 Get Status API over HTTPS using Server Key.
	 *
	 * Ensures server-to-server confirmation of order_id, gross_amount, currency, transaction_status,
	 * and fraud_status before any order status transition or payment completion runs.
	 *
	 * @param MidtransGateway      $gateway            Gateway instance.
	 * @param string               $server_key         Active Midtrans Server Key for Basic Auth.
	 * @param \WC_Order            $order              WooCommerce order.
	 * @param string               $midtrans_order_id  Midtrans order reference.
	 * @param int                  $expected_amount    Expected integer IDR order total.
	 * @param string               $transaction_status Webhook transaction_status.
	 * @param string               $fraud_status       Webhook fraud_status.
	 * @param array<string, mixed> $diag               Diagnostic context (passed by reference).
	 */
	private function verify_transaction_via_status_api(
		MidtransGateway $gateway,
		string $server_key,
		\WC_Order $order,
		string $midtrans_order_id,
		int $expected_amount,
		string $transaction_status,
		string $fraud_status,
		array &$diag
	): ?WP_REST_Response {
		$validation = $this->fetch_and_validate_status_api(
			$gateway,
			$server_key,
			$order,
			$midtrans_order_id,
			$expected_amount,
			$transaction_status,
			$fraud_status,
			$diag,
			true
		);

		if ( ! empty( $validation['valid'] ) ) {
			return null;
		}

		return $this->respond_with_log(
			$gateway,
			(string) $validation['log_level'],
			(string) $validation['event'],
			$diag,
			array( 'message' => (string) $validation['message'] ),
			(int) $validation['http_status']
		);
	}

	/**
	 * Reusable server-to-server Midtrans Core v2 Get Status API query and payload validation.
	 *
	 * Validates order_id, gross_amount, and currency unconditionally; when `$expected_txn_status`
	 * is provided (webhook cross-check), also verifies transaction_status and capture fraud_status match.
	 *
	 * @param MidtransGateway      $gateway             Gateway instance.
	 * @param string               $server_key          Active Midtrans Server Key for Basic Auth.
	 * @param \WC_Order            $order               WooCommerce order.
	 * @param string               $midtrans_order_id   Midtrans order reference.
	 * @param int                  $expected_amount     Expected integer IDR order total.
	 * @param string|null          $expected_txn_status Optional webhook transaction_status to match.
	 * @param string|null          $expected_fraud      Optional webhook fraud_status to match on capture.
	 * @param array<string, mixed> $diag                Diagnostic context (passed by reference).
	 * @param bool                 $add_failure_notes   Whether to append failure order notes (webhook mode).
	 * @return array<string, mixed>
	 */
	private function fetch_and_validate_status_api(
		MidtransGateway $gateway,
		string $server_key,
		\WC_Order $order,
		string $midtrans_order_id,
		int $expected_amount,
		?string $expected_txn_status,
		?string $expected_fraud,
		array &$diag,
		bool $add_failure_notes
	): array {
		if ( ! class_exists( MidtransClient::class ) ) {
			$diag['status_api_verification'] = 'failed:client_missing';
			return array(
				'valid'       => false,
				'reason'      => 'status_api_client_missing',
				'event'       => 'status_api_client_missing',
				'log_level'   => 'error',
				'http_status' => 503,
				'message'     => 'Midtrans HTTP client unavailable.',
			);
		}

		$client = new MidtransClient(
			$gateway->environment,
			$server_key,
			static function ( string $level, string $message ) use ( $gateway ): void {
				$gateway->log( $level, $message );
			}
		);

		$remote = $client->get_transaction_status( $midtrans_order_id );
		if ( is_wp_error( $remote ) ) {
			$err_data    = $remote->get_error_data();
			$remote_http = is_array( $err_data ) && isset( $err_data['status'] ) ? (int) $err_data['status'] : 0;
			$http_status = 404 === $remote_http ? 404 : 502;
			$diag['status_api_verification'] = 'failed:' . sanitize_key( $remote->get_error_code() );
			$diag['status_api_http']         = (string) $remote_http;

			if ( $add_failure_notes ) {
				$order->add_order_note(
					sprintf(
						/* translators: 1: Midtrans order ID, 2: error code */
						__( 'Verifikasi Get Status API Midtrans gagal untuk %1$s (%2$s). Status order tidak diubah.', 'archondigital-payments' ),
						$midtrans_order_id,
						sanitize_text_field( $remote->get_error_code() )
					)
				);
				$order->save();
			}

			return array(
				'valid'       => false,
				'reason'      => 'status_api_error',
				'event'       => 'status_api_error',
				'log_level'   => 'error',
				'http_status' => $http_status,
				'message'     => 'Failed verifying transaction status with Midtrans API.',
			);
		}

		if ( ! is_array( $remote ) ) {
			$diag['status_api_verification'] = 'failed:invalid_response';
			return array(
				'valid'       => false,
				'reason'      => 'status_api_invalid_response',
				'event'       => 'status_api_invalid_response',
				'log_level'   => 'error',
				'http_status' => 502,
				'message'     => 'Invalid response from Midtrans Status API.',
			);
		}

		$remote_order_id = isset( $remote['order_id'] ) && is_scalar( $remote['order_id'] )
			? sanitize_text_field( trim( (string) $remote['order_id'] ) )
			: '';
		if ( '' === $remote_order_id || $remote_order_id !== $midtrans_order_id ) {
			$diag['status_api_verification'] = 'failed:order_id_mismatch';
			if ( $add_failure_notes ) {
				$order->add_order_note(
					__( 'Notifikasi Midtrans ditolak: order_id pada Get Status API tidak cocok dengan pesanan.', 'archondigital-payments' )
				);
				$order->save();
			}

			return array(
				'valid'       => false,
				'reason'      => 'order_id_mismatch',
				'event'       => 'status_api_order_mismatch',
				'log_level'   => 'error',
				'http_status' => 409,
				'message'     => 'Midtrans Status API order_id mismatch.',
			);
		}

		$remote_gross_raw = self::extract_gross_amount_string( $remote );
		$remote_amount    = '' !== $remote_gross_raw ? (int) round( (float) $remote_gross_raw ) : -1;
		if ( $remote_amount <= 0 || $remote_amount !== $expected_amount ) {
			$diag['status_api_verification'] = sprintf( 'failed:amount_mismatch(%d!=%d)', $remote_amount, $expected_amount );
			if ( $add_failure_notes ) {
				$order->add_order_note(
					sprintf(
						/* translators: 1: remote amount, 2: expected amount */
						__( 'Notifikasi Midtrans ditolak: nominal Get Status API tidak cocok (API %1$d, order %2$d).', 'archondigital-payments' ),
						$remote_amount,
						$expected_amount
					)
				);
				$order->save();
			}

			return array(
				'valid'       => false,
				'reason'      => 'amount_mismatch',
				'event'       => 'status_api_amount_mismatch',
				'log_level'   => 'error',
				'http_status' => 400,
				'message'     => 'Midtrans Status API gross_amount mismatch.',
			);
		}

		$remote_currency = isset( $remote['currency'] ) && is_scalar( $remote['currency'] )
			? strtoupper( sanitize_text_field( (string) $remote['currency'] ) )
			: '';
		if ( '' !== $remote_currency && strtoupper( $order->get_currency() ) !== $remote_currency ) {
			$diag['status_api_verification'] = sprintf( 'failed:currency_mismatch(%s!=%s)', $remote_currency, strtoupper( $order->get_currency() ) );
			if ( $add_failure_notes ) {
				$order->add_order_note(
					sprintf(
						/* translators: 1: remote currency, 2: order currency */
						__( 'Notifikasi Midtrans ditolak: mata uang Get Status API tidak cocok (%1$s vs %2$s).', 'archondigital-payments' ),
						$remote_currency,
						$order->get_currency()
					)
				);
				$order->save();
			}

			return array(
				'valid'       => false,
				'reason'      => 'currency_mismatch',
				'event'       => 'status_api_currency_mismatch',
				'log_level'   => 'warning',
				'http_status' => 400,
				'message'     => 'Midtrans Status API currency mismatch.',
			);
		}

		$remote_txn_status = isset( $remote['transaction_status'] ) && is_scalar( $remote['transaction_status'] )
			? sanitize_key( (string) $remote['transaction_status'] )
			: '';
		if ( null !== $expected_txn_status && ( '' === $remote_txn_status || $remote_txn_status !== $expected_txn_status ) ) {
			$diag['status_api_verification'] = sprintf( 'failed:status_mismatch(%s!=%s)', $remote_txn_status, $expected_txn_status );
			return array(
				'valid'       => false,
				'reason'      => 'status_mismatch',
				'event'       => 'status_api_status_mismatch',
				'log_level'   => 'warning',
				'http_status' => 409,
				'message'     => 'Midtrans Status API transaction_status mismatch.',
			);
		}

		$remote_fraud = isset( $remote['fraud_status'] ) && is_scalar( $remote['fraud_status'] )
			? sanitize_key( (string) $remote['fraud_status'] )
			: '';
		if ( null !== $expected_txn_status && 'capture' === $expected_txn_status && '' !== $remote_fraud && $remote_fraud !== (string) $expected_fraud ) {
			$diag['status_api_verification'] = sprintf( 'failed:fraud_mismatch(%s!=%s)', $remote_fraud, (string) $expected_fraud );
			return array(
				'valid'       => false,
				'reason'      => 'fraud_mismatch',
				'event'       => 'status_api_fraud_mismatch',
				'log_level'   => 'warning',
				'http_status' => 409,
				'message'     => 'Midtrans Status API fraud_status mismatch.',
			);
		}

		return array(
			'valid'              => true,
			'payload'            => $remote,
			'transaction_status' => $remote_txn_status,
			'fraud_status'       => $remote_fraud,
		);
	}

	/**
	 * Verify Midtrans webhook SHA-512 signature: SHA512(order_id + status_code + gross_amount + SignatureSecretKey).
	 *
	 * @param string $order_id             Raw order_id from notification payload.
	 * @param string $status_code          Raw status_code from notification payload.
	 * @param string $gross_amount         Exact gross_amount string from notification payload.
	 * @param string $signature_key        Signature hex string from notification payload.
	 * @param string $signature_secret_key Configured Midtrans Signature Secret Key.
	 * @return array{valid: bool, reason: string}
	 */
	public static function verify_signature_fields(
		string $order_id,
		string $status_code,
		string $gross_amount,
		string $signature_key,
		string $signature_secret_key
	): array {
		$order_id             = trim( $order_id );
		$status_code          = trim( $status_code );
		$gross_amount         = trim( $gross_amount );
		$signature_key        = trim( $signature_key );
		$signature_secret_key = trim( $signature_secret_key );

		if ( '' === $signature_secret_key ) {
			return array( 'valid' => false, 'reason' => 'missing_server_key' );
		}
		if ( '' === $order_id ) {
			return array( 'valid' => false, 'reason' => 'missing_order_id' );
		}
		if ( '' === $status_code ) {
			return array( 'valid' => false, 'reason' => 'missing_status_code' );
		}
		if ( '' === $gross_amount ) {
			return array( 'valid' => false, 'reason' => 'missing_gross_amount' );
		}
		if ( '' === $signature_key ) {
			return array( 'valid' => false, 'reason' => 'missing_signature_key' );
		}

		$expected_signature = hash( 'sha512', $order_id . $status_code . $gross_amount . $signature_secret_key );
		if ( ! hash_equals( strtolower( $expected_signature ), strtolower( $signature_key ) ) ) {
			return array( 'valid' => false, 'reason' => 'mismatch' );
		}

		return array( 'valid' => true, 'reason' => 'valid' );
	}

	/**
	 * Acquire a short-lived atomic per-order lock backed by MySQL UNIQUE option_name.
	 *
	 * Uses `INSERT IGNORE` + conditional expired-lock `UPDATE` on `$wpdb->options` so concurrent
	 * webhook/reconciliation requests cannot pass the lock barrier simultaneously, and stores an
	 * expiry + random owner token so stale locks expire safely without deleting another worker's lock.
	 *
	 * @param int $order_id WooCommerce Order ID.
	 * @param int $ttl      Lock time-to-live in seconds.
	 * @return string|null Lock owner token when acquired, or null if held by an active worker.
	 */
	private function acquire_order_lock( int $order_id, int $ttl = 15 ): ?string {
		global $wpdb;

		$order_id    = absint( $order_id );
		$ttl         = max( 1, $ttl );
		$now         = time();
		$option_name = '_ad_midtrans_lock_' . $order_id;
		$token       = ( $now + $ttl ) . ':' . bin2hex( random_bytes( 16 ) );

		if (
			isset( $wpdb )
			&& is_object( $wpdb )
			&& ! empty( $wpdb->options )
			&& method_exists( $wpdb, 'prepare' )
			&& method_exists( $wpdb, 'query' )
		) {
			$table = $wpdb->options;

			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$inserted = $wpdb->query(
				$wpdb->prepare(
					"INSERT IGNORE INTO {$table} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
					$option_name,
					$token
				)
			);

			if ( false !== $inserted && 1 === (int) ( $wpdb->rows_affected ?? 0 ) ) {
				return $token;
			}

			// Reclaim stale lock only if its recorded expiry timestamp has already elapsed.
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$taken_over = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$table} SET option_value = %s WHERE option_name = %s AND CAST(SUBSTRING_INDEX(option_value, ':', 1) AS UNSIGNED) < %d",
					$token,
					$option_name,
					$now
				)
			);

			if ( false !== $taken_over && 1 === (int) ( $wpdb->rows_affected ?? 0 ) ) {
				return $token;
			}

			return null;
		}

		// Isolated fallback when `$wpdb` is unavailable outside WordPress bootstrap.
		$existing = get_transient( $option_name );
		if ( is_string( $existing ) && '' !== $existing ) {
			$parts      = explode( ':', $existing, 2 );
			$expires_at = isset( $parts[0] ) ? (int) $parts[0] : 0;
			if ( $expires_at >= $now ) {
				return null;
			}
		}

		set_transient( $option_name, $token, $ttl );

		return $token;
	}

	/**
	 * Release a previously acquired per-order lock only if the stored value still matches `$token`.
	 *
	 * @param int    $order_id WooCommerce Order ID.
	 * @param string $token    Lock owner token returned by `acquire_order_lock()`.
	 */
	private function release_order_lock( int $order_id, string $token ): void {
		global $wpdb;

		if ( '' === $token ) {
			return;
		}

		$option_name = '_ad_midtrans_lock_' . absint( $order_id );

		if (
			isset( $wpdb )
			&& is_object( $wpdb )
			&& ! empty( $wpdb->options )
			&& method_exists( $wpdb, 'prepare' )
			&& method_exists( $wpdb, 'query' )
		) {
			$table = $wpdb->options;

			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$table} WHERE option_name = %s AND option_value = %s",
					$option_name,
					$token
				)
			);
			return;
		}

		$existing = get_transient( $option_name );
		if ( is_string( $existing ) && hash_equals( $existing, $token ) ) {
			delete_transient( $option_name );
		}
	}
}
