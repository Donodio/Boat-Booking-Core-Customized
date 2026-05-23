<?php
/**
 * Channel Manager — Public ICS feed endpoint.
 *
 * Serves a boat's read-only calendar at:
 *   /wp-json/bbc-cm/v1/feed/{boat_id}.ics?token=…
 *
 * Security model: the route is public (external platforms can't authenticate)
 * but every request must present the high-entropy export token, compared in
 * constant time. Unknown/!export/disabled connections return 404 so the
 * endpoint reveals nothing. A lightweight per-IP rate limiter blunts scraping.
 *
 * @package BoatBookingCore\ChannelManager\Sync\Rest
 */

namespace BoatBookingCore\ChannelManager\Sync\Rest;

use BoatBookingCore\ChannelManager\FeatureGate;
use BoatBookingCore\ChannelManager\Sync\ConnectionRepository;
use BoatBookingCore\ChannelManager\Sync\ExportService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FeedController {

	const NAMESPACE = 'bbc-cm/v1';

	/** Requests allowed per IP per window. */
	const RATE_LIMIT  = 60;
	const RATE_WINDOW = 60; // seconds

	public static function register() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes() {
		register_rest_route( self::NAMESPACE, '/feed/(?P<boat_id>\d+)\.ics', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'serve' ),
			'permission_callback' => '__return_true', // public + token-gated below
			'args'                => array(
				'boat_id' => array(
					'validate_callback' => function ( $v ) {
						return ctype_digit( (string) $v );
					},
				),
				'token'   => array(
					'required'          => true,
					'sanitize_callback' => function ( $v ) {
						return preg_replace( '/[^a-zA-Z0-9]/', '', (string) $v );
					},
				),
			),
		) );
	}

	/**
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|void  Streams ICS + exits on success.
	 */
	public static function serve( \WP_REST_Request $request ) {
		if ( self::is_rate_limited() ) {
			return new \WP_REST_Response( array( 'error' => 'rate_limited' ), 429 );
		}

		$boat_id = (int) $request->get_param( 'boat_id' );
		$token   = (string) $request->get_param( 'token' );

		$conn = ConnectionRepository::find_by_token( $token );
		if ( ! $conn || $conn->boat_id !== $boat_id || ! $conn->is_export() || $conn->status === 'disabled' ) {
			return new \WP_REST_Response( array( 'error' => 'not_found' ), 404 );
		}
		if ( ! FeatureGate::is_active() ) {
			return new \WP_REST_Response( array( 'error' => 'inactive' ), 403 );
		}

		$ics = ExportService::render_for_connection( $conn );

		// Deliver as a calendar file. We bypass REST JSON serialisation on
		// purpose — consumers expect a raw text/calendar body.
		if ( ! headers_sent() ) {
			status_header( 200 );
			header( 'Content-Type: text/calendar; charset=utf-8' );
			header( 'Content-Disposition: inline; filename="boat-' . $boat_id . '.ics"' );
			header( 'X-Content-Type-Options: nosniff' );
			header( 'X-Robots-Tag: noindex' );
		}
		echo $ics; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ICS body.
		exit;
	}

	/** Simple per-IP fixed-window limiter backed by a transient. */
	private static function is_rate_limited() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key = 'bbc_cm_feed_rl_' . md5( $ip );
		$hits = (int) get_transient( $key );
		if ( $hits >= self::RATE_LIMIT ) {
			return true;
		}
		set_transient( $key, $hits + 1, self::RATE_WINDOW );
		return false;
	}
}
