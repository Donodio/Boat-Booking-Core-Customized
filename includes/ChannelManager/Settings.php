<?php
/**
 * Channel Manager — Settings repository.
 *
 * Data-access layer for per-boat channel configuration and the global
 * Channel Manager option blob (`bbc_cm_settings`). All access to the
 * `ocean_charter_channel_settings` table goes through this class so the
 * encryption invariant is enforced in exactly one place.
 *
 * @package BoatBookingCore\ChannelManager
 */

namespace BoatBookingCore\ChannelManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Settings {

	const OPTION_GLOBAL = 'bbc_cm_settings';

	/**
	 * Fetch a row from the per-boat channel settings table.
	 *
	 * @param int    $boat_id
	 * @param string $channel
	 * @return object|null
	 */
	public static function get_channel_settings( $boat_id, $channel ) {
		global $wpdb;
		$table = Activator::table( Activator::TABLE_CHANNEL_SETTINGS );
		return $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM $table WHERE boat_id = %d AND channel = %s LIMIT 1",
			(int) $boat_id, (string) $channel
		) );
	}

	/**
	 * All channel settings rows for a given boat (admin metabox listing).
	 */
	public static function get_all_for_boat( $boat_id ) {
		global $wpdb;
		$table = Activator::table( Activator::TABLE_CHANNEL_SETTINGS );
		$rows  = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM $table WHERE boat_id = %d",
			(int) $boat_id
		) );
		return $rows ? $rows : array();
	}

	/**
	 * Resolve a local WP boat id from a channel + external boat id.
	 *
	 * @return int 0 when not found.
	 */
	public static function resolve_local_boat_id( $channel, $external_boat_id ) {
		if ( $external_boat_id === '' ) {
			return 0;
		}
		global $wpdb;
		$table = Activator::table( Activator::TABLE_CHANNEL_SETTINGS );
		return (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT boat_id FROM $table WHERE channel = %s AND external_boat_id = %s LIMIT 1",
			(string) $channel, (string) $external_boat_id
		) );
	}

	/** Every boat that has sync enabled on at least one channel. */
	public static function get_active_boats( $channel = '' ) {
		global $wpdb;
		$table = Activator::table( Activator::TABLE_CHANNEL_SETTINGS );
		if ( $channel !== '' ) {
			return $wpdb->get_results( $wpdb->prepare(
				"SELECT * FROM $table WHERE sync_enabled = 1 AND channel = %s",
				$channel
			) );
		}
		return $wpdb->get_results( "SELECT * FROM $table WHERE sync_enabled = 1" );
	}

	/**
	 * Insert/update a per-boat channel row. Encrypts the api key before write.
	 *
	 * @param array $data { boat_id, channel, external_boat_id, api_key (plaintext),
	 *                      sync_enabled, auto_push_enabled, extra (array) }
	 */
	public static function save_channel_settings( array $data ) {
		global $wpdb;
		$table   = Activator::table( Activator::TABLE_CHANNEL_SETTINGS );
		$boat_id = isset( $data['boat_id'] ) ? (int) $data['boat_id'] : 0;
		$channel = isset( $data['channel'] ) ? (string) $data['channel'] : '';

		if ( $boat_id <= 0 || $channel === '' ) {
			return false;
		}

		$existing = self::get_channel_settings( $boat_id, $channel );
		$now      = current_time( 'mysql', true );

		// Only re-encrypt when the caller supplies a fresh plaintext api_key.
		$api_key_enc = $existing ? $existing->api_key_encrypted : '';
		if ( isset( $data['api_key'] ) ) {
			$plain = trim( (string) $data['api_key'] );
			if ( $plain !== '' ) {
				$api_key_enc = Encryption::encrypt( $plain );
			}
		}
		// Allow explicit clearing via api_key_clear flag.
		if ( ! empty( $data['api_key_clear'] ) ) {
			$api_key_enc = '';
		}

		$row = array(
			'boat_id'            => $boat_id,
			'channel'            => $channel,
			'external_boat_id'   => isset( $data['external_boat_id'] ) ? sanitize_text_field( $data['external_boat_id'] ) : ( $existing ? $existing->external_boat_id : '' ),
			'api_key_encrypted'  => $api_key_enc,
			'sync_enabled'       => ! empty( $data['sync_enabled'] ) ? 1 : 0,
			'auto_push_enabled'  => isset( $data['auto_push_enabled'] ) ? ( ! empty( $data['auto_push_enabled'] ) ? 1 : 0 ) : ( $existing ? (int) $existing->auto_push_enabled : 1 ),
			'extra'              => isset( $data['extra'] ) ? wp_json_encode( $data['extra'] ) : ( $existing ? $existing->extra : null ),
			'updated_at'         => $now,
		);
		$format = array( '%d','%s','%s','%s','%d','%d','%s','%s' );

		if ( $existing ) {
			return $wpdb->update( $table, $row, array( 'id' => (int) $existing->id ), $format, array( '%d' ) );
		}

		$row['created_at'] = $now;
		$format[]          = '%s';
		return $wpdb->insert( $table, $row, $format );
	}

	/**
	 * Record the outcome of a sync attempt on a channel row. Powers the
	 * red/yellow/green status indicator in the boat metabox.
	 */
	public static function record_sync_result( $boat_id, $channel, $success, $error = '' ) {
		global $wpdb;
		$table = Activator::table( Activator::TABLE_CHANNEL_SETTINGS );
		$row   = self::get_channel_settings( $boat_id, $channel );
		if ( ! $row ) {
			return false;
		}

		$now    = current_time( 'mysql', true );
		$update = array(
			'last_sync_at'         => $now,
			'last_sync_status'     => $success ? 'success' : 'failure',
			'last_sync_error'      => $success ? null : substr( (string) $error, 0, 1024 ),
			'consecutive_failures' => $success ? 0 : ( (int) $row->consecutive_failures + 1 ),
			'updated_at'           => $now,
		);
		$format = array( '%s','%s','%s','%d','%s' );

		// On success, also clear the circuit breaker.
		if ( $success ) {
			$update['circuit_open_until'] = null;
			$format[]                     = '%s';
		}

		return $wpdb->update( $table, $update, array( 'id' => (int) $row->id ), $format, array( '%d' ) );
	}

	/**
	 * Open the breaker for `$minutes` minutes — sync to this boat+channel
	 * will be skipped until the timer expires.
	 */
	public static function open_circuit( $boat_id, $channel, $minutes ) {
		global $wpdb;
		$table = Activator::table( Activator::TABLE_CHANNEL_SETTINGS );
		$row   = self::get_channel_settings( $boat_id, $channel );
		if ( ! $row ) {
			return false;
		}
		$until = gmdate( 'Y-m-d H:i:s', time() + ( max( 1, (int) $minutes ) * MINUTE_IN_SECONDS ) );
		return $wpdb->update(
			$table,
			array( 'circuit_open_until' => $until, 'updated_at' => current_time( 'mysql', true ) ),
			array( 'id' => (int) $row->id ),
			array( '%s', '%s' ),
			array( '%d' )
		);
	}

	/** Manual reset (admin "close circuit" button). */
	public static function close_circuit( $boat_id, $channel ) {
		global $wpdb;
		$table = Activator::table( Activator::TABLE_CHANNEL_SETTINGS );
		$row   = self::get_channel_settings( $boat_id, $channel );
		if ( ! $row ) {
			return false;
		}
		return $wpdb->update(
			$table,
			array( 'circuit_open_until' => null, 'consecutive_failures' => 0, 'updated_at' => current_time( 'mysql', true ) ),
			array( 'id' => (int) $row->id ),
			array( '%s', '%d', '%s' ),
			array( '%d' )
		);
	}

	/* ---------------------------------------------------------------- */
	/* Global plugin settings (saved in the wp_options bbc_cm_settings) */
	/* ---------------------------------------------------------------- */

	public static function get_global( $key, $default = '' ) {
		$opts = get_option( self::OPTION_GLOBAL, array() );
		return isset( $opts[ $key ] ) ? $opts[ $key ] : $default;
	}

	public static function set_global( $key, $value ) {
		$opts = get_option( self::OPTION_GLOBAL, array() );
		if ( ! is_array( $opts ) ) {
			$opts = array();
		}
		$opts[ $key ] = $value;
		return update_option( self::OPTION_GLOBAL, $opts );
	}

	public static function get_all_global() {
		$opts = get_option( self::OPTION_GLOBAL, array() );
		return is_array( $opts ) ? $opts : array();
	}

	public static function save_all_global( array $values ) {
		// Filter out internal/admin keys that aren't part of the schema.
		$allowed = array(
			'clickandboat_sandbox',
			'clickandboat_api_key',
			'clickandboat_webhook_secret',
			'clickandboat_timeout',
			'captainhub_endpoint',
			'captainhub_api_key',
			'captainhub_webhook_secret',
			'captainhub_enabled',
			'circuit_threshold',
			'circuit_cooldown_minutes',
			'admin_alert_email',
			'log_retention_days',
		);
		$clean = array();
		foreach ( $allowed as $k ) {
			if ( array_key_exists( $k, $values ) ) {
				$v = $values[ $k ];
				if ( in_array( $k, array( 'clickandboat_api_key', 'captainhub_api_key' ), true ) && is_string( $v ) && $v !== '' && strpos( $v, '•' ) === false ) {
					$clean[ $k ] = Encryption::encrypt( $v );
				} elseif ( in_array( $k, array( 'clickandboat_api_key', 'captainhub_api_key' ), true ) && ( ! is_string( $v ) || $v === '' || strpos( $v, '•' ) !== false ) ) {
					// Preserve the existing encrypted value when the form sends a placeholder.
					$existing = self::get_global( $k, '' );
					$clean[ $k ] = $existing;
				} else {
					$clean[ $k ] = is_scalar( $v ) ? sanitize_text_field( (string) $v ) : $v;
				}
			}
		}
		return update_option( self::OPTION_GLOBAL, array_merge( self::get_all_global(), $clean ) );
	}
}
