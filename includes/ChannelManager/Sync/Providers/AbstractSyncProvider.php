<?php
/**
 * Channel Manager — Abstract sync provider.
 *
 * Shared capability bookkeeping so concrete providers only declare what they
 * support and implement the transport. `export()` defaults to "unsupported";
 * ICS overrides it.
 *
 * @package BoatBookingCore\ChannelManager\Sync\Providers
 */

namespace BoatBookingCore\ChannelManager\Sync\Providers;

use BoatBookingCore\ChannelManager\Sync\Dto\Connection;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class AbstractSyncProvider implements SyncProviderInterface {

	/** @return array<string,bool> */
	public function capabilities() {
		return array_merge( array(
			'import'   => false,
			'export'   => false,
			'pricing'  => false,
			'webhooks' => false,
			'realtime' => false,
			'oauth'    => false,
		), $this->declared_capabilities() );
	}

	/** Concrete providers declare only the capabilities they enable. */
	abstract protected function declared_capabilities();

	public function supports( $capability ) {
		$caps = $this->capabilities();
		return ! empty( $caps[ $capability ] );
	}

	public function export( $boat_id, array $events, array $meta = array() ) {
		return new \WP_Error(
			'bbc_cm_export_unsupported',
			/* translators: %s: provider label. */
			sprintf( __( '%s does not support export.', 'boat-booking-core' ), $this->label() )
		);
	}

	public function test( Connection $connection ) {
		return new \WP_Error( 'bbc_cm_test_unsupported', __( 'This provider has no connectivity test.', 'boat-booking-core' ) );
	}
}
