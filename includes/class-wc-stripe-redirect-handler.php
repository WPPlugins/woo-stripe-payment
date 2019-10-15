<?php
/**
 * 
 * @author PaymentPlugins
 * @package Stripe/Classes
 *
 */
class WC_Stripe_Redirect_Handler {

	public static function init() {
		add_action ( 'template_redirect', [ __CLASS__, 
				'local_payment_redirect' 
		] );
	}

	/**
	 * Check if this request is for a local payment redirect.
	 */
	public static function local_payment_redirect() {
		// resource created server side.
		if (isset ( $_GET[ 'wc-stripe-local-gateway' ], $_GET[ '_payment_nonce' ], $_GET[ 'order_id' ] ) && wp_verify_nonce ( $_GET[ '_payment_nonce' ], 'local-payment-' . $_GET[ 'order_id' ] )) {
			self::process_redirect ( wc_clean ( absint ( $_GET[ 'order_id' ] ) ) );
		}
		// resource created client side.
		if (isset ( $_GET[ 'wc-stripe-local-gateway' ], $_GET[ '_payment_nonce' ] ) && wp_verify_nonce ( $_GET[ '_payment_nonce' ], 'local-payment' )) {
			self::process_redirect ( WC ()->session->get ( 'wc_stripe_order_id', 0 ) );
		}
	}

	/**
	 */
	public static function process_redirect($order_id) {
		$order = wc_get_order ( $order_id );
		$payment_method = wc_clean ( $_GET[ 'wc-stripe-local-gateway' ] );
		// first do some validations on the source
		$stripe_gateway = new WC_Stripe_Gateway ();
		
		$source = $stripe_gateway->fetch_payment_source ( wc_clean ( $_GET[ 'source' ] ) );
		if (is_wp_error ( $source )) {
			wc_add_notice ( sprintf ( __ ( 'Error retrieving payment source. Reason: %s', 'woo-stripe-payment' ), $source->get_error_message () ), 'error' );
			return;
		} else {
			if ('failed' === $source->status) {
				wc_add_notice ( __ ( 'Payment authorization failed. Please select another payment method.', 'woo-stripe-payment' ), 'error' );
				return;
			}
		}
		$transaction_id = $order->get_transaction_id ();
		// if there is no transaction ID then the order hasn't been processed via webhooks yet.
		if (! $$transaction_id) {
			$order->update_status ( 'on-hold', __ ( 'Status updated to on hold. Charge will be created when source.chargeable webhook received.', 'woo-stripe-payment' ) );
		}
		wp_safe_redirect ( $order->get_checkout_order_received_url () );
		exit ();
	
	/**
	 *
	 * @var WC_Payment_Gateway_Stripe_Local_Payment $gateway
	 */
		/*
		 * $gateway = WC ()->payment_gateways ()->payment_gateways ()[ $payment_method ];
		 * $gateway->processing_payment = true;
		 * $_POST[ $gateway->token_key ] = wc_clean ( $_GET[ 'source' ] );
		 *
		 * $result = $gateway->process_payment ( $order_id );
		 *
		 * if (isset ( $result[ 'result' ] ) && 'success' === $result[ 'result' ]) {
		 * wp_safe_redirect ( $result[ 'redirect' ] );
		 * exit ();
		 * }
		 */
	}
}
WC_Stripe_Redirect_Handler::init ();