<?php


namespace PaymentPlugins\Blocks\Stripe;


class Package {

	public static function init() {
		self::container()->get( Config::class );
	}

	/**
	 * @return \Automattic\WooCommerce\Blocks\Registry\Container
	 */
	public static function container() {
		static $container;
		if ( ! $container ) {
			$container = \Automattic\WooCommerce\Blocks\Package::container();
			$container->register( Config::class, function ( $container ) {
				return new Config( stripe_wc()->version(), $container, dirname( __DIR__ ) );
			} );
		}

		return $container;
	}


}