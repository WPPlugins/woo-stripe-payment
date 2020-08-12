<?php
/**
 * @version 3.1.8
 * @var WC_Payment_Gateway_Stripe[] $gateways
 */
?>
<ul class="wc-stripe-mini-cart-payment-methods">
	<?php foreach ( $gateways as $gateway ) : ?>
        <li class="payment_method_<?php echo $gateway->id ?>">
		<?php $gateway->mini_cart_fields() ?>
        </li>
	<?php endforeach; ?>
</ul>


