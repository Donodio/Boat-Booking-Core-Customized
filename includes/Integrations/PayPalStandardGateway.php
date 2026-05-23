<?php

namespace BoatBookingCore\Integrations;

/**
 * PayPal Standard Gateway
 * Implements PayPal Standard (Website Payments Standard) redirect flow
 */
class PayPalStandardGateway implements PaymentGatewayInterface {

	private $sandbox_mode;
	private $business_email;
	private $api_endpoint;
	private $checkout_url;

	public function __construct() {
		$settings           = get_option( 'bbc_paypal_settings', array() );
		$this->sandbox_mode = ! empty( $settings['sandbox'] );

		if ( $this->sandbox_mode ) {
			// Prefer sandbox_email; fall back to legacy 'email' field
			$this->business_email = ! empty( $settings['sandbox_email'] ) ? $settings['sandbox_email'] : ( ! empty( $settings['email'] ) ? $settings['email'] : '' );
			$this->api_endpoint   = 'https://ipnpb.sandbox.paypal.com/cgi-bin/webscr';
			$this->checkout_url   = 'https://www.sandbox.paypal.com/cgi-bin/webscr';
		} else {
			// Prefer live_email; fall back to legacy 'email' field
			$this->business_email = ! empty( $settings['live_email'] ) ? $settings['live_email'] : ( ! empty( $settings['email'] ) ? $settings['email'] : '' );
			$this->api_endpoint   = 'https://ipnpb.paypal.com/cgi-bin/webscr';
			$this->checkout_url   = 'https://www.paypal.com/cgi-bin/webscr';
		}
	}

	public function get_id() {
		return 'paypal';
	}

	public function get_title() {
		return __( 'PayPal', 'boat-booking-core' );
	}

	public function get_description() {
		return __( 'Pay securely via PayPal. You can pay with your PayPal account or credit card.', 'boat-booking-core' );
	}

	public function is_enabled() {
		$settings = get_option( 'bbc_paypal_settings', array() );
		return ! empty( $settings['enabled'] ) && ! empty( $this->business_email );
	}

