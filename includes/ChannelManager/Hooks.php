<?php
/**
 * Channel Manager — Hooks bridge.
 *
 * Glues the Channel Manager subsystems to the Boat Booking Core lifecycle:
 *
 *   bbc_booking_created                  → push to channels + Captain Hub
 *   bbc_booking_status_changed           → push status update to Captain Hub
 *   bbc_booking_cancelled                → delete channel blocks + notify Hub
 *   bbc_cm_available_check               → filter into BookingEngine::is_available
 *
 * Importantly, the availability filter consults the `external_blocks` table
 * so the existing front-end booking flow refuses dates that have been
 * blocked by an inbound channel webhook — preventing double bookings.
 *
 * @package BoatBookingCore\ChannelManager
 */

namespace BoatBookingCore\ChannelManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Hooks {

	public static function register() {
		// Push on new booking (admin or front-end).
		add_action( 'bbc_booking_created',         array( __CLASS__, 'on_booking_created' ),    10, 2 );
		// Existing core fires this as ($id, $old, $new). Cancellation handled inline.
		add_action( 'bbc_booking_status_changed',  array( __CLASS__, 'on_booking_status' ),     10, 3 );

		// Availability gate — make sure external blocks count as "unavailable".
		add_filter( 'bbc_is_available',            array( __CLASS__, 'filter_is_available' ),   10, 4 );
		add_filter( 'bbc_blocked_dates',           array( __CLASS__, 'filter_blocked_dates' ),  10, 2 );

		// Sponsor uninstall cleanup — only fires when admin opted in.
		add_action( 'bbc_cm_uninstall_cleanup',    array( Activator::class, 'drop_tables' ) );
	}

	/* ---------------------------------------------------------------- */
	/* Booking lifecycle                                                */
	/* ---------------------------------------------------------------- */

	public static function on_booking_created( $booking_id, $data ) {
		if ( ! FeatureGate::is_active() ) {
			return;
		}
		$boat_id = isset( $data['boat_id'] ) ? (int) $data['boat_id'] : 0;
		if ( ! $boat_id || ! $booking_id ) {
			return;
		}
		SyncQueue::enqueue_booking_push( (int) $booking_id, $boat_id );
	}

	public static function on_booking_status( $booking_id, $old_status, $new_status ) {
		if ( ! FeatureGate::is_active() ) {
			return;
		}
		SyncQueue::enqueue_hub_event( (int) $booking_id, 'booking.status_changed' );

		if ( in_array( $new_status, array( 'cancelled', 'refunded' ), true ) ) {
			self::delete_channel_blocks( (int) $booking_id );
		}
	}

	/* ---------------------------------------------------------------- */
	/* Availability gate                                                */
	/* ---------------------------------------------------------------- */

	/**
	 * Filter callback for `bbc_is_available`. The base BookingEngine call
	 * already considered local bookings + manual blocks; we add the
	 * external_blocks table so we never overbook a date that an external
	 * channel has already taken.
	 *
	 * @param bool   $available  Result from BookingEngine.
	 * @param int    $boat_id
	 * @param string $start      'Y-m-d H:i:s' in site timezone.
	 * @param string $end
	 */
	public static function filter_is_available( $available, $boat_id, $start, $end ) {
		if ( ! $available ) {
			return false;
		}
		if ( ! FeatureGate::is_active() ) {
			return $available;
		}
		global $wpdb;
		$table = Activator::table( Activator::TABLE_EXTERNAL_BLOCKS );

		// Convert site-local request range to UTC for comparison.
		$start_utc = self::site_to_utc( $start );
		$end_utc   = self::site_to_utc( $end );

		$conflicts = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM $table
			 WHERE boat_id = %d AND status = 'active'
			 AND (start_utc < %s AND end_utc > %s)",
			(int) $boat_id, $end_utc, $start_utc
		) );

		return $conflicts === 0;
	}

	/**
	 * Filter callback for `bbc_blocked_dates` so the date picker greys out
	 * channel-blocked days.
	 *
	 * @param string[] $dates
	 * @param int      $boat_id
	 */
	public static function filter_blocked_dates( $dates, $boat_id ) {
		if ( ! FeatureGate::is_active() ) {
			return $dates;
		}
		global $wpdb;
		$table  = Activator::table( Activator::TABLE_EXTERNAL_BLOCKS );
		$today  = gmdate( 'Y-m-d 00:00:00' );
		$future = gmdate( 'Y-m-d 23:59:59', strtotime( '+13 months' ) );

		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT start_utc, end_utc FROM $table
			 WHERE boat_id = %d AND status='active' AND end_utc >= %s AND start_utc <= %s",
			(int) $boat_id, $today, $future
		) );

		if ( ! $rows ) {
			return $dates;
		}

		$tz = wp_timezone();
		foreach ( $rows as $r ) {
			try {
				$start = new \DateTime( $r->start_utc, new \DateTimeZone( 'UTC' ) );
				$end   = new \DateTime( $r->end_utc,   new \DateTimeZone( 'UTC' ) );
				$start->setTimezone( $tz );
				$end->setTimezone( $tz );
				$end->modify( '+1 day' );
				$period = new \DatePeriod( $start, new \DateInterval( 'P1D' ), $end );
				foreach ( $period as $dt ) {
					$dates[] = $dt->format( 'Y-m-d' );
				}
			} catch ( \Exception $e ) {
				continue;
			}
		}

		return array_values( array_unique( $dates ) );
	}

	/* ---------------------------------------------------------------- */
	/* Internals                                                        */
	/* ---------------------------------------------------------------- */

	private static function delete_channel_blocks( $booking_id ) {
		$keys = get_post_meta( $booking_id );
		foreach ( (array) $keys as $key => $values ) {
			if ( strpos( $key, '_bbc_cm_ext_' ) !== 0 || substr( $key, -4 ) !== '_uid' ) {
				continue;
			}
			$slug = substr( $key, strlen( '_bbc_cm_ext_' ), -4 );
			$uid  = is_array( $values ) && ! empty( $values[0] ) ? $values[0] : '';
			if ( $uid === '' ) {
				continue;
			}
			$channel = ChannelRegistry::get( $slug );
			if ( ! $channel ) {
				continue;
			}
			// Resolve boat for context.
			global $wpdb;
			$boat_id = (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT boat_id FROM {$wpdb->prefix}bbc_bookings WHERE id = %d",
				$booking_id
			) );
			$res = $channel->delete_block( $boat_id, $uid );
			if ( ! is_wp_error( $res ) ) {
				delete_post_meta( $booking_id, $key );
			}
		}
	}

	private static function site_to_utc( $local ) {
		try {
			$dt = new \DateTime( (string) $local, wp_timezone() );
			$dt->setTimezone( new \DateTimeZone( 'UTC' ) );
			return $dt->format( 'Y-m-d H:i:s' );
		} catch ( \Exception $e ) {
			return gmdate( 'Y-m-d H:i:s', strtotime( (string) $local ) );
		}
	}
}
