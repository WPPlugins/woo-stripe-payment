<?php
return array( 
		'enabled' => array( 
				'title' => __ ( 'Enabled', 'woo-stripe' ), 
				'type' => 'checkbox', 'default' => 'yes', 
				'value' => 'yes', 'desc_tip' => true, 
				'description' => __ ( 'If enabled, your site can accept credit card payments through Stripe.', 'woo-stripe' ) 
		), 
		'desc1' => array( 'type' => 'description', 
				'description' => sprintf ( __ ( '%sTest cards%s', 'woo-stripe' ), '<a target="_blank" href="https://stripe.com/docs/testing#cards">', '</a>' ) 
		), 
		'general_settings' => array( 'type' => 'title', 
				'title' => __ ( 'General Settings', 'woo-stripe' ) 
		), 
		'title_text' => array( 'type' => 'text', 
				'title' => __ ( 'Title', 'woo-stripe' ), 
				'default' => __ ( 'Credit Cards', 'woo-stripe' ), 
				'desc_tip' => true, 
				'description' => __ ( 'Title of the credit card gateway' ) 
		), 
		'description' => array( 
				'title' => __ ( 'Description', 'woo-stripe' ), 
				'type' => 'text', 'default' => '', 
				'description' => __ ( 'Leave blank if you don\'t want a description to show for the gateway.', 'woo-stripe' ), 
				'desc_tip' => true 
		), 
		'method_format' => array( 
				'title' => __ ( 'Credit Card Display', 'woo-stripe' ), 
				'type' => 'select', 
				'class' => 'wc-enhanced-select', 
				'options' => wp_list_pluck ( $this->get_method_formats (), 'example' ), 
				'value' => '', 'default' => 'type_ending_in', 
				'desc_tip' => true, 
				'description' => __ ( 'This option allows you to customize how the credit card will display for your customers on orders, subscriptions, etc.' ) 
		), 
		'charge_type' => array( 'type' => 'select', 
				'title' => __ ( 'Charge Type', 'woo-stripe' ), 
				'default' => 'capture', 
				'class' => 'wc-enhanced-select', 
				'options' => array( 
						'capture' => __ ( 'Capture', 'woo-stripe' ), 
						'authorize' => __ ( 'Authorize', 'woo-stripe' ) 
				), 'desc_tip' => true, 
				'description' => __ ( 'This option determines whether the customer\'s funds are captured immediately or authorized and can be captured at a later date.', 'woo-stripe' ) 
		), 
		'order_status' => array( 'type' => 'select', 
				'title' => __ ( 'Order Status', 'woo-stripe' ), 
				'default' => 'default', 
				'class' => 'wc-enhanced-select', 
				'options' => array_merge ( array( 
						'default' => __ ( 'Default', 'woo-stripe' ) 
				), wc_get_order_statuses () ), 
				'tool_tip' => true, 
				'description' => __ ( 'This is the status of the order once payment is complete. If <b>Default</b> is selected, then WooCommerce will set the order status automatically based on internal logic which states if a product is virtual and downloadable then status is set to complete. Products that require shipping are set to Processing. Default is the recommended setting as it allows standard WooCommerce code to process the order status.', 'woo-stripe' ) 
		), 
		'save_card_enabled' => array( 'type' => 'checkbox', 
				'value' => 'yes', 'default' => 'yes', 
				'title' => __ ( 'Allow Credit Card Save', 'woo-stripe' ), 
				'desc_tip' => false, 
				'description' => __ ( 'If enabled, a checkbox will be available on the checkout page allowing your customer\'s to save their credit card. The payment methods are stored securely in Stripe\'s vault and never touch your server. Note: if the cart contains a subscription, there will be no checkbox because the payment method will be saved automatically. There will also be no checkbox for guest checkout as a user must be logged in to save a payment method.', 'woo-stripe' ) 
		), 
		'cards' => array( 'type' => 'multiselect', 
				'title' => __ ( 'Accepted Payment Methods', 'wwoo-stripe' ), 
				'class' => 'wc-enhanced-select stripe-accepted-cards', 
				'default' => array( 'amex', 'discover', 
						'visa', 'mastercard' 
				), 
				'options' => array( 
						'visa' => __ ( 'Visa', 'wwoo-stripe' ), 
						'amex' => __ ( 'Amex', 'wwoo-stripe' ), 
						'discover' => __ ( 'Discover', 'wwoo-stripe' ), 
						'mastercard' => __ ( 'MasterCard', 'wwoo-stripe' ), 
						'jcb' => __ ( 'JCB', 'wwoo-stripe' ), 
						'maestro' => __ ( 'Maestro', 'wwoo-stripe' ), 
						'diners' => __ ( 'Diners Club', 'wwoo-stripe' ), 
						'china_union_pay' => __ ( 'Union Pay', 'wwoo-stripe' ) 
				), 'desc_tip' => true, 
				'description' => __ ( 'The selected icons will show customers which credit card brands you accept.', 'wwoo-stripe' ) 
		), 
		'form_title' => array( 'type' => 'title', 
				'title' => __ ( 'Credit Card Form', 'woo-stripe' ) 
		), 
		'form_type' => array( 
				'title' => __ ( 'Card Form', 'woo-stripe' ), 
				'type' => 'select', 
				'options' => array( 
						'inline' => __ ( 'Stripe form', 'woo-stripe' ), 
						'custom' => __ ( 'Custom form', 'woo-stripe' ) 
				), 'default' => 'inline', 
				'description' => __ ( 'The Stripe form option displays a CC form rendered by Stripe. It works well with most themes. The custom card forms are offered if you want more options on the CC form design.', 'woo-stripe' ) 
		), 
		'custom_form' => array( 
				'title' => __ ( 'Custom Form', 'woo-stripe' ), 
				'type' => 'select', 
				'options' => wp_list_pluck ( wc_stripe_get_custom_forms (), 'label' ), 
				'default' => 'bootstrap', 
				'description' => __ ( 'The design of the credit card form.', 'woo-stripe' ), 
				'desc_tip' => true, 
				'custom_attributes' => array( 
						'data-show-if' => array( 
								'form_type' => 'custom' 
						) 
				) 
		), 
		'postal_enabled' => array( 
				'title' => __ ( 'Postal Code', 'woo-stripe' ), 
				'type' => 'checkbox', 'default' => 'yes', 
				'description' => __ ( 'If enabled, the CC form will show the postal code on the checkout page. If disabled, the billing field\'s postal code will be used. The postal code will show on the Add Payment Method page for security reasons.', 'woo-stripe' ), 
				'desc_tip' => true, 
				'custom_attributes' => array( 
						'data-show-if' => array( 
								'form_type' => 'custom' 
						) 
				) 
		), 
		/* 'cvv_enabled' => array( 
				'title' => __ ( 'CVV Code', 'woo-stripe' ), 
				'type' => 'checkbox', 'default' => 'yes', 
				'description' => __ ( 'If enabled, the CC form will show the cvv field.', 'woo-stripe' ), 
				'desc_tip' => true, 
				'custom_attributes' => array( 
						'data-show-if' => array( 
								'form_type' => 'custom' 
						) 
				) 
		)  */
);