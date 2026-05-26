<?php
/**
 * Template Functions
 * 
 * Safe functions for theme developers to use in templates
 * All functions check if the plugin is active before executing
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Safe wrapper to get boat meta
 * 
 * @param int    $boat_id Boat ID
 * @param string $key     Meta key
 * @param bool   $single  Return single value
 * @return mixed Meta value
 */
if (!function_exists('bbc_get_boat_meta')) {
	function bbc_get_boat_meta($boat_id, $key, $single = true)
	{
		if (!function_exists('boat_booking_core')) {
			return false;
		}

		$meta_key = '_bbc_' . $key;
		return get_post_meta($boat_id, $meta_key, $single);
	}
}

/**
 * Get boat price formatted
 * 
 * @param int    $boat_id  Boat ID
 * @param string $price_type hour|day|week
 * @return string Formatted price
 */
if (!function_exists('bbc_get_price')) {
	function bbc_get_price($boat_id, $price_type = 'day')
	{
		if (!function_exists('boat_booking_core')) {
			return '';
		}

		$price = get_post_meta($boat_id, '_bbc_price_' . $price_type, true);

		if (!$price) {
			return '';
		}

		return '$' . number_format($price);
	}
}

/**
 * Get boat location
 * 
 * @param int $boat_id Boat ID
 * @return string Location
 */
if (!function_exists('bbc_get_location')) {
	function bbc_get_location($boat_id)
	{
		if (!function_exists('boat_booking_core')) {
			return '';
		}

		return get_post_meta($boat_id, '_bbc_location', true);
	}
}

/**
 * Get max guests
 * 
 * @param int $boat_id Boat ID
 * @return int Max guests
 */
if (!function_exists('bbc_get_max_guests')) {
	function bbc_get_max_guests($boat_id)
	{
		if (!function_exists('boat_booking_core')) {
			return 0;
		}

		return intval(get_post_meta($boat_id, '_bbc_max_guests', true));
	}
}

/**
 * Get boat type label
 * 
 * @param int $boat_id Boat ID
 * @return string Boat type label
 */
if (!function_exists('bbc_get_boat_type')) {
	function bbc_get_boat_type($boat_id)
	{
		if (!function_exists('boat_booking_core')) {
			return '';
		}

		$boat_type = get_post_meta($boat_id, '_bbc_boat_type', true);

		$types = array(
			'yacht' => __('Yacht', 'boat-booking-core'),
			'sailboat' => __('Sailboat', 'boat-booking-core'),
			'catamaran' => __('Catamaran', 'boat-booking-core'),
			'motorboat' => __('Motorboat', 'boat-booking-core'),
			'fishing' => __('Fishing Boat', 'boat-booking-core'),
			'rib' => __('RIB / Inflatable', 'boat-booking-core'),
			'jet_ski' => __('Jet Ski', 'boat-booking-core'),
			'houseboat' => __('Houseboat', 'boat-booking-core'),
			'gulet' => __('Gulet', 'boat-booking-core'),
			'mega_yacht' => __('Mega Yacht', 'boat-booking-core'),
		);

		return isset($types[$boat_type]) ? $types[$boat_type] : $boat_type;
	}
}

/**
 * Get boat gallery
 * 
 * @param int   $boat_id Boat ID
 * @param int   $limit   Number of images
 * @return array Array of image URLs
 */
if (!function_exists('bbc_get_gallery')) {
	function bbc_get_gallery($boat_id, $limit = 0)
	{
		if (!function_exists('boat_booking_core')) {
			return array();
		}

		$gallery = get_post_meta($boat_id, '_bbc_gallery', true);

		if (!is_array($gallery)) {
			return array();
		}

		if ($limit > 0) {
			$gallery = array_slice($gallery, 0, $limit);
		}

		$images = array();
		foreach ($gallery as $image_id) {
			$url = wp_get_attachment_image_url($image_id, 'large');
			if ($url) {
				$images[] = $url;
			}
		}

		return $images;
	}
}

/**
 * Check if captain is included
 * 
 * @param int $boat_id Boat ID
 * @return bool
 */
if (!function_exists('bbc_has_captain')) {
	function bbc_has_captain($boat_id)
	{
		if (!function_exists('boat_booking_core')) {
			return false;
		}

		return get_post_meta($boat_id, '_bbc_captain_included', true) === 'yes';
	}
}

/**
 * Check if fuel is included
 * 
 * @param int $boat_id Boat ID
 * @return bool
 */
if (!function_exists('bbc_has_fuel_included')) {
	function bbc_has_fuel_included($boat_id)
	{
		if (!function_exists('boat_booking_core')) {
			return false;
		}

		return get_post_meta($boat_id, '_bbc_fuel_included', true) === 'yes';
	}
}

