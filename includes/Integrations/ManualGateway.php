<?php

namespace BoatBookingCore\Integrations;

/**
 * Manual Payment Gateway
 * For "Pay on Arrival" or offline payments
 */
class ManualGateway implements PaymentGatewayInterface {

	public function get_id() {
		return 'manual';
	}

	public function get_title() {
		return __( 'Pay on Arrival', 'boat-booking-core' );
	}

	public function get_description() {
		return __( 'Pay directly at the marina when you arrive.', 'boat-booking-core' );
	}

	public function is_enabled() {
		// Always enabled as fallback
		return true;
	}

	public function process_payment( $booking_id, $amount, $currency = 'USD' ) {
		global $wpdb;
		
		// Update booking status to pending_payment (will be confirmed on arrival)
		$table = $wpdb->prefix . 'bbc_bookings';
		$wpdb->update(
			$table,
			array( 
				'payment_status' => 'pending',
				'status' => 'confirmed', // Confirm the booking but payment is pending
			),
			array( 'id' => $booking_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		// Get confirmation page from settings
		$pages_settings = get_option( 'bbc_pages_settings', array() );
		$confirmation_page_id = ! empty( $pages_settings['confirmation_page'] ) ? $pages_settings['confirmation_page'] : 0;
		
		if ( $confirmation_page_id ) {
			$redirect_url = add_query_arg( 'booking_id', $booking_id, get_permalink( $confirmation_page_id ) );
		} else {
			$redirect_url = add_query_arg( array( 'booking_id' => $booking_id, 'manual_payment' => 1 ), home_url( '/' ) );
		}
		
		return array(
			'success'  => true,
			'redirect' => $redirect_url,
			'message'  => __( 'Booking confirmed! Please pay on arrival.', 'boat-booking-core' ),
		);
	}

	public function handle_webhook() {
		// No webhook for manual payment
	}
}
