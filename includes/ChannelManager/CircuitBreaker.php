<?php
/**
 * Channel Manager — Circuit breaker.
 *
 * Wraps each channel sync attempt with the classic three-state breaker:
 *   - CLOSED   : normal traffic, failures are counted.
 *   - OPEN     : skip all calls until `circuit_open_until` elapses.
 *   - HALF-OPEN: first call after cooldown; success closes, failure re-opens
 *                with a longer cooldown (exponential up to MAX_COOLDOWN).
 *
 * One breaker per (boat_id, channel) pair so a single bad listing cannot
 * starve the rest of the fleet. Admin email + log entry fired when the
 * breaker opens.
 *
 * @package BoatBookingCore\ChannelManager
 */

namespace BoatBookingCore\ChannelManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CircuitBreaker {

	const DEFAULT_THRESHOLD       = 5;   // failures before opening
	const DEFAULT_COOLDOWN_MIN    = 15;  // minutes (exponentially extended)
	const MAX_COOLDOWN_MIN        = 720; // 12h ceiling

	/**
	 * @return bool true when the breaker is open (caller should skip the call).
	 */
	public static function is_open( $boat_id, $channel ) {
		$row = Settings::get_channel_settings( (int) $boat_id, (string) $channel );
		if ( ! $row ) {
			return false;
		}
		if ( empty( $row->circuit_open_until ) ) {
			return false;
		}
		$until = strtotime( $row->circuit_open_until . ' UTC' );
		if ( $until && $until > time() ) {
			return true;
		}
		// Cooldown elapsed — leave the column set to allow half-open detection
		// in `record_failure` (exponential growth).
		return false;
	}

	/** Hook from successful sync — reset counters and clear the open-until. */
	public static function record_success( $boat_id, $channel ) {
		Settings::record_sync_result( (int) $boat_id, (string) $channel, true );
	}

	/**
	 * Hook from failed sync. Increments counters and opens the circuit when
	 * the threshold is crossed.
	 *
	 * @return bool true when the breaker just transitioned to OPEN.
	 */
	public static function record_failure( $boat_id, $channel, $error ) {
		Settings::record_sync_result( (int) $boat_id, (string) $channel, false, $error );

		$threshold = (int) Settings::get_global( 'circuit_threshold', self::DEFAULT_THRESHOLD );
		$cooldown  = (int) Settings::get_global( 'circuit_cooldown_minutes', self::DEFAULT_COOLDOWN_MIN );
		$threshold = max( 1, $threshold );
		$cooldown  = max( 1, $cooldown );

		$row = Settings::get_channel_settings( (int) $boat_id, (string) $channel );
		if ( ! $row ) {
			return false;
		}

		if ( (int) $row->consecutive_failures < $threshold ) {
			return false;
		}

		// Exponential extension on repeat opens (failures beyond the threshold).
		$over_failures = max( 0, (int) $row->consecutive_failures - $threshold );
		$minutes       = (int) min( self::MAX_COOLDOWN_MIN, $cooldown * pow( 2, $over_failures ) );

		Settings::open_circuit( (int) $boat_id, (string) $channel, $minutes );

		Logger::log( array(
			'channel'       => $channel,
			'event'         => 'circuit.open',
			'boat_id'       => (int) $boat_id,
			'status'        => Logger::STATUS_FAILURE,
			'error_message' => sprintf( 'Circuit opened for %d minutes after %d failures: %s', $minutes, (int) $row->consecutive_failures, is_string( $error ) ? $error : 'unknown' ),
		) );

		self::notify_admin( $boat_id, $channel, $minutes, $error );
		do_action( 'bbc_cm_circuit_opened', $boat_id, $channel, $minutes, $error );

		return true;
	}

	/** Email the configured admin when a circuit opens. */
	private static function notify_admin( $boat_id, $channel, $minutes, $error ) {
		$to = Settings::get_global( 'admin_alert_email', get_option( 'admin_email' ) );
		if ( ! is_email( $to ) ) {
			return;
		}

		$boat    = get_post( (int) $boat_id );
		$subject = sprintf(
			/* translators: 1 channel slug 2 boat title */
			__( '[Boat Booking Core] %1$s sync paused for "%2$s"', 'boat-booking-core' ),
			$channel,
			$boat ? $boat->post_title : ( '#' . $boat_id )
		);

		$body  = __( 'The Channel Manager has temporarily paused synchronisation due to repeated failures.', 'boat-booking-core' ) . "\n\n";
		$body .= sprintf( __( 'Channel: %s', 'boat-booking-core' ), $channel ) . "\n";
		$body .= sprintf( __( 'Boat: %s (#%d)', 'boat-booking-core' ), $boat ? $boat->post_title : 'Unknown', $boat_id ) . "\n";
		$body .= sprintf( __( 'Pause window: %d minutes', 'boat-booking-core' ), $minutes ) . "\n";
		$body .= sprintf( __( 'Last error: %s', 'boat-booking-core' ), is_string( $error ) ? $error : 'unknown' ) . "\n\n";
		$body .= __( 'Review the sync log and the boat\'s Channel Manager settings to resolve.', 'boat-booking-core' );

		wp_mail( $to, $subject, $body );
	}
}
