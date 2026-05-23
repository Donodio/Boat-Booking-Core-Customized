<?php
/**
 * Channel Manager — Imported-event repository.
 *
 * Writes parsed feed events into the existing `ocean_charter_external_blocks`
 * table — the *same* table the availability gate ({@see \BoatBookingCore\ChannelManager\Hooks::filter_is_available})
 * already consults. That's the whole double-booking-prevention story: an
 * imported event lands here as an active block and the front-end booking flow
 * immediately refuses those dates. No parallel availability store.
 *
 * Upserts are keyed on the unique (channel, external_uid) index and use a
 * content hash for incremental sync — unchanged events cost a single cheap
 * "last seen" touch.
 *
 * @package BoatBookingCore\ChannelManager\Sync
 */

namespace BoatBookingCore\ChannelManager\Sync;

use BoatBookingCore\ChannelManager\Activator;
use BoatBookingCore\ChannelManager\Sync\Dto\Connection;
use BoatBookingCore\ChannelManager\Sync\Ics\IcsEvent;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ImportedEventRepository {

	private static function table() {
		return Activator::table( Activator::TABLE_EXTERNAL_BLOCKS );
	}

	/**
	 * Insert or update one imported event.
	 *
	 * @param Connection $conn
	 * @param IcsEvent   $event
	 * @param string     $run_at  UTC 'Y-m-d H:i:s' marking this sync pass.
	 * @return array { id:int, created:bool, changed:bool, block_id:int }
	 */
	public static function upsert( Connection $conn, IcsEvent $event, $run_at ) {
		global $wpdb;
		$table   = self::table();
		$channel = $conn->platform;
		$hash    = $event->source_hash();
		$desired = $event->is_cancelled() ? 'cancelled' : 'active';

		$existing = $wpdb->get_row( $wpdb->prepare(
			"SELECT id, source_hash, status FROM $table WHERE channel = %s AND external_uid = %s LIMIT 1",
			$channel, $event->uid
		) );

		$payload = wp_json_encode( array(
			'summary'  => $event->summary,
			'all_day'  => $event->all_day,
			'floating' => $event->floating,
			'status'   => $event->status,
		) );

		if ( $existing ) {
			// Unchanged content + status → just record we still saw it.
			if ( $existing->source_hash === $hash && $existing->status === $desired ) {
				$wpdb->update( $table,
					array( 'last_seen_at' => $run_at, 'connection_id' => $conn->id ),
					array( 'id' => (int) $existing->id ),
					array( '%s', '%d' ), array( '%d' )
				);
				return array( 'id' => (int) $existing->id, 'created' => false, 'changed' => false, 'block_id' => (int) $existing->id );
			}

			$wpdb->update( $table, array(
				'boat_id'             => $conn->boat_id,
				'connection_id'       => $conn->id,
				'external_booking_id' => $event->external_booking_id,
				'start_utc'           => $event->start_sql(),
				'end_utc'             => $event->end_sql(),
				'summary'             => mb_substr( $event->summary, 0, 255 ),
				'status'              => $desired,
				'source_hash'         => $hash,
				'last_seen_at'        => $run_at,
				'payload'             => $payload,
				'updated_at'          => $run_at,
			), array( 'id' => (int) $existing->id ),
				array( '%d','%d','%s','%s','%s','%s','%s','%s','%s','%s','%s' ), array( '%d' )
			);
			return array( 'id' => (int) $existing->id, 'created' => false, 'changed' => true, 'block_id' => (int) $existing->id );
		}

		$wpdb->insert( $table, array(
			'boat_id'             => $conn->boat_id,
			'channel'             => $channel,
			'connection_id'       => $conn->id,
			'external_uid'        => $event->uid,
			'external_booking_id' => $event->external_booking_id,
			'start_utc'           => $event->start_sql(),
			'end_utc'             => $event->end_sql(),
			'summary'             => mb_substr( $event->summary, 0, 255 ),
			'block_type'          => 'booking',
			'status'              => $desired,
			'source_hash'         => $hash,
			'last_seen_at'        => $run_at,
			'payload'             => $payload,
			'created_at'          => $run_at,
			'updated_at'          => $run_at,
		), array( '%d','%s','%d','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s' ) );

		$id = (int) $wpdb->insert_id;
		return array( 'id' => $id, 'created' => true, 'changed' => true, 'block_id' => $id );
	}

	/**
	 * Cancel any active blocks for this connection that were NOT seen in the
	 * current feed pass — i.e. the reservation was removed upstream. Keyed on
	 * last_seen_at so we don't touch rows just written.
	 *
	 * @return int Rows cancelled.
	 */
	public static function cancel_unseen( $connection_id, $run_at ) {
		global $wpdb;
		$table = self::table();
		return (int) $wpdb->query( $wpdb->prepare(
			"UPDATE $table SET status='cancelled', updated_at=%s
			 WHERE connection_id = %d AND status='active' AND ( last_seen_at IS NULL OR last_seen_at < %s )",
			$run_at, (int) $connection_id, $run_at
		) );
	}

	/** Active blocks for a boat (used by conflict detection + calendar). */
	public static function active_for_boat( $boat_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare(
			'SELECT * FROM ' . self::table() . " WHERE boat_id = %d AND status='active' ORDER BY start_utc ASC",
			(int) $boat_id
		) ) ?: array();
	}

	/** Active blocks for one connection. */
	public static function active_for_connection( $connection_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare(
			'SELECT * FROM ' . self::table() . " WHERE connection_id = %d AND status='active' ORDER BY start_utc ASC",
			(int) $connection_id
		) ) ?: array();
	}

	/** Remove every block belonging to a connection (on disconnect). */
	public static function delete_for_connection( $connection_id ) {
		global $wpdb;
		return $wpdb->delete( self::table(), array( 'connection_id' => (int) $connection_id ), array( '%d' ) );
	}

	/** Count of active imported blocks across all channels. */
	public static function count_active() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() . " WHERE status='active'" );
	}
}
