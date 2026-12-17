<?php

defined( 'ABSPATH' ) || exit();

if ( ! class_exists( 'WC_Payment_Gateway_Stripe_Local_Payment' ) ) {
	return;
}

/**
 *
 * @package PaymentPlugins\Gateways
 * @author  PaymentPlugins
 * @since   4.0.23
 *
 */
class WC_Payment_Gateway_Stripe_Bizum extends WC_Payment_Gateway_Stripe_Local_Payment {

	use WC_Stripe_Local_Payment_Intent_Trait;

	public $id = 'stripe_bizum';

	protected $payment_method_type = 'bizum';

	private $account_countries = array(
		'AT', // Austria
		'AU', // Australia
		'BE', // Belgium
		'CA', // Canada
		'CH', // Switzerland
		'CZ', // Czech Republic
		'DE', // Germany
		'DK', // Denmark
		'ES', // Spain
		'FI', // Finland
		'FR', // France
		'GB', // United Kingdom
		'GR', // Greece
		'HU', // Hungary
		'IE', // Ireland
		'IT', // Italy
		'LT', // Lithuania
		'LU', // Luxembourg
		'NL', // Netherlands
		'NO', // Norway
		'PL', // Poland
		'PT', // Portugal
		'RO', // Romania
		'SE', // Sweden
		'SG', // Singapore
		'SI', // Slovenia
		'SK', // Slovakia
		'US', // United States
	);

	public function __construct( ...$args ) {
		$this->currencies         = array( 'EUR' );
		$this->countries          = $this->limited_countries = array( 'ES' );
		$this->tab_title          = __( 'Bizum', 'woo-stripe-payment' );
		$this->method_title       = __( 'Bizum (Stripe) by Payment Plugins', 'woo-stripe-payment' );
		$this->method_description = __( 'Bizum gateway that integrates with your Stripe account.', 'woo-stripe-payment' );
		parent::__construct( ...$args );
		$this->icon = $this->assets->assets_url( 'img/bizum.svg' );
	}

	protected function validate_local_payment_available( $currency, $billing_country, $total ) {
		// Bizum is only available to customers in Spain.
		if ( ! in_array( $billing_country, $this->limited_countries, true ) ) {
			return false;
		}

		// Bizum's transaction limits are €0.50 to €5,000.
		if ( $total < 0.5 || $total > 5000 ) {
			return false;
		}

		$account_country = stripe_wc()->account_settings->get_account_country( wc_stripe_mode() );

		return in_array( $account_country, $this->account_countries, true );
	}

}
