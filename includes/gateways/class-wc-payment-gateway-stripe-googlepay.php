<?php
defined( 'ABSPATH' ) || exit();

if ( ! class_exists( 'WC_Payment_Gateway_Stripe' ) ) {
	return;
}

/**
 *
 * @author PaymentPlugins
 * @since 3.0.0
 * @package Stripe/Gateways
 */
class WC_Payment_Gateway_Stripe_GooglePay extends WC_Payment_Gateway_Stripe {

	use WC_Stripe_Payment_Charge_Trait;

	public function __construct() {
		$this->id                 = 'stripe_googlepay';
		$this->tab_title          = __( 'Google Pay', 'woo-stripe-payment' );
		$this->template_name      = 'googlepay.php';
		$this->token_type         = 'Stripe_GooglePay';
		$this->method_title       = __( 'Stripe Google Pay', 'woo-stripe-payment' );
		$this->method_description = __( 'Google Pay gateway that integrates with your Stripe account.', 'woo-stripe-payment' );
		parent::__construct();
		$this->icon = wc_stripe()->assets_url( 'img/' . $this->get_option( 'icon' ) . '.svg' );
	}

	public function init_supports() {
		parent::init_supports();
		$this->supports[] = 'wc_stripe_cart_checkout';
		$this->supports[] = 'wc_stripe_product_checkout';
		$this->supports[] = 'wc_stripe_banner_checkout';
	}

	public function enqueue_checkout_scripts( $scripts ) {
		$scripts->enqueue_script(
			'googlepay-checkout',
			$scripts->assets_url( 'js/frontend/googlepay-checkout.js' ),
			array(
				$scripts->get_handle( 'wc-stripe' ),
				$scripts->get_handle( 'gpay' ),
			),
			wc_stripe()->version(),
			true
		);
		$scripts->localize_script( 'googlepay-checkout', $this->get_localized_params() );
	}

	public function enqueue_product_scripts( $scripts ) {
		$scripts->enqueue_script(
			'googlepay-product',
			$scripts->assets_url( 'js/frontend/googlepay-product.js' ),
			array(
				$scripts->get_handle( 'wc-stripe' ),
				$scripts->get_handle( 'gpay' ),
			),
			wc_stripe()->version(),
			true
		);
		$scripts->localize_script( 'googlepay-product', $this->get_localized_params() );
	}

	public function enqueue_cart_scripts( $scripts ) {
		$scripts->enqueue_script(
			'googlepay-cart',
			$scripts->assets_url( 'js/frontend/googlepay-cart.js' ),
			array(
				$scripts->get_handle( 'wc-stripe' ),
				$scripts->get_handle( 'gpay' ),
			),
			wc_stripe()->version(),
			true
		);
		$scripts->localize_script( 'googlepay-cart', $this->get_localized_params() );
	}

	public function enqueue_admin_scripts() {
		wp_register_script( 'gpay-external', wc_stripe()->scripts()->global_scripts['gpay'], array(), wc_stripe()->version(), true );
		wp_enqueue_script(
			'wc-stripe-gpay-admin',
			wc_stripe()->assets_url( 'js/admin/googlepay.js' ),
			array(
				'gpay-external',
				'wc-stripe-admin-settings',
			),
			wc_stripe()->version(),
			true
		);
	}

	public function get_localized_params() {
		$data = array_merge_recursive(
			parent::get_localized_params(),
			array(
				'environment'       => wc_stripe_mode() === 'test' ? 'TEST' : 'PRODUCTION',
				'merchant_id'       => wc_stripe_mode() === 'test' ? '' : $this->get_option( 'merchant_id' ),
				'merchant_name'     => $this->get_option( 'merchant_name' ),
				'button_color'      => $this->get_option( 'button_color' ),
				'button_style'      => $this->get_option( 'button_style' ),
				'total_price_label' => __( 'Total', 'woo-stripe-payment' ),
				'routes'            => array( 'payment_data' => wc_stripe()->rest_api->googlepay->rest_url( 'shipping-data' ) ),
				'messages'          => array( 'invalid_amount' => __( 'Please update you product quantity before using Google Pay.', 'woo-stripe-payment' ) ),
				'dynamic_price'     => $this->is_active( 'dynamic_price' ),
			)
		);

		return $data;
	}

