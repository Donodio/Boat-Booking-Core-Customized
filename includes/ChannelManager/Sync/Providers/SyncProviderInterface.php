<?php
/**
 * Channel Manager — Sync provider contract.
 *
 * A *provider* is the transport mechanism used to synchronise a connection:
 * today only {@see IcsProvider} (iCalendar over HTTP), tomorrow direct
 * marketplace APIs ({@see FutureMarketplaceApiProvider}). The *platform*
 * (Airbnb, GetMyBoat, …) is metadata carried on the connection; multiple
 * platforms can share one provider.
 *
 * Adding a real API integration later means implementing this interface and
 * registering it with {@see ProviderRegistry} — no service, scheduler or UI
 * rewrite required.
 *
 * Return types are intentionally undeclared (PHP 7.4 baseline + WP_Error union
 * results), matching the existing ChannelInterface convention.
 *
 * @package BoatBookingCore\ChannelManager\Sync\Providers
 */

namespace BoatBookingCore\ChannelManager\Sync\Providers;

use BoatBookingCore\ChannelManager\Sync\Dto\Connection;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface SyncProviderInterface {

	/** Mechanism slug: 'ics' | 'api'. */
	public function type();

	/** Human label for diagnostics / admin. */
	public function label();

	/**
	 * Capability map. Keys: import, export, pricing, webhooks, realtime, oauth.
	 *
	 * @return array<string,bool>
	 */
	public function capabilities();

	/**
	 * @param string $capability One of the capabilities() keys.
	 * @return bool
	 */
	public function supports( $capability );

	/**
	 * Pull and normalise events for an import connection.
	 *
	 * @param Connection $connection
	 * @return array|\WP_Error {
	 *     @type \BoatBookingCore\ChannelManager\Sync\Ics\IcsEvent[] $events
	 *     @type bool   $not_modified  True when the remote reported no change.
	 *     @type string $etag
	 *     @type string $last_modified
	 *     @type string $content_hash  Hash of the raw document for change detection.
	 * }
	 */
	public function import( Connection $connection );

	/**
	 * Serialise local events into the provider's wire format (export).
	 *
	 * @param int                                                   $boat_id
	 * @param \BoatBookingCore\ChannelManager\Sync\Ics\IcsEvent[]   $events
	 * @param array                                                 $meta
	 * @return string|\WP_Error
	 */
	public function export( $boat_id, array $events, array $meta = array() );

	/**
	 * Dry-run connectivity / validity check used by the "Test sync" button.
	 *
	 * @param Connection $connection
	 * @return array|\WP_Error { ok:bool, message:string, event_count:int, sample:array }
	 */
	public function test( Connection $connection );
}
