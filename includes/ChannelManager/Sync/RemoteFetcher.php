<?php
/**
 * Channel Manager — SSRF-hardened remote ICS fetcher.
 *
 * External ICS URLs are attacker-controllable input. A naive wp_remote_get
 * lets a malicious (or compromised) feed URL probe the host's internal network
 * (cloud metadata endpoints, localhost admin panels, private subnets). This
 * fetcher refuses any URL whose host resolves to a private, loopback, link-local
 * or reserved address — at the initial request *and* on every redirect hop.
 *
 * It also implements conditional GET (ETag / Last-Modified) so unchanged feeds
 * cost almost nothing, and caps the response body so a hostile feed cannot
 * exhaust memory.
 *
 * Note on DNS rebinding: WordPress' HTTP API resolves the host itself, so we
 * validate the resolved address(es) but cannot pin the socket to them. This is
 * the standard best-effort posture for WP plugins; pair it with the redirect
 * re-validation below to close the common vectors.
 *
 * @package BoatBookingCore\ChannelManager\Sync
 */

namespace BoatBookingCore\ChannelManager\Sync;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RemoteFetcher {

	/** Max ICS payload accepted (bytes). */
	const MAX_BYTES = 5242880; // 5 MB

	/** Max redirect hops we will follow (each re-validated). */
	const MAX_REDIRECTS = 3;

	/** Default request timeout (seconds). */
	const TIMEOUT = 12;

	/**
	 * Fetch an ICS document.
	 *
	 * @param string $url
	 * @param array  $conditional { etag:string, last_modified:string }
	 * @return array|\WP_Error {
	 *     @type int    $status        HTTP status of the final response.
	 *     @type bool   $not_modified  True on a 304 (body will be '').
	 *     @type string $body          Response body (empty on 304).
	 *     @type string $etag          Response ETag, if any.
	 *     @type string $last_modified Response Last-Modified, if any.
	 *     @type string $final_url     URL after redirects.
	 * }
	 */
	public function fetch( $url, array $conditional = array() ) {
		$current = $this->normalize_url( $url );
		if ( is_wp_error( $current ) ) {
			return $current;
		}

		$headers = array(
			'Accept'     => 'text/calendar, text/plain, */*',
			'User-Agent' => 'BoatBookingCore-ChannelManager/' . ( defined( 'BOAT_BOOKING_CORE_VERSION' ) ? BOAT_BOOKING_CORE_VERSION : '1.0' ),
		);
		if ( ! empty( $conditional['etag'] ) ) {
			$headers['If-None-Match'] = (string) $conditional['etag'];
		}
		if ( ! empty( $conditional['last_modified'] ) ) {
			$headers['If-Modified-Since'] = (string) $conditional['last_modified'];
		}

		$hops = 0;
		while ( true ) {
			$guard = $this->guard_url( $current );
			if ( is_wp_error( $guard ) ) {
				return $guard;
			}

			/**
			 * Test seam: short-circuit the HTTP call. Return a wp_remote_*-shaped
			 * array to stub a response.
			 */
			$short = apply_filters( 'bbc_cm_ics_fetch', null, $current, $headers );
			if ( is_array( $short ) ) {
				$response = $short;
			} else {
				$response = wp_remote_get( $current, array(
					'timeout'             => self::TIMEOUT,
					'redirection'         => 0, // We follow manually so each hop is re-validated.
					'headers'             => $headers,
					'sslverify'           => true,
					'limit_response_size' => self::MAX_BYTES,
				) );
			}

			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$status = (int) wp_remote_retrieve_response_code( $response );

			// Redirects — re-validate the destination before following.
			if ( in_array( $status, array( 301, 302, 303, 307, 308 ), true ) ) {
				$location = wp_remote_retrieve_header( $response, 'location' );
				if ( $location === '' || ++$hops > self::MAX_REDIRECTS ) {
					return new \WP_Error( 'bbc_cm_too_many_redirects', __( 'Feed redirected too many times.', 'boat-booking-core' ) );
				}
				$next = $this->resolve_relative( $current, $location );
				$next = $this->normalize_url( $next );
				if ( is_wp_error( $next ) ) {
					return $next;
				}
				$current = $next;
				continue;
			}

			if ( $status === 304 ) {
				return array(
					'status'        => 304,
					'not_modified'  => true,
					'body'          => '',
					'etag'          => (string) wp_remote_retrieve_header( $response, 'etag' ),
					'last_modified' => (string) wp_remote_retrieve_header( $response, 'last-modified' ),
					'final_url'     => $current,
				);
			}

			if ( $status < 200 || $status >= 300 ) {
				return new \WP_Error(
					'bbc_cm_http_' . $status,
					/* translators: %d: HTTP status code. */
					sprintf( __( 'Feed responded with HTTP %d.', 'boat-booking-core' ), $status ),
					array( 'status' => $status )
				);
			}

			$body = (string) wp_remote_retrieve_body( $response );
			if ( strlen( $body ) > self::MAX_BYTES ) {
				$body = substr( $body, 0, self::MAX_BYTES );
			}

			return array(
				'status'        => $status,
				'not_modified'  => false,
				'body'          => $body,
				'etag'          => (string) wp_remote_retrieve_header( $response, 'etag' ),
				'last_modified' => (string) wp_remote_retrieve_header( $response, 'last-modified' ),
				'final_url'     => $current,
			);
		}
	}

