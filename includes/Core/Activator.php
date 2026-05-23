<?php

namespace BoatBookingCore\Core;

/**
 * Fired during plugin activation
 */
class Activator {

	public static function activate() {
		// Create custom database tables
		self::create_tables();

		// Apply schema migrations for existing installs (columns added in later versions)
		self::update_table_schema();

		// Schedule cron jobs
		\BoatBookingCore\Notifications\CronJobs::schedule_cron_jobs();
		
		// Register post type before flushing
		$boat_cpt = new \BoatBookingCore\Models\BoatCPT();
		$boat_cpt->register_cpt();
		
		// Flush rewrite rules for CPT
		flush_rewrite_rules();
		
		// Mark rewrite rules as flushed
		update_option( 'bbc_rewrite_version', '1.0' );
		
		// NOTE: Pages are no longer created automatically.
		// Use the Settings page to create required pages manually.
		// @deprecated 2.0.0 Pages must be created via Settings > Pages
	}

	/**
	 * DEPRECATED: Page creation methods have been moved to Settings class.
	 * Pages should now be created via the admin Settings page.
	 * 
	 * @deprecated 2.0.0 Use \BoatBookingCore\Admin\Settings::create_page() instead
	 */
	public static function create_boats_page() {
		_deprecated_function( __METHOD__, '2.0.0', '\BoatBookingCore\Admin\Settings::create_page()' );
	}

	/**
	 * DEPRECATED: Use Settings page to create pages.
	 * 
	 * @deprecated 2.0.0 Use \BoatBookingCore\Admin\Settings::create_page() instead
	 */
	public static function create_thank_you_page() {
		_deprecated_function( __METHOD__, '2.0.0', '\BoatBookingCore\Admin\Settings::create_page()' );
	}

	private static function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// Always use standard MySQL syntax. The sqlite-database-integration adapter
		// translates MySQL to SQLite automatically AND registers column metadata.
		// Never use SQLite-specific syntax (INTEGER PRIMARY KEY AUTOINCREMENT) here
		// because it bypasses the adapter's information schema registration, causing
		// subsequent INSERT/UPDATE queries to fail with "Table doesn't exist".

		// Drop any tables that exist in SQLite but are broken (missing adapter metadata).
		foreach ( array( 'bbc_bookings', 'bbc_availability', 'bbc_reviews' ) as $tbl ) {
			$table = $wpdb->prefix . $tbl;
			$wpdb->suppress_errors( true );
			$wpdb->get_var( "SELECT COUNT(*) FROM `$table`" );
			$broken = ! empty( $wpdb->last_error );
			$wpdb->suppress_errors( false );
			if ( $broken ) {
				$wpdb->query( "DROP TABLE IF EXISTS `$table`" );
			}
		}

