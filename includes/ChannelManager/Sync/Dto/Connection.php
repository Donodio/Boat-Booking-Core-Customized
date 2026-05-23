<?php
/**
 * Channel Manager — Connection DTO.
 *
 * Typed view over a row of `ocean_charter_sync_connections`. Repositories hand
 * these back instead of raw stdClass rows so services have a stable, documented
 * shape to work against (and so secrets like the export token are never
 * accidentally echoed via a generic var_dump of a $wpdb row).
 *
 * @package BoatBookingCore\ChannelManager\Sync\Dto
 */

namespace BoatBookingCore\ChannelManager\Sync\Dto;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Connection {

	/** @var int */
	public $id = 0;
	/** @var int Local WP boat post id. */
	public $boat_id = 0;
	/** @var string Platform slug: getmyboat|boatsetter|airbnb|clickandboat|ical. */
	public $platform = 'ical';
	/** @var string Provider mechanism: ics|api. */
	public $provider = 'ics';
	/** @var string import|export|both. */
	public $direction = 'import';
	/** @var string */
	public $label = '';
	/** @var string Remote ICS URL (import). */
	public $import_url = '';
	/** @var string Public read-only feed token (export). */
	public $export_token = '';
	/** @var bool Auto-block local availability from imported events. */
	public $auto_block = true;
	/** @var string Cron cadence keyword (e.g. quarter_hourly, hourly, daily). */
	public $frequency = 'hourly';
	/** @var string active|paused|disabled. */
	public $status = 'active';
	/** @var string|null */
	public $last_run_at = null;
	/** @var string|null */
	public $last_success_at = null;
	/** @var string success|failure|stale|''. */
	public $last_status = '';
	/** @var string */
	public $last_error = '';
	/** @var string */
	public $last_etag = '';
	/** @var string */
	public $last_modified = '';
	/** @var string */
	public $last_content_hash = '';
	/** @var int */
	public $consecutive_failures = 0;
	/** @var string|null */
	public $next_run_at = null;
	/** @var int */
	public $events_imported = 0;
	/** @var array Decoded `extra` blob. */
	public $extra = array();

	/** Cadence keyword → seconds. */
	const FREQUENCIES = array(
		'quarter_hourly' => 900,
		'half_hourly'    => 1800,
		'hourly'         => 3600,
		'six_hourly'     => 21600,
		'daily'          => 86400,
	);

	/**
	 * Hydrate from a raw DB row.
	 *
	 * @param object|array $row
	 * @return Connection
	 */
	public static function from_row( $row ) {
		$row = (object) $row;
		$c   = new self();

		$c->id                   = isset( $row->id ) ? (int) $row->id : 0;
		$c->boat_id              = isset( $row->boat_id ) ? (int) $row->boat_id : 0;
		$c->platform             = isset( $row->platform ) ? (string) $row->platform : 'ical';
		$c->provider             = isset( $row->provider ) ? (string) $row->provider : 'ics';
		$c->direction            = isset( $row->direction ) ? (string) $row->direction : 'import';
		$c->label                = isset( $row->label ) ? (string) $row->label : '';
		$c->import_url           = isset( $row->import_url ) ? (string) $row->import_url : '';
		$c->export_token         = isset( $row->export_token ) ? (string) $row->export_token : '';
		$c->auto_block           = isset( $row->auto_block ) ? (bool) $row->auto_block : true;
		$c->frequency            = isset( $row->frequency ) ? (string) $row->frequency : 'hourly';
		$c->status               = isset( $row->status ) ? (string) $row->status : 'active';
		$c->last_run_at          = isset( $row->last_run_at ) ? $row->last_run_at : null;
		$c->last_success_at      = isset( $row->last_success_at ) ? $row->last_success_at : null;
		$c->last_status          = isset( $row->last_status ) ? (string) $row->last_status : '';
		$c->last_error           = isset( $row->last_error ) ? (string) $row->last_error : '';
		$c->last_etag            = isset( $row->last_etag ) ? (string) $row->last_etag : '';
		$c->last_modified        = isset( $row->last_modified ) ? (string) $row->last_modified : '';
		$c->last_content_hash    = isset( $row->last_content_hash ) ? (string) $row->last_content_hash : '';
		$c->consecutive_failures = isset( $row->consecutive_failures ) ? (int) $row->consecutive_failures : 0;
		$c->next_run_at          = isset( $row->next_run_at ) ? $row->next_run_at : null;
		$c->events_imported      = isset( $row->events_imported ) ? (int) $row->events_imported : 0;
		$c->extra                = ! empty( $row->extra ) ? (array) json_decode( $row->extra, true ) : array();

		return $c;
	}

	public function is_import() {
		return $this->direction === 'import' || $this->direction === 'both';
	}

	public function is_export() {
		return $this->direction === 'export' || $this->direction === 'both';
	}

	/** Polling cadence in seconds, defaulting to hourly for unknown keywords. */
	public function interval_seconds() {
		return isset( self::FREQUENCIES[ $this->frequency ] ) ? self::FREQUENCIES[ $this->frequency ] : 3600;
	}

	/**
	 * Timezone used to interpret floating/all-day times for this connection.
	 * Per-boat override via the `bbc_cm_connection_timezone` filter; site zone
	 * otherwise.
	 *
	 * @return string IANA timezone name.
	 */
	public function timezone() {
		$tz = wp_timezone_string();
		return (string) apply_filters( 'bbc_cm_connection_timezone', $tz ?: 'UTC', $this );
	}
}
