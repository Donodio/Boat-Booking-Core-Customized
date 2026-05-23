<?php
/**
 * Channel Manager — Sync job queue repository.
 *
 * `ocean_charter_sync_jobs` is a lightweight, queue-compatible work table.
 * WP-Cron drains it today; the same enqueue/claim/complete/fail contract maps
 * cleanly onto Action Scheduler or an external queue later without touching the
 * services that enqueue work.
 *
 * Claiming uses an optimistic lock (conditional UPDATE) so concurrent cron
 * runners can't process the same job twice.
 *
 * @package BoatBookingCore\ChannelManager\Sync
 */

namespace BoatBookingCore\ChannelManager\Sync;

use BoatBookingCore\ChannelManager\Activator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JobRepository {

	const STATUS_QUEUED    = 'queued';
	const STATUS_RUNNING   = 'running';
	const STATUS_COMPLETED = 'completed';
	const STATUS_FAILED    = 'failed';

	/** How long a claimed job may run before its lock is considered stale. */
	const LOCK_TTL = 300; // 5 min

	private static function table() {
		return Activator::table( Activator::TABLE_SYNC_JOBS );
	}

	/**
	 * Enqueue a job, collapsing duplicates: if an identical job for the same
	 * connection + type is already queued, return it instead of stacking.
	 *
	 * @return int Job id.
	 */
	public static function enqueue( $connection_id, $boat_id, $job_type = 'import', $run_after = null, $priority = 10 ) {
		global $wpdb;
		$table = self::table();
		$now   = current_time( 'mysql', true );

		$dupe = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM $table WHERE connection_id = %d AND job_type = %s AND status = %s LIMIT 1",
			(int) $connection_id, $job_type, self::STATUS_QUEUED
		) );
		if ( $dupe ) {
			return $dupe;
		}

		$wpdb->insert( $table, array(
			'connection_id' => (int) $connection_id,
			'boat_id'       => (int) $boat_id,
			'job_type'      => substr( (string) $job_type, 0, 32 ),
			'status'        => self::STATUS_QUEUED,
			'priority'      => (int) $priority,
			'attempts'      => 0,
			'max_attempts'  => 5,
			'run_after'     => $run_after ?: $now,
			'created_at'    => $now,
			'updated_at'    => $now,
		), array( '%d','%d','%s','%s','%d','%d','%d','%s','%s','%s' ) );

		return (int) $wpdb->insert_id;
	}

	/**
	 * Claim a batch of runnable jobs for this worker. Returns the locked rows.
	 *
	 * @param int    $limit
	 * @param string $worker Unique worker id (for lock attribution).
	 * @return object[]
	 */
	public static function claim_batch( $limit, $worker ) {
		global $wpdb;
		$table = self::table();
		$now   = current_time( 'mysql', true );

		self::release_stale_locks();

		$candidates = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM $table
			 WHERE status = %s AND run_after <= %s
			 ORDER BY priority ASC, id ASC
			 LIMIT %d",
			self::STATUS_QUEUED, $now, max( 1, (int) $limit )
		) );

		$claimed     = array();
		$locked_until = gmdate( 'Y-m-d H:i:s', time() + self::LOCK_TTL );
		foreach ( (array) $candidates as $job ) {
			// Optimistic claim: only succeeds if still queued.
			$ok = $wpdb->update( $table,
				array(
					'status'       => self::STATUS_RUNNING,
					'locked_until' => $locked_until,
					'locked_by'    => substr( (string) $worker, 0, 191 ),
					'attempts'     => (int) $job->attempts + 1,
					'updated_at'   => $now,
				),
				array( 'id' => (int) $job->id, 'status' => self::STATUS_QUEUED ),
				array( '%s','%s','%s','%d','%s' ),
				array( '%d','%s' )
			);
			if ( $ok ) {
				$job->status   = self::STATUS_RUNNING;
				$job->attempts = (int) $job->attempts + 1;
				$claimed[]     = $job;
			}
		}
		return $claimed;
	}

	public static function complete( $id ) {
		global $wpdb;
		$now = current_time( 'mysql', true );
		return $wpdb->update( self::table(),
			array( 'status' => self::STATUS_COMPLETED, 'completed_at' => $now, 'updated_at' => $now, 'locked_until' => null, 'locked_by' => '' ),
			array( 'id' => (int) $id ),
			array( '%s','%s','%s','%s','%s' ), array( '%d' )
		);
	}

	/**
	 * Mark a job failed. If attempts remain, requeue with backoff; otherwise
	 * leave it failed for inspection.
	 */
	public static function fail( $job, $error ) {
		global $wpdb;
		$now      = current_time( 'mysql', true );
		$attempts = (int) $job->attempts;
		$max      = (int) $job->max_attempts;

		if ( $attempts < $max ) {
			$backoff   = min( 60 * pow( 2, $attempts ), HOUR_IN_SECONDS );
			$run_after = gmdate( 'Y-m-d H:i:s', time() + $backoff );
			return $wpdb->update( self::table(),
				array( 'status' => self::STATUS_QUEUED, 'run_after' => $run_after, 'last_error' => substr( (string) $error, 0, 1000 ), 'updated_at' => $now, 'locked_until' => null, 'locked_by' => '' ),
				array( 'id' => (int) $job->id ),
				array( '%s','%s','%s','%s','%s','%s' ), array( '%d' )
			);
		}

		return $wpdb->update( self::table(),
			array( 'status' => self::STATUS_FAILED, 'last_error' => substr( (string) $error, 0, 1000 ), 'updated_at' => $now, 'locked_until' => null, 'locked_by' => '' ),
			array( 'id' => (int) $job->id ),
			array( '%s','%s','%s','%s','%s' ), array( '%d' )
		);
	}

	/** Return jobs whose lock expired to the queue (crashed worker recovery). */
	public static function release_stale_locks() {
		global $wpdb;
		$now = current_time( 'mysql', true );
		return $wpdb->query( $wpdb->prepare(
			'UPDATE ' . self::table() . " SET status=%s, locked_until=NULL, locked_by=''
			 WHERE status=%s AND locked_until IS NOT NULL AND locked_until < %s",
			self::STATUS_QUEUED, self::STATUS_RUNNING, $now
		) );
	}

	public static function count_pending() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() . " WHERE status IN ('queued','running')" );
	}

	/** Daily housekeeping: drop completed jobs older than $days. */
	public static function purge_completed( $days = 7 ) {
		global $wpdb;
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( max( 1, (int) $days ) * DAY_IN_SECONDS ) );
		return $wpdb->query( $wpdb->prepare(
			'DELETE FROM ' . self::table() . " WHERE status=%s AND completed_at < %s",
			self::STATUS_COMPLETED, $cutoff
		) );
	}
}
