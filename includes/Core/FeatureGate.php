<?php

namespace BoatBookingCore\Core;

/**
 * Feature Gate
 *
 * Controls which premium features are active. All features default to enabled.
 * The `bbc_feature_overrides` option allows per-feature toggling from the admin.
 * Future: integrate Freemius plan checks here so features can be locked per tier.
 */
class FeatureGate {

	const GLOBAL_ADDONS = 'global_addons';
	const PACKAGES      = 'packages';

	/**
	 * Check whether a feature is enabled.
	 *
	 * @param string $feature  Feature key constant (e.g. FeatureGate::GLOBAL_ADDONS).
	 * @return bool
	 */
	public static function is_enabled( $feature ) {
		$overrides = get_option( 'bbc_feature_overrides', array() );

		if ( isset( $overrides[ $feature ] ) ) {
			return (bool) $overrides[ $feature ];
		}

		// Future Freemius plan check:
		// if ( function_exists( 'bbp_fs' ) ) {
		//     $fs = bbp_fs();
		//     if ( $fs && ! $fs->can_use_premium_code__premium_only() ) {
		//         return in_array( $feature, self::free_features(), true );
		//     }
		// }

		return true; // All features enabled for this client
	}

	/**
	 * Return list of features available on the free plan (future use).
	 *
	 * @return string[]
	 */
	private static function free_features() {
		return array(); // Nothing free — premium only plugin
	}
}
