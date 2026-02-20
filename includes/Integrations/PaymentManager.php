<?php

namespace BoatBookingCore\Integrations;

/**
 * Payment Manager
 * Central registry for all payment gateways
 */
class PaymentManager {

	private static $gateways = array();

	public static function init() {
		// Register available gateways
		self::register_gateway( new ManualGateway() );
		self::register_gateway( new StripeGateway() );
		self::register_gateway( new PayPalStandardGateway() );
		
		// Initialize Stripe handlers
		$stripe_gateway = self::get_gateway( 'stripe' );
		if ( $stripe_gateway ) {
			add_action( 'init', array( $stripe_gateway, 'handle_webhook' ) );
			add_action( 'init', array( $stripe_gateway, 'handle_redirects' ) );
		}

		// Initialize PayPal handlers
		$paypal_gateway = self::get_gateway( 'paypal' );
		if ( $paypal_gateway && $paypal_gateway->is_enabled() ) {
			add_action( 'init', array( $paypal_gateway, 'handle_return' ) );
			// Hook PayPal IPN webhook - CRITICAL for payment confirmation
			add_action( 'init', array( $paypal_gateway, 'handle_webhook' ) );
		}
	}

	public static function register_gateway( PaymentGatewayInterface $gateway ) {
		self::$gateways[ $gateway->get_id() ] = $gateway;
	}

	public static function get_gateway( $gateway_id ) {
		return isset( self::$gateways[ $gateway_id ] ) ? self::$gateways[ $gateway_id ] : null;
	}

	public static function get_gateways() {
		return self::$gateways;
	}

	/**
	 * Get enabled gateways for checkout
	 */
	public static function get_enabled_gateways() {
		$enabled = array();
		foreach ( self::$gateways as $gateway ) {
			if ( $gateway->is_enabled() ) {
				$enabled[ $gateway->get_id() ] = $gateway;
			}
		}
		return $enabled;
	}

	public static function process_payment( $gateway_id, $booking_id, $amount, $currency = null ) {
		if ( ! isset( self::$gateways[ $gateway_id ] ) ) {
			return new \WP_Error( 'invalid_gateway', __( 'Invalid payment gateway.', 'boat-booking-core' ) );
		}

		// Get currency from settings if not provided
		if ( ! $currency ) {
			$general_settings = get_option( 'bbc_general_settings', array() );
			$currency = ! empty( $general_settings['currency'] ) ? $general_settings['currency'] : 'USD';
		}

		return self::$gateways[ $gateway_id ]->process_payment( $booking_id, $amount, $currency );
	}

	/**
	 * Get available payment methods for a booking
	 */
	public static function get_available_methods() {
		$methods = array();
		
		foreach ( self::get_enabled_gateways() as $gateway ) {
			$methods[] = array(
				'id'          => $gateway->get_id(),
				'title'       => $gateway->get_title(),
				'description' => $gateway->get_description(),
			);
		}
		
		return $methods;
	}
}
