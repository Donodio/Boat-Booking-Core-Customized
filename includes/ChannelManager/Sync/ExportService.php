<?php
/**
 * Channel Manager — Export service.
 *
 * Turns existing booking data into a published ICS feed — without duplicating
 * any reservation logic. It reads the canonical `bbc_bookings` and
 * `bbc_availability` tables, converts to UTC, and serialises via the ICS
 * generator. Output is cached per token so a marketplace polling every few
 * minutes costs almost nothing.
 *
 * Privacy: by default the feed exposes only busy blocks ("Unavailable"); the
 * operator can opt into including guest names via global settings.
 *
 * @package BoatBookingCore\ChannelManager\Sync
 */

namespace BoatBookingCore\ChannelManager\Sync;

use BoatBookingCore\ChannelManager\Settings;
use BoatBookingCore\ChannelManager\Sync\Dto\Connection;
use BoatBookingCore\ChannelManager\Sync\Ics\IcsEvent;
use BoatBookingCore\ChannelManager\Sync\Providers\ProviderRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ExportService {

	const CACHE_PREFIX = 'bbc_cm_feed_';

	/** Local statuses that should appear as busy in the exported feed. */
	const EXPORTED = array( 'confirmed', 'completed', 'pending_payment' );

	/**
	 * Render the ICS document for an export connection (by token).
	 *
	 * @param Connection $conn
	 * @return string ICS document.
	 */
	public static function render_for_connection( Connection $conn ) {
		$ttl = (int) Settings::get_global( 'feed_cache_ttl', 300 );
		$key = self::CACHE_PREFIX . md5( $conn->export_token . '|' . $conn->boat_id );

		if ( $ttl > 0 ) {
			$cached = get_transient( $key );
			if ( is_string( $cached ) && $cached !== '' ) {
				return $cached;
			}
		}

		$ics = self::build( $conn->boat_id );

		if ( $ttl > 0 ) {
			set_transient( $key, $ics, $ttl );
		}
		return $ics;
	}

	/**
	 * Build the ICS document for a boat from canonical booking data.
	 *
	 * @param int $boat_id
	 * @return string
	 */
	public static function build( $boat_id ) {
		$boat_id    = (int) $boat_id;
		$privacy    = ! empty( Settings::get_global( 'feed_privacy', 1 ) );
		$inc_holds  = ! empty( Settings::get_global( 'feed_include_pending', 0 ) );
		$tz         = wp_timezone();
		$utc        = new \DateTimeZone( 'UTC' );
		$domain     = wp_parse_url( home_url(), PHP_URL_HOST ) ?: 'boatbookingcore';
		$events     = array();

		$statuses = self::EXPORTED;
		if ( $inc_holds ) {
			$statuses = array_merge( $statuses, array( 'pending', 'pending_approval' ) );
		}

		// 1) Reservations.
		global $wpdb;
		$bookings_table = $wpdb->prefix . 'bbc_bookings';
		$placeholders   = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
		$rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT id, booking_reference, guest_name, start_date, end_date, status
			 FROM $bookings_table WHERE boat_id = %d AND status IN ($placeholders)",
			array_merge( array( $boat_id ), $statuses )
		) );

		foreach ( (array) $rows as $r ) {
			$ev = self::to_event(
				$r->start_date, $r->end_date, $tz, $utc,
				$privacy ? __( 'Unavailable', 'boat-booking-core' ) : trim( $r->guest_name . ' (' . $r->booking_reference . ')' ),
				'bbc-booking-' . $r->id . '@' . $domain,
				$r->status === 'completed' ? 'CONFIRMED' : 'CONFIRMED'
			);
			if ( $ev ) {
				$events[] = $ev;
			}
		}

		// 2) Manual availability blocks (owner-side maintenance, etc.).
		$avail_table = $wpdb->prefix . 'bbc_availability';
		$blocks = $wpdb->get_results( $wpdb->prepare(
			"SELECT id, start_date, end_date, reason FROM $avail_table WHERE boat_id = %d AND type = 'manual'",
			$boat_id
		) );
		foreach ( (array) $blocks as $b ) {
			$ev = self::to_event(
				$b->start_date, $b->end_date, $tz, $utc,
				$privacy || $b->reason === '' ? __( 'Unavailable', 'boat-booking-core' ) : $b->reason,
				'bbc-block-' . $b->id . '@' . $domain,
				'CONFIRMED'
			);
			if ( $ev ) {
				$events[] = $ev;
			}
		}

		/**
		 * Filter the events about to be exported for a boat (e.g. to add
		 * package bookings or external blocks).
		 *
		 * @param IcsEvent[] $events
		 * @param int        $boat_id
		 */
		$events = apply_filters( 'bbc_cm_export_events', $events, $boat_id );

		$provider = ProviderRegistry::provider( 'ics' );
		$ics = $provider->export( $boat_id, $events, array(
			'name'   => get_the_title( $boat_id ) . ' — ' . get_bloginfo( 'name' ),
			'domain' => $domain,
		) );

		return is_wp_error( $ics ) ? '' : $ics;
	}

	/** Build the public feed URL for an export connection. */
	public static function feed_url( Connection $conn ) {
		if ( ! $conn->is_export() || $conn->export_token === '' ) {
			return '';
		}
		return rest_url( 'bbc-cm/v1/feed/' . $conn->boat_id . '.ics' ) . '?token=' . rawurlencode( $conn->export_token );
	}

	/** Invalidate a boat's cached feed (call when bookings change). */
	public static function bust_cache( $boat_id ) {
		foreach ( ConnectionRepository::for_boat( (int) $boat_id ) as $conn ) {
			if ( $conn->is_export() ) {
				delete_transient( self::CACHE_PREFIX . md5( $conn->export_token . '|' . $conn->boat_id ) );
			}
		}
	}

	/**
	 * Convert a site-local datetime pair into a UTC IcsEvent.
	 *
	 * @return IcsEvent|null
	 */
	private static function to_event( $start_local, $end_local, $tz, $utc, $summary, $uid, $status ) {
		try {
			$s = new \DateTime( $start_local, $tz );
			$e = new \DateTime( $end_local, $tz );
			$s->setTimezone( $utc );
			$e->setTimezone( $utc );
			if ( $e <= $s ) {
				$e = clone $s;
				$e->modify( '+1 day' );
			}
			return new IcsEvent(
				$uid,
				\DateTimeImmutable::createFromMutable( $s ),
				\DateTimeImmutable::createFromMutable( $e ),
				$summary,
				$status,
				false,
				false
			);
		} catch ( \Exception $ex ) {
			return null;
		}
	}
}