/**
 * Get amenities list
 * 
 * @param int $boat_id Boat ID
 * @return array Array of amenities
 */
if (!function_exists('bbc_get_amenities')) {
	function bbc_get_amenities($boat_id)
	{
		if (!function_exists('boat_booking_core')) {
			return array();
		}

		$amenities = get_post_meta($boat_id, '_bbc_amenities', true);

		if (!is_array($amenities)) {
			return array();
		}

		return $amenities;
	}
}

/**
 * Check if boat has specific amenity
 * 
 * @param int    $boat_id Boat ID
 * @param string $amenity Amenity key
 * @return bool
 */
if (!function_exists('bbc_has_amenity')) {
	function bbc_has_amenity($boat_id, $amenity)
	{
		if (!function_exists('boat_booking_core')) {
			return false;
		}

		$amenities = bbc_get_amenities($boat_id);
		return in_array($amenity, $amenities);
	}
}

/**
 * Get boat specifications
 * 
 * @param int $boat_id Boat ID
 * @return array Boat specifications
 */
if (!function_exists('bbc_get_specs')) {
	function bbc_get_specs($boat_id)
	{
		if (!function_exists('boat_booking_core')) {
			return array();
		}

		$specs = array(
			'length' => get_post_meta($boat_id, '_bbc_length', true),
			'length_unit' => get_post_meta($boat_id, '_bbc_length_unit', true) ?: 'ft',
			'beam' => get_post_meta($boat_id, '_bbc_beam', true),
			'draft' => get_post_meta($boat_id, '_bbc_draft', true),
			'cabins' => get_post_meta($boat_id, '_bbc_cabins', true),
			'berths' => get_post_meta($boat_id, '_bbc_berths', true),
			'bathrooms' => get_post_meta($boat_id, '_bbc_bathrooms', true),
			'crew' => get_post_meta($boat_id, '_bbc_crew', true),
			'year_built' => get_post_meta($boat_id, '_bbc_year_built', true),
			'builder' => get_post_meta($boat_id, '_bbc_builder', true),
			'model' => get_post_meta($boat_id, '_bbc_model', true),
		);

		return array_filter($specs);
	}
}

/**
 * Output booking form
 * 
 * @param int $boat_id Boat ID (optional, defaults to current post)
 * @return string Booking form HTML
 */
if (!function_exists('bbc_booking_form')) {
	function bbc_booking_form($boat_id = null)
	{
		if (!function_exists('boat_booking_core')) {
			return '';
		}

		if (!$boat_id) {
			$boat_id = get_the_ID();
		}

		return do_shortcode('[bbc_booking_form boat_id="' . $boat_id . '"]');
	}
}

/**
 * Check if plugin is active
 * 
 * @return bool
 */
if (!function_exists('bbc_is_active')) {
	function bbc_is_active()
	{
		return function_exists('boat_booking_core');
	}
}

/**
 * Get the lowest available price for a boat (Cached)
 * 
 * @param int $boat_id Boat ID
 * @return float Lowest price
 */
if (!function_exists('bbc_get_lowest_price')) {
	function bbc_get_lowest_price($boat_id)
	{
		if (!function_exists('boat_booking_core')) {
			return 0;
		}

		$transient_key = 'bbc_lowest_price_' . $boat_id;
		$lowest_price = get_transient($transient_key);

		if (false === $lowest_price) {
			$lowest_price = 0;

			// 1. Check Hourly Pricing (Monthly)
			$hourly_pricing = get_post_meta($boat_id, '_bbc_hourly_pricing', true);
			if (is_array($hourly_pricing)) {
				foreach ($hourly_pricing as $month_data) {
					if (!is_array($month_data))
						continue;
					foreach ($month_data as $day_data) {
						if (empty($day_data['enabled']) || empty($day_data['slots']))
							continue;
						foreach ($day_data['slots'] as $slot) {
							if (!empty($slot['price'])) {
								$price = floatval($slot['price']);
								if ($lowest_price === 0 || $price < $lowest_price) {
									$lowest_price = $price;
								}
							}
						}
					}
				}
			}

			// 2. Check Daily Pricing (Monthly)
			$daily_pricing = get_post_meta($boat_id, '_bbc_daily_pricing', true);
			if (is_array($daily_pricing)) {
				foreach ($daily_pricing as $month_data) {
					if (!is_array($month_data))
						continue;
					foreach ($month_data as $date_price) {
						$price = floatval($date_price);
						if ($price > 0 && ($lowest_price === 0 || $price < $lowest_price)) {
							$lowest_price = $price;
						}
					}
				}
			}

			// 3. Check Weekly Pricing (Monthly)
			$weekly_pricing = get_post_meta($boat_id, '_bbc_weekly_pricing', true);
			if (is_array($weekly_pricing)) {
				foreach ($weekly_pricing as $month_data) {
					if (!is_array($month_data))
						continue;
					foreach ($month_data as $week_price) {
						$price = floatval($week_price);
						if ($price > 0 && ($lowest_price === 0 || $price < $lowest_price)) {
							$lowest_price = $price;
						}
					}
				}
			}

			// Save to transient for 24 hours
			set_transient($transient_key, $lowest_price, DAY_IN_SECONDS);
		}

		return $lowest_price;
	}
}

