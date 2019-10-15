<?php
if (! class_exists ( 'WC_Payment_Gateway_Local_Payment' )) {
	return;
}
/**
 * @package Stripe/Gateways
 * @author PaymentPlugins
 *
 */
class WC_Payment_Gateway_Stripe_Klarna extends WC_Payment_Gateway_Stripe_Local_Payment {

	public function __construct() {
		$this->local_payment_type = 'klarna';
		$this->currencies = [ 'EUR', 'SEK', 'NOK', 
				'DKK', 'GBP', 'USD' 
		];
		$this->id = 'stripe_klarna';
		$this->tab_title = __ ( 'Klarna', 'woo-stripe-payment' );
		$this->template_name = 'local-payment.php';
		$this->token_type = 'Stripe_Local';
		$this->method_title = __ ( 'Klarna', 'woo-stripe-payment' );
		$this->method_description = __ ( 'Klarna gateway that integrates with your Stripe account.', 'woo-stripe-payment' );
		$this->icon = wc_stripe ()->assets_url ( 'img/klarna.svg' );
		$this->order_button_text = __ ( 'Klarna', 'woo-stripe-payment' );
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
						'description' => __ ( 'If enabled, your site can accept Klarna payments through Stripe.', 'woo-stripe-payment' ) 
				), 
				'general_settings' => array( 
						'type' => 'title', 
						'title' => __ ( 'General Settings', 'woo-stripe-payment' ) 
				), 
				'title_text' => array( 'type' => 'text', 
						'title' => __ ( 'Title', 'woo-stripe-payment' ), 
						'default' => __ ( 'Klarna', 'woo-stripe-payment' ), 
						'desc_tip' => true, 
						'description' => __ ( 'Title of the Klarna gateway' ) 
				), 
				'description' => array( 
						'title' => __ ( 'Description', 'woo-stripe-payment' ), 
						'type' => 'text', 'default' => '', 
						'description' => __ ( 'Leave blank if you don\'t want a description to show for the gateway.', 'woo-stripe-payment' ), 
						'desc_tip' => true 
				) 
		];
	}

	public function get_required_parameters() {
		return [ 'USD' => [ 'US' 
		], 'EUR' => [ 'AT', 'FI', 'DE', 'NL' 
		], 'DKK' => [ 'DK' 
		], 'NOK' => [ 'NO' 
		], 'SEK' => [ 'SE' 
		], 'GBP' => [ 'GB' 
		] 
		];
	}

	public function is_local_payment_available() {
		$currency = get_woocommerce_currency ();
		$country = WC ()->customer->get_billing_country ();
		if ($country) {
			$params = $this->get_required_parameters ();
			return isset ( $params[ $currency ] ) && array_search ( $country, $params[ $currency ] ) !== false;
		}
		return false;
	}

	private function get_source_items() {
		return [ 'type' => 'sku', 
				'description' => 'WC Order', 'quantity' => 1, 
				'currency' => get_woocommerce_currency (), 
				'amount' => wc_stripe_add_number_precision ( WC ()->cart->total ) 
		];
	}

	public function get_source_args($order) {
		return array_merge_recursive ( parent::get_source_args ( $order ), [ 
				'klarna' => [ 'product' => 'payment', 
						'purchase_country' => $order->get_billing_country () 
				], 
				'owner' => [ 
						'address' => [ 
								'city' => $order->get_billing_city (), 
								'country' => $order->get_billing_country (), 
								'line1' => $order->get_billing_address_1 (), 
								'line2' => $order->get_billing_address_2 (), 
								'postal_code' => $order->get_billing_postcode (), 
								'state' => $order->get_billing_state () 
						] 
				], 'source_order' => [] 
		] );
	}
}