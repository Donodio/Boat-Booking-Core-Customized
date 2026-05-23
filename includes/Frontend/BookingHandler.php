<?php

namespace BoatBookingCore\Frontend;

class BookingHandler
{

	public function __construct()
	{
		add_action('wp_ajax_bbc_check_availability', array($this, 'check_availability'));
		add_action('wp_ajax_nopriv_bbc_check_availability', array($this, 'check_availability'));

		add_action('wp_ajax_bbc_create_booking', array($this, 'create_booking'));
		add_action('wp_ajax_nopriv_bbc_create_booking', array($this, 'create_booking'));

		add_action('wp_ajax_bbc_get_time_slots', array($this, 'get_time_slots'));
		add_action('wp_ajax_nopriv_bbc_get_time_slots', array($this, 'get_time_slots'));

		add_action('wp_ajax_bbc_get_boat_addons', array($this, 'get_boat_addons'));
		add_action('wp_ajax_nopriv_bbc_get_boat_addons', array($this, 'get_boat_addons'));

		add_action('wp_ajax_bbc_initiate_addon_payment', array($this, 'initiate_addon_payment'));
		add_action('wp_ajax_nopriv_bbc_initiate_addon_payment', array($this, 'initiate_addon_payment'));

		add_action('wp_ajax_bbc_create_package_booking', array($this, 'create_package_booking'));
		add_action('wp_ajax_nopriv_bbc_create_package_booking', array($this, 'create_package_booking'));
	}

