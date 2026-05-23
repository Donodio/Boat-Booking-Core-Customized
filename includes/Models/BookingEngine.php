<?php

namespace BoatBookingCore\Models;

class BookingEngine {

	/**
	 * Check if a boat is available for a given time range.
	 *
	 * @param int $boat_id
	 * @param string $start_date (Y-m-d H:i:s)
	 * @param string $end_date (Y-m-d H:i:s)
	 * @param int $exclude_booking_id (Optional, for updates)
	 * @return bool
	 */
	public static function is_available( $boat_id, $start_date, $end_date, $exclude_booking_id = 0 ) {
		global $wpdb;
		$bookings_table = $wpdb->prefix . 'bbc_bookings';
		$availability_table = $wpdb->prefix . 'bbc_availability';

		// Check existing confirmed/pending bookings for overlap
		// Overlap exists when: (startA < endB) and (endA > startB)
		$query = "SELECT COUNT(*) FROM $bookings_table 
			WHERE boat_id = %d 
			AND status IN ('confirmed', 'pending', 'pending_payment') 
			AND (
				(start_date < %s AND end_date > %s)
			)";
		
		$args = array( $boat_id, $end_date, $start_date );

		if ( $exclude_booking_id > 0 ) {
			$query .= " AND id != %d";
			$args[] = $exclude_booking_id;
		}

		$sql_bookings = $wpdb->prepare( $query, $args );

		$booking_count = $wpdb->get_var( $sql_bookings );

		if ( $booking_count > 0 ) {
			return false;
		}

		// Check against blocked availability (manual blocks, iCal blocks)
		$query_avail = "SELECT COUNT(*) FROM $availability_table 
			WHERE boat_id = %d 
			AND (
				(start_date < %s AND end_date > %s)
			)";
		
		$args_avail = array( $boat_id, $end_date, $start_date );

		$sql_availability = $wpdb->prepare( $query_avail, $args_avail );

		$availability_count = $wpdb->get_var( $sql_availability );

		if ( $availability_count > 0 ) {
			return false;
		}

		/**
		 * Allow add-ons (Channel Manager) to veto availability.
		 * Filter receives the running result so a previous "false" wins.
		 *
		 * @param bool   $available
		 * @param int    $boat_id
		 * @param string $start_date
		 * @param string $end_date
		 */
		return (bool) apply_filters( 'bbc_is_available', true, $boat_id, $start_date, $end_date );
	}

