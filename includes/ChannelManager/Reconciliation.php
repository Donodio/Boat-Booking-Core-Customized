<?php
/**
 * Channel Manager — Reconciliation engine.
 *
 * Daily full pull from every active channel. Compares the channel calendar
 * with our `external_blocks` table and the local bookings table; reconciles
 * drift (delete stale blocks, insert missing ones). Also exposes
 * `pull_one()` so admin "Reconcile Calendar" buttons can run a single boat
 * on demand.
 *
 * Bookings created from inbound webhooks go through `import_external_block`
 * which can optionally promote a "booking" block into a real `bbc_bookings`
 * row (controlled by setting `auto_create_bookings`).
 *
 * @package BoatBookingCore\ChannelManager
 */

namespace BoatBookingCore\ChannelManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Reconciliation {

	/** Full reconciliation pass — every channel × every active boat. */
	public static function run() {
		if ( ! FeatureGate::is_active() ) {
			return;
		}
		foreach ( ChannelRegistry::all() as $channel ) {
			$rows = Settings::get_active_boats( $channel->slug() );
			foreach ( $rows as $row ) {
				self::pull_one( $channel->slug(), (int) $row->boat_id );
			}
		}
		Logger::log( array(
			'channel' => 'all',
			'event'   => 'reconcile.full_complete',
			'status'  => Logger::STATUS_SUCCESS,
		) );
	}

	/**
	 * Reconcile one boat against one channel. Returns the count of changes
	 * applied (inserted/updated/deleted blocks).
	 */
	public static function pull_one( $channel_slug, $boat_id ) {
		$channel = ChannelRegistry::get( $channel_slug );
		if ( ! $channel ) {
			return 0;
		}
		if ( CircuitBreaker::is_open( $boat_id, $channel_slug ) ) {
			return 0;
		}

		$start = current_time( 'mysql', true );
		$end   = gmdate( 'Y-m-d H:i:s', strtotime( '+13 months' ) );

		$remote = $channel->get_calendar( $boat_id, $start, $end );
		if ( is_wp_error( $remote ) ) {
			CircuitBreaker::record_failure( $boat_id, $channel_slug, $remote->get_error_message() );
			return 0;
		}

		$changes = self::sync_blocks( $boat_id, $channel_slug, $remote );

		CircuitBreaker::record_success( $boat_id, $channel_slug );

		Logger::log( array(
			'channel'         => $channel_slug,
			'event'           => 'reconcile.pull_one',
			'boat_id'         => (int) $boat_id,
			'status'          => Logger::STATUS_SUCCESS,
			'request_payload' => array( 'remote_count' => count( $remote ), 'changes' => $changes ),
		) );

		// If `auto_create_bookings` is on, promote channel bookings into local rows.
		if ( Settings::get_global( 'auto_create_bookings', '1' ) ) {
			foreach ( $remote as $r ) {
				if ( isset( $r['block_type'] ) && $r['block_type'] === 'booking' ) {
					self::maybe_create_local_booking( $channel_slug, $boat_id, $r );
				}
			}
		}

		// Invalidate the booking-engine blocked-dates cache so the front-end
		// picks up new conflicts immediately.
		if ( class_exists( '\\BoatBookingCore\\Models\\BookingEngine' ) ) {
			\BoatBookingCore\Models\BookingEngine::invalidate_blocked_dates_cache( $boat_id );
		}

		return $changes;
	}