/**
 * Get detailed lowest available price (Price, Duration, Unit)
 * 
 * @param int $boat_id Boat ID
 * @return array Details: [price, duration_label, unit, type]
 */
if (!function_exists('bbc_get_lowest_price_details')) {
	function bbc_get_lowest_price_details($boat_id)
	{
		if (!function_exists('boat_booking_core')) {
			return ['price' => 0, 'duration' => '', 'unit' => '', 'type' => ''];
		}

		$lowest_price = 0;
		$duration_label = '';
		$unit = '';
		$type = '';

		// 1. Check Hourly
		$hourly_pricing = get_post_meta($boat_id, '_bbc_hourly_pricing', true);
		if (is_array($hourly_pricing)) {
			foreach ($hourly_pricing as $month_data) {
				if (!is_array($month_data))
					continue;
				foreach ($month_data as $day_data) {
					if (empty($day_data['enabled']) || empty($day_data['slots']))
						continue;
					foreach ($day_data['slots'] as $slot) {
						if (!empty($slot['price'])) {
							$price = floatval($slot['price']);
							if ($lowest_price === 0 || $price < $lowest_price) {
								$lowest_price = $price;
								$dur = isset($slot['duration']) ? $slot['duration'] : '4';
								if (is_numeric($dur)) {
									$duration_label = $dur . ' ' . _n('hour', 'hours', $dur, 'boat-booking-core');
								} else {
									$duration_label = str_replace('_', ' ', $dur);
								}
								$unit = ''; // Handled by duration_label
								$type = 'hourly';
							}
						}
					}
				}
			}
		}

		// 2. Check Daily
		$daily_pricing = get_post_meta($boat_id, '_bbc_daily_pricing', true);
		if (is_array($daily_pricing)) {
			foreach ($daily_pricing as $month_data) {
				if (!is_array($month_data))
					continue;
				foreach ($month_data as $date_price) {
					$price = floatval($date_price);
					if ($price > 0 && ($lowest_price === 0 || $price < $lowest_price)) {
						$lowest_price = $price;
						$duration_label = __('day', 'boat-booking-core');
						$unit = '';
						$type = 'daily';
					}
				}
			}
		}

		// 3. Check Weekly
		$weekly_pricing = get_post_meta($boat_id, '_bbc_weekly_pricing', true);
		if (is_array($weekly_pricing)) {
			foreach ($weekly_pricing as $month_data) {
				if (!is_array($month_data))
					continue;
				foreach ($month_data as $wk_idx => $week_price) {
					$price = floatval($week_price);
					if ($price > 0 && ($lowest_price === 0 || $price < $lowest_price)) {
						$lowest_price = $price;
						$duration_label = $wk_idx . ' ' . _n('week', 'weeks', $wk_idx, 'boat-booking-core');
						$unit = '';
						$type = 'weekly';
					}
				}
			}
		}

		return [
			'price' => $lowest_price,
			'duration' => $duration_label,
			'unit' => $unit,
			'type' => $type
		];
	}
}

/**
 * Clear boat pricing cache
 *
 * @param int $boat_id Boat ID
 */
if (!function_exists('bbc_clear_boat_cache')) {
	function bbc_clear_boat_cache($boat_id)
	{
		delete_transient('bbc_lowest_price_' . $boat_id);

		// Also drop the blocked-dates transient kept by BookingEngine. The two
		// caches share the same lifecycle from a "this boat just changed" PoV,
		// so callers shouldn't have to remember to clear both.
		if ( class_exists( '\\BoatBookingCore\\Models\\BookingEngine' ) ) {
			\BoatBookingCore\Models\BookingEngine::invalidate_blocked_dates_cache( $boat_id );
		} else {
			delete_transient( 'bbc_blocked_dates_' . intval( $boat_id ) );
		}
	}
}

