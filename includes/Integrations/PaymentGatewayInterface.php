<?php

namespace BoatBookingCore\Integrations;

/**
 * Payment Gateway Interface
 * All payment gateways must implement this interface
 */
interface PaymentGatewayInterface {
	/**
	 * Get gateway ID
	 * @return string
	 */
	public function get_id();

	/**
	 * Get gateway title
	 * @return string
	 */
	public function get_title();

	/**
	 * Get gateway description
	 * @return string
	 */
	public function get_description();

	/**
	 * Check if gateway is enabled
	 * @return bool
	 */
	public function is_enabled();

	/**
	 * Process a payment
	 * @param int $booking_id
	 * @param float $amount
	 * @param string $currency
	 * @return array|WP_Error
	 */
	public function process_payment( $booking_id, $amount, $currency = 'USD' );

	/**
	 * Handle webhook/IPN
	 * @return void
	 */
	public function handle_webhook();
}