	/**
	 * Persist a single inbound block into `external_blocks`. Idempotent via
	 * the unique (channel, external_uid) key.
	 */
	public static function import_external_block( $boat_id, $channel_slug, array $block ) {
		global $wpdb;
		$table = Activator::table( Activator::TABLE_EXTERNAL_BLOCKS );

		if ( empty( $block['external_uid'] ) || empty( $block['start_utc'] ) || empty( $block['end_utc'] ) ) {
			return false;
		}

		$existing = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM $table WHERE channel = %s AND external_uid = %s LIMIT 1",
			$channel_slug, $block['external_uid']
		) );

		$now  = current_time( 'mysql', true );
		$data = array(
			'boat_id'             => (int) $boat_id,
			'channel'             => $channel_slug,
			'external_uid'        => (string) $block['external_uid'],
			'external_booking_id' => isset( $block['external_booking_id'] ) ? (string) $block['external_booking_id'] : '',
			'start_utc'           => (string) $block['start_utc'],
			'end_utc'             => (string) $block['end_utc'],
			'block_type'          => isset( $block['block_type'] ) ? (string) $block['block_type'] : 'booking',
			'status'              => isset( $block['status'] ) ? (string) $block['status'] : 'active',
			'payload'             => isset( $block['payload'] ) ? wp_json_encode( $block['payload'] ) : null,
			'updated_at'          => $now,
		);
		$format = array( '%d','%s','%s','%s','%s','%s','%s','%s','%s','%s' );

		if ( $existing ) {
			$wpdb->update( $table, $data, array( 'id' => (int) $existing ), $format, array( '%d' ) );
			return (int) $existing;
		}

		$data['created_at'] = $now;
		$format[]           = '%s';
		$wpdb->insert( $table, $data, $format );
		return (int) $wpdb->insert_id;
	}

	/** Cancellation webhook: mark an external block cancelled (do not delete). */
	public static function cancel_external_block( $channel_slug, $external_uid ) {
		global $wpdb;
		$table = Activator::table( Activator::TABLE_EXTERNAL_BLOCKS );
		return $wpdb->update(
			$table,
			array( 'status' => 'cancelled', 'updated_at' => current_time( 'mysql', true ) ),
			array( 'channel' => $channel_slug, 'external_uid' => (string) $external_uid ),
			array( '%s', '%s' ),
			array( '%s', '%s' )
		);
	}

	/* ---------------------------------------------------------------- */
	/* Internals                                                        */
	/* ---------------------------------------------------------------- */

	/**
	 * Replace the active blocks for (boat,channel) with the snapshot we just
	 * pulled. Blocks present locally but absent remotely are marked
	 * `cancelled` rather than hard-deleted — preserves audit history.
	 */
	private static function sync_blocks( $boat_id, $channel_slug, array $remote ) {
		global $wpdb;
		$table = Activator::table( Activator::TABLE_EXTERNAL_BLOCKS );

		$remote_uids = array();
		$changes     = array( 'inserted' => 0, 'updated' => 0, 'cancelled' => 0 );

		foreach ( $remote as $block ) {
			if ( empty( $block['external_uid'] ) ) { continue; }
			$remote_uids[] = $block['external_uid'];

			$id_before = $wpdb->get_var( $wpdb->prepare(
				"SELECT id FROM $table WHERE channel = %s AND external_uid = %s LIMIT 1",
				$channel_slug, $block['external_uid']
			) );

			self::import_external_block( $boat_id, $channel_slug, $block );

			if ( $id_before ) {
				$changes['updated']++;
			} else {
				$changes['inserted']++;
			}
		}

		// Cancel rows no longer in the remote snapshot.
		if ( ! empty( $remote_uids ) ) {
			$placeholders = implode( ',', array_fill( 0, count( $remote_uids ), '%s' ) );
			$params       = array_merge( array( $channel_slug, (int) $boat_id ), $remote_uids );
			$sql          = "UPDATE $table SET status = 'cancelled', updated_at = %s
			                 WHERE channel = %s AND boat_id = %d AND status = 'active'
			                 AND external_uid NOT IN ($placeholders)";
			$args = array_merge( array( current_time( 'mysql', true ) ), $params );
			$rows = $wpdb->query( $wpdb->prepare( $sql, $args ) );
			$changes['cancelled'] = (int) $rows;
		} else {
			$rows = $wpdb->query( $wpdb->prepare(
				"UPDATE $table SET status='cancelled', updated_at=%s WHERE channel=%s AND boat_id=%d AND status='active'",
				current_time( 'mysql', true ), $channel_slug, (int) $boat_id
			) );
			$changes['cancelled'] = (int) $rows;
		}

		return $changes;
	}

	/**
	 * When a channel booking is pulled and `auto_create_bookings` is on,
	 * mirror it into the `bbc_bookings` table as a confirmed booking so
	 * everything is queryable from the existing admin dashboard.
	 */
	private static function maybe_create_local_booking( $channel_slug, $boat_id, array $block ) {
		if ( empty( $block['external_booking_id'] ) ) {
			return;
		}
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';

		$exists = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM $table WHERE transaction_id = %s",
			$channel_slug . ':' . $block['external_booking_id']
		) );
		if ( $exists ) {
			return;
		}

		$payload = isset( $block['payload'] ) ? $block['payload'] : array();
		$ref     = 'EXT-' . strtoupper( substr( md5( $channel_slug . $block['external_booking_id'] ), 0, 8 ) );

		// Convert UTC datetimes to site timezone for the existing bookings table.
		$start_local = self::utc_to_site( $block['start_utc'] );
		$end_local   = self::utc_to_site( $block['end_utc'] );

		$wpdb->insert( $table, array(
			'boat_id'           => (int) $boat_id,
			'item_type'         => 'boat',
			'item_id'           => 0,
			'user_id'           => 0,
			'guest_email'       => isset( $payload['guest']['email'] ) ? sanitize_email( $payload['guest']['email'] ) : '',
			'guest_name'        => isset( $payload['guest']['name'] )  ? sanitize_text_field( $payload['guest']['name'] )  : sprintf( '%s guest', $channel_slug ),
			'guest_phone'       => isset( $payload['guest']['phone'] ) ? sanitize_text_field( $payload['guest']['phone'] ) : '',
			'start_date'        => $start_local,
			'end_date'          => $end_local,
			'status'            => 'confirmed',
			'payment_status'    => 'external',
			'total_price'       => isset( $payload['total'] ) ? (float) $payload['total'] : 0,
			'transaction_id'    => $channel_slug . ':' . $block['external_booking_id'],
			'booking_reference' => $ref,
			'notes'             => sprintf( 'Imported from %s', $channel_slug ),
			'created_at'        => current_time( 'mysql', true ),
			'updated_at'        => current_time( 'mysql', true ),
		), array( '%d','%s','%d','%d','%s','%s','%s','%s','%s','%s','%s','%f','%s','%s','%s','%s','%s' ) );

		$new_id = (int) $wpdb->insert_id;
		if ( $new_id ) {
			do_action( 'bbc_cm_external_booking_imported', $new_id, $channel_slug, $block );
			// Push the freshly-imported booking to Captain Hub.
			SyncQueue::enqueue_hub_event( $new_id, 'booking.imported' );
		}
	}

	private static function utc_to_site( $utc_datetime ) {
		try {
			$dt = new \DateTime( $utc_datetime, new \DateTimeZone( 'UTC' ) );
			$dt->setTimezone( wp_timezone() );
			return $dt->format( 'Y-m-d H:i:s' );
		} catch ( \Exception $e ) {
			return $utc_datetime;
		}
	}
}
