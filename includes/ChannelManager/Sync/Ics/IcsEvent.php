<?php
/**
 * Channel Manager — ICS event DTO.
 *
 * Immutable value object representing one normalized calendar event, used by
 * both the parser (inbound) and generator (outbound). All datetimes are stored
 * in UTC; `all_day` and `floating` carry the provenance needed for correct
 * rendering and timezone-conflict detection.
 *
 * @package BoatBookingCore\ChannelManager\Sync\Ics
 */

namespace BoatBookingCore\ChannelManager\Sync\Ics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class IcsEvent {

	/** @var string Stable iCalendar UID. */
	public $uid;

	/** @var \DateTimeImmutable Start instant in UTC. */
	public $start_utc;

	/** @var \DateTimeImmutable End instant in UTC (exclusive). */
	public $end_utc;

	/** @var string Human summary (may be empty for privacy-stripped feeds). */
	public $summary;

	/** @var string CONFIRMED | TENTATIVE | CANCELLED. */
	public $status;

	/** @var bool VALUE=DATE event (no time component). */
	public $all_day;

	/** @var bool DTSTART had neither a TZID nor a trailing Z (floating time). */
	public $floating;

	/** @var string Originating external booking id, when derivable. */
	public $external_booking_id;

	/**
	 * @param string             $uid
	 * @param \DateTimeImmutable $start_utc
	 * @param \DateTimeImmutable $end_utc
	 * @param string             $summary
	 * @param string             $status
	 * @param bool               $all_day
	 * @param bool               $floating
	 * @param string             $external_booking_id
	 */
	public function __construct( $uid, \DateTimeImmutable $start_utc, \DateTimeImmutable $end_utc, $summary = '', $status = 'CONFIRMED', $all_day = false, $floating = false, $external_booking_id = '' ) {
		$this->uid                 = (string) $uid;
		$this->start_utc           = $start_utc;
		$this->end_utc             = $end_utc;
		$this->summary             = (string) $summary;
		$this->status              = strtoupper( (string) $status );
		$this->all_day             = (bool) $all_day;
		$this->floating            = (bool) $floating;
		$this->external_booking_id = (string) $external_booking_id;
	}

	/** 'Y-m-d H:i:s' UTC for direct insertion into the external_blocks table. */
	public function start_sql() {
		return $this->start_utc->format( 'Y-m-d H:i:s' );
	}

	public function end_sql() {
		return $this->end_utc->format( 'Y-m-d H:i:s' );
	}

	/** Whether the event marks unavailability (i.e. should block dates). */
	public function is_cancelled() {
		return $this->status === 'CANCELLED';
	}

	/**
	 * Content fingerprint for incremental sync. A change in any meaningful
	 * field flips the hash so the importer knows to update the stored block.
	 *
	 * @return string 40-char sha1.
	 */
	public function source_hash() {
		return sha1( implode( '|', array(
			$this->uid,
			$this->start_sql(),
			$this->end_sql(),
			$this->summary,
			$this->status,
			$this->all_day ? '1' : '0',
		) ) );
	}
}
