<?php

namespace BoatBookingCore\Models;

class PricingCalculator {

	/**
	 * Calculate the total price for a booking using the slot-based pricing meta.
	 *
	 * @param int    $boat_id
	 * @param string $start_date    Y-m-d H:i:s
	 * @param string $end_date      Y-m-d H:i:s
	 * @param string $booking_type  'hourly' | 'daily' | 'weekly' (optional hint)
	 * @param string $duration_label The slot duration key, e.g. '4', '8', 'half_day_am' (optional hint)
	 * @return float
	 */
	public static function calculate( $boat_id, $start_date, $end_date, $booking_type = '', $duration_label = '' ) {
		$start = new \DateTime( $start_date );
		$end   = new \DateTime( $end_date );

		$interval = $start->diff( $end );
		$hours    = ( $interval->days * 24 ) + $interval->h + ( $interval->i / 60 );
		$days     = $hours / 24;

		$month_key   = $start->format( 'Y-m' );
		$day_of_week = strtolower( $start->format( 'l' ) );

		// ── WEEKLY ───────────────────────────────────────────────────────────
		if ( $days >= 7 || $booking_type === 'weekly' ) {
			$weekly_pricing = get_post_meta( $boat_id, '_bbc_weekly_pricing', true );
			if ( ! empty( $weekly_pricing ) && is_array( $weekly_pricing ) ) {
				$month_weekly = $weekly_pricing[ $month_key ] ?? null;
				if ( ! $month_weekly ) {
					foreach ( $weekly_pricing as $mdata ) {
						if ( is_array( $mdata ) ) { $month_weekly = $mdata; break; }
					}
				}
				if ( $month_weekly ) {
					if ( is_numeric( $month_weekly ) ) {
						$month_weekly = array( 1 => (float) $month_weekly );
					}
					$weeks = (int) ceil( max( 1, $days / 7 ) );
					$total = 0.0;
					for ( $w = 1; $w <= $weeks; $w++ ) {
						$week_price = isset( $month_weekly[ $w ] ) ? (float) $month_weekly[ $w ] : (float) reset( $month_weekly );
						$total     += $week_price;
					}
					if ( $total > 0 ) return round( $total, 2 );
				}
			}
		}

		// ── DAILY ────────────────────────────────────────────────────────────
		if ( ( $days >= 1 && $days < 7 ) || $booking_type === 'daily' ) {
			$daily_pricing = get_post_meta( $boat_id, '_bbc_daily_pricing', true );
			if ( ! empty( $daily_pricing ) && is_array( $daily_pricing ) ) {
				$month_daily = $daily_pricing[ $month_key ] ?? array();
				if ( ! empty( $month_daily ) ) {
					$total    = 0.0;
					$num_days = (int) max( 1, ceil( $days ) );
					for ( $d = 0; $d < $num_days; $d++ ) {
						$date_str  = ( clone $start )->modify( "+{$d} days" )->format( 'Y-m-d' );
						$total    += (float) ( $month_daily[ $date_str ] ?? 0 );
					}
					if ( $total > 0 ) return round( $total, 2 );
				}
			}
		}

		// ── HOURLY ───────────────────────────────────────────────────────────
		$hourly_pricing = get_post_meta( $boat_id, '_bbc_hourly_pricing', true );
		if ( ! empty( $hourly_pricing ) && is_array( $hourly_pricing ) ) {
			// Build the duration key to match against slot['duration']
			if ( $duration_label !== '' ) {
				$dur_key = (string) $duration_label;
			} else {
				$dur_key = (string) ( $hours == floor( $hours ) ? (int) $hours : $hours );
			}

			$month_hourly = $hourly_pricing[ $month_key ] ?? null;
			if ( ! $month_hourly ) {
				foreach ( $hourly_pricing as $mdata ) {
					if ( is_array( $mdata ) ) { $month_hourly = $mdata; break; }
				}
			}

			if ( $month_hourly ) {
				// Try the exact day of week first, then any other day as fallback
				$search_days = array_keys( $month_hourly );
				if ( in_array( $day_of_week, $search_days, true ) ) {
					array_unshift( $search_days, $day_of_week );
					$search_days = array_unique( $search_days );
				}
				foreach ( $search_days as $dk ) {
					$day_data = $month_hourly[ $dk ] ?? null;
					if ( ! $day_data || empty( $day_data['enabled'] ) || empty( $day_data['slots'] ) ) continue;
					foreach ( $day_data['slots'] as $slot ) {
						if ( isset( $slot['duration'] ) && (string) $slot['duration'] === $dur_key
							&& isset( $slot['price'] ) && $slot['price'] !== '' && $slot['price'] > 0 ) {
							return (float) $slot['price'];
						}
					}
				}
			}
		}

		return 0.00;
	}

