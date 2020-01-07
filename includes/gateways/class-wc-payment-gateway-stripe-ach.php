<?php
/**
 * Gateway that processes ACH payments. Only available for U.S. based merchants at this time.
 * @since 3.0.5
 * @author Payment Plugins
 * @package Stripe/Gateways
 *
 */
class WC_Payment_Gateway_Stripe_ACH extends WC_Payment_Gateway_Stripe_Charge {

	/**
	 *
	 * @var object
	 */
	public $metadata_key = '';

	public function __construct() {
		$this->synchronous = false;
		$this->id = 'stripe_ach';
		$this->tab_title = __ ( 'ACH', 'woo-stripe-payment' );
		$this->template_name = 'ach.php';
		$this->token_type = 'Stripe_ACH';
		$this->method_title = __ ( 'Stripe ACH', 'woo-stripe-payment' );
		$this->method_description = __ ( 'ACH gateway that integrates with your Stripe account.', 'woo-stripe-payment' );
		$this->icon = wc_stripe ()->assets_url ( 'img/ach.svg' );
		$this->order_button_text = __ ( 'Bank Payment', 'woo-stripe-payment' );
		$this->metadata_key = $this->id . '_metadata';
		parent::__construct ();
		$this->settings[ 'charge_type' ] = 'capture';
	}

	/**
	 *
	 * {@inheritDoc}
	 *
	 * @see WC_Payment_Gateway::is_available()
	 */
	public function is_available() {
		$is_available = parent::is_available ();
		return $is_available && get_woocommerce_currency () == 'USD';
	}

	/**
	 *
	 * {@inheritDoc}
	 *
	 * @see WC_Payment_Gateway_Stripe::init_supports()
	 */
	public function init_supports() {
		/*
		 * $this->supports = [ 'tokenization', 'products',
		 * 'refunds'
		 * ];
		 */
		parent::init_supports ();
		unset ( $this->supports[ 'add_payment_method' ] );
	}

	/**
	 *
	 * {@inheritDoc}
	 *
	 * @see WC_Payment_Gateway_Stripe::enqueue_checkout_scripts()
	 */
	public function enqueue_checkout_scripts($scripts) {
		$scripts->enqueue_script ( 'ach', $scripts->assets_url ( 'js/frontend/ach-payments.js' ), array( 
				$scripts->get_handle ( 'external' ), 
				$scripts->get_handle ( 'plaid' ) 
		) );
		$scripts->localize_script ( 'ach', $this->get_localized_params () );
	}

	public function get_localized_params() {
		return array_merge_recursive ( parent::get_localized_params (), array( 
				'env' => $this->get_plaid_environment (), 
				'client_name' => $this->get_option ( 'client_name' ), 
				'public_key' => $this->get_option ( 'public_key' ), 
				'metadata_key' => '[name="' . $this->metadata_key . '"]' 
		) );
	}

	/**
	 *
	 * {@inheritDoc}
	 *
	 * @see WC_Payment_Gateway_Stripe_Charge::process_payment()
	 */
	public function process_payment($order_id) {
		$order = wc_get_order ( $order_id );
		
		// generate the access token first.
		if (! $this->use_saved_source ()) {
			try {
				$result = $this->fetch_access_token ( $this->get_public_token () );
				
				$result = $this->fetch_bank_token ( $result->access_token );
				
				$this->set_new_source_token ( $result->stripe_bank_account_token );
			} catch ( Exception $e ) {
				wc_add_notice ( sprintf ( __ ( 'Error processing payment. Reason: %s', 'woo-stripe-payment' ), $e->getMessage () ), 'error' );
			}
		}
		return parent::process_payment ( $order_id );
	}

	private function do_api_request($uri, $body, $method = 'POST') {
		$response = wp_safe_remote_post ( $this->get_plaid_url ( $uri ), [ 
				'headers' => [ 
						'Content-Type' => 'application/json' 
				], 'body' => wp_json_encode ( $body ), 
				'data_format' => 'body' 
		] );
		if (is_wp_error ( $response )) {
			throw new Exception ( $response->get_error_message () );
		} else {
			$body = json_decode ( $response[ 'body' ] );
			if ($response[ 'response' ][ 'code' ] > 299) {
				throw new Exception ( $body->error_message );
			} else {
				return $body;
			}
		}
	}

	private function fetch_access_token($public_token) {
		$env = $this->get_plaid_environment ();
		return $this->do_api_request ( 'item/public_token/exchange', [ 
				'client_id' => $this->get_option ( 'client_id' ), 
				'secret' => $this->get_option ( "{$env}_secret" ), 
				'public_token' => $public_token 
		] );
	}

	private function fetch_bank_token($access_token) {
		$env = $this->get_plaid_environment ();
		return $this->do_api_request ( 'processor/stripe/bank_account_token/create', [ 
				'client_id' => $this->get_option ( 'client_id' ), 
				'secret' => $this->get_option ( "{$env}_secret" ), 
				'access_token' => $access_token, 
				'account_id' => $this->get_metadata ()[ 'account_id' ] 
		] );
	}

	/**
	 * Return the base plaid api url.
	 *
	 * @return string
	 */
	private function get_base_url() {
		$url = '';
		switch ($this->get_plaid_environment ()) {
			case 'production' :
				$url = 'https://production.plaid.com/';
				break;
			case 'sandbox' :
				$url = 'https://sandbox.plaid.com/';
				break;
			case 'development' :
				$url = 'https://development.plaid.com/';
				break;
		}
		return $url;
	}

	private function get_plaid_url($uri) {
		return sprintf ( '%s%s', $this->get_base_url (), $uri );
	}

	public function get_plaid_environment() {
		return wc_stripe_mode () == 'test' ? 'sandbox' : 'production';
	}

	private function get_metadata() {
		return isset ( $_POST[ $this->metadata_key ] ) ? json_decode ( stripslashes ( $_POST[ $this->metadata_key ] ), true ) : null;
	}

	private function get_public_token() {
		return $this->get_new_source_token ();
	}

	public function get_saved_methods_label() {
		return __ ( 'Saved Banks', 'woo-stripe-payment' );
	}

	public function get_new_method_label() {
		return __ ( 'New Bank', 'woo-stripe-payment' );
	}
}