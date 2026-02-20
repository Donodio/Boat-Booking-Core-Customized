<?php

namespace BoatBookingCore\Admin;

class CalendarHandler {

	public function __construct() {
		add_action( 'wp_ajax_bbc_get_calendar_events', array( $this, 'get_events' ) );
	}

		public function get_events() {
		check_ajax_referer( 'bbc_admin_nonce', 'nonce' );

		global $wpdb;
		$bookings_table = $wpdb->prefix . 'bbc_bookings';
		$availability_table = $wpdb->prefix . 'bbc_availability';

		// Check if tables exist (MySQL and SQLite compatible)
		$is_sqlite = ( $wpdb->dbh && get_class( $wpdb->dbh ) === 'SQLite3' ) || 
		             ( defined( 'DB_ENGINE' ) && DB_ENGINE === 'sqlite' ) ||
		             strpos( strtolower( get_class( $wpdb ) ), 'sqlite' ) !== false;
		
		if ( $is_sqlite ) {
			$bookings_exists = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM sqlite_master WHERE type='table' AND name=%s", $bookings_table ) );
			$availability_exists = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM sqlite_master WHERE type='table' AND name=%s", $availability_table ) );
		} else {
			$bookings_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $bookings_table ) );
			$availability_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $availability_table ) );
		}

		$start = isset( $_GET['start'] ) ? sanitize_text_field( $_GET['start'] ) : '';
		$end   = isset( $_GET['end'] ) ? sanitize_text_field( $_GET['end'] ) : '';

		$events = array();

		// Fetch Bookings
		if ( $bookings_exists ) {
			$sql_bookings = $wpdb->prepare(
				"SELECT id, boat_id, start_date, end_date, status, guest_name 
				FROM $bookings_table 
				WHERE (start_date < %s AND end_date > %s)",
				$end,
				$start
			);
			$bookings = $wpdb->get_results( $sql_bookings );

			// Format Bookings
			foreach ( $bookings as $booking ) {
				$boat = get_post( $booking->boat_id );
				$title = $boat ? $boat->post_title : 'Boat #' . $booking->boat_id;
				
				$color = '#3788d8'; // Default blue
				if ( 'pending_payment' === $booking->status ) $color = '#f0ad4e';
				if ( 'pending_approval' === $booking->status ) $color = '#5bc0de';
				if ( 'cancelled' === $booking->status ) $color = '#d9534f';

				$events[] = array(
					'id' => 'booking_' . $booking->id,
					'title' => $title . ' - ' . $booking->guest_name,
					'start' => $booking->start_date,
					'end' => $booking->end_date,
					'color' => $color,
					'url' => admin_url( 'admin.php?page=boat-booking-core&booking_id=' . $booking->id ),
				);
			}
		}

		// Fetch Availability Blocks
		if ( $availability_exists ) {
			$sql_avail = $wpdb->prepare(
				"SELECT id, boat_id, start_date, end_date, type, reason 
				FROM $availability_table 
				WHERE (start_date < %s AND end_date > %s)",
				$end,
				$start
			);
			$blocks = $wpdb->get_results( $sql_avail );

			// Format Blocks
			foreach ( $blocks as $block ) {
				$boat = get_post( $block->boat_id );
				$title = $boat ? $boat->post_title : 'Boat #' . $block->boat_id;
				
				$color = '#555555'; // Grey for blocks
				if ( 'ical' === $block->type ) $color = '#9954bb'; // Purple for iCal

				$events[] = array(
					'id' => 'block_' . $block->id,
					'title' => '[Blocked] ' . $title . ' (' . $block->type . ')',
					'start' => $block->start_date,
					'end' => $block->end_date,
					'color' => $color,
					'display' => 'background',
				);
			}
		}

		wp_send_json( $events );
	}
}
