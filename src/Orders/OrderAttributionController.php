<?php

namespace PaymentPlugins\Stripe\Orders;

class OrderAttributionController {

	public function initialize() {
		add_filter( 'wc_order_attribution_stamp_checkout_html_actions', function ( $actions ) {
			// WooCommerce 9.0+ exposes wc_order_attribution.getAttributionData(), so the stamped inputs
			// are only needed by the JS fallback on older versions.
			if ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '9.0', '>=' ) ) {
				return $actions;
			}

			return array_merge(
				$actions,
				array( 'wc_stripe_product_before_payment_methods', 'wc_stripe_cart_before_payment_methods' ) );
		} );
	}
}