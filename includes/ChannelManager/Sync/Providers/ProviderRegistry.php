<?php
/**
 * Channel Manager — Provider & platform registry.
 *
 * Two related lookups:
 *   - providers : transport mechanisms ('ics', 'api'), keyed by slug.
 *   - platforms : the marketplaces the operator connects to, each mapping to a
 *                 provider plus presentation metadata (label, brand colour) used
 *                 by the connection cards and the sync-aware calendar.
 *
 * Both are filterable so a future add-on can register a real API provider and
 * new platforms without touching core.
 *
 * @package BoatBookingCore\ChannelManager\Sync\Providers
 */

namespace BoatBookingCore\ChannelManager\Sync\Providers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ProviderRegistry {

	/** @var SyncProviderInterface[] keyed by type slug. */
	private static $providers = array();

	/** @var array<string,array> keyed by platform slug. */
	private static $platforms = array();

	private static $booted = false;

	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		self::register_provider( new IcsProvider() );
		self::register_provider( new FutureMarketplaceApiProvider() );

		// Built-in platforms. All currently ride the ICS provider; the brand
		// colour matches the design system's --src-* source palette.
		$defaults = array(
			'getmyboat'   => array( 'label' => 'GetMyBoat',     'provider' => 'ics', 'color' => '#2f6df0' ),
			'boatsetter'  => array( 'label' => 'Boatsetter',    'provider' => 'ics', 'color' => '#0f9d8f' ),
			'airbnb'      => array( 'label' => 'Airbnb',        'provider' => 'ics', 'color' => '#e0565b' ),
			'clickandboat'=> array( 'label' => 'Click&Boat',    'provider' => 'ics', 'color' => '#7a5cf0' ),
			'ical'        => array( 'label' => 'Generic iCal',  'provider' => 'ics', 'color' => '#8a97b1' ),
		);
		foreach ( $defaults as $slug => $meta ) {
			self::register_platform( $slug, $meta );
		}

		/**
		 * Register custom providers/platforms.
		 *
		 * @param string $registry_class This class name for static registration.
		 */
		do_action( 'bbc_cm_register_sync_providers', __CLASS__ );
	}

	public static function register_provider( SyncProviderInterface $provider ) {
		self::$providers[ $provider->type() ] = $provider;
	}

	/**
	 * @param string $slug
	 * @param array  $meta { label:string, provider:string, color:string }
	 */
	public static function register_platform( $slug, array $meta ) {
		$slug = sanitize_key( $slug );
		self::$platforms[ $slug ] = wp_parse_args( $meta, array(
			'label'    => ucfirst( $slug ),
			'provider' => 'ics',
			'color'    => '#8a97b1',
		) );
	}

	/** @return SyncProviderInterface|null */
	public static function provider( $type ) {
		self::boot();
		return isset( self::$providers[ $type ] ) ? self::$providers[ $type ] : null;
	}

	/**
	 * Resolve the provider that services a given platform slug.
	 *
	 * @return SyncProviderInterface|null
	 */
	public static function provider_for_platform( $platform ) {
		self::boot();
		$meta = self::platform( $platform );
		$type = $meta ? $meta['provider'] : 'ics';
		return self::provider( $type );
	}

	/** @return array|null */
	public static function platform( $slug ) {
		self::boot();
		$slug = sanitize_key( $slug );
		return isset( self::$platforms[ $slug ] ) ? self::$platforms[ $slug ] : null;
	}

	/** @return array<string,array> */
	public static function platforms() {
		self::boot();
		return self::$platforms;
	}

	/** Human label for a platform slug, falling back to a title-cased slug. */
	public static function platform_label( $slug ) {
		$meta = self::platform( $slug );
		return $meta ? $meta['label'] : ucfirst( (string) $slug );
	}

	/** Brand colour for a platform slug (drives calendar + card accents). */
	public static function platform_color( $slug ) {
		$meta = self::platform( $slug );
		return $meta ? $meta['color'] : '#8a97b1';
	}
}
