<?php
/**
 * Channel Manager — Channel contract.
 *
 * Every external channel (Click&Boat, GetMyBoat, Boatsetter, …) implements
 * this interface so the SyncQueue, BookingEngine bridge and Reconciliation
 * job can treat them uniformly. Add a new channel by:
 *   1. Implementing this interface in `Channels/`.
 *   2. Registering it via {@see ChannelRegistry::register()} in the bootstrap.
 *
 * @package BoatBookingCore\ChannelManager\Channels
 */

namespace BoatBookingCore\ChannelManager\Channels;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface ChannelInterface {

	/** Stable, lowercase slug used in URLs, options, log rows. */
	public function slug();

	/** Human-readable label for the admin UI. */
	public function label();

	/**
	 * Pull the calendar for a single boat between two UTC datetimes.
	 *
	 * @param int    $boat_id    Local WP boat post id.
	 * @param string $start_utc  'Y-m-d H:i:s' in UTC.
	 * @param string $end_utc    'Y-m-d H:i:s' in UTC.
	 * @return array|\WP_Error   Array of block rows on success.
	 */
	public function get_calendar( $boat_id, $start_utc, $end_utc );

	/**
	 * Push a single availability block (e.g. a direct booking) to the channel.
	 *
	 * @param int    $boat_id    Local WP boat post id.
	 * @param array  $block      { start_utc, end_utc, reference, reason, booking_id }
	 * @return array|\WP_Error   On success returns { external_uid, raw_response }.
	 */
	public function create_block( $boat_id, array $block );

	/**
	 * Delete a previously-pushed block. Safe to call when the remote no
	 * longer exists — implementations should swallow 404s.
	 */
	public function delete_block( $boat_id, $external_uid );

	/** Fetch full booking details for a channel-side booking id. */
	public function get_booking_details( $boat_id, $external_booking_id );

	/**
	 * Verify the signature of an inbound webhook. Implementations should
	 * use constant-time comparison and reject anything unsigned.
	 *
	 * @return bool
	 */
	public function verify_webhook_signature( \WP_REST_Request $request );

	/**
	 * Translate a webhook payload into a normalized event the rest of the
	 * sync engine understands.
	 *
	 * @return array { event:string, boat_id:int, external_uid:string, payload:array }
	 */
	public function normalize_webhook( \WP_REST_Request $request );
}
