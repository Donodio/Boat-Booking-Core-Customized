<?php
/**
 * Channel Manager — Import service.
 *
 * Orchestrates one import run for a connection: provider pull → incremental
 * upsert into the availability store → cancellation of vanished events →
 * conflict detection → health + audit logging. Pure orchestration; every step
 * lives in its own collaborator so this stays readable.
 *
 * @package BoatBookingCore\ChannelManager\Sync
 */

namespace BoatBookingCore\ChannelManager\Sync;

use BoatBookingCore\ChannelManager\Logger;
use BoatBookingCore\ChannelManager\Sync\Dto\Connection;
use BoatBookingCore\ChannelManager\Sync\Providers\ProviderRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ImportService {

	/**
	 * Run an import for a connection id or Connection object.
	 *
	 * @param int|Connection $connection
	 * @return array|\WP_Error { imported:int, updated:int, removed:int, not_modified:bool }
	 */
	public static function run( $connection ) {
		$conn = $connection instanceof Connection ? $connection : ConnectionRepository::find( (int) $connection );
		if ( ! $conn ) {
			return new \WP_Error( 'bbc_cm_no_connection', __( 'Connection not found.', 'boat-booking-core' ) );
		}
		if ( ! $conn->is_import() ) {
			return new \WP_Error( 'bbc_cm_not_import', __( 'This connection is export-only.', 'boat-booking-core' ) );
		}

		$provider = ProviderRegistry::provider_for_platform( $conn->platform );
		if ( ! $provider || ! $provider->supports( 'import' ) ) {
			return new \WP_Error( 'bbc_cm_no_provider', __( 'No import provider is available for this platform.', 'boat-booking-core' ) );
		}

		$started = microtime( true );
		$result  = $provider->import( $conn );

		if ( is_wp_error( $result ) ) {
			return self::handle_failure( $conn, $result, $started );
		}

		// Unchanged feed — cheap success.
		if ( ! empty( $result['not_modified'] ) ) {
			ConnectionRepository::record_run( $conn->id, array(
				'success'         => true,
				'etag'            => $result['etag'],
				'last_modified'   => $result['last_modified'],
				'content_hash'    => $result['content_hash'],
				'events_imported' => $conn->events_imported,
			) );
			Logger::log( array(
				'channel'     => $conn->platform,
				'direction'   => Logger::DIRECTION_INBOUND,
				'event'       => 'feed.pull',
				'boat_id'     => $conn->boat_id,
				'status'      => Logger::STATUS_SUCCESS,
				'duration_ms' => (int) round( ( microtime( true ) - $started ) * 1000 ),
				'response_payload' => array( 'not_modified' => true ),
			) );
			return array( 'imported' => 0, 'updated' => 0, 'removed' => 0, 'not_modified' => true );
		}

		// Apply events.
		$run_at  = current_time( 'mysql', true );
		$events  = $result['events'];
		$created = 0;
		$changed = 0;

		foreach ( $events as $event ) {
			$res = ImportedEventRepository::upsert( $conn, $event, $run_at );
			if ( $res['created'] ) {
				$created++;
			} elseif ( $res['changed'] ) {
				$changed++;
			}
		}

		$removed = ImportedEventRepository::cancel_unseen( $conn->id, $run_at );

		ConnectionRepository::record_run( $conn->id, array(
			'success'         => true,
			'etag'            => $result['etag'],
			'last_modified'   => $result['last_modified'],
			'content_hash'    => $result['content_hash'],
			'events_imported' => count( $events ),
		) );

		// Now that availability reflects the feed, re-check for conflicts.
		$conflicts = ConflictDetector::detect_for_boat( $conn->boat_id );

		Logger::log( array(
			'channel'     => $conn->platform,
			'direction'   => Logger::DIRECTION_INBOUND,
			'event'       => 'feed.pull',
			'boat_id'     => $conn->boat_id,
			'status'      => Logger::STATUS_SUCCESS,
			'duration_ms' => (int) round( ( microtime( true ) - $started ) * 1000 ),
			'response_payload' => array(
				'parsed'    => count( $events ),
				'new'       => $created,
				'updated'   => $changed,
				'removed'   => $removed,
				'conflicts' => $conflicts,
			),
		) );

		/**
		 * Fires after a successful import so other subsystems (notifications,
		 * caches) can react.
		 */
		do_action( 'bbc_cm_import_complete', $conn, array( 'new' => $created, 'updated' => $changed, 'removed' => $removed ) );

		return array( 'imported' => $created, 'updated' => $changed, 'removed' => $removed, 'not_modified' => false );
	}

	/**
	 * Persist a failed run, raise a stale-feed conflict when appropriate, and
	 * log it.
	 *
	 * @return \WP_Error
	 */
	private static function handle_failure( Connection $conn, \WP_Error $error, $started ) {
		// Is the feed now stale (no success within 2x its cadence)?
		$stale = self::is_stale( $conn );

		ConnectionRepository::record_run( $conn->id, array(
			'success' => false,
			'stale'   => $stale,
			'error'   => $error->get_error_message(),
		) );

		Logger::failure( $conn->platform, 'feed.pull', $error->get_error_message(), array(
			'direction'   => Logger::DIRECTION_INBOUND,
			'boat_id'     => $conn->boat_id,
			'duration_ms' => (int) round( ( microtime( true ) - $started ) * 1000 ),
		) );

		// Surface a conflict the operator can act on.
		$invalid = in_array( $error->get_error_code(), array( 'bbc_cm_not_ics', 'bbc_cm_blocked_ip', 'bbc_cm_bad_url', 'bbc_cm_bad_scheme' ), true );
		ConflictRepository::record( array(
			'boat_id'       => $conn->boat_id,
			'connection_id' => $conn->id,
			'platform'      => $conn->platform,
			'type'          => $invalid ? ConflictRepository::TYPE_INVALID : ( $stale ? ConflictRepository::TYPE_STALE : ConflictRepository::TYPE_IMPORT ),
			'severity'      => $stale || $invalid ? 'warning' : 'info',
			'dedupe_key'    => sha1( 'feedfail|' . $conn->id ),
			'message'       => sprintf(
				/* translators: 1: platform label, 2: error message. */
				__( '%1$s feed import failed: %2$s', 'boat-booking-core' ),
				ProviderRegistry::platform_label( $conn->platform ),
				$error->get_error_message()
			),
			'details'       => array( 'code' => $error->get_error_code() ),
		) );

		return $error;
	}

	/** True when the feed hasn't succeeded within twice its polling cadence. */
	private static function is_stale( Connection $conn ) {
		if ( ! $conn->last_success_at ) {
			// Never succeeded and has been failing — treat repeated failure as stale.
			return $conn->consecutive_failures >= 3;
		}
		$last = strtotime( $conn->last_success_at . ' UTC' );
		return ( time() - $last ) > ( 2 * $conn->interval_seconds() );
	}
}
