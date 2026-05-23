<?php
/**
 * Plugin Name: Boat Booking Core
 * Plugin URI: https://boatbookingcore.com/
 * Description: A complete boat booking solution with availability management, payment processing, Elementor widgets, and block theme support.
 * Version: 1.0.8
 * Author: Boat Booking Core Team
 * Author URI: https://boatbookingcore.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: boat-booking-core
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Tested up to: 6.4
 */

if (!function_exists('bbp_fs')) {
	// Create a helper function for easy SDK access.
	function bbp_fs()
	{
		global $bbp_fs;

		if (!isset($bbp_fs)) {
			// Include Freemius SDK.
			require_once dirname(__FILE__) . '/vendor/freemius/start.php';

			$bbp_fs = fs_dynamic_init(array(
				'id' => '24703',
				'slug' => 'boat-booking-premium',
				'type' => 'plugin',
				'public_key' => 'pk_a16fafe6d836d03c385d3e2cb8061',
				'is_premium' => true,
				'is_premium_only' => true,
				'has_addons' => false,
				'has_paid_plans' => true,
				'is_org_compliant' => true,
				'wp_org_gatekeeper' => 'OA7#BoRiBNqdf52FvzEf!!074aRLPs8fspif$7K1#4u4Csys1fQlCecVcUTOs2mcpeVHi#C2j9d09fOTvbC0HloPT7fFee5WdS3G',
				'menu' => array(
					'support' => false,
				),
			));
		}

		return $bbp_fs;
	}

	// Init Freemius.
	bbp_fs();
	// Signal that SDK was initiated.
	do_action('bbp_fs_loaded');
}

// Freemius uninstall hook — fires AFTER Freemius reports the uninstall event to its server
if ( function_exists( 'bbp_fs' ) ) {
	bbp_fs()->add_action( 'after_uninstall', 'bbp_fs_uninstall_cleanup' );
}

if ( ! function_exists( 'bbp_fs_uninstall_cleanup' ) ) {
	function bbp_fs_uninstall_cleanup() {
		global $wpdb;

		$advanced_settings = get_option( 'bbc_advanced_settings', array() );
		$delete_data       = ! empty( $advanced_settings['delete_data_on_uninstall'] );

		if ( $delete_data ) {
			// Drop custom tables (core + Channel Manager add-on)
			foreach ( array(
				'bbc_bookings', 'bbc_availability', 'bbc_reviews',
				'ocean_charter_external_blocks', 'ocean_charter_sync_logs', 'ocean_charter_channel_settings',
			) as $t ) {
				$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$t}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}

			// Delete boat posts and their meta
			$boat_posts = get_posts( array(
				'post_type'      => 'boat',
				'posts_per_page' => -1,
				'post_status'    => 'any',
				'fields'         => 'ids',
			) );
			foreach ( $boat_posts as $post_id ) {
				delete_post_meta( $post_id, '_bbc_%' );
				wp_delete_post( $post_id, true );
			}

			// Clear cron, transients, user meta, Elementor cache
			wp_clear_scheduled_hook( 'bbc_schedule_reminders' );
			$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_bbc_%' OR option_name LIKE '_transient_timeout_bbc_%'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'bbc_%'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			delete_option( 'elementor_boats_booking_tags_registered' );
		}

		// Always delete named plugin options
		$options = array(
			'bbc_db_version', 'bbc_rewrite_version', 'bbc_boats_page_id',
			'bbc_general_settings', 'bbc_page_settings', 'bbc_styling_settings',
			'bbc_stripe_settings', 'bbc_paypal_settings', 'bbc_email_settings',
			'bbc_advanced_settings', 'bbc_delete_data_on_uninstall',
			'boat_booking_core_version', 'bbc_booking_mode_default', 'bbc_lowest_price_cache',
		);
		foreach ( $options as $option ) {
			delete_option( $option );
		}
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'bbc_%'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'Boat Booking Core: Plugin data deleted on uninstall.' );
		}
	}
}