	public function get_display_items( $encode = false ) {
		$items = array();
		global $wp;
		if ( wcs_stripe_active() && WC_Subscriptions_Change_Payment_Gateway::$is_request_to_change_payment ) {
			$subscription = wcs_get_subscription( absint( $_GET['change_payment_method'] ) );
			$items[]      = array(
				'label' => __( 'Subscription', 'woo-stripe-payment' ),
				'type'  => 'SUBTOTAL',
				'price' => strval( $subscription->get_total() ),
			);
		} elseif ( is_product() ) {
			global $product;
			$items[] = array(
				'label' => esc_attr( $product->get_name() ),
				'type'  => 'LINE_ITEM',
				'price' => strval( $product->get_price() ),
			);
		} elseif ( is_checkout() && isset( $wp->query_vars['order-pay'] ) ) {
			$order = wc_get_order( absint( $wp->query_vars['order-pay'] ) );
			// add all order items
			foreach ( $order->get_items() as $item ) {
				/**
				 *
				 * @var WC_Order_Item_Product $item
				 */
				$qty = $item->get_quantity();

				$items[] = array(
					'label' => $qty > 1 ? sprintf( '%s X %s', $item->get_name(), $qty ) : $item->get_name(),
					'type'  => 'LINE_ITEM',
					'price' => strval( $item->get_subtotal() ),
				);
			}
			// shipping total
			if ( $order->get_shipping_total() ) {
				$items[] = array(
					'label' => __( 'Shipping', 'woo-stripe-payment' ),
					'type'  => 'LINE_ITEM',
					'price' => strval( $order->get_shipping_total() ),
				);
			}
			// discount total
			if ( $order->get_total_discount() ) {
				$items[] = array(
					'label' => __( 'Discount', 'woo-stripe-payment' ),
					'type'  => 'LINE_ITEM',
					'price' => strval( $order->get_total_discount() ),
				);
			}
			if ( $order->get_fees() ) {
				$fee_total = 0;
				foreach ( $order->get_fees() as $fee ) {
					$fee_total += $fee->get_total();
				}
				$items[] = array(
					'label' => __( 'Fees', 'woo-stripe-payment' ),
					'type'  => 'LINE_ITEM',
					'price' => strval( $fee_total ),
				);
			}
			// tax total
			if ( $order->get_total_tax() ) {
				$items[] = array(
					'label' => __( 'Tax', 'woocommerce' ),
					'type'  => 'TAX',
					'price' => strval( $order->get_total_tax() ),
				);
			}
		} else {
			$this->get_cart_display_items( $items );
		}

		return $encode ? htmlspecialchars( json_encode( $items ) ) : $items;
	}

	/**
	 * @param array $items
	 *
	 * @since 3.1.7
	 */
	private function get_cart_display_items( &$items = array() ) {
		$incl_tax = wc_stripe_display_prices_including_tax();
		$decimals = ( ( $decimals = wc_get_price_decimals() ) < 2 ? $decimals : 2 );
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			/**
			 *
			 * @var WC_Product $product
			 */
			$product = $cart_item['data'];
			$qty     = $cart_item['quantity'];
			$args    = array( 'qty' => $qty );
			$items[] = array(
				'label' => $qty > 1 ? sprintf( '%s X %s', $product->get_name(), $qty ) : $product->get_name(),
				'type'  => 'LINE_ITEM',
				'price' => strval( round( $incl_tax ? wc_get_price_including_tax( $product, $args ) : wc_get_price_excluding_tax( $product, $args ), $decimals ) ),
			);
		}
		if ( WC()->cart->needs_shipping() ) {
			$items[] = array(
				'label' => __( 'Shipping', 'woo-stripe-payment' ),
				'type'  => 'LINE_ITEM',
				'price' => strval( round( $incl_tax ? WC()->cart->shipping_total + WC()->cart->shipping_tax_total : WC()->cart->shipping_total, $decimals ) ),
			);
		}

