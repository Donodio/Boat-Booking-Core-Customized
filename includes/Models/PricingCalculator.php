<?php

namespace BoatBookingCore\Models;

class PricingCalculator {

	/**
	 * Calculate the total price for a booking.
	 *
	 * @param int $boat_id
	 * @param string $start_date (Y-m-d H:i:s)
	 * @param string $end_date (Y-m-d H:i:s)
	 * @return float
	 */
	public static function calculate( $boat_id, $start_date, $end_date ) {
		$price_hour  = (float) get_post_meta( $boat_id, '_bbc_price_hour', true );
		$price_day   = (float) get_post_meta( $boat_id, '_bbc_price_day', true );
		$price_week  = (float) get_post_meta( $boat_id, '_bbc_price_week', true );

		if ( ! $price_hour && ! $price_day && ! $price_week ) {
			return 0.00;
		}

		$start = new \DateTime( $start_date );
		$end   = new \DateTime( $end_date );
		
		$interval = $start->diff( $end );
		$hours = ($interval->days * 24) + $interval->h + ($interval->i / 60);
		$days = $hours / 24;
		
		// Use weekly rate for week+ bookings
		if ( $days >= 7 && $price_week > 0 ) {
			$weeks = ceil( $days / 7 );
			return round( $weeks * $price_week, 2 );
		}
		
		// Use daily rate for 24h+ bookings
		if ( $days >= 1 && $price_day > 0 ) {
			$booking_days = ceil( $days );
			return round( $booking_days * $price_day, 2 );
		}
		
		// Use hourly rate
		if ( $price_hour > 0 ) {
			$booking_hours = max( 1, ceil( $hours ) );
			return round( $booking_hours * $price_hour, 2 );
		}
		
		// Fallback to daily rate if hourly not set but booking is short
		if ( $price_day > 0 ) {
			return $price_day;
		}

		return 0.00;
	}

	/**
	 * Calculate price with breakdown.
	 *
	 * @param int $boat_id
	 * @param string $start_date
	 * @param string $end_date
	 * @return array
	 */
	public static function calculate_with_breakdown( $boat_id, $start_date, $end_date ) {
		$price_hour  = (float) get_post_meta( $boat_id, '_bbc_price_hour', true );
		$price_day   = (float) get_post_meta( $boat_id, '_bbc_price_day', true );
		$price_week  = (float) get_post_meta( $boat_id, '_bbc_price_week', true );

		$start = new \DateTime( $start_date );
		$end   = new \DateTime( $end_date );
		
		$interval = $start->diff( $end );
		$hours = ($interval->days * 24) + $interval->h + ($interval->i / 60);
		$days = $hours / 24;
		
		$breakdown = array(
			'total' => 0,
			'rate_used' => '',
			'duration_hours' => round( $hours, 2 ),
			'duration_days' => round( $days, 2 ),
		);
		
		// Weekly rate
		if ( $days >= 7 && $price_week > 0 ) {
			$weeks = ceil( $days / 7 );
			$breakdown['total'] = round( $weeks * $price_week, 2 );
			$breakdown['rate_used'] = 'weekly';
			$breakdown['weeks'] = $weeks;
			$breakdown['price_per_unit'] = $price_week;
			return $breakdown;
		}
		
		// Daily rate
		if ( $days >= 1 && $price_day > 0 ) {
			$booking_days = ceil( $days );
			$breakdown['total'] = round( $booking_days * $price_day, 2 );
			$breakdown['rate_used'] = 'daily';
			$breakdown['days'] = $booking_days;
			$breakdown['price_per_unit'] = $price_day;
			return $breakdown;
		}
		
		// Hourly rate
		if ( $price_hour > 0 ) {
			$booking_hours = max( 1, ceil( $hours ) );
			$breakdown['total'] = round( $booking_hours * $price_hour, 2 );
			$breakdown['rate_used'] = 'hourly';
			$breakdown['hours'] = $booking_hours;
			$breakdown['price_per_unit'] = $price_hour;
			return $breakdown;
		}
		
		// Fallback to daily
		if ( $price_day > 0 ) {
			$breakdown['total'] = $price_day;
			$breakdown['rate_used'] = 'daily';
			$breakdown['days'] = 1;
			$breakdown['price_per_unit'] = $price_day;
		}
		
		return $breakdown;
	}
}
