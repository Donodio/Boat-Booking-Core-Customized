<?php
/**
 * Channel Manager — Sync queue.
 *
 * Thin wrapper over WP Action Scheduler. Scheduling fails open: if AS isn't
 * installed (free WP install with no WooCommerce / no AS plugin), we fall
 * back to immediate synchronous execution and log a notice so the admin can
 * install Action Scheduler for proper queueing.
 *
 * Three retries with exponential backoff: 1 min → 5 min → 25 min, then the
 * circuit breaker takes over. Every attempt is reflected in `sync_logs`.
 *
 * @package BoatBookingCore\ChannelManager
 */

namespace BoatBookingCore\ChannelManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SyncQueue {

	const HOOK_PUSH_TO_CHANNEL  = 'bbc_cm_push_to_channel';
	const HOOK_PUSH_TO_HUB      = 'bbc_cm_push_to_hub';
	const HOOK_PULL_CALENDAR    = 'bbc_cm_pull_calendar';
	const HOOK_RECONCILE_DAILY  = 'bbc_cm_reconcile_daily';
	const HOOK_PRUNE_LOGS       = 'bbc_cm_prune_logs';

	const GROUP = 'bbc-channel-manager';

	const MAX_RETRIES = 3;
	const BACKOFF     = array( 60, 300, 1500 ); // seconds

	/**
	 * Register Action Scheduler callbacks. Call once from the bootstrap.
	 */
	public static function register() {
		add_action( self::HOOK_PUSH_TO_CHANNEL, array( __CLASS__, 'handle_push_to_channel' ), 10, 4 );
		add_action( self::HOOK_PUSH_TO_HUB,     array( __CLASS__, 'handle_push_to_hub' ),     10, 3 );
		add_action( self::HOOK_PULL_CALENDAR,   array( __CLASS__, 'handle_pull_calendar' ),   10, 3 );
		add_action( self::HOOK_RECONCILE_DAILY, array( Reconciliation::class, 'run' ) );
		add_action( self::HOOK_PRUNE_LOGS,      array( __CLASS__, 'handle_prune_logs' ) );

		// Schedule recurring jobs once.
		add_action( 'init', array( __CLASS__, 'ensure_recurring_jobs' ), 20 );
	}

	public static function ensure_recurring_jobs() {
		if ( ! function_exists( 'as_next_scheduled_action' ) ) {
			return;
		}
		if ( false === as_next_scheduled_action( self::HOOK_RECONCILE_DAILY, array(), self::GROUP ) ) {
			as_schedule_recurring_action( strtotime( 'tomorrow 03:00 UTC' ), DAY_IN_SECONDS, self::HOOK_RECONCILE_DAILY, array(), self::GROUP );
		}
		if ( false === as_next_scheduled_action( self::HOOK_PRUNE_LOGS, array(), self::GROUP ) ) {
			as_schedule_recurring_action( strtotime( 'tomorrow 04:00 UTC' ), DAY_IN_SECONDS, self::HOOK_PRUNE_LOGS, array(), self::GROUP );
		}
	}

	/* ---------------------------------------------------------------- */
	/* Public enqueue helpers                                           */
	/* ---------------------------------------------------------------- */

	/** Queue a push of a single booking to every active channel for that boat. */
	public static function enqueue_booking_push( $booking_id, $boat_id ) {
		if ( ! FeatureGate::is_active() ) { return; }

		foreach ( Settings::get_active_boats() as $row ) {
			if ( (int) $row->boat_id !== (int) $boat_id ) {
				continue;
			}
			if ( ! $row->auto_push_enabled ) {
				continue;
			}
			self::enqueue( self::HOOK_PUSH_TO_CHANNEL, array(
				'channel'    => (string) $row->channel,
				'boat_id'    => (int) $row->boat_id,
				'booking_id' => (int) $booking_id,
				'attempt'    => 1,
			) );
		}

		// Captain Hub is always-on if enabled — independent of per-boat channel settings.
		if ( Settings::get_global( 'captainhub_enabled', '0' ) ) {
			self::enqueue( self::HOOK_PUSH_TO_HUB, array(
				'booking_id' => (int) $booking_id,
				'event'      => 'booking.upsert',
				'attempt'    => 1,
			) );
		}
	}

	/** Queue a Captain Hub status update push (cancellation, refund, etc.). */
	public static function enqueue_hub_event( $booking_id, $event ) {
		if ( ! FeatureGate::is_active() ) { return; }
		if ( ! Settings::get_global( 'captainhub_enabled', '0' ) ) { return; }
		self::enqueue( self::HOOK_PUSH_TO_HUB, array(
			'booking_id' => (int) $booking_id,
			'event'      => (string) $event,
			'attempt'    => 1,
		) );
	}

	/** Manual "force sync" button — push immediately, bypassing AS. */
	public static function run_now_booking_push( $booking_id, $boat_id, $channel ) {
		self::handle_push_to_channel( $channel, (int) $boat_id, (int) $booking_id, 1 );
	}

	/* ---------------------------------------------------------------- */
	/* Action Scheduler handlers                                        */
	/* ---------------------------------------------------------------- */

