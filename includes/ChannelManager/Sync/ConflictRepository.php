<?php
/**
 * Channel Manager — Conflict repository.
 *
 * CRUD for `ocean_charter_sync_conflicts`. Inserts are idempotent on
 * `dedupe_key`, so re-running detection never piles up duplicate open rows for
 * the same underlying problem.
 *
 * @package BoatBookingCore\ChannelManager\Sync
 */

namespace BoatBookingCore\ChannelManager\Sync;

use BoatBookingCore\ChannelManager\Activator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ConflictRepository {

	const STATUS_OPEN     = 'open';
	const STATUS_RESOLVED = 'resolved';
	const STATUS_IGNORED  = 'ignored';

	const TYPE_OVERLAP   = 'overlap';
	const TYPE_DUPLICATE = 'duplicate';
	const TYPE_TIMEZONE  = 'timezone';
	const TYPE_STALE     = 'stale_feed';
	const TYPE_IMPORT    = 'import_failed';
	const TYPE_INVALID   = 'invalid_feed';

	private static function table() {
		return Activator::table( Activator::TABLE_SYNC_CONFLICTS );
	}

	/**
	 * Record a conflict if it isn't already open.
	 *
	 * @param array $data { boat_id, connection_id, platform, type, severity,
	 *                      external_uid, local_booking_id, external_block_id,
	 *                      start_utc, end_utc, message, details(array), dedupe_key }
	 * @return int Conflict id (existing or new), 0 on failure.
	 */
	public static function record( array $data ) {
		global $wpdb;
		$table = self::table();

		$dedupe = isset( $data['dedupe_key'] ) && $data['dedupe_key'] !== ''
			? substr( (string) $data['dedupe_key'], 0, 40 )
			: sha1( ( $data['type'] ?? '' ) . '|' . ( $data['boat_id'] ?? 0 ) . '|' . ( $data['external_uid'] ?? '' ) . '|' . ( $data['start_utc'] ?? '' ) );

		// Already tracked and still open? Touch nothing.
		$existing = $wpdb->get_row( $wpdb->prepare(
			"SELECT id, status FROM $table WHERE dedupe_key = %s LIMIT 1",
			$dedupe
		) );
		if ( $existing ) {
			if ( $existing->status === self::STATUS_OPEN ) {
				return (int) $existing->id;
			}
			// Re-open a previously resolved issue that recurred.
			$wpdb->update( $table,
				array( 'status' => self::STATUS_OPEN, 'detected_at' => current_time( 'mysql', true ), 'resolved_at' => null, 'resolved_by' => 0 ),
				array( 'id' => (int) $existing->id ),
				array( '%s', '%s', '%s', '%d' ), array( '%d' )
			);
			return (int) $existing->id;
		}

		$ok = $wpdb->insert( $table, array(
			'boat_id'           => (int) ( $data['boat_id'] ?? 0 ),
			'connection_id'     => (int) ( $data['connection_id'] ?? 0 ),
			'platform'          => substr( (string) ( $data['platform'] ?? '' ), 0, 32 ),
			'type'              => substr( (string) ( $data['type'] ?? '' ), 0, 32 ),
			'severity'          => substr( (string) ( $data['severity'] ?? 'warning' ), 0, 16 ),
			'status'            => self::STATUS_OPEN,
			'dedupe_key'        => $dedupe,
			'external_uid'      => substr( (string) ( $data['external_uid'] ?? '' ), 0, 191 ),
			'local_booking_id'  => (int) ( $data['local_booking_id'] ?? 0 ),
			'external_block_id' => (int) ( $data['external_block_id'] ?? 0 ),
			'start_utc'         => $data['start_utc'] ?? null,
			'end_utc'           => $data['end_utc'] ?? null,
			'message'           => substr( (string) ( $data['message'] ?? '' ), 0, 2000 ),
			'details'           => isset( $data['details'] ) ? wp_json_encode( $data['details'] ) : null,
			'detected_at'       => current_time( 'mysql', true ),
		), array( '%d','%d','%s','%s','%s','%s','%s','%s','%d','%d','%s','%s','%s','%s','%s' ) );

		return $ok ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * @param array $args { boat_id, type, severity, status, per_page, paged }
	 * @return array{rows:array,total:int}
	 */
	public static function query( array $args = array() ) {
		global $wpdb;
		$table = self::table();
		$args  = wp_parse_args( $args, array(
			'status' => self::STATUS_OPEN, 'boat_id' => 0, 'type' => '', 'severity' => '',
			'per_page' => 50, 'paged' => 1,
		) );

		$where = array( '1=1' ); $params = array();
		if ( $args['status'] !== '' )   { $where[] = 'status = %s';   $params[] = $args['status']; }
		if ( (int) $args['boat_id'] )   { $where[] = 'boat_id = %d';  $params[] = (int) $args['boat_id']; }
		if ( $args['type'] !== '' )     { $where[] = 'type = %s';     $params[] = $args['type']; }
		if ( $args['severity'] !== '' ) { $where[] = 'severity = %s'; $params[] = $args['severity']; }

		$where_sql = implode( ' AND ', $where );
		$per_page  = max( 1, (int) $args['per_page'] );
		$offset    = max( 0, ( (int) $args['paged'] - 1 ) * $per_page );

		$count_sql = "SELECT COUNT(*) FROM $table WHERE $where_sql";
		$total     = $params ? (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) : (int) $wpdb->get_var( $count_sql );

		// Critical first, then most recent. CASE (not MySQL-only FIELD) keeps
		// this portable across MySQL and the SQLite adapter used in dev.
		$rows_sql = "SELECT * FROM $table WHERE $where_sql
			ORDER BY (CASE severity WHEN 'critical' THEN 0 WHEN 'warning' THEN 1 ELSE 2 END), detected_at DESC
			LIMIT %d OFFSET %d";
		$rows = $wpdb->get_results( $wpdb->prepare( $rows_sql, array_merge( $params, array( $per_page, $offset ) ) ) );

		return array( 'rows' => $rows ?: array(), 'total' => $total );
	}

	public static function resolve( $id, $user_id = 0, $status = self::STATUS_RESOLVED ) {
		global $wpdb;
		$status = in_array( $status, array( self::STATUS_RESOLVED, self::STATUS_IGNORED ), true ) ? $status : self::STATUS_RESOLVED;
		return $wpdb->update( self::table(),
			array( 'status' => $status, 'resolved_at' => current_time( 'mysql', true ), 'resolved_by' => (int) $user_id ),
			array( 'id' => (int) $id ),
			array( '%s', '%s', '%d' ), array( '%d' )
		);
	}

	/**
	 * Auto-resolve open conflicts for a boat whose dedupe_key is no longer in
	 * the freshly-detected set — i.e. the underlying overlap has cleared.
	 *
	 * @param int      $boat_id
	 * @param string[] $active_keys dedupe keys detected this pass
	 * @param string[] $types       limit to these conflict types
	 */
	public static function resolve_missing( $boat_id, array $active_keys, array $types ) {
		global $wpdb;
		$table = self::table();
		$open  = $wpdb->get_results( $wpdb->prepare(
			"SELECT id, dedupe_key, type FROM $table WHERE boat_id = %d AND status = %s",
			(int) $boat_id, self::STATUS_OPEN
		) );
		$active = array_flip( $active_keys );
		foreach ( (array) $open as $row ) {
			if ( in_array( $row->type, $types, true ) && ! isset( $active[ $row->dedupe_key ] ) ) {
				$wpdb->update( $table,
					array( 'status' => self::STATUS_RESOLVED, 'resolved_at' => current_time( 'mysql', true ) ),
					array( 'id' => (int) $row->id ), array( '%s', '%s' ), array( '%d' )
				);
			}
		}
	}

	public static function count_open() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() . " WHERE status='open'" );
	}

	/** Open counts grouped by severity (dashboard badges). */
	public static function severity_counts() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT severity, COUNT(*) c FROM ' . self::table() . " WHERE status='open' GROUP BY severity" );
		$out  = array( 'critical' => 0, 'warning' => 0, 'info' => 0 );
		foreach ( (array) $rows as $r ) {
			$out[ $r->severity ] = (int) $r->c;
		}
		return $out;
	}
}