	/**
	 * Get all blocked date strings (Y-m-d) for a boat, including manual blocks,
	 * iCal blocks, and confirmed/pending bookings. Results are cached per boat
	 * for 1 hour via transients.
	 *
	 * @param int $boat_id
	 * @return array Flat array of 'Y-m-d' strings.
	 */
	public static function get_blocked_dates_for_js( $boat_id ) {
		$cache_key = 'bbc_blocked_dates_' . intval( $boat_id );
		$cached    = get_transient( $cache_key );
		if ( false !== $cached ) {
			return $cached;
		}

		global $wpdb;
		$avail_table    = $wpdb->prefix . 'bbc_availability';
		$bookings_table = $wpdb->prefix . 'bbc_bookings';
		$today          = current_time( 'Y-m-d' );
		$future         = gmdate( 'Y-m-d', strtotime( '+13 months' ) );

		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT start_date, end_date FROM $avail_table
			 WHERE boat_id = %d AND end_date >= %s AND start_date <= %s
			 UNION ALL
			 SELECT start_date, end_date FROM $bookings_table
			 WHERE boat_id = %d AND status IN ('confirmed','pending','pending_payment')
			   AND end_date >= %s AND start_date <= %s",
			$boat_id, $today, $future,
			$boat_id, $today, $future
		) );

		$dates = array();
		foreach ( $rows as $row ) {
			$start = new \DateTime( $row->start_date );
			$end   = new \DateTime( $row->end_date );
			$end->modify( '+1 day' );
			$period = new \DatePeriod( $start, new \DateInterval( 'P1D' ), $end );
			foreach ( $period as $dt ) {
				$dates[] = $dt->format( 'Y-m-d' );
			}
		}

		$dates = array_values( array_unique( $dates ) );

		/**
		 * Allow add-ons (Channel Manager) to add externally-blocked dates.
		 *
		 * @param string[] $dates    Y-m-d strings.
		 * @param int      $boat_id
		 */
		$dates = (array) apply_filters( 'bbc_blocked_dates', $dates, $boat_id );
		$dates = array_values( array_unique( $dates ) );

		set_transient( $cache_key, $dates, HOUR_IN_SECONDS );
		return $dates;
	}

	/**
	 * Invalidate the blocked-dates transient for a boat.
	 * Call this whenever bookings or availability blocks change.
	 *
	 * @param int $boat_id
	 */
	public static function invalidate_blocked_dates_cache( $boat_id ) {
		delete_transient( 'bbc_blocked_dates_' . intval( $boat_id ) );
	}

	/**
	 * Check if a specific time slot is available for hourly booking.
	 *
	 * @param int $boat_id
	 * @param string $date (Y-m-d)
	 * @param string $start_time (H:i)
	 * @param int $duration_hours
	 * @return bool
	 */
	public static function is_time_slot_available( $boat_id, $date, $start_time, $duration_hours ) {
		global $wpdb;
		$bookings_table = $wpdb->prefix . 'bbc_bookings';

		$start_datetime = $date . ' ' . $start_time . ':00';
		
		// Calculate end time
		$end_datetime = date( 'Y-m-d H:i:s', strtotime( $start_datetime . ' + ' . $duration_hours . ' hours' ) );

		$query = "SELECT COUNT(*) FROM $bookings_table 
			WHERE boat_id = %d 
			AND status IN ('confirmed', 'pending', 'pending_payment')
			AND (
				(start_date < %s AND end_date > %s)
			)";

		$sql = $wpdb->prepare( $query, array( $boat_id, $end_datetime, $start_datetime ) );
		$count = $wpdb->get_var( $sql );

		return $count == 0;
	}

	/**
	 * Get all booked time slots for a specific date.
	 *
	 * @param int $boat_id
	 * @param string $date (Y-m-d)
	 * @return array Array of booked time slots
	 */
	public static function get_booked_slots_for_date( $boat_id, $date ) {
		global $wpdb;
		$bookings_table = $wpdb->prefix . 'bbc_bookings';
		$avail_table    = $wpdb->prefix . 'bbc_availability';

		$start_of_day = $date . ' 00:00:00';
		$end_of_day   = $date . ' 23:59:59';

		// Query bookings
		$query = "SELECT start_date, end_date FROM $bookings_table
			WHERE boat_id = %d
			AND status IN ('confirmed', 'pending', 'pending_payment')
			AND (
				(start_date >= %s AND start_date <= %s)
				OR (end_date >= %s AND end_date <= %s)
				OR (start_date <= %s AND end_date >= %s)
			)
			UNION ALL
			SELECT start_date, end_date FROM $avail_table
			WHERE boat_id = %d
			AND (
				(start_date >= %s AND start_date <= %s)
				OR (end_date >= %s AND end_date <= %s)
				OR (start_date <= %s AND end_date >= %s)
			)";

		$sql = $wpdb->prepare( $query, array(
			$boat_id,
			$start_of_day, $end_of_day,
			$start_of_day, $end_of_day,
			$start_of_day, $end_of_day,
			$boat_id,
			$start_of_day, $end_of_day,
			$start_of_day, $end_of_day,
			$start_of_day, $end_of_day,
		) );

		$results = $wpdb->get_results( $sql );

		$booked_slots = array();

		if ( ! empty( $results ) ) {
			foreach ( $results as $booking ) {
				$booking_start = strtotime( $booking->start_date );
				$booking_end   = strtotime( $booking->end_date );

				for ( $t = $booking_start; $t < $booking_end; $t = strtotime( '+1 hour', $t ) ) {
					$hour = date( 'H:00', $t );
					if ( date( 'Y-m-d', $t ) === $date ) {
						$booked_slots[] = $hour;
					}
				}
			}
		}

		return array_unique( $booked_slots );
	}

	/**
	 * Create a new booking.
	 *
	 * @param array $data Booking data
	 * @return int|WP_Error Booking ID or Error
	 */
	public static function create_booking( $data ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';

		// Validate availability first
		if ( ! self::is_available( $data['boat_id'], $data['start_date'], $data['end_date'] ) ) {
			return new \WP_Error( 'unavailable', __( 'The selected time is not available.', 'boat-booking-core' ) );
		}

		// Prepare data with defaults
		$booking_data = array(
			'boat_id'      => $data['boat_id'],
			'user_id'      => isset( $data['user_id'] ) ? intval( $data['user_id'] ) : 0,
			'guest_email'  => $data['guest_email'],
			'guest_name'   => $data['guest_name'],
			'guest_phone'  => isset( $data['guest_phone'] ) ? $data['guest_phone'] : '',
			'start_date'   => $data['start_date'],
			'end_date'     => $data['end_date'],
			'status'       => isset( $data['status'] ) ? $data['status'] : 'pending_payment',
			'payment_status' => 'unpaid',
			'total_price'  => isset( $data['total_price'] ) ? floatval( $data['total_price'] ) : 0,
			'notes'        => isset( $data['notes'] ) ? $data['notes'] : '',
		);

		$format = array(
			'%d', // boat_id
			'%d', // user_id
			'%s', // guest_email
			'%s', // guest_name
			'%s', // guest_phone
			'%s', // start_date
			'%s', // end_date
			'%s', // status
			'%s', // payment_status
			'%f', // total_price
			'%s', // notes
		);

		$inserted = $wpdb->insert( $table, $booking_data, $format );

		if ( ! $inserted ) {
			return new \WP_Error( 'db_insert_error', __( 'Could not create booking.', 'boat-booking-core' ) );
		}

		return $wpdb->insert_id;
	}

	/**
	 * Update booking status.
	 *
	 * @param int $booking_id
	 * @param string $status
	 * @return bool
	 */
	public static function update_status( $booking_id, $status ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';

		return $wpdb->update(
			$table,
			array( 'status' => $status ),
			array( 'id' => $booking_id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Update payment status.
	 *
	 * @param int $booking_id
	 * @param string $payment_status
	 * @return bool
	 */
	public static function update_payment_status( $booking_id, $payment_status ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';

		return $wpdb->update(
			$table,
			array( 'payment_status' => $payment_status ),
			array( 'id' => $booking_id ),
			array( '%s' ),
			array( '%d' )
		);
	}
}
