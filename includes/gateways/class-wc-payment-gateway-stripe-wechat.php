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
class WC_Payment_Gateway_Stripe_WeChat extends WC_Payment_Gateway_Stripe_Local_Payment {

	public function __construct() {
		$this->local_payment_type = 'wechat';
		$this->currencies = [ 'AUD', 'CAD', 'EUR', 
				'GBP', 'HKD', 'JPY', 'SGD', 'USD' 
		];
		$this->id = 'stripe_wechat';
		$this->tab_title = __ ( 'WeChat', 'woo-stripe' );
		$this->template_name = 'local-payment.php';
		$this->token_type = 'Stripe_Local';
		$this->method_title = __ ( 'WeChat', 'woo-stripe' );
		$this->method_description = __ ( 'WeChat gateway that integrates with your Stripe account.', 'woo-stripe' );
		$this->icon = wc_stripe ()->assets_url ( 'img/wechat.svg' );
		$this->order_button_text = __ ( 'WeChat', 'woo-stripe' );
		parent::__construct ();
	}

	public function get_local_payment_settings() {
		return [ 
				'desc' => array( 'type' => 'description', 
						'description' => $this->get_payment_description()
				), 
				'enabled' => array( 
						'title' => __ ( 'Enabled', 'woo-stripe' ), 
						'type' => 'checkbox', 
						'default' => 'no', 'value' => 'yes', 
						'desc_tip' => true, 
						'description' => __ ( 'If enabled, your site can accept P24 payments through Stripe.', 'woo-stripe' ) 
				), 
				'general_settings' => array( 
						'type' => 'title', 
						'title' => __ ( 'General Settings', 'woo-stripe' ) 
				), 
				'title_text' => array( 'type' => 'text', 
						'title' => __ ( 'Title', 'woo-stripe' ), 
						'default' => __ ( 'WeChat', 'woo-stripe' ), 
						'desc_tip' => true, 
						'description' => __ ( 'Title of the WeChat gateway', 'woo-stripe' ) 
				), 
				'description' => array( 
						'title' => __ ( 'Description', 'woo-stripe' ), 
						'type' => 'text', 'default' => '', 
						'description' => __ ( 'Leave blank if you don\'t want a description to show for the gateway.', 'woo-stripe' ), 
						'desc_tip' => true 
				) 
		];
	}

	protected function get_source_redirect_url($source) {
		return $source->wechat->qr_code_url;
	}
}