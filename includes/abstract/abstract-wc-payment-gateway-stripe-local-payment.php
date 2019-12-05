<?php
if (! class_exists ( 'WC_Payment_Gateway_Stripe_Charge' )) {
	return;
}
/**
 * Local payment method classes should extend this abstract class
 *
 * @package Stripe/Abstract
 * @author Payment Plugins
 *        
 */
abstract class WC_Payment_Gateway_Stripe_Local_Payment extends WC_Payment_Gateway_Stripe_Charge {

	protected $tab_title = '';

	/**
	 * Currencies this gateway accepts
	 *
	 * @var array
	 */
	protected $currencies = [];

	protected $local_payment_type = '';

	public $countries = [];

	public function __construct() {
		$this->token_type = 'Stripe_Local';
		$this->template_name = 'local-payment.php';
		parent::__construct ();
		$this->settings[ 'method_format' ] = 'gateway_title';
		$this->settings[ 'charge_type' ] = 'capture';
		$this->settings[ 'order_status' ] = 'default';
	}

	public function hooks() {
		parent::hooks ();
		add_filter ( 'wc_stripe_local_gateway_tabs', [ 
				$this, 'local_gateway_tab' 
		] );
		remove_filter ( 'wc_stripe_settings_nav_tabs', array( 
				$this, 'admin_nav_tab' 
		) );
		add_filter ( 'wc_stripe_local_gateways_tab', array( 
				$this, 'admin_nav_tab' 
		) );
		add_action ( 'woocommerce_settings_checkout_stripe_local_gateways_' . $this->id, array( 
				$this, 'admin_options' 
		) );
		add_action ( 'wc_stripe_settings_before_options_stripe_local_gateways_' . $this->id, array( 
				$this, 'navigation_menu' 
		) );
		add_action ( 'woocommerce_update_options_checkout_stripe_local_gateways_' . $this->id, array( 
				$this, 'process_admin_options' 
		) );
	}

	public function process_payment($order_id) {
		if (! $this->processing_payment) {
			$order = wc_get_order ( $order_id );
			
			$source_id = $this->get_new_source_id ();
			if (! empty ( $source_id )) {
				// source was created client side.
				$source = $this->gateway->fetch_payment_source ( $source_id );
				
				// save the order ID to the session. Stripe doesn't allow the source object's
				// redirect url to be updated so we can't pass order_id in url params.
				WC ()->session->set ( 'wc_stripe_order_id', $order_id );
			} else {
				// create the source
				$source = $this->gateway->create_source ( $this->get_source_args ( $order ) );
			}
			
			if (is_wp_error ( $source )) {
				wc_add_notice ( sprintf ( __ ( 'Error creating payment source. Reason: %s', 'woo-stripe-payment' ), $source->get_error_message () ), 'error' );
				$order->update_status ( 'failed', sprintf ( __ ( 'Error creating payment source. Reason: %s', 'woo-stripe-payment' ), $source->get_error_message () ) );
				return $this->order_error ();
			}
			
			$order->update_meta_data ( '_stripe_source_id', $source->id );
			$order->update_meta_data ( '_wc_stripe_mode', wc_stripe_mode () );
			
			$order->save ();
			
			return [ 'result' => 'success', 
					'redirect' => $this->get_source_redirect_url ( $source, $order ) 
			];
		} else {
			return parent::process_payment ( $order_id );
		}
	}

	/**
	 *
	 * @param \Stripe\Source $source        	
	 * @param WC_Order $order        	
	 */
	protected function get_source_redirect_url($source, $order) {
		return $source->redirect->url;
	}

	public function output_settings_nav() {
		parent::output_settings_nav ();
		include wc_stripe ()->plugin_path () . 'includes/admin/views/html-settings-local-payments-nav.php';
	}

	public function init_form_fields() {
		$this->form_fields = apply_filters ( 'wc_stripe_form_fields_' . $this->id, $this->get_local_payment_settings () );
	}

