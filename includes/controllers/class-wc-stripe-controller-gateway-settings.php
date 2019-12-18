<?php
/**
 * @package Stripe/Controllers
 * @author PaymentPlugins
 *
 */
class WC_Stripe_Controller_Gateway_Settings extends WC_Stripe_Rest_Controller {

	protected $namespace = 'gateway-settings/';

	public function register_routes() {
		register_rest_route ( $this->rest_uri (), 'apple-domain', [ 
				'methods' => WP_REST_Server::CREATABLE, 
				'callback' => [ $this, 
						'register_apple_domain' 
				], 
				'permission_callback' => array( $this, 
						'admin_permission_check' 
				) 
		] );
		register_rest_route ( $this->rest_uri (), 'create-webook', [ 
				'methods' => WP_REST_Server::CREATABLE, 
				'callback' => [ $this, 'create_webhook' 
				], 
				'permission_callback' => array( $this, 
						'admin_permission_check' 
				) 
		] );
	}

	/**
	 * Register the site domain with Stripe for Apple Pay.
	 *
	 * @param WP_REST_Request $request        	
	 */
	public function register_apple_domain($request) {
		$gateway = new WC_Stripe_Gateway ();
		// try to add domain association file.
		if (isset ( $_SERVER[ 'DOCUMENT_ROOT' ] )) {
			$path = $_SERVER[ 'DOCUMENT_ROOT' ] . DIRECTORY_SEPARATOR . '.well-known';
			$file = $path . DIRECTORY_SEPARATOR . 'apple-developer-merchantid-domain-association';
			if (! file_exists ( $file )) {
				require_once ( ABSPATH . '/wp-admin/includes/file.php' );
				if (function_exists ( 'WP_Filesystem' ) && ( WP_Filesystem () )) {
					/**
					 *
					 * @var WP_Filesystem_Base $wp_filesystem
					 */
					global $wp_filesystem;
					if (! $wp_filesystem->is_dir ( $path )) {
						$wp_filesystem->mkdir ( $path );
					}
					$contents = $wp_filesystem->get_contents ( WC_STRIPE_PLUGIN_FILE_PATH . 'apple-developer-merchantid-domain-association' );
					$wp_filesystem->put_contents ( $file, $contents, 0755 );
				}
			}
		}
		$server_name = $_SERVER[ 'SERVER_NAME' ];
		try {
			$api_key = wc_stripe_get_secret_key ( 'live' );
			if (empty ( $api_key )) {
				throw new Exception ( __ ( 'You cannot register your domain until you have configured your Live API keys.', 'woo-stripe-payment' ) );
			}
			$result = $gateway->register_domain ( $server_name, 'live' );
			if (is_wp_error ( $result )) {
				throw new Exception ( $result->get_error_message () );
			}
			return rest_ensure_response ( [ 
					'message' => sprintf ( __ ( 'Domain %s registered successfully. You can confirm in your Stripe Dashboard at https://dashboard.stripe.com/account/apple_pay.', 'woo-stripe-payment' ), $server_name ) 
			] );
		} catch ( Exception $e ) {
			return new WP_Error ( 'domain-error', $e->getMessage (), [ 
					'status' => 200 
			] );
		}
	}

	/**
	 * Create a Stripe webhook for the site.
	 *
	 * @param WP_REST_Request $request        	
	 */
	public function create_webhook($request) {
		$url = wc_stripe ()->rest_api->webhook->rest_url ( 'webhook' );
		$api_settings = wc_stripe ()->api_settings;
		$gateway = new WC_Stripe_Gateway ( $api_settings->get_option ( 'mode' ) );
		// first fetch all webhooks
		$private_key = wc_stripe_get_secret_key ( $api_settings->get_option ( 'mode' ) );
		if (empty ( $private_key )) {
			return new WP_Error ( 'webhook-error', __ ( 'You must configure your secret key before creating webhooks.', 'woo-stripe-payment' ), [ 
					'status' => 200 
			] );
		}
		$webhooks = $gateway->webhooks ();
		if (! is_wp_error ( $webhooks )) {
			// validate that the webhook hasn't already been created.
			foreach ( $webhooks->data as $webhook ) {
				if ($webhook[ 'url' ] === $url) {
					return new WP_Error ( 'webhook-error', __ ( 'There is already a webhook configured for this site. If you want to delete the webhook, login to your Stripe Dashboard.', 'woo-stripe-payment' ), [ 
							'status' => 200 
					] );
				}
			}
		}
		
		// create the webhooks and save it to the api settings.
		$webhook = $gateway->create_webhook ( $url, apply_filters ( 'wc_stripe_webhook_events', [ 
				'charge.failed', 'charge.succeeded', 
				'source.chargeable' 
		] ) );
		if (is_wp_error ( $webhook )) {
			return new WP_Error ( $webhook->get_error_code (), $webhook->get_error_message (), [ 
					'status' => 200 
			] );
		} else {
			$api_settings->update_option ( 'webhook_url', $webhook[ 'url' ] );
			$api_settings->update_option ( 'webhook_secret', $webhook[ 'secret' ] );
			$api_settings->update_option ( 'webhook_id', $webhook[ 'id' ] );
			return rest_ensure_response ( [ 
					'message' => __ ( 'Webhook created in Stripe. You can test your webhook by logging in to the Stripe dashboard', 'woo-stripe-payment' ), 
					'secret' => $api_settings->get_option ( 'webhook_secret' ) 
			] );
		}
	}
}