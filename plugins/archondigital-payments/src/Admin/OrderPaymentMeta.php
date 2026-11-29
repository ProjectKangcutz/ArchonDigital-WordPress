<?php
/**
 * HPOS-compatible WooCommerce Order Admin panel displaying Midtrans transaction metadata.
 *
 * Never displays Server Key or sensitive credentials.
 *
 * @package ArchonDigital\Payments\Admin
 */

declare( strict_types=1 );

namespace ArchonDigital\Payments\Admin;

use ArchonDigital\Payments\Gateways\MidtransGateway;

defined( 'ABSPATH' ) || exit;

/**
 * Class OrderPaymentMeta
 */
final class OrderPaymentMeta {

	/**
	 * Register WooCommerce order detail hooks (compatible with HPOS and CPT shop_order).
	 */
	public function register(): void {
		add_action( 'woocommerce_admin_order_data_after_order_details', array( $this, 'render_order_payment_details' ) );
	}

	/**
	 * Render Midtrans payment metadata block inside the admin Order Detail view.
	 *
	 * @param \WC_Order $order WooCommerce Order instance.
	 */
	public function render_order_payment_details( $order ): void {
		if ( ! $order instanceof \WC_Order || ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		if ( MidtransGateway::GATEWAY_ID !== $order->get_payment_method() ) {
			return;
		}

		$env                = (string) $order->get_meta( MidtransGateway::META_ENV, true );
		$midtrans_order_id  = (string) $order->get_meta( MidtransGateway::META_ORDER_ID, true );
		$transaction_id     = (string) $order->get_meta( MidtransGateway::META_TRANSACTION_ID, true );
		$payment_type       = (string) $order->get_meta( MidtransGateway::META_PAYMENT_TYPE, true );
		$transaction_status = (string) $order->get_meta( MidtransGateway::META_TRANSACTION_STATUS, true );
		$fraud_status       = (string) $order->get_meta( MidtransGateway::META_FRAUD_STATUS, true );
		$settled_at         = (string) $order->get_meta( MidtransGateway::META_SETTLED_AT, true );
		?>
		<div class="order_data_column" style="width: 100%; margin-top: 16px; padding-top: 12px; border-top: 1px solid #dcdcde;">
			<h3 style="margin: 0 0 8px;"><?php echo esc_html__( 'Detail Pembayaran Midtrans', 'archondigital-payments' ); ?></h3>
			<p style="margin: 0 0 6px;">
				<strong><?php echo esc_html__( 'Environment:', 'archondigital-payments' ); ?></strong>
				<?php echo esc_html( '' !== $env ? strtoupper( $env ) : '-' ); ?>
			</p>
			<p style="margin: 0 0 6px;">
				<strong><?php echo esc_html__( 'Midtrans Order ID:', 'archondigital-payments' ); ?></strong>
				<code><?php echo esc_html( '' !== $midtrans_order_id ? $midtrans_order_id : '-' ); ?></code>
			</p>
			<p style="margin: 0 0 6px;">
				<strong><?php echo esc_html__( 'Transaction ID:', 'archondigital-payments' ); ?></strong>
				<code><?php echo esc_html( '' !== $transaction_id ? $transaction_id : '-' ); ?></code>
			</p>
			<p style="margin: 0 0 6px;">
				<strong><?php echo esc_html__( 'Metode / Channel:', 'archondigital-payments' ); ?></strong>
				<?php echo esc_html( '' !== $payment_type ? $payment_type : '-' ); ?>
			</p>
			<p style="margin: 0 0 6px;">
				<strong><?php echo esc_html__( 'Status Midtrans:', 'archondigital-payments' ); ?></strong>
				<?php echo esc_html( '' !== $transaction_status ? $transaction_status : '-' ); ?>
				<?php if ( '' !== $fraud_status ) : ?>
					(<?php echo esc_html( 'FDS: ' . $fraud_status ); ?>)
				<?php endif; ?>
			</p>
			<?php if ( '' !== $settled_at ) : ?>
				<p style="margin: 0;">
					<strong><?php echo esc_html__( 'Waktu Settlement:', 'archondigital-payments' ); ?></strong>
					<?php echo esc_html( $settled_at ); ?>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}
}
