<?php
/**
 * Channel Manager — Conflict detector.
 *
 * Extends the booking engine's awareness to external sources. After every
 * import it cross-references a boat's imported blocks against:
 *   - local reservations  → overlap (critical: a real double booking)
 *   - blocks from other platforms → overlap (warning)
 *   - floating-time imports → timezone ambiguity (info)
 *   - identical events on two connections → duplicate (info)
 *
 * Findings land in `ocean_charter_sync_conflicts`. Cleared problems
 * auto-resolve on the next pass via {@see ConflictRepository::resolve_missing}.
 *
 * @package BoatBookingCore\ChannelManager\Sync
 */

namespace BoatBookingCore\ChannelManager\Sync;

use BoatBookingCore\ChannelManager\Sync\Providers\ProviderRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ConflictDetector {

	/** Local booking statuses that occupy the calendar. */
	const OCCUPYING = array( 'confirmed', 'completed', 'pending', 'pending_payment', 'pending_approval' );

	/**
	 * Run detection for one boat and reconcile the open-conflict set.
	 *
	 * @param int $boat_id
	 * @return array { overlap:int, duplicate:int, timezone:int }
	 */
	public static function detect_for_boat( $boat_id ) {
		$boat_id = (int) $boat_id;
		$blocks  = ImportedEventRepository::active_for_boat( $boat_id );
		$local   = self::local_bookings_utc( $boat_id );

		$active_keys = array();
		$counts      = array( 'overlap' => 0, 'duplicate' => 0, 'timezone' => 0 );

		foreach ( $blocks as $block ) {
			$b_start = $block->start_utc;
			$b_end   = $block->end_utc;
			$payload = $block->payload ? (array) json_decode( $block->payload, true ) : array();

			// 1) External ↔ local double booking (critical).
			foreach ( $local as $lb ) {
				if ( self::overlaps( $b_start, $b_end, $lb['start'], $lb['end'] ) ) {
					$key = sha1( 'overlap|' . $boat_id . '|' . $block->id . '|' . $lb['id'] );
					$active_keys[] = $key;
					$counts['overlap']++;
					ConflictRepository::record( array(
						'boat_id'           => $boat_id,
						'connection_id'     => (int) $block->connection_id,
						'platform'          => $block->channel,
						'type'              => ConflictRepository::TYPE_OVERLAP,
						'severity'          => 'critical',
						'dedupe_key'        => $key,
						'external_uid'      => $block->external_uid,
						'local_booking_id'  => $lb['id'],
						'external_block_id' => (int) $block->id,
						'start_utc'         => $b_start,
						'end_utc'           => $b_end,
						'message'           => sprintf(
							/* translators: 1: platform label, 2: local booking ref/id. */
							__( 'Imported %1$s reservation overlaps direct booking %2$s on the same boat.', 'boat-booking-core' ),
							ProviderRegistry::platform_label( $block->channel ),
							$lb['ref'] !== '' ? $lb['ref'] : ( '#' . $lb['id'] )
						),
						'details'           => array( 'external' => array( $b_start, $b_end ), 'local' => array( $lb['start'], $lb['end'] ) ),
					) );
				}
			}

			// 3) Timezone ambiguity (info) — floating import time.
			if ( ! empty( $payload['floating'] ) ) {
				$key = sha1( 'timezone|' . $boat_id . '|' . $block->id );
				$active_keys[] = $key;
				$counts['timezone']++;
				ConflictRepository::record( array(
					'boat_id'           => $boat_id,
					'connection_id'     => (int) $block->connection_id,
					'platform'          => $block->channel,
					'type'              => ConflictRepository::TYPE_TIMEZONE,
					'severity'          => 'info',
					'dedupe_key'        => $key,
					'external_uid'      => $block->external_uid,
					'external_block_id' => (int) $block->id,
					'start_utc'         => $b_start,
					'end_utc'           => $b_end,
					'message'           => sprintf(
						/* translators: %s: platform label. */
						__( '%s sent an event without a timezone; interpreted using the connection default — verify the check-in boundary.', 'boat-booking-core' ),
						ProviderRegistry::platform_label( $block->channel )
					),
				) );
			}
		}

		// 2 & 4) Cross-platform overlaps + duplicates between imported blocks.
		$n = count( $blocks );
		for ( $i = 0; $i < $n; $i++ ) {
			for ( $j = $i + 1; $j < $n; $j++ ) {
				$a = $blocks[ $i ];
				$b = $blocks[ $j ];
				if ( ! self::overlaps( $a->start_utc, $a->end_utc, $b->start_utc, $b->end_utc ) ) {
					continue;
				}
				$same_range = ( $a->start_utc === $b->start_utc && $a->end_utc === $b->end_utc );
				$type       = $same_range ? ConflictRepository::TYPE_DUPLICATE : ConflictRepository::TYPE_OVERLAP;
				$severity   = $same_range ? 'info' : 'warning';
				$key        = sha1( $type . '|' . $boat_id . '|' . min( $a->id, $b->id ) . '|' . max( $a->id, $b->id ) );
				$active_keys[] = $key;
				$counts[ $same_range ? 'duplicate' : 'overlap' ]++;

				ConflictRepository::record( array(
					'boat_id'           => $boat_id,
					'connection_id'     => (int) $a->connection_id,
					'platform'          => $a->channel,
					'type'              => $type,
					'severity'          => $severity,
					'dedupe_key'        => $key,
					'external_block_id' => (int) $a->id,
					'start_utc'         => $a->start_utc,
					'end_utc'           => $a->end_utc,
					'message'           => $same_range
						? sprintf(
							/* translators: 1,2: platform labels. */
							__( 'The same dates appear on both %1$s and %2$s — likely the same reservation seen twice.', 'boat-booking-core' ),
							ProviderRegistry::platform_label( $a->channel ),
							ProviderRegistry::platform_label( $b->channel )
						)
						: sprintf(
							/* translators: 1,2: platform labels. */
							__( '%1$s and %2$s both block overlapping dates on this boat.', 'boat-booking-core' ),
							ProviderRegistry::platform_label( $a->channel ),
							ProviderRegistry::platform_label( $b->channel )
						),
				) );
			}
		}

		// Auto-resolve anything that detector owns but no longer applies.
		ConflictRepository::resolve_missing(
			$boat_id,
			array_values( array_unique( $active_keys ) ),
			array( ConflictRepository::TYPE_OVERLAP, ConflictRepository::TYPE_DUPLICATE, ConflictRepository::TYPE_TIMEZONE )
		);

		return $counts;
	}

	/** Half-open overlap test on 'Y-m-d H:i:s' UTC strings. */
	private static function overlaps( $a_start, $a_end, $b_start, $b_end ) {
		return ( $a_start < $b_end ) && ( $a_end > $b_start );
	}

	/**
	 * Occupying local bookings for a boat, normalised to UTC for comparison
	 * against imported (UTC) blocks.
	 *
	 * @return array[] each { id, ref, start, end }
	 */
	private static function local_bookings_utc( $boat_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';

		$placeholders = implode( ',', array_fill( 0, count( self::OCCUPYING ), '%s' ) );
		$params       = array_merge( array( (int) $boat_id ), self::OCCUPYING );

		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT id, booking_reference, start_date, end_date FROM $table
			 WHERE boat_id = %d AND status IN ($placeholders)",
			$params
		) );

		$tz  = wp_timezone();
		$utc = new \DateTimeZone( 'UTC' );
		$out = array();
		foreach ( (array) $rows as $r ) {
			try {
				$s = new \DateTime( $r->start_date, $tz );
				$e = new \DateTime( $r->end_date, $tz );
				$s->setTimezone( $utc );
				$e->setTimezone( $utc );
				$out[] = array(
					'id'    => (int) $r->id,
					'ref'   => (string) $r->booking_reference,
					'start' => $s->format( 'Y-m-d H:i:s' ),
					'end'   => $e->format( 'Y-m-d H:i:s' ),
				);
			} catch ( \Exception $ex ) {
				continue;
			}
		}
		return $out;
	}
}
