<?php
/**
 * Channel Manager — RFC 5545 ICS parser.
 *
 * A defensive, dependency-free iCalendar reader scoped to what a channel
 * manager needs: VEVENT blocks with DTSTART / DTEND / DURATION / UID / SUMMARY
 * / STATUS. It never trusts the input — feeds from Airbnb, GetMyBoat, Boatsetter
 * and Click&Boat all differ subtly, so anything unparseable is skipped rather
 * than fatal.
 *
 * Timezone handling (the part everyone gets wrong):
 *   - `VALUE=DATE`            → all-day; midnight..midnight in the default TZ.
 *   - trailing `Z`           → already UTC.
 *   - `TZID=Area/City`       → parsed in that zone, converted to UTC.
 *   - bare local datetime    → "floating"; interpreted in the connection's
 *                              default timezone and flagged so the conflict
 *                              detector can warn about ambiguity.
 *
 * @package BoatBookingCore\ChannelManager\Sync\Ics
 */

namespace BoatBookingCore\ChannelManager\Sync\Ics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IcsParser {

	/** @var \DateTimeZone Default zone for floating / all-day values. */
	private $default_tz;

	/** Hard cap on events parsed from a single feed (defensive). */
	const MAX_EVENTS = 5000;

	/**
	 * @param string $default_timezone IANA name, e.g. 'Europe/Athens'. Falls
	 *                                  back to UTC when invalid.
	 */
	public function __construct( $default_timezone = 'UTC' ) {
		try {
			$this->default_tz = new \DateTimeZone( $default_timezone ?: 'UTC' );
		} catch ( \Exception $e ) {
			$this->default_tz = new \DateTimeZone( 'UTC' );
		}
	}

	/**
	 * Parse a raw ICS document into normalized events.
	 *
	 * @param string $ics
	 * @return IcsEvent[]
	 */
	public function parse( $ics ) {
		if ( ! is_string( $ics ) || stripos( $ics, 'BEGIN:VCALENDAR' ) === false ) {
			return array();
		}

		$lines  = $this->unfold( $ics );
		$events = array();
		$in     = false;
		$buf    = array();

		foreach ( $lines as $line ) {
			$upper = strtoupper( $line );
			if ( $upper === 'BEGIN:VEVENT' ) {
				$in  = true;
				$buf = array();
				continue;
			}
			if ( $upper === 'END:VEVENT' ) {
				$in    = false;
				$event = $this->build_event( $buf );
				if ( $event ) {
					$events[] = $event;
				}
				if ( count( $events ) >= self::MAX_EVENTS ) {
					break;
				}
				continue;
			}
			if ( $in ) {
				$parsed = $this->parse_line( $line );
				if ( $parsed ) {
					// Keep the first occurrence of single-value props; DTSTART/DTEND once.
					$buf[] = $parsed;
				}
			}
		}

		return $events;
	}

	/**
	 * RFC 5545 §3.1 line unfolding: a CRLF followed by a space or tab is a
	 * continuation of the previous line. We normalise all line endings first.
	 *
	 * @return string[]
	 */
	private function unfold( $ics ) {
		$ics   = str_replace( array( "\r\n", "\r" ), "\n", $ics );
		// Remove fold: newline + (space|tab).
		$ics   = preg_replace( "/\n[ \t]/", '', $ics );
		$lines = explode( "\n", $ics );
		return array_values( array_filter( array_map( 'trim', $lines ), function ( $l ) {
			return $l !== '';
		} ) );
	}

	/**
	 * Split "NAME;PARAM=x;PARAM2=y:VALUE" into a structured array.
	 *
	 * @return array{name:string,params:array,value:string}|null
	 */
	private function parse_line( $line ) {
		$colon = strpos( $line, ':' );
		if ( $colon === false ) {
			return null;
		}
		$head  = substr( $line, 0, $colon );
		$value = substr( $line, $colon + 1 );

		$parts  = explode( ';', $head );
		$name   = strtoupper( array_shift( $parts ) );
		$params = array();
		foreach ( $parts as $p ) {
			$eq = strpos( $p, '=' );
			if ( $eq === false ) {
				continue;
			}
			$pname            = strtoupper( substr( $p, 0, $eq ) );
			$pval             = trim( substr( $p, $eq + 1 ), '"' );
			$params[ $pname ] = $pval;
		}

		return array( 'name' => $name, 'params' => $params, 'value' => $value );
	}

