<?php

namespace BoatBookingCore\Core;

/**
 * Fired during plugin activation
 */
class Activator {

	public static function activate() {
		// Create custom database tables
		self::create_tables();
		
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
		$is_sqlite = ( $wpdb->dbh && get_class( $wpdb->dbh ) === 'SQLite3' ) || 
		             ( defined( 'DB_ENGINE' ) && DB_ENGINE === 'sqlite' ) ||
		             strpos( strtolower( get_class( $wpdb ) ), 'sqlite' ) !== false;

		// Auto-increment syntax based on database type
		$auto_increment = $is_sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
		$datetime_now = $is_sqlite ? "datetime DEFAULT CURRENT_TIMESTAMP" : "datetime DEFAULT '0000-00-00 00:00:00'";

		// Bookings Table
		$table_bookings = $wpdb->prefix . 'bbc_bookings';
		$sql_bookings = "CREATE TABLE $table_bookings (
			id $auto_increment,
			boat_id bigint(20) NOT NULL,
			user_id bigint(20) DEFAULT 0,
			guest_email varchar(100) DEFAULT '',
			guest_name varchar(100) DEFAULT '',
			guest_phone varchar(20) DEFAULT '',
			start_date datetime NOT NULL,
			end_date datetime NOT NULL,
			status varchar(20) DEFAULT 'pending',
			payment_status varchar(20) DEFAULT 'unpaid',
			total_price decimal(10,2) DEFAULT 0.00,
			paid_amount decimal(10,2) DEFAULT 0.00,
			reminder_sent tinyint(1) DEFAULT 0,
			confirmation_sent tinyint(1) DEFAULT 0,
			notes text,
			created_at $datetime_now,
			updated_at $datetime_now,
			KEY boat_id (boat_id),
			KEY status (status),
			KEY start_date (start_date)
		) $charset_collate;";

		// Availability Table
		$table_availability = $wpdb->prefix . 'bbc_availability';
		$sql_availability = "CREATE TABLE $table_availability (
			id $auto_increment,
			boat_id bigint(20) NOT NULL,
			start_date datetime NOT NULL,
			end_date datetime NOT NULL,
			type varchar(20) DEFAULT 'manual',
			booking_id bigint(20) DEFAULT NULL,
			reason varchar(255) DEFAULT '',
			created_at $datetime_now,
			KEY boat_id (boat_id),
			KEY type (type)
		) $charset_collate;";

		// Reviews Table
		$table_reviews = $wpdb->prefix . 'bbc_reviews';
		$sql_reviews = "CREATE TABLE $table_reviews (
			id $auto_increment,
			boat_id bigint(20) NOT NULL,
			booking_id bigint(20) NOT NULL,
			user_id bigint(20) DEFAULT 0,
			guest_name varchar(100) DEFAULT '',
			guest_email varchar(100) DEFAULT '',
			rating tinyint(1) DEFAULT 5,
			title varchar(255) DEFAULT '',
			review text,
			status varchar(20) DEFAULT 'pending',
			created_at $datetime_now,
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
		
		// Update existing tables if needed
		self::update_table_schema();
	}
	
	/**
	 * Update existing table schema
	 */
	private static function update_table_schema() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
		
		$table_bookings = $wpdb->prefix . 'bbc_bookings';
		
		// Check if guest_phone column exists
		$column_exists = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM information_schema.columns WHERE table_name = %s AND column_name = 'guest_phone'", $table_bookings ) );
		
		if ( $column_exists == 0 ) {
			// Add missing column
			$wpdb->query( "ALTER TABLE $table_bookings ADD COLUMN guest_phone varchar(20) DEFAULT '' AFTER guest_name" );
		}
		
		// Check if transaction_id column exists
		$txn_column_exists = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM information_schema.columns WHERE table_name = %s AND column_name = 'transaction_id'", $table_bookings ) );
		
		if ( $txn_column_exists == 0 ) {
			$wpdb->query( "ALTER TABLE $table_bookings ADD COLUMN transaction_id varchar(100) DEFAULT '' AFTER paid_amount" );
		}
		
		// Check if confirmation_email_sent column exists
		$email_column_exists = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM information_schema.columns WHERE table_name = %s AND column_name = 'confirmation_email_sent'", $table_bookings ) );
		
		if ( $email_column_exists == 0 ) {
			$wpdb->query( "ALTER TABLE $table_bookings ADD COLUMN confirmation_email_sent datetime NULL AFTER reminder_sent" );
		}
		
		// Add index on guest_email for faster lookups
		$index_exists = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM information_schema.statistics WHERE table_name = %s AND index_name = 'guest_email'", $table_bookings ) );
		
		if ( $index_exists == 0 ) {
			$wpdb->query( "ALTER TABLE $table_bookings ADD INDEX guest_email (guest_email)" );
		}
	}

	/**
	 * Check if tables exist and create them if needed
	 */
	public static function check_tables() {
		global $wpdb;
		
		$tables = array(
			$wpdb->prefix . 'bbc_bookings',
			$wpdb->prefix . 'bbc_availability',
			$wpdb->prefix . 'bbc_reviews',
		);
		
		$is_sqlite = ( $wpdb->dbh && get_class( $wpdb->dbh ) === 'SQLite3' ) || 
		             ( defined( 'DB_ENGINE' ) && DB_ENGINE === 'sqlite' ) ||
		             strpos( strtolower( get_class( $wpdb ) ), 'sqlite' ) !== false;
		
		$missing = false;
		foreach ( $tables as $table ) {
			if ( $is_sqlite ) {
				$exists = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM sqlite_master WHERE type='table' AND name=%s", $table ) );
			} else {
				$exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table ) );
			}
			if ( $exists !== $table ) {
				$missing = true;
				break;
			}
		}
		
		if ( $missing ) {
			self::create_tables();
		}
	}
}
