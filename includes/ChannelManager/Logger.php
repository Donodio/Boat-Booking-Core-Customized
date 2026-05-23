<?php
/**
 * Channel Manager — Sync logger.
 *
 * Single chokepoint for writing to `ocean_charter_sync_logs`. Every outbound
 * API call, inbound webhook, queued retry and reconciliation pass logs here.
 * The logger truncates oversized payloads (256KB) so a runaway response
 * cannot blow up the table, and exposes a small query API used by the admin
 * Logs page.
 *
 * @package BoatBookingCore\ChannelManager
 */

namespace BoatBookingCore\ChannelManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Logger {

	const DIRECTION_OUTBOUND = 'outbound';
	const DIRECTION_INBOUND  = 'inbound';

	const STATUS_PENDING = 'pending';
	const STATUS_SUCCESS = 'success';
	const STATUS_FAILURE = 'failure';
	const STATUS_RETRY   = 'retry';

	const MAX_PAYLOAD_BYTES = 262144; // 256 KB

	/**
	 * Persist a log entry. Returns the inserted row id, or 0 on failure.
	 *
	 * @param array $row {
	 *   @type string $channel           e.g. 'clickandboat', 'captain_hub'
	 *   @type string $direction         one of DIRECTION_* (default outbound)
	 *   @type string $event             short slug ('push_block', 'webhook.booking.created' …)
	 *   @type int    $boat_id           optional
	 *   @type int    $booking_id        optional
	 *   @type string $external_id       remote primary key, for cross-referencing
	 *   @type string $status            one of STATUS_*
	 *   @type int    $http_code         HTTP response code if applicable
	 *   @type int    $attempt           attempt count (1-based)
	 *   @type int    $duration_ms       elapsed time
	 *   @type mixed  $request_payload   array/object/string — serialised to JSON
	 *   @type mixed  $response_payload  array/object/string — serialised to JSON
	 *   @type string $error_message
	 * }
	 * @return int
	 */
	public static function log( array $row ) {
		global $wpdb;
		$table = Activator::table( Activator::TABLE_SYNC_LOGS );

		$now    = current_time( 'mysql', true ); // UTC.
		$data   = array(
			'channel'          => isset( $row['channel'] ) ? substr( (string) $row['channel'], 0, 32 ) : '',
			'direction'        => isset( $row['direction'] ) ? $row['direction'] : self::DIRECTION_OUTBOUND,
			'event'            => isset( $row['event'] ) ? substr( (string) $row['event'], 0, 64 ) : '',
			'boat_id'          => isset( $row['boat_id'] ) ? (int) $row['boat_id'] : 0,
			'booking_id'       => isset( $row['booking_id'] ) ? (int) $row['booking_id'] : 0,
			'external_id'      => isset( $row['external_id'] ) ? substr( (string) $row['external_id'], 0, 191 ) : '',
			'status'           => isset( $row['status'] ) ? $row['status'] : self::STATUS_PENDING,
			'http_code'        => isset( $row['http_code'] ) ? (int) $row['http_code'] : 0,
			'attempt'          => isset( $row['attempt'] ) ? max( 1, (int) $row['attempt'] ) : 1,
			'duration_ms'      => isset( $row['duration_ms'] ) ? max( 0, (int) $row['duration_ms'] ) : 0,
			'request_payload'  => self::encode_payload( isset( $row['request_payload'] ) ? $row['request_payload'] : null ),
			'response_payload' => self::encode_payload( isset( $row['response_payload'] ) ? $row['response_payload'] : null ),
			'error_message'    => isset( $row['error_message'] ) ? substr( (string) $row['error_message'], 0, 4096 ) : null,
			'created_at'       => $now,
		);

		$format = array( '%s','%s','%s','%d','%d','%s','%s','%d','%d','%d','%s','%s','%s','%s' );

		$ok = $wpdb->insert( $table, $data, $format );
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Update an existing log row (used when a retry succeeds/fails).
	 */
	public static function update( $log_id, array $fields ) {
		global $wpdb;
		if ( $log_id <= 0 || empty( $fields ) ) {
			return false;
		}
		$table = Activator::table( Activator::TABLE_SYNC_LOGS );

		$update = array();
		$format = array();
		$map    = array(
			'status'           => '%s',
			'http_code'        => '%d',
			'attempt'          => '%d',
			'duration_ms'      => '%d',
			'external_id'      => '%s',
			'error_message'    => '%s',
			'response_payload' => '%s',
		);
		foreach ( $fields as $k => $v ) {
			if ( ! isset( $map[ $k ] ) ) {
				continue;
			}
			if ( $k === 'response_payload' ) {
				$update[ $k ] = self::encode_payload( $v );
			} elseif ( $k === 'error_message' ) {
				$update[ $k ] = substr( (string) $v, 0, 4096 );
			} else {
				$update[ $k ] = $v;
			}
			$format[] = $map[ $k ];
		}
		return $wpdb->update( $table, $update, array( 'id' => (int) $log_id ), $format, array( '%d' ) );
	}

	/** Convenience: log a successful sync in a single call. */
	public static function success( $channel, $event, array $context = array() ) {
		$context['channel'] = $channel;
		$context['event']   = $event;
		$context['status']  = self::STATUS_SUCCESS;
		return self::log( $context );
	}

	/** Convenience: log a failed sync. */
	public static function failure( $channel, $event, $error, array $context = array() ) {
		$context['channel']       = $channel;
		$context['event']         = $event;
		$context['status']        = self::STATUS_FAILURE;
		$context['error_message'] = is_string( $error ) ? $error : wp_json_encode( $error );
		return self::log( $context );
	}

	/**
	 * Query the recent sync log. Supports basic filtering for the admin page.
	 *
	 * @param array $args { channel, status, event, boat_id, booking_id, search, paged, per_page }
	 * @return array{rows:array, total:int}
	 */
	public static function query( array $args = array() ) {
		global $wpdb;
		$table = Activator::table( Activator::TABLE_SYNC_LOGS );

		$args = wp_parse_args( $args, array(
			'channel'    => '',
			'status'     => '',
			'event'      => '',
			'boat_id'    => 0,
			'booking_id' => 0,
			'search'     => '',
			'paged'      => 1,
			'per_page'   => 25,
		) );

		$where  = array( '1=1' );
		$params = array();

		if ( $args['channel'] !== '' ) {
			$where[]  = 'channel = %s';
			$params[] = $args['channel'];
		}
		if ( $args['status'] !== '' ) {
			$where[]  = 'status = %s';
			$params[] = $args['status'];
		}
		if ( $args['event'] !== '' ) {
			$where[]  = 'event = %s';
			$params[] = $args['event'];
		}
		if ( (int) $args['boat_id'] > 0 ) {
			$where[]  = 'boat_id = %d';
			$params[] = (int) $args['boat_id'];
		}
		if ( (int) $args['booking_id'] > 0 ) {
			$where[]  = 'booking_id = %d';
			$params[] = (int) $args['booking_id'];
		}
		if ( $args['search'] !== '' ) {
			$where[]  = '(event LIKE %s OR error_message LIKE %s OR external_id LIKE %s)';
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$params[] = $like; $params[] = $like; $params[] = $like;
		}

		$where_sql = implode( ' AND ', $where );
		$per_page  = max( 1, (int) $args['per_page'] );
		$offset    = max( 0, ( (int) $args['paged'] - 1 ) * $per_page );

		// Total count.
		$count_sql = "SELECT COUNT(*) FROM $table WHERE $where_sql";
		$total     = $params ? (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) : (int) $wpdb->get_var( $count_sql );

		// Page rows.
		$rows_sql = "SELECT * FROM $table WHERE $where_sql ORDER BY id DESC LIMIT %d OFFSET %d";
		$rows     = $wpdb->get_results( $wpdb->prepare( $rows_sql, array_merge( $params, array( $per_page, $offset ) ) ) );

		return array( 'rows' => $rows ? $rows : array(), 'total' => $total );
	}

	/** Daily housekeeping: prune logs older than `$days` days. */
	public static function prune( $days = 90 ) {
		global $wpdb;
		$table  = Activator::table( Activator::TABLE_SYNC_LOGS );
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( max( 1, (int) $days ) * DAY_IN_SECONDS ) );
		return $wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE created_at < %s", $cutoff ) );
	}

	private static function encode_payload( $value ) {
		if ( $value === null ) {
			return null;
		}
		if ( ! is_string( $value ) ) {
			$value = wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		}
		if ( $value === false || $value === null ) {
			return null;
		}
		if ( strlen( $value ) > self::MAX_PAYLOAD_BYTES ) {
			return substr( $value, 0, self::MAX_PAYLOAD_BYTES ) . '…[truncated]';
		}
		return $value;
	}
}
