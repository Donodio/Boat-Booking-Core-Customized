<?php
/**
 * Channel Manager — Activator
 *
 * Creates the three Channel Manager tables on activation (idempotent via dbDelta)
 * and ships forward-compatible schema migrations for installs upgrading from
 * earlier versions of the add-on.
 *
 * Tables:
 *   - {prefix}ocean_charter_external_blocks   Availability blocks pulled from external channels.
 *   - {prefix}ocean_charter_sync_logs         Append-only audit log of every API call and webhook.
 *   - {prefix}ocean_charter_channel_settings  Per-boat channel configuration (Click&Boat ID, encrypted key, toggles).
 *
 * @package BoatBookingCore\ChannelManager
 */

namespace BoatBookingCore\ChannelManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Activator {

	const DB_VERSION_OPTION = 'bbc_cm_db_version';
	const DB_VERSION        = '1.0.0';

	const TABLE_EXTERNAL_BLOCKS   = 'ocean_charter_external_blocks';
	const TABLE_SYNC_LOGS         = 'ocean_charter_sync_logs';
	const TABLE_CHANNEL_SETTINGS  = 'ocean_charter_channel_settings';

	/**
	 * Run on plugin activation.
	 */
	public static function activate() {
		self::create_tables();
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * Idempotent table check — call on every admin page load so a corrupted
	 * schema gets healed without forcing a full reactivation.
	 */
	public static function maybe_upgrade() {
		$installed = get_option( self::DB_VERSION_OPTION );
		if ( $installed === self::DB_VERSION ) {
			return;
		}
		self::create_tables();
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * Fully-qualified table name helper.
	 *
	 * @param string $key One of the TABLE_* constants.
	 */
	public static function table( $key ) {
		global $wpdb;
		return $wpdb->prefix . $key;
	}

	/**
	 * Drop tables on uninstall — only invoked from the plugin's uninstall
	 * cleanup hook when "delete data on uninstall" is enabled.
	 */
	public static function drop_tables() {
		global $wpdb;
		foreach ( array(
			self::TABLE_EXTERNAL_BLOCKS,
			self::TABLE_SYNC_LOGS,
			self::TABLE_CHANNEL_SETTINGS,
		) as $tbl ) {
			$table = $wpdb->prefix . $tbl;
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( "DROP TABLE IF EXISTS `$table`" );
		}
		delete_option( self::DB_VERSION_OPTION );
	}

	private static function create_tables() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		$external_blocks  = self::table( self::TABLE_EXTERNAL_BLOCKS );
		$sync_logs        = self::table( self::TABLE_SYNC_LOGS );
		$channel_settings = self::table( self::TABLE_CHANNEL_SETTINGS );

		// External availability blocks pulled from channel APIs.
		// All datetimes stored in UTC. external_uid uniqueness per channel prevents
		// duplicate blocks if a webhook is retried.
		$sql_external_blocks = "CREATE TABLE $external_blocks (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			boat_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			channel varchar(32) NOT NULL DEFAULT '',
			external_uid varchar(191) NOT NULL DEFAULT '',
			external_booking_id varchar(191) NOT NULL DEFAULT '',
			start_utc datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			end_utc datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			block_type varchar(20) NOT NULL DEFAULT 'booking',
			status varchar(20) NOT NULL DEFAULT 'active',
			payload longtext NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY channel_external_uid (channel, external_uid),
			KEY boat_id (boat_id),
			KEY status (status),
			KEY start_utc (start_utc),
			KEY end_utc (end_utc)
		) $charset_collate;";

		// Append-only sync log. Truncated by a daily housekeeping job (kept 90 days).
		// payload + response stored as raw JSON for forensic replay.
		$sql_sync_logs = "CREATE TABLE $sync_logs (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			channel varchar(32) NOT NULL DEFAULT '',
			direction varchar(16) NOT NULL DEFAULT 'outbound',
			event varchar(64) NOT NULL DEFAULT '',
			boat_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			booking_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			external_id varchar(191) NOT NULL DEFAULT '',
			status varchar(16) NOT NULL DEFAULT 'pending',
			http_code smallint(5) UNSIGNED NOT NULL DEFAULT 0,
			attempt tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
			duration_ms int(10) UNSIGNED NOT NULL DEFAULT 0,
			request_payload longtext NULL,
			response_payload longtext NULL,
			error_message text NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY channel (channel),
			KEY event (event),
			KEY boat_id (boat_id),
			KEY booking_id (booking_id),
			KEY status (status),
			KEY created_at (created_at)
		) $charset_collate;";

		// Per-boat channel configuration. api_key is stored encrypted; never
		// emit raw values from this table to the front-end.
		$sql_channel_settings = "CREATE TABLE $channel_settings (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			boat_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			channel varchar(32) NOT NULL DEFAULT '',
			external_boat_id varchar(191) NOT NULL DEFAULT '',
			api_key_encrypted text NULL,
			sync_enabled tinyint(1) NOT NULL DEFAULT 0,
			auto_push_enabled tinyint(1) NOT NULL DEFAULT 1,
			last_sync_at datetime NULL,
			last_sync_status varchar(20) NOT NULL DEFAULT '',
			last_sync_error text NULL,
			consecutive_failures int(10) UNSIGNED NOT NULL DEFAULT 0,
			circuit_open_until datetime NULL,
			extra longtext NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY boat_channel (boat_id, channel),
			KEY channel (channel),
			KEY sync_enabled (sync_enabled)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql_external_blocks );
		dbDelta( $sql_sync_logs );
		dbDelta( $sql_channel_settings );

		if ( $wpdb->last_error && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'BBC Channel Manager DB error: ' . $wpdb->last_error );
		}
	}
}
