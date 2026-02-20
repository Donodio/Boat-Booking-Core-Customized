<?php

namespace BoatBookingCore\Frontend;

class BookingHandler {

	public function __construct() {
		add_action( 'wp_ajax_bbc_check_availability', array( $this, 'check_availability' ) );
		add_action( 'wp_ajax_nopriv_bbc_check_availability', array( $this, 'check_availability' ) );

		add_action( 'wp_ajax_bbc_create_booking', array( $this, 'create_booking' ) );
		add_action( 'wp_ajax_nopriv_bbc_create_booking', array( $this, 'create_booking' ) );

		add_action( 'wp_ajax_bbc_get_time_slots', array( $this, 'get_time_slots' ) );
		add_action( 'wp_ajax_nopriv_bbc_get_time_slots', array( $this, 'get_time_slots' ) );
	}

	public function check_availability() {
		check_ajax_referer( 'bbc_booking_nonce', 'nonce' );

		$boat_id = isset( $_POST['boat_id'] ) ? intval( $_POST['boat_id'] ) : 0;
		$start   = isset( $_POST['start_date'] ) ? sanitize_text_field( $_POST['start_date'] ) : '';
		$end     = isset( $_POST['end_date'] ) ? sanitize_text_field( $_POST['end_date'] ) : '';

		if ( ! $boat_id || ! $start || ! $end ) {
			wp_send_json_error( array( 'message' => 'Invalid parameters' ) );
		}

		// Convert frontend format to DB format if needed
		// Assuming Y-m-d H:i:s from frontend for now

		$is_available = \BoatBookingCore\Models\BookingEngine::is_available( $boat_id, $start, $end );

		if ( $is_available ) {
			wp_send_json_success( array( 'message' => 'Available' ) );
		} else {
			wp_send_json_error( array( 'message' => 'Not available' ) );
		}
	}

	public function create_booking() {
		check_ajax_referer( 'bbc_booking_nonce', 'nonce' );

		// Sanitize inputs
		$boat_id = isset( $_POST['boat_id'] ) ? intval( $_POST['boat_id'] ) : 0;
		$start   = isset( $_POST['start_date'] ) ? sanitize_text_field( $_POST['start_date'] ) : '';
		$end     = isset( $_POST['end_date'] ) ? sanitize_text_field( $_POST['end_date'] ) : '';
		$name    = isset( $_POST['guest_name'] ) ? sanitize_text_field( $_POST['guest_name'] ) : '';
		$email   = isset( $_POST['guest_email'] ) ? sanitize_email( $_POST['guest_email'] ) : '';
		$phone   = isset( $_POST['guest_phone'] ) ? sanitize_text_field( $_POST['guest_phone'] ) : '';
		$notes   = isset( $_POST['notes'] ) ? sanitize_textarea_field( $_POST['notes'] ) : '';
		$guests  = isset( $_POST['guests'] ) ? intval( $_POST['guests'] ) : 1;
		$payment_method = isset( $_POST['payment_method'] ) ? sanitize_text_field( $_POST['payment_method'] ) : 'manual';

		if ( ! $boat_id || ! $start || ! $end || ! $name || ! $email ) {
			wp_send_json_error( array( 'message' => 'Missing required fields' ) );
		}

		// Convert ISO dates if needed
		if ( strpos( $start, 'T' ) !== false ) {
			$start = date( 'Y-m-d H:i:s', strtotime( $start ) );
		}
		if ( strpos( $end, 'T' ) !== false ) {
			$end = date( 'Y-m-d H:i:s', strtotime( $end ) );
		}

		// Check availability first
		$is_available = \BoatBookingCore\Models\BookingEngine::is_available( $boat_id, $start, $end );
		if ( ! $is_available ) {
			wp_send_json_error( array( 'message' => 'Selected dates are not available. Please choose different dates.' ) );
		}

		// Generate booking reference
		$reference = 'BBK-' . strtoupper( substr( md5( $boat_id . $start . time() ), 0, 8 ) );

		$data = array(
			'boat_id'      => $boat_id,
			'start_date'   => $start,
			'end_date'     => $end,
			'guest_name'   => $name,
			'guest_email'  => $email,
			'guest_phone'  => $phone,
			'notes'        => $notes,
			'status'       => 'pending_payment',
			'payment_method' => $payment_method,
		);

		// Handle user ID if logged in
		if ( is_user_logged_in() ) {
			$data['user_id'] = get_current_user_id();
		}

		// Calculate total price
		$total_price = \BoatBookingCore\Models\PricingCalculator::calculate( $boat_id, $start, $end );
		$data['total_price'] = $total_price;

		// Create the booking
		$booking_id = \BoatBookingCore\Models\BookingEngine::create_booking( $data );

		if ( is_wp_error( $booking_id ) ) {
			wp_send_json_error( array( 'message' => $booking_id->get_error_message() ) );
		}

		// Update with reference number
		update_post_meta( $booking_id, '_bbc_booking_reference', $reference );

		// Send email notifications
		do_action( 'bbc_booking_created', $booking_id, $data );

		// Get thank you page URL
		$thank_you_page_id = get_option( 'bbc_thank_you_page_id', 0 );
		$redirect_url = '';
		if ( $thank_you_page_id ) {
			$redirect_url = add_query_arg( 'booking_id', $booking_id, get_permalink( $thank_you_page_id ) );
		}

		// Build message based on payment method
		$message = '';
		switch ( $payment_method ) {
			case 'stripe':
				$message = __( 'Proceed to complete your payment.', 'boat-booking-core' );
				break;
			case 'paypal':
				$message = __( 'You will be redirected to PayPal to complete payment.', 'boat-booking-core' );
				break;
			default:
				$message = __( 'Your booking request has been received. We will contact you to confirm availability and payment.', 'boat-booking-core' );
				break;
		}

		wp_send_json_success( array( 
			'booking_id' => $reference,
			'message' => $message,
			'redirect' => $redirect_url,
			'total' => $total_price,
		) );
	}