	public function process_payment( $booking_id, $amount, $currency = 'USD' ) {
		global $wpdb;
		
		// Get booking details
		$table = $wpdb->prefix . 'bbc_bookings';
		$booking = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $booking_id ) );
		
		if ( ! $booking ) {
			return new \WP_Error( 'booking_not_found', __( 'Booking not found.', 'boat-booking-core' ) );
		}

		// Get boat details
		$boat = get_post( $booking->boat_id );
		$boat_name = $boat ? $boat->post_title : __( 'Boat Rental', 'boat-booking-core' );

		// Prepare PayPal arguments
		$paypal_args = array(
			'cmd'           => '_xclick',
			'business'      => $this->business_email,
			'item_name'     => sprintf( __( 'Booking #%d - %s', 'boat-booking-core' ), $booking_id, $boat_name ),
			'item_number'   => $booking_id,
			'amount'        => number_format( $amount, 2, '.', '' ),
			'currency_code' => $currency,
			'return'        => $this->get_return_url( $booking_id ),
			'cancel_return' => $this->get_cancel_url( $booking_id ),
			'notify_url'    => $this->get_notify_url(),
			'no_shipping'   => '1',
			'no_note'       => '1',
			'custom'        => $booking_id,
		);

		// Build redirect URL
		$paypal_redirect = $this->checkout_url . '?' . http_build_query( $paypal_args );

		return array(
			'success'  => true,
			'redirect' => $paypal_redirect,
			'message'  => __( 'Redirecting to PayPal...', 'boat-booking-core' ),
		);
	}

	public function handle_webhook() {
		// PayPal IPN (Instant Payment Notification) handler
		if ( ! isset( $_POST['payment_status'] ) ) {
			return;
		}

		// Verify IPN with PayPal
		$verified = $this->verify_ipn();
		
		if ( ! $verified ) {
			error_log( 'BBC PayPal: IPN verification failed' );
			return;
		}

		$booking_id = isset( $_POST['custom'] ) ? intval( $_POST['custom'] ) : 0;
		$payment_status = isset( $_POST['payment_status'] ) ? sanitize_text_field( $_POST['payment_status'] ) : '';
		$txn_id = isset( $_POST['txn_id'] ) ? sanitize_text_field( $_POST['txn_id'] ) : '';
		$amount = isset( $_POST['mc_gross'] ) ? floatval( $_POST['mc_gross'] ) : 0;

		if ( ! $booking_id ) {
			error_log( 'BBC PayPal: No booking ID in IPN' );
			return;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';
		$booking = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $booking_id ) );

		if ( ! $booking ) {
			error_log( 'BBC PayPal: Booking not found for IPN' );
			return;
		}

		// Verify amount matches
		if ( abs( $amount - $booking->total_price ) > 0.01 ) {
			error_log( 'BBC PayPal: Amount mismatch. Expected: ' . $booking->total_price . ', Received: ' . $amount );
			return;
		}

		// Handle payment status
		switch ( strtolower( $payment_status ) ) {
			case 'completed':
				// Payment successful
				$wpdb->update(
					$table,
					array(
						'payment_status' => 'paid',
						'paid_amount'    => $amount,
						'status'         => 'confirmed',
					),
					array( 'id' => $booking_id ),
					array( '%s', '%f', '%s' ),
					array( '%d' )
				);

				// Trigger actions
				do_action( 'bbc_payment_completed', $booking_id, array(
					'amount'         => $amount,
					'method'         => 'paypal',
					'transaction_id' => $txn_id,
				) );

				// Add to availability
				\BoatBookingCore\Models\BookingEngine::block_availability( $booking_id, $booking->boat_id, $booking->start_date, $booking->end_date );
				
				break;

			case 'pending':
				$wpdb->update(
					$table,
					array( 'payment_status' => 'pending' ),
					array( 'id' => $booking_id ),
					array( '%s' ),
					array( '%d' )
				);
				break;

			case 'failed':
			case 'denied':
			case 'expired':
				$wpdb->update(
					$table,
					array( 
						'payment_status' => 'failed',
						'status'         => 'pending_payment',
					),
					array( 'id' => $booking_id ),
					array( '%s', '%s' ),
					array( '%d' )
				);
				break;
		}
	}

	/**
	 * Verify IPN with PayPal
	 */
	private function verify_ipn() {
		// Get raw POST data
		$raw_post_data = file_get_contents( 'php://input' );
		$raw_post_array = explode( '&', $raw_post_data );
		$myPost = array();
		
		foreach ( $raw_post_array as $keyval ) {
			$keyval = explode( '=', $keyval );
			if ( count( $keyval ) == 2 ) {
				$myPost[ $keyval[0] ] = urldecode( $keyval[1] );
			}
		}

		// Build verification string
		$req = 'cmd=_notify-validate';
		foreach ( $myPost as $key => $value ) {
			$value = urlencode( $value );
			$req .= "&$key=$value";
		}

		// Send verification to PayPal
		$ch = curl_init( $this->api_endpoint );
		curl_setopt( $ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1 );
		curl_setopt( $ch, CURLOPT_POST, 1 );
		curl_setopt( $ch, CURLOPT_RETURNTRANSFER, 1 );
		curl_setopt( $ch, CURLOPT_POSTFIELDS, $req );
		curl_setopt( $ch, CURLOPT_SSL_VERIFYPEER, 1 );
		curl_setopt( $ch, CURLOPT_SSL_VERIFYHOST, 2 );
		curl_setopt( $ch, CURLOPT_FORBID_REUSE, 1 );
		curl_setopt( $ch, CURLOPT_HTTPHEADER, array( 'Connection: Close' ) );
		
		$res = curl_exec( $ch );
		curl_close( $ch );

		return ( strcmp( $res, 'VERIFIED' ) == 0 );
	}

	/**
	 * Handle return from PayPal
	 */
	public function handle_return() {
		// Only handle if this is a PayPal return with success flag
		if ( ! isset( $_GET['paypal_success'] ) || ! isset( $_GET['booking_id'] ) ) {
			return;
		}

		$booking_id = intval( $_GET['booking_id'] );

		// Get confirmation page from settings
		$pages_settings = get_option( 'bbc_page_settings', array() );
		$confirmation_page_id = ! empty( $pages_settings['confirmation_page'] ) ? $pages_settings['confirmation_page'] : 0;
		
		if ( $confirmation_page_id ) {
			$redirect_url = add_query_arg( array(
				'booking_id' => $booking_id,
				'status'     => 'success',
			), get_permalink( $confirmation_page_id ) );
		} else {
			$redirect_url = add_query_arg( array(
				'booking_id' => $booking_id,
				'status'     => 'success',
			), home_url( '/booking-confirmation/' ) );
		}
		
		wp_redirect( $redirect_url );
		exit;
	}

	private function get_return_url( $booking_id ) {
		return add_query_arg( array(
			'booking_id'      => $booking_id,
			'paypal_success'  => '1',
			'payment_gateway' => 'paypal',
		), home_url( '/' ) );
	}

	private function get_cancel_url( $booking_id ) {
		// Get cancellation page from settings
		$pages_settings = get_option( 'bbc_page_settings', array() );
		$cancellation_page_id = ! empty( $pages_settings['cancellation_page'] ) ? $pages_settings['cancellation_page'] : 0;
		
		if ( $cancellation_page_id ) {
			return add_query_arg( array(
				'booking_cancelled' => '1',
				'payment_gateway'   => 'paypal',
				'booking_id'        => $booking_id,
			), get_permalink( $cancellation_page_id ) );
		}
		
		// Fallback: redirect to the boat page
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';
		$booking = $wpdb->get_row( $wpdb->prepare( "SELECT boat_id FROM $table WHERE id = %d", $booking_id ) );
		$boat_permalink = $booking ? get_permalink( $booking->boat_id ) : home_url( '/' );
		
		return add_query_arg( array(
			'booking_cancelled' => '1',
			'payment_gateway'   => 'paypal',
			'booking_id'        => $booking_id,
		), $boat_permalink );
	}

	private function get_notify_url() {
		return home_url( '/?bbc-paypal-ipn=1' );
	}

	/**
	 * Get settings fields for admin
	 */
	public static function get_settings_fields() {
		return array(
			'enabled' => array(
				'title'   => __( 'Enable PayPal', 'boat-booking-core' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable PayPal Standard payments', 'boat-booking-core' ),
				'default' => 'no',
			),
			'sandbox' => array(
				'title'   => __( 'Sandbox Mode', 'boat-booking-core' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable sandbox mode for testing', 'boat-booking-core' ),
				'default' => 'yes',
			),
			'business_email' => array(
				'title'       => __( 'PayPal Email', 'boat-booking-core' ),
				'type'        => 'email',
				'description' => __( 'Your PayPal business email address', 'boat-booking-core' ),
				'default'     => '',
			),
		);
	}
}
