<?php
/**
 * Channel Manager — REST/webhook endpoints.
 *
 * Namespace: `bbc-cm/v1`
 *
 *   POST /clickandboat/webhook   Inbound webhook from Click&Boat.
 *   POST /captainhub/webhook     Inbound webhook from Captain Hub CRM.
 *   GET  /health                 Cheap healthcheck (status + counts).
 *
 * All routes are public (permission_callback returns true) and rely on the
 * channel's own signature scheme for auth. The premium gate is enforced
 * inside each callback so an expired licence shuts the doors immediately.
 *
 * @package BoatBookingCore\ChannelManager\REST
 */

namespace BoatBookingCore\ChannelManager\REST;

use BoatBookingCore\ChannelManager\ChannelRegistry;
use BoatBookingCore\ChannelManager\FeatureGate;
use BoatBookingCore\ChannelManager\Logger;
use BoatBookingCore\ChannelManager\Reconciliation;
use BoatBookingCore\ChannelManager\Services\CaptainHub;
use BoatBookingCore\ChannelManager\SyncQueue;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Webhooks {

	const NAMESPACE_REST = 'bbc-cm/v1';

	public static function register() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes() {
		register_rest_route( self::NAMESPACE_REST, '/clickandboat/webhook', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'handle_clickandboat' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NAMESPACE_REST, '/captainhub/webhook', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'handle_captainhub' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NAMESPACE_REST, '/health', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'handle_health' ),
			'permission_callback' => '__return_true',
		) );
	}

	/* ---------------------------------------------------------------- */
	/* Click & Boat                                                     */
	/* ---------------------------------------------------------------- */

	public static function handle_clickandboat( \WP_REST_Request $request ) {
		if ( ! FeatureGate::is_active() ) {
			return new \WP_REST_Response( array( 'error' => 'feature_locked' ), 402 );
		}

		$channel = ChannelRegistry::get( 'clickandboat' );
		if ( ! $channel ) {
			return new \WP_REST_Response( array( 'error' => 'channel_unavailable' ), 503 );
		}

		if ( ! $channel->verify_webhook_signature( $request ) ) {
			Logger::failure( 'clickandboat', 'webhook.signature_invalid', 'Signature mismatch', array(
				'request_payload' => $request->get_body(),
			) );
			return new \WP_REST_Response( array( 'error' => 'invalid_signature' ), 401 );
		}

		$normalized = $channel->normalize_webhook( $request );
		$event      = isset( $normalized['event'] ) ? $normalized['event'] : 'unknown';
		$boat_id    = (int) $normalized['boat_id'];

		// Route the event to the right handler. Unknown events are logged but
		// acknowledged with 200 so the channel doesn't keep retrying.
		switch ( $event ) {
			case 'booking.created':
			case 'booking.updated':
				Reconciliation::import_external_block( $boat_id, 'clickandboat', array(
					'external_uid'        => $normalized['external_uid'],
					'external_booking_id' => $normalized['external_uid'],
					'start_utc'           => $normalized['start_utc'],
					'end_utc'             => $normalized['end_utc'],
					'block_type'          => 'booking',
					'status'              => 'active',
					'payload'             => $normalized['payload'],
				) );

				if ( class_exists( '\\BoatBookingCore\\Models\\BookingEngine' ) && $boat_id ) {
					\BoatBookingCore\Models\BookingEngine::invalidate_blocked_dates_cache( $boat_id );
				}

				// Reuse the reconciliation hot-path which optionally promotes the block to a booking.
				if ( \BoatBookingCore\ChannelManager\Settings::get_global( 'auto_create_bookings', '1' ) && $boat_id ) {
					// Trigger one-boat pull to ensure local state matches remote source of truth.
					SyncQueue::enqueue_hub_event( 0, 'noop' ); // ensure queue ping
					// Inline import already happened via import_external_block; pull-one will reconcile drift.
					$reconciled = Reconciliation::pull_one( 'clickandboat', $boat_id );
					Logger::log( array(
						'channel'        => 'clickandboat',
						'direction'      => Logger::DIRECTION_INBOUND,
						'event'          => 'webhook.import.' . $event,
						'boat_id'        => $boat_id,
						'external_id'    => $normalized['external_uid'],
						'status'         => Logger::STATUS_SUCCESS,
						'response_payload' => array( 'reconciled_changes' => $reconciled ),
					) );
				}
				break;

			case 'booking.cancelled':
			case 'booking.deleted':
				Reconciliation::cancel_external_block( 'clickandboat', $normalized['external_uid'] );
				if ( class_exists( '\\BoatBookingCore\\Models\\BookingEngine' ) && $boat_id ) {
					\BoatBookingCore\Models\BookingEngine::invalidate_blocked_dates_cache( $boat_id );
				}
				Logger::success( 'clickandboat', 'webhook.cancel', array(
					'boat_id'     => $boat_id,
					'external_id' => $normalized['external_uid'],
				) );
				break;

			default:
				Logger::log( array(
					'channel'         => 'clickandboat',
					'direction'       => Logger::DIRECTION_INBOUND,
					'event'           => 'webhook.unhandled.' . $event,
					'boat_id'         => $boat_id,
					'external_id'     => $normalized['external_uid'],
					'status'          => Logger::STATUS_FAILURE,
					'error_message'   => 'No handler for event',
					'request_payload' => $normalized['payload'],
				) );
		}

		return new \WP_REST_Response( array( 'ok' => true ), 200 );
	}

	/* ---------------------------------------------------------------- */
	/* Captain Hub CRM                                                  */
	/* ---------------------------------------------------------------- */

	public static function handle_captainhub( \WP_REST_Request $request ) {
		if ( ! FeatureGate::is_active() ) {
			return new \WP_REST_Response( array( 'error' => 'feature_locked' ), 402 );
		}

		if ( ! CaptainHub::verify_inbound( $request ) ) {
			Logger::failure( CaptainHub::CHANNEL, 'webhook.signature_invalid', 'Signature mismatch', array(
				'request_payload' => $request->get_body(),
			) );
			return new \WP_REST_Response( array( 'error' => 'invalid_signature' ), 401 );
		}

		$json = json_decode( $request->get_body(), true );
		if ( ! is_array( $json ) ) {
			return new \WP_REST_Response( array( 'error' => 'invalid_payload' ), 400 );
		}

		$applied = CaptainHub::apply_inbound( $json );
		return new \WP_REST_Response( array( 'ok' => (bool) $applied ), $applied ? 200 : 422 );
	}

	/* ---------------------------------------------------------------- */
	/* Health                                                           */
	/* ---------------------------------------------------------------- */

	public static function handle_health( \WP_REST_Request $request ) {
		global $wpdb;
		$logs_table  = $wpdb->prefix . 'ocean_charter_sync_logs';
		$blocks_table = $wpdb->prefix . 'ocean_charter_external_blocks';

		return new \WP_REST_Response( array(
			'ok'             => true,
			'version'        => defined( 'BOAT_BOOKING_CORE_VERSION' ) ? BOAT_BOOKING_CORE_VERSION : '1.0',
			'channel_manager'=> FeatureGate::is_active(),
			'logs_24h'       => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $logs_table WHERE created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)" ),
			'active_blocks'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $blocks_table WHERE status='active'" ),
			'time_utc'       => gmdate( 'c' ),
		), 200 );
	}
}
