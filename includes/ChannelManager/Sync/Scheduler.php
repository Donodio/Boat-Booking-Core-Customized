<?php
/**
 * Channel Manager — Sync scheduler (WP-Cron).
 *
 * Two recurring events:
 *   - bbc_cm_sync_tick  (every 5 min): enqueue due connections, then drain a
 *     bounded batch of the job queue. Bounded work per tick keeps admin/cron
 *     requests fast and the system scalable to large fleets.
 *   - bbc_cm_sync_daily: prune logs, purge finished jobs, sweep stale feeds.
 *
 * The job queue ({@see JobRepository}) provides retries + crash recovery; this
 * class is just the runner. Swapping WP-Cron for Action Scheduler later means
 * re-pointing these two hooks — nothing else changes.
 *
 * @package BoatBookingCore\ChannelManager\Sync
 */

namespace BoatBookingCore\ChannelManager\Sync;

use BoatBookingCore\ChannelManager\Logger;
use BoatBookingCore\ChannelManager\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Scheduler {

	const TICK_HOOK  = 'bbc_cm_sync_tick';
	const DAILY_HOOK = 'bbc_cm_sync_daily';

	/** Max jobs processed per tick (keeps each cron run bounded). */
	const BATCH = 10;

	public static function register() {
		add_filter( 'cron_schedules', array( __CLASS__, 'add_schedule' ) );
		add_action( self::TICK_HOOK, array( __CLASS__, 'tick' ) );
		add_action( self::DAILY_HOOK, array( __CLASS__, 'daily' ) );
		add_action( 'init', array( __CLASS__, 'ensure_scheduled' ) );
	}

	/** Register a 5-minute cadence for the queue runner. */
	public static function add_schedule( $schedules ) {
		if ( ! isset( $schedules['bbc_cm_five_min'] ) ) {
			$schedules['bbc_cm_five_min'] = array(
				'interval' => 5 * MINUTE_IN_SECONDS,
				'display'  => __( 'Every 5 minutes (Channel Manager)', 'boat-booking-core' ),
			);
		}
		return $schedules;
	}

	/** Idempotently schedule the events. Also called on activation. */
	public static function ensure_scheduled() {
		if ( ! wp_next_scheduled( self::TICK_HOOK ) ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, 'bbc_cm_five_min', self::TICK_HOOK );
		}
		if ( ! wp_next_scheduled( self::DAILY_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::DAILY_HOOK );
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::TICK_HOOK );
		wp_clear_scheduled_hook( self::DAILY_HOOK );
	}

	/**
	 * One cron tick: enqueue due feeds, then process a bounded batch.
	 */
	public static function tick() {
		// 1) Enqueue imports for connections whose cadence is due.
		foreach ( ConnectionRepository::due( 50 ) as $conn ) {
			JobRepository::enqueue( $conn->id, $conn->boat_id, 'import' );
		}

		// 2) Drain a batch.
		self::drain( self::BATCH );
	}

	/**
	 * Claim and run up to $limit queued jobs. Public so the admin "Sync all"
	 * action can give the queue a manual push.
	 *
	 * @return int Jobs processed.
	 */
	public static function drain( $limit ) {
		$worker = 'wp-' . getmypid() . '-' . wp_generate_password( 6, false, false );
		$jobs   = JobRepository::claim_batch( $limit, $worker );
		$done   = 0;

		foreach ( $jobs as $job ) {
			try {
				$result = self::run_job( $job );
				if ( is_wp_error( $result ) ) {
					JobRepository::fail( $job, $result->get_error_message() );
				} else {
					JobRepository::complete( $job->id );
				}
			} catch ( \Throwable $t ) {
				JobRepository::fail( $job, $t->getMessage() );
			}
			$done++;
		}
		return $done;
	}

	/** Dispatch a single job to its service. */
	private static function run_job( $job ) {
		switch ( $job->job_type ) {
			case 'import':
				return ImportService::run( (int) $job->connection_id );
			default:
				return new \WP_Error( 'bbc_cm_unknown_job', 'Unknown job type: ' . $job->job_type );
		}
	}

	/** Daily housekeeping. */
	public static function daily() {
		$retention = (int) Settings::get_global( 'log_retention_days', 90 );
		Logger::prune( $retention ?: 90 );
		JobRepository::purge_completed( 7 );
		self::sweep_stale_feeds();
	}

	/**
	 * Flag connections that have silently stopped updating (no successful pull
	 * within 2x cadence) as stale, raising a conflict the operator can see.
	 */
	private static function sweep_stale_feeds() {
		foreach ( ConnectionRepository::all( array( 'status' => 'active' ) ) as $conn ) {
			if ( ! $conn->is_import() || $conn->import_url === '' || ! $conn->last_success_at ) {
				continue;
			}
			$age = time() - strtotime( $conn->last_success_at . ' UTC' );
			if ( $age > ( 2 * $conn->interval_seconds() ) ) {
				ConflictRepository::record( array(
					'boat_id'       => $conn->boat_id,
					'connection_id' => $conn->id,
					'platform'      => $conn->platform,
					'type'          => ConflictRepository::TYPE_STALE,
					'severity'      => 'warning',
					'dedupe_key'    => sha1( 'stale|' . $conn->id ),
					'message'       => sprintf(
						/* translators: 1: platform, 2: hours. */
						__( '%1$s feed has not refreshed in %2$d hours.', 'boat-booking-core' ),
						\BoatBookingCore\ChannelManager\Sync\Providers\ProviderRegistry::platform_label( $conn->platform ),
						(int) round( $age / HOUR_IN_SECONDS )
					),
				) );
			}
		}
	}
}