	public function check_availability()
	{
		check_ajax_referer('bbc_booking_nonce', 'nonce');

		$boat_id = isset($_POST['boat_id']) ? intval($_POST['boat_id']) : 0;
		$start = isset($_POST['start_date']) ? sanitize_text_field($_POST['start_date']) : '';
		$end = isset($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : '';

		if (!$boat_id || !$start || !$end) {
			wp_send_json_error(array('message' => 'Invalid parameters'));
		}

		// Convert frontend format to DB format if needed
		// Assuming Y-m-d H:i:s from frontend for now

		$is_available = \BoatBookingCore\Models\BookingEngine::is_available($boat_id, $start, $end);

		if ($is_available) {
			wp_send_json_success(array('message' => 'Available'));
		} else {
			wp_send_json_error(array('message' => 'Not available'));
		}
	}

	public function create_booking()
	{
		check_ajax_referer('bbc_booking_nonce', 'nonce');

		// Sanitize inputs
		$boat_id        = isset($_POST['boat_id'])        ? intval($_POST['boat_id'])                       : 0;
		$start          = isset($_POST['start_date'])     ? sanitize_text_field($_POST['start_date'])       : '';
		$end            = isset($_POST['end_date'])        ? sanitize_text_field($_POST['end_date'])         : '';
		$name           = isset($_POST['guest_name'])     ? sanitize_text_field($_POST['guest_name'])       : '';
		$email          = isset($_POST['guest_email'])    ? sanitize_email($_POST['guest_email'])           : '';
		$phone          = isset($_POST['guest_phone'])    ? sanitize_text_field($_POST['guest_phone'])      : '';
		$notes          = isset($_POST['notes'])          ? sanitize_textarea_field($_POST['notes'])        : '';
		$guests         = isset($_POST['guests'])         ? intval($_POST['guests'])                        : 1;
		$payment_method = isset($_POST['payment_method']) ? sanitize_text_field($_POST['payment_method'])  : 'manual';
		$booking_type   = isset($_POST['booking_type'])   ? sanitize_text_field($_POST['booking_type'])    : '';
		$duration_label = isset($_POST['duration_hours']) ? sanitize_text_field($_POST['duration_hours'])  : '';
		$client_base    = isset($_POST['base_price'])     ? floatval($_POST['base_price'])                 : 0;

		if (!$boat_id || !$start || !$end || !$name || !$email) {
			wp_send_json_error(array('message' => 'Missing required fields'));
		}

		// Convert ISO dates if needed
		if (strpos($start, 'T') !== false) {
			$start = date('Y-m-d H:i:s', strtotime($start));
		}
		if (strpos($end, 'T') !== false) {
			$end = date('Y-m-d H:i:s', strtotime($end));
		}

		// Check availability first
		$is_available = \BoatBookingCore\Models\BookingEngine::is_available($boat_id, $start, $end);
		if (!$is_available) {
			wp_send_json_error(array('message' => 'Selected dates are not available. Please choose different dates.'));
		}

		// Generate booking reference
		$reference = 'BBK-' . strtoupper(substr(md5($boat_id . $start . time()), 0, 8));

		// Parse selected add-ons
		$selected_addons = array();
		$addons_total = 0;
		if (isset($_POST['selected_addons'])) {
			$addons_json = stripslashes($_POST['selected_addons']);
			$parsed_addons = json_decode($addons_json, true);
			if (is_array($parsed_addons)) {
				foreach ($parsed_addons as $addon) {
					$selected_addons[] = array(
						'name' => sanitize_text_field($addon['name'] ?? ''),
						'price' => floatval($addon['price'] ?? 0),
						'price_type' => sanitize_text_field($addon['price_type'] ?? 'fixed'),
						'category' => sanitize_text_field($addon['category'] ?? ''),
					);
				}
			}
		}
		if (isset($_POST['addons_total'])) {
			$addons_total = floatval($_POST['addons_total']);
		}

		$data = array(
			'boat_id' => $boat_id,
			'start_date' => $start,
			'end_date' => $end,
			'guest_name' => $name,
			'guest_email' => $email,
			'guest_phone' => $phone,
			'notes' => $notes,
			'status' => 'pending_payment',
			'payment_method' => $payment_method,
		);

		// Handle user ID if logged in
		if (is_user_logged_in()) {
			$data['user_id'] = get_current_user_id();
		}

		// Calculate total price (base + add-ons)
		$base_price = \BoatBookingCore\Models\PricingCalculator::calculate( $boat_id, $start, $end, $booking_type, $duration_label );
		// Fall back to client-submitted price if calculator can't determine it
		if ( $base_price <= 0 && $client_base > 0 ) {
			$base_price = $client_base;
		}
		$total_price = $base_price + $addons_total;
		$data['total_price'] = $total_price;

		// Create the booking
		$booking_id = \BoatBookingCore\Models\BookingEngine::create_booking($data);

		if (is_wp_error($booking_id)) {
			wp_send_json_error(array('message' => $booking_id->get_error_message()));
		}

		// Store reference in the bookings table and as post meta (fallback for confirmation page)
		global $wpdb;
		$wpdb->update(
			$wpdb->prefix . 'bbc_bookings',
			array( 'booking_reference' => $reference ),
			array( 'id' => $booking_id ),
			array( '%s' ),
			array( '%d' )
		);
		update_post_meta($booking_id, '_bbc_booking_reference', $reference);
		update_post_meta($booking_id, '_bbc_base_price', $base_price);
		update_post_meta($booking_id, '_bbc_addons_total', $addons_total);
		update_post_meta($booking_id, '_bbc_selected_addons', $selected_addons);
		update_post_meta($booking_id, '_bbc_guests', $guests);

		// Send email notifications (pass reference so email templates can include it)
		$data['reference'] = $reference;
		do_action('bbc_booking_created', $booking_id, $data);

		// Email marketing integration point (future Mailchimp/ActiveCampaign etc.)
		do_action( 'bbc_email_marketing_signup', $email, $name, array(
			'booking_id' => $booking_id,
			'reference'  => $reference,
			'boat_id'    => $boat_id,
			'start_date' => $start,
			'end_date'   => $end,
		) );

		// Determine post-payment destination (upsell page or confirmation page)
		$pages         = get_option( 'bbc_page_settings', array() );
		$general       = get_option( 'bbc_general_settings', array() );
		$addons_timing = isset( $general['addons_timing'] ) ? $general['addons_timing'] : 'during_booking';

		$post_payment_url = '';
		if ( $addons_timing === 'post_booking' && ! empty( $pages['addon_upsell_page'] ) ) {
			update_post_meta( $booking_id, '_bbc_post_payment_redirect', 'upsell' );
			$post_payment_url = add_query_arg( 'booking_id', $booking_id, get_permalink( intval( $pages['addon_upsell_page'] ) ) );
		} elseif ( ! empty( $pages['confirmation_page'] ) ) {
			$post_payment_url = add_query_arg( 'booking_id', $booking_id, get_permalink( intval( $pages['confirmation_page'] ) ) );
		}

		$redirect_url = $post_payment_url;
		$message      = '';

		// For gateway payments, create a payment session and return the gateway redirect URL
		if ( $payment_method === 'stripe' ) {
			$currency = strtolower( $general['currency'] ?? 'usd' );
			$gateway  = new \BoatBookingCore\Integrations\StripeGateway();
			if ( $gateway->is_enabled() ) {
				$result = $gateway->process_payment( $booking_id, $total_price, $currency, $post_payment_url );
				if ( ! is_wp_error( $result ) && ! empty( $result['redirect'] ) ) {
					$redirect_url = $result['redirect'];
					$message      = __( 'Redirecting to Stripe...', 'boat-booking-core' );
				} else {
					$err = is_wp_error( $result ) ? $result->get_error_message() : __( 'Unknown error.', 'boat-booking-core' );
					wp_send_json_error( array( 'message' => $err ) );
				}
			} else {
				wp_send_json_error( array( 'message' => __( 'Stripe is not configured.', 'boat-booking-core' ) ) );
			}
		} elseif ( $payment_method === 'paypal' ) {
			$currency = $general['currency'] ?? 'USD';
			$gateway  = new \BoatBookingCore\Integrations\PayPalStandardGateway();
			if ( $gateway->is_enabled() ) {
				$result = $gateway->process_payment( $booking_id, $total_price, $currency );
				if ( isset( $result['redirect'] ) ) {
					$redirect_url = $result['redirect'];
					$message      = __( 'Redirecting to PayPal...', 'boat-booking-core' );
				}
			} else {
				wp_send_json_error( array( 'message' => __( 'PayPal is not configured.', 'boat-booking-core' ) ) );
			}
		} else {
			$message = __( 'Your booking has been received. We will contact you to confirm.', 'boat-booking-core' );
		}

		wp_send_json_success(array(
			'booking_id' => $reference,
			'message'    => $message,
			'redirect'   => $redirect_url,
			'total'      => $total_price,
		));
	}

	/**
	 * Return add-ons for a boat as JSON (for the upsell page to load dynamically).
	 */
	public function get_boat_addons()
	{
		check_ajax_referer( 'bbc_booking_nonce', 'nonce' );

		$boat_id = isset( $_GET['boat_id'] ) ? intval( $_GET['boat_id'] ) : 0;
		if ( ! $boat_id ) {
			wp_send_json_error( array( 'message' => 'Invalid boat ID' ) );
		}

		$addons = get_post_meta( $boat_id, '_bbc_addons', true );
		if ( ! is_array( $addons ) ) {
			$addons = array();
		}

		wp_send_json_success( array( 'addons' => $addons ) );
	}

	/**
	 * Create a Stripe Checkout Session for add-ons only (post-booking upsell).
	 * Prices are verified server-side against post meta.
	 */
	public function initiate_addon_payment()
	{
		check_ajax_referer( 'bbc_booking_nonce', 'nonce' );

		$booking_id     = isset( $_POST['booking_id'] ) ? intval( $_POST['booking_id'] ) : 0;
		$addons_json    = isset( $_POST['selected_addons'] ) ? stripslashes( $_POST['selected_addons'] ) : '';
		$client_addons  = json_decode( $addons_json, true );

		if ( ! $booking_id || ! is_array( $client_addons ) || empty( $client_addons ) ) {
			wp_send_json_error( array( 'message' => 'Missing required data.' ) );
		}

		global $wpdb;
		$booking = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}bbc_bookings WHERE id = %d",
			$booking_id
		) );

		if ( ! $booking || ! in_array( $booking->status, array( 'confirmed', 'pending_payment' ), true ) ) {
			wp_send_json_error( array( 'message' => 'Booking not found or not eligible.' ) );
		}

		// Verify prices server-side
		$boat_addons = get_post_meta( $booking->boat_id, '_bbc_addons', true );
		if ( ! is_array( $boat_addons ) ) {
			wp_send_json_error( array( 'message' => 'No add-ons available for this boat.' ) );
		}

		// Build a flat lookup: name => item data
		$addons_lookup = array();
		foreach ( $boat_addons as $cat ) {
			if ( ! empty( $cat['items'] ) && is_array( $cat['items'] ) ) {
				foreach ( $cat['items'] as $item ) {
					if ( ! empty( $item['name'] ) ) {
						$addons_lookup[ $item['name'] ] = $item;
					}
				}
			}
		}

		$guests        = intval( get_post_meta( $booking_id, '_bbc_guests', true ) ) ?: 1;
		$start         = new \DateTime( $booking->start_date );
		$end           = new \DateTime( $booking->end_date );
		$duration_secs = $end->getTimestamp() - $start->getTimestamp();
		$duration_hrs  = max( 1, (int) ceil( $duration_secs / 3600 ) );
		$duration_days = max( 1, (int) ceil( $duration_secs / 86400 ) );

		$addons_total    = 0.0;
		$verified_addons = array();
		foreach ( $client_addons as $client_item ) {
			$name = sanitize_text_field( $client_item['name'] ?? '' );
			if ( ! isset( $addons_lookup[ $name ] ) ) {
				continue; // Skip unknown add-ons
			}
			$item       = $addons_lookup[ $name ];
			$price      = floatval( $item['price'] ?? 0 );
			$price_type = $item['price_type'] ?? 'fixed';
			switch ( $price_type ) {
				case 'per_person': $line = $price * $guests; break;
				case 'per_hour':   $line = $price * $duration_hrs; break;
				case 'per_day':    $line = $price * $duration_days; break;
				default:           $line = $price; break;
			}
			$addons_total += $line;
			$verified_addons[] = array(
				'name'       => $name,
				'price'      => $price,
				'price_type' => $price_type,
				'line_total' => $line,
			);
		}

		if ( $addons_total <= 0 ) {
			wp_send_json_error( array( 'message' => 'No valid add-ons selected.' ) );
		}

		// Create Stripe session for add-ons
		$gateway = new \BoatBookingCore\Integrations\StripeGateway();
		if ( ! $gateway->is_enabled() ) {
			wp_send_json_error( array( 'message' => 'Payment gateway not configured.' ) );
		}

		$general    = get_option( 'bbc_general_settings', array() );
		$currency   = strtolower( $general['currency'] ?? 'usd' );
		$pages      = get_option( 'bbc_page_settings', array() );
		$confirm_id = ! empty( $pages['confirmation_page'] ) ? intval( $pages['confirmation_page'] ) : 0;
		$success_url = $confirm_id
			? add_query_arg( 'booking_id', $booking_id, get_permalink( $confirm_id ) )
			: home_url( '/?booking_id=' . $booking_id );

		$result = $gateway->process_addon_payment( $booking_id, $addons_total, $currency, $verified_addons, $success_url );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( $result );
	}

	public function get_time_slots()
	{
		check_ajax_referer('bbc_booking_nonce', 'nonce');

		$boat_id = isset($_GET['boat_id']) ? intval($_GET['boat_id']) : 0;
		$date = isset($_GET['date']) ? sanitize_text_field($_GET['date']) : '';
		$duration = isset($_GET['duration']) ? intval($_GET['duration']) : 4;

		if (!$boat_id || !$date) {
			wp_send_json_error(array('message' => 'Invalid parameters'));
		}

		// Get booked slots for this date
		$booked_slots = \BoatBookingCore\Models\BookingEngine::get_booked_slots_for_date($boat_id, $date);

		// Get opening hours for this boat (default if not set)
		$opening_hours = get_post_meta($boat_id, '_bbc_opening_hours', true);
		if (empty($opening_hours)) {
			$opening_hours = array(
				'monday' => array('enabled' => true, 'open' => '07:00', 'close' => '20:00'),
				'tuesday' => array('enabled' => true, 'open' => '07:00', 'close' => '20:00'),
				'wednesday' => array('enabled' => true, 'open' => '07:00', 'close' => '20:00'),
				'thursday' => array('enabled' => true, 'open' => '07:00', 'close' => '20:00'),
				'friday' => array('enabled' => true, 'open' => '07:00', 'close' => '20:00'),
				'saturday' => array('enabled' => true, 'open' => '07:00', 'close' => '20:00'),
				'sunday' => array('enabled' => true, 'open' => '07:00', 'close' => '20:00'),
			);
		}

		// Get day of week
		$date_obj = new \DateTime($date);
		$day_of_week = strtolower($date_obj->format('l'));
		$day_hours = isset($opening_hours[$day_of_week]) ? $opening_hours[$day_of_week] : array('enabled' => true, 'open' => '07:00', 'close' => '20:00');

		// Generate available slots based on opening hours and duration
		$all_slots = array();
		if ($day_hours['enabled']) {
			$open_hour = (int) explode(':', $day_hours['open'])[0];
			$close_hour = (int) explode(':', $day_hours['close'])[0];

			for ($hour = $open_hour; $hour <= $close_hour - $duration; $hour++) {
				$time_str = sprintf('%02d:00', $hour);
				$all_slots[] = $time_str;
			}
		}

		// Mark booked slots
		$blocked_slots = array();
		foreach ($all_slots as $slot) {
			// Check if this slot would overlap with any booked time
			$slot_start = strtotime($date . ' ' . $slot);
			$slot_end = strtotime('+' . $duration . ' hours', $slot_start);

			foreach ($booked_slots as $booked) {
				$booked_hour = (int) explode(':', $booked)[0];
				$slot_hour = (int) explode(':', $slot)[0];

				// If the booked hour falls within our slot range, block it
				if ($slot_hour <= $booked_hour && $booked_hour < $slot_hour + $duration) {
					$blocked_slots[] = $slot;
					break;
				}
			}
		}

		wp_send_json_success(array(
			'booked' => $blocked_slots,
			'date' => $date,
			'all_slots' => $all_slots,
		));
	}

	/**
	 * Handle package booking submission from the frontend package-booking-form.php template.
	 * Saves a booking row with item_type='package' and item_id=package_id.
	 */
	public function create_package_booking() {
		check_ajax_referer( 'bbc_booking_nonce', 'nonce' );

		$package_id     = isset( $_POST['package_id'] )     ? intval( $_POST['package_id'] )                    : 0;
		$duration_label = isset( $_POST['duration_label'] ) ? sanitize_text_field( $_POST['duration_label'] )   : '';
		$duration_hours = isset( $_POST['duration_hours'] ) ? floatval( $_POST['duration_hours'] )              : 0;
		$start          = isset( $_POST['start_date'] )     ? sanitize_text_field( $_POST['start_date'] )       : '';
		$end            = isset( $_POST['end_date'] )       ? sanitize_text_field( $_POST['end_date'] )         : '';
		$name           = isset( $_POST['guest_name'] )     ? sanitize_text_field( $_POST['guest_name'] )       : '';
		$email          = isset( $_POST['guest_email'] )    ? sanitize_email( $_POST['guest_email'] )           : '';
		$phone          = isset( $_POST['guest_phone'] )    ? sanitize_text_field( $_POST['guest_phone'] )      : '';
		$notes          = isset( $_POST['notes'] )          ? sanitize_textarea_field( $_POST['notes'] )        : '';
		$guests         = isset( $_POST['guests'] )         ? intval( $_POST['guests'] )                        : 1;
		$total_price    = isset( $_POST['total_price'] )    ? floatval( $_POST['total_price'] )                 : 0;
		$payment_method = isset( $_POST['payment_method'] ) ? sanitize_text_field( $_POST['payment_method'] )  : 'manual';

		if ( ! $package_id || ! $start || ! $end || ! $name || ! $email ) {
			wp_send_json_error( array( 'message' => __( 'Missing required fields.', 'boat-booking-core' ) ) );
		}

		if ( strpos( $start, 'T' ) !== false ) {
			$start = date( 'Y-m-d H:i:s', strtotime( $start ) );
		}
		if ( strpos( $end, 'T' ) !== false ) {
			$end = date( 'Y-m-d H:i:s', strtotime( $end ) );
		}

		// Check that none of the package's boats are already booked for this time
		$pkg_boats_check = get_post_meta( $package_id, '_bbc_pkg_boats', true );
		if ( is_array( $pkg_boats_check ) && ! empty( $pkg_boats_check ) ) {
			foreach ( $pkg_boats_check as $chk_boat_id ) {
				$chk_boat_id = intval( $chk_boat_id );
				if ( ! $chk_boat_id ) continue;
				if ( ! \BoatBookingCore\Models\BookingEngine::is_available( $chk_boat_id, $start, $end ) ) {
					wp_send_json_error( array(
						'message' => __( 'One or more boats in this package are not available for the selected time. Please choose a different date or time.', 'boat-booking-core' ),
					) );
				}
			}
		}

		// Parse selected add-ons
		$selected_addons = array();
		$addons_total    = 0.0;
		if ( isset( $_POST['selected_addons'] ) ) {
			$parsed_addons = json_decode( stripslashes( $_POST['selected_addons'] ), true );
			if ( is_array( $parsed_addons ) ) {
				foreach ( $parsed_addons as $addon ) {
					$selected_addons[] = array(
						'name'       => sanitize_text_field( $addon['name'] ?? '' ),
						'price'      => floatval( $addon['price'] ?? 0 ),
						'price_type' => sanitize_text_field( $addon['price_type'] ?? 'fixed' ),
						'category'   => sanitize_text_field( $addon['category'] ?? '' ),
					);
				}
			}
		}
		if ( isset( $_POST['addons_total'] ) ) {
			$addons_total = floatval( $_POST['addons_total'] );
		}
		$total_price += $addons_total;

		$reference = 'PKG-' . strtoupper( substr( md5( $package_id . $start . time() ), 0, 8 ) );

		$data = array(
			'boat_id'        => 0,
			'item_type'      => 'package',
			'item_id'        => $package_id,
			'start_date'     => $start,
			'end_date'       => $end,
			'guest_name'     => $name,
			'guest_email'    => $email,
			'guest_phone'    => $phone,
			'notes'          => $notes,
			'total_price'    => $total_price,
			'status'         => 'pending_payment',
			'payment_status' => 'unpaid',
			'payment_method' => $payment_method,
		);

		if ( is_user_logged_in() ) {
			$data['user_id'] = get_current_user_id();
		}

		$booking_id = \BoatBookingCore\Models\BookingEngine::create_booking( $data );

		if ( is_wp_error( $booking_id ) ) {
			wp_send_json_error( array( 'message' => $booking_id->get_error_message() ) );
		}

		// Store reference in the bookings table and as post meta (fallback for confirmation page)
		global $wpdb;
		$wpdb->update(
			$wpdb->prefix . 'bbc_bookings',
			array( 'booking_reference' => $reference ),
			array( 'id' => $booking_id ),
			array( '%s' ),
			array( '%d' )
		);
		update_post_meta( $booking_id, '_bbc_booking_reference', $reference );
		update_post_meta( $booking_id, '_bbc_guests', $guests );
		update_post_meta( $booking_id, '_bbc_pkg_duration_label', $duration_label );
		update_post_meta( $booking_id, '_bbc_pkg_duration_hours', $duration_hours );
		update_post_meta( $booking_id, '_bbc_addons_total', $addons_total );
		update_post_meta( $booking_id, '_bbc_selected_addons', $selected_addons );

		// Block individual boat calendars for each boat in the package
		$pkg_boats = get_post_meta( $package_id, '_bbc_pkg_boats', true );
		if ( is_array( $pkg_boats ) && ! empty( $pkg_boats ) && $start && $end ) {
			global $wpdb;
			$avail_table = $wpdb->prefix . 'bbc_availability';
			foreach ( $pkg_boats as $boat_id ) {
				$boat_id = intval( $boat_id );
				if ( ! $boat_id ) continue;
				$wpdb->insert( $avail_table, array(
					'boat_id'    => $boat_id,
					'start_date' => $start,
					'end_date'   => $end,
					'type'       => 'package',
					'reason'     => 'Package Booking #' . $reference,
				), array( '%d', '%s', '%s', '%s', '%s' ) );
				\BoatBookingCore\Models\BookingEngine::invalidate_blocked_dates_cache( $boat_id );
			}
		}

		$data['reference'] = $reference;
		do_action( 'bbc_booking_created', $booking_id, $data );

		// Email marketing integration point (future Mailchimp/ActiveCampaign etc.)
		do_action( 'bbc_email_marketing_signup', $email, $name, array(
			'booking_id' => $booking_id,
			'reference'  => $reference,
			'package_id' => $package_id,
			'start_date' => $start,
			'end_date'   => $end,
		) );

		// Determine post-payment destination
		$pages         = get_option( 'bbc_page_settings', array() );
		$general       = get_option( 'bbc_general_settings', array() );
		$addons_timing = isset( $general['addons_timing'] ) ? $general['addons_timing'] : 'during_booking';

		$post_payment_url = '';
		if ( $addons_timing === 'post_booking' && ! empty( $pages['addon_upsell_page'] ) ) {
			update_post_meta( $booking_id, '_bbc_post_payment_redirect', 'upsell' );
			$post_payment_url = add_query_arg( 'booking_id', $booking_id, get_permalink( intval( $pages['addon_upsell_page'] ) ) );
		} elseif ( ! empty( $pages['confirmation_page'] ) ) {
			$post_payment_url = add_query_arg( 'booking_id', $booking_id, get_permalink( intval( $pages['confirmation_page'] ) ) );
		}

		$redirect_url = $post_payment_url;
		$message      = '';

		if ( $payment_method === 'stripe' ) {
			$currency = strtolower( $general['currency'] ?? 'usd' );
			$gateway  = new \BoatBookingCore\Integrations\StripeGateway();
			if ( $gateway->is_enabled() ) {
				$result = $gateway->process_payment( $booking_id, $total_price, $currency, $post_payment_url );
				if ( ! is_wp_error( $result ) && ! empty( $result['redirect'] ) ) {
					$redirect_url = $result['redirect'];
					$message      = __( 'Redirecting to Stripe...', 'boat-booking-core' );
				} else {
					$err = is_wp_error( $result ) ? $result->get_error_message() : __( 'Unknown error.', 'boat-booking-core' );
					wp_send_json_error( array( 'message' => $err ) );
				}
			} else {
				wp_send_json_error( array( 'message' => __( 'Stripe is not configured.', 'boat-booking-core' ) ) );
			}
		} elseif ( $payment_method === 'paypal' ) {
			$currency = $general['currency'] ?? 'USD';
			$gateway  = new \BoatBookingCore\Integrations\PayPalStandardGateway();
			if ( $gateway->is_enabled() ) {
				$result = $gateway->process_payment( $booking_id, $total_price, $currency );
				if ( isset( $result['redirect'] ) ) {
					$redirect_url = $result['redirect'];
					$message      = __( 'Redirecting to PayPal...', 'boat-booking-core' );
				}
			} else {
				wp_send_json_error( array( 'message' => __( 'PayPal is not configured.', 'boat-booking-core' ) ) );
			}
		} else {
			$message = __( 'Your package booking has been received. We will contact you to confirm.', 'boat-booking-core' );
		}

		wp_send_json_success( array(
			'booking_id' => $booking_id,
			'reference'  => $reference,
			'message'    => $message,
			'redirect'   => $redirect_url,
			'total'      => $total_price,
		) );
	}
}
