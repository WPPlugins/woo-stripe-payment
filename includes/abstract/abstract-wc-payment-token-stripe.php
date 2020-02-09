<?php
if (! defined ( 'ABSPATH' )) {
	exit (); // Exit if accessed directly.
}
/**
 *
 * @since 3.0.0
 * @author PaymentPlugins
 * @package Stripe/Abstract
 *         
 */
abstract class WC_Payment_Token_Stripe extends WC_Payment_Token {

	protected $has_expiration = false;

	protected $object_type = 'payment_token';

	protected $extra_data = array( 'format' => '', 
			'method_type' => '', 
			'environment' => 'production', 'brand' => '' 
	);

	protected $stripe_data = array();

	/**
	 * The format of the payment method
	 *
	 * @var string
	 */
	protected $format = '';

	public function __construct($token = '') {
		// use reflection to merge all extra data keys.
		$this->extra_data = array_merge ( $this->extra_data, $this->get_stripe_data ( $this ) );
		parent::__construct ( $token );
	}

	/**
	 *
	 * @param mixed $details        	
	 */
	public abstract function details_to_props($details);

	public function set_format($value) {
		$this->format = $value;
	}

	public function set_method_type($value) {
		$this->set_prop ( 'method_type', $value );
	}

	public function set_environment($value) {
		$this->set_prop ( 'environment', $value );
	}

	public function get_method_type() {
		return $this->get_prop ( 'method_type' );
	}

	public function get_format() {
		return $this->format;
	}

	public function get_environment() {
		return $this->get_prop ( 'environment' );
	}

	/**
	 * Return a human readable representation of the payment method.
	 */
	public function get_payment_method_title($format = '') {
		$format = empty ( $format ) ? $this->get_format () : $format;
		$format = $this->get_formats ()[ $format ][ 'format' ];
		$data = $this->get_props_data ();
		return apply_filters ( 'wc_stripe_payment_method_title', str_replace ( array_keys ( $data ), $data, $format ), $this );
	}

	public function get_props_data() {
		$data = array();
		foreach ( $this->extra_data as $k => $v ) {
			$data[ '{' . $k . '}' ] = $this->get_prop ( $k );
		}
		return $data;
	}

	/**
	 * Returns an array of merged attributes comprised of the $stripe_data property.
	 *
	 * @param object $instance        	
	 */
	public function get_stripe_data($instance) {
		$data = array();
		try {
			$class = new ReflectionClass ( $instance );
			$props = $class->getDefaultProperties ();
			if (isset ( $props[ 'stripe_data' ] )) {
				$data = $props[ 'stripe_data' ];
			}
			if (is_subclass_of ( get_parent_class ( $instance ), 'WC_Payment_Token_Stripe' )) {
				$data = array_merge ( $this->get_stripe_data ( get_parent_class ( $instance ) ), $data );
			}
			return $data;
		} catch ( Exception $e ) {
			return array();
		}
	}

	/**
	 * Return a json array of data that represents the object.
	 *
	 * @return array
	 */
	public function to_json() {
		return apply_filters ( 'wc_stripe_get_' . $this->object_type . '_json', array( 
				'id' => $this->get_id (), 
				'type' => $this->get_type (), 
				'method_type' => $this->get_method_type (), 
				'token' => $this->get_token (), 
				'title' => $this->get_payment_method_title (), 
				'gateway' => $this->get_gateway_id () 
		) );
	}

	/**
	 * Return formats used by the token to display a human readable title.
	 */
	public abstract function get_formats();

	public function get_brand($context = 'view') {
		return $this->get_prop ( 'brand', $context );
	}

	public function set_brand($value) {
		$this->set_prop ( 'brand', $value );
	}

	public function get_html_classes() {
		return '';
	}

	public function has_expiration() {
		return $this->has_expiration;
	}
}