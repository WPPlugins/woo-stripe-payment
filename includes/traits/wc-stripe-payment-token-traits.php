<?php
defined ( 'ABSPATH' ) || exit ();

/**
 *
 * @author PaymentPlugins
 * @since 3.1.5
 * @package Stripe/Trait
 *         
 */
trait WC_Payment_Token_Source_Trait{

	public function save_payment_method() {
		$gateway = WC_Stripe_Gateway::load ();
		
		return $gateway->create_customer_source ( $this->get_customer_id (), $this->get_token () );
	}

	public function delete_from_stripe() {
		$customer_id = wc_stripe_get_customer_id ( $this->get_user_id (), $this->get_environment () );
		
		try {
			WC_Stripe_Gateway::load ()->delete_card ( $this->get_token (), $customer_id, $this->get_environment () );
		} catch ( \Stripe\Error\Base $e ) {
			wc_stripe_log_error ( sprintf ( __ ( 'Error deleting Stripe card. Token Id: %s', 'woo-stripe-payment' ), $this->get_token () ) );
		}
	}
}

/**
 *
 * @author PaymentPlugins
 * @since 3.1.5
 * @package Stripe/Trait
 *         
 */
trait WC_Payment_Token_Payment_Method_Trait{

	public function save_payment_method() {
		$gateway = WC_Stripe_Gateway::load ();
		
		$payment_method = $gateway->fetch_payment_method ( $this->get_token () );
		
		if (is_wp_error ( $payment_method )) {
			return $payment_method;
		}
		
		return $gateway->attach_payment_method ( $payment_method, [ 
				'customer' => $this->get_customer_id () 
		] );
	}

	public function delete_from_stripe() {
		$customer_id = wc_stripe_get_customer_id ( $this->get_user_id (), $this->get_environment () );
		$gateway = WC_Stripe_Gateway::load ();
		
		$payment_method = $gateway->fetch_payment_method ( $this->get_token () );
		
		if (is_wp_error ( $payment_method )) {
			return $payment_method;
		}
		
		return $gateway->delete_payment_method ( $payment_method );
	}
}