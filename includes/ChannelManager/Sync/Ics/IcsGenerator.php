<?php
/**
 * Channel Manager — RFC 5545 ICS generator.
 *
 * Serialises a set of {@see IcsEvent}s into a spec-compliant VCALENDAR string:
 * CRLF endings, 75-octet line folding, TEXT escaping, UTC DTSTAMP/DTSTART/DTEND.
 * Used by the export engine to publish a boat's busy calendar to external
 * platforms.
 *
 * @package BoatBookingCore\ChannelManager\Sync\Ics
 */

namespace BoatBookingCore\ChannelManager\Sync\Ics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IcsGenerator {

	const PRODID = '-//Boat Booking Core//Channel Manager//EN';

	/**
	 * @param IcsEvent[] $events
	 * @param array      $meta { name:string, domain:string }
	 * @return string Full VCALENDAR document with CRLF endings.
	 */
	public function generate( array $events, array $meta = array() ) {
		$domain = isset( $meta['domain'] ) && $meta['domain'] !== ''
			? $meta['domain']
			: ( wp_parse_url( home_url(), PHP_URL_HOST ) ?: 'boatbookingcore' );
		$name = isset( $meta['name'] ) ? $meta['name'] : get_bloginfo( 'name' );

		$lines = array(
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:' . self::PRODID,
			'CALSCALE:GREGORIAN',
			'METHOD:PUBLISH',
			'X-WR-CALNAME:' . $this->escape_text( $name ),
		);

		$stamp = gmdate( 'Ymd\THis\Z' );

		foreach ( $events as $event ) {
			if ( ! $event instanceof IcsEvent ) {
				continue;
			}
			$uid = $event->uid !== '' ? $event->uid : ( 'bbc-' . sha1( $event->start_sql() . $event->end_sql() ) );
			if ( strpos( $uid, '@' ) === false ) {
				$uid .= '@' . $domain;
			}

			$lines[] = 'BEGIN:VEVENT';
			$lines[] = 'UID:' . $this->escape_text( $uid );
			$lines[] = 'DTSTAMP:' . $stamp;

			if ( $event->all_day ) {
				$lines[] = 'DTSTART;VALUE=DATE:' . $event->start_utc->format( 'Ymd' );
				$lines[] = 'DTEND;VALUE=DATE:' . $event->end_utc->format( 'Ymd' );
			} else {
				$lines[] = 'DTSTART:' . $event->start_utc->format( 'Ymd\THis\Z' );
				$lines[] = 'DTEND:' . $event->end_utc->format( 'Ymd\THis\Z' );
			}

			$lines[] = 'SUMMARY:' . $this->escape_text( $event->summary !== '' ? $event->summary : 'Unavailable' );
			$lines[] = 'STATUS:' . ( $event->status !== '' ? $event->status : 'CONFIRMED' );
			$lines[] = 'TRANSP:OPAQUE';
			$lines[] = 'END:VEVENT';
		}

		$lines[] = 'END:VCALENDAR';

		$out = '';
		foreach ( $lines as $line ) {
			$out .= $this->fold( $line ) . "\r\n";
		}
		return $out;
	}

	/**
	 * RFC 5545 §3.1 content-line folding: split lines longer than 75 octets,
	 * continuing with a single leading space. We fold on byte boundaries but
	 * step back to avoid splitting a multibyte UTF-8 sequence.
	 */
	private function fold( $line ) {
		if ( strlen( $line ) <= 75 ) {
			return $line;
		}
		$out   = '';
		$chunk = '';
		$len   = strlen( $line );
		$limit = 74; // leave room; continuation lines get a leading space.
		for ( $i = 0; $i < $len; $i++ ) {
			$chunk .= $line[ $i ];
			if ( strlen( $chunk ) >= $limit ) {
				// Don't split inside a multibyte char: back off to a lead byte.
				$cut = strlen( $chunk );
				while ( $cut > 0 && ( ord( $chunk[ $cut - 1 ] ) & 0xC0 ) === 0x80 ) {
					$cut--;
				}
				if ( $cut <= 0 ) {
					$cut = strlen( $chunk );
				}
				$out  .= ( $out === '' ? '' : "\r\n " ) . substr( $chunk, 0, $cut );
				$chunk = substr( $chunk, $cut );
			}
		}
		if ( $chunk !== '' ) {
			$out .= ( $out === '' ? '' : "\r\n " ) . $chunk;
		}
		return $out;
	}

	/** RFC 5545 TEXT escaping for property values. */
	private function escape_text( $value ) {
		$value = (string) $value;
		$value = str_replace( '\\', '\\\\', $value );
		$value = str_replace( array( "\r\n", "\n", "\r" ), '\\n', $value );
		$value = str_replace( array( ',', ';' ), array( '\\,', '\\;' ), $value );
		return $value;
	}
}
