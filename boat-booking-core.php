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

if ( ! function_exists( 'bbp_fs' ) ) {
    // Create a helper function for easy SDK access.
    function bbp_fs() {
        global $bbp_fs;

        if ( ! isset( $bbp_fs ) ) {
            // Include Freemius SDK.
            require_once dirname( __FILE__ ) . '/vendor/freemius/start.php';

            $bbp_fs = fs_dynamic_init( array(
                'id'                  => '24703',
                'slug'                => 'boat-booking-premium',
                'type'                => 'plugin',
                'public_key'          => 'pk_a16fafe6d836d03c385d3e2cb8061',
                'is_premium'          => true,
                'is_premium_only'     => true,
                'has_addons'          => false,
                'has_paid_plans'      => true,
                'is_org_compliant'    => true,
                'wp_org_gatekeeper'   => 'OA7#BoRiBNqdf52FvzEf!!074aRLPs8fspif$7K1#4u4Csys1fQlCecVcUTOs2mcpeVHi#C2j9d09fOTvbC0HloPT7fFee5WdS3G',
                'menu'                => array(
                    'support'        => false,
                ),
            ) );
        }

        return $bbp_fs;
    }

    // Init Freemius.
    bbp_fs();
    // Signal that SDK was initiated.
    do_action( 'bbp_fs_loaded' );
}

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

// Premium-only check - plugin requires a valid license
if ( function_exists( 'bbp_fs' ) ) {
	bbp_fs()->is_premium_only();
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

