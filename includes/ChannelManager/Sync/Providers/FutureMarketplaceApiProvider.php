<?php
/**
 * Channel Manager — Future marketplace API provider (scaffold).
 *
 * Not wired into any live platform yet. It exists so the architecture proves
 * its own extensibility: a direct OAuth + REST integration (real-time pushes,
 * pricing sync, webhooks) drops in by fleshing out these methods and
 * registering the class — the scheduler, conflict detector, repositories and
 * admin UI all keep working unchanged because they only depend on
 * {@see SyncProviderInterface}.
 *
 * @package BoatBookingCore\ChannelManager\Sync\Providers
 */

namespace BoatBookingCore\ChannelManager\Sync\Providers;

use BoatBookingCore\ChannelManager\Sync\Dto\Connection;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FutureMarketplaceApiProvider extends AbstractSyncProvider {

	public function type() {
		return 'api';
	}

	public function label() {
		return __( 'Direct Marketplace API', 'boat-booking-core' );
	}

	protected function declared_capabilities() {
		// What a real API integration is expected to unlock.
		return array(
			'import'   => true,
			'export'   => true,
			'pricing'  => true,
			'webhooks' => true,
			'realtime' => true,
			'oauth'    => true,
		);
	}

	public function import( Connection $connection ) {
		return new \WP_Error(
			'bbc_cm_api_not_implemented',
			__( 'Direct API sync is not available yet — use an ICS feed for this platform.', 'boat-booking-core' )
		);
	}

	// export() + test() inherit the "unsupported" defaults until implemented.
}
