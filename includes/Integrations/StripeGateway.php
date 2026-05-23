<?php

namespace BoatBookingCore\Integrations;

/**
 * Stripe Payment Gateway
 */
class StripeGateway implements PaymentGatewayInterface {

	private $test_mode;
	private $secret_key;
	private $publishable_key;

	public function __construct() {
		$settings = get_option( 'bbc_stripe_settings', array() );
		$this->test_mode = ! empty( $settings['mode'] ) && $settings['mode'] === 'test';
		
		if ( $this->test_mode ) {
			$this->secret_key = ! empty( $settings['test_secret_key'] ) ? $settings['test_secret_key'] : '';
			$this->publishable_key = ! empty( $settings['test_publishable_key'] ) ? $settings['test_publishable_key'] : '';
		} else {
			$this->secret_key = ! empty( $settings['live_secret_key'] ) ? $settings['live_secret_key'] : '';
			$this->publishable_key = ! empty( $settings['live_publishable_key'] ) ? $settings['live_publishable_key'] : '';
		}
	}

	public function get_id() {
		return 'stripe';
	}

	public function get_title() {
		return __( 'Credit Card (Stripe)', 'boat-booking-core' );
	}

	public function get_description() {
		return __( 'Pay securely with your credit card via Stripe.', 'boat-booking-core' );
	}

	public function is_enabled() {
		return ! empty( $this->secret_key );
	}

