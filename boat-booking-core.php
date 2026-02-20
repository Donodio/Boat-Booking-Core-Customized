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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BOAT_BOOKING_CORE_VERSION', '1.0.8' );
define( 'BOAT_BOOKING_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'BOAT_BOOKING_CORE_URL', plugin_dir_url( __FILE__ ) );
define( 'BOAT_BOOKING_CORE_BASENAME', plugin_basename( __FILE__ ) );

spl_autoload_register( function ( $class ) {
	$prefix = 'BoatBookingCore\\';
	$base_dir = BOAT_BOOKING_CORE_PATH . 'includes/';
	
	$len = strlen( $prefix );
	if ( strncmp( $prefix, $class, $len ) !== 0 ) {
		return;
	}
	
	$relative_class = substr( $class, $len );
	$file = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';
	
	if ( file_exists( $file ) ) {
		require $file;
	}
} );

if ( file_exists( BOAT_BOOKING_CORE_PATH . 'includes/template-functions.php' ) ) {
	require_once BOAT_BOOKING_CORE_PATH . 'includes/template-functions.php';
}

if ( file_exists( BOAT_BOOKING_CORE_PATH . 'includes/Core/Plugin.php' ) ) {
	require_once BOAT_BOOKING_CORE_PATH . 'includes/Core/Plugin.php';
	
	$class_name = 'BoatBookingCore\Core\Plugin';
	if ( class_exists( $class_name ) ) {
		try {
			$plugin = new $class_name();
			$plugin->run();
		} catch ( Exception $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Boat Booking Core Error: ' . $e->getMessage() );
			}
		} catch ( Error $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Boat Booking Core Error: ' . $e->getMessage() );
			}
		}
	}
}

if ( ! function_exists( 'boat_booking_core' ) ) {
	function boat_booking_core() {
		return true;
	}
}

register_activation_hook( __FILE__, function() {
	if ( class_exists( '\BoatBookingCore\Core\Activator' ) ) {
		\BoatBookingCore\Core\Activator::activate();
	}
} );

register_deactivation_hook( __FILE__, function() {
	if ( class_exists( '\BoatBookingCore\Core\Deactivator' ) ) {
		\BoatBookingCore\Core\Deactivator::deactivate();
	}
} );

