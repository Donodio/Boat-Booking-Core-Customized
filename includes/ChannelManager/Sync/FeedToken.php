<?php
/**
 * Channel Manager — Export feed token helper.
 *
 * Generates the unguessable token that authorises a public read-only ICS feed.
 * Tokens are high-entropy and compared in constant time at the endpoint, so a
 * feed URL can be shared with external platforms without exposing the admin or
 * any booking write path.
 *
 * @package BoatBookingCore\ChannelManager\Sync
 */

namespace BoatBookingCore\ChannelManager\Sync;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FeedToken {

	/** Token length (hex chars). 40 hex = 160 bits of entropy. */
	const LENGTH = 40;

	/**
	 * Generate a cryptographically-strong token.
	 *
	 * @return string
	 */
	public static function generate() {
		try {
			return bin2hex( random_bytes( self::LENGTH / 2 ) );
		} catch ( \Exception $e ) {
			// random_bytes only throws when no CSPRNG is available; fall back
			// to WP's generator (also CSPRNG-backed on modern installs).
			return wp_generate_password( self::LENGTH, false, false );
		}
	}
}
