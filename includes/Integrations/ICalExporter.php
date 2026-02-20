<?php

namespace BoatBookingCore\Integrations;

/**
 * iCal Export
 * Exports bookings as iCal feed for external calendar integration
 */
class ICalExporter {

	public function __construct() {
		add_action( 'init', array( $this, 'register_feed_endpoint' ) );
		add_action( 'template_redirect', array( $this, 'serve_ical_feed' ) );
		add_action( 'admin_init', array( $this, 'handle_download_export' ) );
	}

	/**
	 * Register iCal feed endpoint
	 */
	public function register_feed_endpoint() {
		add_rewrite_rule( '^boat/([0-9]+)/feed/ical/?$', 'index.php?boat_id=$matches[1]&ical_feed=1', 'top' );
		add_rewrite_tag( '%ical_feed%', '([^&]+)' );
	}

	/**
	 * Serve iCal feed
	 */
	public function serve_ical_feed() {
		if ( ! get_query_var( 'ical_feed' ) ) {
			return;
		}

		$boat_id = intval( get_query_var( 'boat_id' ) );

		if ( ! $boat_id ) {
			wp_die( 'Invalid boat ID' );
		}

		$boat = get_post( $boat_id );
		if ( ! $boat || $boat->post_type !== 'boat' ) {
			wp_die( 'Boat not found' );
		}

		// Generate iCal content
		$ical_content = $this->generate_ical_feed( $boat_id );

		// Set headers
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: inline; filename="boat-' . $boat_id . '-bookings.ics"' );

		echo $ical_content;
		exit;
	}

	/**
	 * Generate iCal feed content
	 */
	public function generate_ical_feed( $boat_id ) {
		global $wpdb;

		$boat = get_post( $boat_id );
		if ( ! $boat ) {
			return false;
		}

		// Get confirmed bookings
		$table = $wpdb->prefix . 'bbc_bookings';
		$bookings = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM $table WHERE boat_id = %d AND status = 'confirmed' ORDER BY start_date ASC",
			$boat_id
		) );

		// Get availability blocks
		$avail_table = $wpdb->prefix . 'bbc_availability';
		$blocks = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM $avail_table WHERE boat_id = %d ORDER BY start_date ASC",
			$boat_id
		) );

		// Build iCal
		$ical = array();
		$ical[] = 'BEGIN:VCALENDAR';
		$ical[] = 'VERSION:2.0';
		$ical[] = 'PRODID:-//Boat Booking Core//EN';
		$ical[] = 'CALSCALE:GREGORIAN';
		$ical[] = 'METHOD:PUBLISH';
		$ical[] = 'X-WR-CALNAME:' . $this->escape_ical_text( $boat->post_title . ' - Bookings' );
		$ical[] = 'X-WR-TIMEZONE:UTC';

		// Add bookings as events
		foreach ( $bookings as $booking ) {
			$ical = array_merge( $ical, $this->booking_to_vevent( $booking, $boat ) );
		}

		// Add blocks as events
		foreach ( $blocks as $block ) {
			$ical = array_merge( $ical, $this->block_to_vevent( $block, $boat ) );
		}

		$ical[] = 'END:VCALENDAR';

		return implode( "\r\n", $ical );
	}

	/**
	 * Convert booking to VEVENT
	 */
	private function booking_to_vevent( $booking, $boat ) {
		$uid = 'booking-' . $booking->id . '@' . parse_url( home_url(), PHP_URL_HOST );
		$dtstamp = gmdate( 'Ymd\THis\Z' );
		$dtstart = $this->date_to_ical( $booking->start_date );
		$dtend = $this->date_to_ical( $booking->end_date );
		$summary = $this->escape_ical_text( 'Booking: ' . $booking->guest_name );
		$description = $this->escape_ical_text( 
			'Guest: ' . $booking->guest_name . '\n' .
			'Email: ' . $booking->guest_email . '\n' .
			'Phone: ' . ( $booking->guest_phone ?: 'N/A' ) . '\n' .
			'Total: $' . number_format( $booking->total_price, 2 )
		);

		$vevent = array();
		$vevent[] = 'BEGIN:VEVENT';
		$vevent[] = 'UID:' . $uid;
		$vevent[] = 'DTSTAMP:' . $dtstamp;
		$vevent[] = 'DTSTART:' . $dtstart;
		$vevent[] = 'DTEND:' . $dtend;
		$vevent[] = 'SUMMARY:' . $summary;
		$vevent[] = 'DESCRIPTION:' . $description;
		$vevent[] = 'LOCATION:' . $this->escape_ical_text( get_post_meta( $boat->ID, '_bbc_location', true ) );
		$vevent[] = 'STATUS:CONFIRMED';
		$vevent[] = 'END:VEVENT';

		return $vevent;
	}

	/**
	 * Convert block to VEVENT
	 */
	private function block_to_vevent( $block, $boat ) {
		$uid = 'block-' . $block->id . '@' . parse_url( home_url(), PHP_URL_HOST );
		$dtstamp = gmdate( 'Ymd\THis\Z' );
		$dtstart = $this->date_to_ical( $block->start_date );
		$dtend = $this->date_to_ical( $block->end_date );
		
		$type_label = ucfirst( $block->type );
		$summary = $this->escape_ical_text( '[' . $type_label . '] Unavailable' );
		$description = $this->escape_ical_text( $block->reason ?: 'Blocked' );

		$vevent = array();
		$vevent[] = 'BEGIN:VEVENT';
		$vevent[] = 'UID:' . $uid;
		$vevent[] = 'DTSTAMP:' . $dtstamp;
		$vevent[] = 'DTSTART:' . $dtstart;
		$vevent[] = 'DTEND:' . $dtend;
		$vevent[] = 'SUMMARY:' . $summary;
		$vevent[] = 'DESCRIPTION:' . $description;
		$vevent[] = 'STATUS:CONFIRMED';
		$vevent[] = 'TRANSP:OPAQUE';
		$vevent[] = 'END:VEVENT';

		return $vevent;
	}

	/**
	 * Convert date to iCal format
	 */
	private function date_to_ical( $date ) {
		$timestamp = strtotime( $date );
		return gmdate( 'Ymd\THis\Z', $timestamp );
	}

	/**
	 * Escape text for iCal
	 */
	private function escape_ical_text( $text ) {
		$text = str_replace( array( '\\', ',', ';', "\n", "\r" ), array( '\\\\', '\\,', '\\;', '\\n', '' ), $text );
		return $text;
	}

	/**
	 * Handle admin export download
	 */
	public function handle_download_export() {
		if ( ! isset( $_GET['bbc_export_ical'] ) || ! isset( $_GET['boat_id'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Unauthorized', 'boat-booking-core' ) );
		}

		$boat_id = intval( $_GET['boat_id'] );
		$ical_content = $this->generate_ical_feed( $boat_id );

		if ( ! $ical_content ) {
			wp_die( __( 'Failed to generate export', 'boat-booking-core' ) );
		}

		$filename = 'boat-' . $boat_id . '-export-' . date( 'Y-m-d' ) . '.ics';

		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . strlen( $ical_content ) );

		echo $ical_content;
		exit;
	}

	/**
	 * Get feed URL for a boat
	 */
	public static function get_feed_url( $boat_id ) {
		return home_url( '/boat/' . $boat_id . '/feed/ical/' );
	}
}
