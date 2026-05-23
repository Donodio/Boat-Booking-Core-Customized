<?php
/**
 * Channel Manager — Activator
 *
 * Creates the three Channel Manager tables on activation (idempotent via dbDelta)
 * and ships forward-compatible schema migrations for installs upgrading from
 * earlier versions of the add-on.
 *
 * Tables:
 *   - {prefix}ocean_charter_external_blocks   Availability blocks pulled from external channels (a.k.a. imported_events).
 *   - {prefix}ocean_charter_sync_logs         Append-only audit log of every API call and webhook.
 *   - {prefix}ocean_charter_channel_settings  Per-boat channel configuration (Click&Boat ID, encrypted key, toggles).
 *   - {prefix}ocean_charter_sync_connections  ICS feed connections (import URL / export token) per boat + platform.
 *   - {prefix}ocean_charter_sync_conflicts    Detected sync conflicts (overlaps, stale feeds, timezone, duplicates).
 *   - {prefix}ocean_charter_sync_jobs         Lightweight, queue-compatible job table driving WP-Cron sync runs.
 *
 * @package BoatBookingCore\ChannelManager
 */

namespace BoatBookingCore\ChannelManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Activator {

	const DB_VERSION_OPTION = 'bbc_cm_db_version';
	// 1.1.0 — adds the ICS Calendar Synchronization tables + external_blocks columns.
	const DB_VERSION        = '1.1.0';

	const TABLE_EXTERNAL_BLOCKS   = 'ocean_charter_external_blocks';
	const TABLE_SYNC_LOGS         = 'ocean_charter_sync_logs';
	const TABLE_CHANNEL_SETTINGS  = 'ocean_charter_channel_settings';
	const TABLE_SYNC_CONNECTIONS  = 'ocean_charter_sync_connections';
	const TABLE_SYNC_CONFLICTS    = 'ocean_charter_sync_conflicts';
	const TABLE_SYNC_JOBS         = 'ocean_charter_sync_jobs';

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
			self::TABLE_SYNC_CONNECTIONS,
			self::TABLE_SYNC_CONFLICTS,
			self::TABLE_SYNC_JOBS,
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
		$sync_connections = self::table( self::TABLE_SYNC_CONNECTIONS );
		$sync_conflicts   = self::table( self::TABLE_SYNC_CONFLICTS );
		$sync_jobs        = self::table( self::TABLE_SYNC_JOBS );

		// External availability blocks pulled from channel APIs.
		// All datetimes stored in UTC. external_uid uniqueness per channel prevents
		// duplicate blocks if a webhook is retried.
		$sql_external_blocks = "CREATE TABLE $external_blocks (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			boat_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			channel varchar(32) NOT NULL DEFAULT '',
			connection_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			external_uid varchar(191) NOT NULL DEFAULT '',
			external_booking_id varchar(191) NOT NULL DEFAULT '',
			start_utc datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			end_utc datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			summary varchar(255) NOT NULL DEFAULT '',
			block_type varchar(20) NOT NULL DEFAULT 'booking',
			status varchar(20) NOT NULL DEFAULT 'active',
			source_hash char(40) NOT NULL DEFAULT '',
			last_seen_at datetime NULL,
			payload longtext NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY channel_external_uid (channel, external_uid),
			KEY boat_id (boat_id),
			KEY connection_id (connection_id),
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

		// ICS feed connections (a.k.a. sync_connections). One row per
		// boat + platform + direction. import_url is the remote ICS to pull;
		// export_token authorises the public read-only feed we publish.
		// Scheduling state (frequency, next_run_at, backoff) lives here so a
		// single cron tick can scan for due feeds without a per-run job row.
		$sql_sync_connections = "CREATE TABLE $sync_connections (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			boat_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			platform varchar(32) NOT NULL DEFAULT 'ical',
			provider varchar(32) NOT NULL DEFAULT 'ics',
			direction varchar(16) NOT NULL DEFAULT 'import',
			label varchar(191) NOT NULL DEFAULT '',
			import_url text NULL,
			import_url_hash char(40) NOT NULL DEFAULT '',
			export_token varchar(64) NOT NULL DEFAULT '',
			auto_block tinyint(1) NOT NULL DEFAULT 1,
			frequency varchar(20) NOT NULL DEFAULT 'hourly',
			status varchar(20) NOT NULL DEFAULT 'active',
			last_run_at datetime NULL,
			last_success_at datetime NULL,
			last_status varchar(20) NOT NULL DEFAULT '',
			last_error text NULL,
			last_etag varchar(191) NOT NULL DEFAULT '',
			last_modified varchar(191) NOT NULL DEFAULT '',
			last_content_hash char(40) NOT NULL DEFAULT '',
			consecutive_failures int(10) UNSIGNED NOT NULL DEFAULT 0,
			next_run_at datetime NULL,
			events_imported int(10) UNSIGNED NOT NULL DEFAULT 0,
			extra longtext NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY boat_id (boat_id),
			KEY platform (platform),
			KEY status (status),
			KEY direction (direction),
			KEY next_run_at (next_run_at),
			KEY export_token (export_token),
			KEY import_url_hash (import_url_hash)
		) $charset_collate;";

		// Detected conflicts. dedupe_key keeps re-running detection idempotent:
		// the same overlap won't spawn a second open row.
		$sql_sync_conflicts = "CREATE TABLE $sync_conflicts (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			boat_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			connection_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			platform varchar(32) NOT NULL DEFAULT '',
			type varchar(32) NOT NULL DEFAULT '',
			severity varchar(16) NOT NULL DEFAULT 'warning',
			status varchar(16) NOT NULL DEFAULT 'open',
			dedupe_key char(40) NOT NULL DEFAULT '',
			external_uid varchar(191) NOT NULL DEFAULT '',
			local_booking_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			external_block_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			start_utc datetime NULL,
			end_utc datetime NULL,
			message text NULL,
			details longtext NULL,
			detected_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			resolved_at datetime NULL,
			resolved_by bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY dedupe_key (dedupe_key),
			KEY boat_id (boat_id),
			KEY status (status),
			KEY type (type),
			KEY severity (severity)
		) $charset_collate;";

		// Queue-compatible job table. WP-Cron drains it today; swapping in
		// Action Scheduler or a real queue later only changes the runner.
		$sql_sync_jobs = "CREATE TABLE $sync_jobs (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			connection_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			boat_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			job_type varchar(32) NOT NULL DEFAULT 'import',
			status varchar(16) NOT NULL DEFAULT 'queued',
			priority tinyint(3) UNSIGNED NOT NULL DEFAULT 10,
			attempts tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
			max_attempts tinyint(3) UNSIGNED NOT NULL DEFAULT 5,
			run_after datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			locked_until datetime NULL,
			locked_by varchar(191) NOT NULL DEFAULT '',
			last_error text NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			completed_at datetime NULL,
			PRIMARY KEY  (id),
			KEY status_run_after (status, run_after),
			KEY connection_id (connection_id),
			KEY boat_id (boat_id)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql_external_blocks );
		dbDelta( $sql_sync_logs );
		dbDelta( $sql_channel_settings );
		dbDelta( $sql_sync_connections );
		dbDelta( $sql_sync_conflicts );
		dbDelta( $sql_sync_jobs );

		if ( $wpdb->last_error && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'BBC Channel Manager DB error: ' . $wpdb->last_error );
		}
	}
}
