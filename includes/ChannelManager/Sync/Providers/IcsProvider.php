<?php
/**
 * Channel Manager — ICS sync provider.
 *
 * The one provider that powers every supported platform today. Imports pull a
 * remote iCalendar feed (SSRF-guarded, conditional GET), parse it and hand back
 * normalized events. Exports serialise local busy-blocks into a feed document.
 *
 * @package BoatBookingCore\ChannelManager\Sync\Providers
 */

namespace BoatBookingCore\ChannelManager\Sync\Providers;

use BoatBookingCore\ChannelManager\Sync\Dto\Connection;
use BoatBookingCore\ChannelManager\Sync\Ics\IcsGenerator;
use BoatBookingCore\ChannelManager\Sync\Ics\IcsParser;
use BoatBookingCore\ChannelManager\Sync\RemoteFetcher;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IcsProvider extends AbstractSyncProvider {

	/** @var RemoteFetcher */
	private $fetcher;

	public function __construct( ?RemoteFetcher $fetcher = null ) {
		$this->fetcher = $fetcher ?: new RemoteFetcher();
	}

	public function type() {
		return 'ics';
	}

	public function label() {
		return __( 'iCalendar (ICS)', 'boat-booking-core' );
	}

	protected function declared_capabilities() {
		return array(
			'import' => true,
			'export' => true,
		);
	}

	/**
	 * Pull + parse a remote feed.
	 *
	 * @param Connection $connection
	 * @return array|\WP_Error
	 */
	public function import( Connection $connection ) {
		$url = trim( $connection->import_url );
		if ( $url === '' ) {
			return new \WP_Error( 'bbc_cm_no_url', __( 'This connection has no import URL.', 'boat-booking-core' ) );
		}

		$result = $this->fetcher->fetch( $url, array(
			'etag'          => $connection->last_etag,
			'last_modified' => $connection->last_modified,
		) );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( ! empty( $result['not_modified'] ) ) {
			return array(
				'events'        => array(),
				'not_modified'  => true,
				'etag'          => $result['etag'],
				'last_modified' => $result['last_modified'],
				'content_hash'  => $connection->last_content_hash,
			);
		}

		$body         = (string) $result['body'];
		$content_hash = sha1( $body );

		// Cheap short-circuit: identical body to last run → nothing changed,
		// even when the server didn't honour conditional GET.
		if ( $content_hash !== '' && $content_hash === $connection->last_content_hash ) {
			return array(
				'events'        => array(),
				'not_modified'  => true,
				'etag'          => $result['etag'],
				'last_modified' => $result['last_modified'],
				'content_hash'  => $content_hash,
			);
		}

		$parser = new IcsParser( $connection->timezone() );
		$events = $parser->parse( $body );

		if ( stripos( $body, 'BEGIN:VCALENDAR' ) === false ) {
			return new \WP_Error( 'bbc_cm_not_ics', __( 'The feed did not return a valid iCalendar document.', 'boat-booking-core' ) );
		}

		return array(
			'events'        => $events,
			'not_modified'  => false,
			'etag'          => $result['etag'],
			'last_modified' => $result['last_modified'],
			'content_hash'  => $content_hash,
		);
	}

	/**
	 * @param int                                                 $boat_id
	 * @param \BoatBookingCore\ChannelManager\Sync\Ics\IcsEvent[] $events
	 * @param array                                               $meta
	 * @return string
	 */
	public function export( $boat_id, array $events, array $meta = array() ) {
		$generator = new IcsGenerator();
		return $generator->generate( $events, $meta );
	}

	/**
	 * Dry-run: fetch + parse without persisting anything.
	 *
	 * @param Connection $connection
	 * @return array|\WP_Error
	 */
	public function test( Connection $connection ) {
		// Force a full fetch (ignore conditional headers) for an honest test.
		$probe = clone $connection;
		$probe->last_etag         = '';
		$probe->last_modified     = '';
		$probe->last_content_hash = '';

		$result = $this->import( $probe );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$events = $result['events'];
		$sample = array();
		foreach ( array_slice( $events, 0, 3 ) as $e ) {
			$sample[] = array(
				'summary' => $e->summary !== '' ? $e->summary : __( '(no title)', 'boat-booking-core' ),
				'start'   => $e->start_sql() . ' UTC',
				'end'     => $e->end_sql() . ' UTC',
			);
		}

		return array(
			'ok'          => true,
			'message'     => sprintf(
				/* translators: %d: number of events. */
				_n( 'Feed reachable · %d event found · valid iCalendar.', 'Feed reachable · %d events found · valid iCalendar.', count( $events ), 'boat-booking-core' ),
				count( $events )
			),
			'event_count' => count( $events ),
			'sample'      => $sample,
		);
	}
}
