<?php


namespace PaymentPlugins\Stripe\Blocks\Payments\Gateways;


use PaymentPlugins\Stripe\Blocks\Payments\AbstractStripeLocalPayment;

/**
 * @since 4.0.23
 */
class BizumPayment extends AbstractStripeLocalPayment {

	protected $name = 'stripe_bizum';
}
