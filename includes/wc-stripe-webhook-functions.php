<?php

/**
 * Processes the charge via webhooks for local payment methods like iDEAL, EPS, etc.
 * @version 3.0.0
 * @package Stripe/Functions
 * 
 * @param \Stripe\Source $source
 * @param WP_REST_Request $request
 */
function wc_stripe_process_source_chargeable($source, $request) {
	// first retrieve the order_id using the source ID.
	global $wpdb;
	
	$order_id = $wpdb->get_var ( $wpdb->prepare ( "SELECT ID FROM {$wpdb->posts} AS posts LEFT JOIN {$wpdb->postmeta} AS meta ON posts.ID = meta.post_id WHERE meta.meta_key = %s AND meta.meta_value = %s LIMIT 1", '_stripe_source_id', $source->id ) );
	if (! $order_id) {
		wc_stripe_log_error ( sprintf ( 'Could not create a charge for source %s. No order ID was found in your Wordpress database.', $source->id ) );
		return;
	}
	// get the gateway
	$order = wc_get_order ( $order_id );
	
	// if the order has a transaction ID, then a charge has already been created.
	if (( $transaction_id = $order->get_transaction_id () )) {
		wc_stripe_log_info ( sprintf ( 'source.chargeable event received. Charge has already been created for order %s. Event exited.', $order_id ) );
		return;
	}
	$payment_method = $order->get_payment_method ();
	
	/**
	 *
	 * @var WC_Payment_Gateway_Stripe $gateway
	 */
	$gateway = WC ()->payment_gateways ()->payment_gateways ()[ $payment_method ];
	
	$gateway->set_payment_method_token ( $source->id );
	
	// only process webhook charges for local payment methods.
	if ($gateway instanceof WC_Payment_Gateway_Stripe_Local_Payment) {
		$gateway->processing_payment = true;
		
		$gateway->set_order_lock ( $order );
		
		// if the payment fails, then should rety be performed?
		$gateway->process_payment ( $order_id );
		
		$gateway->release_order_lock ( $order );
	}
}