	/**
	 * Assemble an IcsEvent from a VEVENT's property lines.
	 *
	 * @param array[] $props
	 * @return IcsEvent|null
	 */
	private function build_event( array $props ) {
		$uid     = '';
		$summary = '';
		$status  = 'CONFIRMED';
		$ext_id  = '';
		$dtstart = null; // array{dt:\DateTimeImmutable, all_day:bool, floating:bool}
		$dtend   = null;
		$duration_spec = '';

		foreach ( $props as $p ) {
			switch ( $p['name'] ) {
				case 'UID':
					$uid = $this->unescape( $p['value'] );
					break;
				case 'SUMMARY':
					$summary = $this->unescape( $p['value'] );
					break;
				case 'STATUS':
					$status = strtoupper( trim( $p['value'] ) );
					break;
				case 'DTSTART':
					$dtstart = $this->parse_datetime( $p['value'], $p['params'] );
					break;
				case 'DTEND':
					$dtend = $this->parse_datetime( $p['value'], $p['params'] );
					break;
				case 'DURATION':
					$duration_spec = trim( $p['value'] );
					break;
				case 'X-BOOKING-ID':
				case 'X-EXTERNAL-ID':
					$ext_id = $this->unescape( $p['value'] );
					break;
			}
		}

		if ( ! $dtstart ) {
			return null; // No usable start — unrenderable, skip.
		}

		// Resolve the end instant.
		if ( $dtend ) {
			$end = $dtend['dt'];
		} elseif ( $duration_spec !== '' ) {
			$end = $this->apply_duration( $dtstart['dt'], $duration_spec );
		} elseif ( $dtstart['all_day'] ) {
			$end = $dtstart['dt']->modify( '+1 day' ); // DATE with no DTEND = single day.
		} else {
			$end = $dtstart['dt']; // Zero-length; harmless for overlap maths.
		}

		// Guard against inverted ranges from malformed feeds.
		if ( $end < $dtstart['dt'] ) {
			$end = $dtstart['dt'];
		}

		if ( $uid === '' ) {
			// Synthesise a stable UID so dedup still works on feeds that omit it.
			$uid = 'bbc-' . sha1( $dtstart['dt']->format( 'c' ) . '|' . $end->format( 'c' ) . '|' . $summary );
		}

		return new IcsEvent(
			$uid,
			$dtstart['dt'],
			$end,
			$summary,
			$status,
			$dtstart['all_day'],
			$dtstart['floating'],
			$ext_id
		);
	}

	/**
	 * Parse a DATE / DATE-TIME value into a UTC instant + provenance flags.
	 *
	 * @return array{dt:\DateTimeImmutable, all_day:bool, floating:bool}|null
	 */
	private function parse_datetime( $value, array $params ) {
		$value = trim( $value );
		$is_date = ( isset( $params['VALUE'] ) && strtoupper( $params['VALUE'] ) === 'DATE' )
			|| preg_match( '/^\d{8}$/', $value );

		try {
			if ( $is_date ) {
				$dt = \DateTimeImmutable::createFromFormat( '!Ymd', substr( $value, 0, 8 ), $this->default_tz );
				if ( ! $dt ) {
					return null;
				}
				return array(
					'dt'       => $dt->setTimezone( new \DateTimeZone( 'UTC' ) ),
					'all_day'  => true,
					'floating' => false,
				);
			}

			// DATE-TIME forms: 20260714T140000 [Z]
			$floating = false;
			if ( substr( $value, -1 ) === 'Z' ) {
				$tz   = new \DateTimeZone( 'UTC' );
				$core = substr( $value, 0, -1 );
			} elseif ( isset( $params['TZID'] ) ) {
				$tz   = $this->safe_zone( $params['TZID'] );
				$core = $value;
			} else {
				$tz       = $this->default_tz;
				$core     = $value;
				$floating = true;
			}

			$dt = \DateTimeImmutable::createFromFormat( 'Ymd\THis', $core, $tz );
			if ( ! $dt ) {
				// Some feeds emit seconds-less values.
				$dt = \DateTimeImmutable::createFromFormat( 'Ymd\THi', $core, $tz );
			}
			if ( ! $dt ) {
				return null;
			}

			return array(
				'dt'       => $dt->setTimezone( new \DateTimeZone( 'UTC' ) ),
				'all_day'  => false,
				'floating' => $floating,
			);
		} catch ( \Exception $e ) {
			return null;
		}
	}

	/** RFC 5545 DURATION (e.g. P3DT2H) applied to a start instant. */
	private function apply_duration( \DateTimeImmutable $start, $spec ) {
		try {
			$negative = strpos( $spec, '-' ) === 0;
			$spec     = ltrim( $spec, '+-' );
			$interval = new \DateInterval( $spec );
			return $negative ? $start->sub( $interval ) : $start->add( $interval );
		} catch ( \Exception $e ) {
			return $start->modify( '+1 day' );
		}
	}

	private function safe_zone( $tzid ) {
		try {
			return new \DateTimeZone( $tzid );
		} catch ( \Exception $e ) {
			return $this->default_tz;
		}
	}

	/** Reverse RFC 5545 TEXT escaping. */
	private function unescape( $value ) {
		$value = str_replace( array( '\\n', '\\N' ), "\n", $value );
		$value = str_replace( array( '\\,', '\\;', '\\\\' ), array( ',', ';', '\\' ), $value );
		return trim( $value );
	}
}
