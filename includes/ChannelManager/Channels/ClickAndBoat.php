<?php
/**
 * Channel Manager — Click&Boat integration.
 *
 * Production wrapper around the Click&Boat partner REST API. Responsibilities:
 *   - Authenticated GET/POST/DELETE calls (Bearer token from encrypted store).
 *   - Calendar pull, block push, block delete, booking detail fetch.
 *   - Inbound webhook signature verification (HMAC-SHA256 over the raw body).
 *   - Normalisation of inbound webhook payloads to the engine's event format.
 *
 * The Click&Boat partner API uses different paths in production than docs
 * suggest; routes are isolated as private constants so a future schema change
 * is one diff away. Sandbox URL is honoured when settings/sandbox flag is on.
 *
 * @package BoatBookingCore\ChannelManager\Channels
 */

namespace BoatBookingCore\ChannelManager\Channels;

use BoatBookingCore\ChannelManager\Settings;
use BoatBookingCore\ChannelManager\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ClickAndBoat extends AbstractChannel {

	const SLUG = 'clickandboat';

	const PATH_CALENDAR        = 'v1/boats/%s/calendar';
	const PATH_BLOCKS          = 'v1/boats/%s/blocks';
	const PATH_BLOCK_DELETE    = 'v1/boats/%s/blocks/%s';
	const PATH_BOOKING_DETAILS = 'v1/bookings/%s';

	const API_LIVE    = 'https://api.clickandboat.com';
	const API_SANDBOX = 'https://sandbox-api.clickandboat.com';

	public function __construct() {
		$this->api_base = Settings::get_global( 'clickandboat_sandbox', '0' ) ? self::API_SANDBOX : self::API_LIVE;
		$this->timeout  = (int) Settings::get_global( 'clickandboat_timeout', 15 );
	}

	public function slug() { return self::SLUG; }

	public function label() { return 'Click&Boat'; }

	public function get_calendar( $boat_id, $start_utc, $end_utc ) {
		$ext = $this->resolve_external_boat_id( $boat_id );
		if ( $ext === '' ) {
			return new \WP_Error( 'bbc_cm_missing_external_id', __( 'No Click&Boat boat id configured for this boat.', 'boat-booking-core' ) );
		}

		$res = $this->request( array(
			'method'     => 'GET',
			'path'       => sprintf( self::PATH_CALENDAR, rawurlencode( $ext ) ),
			'query'      => array(
				'from' => gmdate( 'Y-m-d', strtotime( $start_utc ) ),
				'to'   => gmdate( 'Y-m-d', strtotime( $end_utc ) ),
			),
			'headers'    => $this->auth_headers( $boat_id ),
			'boat_id'    => $boat_id,
			'event'      => 'calendar.fetch',
		) );

		if ( is_wp_error( $res ) ) {
			return $res;
		}

		// Normalise: Click&Boat returns {data:[{id,start,end,type,booking_id}…]}
		$body = is_array( $res['body'] ) ? $res['body'] : array();
		$rows = isset( $body['data'] ) && is_array( $body['data'] ) ? $body['data'] : array();

		$normalized = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) { continue; }
			$normalized[] = array(
				'external_uid'        => isset( $row['id'] ) ? (string) $row['id'] : '',
				'external_booking_id' => isset( $row['booking_id'] ) ? (string) $row['booking_id'] : '',
				'start_utc'           => isset( $row['start'] ) ? self::to_utc( $row['start'] ) : '',
				'end_utc'             => isset( $row['end'] )   ? self::to_utc( $row['end'] )   : '',
				'block_type'          => isset( $row['type'] ) ? (string) $row['type'] : 'booking',
				'payload'             => $row,
			);
		}
		return $normalized;
	}

	public function create_block( $boat_id, array $block ) {
		$ext = $this->resolve_external_boat_id( $boat_id );
		if ( $ext === '' ) {
			return new \WP_Error( 'bbc_cm_missing_external_id', __( 'No Click&Boat boat id configured for this boat.', 'boat-booking-core' ) );
		}

		$payload = array(
			'start'     => gmdate( 'c', strtotime( $block['start_utc'] ) ),
			'end'       => gmdate( 'c', strtotime( $block['end_utc'] ) ),
			'reference' => isset( $block['reference'] ) ? (string) $block['reference'] : '',
			'reason'    => isset( $block['reason'] )    ? (string) $block['reason']    : 'External booking',
			'source'    => 'boat-booking-core',
		);

		$res = $this->request( array(
			'method'     => 'POST',
			'path'       => sprintf( self::PATH_BLOCKS, rawurlencode( $ext ) ),
			'body'       => $payload,
			'headers'    => $this->auth_headers( $boat_id ),
			'boat_id'    => $boat_id,
			'booking_id' => isset( $block['booking_id'] ) ? (int) $block['booking_id'] : 0,
			'event'      => 'block.push',
		) );

		if ( is_wp_error( $res ) ) {
			return $res;
		}

		$body = is_array( $res['body'] ) ? $res['body'] : array();
		$id   = isset( $body['id'] ) ? (string) $body['id'] : ( isset( $body['data']['id'] ) ? (string) $body['data']['id'] : '' );

		if ( $id === '' ) {
			return new \WP_Error( 'bbc_cm_missing_block_id', __( 'Click&Boat accepted the block but returned no id.', 'boat-booking-core' ) );
		}

		return array( 'external_uid' => $id, 'raw_response' => $body );
	}

	public function delete_block( $boat_id, $external_uid ) {
		$ext = $this->resolve_external_boat_id( $boat_id );
		if ( $ext === '' || $external_uid === '' ) {
			return new \WP_Error( 'bbc_cm_invalid_args', __( 'Missing boat or block id for delete.', 'boat-booking-core' ) );
		}

		$res = $this->request( array(
			'method'  => 'DELETE',
			'path'    => sprintf( self::PATH_BLOCK_DELETE, rawurlencode( $ext ), rawurlencode( $external_uid ) ),
			'headers' => $this->auth_headers( $boat_id ),
			'boat_id' => $boat_id,
			'event'   => 'block.delete',
		) );

		// 404 on delete = already gone. Treat as success.
		if ( is_wp_error( $res ) && (int) $res->get_error_data()['status'] === 404 ) {
			return array( 'deleted' => true, 'already_gone' => true );
		}
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return array( 'deleted' => true );
	}

	public function get_booking_details( $boat_id, $external_booking_id ) {
		if ( $external_booking_id === '' ) {
			return new \WP_Error( 'bbc_cm_invalid_args', __( 'Missing booking id.', 'boat-booking-core' ) );
		}
		$res = $this->request( array(
			'method'  => 'GET',
			'path'    => sprintf( self::PATH_BOOKING_DETAILS, rawurlencode( $external_booking_id ) ),
			'headers' => $this->auth_headers( $boat_id ),
			'boat_id' => $boat_id,
			'event'   => 'booking.fetch',
		) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return is_array( $res['body'] ) ? $res['body'] : array();
	}

	/**
	 * Verify the webhook signature header against the raw request body.
	 *
	 * Click&Boat sends `X-CnB-Signature: sha256=<hex>` using the channel's
	 * shared webhook secret. We compute HMAC over the exact bytes received
	 * (read via php://input) — never `wp_unslash($_POST)` which would mutate
	 * the body and break verification.
	 */
	public function verify_webhook_signature( \WP_REST_Request $request ) {
		$secret = Settings::get_global( 'clickandboat_webhook_secret', '' );
		if ( $secret === '' ) {
			return false;
		}

		$sig_header = $request->get_header( 'x_cnb_signature' );
		if ( ! $sig_header ) {
			$sig_header = $request->get_header( 'x-cnb-signature' );
		}
		if ( ! $sig_header ) {
			return false;
		}

		// Strip the "sha256=" scheme prefix if present.
		$received = (string) $sig_header;
		if ( stripos( $received, 'sha256=' ) === 0 ) {
			$received = substr( $received, 7 );
		}

		$body = $request->get_body();
		$expected = hash_hmac( 'sha256', $body, $secret );
		return hash_equals( $expected, $received );
	}

	public function normalize_webhook( \WP_REST_Request $request ) {
		$json = json_decode( $request->get_body(), true );
		if ( ! is_array( $json ) ) {
			$json = array();
		}

		$event = isset( $json['event'] ) ? (string) $json['event'] : 'unknown';
		$data  = isset( $json['data'] ) && is_array( $json['data'] ) ? $json['data'] : $json;

		// Resolve local boat id from the external boat id supplied by the webhook.
		$external_boat_id = '';
		foreach ( array( 'boat_id', 'boatId', 'listing_id' ) as $k ) {
			if ( isset( $data[ $k ] ) ) {
				$external_boat_id = (string) $data[ $k ];
				break;
			}
		}

		$boat_id = $external_boat_id !== ''
			? Settings::resolve_local_boat_id( $this->slug(), $external_boat_id )
			: 0;

		$external_uid = '';
		foreach ( array( 'id', 'booking_id', 'block_id' ) as $k ) {
			if ( isset( $data[ $k ] ) ) {
				$external_uid = (string) $data[ $k ];
				break;
			}
		}

		Logger::log( array(
			'channel'         => $this->slug(),
			'direction'       => Logger::DIRECTION_INBOUND,
			'event'           => 'webhook.' . $event,
			'boat_id'         => (int) $boat_id,
			'external_id'     => $external_uid,
			'status'          => Logger::STATUS_PENDING,
			'request_payload' => $json,
		) );

		return array(
			'event'              => $event,
			'boat_id'            => (int) $boat_id,
			'external_uid'       => $external_uid,
			'external_boat_id'   => $external_boat_id,
			'payload'            => $data,
			'start_utc'          => isset( $data['start'] ) ? self::to_utc( $data['start'] ) : '',
			'end_utc'            => isset( $data['end'] )   ? self::to_utc( $data['end'] )   : '',
			'guest_name'         => isset( $data['guest']['name'] )  ? (string) $data['guest']['name']  : '',
			'guest_email'        => isset( $data['guest']['email'] ) ? (string) $data['guest']['email'] : '',
			'total_price'        => isset( $data['total'] ) ? (float) $data['total'] : 0,
		);
	}

	/** Bearer-token auth header builder. */
	private function auth_headers( $boat_id ) {
		$token = $this->resolve_api_key( $boat_id );
		$out   = array();
		if ( $token !== '' ) {
			$out['Authorization'] = 'Bearer ' . $token;
		}
		return $out;
	}

	/** Convert an arbitrary date string to canonical 'Y-m-d H:i:s' UTC. */
	private static function to_utc( $value ) {
		try {
			$dt = new \DateTime( (string) $value );
			$dt->setTimezone( new \DateTimeZone( 'UTC' ) );
			return $dt->format( 'Y-m-d H:i:s' );
		} catch ( \Exception $e ) {
			return '';
		}
	}
}