		// fees
		foreach ( WC()->cart->get_fees() as $fee_item ) {
			/**
			 *
			 * @var WC_Order_I
			 */
			$items[] = array(
				'label' => $fee_item->name,
				'type'  => 'LINE_ITEM',
				'price' => strval( round( $incl_tax ? $fee_item->total + $fee_item->tax : $fee_item->total, $decimals ) ),
			);
		}

		// coupons
		if ( WC()->cart->discount_cart != 0 ) {
			$items[] = array(
				'label' => __( 'Discount', 'woo-stripe-payment' ),
				'type'  => 'LINE_ITEM',
				'price' => strval(
					round(
						- 1 *
						abs( $incl_tax ? WC()->cart->discount_cart + WC()->cart->discount_cart_tax : WC()->cart->discount_cart ),
						$decimals
					)
				),
			);
		}

		if ( ! $incl_tax && wc_tax_enabled() ) {
			$item = array(
				'label' => __( 'Tax', 'woo-stripe-payment' ),
				'type'  => 'TAX',
				'price' => strval( round( WC()->cart->get_taxes_total(), $decimals ) ),
			);
			if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) {
				if ( 0 < WC()->cart->get_taxes_total() ) {
					$items[] = $item;
				}
			} else {
				$items[] = $item;
			}
		}
	}

	public function get_shipping_methods( $encode = false ) {
		if ( wcs_stripe_active() && WC_Subscriptions_Change_Payment_Gateway::$is_request_to_change_payment ) {
			$methods = array();
		} else {
			$methods  = array();
			$packages = WC()->shipping()->get_packages();
			foreach ( $packages as $i => $package ) {
				foreach ( $package['rates'] as $rate ) {
					/**
					 *
					 * @var WC_Shipping_Rate $rate
					 */
					$methods[] = array(
						'id'          => sprintf( '%s:%s', $i, $rate->id ),
						'label'       => $this->get_shipping_method_label( $rate ),
						'description' => '',
					);
				}
			}
			if ( empty( $methods ) ) {
				// GPay does not like empty shipping methods. Make a temporary one;
				$methods[] = array(
					'id'          => 'default',
					'label'       => __( 'Waiting...', 'woo-stripe-payment' ),
					'description' => __( 'loading shipping methods...', 'woo-stripe-payment' ),
				);
			}
		}

		return $encode ? htmlspecialchars( json_encode( $methods ) ) : $methods;
	}

	/**
	 * Return a formatted shipping method label.
	 * <strong>Example</strong>&nbsp;5 Day shipping: 5 USD
	 *
	 * @param WC_Shipping_Rate $rate
	 *
	 * @return
	 */
	public function get_shipping_method_label( $rate ) {
		$incl_tax = wc_stripe_display_prices_including_tax();

		if ( $incl_tax ) {
			$total = $rate->cost + $rate->get_shipping_tax();
		} else {
			$total = $rate->cost;
		}
		$decimals = ( ( $decimals = wc_get_price_decimals() ) < 2 ? $decimals : 2 );
		$total    = number_format( $total, $decimals );
		$label    = sprintf( '%s: %s %s', $rate->get_label(), $total, get_woocommerce_currency() );

		if ( $incl_tax ) {
			if ( $rate->get_shipping_tax() > 0 && ! wc_prices_include_tax() ) {
				$label .= ' ' . WC()->countries->inc_tax_or_vat();
			}
		} else {
			if ( $rate->get_shipping_tax() > 0 && wc_prices_include_tax() ) {
				$label .= ' ' . WC()->countries->ex_tax_or_vat();
			}
		}

		return $label;
	}

	public function add_to_cart_response( $data ) {
		$data['googlepay']['displayItems'] = $this->get_display_items();

		return $data;
	}

	/**
	 * Outputs fields required by Google Pay to render the payment wallet.
	 */
	public function output_display_items() {
		printf( '<input type="hidden" id="%1$s" data-items="%2$s"/>', 'googlepay_display_items', $this->get_display_items( true ) );
		printf( '<input type="hidden" id="%1$s" data-items="%2$s"/>', 'googlepay_shipping_options', $this->get_shipping_methods( true ) );
	}
}
