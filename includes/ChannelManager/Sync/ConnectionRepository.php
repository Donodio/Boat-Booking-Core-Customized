<?php
/**
 * Channel Manager — Connection repository.
 *
 * Sole data-access layer for `ocean_charter_sync_connections`. Hands back typed
 * {@see Connection} objects and owns scheduling bookkeeping (next_run_at,
 * failure backoff) so the rest of the module never touches the raw table.
 *
 * @package BoatBookingCore\ChannelManager\Sync
 */

namespace BoatBookingCore\ChannelManager\Sync;

use BoatBookingCore\ChannelManager\Activator;
use BoatBookingCore\ChannelManager\Sync\Dto\Connection;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ConnectionRepository {

	private static function table() {
		return Activator::table( Activator::TABLE_SYNC_CONNECTIONS );
	}

	/** @return Connection|null */
	public static function find( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', (int) $id ) );
		return $row ? Connection::from_row( $row ) : null;
	}

	/** Lookup an export connection by its public token (constant-time compare). */
	public static function find_by_token( $token ) {
		$token = (string) $token;
		if ( strlen( $token ) < 16 ) {
			return null;
		}
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare(
			'SELECT * FROM ' . self::table() . ' WHERE export_token = %s LIMIT 1',
			$token
		) );
		if ( ! $row || ! hash_equals( (string) $row->export_token, $token ) ) {
			return null;
		}
		return Connection::from_row( $row );
	}

	/** @return Connection[] */
	public static function for_boat( $boat_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT * FROM ' . self::table() . ' WHERE boat_id = %d ORDER BY platform ASC, direction ASC',
			(int) $boat_id
		) );
		return array_map( array( Connection::class, 'from_row' ), $rows ?: array() );
	}

	/**
	 * @param array $args { status, direction, platform, search }
	 * @return Connection[]
	 */
	public static function all( array $args = array() ) {
		global $wpdb;
		$where  = array( '1=1' );
		$params = array();
		if ( ! empty( $args['status'] ) )    { $where[] = 'status = %s';    $params[] = $args['status']; }
		if ( ! empty( $args['direction'] ) ) { $where[] = 'direction = %s'; $params[] = $args['direction']; }
		if ( ! empty( $args['platform'] ) )  { $where[] = 'platform = %s';  $params[] = $args['platform']; }

		$sql = 'SELECT * FROM ' . self::table() . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY boat_id ASC, platform ASC';
		$rows = $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_results( $sql );
		return array_map( array( Connection::class, 'from_row' ), $rows ?: array() );
	}

	/**
	 * Active import connections that are due to run.
	 *
	 * @param int $limit
	 * @return Connection[]
	 */
	public static function due( $limit = 25 ) {
		global $wpdb;
		$now  = current_time( 'mysql', true );
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT * FROM ' . self::table() . "
			 WHERE status = 'active'
			   AND direction IN ('import','both')
			   AND import_url <> ''
			   AND ( next_run_at IS NULL OR next_run_at <= %s )
			 ORDER BY next_run_at ASC
			 LIMIT %d",
			$now,
			max( 1, (int) $limit )
		) );
		return array_map( array( Connection::class, 'from_row' ), $rows ?: array() );
	}

	/**
	 * Insert or update a connection.
	 *
	 * @param array $data Raw input (already capability-checked by caller).
	 * @return int Connection id, or 0 on failure.
	 */
	public static function save( array $data ) {
		global $wpdb;
		$table = self::table();
		$now   = current_time( 'mysql', true );
		$id    = isset( $data['id'] ) ? (int) $data['id'] : 0;

		$import_url = isset( $data['import_url'] ) ? trim( (string) $data['import_url'] ) : '';

		$row = array(
			'boat_id'         => isset( $data['boat_id'] ) ? (int) $data['boat_id'] : 0,
			'platform'        => isset( $data['platform'] ) ? sanitize_key( $data['platform'] ) : 'ical',
			'provider'        => isset( $data['provider'] ) ? sanitize_key( $data['provider'] ) : 'ics',
			'direction'       => in_array( ( $data['direction'] ?? 'import' ), array( 'import', 'export', 'both' ), true ) ? $data['direction'] : 'import',
			'label'           => isset( $data['label'] ) ? sanitize_text_field( $data['label'] ) : '',
			'import_url'      => $import_url,
			'import_url_hash' => $import_url !== '' ? sha1( $import_url ) : '',
			'auto_block'      => ! empty( $data['auto_block'] ) ? 1 : 0,
			'frequency'       => isset( $data['frequency'], Connection::FREQUENCIES[ $data['frequency'] ] ) ? $data['frequency'] : 'hourly',
			'status'          => in_array( ( $data['status'] ?? 'active' ), array( 'active', 'paused', 'disabled' ), true ) ? $data['status'] : 'active',
			'updated_at'      => $now,
		);
		$format = array( '%d','%s','%s','%s','%s','%s','%s','%d','%s','%s','%s' );

		if ( $id > 0 ) {
			$wpdb->update( $table, $row, array( 'id' => $id ), $format, array( '%d' ) );
			return $id;
		}

		// New rows get an export token if they publish a feed.
		$row['export_token'] = ( $row['direction'] === 'export' || $row['direction'] === 'both' ) ? FeedToken::generate() : '';
		$row['next_run_at']  = $now; // run on the next tick
		$row['created_at']   = $now;
		$format[]            = '%s'; // export_token
		$format[]            = '%s'; // next_run_at
		$format[]            = '%s'; // created_at

		$ok = $wpdb->insert( $table, $row, $format );
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	/** Generic field updater (whitelisted). */
	public static function update_fields( $id, array $fields ) {
		global $wpdb;
		$map = array(
			'status' => '%s', 'frequency' => '%s', 'auto_block' => '%d', 'label' => '%s',
			'export_token' => '%s', 'next_run_at' => '%s', 'last_etag' => '%s',
			'last_modified' => '%s', 'last_content_hash' => '%s',
		);
		$update = array();
		$format = array();
		foreach ( $fields as $k => $v ) {
			if ( isset( $map[ $k ] ) ) {
				$update[ $k ] = $v;
				$format[]     = $map[ $k ];
			}
		}
		if ( ! $update ) {
			return false;
		}
		$update['updated_at'] = current_time( 'mysql', true );
		$format[]             = '%s';
		return $wpdb->update( self::table(), $update, array( 'id' => (int) $id ), $format, array( '%d' ) );
	}

	/**
	 * Persist the outcome of an import run and schedule the next one. On
	 * failure we apply exponential backoff (capped) so a dead feed doesn't get
	 * hammered every tick.
	 *
	 * @param int    $id
	 * @param array  $result { success:bool, error:string, etag, last_modified, content_hash, events_imported, stale:bool }
	 */
	public static function record_run( $id, array $result ) {
		global $wpdb;
		$conn = self::find( $id );
		if ( ! $conn ) {
			return false;
		}

		$now     = current_time( 'mysql', true );
		$success = ! empty( $result['success'] );
		$stale   = ! empty( $result['stale'] );

		$failures = $success ? 0 : ( $conn->consecutive_failures + 1 );

		// Next run: normal cadence on success; exponential backoff on failure.
		if ( $success ) {
			$delay = $conn->interval_seconds();
		} else {
			$delay = min( $conn->interval_seconds() * pow( 2, min( $failures, 6 ) ), 6 * HOUR_IN_SECONDS );
		}
		$next_run = gmdate( 'Y-m-d H:i:s', time() + $delay );

		$update = array(
			'last_run_at'          => $now,
			'last_status'          => $success ? 'success' : ( $stale ? 'stale' : 'failure' ),
			'last_error'           => $success ? '' : substr( (string) ( $result['error'] ?? '' ), 0, 1000 ),
			'consecutive_failures' => $failures,
			'next_run_at'          => $next_run,
			'updated_at'           => $now,
		);
		$format = array( '%s','%s','%s','%d','%s','%s' );

		if ( $success ) {
			$update['last_success_at']   = $now;
			$update['last_etag']         = (string) ( $result['etag'] ?? '' );
			$update['last_modified']     = (string) ( $result['last_modified'] ?? '' );
			$update['last_content_hash'] = (string) ( $result['content_hash'] ?? '' );
			$update['events_imported']   = (int) ( $result['events_imported'] ?? $conn->events_imported );
			array_push( $format, '%s', '%s', '%s', '%s', '%d' );
		}

		return $wpdb->update( self::table(), $update, array( 'id' => (int) $id ), $format, array( '%d' ) );
	}

	/** Rotate the export token, instantly revoking the old feed URL. */
	public static function rotate_token( $id ) {
		$token = FeedToken::generate();
		return self::update_fields( $id, array( 'export_token' => $token ) ) ? $token : '';
	}

	public static function delete( $id ) {
		global $wpdb;
		return $wpdb->delete( self::table(), array( 'id' => (int) $id ), array( '%d' ) );
	}

	/** Aggregate health counts for the dashboard. */
	public static function stats() {
		global $wpdb;
		$t = self::table();
		return array(
			'total'       => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t" ),
			'active'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE status='active'" ),
			'failing'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE last_status IN ('failure','stale')" ),
			'import'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE direction IN ('import','both')" ),
			'export'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE direction IN ('export','both')" ),
		);
	}
}
