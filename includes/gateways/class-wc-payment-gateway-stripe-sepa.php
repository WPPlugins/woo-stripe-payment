<?php
if (! class_exists ( 'WC_Payment_Gateway_Local_Payment' )) {
	return;
}
/**
 *
 * @package Stripe/Gateways
 * @author PaymentPlugins
 *        
 */
class WC_Payment_Gateway_Stripe_Sepa extends WC_Payment_Gateway_Stripe_Local_Payment {

	public function __construct() {
		$this->synchronous = false;
		$this->local_payment_type = 'sepa_debit';
		$this->currencies = [ 'EUR' 
		];
		$this->id = 'stripe_sepa';
		$this->tab_title = __ ( 'SEPA', 'woo-stripe-payment' );
		$this->template_name = 'local-payment.php';
		$this->token_type = 'Stripe_Local';
		$this->method_title = __ ( 'Sepa', 'woo-stripe-payment' );
		$this->method_description = __ ( 'Sepa gateway that integrates with your Stripe account.', 'woo-stripe-payment' );
		$this->icon = wc_stripe ()->assets_url ( 'img/sepa.svg' );
		$this->order_button_text = __ ( 'SEPA', 'woo-stripe-payment' );
		parent::__construct ();
	}

	public function get_local_payment_settings() {
		return [ 
				'desc' => array( 'type' => 'description', 
						'description' => $this->get_payment_description()
				), 
				'enabled' => array( 
						'title' => __ ( 'Enabled', 'woo-stripe-payment' ), 
						'type' => 'checkbox', 
						'default' => 'no', 'value' => 'yes', 
						'desc_tip' => true, 
						'description' => __ ( 'If enabled, your site can accept P24 payments through Stripe.', 'woo-stripe-payment' ) 
				), 
				'general_settings' => array( 
						'type' => 'title', 
						'title' => __ ( 'General Settings', 'woo-stripe-payment' ) 
				), 
				'title_text' => array( 'type' => 'text', 
						'title' => __ ( 'Title', 'woo-stripe-payment' ), 
						'default' => __ ( 'SEPA Direct Debit', 'woo-stripe-payment' ), 
						'desc_tip' => true, 
						'description' => __ ( 'Title of the Sepa gateway' ) 
				), 
				'description' => array( 
						'title' => __ ( 'Description', 'woo-stripe-payment' ), 
						'type' => 'text', 'default' => '', 
						'description' => __ ( 'Leave blank if you don\'t want a description to show for the gateway.', 'woo-stripe-payment' ), 
						'desc_tip' => true 
				) 
		];
	}

	public function get_element_params() {
		return array_merge ( parent::get_element_params (), [ 
				'supportedCountries' => [ 'SEPA' 
				] 
		] );
	}
}