	/**
	 * Calculate price with breakdown.
	 *
	 * @param int    $boat_id
	 * @param string $start_date
	 * @param string $end_date
	 * @param string $booking_type
	 * @param string $duration_label
	 * @return array
	 */
	public static function calculate_with_breakdown( $boat_id, $start_date, $end_date, $booking_type = '', $duration_label = '' ) {
		$start = new \DateTime( $start_date );
		$end   = new \DateTime( $end_date );

		$interval = $start->diff( $end );
		$hours    = ( $interval->days * 24 ) + $interval->h + ( $interval->i / 60 );
		$days     = $hours / 24;

		$month_key   = $start->format( 'Y-m' );
		$day_of_week = strtolower( $start->format( 'l' ) );

		$breakdown = array(
			'total'          => 0,
			'rate_used'      => '',
			'duration_hours' => round( $hours, 2 ),
			'duration_days'  => round( $days, 2 ),
		);

		// ── WEEKLY ───────────────────────────────────────────────────────────
		if ( $days >= 7 || $booking_type === 'weekly' ) {
			$weekly_pricing = get_post_meta( $boat_id, '_bbc_weekly_pricing', true );
			if ( ! empty( $weekly_pricing ) && is_array( $weekly_pricing ) ) {
				$month_weekly = $weekly_pricing[ $month_key ] ?? null;
				if ( ! $month_weekly ) {
					foreach ( $weekly_pricing as $mdata ) {
						if ( is_array( $mdata ) ) { $month_weekly = $mdata; break; }
					}
				}
				if ( $month_weekly ) {
					if ( is_numeric( $month_weekly ) ) {
						$month_weekly = array( 1 => (float) $month_weekly );
					}
					$weeks = (int) ceil( max( 1, $days / 7 ) );
					$total = 0.0;
					for ( $w = 1; $w <= $weeks; $w++ ) {
						$week_price = isset( $month_weekly[ $w ] ) ? (float) $month_weekly[ $w ] : (float) reset( $month_weekly );
						$total     += $week_price;
					}
					if ( $total > 0 ) {
						$breakdown['total']          = round( $total, 2 );
						$breakdown['rate_used']      = 'weekly';
						$breakdown['weeks']          = $weeks;
						$breakdown['price_per_unit'] = (float) reset( $month_weekly );
						return $breakdown;
					}
				}
			}
		}

		// ── DAILY ────────────────────────────────────────────────────────────
		if ( ( $days >= 1 && $days < 7 ) || $booking_type === 'daily' ) {
			$daily_pricing = get_post_meta( $boat_id, '_bbc_daily_pricing', true );
			if ( ! empty( $daily_pricing ) && is_array( $daily_pricing ) ) {
				$month_daily = $daily_pricing[ $month_key ] ?? array();
				if ( ! empty( $month_daily ) ) {
					$total    = 0.0;
					$num_days = (int) max( 1, ceil( $days ) );
					for ( $d = 0; $d < $num_days; $d++ ) {
						$date_str  = ( clone $start )->modify( "+{$d} days" )->format( 'Y-m-d' );
						$total    += (float) ( $month_daily[ $date_str ] ?? 0 );
					}
					if ( $total > 0 ) {
						$breakdown['total']          = round( $total, 2 );
						$breakdown['rate_used']      = 'daily';
						$breakdown['days']           = $num_days;
						$breakdown['price_per_unit'] = round( $total / $num_days, 2 );
						return $breakdown;
					}
				}
			}
		}

		// ── HOURLY ───────────────────────────────────────────────────────────
		$hourly_pricing = get_post_meta( $boat_id, '_bbc_hourly_pricing', true );
		if ( ! empty( $hourly_pricing ) && is_array( $hourly_pricing ) ) {
			$dur_key = $duration_label !== ''
				? (string) $duration_label
				: (string) ( $hours == floor( $hours ) ? (int) $hours : $hours );

			$month_hourly = $hourly_pricing[ $month_key ] ?? null;
			if ( ! $month_hourly ) {
				foreach ( $hourly_pricing as $mdata ) {
					if ( is_array( $mdata ) ) { $month_hourly = $mdata; break; }
				}
			}

			if ( $month_hourly ) {
				$search_days = array_keys( $month_hourly );
				if ( in_array( $day_of_week, $search_days, true ) ) {
					array_unshift( $search_days, $day_of_week );
					$search_days = array_unique( $search_days );
				}
				foreach ( $search_days as $dk ) {
					$day_data = $month_hourly[ $dk ] ?? null;
					if ( ! $day_data || empty( $day_data['enabled'] ) || empty( $day_data['slots'] ) ) continue;
					foreach ( $day_data['slots'] as $slot ) {
						if ( isset( $slot['duration'] ) && (string) $slot['duration'] === $dur_key
							&& isset( $slot['price'] ) && $slot['price'] !== '' && $slot['price'] > 0 ) {
							$price                       = (float) $slot['price'];
							$breakdown['total']          = $price;
							$breakdown['rate_used']      = 'hourly';
							$breakdown['hours']          = (float) $dur_key;
							$breakdown['price_per_unit'] = $price;
							return $breakdown;
						}
					}
				}
			}
		}

		return $breakdown;
	}
}
