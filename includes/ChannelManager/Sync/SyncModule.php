<?php
/**
 * Channel Manager — Calendar Synchronization subsystem bootstrap.
 *
 * Single entry point for the ICS sync feature. Wired from
 * {@see \BoatBookingCore\ChannelManager\ChannelManager::boot()} so it activates
 * alongside the rest of the module and inherits its licence gate, admin shell,
 * logger and availability bridge.
 *
 * Responsibilities here are wiring only — providers, scheduler, REST feed,
 * cache invalidation and admin surfaces. All behaviour lives in the services.
 *
 * @package BoatBookingCore\ChannelManager\Sync
 */

namespace BoatBookingCore\ChannelManager\Sync;

use BoatBookingCore\ChannelManager\Sync\Admin\ConflictsPage;
use BoatBookingCore\ChannelManager\Sync\Admin\FeedsPage;
use BoatBookingCore\ChannelManager\Sync\Providers\ProviderRegistry;
use BoatBookingCore\ChannelManager\Sync\Rest\FeedController;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SyncModule {

	private static $booted = false;

	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		ProviderRegistry::boot();
		Scheduler::register();
		FeedController::register();

		// Keep published export feeds fresh when local bookings change.
		add_action( 'bbc_booking_created', array( __CLASS__, 'bust_on_booking' ), 20, 2 );
		add_action( 'bbc_booking_status_changed', array( __CLASS__, 'bust_on_status' ), 20, 3 );

		if ( is_admin() ) {
			// Sub-pages + tabs slot into the existing Channel Manager menu.
			add_action( 'admin_menu', array( __CLASS__, 'register_pages' ), 13 );
			add_filter( 'bbc_cm_nav_tabs', array( __CLASS__, 'nav_tabs' ) );

			// Form handlers (nonce + capability checks live in each handler).
			add_action( 'admin_post_bbc_cm_sync_save_connection',   array( FeedsPage::class, 'handle_save' ) );
			add_action( 'admin_post_bbc_cm_sync_delete_connection', array( FeedsPage::class, 'handle_delete' ) );
			add_action( 'admin_post_bbc_cm_sync_now',               array( FeedsPage::class, 'handle_sync_now' ) );
			add_action( 'admin_post_bbc_cm_sync_all',               array( FeedsPage::class, 'handle_sync_all' ) );
			add_action( 'admin_post_bbc_cm_sync_test',              array( FeedsPage::class, 'handle_test' ) );
			add_action( 'admin_post_bbc_cm_sync_rotate_token',      array( FeedsPage::class, 'handle_rotate_token' ) );
			add_action( 'admin_post_bbc_cm_sync_resolve_conflict',  array( ConflictsPage::class, 'handle_resolve' ) );
		}
	}

	/** Activation: ensure the cron events exist. Tables are handled by Activator. */
	public static function activate() {
		Scheduler::ensure_scheduled();
	}

	/** Deactivation: clear our cron events. */
	public static function deactivate() {
		Scheduler::unschedule();
	}

	public static function register_pages() {
		$parent = \BoatBookingCore\ChannelManager\Admin\Menu::SLUG_DASHBOARD;
		$cap    = 'manage_options';

		add_submenu_page( $parent, __( 'Calendar Sync', 'boat-booking-core' ), __( 'Calendar Sync', 'boat-booking-core' ), $cap, FeedsPage::SLUG, array( FeedsPage::class, 'render' ) );
		add_submenu_page( $parent, __( 'Conflicts', 'boat-booking-core' ), __( 'Conflicts', 'boat-booking-core' ), $cap, ConflictsPage::SLUG, array( ConflictsPage::class, 'render' ) );
	}

	/**
	 * Inject the sync tabs into the shared Channel Manager header nav.
	 *
	 * @param array $tabs slug => label
	 * @return array
	 */
	public static function nav_tabs( $tabs ) {
		$open = ConflictRepository::count_open();
		$conflicts_label = __( 'Conflicts', 'boat-booking-core' );
		if ( $open > 0 ) {
			$conflicts_label .= ' (' . number_format_i18n( $open ) . ')';
		}
		// Insert after "Channels".
		$new = array();
		foreach ( $tabs as $slug => $label ) {
			$new[ $slug ] = $label;
			if ( $slug === \BoatBookingCore\ChannelManager\Admin\Menu::SLUG_CHANNELS ) {
				$new[ FeedsPage::SLUG ]     = __( 'Calendar Sync', 'boat-booking-core' );
				$new[ ConflictsPage::SLUG ] = $conflicts_label;
			}
		}
		return $new;
	}

	public static function bust_on_booking( $booking_id, $data ) {
		if ( isset( $data['boat_id'] ) ) {
			ExportService::bust_cache( (int) $data['boat_id'] );
		}
	}

	public static function bust_on_status( $booking_id, $old, $new ) {
		global $wpdb;
		$boat_id = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT boat_id FROM {$wpdb->prefix}bbc_bookings WHERE id = %d",
			(int) $booking_id
		) );
		if ( $boat_id ) {
			ExportService::bust_cache( $boat_id );
		}
	}
}
