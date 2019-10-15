<?php
/**
 * @since 3.0.0
 * @package Stripe/Gateways
 * @author User
 *
 */
class WC_Payment_Gateway_Stripe_CC extends WC_Payment_Gateway_Stripe_Payment_Intent {

	public function __construct() {
		$this->id = 'stripe_cc';
		$this->tab_title = __ ( 'Credit Cards', 'woo-stripe-payment' );
		$this->template_name = 'credit-card.php';
		$this->token_type = 'Stripe_CC';
		$this->method_title = __ ( 'Stripe Credit Cards', 'woo-stripe-payment' );
		$this->method_description = __ ( 'Credit card gateway that integrates with your Stripe account.', 'woo-stripe-payment' );
		parent::__construct ();
	}

	public function hooks() {
		parent::hooks ();
	}

	public function get_icon() {
		return wc_stripe_get_template ( 'card-icons.php', array( 
				'cards' => $this->get_option ( 'cards' ), 
				'style' => $this->get_option ( 'icon_style' ) 
		) );
	}

	public function enqueue_checkout_scripts($scripts) {
		$scripts->enqueue_script ( 'credit-card', $scripts->assets_url ( 'js/frontend/credit-card.js' ), array( 
				$scripts->prefix . 'external', 
				$scripts->prefix . 'wc-stripe' 
		) );
		$scripts->localize_script ( 'credit-card', $this->get_localized_params () );
	}

	public function get_localized_params() {
		$data = parent::get_localized_params ();
		return array_merge ( $data, array( 
				'style' => $this->get_form_style (), 
				'elementOptions' => $this->get_element_options (), 
				'custom_form' => $this->is_custom_form_active (), 
				'html' => [ 
						'card_brand' => sprintf ( '<img id="wc-stripe-card" src="%s" />', $this->get_custom_form ()[ 'cardBrand' ] ) 
				], 
				'cards' => [ 
						'visa' => wc_stripe ()->assets_url ( 'img/cards/visa.svg' ), 
						'amex' => wc_stripe ()->assets_url ( 'img/cards/amex.svg' ), 
						'mastercard' => wc_stripe ()->assets_url ( 'img/cards/mastercard.svg' ), 
						'discover' => wc_stripe ()->assets_url ( 'img/cards/discover.svg' ), 
						'diners' => wc_stripe ()->assets_url ( 'img/cards/diners.svg' ), 
						'jcb' => wc_stripe ()->assets_url ( 'img/cards/jcb.svg' ), 
						'unionpay' => wc_stripe ()->assets_url ( 'img/cards/china_union_pay.svg' ), 
						'unknown' => $this->get_custom_form ()[ 'cardBrand' ] 
				] 
		) );
	}

	private function get_form_style() {
		if ($this->is_custom_form_active ()) {
			$style = $this->get_custom_form ()[ 'elementStyles' ];
		} else {
			$style = array( 
					'base' => array( 'color' => '#32325d', 
							'fontFamily' => '"Helvetica Neue", Helvetica, sans-serif', 
							'fontSmoothing' => 'antialiased', 
							'fontSize' => '18px', 
							'::placeholder' => array( 
									'color' => '#aab7c4' 
							), ':focus' => [] 
					), 
					'invalid' => array( 
							'color' => '#fa755a', 
							'iconColor' => '#fa755a' 
					) 
			);
		}
		return apply_filters ( 'wc_stripe_cc_element_style', $style );
	}

	private function get_custom_form() {
		return wc_stripe_get_custom_forms ()[ $this->get_option ( 'custom_form' ) ];
	}

	private function get_element_options() {
		return $this->get_custom_form ()[ 'elementOptions' ];
	}

	/**
	 * Returns true if custom forms are enabled.
	 *
	 * @return bool
	 */
	public function is_custom_form_active() {
		return $this->get_option ( 'form_type' ) === 'custom';
	}

	public function get_custom_form_template() {
		$form = $this->get_option ( 'custom_form' );
		return wc_stripe_get_custom_forms ()[ $form ][ 'template' ];
	}

	/**
	 * Returns true if the postal code field is enabled.
	 *
	 * @return bool
	 */
	public function postal_enabled() {
		if (is_checkout ()) {
			return $this->is_active ( 'postal_enabled' );
		}
		if (is_add_payment_method_page ()) {
			return true;
		}
	}

	/**
	 * Returns true if the cvv field is enabled.
	 *
	 * @return bool
	 */
	public function cvv_enabled() {
		return $this->is_active ( 'cvv_enabled' );
	}
}