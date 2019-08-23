<?php
/**
 * @version 3.0.0
 * 
 * @var WC_Payment_Gateway_Stripe $gateway
 */
$display_items = [ 
		'label' => esc_attr ( $product->get_name () ), 
		'type' => 'LINE_ITEM', 
		'price' => strval ( $product->get_price () ) 
]?>
<div id="wc-stripe-googlepay-container">
	<input type="hidden" id="googlepay_display_items"
		data-items="<?php echo htmlspecialchars(json_encode([$display_items]))?>" />
	<input type="hidden" id="googlepay_shipping_options"
		data-items="<?php echo $gateway->get_shipping_methods(true)?>" />
</div>