	/**
	 * Validate, sanitise and canonicalise a URL string. Returns a clean URL
	 * or a WP_Error explaining the rejection.
	 *
	 * @return string|\WP_Error
	 */
	public function normalize_url( $url ) {
		$url = trim( (string) $url );

		// Some platforms hand out webcal:// — treat it as https.
		if ( stripos( $url, 'webcal://' ) === 0 ) {
			$url = 'https://' . substr( $url, strlen( 'webcal://' ) );
		}

		$url = esc_url_raw( $url, array( 'http', 'https' ) );
		if ( $url === '' ) {
			return new \WP_Error( 'bbc_cm_bad_url', __( 'Enter a valid http(s) feed URL.', 'boat-booking-core' ) );
		}

		$parts = wp_parse_url( $url );
		if ( empty( $parts['scheme'] ) || ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
			return new \WP_Error( 'bbc_cm_bad_scheme', __( 'Only http and https feed URLs are allowed.', 'boat-booking-core' ) );
		}
		if ( empty( $parts['host'] ) ) {
			return new \WP_Error( 'bbc_cm_bad_host', __( 'Feed URL is missing a host.', 'boat-booking-core' ) );
		}

		return $url;
	}

	/**
	 * Reject URLs whose host resolves to a non-public address.
	 *
	 * @return true|\WP_Error
	 */
	public function guard_url( $url ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! $host ) {
			return new \WP_Error( 'bbc_cm_bad_host', __( 'Feed URL is missing a host.', 'boat-booking-core' ) );
		}
		$host = trim( $host, '[]' ); // strip IPv6 brackets

		/**
		 * Allow trusted hosts to bypass IP checks (e.g. an internal staging
		 * mirror). Empty by default — opt-in only.
		 */
		$allowlist = (array) apply_filters( 'bbc_cm_ics_host_allowlist', array() );
		if ( in_array( strtolower( $host ), array_map( 'strtolower', $allowlist ), true ) ) {
			return true;
		}

		$ips = $this->resolve_host( $host );
		if ( empty( $ips ) ) {
			return new \WP_Error( 'bbc_cm_dns', __( 'Could not resolve the feed host.', 'boat-booking-core' ) );
		}

		foreach ( $ips as $ip ) {
			if ( ! $this->is_public_ip( $ip ) ) {
				return new \WP_Error(
					'bbc_cm_blocked_ip',
					__( 'Feed host resolves to a private or reserved address and was blocked.', 'boat-booking-core' )
				);
			}
		}

		return true;
	}

	/** Resolve a host (or pass through an IP literal) to a list of IPs. */
	private function resolve_host( $host ) {
		// IP literal?
		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return array( $host );
		}

		$ips = array();
		$v4  = @gethostbynamel( $host );
		if ( is_array( $v4 ) ) {
			$ips = array_merge( $ips, $v4 );
		}
		if ( function_exists( 'dns_get_record' ) ) {
			$aaaa = @dns_get_record( $host, DNS_AAAA );
			if ( is_array( $aaaa ) ) {
				foreach ( $aaaa as $rec ) {
					if ( ! empty( $rec['ipv6'] ) ) {
						$ips[] = $rec['ipv6'];
					}
				}
			}
		}
		return array_values( array_unique( $ips ) );
	}

	/**
	 * True only for routable public addresses. Relies on PHP's private/reserved
	 * range filters, with explicit belt-and-suspenders prefix checks for the
	 * cloud-metadata and IPv6 unique-local ranges.
	 */
	private function is_public_ip( $ip ) {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return false;
		}
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return false;
		}
		// Explicit blocks the filters can miss across PHP versions.
		$lower = strtolower( $ip );
		if ( $lower === '169.254.169.254' || $lower === '0.0.0.0' ) { // cloud metadata / unspecified
			return false;
		}
		if ( strpos( $lower, '169.254.' ) === 0 ) { // IPv4 link-local
			return false;
		}
		if ( $lower === '::1' || strpos( $lower, 'fc' ) === 0 || strpos( $lower, 'fd' ) === 0 || strpos( $lower, 'fe80' ) === 0 ) {
			return false; // IPv6 loopback / unique-local / link-local
		}
		return true;
	}

	/** Resolve a (possibly relative) redirect Location against the base URL. */
	private function resolve_relative( $base, $location ) {
		$location = trim( $location );
		if ( wp_parse_url( $location, PHP_URL_SCHEME ) ) {
			return $location; // absolute
		}
		$b = wp_parse_url( $base );
		if ( empty( $b['scheme'] ) || empty( $b['host'] ) ) {
			return $location;
		}
		$origin = $b['scheme'] . '://' . $b['host'] . ( isset( $b['port'] ) ? ':' . $b['port'] : '' );
		if ( strpos( $location, '/' ) === 0 ) {
			return $origin . $location;
		}
		$path = isset( $b['path'] ) ? preg_replace( '#/[^/]*$#', '/', $b['path'] ) : '/';
		return $origin . $path . $location;
	}
}
