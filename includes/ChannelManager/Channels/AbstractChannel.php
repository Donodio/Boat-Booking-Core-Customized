<?php
/**
 * Channel Manager — Abstract channel base.
 *
 * Shared HTTP plumbing for concrete channels: timing, logging, sane defaults,
 * uniform error normalisation and a hook (`bbc_cm_http_request`) so tests can
 * stub out wp_remote_request.
 *
 * @package BoatBookingCore\ChannelManager\Channels
 */

namespace BoatBookingCore\ChannelManager\Channels;

use BoatBookingCore\ChannelManager\Logger;
use BoatBookingCore\ChannelManager\Settings;
use BoatBookingCore\ChannelManager\Encryption;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class AbstractChannel implements ChannelInterface {

	/** Base URL for the channel's REST API. Override in subclasses. */
	protected $api_base = '';

	/** Default request timeout in seconds. */
	protected $timeout = 15;

	/**
	 * Perform an HTTP request and emit a sync log row in one call.
	 *
	 * @param array $args { method, path, query, body, headers, boat_id, booking_id, event, attempt, log_id }
	 *                    `log_id` lets callers update an existing pending row instead of inserting a new one.
	 * @return array|\WP_Error  { status:int, body:mixed, raw:string, headers:array, log_id:int }
	 */
	protected function request( array $args ) {
		$args = wp_parse_args( $args, array(
			'method'     => 'GET',
			'path'       => '',
			'query'      => array(),
			'body'       => null,
			'headers'    => array(),
			'boat_id'    => 0,
			'booking_id' => 0,
			'event'      => 'api_call',
			'attempt'    => 1,
			'log_id'     => 0,
		) );

		$url = rtrim( $this->api_base, '/' ) . '/' . ltrim( $args['path'], '/' );
		if ( ! empty( $args['query'] ) ) {
			$url = add_query_arg( $args['query'], $url );
		}

		$headers = array_merge( array(
			'Accept'        => 'application/json',
			'Content-Type'  => 'application/json',
			'User-Agent'    => 'BoatBookingCore-ChannelManager/' . ( defined( 'BOAT_BOOKING_CORE_VERSION' ) ? BOAT_BOOKING_CORE_VERSION : '1.0' ),
		), $args['headers'] );

		$body = $args['body'];
		if ( is_array( $body ) || is_object( $body ) ) {
			$body = wp_json_encode( $body );
		}

		$request_args = array(
			'method'      => strtoupper( $args['method'] ),
			'headers'     => $headers,
			'body'        => $body,
			'timeout'     => $this->timeout,
			'redirection' => 3,
			'sslverify'   => true,
		);

		/**
		 * Filter the wp_remote_request args. Tests can short-circuit by
		 * returning a stub response array directly.
		 */
		$short = apply_filters( 'bbc_cm_http_request', null, $url, $request_args, $this );
		$start = microtime( true );

		if ( is_array( $short ) ) {
			$response = $short;
		} else {
			$response = wp_remote_request( $url, $request_args );
		}

		$duration_ms = (int) round( ( microtime( true ) - $start ) * 1000 );

		if ( is_wp_error( $response ) ) {
			$err = $response->get_error_message();
			Logger::log( array(
				'channel'         => $this->slug(),
				'direction'       => Logger::DIRECTION_OUTBOUND,
				'event'           => $args['event'],
				'boat_id'         => (int) $args['boat_id'],
				'booking_id'      => (int) $args['booking_id'],
				'status'          => Logger::STATUS_FAILURE,
				'http_code'       => 0,
				'attempt'         => (int) $args['attempt'],
				'duration_ms'     => $duration_ms,
				'request_payload' => array( 'method' => $request_args['method'], 'url' => $url, 'body' => $body ),
				'error_message'   => $err,
			) );
			return $response;
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$raw    = (string) wp_remote_retrieve_body( $response );
		$decoded = $raw !== '' ? json_decode( $raw, true ) : null;

		$ok = ( $status >= 200 && $status < 300 );

		$log_payload = array(
			'channel'          => $this->slug(),
			'direction'        => Logger::DIRECTION_OUTBOUND,
			'event'            => $args['event'],
			'boat_id'          => (int) $args['boat_id'],
			'booking_id'       => (int) $args['booking_id'],
			'status'           => $ok ? Logger::STATUS_SUCCESS : Logger::STATUS_FAILURE,
			'http_code'        => $status,
			'attempt'          => (int) $args['attempt'],
			'duration_ms'      => $duration_ms,
			'request_payload'  => array( 'method' => $request_args['method'], 'url' => $url, 'body' => $body ),
			'response_payload' => $decoded !== null ? $decoded : $raw,
			'error_message'    => $ok ? null : self::extract_error( $decoded, $raw ),
		);

		if ( $args['log_id'] > 0 ) {
			Logger::update( (int) $args['log_id'], array(
				'status'           => $log_payload['status'],
				'http_code'        => $log_payload['http_code'],
				'attempt'          => $log_payload['attempt'],
				'duration_ms'      => $log_payload['duration_ms'],
				'response_payload' => $log_payload['response_payload'],
				'error_message'    => $log_payload['error_message'],
			) );
			$log_id = (int) $args['log_id'];
		} else {
			$log_id = Logger::log( $log_payload );
		}

		if ( ! $ok ) {
			return new \WP_Error( 'bbc_cm_http_' . $status, self::extract_error( $decoded, $raw ), array( 'status' => $status, 'response' => $decoded, 'log_id' => $log_id ) );
		}

		return array(
			'status'  => $status,
			'body'    => $decoded,
			'raw'     => $raw,
			'headers' => wp_remote_retrieve_headers( $response ),
			'log_id'  => $log_id,
		);
	}

	/**
	 * Resolve the decrypted API key for a boat from the channel settings row,
	 * falling back to the global plugin setting when boat-level isn't set.
	 */
	protected function resolve_api_key( $boat_id ) {
		$row = Settings::get_channel_settings( (int) $boat_id, $this->slug() );
		if ( $row && ! empty( $row->api_key_encrypted ) ) {
			$plain = Encryption::decrypt( $row->api_key_encrypted );
			if ( $plain !== '' ) {
				return $plain;
			}
		}
		// Fall back to the channel-wide key configured on the Settings page.
		$global = Settings::get_global( $this->slug() . '_api_key' );
		return is_string( $global ) ? $global : '';
	}

	/**
	 * Resolve external boat id for a local WP boat — strict, no guessing.
	 */
	protected function resolve_external_boat_id( $boat_id ) {
		$row = Settings::get_channel_settings( (int) $boat_id, $this->slug() );
		return $row ? (string) $row->external_boat_id : '';
	}

	private static function extract_error( $decoded, $raw ) {
		if ( is_array( $decoded ) ) {
			foreach ( array( 'message', 'error', 'error_description', 'detail' ) as $k ) {
				if ( ! empty( $decoded[ $k ] ) && is_string( $decoded[ $k ] ) ) {
					return $decoded[ $k ];
				}
			}
		}
		return $raw !== '' ? mb_substr( $raw, 0, 500 ) : 'Unknown error';
	}
}
