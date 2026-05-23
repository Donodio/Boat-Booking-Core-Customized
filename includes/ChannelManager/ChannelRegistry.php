<?php
/**
 * Channel Manager — Channel registry.
 *
 * Single source of truth for which channels exist at runtime. The bootstrap
 * registers the built-in `clickandboat` channel; third-party code can plug in
 * via the `bbc_cm_register_channels` action.
 *
 * @package BoatBookingCore\ChannelManager
 */

namespace BoatBookingCore\ChannelManager;

use BoatBookingCore\ChannelManager\Channels\ChannelInterface;
use BoatBookingCore\ChannelManager\Channels\ClickAndBoat;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ChannelRegistry {

	/** @var ChannelInterface[] indexed by slug */
	private static $channels = array();

	private static $booted = false;

	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		self::register( new ClickAndBoat() );

		do_action( 'bbc_cm_register_channels', __CLASS__ );
	}

	public static function register( ChannelInterface $channel ) {
		self::$channels[ $channel->slug() ] = $channel;
	}

	/**
	 * @return ChannelInterface|null
	 */
	public static function get( $slug ) {
		self::boot();
		return isset( self::$channels[ $slug ] ) ? self::$channels[ $slug ] : null;
	}

	/** @return ChannelInterface[] */
	public static function all() {
		self::boot();
		return self::$channels;
	}
}
