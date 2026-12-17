<?php

namespace PaymentPlugins\Stripe\Utilities;

/**
 * @since 4.0.22
 */
class OrderUtil {

	/**
	 * WC_Order::key_is_valid() passes the key to hash_equals(), which throws a TypeError
	 * on PHP 8 for non-strings (e.g. a missing param or key[]=x). This utility method was created
	 * to avoid duplicate code and PHP errors.
	 *
	 * @param \WC_Order|mixed $order
	 * @param mixed           $key
	 *
	 * @return bool
	 */
	public static function key_is_valid( $order, $key ) {
		return $order instanceof \WC_Order && is_string( $key ) && $order->key_is_valid( $key );
	}

	/**
	 * @param \WC_Order $order
	 *
	 * @return bool
	 * @since 4.0.23
	 */
	public static function is_awaiting_payment( $order ) {
		return ! $order->get_date_paid() && $order->has_status( array( 'pending', 'failed' ) );
	}
}