		// Bookings Table
		$table_bookings = $wpdb->prefix . 'bbc_bookings';
		$sql_bookings = "CREATE TABLE $table_bookings (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			boat_id bigint(20) NOT NULL DEFAULT 0,
			item_type varchar(20) NOT NULL DEFAULT 'boat',
			item_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
			user_id bigint(20) NOT NULL DEFAULT 0,
			guest_email varchar(100) NOT NULL DEFAULT '',
			guest_name varchar(100) NOT NULL DEFAULT '',
			guest_phone varchar(20) NOT NULL DEFAULT '',
			start_date datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			end_date datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			status varchar(20) NOT NULL DEFAULT 'pending',
			payment_status varchar(20) NOT NULL DEFAULT 'unpaid',
			total_price decimal(10,2) NOT NULL DEFAULT 0.00,
			paid_amount decimal(10,2) NOT NULL DEFAULT 0.00,
			transaction_id varchar(100) NOT NULL DEFAULT '',
			booking_reference varchar(20) NOT NULL DEFAULT '',
			reminder_sent tinyint(1) NOT NULL DEFAULT 0,
			confirmation_sent tinyint(1) NOT NULL DEFAULT 0,
			confirmation_email_sent datetime NULL,
			notes text NOT NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY boat_id (boat_id),
			KEY status (status),
			KEY start_date (start_date),
			KEY guest_email (guest_email)
		) $charset_collate;";

		// Availability Table
		$table_availability = $wpdb->prefix . 'bbc_availability';
		$sql_availability = "CREATE TABLE $table_availability (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			boat_id bigint(20) NOT NULL DEFAULT 0,
			start_date datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			end_date datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			type varchar(20) NOT NULL DEFAULT 'manual',
			booking_id bigint(20) NOT NULL DEFAULT 0,
			reason varchar(255) NOT NULL DEFAULT '',
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY boat_id (boat_id),
			KEY type (type)
		) $charset_collate;";

		// Reviews Table
		$table_reviews = $wpdb->prefix . 'bbc_reviews';
		$sql_reviews = "CREATE TABLE $table_reviews (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			boat_id bigint(20) NOT NULL DEFAULT 0,
			booking_id bigint(20) NOT NULL DEFAULT 0,
			user_id bigint(20) NOT NULL DEFAULT 0,
			guest_name varchar(100) NOT NULL DEFAULT '',
			guest_email varchar(100) NOT NULL DEFAULT '',
			rating tinyint(1) NOT NULL DEFAULT 5,
			title varchar(255) NOT NULL DEFAULT '',
			review text NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY boat_id (boat_id),
			KEY status (status)
		) $charset_collate;";

		require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
		
		// Use dbDelta for proper table creation/updates
		dbDelta( $sql_bookings );
		dbDelta( $sql_availability );
		dbDelta( $sql_reviews );

		// Log activation
		update_option( 'bbc_db_version', BOAT_BOOKING_CORE_VERSION );
		
		// Check for errors
		if ( $wpdb->last_error ) {
			error_log( 'BBC Database Error: ' . $wpdb->last_error );
		}
	}
	
	/**
	 * Apply schema migrations for columns added after the initial release.
	 * Only runs on plugin activation, not on every request.
	 * All errors are suppressed to prevent AJAX corruption.
	 */
	private static function update_table_schema() {
		global $wpdb;

		$table_bookings = $wpdb->prefix . 'bbc_bookings';

		$wpdb->suppress_errors( true );

		// guest_phone — added in 1.x
		$col = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM information_schema.columns WHERE table_name = %s AND column_name = 'guest_phone'",
			$table_bookings
		) );
		if ( (int) $col === 0 ) {
			$wpdb->query( "ALTER TABLE $table_bookings ADD COLUMN guest_phone varchar(20) DEFAULT '' AFTER guest_name" );
		}

		// transaction_id — added in 1.x
		$col = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM information_schema.columns WHERE table_name = %s AND column_name = 'transaction_id'",
			$table_bookings
		) );
		if ( (int) $col === 0 ) {
			$wpdb->query( "ALTER TABLE $table_bookings ADD COLUMN transaction_id varchar(100) DEFAULT '' AFTER paid_amount" );
		}

		// confirmation_email_sent — added in 1.x
		$col = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM information_schema.columns WHERE table_name = %s AND column_name = 'confirmation_email_sent'",
			$table_bookings
		) );
		if ( (int) $col === 0 ) {
			$wpdb->query( "ALTER TABLE $table_bookings ADD COLUMN confirmation_email_sent datetime NULL AFTER reminder_sent" );
		}

		// guest_email index — added in 1.x
		$idx = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM information_schema.statistics WHERE table_name = %s AND index_name = 'guest_email'",
			$table_bookings
		) );
		if ( (int) $idx === 0 ) {
			$wpdb->query( "ALTER TABLE $table_bookings ADD INDEX guest_email (guest_email)" );
		}

		// item_type — added in 1.0.9 (differentiates boat vs package bookings)
		$col = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM information_schema.columns WHERE table_name = %s AND column_name = 'item_type'",
			$table_bookings
		) );
		if ( (int) $col === 0 ) {
			$wpdb->query( "ALTER TABLE $table_bookings ADD COLUMN item_type varchar(20) NOT NULL DEFAULT 'boat' AFTER boat_id" );
		}

		// item_id — added in 1.0.9 (stores package_id for package bookings)
		$col = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM information_schema.columns WHERE table_name = %s AND column_name = 'item_id'",
			$table_bookings
		) );
		if ( (int) $col === 0 ) {
			$wpdb->query( "ALTER TABLE $table_bookings ADD COLUMN item_id bigint(20) UNSIGNED NOT NULL DEFAULT 0 AFTER item_type" );
		}

		// booking_reference — added in 1.1.0 (human-readable reference code e.g. BBK-A1B2C3D4)
		$col = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM information_schema.columns WHERE table_name = %s AND column_name = 'booking_reference'",
			$table_bookings
		) );
		if ( (int) $col === 0 ) {
			$wpdb->query( "ALTER TABLE $table_bookings ADD COLUMN booking_reference varchar(20) NOT NULL DEFAULT '' AFTER transaction_id" );
		}

		$wpdb->suppress_errors( false );
	}

	/**
	 * Check if tables exist and are usable, then create/repair them if needed.
	 * Tests actual query execution so broken SQLite tables (missing adapter metadata)
	 * are detected and recreated — not just checked for bare existence.
	 */
	public static function check_tables() {
		global $wpdb;

		$tables = array(
			$wpdb->prefix . 'bbc_bookings',
			$wpdb->prefix . 'bbc_availability',
			$wpdb->prefix . 'bbc_reviews',
		);

		$needs_create = false;
		foreach ( $tables as $table ) {
			$wpdb->suppress_errors( true );
			$wpdb->get_var( "SELECT COUNT(*) FROM `$table`" );
			$broken = ! empty( $wpdb->last_error );
			$wpdb->suppress_errors( false );
			if ( $broken ) {
				$needs_create = true;
				break;
			}
		}

		if ( $needs_create ) {
			self::create_tables();
		}

		// Always run schema migrations so new columns are added to existing installs.
		self::update_table_schema();
	}
}
