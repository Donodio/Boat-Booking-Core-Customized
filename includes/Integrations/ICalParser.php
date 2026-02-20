<?php

namespace BoatBookingCore\Integrations;

class ICalParser {

	/**
	 * Parse iCal content and return an array of events.
	 *
	 * @param string $content iCal content
	 * @return array Events with start, end, summary, uid
	 */
	public static function parse( $content ) {
		$events = array();
		
		// Unfold lines
		$content = str_replace( "\r\n ", '', $content );
		$lines = explode( "\r\n", $content );
		if ( count( $lines ) === 1 ) {
			$lines = explode( "\n", $content );
		}

		$current_event = null;
		$in_event = false;

		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( empty( $line ) ) {
				continue;
			}

			if ( $line === 'BEGIN:VEVENT' ) {
				$in_event = true;
				$current_event = array();
				continue;
			}

			if ( $line === 'END:VEVENT' ) {
				if ( ! empty( $current_event ) ) {
					$events[] = $current_event;
				}
				$in_event = false;
				$current_event = null;
				continue;
			}

			if ( $in_event ) {
				if ( strpos( $line, ':' ) !== false ) {
					list( $key, $value ) = explode( ':', $line, 2 );
					// Handle parameters (e.g., DTSTART;VALUE=DATE:20230101)
					$key_parts = explode( ';', $key );
					$real_key = $key_parts[0];
					
					// Simple key mapping
					switch ( $real_key ) {
						case 'DTSTART':
							$current_event['start'] = self::parse_date( $value );
							break;
						case 'DTEND':
							$current_event['end'] = self::parse_date( $value );
							break;
						case 'SUMMARY':
							$current_event['summary'] = $value;
							break;
						case 'UID':
							$current_event['uid'] = $value;
							break;
						case 'DESCRIPTION':
							$current_event['description'] = $value;
							break;
					}
				}
			}
		}

		return $events;
	}

	private static function parse_date( $ical_date ) {
		// Handle YYYYMMDD and YYYYMMDDTHHMMSSZ
		if ( strpos( $ical_date, 'T' ) !== false ) {
			// DateTime
			$dt = \DateTime::createFromFormat( 'Ymd\THis\Z', $ical_date );
			if ( ! $dt ) {
				$dt = \DateTime::createFromFormat( 'Ymd\THis', $ical_date );
			}
		} else {
			// Date only
			$dt = \DateTime::createFromFormat( 'Ymd', $ical_date );
			if ( $dt ) {
				$dt->setTime( 0, 0, 0 );
			}
		}

		return $dt ? $dt->format( 'Y-m-d H:i:s' ) : null;
	}
}
