<?php

namespace BoatBookingCore\Notifications;

/**
 * Cron Jobs for automated emails
 */
class CronJobs {

	/**
	 * Initialize cron jobs
	 */
	public static function init() {
		// Schedule cron jobs on plugin activation
		add_action( 'bbc_schedule_reminders', array( __CLASS__, 'send_upcoming_reminders' ) );
		
		// Register cron on init
		add_action( 'init', array( __CLASS__, 'schedule_cron_jobs' ) );
	}

	/**
	 * Schedule cron jobs
	 */
	public static function schedule_cron_jobs() {
		if ( ! wp_next_scheduled( 'bbc_schedule_reminders' ) ) {
			wp_schedule_event( time(), 'hourly', 'bbc_schedule_reminders' );
		}
	}

	/**
	 * Clear cron jobs (for deactivation)
	 */
	public static function clear_cron_jobs() {
		wp_clear_scheduled_hook( 'bbc_schedule_reminders' );
	}

	/**
	 * Send reminders for upcoming bookings
	 */
	public static function send_upcoming_reminders() {
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';

		// Check if table exists - use WordPress/MySQL compatible method
		$table_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table ) );
		if ( $table_exists !== $table ) {
			return;
		}

		// Get bookings starting in 24-48 hours that haven't had reminders sent
		$tomorrow = date( 'Y-m-d H:i:s', strtotime( '+24 hours' ) );
		$day_after = date( 'Y-m-d H:i:s', strtotime( '+48 hours' ) );

		$bookings = $wpdb->get_results( $wpdb->prepare( 
			"SELECT * FROM $table 
			WHERE status = 'confirmed' 
			AND start_date BETWEEN %s AND %s
			AND (reminder_sent IS NULL OR reminder_sent = 0)
			LIMIT 50",
			$tomorrow,
			$day_after
		) );

		foreach ( $bookings as $booking ) {
			EmailNotifications::send_booking_reminder( $booking->id );
			
			// Mark reminder as sent
			$wpdb->update(
				$table,
				array( 'reminder_sent' => 1 ),
				array( 'id' => $booking->id ),
				array( '%d' ),
				array( '%d' )
			);
		}
	}
}
