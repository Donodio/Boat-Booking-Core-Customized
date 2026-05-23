<?php
/**
 * Channel Manager — Captain Hub CRM bi-directional sync.
 *
 * Outbound : every booking change is POSTed to the Captain Hub
 *            (Next.js + Supabase) endpoint, signed with HMAC-SHA256 over the
 *            raw body so the receiver can verify origin without TLS pinning.
 *
 * Inbound  : Captain Hub posts status updates back to
 *            `/wp-json/bbc-cm/v1/captainhub/webhook`. Verified the same way.
 *
 * Every call appears in `sync_logs` with full request + response bodies so
 * support can replay any incident from the admin Logs page.
 *
 * @package BoatBookingCore\ChannelManager\Services
 */

namespace BoatBookingCore\ChannelManager\Services;

use BoatBookingCore\ChannelManager\Encryption;
use BoatBookingCore\ChannelManager\Logger;
use BoatBookingCore\ChannelManager\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CaptainHub {

	const CHANNEL = 'captain_hub';

	const TIMEOUT_SECONDS = 15;

	/**
	 * Push a booking row to Captain Hub. Returns the raw decoded response or
	 * a WP_Error so SyncQueue can decide whether to retry.
	 *
	 * @param object $booking  Row from `bbc_bookings`.
	 * @param string $event    Logical event slug (booking.upsert, booking.cancelled, …).
	 * @param int    $attempt  Attempt counter (1-based).
	 * @return array|\WP_Error
	 */
	public static function push_booking( $booking, $event = 'booking.upsert', $attempt = 1 ) {
		$endpoint = (string) Settings::get_global( 'captainhub_endpoint', '' );
		$secret   = self::resolve_secret();

		if ( $endpoint === '' ) {
			return new \WP_Error( 'bbc_cm_hub_not_configured', __( 'Captain Hub endpoint is not configured.', 'boat-booking-core' ) );
		}
		if ( $secret === '' ) {
			return new \WP_Error( 'bbc_cm_hub_missing_secret', __( 'Captain Hub API key is not configured.', 'boat-booking-core' ) );
		}

		$payload = self::serialise_booking( $booking, $event );
		$body    = wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		$ts      = (string) time();
		$sig     = hash_hmac( 'sha256', $ts . '.' . $body, $secret );

		$args = array(
			'method'      => 'POST',
			'timeout'     => self::TIMEOUT_SECONDS,
			'redirection' => 3,
			'sslverify'   => true,
			'headers'     => array(
				'Content-Type'      => 'application/json',
				'Accept'            => 'application/json',
				'X-BBC-Signature'   => 'sha256=' . $sig,
				'X-BBC-Timestamp'   => $ts,
				'X-BBC-Event'       => $event,
				'X-BBC-Source'      => 'boat-booking-core',
				'X-BBC-Source-Site' => self::site_id(),
				'User-Agent'        => 'BoatBookingCore-ChannelManager/' . ( defined( 'BOAT_BOOKING_CORE_VERSION' ) ? BOAT_BOOKING_CORE_VERSION : '1.0' ),
			),
			'body'        => $body,
		);

		$start = microtime( true );

		$short = apply_filters( 'bbc_cm_http_request', null, $endpoint, $args, null );
		$response = is_array( $short ) ? $short : wp_remote_request( $endpoint, $args );

		$duration_ms = (int) round( ( microtime( true ) - $start ) * 1000 );

		if ( is_wp_error( $response ) ) {
			$err = $response->get_error_message();
			Logger::log( array(
				'channel'         => self::CHANNEL,
				'direction'       => Logger::DIRECTION_OUTBOUND,
				'event'           => $event,
				'booking_id'      => (int) $booking->id,
				'boat_id'         => (int) $booking->boat_id,
				'status'          => Logger::STATUS_FAILURE,
				'attempt'         => (int) $attempt,
				'duration_ms'     => $duration_ms,
				'request_payload' => $payload,
				'error_message'   => $err,
			) );
			return $response;
		}

		$status   = (int) wp_remote_retrieve_response_code( $response );
		$raw_body = (string) wp_remote_retrieve_body( $response );
		$decoded  = $raw_body !== '' ? json_decode( $raw_body, true ) : null;
		$ok       = ( $status >= 200 && $status < 300 );

		Logger::log( array(
			'channel'          => self::CHANNEL,
			'direction'        => Logger::DIRECTION_OUTBOUND,
			'event'            => $event,
			'booking_id'       => (int) $booking->id,
			'boat_id'          => (int) $booking->boat_id,
			'status'           => $ok ? Logger::STATUS_SUCCESS : Logger::STATUS_FAILURE,
			'http_code'        => $status,
			'attempt'          => (int) $attempt,
			'duration_ms'      => $duration_ms,
			'request_payload'  => $payload,
			'response_payload' => $decoded !== null ? $decoded : $raw_body,
			'error_message'    => $ok ? null : ( is_array( $decoded ) && isset( $decoded['message'] ) ? $decoded['message'] : 'HTTP ' . $status ),
		) );

		if ( ! $ok ) {
			return new \WP_Error( 'bbc_cm_hub_http_' . $status, 'Captain Hub returned HTTP ' . $status, array( 'response' => $decoded ) );
		}

		// Persist any opaque hub id the Hub sends back, so future events stay correlated.
		if ( is_array( $decoded ) && ! empty( $decoded['hub_booking_id'] ) ) {
			update_post_meta( (int) $booking->id, '_bbc_cm_hub_booking_id', sanitize_text_field( $decoded['hub_booking_id'] ) );
		}

		do_action( 'bbc_cm_hub_push_succeeded', $booking, $event, $decoded );
		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * Verify the signature on an inbound webhook from Captain Hub.
	 * Header scheme matches what we emit on outbound, so the two sides share
	 * the same shared-secret rotation procedure.
	 */
	public static function verify_inbound( \WP_REST_Request $request ) {
		$secret = self::resolve_secret();
		if ( $secret === '' ) {
			return false;
		}
		$sig = (string) $request->get_header( 'x_bbc_signature' );
		if ( $sig === '' ) {
			$sig = (string) $request->get_header( 'x-bbc-signature' );
		}
		$ts  = (string) $request->get_header( 'x_bbc_timestamp' );
		if ( $ts === '' ) {
			$ts = (string) $request->get_header( 'x-bbc-timestamp' );
		}
		if ( $sig === '' || $ts === '' ) {
			return false;
		}
		// Replay-attack window: reject anything older than 5 minutes.
		if ( abs( time() - (int) $ts ) > 300 ) {
			return false;
		}
		if ( stripos( $sig, 'sha256=' ) === 0 ) {
			$sig = substr( $sig, 7 );
		}
		$expected = hash_hmac( 'sha256', $ts . '.' . $request->get_body(), $secret );
		return hash_equals( $expected, $sig );
	}

	/**
	 * Apply an inbound status change to a local booking. Returns true on a
	 * successful apply. Captain Hub events handled:
	 *   - status.captain_assigned   { hub_booking_id, captain_name, captain_phone }
	 *   - status.checked_in
	 *   - status.checked_out
	 *   - status.completed
	 *   - status.cancelled          { reason }
	 *   - notes.added               { note }
	 */
	public static function apply_inbound( array $payload ) {
		$booking_id = self::resolve_booking_id( $payload );
		if ( ! $booking_id ) {
			Logger::failure( self::CHANNEL, 'webhook.unresolved', 'Could not resolve local booking from inbound payload', array(
				'request_payload' => $payload,
			) );
			return false;
		}

		$event = isset( $payload['event'] ) ? (string) $payload['event'] : '';
		$data  = isset( $payload['data'] ) && is_array( $payload['data'] ) ? $payload['data'] : $payload;

		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';

		switch ( $event ) {
			case 'status.captain_assigned':
				update_post_meta( $booking_id, '_bbc_cm_captain_name',  sanitize_text_field( isset( $data['captain_name'] )  ? $data['captain_name']  : '' ) );
				update_post_meta( $booking_id, '_bbc_cm_captain_phone', sanitize_text_field( isset( $data['captain_phone'] ) ? $data['captain_phone'] : '' ) );
				break;

			case 'status.checked_in':
				update_post_meta( $booking_id, '_bbc_cm_checkin_at', current_time( 'mysql', true ) );
				break;

			case 'status.checked_out':
				update_post_meta( $booking_id, '_bbc_cm_checkout_at', current_time( 'mysql', true ) );
				break;

			case 'status.completed':
				$wpdb->update( $table, array( 'status' => 'completed' ), array( 'id' => $booking_id ), array( '%s' ), array( '%d' ) );
				break;

			case 'status.cancelled':
				$wpdb->update( $table, array( 'status' => 'cancelled' ), array( 'id' => $booking_id ), array( '%s' ), array( '%d' ) );
				update_post_meta( $booking_id, '_bbc_cm_cancel_reason', sanitize_text_field( isset( $data['reason'] ) ? $data['reason'] : '' ) );
				if ( class_exists( '\\BoatBookingCore\\Models\\BookingEngine' ) ) {
					$boat_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT boat_id FROM $table WHERE id = %d", $booking_id ) );
					if ( $boat_id ) {
						\BoatBookingCore\Models\BookingEngine::invalidate_blocked_dates_cache( $boat_id );
					}
				}
				break;

			case 'notes.added':
				$wpdb->update(
					$table,
					array( 'notes' => $wpdb->get_var( $wpdb->prepare( "SELECT notes FROM $table WHERE id = %d", $booking_id ) ) . "\n[Hub] " . sanitize_text_field( isset( $data['note'] ) ? $data['note'] : '' ) ),
					array( 'id' => $booking_id ),
					array( '%s' ),
					array( '%d' )
				);
				break;

			default:
				Logger::log( array(
					'channel'         => self::CHANNEL,
					'direction'       => Logger::DIRECTION_INBOUND,
					'event'           => 'webhook.unknown_event',
					'booking_id'      => (int) $booking_id,
					'status'          => Logger::STATUS_FAILURE,
					'error_message'   => 'Unhandled Captain Hub event: ' . $event,
					'request_payload' => $payload,
				) );
				return false;
		}

		Logger::log( array(
			'channel'         => self::CHANNEL,
			'direction'       => Logger::DIRECTION_INBOUND,
			'event'           => $event,
			'booking_id'      => (int) $booking_id,
			'status'          => Logger::STATUS_SUCCESS,
			'request_payload' => $payload,
		) );

		do_action( 'bbc_cm_hub_inbound_applied', $event, $booking_id, $data );
		return true;
	}

	/* ---------------------------------------------------------------- */
	/* Internals                                                        */
	/* ---------------------------------------------------------------- */

	/** Decrypt the Captain Hub shared secret stored in global settings. */
	private static function resolve_secret() {
		$enc = (string) Settings::get_global( 'captainhub_api_key', '' );
		if ( $enc === '' ) {
			return '';
		}
		$dec = Encryption::decrypt( $enc );
		// If the value was saved before encryption was enabled, accept it raw.
		return $dec !== '' ? $dec : $enc;
	}

	/** Identifier the Hub uses to disambiguate multi-tenant traffic. */
	private static function site_id() {
		$saved = (string) Settings::get_global( 'site_id', '' );
		if ( $saved !== '' ) {
			return $saved;
		}
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		return $host ? $host : '';
	}

	/**
	 * Map an inbound payload to a local booking id. Order of preference:
	 *   1) `_bbc_cm_hub_booking_id` post meta we stored on outbound push.
	 *   2) `booking_reference` field in the payload.
	 *   3) `local_booking_id` field (debug fallback).
	 */
	private static function resolve_booking_id( array $payload ) {
		$data = isset( $payload['data'] ) && is_array( $payload['data'] ) ? $payload['data'] : $payload;

		if ( ! empty( $data['hub_booking_id'] ) ) {
			$ids = get_posts( array(
				'post_type'      => 'any',
				'post_status'    => 'any',
				'meta_key'       => '_bbc_cm_hub_booking_id',
				'meta_value'     => (string) $data['hub_booking_id'],
				'fields'         => 'ids',
				'posts_per_page' => 1,
			) );
			if ( ! empty( $ids ) ) {
				return (int) $ids[0];
			}
		}

		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';

		if ( ! empty( $data['booking_reference'] ) ) {
			$id = (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT id FROM $table WHERE booking_reference = %s LIMIT 1",
				sanitize_text_field( $data['booking_reference'] )
			) );
			if ( $id ) {
				return $id;
			}
		}

		if ( ! empty( $data['local_booking_id'] ) ) {
			return (int) $data['local_booking_id'];
		}

		return 0;
	}

	/**
	 * Build the outbound payload — a complete, self-contained snapshot so the
	 * Hub never has to call back for context.
	 */
	private static function serialise_booking( $booking, $event ) {
		$boat        = get_post( (int) $booking->boat_id );
		$boat_meta   = $boat ? array(
			'title'           => $boat->post_title,
			'max_guests'      => get_post_meta( $boat->ID, '_bbc_max_guests', true ),
			'price_hour'      => get_post_meta( $boat->ID, '_bbc_price_hour', true ),
			'price_day'       => get_post_meta( $boat->ID, '_bbc_price_day', true ),
			'price_week'      => get_post_meta( $boat->ID, '_bbc_price_week', true ),
			'captain'         => get_post_meta( $boat->ID, '_bbc_captain_included', true ),
			'fuel'            => get_post_meta( $boat->ID, '_bbc_fuel_included', true ),
			'permalink'       => get_permalink( $boat->ID ),
		) : array();

		return array(
			'event'      => $event,
			'site'       => self::site_id(),
			'timestamp'  => gmdate( 'c' ),
			'booking'    => array(
				'id'                => (int) $booking->id,
				'reference'         => (string) $booking->booking_reference,
				'status'            => (string) $booking->status,
				'payment_status'    => (string) $booking->payment_status,
				'transaction_id'    => (string) $booking->transaction_id,
				'start_utc'         => self::to_utc( $booking->start_date ),
				'end_utc'           => self::to_utc( $booking->end_date ),
				'total_price'       => (float) $booking->total_price,
				'paid_amount'       => (float) $booking->paid_amount,
				'notes'             => (string) $booking->notes,
				'created_at_utc'    => self::to_utc( $booking->created_at ),
				'hub_booking_id'    => get_post_meta( (int) $booking->id, '_bbc_cm_hub_booking_id', true ),
			),
			'guest'      => array(
				'name'  => (string) $booking->guest_name,
				'email' => (string) $booking->guest_email,
				'phone' => (string) $booking->guest_phone,
			),
			'boat'       => array_merge( array( 'id' => (int) $booking->boat_id ), $boat_meta ),
			'channel_refs' => self::collect_channel_refs( (int) $booking->id ),
		);
	}

	private static function collect_channel_refs( $booking_id ) {
		$out = array();
		foreach ( get_post_meta( (int) $booking_id ) as $key => $values ) {
			if ( strpos( $key, '_bbc_cm_ext_' ) === 0 && substr( $key, -4 ) === '_uid' ) {
				$slug = substr( $key, strlen( '_bbc_cm_ext_' ), -4 );
				$out[ $slug ] = isset( $values[0] ) ? $values[0] : '';
			}
		}
		return $out;
	}

	private static function to_utc( $local_datetime ) {
		if ( empty( $local_datetime ) || $local_datetime === '0000-00-00 00:00:00' ) {
			return '';
		}
		try {
			$tz = wp_timezone();
			$dt = new \DateTime( $local_datetime, $tz );
			$dt->setTimezone( new \DateTimeZone( 'UTC' ) );
			return $dt->format( 'Y-m-d\TH:i:s\Z' );
		} catch ( \Exception $e ) {
			return gmdate( 'Y-m-d\TH:i:s\Z', strtotime( $local_datetime ) );
		}
	}
}