	public function get_time_slots() {
		check_ajax_referer( 'bbc_booking_nonce', 'nonce' );

		$boat_id = isset( $_GET['boat_id'] ) ? intval( $_GET['boat_id'] ) : 0;
		$date    = isset( $_GET['date'] ) ? sanitize_text_field( $_GET['date'] ) : '';
		$duration = isset( $_GET['duration'] ) ? intval( $_GET['duration'] ) : 4;

		if ( ! $boat_id || ! $date ) {
			wp_send_json_error( array( 'message' => 'Invalid parameters' ) );
		}

		// Get booked slots for this date
		$booked_slots = \BoatBookingCore\Models\BookingEngine::get_booked_slots_for_date( $boat_id, $date );
		
		// Get opening hours for this boat (default if not set)
		$opening_hours = get_post_meta( $boat_id, '_bbc_opening_hours', true );
		if ( empty( $opening_hours ) ) {
			$opening_hours = array(
				'monday'    => array( 'enabled' => true, 'open' => '07:00', 'close' => '20:00' ),
				'tuesday'   => array( 'enabled' => true, 'open' => '07:00', 'close' => '20:00' ),
				'wednesday' => array( 'enabled' => true, 'open' => '07:00', 'close' => '20:00' ),
				'thursday'  => array( 'enabled' => true, 'open' => '07:00', 'close' => '20:00' ),
				'friday'    => array( 'enabled' => true, 'open' => '07:00', 'close' => '20:00' ),
				'saturday'  => array( 'enabled' => true, 'open' => '07:00', 'close' => '20:00' ),
				'sunday'    => array( 'enabled' => true, 'open' => '07:00', 'close' => '20:00' ),
			);
		}
		
		// Get day of week
		$date_obj = new \DateTime( $date );
		$day_of_week = strtolower( $date_obj->format( 'l' ) );
		$day_hours = isset( $opening_hours[ $day_of_week ] ) ? $opening_hours[ $day_of_week ] : array( 'enabled' => true, 'open' => '07:00', 'close' => '20:00' );
		
		// Generate available slots based on opening hours and duration
		$all_slots = array();
		if ( $day_hours['enabled'] ) {
			$open_hour = (int) explode( ':', $day_hours['open'] )[0];
			$close_hour = (int) explode( ':', $day_hours['close'] )[0];
			
			for ( $hour = $open_hour; $hour <= $close_hour - $duration; $hour++ ) {
				$time_str = sprintf( '%02d:00', $hour );
				$all_slots[] = $time_str;
			}
		}
		
		// Mark booked slots
		$blocked_slots = array();
		foreach ( $all_slots as $slot ) {
			// Check if this slot would overlap with any booked time
			$slot_start = strtotime( $date . ' ' . $slot );
			$slot_end = strtotime( '+' . $duration . ' hours', $slot_start );
			
			foreach ( $booked_slots as $booked ) {
				$booked_hour = (int) explode( ':', $booked )[0];
				$slot_hour = (int) explode( ':', $slot )[0];
				
				// If the booked hour falls within our slot range, block it
				if ( $slot_hour <= $booked_hour && $booked_hour < $slot_hour + $duration ) {
					$blocked_slots[] = $slot;
					break;
				}
			}
		}
		
		wp_send_json_success( array(
			'booked' => $blocked_slots,
			'date' => $date,
			'all_slots' => $all_slots,
		) );
	}
}