if (!defined('ABSPATH')) {
	exit;
}

define('BOAT_BOOKING_CORE_VERSION', '1.0.8');
define('BOAT_BOOKING_CORE_PATH', plugin_dir_path(__FILE__));
define('BOAT_BOOKING_CORE_URL', plugin_dir_url(__FILE__));
define('BOAT_BOOKING_CORE_BASENAME', plugin_basename(__FILE__));

// TODO: Temporarily disable the Channel Manager paywall. Remove this define to re-enable Freemius licence enforcement via FeatureGate::is_active().
if ( ! defined( 'BBC_CM_FORCE_ACTIVE' ) ) {
	define( 'BBC_CM_FORCE_ACTIVE', true );
}

spl_autoload_register(function ($class) {
	$prefix = 'BoatBookingCore\\';
	$base_dir = BOAT_BOOKING_CORE_PATH . 'includes/';

	$len = strlen($prefix);
	if (strncmp($prefix, $class, $len) !== 0) {
		return;
	}

	$relative_class = substr($class, $len);
	$file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

	if (file_exists($file)) {
		require $file;
	}
});

if (file_exists(BOAT_BOOKING_CORE_PATH . 'includes/template-functions.php')) {
	require_once BOAT_BOOKING_CORE_PATH . 'includes/template-functions.php';
}

if (file_exists(BOAT_BOOKING_CORE_PATH . 'includes/Core/Plugin.php')) {
	require_once BOAT_BOOKING_CORE_PATH . 'includes/Core/Plugin.php';

	$class_name = 'BoatBookingCore\Core\Plugin';
	if (class_exists($class_name)) {
		try {
			$plugin = new $class_name();
			$plugin->run();
		} catch (Exception $e) {
			if (defined('WP_DEBUG') && WP_DEBUG) {
				error_log('Boat Booking Core Error: ' . $e->getMessage());
			}
		} catch (Error $e) {
			if (defined('WP_DEBUG') && WP_DEBUG) {
				error_log('Boat Booking Core Error: ' . $e->getMessage());
			}
		}
	}
}

// Channel Manager — premium add-on module.
// Boot on `plugins_loaded` so Freemius (init'd at top of this file) is ready
// and so Action Scheduler from a sibling plugin has registered.
add_action( 'plugins_loaded', function () {
	if ( class_exists( '\\BoatBookingCore\\ChannelManager\\ChannelManager' ) ) {
		try {
			\BoatBookingCore\ChannelManager\ChannelManager::boot();
		} catch ( \Exception $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Channel Manager boot error: ' . $e->getMessage() );
			}
		} catch ( \Error $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Channel Manager boot error: ' . $e->getMessage() );
			}
		}
	}
}, 20 );

if (!function_exists('boat_booking_core')) {
	function boat_booking_core()
	{
		return true;
	}
}

// Premium-only check - plugin requires a valid license
if (function_exists('bbp_fs')) {
	$fs = bbp_fs();
	if ($fs && method_exists($fs, 'is_premium_only')) {
		$fs->is_premium_only();
	}
}

register_activation_hook(__FILE__, function () {
	if (class_exists('\BoatBookingCore\Core\Activator')) {
		\BoatBookingCore\Core\Activator::activate();
	}
	if (class_exists('\BoatBookingCore\ChannelManager\ChannelManager')) {
		\BoatBookingCore\ChannelManager\ChannelManager::activate();
	}
});

register_deactivation_hook(__FILE__, function () {
	if (class_exists('\BoatBookingCore\Core\Deactivator')) {
		\BoatBookingCore\Core\Deactivator::deactivate();
	}
	if (class_exists('\BoatBookingCore\ChannelManager\ChannelManager')) {
		\BoatBookingCore\ChannelManager\ChannelManager::deactivate();
	}
});

