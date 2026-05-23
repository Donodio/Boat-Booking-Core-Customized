<?php
/**
 * Channel Manager — Module bootstrap.
 *
 * Single entry point. Wires every Channel Manager subsystem and registers
 * activation hooks. The full module is gated behind the Freemius licence,
 * but a *minimal* surface (the admin menu and upgrade card) renders even
 * for unlicensed installs so customers can discover the upsell.
 *
 * Boot order:
 *   1. Activator::maybe_upgrade   (idempotent table check)
 *   2. ChannelRegistry::boot      (load built-in channels)
 *   3. SyncQueue::register        (Action Scheduler callbacks)
 *   4. Webhooks::register         (REST routes — always on for premium)
 *   5. Hooks::register            (BookingEngine + Captain Hub bridges)
 *   6. Admin\Menu::register       (top-level menu + sub-pages)
 *   7. Admin\BoatMetaBox::register
 *
 * @package BoatBookingCore\ChannelManager
 */

namespace BoatBookingCore\ChannelManager;

use BoatBookingCore\ChannelManager\Admin\BoatMetaBox;
use BoatBookingCore\ChannelManager\Admin\Menu;
use BoatBookingCore\ChannelManager\REST\Webhooks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ChannelManager {

	private static $booted = false;

	/**
	 * Wire everything up. Safe to call multiple times — guarded by a static.
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		// Tables: heal on every admin request — no-ops once the version matches.
		add_action( 'admin_init', array( Activator::class, 'maybe_upgrade' ) );

		ChannelRegistry::boot();

		// Background queue runner (Action Scheduler hooks always need to be wired
		// so existing queued items keep flowing even when admin pages aren't loaded).
		SyncQueue::register();

		// REST routes — always registered. The route callback itself returns 402
		// when the licence is inactive.
		Webhooks::register();

		// Booking lifecycle bridges.
		Hooks::register();

		// Calendar Synchronization subsystem (ICS import/export, scheduling,
		// conflict detection, public feed endpoint, sync admin pages).
		Sync\SyncModule::boot();

		// Admin surfaces.
		if ( is_admin() ) {
			Menu::register();
			BoatMetaBox::register();
		}

		do_action( 'bbc_cm_booted' );
	}

	/** Plugin activation hook target. */
	public static function activate() {
		Activator::activate();
		Sync\SyncModule::activate();
	}

	/** Plugin deactivation hook target — clears sync cron events. */
	public static function deactivate() {
		Sync\SyncModule::deactivate();
	}
}
