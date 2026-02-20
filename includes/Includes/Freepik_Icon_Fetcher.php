<?php
/**
 * Freepik Icon Fetcher
 * Fetches icons from Freepik API for boat amenities
 */

namespace BoatBookingCore\Includes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Freepik_Icon_Fetcher {

	private static $instance = null;
	private $api_key = 'FPSX94545159e77bb7100489ced6b4c50398';
	private $api_url = 'https://api.freepik.com/v1/icons';
	private $cache = array();
	private $cache_expiry = 7 * DAY_IN_SECONDS;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_ajax_bbc_fetch_freepik_icon', array( $this, 'ajax_fetch_icon' ) );
		add_action( 'wp_ajax_nopriv_bbc_fetch_freepik_icon', array( $this, 'ajax_fetch_icon' ) );
	}

	public function ajax_fetch_icon() {
		check_ajax_referer( 'bbc_freepik_nonce', 'nonce' );

		$query = sanitize_text_field( $_POST['query'] ?? '' );
		$style = sanitize_text_field( $_POST['style'] ?? 'outline' );

		if ( empty( $query ) ) {
			wp_send_json_error( array( 'message' => 'Query is required' ) );
		}

		$icon = $this->fetch_icon( $query, $style );

		if ( $icon ) {
			wp_send_json_success( $icon );
		} else {
			wp_send_json_error( array( 'message' => 'Icon not found' ) );
		}
	}

	public function fetch_icon( $query, $style = 'outline' ) {
		$cache_key = 'freepik_' . md5( $query . $style );

		$cached = get_transient( $cache_key );
		if ( false !== $cached ) {
			return $cached;
		}

		$response = wp_remote_post(
			$this->api_url,
			array(
				'headers' => array(
					'Content-Type' => 'application/json',
					'X-Freepik-API-Key' => $this->api_key,
				),
				'body' => json_encode( array(
					'term' => $query,
					'limit' => 1,
					'style' => $style,
				) ),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			return null;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['icons'] ) || ! is_array( $body['icons'] ) ) {
			return null;
		}

		$icon_data = $body['icons'][0];

		$svg_url = '';
		$styles = $icon_data['styles'] ?? array();

		if ( 'outline' === $style && ! empty( $styles['outline'] ) ) {
			$svg_url = $styles['outline'];
		} elseif ( 'filled' === $style && ! empty( $styles['filled'] ) ) {
			$svg_url = $styles['filled'];
		} elseif ( ! empty( $styles ) ) {
			$first_style = reset( $styles );
			if ( is_string( $first_style ) ) {
				$svg_url = $first_style;
			}
		}

		if ( empty( $svg_url ) && ! empty( $icon_data['svg'] ) ) {
			$svg_url = $icon_data['svg'];
		}

		if ( empty( $svg_url ) ) {
			return null;
		}

		$svg_content = $this->download_svg( $svg_url );

		if ( empty( $svg_content ) ) {
			return null;
		}

		$result = array(
			'name' => $icon_data['name'] ?? $query,
			'svg' => $svg_content,
			'preview_url' => $icon_data['preview'] ?? '',
		);

		set_transient( $cache_key, $result, $this->cache_expiry );

		return $result;
	}

	private function download_svg( $url ) {
		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 10,
				'sslverify' => false,
			)
		);

		if ( is_wp_error( $response ) ) {
			return '';
		}

		$svg = wp_remote_retrieve_body( $response );

		if ( empty( $svg ) ) {
			return '';
		}

		$svg = preg_replace( '/<svg[^>]*>/i', '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" xmlns="http://www.w3.org/2000/svg">', $svg );
		$svg = preg_replace( '/<\/svg>/i', '</svg>', $svg );

		return $svg;
	}

	public function get_icon_for_amenity( $amenity_key ) {
		$icon_map = array(
			'gps' => 'navigation gps',
			'radar' => 'navigation radar',
			'autopilot' => 'navigation autopilot',
			'vhf_radio' => 'communication radio',
			'depth_sounder' => 'navigation depth finder',
			'wind_instrument' => 'weather wind',
			'compass' => 'navigation compass',
			'ac' => 'climate air conditioning',
			'heating' => 'climate heater',
			'generator' => 'power generator',
			'hot_water' => 'plumbing hot water',
			'jacuzzi' => 'comfort jacuzzi',
			'shower' => 'plumbing shower',
			'sun_bed' => 'comfort sunbed',
			'bimini' => 'boat bimini top',
			'tv' => 'entertainment television',
			'wifi' => 'technology wifi',
			'sound_system' => 'entertainment speaker',
			'speakers' => 'entertainment outdoor speaker',
			'kayak' => 'water sports kayak',
			'paddleboard' => 'water sports paddleboard',
			'snorkel_gear' => 'water sports snorkeling',
			'fishing_gear' => 'fishing equipment',
			'tender' => 'boat dinghy',
			'jet_ski' => 'water sports jet ski',
			'water_ski' => 'water sports water ski',
			'tube' => 'water sports tube',
			'seabob' => 'water sports seabob',
			'kitchen' => 'home kitchen',
			'refrigerator' => 'home refrigerator',
			'microwave' => 'home microwave',
			'coffee_maker' => 'home coffee machine',
			'stove' => 'home stove',
			'ice_maker' => 'kitchen ice maker',
			'bbq' => 'outdoor barbecue',
			'freezer' => 'home freezer',
			'dishwasher' => 'home dishwasher',
			'bath_towels' => 'bathroom towels',
			'bed_linen' => 'bedroom bedding',
			'safety_equipment' => 'safety life vest',
			'life_jackets' => 'safety life jacket',
			'first_aid' => 'safety first aid',
			'anchor' => 'navigation anchor',
			'swim_platform' => 'boat swim platform',
			'swim_ladder' => 'boat swimming ladder',
		);

		$query = $icon_map[ $amenity_key ] ?? $amenity_key;

		$svg = $this->fetch_icon( $query, 'outline' );

		if ( empty( $svg ) ) {
			return $this->get_default_icon();
		}

		return $svg;
	}

	public function get_default_icon() {
		return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="16 10 11 15 8 12"/></svg>';
	}
}

function bbc_freepik() {
	return Freepik_Icon_Fetcher::get_instance();
}
