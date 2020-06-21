<?php
defined ( 'ABSPATH' ) || exit ();

/**
 * Processes the charge via webhooks for local payment methods like iDEAL, EPS, etc.
 *
 * @since 3.0.0
 * @package Stripe/Functions
 *         
 * @param \Stripe\Source $source        	
 * @param WP_REST_Request $request        	
 */
function wc_stripe_process_source_chargeable($source, $request) {
	$order = wc_get_order ( wc_stripe_filter_order_id ( $source->metadata[ 'order_id' ], $source ) );
	if (! $order) {
		wc_stripe_log_error ( sprintf ( 'Could not create a charge for source %s. No order ID was found in your Wordpress database.', $source->id ) );
		return;
	}
	
	$payment_method = $order->get_payment_method ();
	
	/**
	 *
	 * @var WC_Payment_Gateway_Stripe $gateway
	 */
	$gateway = WC ()->payment_gateways ()->payment_gateways ()[ $payment_method ];
	
	// if the order has a transaction ID, then a charge has already been created.
	if ($gateway->has_order_lock ( $order ) || ( $transaction_id = $order->get_transaction_id () )) {
		wc_stripe_log_info ( sprintf ( 'source.chargeable event received. Charge has already been created for order %s. Event exited.', $order->get_id () ) );
		return;
	}
	$gateway->set_order_lock ( $order );
	$gateway->set_new_source_token ( $source->id );
	$gateway->process_payment ( $order->get_id () );
	
	// we don't release the order lock so there aren't conflicts with the redirect handler
}

/**
 * When the charge has succeeded, the order should be completed.
 *
 * @since 3.0.5
 * @package Stripe/Functions
 *         
 * @param \Stripe\Charge $charge        	
 * @param WP_REST_Request $request        	
 */
function wc_stripe_process_charge_succeeded($charge, $request) {
	$order = wc_get_order ( $charge->metadata[ 'order_id' ] );
	if (! $order) {
		wc_stripe_log_error ( sprintf ( 'Could not complete payment for charge %s. No order ID was found in your Wordpress database.', $charge->id ) );
		return;
	}
	
	/**
	 *
	 * @var WC_Payment_Gateway_Stripe $payment_method
	 */
	$payment_method = WC ()->payment_gateways ()->payment_gateways ()[ $order->get_payment_method () ];
	// Only process for asynchronous payment methods.
	if (! $payment_method->synchronous) {
		// the order has a lock which means code could still be running for the checkout process.
		// sleep for 1 second to allow other code to finish running.
		// @todo in future version, action scheduler will be used to trigger the event after it is received.
		if ($payment_method->has_order_lock ( $order )) {
			sleep ( 1 );
			// for the order to read it's metadata from the db as it may have changed
			// during the sleep operation.
			$order->read_meta_data ( true );
		}
		// If the order's charge status is not equal to charge status from Stripe, then complete_payment.
		if ($order->get_meta ( WC_Stripe_Constants::CHARGE_STATUS ) != $charge->status) {
			// want to prevent plugin from processing capture_charge since charge has already been captured.
			remove_action ( 'woocommerce_order_status_completed', 'wc_stripe_order_status_completed' );
			
			// call payment complete so shipping, emails, etc are triggered.
			$payment_method->save_order_meta ( $order, $charge );
			$order->payment_complete ();
			$order->add_order_note ( __ ( 'Charge.succeeded webhook received. Payment has been completed.', 'woo-stripe-payment' ) );
		}
	}
	// release any existing locks on the order so the db is cleared of the transient.
	$payment_method->release_order_lock ( $order );
}

/**
 *
 * @since 3.1.0
 * @package Stripe/Functions
 *         
 * @param \Stripe\PaymentIntent $intent        	
 * @param WP_REST_Request $request        	
 */
function wc_stripe_process_payment_intent_succeeded($intent, $request) {
	$order = wc_get_order ( $intent->metadata[ 'order_id' ] );
	if (! $order) {
		wc_stripe_log_error ( sprintf ( 'Could not complete payment for payment_intent %s. No order ID was found in your Wordpress database.', $intent->id ) );
		return;
	}
	$payment_method = WC ()->payment_gateways ()->payment_gateways ()[ $order->get_payment_method () ];
	
	if ($payment_method instanceof WC_Payment_Gateway_Stripe_Local_Payment) {
		// this webhook is executed immediately by Stripe so add some delay so the redirect
		// can potentially be used first.
		sleep ( 1 );
		
		if ($payment_method->has_order_lock ( $order ) || ( $transaction_id = $order->get_transaction_id () )) {
			wc_stripe_log_info ( sprintf ( 'payment_intent.succeeded event received. Intent has been completed and been created for order %s. Event exited.', $order->get_id () ) );
			return;
		}
		
		$payment_method->set_order_lock ( $order );
		
		$payment_method->process_payment ( $order->get_id () );
		
		$order->add_order_note ( __ ( 'payment_intent.succeeded webhook recieved. Payment has been completed.', 'woo-stripe-payment' ) );
		
		$payment_method->release_order_lock ( $order );
	}
}

/**
 *
 * @since 3.1.1
 * @package Stripe/Functions
 * @param \Stripe\Charge $charge        	
 * @param WP_REST_Request $request        	
 */
function wc_stripe_process_charge_failed($charge, $request) {
	$order = wc_get_order ( $charge->metadata[ 'order_id' ] );
	
	if ($order) {
		$payment_methods = WC ()->payment_gateways ()->payment_gateways ();
		if (isset ( $payment_methods[ $order->get_payment_method () ] )) {
			/**
			 *
			 * @var WC_Payment_Gateway_Stripe $payment_method
			 */
			$payment_method = $payment_methods[ $order->get_payment_method () ];
			// only update order status if this is an asynchronous payment method, doesn't have a lock,
			// and there is no completed date on the order. If there is a complete date it means payment_complete
			// was called on the order at some point
			if (! $payment_method->synchronous && ! $payment_method->has_order_lock ( $order ) && ! $order->get_date_completed ()) {
				$order->update_status ( 'failed', $charge->failure_message );
			}
		}
	}
}