	/**
	 * Create a Stripe Checkout Session for add-ons only (post-booking upsell).
	 *
	 * @param int    $booking_id
	 * @param float  $addons_total
	 * @param string $currency
	 * @param array  $verified_addons
	 * @param string $success_url
	 * @return array|\WP_Error
	 */
	public function process_addon_payment( $booking_id, $addons_total, $currency = 'usd', $verified_addons = array(), $success_url = '' ) {
		if ( empty( $this->secret_key ) ) {
			return new \WP_Error( 'stripe_config', __( 'Stripe is not configured.', 'boat-booking-core' ) );
		}

		$names_list = implode( ', ', array_column( $verified_addons, 'name' ) );

		$session_data = array(
			'payment_method_types' => array( 'card' ),
			'line_items'           => array(
				array(
					'price_data' => array(
						'currency'     => strtolower( $currency ),
						'product_data' => array(
							'name'        => __( 'Optional Extras', 'boat-booking-core' ),
							'description' => $names_list,
						),
						'unit_amount'  => intval( $addons_total * 100 ),
					),
					'quantity'   => 1,
				),
			),
			'mode'        => 'payment',
			'success_url' => $success_url ?: home_url( '/?booking_id=' . $booking_id ),
			'cancel_url'  => home_url( '/?bbc-stripe-cancel=1&booking_id=' . $booking_id ),
			'metadata'    => array(
				'booking_id'   => $booking_id,
				'type'         => 'addon_payment',
				'addons_total' => $addons_total,
				'addons_json'  => wp_json_encode( $verified_addons ),
			),
		);

		$response = wp_remote_post( 'https://api.stripe.com/v1/checkout/sessions', array(
			'method'  => 'POST',
			'headers' => array(
				'Authorization' => 'Bearer ' . $this->secret_key,
				'Content-Type'  => 'application/x-www-form-urlencoded',
			),
			'body'    => http_build_query( $session_data ),
		) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( isset( $body['error'] ) ) {
			return new \WP_Error( 'stripe_error', $body['error']['message'] );
		}

		return array(
			'result'   => 'success',
			'redirect' => $body['url'],
		);
	}

	public function process_payment( $booking_id, $amount, $currency = 'USD', $override_success_url = '' ) {
		if ( empty( $this->secret_key ) ) {
			return new \WP_Error( 'stripe_config', __( 'Stripe is not configured.', 'boat-booking-core' ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';
		$booking = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $booking_id ) );

		if ( ! $booking ) {
			return new \WP_Error( 'invalid_booking', __( 'Booking not found.', 'boat-booking-core' ) );
		}

		$boat = get_post( $booking->boat_id );
		$boat_name = $boat ? $boat->post_title : __( 'Boat Rental', 'boat-booking-core' );

		// Get cancel page from settings; success URL may be overridden by caller
		$pages_settings  = get_option( 'bbc_page_settings', array() );
		$cancel_page_id  = ! empty( $pages_settings['cancellation_page'] ) ? $pages_settings['cancellation_page'] : 0;

		if ( $override_success_url ) {
			$success_url = $override_success_url;
		} else {
			$success_page_id = ! empty( $pages_settings['confirmation_page'] ) ? $pages_settings['confirmation_page'] : 0;
			$success_url = $success_page_id ? add_query_arg( 'booking_id', $booking_id, get_permalink( $success_page_id ) ) : home_url( '/?bbc-stripe-success=1&booking_id=' . $booking_id );
		}
		$cancel_url = $cancel_page_id ? add_query_arg( 'booking_id', $booking_id, get_permalink( $cancel_page_id ) ) : home_url( '/?bbc-stripe-cancel=1&booking_id=' . $booking_id );

		// Convert currency to lowercase for Stripe
		$currency = strtolower( $currency );

		// Create Stripe Checkout Session
		$session_data = array(
			'payment_method_types' => array( 'card' ),
			'line_items' => array(
				array(
					'price_data' => array(
						'currency' => $currency,
						'product_data' => array(
							'name' => $boat_name,
							'description' => __( 'Booking from ', 'boat-booking-core' ) . $booking->start_date . ' to ' . $booking->end_date,
						),
						'unit_amount' => intval( $amount * 100 ), // Stripe uses cents
					),
					'quantity' => 1,
				),
			),
			'mode' => 'payment',
			'success_url' => $success_url,
			'cancel_url' => $cancel_url,
			'metadata' => array(
				'booking_id' => $booking_id,
				'type'       => 'booking',
			),
		);

		$response = wp_remote_post( 'https://api.stripe.com/v1/checkout/sessions', array(
			'method' => 'POST',
			'headers' => array(
				'Authorization' => 'Bearer ' . $this->secret_key,
				'Content-Type' => 'application/x-www-form-urlencoded',
			),
			'body' => http_build_query( $session_data ),
		) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( isset( $body['error'] ) ) {
			return new \WP_Error( 'stripe_error', $body['error']['message'] );
		}

		// Store session ID for tracking
		global $wpdb;
		$wpdb->update(
			$wpdb->prefix . 'bbc_bookings',
			array( 'transaction_id' => $body['id'] ),
			array( 'id' => $booking_id ),
			array( '%s' ),
			array( '%d' )
		);

		return array(
			'result'   => 'success',
			'redirect' => $body['url'],
			'message'  => __( 'Redirecting to Stripe Checkout...', 'boat-booking-core' ),
		);
	}

	public function handle_webhook() {
		// Stripe webhook handler
		if ( ! isset( $_GET['bbc-stripe-webhook'] ) ) {
			return;
		}

		$payload = @file_get_contents( 'php://input' );
		$sig_header = isset( $_SERVER['HTTP_STRIPE_SIGNATURE'] ) ? $_SERVER['HTTP_STRIPE_SIGNATURE'] : '';
		
		// Get webhook signing secret
		$settings = get_option( 'bbc_stripe_settings', array() );
		$webhook_secret = ! empty( $settings['webhook_secret'] ) ? $settings['webhook_secret'] : '';

		// Verify webhook signature if secret is configured
		if ( ! empty( $webhook_secret ) && ! empty( $sig_header ) ) {
			// Parse Stripe signature header: t=timestamp,v1=sig1,v1=sig2
			$parts    = explode( ',', $sig_header );
			$ts       = '';
			$v1_sigs  = array();
			foreach ( $parts as $part ) {
				if ( strpos( $part, 't=' ) === 0 ) {
					$ts = substr( $part, 2 );
				} elseif ( strpos( $part, 'v1=' ) === 0 ) {
					$v1_sigs[] = substr( $part, 3 );
				}
			}
			// Reject if missing timestamp/signature or if timestamp is stale (> 5 min)
			if ( empty( $ts ) || empty( $v1_sigs ) || abs( time() - intval( $ts ) ) > 300 ) {
				status_header( 400 );
				exit;
			}
			$signed_payload = $ts . '.' . $payload;
			$expected_sig   = hash_hmac( 'sha256', $signed_payload, $webhook_secret );
			if ( ! in_array( $expected_sig, $v1_sigs, true ) ) {
				status_header( 400 );
				exit;
			}
		}

		$event = json_decode( $payload, true );

		if ( ! isset( $event['type'] ) ) {
			status_header( 400 );
			exit;
		}

		if ( $event['type'] === 'checkout.session.completed' ) {
			$session    = $event['data']['object'];
			$booking_id = isset( $session['metadata']['booking_id'] ) ? intval( $session['metadata']['booking_id'] ) : 0;
			$event_type = isset( $session['metadata']['type'] ) ? $session['metadata']['type'] : 'booking';

			if ( $booking_id ) {
				global $wpdb;
				$table = $wpdb->prefix . 'bbc_bookings';

				if ( $event_type === 'addon_payment' ) {
					// Add-ons upsell payment: add to booking total and store add-ons
					$addons_total = floatval( $session['metadata']['addons_total'] ?? 0 );
					$addons_json  = $session['metadata']['addons_json'] ?? '';
					$addons_data  = json_decode( $addons_json, true ) ?: array();

					$booking = $wpdb->get_row( $wpdb->prepare( "SELECT total_price FROM $table WHERE id = %d", $booking_id ) );
					$new_total = $booking ? ( floatval( $booking->total_price ) + $addons_total ) : $addons_total;

					$wpdb->update(
						$table,
						array( 'total_price' => $new_total ),
						array( 'id' => $booking_id ),
						array( '%f' ),
						array( '%d' )
					);

					$existing = get_post_meta( $booking_id, '_bbc_selected_addons', true );
					$merged   = is_array( $existing ) ? array_merge( $existing, $addons_data ) : $addons_data;
					update_post_meta( $booking_id, '_bbc_selected_addons', $merged );
					update_post_meta( $booking_id, '_bbc_addons_total', $addons_total );

					do_action( 'bbc_addons_purchased', $booking_id, $addons_data );

				} else {
					// Regular booking payment
					$booking = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $booking_id ) );

					$wpdb->update(
						$table,
						array(
							'payment_status' => 'paid',
							'status'         => 'confirmed',
							'paid_amount'    => $booking ? $booking->total_price : 0,
							'transaction_id' => $session['id'],
						),
						array( 'id' => $booking_id ),
						array( '%s', '%s', '%f', '%s' ),
						array( '%d' )
					);

					do_action( 'bbc_payment_completed', $booking_id, array(
						'method'         => 'stripe',
						'transaction_id' => $session['id'],
					) );
				}
			}
		}

		status_header( 200 );
		exit;
	}

	/**
	 * Handle success/cancel redirects
	 */
	public function handle_redirects() {
		// Handle Stripe success redirect
		if ( isset( $_GET['bbc-stripe-success'] ) && isset( $_GET['booking_id'] ) ) {
			$booking_id = intval( $_GET['booking_id'] );
			
			// Get confirmation page from settings
			$pages_settings = get_option( 'bbc_page_settings', array() );
			$confirmation_page_id = ! empty( $pages_settings['confirmation_page'] ) ? $pages_settings['confirmation_page'] : 0;
			
			if ( $confirmation_page_id ) {
				$redirect_url = add_query_arg( 'booking_id', $booking_id, get_permalink( $confirmation_page_id ) );
			} else {
				$redirect_url = home_url( '/booking-confirmation/?booking_id=' . $booking_id );
			}
			
			wp_redirect( $redirect_url );
			exit;
		}

		// Handle Stripe cancel redirect
		if ( isset( $_GET['bbc-stripe-cancel'] ) && isset( $_GET['booking_id'] ) ) {
			$booking_id = intval( $_GET['booking_id'] );
			
			// Get cancellation page from settings
			$pages_settings = get_option( 'bbc_page_settings', array() );
			$cancellation_page_id = ! empty( $pages_settings['cancellation_page'] ) ? $pages_settings['cancellation_page'] : 0;
			
			if ( $cancellation_page_id ) {
				$redirect_url = add_query_arg( 'booking_id', $booking_id, get_permalink( $cancellation_page_id ) );
			} else {
				$redirect_url = home_url( '/booking-cancelled/?booking_id=' . $booking_id );
			}
			
			wp_redirect( $redirect_url );
			exit;
		}
	}
}
