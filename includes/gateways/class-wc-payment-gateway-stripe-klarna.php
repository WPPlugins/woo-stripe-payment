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
		$this->template_name = 'klarna.php';
	}

	public function hooks() {
		parent::hooks ();
		add_action ( 'woocommerce_review_order_before_payment', array( 
				$this, 'enqueue_klarna' 
		) );
	}

	public function enqueue_klarna() {
		if ($this->is_available ()) {
			wc_stripe ()->scripts ()->enqueue_script ( 'klarna', 'https://x.klarnacdn.net/kp/lib/v1/api.js', [], wc_stripe ()->version (), true );
		}
	}

	public function get_local_payment_settings() {
		return [ 
				'desc' => array( 'type' => 'description', 
						'description' => $this->get_payment_description () 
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

	/**
	 *
	 * {@inheritDoc}
	 *
	 * @see WC_Payment_Gateway_Stripe::payment_fields()
	 */
	public function payment_fields() {
		// this might be an update checkout request. If so, update the source if it exists
		if (is_ajax () && ( $order_id = absint ( WC ()->session->get ( 'order_awaiting_payment' ) ) )) {
			$order = wc_get_order ( $order_id );
			$source_id = $order->get_meta ( '_stripe_source_id', true );
			$this->gateway->update_source ( $source_id, $this->get_update_source_args ( $order ) );
		}
		parent::payment_fields ();
	}

	private function get_update_source_args($order) {
		$args = $this->get_source_args ( $order );
		unset ( $args[ 'type' ], $args[ 'currency' ], $args[ 'statement_descriptor' ], $args[ 'redirect' ], $args[ 'klarna' ][ 'product' ] );
		return $args;
	}

	/**
	 *
	 * {@inheritDoc}
	 *
	 * @see WC_Payment_Gateway_Stripe_Local_Payment::get_source_args()
	 */
	public function get_source_args($order) {
		$args = array_merge_recursive ( parent::get_source_args ( $order ), [ 
				'klarna' => [ 'product' => 'payment', 
						'purchase_country' => $order->get_billing_country (), 
						'first_name' => $order->get_billing_first_name (), 
						'last_name' => $order->get_billing_last_name () 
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
				] 
		] );
		$args[ 'source_order' ] = [];
		/**
		 * Stripe's Klarna integration appears to have a bug where the shipping_first_name, and shipping_last_name always
		 * have to be populated.
		 */
		if ($order->get_shipping_address_1 ()) {
			unset ( $args[ 'owner' ][ 'name' ] );
			$args[ 'klarna' ][ 'shipping_first_name' ] = $order->get_shipping_first_name ();
			$args[ 'klarna' ][ 'shipping_last_name' ] = $order->get_shipping_last_name ();
			$args[ 'source_order' ][ 'shipping' ][ 'address' ] = [ 
					'city' => $order->get_billing_city (), 
					'country' => $order->get_shipping_country (), 
					'line1' => $order->get_shipping_address_1 (), 
					'line2' => $order->get_shipping_address_2 (), 
					'postal_code' => $order->get_shipping_postcode (), 
					'state' => $order->get_shipping_state () 
			];
		} else {
			$args[ 'klarna' ][ 'shipping_first_name' ] = $order->get_billing_first_name ();
			$args[ 'klarna' ][ 'shipping_last_name' ] = $order->get_billing_last_name ();
		}
		$types = [ 'line_item', 'tax', 'shipping', 
				'fee', 'coupon' 
		];
		foreach ( $order->get_items ( $types ) as $item ) {
			/**
			 *
			 * @var WC_Order_Item $item
			 */
			$source_item = [ 
					'description' => $item->get_name (), 
					'quantity' => $item->get_quantity (), 
					'currency' => $order->get_currency () 
			];
			
			if ($item instanceof WC_Order_Item_Product) {
				$source_item[ 'type' ] = 'sku';
				// $source_item[ 'parent' ] = $item->get_id ();
				$source_item[ 'amount' ] = wc_stripe_add_number_precision ( $order->get_item_subtotal ( $item, false ) );
			} elseif ($item instanceof WC_Order_Item_Shipping) {
				$source_item[ 'type' ] = 'shipping';
				$source_item[ 'amount' ] = wc_stripe_add_number_precision ( $item->get_total () );
			} elseif ($item instanceof WC_Order_Item_Coupon) {
				// $source_item[ 'type' ] = 'discount';
				$source_item[ 'amount' ] = - 1 * wc_stripe_add_number_precision ( $item->get_discount () );
			} else {
				continue;
			}
			$args[ 'source_order' ][ 'items' ][] = $source_item;
		}
		$args[ 'source_order' ][ 'items' ][] = [ 
				'type' => 'tax', 
				'amount' => wc_stripe_add_number_precision ( $order->get_total_tax () ), 
				'description' => __ ( 'Tax', 'woo-stripe-payment' ), 
				'quantity' => 1, 
				'currency' => $order->get_currency () 
		];
		return $args;
	}

	/**
	 *
	 * {@inheritDoc}
	 *
	 * @see WC_Payment_Gateway_Stripe_Local_Payment::get_source_redirect_url()
	 */
	protected function get_source_redirect_url($source, $order) {
		return '#local_payment=klarna&redirect=' . $this->get_local_payment_return_url ( $order ) . '&encoded_source=' . base64_encode ( wp_json_encode ( $source ) );
	}

	protected function get_local_payment_return_url($order) {
		return add_query_arg ( 'source', $order->get_meta ( '_stripe_source_id', true ), parent::get_local_payment_return_url ( $order ) );
	}

	/**
	 *
	 * @return mixed
	 */
	public function get_payment_categories() {
		return apply_filters ( 'wc_stripe_klarna_payment_categries', [ 
				'pay_now' => __ ( 'Pay Now', 'woo-stripe-payment' ), 
				'pay_later' => __ ( 'Pay Later', 'woo-stripe-payment' ), 
				'pay_over_time' => __ ( 'Pay Over Time', 'woo-stripe-payment' ) 
		] );
	}
}