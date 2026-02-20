<?php
/**
 * Boat Booking Core - Uninstall Script
 *
 * This file is executed when the plugin is uninstalled (deleted) via the WordPress admin.
 * It cleans up all plugin data including database tables, options, and post meta.
 *
 * @package BoatBookingCore
 * @since 1.0.0
 */

// Prevent direct access
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Define plugin constants if not already defined
if ( ! defined( 'BOAT_BOOKING_CORE_VERSION' ) ) {
	define( 'BOAT_BOOKING_CORE_VERSION', '1.0.8' );
}

/**
 * Clean up plugin data
 */
function boat_booking_core_uninstall() {
	global $wpdb;

	// Check if we should delete all data
	$advanced_settings = get_option( 'bbc_advanced_settings', array() );
	$delete_data = ! empty( $advanced_settings['delete_data_on_uninstall'] );

	if ( ! $delete_data ) {
		// User chose to keep data, just delete options
		boat_booking_core_delete_options();
		return;
	}

	// 1. Delete database tables
	$tables = array(
		$wpdb->prefix . 'bbc_bookings',
		$wpdb->prefix . 'bbc_availability',
		$wpdb->prefix . 'bbc_reviews',
	);

	foreach ( $tables as $table ) {
		$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	// 2. Delete custom posts and their meta
	$boat_posts = get_posts( array(
		'post_type'      => 'boat',
		'posts_per_page' => -1,
		'post_status'    => 'any',
		'fields'         => 'ids',
	) );

	foreach ( $boat_posts as $post_id ) {
		// Delete all post meta
		delete_post_meta( $post_id, '_bbc_%' );
		// Delete the post
		wp_delete_post( $post_id, true );
	}

	// 3. Delete all plugin options
	boat_booking_core_delete_options();

	// 4. Clear scheduled cron jobs
	wp_clear_scheduled_hook( 'bbc_schedule_reminders' );

	// 5. Delete any transients
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_bbc_%' OR option_name LIKE '_transient_timeout_bbc_%'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	// 6. Clean up user meta
	$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'bbc_%'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	// 7. Delete Elementor dynamic tags cache if exists
	delete_option( 'elementor_boats_booking_tags_registered' );

	// Log uninstall for debugging (only if WP_DEBUG is enabled)
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		error_log( 'Boat Booking Core: Plugin data deleted on uninstall.' );
	}
}

/**
 * Delete all plugin options
 */
function boat_booking_core_delete_options() {
	$options = array(
		'bbc_db_version',
		'bbc_rewrite_version',
		'bbc_boats_page_id',
		'bbc_general_settings',
		'bbc_page_settings',
		'bbc_styling_settings',
		'bbc_stripe_settings',
		'bbc_paypal_settings',
		'bbc_email_settings',
		'bbc_delete_data_on_uninstall',
		'boat_booking_core_version',
		'bbc_booking_mode_default',
		'bbc_lowest_price_cache',
	);

	foreach ( $options as $option ) {
		delete_option( $option );
	}

	// Delete any options that start with bbc_
	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'bbc_%'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

// Run the uninstall cleanup
boat_booking_core_uninstall();
