<?php
defined ( 'ABSPATH' ) || exit ();

/**
 *
 * @author PaymentPlugins
 * @since 3.1.1
 * @package Stripe/Classes
 *         
 */
class WC_Stripe_Payment_Charge_Local extends WC_Stripe_Payment_Charge {

	/**
	 *
	 * @param WC_Order $order        	
	 */
	public function process_payment($order) {
		
		/**
		 * If there is no order lock, then this is not being processed via a webhook
		 */
		if (! $this->payment_method->has_order_lock ( $order )) {
			try {
				$source_id = $this->payment_method->get_new_source_token ();
				if (! empty ( $source_id )) {
					// source was created client side.
					$source = $this->gateway->fetch_payment_source ( $source_id );
					
					if (is_wp_error ( $source )) {
						throw new Exception ( $source->get_error_message () );
					}
					
					// update the source's metadata with the order id
					$this->gateway->update_source ( $source_id, [ 
							'metadata' => [ 
									'order_id' => $order->get_id (), 
									'created' => time () 
							] 
					], wc_stripe_order_mode ( $order ) );
				} else {
					// create the source
					$args = $this->payment_method->get_source_args ( $order );
					$args[ 'metadata' ][ 'order_id' ] = $order->get_id ();
					$args[ 'metadata' ][ 'created' ] = time ();
					$source = $this->gateway->create_source ( $args, wc_stripe_order_mode ( $order ) );
				}
				
				if (is_wp_error ( $source )) {
					throw new Exception ( $source->get_error_message () );
				}
				
				$order->update_meta_data ( WC_Stripe_Constants::SOURCE_ID, $source->id );
				$order->update_meta_data ( WC_Stripe_Constants::MODE, wc_stripe_mode () );
				
				$order->save ();
				
				return ( object ) [ 
						'complete_payment' => false, 
						'redirect' => $this->payment_method->get_source_redirect_url ( $source, $order ) 
				];
			} catch ( Exception $e ) {
				return new WP_Error ( 'source-error', $e->getMessage () );
			}
		} else {
			/**
			 * There is an order lock so this order is ready to be processed.
			 */
			return parent::process_payment ( $order );
		}
	}
}