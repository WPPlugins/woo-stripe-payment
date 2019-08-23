<?php
if (! class_exists ( 'WC_Payment_Token_Stripe_CC' )) {
	return;
}
/**
 *
 * @author PaymentPlugins
 * @package Stripe/Tokens
 *         
 */
class WC_Payment_Token_Stripe_GooglePay extends WC_Payment_Token_Stripe_CC {

	protected $type = 'Stripe_GooglePay';

	/**
	 *
	 * {@inheritDoc}
	 *
	 * @see WC_Payment_Token_Stripe_CC::details_to_props()
	 */
	public function details_to_props($details) {
		parent::details_to_props ( $details );
	}
}