	public function init_supports() {
		$this->supports = [ 'tokenization', 'products', 
				'refunds' 
		];
	}

	/**
	 * Return an array of form fields for the gateway.
	 *
	 * @return array
	 */
	public function get_local_payment_settings() {
		return [];
	}

	public function get_localized_params() {
		return array_merge_recursive ( parent::get_localized_params (), [ 
				'local_payment_type' => $this->local_payment_type, 
				'return_url' => add_query_arg ( [ 
						'_payment_nonce' => wp_create_nonce ( 'local-payment' ), 
						'wc-stripe-local-gateway' => $this->id 
				], wc_get_checkout_url () ), 
				'element_params' => $this->get_element_params () 
		] );
	}

	public function get_element_params() {
		return [ 
				'style' => [ 
						'base' => [ 
								'padding' => '10px 12px', 
								'color' => '#32325d', 
								'fontFamily' => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif', 
								'fontSmoothing' => 'antialiased', 
								'fontSize' => '16px', 
								'::placeholder' => [ 
										'color' => '#aab7c4' 
								] 
						], 
						'invalid' => [ 
								'color' => '#fa755a' 
						] 
				] 
		];
	}

	/**
	 *
	 * @param WC_Order $order        	
	 */
	public function get_source_args($order) {
		return [ 'type' => $this->local_payment_type, 
				'amount' => wc_stripe_add_number_precision ( $order->get_total () ), 
				'currency' => $order->get_currency (), 
				'statement_descriptor' => sprintf ( __ ( 'Order %s', 'woo-stripe-payment' ), $order->get_order_number () ), 
				'owner' => [ 
						'name' => $this->get_name_from_order ( $order, 'billing' ), 
						'email' => $order->get_billing_email () 
				], 
				'redirect' => [ 
						'return_url' => $this->get_local_payment_return_url ( $order ) 
				] 
		];
	}

	/**
	 *
	 * @param WC_Order $order        	
	 * @return string
	 */
	protected function get_local_payment_return_url($order) {
		return add_query_arg ( [ 
				'_payment_nonce' => wp_create_nonce ( 'local-payment-' . $order->get_id () ), 
				'order_id' => $order->get_id (), 
				'wc-stripe-local-gateway' => $this->id 
		], wc_get_checkout_url () );
	}

	public function is_local_payment_available() {
		if (empty ( $this->countries )) {
			return in_array ( get_woocommerce_currency (), $this->currencies );
		} else {
			$customer = WC ()->customer;
			return $customer && in_array ( get_woocommerce_currency (), $this->currencies ) && in_array ( $customer->get_billing_country (), $this->countries );
		}
	}

	public function get_payment_token($method_id, $method_details) {
		/**
		 *
		 * @var WC_Payment_Token_Stripe_Local $token
		 */
		$token = parent::get_payment_token ( $method_id, $method_details );
		$token->set_gateway_title ( $this->title );
		return $token;
	}

	protected function get_payment_description() {
		$desc = '';
		if ($this->currencies) {
			$desc .= sprintf ( __ ( 'Gateway will appear when store currency is <strong>%s</strong>', 'woo-stripe-payment' ), implode ( ', ', $this->currencies ) );
		}
		if ($this->countries) {
			$desc .= sprintf ( __ ( ' & billing country is <strong>%s</strong>', 'woo-stripe-payment' ), implode ( ', ', $this->countries ) );
		}
		return $desc;
	}

	/**
	 *
	 * @param WC_Order $order        	
	 */
	public function set_order_lock($order) {
		update_post_meta ( $order->get_id (), '_stripe_lock', true );
	}

	/**
	 *
	 * @param WC_Order $order        	
	 */
	public function release_order_lock($order) {
		delete_post_meta ( $order->get_id (), '_stripe_lock' );
	}

	/**
	 *
	 * @param WC_Order $order        	
	 */
	public function has_order_lock($order) {
		return get_post_meta ( $order->get_id (), '_stripe_lock', true );
	}
}