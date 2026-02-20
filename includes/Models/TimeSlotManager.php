<?php

namespace BoatBookingCore\Models;

/**
 * Time Slot Manager
 * Handles fixed time slots for boat bookings
 */
class TimeSlotManager {

	/**
	 * Get default time slots
	 */
	public static function get_default_slots() {
		return array(
			'morning' => array(
				'label'     => __( 'Morning', 'boat-booking-core' ),
				'start'     => '07:00',
				'end'       => '12:00',
				'duration'  => 5, // hours
				'enabled'   => true,
			),
			'afternoon' => array(
				'label'     => __( 'Afternoon', 'boat-booking-core' ),
				'start'     => '13:00',
				'end'       => '18:00',
				'duration'  => 5, // hours
				'enabled'   => true,
			),
			'fullday' => array(
				'label'     => __( 'Full Day', 'boat-booking-core' ),
				'start'     => '09:00',
				'end'       => '17:00',
				'duration'  => 8, // hours
				'enabled'   => true,
			),
			'halfday_am' => array(
				'label'     => __( 'Half Day (AM)', 'boat-booking-core' ),
				'start'     => '09:00',
				'end'       => '13:00',
				'duration'  => 4, // hours
				'enabled'   => false,
			),
			'halfday_pm' => array(
				'label'     => __( 'Half Day (PM)', 'boat-booking-core' ),
				'start'     => '14:00',
				'end'       => '18:00',
				'duration'  => 4, // hours
				'enabled'   => false,
			),
		);
	}

	/**
	 * Get time slots for a boat
	 */
	public static function get_boat_slots( $boat_id ) {
		$slots = get_post_meta( $boat_id, '_bbc_time_slots', true );
		
		if ( empty( $slots ) ) {
			// Check if time slot mode is enabled
			$mode = get_post_meta( $boat_id, '_bbc_booking_mode_type', true );
			
			if ( $mode === 'slots' ) {
				// Return defaults if slots mode but no custom config
				return self::get_default_slots();
			}
			
			return array();
		}
		
		return $slots;
	}

	/**
	 * Save time slots for a boat
	 */
	public static function save_boat_slots( $boat_id, $slots ) {
		update_post_meta( $boat_id, '_bbc_time_slots', $slots );
	}

	/**
	 * Get enabled slots only
	 */
	public static function get_enabled_slots( $boat_id ) {
		$slots = self::get_boat_slots( $boat_id );
		$enabled = array();
		
		foreach ( $slots as $key => $slot ) {
			if ( ! empty( $slot['enabled'] ) ) {
				$enabled[ $key ] = $slot;
			}
		}
		
		return $enabled;
	}

	/**
	 * Check if slot is available
	 */
	public static function is_slot_available( $boat_id, $date, $slot_key ) {
		$slots = self::get_boat_slots( $boat_id );
		
		if ( ! isset( $slots[ $slot_key ] ) || empty( $slots[ $slot_key ]['enabled'] ) ) {
			return false;
		}
		
		$slot = $slots[ $slot_key ];
		
		// Build start and end datetime
		$start_datetime = $date . ' ' . $slot['start'] . ':00';
		$end_datetime = $date . ' ' . $slot['end'] . ':00';
		
		// Check availability using BookingEngine
		return BookingEngine::is_available( $boat_id, $start_datetime, $end_datetime );
	}

	/**
	 * Get slot duration in hours
	 */
	public static function get_slot_duration( $boat_id, $slot_key ) {
		$slots = self::get_boat_slots( $boat_id );
		
		if ( isset( $slots[ $slot_key ] ) ) {
			return floatval( $slots[ $slot_key ]['duration'] );
		}
		
		return 0;
	}

	/**
	 * Calculate slot price
	 */
	public static function calculate_slot_price( $boat_id, $slot_key ) {
		$slots = self::get_boat_slots( $boat_id );
		
		if ( ! isset( $slots[ $slot_key ] ) ) {
			return 0;
		}
		
		$slot = $slots[ $slot_key ];
		$duration = floatval( $slot['duration'] );
		
		// Get pricing
		$price_hour = floatval( get_post_meta( $boat_id, '_bbc_price_hour', true ) );
		$price_day = floatval( get_post_meta( $boat_id, '_bbc_price_day', true ) );
		
		// If slot is 4+ hours and has daily rate, use daily rate
		if ( $duration >= 4 && $price_day > 0 ) {
			// Check if it's close to a full day (8 hours)
			if ( $duration >= 6 ) {
				return $price_day;
			}
		}
		
		// Otherwise calculate based on hourly rate
		if ( $price_hour > 0 ) {
			return $price_hour * $duration;
		}
		
		// Fallback to daily rate divided by 8 hours
		if ( $price_day > 0 ) {
			return ( $price_day / 8 ) * $duration;
		}
		
		return 0;
	}

	/**
	 * Get slot datetime range
	 */
	public static function get_slot_range( $boat_id, $slot_key, $date ) {
		$slots = self::get_boat_slots( $boat_id );
		
		if ( ! isset( $slots[ $slot_key ] ) ) {
			return false;
		}
		
		$slot = $slots[ $slot_key ];
		
		return array(
			'start' => $date . ' ' . $slot['start'] . ':00',
			'end'   => $date . ' ' . $slot['end'] . ':00',
		);
	}

	/**
	 * Check if boat uses time slots
	 */
	public static function uses_time_slots( $boat_id ) {
		$mode = get_post_meta( $boat_id, '_bbc_booking_mode_type', true );
		return $mode === 'slots' || $mode === 'both';
	}

	/**
	 * Check if boat uses flexible booking
	 */
	public static function uses_flexible_booking( $boat_id ) {
		$mode = get_post_meta( $boat_id, '_bbc_booking_mode_type', true );
		return $mode === 'flexible' || $mode === 'both' || empty( $mode );
	}
}
