<?php

namespace BoatBookingCore\Integrations;

class ICalImporter {

	/**
	 * Import iCal feed for a boat.
	 *
	 * @param int $boat_id
	 * @param string $ical_url
	 * @return bool|\WP_Error
	 */
	public static function import_feed( $boat_id, $ical_url ) {
		if ( empty( $ical_url ) ) {
			return new \WP_Error( 'invalid_url', 'iCal URL is empty.' );
		}

		$response = wp_remote_get( $ical_url );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = wp_remote_retrieve_body( $response );
		if ( empty( $body ) ) {
			return new \WP_Error( 'empty_response', 'iCal feed returned empty response.' );
		}

		$events = ICalParser::parse( $body );

		if ( empty( $events ) ) {
			// No events found or parse error
			return true; // Return true as it's not strictly an error
		}

		return self::sync_events( $boat_id, $events );
	}

	private static function sync_events( $boat_id, $events ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_availability';

		// Transaction start
		$wpdb->query( 'START TRANSACTION' );

		try {
			// Clear existing iCal entries for this boat
			// We only clear entries in the future to preserve history? 
			// Or clear all? For sync simplicity, clear all 'ical' type for this boat.
			// Ideally, we'd match UIDs, but for Stage 1, a wipe and replace is safer for consistency.
			$wpdb->delete( $table, array( 'boat_id' => $boat_id, 'type' => 'ical' ), array( '%d', '%s' ) );

			foreach ( $events as $event ) {
				if ( empty( $event['start'] ) || empty( $event['end'] ) ) {
					continue;
				}

				$wpdb->insert(
					$table,
					array(
						'boat_id'    => $boat_id,
						'start_date' => $event['start'],
						'end_date'   => $event['end'],
						'type'       => 'ical',
						'reason'     => isset( $event['summary'] ) ? substr( $event['summary'], 0, 255 ) : 'External Booking',
					),
					array( '%d', '%s', '%s', '%s', '%s' )
				);
			}

			$wpdb->query( 'COMMIT' );
			return true;

		} catch ( \Exception $e ) {
			$wpdb->query( 'ROLLBACK' );
			return new \WP_Error( 'db_error', $e->getMessage() );
		}
	}
}
