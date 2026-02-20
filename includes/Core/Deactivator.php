<?php

namespace BoatBookingCore\Core;

/**
 * Fired during plugin deactivation
 */
class Deactivator {

	public static function deactivate() {
		// Clear scheduled cron jobs
		\BoatBookingCore\Notifications\CronJobs::clear_cron_jobs();
		
		// Flush rewrite rules
		flush_rewrite_rules();
	}
}