/**
 * Flush every BBC transient cache in one shot.
 *
 * Use when there's no single boat_id to invalidate — bulk imports, demo
 * content installs, or admin "clear cache" actions. Removes both the
 * `bbc_lowest_price_*` and `bbc_blocked_dates_*` transient families and any
 * other `bbc_*` transient via direct SQL (cheaper than looping every boat
 * and matching the same pattern uninstall already uses).
 *
 * @return int Number of transient option rows deleted.
 */
if ( ! function_exists( 'bbc_flush_all_caches' ) ) {
	function bbc_flush_all_caches() {
		global $wpdb;

		$deleted = (int) $wpdb->query(
			"DELETE FROM {$wpdb->options}
			 WHERE option_name LIKE '\\_transient\\_bbc\\_%'
			    OR option_name LIKE '\\_transient\\_timeout\\_bbc\\_%'"
		);

		// Object-cache backends (Redis/Memcached) keep transients in memory, not
		// in the options table, so the SQL above misses them. Flushing the
		// 'transient' cache group catches that case without touching unrelated
		// caches.
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( 'transient' );
		}

		/**
		 * Fires after all BBC transients are flushed. Add-ons (Channel Manager
		 * ICS exports, etc.) hook here to drop their own caches.
		 */
		do_action( 'bbc_caches_flushed' );

		return $deleted;
	}
}

/**
 * Invalidate the price cache whenever a boat post is saved — including
 * programmatic `wp_insert_post`/`update_post_meta` flows that bypass the
 * admin meta-box save path (e.g. the theme's demo importer, WP-CLI seeders).
 * The blocked-dates cache piggy-backs on the same call.
 */
add_action( 'save_post_boat', function ( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( function_exists( 'bbc_clear_boat_cache' ) ) {
		bbc_clear_boat_cache( $post_id );
	}
}, 20 );

/**
 * Same idea for direct meta writes: keep the price cache in sync when any
 * `_bbc_*_pricing` meta is touched outside the admin meta-box flow.
 */
add_action( 'updated_post_meta', function ( $meta_id, $post_id, $meta_key ) {
	if ( strpos( (string) $meta_key, '_bbc_' ) !== 0 ) {
		return;
	}
	if ( get_post_type( $post_id ) !== 'boat' ) {
		return;
	}
	if ( function_exists( 'bbc_clear_boat_cache' ) ) {
		bbc_clear_boat_cache( $post_id );
	}
}, 20, 3 );

/**
 * Get boat listing (for theme integration)
 * 
 * @param array $args Query arguments
 * @return WP_Query Query object
 */
if (!function_exists('bbc_get_boats')) {
	function bbc_get_boats($args = array())
	{
		$defaults = array(
			'post_type' => 'boat',
			'posts_per_page' => 10,
			'post_status' => 'publish',
		);

		$args = wp_parse_args($args, $defaults);

		return new WP_Query($args);
	}
}

/**
 * Get boat types from settings (falls back to defaults if none saved).
 *
 * @return array  Array of ['value' => string, 'label' => string]
 */
if ( ! function_exists( 'bbc_get_boat_types' ) ) {
	function bbc_get_boat_types(): array {
		$settings = get_option( 'bbc_general_settings', array() );
		$types    = ! empty( $settings['boat_types'] ) ? $settings['boat_types'] : array();
		if ( empty( $types ) ) {
			$types = array(
				array( 'value' => 'yacht',    'label' => 'Yacht' ),
				array( 'value' => 'boat',     'label' => 'Boat' ),
				array( 'value' => 'pontoon',  'label' => 'Pontoon' ),
				array( 'value' => 'jet_ski',  'label' => 'Jet Ski' ),
			);
		}
		return $types;
	}
}

/**
 * Get boat types as a flat associative array: value => label
 *
 * @return array
 */
if ( ! function_exists( 'bbc_get_boat_types_assoc' ) ) {
	function bbc_get_boat_types_assoc(): array {
		$types = bbc_get_boat_types();
		$assoc = array();
		foreach ( $types as $t ) {
			if ( ! empty( $t['value'] ) ) {
				$assoc[ $t['value'] ] = $t['label'];
			}
		}
		return $assoc;
	}
}

/**
 * Get enabled payment gateways array.
 * Returns array of enabled gateway slugs as keys with truthy values.
 *
 * @return array  e.g. ['stripe' => '1', 'manual' => '1']
 */
if ( ! function_exists( 'bbc_get_enabled_gateways' ) ) {
	function bbc_get_enabled_gateways(): array {
		$settings = get_option( 'bbc_general_settings', array() );
		if ( ! empty( $settings['enabled_gateways'] ) ) {
			return $settings['enabled_gateways'];
		}
		// Default: all three enabled
		return array( 'stripe' => '1', 'paypal' => '1', 'manual' => '1' );
	}
}