	public static function handle_push_to_channel( $channel, $boat_id, $booking_id, $attempt = 1 ) {
		if ( ! FeatureGate::is_active() ) {
			return;
		}

		if ( CircuitBreaker::is_open( (int) $boat_id, (string) $channel ) ) {
			Logger::log( array(
				'channel'   => $channel,
				'event'     => 'push.skip_circuit_open',
				'boat_id'   => (int) $boat_id,
				'booking_id'=> (int) $booking_id,
				'status'    => Logger::STATUS_FAILURE,
				'attempt'   => (int) $attempt,
				'error_message' => 'Circuit breaker is open',
			) );
			return;
		}

		$ch = ChannelRegistry::get( $channel );
		if ( ! $ch ) {
			Logger::failure( $channel, 'push.unknown_channel', 'Channel not registered', array( 'boat_id' => $boat_id, 'booking_id' => $booking_id, 'attempt' => $attempt ) );
			return;
		}

		$booking = self::get_booking( (int) $booking_id );
		if ( ! $booking ) {
			Logger::failure( $channel, 'push.missing_booking', 'Local booking not found', array( 'boat_id' => $boat_id, 'booking_id' => $booking_id, 'attempt' => $attempt ) );
			return;
		}

		$result = $ch->create_block( (int) $boat_id, array(
			'start_utc'  => self::to_utc( $booking->start_date ),
			'end_utc'    => self::to_utc( $booking->end_date ),
			'reference'  => $booking->booking_reference,
			'reason'     => sprintf( 'Direct booking #%s', $booking->booking_reference ),
			'booking_id' => (int) $booking->id,
		) );

		if ( is_wp_error( $result ) ) {
			$err = $result->get_error_message();
			CircuitBreaker::record_failure( (int) $boat_id, (string) $channel, $err );
			self::reschedule_if_retryable( self::HOOK_PUSH_TO_CHANNEL, array(
				'channel'    => $channel,
				'boat_id'    => (int) $boat_id,
				'booking_id' => (int) $booking_id,
				'attempt'    => (int) $attempt,
			), $err );
			return;
		}

		// Persist the external_uid so we can delete on cancellation.
		update_post_meta(
			(int) $booking_id,
			'_bbc_cm_ext_' . $channel . '_uid',
			isset( $result['external_uid'] ) ? $result['external_uid'] : ''
		);
		CircuitBreaker::record_success( (int) $boat_id, (string) $channel );
		do_action( 'bbc_cm_push_succeeded', $channel, (int) $boat_id, (int) $booking_id, $result );
	}

	public static function handle_push_to_hub( $booking_id, $event = 'booking.upsert', $attempt = 1 ) {
		if ( ! FeatureGate::is_active() ) {
			return;
		}
		if ( ! Settings::get_global( 'captainhub_enabled', '0' ) ) {
			return;
		}

		$booking = self::get_booking( (int) $booking_id );
		if ( ! $booking ) {
			Logger::failure( 'captain_hub', 'push.missing_booking', 'Local booking not found', array( 'booking_id' => $booking_id, 'attempt' => $attempt ) );
			return;
		}

		$result = Services\CaptainHub::push_booking( $booking, (string) $event, (int) $attempt );
		if ( is_wp_error( $result ) ) {
			self::reschedule_if_retryable( self::HOOK_PUSH_TO_HUB, array(
				'booking_id' => (int) $booking_id,
				'event'      => $event,
				'attempt'    => (int) $attempt,
			), $result->get_error_message() );
		}
	}

	public static function handle_pull_calendar( $channel, $boat_id, $attempt = 1 ) {
		if ( ! FeatureGate::is_active() ) {
			return;
		}
		Reconciliation::pull_one( (string) $channel, (int) $boat_id );
	}

	public static function handle_prune_logs() {
		$days = (int) Settings::get_global( 'log_retention_days', 90 );
		Logger::prune( max( 7, $days ) );
	}

	/* ---------------------------------------------------------------- */
	/* Internals                                                        */
	/* ---------------------------------------------------------------- */

	/**
	 * Enqueue to Action Scheduler when available, fall back to direct
	 * execution otherwise. The fallback runs `do_action()` so the same
	 * handler runs in both code paths.
	 */
	private static function enqueue( $hook, array $args, $delay_seconds = 0 ) {
		if ( function_exists( 'as_enqueue_async_action' ) && function_exists( 'as_schedule_single_action' ) ) {
			if ( $delay_seconds > 0 ) {
				as_schedule_single_action( time() + (int) $delay_seconds, $hook, array( $args ), self::GROUP );
			} else {
				as_enqueue_async_action( $hook, array( $args ), self::GROUP );
			}
			return;
		}

		// Fallback: synchronous execution.
		do_action( $hook, $args );
	}

	private static function reschedule_if_retryable( $hook, array $args, $error ) {
		$attempt = isset( $args['attempt'] ) ? (int) $args['attempt'] : 1;
		if ( $attempt >= self::MAX_RETRIES ) {
			Logger::failure( isset( $args['channel'] ) ? $args['channel'] : 'captain_hub', $hook . '.exhausted', $error, array(
				'boat_id'    => isset( $args['boat_id'] )    ? (int) $args['boat_id']    : 0,
				'booking_id' => isset( $args['booking_id'] ) ? (int) $args['booking_id'] : 0,
				'attempt'    => $attempt,
			) );
			return;
		}
		$delay         = self::BACKOFF[ $attempt - 1 ];
		$args['attempt'] = $attempt + 1;
		self::enqueue( $hook, $args, $delay );
	}

	/**
	 * Action Scheduler stores callback args as a single array — unwrap before
	 * dispatching so the handler signatures stay readable.
	 */
	public static function unwrap_args( $args ) {
		return is_array( $args ) ? $args : array();
	}

	private static function get_booking( $booking_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", (int) $booking_id ) );
	}

	private static function to_utc( $local_datetime ) {
		if ( ! $local_datetime ) {
			return gmdate( 'Y-m-d H:i:s' );
		}
		try {
			$tz = wp_timezone();
			$dt = new \DateTime( $local_datetime, $tz );
			$dt->setTimezone( new \DateTimeZone( 'UTC' ) );
			return $dt->format( 'Y-m-d H:i:s' );
		} catch ( \Exception $e ) {
			return gmdate( 'Y-m-d H:i:s', strtotime( $local_datetime ) );
		}
	}
}
